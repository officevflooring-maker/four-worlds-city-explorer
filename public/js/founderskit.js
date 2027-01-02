// The City Founder's Kit (/founders-kit/): a City Builder city made into things to print. This file has the pages; each one
// is drawn with canvas commands, in points (1/72 inch), so that the same code paints the preview on a screen and, on the
// buyer's download page, the PDF. Everything happens in the visitor's browser: the city and the names go nowhere.
//   var kit = FoundersKit(data)      data: /assets/founders-kit/city.json (build/founderskit.php)
//   kit.ready()                      loads the fonts
//   kit.open(code, {name, founder, date, paper, print})   → a promise of a set: {city, parts: [{id, name, pages: [{w, h, draw}]}]}
//   kit.preview(page, width)         → a canvas with one page on it
window.FoundersKit = function (data) {
  'use strict';
  var LETTER = { g: 'egypt', r: 'roman', k: 'medieval', m: 'modern', e: 'green', f: 'future', h: 'heaven' };
  var INK = '#1d2433', P = {}, keep = {};
  data.pieces.forEach(function (x) {
    P[x[0]] = window.CityPaint.piece({ code: x[0], kind: x[1], src: x[3], needs: x[4], fit: x[5], go: x[6], rear: x[7], lights: x[8], lights2: x[9] }, LETTER[x[0][0]], x[2]);
  });
  var art = window.CityPaint(P, data.bases, function () { return false; }, function (w) { return data.bases[w].colors; }, keep);
  var place = function (code) {
    var x = data.places[code] || [P[code].name, '', [], [], '', '', ''];
    return { code: code, name: x[0], line: x[1], facts: x[2], look: x[3], ask: x[4], word: x[5], means: x[6], world: P[code].world, needs: P[code].needs, kind: P[code].kind };
  };

  // ---------- Fonts ----------
  // D headlines, C the charter, S reading text, I the same in italics, N labels, H handwriting; X what none of them can spell.
  var FONTS = { D: 'gloock', C: 'cinzel', S: 'lora', I: 'lora-italic', N: 'montserrat', H: 'yellowtail' }, files = {}, fontsIn = null;
  var ready = function () {
    fontsIn = fontsIn || Promise.all(Object.keys(FONTS).map(function (k) {
      return fetch('/assets/founders-kit/fonts/' + FONTS[k] + '.ttf').then(function (r) { return r.arrayBuffer(); }).then(function (b) {
        files['Kit ' + FONTS[k]] = b;
        var f = new FontFace('Kit ' + FONTS[k], b.slice(0));
        document.fonts.add(f);
        return f.load();
      });
    }));
    return fontsIn;
  };
  var canSpell = function (f, s) {
    var top = 0;
    Array.from(s).forEach(function (ch) { var c = ch.codePointAt(0); if (c < 0x2010 || c > 0x2026) top = Math.max(top, c); });
    if (top < 0x100 || (top < 0x180 && 'DHN'.indexOf(f) >= 0)) return f;
    return top >= 0x400 && top < 0x460 ? 'N' : 'X';
  };
  var setFont = function (ctx, f, size) { ctx.font = f === 'X' ? '700 ' + size + 'px Georgia, serif' : size + 'px "Kit ' + FONTS[f] + '"'; };

  // ---------- Words ----------
  // One line. o: f font, s size, c color, a where x is (l, c or r), max the width it has to fit in, t space between letters (in em), up capitals.
  var T = function (ctx, str, x, y, o) {
    str = String(str);
    if (o.up) str = str.toUpperCase();
    var f = canSpell(o.f || 'S', str), s = o.s, t = o.t || 0, w;
    var long = function () { setFont(ctx, f, s); return t ? Array.from(str).reduce(function (n, ch) { return n + ctx.measureText(ch).width + t * s; }, -t * s) : ctx.measureText(str).width; };
    w = long();
    if (o.max && w > o.max) { s *= o.max / w; w = long(); }
    ctx.fillStyle = o.c || INK;
    x -= o.a === 'c' ? w / 2 : o.a === 'r' ? w : 0;
    if (!t) ctx.fillText(str, x, y);
    else Array.from(str).forEach(function (ch) { ctx.fillText(ch, x, y); x += ctx.measureText(ch).width + t * s; });
    return { w: w, s: s };
  };
  // Words into lines: each word with its width and the font that can spell it, so that one name in other letters changes only itself.
  var split = function (ctx, str, w, o) {
    var lines = [], line = [], now = 0, gap, hang = o.hang;
    setFont(ctx, o.f || 'S', o.s); gap = ctx.measureText(' ').width;
    String(str).split(' ').forEach(function (word) {
      var f = canSpell(o.f || 'S', word), n, room = w - (hang && lines.length < hang[0] ? hang[1] : 0);
      setFont(ctx, f, o.s); n = ctx.measureText(word).width;
      if (line.length && now + gap + n > room) { lines.push(line); line = []; now = 0; }
      now += (line.length ? gap : 0) + n;
      line.push([word, n, f]);
    });
    if (line.length) lines.push(line);
    lines.gap = gap;
    return lines;
  };
  // A paragraph, w wide; y is the first baseline. o as in T, and: lead (space between lines), most (the most lines it may have:
  // the rest is cut at the last full sentence that fits), hang [lines, room] beside a big first letter, dry (only measure).
  // Gives the baseline after the last line.
  var para = function (ctx, str, x, y, w, o) {
    var lead = o.lead || o.s * 1.36, lines = split(ctx, str, w, o);
    while (o.most && lines.length > o.most && /[.!?] /.test(str)) {
      str = str.replace(/([.!?]) [^.!?]*(?:[.!?](?! )[^.!?]*)*[.!?]?$/, '$1');
      lines = split(ctx, str, w, o);
    }
    if (o.dry) return y + lines.length * lead;
    ctx.fillStyle = o.c || INK;
    lines.forEach(function (line, n) {
      var full = line.reduce(function (a, b) { return a + b[1]; }, lines.gap * (line.length - 1)), at = x + (o.hang && n < o.hang[0] ? o.hang[1] : 0);
      if (o.a === 'c') at = x + (w - full) / 2;
      if (o.a === 'r') at = x + w - full;
      // Words in the same font are one piece of text.
      for (var k = 0; k < line.length; k++) {
        var from = k, wide = line[k][1];
        while (line[k + 1] && line[k + 1][2] === line[from][2]) { k++; wide += lines.gap + line[k][1]; }
        setFont(ctx, line[from][2], o.s);
        ctx.fillText(line.slice(from, k + 1).map(function (b) { return b[0]; }).join(' '), at, y);
        at += wide + lines.gap;
      }
      y += lead;
    });
    return y;
  };
  var cap = function (s) { return s.charAt(0).toUpperCase() + s.slice(1); };
  var PROPER = /^(Roman|Nile|The |Temple of|Great Sphinx|House of Life|Great Library)/;
  var low = function (s) { return PROPER.test(s) ? s : s.charAt(0).toLowerCase() + s.slice(1); };
  var an = function (s) { return (/^(?!uni|eu|one)[aeiou]/i.test(s) ? 'an ' : 'a ') + s; };
  var list = function (a) { return a.length < 2 ? a.join('') : a.slice(0, -1).join(', ') + ' and ' + a[a.length - 1]; };
  var count = function (n, one, many) { return n + '\u00a0' + (n === 1 ? one : many || one + 's'); };      // the number stays with its word
  var WORDS = ['no', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten'];
  var word = function (n) { return WORDS[n] || String(n); };

  // ---------- Shapes ----------
  var rr = function (ctx, x, y, w, h, r) {
    ctx.beginPath();
    ctx.moveTo(x + r, y); ctx.lineTo(x + w - r, y); ctx.bezierCurveTo(x + w - r * .45, y, x + w, y + r * .45, x + w, y + r);
    ctx.lineTo(x + w, y + h - r); ctx.bezierCurveTo(x + w, y + h - r * .45, x + w - r * .45, y + h, x + w - r, y + h);
    ctx.lineTo(x + r, y + h); ctx.bezierCurveTo(x + r * .45, y + h, x, y + h - r * .45, x, y + h - r);
    ctx.lineTo(x, y + r); ctx.bezierCurveTo(x, y + r * .45, x + r * .45, y, x + r, y);
    ctx.closePath();
  };
  var box = function (ctx, x, y, w, h, r, fill, line, lw) {
    rr(ctx, x, y, w, h, r);
    if (fill) { ctx.fillStyle = fill; ctx.fill(); }
    if (line) { ctx.strokeStyle = line; ctx.lineWidth = lw || .75; ctx.stroke(); }
  };
  var rule = function (ctx, x1, y1, x2, y2, c, lw, dash) {
    ctx.strokeStyle = c || INK; ctx.lineWidth = lw || .6;
    ctx.setLineDash(dash || []);
    ctx.beginPath(); ctx.moveTo(x1, y1); ctx.lineTo(x2, y2); ctx.stroke();
    ctx.setLineDash([]);
  };
  var disc = function (ctx, x, y, r, fill, line, lw) {
    ctx.beginPath(); ctx.arc(x, y, r, 0, Math.PI * 2); ctx.closePath();
    if (fill) { ctx.fillStyle = fill; ctx.fill(); }
    if (line) { ctx.strokeStyle = line; ctx.lineWidth = lw || .75; ctx.stroke(); }
  };
  var star = function (ctx, x, y, r, c, n, deep) {
    n = n || 5; deep = deep || .42;
    ctx.beginPath();
    for (var k = 0; k < n * 2; k++) { var a = Math.PI * k / n - Math.PI / 2, q = k % 2 ? r * deep : r; ctx[k ? 'lineTo' : 'moveTo'](x + q * Math.cos(a), y + q * Math.sin(a)); }
    ctx.closePath(); ctx.fillStyle = c; ctx.fill();
  };
  // Rays of the sun from (cx, cy), inside a box.
  var rays = function (ctx, x, y, w, h, cx, cy, a, b, n) {
    ctx.save();
    ctx.beginPath(); ctx.rect(x, y, w, h); ctx.clip();
    ctx.fillStyle = a; ctx.fillRect(x, y, w, h);
    var R = w + h;
    ctx.fillStyle = b;
    for (var k = 0; k < n; k++) {
      var t = Math.PI * 2 * k / n, d = Math.PI / n / 2;
      ctx.beginPath(); ctx.moveTo(cx, cy); ctx.lineTo(cx + R * Math.cos(t - d), cy + R * Math.sin(t - d)); ctx.lineTo(cx + R * Math.cos(t + d), cy + R * Math.sin(t + d)); ctx.closePath(); ctx.fill();
    }
    ctx.restore();
  };
  // Words on a circle, clockwise from the top (or, up: along the bottom, readable from below).
  var round = function (ctx, str, x, y, r, o) {
    var f = canSpell(o.f, str), chars = Array.from(str), widths, all, t = o.t || 0, s = o.s, most = (o.arc || Math.PI * 1.9) * r;
    var size = function () { setFont(ctx, f, s); widths = chars.map(function (ch) { return ctx.measureText(ch).width + t * s; }); all = widths.reduce(function (a, b) { return a + b; }, 0) - t * s; };
    size();
    if (all > most) { s *= most / all; size(); }
    var dir = o.up ? -1 : 1, at = (o.up ? Math.PI / 2 : -Math.PI / 2) - dir * all / r / 2;
    ctx.fillStyle = o.c;
    chars.forEach(function (ch, n) {
      var w = widths[n] - t * s, mid = at + dir * w / 2 / r;
      ctx.save();
      ctx.translate(x + r * Math.cos(mid), y + r * Math.sin(mid));
      ctx.rotate(mid + dir * Math.PI / 2);
      ctx.fillText(ch, -w / 2, 0);
      ctx.restore();
      at += dir * widths[n] / r;
    });
    return all;
  };

  // ---------- Pictures ----------
  // Where the picture really is on its square: most have empty space around them.
  var edges = {};
  var bounds = function (img) {
    var key = img.src || '';
    if (edges[key]) return edges[key];
    var n = 120, m = Math.round(n * img.naturalHeight / img.naturalWidth), cv = document.createElement('canvas'), x, y, a = n, b = m, c = 0, d = 0;
    cv.width = n; cv.height = m;
    var ctx = cv.getContext('2d', { willReadFrequently: true });
    ctx.drawImage(img, 0, 0, n, m);
    var px = ctx.getImageData(0, 0, n, m).data;
    for (y = 0; y < m; y++) for (x = 0; x < n; x++) if (px[(y * n + x) * 4 + 3] > 40) { a = Math.min(a, x); c = Math.max(c, x + 1); b = Math.min(b, y); d = Math.max(d, y + 1); }
    var k = img.naturalWidth / n;
    a = Math.max(0, a - 1); b = Math.max(0, b - 1); c = Math.min(n, c + 1); d = Math.min(m, d + 1);
    return (edges[key] = [a * k, b * k, (c - a) * k, (d - b) * k]);
  };
  // A piece inside a box: as big as fits, in the middle, standing on the bottom line. flip: mirrored; mid: in the middle of the box.
  var pic = function (ctx, img, x, y, w, h, flip, mid) {
    if (!img) return null;
    var b = bounds(img), k = Math.min(w / b[2], h / b[3]), dw = b[2] * k, dh = b[3] * k, dx = x + (w - dw) / 2, dy = mid ? y + (h - dh) / 2 : y + h - dh;
    if (!flip) ctx.drawImage(img, b[0], b[1], b[2], b[3], dx, dy, dw, dh);
    else { ctx.save(); ctx.translate(dx + dw, dy); ctx.scale(-1, 1); ctx.drawImage(img, b[0], b[1], b[2], b[3], 0, 0, dw, dh); ctx.restore(); }
    return [dx, dy, dw, dh];
  };

  // ---------- The city ----------
  var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  var DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
  // Everything the pages say about a city, counted on its map.
  var survey = function (st, o) {
    var c = { st: st, n: st.n, name: o.name || 'My City', founder: o.founder || '', world: st.base, all: [], roads: 0, water: 0, squares: 0, worlds: [], trees: 0 }, by = {}, d = o.date || new Date();
    c.date = MONTHS[d.getMonth()] + ' ' + d.getDate() + ', ' + d.getFullYear(); c.day = DAYS[d.getDay()]; c.year = d.getFullYear();
    c.look = data.worlds[st.base];
    var add = function (code, k) {
      if (!code) return;
      if (!by[code]) { by[code] = place(code); by[code].at = []; by[code].k = []; c.all.push(by[code]); }
      by[code].at.push('ABCDEFGHIJ'.charAt(k % st.n) + (Math.floor(k / st.n) + 1)); by[code].k.push(k);
    };
    st.cells.forEach(function (x, k) {
      if (/~road$/.test(x.g || '')) c.roads++;
      if (/~water$/.test(x.g || '')) c.water++;
      add(x.b, k); add(x.p, k);
    });
    var of = function (kind) { return c.all.filter(function (p) { return p.kind === kind; }); };
    var many = function (l) { return l.reduce(function (n, p) { return n + p.at.length; }, 0); };
    var rank = function (p) { var n = data.order.indexOf(p.code); return n < 0 ? 99 : n; };
    c.places = of('b').sort(function (a, b) { return rank(a) - rank(b); });
    c.treeKinds = of('t'); c.people = of('p'); c.vehicles = of('v');
    c.buildings = many(c.places); c.trees = many(c.treeKinds); c.neighbors = many(c.people); c.wheels = many(c.vehicles);
    c.all.forEach(function (p) { if (c.worlds.indexOf(p.world) < 0) c.worlds.push(p.world); });
    c.heaven = st.base === 'heaven' || many(c.places.filter(function (p) { return p.world === 'heaven'; })) * 2 > c.buildings;
    c.met = art.meets(st);
    c.missing = Object.keys(data.needs).filter(function (n) { return !c.met[n]; });
    c.top = c.places[0] || c.treeKinds[0] || c.all[0];
    c.plural = /,| and |&|\+/.test(c.founder);
    return c;
  };

  // The city in front of a sky, as one picture: w and h in points, k pixels for each; box [x, y, w, h] is where the city goes.
  var SKY = { egypt: ['#f8d9a0', '#fef6e4'], roman: ['#bcd9ee', '#fcf1dd'], medieval: ['#bfdcea', '#f7f4df'], modern: ['#b9dbf3', '#fbf4e4'], green: ['#bfe3d4', '#f8f6e0'], future: ['#f0b48c', '#fdf0e2'], heaven: ['#cfe0fb', '#fff7df'] };
  var scene = function (c, city, w, h, k, at, dark) {
    var cv = document.createElement('canvas'), ctx = cv.getContext('2d'), W = cv.width = Math.round(w * k), H = cv.height = Math.round(h * k), g = ctx.createLinearGradient(0, 0, 0, H), n, r;
    var sky = dark ? ['#0a1030', '#33437c'] : SKY[c.world];
    g.addColorStop(0, sky[0]); g.addColorStop(1, sky[1]);
    ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
    if (dark) {
      for (n = 0; n < 170; n++) {
        ctx.fillStyle = 'rgba(255,255,255,' + (.25 + n * 7 % 10 / 14) + ')';
        ctx.beginPath(); ctx.arc((n * 61.8034 % 100) / 100 * W, Math.pow((n * 37.7 % 100) / 100, 1.3) * H * .9, (.35 + n * 3 % 7 / 9) * k, 0, 7); ctx.fill();
      }
      var mx = W - 74 * k, my = 66 * k;
      r = 21 * k;
      g = ctx.createRadialGradient(mx, my, r * .8, mx, my, r * 4); g.addColorStop(0, 'rgba(255,243,207,.38)'); g.addColorStop(1, 'rgba(255,243,207,0)');
      ctx.fillStyle = g; ctx.fillRect(mx - r * 4, my - r * 4, r * 8, r * 8);
      [[0, 0, 1, '#fff3cf'], [-.3, -.2, .24, '#eadcae'], [.32, .3, .18, '#eadcae'], [.28, -.42, .12, '#eadcae']].forEach(function (m) { ctx.fillStyle = m[3]; ctx.beginPath(); ctx.arc(mx + m[0] * r, my + m[1] * r, m[2] * r, 0, 7); ctx.fill(); });
    } else {
      // A few soft clouds, each a heap of round puffs.
      [[.1, .2, 1], [.86, .13, 1.15], [.93, .5, .7], [.05, .56, .75]].forEach(function (q) {
        [[-1, .1, .7], [-.35, -.18, .95], [.35, -.05, 1], [1, .14, .65]].forEach(function (p) {
          var x = (q[0] + p[0] * .034 * q[2]) * W, y = (q[1] + p[1] * .05 * q[2]) * H; r = p[2] * q[2] * 30 * k;
          var s = ctx.createRadialGradient(x, y, 0, x, y, r); s.addColorStop(0, 'rgba(255,255,255,.85)'); s.addColorStop(.55, 'rgba(255,255,255,.5)'); s.addColorStop(1, 'rgba(255,255,255,0)');
          ctx.fillStyle = s; ctx.fillRect(x - r, y - r, r * 2, r * 2);
        });
      });
    }
    ctx.imageSmoothingQuality = 'high';
    if (city) {
      var f = Math.min(at[2] * k / city.width, at[3] * k / city.height), cw = city.width * f, ch = city.height * f;
      ctx.drawImage(city, at[0] * k + (at[2] * k - cw) / 2, at[1] * k + (at[3] * k - ch), cw, ch);
    }
    cv.solid = true;      // no see-through parts: one photo in the PDF
    return cv;
  };

  // The city as a picture to color: black lines on white. Two pictures of the same city go in: the painted one, for the lines
  // inside each building (where dark meets light, once small spots are smoothed away), and one where every piece is a flat
  // shape, for the lines around it.
  var shapes = {}, flat = window.CityPaint(P, data.bases, function () { return false; }, function () { return ['#8a8a8a', '#e0e0e0']; }, new Proxy({}, { get: function (t, src) {
    if (typeof src !== 'string' || !/\.webp$/.test(src)) return undefined;
    return shapes[src] || (shapes[src] = art.loadImg(src).then(function (img) {
      if (!img) return null;
      var cv = document.createElement('canvas'), w = cv.width = img.naturalWidth, h = cv.height = img.naturalHeight, ctx = cv.getContext('2d', { willReadFrequently: true });
      cv.naturalWidth = w; cv.naturalHeight = h;
      if (/\/ground-/.test(src)) { ctx.fillStyle = /water/.test(src) ? '#c8dcff' : /plaza/.test(src) ? '#ececec' : /road|crossroads/.test(src) ? '#a0a0a0' : '#fff'; ctx.fillRect(0, 0, w, h); return cv; }
      ctx.drawImage(img, 0, 0);
      var px = ctx.getImageData(0, 0, w, h), d = px.data, seed = 0, k, n;
      for (k = 0; k < src.length; k++) seed = (seed * 31 + src.charCodeAt(k)) & 255;
      // A color that changes across the picture: two of the same kind side by side still get a line between them.
      for (n = 0; n < w * h; n++) { k = n * 4; d[k] = 255 * (n % w) / w; d[k + 1] = 255 * Math.floor(n / w) / h; d[k + 2] = seed; d[k + 3] = d[k + 3] > 120 ? 255 : 0; }
      ctx.putImageData(px, 0, 0);
      return cv;
    }));
  } }));
  var lineArt = function (city, forms) {
    var w = forms.width, h = forms.height, N = w * h, cv = document.createElement('canvas'), ctx, k, x, y;
    cv.width = w; cv.height = h; ctx = cv.getContext('2d', { willReadFrequently: true });
    ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, w, h); ctx.imageSmoothingQuality = 'high'; ctx.drawImage(city, 0, 0, w, h);
    var px = ctx.getImageData(0, 0, w, h), d = px.data, L = new Float32Array(N), f = forms.getContext('2d').getImageData(0, 0, w, h).data;
    for (k = 0; k < N; k++) L[k] = (d[k * 4] * .3 + d[k * 4 + 1] * .59 + d[k * 4 + 2] * .11) / 255;
    // The average of the square around each point, by running sums.
    var mean = function (a, r) {
      var t = new Float32Array(N), o = new Float32Array(N), n = 2 * r + 1, sum, q;
      for (y = 0; y < h; y++) { q = y * w; sum = a[q] * (r + 1); for (x = 0; x < r; x++) sum += a[q + Math.min(x, w - 1)]; for (x = 0; x < w; x++) { sum += a[q + Math.min(x + r, w - 1)] - (x ? a[q + Math.max(x - r - 1, 0)] : a[q]); t[q + x] = sum / n; } }
      for (x = 0; x < w; x++) { sum = t[x] * (r + 1); for (y = 0; y < r; y++) sum += t[Math.min(y, h - 1) * w + x]; for (y = 0; y < h; y++) { sum += t[Math.min(y + r, h - 1) * w + x] - (y ? t[Math.max(y - r - 1, 0) * w + x] : t[x]); o[y * w + x] = sum / n; } }
      return o;
    };
    // Smooth, but not across edges (a guided filter), twice.
    var r = Math.max(2, Math.round(w / 560)), calm = function (a) {
      var m = mean(a, r), s = new Float32Array(N), A, B = new Float32Array(N), C = new Float32Array(N), v;
      for (k = 0; k < N; k++) s[k] = a[k] * a[k];
      A = mean(s, r);
      for (k = 0; k < N; k++) { v = Math.max(0, A[k] - m[k] * m[k]); B[k] = v / (v + .004); C[k] = m[k] - B[k] * m[k]; }
      B = mean(B, r); C = mean(C, r);
      for (k = 0; k < N; k++) s[k] = B[k] * a[k] + C[k];
      return s;
    };
    var blur = function (a, s) {
      var n = Math.ceil(s * 2.6), g = [], sum = 0, t = new Float32Array(N), o = new Float32Array(N), q, v;
      for (k = -n; k <= n; k++) { g.push(Math.exp(-k * k / 2 / s / s)); sum += g[k + n]; }
      for (y = 0; y < h; y++) for (x = 0; x < w; x++) { for (v = 0, k = -n; k <= n; k++) { q = x + k; v += a[y * w + (q < 0 ? 0 : q >= w ? w - 1 : q)] * g[k + n]; } t[y * w + x] = v / sum; }
      for (y = 0; y < h; y++) for (x = 0; x < w; x++) { for (v = 0, k = -n; k <= n; k++) { q = y + k; v += t[(q < 0 ? 0 : q >= h ? h - 1 : q) * w + x] * g[k + n]; } o[y * w + x] = v / sum; }
      return o;
    };
    var s1 = Math.max(.7, w / 2100), F = calm(calm(L)), a = blur(F, s1), b = blur(F, s1 * 1.6), edge = new Float32Array(N);
    for (y = 0; y < h - 1; y++) for (x = 0; x < w - 1; x++) {
      k = y * w + x;
      var i = k * 4, right = i + 4, down = i + w * 4, jump = function (j) { return Math.abs(f[i] - f[j]) + Math.abs(f[i + 1] - f[j + 1]) + Math.abs(f[i + 2] - f[j + 2]) + Math.abs(f[i + 3] - f[j + 3]) > 60; };
      if (jump(right) || jump(down)) edge[k] = 1;
    }
    edge = blur(edge, Math.max(.6, w / 2600));
    for (k = 0; k < N; k++) {
      var inside = Math.min(1, Math.max(0, (b[k] - a[k]) * 78 - .32)), v = 255 * (1 - Math.max(inside * .82, Math.min(1, edge[k] * 1.9)));
      d[k * 4] = d[k * 4 + 1] = d[k * 4 + 2] = v; d[k * 4 + 3] = 255;
    }
    ctx.putImageData(px, 0, 0);
    // Only the part with lines, so that the city fills the page.
    var x0 = w, x1 = 0, y0 = h, y1 = 0;
    for (y = 0; y < h; y++) for (x = 0; x < w; x++) if (d[(y * w + x) * 4] < 200) { if (x < x0) x0 = x; if (x > x1) x1 = x; if (y < y0) y0 = y; if (y > y1) y1 = y; }
    var cut = document.createElement('canvas');
    cut.width = Math.max(1, x1 - x0 + 5); cut.height = Math.max(1, y1 - y0 + 5);
    ctx = cut.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, cut.width, cut.height); ctx.drawImage(cv, 2 - x0, 2 - y0);
    cv.width = cv.height = 1;
    cut.solid = true;
    return cut;
  };

  // ---------- The pages: (ctx, W, H, c, A). W and H: the paper in points; c: the city (survey); A: its pictures ----------
  // The seal of the city: its name around its greatest place.
  var seal = function (ctx, x, y, r, c, A, ink, paper) {
    star(ctx, x, y, r, ink, 44, .955);
    disc(ctx, x, y, r * .905, null, paper, r * .016);
    disc(ctx, x, y, r * .665, paper);
    round(ctx, c.name.toUpperCase(), x, y, r * .735, { f: 'N', s: r * .148, c: paper, t: .14, arc: Math.PI * 1.1 });
    round(ctx, (c.heaven ? 'DRAWN IN ' : 'FOUNDED ') + c.year, x, y, r * .835, { f: 'N', s: r * .112, c: paper, t: .16, arc: Math.PI * .75, up: true });
    star(ctx, x - r * .785, y, r * .055, paper); star(ctx, x + r * .785, y, r * .055, paper);
    if (c.top) pic(ctx, A.im(c.top.code), x - r * .47, y - r * .5, r * .94, r * .98, false, true);
  };
  var numbers = function (c) {
    return [[c.buildings, c.buildings === 1 ? 'building' : 'buildings'], [c.trees, c.trees === 1 ? 'tree' : 'trees'], [c.neighbors, c.neighbors === 1 ? 'neighbor' : 'neighbors'],
      [c.wheels, 'on the move'], [c.roads, c.roads === 1 ? 'square of road' : 'squares of road'], [c.water, c.water === 1 ? 'square of water' : 'squares of water']].filter(function (x) { return x[0]; });
  };

  // 1 and 2: the poster, by day and at night.
  var poster = function (dark) {
    return function (ctx, W, H, c, A) {
      var m = 22, w = W - 2 * m, h = H - 2 * m, top = 100, ink = dark ? '#fff3d2' : c.look.ink, gold = dark ? '#f3cf78' : c.look.accent;
      var cv = A.scene(dark ? 'night' : 'day', function (k) { return scene(c, dark ? A.night : A.day, w, h, k, [8, top, w - 16, h - top - 10], dark); });
      ctx.save(); rr(ctx, m, m, w, h, 9); ctx.clip(); ctx.drawImage(cv, m, m, w, h); ctx.restore();
      T(ctx, c.name, W / 2, m + 62, { f: 'D', s: 60, c: ink, a: 'c', max: w - 260 });
      var line = (c.founder ? (c.heaven ? 'Drawn by ' : 'Founded by ') + c.founder + '  ·  ' : '') + (dark ? 'By night' : c.date);
      T(ctx, line, W / 2, m + 91, { f: 'N', s: 8.6, c: gold, a: 'c', t: .2, up: 1, max: w - 200 });
      var x = m + 22, y = H - m - 20, l = numbers(c).slice(0, 3).reverse();
      l.forEach(function (n) {
        var q = T(ctx, n[0], x, y, { f: 'D', s: 21, c: ink });
        T(ctx, n[1], x + Math.max(q.w, 24) + 7, y - .5, { f: 'N', s: 7.4, c: gold, t: .16, up: 1 });
        y -= 25;
      });
      seal(ctx, W - m - 62, H - m - 60, 44, c, A, dark ? '#f3cf78' : c.look.deep, dark ? '#151f49' : '#fffdf6');
      T(ctx, 'atlasofcities.org', W / 2, H - m + 10.5, { f: 'N', s: 5.4, c: '#8d93a1', a: 'c', t: .12 });
    };
  };

  // 3 and 4: the newspaper.
  var masthead = function (c) { return 'The ' + (c.name === 'My City' ? 'City' : c.name.replace(/^the\s+/i, '')) + ' ' + c.look.paper; };
  var the = function (name) { return /^The /.test(name) ? 'the ' + name.slice(4) : 'the ' + low(name); };
  var leadStory = function (c) {
    var n = c.n + ' by ' + c.n, s = [], names = function (l, most) { return list(l.slice(0, most).map(function (p) { return an(low(p.name)); })); };
    s.push(c.name + ' is on the map. ' + (c.founder ? c.founder + ' founded the city' : 'The city was founded') + ' on a square of ' + n + ' plots, and ' + (c.buildings ? count(c.buildings, 'building is', 'buildings are') + ' already standing' + (c.trees > 2 ? ', with ' + count(c.trees, 'tree') + ' between them.' : '.') : 'there is room for everything.'));
    if (c.people.length) s.push('The first neighbors have moved in: ' + names(c.people, 4) + '.');
    if (c.vehicles.length) s.push('On the streets our reporter saw ' + names(c.vehicles, 3) + '.');
    var far = c.places.filter(function (p) { return p.world !== c.world; }), home = c.places.filter(function (p) { return p.world === c.world; });
    if (far.length && home.length) s.push('Not everything here comes from ' + where(c.world) + '. ' + cap(the(far[0].name)) + ' is from ' + where(far[0].world) + (far[1] && far[1].world !== far[0].world ? ', and ' + the(far[1].name) + ' from ' + where(far[1].world) : '') + '. Neighbors say it looks just right.');
    if (c.water && c.roads) s.push('A morning walk leads along ' + count(c.roads, 'square') + ' of road and past ' + count(c.water, 'square') + ' of water.');
    s.push(c.missing.length ? 'There is still work to do. People are asking about ' + list(c.missing.slice(0, 3).map(function (x) { return data.needs[x].toLowerCase(); })) + '. Read their letters on the back page.' : 'What will ' + (c.founder || 'the founder') + ' build next? Our reporter asks on the back page.');
    return s;
  };
  var where = function (w) { return (/^Ancient/.test(data.worlds[w].name) ? '' : 'the ') + data.worlds[w].name; };
  // The places the paper and the guide write about: famous ones first, never two from the same shelf.
  var chosen = function (c, most) {
    var out = [], seen = {};
    c.places.forEach(function (p) { var k = p.needs[0] || p.code; if (p.line && !seen[k] && !/building-materials$/.test(p.code)) { seen[k] = 1; out.push(p); } });
    c.places.forEach(function (p) { if (p.line && out.indexOf(p) < 0 && !/building-materials$/.test(p.code)) out.push(p); });
    return out.slice(0, most);
  };
  var front = function (ctx, W, H, c, A) {
    var m = 34, w = W - 2 * m, gap = 16, col = (w - 2 * gap) / 3, y = m + 7, ink = '#16181d', low9 = { f: 'N', s: 6.6, c: ink, t: .12, up: 1 };
    var o = function (x) { return Object.assign({}, low9, x); };
    T(ctx, 'No. 1', m, y, low9); T(ctx, 'Free to every neighbor', W / 2, y, o({ a: 'c' })); T(ctx, c.day + ', ' + c.date, W - m, y, o({ a: 'r' }));
    rule(ctx, m, y + 6, W - m, y + 6, ink, .8);
    T(ctx, masthead(c), W / 2, y + 52, { f: 'D', s: 50, c: ink, a: 'c', max: w });
    y += 64; rule(ctx, m, y, W - m, y, ink, 2); rule(ctx, m, y + 3.2, W - m, y + 3.2, ink, .6);
    var head = c.founder ? c.founder + (c.plural ? ' Found ' : ' Founds ') + c.name : c.name + ' Opens Today';
    setFont(ctx, canSpell('D', head), 34);
    if (ctx.measureText(head).width > w * 1.45) head = 'A New City Is Founded';
    y += 43; T(ctx, head, W / 2, y, { f: 'D', s: 34, c: ink, a: 'c', max: w });
    var met = Object.keys(c.met).length, deck = met === 10 ? 'From clean water to green trees, the new city has all ten things people need.'
      : met > 5 ? 'The new city already has ' + word(met) + ' of the ten things people need, and there is room for the rest.' : 'The first ' + (c.buildings === 1 ? 'building stands' : 'buildings stand') + ', and there is plenty of room to grow.';
    y = para(ctx, deck, m + 30, y + 21, w - 60, { f: 'I', s: 12.5, c: '#3c4048', a: 'c' }) - 1;
    var ph = Math.min(232, H * .295), cv = A.scene('news', function (k) { return scene(c, A.day, w, ph, k, [w * .06, 6, w * .88, ph - 12]); });
    ctx.drawImage(cv, m, y, w, ph); ctx.strokeStyle = ink; ctx.lineWidth = .6; ctx.strokeRect(m, y, w, ph);
    y += ph + 11; T(ctx, c.name + ' this morning, seen from the hill.' + (c.trees > 4 ? ' Can you count all ' + c.trees + ' trees?' : ''), m, y, { f: 'I', s: 8.6, c: '#555b66' });
    y += 13;
    // At the foot of the page: how news traveled in the world this city is built in.
    var bottom = H - m - 24, x1 = m, x2 = m + col + gap, x3 = x2 + col + gap, top = y;
    rule(ctx, m, H - m - 12, W - m, H - m - 12, ink, .8);
    var label = T(ctx, c.world === 'modern' || c.world === 'green' || c.world === 'future' ? 'Did you know?' : 'News in those days', m, H - m + 2, { f: 'D', s: 11, c: c.look.accent });
    T(ctx, c.look.news, m + label.w + 9, H - m + 1.6, { s: 9, c: ink, max: w - label.w - 9 });
    rule(ctx, x2 - gap / 2, y, x2 - gap / 2, bottom, '#b9bcc4', .5); rule(ctx, x3 - gap / 2, y, x3 - gap / 2, bottom, '#b9bcc4', .5);
    // The lead story, with a big first letter.
    var body = { s: 9.6, lead: 13.2, c: ink }, story = leadStory(c), first = story[0], big = first.charAt(0);
    var bw = T(ctx, big, x1 - .5, y + 32, { f: 'D', s: 43, c: c.look.accent }).w + 4;
    y = para(ctx, first.slice(1), x1, y + 9, col, Object.assign({ hang: [3, bw] }, body));
    story.slice(1).forEach(function (s) { if (para(ctx, s, x1, y + 3, col, Object.assign({ dry: 1 }, body)) < bottom + 12) y = para(ctx, s, x1, y + 3, col, body); });
    var sky = c.look.weather, wh = sky ? para(ctx, sky, 0, 0, col - 52, { s: 9.2, lead: 12, dry: 1 }) + 29 : 0, foot = bottom;
    if (sky && y + wh + 4 < bottom) {
      foot = bottom - wh;
      box(ctx, x1, foot, col, wh, 3, null, ink, .7);
      T(ctx, 'The weather', x1 + 44, foot + 16, { f: 'D', s: 11.5, c: ink }); para(ctx, sky, x1 + 44, foot + 30, col - 52, { s: 9.2, lead: 12, c: ink });
      star(ctx, x1 + 23, foot + wh / 2, 15, '#f3b73f', 12, .66); disc(ctx, x1 + 23, foot + wh / 2, 8.6, '#f9d271', '#fff', 1.2);
    }
    var who = c.people[0];
    if (who && y + 84 < foot) {
      y = foot - 76; pic(ctx, A.im(who.code), x1, y, 46, 66);
      T(ctx, 'Say hello', x1 + 54, y + 22, { f: 'D', s: 11.5, c: ink });
      para(ctx, 'The ' + low(who.name) + ' is new in town. Look on square ' + who.at[0] + '.', x1 + 54, y + 36, col - 56, { s: 9.2, lead: 12, c: ink });
    }
    // Two places to visit: the picture is as big as the words leave room for.
    var tell = function (p, x, end) {
      var small = Object.assign({}, body, { s: 9.2, lead: 12.4 }), look = { f: 'I', s: 9.2, lead: 12.2, c: c.look.accent }, dry = function (o) { return Object.assign({ dry: 1 }, o); };
      var need = para(ctx, p.line, 0, 0, col, dry(small)) + (p.look[0] ? para(ctx, p.look[0], 0, 1, col, dry(look)) : 0) + 34, facts = p.facts.map(function (f) { return para(ctx, f[1], 0, 0, col, dry({ s: 8.8, lead: 11 })) + 13; });
      var left = end - top - need, say = 0;
      facts.forEach(function (h) { if (left - h > 84) { left -= h; say++; } });
      var h = Math.max(56, Math.min(left, 128)), y = top;
      pic(ctx, A.im(p.code), x, y, col, h);
      y += h + 18; T(ctx, p.name, x, y, { f: 'D', s: 15.5, c: ink, max: col });
      y = para(ctx, p.line, x, y + 14, col, small);
      if (p.look[0]) y = para(ctx, p.look[0], x, y + 1, col, look);
      p.facts.slice(0, say).forEach(function (f) { T(ctx, f[0], x, y + 2, { f: 'N', s: 6.4, c: '#555b66', t: .08, up: 1 }); y = para(ctx, f[1], x, y + 13, col, { s: 8.8, lead: 11 }) + 2; });
    };
    var two = chosen(c, 2), nums = numbers(c).slice(0, 6), nh = 24 + nums.length * 14.5, ask = two[1] && two[1].ask, qh = ask ? para(ctx, ask, 0, 0, col - 18, { s: 9.2, lead: 12, most: 5, dry: 1 }) + 31 : 0;
    if (two[0]) tell(two[0], x2, bottom - nh - 6);
    if (two[1]) tell(two[1], x3, bottom - (ask ? qh + 6 : 0));
    else {
      T(ctx, 'Coming soon', x3, top + 13, { f: 'D', s: 15.5, c: ink });
      para(ctx, 'What will ' + c.name + ' build next? Draw it here.', x3, top + 27, col, { s: 9.2, lead: 12.4, c: ink });
      box(ctx, x3, top + 50, col, bottom - top - 50, 3, null, ink, .7);
    }
    var ny = bottom - nh;
    box(ctx, x2, ny, col, nh, 3, c.look.soft, null);
    T(ctx, 'The city in numbers', x2 + 9, ny + 15, { f: 'D', s: 11.5, c: ink, max: col - 18 });
    nums.forEach(function (n, i) { var yy = ny + 30 + i * 14.5; T(ctx, n[1], x2 + 9, yy, { s: 9.2, c: ink }); T(ctx, n[0], x2 + col - 9, yy, { f: 'N', s: 9, c: c.look.accent, a: 'r' }); if (i < nums.length - 1) rule(ctx, x2 + 9, yy + 4.4, x2 + col - 9, yy + 4.4, '#ffffff', .8); });
    if (ask) {
      box(ctx, x3, bottom - qh, col, qh, 3, null, ink, .7);
      T(ctx, 'Question of the day', x3 + 9, bottom - qh + 16, { f: 'D', s: 11.5, c: ink, max: col - 18 });
      para(ctx, ask, x3 + 9, bottom - qh + 31, col - 18, { s: 9.2, lead: 12, c: ink, most: 5 });
    }
  };
  // Lines to write on.
  var lines = function (ctx, x, y, w, n, lead) { for (var k = 0; k < n; k++) rule(ctx, x, y + k * lead, x + w, y + k * lead, '#a9afba', .55); return y + (n - 1) * lead; };
  var back = function (ctx, W, H, c, A) {
    var m = 34, w = W - 2 * m, y = m + 7, ink = '#16181d', gap = 14, col = (w - 2 * gap) / 3, k;
    T(ctx, masthead(c), m, y, { f: 'N', s: 6.6, c: ink, t: .12, up: 1, max: w - 90 }); T(ctx, 'Page 2', W - m, y, { f: 'N', s: 6.6, c: ink, t: .12, up: 1, a: 'r' });
    rule(ctx, m, y + 6, W - m, y + 6, ink, .8);
    // Letters: what is missing first, then thanks for what is there.
    y += 32; T(ctx, 'Letters to the founder', m, y, { f: 'D', s: 21, c: ink });
    var all = Object.keys(data.letters), mail = c.missing.map(function (n) { return data.letters[n][0]; });
    ['nature', 'water', 'learn', 'food', 'meet', 'homes', 'safety', 'work', 'lead', 'health'].forEach(function (n) { if (mail.length < 3 && c.met[n] && all.indexOf(n) >= 0) mail.push(data.letters[n][1]); });
    y += 10;
    var lh = 0;
    mail.slice(0, 3).forEach(function (l) { lh = Math.max(lh, para(ctx, 'Dear founder, ' + l[0].charAt(0).toLowerCase() + l[0].slice(1), 0, 0, col - 20, { f: 'I', s: 10, lead: 13.4, dry: 1 })); });
    lh += 40;
    mail.slice(0, 3).forEach(function (l, n) {
      var x = m + n * (col + gap), t = /^(I|I'|My|We|The|Two|Who|There|Somebody)\b/.test(l[0]) && /^(I|I')\b/.test(l[0]) ? l[0] : l[0].charAt(0).toLowerCase() + l[0].slice(1);
      box(ctx, x, y, col, lh, 3, c.look.soft, null);
      var q = para(ctx, 'Dear founder, ' + t, x + 10, y + 17, col - 20, { f: 'I', s: 10, lead: 13.4, c: ink });
      para(ctx, l[1], x + 10, Math.max(q + 3, y + lh - 11), col - 20, { f: 'N', s: 6.8, c: c.look.accent });
    });
    y += lh + 28;
    // Help wanted.
    var jobs = c.places.filter(function (p) { return data.jobs[p.code]; }).slice(0, 4);
    if (jobs.length > 1) {
      T(ctx, 'Help wanted', m, y, { f: 'D', s: 21, c: ink });
      y += 10;
      var jw = (w - (jobs.length - 1) * 10) / jobs.length, jh = 104;
      jobs.forEach(function (p, n) {
        var x = m + n * (jw + 10), j = data.jobs[p.code];
        box(ctx, x, y, jw, jh, 2, null, ink, .7);
        T(ctx, j[0], x + jw / 2, y + 19, { f: 'D', s: 13, c: ink, a: 'c', max: jw - 14 });
        var q = para(ctx, j[1], x + 8, y + 33, jw - 16, { s: 8.6, lead: 11, c: ink, a: 'c', most: 3 });
        pic(ctx, A.im(p.code), x + 12, q - 5, jw - 24, y + jh - 17 - q + 5);
        T(ctx, 'Ask at ' + the(p.name), x + jw / 2, y + jh - 6.5, { f: 'I', s: 7.8, c: '#555b66', a: 'c', max: jw - 10 });
      });
      y += jh + 30;
    }
    // Your turn.
    box(ctx, m, y - 16, w, 24, 3, c.look.deep, null);
    T(ctx, 'Your turn, reporter', m + 11, y + 1.5, { f: 'D', s: 15.5, c: '#fff' }); T(ctx, 'Finish the paper with a pencil.', W - m - 11, y + .5, { f: 'I', s: 10, c: '#fff', a: 'r' });
    y += 26;
    var half = (w - 20) / 2, x2 = m + half + 20, comic = 118, room = H - m - comic - 34 - y;
    T(ctx, 'Interview with the founder', m, y, { f: 'D', s: 13.5, c: ink });
    var qs = ['Why did you build ' + c.name + '?', 'Which place do you like best?', 'What will you build next?'], step = (room - 4) / 3;
    qs.forEach(function (q, n) { var yy = y + 17 + n * step; T(ctx, q, m, yy, { f: 'I', s: 10, c: ink, max: half }); lines(ctx, m, yy + 17, half, Math.max(1, Math.floor((step - 14) / 17)), 17); });
    T(ctx, 'What happened on opening day', x2, y, { f: 'D', s: 13.5, c: ink, max: half });
    lines(ctx, x2, y + 21, half, Math.max(2, Math.floor((room - 6) / 17)), 17);
    // The comic: the first people are already there.
    y = H - m - comic;
    T(ctx, 'The comic', m, y - 9, { f: 'D', s: 13.5, c: ink });
    T(ctx, 'What do they say? What happens next?', W - m, y - 9, { f: 'I', s: 9.4, c: '#555b66', a: 'r' });
    for (k = 0; k < 3; k++) ctx.strokeStyle = ink, ctx.lineWidth = 1.1, ctx.strokeRect(m + k * (col + gap), y, col, comic);
    var folk = c.people.concat(c.vehicles).slice(0, 2);
    folk.forEach(function (p, n) {
      var bx = m + 9 + n * (col / 2 - 2), bw = col / 2 - 14, tip = bx + bw / 2;
      pic(ctx, A.im(p.code), bx, y + 56, bw, comic - 61, n === 0 && p.kind === 'p');
      // An empty speech bubble over each head.
      box(ctx, bx, y + 8, bw, 34, 9, '#fff', ink, .9);
      ctx.beginPath(); ctx.moveTo(tip - 5, y + 41.4); ctx.lineTo(tip, y + 51); ctx.lineTo(tip + 5, y + 41.4); ctx.closePath(); ctx.fillStyle = '#fff'; ctx.fill();
      rule(ctx, tip - 5, y + 42, tip, y + 51, ink, .9); rule(ctx, tip, y + 51, tip + 5, y + 42, ink, .9);
    });
  };

  // The city to color.
  var coloring = function (ctx, W, H, c, A) {
    var m = 26, w = W - 2 * m, ink = '#16181d', lines1 = A.scene('lines', function () { return lineArt(A.day, A.forms); }), h = w * lines1.height / lines1.width, y = 84;
    T(ctx, 'Color ' + c.name, m, m + 30, { f: 'D', s: 34, c: ink, max: w - 235 });
    T(ctx, 'Colored by', W - m - 160, m + 28, { f: 'I', s: 10.5, c: '#555b66', a: 'r' }); rule(ctx, W - m - 154, m + 30, W - m, m + 30, ink, .8);
    if (h > H - y - m) { w *= (H - y - m) / h; h = H - y - m; }
    ctx.drawImage(lines1, (W - w) / 2, y + (H - m - y - h) / 2, w, h);
  };

  // 5: the founder's charter. A city that is mostly the Heavenly City has another founder: its page has a Bible verse instead.
  var border = function (ctx, x, y, w, h, c) {
    ctx.strokeStyle = c.look.ink; ctx.lineWidth = 2.2; ctx.strokeRect(x, y, w, h);
    ctx.lineWidth = .6; ctx.strokeRect(x + 5, y + 5, w - 10, h - 10); ctx.strokeRect(x + 20, y + 20, w - 40, h - 40);
    // A chain of diamonds between the lines, the same number on facing sides.
    var run = function (len, at) { var n = Math.round(len / 15), step = len / n, k; for (k = 0; k <= n; k++) at(k * step, k % 2); };
    var dia = function (cx, cy, r, col) { ctx.beginPath(); ctx.moveTo(cx, cy - r); ctx.lineTo(cx + r, cy); ctx.lineTo(cx, cy + r); ctx.lineTo(cx - r, cy); ctx.closePath(); ctx.fillStyle = col; ctx.fill(); };
    var i = 12.5, big = c.look.accent, small = c.look.ink;
    run(w - 2 * i, function (d, odd) { [y + i, y + h - i].forEach(function (yy) { dia(x + i + d, yy, odd ? 1.7 : 4, odd ? small : big); }); });
    run(h - 2 * i, function (d, odd) { [x + i, x + w - i].forEach(function (xx) { dia(xx, y + i + d, odd ? 1.7 : 4, odd ? small : big); }); });
    [[x + 20, y + 20, 1, 1], [x + w - 20, y + 20, -1, 1], [x + 20, y + h - 20, 1, -1], [x + w - 20, y + h - 20, -1, -1]].forEach(function (q) {
      ctx.save(); ctx.translate(q[0], q[1]); ctx.scale(q[2], q[3]);
      ctx.strokeStyle = c.look.accent; ctx.lineWidth = 1;
      ctx.beginPath(); ctx.moveTo(0, 34); ctx.bezierCurveTo(16, 34, 34, 16, 34, 0); ctx.stroke();
      ctx.beginPath(); ctx.moveTo(0, 24); ctx.bezierCurveTo(12, 24, 24, 12, 24, 0); ctx.stroke();
      ctx.restore();
      dia(q[0] + q[2] * 9, q[1] + q[3] * 9, 3.6, c.look.accent);
    });
  };
  var charter = function (ctx, W, H, c, A) {
    var m = 26, mid = W / 2, ink = c.look.ink, y = m + 78;
    border(ctx, m, m, W - 2 * m, H - 2 * m, c);
    // The city itself, small, behind the first words.
    if (c.heaven) {
      var pw = 480, ph = pw * A.day.height / A.day.width;
      y = (H - ph - 190) / 2 + 24;
      T(ctx, c.name, mid, y, { f: 'C', s: 40, c: ink, a: 'c', t: .04, max: W - 170 });
      ctx.drawImage(A.day, mid - pw / 2, y + 22, pw, ph);
      y = para(ctx, '\u201c' + VERSE[0] + '\u201d', mid - 235, y + ph + 68, 470, { f: 'I', s: 19, lead: 27, c: INK, a: 'c' });
      T(ctx, VERSE[1], mid, y + 8, { f: 'N', s: 9.5, c: c.look.accent, a: 'c', t: .16 });
      if (c.founder) T(ctx, 'Drawn by ' + c.founder + ', ' + c.date, mid, H - m - 40, { f: 'S', s: 11, c: ink, a: 'c', max: W - 200 });
      return;
    }
    T(ctx, 'The Charter of', mid, y - 14, { f: 'I', s: 17, c: c.look.accent, a: 'c' });
    T(ctx, c.name, mid, y + 34, { f: 'C', s: 46, c: ink, a: 'c', t: .04, max: W - 190 });
    y += 62;
    T(ctx, 'Be it known to all neighbors, near and far, that on ' + c.date + ',', mid, y, { s: 14, a: 'c' });
    y += 42;
    if (c.founder) T(ctx, c.founder, mid, y, { f: 'H', s: 40, c: c.look.accent, a: 'c', max: W - 220 });
    else rule(ctx, mid - 150, y + 3, mid + 150, y + 3, ink, .8);
    y += 30;
    y = para(ctx, 'founded the city of ' + c.name + ', with ' + list([c.buildings ? count(c.buildings, 'building') : '', c.trees ? count(c.trees, 'tree') : '', c.neighbors ? count(c.neighbors, 'neighbor') : '', 'room for more.'].filter(Boolean)), mid - 200, y, 400, { s: 14, lead: 20, a: 'c' });
    y += 14;
    T(ctx, (c.plural ? 'The founders promise' : 'The founder promises'), mid, y, { f: 'D', s: 15, c: ink, a: 'c' });
    y += 22;
    ['to keep the water clean and the streets safe,', 'to plant a new tree for every tree that is cut down,', 'to leave a light on for travelers,', 'and to listen to everyone who lives here.'].forEach(function (s) { T(ctx, s, mid, y, { f: 'I', s: 13, a: 'c' }); y += 18.5; });
    // Names, and the seal between them.
    var by = H - m - 58, lw = 158, room = by - 80 - y, cw = Math.min(W - 2 * m - 70, room * A.day.width / A.day.height), ch = cw * A.day.height / A.day.width;
    ctx.drawImage(A.day, mid - cw / 2, y + (room - ch) / 2 - 4, cw, ch);
    seal(ctx, mid, by - 21, 52, c, A, c.look.accent, '#fffdf6');
    [[m + 54, 'Founder'], [W - m - 54 - lw, 'Witness']].forEach(function (q) { rule(ctx, q[0], by, q[0] + lw, by, ink, .8); T(ctx, q[1], q[0] + lw / 2, by + 13, { f: 'N', s: 7, c: c.look.accent, a: 'c', t: .16, up: 1 }); });
  };
  var VERSE = ['For he was looking forward to the city with foundations, whose architect and builder is God.', 'HEBREWS 11:10'];

  // 6: the street map, seen from above, with letters and numbers to find every place.
  var compass = function (ctx, x, y, r, c) {
    disc(ctx, x, y, r, '#fff', c.look.ink, .8);
    for (var k = 0; k < 4; k++) {
      ctx.save(); ctx.translate(x, y); ctx.rotate(k * Math.PI / 2);
      ctx.beginPath(); ctx.moveTo(0, -r * .82); ctx.lineTo(r * .16, -r * .16); ctx.lineTo(0, 0); ctx.closePath(); ctx.fillStyle = k ? c.look.ink : c.look.accent; ctx.fill();
      ctx.beginPath(); ctx.moveTo(0, -r * .82); ctx.lineTo(-r * .16, -r * .16); ctx.lineTo(0, 0); ctx.closePath(); ctx.fillStyle = k ? '#9aa3b5' : '#f0b9a0'; ctx.fill();
      ctx.restore();
    }
    T(ctx, 'N', x, y - r - 4, { f: 'N', s: r * .5, c: c.look.accent, a: 'c' }); T(ctx, 'S', x, y + r + 4 + r * .34, { f: 'N', s: r * .42, c: c.look.ink, a: 'c' });
    T(ctx, 'E', x + r + r * .3, y + r * .16, { f: 'N', s: r * .42, c: c.look.ink, a: 'c' }); T(ctx, 'W', x - r - r * .34, y + r * .16, { f: 'N', s: r * .42, c: c.look.ink, a: 'c' });
  };
  // The map itself in a box of size q at (x, y). small: without letters around it (the guidebook).
  var chart = function (ctx, x, y, q, c, A, small) {
    var n = c.n, cell = q / n, k, i, j, off = A.plan.off / A.plan.canvas.width * q, s = (q - 2 * off) / n;
    ctx.drawImage(A.plan.canvas, x, y, q, q);
    ctx.fillStyle = 'rgba(255,255,255,.2)'; ctx.fillRect(x, y, q, q);
    cell = s; x += off; y += off;
    for (k = 1; k < n; k++) { rule(ctx, x + k * cell, y, x + k * cell, y + cell * n, 'rgba(255,255,255,.75)', small ? .3 : .6, small ? null : [2.4, 2]); rule(ctx, x, y + k * cell, x + cell * n, y + k * cell, 'rgba(255,255,255,.75)', small ? .3 : .6, small ? null : [2.4, 2]); }
    if (!small) for (k = 0; k < n; k++) {
      T(ctx, 'ABCDEFGHIJ'.charAt(k), x + (k + .5) * cell, y - off - 6, { f: 'N', s: 10, c: c.look.ink, a: 'c' });
      T(ctx, k + 1, x - off - 9, y + (k + .5) * cell + 3.6, { f: 'N', s: 10, c: c.look.ink, a: 'c' });
    }
    c.st.cells.forEach(function (e, at) {
      i = at % n; j = Math.floor(at / n);
      if (e.b) { var tree = P[e.b].kind === 't'; pic(ctx, A.im(e.b), x + (i + (tree ? .16 : .04)) * cell, y + (j - (tree ? .02 : .1)) * cell, cell * (tree ? .68 : .92), cell * (tree ? .92 : 1.04)); }
      if (e.p) pic(ctx, A.im(e.p), x + (i + (e.b ? .5 : .2)) * cell, y + (j + (e.b ? .5 : .2)) * cell, cell * (e.b ? .46 : .6), cell * (e.b ? .48 : .6), e.t % 2 === 1);
    });
    ctx.strokeStyle = c.look.ink; ctx.lineWidth = small ? .8 : 1.6; ctx.strokeRect(x - off, y - off, q, q);
  };
  var street = function (ctx, W, H, c, A) {
    var m = 30, y = m + 24, list0 = [];
    c.places.forEach(function (p) { var q = list0.filter(function (x) { return x.name === p.name; })[0]; if (q) q.at = q.at.concat(p.at); else list0.push({ name: p.name, at: p.at.slice() }); });
    list0.sort(function (a, b) { return a.name < b.name ? -1 : a.name > b.name ? 1 : 0; });
    T(ctx, 'Street map of ' + c.name, m, y, { f: 'D', s: 27, c: c.look.ink, max: W - 2 * m - 84 });
    T(ctx, 'Find a place in the list. Its letter and number lead you to the square.', m, y + 17, { f: 'I', s: 10.6, c: '#555b66' });
    compass(ctx, W - m - 26, m + 19, 13.5, c);
    var cols = W > 600 ? 4 : 4, rows = Math.max(1, Math.ceil(list0.length / cols)), lead = rows > 14 ? 9.6 : 12, q = Math.min(W - 2 * m - 16, H - m - y - 48 - rows * lead - 14), x = (W - q) / 2 + 7;
    y += 40;
    chart(ctx, x, y, q, c, A);
    y += q + 19;
    var cw = (W - 2 * m) / cols;
    list0.forEach(function (p, n) {
      var cx = m + Math.floor(n / rows) * cw, cy = y + (n % rows) * lead, at = p.at.join(' ');
      var a = T(ctx, at, cx + cw - 12, cy, { f: 'N', s: Math.min(8, lead - 3), c: c.look.accent, a: 'r', max: cw * .45 });
      T(ctx, p.name, cx, cy, { s: Math.min(8.8, lead - 2), c: INK, max: cw - 18 - a.w });
    });
  };

  // 7: things to find in the city, and ways to go on the map. The answers stand on their head at the bottom.
  var quiz = function (c) {
    var one = c.places.filter(function (p) { return p.at.length === 1; }), q = [], at = function (p) { var k = p.k[0]; return [k % c.n, Math.floor(k / c.n)]; }, ways = [], a, b, k, l;
    var steps = function (n, w) { return word(Math.abs(n)) + (Math.abs(n) === 1 ? ' square ' : ' squares ') + w; };
    for (k = 0; k < one.length; k++) for (l = 0; l < one.length; l++) if (k !== l) {
      a = at(one[k]); b = at(one[l]); var dx = b[0] - a[0], dy = b[1] - a[1];
      if (dx && dy && Math.abs(dx) + Math.abs(dy) > 2) ways.push([one[k], one[l], dx, dy, (k * 7 + l * 13) % 17]);
    }
    ways.sort(function (u, v) { return u[4] - v[4]; });
    if (one[2]) q.push(['What stands on square ' + one[2].at[0] + '?', one[2].name]);
    if (one[1]) q.push(['On which square is ' + the(one[1].name) + '?', one[1].at[0]]);
    ways.slice(0, 2).forEach(function (w) { q.push(['Start at ' + the(w[0].name) + '. Go ' + steps(w[2], w[2] > 0 ? 'east' : 'west') + ' and ' + steps(w[3], w[3] > 0 ? 'south' : 'north') + '. Where are you?', cap(the(w[1].name)) + ', ' + w[1].at[0]]); });
    if (c.roads > 1) q.push(['How many squares of road does ' + c.name + ' have?', String(c.roads)]);
    var riddle = one.filter(function (p) { var n = p.name.toLowerCase().split(' ').pop(); return p.line && p.line.toLowerCase().indexOf(n) < 0 && p.line.length < 125; })[0];
    if (riddle) q.push(['Which place is this? “' + riddle.line + '”', riddle.name + ', ' + riddle.at[0]]);
    return q;
  };
  var explore = function (ctx, W, H, c, A) {
    var m = 30, w = W - 2 * m, y = m + 24, ink = c.look.ink;
    T(ctx, 'Explore ' + c.name, m, y, { f: 'D', s: 27, c: ink, max: w });
    T(ctx, 'Hang up the poster, take a pencil and look closely.', m, y + 17, { f: 'I', s: 10.6, c: '#555b66' });
    y += 46; T(ctx, 'Can you find them all?', m, y, { f: 'D', s: 16.5, c: c.look.accent }); T(ctx, 'Check a box for each one.', W - m, y, { f: 'I', s: 10, c: '#555b66', a: 'r' });
    // Twelve things from every corner of the city, most of them small.
    var mix = [], shelves = [c.people, c.places.slice(1), c.vehicles, c.treeKinds, c.places.slice().reverse()], k, i;
    for (k = 0; mix.length < 12 && k < 60; k++) { i = shelves[k % 5][Math.floor(k / 5)]; if (i && mix.indexOf(i) < 0) mix.push(i); }
    c.all.forEach(function (p) { if (mix.length < 12 && mix.indexOf(p) < 0) mix.push(p); });
    var cw = w / 4, ch = 96;
    y += 10;
    mix.forEach(function (p, n) {
      var x = m + n % 4 * cw, yy = y + Math.floor(n / 4) * ch, many = Math.min(p.at.length, 8), bw = many * 11 - 3;
      box(ctx, x + 3, yy + 3, cw - 6, ch - 6, 5, c.look.soft, null);
      pic(ctx, A.im(p.code), x + 12, yy + 9, cw - 24, 48, false, true);
      T(ctx, p.name, x + cw / 2, yy + 69, { s: 8.8, a: 'c', max: cw - 14 });
      for (k = 0; k < many; k++) { ctx.strokeStyle = ink; ctx.lineWidth = .8; ctx.fillStyle = '#fff'; ctx.fillRect(x + cw / 2 - bw / 2 + k * 11, yy + 75, 8, 8); ctx.strokeRect(x + cw / 2 - bw / 2 + k * 11, yy + 75, 8, 8); }
    });
    y += Math.ceil(mix.length / 4) * ch + 26;
    var q = quiz(c), foot = H - m - 6;
    if (!q.length) return;
    T(ctx, 'Find your way', m, y, { f: 'D', s: 16.5, c: c.look.accent }); T(ctx, 'You need the street map. North is up.', W - m, y, { f: 'I', s: 10, c: '#555b66', a: 'r' });
    y += 20;
    var room = (foot - 20 - y) / q.length;
    q.forEach(function (x, n) {
      disc(ctx, m + 8, y + 1.5, 8.5, c.look.deep); T(ctx, n + 1, m + 8, y + 5, { f: 'N', s: 9, c: '#fff', a: 'c' });
      var end = para(ctx, x[0], m + 24, y + 5, w - 24, { s: 11, lead: 14 });
      rule(ctx, m + 24, Math.min(end + 9, y + room - 9), m + 250, Math.min(end + 9, y + room - 9), '#a9afba', .55);
      y += room;
    });
    ctx.save(); ctx.translate(W - m, foot - 7); ctx.rotate(Math.PI);
    T(ctx, q.map(function (x, n) { return (n + 1) + ' ' + x[1]; }).join('   '), 0, 0, { s: 7.6, c: '#555b66', max: w });
    ctx.restore();
  };

  // 8: the pocket guidebook, one sheet that folds into eight small pages.
  var guide = function (ctx, W, H, c, A) {
    var w = W / 4, h = H / 2, best = chosen(c, 4), ink = c.look.ink, cv = A.scene('cover', function (k) { return scene(c, A.day, w, 150, k, [6, 8, w - 12, 136]); });
    var page = function (n, col, row, fn) { ctx.save(); if (row) ctx.translate(col * w, h); else { ctx.translate((col + 1) * w, h); ctx.rotate(Math.PI); } fn(); if (n > 1 && n < 8) T(ctx, n, w / 2, h - 21, { f: 'N', s: 6.5, c: '#8d93a1', a: 'c' }); ctx.restore(); };
    var spot = function (p) {
      return function () {
        if (!p) { T(ctx, 'Draw a place', w / 2, 40, { f: 'D', s: 14, c: ink, a: 'c' }); T(ctx, 'that ' + c.name + ' still needs', w / 2, 55, { f: 'I', s: 9, c: '#555b66', a: 'c', max: w - 24 }); box(ctx, 16, 68, w - 32, h - 100, 4, null, '#a9afba', .7); return; }
        box(ctx, 12, 14, w - 24, 104, 6, c.look.soft, null);
        pic(ctx, A.im(p.code), 20, 20, w - 40, 92, false, true);
        T(ctx, p.name, 16, 138, { f: 'D', s: 15.5, c: ink, max: w - 56 }); T(ctx, p.at[0], w - 16, 137, { f: 'N', s: 9, c: c.look.accent, a: 'r' });
        var y = para(ctx, p.line, 16, 153, w - 32, { s: 9.2, lead: 12.2 });
        if (p.look[0]) y = para(ctx, p.look[0], 16, y + 4, w - 32, { f: 'I', s: 9.2, lead: 12.2, c: c.look.accent, most: 3 });
        p.facts.forEach(function (f) { if (y + 34 > h - 30) return; T(ctx, f[0], 16, y + 6, { f: 'N', s: 6, c: '#555b66', t: .08, up: 1, max: w - 32 }); y = para(ctx, f[1], 16, y + 17, w - 32, { s: 8.8, lead: 11, most: 2 }) + 2; });
      };
    };
    page(1, 1, 1, function () {
      ctx.fillStyle = c.look.deep; ctx.fillRect(0, 0, w, h);
      T(ctx, c.heaven ? 'A walk through' : 'Welcome to', w / 2, 44, { f: 'H', s: 21, c: '#fff', a: 'c' });
      T(ctx, c.name, w / 2, 76, { f: 'D', s: 30, c: '#fff', a: 'c', max: w - 26 });
      ctx.drawImage(cv, 0, 96, w, 150);
      T(ctx, 'A pocket guide', w / 2, 270, { f: 'N', s: 8, c: '#fff', a: 'c', t: .2, up: 1 });
      if (c.founder) T(ctx, 'with a map', w / 2, 283, { f: 'I', s: 9, c: '#fff', a: 'c' });
    });
    page(2, 2, 1, function () {
      T(ctx, 'The city', 16, 32, { f: 'D', s: 15.5, c: ink });
      chart(ctx, 16, 44, w - 32, c, A, true);
      var y = 44 + w - 32 + 18;
      numbers(c).slice(0, 4).forEach(function (n) { T(ctx, n[1], 16, y, { s: 9.2 }); T(ctx, n[0], w - 16, y, { f: 'N', s: 9, c: c.look.accent, a: 'r' }); rule(ctx, 16, y + 4, w - 16, y + 4, '#d9dce3', .5); y += 14; });
    });
    page(3, 3, 1, spot(best[0])); page(4, 3, 0, spot(best[1])); page(5, 2, 0, spot(best[2])); page(6, 1, 0, spot(best[3]));
    page(7, 0, 0, function () {
      T(ctx, c.heaven ? 'My thoughts' : 'My visit', 16, 32, { f: 'D', s: 15.5, c: ink });
      if (c.heaven) { [['What I like most', 56, 2], ['What I wonder about', 118, 2], ['A verse to remember', 180, 2], ['Who I want to show this to', 242, 1]].forEach(function (q) { T(ctx, q[0], 16, q[1], { s: 9.6 }); lines(ctx, 16, q[1] + 18, w - 32, q[2], 18); }); return; }
      T(ctx, 'Color the stars.', 16, 47, { f: 'I', s: 9.2, c: '#555b66' });
      for (var k = 0; k < 5; k++) { star(ctx, 30 + k * (w - 60) / 4, 70, 13, ink, 5, .45); star(ctx, 30 + k * (w - 60) / 4, 70, 11, '#fff', 5, .43); }
      [['I came with', 104, 1], ['The best place', 146, 1], ['I would live in', 188, 1], ['Next time I want to see', 230, 2]].forEach(function (q) { T(ctx, q[0], 16, q[1], { s: 9.6 }); lines(ctx, 16, q[1] + 17, w - 32, q[2], 16); });
    });
    page(8, 0, 1, function () {
      ctx.fillStyle = c.look.soft; ctx.fillRect(0, 0, w, h);
      seal(ctx, w / 2, 108, 58, c, A, c.look.deep, '#fffdf6');
      T(ctx, c.heaven ? 'See you there' : 'Come back soon', w / 2, 206, { f: 'H', s: 19, c: c.look.accent, a: 'c' });
      if (c.founder) T(ctx, (c.heaven ? 'Drawn by ' : 'Founded by ') + c.founder, w / 2, 226, { s: 10, c: ink, a: 'c', max: w - 24 });
      T(ctx, 'Made at atlasofcities.org', w / 2, h - 20, { f: 'N', s: 6, c: '#8d93a1', a: 'c', t: .06 });
    });
    // Where to fold (pale dashes) and the one cut in the middle.
    [1, 2, 3].forEach(function (k) { rule(ctx, k * w, 0, k * w, H, '#c3c8d2', .5, [3, 4]); });
    rule(ctx, 0, h, w, h, '#c3c8d2', .5, [3, 4]); rule(ctx, 3 * w, h, W, h, '#c3c8d2', .5, [3, 4]);
    rule(ctx, w, h, 3 * w, h, '#d0452b', 1.1);
    T(ctx, 'cut here', W / 2, h - 3, { f: 'N', s: 5.6, c: '#d0452b', a: 'c' });
  };

  // 9: two postcards, front and back (4¼ by 6 inches).
  var PC = [432, 306];
  var postcards = function (ctx, W, H, c, A) {
    var x = (W - PC[0]) / 2, y1 = (H - 2 * PC[1] - 20) / 2, y2 = y1 + PC[1] + 20, w = PC[0], h = PC[1];
    var cv = A.scene('card', function (k) { return scene(c, A.day, w, h, k, [w * .05, 62, w * .9, h - 76]); });
    ctx.drawImage(cv, x, y1, w, h);
    T(ctx, c.heaven ? 'Looking forward to' : 'Greetings from', x + 20, y1 + 30, { f: 'H', s: 21, c: c.look.accent });
    T(ctx, c.name, x + 19, y1 + 70, { f: 'D', s: 38, c: c.look.ink, max: w - 60 });
    // The second one: the greatest place in front of the rising sun.
    var p = c.places[1] || c.top, q = c.top;
    rays(ctx, x, y2, w, h, x + w / 2, y2 + h * .74, c.look.soft, '#fff', 18);
    ctx.save(); ctx.beginPath(); ctx.rect(x, y2, w, h); ctx.clip();
    disc(ctx, x + w / 2, y2 + h * .74, h * .43, c.heaven ? '#fbe7ae' : '#f6c65b');
    ctx.fillStyle = c.look.deep; ctx.beginPath(); ctx.moveTo(x, y2 + h * .82); ctx.bezierCurveTo(x + w * .3, y2 + h * .74, x + w * .7, y2 + h * .74, x + w, y2 + h * .82); ctx.lineTo(x + w, y2 + h); ctx.lineTo(x, y2 + h); ctx.closePath(); ctx.fill();
    if (q) pic(ctx, A.im(q.code), x + w * .25, y2 + 62, w * .5, h - 62 - 46);
    if (c.treeKinds[0]) { pic(ctx, A.im(c.treeKinds[0].code), x + w * .06, y2 + h * .5, w * .17, h * .33); pic(ctx, A.im(c.treeKinds[0].code), x + w * .77, y2 + h * .5, w * .17, h * .33, true); }
    ctx.restore();
    T(ctx, c.heaven ? q.name : 'Wish you were here', x + w / 2, y2 + 44, { f: 'H', s: 30, c: c.look.accent, a: 'c' });
    T(ctx, c.name + (c.heaven || !q ? '' : '  ·  ' + q.name), x + w / 2, y2 + h - 16, { f: 'N', s: 9.5, c: '#fff', a: 'c', t: .14, up: 1, max: w - 40 });
    [y1, y2].forEach(function (y) { ctx.strokeStyle = '#c3c8d2'; ctx.lineWidth = .5; ctx.strokeRect(x, y, w, h); });
  };
  var postbacks = function (ctx, W, H, c, A) {
    var x = (W - PC[0]) / 2, y1 = (H - 2 * PC[1] - 20) / 2, w = PC[0], h = PC[1];
    [y1, y1 + h + 20].forEach(function (y) {
      ctx.strokeStyle = '#c3c8d2'; ctx.lineWidth = .5; ctx.strokeRect(x, y, w, h);
      rule(ctx, x + w * .53, y + 20, x + w * .53, y + h - 20, c.look.ink, .8);
      T(ctx, (c.heaven ? '' : 'Post from ') + c.name, x + 18, y + 28, { f: 'D', s: 13, c: c.look.accent, max: w * .45 });
      lines(ctx, x + 18, y + 56, w * .46, 10, 22);
      box(ctx, x + w - 86, y + 16, 68, 80, 1, null, c.look.ink, .7);
      seal(ctx, x + w - 52, y + 56, 29, c, A, c.look.deep, '#fffdf6');
      lines(ctx, x + w * .57, y + 150, w * .39, 5, 26);
      T(ctx, 'To', x + w * .57, y + 143, { f: 'I', s: 9.4, c: '#8d93a1' });
      T(ctx, 'atlasofcities.org', x + w * .57, y + h - 12, { f: 'N', s: 5, c: '#a9afba', t: .1 });
    });
  };

  // 10: money for play, with the city's own places on it, and a pass for the founder.
  var VALUES = [[1, '#5c7f5a', '#eef4ea', 'One'], [5, '#3f6f9c', '#e9f1f8', 'Five'], [10, '#b06a24', '#fbf0e2', 'Ten'], [20, '#7a4a8c', '#f4ecf7', 'Twenty'], [50, '#a83a35', '#fbeae8', 'Fifty']];
  var rosette = function (ctx, x, y, r, c, n) {
    ctx.strokeStyle = c; ctx.lineWidth = .35;
    for (var k = 0; k < n; k++) {
      ctx.save(); ctx.translate(x, y); ctx.rotate(Math.PI * k / n); ctx.scale(1, .42);
      ctx.beginPath(); ctx.arc(0, 0, r, 0, Math.PI * 2); ctx.closePath(); ctx.stroke(); ctx.restore();
    }
  };
  var money = function (ctx, W, H, c, A) {
    var gap = 8, w = Math.min(268, (W - 48 - gap) / 2), h = 116, x0 = (W - 2 * w - gap) / 2, y0 = (H - 6 * h - 5 * gap) / 2, coin = c.look.coin, faces = c.places.length ? c.places : c.all;
    [0, 0, 1, 1, 2, 2, 3, 3, 4, 4].forEach(function (v, n) {
      var x = x0 + n % 2 * (w + gap), y = y0 + Math.floor(n / 2) * (h + gap), V = VALUES[v], p = faces[v % faces.length], cx = x + w / 2, cy = y + h / 2 + 1.5;
      ctx.fillStyle = V[2]; ctx.fillRect(x, y, w, h);
      ctx.save(); ctx.beginPath(); ctx.rect(x, y, w, h); ctx.clip();
      rosette(ctx, cx, cy, w * .47, V[1], 16);
      ctx.restore();
      ctx.strokeStyle = V[1]; ctx.lineWidth = 1.6; ctx.strokeRect(x + 5, y + 5, w - 10, h - 10); ctx.lineWidth = .5; ctx.strokeRect(x + 8, y + 8, w - 16, h - 16);
      disc(ctx, cx, cy, 37, '#fffefa', V[1], 1.4);
      pic(ctx, A.im(p.code), cx - 27, cy - 29, 54, 55, false, true);
      T(ctx, 'Bank of ' + c.name, cx, y + 17.5, { f: 'N', s: 6.6, c: V[1], a: 'c', t: .14, up: 1, max: w - 118 });
      [[x + 14, 'l'], [x + w - 14, 'r']].forEach(function (q) { T(ctx, V[0], q[0], y + 34, { f: 'D', s: 26, c: V[1], a: q[1] }); });
      T(ctx, V[3], x + 14, y + h - 27, { f: 'D', s: 13, c: V[1] }); T(ctx, V[0] === 1 ? coin[0] : coin[1], x + 14, y + h - 15, { f: 'I', s: 9.6, c: V[1] });
      if (c.founder) T(ctx, c.founder.length > 15 ? c.founder.split(' ')[0] : c.founder, x + w - 14, y + h - 27, { f: 'H', s: 13, c: V[1], a: 'r', max: 70 });
      T(ctx, c.founder ? 'Founder' : 'Play money', x + w - 14, y + h - 15, { f: 'I', s: 7.6, c: V[1], a: 'r' });
      T(ctx, 'For play only', cx, y + h - 11.4, { f: 'N', s: 4.6, c: V[1], a: 'c', t: .14, up: 1 });
    });
    // The founder's pass, and what is true about money in that world.
    var y = y0 + 5 * (h + gap), x = x0;
    box(ctx, x, y, w, h, 9, c.look.deep, null); ctx.fillStyle = '#fff'; ctx.fillRect(x, y + 30, w, h - 44);
    T(ctx, c.name, x + 13, y + 20.5, { f: 'D', s: 15, c: '#fff', max: w - 110 }); T(ctx, 'Founder’s pass', x + w - 13, y + 19.5, { f: 'N', s: 7, c: '#fff', a: 'r', t: .14, up: 1 });
    box(ctx, x + 13, y + 38, 46, 56, 3, '#fff', c.look.ink, .7); T(ctx, 'your', x + 36, y + 64, { f: 'I', s: 8, c: '#a9afba', a: 'c' }); T(ctx, 'picture', x + 36, y + 73, { f: 'I', s: 8, c: '#a9afba', a: 'c' });
    if (c.founder) T(ctx, c.founder, x + 70, y + 54, { f: 'D', s: 15, c: INK, max: w - 142 }); else rule(ctx, x + 70, y + 54, x + w - 76, y + 54, '#a9afba', .7);
    T(ctx, 'Opens every gate and every door', x + 70, y + 68, { f: 'I', s: 8.6, c: '#555b66', max: w - 142 }); T(ctx, 'in the city. Good at any hour.', x + 70, y + 79, { f: 'I', s: 8.6, c: '#555b66', max: w - 142 });
    seal(ctx, x + w - 40, y + 66, 25, c, A, c.look.deep, '#fffdf6');
    x += w + gap;
    box(ctx, x, y, w, h, 9, c.look.soft, null);
    T(ctx, 'Play the city auction', x + 13, y + 20, { f: 'D', s: 14, c: c.look.ink, max: w - 26 });
    var yy = para(ctx, 'Two to four players. Print one page of money for each. Turn over a city card. Everyone bids, and the highest bid buys it from the bank. When the cards are gone, look at the needs on yours. Whoever meets the most different needs wins. A tie? Count your money.', x + 13, y + 33.5, w - 26, { s: 8.5, lead: 10.7 });
    para(ctx, c.look.money, x + 13, yy + 2.5, w - 26, { f: 'I', s: 8, lead: 9.8, c: c.look.accent, most: 3 });
  };

  // 11: a card for every kind of building and vehicle in the city, nine on a page, the size of playing cards.
  var CARD = [180, 252];
  var cards = function (c) {
    var all = c.places.concat(c.vehicles).filter(function (p) { return p.line; }), pages = [];
    for (var k = 0; k < all.length; k += 9) (function (some) { pages.push(function (ctx, W, H, c, A) {
      var x0 = (W - 3 * CARD[0]) / 2, y0 = (H - 3 * CARD[1]) / 2;
      some.forEach(function (p, n) {
        var x = x0 + n % 3 * CARD[0], y = y0 + Math.floor(n / 3) * CARD[1], w = CARD[0], h = CARD[1], l = data.worlds[p.world];
        ctx.strokeStyle = '#c3c8d2'; ctx.lineWidth = .5; ctx.strokeRect(x, y, w, h);
        box(ctx, x + 8, y + 8, w - 16, h - 16, 8, l.deep, null);
        box(ctx, x + 13, y + 27, w - 26, h - 54, 5, '#fff', null);
        box(ctx, x + 13, y + 27, w - 26, 92, 5, l.soft, null);
        T(ctx, l.name, x + 16, y + 21, { f: 'N', s: 6.4, c: '#fff', t: .12, up: 1 }); T(ctx, p.at[0], x + w - 16, y + 21.4, { f: 'N', s: 8, c: '#fff', a: 'r' });
        pic(ctx, A.im(p.code), x + 20, y + 31, w - 40, 84, false, true);
        T(ctx, p.name, x + 20, y + 137, { f: 'D', s: 14.5, c: l.ink, max: w - 40 });
        var yy = para(ctx, p.line, x + 20, y + 150, w - 40, { s: 8.4, lead: 10.8, most: 5 }), f = p.facts[0];
        if (f && yy + 13.5 + (para(ctx, f[1], 0, 0, w - 40, { s: 8.2, lead: 10.2, dry: 1 }) - 10.2) < y + h - 30) { T(ctx, f[0], x + 20, yy + 4, { f: 'N', s: 6, c: l.accent, t: .06, max: w - 40 }); para(ctx, f[1], x + 20, yy + 13.5, w - 40, { s: 8.2, lead: 10.2, c: '#3c4048' }); }
        var need = p.needs.map(function (q) { return data.needs[q]; }).join(' · '), nw = need ? T(ctx, need, x + w - 16, y + h - 14.4, { f: 'N', s: 7, c: '#fff', a: 'r', max: w * .55 }).w + 8 : 0;
        T(ctx, c.name, x + 16, y + h - 14.5, { f: 'N', s: 6, c: '#fff', t: .1, up: 1, max: w - 32 - nw });
      });
    }); })(all.slice(k, k + 9));
    return pages;
  };

  // 12: the paper model: the ground from above on one to four sheets, and a stand-up for everything on it.
  var SHEET = [540, 720];
  var model = function (c) {
    var n = c.n, cell = Math.min(180, 1080 / n), side = cell * n, cols = Math.ceil(side / SHEET[0] - .01), rows = Math.ceil(side / SHEET[1] - .01), pages = [], i, j;
    var ground = function (i, j, no) { return function (ctx, W, H, c, A) {
      var x0 = (W - SHEET[0]) / 2, y0 = (H - SHEET[1]) / 2, w = Math.min(SHEET[0], side - i * SHEET[0]), h = Math.min(SHEET[1], side - j * SHEET[1]), k = A.mat.width / side, p, q;
      ctx.drawImage(A.mat, i * SHEET[0] * k, j * SHEET[1] * k, w * k, h * k, x0, y0, w, h);
      ctx.fillStyle = 'rgba(255,255,255,.2)'; ctx.fillRect(x0, y0, w, h);
      for (p = 1; p < n; p++) { q = p * cell - i * SHEET[0]; if (q > 2 && q < w - 2) rule(ctx, x0 + q, y0, x0 + q, y0 + h, 'rgba(255,255,255,.7)', .7, [3, 3]); q = p * cell - j * SHEET[1]; if (q > 2 && q < h - 2) rule(ctx, x0, y0 + q, x0 + w, y0 + q, 'rgba(255,255,255,.7)', .7, [3, 3]); }
      // The name of each square in its corner.
      c.st.cells.forEach(function (e, at) {
        var gx = at % n * cell - i * SHEET[0], gy = Math.floor(at / n) * cell - j * SHEET[1];
        if (gx < -1 || gy < -1 || gx > w - 14 || gy > h - 10) return;
        p = 'ABCDEFGHIJ'.charAt(at % n) + (Math.floor(at / n) + 1); q = x0 + gx + 4;
        box(ctx, q - 1.5, y0 + gy + 3, p.length * 6 + 3, 10, 2, 'rgba(255,255,255,.82)', null);
        T(ctx, p, q, y0 + gy + 10.6, { f: 'N', s: 7, c: '#3c4048' });
      });
      ctx.strokeStyle = '#8d93a1'; ctx.lineWidth = .5; ctx.setLineDash([4, 3]); ctx.strokeRect(x0, y0, w, h); ctx.setLineDash([]);
      T(ctx, 'Ground of ' + c.name + (cols * rows > 1 ? ', sheet ' + no + ' of ' + cols * rows + '. Cut along the dashes' + (i < cols - 1 ? ', tape sheet ' + (no + 1) + ' to the right' : '') + (j < rows - 1 ? (i < cols - 1 ? ' and sheet ' : ', tape sheet ') + (no + cols) + ' below' : '') + '.' : '. Cut along the dashes.'), x0, y0 + h + 12, { s: 8.4, c: '#555b66', max: SHEET[0] });
    }; };
    for (j = 0; j < rows; j++) for (i = 0; i < cols; i++) pages.push(ground(i, j, j * cols + i + 1));
    // Stand-ups: a picture on both sides, a fold at the top and a foot at each end.
    var things = [], footOf = function (h) { return 12 + h * .08; };
    c.st.cells.forEach(function (e, at) {
      var name = 'ABCDEFGHIJ'.charAt(at % n) + (Math.floor(at / n) + 1);
      if (e.b) { var t = P[e.b].kind === 't'; things.push({ code: e.b, k: at, at: name, w: cell * (t ? .6 : .92), h: cell * (t ? .74 : n > 7 && n < 9 ? .74 : .82) }); }
      if (e.p) { var v = P[e.p].kind === 'v'; things.push({ code: e.p, k: at, small: 1, at: name, w: cell * (v ? .56 : .36), h: cell * (v ? .42 : .5) }); }
    });
    things.sort(function (a, b) { return b.h - a.h || b.w - a.w || (P[a.code].name < P[b.code].name ? -1 : 1); });
    // Each strip goes in the first row with room for it, on any sheet, so that small ones fill the gaps the big ones leave.
    var sheets = [], shelves = [];
    things.forEach(function (t) {
      var th = 2 * (t.h + footOf(t.h)), at = shelves.filter(function (r) { return r.x + t.w <= SHEET[0] + .1 && th <= r.h + .1; })[0], n;
      if (!at) {
        for (n = 0; n < sheets.length && sheets[n].y + th > SHEET[1] + 14; n++);
        if (n === sheets.length) sheets.push({ y: 0, on: [] });
        at = { sheet: sheets[n], x: 0, y: sheets[n].y, h: th }; shelves.push(at); sheets[n].y += th + 6;
      }
      at.sheet.on.push({ t: t, x: at.x, y: at.y }); at.x += t.w + 5;
    });
    sheets = sheets.map(function (q) { return q.on; });
    sheets.forEach(function (some) { pages.push(function (ctx, W, H, c, A) {
      var x0 = (W - SHEET[0]) / 2, y0 = (H - SHEET[1] - 14) / 2;
      some.forEach(function (s) {
        var t = s.t, x = x0 + s.x, y = y0 + s.y, w = t.w, h = t.h, foot = footOf(h), img = A.im(t.code);
        ctx.fillStyle = c.look.soft; ctx.fillRect(x, y, w, foot); ctx.fillRect(x, y + foot + 2 * h, w, foot);
        // The far side is upside down on the paper, so both stand upright once it is folded.
        ctx.save(); ctx.translate(x + w, y + foot + h); ctx.rotate(Math.PI); pic(ctx, img, 4, 5, w - 8, h - 6, true); ctx.restore();
        pic(ctx, img, x + 4, y + foot + h + 5, w - 8, h - 6);
        ctx.strokeStyle = '#8d93a1'; ctx.lineWidth = .6; ctx.strokeRect(x, y, w, 2 * (h + foot));
        rule(ctx, x, y + foot + h, x + w, y + foot + h, '#8d93a1', .6, [3, 2.5]); rule(ctx, x, y + foot, x + w, y + foot, '#b9bfca', .5, [2, 2]); rule(ctx, x, y + foot + 2 * h, x + w, y + foot + 2 * h, '#b9bfca', .5, [2, 2]);
        T(ctx, t.at, w < 60 ? x + w / 2 : x + w - 4, y + foot + 2 * h + 9, { f: 'N', s: 6.8, c: c.look.accent, a: w < 60 ? 'c' : 'r' }); if (w >= 60) T(ctx, P[t.code].name, x + 4, y + foot + 2 * h + 9, { f: 'S', s: 6.8, c: c.look.ink, max: w - 26 });
      });
    }); });
    return { pages: pages, sheets: cols * rows, things: things.length, cell: cell, stand: things };
  };

  // The first page: how to print, and what to do with each part. pages: [first, last] page of each part.
  var START = {
    poster: ['The posters', 'One by day and one by night, to hang on the wall.'],
    news: ['The newspaper', 'Print both pages on one sheet. The second page is for your reporter.'],
    charter: ['The charter', 'Sign it, find a witness, and frame it.'],
    map: ['The street map', 'One page to hang up and one to solve.'],
    guide: ['The pocket guide', 'One sheet that folds into eight small pages, as shown below.'],
    cards: ['The city cards', 'One for each kind of building and vehicle. Cut them out and sort them.'],
    post: ['The postcards', 'Print both pages on one sheet. On thick paper they can really go by mail.'],
    money: ['The money and the pass', 'Print more whenever the bank runs out. The auction game is on the page.'],
    model: ['The paper model', 'Lay out the ground, then stand every place on its square.'],
    color: ['The coloring page', 'The whole city, waiting for your colors.'],
  };
  var arrow = function (ctx, x1, y1, x2, y2, bend, c) {
    var mx = (x1 + x2) / 2, my = (y1 + y2) / 2 - bend, a = Math.atan2(y2 - my, x2 - mx);
    ctx.strokeStyle = c; ctx.lineWidth = 1.3; ctx.setLineDash([]);
    ctx.beginPath(); ctx.moveTo(x1, y1); ctx.bezierCurveTo(mx, my, mx, my, x2, y2); ctx.stroke();
    ctx.beginPath(); ctx.moveTo(x2 + 2 * Math.cos(a), y2 + 2 * Math.sin(a)); ctx.lineTo(x2 - 6 * Math.cos(a - .5), y2 - 6 * Math.sin(a - .5)); ctx.lineTo(x2 - 6 * Math.cos(a + .5), y2 - 6 * Math.sin(a + .5)); ctx.closePath(); ctx.fillStyle = c; ctx.fill();
  };
  var shape = function (ctx, pts, fill, line, lw) {
    ctx.beginPath(); pts.forEach(function (p, n) { ctx[n ? 'lineTo' : 'moveTo'](p[0], p[1]); }); ctx.closePath();
    if (fill) { ctx.fillStyle = fill; ctx.fill(); }
    if (line) { ctx.strokeStyle = line; ctx.lineWidth = lw || .9; ctx.stroke(); }
  };
  var start = function (parts) {
    return function (ctx, W, H, c, A) {
      var m = 34, w = W - 2 * m, y = m + 34, ink = c.look.ink, acc = c.look.accent, soft = c.look.soft;
      T(ctx, 'Welcome to ' + c.name, m, y, { f: 'D', s: 34, c: ink, max: w - 96 });
      T(ctx, 'Everything in this file was made from your own city.', m, y + 18, { f: 'I', s: 12, c: '#555b66' });
      seal(ctx, W - m - 40, m + 34, 40, c, A, c.look.deep, '#fffdf6');
      y += 40;
      box(ctx, m, y, w, 58, 6, soft, null);
      T(ctx, 'Before you print', m + 14, y + 20, { f: 'D', s: 13.5, c: ink });
      para(ctx, 'Choose “Actual size” or 100% in the print window, so that everything fits together. Plain paper is fine for all of it. Thick paper is better for the cards, the postcards and the paper model.', m + 14, y + 35, w - 28, { s: 10, lead: 13.2 });
      y += 84;
      var list1 = parts.filter(function (p) { return START[p.id]; }), at = 2, half = (w - 22) / 2, rows = Math.ceil(list1.length / 2), step = 45;
      list1.forEach(function (p, n) {
        var x = m + (n >= rows ? half + 22 : 0), yy = y + n % rows * step, last = at + p.pages.length - 1, s = p.id === 'charter' && c.heaven ? ['The verse page', 'What the Bible says about the city God builds.'] : START[p.id];
        box(ctx, x, yy - 13, 40, 18, 9, c.look.deep, null); T(ctx, at === last ? 'p. ' + at : at + '–' + last, x + 20, yy - .5, { f: 'N', s: 8.6, c: '#fff', a: 'c' });
        T(ctx, s[0], x + 49, yy, { f: 'D', s: 13.5, c: ink });
        para(ctx, s[1], x + 49, yy + 13, half - 49, { s: 9.2, lead: 11.8 });
        at = last + 1;
      });
      y += rows * step + 8;
      // How to fold the guide.
      var has = function (id) { return parts.some(function (p) { return p.id === id; }); }, q = w / 4, fx = function (n) { return m + n * q; }, red = '#d0452b', k;
      var cap2 = function (n, s, y) { T(ctx, n + 1, fx(n), y, { f: 'D', s: 15, c: acc }); para(ctx, s, fx(n) + 13, y, q - 26, { s: 9, lead: 11.6 }); };
      if (has('guide')) {
        T(ctx, 'Fold the pocket guide', m, y, { f: 'D', s: 16, c: ink }); y += 12;
        var gw = 104, gh = 80, gx, gy = y + 4;
        gx = fx(0) + 6; box(ctx, gx, gy, gw, gh, 1, soft, ink, .9);
        [1, 2, 3].forEach(function (i) { rule(ctx, gx + i * gw / 4, gy, gx + i * gw / 4, gy + gh, ink, .7, [3, 2.5]); }); rule(ctx, gx, gy + gh / 2, gx + gw, gy + gh / 2, ink, .7, [3, 2.5]);
        gx = fx(1) + 32; box(ctx, gx, gy, gw / 2, gh, 1, soft, ink, .9); rule(ctx, gx + gw / 4, gy, gx + gw / 4, gy + gh, ink, .7, [3, 2.5]); rule(ctx, gx + gw / 4, gy + gh / 2, gx + gw / 2, gy + gh / 2, ink, .7, [3, 2.5]);
        rule(ctx, gx, gy + gh / 2, gx + gw / 4, gy + gh / 2, red, 1.8); T(ctx, 'fold', gx - 6, gy + gh / 2 + 3, { f: 'I', s: 8.4, a: 'r', c: '#555b66' });
        gx = fx(2) + 6; gy += 20;
        shape(ctx, [[gx, gy], [gx + 26, gy], [gx + 26, gy + 40], [gx, gy + 40]], soft, ink); shape(ctx, [[gx + 78, gy], [gx + 104, gy], [gx + 104, gy + 40], [gx + 78, gy + 40]], soft, ink);
        shape(ctx, [[gx + 26, gy], [gx + 52, gy - 13], [gx + 52, gy + 27], [gx + 26, gy + 40]], '#fff', ink); shape(ctx, [[gx + 52, gy - 13], [gx + 78, gy], [gx + 78, gy + 40], [gx + 52, gy + 27]], '#fff', ink);
        shape(ctx, [[gx + 26, gy], [gx + 52, gy + 13], [gx + 52, gy + 53], [gx + 26, gy + 40]], soft, ink); shape(ctx, [[gx + 52, gy + 13], [gx + 78, gy], [gx + 78, gy + 40], [gx + 52, gy + 53]], soft, ink);
        arrow(ctx, gx - 12, gy + 20, gx - 2, gy + 20, 0, red); arrow(ctx, gx + 116, gy + 20, gx + 106, gy + 20, 0, red);
        gx = fx(3) + 34; gy -= 14;
        shape(ctx, [[gx + 6, gy + 3], [gx + 50, gy - 5], [gx + 50, gy + 63], [gx + 6, gy + 73]], '#fff', ink); shape(ctx, [[gx, gy + 6], [gx + 44, gy + 6], [gx + 44, gy + 76], [gx, gy + 76]], c.look.deep, ink);
        T(ctx, c.name, gx + 22, gy + 36, { f: 'D', s: 11, c: '#fff', a: 'c', max: 36 });
        y += 102;
        cap2(0, 'Fold the whole sheet on every line, and open it again.', y); cap2(1, 'Fold it in half like a card. Cut the red line, from the fold to the middle.', y);
        cap2(2, 'Open it, fold it the long way, and push both ends together.', y); cap2(3, 'Fold it round into a book, with the cover in front.', y);
        y += 56;
      }
      if (has('model') && y + 120 < H - m) {
        T(ctx, 'Stand up the city', m, y, { f: 'D', s: 16, c: ink }); y += 14;
        var img = A.im(c.top.code), sy = y;
        gx = fx(0) + 38;
        ctx.fillStyle = soft; ctx.fillRect(gx, sy, 42, 10); ctx.fillRect(gx, sy + 72, 42, 10);
        ctx.save(); ctx.translate(gx + 42, sy + 41); ctx.rotate(Math.PI); pic(ctx, img, 3, 3, 36, 26, true); ctx.restore(); pic(ctx, img, gx + 3, sy + 44, 36, 26);
        ctx.strokeStyle = ink; ctx.lineWidth = .9; ctx.strokeRect(gx, sy, 42, 82); [10, 41, 72].forEach(function (d) { rule(ctx, gx, sy + d, gx + 42, sy + d, ink, .7, [3, 2.5]); });
        gx = fx(1) + 34; shape(ctx, [[gx + 26, sy + 16], [gx + 44, sy + 76], [gx + 8, sy + 76]], '#fff', ink, 1.2); rule(ctx, gx + 13, sy + 73.5, gx + 41, sy + 73.5, red, 1.6);
        T(ctx, 'glue', gx + 50, sy + 77, { f: 'I', s: 8.4, c: '#555b66' });
        gx = fx(2) + 12; shape(ctx, [[gx, sy + 62], [gx + 50, sy + 40], [gx + 100, sy + 62], [gx + 50, sy + 84]], c.look.soft, ink); shape(ctx, [[gx + 25, sy + 51], [gx + 75, sy + 73]], null, ink, .6); shape(ctx, [[gx + 75, sy + 51], [gx + 25, sy + 73]], null, ink, .6);
        pic(ctx, img, gx + 24, sy + 6, 52, 58);
        T(ctx, c.top.at[0], gx + 84, sy + 40, { f: 'N', s: 9, c: acc });
        gx = fx(3) + 12; c.places.concat(c.treeKinds).slice(0, 3).forEach(function (p, n) { pic(ctx, A.im(p.code), gx + n * 34, sy + 26, 40, 56); });
        y += 102;
        cap2(0, 'Cut out each strip. Fold on the dashes.', y); cap2(1, 'Glue one foot on top of the other. It stands like a tent.', y); cap2(2, 'Its foot says where it goes: letter first, then number.', y); cap2(3, 'Play. Move the places around as often as you like.', y);
      }
      T(ctx, 'Made at atlasofcities.org/play/city-builder/', W / 2, H - 14, { f: 'N', s: 5.8, c: '#8d93a1', a: 'c', t: .08 });
    };
  };

  // ---------- One city, ready to draw ----------
  // o: name, founder, date (a Date), paper ('A4' or 'Letter'), parts (a list of ids: only these), print (how fine the pictures
  // are: 1 for 300 dots per inch, less for a phone with little memory; nothing for a screen).
  var kept = null;      // the pictures of the last city on screen: a new name on its pages takes no new painting
  var open = function (code, o) {
    o = o || {};
    var got = art.read(code), st = got && got.state;
    if (!st || !st.cells.some(function (e) { return e.b || e.p; })) return Promise.reject(new Error('empty'));
    var c = survey(st, { name: o.name || got.name, founder: o.founder, date: o.date }), W = o.paper === 'A4' ? 595 : 612, H = o.paper === 'A4' ? 842 : 792;
    var color = !o.parts || o.parts.indexOf('color') >= 0, key = [art.encode(st, ''), W, color].join(' '), again = !o.print && kept && kept.key === key;
    var im = {}, scenes = {}, A = again ? kept : { key: key, im: function (k) { return im[k]; }, scene: function (key, fn) { return scenes[key] || (scenes[key] = fn(o.print ? o.print * 300 / 72 : 2)); } };
    var made = model(c), some = c.places.length + c.vehicles.length > 0;
    var parts = [
      { id: 'poster', name: 'Posters', pages: [[H, W, poster(false)], [H, W, poster(true)]] },
      c.heaven ? null : { id: 'news', name: 'Newspaper', pages: [[W, H, front], [W, H, back]] },
      { id: 'charter', name: c.heaven ? 'Verse page' : 'Founder’s charter', pages: [[W, H, charter]] },
      { id: 'color', name: 'Coloring page', pages: [[H, W, coloring]] },
      { id: 'map', name: 'Street map', pages: [[W, H, street], [W, H, explore]] },
      { id: 'guide', name: 'Pocket guide', pages: [[H, W, guide]] },
      some ? { id: 'cards', name: 'City cards', pages: cards(c).map(function (f) { return [W, H, f]; }) } : null,
      { id: 'post', name: 'Postcards', pages: [[W, H, postcards], [W, H, postbacks]] },
      c.heaven ? null : { id: 'money', name: 'Money and pass', pages: [[W, H, money]] },
      { id: 'model', name: 'Paper model', pages: made.pages.map(function (f) { return [W, H, f]; }) },
    ].filter(function (p) { return p && p.pages.length && (!o.parts || o.parts.indexOf(p.id) >= 0); });
    if (!o.parts || o.first) parts.unshift({ id: 'start', name: 'Start here', pages: [[W, H, start(parts.slice())]] });
    parts.forEach(function (p) { p.pages = p.pages.map(function (x) { return { w: x[0], h: x[1], draw: function (ctx) { x[2](ctx, x[0], x[1], c, A); } }; }); });
    var out = function () { return { city: c, parts: parts, model: { sheets: made.sheets, things: made.things }, mat: A.mat, im: A.im, cell: made.cell, stand: made.stand }; };
    if (again) return Promise.resolve(out());
    var size = function (src) { return o.print ? art.grand(src) : src.replace('-240.webp', '-480.webp'); };
    var jobs = c.all.map(function (p) { return art.loadImg(size(P[p.code].src)).then(function (i) { return i || art.loadImg(P[p.code].src); }).then(function (i) { im[p.code] = i; }); });
    var wide = o.print ? Math.round(3200 * o.print) : 1500, sharp = o.print ? 2 : 1;
    if (color) jobs.push(flat.paint(st, o.print ? Math.round(2700 * o.print) : 1300, st.n > 4 ? 1 : sharp, false, true).then(function (cv) { A.forms = cv; }));
    return Promise.all([ready(), art.paint(st, wide, sharp, false, true), art.paint(st, wide, sharp, true, true), art.plan(st, o.print ? Math.round(2300 * o.print) : 1000, sharp), art.plan(st, o.print ? Math.round(3400 * o.print) : 900, sharp)].concat(jobs)).then(function (all) {
      A.day = all[1]; A.night = all[2]; A.plan = all[3]; A.mat = all[4].canvas;
      if (all[4].off) {      // the old street grid has a street around the squares: the model leaves it out
        var cv = document.createElement('canvas'), q = Math.round(all[4].cell * st.n);
        cv.width = cv.height = q; cv.getContext('2d').drawImage(all[4].canvas, all[4].off, all[4].off, q, q, 0, 0, q, q); A.mat = cv;
      }
      A.mat.solid = A.plan.canvas.solid = true;
      if (!o.print) kept = A;
      return out();
    });
  };
  // A page as a canvas, w pixels wide.
  var preview = function (page, w) {
    var cv = document.createElement('canvas'), ctx = cv.getContext('2d'), k = w / page.w;
    cv.width = Math.round(w); cv.height = Math.round(page.h * k);
    ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, cv.width, cv.height);
    ctx.imageSmoothingQuality = 'high';
    ctx.scale(k, k);
    page.draw(ctx);
    return cv;
  };
  // The side of a stand-up you see once it is folded, px pixels wide (for the table on the product page).
  var standee = function (img, t, px) {
    var cv = document.createElement('canvas'), ctx = cv.getContext('2d'), k = px / t.w, g;
    cv.width = Math.round(px); cv.height = Math.round(t.h * k);
    ctx.fillStyle = '#fffefb'; ctx.fillRect(0, 0, cv.width, cv.height);
    ctx.imageSmoothingQuality = 'high';
    ctx.scale(k, k);
    pic(ctx, img, 4, 5, t.w - 8, t.h - 6);
    // Paper in the light: a bright fold at the top, a little shade at the foot, and the cut edge.
    g = ctx.createLinearGradient(0, 0, 0, t.h); g.addColorStop(0, 'rgba(255,255,255,.25)'); g.addColorStop(.5, 'rgba(60,44,16,0)'); g.addColorStop(1, 'rgba(60,44,16,.12)');
    ctx.fillStyle = g; ctx.fillRect(0, 0, t.w, t.h);
    ctx.strokeStyle = '#c9c1b0'; ctx.lineWidth = 1.2; ctx.strokeRect(.6, .6, t.w - 1.2, t.h - 1.2);
    return cv;
  };
  // The same pens for the pages of a whole class (classatlas.js), the treasure hunt and the detective cases.
  var tools = { P: P, rays: rays, place: place, survey: survey, scene: scene, flat: flat, lineArt: lineArt, INK: INK, CARD: CARD, setFont: setFont, canSpell: canSpell, T: T, split: split, para: para, cap: cap, low: low, an: an, list: list,
    count: count, word: word, the: the, where: where, rr: rr, box: box, rule: rule, disc: disc, star: star, round: round, lines: lines, shape: shape, arrow: arrow, border: border, compass: compass, chart: chart, pic: pic, MONTHS: MONTHS };
  return { ready: ready, open: open, preview: preview, standee: standee, read: art.read, art: art, fonts: files, canSpell: canSpell, FONTS: FONTS, data: data, tools: tools };
};
