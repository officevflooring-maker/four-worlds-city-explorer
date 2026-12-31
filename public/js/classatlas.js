// The Class Atlas Kit (/class-atlas/): the City Builder cities of a whole class made into things to print: a book with a page
// for every student, a wall map, awards, a card game and two worksheets. Drawn with the pens of the City Founder's Kit
// (founderskit.js), in points, so the same code paints the preview on a screen and, on the buyer's page, the PDF. Everything
// happens in the teacher's browser: the cities and the names go nowhere.
//   var atlas = ClassAtlas(kit, more)      kit: FoundersKit(data); more: {trees} from /assets/class-atlas/class.json (build/classatlas.php)
//   atlas.open([{code, name, who}], {name, teacher, date, paper, style: 'color' or 'lines', fold, print, cache})
//        → {klass, little(city) → a picture of it, part(id, only) → {id, pages: [{w, h, draw, before, after}], sheets}}
//   part: 'book', 'map', 'awards', 'cards', 'walk', 'numbers' or 'plan'; only: the numbers of some students. sheets: what the printer gets
//   for a booklet (fold), two pages side by side. pages.whole: the wall map in one picture; pages.one: the first award alone. before: paints the pictures a page needs, →
//   a promise; after: gives them back. print: 1 for the finest pictures. cache: {} that keeps the small pictures for the next open.
window.ClassAtlas = function (kit, more) {
  'use strict';
  var t = kit.tools, T = t.T, para = t.para, box = t.box, rule = t.rule, disc = t.disc, star = t.star, round = t.round, shape = t.shape, pic = t.pic, P = t.P, INK = t.INK;
  var list = t.list, count = t.count, cap = t.cap, low = t.low, an = t.an, word = t.word;
  var art = kit.art, data = kit.data, land = window.ClassLand(more.trees, art.loadImg), NEEDS = Object.keys(data.needs), ABC = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
  // The colors of the class. A page about one city has the colors of its world.
  var C = { ink: '#22304a', accent: '#b04a26', soft: '#f7f0e1', deep: '#2f4d6e', line: '#cdc2ac', gray: '#565c68', look: null };
  C.look = { ink: C.ink, accent: C.accent, soft: C.soft, deep: C.deep };
  var SHORT = { water: 'Water', homes: 'Homes', food: 'Food', health: 'Health', learn: 'Learning', lead: 'Leaders', meet: 'Meeting', work: 'Work', safety: 'Safety', nature: 'Nature' };
  var A4 = function (o) { return o.paper === 'A4'; };
  var canvas = function (w, h) { var cv = document.createElement('canvas'); cv.width = Math.max(1, Math.round(w)); cv.height = Math.max(1, Math.round(h)); return cv; };
  var clipTo = function (ctx, x, y, w, h, r) { t.rr(ctx, x, y, w, h, r); ctx.clip(); };
  var titled = function (s) { return s.split(' ').map(function (x, k) { return k && /^(of|with|a|an|and|the|to|for)$/.test(x) ? x : cap(x); }).join(' '); };
  // A headline in one line, or in two when that makes it bigger. y: where the first line stands. Gives the last baseline.
  var headline = function (ctx, str, x, y, w, o) {
    var words = String(str).split(' '), f = t.canSpell(o.f, str), best = null, k, a, b, s;
    var wide = function (q) { t.setFont(ctx, f, 100); return ctx.measureText(q).width / 100; };
    var one = Math.min(o.s, w / wide(str));
    for (k = 1; k < words.length; k++) { a = words.slice(0, k).join(' '); b = words.slice(k).join(' '); s = Math.min(o.two || o.s * .8, w / Math.max(wide(a), wide(b))); if (!best || s > best[0]) best = [s, a, b]; }
    if (!best || one >= best[0]) { T(ctx, str, x, y, { f: o.f, s: one, c: o.c, a: o.a }); return y; }
    T(ctx, best[1], x, y, { f: o.f, s: best[0], c: o.c, a: o.a }); T(ctx, best[2], x, y + best[0] * 1.06, { f: o.f, s: best[0], c: o.c, a: o.a });
    return y + best[0] * 1.06;
  };

  // ---------- The class: every city counted, and its place on the map ----------
  var MEASURES = {
    trees: function (c) { return c.trees; }, buildings: function (c) { return c.buildings; }, neighbors: function (c) { return c.neighbors; }, wheels: function (c) { return c.wheels; },
    water: function (c) { return c.water; }, roads: function (c) { return c.roads; }, kinds: function (c) { return c.kinds; }, worlds: function (c) { return c.worlds.length; }, size: function (c) { return c.n; },
    met: function (c) { return c.score; }
  };
  MEASURES.green = function (c) { return Math.round(100 * c.trees / c.n / c.n); }; MEASURES.free = function (c) { return c.free; };
  NEEDS.forEach(function (n) { MEASURES['need-' + n] = function (c) { return c.have[n] || 0; }; });
  var read = function (cities, o) {
    var K = { name: o.name || 'Our Class', teacher: o.teacher || '', date: o.date || new Date(), list: [] };
    cities.forEach(function (x, src) {
      var got = art.read(x.code), c;
      if (!got || !got.state.cells.some(function (e) { return e.b || e.p; })) return;      // nothing stands there yet
      c = t.survey(got.state, { name: x.name || got.name || (x.who ? x.who + (/s$/i.test(x.who) ? '\u2019' : '\u2019s') + ' City' : 'City ' + (K.list.length + 1)), founder: x.who, date: K.date });
      c.who = x.who || ''; c.id = K.list.length; c.src = src; c.code = x.code.replace(/&name=.*$/, '');
      c.kinds = c.places.length; c.score = NEEDS.length - c.missing.length; c.have = {};
      c.all.forEach(function (p) { p.needs.forEach(function (n) { c.have[n] = (c.have[n] || 0) + p.at.length; }); });
      c.free = got.state.cells.filter(function (e) { return !e.b && !e.p && !/~(road|water)$/.test(e.g || ''); }).length;
      c.made = c.heaven ? 'Drawn by ' : 'Built by ';
      K.list.push(c);
    });
    K.k = land.plan(K.list.length, 1000, 760, 0, 620).k;      // the same places on every map: in the book, on the wall and on the worksheet
    K.at = land.plan(K.list.length, 1000, 760, 0, 620, K.k).at;
    K.list.forEach(function (c) { c.spot = K.at[c.id]; c.sq = ABC.charAt(c.spot[0] - 1) + (c.spot[1] + 1); });
    K.list.forEach(function (c) {
      c.next = K.list.filter(function (d) { var dx = Math.abs(d.spot[0] - c.spot[0]), dy = Math.abs(d.spot[1] - c.spot[1]); return d !== c && (dx === 1 && dy === 1 || dx === 2 && !dy); });
    });
    K.month = t.MONTHS[K.date.getMonth()] + ' ' + K.date.getFullYear();
    K.pages = K.list.length;
    return K;
  };
  // The cities with the most of something: {most, who: [cities]}, or null when nobody has any.
  var top = function (K, what) {
    var f = MEASURES[what], most = Math.max.apply(null, K.list.map(f));
    return most > 0 ? { most: most, who: K.list.filter(function (c) { return f(c) === most; }) } : null;
  };

  // ---------- Pictures ----------
  // The map of the class, or a part of it: [x, y, w, h] of a plan, k pixels for each of its points. pics: a picture of every city.
  var mapPart = function (K, p, x, y, w, h, k, pics) {
    var cv = canvas(w * k, h * k), ctx = cv.getContext('2d');
    ctx.imageSmoothingQuality = 'high';
    ctx.scale(k, k); ctx.translate(-x, -y);
    return land.paint(ctx, p, false, K.list.length).then(function () {
      K.list.forEach(function (c) {
        var im = pics[c.id], iw = 1.8 * p.P, ih = im ? iw * im.height / im.width : 0, cx = p.ox + c.spot[0] * p.P, foot = p.oy + (.5 + c.spot[1] / 2 + .4925) * p.P;
        if (im && cx + iw / 2 > x && cx - iw / 2 < x + w && foot > y && foot - ih < y + h) ctx.drawImage(im, cx - iw / 2, foot - ih, iw, ih);
      });
      cv.solid = true;
      return cv;
    });
  };
  // A plan for a box, with the land all over it. top: room for a title.
  var planOf = function (K, W, H, over, most) {
    var p = land.plan(K.list.length, W, H - (over || 0), 0, most || 620, K.k);
    p.oy += (over || 0) + Math.max(0, (H - (over || 0) - p.H) / 2);
    p.H = H;
    return p;
  };
  // The names of the cities on their signs, below every city.
  var signs = function (ctx, K, p, o) {
    var s = Math.max(o.least || 0, Math.min(o.most || 60, p.P * .128));
    K.list.forEach(function (c) {
      var x = p.ox + c.spot[0] * p.P, y = p.oy + (.5 + c.spot[1] / 2 + .535) * p.P, f = t.canSpell('D', c.name), w, q = s, wm = p.P * 1.86, two = o.who && c.who;
      t.setFont(ctx, f, q); w = ctx.measureText(c.name).width;
      if (w > wm - q) { q *= (wm - q) / w; w = wm - q; }
      if (two) { t.setFont(ctx, t.canSpell('I', c.who), q * .6); w = Math.max(w, Math.min(wm - q, ctx.measureText(c.who).width)); }
      w += q * .9;
      var h = q * (two ? 2.02 : 1.36);
      box(ctx, x - w / 2, y - h, w, h, q * .3, '#fffdf6', C.ink, Math.max(.5, q * .045));
      T(ctx, c.name, x, y - h + q * 1.0, { f: 'D', s: q, c: C.ink, a: 'c' });
      if (two) T(ctx, c.who, x, y - q * .32, { f: 'I', s: q * .6, c: C.gray, a: 'c', max: w - q * .5 });
    });
  };
  // What meets a need in a city: a piece with a picture, or the ground itself.
  var meetsIt = function (c, n) {
    return c.places.concat(c.treeKinds, c.vehicles, c.people).filter(function (p) { return p.needs.indexOf(n) >= 0; })[0] || (c.met[n] ? { ground: c.met[n].code, name: c.met[n].name } : null);
  };
  // A long name on two lines: smaller, until it fits ("Forest training grove" needed three)
  var twoLines = function (ctx, name, x, y, w, s, c) { while (s > 7 && para(ctx, name, 0, 0, w, { s: s, lead: 1, dry: 1 }) > 2) s -= .3; para(ctx, name, x, y, w, { s: s, lead: 9.6, c: c }); };
  var GROUND = { water: ['#8ecbe2', '#5fa9c6'], grass: ['#a9ca82', '#7fa85a'], plaza: ['#d9d3c6', '#aaa28f'], road: ['#b3a78f', '#8e8470'] };
  var need = function (ctx, A, it, x, y, w, h) {
    if (!it.ground) return pic(ctx, A.im(it.code), x, y, w, h, false, true);
    var g = GROUND[it.ground.split('~')[1]] || GROUND.grass, cx = x + w / 2, cy = y + h / 2, r = Math.min(w / 2, h) * .9;
    shape(ctx, [[cx - r, cy], [cx, cy - r / 2], [cx + r, cy], [cx, cy + r / 2]], g[0], g[1], 1);
  };
  var head = function (ctx, W, K, title, line, right) {
    var m = 36;
    T(ctx, title, m, m + 26, { f: 'D', s: 31, c: C.ink, max: W - 2 * m - (right || 0) });
    if (line) T(ctx, line, m, m + 46, { f: 'I', s: 13.4, c: C.gray, max: W - 2 * m - (right || 0) });
    return m + (line ? 64 : 46);
  };
  var foot = function (ctx, W, H, K, n) {
    T(ctx, n, W / 2, H - 20, { f: 'N', s: 11, c: C.gray, a: 'c' });
    T(ctx, K.name, 36, H - 20, { f: 'I', s: 10.5, c: C.gray, max: W / 2 - 60 });
  };

  // ---------- The book ----------
  // Names all the way around a circle: wide or narrow spaces between the letters make it full, and a few names go around more than once.
  var ring = function (ctx, some, x, y, r, s) {
    var str = some.join('  \u00b7  ') + '  \u00b7  ', w, full = 2 * Math.PI * r, times;
    t.setFont(ctx, t.canSpell('N', str), s); w = ctx.measureText(str).width;
    times = Math.max(1, Math.round(full / (w + str.length * s * .16)));
    while (times > 1 && w * times + str.length * times * s * .04 > full) times--;
    str = new Array(times + 1).join(str);
    round(ctx, str, x, y, r, { f: 'N', s: s, c: '#fffdf6', t: Math.max(.02, (full - w * times) / str.length / s), arc: Math.PI * 2 });
  };
  var cover = function (ctx, W, H, K, A) {
    var m = 26, mid = W / 2, y = m + 70, names = K.list.map(function (c) { return c.name.toUpperCase(); }), R, cy, size = 9.4, rings, k, at = 0, r, x;
    box(ctx, m, m, W - 2 * m, H - 2 * m, 3, C.soft, null);
    ctx.strokeStyle = C.ink; ctx.lineWidth = 2.4; ctx.strokeRect(m, m, W - 2 * m, H - 2 * m);
    ctx.lineWidth = .7; ctx.strokeRect(m + 6, m + 6, W - 2 * m - 12, H - 2 * m - 12);
    [[1, 1], [-1, 1], [1, -1], [-1, -1]].forEach(function (q) { star(ctx, mid + q[0] * (mid - m - 24), H / 2 - q[1] * (H / 2 - m - 24), 8, C.accent, 4, .34); });
    T(ctx, 'The Atlas of', mid, y, { f: 'I', s: 21, c: C.accent, a: 'c' });
    y = headline(ctx, K.name, mid, y + 54, W - 2 * m - 90, { f: 'D', s: 58, two: 44, c: C.ink, a: 'c' });
    // The globe: every city of the class on it, and every name around it.
    R = Math.min((W - 2 * m - 44) / 2, (H - m - 74 - y - 18) / 2); cy = y + 22 + (H - m - 74 - y - 22) / 2;
    t.setFont(ctx, 'N', size);
    var wide = names.reduce(function (n, s) { return n + ctx.measureText(s + '   \u00b7   ').width + s.length * size * .1; }, 0), room = 2 * Math.PI * (R - 9) * .985;
    rings = Math.max(1, Math.min(4, Math.ceil(wide / room / 1.12)));
    disc(ctx, mid, cy, R + 5, C.deep); disc(ctx, mid, cy, R + 2.4, null, '#e6c98a', .9);
    for (k = 0; k < rings; k++) {
      var some = names.slice(at, at = Math.round(names.length * (k + 1) / rings));
      ring(ctx, some, mid, cy, R - 9 - k * 13.5, size);
    }
    r = R - 9 - rings * 13.5 + 3;
    disc(ctx, mid, cy, r + 3, '#e6c98a');
    ctx.save(); ctx.beginPath(); ctx.arc(mid, cy, r, 0, Math.PI * 2); ctx.closePath(); ctx.clip();
    if (A.globe) ctx.drawImage(A.globe, mid - r, cy - r, 2 * r, 2 * r);
    ctx.restore();
    x = [count(K.list.length, 'city', 'cities'), K.teacher, K.month].filter(Boolean);
    T(ctx, x[0] + ' built by our class', mid, H - m - 42, { f: 'I', s: 17, c: C.ink, a: 'c' });
    T(ctx, x.slice(1).join('  \u00b7  '), mid, H - m - 21, { f: 'N', s: 10, c: C.accent, a: 'c', t: .14, up: 1, max: W - 2 * m - 90 });
  };
  var globeRoom = function (W, H, K) {      // how big the globe is painted, in points: its middle circle at the most
    return Math.min((W - 96) / 2, (H - 240) / 2) * 2;
  };
  var PER = 24;
  var contents = function (some, first) {
    return function (ctx, W, H, K, A) {
      var m = 36, w = W - 2 * m, y = first ? head(ctx, W, K, 'The cities in this atlas', 'Every one of them was built by someone in our class.') : head(ctx, W, K, 'More of our cities');
      var most = Math.min(PER, K.list.length), cols = most <= 4 ? 2 : most <= 15 ? 3 : 4, rows = Math.max(2, Math.ceil(most / cols)), cw = w / cols, ch = Math.min(cw * 1.1, (H - 42 - y) / rows);
      some.forEach(function (c, n) {
        var x = m + n % cols * cw, im = A.small[c.id], bw = cw - 10, bh = Math.min(ch - 44, bw * .68), yy = y + Math.floor(n / cols) * (bh + 44), k;
        box(ctx, x + 5, yy, bw, bh, 7, c.look.soft, null);
        if (im) { k = Math.min((bw - 12) / im.width, (bh - 10) / im.height); ctx.drawImage(im, x + 5 + (bw - im.width * k) / 2, yy + bh - 4 - im.height * k, im.width * k, im.height * k); }
        T(ctx, c.name, x + cw / 2, yy + bh + 16, { f: 'D', s: 14, c: c.look.ink, a: 'c', max: bw });
        T(ctx, (c.who ? c.who + ' \u00b7 ' : '') + 'page ' + c.page, x + cw / 2, yy + bh + 31, { s: 11.6, c: C.gray, a: 'c', max: bw });
      });
    };
  };
  var mapPage = function (ctx, W, H, K, A) {
    var m = 36, w = W - 2 * m - 18, x = m + 18, y = head(ctx, W, K, 'Where our cities stand', 'A letter and a number find every city.') + 16, p = A.plan, k = w / p.W, h = p.H * k, i, xx, yy;
    ctx.save(); clipTo(ctx, x, y, w, h, 4); ctx.drawImage(A.map, x, y, w, h); ctx.restore();
    ctx.save(); ctx.translate(x, y); ctx.scale(k, k);
    for (i = 0; i <= 2 * K.k - 1; i++) { xx = p.ox + (i + .5) * p.P; if (i && i < 2 * K.k - 1) rule(ctx, xx, 0, xx, p.H, 'rgba(255,255,255,.62)', .8 / k, [3 / k, 3 / k]); }
    for (i = 0; i < p.rows; i++) { yy = p.oy + (.5 + (i + .5) / 2) * p.P; if (i < p.rows - 1) rule(ctx, 0, yy, p.W, yy, 'rgba(255,255,255,.62)', .8 / k, [3 / k, 3 / k]); }
    ctx.restore();
    ctx.save(); ctx.translate(x, y); signs(ctx, K, { P: p.P * k, ox: p.ox * k, oy: p.oy * k }, { least: 8, most: 15 }); ctx.restore();
    ctx.strokeStyle = C.ink; ctx.lineWidth = 1.4; ctx.strokeRect(x, y, w, h);
    for (i = 1; i < 2 * K.k; i++) T(ctx, ABC.charAt(i - 1), x + (p.ox + i * p.P) * k, y - 6, { f: 'N', s: 11.5, c: C.ink, a: 'c' });
    for (i = 0; i < p.rows; i++) T(ctx, i + 1, x - 10, y + (p.oy + (.5 + i / 2) * p.P) * k + 4, { f: 'N', s: 11.5, c: C.ink, a: 'c' });
    // The list: A to Z, with the square and the page.
    y += h + 30;
    var az = K.list.slice().sort(function (a, b) { return a.name.localeCompare(b.name); }), cols = az.length > 36 ? 4 : az.length > 8 ? 3 : 2, rows = Math.ceil(az.length / cols), cw = (W - 2 * m + 18) / cols, lead = Math.min(22, (H - 44 - y) / rows), s = Math.min(13.2, lead * .78);
    az.forEach(function (c, n) {
      var cx = m + Math.floor(n / rows) * cw, cy = y + n % rows * lead, b = T(ctx, c.sq + (cols < 4 ? ' \u00b7 p. ' + c.page : ''), cx + cw - 18, cy, { f: 'N', s: s * .82, c: C.accent, a: 'r' }), a = T(ctx, c.name, cx, cy, { s: s, max: cw - 30 - b.w });
      if (cw - 28 - a.w - b.w > 8) rule(ctx, cx + a.w + 5, cy - 2, cx + cw - 18 - b.w - 5, cy - 2, C.line, .7, [.8, 2.6]);
    });
    y += rows * lead;
    if (H - 40 - y > 84) t.compass(ctx, W / 2, y + (H - 44 - y) / 2, Math.min(34, (H - 44 - y) / 2 - 18), { look: C.look });
  };
  // One question to write about on every page, so that no two students near each other get the same one.
  var WRITE = [
    'Take a visitor on a walk through {c}. What do they see first?', 'It is early morning in {c}. Who is awake, and what are they doing?', 'What is the best place in {c} to sit and talk? Why?',
    'You may add one more building to {c}. What is it, and where does it stand?', 'Write a postcard home from {c}.', 'Close your eyes in {c}. What do you hear? What do you smell?',
    'How do people in {c} get from their homes to work or to school?', 'What would make {c} easier for a grandmother with a walking stick?', 'What does {c} do well? What does it still need?',
    'Make one rule for everyone in {c}. Why is it a good rule?', 'What happens in {c} on its best day of the year?', 'Why would someone move to {c}?', 'A storm is coming. How does {c} get ready?', 'What will {c} look like in fifty years?'
  ], WALK = ['Which place in this city would you walk to first? Why?', 'Who do you meet on the way through this city? What do they tell you?'];
  var cityPage = function (c, style) {
    return function (ctx, W, H, K, A) {
      var m = 36, w = W - 2 * m, L = c.look, sq = 58, extra = Math.max(0, H - 792), ph = 262 + extra * .6, y = m + 27, k, x, im = A.big[c.id];
      // Its name, who built it, and its square on the map
      T(ctx, c.name, m, y, { f: 'D', s: 38, c: L.ink, max: w - sq - 16 });
      if (c.who) T(ctx, c.made + c.who, m, y + 21, { f: 'I', s: 15.5, c: L.accent, max: w - sq - 16 });
      else { var q = T(ctx, c.made, m, y + 21, { f: 'I', s: 15.5, c: L.accent }); rule(ctx, m + q.w + 6, y + 23, m + q.w + 190, y + 23, L.accent, .8); }
      box(ctx, W - m - sq, m - 5, sq, 50, 8, L.deep); T(ctx, c.sq, W - m - sq / 2, m + 23, { f: 'D', s: 25, c: '#fff', a: 'c' }); T(ctx, 'on the map', W - m - sq / 2, m + 37, { f: 'S', s: 9.8, c: '#fff', a: 'c', max: sq - 6 });
      // The city
      y = m + 60;
      if (im && style === 'lines') {
        k = Math.min((w - 12) / im.width, (ph - 12) / im.height);
        ctx.drawImage(im, m + (w - im.width * k) / 2, y + (ph - im.height * k) / 2, im.width * k, im.height * k);
        box(ctx, m, y, w, ph, 8, null, C.line, 1);
      } else if (im) { ctx.save(); clipTo(ctx, m, y, w, ph, 8); ctx.drawImage(im, m, y, w, ph); ctx.restore(); }
      y += ph + 8;
      // Its numbers
      var nums = [[c.buildings, 'buildings', 'building'], [c.trees, 'trees', 'tree'], [c.neighbors, 'neighbors', 'neighbor'], [c.wheels, 'on the move'], [c.roads, 'road squares', 'road square'], [c.water, 'water squares', 'water square']].filter(function (n) { return n[0]; }), nw = w / nums.length;
      nums.forEach(function (n, i) {
        x = m + (i + .5) * nw;
        T(ctx, n[0], x, y + 23, { f: 'D', s: 25, c: L.ink, a: 'c' }); T(ctx, n[0] === 1 && n[2] || n[1], x, y + 38, { s: 12, c: C.gray, a: 'c', max: nw - 6 });
        if (i) rule(ctx, m + i * nw, y + 6, m + i * nw, y + 36, C.line, .7);
      });
      y += 62;
      // The ten needs, each with what meets it
      T(ctx, 'What people need', m, y, { f: 'D', s: 17, c: L.accent }); T(ctx, c.missing.length ? c.score + ' of ' + NEEDS.length + ' are here. Draw the rest in the empty ' + (c.missing.length === 1 ? 'box.' : 'boxes.') : 'All ten are here.', W - m, y, { f: 'I', s: 12.4, c: C.gray, a: 'r' });
      y += 9;
      NEEDS.forEach(function (n, i) {
        var it = meetsIt(c, n), cw = w / 5, cx = m + i % 5 * cw, cy = y + Math.floor(i / 5) * 43;
        if (it) box(ctx, cx + 1.5, cy, cw - 3, 40, 5, L.soft, null);
        else { ctx.setLineDash([3.2, 2.6]); box(ctx, cx + 1.5, cy, cw - 3, 40, 5, '#fff', L.accent, 1); ctx.setLineDash([]); }
        if (it) { need(ctx, A, it, cx + 5, cy + 3, 37, 34); T(ctx, SHORT[n], cx + 46, cy + 16, { f: 'D', s: 11.4, c: L.ink, max: cw - 51 }); t.setFont(ctx, 'S', 10.4); if (ctx.measureText(it.name).width > (cw - 51) * 1.12) twoLines(ctx, it.name, cx + 46, cy + 26.5, cw - 49, 9.2, C.gray); else T(ctx, it.name, cx + 46, cy + 30, { s: 10.4, c: C.gray, max: cw - 51 }); }
        else T(ctx, SHORT[n] + '?', cx + cw - 8, cy + 14, { f: 'D', s: 11.4, c: L.accent, a: 'r', max: cw - 51 });
      });
      y += 2 * 43 + 14;
      // A landmark, with something true about it, and the city on the class map
      var mw = 116, mh = mw * A.plan.H / A.plan.W, right = 216, best = c.places.filter(function (p) { return p.line; })[0] || c.top, tw = w - right - 98;
      box(ctx, m, y, 84, 84, 6, L.soft, null); pic(ctx, A.im(best.code), m + 6, y + 6, 72, 72, false, true);
      T(ctx, best.name, m + 94, y + 14, { f: 'D', s: 15.5, c: L.ink, max: tw });
      if (best.line) para(ctx, best.line, m + 94, y + 30, tw, { s: 11.8, lead: 14.6, most: 4, c: '#333a47' });
      x = W - m - mw;
      if (A.map) { ctx.drawImage(A.map, x, y, mw, mh); ctx.strokeStyle = C.ink; ctx.lineWidth = .8; ctx.strokeRect(x, y, mw, mh); k = mw / A.plan.W; disc(ctx, x + (A.plan.ox + c.spot[0] * A.plan.P) * k, y + (A.plan.oy + (.45 + c.spot[1] / 2) * A.plan.P) * k, Math.max(6, A.plan.P * k * .62), null, '#d0452b', 2.2); }
      if (c.next.length) {
        T(ctx, 'Next door', x - 9, y + 13, { f: 'D', s: 13.5, c: L.ink, a: 'r' });
        c.next.slice(0, 4).forEach(function (d, i) { T(ctx, d.name, x - 9, y + 29 + i * 15, { s: 11.4, c: '#333a47', a: 'r', max: right - mw - 14 }); });
      }
      y += 84 + 25;
      // In the student's own words
      var ask = c.heaven ? WALK[c.id % 2] : WRITE[c.id % WRITE.length].replace('{c}', c.name);
      T(ctx, 'In my own words', m, y, { f: 'D', s: 17, c: L.accent });
      y = para(ctx, ask, m, y + 18, w, { f: 'I', s: 13.4, lead: 17, c: '#333a47' }) + 6;
      while (y < H - 38) { rule(ctx, m, y, W - m, y, '#a3a9b5', .6); y += 22; }
      foot(ctx, W, H, K, c.page);
    };
  };
  var RECORDS = [['trees', 'Most trees', 'trees'], ['buildings', 'Most buildings', 'buildings'], ['neighbors', 'Most neighbors', 'neighbors'], ['worlds', 'Most worlds in one city', 'worlds'], ['kinds', 'Most kinds of places', 'different places'],
    ['green', 'Greenest for its size', 'trees on 100 squares'], ['wheels', 'Most on the move', 'on the move'], ['water', 'Most water', 'squares of water'], ['need-homes', 'Most homes', 'homes'], ['need-food', 'Most places for food', 'places for food'],
    ['roads', 'Longest streets', 'squares of road'], ['need-learn', 'Most places to learn', 'places to learn'], ['need-meet', 'Most places to meet', 'places to meet'], ['need-nature', 'Most places for nature', 'places for nature'],
    ['need-safety', 'Safest city', 'places for safety'], ['need-health', 'Healthiest city', 'places for health'], ['need-work', 'Most places to work', 'places to work'], ['free', 'Most room for new ideas', 'free squares']];
  var recordsOf = function (K) {
    var all = RECORDS.map(function (r) { return { r: r, b: top(K, r[0]) }; }).filter(function (x) { return x.b && (x.b.most > 1 || K.list.length < 3) && x.b.who.length <= Math.max(2, K.list.length / 3); }), held = {}, some = [], most;
    for (most = 1; most <= 8 && some.length < 8; most++) all.forEach(function (x) {
      var c = x.b.who.filter(function (c) { return (held[c.id] || 0) < most; })[0];
      if (x.done || !c || some.length > 7) return;
      x.done = 1; held[c.id] = (held[c.id] || 0) + 1; some.push({ r: x.r, most: x.b.most, who: [c].concat(x.b.who.filter(function (d) { return d !== c; })) });
    });
    return some;
  };
  var records = function (ctx, W, H, K, A) {
    var m = 36, w = W - 2 * m, y = head(ctx, W, K, 'Our record holders', 'Counted on the maps, square by square.'), cw = w / 2, some = recordsOf(K), ch = (H - 40 - y) / 4;
    some.forEach(function (x, n) {
      var c = x.who[0], cx = m + n % 2 * cw + (n % 2 ? 6 : 0), cy = y + Math.floor(n / 2) * ch, bw = cw - 6, bh = ch - 12, im = A.small[c.id], iw = Math.min(bw * .52, (bh - 40) * 1.7), ih, more = x.who.length - 1;
      box(ctx, cx, cy, bw, bh, 8, c.look.soft, null);
      T(ctx, x.r[1], cx + 14, cy + 24, { f: 'D', s: 17, c: c.look.accent, max: bw - 24 });
      if (im) { ih = iw * im.height / im.width; ctx.drawImage(im, cx + bw - iw - 8, cy + bh - ih - 8, iw, ih); }
      T(ctx, x.most, cx + 14, cy + 67, { f: 'D', s: 42, c: c.look.ink }); T(ctx, x.r[2], cx + 14, cy + 83, { s: 12, c: C.gray, max: bw - iw - 24 });
      T(ctx, c.name, cx + 14, cy + bh - 25, { f: 'D', s: 15, c: c.look.ink, max: bw - iw - 26 });
      T(ctx, (c.who ? c.who + ', ' : '') + 'page ' + c.page, cx + 14, cy + bh - 10, { s: 11.4, c: C.gray, max: bw - iw - 26 });
      if (more) T(ctx, more === 1 ? 'and ' + x.who[1].name : 'and ' + word(more) + ' more', cx + bw - 12, cy + 43, { f: 'I', s: 11.4, c: C.gray, a: 'r', max: bw * .56 });
    });
  };
  // What stands where: a real index, with letters and page numbers.
  var indexRows = function (K) {
    var by = {}, rows = [], last = '';
    K.list.forEach(function (c) { c.all.forEach(function (p) { if (/building-materials$/.test(p.code)) return; var n = cap(p.name.replace(/^The /, '')); (by[n] = by[n] || []); if (by[n].indexOf(c.page) < 0) by[n].push(c.page); }); });
    Object.keys(by).sort(function (a, b) { return a.localeCompare(b); }).forEach(function (n) { var l = n.charAt(0).toUpperCase(); if (l !== last) { rows.push([l]); last = l; } rows.push([n, by[n].length > 7 ? '' : by[n].join(', '), 'in ' + count(by[n].length, 'city', 'cities')]); });
    return rows;
  };
  var INDEX = { lead: 15.4, least: 13.9, cols: 3 };
  var indexPages = function (K, W, H) {
    var rows = indexRows(K), room = H - 36 - 104, per = Math.floor(room / INDEX.lead), close = Math.floor(room / INDEX.least), pages = [], cols, lead, many, k;
    // Columns of at most so many lines; a letter never stands alone at the foot of one.
    var inCols = function (most) {
      var out = [], k = 0, n;
      while (k < rows.length) { n = Math.min(most, rows.length - k); if (k + n < rows.length && rows[k + n - 1].length === 1) n--; out.push(rows.slice(k, k + n)); k += n; }
      return out;
    };
    many = Math.ceil(inCols(per).length / INDEX.cols);
    // Just a few lines on the last page: all lines a little closer, and one page less.
    if (many > 1 && inCols(close).length <= (many - 1) * INDEX.cols) { many--; per = close; }
    while (per > 6 && inCols(per - 1).length <= many * INDEX.cols) per--;   // then all columns the same height
    cols = inCols(per); lead = Math.min(INDEX.lead, room / per);
    for (k = 0; k < cols.length; k += INDEX.cols) pages.push(cols.slice(k, k + INDEX.cols));
    return pages.map(function (some, at) {
      return function (ctx, W, H, K) {
        var m = 36, cw = (W - 2 * m + 16) / INDEX.cols, y0 = at ? head(ctx, W, K, 'Index, continued') : head(ctx, W, K, 'Index', 'Find a place, a person or a cart, and the pages where it stands.');
        some.forEach(function (rows, n) {
          var x = m + n * cw, w = cw - 16;
          rows.forEach(function (r, i) {
            var y = y0 + 10 + i * lead;
            if (r.length === 1) return T(ctx, r[0], x, y, { f: 'D', s: 14, c: C.accent });
            // A long name with many pages: "in 5 cities" instead, so that both stay readable.
            t.setFont(ctx, 'S', 9.6); var wide = ctx.measureText(r[0]).width; t.setFont(ctx, 'S', 10.8);
            var b = T(ctx, r[1] && wide + 8 + ctx.measureText(r[1]).width <= w ? r[1] : r[2], x + w, y, { s: 10.8, c: C.gray, a: 'r', max: w * .56 }), a = T(ctx, r[0], x, y, { s: 11.4, max: w - b.w - 8 });
            if (w - a.w - b.w > 14) rule(ctx, x + a.w + 4, y - 2, x + w - b.w - 4, y - 2, C.line, .6, [.8, 2.6]);
          });
        });
      };
    });
  };
  var makers = function (ctx, W, H, K) {
    var m = 26, mid = W / 2, n = K.list.length, cols = n > 20 ? 3 : 2, rows = Math.ceil(n / cols), w = W - 2 * m - 60, cw = w / cols, y = m + 74, step = Math.min(58, (H - m - 74 - y - 40) / rows), k;
    ctx.strokeStyle = C.ink; ctx.lineWidth = 2.4; ctx.strokeRect(m, m, W - 2 * m, H - 2 * m); ctx.lineWidth = .7; ctx.strokeRect(m + 6, m + 6, W - 2 * m - 12, H - 2 * m - 12);
    T(ctx, 'The people who made this atlas', mid, y, { f: 'D', s: 27, c: C.ink, a: 'c', max: w });
    T(ctx, 'Sign on your line.', mid, y + 20, { f: 'I', s: 13.4, c: C.gray, a: 'c' });
    y += 40;
    K.list.forEach(function (c, i) {
      var x = m + 30 + Math.floor(i / rows) * cw, yy = y + (i % rows + 1) * step;
      rule(ctx, x + 6, yy - 12, x + cw - 10, yy - 12, C.ink, .7);
      T(ctx, (c.who ? c.who + ', ' : '') + c.name, x + 6, yy, { s: Math.min(11, step * .33), c: C.gray, max: cw - 18 });
    });
    k = [K.name, K.teacher, K.month].filter(Boolean).join('  \u00b7  ');
    T(ctx, k, mid, H - m - 40, { f: 'N', s: 10, c: C.accent, a: 'c', t: .12, max: w });
    T(ctx, 'Made with City Builder at atlasofcities.org', mid, H - m - 22, { s: 11, c: C.gray, a: 'c' });
  };
  // Pages that fill the booklet up to whole sheets: something to do on each.
  var fill = [
    function (ctx, W, H, K) {
      var m = 36, y = head(ctx, W, K, 'Plan your next city', 'Sketch it here first. Every diamond is one square of land.'), n = 6, w = W - 2 * m, h = w / 2, x0 = W / 2, k, y0 = y + 22;
      for (k = 0; k <= n; k++) { rule(ctx, x0 - k * w / 2 / n, y0 + k * h / 2 / n, x0 + (n - k) * w / 2 / n, y0 + (n + k) * h / 2 / n, '#8f97a6', .8); rule(ctx, x0 + k * w / 2 / n, y0 + k * h / 2 / n, x0 - (n - k) * w / 2 / n, y0 + (n + k) * h / 2 / n, '#8f97a6', .8); }
      y = y0 + h + 34;
      T(ctx, 'Its name', m, y, { f: 'D', s: 15, c: C.accent }); rule(ctx, m + 72, y + 2, W - m, y + 2, C.ink, .7);
      y += 34; T(ctx, 'What people will need', m, y, { f: 'D', s: 15, c: C.accent }); y += 24;
      NEEDS.forEach(function (q, i) { var x = m + i % 2 * w / 2, yy = y + Math.floor(i / 2) * 29; ctx.strokeStyle = C.ink; ctx.lineWidth = .9; ctx.strokeRect(x, yy - 10, 11, 11); T(ctx, data.needs[q], x + 18, yy, { s: 12.6 }); rule(ctx, x + 118, yy + 2, x + w / 2 - 14, yy + 2, '#a3a9b5', .6); });
    },
    function (ctx, W, H, K) { var m = 36, y = head(ctx, W, K, 'What we learned', 'Three things about cities that we know now.') + 24; while (y < H - 38) { rule(ctx, m, y, W - m, y, '#a3a9b5', .6); y += 26; } },
    function (ctx, W, H, K) { var m = 36, y = head(ctx, W, K, 'Notes from our readers', 'Did you like our cities? Write to the class here.') + 24; while (y < H - 38) { rule(ctx, m, y, W - m, y, '#a3a9b5', .6); y += 26; } }
  ];

  // ---------- The wall map ----------
  // How many sheets, and which way they lie: [across, down, on their side].
  var sheetsFor = function (n) { return n <= 8 ? [2, 2, true] : n <= 20 ? [3, 2, false] : n <= 40 ? [3, 3, true] : [4, 3, true]; };
  var EDGE = 28;
  var wall = function (K, A, o, W, H) {
    var s = sheetsFor(K.list.length), pw = s[2] ? H : W, ph = s[2] ? W : H, iw = pw - 2 * EDGE, ih = ph - 2 * EDGE, w = iw * s[0], h = ih * s[1], p = planOf(K, w, h, 118, 620), k = o.print ? (K.list.length > 40 ? 150 : 200) / 72 * o.print : .9, out = [], i, j;
    var pics = [], loading = null, load = function () {
      var px = 1.8 * p.P * k;
      return (loading = loading || each(K.list, 3, function (c) { return (px <= 660 || !o.print ? A.little(c) : art.paint(c.st, Math.min(1500, Math.ceil(px)), px / c.n > 170, false, true)).then(function (cv) { pics[c.id] = cv; }); }));
    };
    var sign = function (ctx) {
      signs(ctx, K, p, { who: true, most: 34 });
      var name = 'The Cities of ' + K.name, line = count(K.list.length, 'city', 'cities') + '  \u00b7  ' + K.month, tw, s0 = 60;
      t.setFont(ctx, t.canSpell('D', name), s0); tw = ctx.measureText(name).width; if (tw > w - 260) { s0 *= (w - 260) / tw; tw = w - 260; }
      box(ctx, w / 2 - tw / 2 - 46, 24, tw + 92, 104, 14, '#fffdf6', C.ink, 2.4); box(ctx, w / 2 - tw / 2 - 40, 30, tw + 80, 92, 10, null, C.accent, 1);
      T(ctx, name, w / 2, 24 + 62, { f: 'D', s: s0, c: C.ink, a: 'c' }); T(ctx, line, w / 2, 24 + 88, { f: 'N', s: 12.5, c: C.accent, a: 'c', t: .16, up: 1 });
    };
    for (j = 0; j < s[1]; j++) for (i = 0; i < s[0]; i++) (function (i, j) {
      var no = j * s[0] + i + 1, last = no === s[0] * s[1], cv = null;
      out.push({ w: pw, h: ph,
        before: function () { return cv ? Promise.resolve() : Promise.all([kit.ready(), load()]).then(function () { return mapPart(K, p, i * iw, j * ih, iw, ih, k, pics); }).then(function (x) { cv = x; cv.once = true; }); },
        after: function () { cv = null; if (last) { pics = []; loading = null; } },
        draw: function (ctx) {
          var e = EDGE, tag = { f: 'N', s: 7.4, c: '#6b7280' };
          ctx.drawImage(cv, e, e, iw, ih);
          ctx.save(); ctx.beginPath(); ctx.rect(e, e, iw, ih); ctx.clip(); ctx.translate(e - i * iw, e - j * ih); sign(ctx); ctx.restore();
          if (i) rule(ctx, e, 6, e, ph - 6, '#4b5563', .7, [5, 3]); if (j) rule(ctx, 6, e, pw - 6, e, '#4b5563', .7, [5, 3]);
          var how = i || j ? 'Cut along the dashed line' + (i && j ? 's' : '') + ', then glue this sheet onto ' + (i ? 'number ' + (no - 1) : 'number ' + (no - s[0])) + (i && j ? ' and number ' + (no - s[0]) : '') + '.' : 'Start here. The next sheets are glued onto the white edges.';
          T(ctx, 'Sheet ' + no + ' of ' + s[0] * s[1] + '.  ' + how, e + 6, ph - e + 10.5, tag);
        } });
    })(i, j);
    out.grid = s;
    var all = null;
    out.whole = { w: w, h: h, before: function () { return all ? Promise.resolve() : Promise.all([kit.ready(), load()]).then(function () { return mapPart(K, p, 0, 0, w, h, 1500 / w, pics); }).then(function (x) { all = x; }); }, after: function () {}, draw: function (ctx) { ctx.drawImage(all, 0, 0, w, h); sign(ctx); } };
    return out;
  };
  // Runs a job for every item, a few at a time.
  var each = function (items, most, job) {
    var next = 0, lane = function () { var k = next++; return k < items.length ? job(items[k], k).then(lane) : Promise.resolve(); }, lanes = [];
    while (lanes.length < most) lanes.push(lane());
    return Promise.all(lanes);
  };

  // ---------- The awards: one for every student, each different, each true ----------
  // [what is counted, the name of the award, why: {n} the number, {c} the city]
  var BEST = [
    ['trees', 'The Green Thumb Award', 'No city in our class has more trees. {c} has {n}.', 74, 'trees'], ['buildings', 'The Master Builder Award', 'No city in our class has more buildings. {c} has {n}.', 74, 'buildings'],
    ['neighbors', 'The Good Neighbor Award', 'No city in our class has more people outside. {c} has {n}.', 72, 'neighbors'], ['wheels', 'The On the Move Award', 'No city in our class has more traffic. {n} are on the way in {c}.', 66, 'on the move'],
    ['water', 'The Waterside Award', 'No city in our class has more water. {c} has {n} squares of it.', 66, 'squares'], ['roads', 'The Road Builder Award', 'No city in our class has longer streets. {c} has {n} squares of road.', 58, 'squares'],
    ['kinds', 'The Bright Ideas Award', 'No city in our class has more different places. {c} has {n}.', 72, 'places'], ['worlds', 'The World Traveler Award', 'No city in our class brings more worlds together. {c} has places from {n}.', 76, 'worlds'],
    ['green', 'The Greenest City Award', 'For its size, no city in our class has more trees: {n} on every 100 squares.', 60, 'on 100'], ['size', 'The Big Dreamer Award', 'No city in our class covers more land. {c} is {n} squares wide.', 40, 'wide'],
    ['need-homes', 'The Warm Welcome Award', 'No city in our class has more homes. {c} has {n}.', 64, 'homes'], ['need-food', 'The Full Table Award', 'No city in our class has more places for food. {c} has {n}.', 62, 'for food'], ['need-learn', 'The Curious Mind Award', 'No city in our class has more places to learn. {c} has {n}.', 66, 'to learn'],
    ['need-meet', 'The Town Square Award', 'No city in our class has more places to meet. {c} has {n}.', 62, 'to meet'], ['need-work', 'The Busy Hands Award', 'No city in our class has more places to work. {c} has {n}.', 58, 'to work'], ['need-health', 'The Good Health Award', 'No city in our class has more places that keep people healthy. {c} has {n}.', 60, 'for health'],
    ['need-safety', 'The Safe and Sound Award', 'No city in our class has more places that keep people safe. {c} has {n}.', 62, 'for safety'], ['need-lead', 'The Good Leader Award', 'No city in our class has more places for its leaders. {c} has {n}.', 54, 'to lead'], ['need-nature', 'The Fresh Air Award', 'No city in our class has more places for nature. {c} has {n}.', 52, 'for nature']
  ];
  // The best way to give everyone one award (rows: cities, columns: awards; the Hungarian method). → the award of each city
  var match = function (value) {
    var n = value.length, m = value[0].length, INF = 1e9, u = [], v = [], p = [], way = [], i, j;
    for (i = 0; i <= n; i++) u[i] = 0;
    for (j = 0; j <= m; j++) { v[j] = 0; p[j] = 0; way[j] = 0; }
    for (i = 1; i <= n; i++) {
      var least = [], used = [], j0 = 0, j1, i0, delta, cur;
      for (j = 0; j <= m; j++) { least[j] = INF; used[j] = false; }
      p[0] = i;
      do {
        used[j0] = true; i0 = p[j0]; delta = INF; j1 = 0;
        for (j = 1; j <= m; j++) if (!used[j]) { cur = -value[i0 - 1][j - 1] - u[i0] - v[j]; if (cur < least[j]) { least[j] = cur; way[j] = j0; } if (least[j] < delta) { delta = least[j]; j1 = j; } }
        for (j = 0; j <= m; j++) if (used[j]) { u[p[j]] += delta; v[j] -= delta; } else least[j] -= delta;
        j0 = j1;
      } while (p[j0] !== 0);
      do { j1 = way[j0]; p[j0] = p[j1]; j0 = j1; } while (j0);
    }
    var out = [];
    for (j = 1; j <= m; j++) if (p[j]) out[p[j] - 1] = j - 1;
    return out;
  };
  var awards = function (K) {
    if (K.awards) return K.awards;
    var N = K.list.length, cols = [], add = function (who, a, worth) { cols.push({ who: who, a: a, worth: worth }); }, by = {};
    BEST.forEach(function (b) {
      var f = MEASURES[b[0]], best = top(K, b[0]);
      if (!best || (best.who.length > Math.max(1, N / 3)) || (b[0] === 'worlds' && best.most < 3) || best.most < 2) return;
      add(best.who.map(function (c) { return c.id; }), function (c) { return { name: b[1], why: b[2].replace('{n}', b[0] === 'worlds' ? word(best.most) + ' of them' : best.most).replace('{c}', c.name), n: best.most, unit: b[4] }; }, b[3] - (best.who.length > 1 ? 14 : 0) + (best.most > 1.4 * second(K, f) ? 8 : 0));
    });
    var full = K.list.filter(function (c) { return !c.missing.length; });
    if (full.length && full.length < Math.max(2, N * .7)) add(full.map(function (c) { return c.id; }), function (c) { return { name: 'The Ten Needs Award', why: 'Everyone in ' + c.name + ' has all ten things a city needs, from clean water to nature.', n: 10, unit: 'needs' }; }, 63);
    K.list.forEach(function (c) { c.places.concat(c.vehicles).forEach(function (p) { (by[p.name] = by[p.name] || { p: p, in: [] }).in.push(c.id); }); });
    Object.keys(by).forEach(function (n) {
      var x = by[n], p = x.p, rank = data.order.indexOf(p.code), bare = n.replace(/^The /, '');
      if (N < 2 || x.in.length > Math.max(1, N / 3) || DULL.test(p.code)) return;
      add(x.in, function (c) {
        return { name: 'The ' + titled(bare) + ' Award', why: x.in.length > 1 ? 'Only ' + word(x.in.length) + ' of our ' + N + ' cities have ' + thing(n) + '. ' + c.name + ' is one of them.' : c.name + ' is the only city in our class with ' + thing(n) + '.', piece: p.code };
      }, 50 + (rank >= 0 ? 22 - rank * .2 : p.kind === 'v' ? 2 : 8) - (x.in.length > 1 ? 16 + 2 * x.in.length : 0));
    });
    var value = K.list.map(function (c) {
      return cols.map(function (x) { return x.who.indexOf(c.id) >= 0 ? x.worth : -1e5; }).concat(K.list.map(function (d) { return d === c ? 5 : -1e5; }));
    });
    var got = match(value);
    return (K.awards = K.list.map(function (c, i) {
      var x = cols[got[i]];
      return x ? x.a(c) : { name: 'The Founding Award', why: c.name + ' has ' + list([c.buildings ? count(c.buildings, 'building') : '', c.trees ? count(c.trees, 'tree') : '', c.free ? count(c.free, 'free square') + ' for whatever comes next' : ''].filter(Boolean)) + '.', piece: c.top.code };
    }));
  };
  var second = function (K, f) { var v = K.list.map(f).sort(function (a, b) { return b - a; }); return v[1] || 0; };
  // "a bell tower", "archery butts", "the Great Library"
  var thing = function (n) { return /^The /.test(n) ? 'the ' + n.slice(4) : /^(House of Life|Great Library|Great Sphinx|Temple of Vesta)$/.test(n) ? 'the ' + n : plural(n) ? low(n) : an(low(n)); };
  var plural = function (n) { return /^(Twin colossi|Public baths|Public art|Mission control|Archery butts|City walls|Shops with|.*materials$)/.test(n); };
  var DULL = /building-materials$|crane$|warehouse$|^(karchery-butts|kpeasant-cottage|molder-home|rlitter|rmausoleum|gstone-sledge|glifting-lever|fcargo-pod|rrecords-office)$/;
  var award = function (ctx, x, y, w, h, c, a, K, A) {
    var m = 18, L = c.look, im = A.small[c.id], mid = x + w / 2, lx = x + m + 38, lw = w * .4, rx = lx + lw + 24, rw = x + w - m - 38 - rx, cx = rx + rw / 2, mx = lx + lw - 24, my = y + 243, k;
    t.border(ctx, x + m, y + m, w - 2 * m, h - 2 * m, c);
    T(ctx, a.name, mid, y + 79, { f: 'C', s: 29, c: L.ink, a: 'c', max: w - 2 * m - 110 });
    rule(ctx, mid - 96, y + 95, mid - 13, y + 95, L.accent, .9); star(ctx, mid, y + 95, 5.4, L.accent, 4, .34); rule(ctx, mid + 13, y + 95, mid + 96, y + 95, L.accent, .9);
    // The city, with a medal: the place it gets the award for, or the number
    if (im) { k = Math.min(lw / im.width, 170 / im.height); ctx.drawImage(im, lx + (lw - im.width * k) / 2, y + 108 + (170 - im.height * k) / 2, im.width * k, im.height * k); }
    disc(ctx, mx, my, 36, '#fff', L.accent, 2.2); disc(ctx, mx, my, 31.5, L.soft, L.accent, .7);
    if (a.piece) pic(ctx, A.im(a.piece), mx - 23, my - 24, 46, 46, false, true);
    else { T(ctx, a.n, mx, my + 6, { f: 'D', s: 27, c: L.ink, a: 'c', max: 46 }); T(ctx, a.unit, mx, my + 19, { s: 9.6, c: C.gray, a: 'c', max: 50 }); }
    T(ctx, c.name, lx + lw / 2, y + 300, { f: 'D', s: 20, c: L.ink, a: 'c', max: lw });
    T(ctx, K.name, lx + lw / 2, y + 316, { f: 'I', s: 11.6, c: C.gray, a: 'c', max: lw });
    // Whose it is, and why
    T(ctx, 'goes to', cx, y + 134, { f: 'I', s: 14.4, c: C.gray, a: 'c' });
    if (c.who) T(ctx, c.who, cx, y + 183, { f: 'H', s: 46, c: L.accent, a: 'c', max: rw }); else rule(ctx, rx + 10, y + 183, rx + rw - 10, y + 183, L.ink, .8);
    para(ctx, a.why, rx, y + 219, rw, { s: 14.4, lead: 19.6, a: 'c', most: 4 });
    [[rx, K.teacher || 'Teacher'], [rx + rw * .54, 'Date']].forEach(function (q) { rule(ctx, q[0], y + 316, q[0] + rw * .46, y + 316, L.ink, .8); T(ctx, q[1], q[0] + rw * .23, y + 329, { f: 'S', s: 10.4, c: C.gray, a: 'c', max: rw * .46 }); });
  };

  // ---------- The card game ----------
  var STATS = [['buildings', 'Buildings'], ['trees', 'Trees'], ['neighbors', 'Neighbors'], ['wheels', 'On the move'], ['worlds', 'Worlds'], ['met', 'Needs met']];
  var card = function (ctx, x, y, c, K, A) {
    var w = t.CARD[0], h = t.CARD[1], L = c ? c.look : C.look, im = c && A.small[c.id], k;
    ctx.strokeStyle = '#c3c8d2'; ctx.lineWidth = .5; ctx.setLineDash([]); ctx.strokeRect(x, y, w, h);
    box(ctx, x + 8, y + 8, w - 16, h - 16, 9, L.deep, null); box(ctx, x + 13, y + 33, w - 26, h - 54, 5, '#fff', null); box(ctx, x + 13, y + 33, w - 26, 98, 5, L.soft, null);
    if (c) T(ctx, c.name, x + w / 2, y + 26, { f: 'D', s: 14.5, c: '#fff', a: 'c', max: w - 34 }); else rule(ctx, x + 26, y + 27, x + w - 26, y + 27, '#fff', .8);
    if (im) { k = Math.min((w - 38) / im.width, 88 / im.height); ctx.drawImage(im, x + (w - im.width * k) / 2, y + 127 - im.height * k, im.width * k, im.height * k); }
    STATS.forEach(function (s, n) {
      var yy = y + 146 + n * 14.6;
      if (n) rule(ctx, x + 20, yy - 10.4, x + w - 20, yy - 10.4, '#dcdfe6', .5);
      T(ctx, s[1], x + 21, yy, { s: 10.2, c: '#3c4048' });
      if (c) T(ctx, MEASURES[s[0]](c), x + w - 21, yy + .4, { f: 'D', s: 12.4, c: L.accent, a: 'r' }); else rule(ctx, x + w - 58, yy + 1, x + w - 21, yy + 1, '#a3a9b5', .5);
    });
    if (c && c.who) T(ctx, (c.heaven ? 'drawn by ' : 'built by ') + c.who, x + w / 2, y + h - 12.2, { f: 'I', s: 9, c: '#fff', a: 'c', max: w - 34 });
    if (!c) { T(ctx, 'built by', x + 24, y + h - 12.2, { f: 'I', s: 9, c: '#fff' }); rule(ctx, x + 58, y + h - 11.6, x + w - 24, y + h - 11.6, '#fff', .6); }
  };
  var ruleCard = function (ctx, x, y, K, two) {
    var w = t.CARD[0], h = t.CARD[1], yy = y + 60;
    ctx.strokeStyle = '#c3c8d2'; ctx.lineWidth = .5; ctx.strokeRect(x, y, w, h);
    box(ctx, x + 8, y + 8, w - 16, h - 16, 9, C.accent, null); box(ctx, x + 13, y + 40, w - 26, h - 53, 5, '#fffdf8', null);
    T(ctx, two ? 'With the whole class' : 'City against city', x + w / 2, y + 30, { f: 'D', s: 15, c: '#fff', a: 'c', max: w - 34 });
    (two ? ['Line up: everyone takes a card. Stand in order, from the fewest trees to the most, without talking.', 'Which city? One player hides a card. The others ask questions with yes or no and look in the atlas.', 'Sort: put all cards in groups. Let the others guess your rule.']
      : ['For 2 to 4 players. Deal all the cards. Look only at your top one.', 'Read out one number, like \u201cTrees: 12\u201d. The highest number wins all the top cards.', 'The same number? The cards go in the middle, for the next winner.', 'The winner reads next. Who has the most cards when time is up?']).forEach(function (s, n) {
      T(ctx, n + 1, x + 20, yy, { f: 'D', s: 13, c: C.accent }); yy = para(ctx, s, x + 34, yy - .6, w - 55, { s: 10, lead: 12.8 }) + 6;
    });
  };
  var cardPages = function (K, A) {
    var deck = K.list.map(function (c) { return function (ctx, x, y) { card(ctx, x, y, c, K, A); }; }), k, pages = [];
    deck.push(function (ctx, x, y) { ruleCard(ctx, x, y, K, false); }, function (ctx, x, y) { ruleCard(ctx, x, y, K, true); });
    while (deck.length % 9) deck.push(function (ctx, x, y) { card(ctx, x, y, null, K, A); });
    for (k = 0; k < deck.length; k += 9) (function (some) {
      pages.push(function (ctx, W, H) { var x0 = (W - 3 * t.CARD[0]) / 2, y0 = (H - 3 * t.CARD[1]) / 2; some.forEach(function (f, n) { f(ctx, x0 + n % 3 * t.CARD[0], y0 + Math.floor(n / 3) * t.CARD[1]); }); });
    })(deck.slice(k, k + 9));
    return pages;
  };

  // ---------- The worksheets ----------
  // Questions that only this class can answer: [question, answer, how many lines]
  var MISSING = { water: 'no clean water', homes: 'no homes', food: 'no place for food', health: 'no place that keeps people healthy', learn: 'no place to learn', lead: 'no place for their leaders', meet: 'no place to meet', work: 'no place to work', safety: 'no place that keeps people safe', nature: 'no place for nature' };
  var walkAsks = function (K) {
    var q = [], N = K.list.length, by = {}, used = {}, take = function (c) { used[c.id] = 1; return c; }, free = function (c) { return !used[c.id]; };
    K.list.forEach(function (c) { c.places.forEach(function (p) { (by[p.name] = by[p.name] || { p: p, in: [] }).in.push(c); }); });
    var rare = Object.keys(by).map(function (n) { return by[n]; }).filter(function (x) { return x.in.length === 1 && !DULL.test(x.p.code); }).sort(function (a, b) { return a.p.line.length - b.p.line.length; });
    var hides = function (p) { var n = p.name.toLowerCase().replace(/s$/, '').split(' '); return p.line && p.line.length > 30 && !n.some(function (x) { return x.length > 3 && p.line.toLowerCase().indexOf(x) >= 0; }); };
    var name = function (c) { return c.name + ' (' + c.sq + ', page ' + c.page + ')'; };
    rare.filter(function (x) { return hides(x.p); }).forEach(function (x) { if (q.length < 2 && free(x.in[0])) q.push(['Only one city has this place: \u201c' + x.p.line + '\u201d What is it, and in which city?', x.p.name + ', in ' + name(take(x.in[0]))]); });
    var a = K.list.filter(free)[Math.floor(N / 3)] || K.list[0];
    q.push(['Which city stands on square ' + a.sq + ' of the map?', name(take(a))]);
    // The city between two others
    var mid = K.list.filter(function (c) { return free(c) && c.next.length > 1; }).map(function (c) {
      var pair = null; c.next.forEach(function (d) { c.next.forEach(function (e) { if (d.id < e.id && !pair && K.list.filter(function (z) { return z.next.indexOf(d) >= 0 && z.next.indexOf(e) >= 0; }).length === 1) pair = [d, e]; }); });
      return pair && [c, pair];
    }).filter(Boolean)[0];
    if (mid) q.push(['Which city has both ' + mid[1][0].name + ' and ' + mid[1][1].name + ' next door?', name(take(mid[0]))]);
    rare.forEach(function (x) { if (q.length < 5 && free(x.in[0])) q.push(['Find the only city with ' + thing(x.p.name) + '. Who built it?', (x.in[0].who ? x.in[0].who + ', ' : '') + name(take(x.in[0]))]); });
    var odd = K.list.filter(function (c) { return free(c) && c.trees > 2 && K.list.filter(function (d) { return d.trees === c.trees; }).length === 1; })[0];
    if (odd) q.push(['Which city has exactly ' + odd.trees + ' trees?', name(take(odd))]);
    var gap = NEEDS.map(function (n) { return [n, K.list.filter(function (c) { return !c.met[n]; })]; }).sort(function (x, y) { return y[1].length - x[1].length; })[0];
    if (gap[1].length) q.push(['How many of our cities have ' + MISSING[gap[0]] + ' yet?', count(gap[1].length, 'city', 'cities') + ': ' + (gap[1].length > 8 ? gap[1].slice(0, 7).map(function (c) { return c.name; }).join(', ') + ' and ' + (gap[1].length - 7) + ' more' : list(gap[1].map(function (c) { return c.name; })))]);
    q.push(['In which city would you like to spend a day? What would you do there?', 'Your own idea', 2]);
    q.push(['What did you see in someone\u2019s city that you want to try in your own?', 'Your own idea', 2]);
    return q;
  };
  var asksPage = function (title, line, asks, start) {
    return function (ctx, W, H, K) {
      var m = 36, w = W - 2 * m, y = head(ctx, W, K, title, line, 170), n = asks.length, need = 0;
      T(ctx, 'Name', W - m - 160, m + 24, { f: 'I', s: 12.4, c: C.gray }); rule(ctx, W - m - 124, m + 26, W - m, m + 26, C.ink, .7);
      asks.forEach(function (q) { need += para(ctx, q[0], 0, 0, w - 34, { s: 13.4, lead: 17.6, dry: 1 }) + (q[2] || 1) * 23 + 4; });
      var gap = Math.min(26, Math.max(4, (H - 40 - y - 12 - need) / n));
      y += 14;
      asks.forEach(function (q, i) {
        disc(ctx, m + 10, y - 4.4, 10.5, C.deep); T(ctx, i + (start || 1), m + 10, y - .4, { f: 'N', s: 11, c: '#fff', a: 'c' });
        y = para(ctx, q[0], m + 32, y, w - 32, { s: 13.4, lead: 17.6 });
        for (var k = 0; k < (q[2] || 1); k++) { y += 6; rule(ctx, m + 32, y, W - m, y, '#a3a9b5', .6); y += 17; }
        y += 4 + gap;
      });
      foot(ctx, W, H, K, '');
    };
  };
  var answers = function (title, asks) {
    return function (ctx, W, H, K) {
      var m = 36, w = W - 2 * m, y = head(ctx, W, K, title, 'For the teacher.') + 12;
      asks.forEach(function (q, i) {
        T(ctx, i + 1, m, y, { f: 'D', s: 14, c: C.accent }); y = para(ctx, q[0], m + 24, y, w - 24, { s: 11, lead: 14, c: C.gray });
        y = para(ctx, q[1], m + 24, y + 2, w - 24, { f: 'N', s: 10.8, lead: 15, c: C.ink }) + 10;
      });
    };
  };
  // Kind words from a visitor: four on a page, to cut out and give to the builder.
  var notes = function (ctx, W, H, K) {
    var w = W / 2, h = H / 2, n;
    rule(ctx, w, 14, w, H - 14, '#8f97a6', .7, [5, 3]); rule(ctx, 14, h, W - 14, h, '#8f97a6', .7, [5, 3]);
    for (n = 0; n < 4; n++) {
      var x = n % 2 * w + 26, y = Math.floor(n / 2) * h + 28, bw = w - 52, k;
      box(ctx, x, y, bw, h - 56, 9, C.soft, C.line, .8);
      T(ctx, 'A visitor was here', x + 16, y + 30, { f: 'D', s: 20, c: C.accent, max: bw - 32 });
      T(ctx, 'To the builder of', x + 16, y + 52, { f: 'I', s: 12.4, c: C.gray }); rule(ctx, x + 112, y + 54, x + bw - 16, y + 54, C.ink, .7);
      k = (h - 56 - 104) / 3;
      ['I liked', 'I noticed', 'I wonder'].forEach(function (s, i) { var yy = y + 80 + i * k; T(ctx, s, x + 16, yy, { f: 'D', s: 14, c: C.ink }); rule(ctx, x + 84, yy + 2, x + bw - 16, yy + 2, '#a3a9b5', .6); for (var l = yy + 25; l < yy + k - 10; l += 23) rule(ctx, x + 16, l, x + bw - 16, l, '#a3a9b5', .6); });
      T(ctx, 'From', x + 16, y + h - 56 - 13, { f: 'I', s: 12.4, c: C.gray }); rule(ctx, x + 48, y + h - 56 - 11, x + bw - 16, y + h - 56 - 11, C.ink, .7);
    }
  };
  var TABLE = [['buildings', 'Buildings'], ['trees', 'Trees'], ['neighbors', 'Neighbors'], ['wheels', 'On the', 'move'], ['roads', 'Road', 'squares'], ['water', 'Water', 'squares'], ['met', 'Needs', 'met']];
  var table = function (some, first) {
    return function (ctx, W, H, K) {
      var m = 36, w = W - 2 * m, y = first ? head(ctx, W, K, 'Our cities in numbers', 'Every number was counted on the maps.') : head(ctx, W, K, 'Our cities in numbers, continued'), name = w * .27, cw = (w - name) / TABLE.length, lead = Math.min(34, (H - 44 - y - 38) / Math.max(some.length, 8)), k;
      box(ctx, m, y - 4, w, 40, 5, C.deep, null);
      T(ctx, 'City', m + 10, y + 21, { f: 'D', s: 14, c: '#fff' });
      TABLE.forEach(function (q, i) { q.slice(1).forEach(function (s, k, two) { T(ctx, s, m + name + (i + .5) * cw, y + (two.length > 1 ? 14 : 20.4) + k * 13.4, { f: 'D', s: 11, c: '#fff', a: 'c', max: cw - 5 }); }); });
      y += 36;
      some.forEach(function (c, i) {
        var yy = y + i * lead;
        if (i % 2) { ctx.fillStyle = C.soft; ctx.fillRect(m, yy, w, lead); }
        T(ctx, c.name, m + 10, yy + lead * .68, { s: Math.min(14, lead * .56), max: name - 14 });
        TABLE.forEach(function (q, j) { T(ctx, MEASURES[q[0]](c), m + name + (j + .5) * cw, yy + lead * .69, { f: 'N', s: Math.min(13, lead * .52), c: C.ink, a: 'c' }); });
      });
      for (k = 0; k <= TABLE.length; k++) rule(ctx, m + name + k * cw, y, m + name + k * cw, y + some.length * lead, C.line, .5);
      rule(ctx, m, y + some.length * lead, W - m, y + some.length * lead, C.ink, .8);
    };
  };
  var mathAsks = function (K) {
    var L = K.list, N = L.length, q = [], sum = function (f) { return L.reduce(function (n, c) { return n + f(c); }, 0); }, trees = top(K, 'trees'), some = L.slice(0, Math.min(5, N)), names = function (a) { return list(a.map(function (c) { return c.name; })); };
    if (trees) q.push(['How many trees do all our cities have together?', String(sum(MEASURES.trees))]);
    // The most of something, and how much more than the least: a thing that one city, or only a few, has the most of.
    var peak = [['neighbors', 'neighbors'], ['water', 'water squares'], ['roads', 'road squares'], ['buildings', 'buildings']].map(function (m) { var t1 = top(K, m[0]); return t1 && { what: m[1], most: t1.most, who: t1.who, low: Math.min.apply(null, L.map(MEASURES[m[0]])) }; }).filter(function (m) { return m && m.most > m.low; })
      .reduce(function (a, b) { return !a || b.who.length < a.who.length ? b : a; }, null);
    if (peak) q.push(['Which city has the most ' + peak.what + '? How many more is that than the city with the fewest?', names(peak.who) + ': ' + peak.most + '. That is ' + (peak.most - peak.low) + ' more than ' + peak.low + '.']);
    if (some.length > 2) {
      if (some.length % 2 === 0) some.pop();
      var v = some.map(MEASURES.buildings).sort(function (a, b) { return a - b; });
      q.push(['Put the number of buildings of the first ' + word(some.length) + ' cities in order. Which number is in the middle?', v.join(', ') + '. In the middle: ' + v[(v.length - 1) / 2]]);
    }
    q.push(['What is the average number of buildings in our cities? Round it to a whole number.', sum(MEASURES.buildings) + ' \u00f7 ' + N + ' = about ' + Math.round(sum(MEASURES.buildings) / N)]);
    // A part of the class that is not nothing and not everyone
    var parts = [['all ten needs', L.filter(function (c) { return !c.missing.length; }).length]].concat([5, 10, 15, 20, 25, 30, 40, 50].map(function (b) { return ['more than ' + b + ' buildings', L.filter(function (c) { return c.buildings > b; }).length]; }).sort(function (a, b) { return Math.abs(a[1] - N / 2) - Math.abs(b[1] - N / 2); }))
      .filter(function (a) { return a[1] > 0 && a[1] < N; })[0];
    if (parts) q.push(['What part of our cities has ' + parts[0] + '? Write it as a fraction.', parts[1] + ' out of ' + N + ': ' + parts[1] + '/' + N]);
    var more = [['trees', 'buildings'], ['water', 'roads'], ['trees', 'neighbors'], ['neighbors', 'trees'], ['roads', 'buildings'], ['buildings', 'roads']].map(function (m) {
      var say = { water: 'water squares', roads: 'road squares' };
      return ['In which cities are there more ' + (say[m[0]] || m[0]) + ' than ' + (say[m[1]] || m[1]) + '?', L.filter(function (c) { return MEASURES[m[0]](c) > MEASURES[m[1]](c); })];
    }).filter(function (m) { return m[1].length && m[1].length < Math.min(7, N); })[0];
    if (more) q.push([more[0], names(more[1])]);
    return q;
  };
  var graph = function (asks) {
    return function (ctx, W, H, K) {
      var m = 36, w = W - 2 * m, y = head(ctx, W, K, 'Draw it, work it out', 'You need the page with our cities in numbers.', 170), most = Math.max.apply(null, K.list.map(MEASURES.trees).concat(5)), step = most <= 12 ? 1 : most <= 24 ? 2 : most <= 60 ? 5 : 10, rows = Math.ceil(most / step), gh = Math.min(250, rows * 34), row = gh / rows, k, N = K.list.length, cols = N > 8 ? 8 : Math.max(4, N), x0 = m + 34, gw = w - 34, cw = gw / cols;
      T(ctx, 'Name', W - m - 160, m + 24, { f: 'I', s: 12.4, c: C.gray }); rule(ctx, W - m - 124, m + 26, W - m, m + 26, C.ink, .7);
      T(ctx, N > 8 ? 'Choose eight cities. Draw a bar for the trees of each one, and write its name below.' : 'Draw a bar for the trees of each city, and write its name below.', m, y + 10, { s: 12.8, max: w });
      y += 26;
      for (k = 0; k <= rows; k++) { rule(ctx, x0, y + gh - k * row, W - m, y + gh - k * row, k ? '#c2c7d1' : C.ink, k ? .6 : 1.4); T(ctx, k * step, x0 - 7, y + gh - k * row + 4, { f: 'N', s: 10.4, c: C.ink, a: 'r' }); }
      for (k = 0; k <= cols; k++) rule(ctx, x0 + k * cw, y, x0 + k * cw, y + gh + 34, k ? '#c2c7d1' : C.ink, k ? .6 : 1.4);
      ctx.save(); ctx.translate(m + 6, y + gh / 2); ctx.rotate(-Math.PI / 2); T(ctx, 'Trees', 0, 0, { f: 'D', s: 13, c: C.accent, a: 'c' }); ctx.restore();
      y += gh + 60;
      var need = 0; asks.forEach(function (q) { need += para(ctx, q[0], 0, 0, w - 34, { s: 12.8, lead: 16.4, dry: 1 }) + 25; });
      var gap = Math.max(0, Math.min(18, (H - 40 - y - need) / asks.length));
      asks.forEach(function (q, i) {
        disc(ctx, m + 9, y - 4.2, 9.6, C.deep); T(ctx, i + 1, m + 9, y - .4, { f: 'N', s: 10.4, c: '#fff', a: 'c' });
        y = para(ctx, q[0], m + 28, y, w - 28, { s: 12.8, lead: 16.4 }) + 6; rule(ctx, m + 28, y, W - m, y, '#a3a9b5', .6); y += 19 + gap;
      });
    };
  };

  // ---------- The teacher's page ----------
  var teacher = function (sheets, pages) {
    return function (ctx, W, H, K, A) {
      var m = 36, w = W - 2 * m, y = head(ctx, W, K, 'Five lessons, one atlas', 'A plan for the week, and how to print each part.') + 6;
      [['Build', 'Everyone builds a city at atlasofcities.org/play/city-builder/ and sends you the link. No accounts and no email needed.', 'one lesson'],
        ['Look and fix', 'Put the class map on the big screen. Which of the ten needs are missing? Everyone changes one thing and sends the new link.', 'one lesson'],
        ['Write', 'Print the atlas pages. Everyone writes on their own page and draws what is missing in the empty boxes. Then put the book together.', 'one lesson'],
        ['Work with the numbers', 'Use the page of numbers, the graph and the card game.', 'one lesson'],
        ['Atlas day', 'Hang up the wall map. Half of the class stands by their city, the other half walks with the question sheet and leaves notes. Change places, sign the last page of the atlas, and give out the awards.', 'one lesson']].forEach(function (s, n) {
        disc(ctx, m + 14, y + 3, 14, C.accent); T(ctx, n + 1, m + 14, y + 8.6, { f: 'D', s: 16, c: '#fff', a: 'c' });
        T(ctx, s[0], m + 40, y + 3, { f: 'D', s: 16, c: C.ink });
        y = para(ctx, s[1], m + 40, y + 19, w - 40, { s: 11.8, lead: 15.4 }) + 13;
      });
      y += 4;
      T(ctx, 'How to print', m, y, { f: 'D', s: 19, c: C.accent }); T(ctx, 'Choose \u201cActual size\u201d or 100% in the print window.', W - m, y, { f: 'I', s: 11.6, c: C.gray, a: 'r' });
      y += 12;
      var rows = [['Class atlas', pages.fold ? count(pages.book / 2, 'sheet') : count(pages.book, 'page'), pages.fold ? 'Print on both sides, \u201cflip on short edge\u201d. Fold the pile in the middle and staple it twice on the fold.' : 'Print on one side, so that everyone can write on a page of their own. Staple the left edge, or put the pages into a folder.'],
        ['Wall map', count(pages.map, 'sheet'), 'Lay the sheets out as in the picture. Cut the dashed edges, and glue each sheet onto the one before.'],
        ['Awards', count(pages.awards, 'page'), 'Thick paper looks best. Cut every page across the middle.'], ['City cards', count(pages.cards, 'page'), 'Thick paper. Print the pages once for every four players, then cut on the lines.'],
        ['Gallery walk', count(pages.walk, 'page'), 'One question sheet for everyone, and as many pages of notes as you like. The last page has the answers.'], ['Numbers', count(pages.numbers, 'page'), 'One copy for everyone. The last page has the answers.']];
      rows.forEach(function (r) {
        rule(ctx, m, y, W - m, y, C.line, .6);
        T(ctx, r[0], m, y + 17, { f: 'D', s: 13, c: C.ink }); T(ctx, r[1], m + 118, y + 17, { f: 'N', s: 10.4, c: C.accent });
        y = Math.max(y + 24, para(ctx, r[2], m + 184, y + 16, w - 184 - (r[0] === 'Wall map' ? 84 : 0), { s: 11, lead: 14 }) - 4);
        if (r[0] === 'Wall map') {
          var s = sheets, bw = 74 / s[0], bh = Math.min(bw * (s[2] ? .77 : 1.3), 40 / s[1]), bx = W - m - bw * s[0], by = y - 34, i, j;
          bw = bh / (s[2] ? .77 : 1.3); bx = W - m - bw * s[0];
          for (j = 0; j < s[1]; j++) for (i = 0; i < s[0]; i++) { ctx.fillStyle = C.soft; ctx.fillRect(bx + i * bw, by + j * bh, bw, bh); ctx.strokeStyle = C.ink; ctx.lineWidth = .7; ctx.setLineDash([]); ctx.strokeRect(bx + i * bw, by + j * bh, bw, bh); T(ctx, j * s[0] + i + 1, bx + (i + .5) * bw, by + (j + .5) * bh + 3, { f: 'N', s: 7.6, c: C.ink, a: 'c' }); }
          y = Math.max(y, by + bh * s[1] + 6);
        }
        y += 5;
      });
      T(ctx, 'For your own students, as often as you like. Made with the Class Atlas Kit, atlasofcities.org', W / 2, H - 20, { s: 9.4, c: C.gray, a: 'c', max: w });
    };
  };

  // ---------- A class, ready to draw ----------
  // The sheets of a booklet: two pages side by side, in the order in which they come together when the pile is folded.
  var fold = function (pages, W, H) {
    var n = pages.length, out = [], half = H / 2, s;
    for (s = 0; s < n / 4; s++) [[n - 1 - 2 * s, 2 * s], [2 * s + 1, n - 2 - 2 * s]].forEach(function (two) {
      var both = two.map(function (i) { return pages[i]; });
      out.push({ w: H, h: W, no: two, before: function () { return both.reduce(function (c, p) { return c.then(p.before); }, Promise.resolve()); }, after: function () { both.forEach(function (p) { p.after(); }); },
        draw: function (ctx) { both.forEach(function (p, side) { var k = half / p.w; ctx.save(); ctx.translate(side * half, (W - p.h * k) / 2); ctx.scale(k, k); p.draw(ctx); ctx.restore(); }); } });
    });
    return out;
  };
  var open = function (cities, o) {
    o = o || {};
    var K = read(cities, o), W = A4(o) ? 595 : 612, H = A4(o) ? 842 : 792, style = o.style === 'lines' ? 'lines' : 'color';
    var bookH = o.fold ? Math.round(W * W / (H / 2) * 10) / 10 : H;      // half a sheet of Letter is a little taller than a page: more room for the city
    var im = {}, little = [], parts = {}, A = { small: [], big: {}, im: function (c) { return im[c]; } };
    var nothing = function () {}, now = function () { return Promise.resolve(); };
    // Pictures, each painted when a page first needs it. little: a small one of a city, for lists, cards, awards and maps.
    A.little = function (c) {
      var keep = o.cache || {}, px = o.print ? Math.round(700 * o.print) : 520, key = px + c.code;
      return little[c.id] || (little[c.id] = (keep[key] = keep[key] || art.paint(c.st, px, false, false, true)).then(function (cv) { return (A.small[c.id] = cv); }));
    };
    var smalls = function (some) { return function () { return each(some || K.list, 3, A.little); }; };
    var pieces = function (some) { return function () { return Promise.all(some.map(function (code) { return im[code] !== undefined || /~/.test(code) ? 0 : (im[code] = null, art.loadImg(P[code].src.replace('-240.webp', '-480.webp')).then(function (i) { return i || art.loadImg(P[code].src); }).then(function (i) { im[code] = i; })); })); }; };
    var once = function (f) { var p = null; return function () { return p || (p = f()); }; };
    A.plan = planOf(K, 1000, 760, 0, 620);
    var map = once(function () { return smalls()().then(function () { return mapPart(K, A.plan, 0, 0, A.plan.W, A.plan.H, o.print ? 1.7 : .8, A.small); }).then(function (cv) { A.map = cv; }); });
    var globe = once(function () {
      var d = globeRoom(W, bookH, K), p = land.plan(K.list.length, d * .92, d * .74, 0, 620, K.k);
      p.ox += (d - p.W) / 2; p.oy += (d - p.H) / 2 + d * .01; p.W = p.H = d;
      return smalls()().then(function () { return mapPart(K, p, 0, 0, d, d, o.print ? 3 : 1.6, A.small); }).then(function (cv) {
        // Light from the upper left, and a little shade around the edge
        var ctx = cv.getContext('2d'), w = cv.width, g = ctx.createRadialGradient(w * .4, w * .36, w * .1, w / 2, w / 2, w / 2);
        ctx.setTransform(1, 0, 0, 1, 0, 0);
        g.addColorStop(0, 'rgba(255,255,255,.16)'); g.addColorStop(.55, 'rgba(255,255,255,0)'); g.addColorStop(.86, 'rgba(20,34,60,.14)'); g.addColorStop(1, 'rgba(20,34,60,.5)');
        ctx.fillStyle = g; ctx.fillRect(0, 0, w, w);
        A.globe = cv;
      });
    });
    var big = function (c) {
      return function () {
        if (A.big[c.id]) return now();
        var w = o.print ? Math.round((style === 'lines' ? 1500 : 1750) * o.print) : 1000, sharp = c.n > 5 || !o.print ? 1 : 2, ph = 262 + Math.max(0, bookH - 792) * .6;
        return art.paint(c.st, w, sharp, false, true).then(function (cv) {
          if (style !== 'lines') { A.big[c.id] = t.scene(c, cv, W - 72, ph, o.print ? 3.2 * o.print : 1.7, [12, 12, W - 96, ph - 20], false); cv.width = 1; return null; }
          return t.flat.paint(c.st, w, 1, false, true).then(function (forms) { A.big[c.id] = t.lineArt(cv, forms); cv.width = forms.width = 1; });
        }).then(function () { A.big[c.id].once = true; });
      };
    };
    var page = function (w, h, draw, needs, back) {
      return { w: w, h: h, draw: function (ctx) { draw(ctx, w, h, K, A); }, before: function () { return (needs || []).reduce(function (c, f) { return c.then(f); }, kit.ready()); }, after: back || nothing };
    };
    // Which page every city is on: the same in a full book and in a booklet.
    var lists = [], k;
    for (k = 0; k < K.list.length; k += PER) lists.push(K.list.slice(k, k + PER));
    K.list.forEach(function (c) { c.page = 2 + lists.length + 1 + c.id; });
    var cityOf = function (c) {
      var some = NEEDS.map(function (n) { return meetsIt(c, n); }).filter(function (p) { return p && p.code; }).map(function (p) { return p.code; }).concat((c.places.filter(function (p) { return p.line; })[0] || c.top).code);
      return page(W, bookH, cityPage(c, style), [pieces(some), map, big(c)], function () { if (o.print) A.big[c.id] = null; });
    };
    var make = {
      book: function () {
        var out = [page(W, bookH, cover, [globe])], n = 0;
        lists.forEach(function (l, i) { out.push(page(W, bookH, contents(l, !i), [smalls(l)])); });
        out.push(page(W, bookH, mapPage, [map]));
        K.list.forEach(function (c) { out.push(cityOf(c)); });
        out.push(page(W, bookH, records, [smalls()]));
        indexPages(K, W, bookH).forEach(function (f) { out.push(page(W, bookH, f)); });
        while (o.fold && (out.length + 1) % 4) out.push(page(W, bookH, fill[n++ % 3]));
        out.push(page(W, bookH, makers));
        out.forEach(function (p, i) { var d = p.draw, no = i + 1, city = i > lists.length + 1 && i < lists.length + 2 + K.list.length; if (no > 1 && no < out.length && !city) p.draw = function (ctx) { d(ctx); foot(ctx, p.w, p.h, K, no); }; });
        out.map = lists.length + 1; out.city = lists.length + 2;
        if (o.fold) out.sheets = fold(out, W, H);
        return out;
      },
      map: function () { return wall(K, A, o, W, H); },
      awards: function (only) {
        var all = awards(K), some = K.list.filter(function (c) { return !only || only.indexOf(c.id) >= 0; }), out = [];
        for (var i = 0; i < some.length; i += 2) (function (two) {
          out.push(page(W, H, function (ctx) { two.forEach(function (c, n) { award(ctx, 0, n * H / 2, W, H / 2, c, all[c.id], K, A); }); rule(ctx, 10, H / 2, W - 10, H / 2, '#9aa1ae', .6, [5, 4]); }, [smalls(two), pieces(two.map(function (c) { return all[c.id].piece; }).filter(Boolean))]));
        })(some.slice(i, i + 2));
        // One of them on its own, for a picture on the screen
        if (!only) out.one = page(W, H / 2, function (ctx) { var c = K.list[0]; award(ctx, 0, 0, W, H / 2, c, all[c.id], K, A); }, [smalls([K.list[0]]), pieces([all[0].piece].filter(Boolean))]);
        return out;
      },
      cards: function () { return cardPages(K, A).map(function (f, i) { return page(W, H, f, [smalls(K.list.slice(i * 9, i * 9 + 9))]); }); },
      walk: function () { var q = walkAsks(K); return [page(W, H, asksPage('A walk through our cities', 'Take the atlas with you, or stand at the wall map.', q)), page(W, H, notes), page(W, H, answers('Answers: a walk through our cities', q))]; },
      numbers: function () {
        var q = mathAsks(K), out = [], per = 30;
        for (var i = 0; i < K.list.length; i += per) out.push(page(W, H, table(K.list.slice(i, i + per), !i)));
        return out.concat(page(W, H, graph(q)), page(W, H, answers('Answers: our cities in numbers', q)));
      },
      plan: function () { return [page(W, H, teacher(part('map').pages.grid, { fold: !!o.fold, book: (part('book').sheets || part('book').pages).length, map: part('map').pages.length, awards: part('awards').pages.length, cards: part('cards').pages.length, walk: part('walk').pages.length, numbers: part('numbers').pages.length }))]; }
    };
    // only: the numbers of some students, for a page or an award on its own.
    var part = function (id, only) {
      if (only && id === 'book') return { id: id, pages: K.list.filter(function (c) { return only.indexOf(c.id) >= 0; }).map(cityOf) };
      if (only) return { id: id, pages: make[id](only) };
      if (!parts[id]) { parts[id] = { id: id, pages: make[id]() }; parts[id].sheets = parts[id].pages.sheets || null; }
      return parts[id];
    };
    return { klass: K, part: part, little: A.little, awards: function () { return awards(K); } };
  };
  return { open: open, kit: kit };
};
