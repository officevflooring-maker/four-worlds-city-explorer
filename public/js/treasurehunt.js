// The Seven Worlds Treasure Hunt (/treasure-hunt/): a parent types where the envelopes will hide, and every clue is written from that, in
// the way of its world: picture signs, moved letters, a castle to walk through, a street map, a lake, lamps. The last place stands
// on a picture of the Heavenly City, cut in pieces, one in each envelope. Drawn with the pens of the City Founder's Kit
// (founderskit.js), in points, so the same code paints the preview on a screen and, on the buyer's page, the PDF. Everything
// happens in the visitor's browser: the names and the places go nowhere.
//   var hunt = TreasureHunt(kit, more)     kit: FoundersKit(data); more: /assets/treasure-hunt/hunt.json (build/treasurehunt.php)
//   hunt.check('Under the couch')          → {text, n, bad}: bad says in words what is wrong, '' when nothing is
//   hunt.open({name, age, places, short, help, guests, paper, print, parts}) → a promise of {parts: [{id, name, pages: [{w, h, draw}]}], stops}
//   places: where envelope 2, 3 and so on hide, and last the treasure: seven of them, or five in a short hunt
window.TreasureHunt = function (kit, more) {
  'use strict';
  var t = kit.tools, T = t.T, para = t.para, box = t.box, rule = t.rule, disc = t.disc, star = t.star, pic = t.pic, P = t.P, INK = t.INK, art = kit.art, data = kit.data;
  var ABC = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', GRAY = '#565c68', M = 36, LEAST = 3, MOST = 20;
  var HEAVEN = 'heaven', LONG = ['egypt', 'roman', 'medieval', 'modern', 'green', 'future'], SHORT = ['egypt', 'medieval', 'modern', 'green'];

  // ---------- Words ----------
  var check = function (s) {
    var plain = String(s || '').normalize('NFD').replace(/[\u0300-\u036f'\u2019`.,!]/g, '').replace(/[-\u2013\u2014\/]/g, ' ').replace(/\s+/g, ' ').trim().toUpperCase(), n = plain.replace(/ /g, '').length, bad = '';
    if (/\d/.test(plain)) bad = 'Write numbers as words: “two”, not “2”.';
    else if (/[^A-Z ]/.test(plain)) bad = 'Only the letters A to Z work in the codes.';
    else if (n && n < LEAST) bad = 'A little longer, please: three letters or more.';
    else if (n > MOST || plain.split(' ').some(function (w) { return w.length > 15; })) bad = 'A little shorter, please: ' + MOST + ' letters or fewer.';
    return { text: plain, n: n, bad: bad };
  };
  var poss = function (s) { return s + (/s$/i.test(s) ? '\u2019' : '\u2019s'); };
  var roman = function (n) { var o = ''; [[10, 'X'], [9, 'IX'], [5, 'V'], [4, 'IV'], [1, 'I']].forEach(function (r) { while (n >= r[0]) { o += r[1]; n -= r[0]; } }); return o; };
  // The same words make the same castle and the same map every time: on the screen, on paper, and when one page is printed again.
  var luck = function (str) {
    var h = 1779033703 ^ str.length, k;
    for (k = 0; k < str.length; k++) { h = Math.imul(h ^ str.charCodeAt(k), 3432918353); h = h << 13 | h >>> 19; }
    return function () { h = Math.imul(h ^ h >>> 16, 2246822507); h = Math.imul(h ^ h >>> 13, 3266489909); h ^= h >>> 16; return (h >>> 0) / 4294967296; };
  };
  var mix = function (a, rnd) { a = a.slice(); for (var k = a.length - 1; k > 0; k--) { var j = Math.floor(rnd() * (k + 1)), x = a[k]; a[k] = a[j]; a[j] = x; } return a; };

  // ---------- A place to write ----------
  // One box for each letter, as big as fits; words stay whole. Gives {c: how wide a box is, rows: [[{ch, n, x}]], w: of each row}.
  var lay = function (text, w, c, most) {
    var words = text.split(' '), rows, k;
    for (; c > 12; c -= .5) {
      rows = [[]]; var now = 0, n = 0, ok = true;
      for (k = 0; k < words.length; k++) {
        var wide = words[k].length * c;
        if (wide > w) { ok = false; break; }
        if (now && now + c * .55 + wide > w) { rows.push([]); now = 0; }
        if (now) now += c * .55;
        for (var q = 0; q < words[k].length; q++) { rows[rows.length - 1].push({ ch: words[k][q], n: n++, x: now }); now += c; }
      }
      if (ok && rows.length <= most) break;
    }
    return { c: c, rows: rows.map(function (r) { var full = r[r.length - 1].x + c; r.forEach(function (o) { o.x += (w - full) / 2; }); return r; }) };
  };
  // The boxes of a message, with something above each of them: over(letter, x, y, w, h) draws it. help: every second letter is there already.
  var cells = function (ctx, text, x, y, w, o) {
    var L = lay(text, w, o.c, o.most || 2), up = o.up || 0, size = Math.min(L.c - 3, o.box || 27), gap = o.gap === undefined ? 12 : o.gap;
    L.rows.forEach(function (row, r) {
      var top = y + r * (up + size + gap);
      row.forEach(function (q) {
        var bx = x + q.x + (L.c - size) / 2;
        if (o.over) o.over(q.ch, x + q.x, top, L.c, up, q.n);
        box(ctx, bx, top + up, size, size, 3, '#ffffff', INK, 1);
        if (o.help && q.n % 2 === 0) T(ctx, q.ch, bx + size / 2, top + up + size * .74, { f: 'N', s: size * .62, c: '#6a7180', a: 'c' });
      });
    });
    return y + L.rows.length * (up + size + gap) - gap;
  };
  var high = function (text, w, o) { var L = lay(text, w, o.c, o.most || 2), size = Math.min(L.c - 3, o.box || 27), gap = o.gap === undefined ? 12 : o.gap; return L.rows.length * ((o.up || 0) + size + gap) - gap; };

  // ---------- The page of a clue ----------
  // The band at the top: the sky and the hills of its world, with places in front.
  var horizon = function (ctx, A, w, x, y, ww, h, sky) {
    var im = A.im['~' + w], hh;
    ctx.save(); t.rr(ctx, x, y, ww, h, 12); ctx.clip();
    ctx.fillStyle = sky; ctx.fillRect(x, y, ww, h);
    if (im) { hh = ww * im.naturalHeight / im.naturalWidth; ctx.drawImage(im, x, Math.max(y + h * .1, y + h - hh), ww, hh); }
    ctx.restore();
  };
  var medal = function (ctx, n, x, y, r, look) { disc(ctx, x, y, r, look.ink); disc(ctx, x, y, r - 3.5, null, '#ffffff', 1.1); T(ctx, n, x, y + r * .37, { f: 'D', s: r * 1.08, c: '#ffffff', a: 'c' }); };
  var band = function (ctx, A, W, H, c, h) {
    horizon(ctx, A, c.world, M - 8, M - 8, W - 2 * M + 16, h, c.sky);
    c.front.forEach(function (f) { pic(ctx, A.im[f[0]], M - 8 + f[1] * (W - 2 * M + 16), M - 8 + h - f[3] * h - 4, f[2] * (W - 2 * M + 16), f[3] * h, f[4]); });
    box(ctx, M - 8, M - 8, W - 2 * M + 16, h, 12, null, c.look.ink, 1.6);
  };
  var clue = function (c) {
    return function (ctx, W, H, S, A) {
      var w = W - 2 * M, h = c.band || 118, y = M - 8 + h, k = c.look, foot = H - 98;
      if (c.paint) c.paint(ctx, W, H, S, A, c, h); else band(ctx, A, W, H, c, h);
      medal(ctx, c.n, M + 24, y + 16, 29, k);
      T(ctx, data.worlds[c.world].name, M + 66, y + 22, { f: 'N', s: 9.8, c: k.accent, t: .1, up: 1 });
      T(ctx, c.title, M + 65, y + 49, { f: 'D', s: 29, c: k.ink, max: w - 65 });
      y = para(ctx, c.story(S), M, y + 76, w, { s: 12.8, lead: 17, c: INK });
      y = para(ctx, c.how(S), M, y + 4, w, { f: 'N', s: 10.8, lead: 15.4, c: k.deep });
      c.puzzle(ctx, M, y + 2, w, foot - 12 - y - 2, S, A, c);
      // At the foot: one true thing, and how to walk to the next place.
      var half = (w - 12) / 2;
      [[M, 'It\u2019s true!', c.truth], [M + half + 12, 'How to get there', c.walk]].forEach(function (b, n) {
        box(ctx, b[0], foot, half, 66, 8, n ? k.soft : '#ffffff', k.ink, 1);
        T(ctx, b[1], b[0] + 12, foot + 17, { f: 'D', s: 13, c: k.accent });
        para(ctx, b[2], b[0] + 12, foot + 32, half - 24, { s: 10.2, lead: 13, c: INK });
      });
      T(ctx, S.title, W / 2, H - 15, { f: 'I', s: 8.6, c: GRAY, a: 'c', max: w });
    };
  };

  // ---------- Six ways to write ----------
  // 1. Picture signs. Some stand for two letters, as on the site's own page about hieroglyphs.
  var KEY = [['A', 'a'], ['B', 'b'], ['C K', 'k'], ['D', 'd'], ['E Y', 'y'], ['F V', 'f'], ['G', 'g'], ['H', 'h'], ['I', 'i'], ['J', 'j'], ['L', 'l'], ['M', 'm'], ['N', 'n'], ['O', 'o'], ['P', 'p'], ['Q', 'q'], ['R', 'r'], ['S', 's'], ['T', 't'], ['U W', 'w'], ['X', 'k s'], ['Z', 'z']], SIGN = {};
  KEY.forEach(function (k) { k[0].split(' ').forEach(function (ch) { SIGN[ch] = k[1].split(' '); }); });
  var sign = function (ctx, A, ids, x, y, w, h) {
    var part = (w - (ids.length - 1) * 2) / ids.length;
    ids.forEach(function (id, n) {
      var s = more.signs[id], k = Math.min(part / s[0], h / 100), iw = s[0] * k, ih = s[1] * k;
      if (A.im['#' + id]) ctx.drawImage(A.im['#' + id], x + n * (part + 2) + (part - iw) / 2, s[3] || ih > h * .8 ? y + h - ih : y + (h - ih) / 2, iw, ih);
    });
  };
  var egypt = function (ctx, x, y, w, h, S, A, c) {
    var o = { c: 56, up: 54, box: 31, gap: 14, help: S.help, most: 2, over: function (ch, cx, cy, cw, ch2) { sign(ctx, A, SIGN[ch], cx + 3, cy, cw - 6, ch2 - 7); } };
    var need = high(S.text[c.n - 1], w - 24, o), rowH = Math.min(74, (h - need - 72) / 2), free = h - need - 46 - 2 * rowH, top = y + 6;
    box(ctx, x, top, w, need + 28, 10, c.look.soft, c.look.accent, 1.2);
    cells(ctx, S.text[c.n - 1], x + 12, top + 14, w - 24, o);
    top += need + 28 + Math.max(6, Math.min(22, free / 2)) + 12;
    T(ctx, 'The key', x, top, { f: 'D', s: 15, c: c.look.ink });
    T(ctx, 'Two letters on one sign? Try both, and see which one makes a word.', x + w, top, { f: 'I', s: 10.6, c: GRAY, a: 'r' });
    var cw = w / 11;
    KEY.forEach(function (k, n) {
      var kx = x + n % 11 * cw, ky = top + 9 + Math.floor(n / 11) * rowH;
      box(ctx, kx + 1.5, ky, cw - 3, rowH - 4, 4, '#ffffff', '#b9ab8c', .8);
      sign(ctx, A, k[1].split(' '), kx + 5, ky + 5, cw - 10, rowH - 27);
      T(ctx, k[0], kx + cw / 2, ky + rowH - 9.5, { f: 'N', s: 12.5, c: c.look.ink, a: 'c' });
    });
  };

  // 2. Every letter moved along, as Julius Caesar did it. Everyone moves as many places as the child turns years old.
  var rome = function (ctx, x, y, w, h, S, A, c) {
    var o = { c: 40, up: 30, box: 27, gap: 14, help: S.help, over: function (ch, cx, cy, cw) { T(ctx, ABC[(ABC.indexOf(ch) + S.move) % 26], cx + cw / 2, cy + 21, { f: 'C', s: Math.min(23, cw * .68), c: c.look.ink, a: 'c' }); } };
    var end = cells(ctx, S.text[c.n - 1], x, y + 8, w, o), room = y + h - end - 8, R = Math.min(room / 2 - 10, 138), cx = x + w / 2, cy = end + 8 + (room - 12) / 2, k;
    disc(ctx, cx, cy, R, c.look.deep, c.look.ink, 2); disc(ctx, cx, cy, R * .8, '#fff8ea', c.look.ink, 1); disc(ctx, cx, cy, R * .56, c.look.accent, c.look.ink, 1);
    for (k = 0; k < 26; k++) {
      var a = Math.PI * 2 * k / 26;
      ctx.save(); ctx.translate(cx, cy); ctx.rotate(a);
      T(ctx, ABC[(k + S.move) % 26], 0, -R * .845, { f: 'C', s: R * .125, c: '#ffffff', a: 'c' });
      T(ctx, ABC[k], 0, -R * .625, { f: 'N', s: R * .125, c: INK, a: 'c' });
      ctx.rotate(Math.PI / 26);
      rule(ctx, 0, -R, 0, -R * .56, 'rgba(60,20,16,.45)', .6);
      ctx.restore();
    }
    star(ctx, cx, cy, R * .5, '#d9975f', 16, .72); disc(ctx, cx, cy, R * .33, '#f6d9a8', c.look.ink, 1);
    T(ctx, roman(S.move), cx, cy + R * .075, { f: 'C', s: R * .22, c: c.look.ink, a: 'c', max: R * .56 });
    var side = (w - 2 * R) / 2 - 16;
    pic(ctx, A.im['rpeople-6'], x, cy - R * .8, side, R * 1.75); pic(ctx, A.im['rpeople-2'], x + w - side, cy - R * .8, side, R * 1.75);
    T(ctx, 'Outside: secret letters', x + side / 2, cy + R + 6, { f: 'I', s: 9.4, c: GRAY, a: 'c', max: side + 10 });
    T(ctx, 'Inside: true letters', x + w - side / 2, cy + R + 6, { f: 'I', s: 9.4, c: GRAY, a: 'c', max: side + 10 });
  };

  // 3. A castle with one way through. The letters on that way are the message; the other rooms have letters, too.
  var castle = function (text, cols, rows, rnd) {
    var letters = text.replace(/ /g, '').split(''), N = cols * rows, from = (rows - 1) * cols, to = cols - 1, best = null, tries, k;
    for (tries = 0; tries < 60; tries++) {
      var open = {}, came = [], seen = [], stack = [from];
      seen[from] = true;
      while (stack.length) {
        var at = stack[stack.length - 1], x = at % cols, y = Math.floor(at / cols);
        var ways = [[x - 1, y], [x + 1, y], [x, y - 1], [x, y + 1]].filter(function (q) { return q[0] >= 0 && q[1] >= 0 && q[0] < cols && q[1] < rows && !seen[q[1] * cols + q[0]]; }).map(function (q) { return q[1] * cols + q[0]; });
        if (!ways.length || at === to) { stack.pop(); continue; }
        var next = ways[Math.floor(rnd() * ways.length)];
        seen[next] = true; came[next] = at; open[Math.min(at, next) + ' ' + Math.max(at, next)] = true; stack.push(next);
      }
      var path = []; for (k = to; k !== undefined; k = came[k]) path.unshift(k);
      var fit = Math.abs(path.length - Math.max(letters.length * 2.1, N * .36));
      if (path.length >= letters.length + 4 && (!best || fit < best.fit)) best = { fit: fit, open: open, path: path };
      if (best && best.fit < 4) break;
    }
    // The letters stand on the way with rooms between them, never in the first or the last room.
    var put = {}, room = best.path.length - 2;
    letters.forEach(function (ch, n) { put[best.path[1 + Math.floor((n + .5) * room / letters.length)]] = ch; });
    var on = {}; best.path.forEach(function (p) { on[p] = true; });
    var off = []; for (k = 0; k < N; k++) if (!on[k]) off.push(k);
    mix(off, rnd).slice(0, Math.round(off.length * .55)).forEach(function (p) { put[p] = 'AAABCDEEEEFGHIIKLMNNOOPRRSSTTUWY'[Math.floor(rnd() * 32)]; });
    return { open: best.open, put: put, path: best.path, from: from, to: to };
  };
  var medieval = function (ctx, x, y, w, h, S, A, c) {
    var o = { c: 36, box: 26, gap: 8, help: S.help }, text = S.text[c.n - 1], need = high(text, w, o), side = 62, mh = h - need - 26, cols = 13, q = (w - 2 * side) / cols, rows = Math.max(7, Math.min(11, Math.floor(mh / q))), key = text + cols + rows;
    var C = A.made[key] || (A.made[key] = castle(text, cols, rows, luck(key))), mx = x + side, my = y + 8 + Math.max(0, (mh - rows * q) / 2), mw = cols * q, k, n, a, b;
    box(ctx, mx - 7, my - 7, mw + 14, rows * q + 14, 2, '#cfc8b8', c.look.ink, 1);
    for (k = 0; k < cols; k++) { box(ctx, mx - 7 + k * (mw + 14) / cols + 3, my - 16, (mw + 14) / cols * .58, 9, .5, '#cfc8b8', c.look.ink, 1); }   // battlements
    ctx.fillStyle = '#fffdf6'; ctx.fillRect(mx, my, mw, rows * q);
    ctx.fillRect(mx - 8.5, my + (rows - 1) * q + 1.5, 10, q - 3); ctx.fillRect(mx + mw - 1.5, my + 1.5, 10, q - 3);
    Object.keys(C.put).forEach(function (p) { T(ctx, C.put[p], mx + (p % cols + .5) * q, my + (Math.floor(p / cols) + .5) * q + 5.6, { f: 'N', s: 15.5, c: INK, a: 'c' }); });
    // Walls where no door is open, in long straight pieces.
    for (n = 1; n < rows; n++) for (a = null, k = 0; k <= cols; k++) { b = k < cols && !C.open[((n - 1) * cols + k) + ' ' + (n * cols + k)]; if (b && a === null) a = k; if (!b && a !== null) { rule(ctx, mx + a * q - 1, my + n * q, mx + k * q + 1, my + n * q, c.look.ink, 2.2); a = null; } }
    for (n = 1; n < cols; n++) for (a = null, k = 0; k <= rows; k++) { b = k < rows && !C.open[(k * cols + n - 1) + ' ' + (k * cols + n)]; if (b && a === null) a = k; if (!b && a !== null) { rule(ctx, mx + n * q, my + a * q - 1, mx + n * q, my + k * q + 1, c.look.ink, 2.2); a = null; } }
    rule(ctx, mx, my, mx + mw, my, c.look.ink, 2.2); rule(ctx, mx, my + rows * q, mx + mw, my + rows * q, c.look.ink, 2.2);
    rule(ctx, mx, my, mx, my + (rows - 1) * q, c.look.ink, 2.2); rule(ctx, mx + mw, my + q, mx + mw, my + rows * q, c.look.ink, 2.2);
    pic(ctx, A.im.kgatehouse, x - 4, my + rows * q - 66, side - 9, 56); T(ctx, 'The gate', x + (side - 14) / 2, my + rows * q + 4, { f: 'I', s: 10, c: INK, a: 'c' });
    pic(ctx, A.im.kwatchtower, x + w - side + 12, my - 14, side - 9, 62); T(ctx, 'The keep', x + w - (side - 14) / 2, my + 60, { f: 'I', s: 10, c: INK, a: 'c' });
    cells(ctx, text, x, y + h - need, w, o);
  };

  // 4. A street map: every square has a letter on its sign, and an address.
  var MAP = ['mtown-hall', 'mschool', 'mpublic-library', 'mhealth-clinic', 'mplayground', 'mlighthouse', 'mclock-tower', 'mcorner-store', 'mapartment-building', 'mplace-of-worship', 'mpark-pond', 'mstadium', 'mfire-lookout', 'mscience-center', 'mcommunity-garden', 'mskyscraper', 'msuburban-house', 'mplaza-fountain', 'moffice-building', 'msports-field', 'mwarehouse', 'mmixed-use-building', 'msingle-family-house', 'mcapitol', 'mtower-crane', 'mrecreation-center', 'mresidential-tower', 'mcommunity-center', 'molder-home', 'mpublic-art'];
  var mapSigns = function (text) { return mix((ABC + 'EAOT').split(''), luck('map ' + text)); };
  var mapExample = function (text) { var signs = mapSigns(text), n = 7; while (text.indexOf(signs[n]) >= 0) n = (n + 7) % 30; return ['ABCDEF'[n % 6] + (Math.floor(n / 6) + 1), signs[n]]; };
  var modern = function (ctx, x, y, w, h, S, A, c) {
    var text = S.text[c.n - 1], signs = mapSigns(text), used = {}, left = 20, cols = 6, rows = 5;
    var at = function (ch) { var all = signs.map(function (s, n) { return s === ch ? n : -1; }).filter(function (n) { return n >= 0; }), n = all[(used[ch] = (used[ch] || 0) + 1) % all.length]; return 'ABCDEF'[n % cols] + (Math.floor(n / cols) + 1); };
    var o = { c: 38, up: 17, box: 26, gap: 9, help: S.help, over: function (ch, cx, cy, cw) { T(ctx, at(ch), cx + cw / 2, cy + 12, { f: 'N', s: Math.min(12.5, cw * .42), c: c.look.accent, a: 'c' }); } };
    var need = high(text, w, o), top = y + 20, mh = h - need - 36, cw = (w - left) / cols, rh = Math.min(66, mh / rows);
    for (var k = 0; k < cols; k++) T(ctx, 'ABCDEF'[k], x + left + (k + .5) * cw, top - 6, { f: 'D', s: 14, c: c.look.ink, a: 'c' });
    for (k = 0; k < rows; k++) T(ctx, k + 1, x + 6, top + (k + .5) * rh + 5, { f: 'D', s: 14, c: c.look.ink, a: 'c' });
    box(ctx, x + left, top, cw * cols, rh * rows, 6, '#73777e', c.look.ink, 1.2);
    for (k = 1; k < cols; k++) rule(ctx, x + left + k * cw, top + 3, x + left + k * cw, top + rh * rows - 3, '#ffffff', .9, [5, 5]);
    for (k = 1; k < rows; k++) rule(ctx, x + left + 3, top + k * rh, x + left + cols * cw - 3, top + k * rh, '#ffffff', .9, [5, 5]);
    signs.forEach(function (s, n) {
      var bx = x + left + n % cols * cw + 4.5, by = top + Math.floor(n / cols) * rh + 4.5, bw = cw - 9, bh = rh - 9;
      box(ctx, bx, by, bw, bh, 5, '#dfeccf', '#f4f1e8', 1.4);
      pic(ctx, A.im[MAP[n]], bx + 3, by + 2, bw - 31, bh - 4);
      box(ctx, bx + bw - 26, by + (bh - 23) / 2, 22, 23, 4, '#ffffff', c.look.ink, 1);
      T(ctx, s, bx + bw - 15, by + (bh - 23) / 2 + 17, { f: 'N', s: 15.5, c: INK, a: 'c' });
    });
    cells(ctx, text, x, y + h - need, w, o);
  };

  // 5. A lake: what stands above it is upside down below, and what it writes is turned around.
  var lake = function (ctx, W, H, S, A, c, h) {
    var x = M - 8, y = M - 8, w = W - 2 * x, im = A.im['~green'], shore = y + h * .43, text = S.text[c.n - 1], words = text.split(' '), lines, s, hh = im ? w * im.naturalHeight / im.naturalWidth : 0;
    var trees = [['egreat-tree-hall', .02, .22, .3], ['epeople-3', .25, .07, .15], ['edeer-statue', .68, .09, .17], ['etreetop-village', .77, .21, .29]];
    var land = function () { if (im) ctx.drawImage(im, x, shore - hh * .78, w, hh); trees.forEach(function (q) { pic(ctx, A.im[q[0]], x + q[1] * w, shore - q[3] * h + 3, q[2] * w, q[3] * h); }); };
    ctx.save(); t.rr(ctx, x, y, w, h, 12); ctx.clip();
    ctx.fillStyle = c.sky; ctx.fillRect(x, y, w, h);
    ctx.save(); ctx.beginPath(); ctx.rect(x, y, w, shore - y); ctx.clip(); land(); ctx.restore();
    ctx.save(); ctx.beginPath(); ctx.rect(x, shore, w, y + h - shore); ctx.clip();
    ctx.save(); ctx.translate(0, 2 * shore); ctx.scale(1, -1); land(); ctx.restore();
    ctx.fillStyle = 'rgba(22,78,112,.66)'; ctx.fillRect(x, shore, w, y + h - shore);
    ctx.restore();
    rule(ctx, x, shore, x + w, shore, '#e9f4d8', 2);
    // The words, turned around: one, two or three lines, as big as they fit.
    for (var best = null, n = 1; n <= Math.min(3, words.length); n++) {
      var cut = [], per = text.length / n, line = '';
      words.forEach(function (q) { if (line && (line + ' ' + q).length > per + 2 && cut.length < n - 1) { cut.push(line); line = q; } else line = (line + ' ' + q).trim(); });
      cut.push(line);
      t.setFont(ctx, 'N', 100);
      s = Math.min((y + h - shore - 26) / cut.length / 1.12, (w - 70) * 100 / Math.max.apply(null, cut.map(function (q) { return ctx.measureText(q).width; })), 58);
      if (!best || s > best.s) best = { s: s, cut: cut };
    }
    lines = best.cut; s = best.s;
    var deep = lines.length * s * .56 + 4, half = (y + h + shore) / 2;
    for (var k = 0; k < 9; k++) { var ry = shore + 8 + k * (y + h - shore - 12) / 9, rx = x + (k * 137 % 100) / 100 * w * .7 + 10; if (Math.abs(ry - half) > deep) rule(ctx, rx, ry, rx + 60 + k * 29 % 50, ry, 'rgba(255,255,255,.35)', 1.1); }
    ctx.save(); ctx.translate(W, 0); ctx.scale(-1, 1);
    lines.forEach(function (q, k) { T(ctx, q, W / 2, shore + (y + h - shore) / 2 + (k - (lines.length - 1) / 2) * s * 1.12 + s * .36, { f: 'N', s: s, c: '#ffffff', a: 'c' }); });
    ctx.restore(); ctx.restore();
    box(ctx, x, y, w, h, 12, null, c.look.ink, 1.6);
  };
  var green = function (ctx, x, y, w, h, S, A, c) {
    var text = S.text[c.n - 1], o = { c: 38, box: 28, gap: 10 }, need = high(text, w, o);
    cells(ctx, text, x, y + Math.max(10, (h - need) / 2), w, o);
  };

  // 6. Lamps: on and off. Their numbers together are the place of a letter in the alphabet.
  var lamp = function (ctx, x, y, r, on) { if (on) disc(ctx, x, y, r + 1.6, '#8a3a06'); disc(ctx, x, y, r, on ? '#f59a1f' : '#ffffff', on ? '#8a3a06' : '#8f9ab0', on ? 1.2 : 1); };
  var future = function (ctx, x, y, w, h, S, A, c) {
    var text = S.text[c.n - 1], left = 34, LAMPS = [16, 8, 4, 2, 1], L = lay(text, w - left - 16, 40, 2), keyH = 62, room = (h - keyH - 18 - (L.rows.length - 1) * 10) / L.rows.length, step = Math.min(23, (room - 54) / 5), up = step * 5 + 6, top = y + 12;
    var o = { c: 40, up: up, box: 26, gap: 0, help: S.help, over: function (ch, cx, cy, cw) {
      var n = ABC.indexOf(ch) + 1;
      LAMPS.forEach(function (v, k) { var on = n & v, r = Math.min(step * .4, cw * .36), lx = cx + cw / 2, ly = cy + (k + .5) * step; lamp(ctx, lx, ly, r, on); });
    } };
    lamp(ctx, x + w - 104, y - 2, 7, 1); T(ctx, 'on', x + w - 91, y + 2.6, { f: 'N', s: 13, c: INK }); lamp(ctx, x + w - 46, y - 2, 7, 0); T(ctx, 'off', x + w - 33, y + 2.6, { f: 'N', s: 13, c: INK });
    L.rows.forEach(function (row) {
      var size = Math.min(L.c - 3, 26), bh = up + size + 20;
      box(ctx, x, top, w, bh, 10, '#e9edf7', c.look.ink, 1.4);
      LAMPS.forEach(function (v, k) { T(ctx, v, x + left - 8, top + 10 + (k + .5) * step + 4.4, { f: 'N', s: 12.5, c: c.look.ink, a: 'r' }); });
      row.forEach(function (q) {
        var bx = x + left + q.x + (L.c - size) / 2;
        o.over(q.ch, x + left + q.x, top + 10, L.c);
        box(ctx, bx, top + 10 + up, size, size, 3, '#ffffff', c.look.ink, 1);
        if (S.help && q.n % 2 === 0) T(ctx, q.ch, bx + size / 2, top + 10 + up + size * .74, { f: 'N', s: size * .62, c: '#6a7180', a: 'c' });
      });
      top += bh + 10;
    });
    var kw = w / 13; top = Math.max(top + 4, y + h - keyH);
    ABC.split('').forEach(function (ch, n) {
      var kx = x + n % 13 * kw, ky = top + Math.floor(n / 13) * 31;
      box(ctx, kx + 1, ky, kw - 2, 28, 4, '#ffffff', '#9aa4b8', .8);
      T(ctx, n + 1, kx + kw * .36, ky + 18.5, { f: 'N', s: 10, c: c.look.accent, a: 'c' }); T(ctx, ch, kx + kw * .74, ky + 19.5, { f: 'N', s: 14, c: INK, a: 'c' });
    });
  };

  var CLUES = {
    egypt: { title: 'The Scribe\u2019s Message', sky: '#fbe6b9', front: [['gpyramid', .02, .22, .78], ['gpeople-2', .3, .1, .62], ['gpapyrus-boat', .53, .17, .5], ['gscribe-school', .76, .22, .8]], puzzle: egypt,
      story: function () { return 'A scribe left a message for you. In ancient Egypt, people wrote with pictures.'; },
      how: function (S) { return 'Find each sign in the key and write its letter in the box under it.' + (S.help ? ' Every second letter is there already.' : ''); },
      truth: 'Egyptian scribes knew hundreds of signs. Some stood for a whole word, and a few stood for one sound, like our letters.', walk: 'Go there like the people in an Egyptian painting: sideways, with bent arms.' },
    roman: { title: 'The General\u2019s Letter', sky: '#d9ecf7', front: [['raqueduct', .02, .25, .74], ['rtriumphal-arch', .36, .17, .74], ['ramphitheater', .73, .25, .74]], puzzle: rome,
      story: function (S) { return 'Julius Caesar kept his letters secret. He moved every letter three places along, so D stood for A. ' + (S.age ? (S.name || 'Our birthday child') + ' is turning ' + S.age + ', so here every letter moved ' + S.age + (S.age === 1 ? ' place' : ' places') + ': ' + roman(S.move) + ' in Roman numbers.' : 'This message is written the same way: 3 places, or III in Roman numbers.'); },
      how: function () { return 'Find each letter on the dark outer ring. Write down the letter next to it on the white ring. Turn the paper around as you go.'; },
      truth: 'We know about Caesar\u2019s secret letters from Suetonius, a Roman who wrote a book about his life.', walk: 'March there like a legion: two by two, left, right, left, right.' },
    medieval: { title: 'The Castle with Many Rooms', sky: '#d4e9f5', front: [['kroyal-castle', .02, .25, .84], ['kpeople-2', .33, .09, .56], ['kwindmill', .55, .14, .78], ['kabbey', .74, .24, .8]], puzzle: medieval,
      story: function () { return 'Only one path leads from the gate to the keep, the strongest tower of the castle. All the other paths end at a wall.'; },
      how: function () { return 'Draw the path with a pencil. Then write down the letters on your path, starting at the gate.'; },
      truth: 'When enemies had taken the rest of a castle, the people inside could still be safe in the keep.', walk: 'Ride there like knights, one behind the other. Clop as loudly as you like.' },
    modern: { title: 'Meet Me on the Map', sky: '#d6ecfa', front: [['mskyscraper', .05, .11, .88], ['mschool', .2, .2, .62], ['mtaxi', .47, .1, .34], ['mpeople-6', .6, .08, .5], ['mlighthouse', .72, .09, .84], ['mstadium', .8, .19, .62]], puzzle: modern,
      story: function () { return 'Every place in a town has an address. The addresses below spell a message.'; },
      how: function (S) { var e = mapExample(S.text[this.n - 1]); return e[0] + ' is the square under the ' + e[0][0] + ', in row ' + e[0][1] + '. Its letter is ' + e[1] + '. Find each square below and write down its letter.'; },
      truth: 'On most streets in the United States, the houses on one side have even numbers and the houses on the other side have odd ones.', walk: 'Stop at every corner. Look left and right, and cross together.' },
    green: { title: 'The Lake That Writes Backward', sky: '#cfe8f2', band: 372, paint: lake, puzzle: green, front: [],
      story: function () { return 'The water of this lake turns everything around. Somebody left you a message. Look what the lake did to it!'; },
      how: function () { return 'Hold this page in front of a mirror and read it there. No mirror? Press the printed side against a bright window and read it from the back.'; },
      truth: 'Leonardo da Vinci wrote most of his notes like this: from right to left, with every letter turned around.', walk: 'Go on your tiptoes, as if a deer were asleep close by.' },
    future: { title: 'A Message in Lights', sky: '#f3cdb2', front: [['flaunch-pad', .03, .14, .88], ['fpeople-6', .22, .09, .56], ['fgreenhouse-dome', .4, .22, .7], ['fpressurized-rover', .65, .11, .4], ['fradio-telescope', .78, .2, .8]], puzzle: future,
      story: function () { return 'The robots here talk with lamps. A filled lamp is on, a white lamp is off. Five lamps are enough for the whole alphabet.'; },
      how: function (S) { return 'For each letter, add the numbers of the lamps that are on. 8 and 4 make 12, and 12 is L.' + (S.help ? ' Every second letter is there already.' : ''); },
      truth: 'Inside a computer, letters are numbers, and the numbers are made of parts that are on or off.', walk: 'These robots live on Mars, where you weigh much less. Go in slow motion, with long, high steps.' }
  };
  Object.keys(CLUES).forEach(function (w) { var d = data.worlds[w]; CLUES[w].world = w; CLUES[w].look = { ink: d.ink, accent: d.accent, soft: d.soft, deep: d.deep }; });
  var GOLD = { ink: data.worlds.heaven.ink, accent: '#8a6410', soft: data.worlds.heaven.soft, deep: data.worlds.heaven.deep };

  // ---------- The picture in pieces ----------
  // The Heavenly City, painted once. The last place is written over the cut in the middle, so no piece alone can tell it.
  var cityPicture = function (A, w, h, k) {
    var cv = document.createElement('canvas'), ctx = cv.getContext('2d'), sky = A.im['~clouds'], hz = A.im['~heaven'], x, y;
    cv.width = Math.round(w * k); cv.height = Math.round(h * k); ctx.imageSmoothingQuality = 'high'; ctx.scale(k, k);
    var g = ctx.createLinearGradient(0, 0, 0, h); g.addColorStop(0, '#bcd9f5'); g.addColorStop(.45, '#fff3d2'); g.addColorStop(1, '#fdf8ea');
    ctx.fillStyle = g; ctx.fillRect(0, 0, w, h);
    if (sky) { ctx.globalAlpha = .85; for (x = 0; x < w; x += 260) for (y = h * .44; y < h; y += 260) ctx.drawImage(sky, x, y, 260, 260); ctx.globalAlpha = 1; g = ctx.createLinearGradient(0, h * .4, 0, h * .6); g.addColorStop(0, 'rgba(255,246,222,1)'); g.addColorStop(1, 'rgba(255,246,222,0)'); ctx.fillStyle = g; ctx.fillRect(0, h * .4, w, h * .2); }
    ctx.save(); ctx.globalAlpha = .5; ctx.fillStyle = '#fff3c4'; for (x = 0; x < 22; x++) { y = Math.PI * 2 * x / 22; ctx.beginPath(); ctx.moveTo(w / 2, h * .2); ctx.lineTo(w / 2 + h * Math.cos(y - .07), h * .2 + h * Math.sin(y - .07)); ctx.lineTo(w / 2 + h * Math.cos(y + .07), h * .2 + h * Math.sin(y + .07)); ctx.fill(); } ctx.restore();
    if (sky) { ctx.globalAlpha = .9; for (x = 0; x < w; x += 260) ctx.drawImage(sky, 0, 0, sky.naturalWidth, sky.naturalHeight * .8, x, h * .46, 260, 208); ctx.globalAlpha = 1; }
    if (hz) ctx.drawImage(hz, 0, h * .46 - w * hz.naturalHeight / hz.naturalWidth * .82, w, w * hz.naturalHeight / hz.naturalWidth);
    var stand = function (code, cx, foot, ww, hh) { pic(ctx, A.im[code], w * cx - ww / 2, h * foot - hh, ww, hh); };
    stand('hlamp-tower', .075, .4, 78, 150); stand('hbell-tower', .935, .4, 78, 150); stand('hhall-of-wisdom', .245, .41, 170, 145); stand('hhouse-of-many-rooms', .765, .415, 178, 150); stand('hpalace-of-light', .5, .425, 262, 214);
    stand('htree-of-life', .155, .955, 172, 186); stand('hfountain-of-life', .85, .94, 142, 150); stand('hpearl-gate', .5, .975, 232, 176);
    stand('hpeople-3', .315, .985, 46, 66); stand('hpeople-2', .69, .985, 48, 72);
    cv.solid = true;
    return cv;
  };
  var PW = 516, PH = 496;
  // The letters go up and down over the cut, so the upper pieces have every other letter and the lower pieces have the rest.
  // (Halves of letters are no good: anybody can read a line from its lower half. A test reader had the place after three pieces of six.)
  var pearls = function (ctx, x, mid, w, text) {
    var words = text.split(' '), slot = Math.min(32, (w - 44) / (text.length - (words.length - 1) * .1 - 1)), R = Math.min(slot * .93, 17.5), at = [], cx = 0;
    words.forEach(function (q) { at.push(q.split('').map(function (ch, k) { var p = [cx, mid + (k % 2 ? 1 : -1) * (R + 5), ch]; cx += slot; return p; })); cx += slot * .9; });
    var left = x + (w - (cx - slot * 1.9)) / 2;
    ctx.fillStyle = 'rgba(255,252,240,.92)'; ctx.fillRect(x, mid - 2 * R - 13, w, 4 * R + 26);
    rule(ctx, x, mid - 2 * R - 13, x + w, mid - 2 * R - 13, '#c99a2e', 1.4); rule(ctx, x, mid + 2 * R + 13, x + w, mid + 2 * R + 13, '#c99a2e', 1.4);
    at.forEach(function (q) { for (var k = 1; k < q.length; k++) rule(ctx, left + q[k - 1][0], q[k - 1][1], left + q[k][0], q[k][1], '#b07d18', 3); });
    at.forEach(function (q) { q.forEach(function (p) { disc(ctx, left + p[0], p[1], R, '#fffdf6', '#b07d18', 1.5); T(ctx, p[2], left + p[0], p[1] + R * .46, { f: 'N', s: R * 1.28, c: '#5f3d00', a: 'c' }); }); });
  };
  var picture = function (ctx, x, y, S, A) {
    if (!A.city) A.city = cityPicture(A, PW, PH, S.print ? 300 / 72 * S.print : 1.9);
    ctx.drawImage(A.city, x, y, PW, PH);
    pearls(ctx, x, y + PH / 2, PW, S.text[S.text.length - 1]);
  };
  // Which piece goes into which envelope, from the second one on: the lower row first. The top right one is last, because it has most
  // of the end of the place. The last piece waits in the last envelope, so nobody can leave that one out.
  var PIECES = { 6: [4, 3, 5, 0, 1, 2], 4: [2, 3, 0, 1] };
  var pieces = function (ctx, W, H, S, A) {
    var n = S.clues.length, cols = n / 2, x = (W - PW) / 2, y = 122, order = PIECES[n], k, in2 = '#c9a655';
    T(ctx, 'A picture in ' + t.word(n) + ' pieces', x, 56, { f: 'D', s: 26, c: GOLD.ink });
    para(ctx, 'For the grown-up: cut out the picture and cut it into ' + t.word(n) + '. The number on each piece is the number of its envelope. Envelope 1 has no piece. Thick paper is best.', x, 76, PW, { s: 11.6, lead: 15.4, c: INK });
    picture(ctx, x, y, S, A);
    for (k = 1; k < cols; k++) { rule(ctx, x + k * PW / cols, y, x + k * PW / cols, y + PH, '#ffffff', 2); rule(ctx, x + k * PW / cols, y, x + k * PW / cols, y + PH, in2, .7, [4, 4]); [y - 12, y + PH + 2].forEach(function (q) { rule(ctx, x + k * PW / cols, q, x + k * PW / cols, q + 10, INK, 1.1); }); }
    rule(ctx, x, y + PH / 2, x + PW, y + PH / 2, '#ffffff', 2); rule(ctx, x, y + PH / 2, x + PW, y + PH / 2, in2, .7, [4, 4]);
    [x - 12, x + PW + 2].forEach(function (q) { rule(ctx, q, y + PH / 2, q + 10, y + PH / 2, INK, 1.1); });
    order.forEach(function (at, e) { var cx = x + (at % cols) * PW / cols + 15, cy = at < cols ? y + 15 : y + PH - 15; disc(ctx, cx, cy, 10, '#ffffff', GOLD.ink, 1); T(ctx, e + 2, cx, cy + 4.2, { f: 'N', s: 12, c: GOLD.ink, a: 'c' }); });
    ctx.strokeStyle = GOLD.ink; ctx.lineWidth = 1; ctx.setLineDash([5, 4]); ctx.strokeRect(x, y, PW, PH); ctx.setLineDash([]);
  };
  var mat = function (ctx, W, H, S, A) {
    var n = S.clues.length, cols = n / 2, x = (W - PW) / 2, y = 150, k;
    medal(ctx, n + 1, x + 26, 60, 27, GOLD);
    T(ctx, 'Heavenly City', x + 66, 52, { f: 'N', s: 9.8, c: GOLD.accent, t: .1, up: 1 });
    T(ctx, 'The City at the End of the Way', x + 65, 79, { f: 'D', s: 27, c: GOLD.ink, max: PW - 65 });
    y = Math.max(y, 8 + para(ctx, 'Lay your ' + t.word(n) + ' pieces here. Don\u2019t look at the numbers, match the picture. Then start at the top left and follow the line from letter to letter, down and up. Where the line stops, a new word begins. That is where your treasure is.', x, 106, PW, { s: 12.4, lead: 16.4, c: INK }));
    box(ctx, x - 5, y - 5, PW + 10, PH + 10, 5, GOLD.soft, '#c99a2e', 3);
    for (k = 0; k < n; k++) { box(ctx, x + (k % cols) * PW / cols, y + Math.floor(k / cols) * PH / 2, PW / cols, PH / 2, .5, '#fffdf7', '#cdb77c', .9); star(ctx, x + (k % cols + .5) * PW / cols, y + (Math.floor(k / cols) + .5) * PH / 2, 20, '#f3e6bf', 8, .5); }
    y += PH + 34;
    y = para(ctx, '\u201cIts gates will never be shut at the end of the day, because there will be no night there.\u201d', x + 30, y, PW - 60, { f: 'I', s: 15, lead: 20.5, c: GOLD.ink, a: 'c' });
    T(ctx, 'Revelation 21:25, BSB', W / 2, y + 2, { f: 'N', s: 9.6, c: GOLD.accent, a: 'c' });
    T(ctx, S.title, W / 2, H - 15, { f: 'I', s: 8.6, c: GRAY, a: 'c', max: PW });
  };

  // ---------- The pages around the clues ----------
  var ICON = { egypt: 'gpyramid', roman: 'ramphitheater', medieval: 'kroyal-castle', modern: 'mlighthouse', green: 'egreat-tree-hall', future: 'flaunch-pad', heaven: 'hpearl-gate' };
  var worldsOf = function (S) { return S.clues.map(function (c) { return c.world; }).concat(HEAVEN); };
  // The way through the worlds: a dotted line that swings from one to the next.
  var route = function (ctx, S, A, x, y, w, h, named) {
    var ws = worldsOf(S), n = ws.length, at = ws.map(function (q, k) { return [x + w * (.5 + k) / n, y + h * (k % 2 ? .3 : .62)]; }), s = Math.min(w / n * 1.06, h * .58), k;
    ctx.strokeStyle = '#b0602e'; ctx.lineWidth = 2.6; ctx.setLineDash([2, 6]); ctx.beginPath(); ctx.moveTo(at[0][0], at[0][1]);
    for (k = 1; k < n; k++) { var mx = (at[k - 1][0] + at[k][0]) / 2; ctx.bezierCurveTo(mx, at[k - 1][1], mx, at[k][1], at[k][0], at[k][1]); }
    ctx.stroke(); ctx.setLineDash([]);
    if (named) ws.forEach(function (q, k) { t.setFont(ctx, 'N', 8); var nw = Math.min(w / n + 6, ctx.measureText(data.worlds[q].name).width) + 26; ctx.fillStyle = '#fdf5e0'; ctx.fillRect(at[k][0] - nw / 2, at[k][1] + s * .1, nw, s * .26 + 7); });   // the dots stop before the names
    ws.forEach(function (q, k) {
      pic(ctx, A.im[ICON[q]], at[k][0] - s / 2, at[k][1] - s * .72, s, s * .94);
      if (named) T(ctx, data.worlds[q].name, at[k][0], at[k][1] + s * .36, { f: 'N', s: 8, c: data.worlds[q].ink, a: 'c', max: w / n + 6 });
    });
  };
  var letter = function (ctx, W, H, S, A) {
    var x = 30, w = W - 60, h = H - 60, n = S.text.length, tx = x + 46, tw = w - 92, y = x + 84, L = { s: 15.4, lead: 23.5, c: '#3b2a18' };
    box(ctx, x, x, w, h, 4, '#fdf5e0', null);
    ctx.strokeStyle = '#8a5a2b'; ctx.lineWidth = 2; ctx.strokeRect(x, x, w, h); ctx.lineWidth = .7; ctx.strokeRect(x + 6, x + 6, w - 12, h - 12);
    T(ctx, S.name ? 'Dear ' + S.name + ',' : 'Dear explorers,', tx, y, { f: 'H', s: 42, c: '#8a3d1c', max: tw });
    y += 40;
    [(S.age ? 'Happy birthday! ' + t.cap(AGE[S.age] || String(S.age)) + ' is a very good age for a long journey.' : 'Today is a very good day for a long journey.') + ' I have walked through ' + t.word(n) + ' worlds, and I hid an envelope in every one of them.',
      'People in every world have their own way of writing. Find out how it works, and you can read where to go next.',
      'Take ' + (S.name ? 'your friends' : 'everybody') + ' with you. Every envelope after the first one has a piece of a picture in it, too. Keep the pieces together! They tell you where the treasure is, but only when you have them all.',
      'Your first envelope is right here. Open it together. I hope you have a pencil.'].forEach(function (p) { y = para(ctx, p, tx, y, tw, L) + 10; });
    T(ctx, 'The Mapmaker', tx, y + 24, { f: 'H', s: 31, c: '#8a3d1c' });
    var top = y + 46, room = x + h - 22 - top;
    route(ctx, S, A, x + 20, top + Math.max(0, (room - 210) / 2), w - 40, Math.min(210, room), true);
  };
  var AGE = ['', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen', 'twenty'];
  var SEE = [['M', 'the owl'], ['L', 'the lion'], ['N', 'the wavy line of water'], ['B', 'the foot'], ['D', 'the hand'], ['R', 'the open mouth'], ['J', 'the cobra'], ['T', 'the small loaf of bread'], ['H', 'the twisted cord'], ['S', 'the folded cloth'], ['O', 'the curl of rope'], ['I', 'the single reed'], ['A', 'the vulture'], ['P', 'the square mat'], ['G', 'the jar stand'], ['Q', 'the hill'], ['Z', 'the door bolt']];
  var HINT = {
    egypt: function (text) { var s = SEE.filter(function (q) { return text.indexOf(q[0]) >= 0; })[0]; return s ? 'Start with ' + s[1] + '. It can only be ' + s[0] + '.' : 'Write both letters under a sign that has two.'; },
    roman: 'Do the first letter together: from the outer ring straight in to the white ring.',
    medieval: 'Start at the keep and go backward. It is often easier.',
    modern: 'One child reads the address, another puts a finger on the square.',
    green: 'Ask where you see things turned around every day. Then take out the mirror.',
    future: 'Write the five numbers on a scrap of paper and cross out the lamps that are off.'
  };
  // A hint in the middle of its row, however many lines it takes.
  var hints = function (ctx, text, x, mid, w) {
    t.setFont(ctx, 'S', 9.8);
    var lines = [], line = '';
    text.split(' ').forEach(function (q) { if (line && ctx.measureText(line + ' ' + q).width > w) { lines.push(line); line = q; } else line = (line + ' ' + q).trim(); });
    lines.concat(line).forEach(function (q, i, all) { T(ctx, q, x, mid + 3.4 + (i - (all.length - 1) / 2) * 12, { f: 'S', s: 9.8, c: INK, max: w }); });
  };
  var plan = function (ctx, W, H, S, A) {
    var x = M, w = W - 2 * M, y = 62, n = S.clues.length, N = n + 1, k;
    T(ctx, 'The plan', x, y, { f: 'D', s: 31, c: '#22304a' });
    T(ctx, 'For the grown-up only. It has all the answers.', x + w, y, { f: 'I', s: 12.4, c: GRAY, a: 'r' });
    y += 24;
    var mirror = S.clues.map(function (c) { return c.world; }).indexOf('green') + 1;
    [['Print and cut.', 'Print on one side of the paper. Cut the picture into its ' + t.word(n) + ' pieces. Glue the labels on ' + t.word(N) + ' envelopes that are big enough for a folded page.'],
      ['Fill the envelopes.', 'Every clue has a number, and so has every piece of the picture. It is the number of the envelope.'],
      ['Hide them.', 'The list below says where. Don\u2019t hide anything in an oven, in a dryer or in a place that can lock.'],
      ['Start the hunt.', 'Read the letter out loud, give everybody a card and a pencil, and hand over envelope 1. Keep a small mirror in your pocket for clue ' + mirror + '. Most clues take a group five to ten minutes.']].forEach(function (p, k) {
      disc(ctx, x + 10, y - 3, 9.5, '#22304a'); T(ctx, k + 1, x + 10, y + .8, { f: 'N', s: 10.6, c: '#ffffff', a: 'c' });
      T(ctx, p[0], x + 28, y + 1, { f: 'N', s: 11.4, c: '#22304a' });
      y = para(ctx, p[1], x + 28, y + 15, w - 28, { s: 11, lead: 13.8, c: INK }) + 7;
    });
    y += 1;
    var cols = [[x, 98, 'Envelope'], [x + 98, 178, 'Hide it here'], [x + 276, 96, 'What is in it'], [x + 372, w - 372, 'If they get stuck']], row = Math.min(54, (H - 40 - y - 20) / (N + 1));
    box(ctx, x, y, w, 20, 3, '#22304a', null);
    cols.forEach(function (c) { T(ctx, c[2], c[0] + 8, y + 13.6, { f: 'N', s: 9.4, c: '#ffffff' }); });
    y += 20;
    for (k = 0; k <= N; k++) {
      var c = S.clues[k], end = k === N, wd = c ? c.world : HEAVEN, d = end ? GOLD : data.worlds[wd], mid = y + row / 2, col = function (i) { return cols[i][0] + 8; };
      box(ctx, x, y, w, row, .5, k % 2 ? '#ffffff' : d.soft, '#cdc2ac', .7);
      pic(ctx, A.im[end ? 'hhall-of-treasures' : ICON[wd]], x + 32, y + 4, 60, row - 8);
      if (!end) medal(ctx, k + 1, x + 20, mid, 12.5, d); else star(ctx, x + 20, mid, 12, '#c99a2e', 8, .5);
      if (k) T(ctx, S.said[k - 1], col(1), mid + (end ? -1 : 5), { f: 'D', s: 15.5, c: INK, max: cols[1][1] - 12 });
      else { T(ctx, 'Keep this one', col(1), mid - 1, { f: 'D', s: 15.5, c: INK }); T(ctx, 'You hand it over at the start', col(1), mid + 13, { f: 'N', s: 9, c: d.accent }); }
      if (end) T(ctx, 'The treasure goes here', col(1), mid + 13, { f: 'N', s: 9, c: d.accent });
      (end ? ['Your treasure, with', '\u201cYou found it!\u201d on top'] : c ? k ? ['Clue ' + (k + 1), 'Piece ' + (k + 1)] : ['Clue 1'] : ['The empty frame', 'Piece ' + N]).forEach(function (q, i, all) { T(ctx, q, col(2), mid + 4 + (i - (all.length - 1) / 2) * 13.5, { f: 'N', s: 10, c: INK, max: cols[2][1] - 10 }); });
      var hint = end ? 'Have your camera ready.' : !c ? 'Start with the first letter on the left. Then go down, up, down, up.' : typeof HINT[wd] === 'function' ? HINT[wd](S.text[k]) : HINT[wd];
      hints(ctx, hint, col(3), mid, cols[3][1] - 14);
      y += row;
    }
    T(ctx, 'Want other places next time? Type new ones and print again. Every clue changes with them.', W / 2, H - 20, { f: 'I', s: 10.4, c: GRAY, a: 'c', max: w });
  };
  var found = function (ctx, W, H, S, A) {
    var x = 30, w = W - 60, h = H - 60, mid = W / 2, y = x + 92;
    box(ctx, x, x, w, h, 4, GOLD.soft, null);
    t.rays ? t.rays(ctx, x + 8, x + 8, w - 16, 322, mid, x + 210, '#fdf1cf', '#fbe6a8', 28) : 0;
    ctx.strokeStyle = '#b48a1e'; ctx.lineWidth = 3; ctx.strokeRect(x, x, w, h); ctx.lineWidth = .8; ctx.strokeRect(x + 7, x + 7, w - 14, h - 14);
    T(ctx, 'You found it!', mid, y, { f: 'H', s: 66, c: '#8a3d1c', a: 'c' });
    pic(ctx, A.im['hhall-of-treasures'], mid - 105, y + 16, 210, 172);
    y += 262;
    y = para(ctx, (S.name ? S.name + ' and the other explorers' : 'The explorers on this page') + ' went through ' + t.word(S.text.length) + ' worlds and read every message on the way.', x + 56, y, w - 112, { s: 16, lead: 23, c: INK, a: 'c' });
    T(ctx, 'Everyone who was there signs here:', mid, y + 16, { f: 'N', s: 10.4, c: GOLD.accent, a: 'c' });
    var rows = Math.min(8, Math.floor((x + h - 110 - y - 34) / 30)), k;
    for (k = 0; k < rows; k++) { rule(ctx, x + 50, y + 52 + k * 30, mid - 16, y + 52 + k * 30, '#8d7a4a', .8); rule(ctx, mid + 16, y + 52 + k * 30, x + w - 50, y + 52 + k * 30, '#8d7a4a', .8); }
    para(ctx, '\u201cFor where your treasure is, there your heart will be also.\u201d', x + 50, x + h - 52, w - 100, { f: 'I', s: 15, lead: 20, c: GOLD.ink, a: 'c' });
    T(ctx, 'Matthew 6:21, BSB', mid, x + h - 30, { f: 'N', s: 9.6, c: GOLD.accent, a: 'c' });
  };
  var LABEL = { egypt: 'People here write in pictures.', roman: 'A letter from a general.', medieval: 'Watch out for the walls.', modern: 'Get your map finger ready.', green: 'You may need a mirror.', future: 'Can you add up the lamps?', heaven: 'Have all your pieces ready.' };
  var labels = function (ctx, W, H, S, A) {
    var ws = worldsOf(S), x = M, w = (W - 2 * M - 12) / 2, top = 76, h = Math.min(160, (H - top - 40 - 36) / 4);
    T(ctx, 'For the front of the envelopes', x, 54, { f: 'D', s: 24, c: '#22304a' }); T(ctx, 'Cut and glue', W - M, 54, { f: 'I', s: 12, c: GRAY, a: 'r' });
    ws.concat('end').forEach(function (q, k) {
      var bx = x + k % 2 * (w + 12), by = top + Math.floor(k / 2) * (h + 12), d = q === 'end' ? GOLD : data.worlds[q];
      box(ctx, bx, by, w, h, 10, d.soft, d.ink, 1.6);
      if (q === 'end') { pic(ctx, A.im['hhall-of-treasures'], bx + 12, by + 14, w * .42, h - 28); T(ctx, 'The treasure', bx + w * .5, by + h * .47, { f: 'D', s: 20, c: d.ink, max: w * .46 }); para(ctx, 'For everyone who came all the way.', bx + w * .5, by + h * .47 + 20, w * .46, { f: 'I', s: 11.4, lead: 14.6, c: INK }); return; }
      pic(ctx, A.im[ICON[q]], bx + w * .565, by + 12, w * .41, h - 24);
      medal(ctx, k + 1, bx + 34, by + 36, 23, d);
      T(ctx, d.name, bx + 14, by + h * .66, { f: 'D', s: 18, c: d.ink, max: w * .48 });
      para(ctx, k ? LABEL[q] : 'Open this one first.', bx + 14, by + h * .66 + 18, w * .46, { f: 'I', s: 11.4, lead: 14.6, c: INK });
    });
  };
  // One for every explorer: a world is crossed off when its message is read.
  var cards = function (names) {
    return function (ctx, W, H, S, A) {
      var ws = worldsOf(S), w = (W - 2 * 24) / 2, h = Math.min(372, (H - 2 * 24) / 2), at = (H - 2 * h) / 2;
      [0, 1, 2].forEach(function (k) { rule(ctx, 24, at + k * h, W - 24, at + k * h, '#8f96a3', .8, [4, 4]); rule(ctx, 24 + k * w, at, 24 + k * w, at + 2 * h, '#8f96a3', .8, [4, 4]); });
      names.forEach(function (name, k) {
        var x = 24 + k % 2 * w, y = (H - 2 * h) / 2 + Math.floor(k / 2) * h, m = 13, cw = (w - 2 * m - 16) / 4;
        box(ctx, x + m, y + m, w - 2 * m, h - 2 * m, 10, '#fdf5e0', '#8a5a2b', 2);
        T(ctx, 'Explorer of the ' + t.cap(t.word(ws.length)) + ' Worlds', x + w / 2, y + m + 26, { f: 'D', s: 16, c: '#8a3d1c', a: 'c', max: w - 2 * m - 24 });
        if (name) T(ctx, name, x + w / 2, y + m + 66, { f: 'H', s: 36, c: '#22304a', a: 'c', max: w - 2 * m - 40 });
        rule(ctx, x + m + 30, y + m + 76, x + w - m - 30, y + m + 76, '#8a5a2b', .8);
        T(ctx, 'Read the message? Cross off that world.', x + w / 2, y + m + 92, { f: 'I', s: 9.6, c: INK, a: 'c', max: w - 2 * m - 20 });
        ws.forEach(function (q, n) {
          var inRow = n < 4 ? Math.min(4, ws.length) : ws.length - 4, cx = x + w / 2 + ((n % 4) - (inRow - 1) / 2) * cw, cy = y + m + 139 + Math.floor(n / 4) * 108, r = cw / 2 - 2;
          disc(ctx, cx, cy, r, data.worlds[q].soft, data.worlds[q].ink, 1.5); pic(ctx, A.im[ICON[q]], cx - r * .74, cy - r * .74, r * 1.48, r * 1.42, false, true);
          data.worlds[q].name.split(' ').forEach(function (p, l) { T(ctx, p, cx, cy + r + 12 + l * 10.5, { f: 'N', s: 8.8, c: data.worlds[q].ink, a: 'c', max: cw }); });
        });
      });
    };
  };
  var invite = function (ctx, W, H, S, A) {
    var w = W - 48, h = (H - 48) / 2;
    [0, 1, 2].forEach(function (k) { rule(ctx, 24, 24 + k * h, W - 24, 24 + k * h, '#8f96a3', .8, [4, 4]); });
    [0, 1].forEach(function (k) {
      var x = 24, y = 24 + k * h, m = 12, tx = x + 44, mid = x + w / 2, by;
      box(ctx, x + m, y + m, w - 2 * m, h - 2 * m, 10, '#fdf5e0', '#8a5a2b', 2);
      route(ctx, S, A, x + 26, y + m + 26, w - 52, 124, false);
      T(ctx, 'Come on a treasure hunt', mid, y + m + 186, { f: 'H', s: 40, c: '#8a3d1c', a: 'c', max: w - 90 });
      T(ctx, 'through ' + t.word(S.text.length) + ' worlds' + (S.name && S.age ? ', because ' + S.name + ' is turning ' + S.age : S.name ? ', with ' + S.name : ''), mid, y + m + 211, { f: 'S', s: 15.5, c: INK, a: 'c', max: w - 90 });
      by = y + m + 249;
      [['Day', .5], ['Time', .5], ['Where', 1], ['RSVP by', .5], ['to', .5]].reduce(function (at, f) {
        var fx = at[0], fw = (w - 88) * f[1] - (f[1] < 1 ? 8 : 0), lw = T(ctx, f[0], fx, at[1], { f: 'N', s: 10.6, c: '#8a3d1c' }).w;
        rule(ctx, fx + lw + 8, at[1] + 2, fx + fw, at[1] + 2, '#8a5a2b', .8);
        return f[1] < 1 && fx === tx ? [tx + (w - 88) / 2 + 8, at[1]] : [tx, at[1] + 33];
      }, [tx, by]);
    });
  };

  // ---------- Everything together ----------
  var loaded = {};
  var load = function (key, src) { return loaded[src] ? Promise.resolve([key, loaded[src]]) : art.loadImg(src).then(function (im) { if (im) loaded[src] = im; return [key, im]; }); };
  var sources = function (o) {
    var out = [], big = {}, all = {};
    ['hhall-of-treasures', 'hpalace-of-light', 'hpearl-gate', 'egreat-tree-hall', 'etreetop-village', 'htree-of-life'].forEach(function (c) { big[c] = 1; });
    LONG.forEach(function (w) { CLUES[w].front.forEach(function (f) { all[f[0]] = 1; }); });
    Object.keys(ICON).forEach(function (w) { all[ICON[w]] = 1; });
    MAP.concat(['rpeople-6', 'rpeople-2', 'kgatehouse', 'kwatchtower', 'epeople-3', 'edeer-statue', 'hlamp-tower', 'hhall-of-wisdom', 'hhouse-of-many-rooms', 'hbell-tower', 'hfountain-of-life', 'hpeople-3', 'hpeople-2'], Object.keys(big)).forEach(function (c) { all[c] = 1; });
    Object.keys(all).forEach(function (c) { var src = P[c].src; out.push([c, o.print && big[c] ? art.grand(src) : src.replace('-240.webp', '-480.webp').replace('-256.webp', '-512.webp')]); });
    LONG.concat(HEAVEN).forEach(function (w) { out.push(['~' + w, '/assets/worlds/' + w + '/horizon-1600.webp']); });
    out.push(['~clouds', more.clouds]);
    Object.keys(more.signs).forEach(function (id) { var s = more.signs[id]; out.push(['#' + id, 'data:image/svg+xml,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="' + s[0] * 5 + '" height="' + s[1] * 5 + '" viewBox="0 0 ' + s[0] + ' ' + s[1] + '">' + s[2] + '</svg>')]); });
    return out;
  };
  var PARTS = [['plan', 'The plan'], ['invite', 'Invitations'], ['letter', 'The Mapmaker\u2019s letter'], ['egypt', 'Clue: picture signs'], ['roman', 'Clue: the general\u2019s letter'], ['medieval', 'Clue: the castle'], ['modern', 'Clue: the map'], ['green', 'Clue: the lake'], ['future', 'Clue: the lights'], ['city', 'The picture in pieces'], ['found', 'You found it!'], ['labels', 'Envelope labels'], ['cards', 'Explorer cards']];
  var open = function (o) {
    o = o || {};
    var W = o.paper === 'A4' ? 595 : 612, H = o.paper === 'A4' ? 842 : 792, short = !!o.short, worlds = short ? SHORT : LONG, age = Math.max(0, Math.min(20, Math.round(+o.age || 0))), name = String(o.name || '').trim();
    var S = { name: name, age: age, move: age || 3, help: !!o.help, print: o.print || 0, said: [], text: [], title: (name ? poss(name) + ' treasure' : 'A treasure') + ' hunt through ' + t.word(worlds.length + 1) + ' worlds' };
    (o.places || []).slice(0, worlds.length + 1).forEach(function (p) { S.said.push(String(p).trim()); S.text.push(check(p).text); });
    if (S.text.length <= worlds.length || S.text.some(function (x) { return !x || check(x).bad; })) return Promise.reject(new Error('places'));
    S.clues = worlds.map(function (w, n) { var c = Object.create(CLUES[w]); c.n = n + 1; return c; });
    var guests = (o.guests || []).map(function (g) { return String(g).trim(); }).filter(Boolean).slice(0, 24), sheets = [];
    if (!guests.length) guests = name ? [name, '', '', ''] : ['', '', '', ''];
    while (guests.length % 4) guests.push('');
    for (var k = 0; k < guests.length; k += 4) sheets.push(cards(guests.slice(k, k + 4)));
    var PAGES = { plan: [plan], invite: [invite], letter: [letter], city: [pieces, mat], found: [found], labels: [labels], cards: sheets };
    S.clues.forEach(function (c) { PAGES[c.world] = [clue(c)]; });
    return Promise.all([kit.ready()].concat(sources(o).map(function (s) { return load(s[0], s[1]); }))).then(function (all) {
      var A = { im: {}, made: {}, city: null };
      all.slice(1).forEach(function (x) { A.im[x[0]] = x[1]; });
      var parts = PARTS.filter(function (p) { return PAGES[p[0]] && (!o.parts || o.parts.indexOf(p[0]) >= 0); }).map(function (p) { return { id: p[0], name: p[1], pages: PAGES[p[0]].map(function (f) { return { w: W, h: H, draw: function (ctx) { f(ctx, W, H, S, A); } }; }) }; });
      return { parts: parts, title: S.title, name: name, stops: S.text.length, castle: castle };
    });
  };
  return { open: open, check: check, MOST: MOST, castle: castle, luck: luck, KEY: KEY };
};
