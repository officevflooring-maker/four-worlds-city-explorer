// The cities of the City Builder: their codes, how the ground squares join, and how a city is drawn on a canvas, by day and at
// night. Used by the City Builder (builder.js), the class map (classmap.js) and the City Founder's Kit (founderskit.js).
// CityPaint(pieces, bases, grid, colors, keep). pieces: every piece by its code (CityPaint.piece, below); bases: the ground of
// each world, {tex, road}; grid(): do cities from before December 2026 have streets around their squares?; colors(world): the
// colors of its road and curb; keep: an object that holds the pictures once they have loaded, to paint many cities in a row.
window.CityPaint = function (pieces, bases, grid, colors, keep) {
  'use strict';
  var Y0 = 12;
  var LETTER = { g: 'egypt', r: 'roman', k: 'medieval', m: 'modern', e: 'green', f: 'future', h: 'heaven' };
  var CODE = {};
  Object.keys(LETTER).forEach(function (l) { CODE[LETTER[l]] = l; });

  // ---------- A city, and its code, such as "m6;raqueduct.r~water+rolive-tree.mtaxi!2" ----------
  var blank = function (n) { var a = []; for (var k = 0; k < n * n; k++) a.push({ g: null, b: null, p: null, t: 0 }); return a; };
  var fresh = function (base, n, roads) { return { base: base, n: n, roads: roads, cells: blank(n) }; };   // it gets an id with its first piece
  // World letter, squares per side, r for roads; then the squares, each with its pieces, and !1 to !3 for a turned one.
  // Links from before December 2026 have no size: they are 6 x 6.
  var encode = function (st, called) {
    var parts = st.cells.map(function (c) { return [c.g, c.b, c.p && c.p + (c.t ? '!' + c.t : '')].filter(Boolean).join('+'); });
    while (parts.length && !parts[parts.length - 1]) parts.pop();
    return CODE[st.base] + st.n + (st.roads ? 'r' : '') + ';' + parts.join('.') + (called ? '&name=' + encodeURIComponent(called) : '');
  };
  var plain = function (s) { try { return decodeURIComponent(s); } catch (e) { return s; } };
  var cleanName = function (s) { return s.replace(/[\u0000-\u001f<>]/g, '').replace(/\s+/g, ' ').trim().slice(0, 32).replace(/[\ud800-\udbff]$/, ''); };      // no half emoji at the end
  var decode = function (s) {
    var m = /^([grkmefh])([3-68]|10)?(r?);([^&]*)(?:&name=([^&]*))?/.exec(s || '');      // 3 to 5: the small pictures of the challenges
    if (!m) return null;
    var n = Number(m[2]) || 6;
    var st = fresh(LETTER[m[1]], n, m[2] ? !!m[3] : !!grid());
    plain(m[4]).split('.').slice(0, n * n).forEach(function (cell, k) {
      cell.split(/[+ ]/).forEach(function (code) {
        var x = /^([a-z0-9~-]+)(?:!(\d))?$/.exec(code), p = x && pieces[x[1]];
        if (!p) return;
        st.cells[k][p.slot] = p.code;
        if (p.slot === 'p') st.cells[k].t = Number(x[2] || 0) % p.dirs;
      });
    });
    return { state: st, name: cleanName(plain(m[5] || '')) };
  };
  var read = function (code) { return decode(code) || decode(plain(code)); };
  // The needs a city meets, each with the first piece that meets it.
  var meets = function (st) {
    var met = {};
    st.cells.forEach(function (c) {
      [c.b, c.g].forEach(function (code) { if (code) pieces[code].needs.forEach(function (x) { met[x] = met[x] || pieces[code]; }); });
    });
    return met;
  };

  // ---------- How ground squares join: a road into bends, crossings and bridges, water into ponds and rivers ----------
  // The sides of a square in the map's plane, clockwise from the top; as a sum: 1 top, 2 right, 4 bottom, 8 left.
  var SIDES = [[0, -1], [1, 0], [0, 1], [-1, 0]];
  // The picture (tools/make-roads.py) and the quarter turns for a road that is open on these sides.
  var ROADS = { 1: ['-end', 2], 2: ['-end', 3], 4: ['-end', 0], 8: ['-end', 1], 5: ['', 0], 10: ['', 1], 6: ['-bend', 0], 12: ['-bend', 1], 9: ['-bend', 2], 3: ['-bend', 3],
    14: ['-tee', 0], 13: ['-tee', 1], 11: ['-tee', 2], 7: ['-tee', 3], 15: ['-cross', 0] };
  var roadPic = function (p, shape) { return p.src.replace('road-', 'road' + shape + '-'); };
  var codeAt = function (st, i, j) { return i < 0 || j < 0 || i >= st.n || j >= st.n ? 'o~off' : st.cells[j * st.n + i].g || ''; };
  // How square k looks with this ground: src, turns; shut: the sides where it ends; round: the corners to round off (as a
  // sum, from the top left); wet: the corners a river around it takes; under: water below a pier or a bend in a lake.
  var look = function (st, k, code) {
    var i = k % st.n, j = Math.floor(k / st.n), kind = code ? code.slice(2) : '', open = 0, v = { kind: kind, src: code ? pieces[code].src : '', turns: 0, shut: 0, round: 0, wet: [], under: '', shape: '', open: 0 };
    var near = SIDES.map(function (d) { return codeAt(st, i + d[0], j + d[1]); });
    var is = function (n, what) { return near[n % 4].slice(2) === what; };
    if (kind === 'road') {
      near.forEach(function (g, n) { if (is(n, 'road')) open |= 1 << n; });
      // At the edge of the map a road runs on, and a square on its own lies straight.
      near.forEach(function (g, n) { if (open === 1 << n && is(n + 2, 'off')) open = n % 2 ? 10 : 5; });
      if (!open) open = (is(1, 'off') || is(3, 'off')) && !is(0, 'off') && !is(2, 'off') ? 10 : 5;
      var r = ROADS[open], dry = near.filter(function (g, n) { return !(open >> n & 1) && !is(n, 'water'); }).length;
      v.open = open;
      v.shape = !r[0] && !dry ? '-bridge' : r[0];
      v.src = roadPic(pieces[code], v.shape);
      v.turns = r[1];
      if (!dry && (v.shape === '-end' || v.shape === '-bend')) v.under = near.filter(function (g, n) { return is(n, 'water'); })[0];
      return v;
    }
    if (st.roads) { v.shut = code ? 15 : 0; return v; }      // with the street grid every square stands alone
    near.forEach(function (g, n) {
      // Water runs on under a bridge and off the map.
      var on = kind === 'water' ? is(n, 'water') || is(n, 'off') || (is(n, 'road') && codeAt(st, i + 2 * SIDES[n][0], j + 2 * SIDES[n][1]).slice(2) === 'water') : g === code;
      if (code && !on) v.shut |= 1 << n;
      if (kind !== 'water' && is(n, 'water') && is(n + 3, 'water') && codeAt(st, i + SIDES[n][0] + SIDES[(n + 3) % 4][0], j + SIDES[n][1] + SIDES[(n + 3) % 4][1]).slice(2) === 'water') v.wet[n] = g;
    });
    if (kind === 'water') near.forEach(function (g, n) { if (v.shut >> n & 1 && v.shut >> (n + 3) % 4 & 1) v.round |= 1 << n; });
    return v;
  };
  // Vehicles point along a road, never across it.
  var align = function (st, k, p, t) {
    if (p.kind !== 'v') return t;
    var g = st.cells[k].g, open = g && /~road$/.test(g) ? look(st, k, g).open : 0;
    return !open || (open & 5 && open & 10) ? t : open & 5 ? t | 1 : t & 2;
  };
  var LANE = [[0, .165], [-.165, 0], [0, -.165], [.165, 0]];     // the right lane for each way someone faces
  // Where someone stands: squares to the right and down from the middle (in the map's plane), and how far to the front.
  // In front of a building; on a road, vehicles keep to the right lane and people to the sidewalk.
  var stand = function (st, k, p, t) {
    var c = st.cells[k], v;
    if (c.b) return [0, 0, .78];
    if (!c.g || !/~road$/.test(c.g)) return [0, 0, .2];
    if (p.kind === 'p') return [0, 0, .84];
    v = look(st, k, c.g);
    if (v.shape === '-bend' || !(v.open & (t % 2 ? 5 : 10))) return [0, 0, .2];
    return LANE[t].concat(.2);
  };

  // ---------- Night: lit windows, street lights and headlights ----------
  var LAMP = { modern: '255,206,130', green: '255,206,120', future: '140,225,255', heaven: '255,240,205' };      // the color of the lights; the other worlds have torches and lanterns
  var lightsOf = function (p, t) { return t > 1 ? p.lights2 : p.lights; };
  // How much of the headlight beams fits on the map in front of a vehicle that faces way t at (x, y).
  var reach = function (st, t, x, y) { return Math.max(.06, Math.min(1, ([st.n - x, st.n - y, x + 1, y + 1][t] - .78 + (st.roads ? .16 : 0)) / .92)).toFixed(2); };
  // How far the dark reaches past the squares, over the streets and the curb, as a part of the map's side. The curb of the
  // Robotic Future is a light itself.
  var edge = function (st) { return (st.roads ? .16 / st.n : 0) + (st.base === 'future' ? 0 : .0095); };
  // The dark over the ground (seen from above), with light under the street lights and in front of lit windows.
  var darkness = function (st, size, cv) {
    var n = st.n, L = size / (1 + 2 * edge(st)), cell = L / n, o = edge(st) * L, spots = [], ctx, i, j;
    var spot = function (x, y, r, how, w) { spots.push([o + x * cell, o + y * cell, r * cell, how, LAMP[w] || '255,176,86']); };
    var shine = function (s, stops) {
      var g = ctx.createRadialGradient(s[0], s[1], 0, s[0], s[1], s[2]);
      stops.forEach(function (c, k) { g.addColorStop([0, .3, .65, 1][k], c); });
      ctx.fillStyle = g;
      ctx.fillRect(s[0] - s[2], s[1] - s[2], s[2] * 2, s[2] * 2);
    };
    st.cells.forEach(function (c, k) {
      var x = k % n + .5, y = Math.floor(k / n) + .5, g = c.g && pieces[c.g], b = c.b && pieces[c.b];
      if (g && g.world === 'heaven') spot(x, y, .95, 1, 'heaven');
      else if (g && /~(road|plaza)$/.test(g.code)) spot(x, y, .72, .85, g.world);
      if (b && b.world === 'heaven') spot(x, y, 1.3, .9, 'heaven');
      else if (b && b.lights) spot(x + .12, y + .12, 1.05, .6, b.world);
    });
    if (st.roads) for (i = 0; i <= n; i++) for (j = 0; j <= n; j++) spot(i, j, .52, .8, st.base);
    cv = cv || document.createElement('canvas');
    cv.width = cv.height = size;
    ctx = cv.getContext('2d');
    ctx.fillStyle = 'rgba(8,15,48,.7)';
    ctx.fillRect(0, 0, size, size);
    ctx.globalCompositeOperation = 'destination-out';
    spots.forEach(function (s) { shine(s, [1, .78, .28, 0].map(function (a) { return 'rgba(0,0,0,' + a * s[3] + ')'; })); });
    ctx.globalCompositeOperation = 'source-over';
    spots.forEach(function (s) { shine(s, [.24, .17, .06, 0].map(function (a) { return 'rgba(' + s[4] + ',' + a * s[3] + ')'; })); });
    return cv;
  };
  // The same for a saved picture (paint): a piece in the dark, what shines on the ground around someone, and the moon.
  var dim = function (img, w, h, color) {
    var cv = document.createElement('canvas'), ctx = cv.getContext('2d'), n;
    cv.width = w; cv.height = h;
    for (n = 0; n < 4; n++) ctx.drawImage(img, 0, 0, w, h);      // four times, so that its soft edges take the color, too
    ctx.globalCompositeOperation = 'multiply';
    ctx.fillStyle = color;
    ctx.fillRect(0, 0, w, h);
    ctx.globalCompositeOperation = 'destination-in';
    ctx.drawImage(img, 0, 0, w, h);
    return cv;
  };
  var shineOn = function (ctx, p, t, w, h, len) {
    var back = t > 1, g;
    ctx.save();
    if (p.beams) {
      ctx.translate((back ? -.28 : .26) * w, (back ? .42 : .7) * h);
      ctx.scale(1, .5); ctx.rotate(Math.PI / 4 * (back ? 5 : 1)); ctx.scale(w * 1.05 * len, w * .32);
    } else { ctx.translate(0, (back ? p.feet2 : p.feet) * h); ctx.scale(w * .62, w * .3); }
    g = ctx.createRadialGradient(0, 0, 0, 0, 0, 1);
    (p.beams ? [.85, .4, 0] : [.5, .26, 0]).forEach(function (a, k) { g.addColorStop(k / 2, 'rgba(' + (p.world === 'future' ? '190,240,255' : '255,226,160') + ',' + a + ')'); });
    ctx.fillStyle = g;
    ctx.beginPath();
    ctx.arc(0, 0, 1, p.beams ? -Math.PI / 2 : 0, p.beams ? Math.PI / 2 : 7);
    ctx.fill();
    ctx.restore();
  };
  var moon = function (ctx, x, y, r) {
    var disc = function (dx, dy, s, color) { ctx.fillStyle = color; ctx.beginPath(); ctx.arc(x + dx * r, y + dy * r, s * r, 0, 7); ctx.fill(); }, g = ctx.createRadialGradient(x, y, r * .8, x, y, r * 3.6);
    g.addColorStop(0, 'rgba(255,243,207,.4)'); g.addColorStop(1, 'rgba(255,243,207,0)');
    disc(0, 0, 3.6, g);
    disc(0, 0, 1, '#fff3cf');
    disc(-.3, -.2, .24, '#eadcae'); disc(.32, .3, .18, '#eadcae'); disc(.28, -.42, .12, '#eadcae');
  };

  // ---------- The picture of a city ----------
  // The same picture at twice the size, or the biggest there is (for print); the side of a piece that faces us.
  var big = function (src) { return src.replace('-240.webp', '-480.webp').replace('-256.webp', '-512.webp'); };
  var grand = function (src) { return src.replace(/(ground-(?:grass|water|plaza|crossroads))-256\.webp/, '$1.webp').replace('-240.webp', '-960.webp').replace('-256.webp', '-512.webp'); };
  var picOf = function (p, t) { return t > 1 && p.rear ? p.rear : p.src; };
  var loadImg = function (src) {
    if (keep && keep[src]) return keep[src];
    var got = new Promise(function (ok) {
      var im = new Image();
      im.onload = function () { ok(im); };
      im.onerror = function () { if (keep) delete keep[src]; ok(null); };
      im.src = src;
    });
    if (keep) keep[src] = got;
    return got;
  };
  // How every square of the ground looks, and all the pictures it takes.
  var groundOf = function (st) {
    var base = bases[st.base], srcs = st.roads ? [base.tex, base.road] : [base.tex];
    var looks = st.cells.map(function (c, n) { return look(st, n, c.g); });
    looks.forEach(function (v) { [v.src].concat(v.under ? pieces[v.under].src : '', v.wet.map(function (g) { return pieces[g].src; })).forEach(function (s) { if (s && srcs.indexOf(s) < 0) srcs.push(s); }); });
    return { looks: looks, srcs: srcs };
  };
  // Loads pictures; the answer has each one under its own small name. sharp 2 is for print: the biggest pictures there are.
  var loadAll = function (srcs, sharp) {
    return Promise.all(srcs.map(function (s) { return loadImg(sharp > 1 ? grand(s) : s); })).then(function (imgs) {
      var im = {};
      srcs.forEach(function (s, n) { im[s] = imgs[n]; });
      return im;
    });
  };
  // Draws the ground seen from straight above: L is the side of the map's square, k one part in 100 of the map's width.
  var land = function (ctx, st, L, k, im, ground) {
    var N = st.n, cell = L / N, roads = st.roads, rw = roads ? cell * 0.32 : 0;
    var base = bases[st.base], paints = colors(st.base), road = paints[0], curb = paints[1];
    var tile = function (v, x, y) {
      var img = im[v.src], s = cell - rw;
      if (!img) return;
      ctx.save();
      ctx.translate(x + s / 2, y + s / 2);
      ctx.rotate(v.turns * Math.PI / 2);
      ctx.drawImage(img, -s / 2, -s / 2, s, s);
      ctx.restore();
    };
    var pattern = function (img, x, y) {
      if (!img) return '#cfc8ba';
      var p = ctx.createPattern(img, 'repeat');
      if (p.setTransform && window.DOMMatrix) p.setTransform(new DOMMatrix().translateSelf(x, y).scaleSelf(cell / img.naturalWidth));
      return p;
    };
    ctx.fillStyle = curb; ctx.fillRect(-rw / 2 - 0.5 * k, -rw / 2 - 0.5 * k, L + rw + k, L + rw + k);
    ctx.shadowColor = 'transparent';
    if (roads) { ctx.fillStyle = road; ctx.fillRect(-rw / 2, -rw / 2, L + rw, L + rw); }
    ctx.fillStyle = pattern(im[base.tex], 0, 0); ctx.fillRect(0, 0, L, L);
    if (roads) {
      ctx.fillStyle = pattern(im[base.road], -cell / 2, -cell / 2);
      for (var g = 0; g <= N; g++) { ctx.fillRect(g * cell - rw / 2, -rw / 2, rw, L + rw); ctx.fillRect(-rw / 2, g * cell - rw / 2, L + rw, rw); }
    }
    var s = cell - rw, Q = Math.PI / 2, last = [];
    // The corners of a square, clockwise from the top left, and its outline with some of them rounded off.
    var CX = [0, 1, 1, 0], CY = [0, 0, 1, 1];
    var outline = function (x, y, r, bits) {
      ctx.beginPath();
      [0, 1, 2, 3].forEach(function (n) {
        var a = bits >> n & 1 ? r : 0, px = x + CX[n] * s, py = y + CY[n] * s, m = (n + 1) % 4;
        if (!n) ctx.moveTo(x, y + a);
        ctx.arcTo(px, py, x + CX[m] * s, y + CY[m] * s, a);
      });
      ctx.closePath();
    };
    ground.forEach(function (v, n) {
      var x = (n % N) * cell + rw / 2, y = Math.floor(n / N) * cell + rw / 2;
      if (v.under) { ctx.fillStyle = pattern(im[pieces[v.under].src], x, y); ctx.fillRect(x, y, s, s); }
      if (v.kind === 'road') {
        if (v.shape === '-bridge') last.push([v, x, y]); else tile(v, x, y);
      } else if (v.src) {
        outline(x, y, cell * .42, v.round);
        ctx.fillStyle = pattern(im[v.src], x, y);
        ctx.fill();
        if (v.kind === 'water') {
          // The bank: a pale line along the sides where the water ends.
          ctx.save();
          ctx.clip();
          ctx.strokeStyle = 'rgba(255,255,255,.5)'; ctx.lineWidth = cell * .06;
          ctx.beginPath();
          [0, 1, 2, 3].forEach(function (e) {
            if (v.shut >> e & 1) { ctx.moveTo(x + CX[e] * s, y + CY[e] * s); ctx.lineTo(x + CX[(e + 1) % 4] * s, y + CY[(e + 1) % 4] * s); }
            if (v.round >> e & 1) { var r = cell * .42, ax = x + (CX[e] ? s - r : r), ay = y + (CY[e] ? s - r : r); ctx.moveTo(ax + r * Math.cos(Q * (e + 2)), ay + r * Math.sin(Q * (e + 2))); ctx.arc(ax, ay, r, Q * (e + 2), Q * (e + 3)); }
          });
          ctx.stroke();
          ctx.restore();
        }
      }
      if (v.wet.length) last.push([v, x, y]);
    });
    // Last, what lies over the squares around it: the inner bends of a river, and bridges with their shadow on the water.
    last.forEach(function (b) {
      var v = b[0], x = b[1], y = b[2], r = cell * .3, o = cell * .036, d = cell * .07;
      if (v.kind === 'road') {
        ctx.save();
        ctx.translate(x + s / 2, y + s / 2);
        ctx.rotate(v.turns * Q);
        [-1, 1].forEach(function (to) {
          var g = ctx.createLinearGradient(to * s / 2, 0, to * (s / 2 + d), 0);
          g.addColorStop(0, 'rgba(0,0,0,.5)'); g.addColorStop(1, 'rgba(0,0,0,0)');
          ctx.fillStyle = g;
          ctx.fillRect(to > 0 ? s / 2 : -s / 2 - d, -s / 2, d, s);
        });
        ctx.restore();
        tile(v, x, y);
      }
      v.wet.forEach(function (g, e) {
        var place = function (path) { ctx.save(); ctx.translate(x + CX[e] * s, y + CY[e] * s); ctx.scale(CX[e] ? -1 : 1, CY[e] ? -1 : 1); ctx.beginPath(); path(); ctx.restore(); };
        place(function () { ctx.moveTo(-o, -o); ctx.lineTo(r, -o); ctx.lineTo(r, 0); ctx.arc(r, r, r, -Q, Math.PI, true); ctx.lineTo(-o, r); ctx.closePath(); });
        ctx.fillStyle = pattern(im[pieces[g].src], x, y);
        ctx.fill();
        place(function () { ctx.arc(r, r, r * 1.05, -Q, Math.PI, true); });
        ctx.strokeStyle = 'rgba(255,255,255,.5)'; ctx.lineWidth = cell * .03;
        ctx.stroke();
      });
    });
  };
  // The ground from straight above, without anything on it, on a canvas W pixels wide: for street maps and play mats.
  // cell: the side of a square in pixels; off: where the first one starts (cities with streets around their squares).
  var plan = function (st, W, sharp) {
    var ground = groundOf(st), cell = W / (st.n + (st.roads ? .32 : 0)), off = st.roads ? cell * .16 : 0;
    return loadAll(ground.srcs, sharp).then(function (im) {
      var cv = document.createElement('canvas'), ctx = cv.getContext('2d');
      cv.width = cv.height = W;
      ctx.translate(off, off);
      land(ctx, st, cell * st.n, 0, im, ground.looks);
      return { canvas: cv, cell: cell, off: off };
    });
  };
  // Draws a city on a canvas W pixels wide, with the same geometry as the map in the City Builder. sharp: with the bigger
  // pictures (2: with the biggest, for print); dark: at night, with everything as builder.css has it; bare: on nothing, for a
  // map with several cities, where the middle of the ground is always 29/106 of the width above the lower edge.
  var paint = function (st, W, sharp, dark, bare) {
    // Units are the map's (1 = 1% of its width), with a margin on each side; the empty sky is cut off below.
    var N = st.n, M = 3, k = W / (100 + 2 * M), PAD = 8, H = Math.round((66 + PAD) * k), roads = st.roads;
    var srcOf = function (p, t) { var s = picOf(p, t); return sharp === true || sharp === 1 ? big(s) : s; };
    var ground = groundOf(st), srcs = ground.srcs;
    var want = function (s) { if (srcs.indexOf(s) < 0) srcs.push(s); };
    st.cells.forEach(function (c) {
      if (c.b) want(srcOf(pieces[c.b], 0));
      if (c.p) want(srcOf(pieces[c.p], c.t));
      if (dark) [c.b && pieces[c.b].lights, c.p && lightsOf(pieces[c.p], c.t)].forEach(function (s) { if (s) want(s); });
    });
    return loadAll(srcs, sharp).then(function (im) {
      var cv = document.createElement('canvas');
      cv.width = W; cv.height = H;
      var ctx = cv.getContext('2d');
      if (!bare) {
        var sky = ctx.createLinearGradient(0, 0, 0, H);
        sky.addColorStop(0, dark ? '#0b1233' : '#e8eff7'); sky.addColorStop(1, dark ? '#2b3a6e' : '#f7f5f0');
        ctx.fillStyle = sky; ctx.fillRect(0, 0, W, H);
        if (dark) for (var star = 0; star < 90; star++) {
          ctx.fillStyle = 'rgba(255,255,255,' + (.25 + star * 7 % 10 / 14) + ')';
          ctx.beginPath(); ctx.arc((star * 61.8034 % 100) / 100 * W, (star * 37.7 % 100) / 100 * H * .62, (.09 + star * 3 % 7 / 70) * k, 0, 7); ctx.fill();
        }
      }
      var L = 70.71 * k;
      // Ground, in the map's tilted plane: a square turned 45 degrees and squashed to half height.
      ctx.save();
      ctx.translate((M + 50) * k, (PAD + Y0 + 25) * k);
      ctx.scale(1, 0.5);
      ctx.rotate(Math.PI / 4);
      ctx.translate(-L / 2, -L / 2);
      ctx.shadowColor = 'rgba(0,0,0,.25)'; ctx.shadowBlur = 3 * k; ctx.shadowOffsetY = 1.5 * k;
      land(ctx, st, L, k, im, ground.looks);
      if (dark) { var e = edge(st) * L; ctx.drawImage(darkness(st, 1024), -e, -e, L + 2 * e, L + 2 * e); }
      ctx.restore();
      // Buildings, people and vehicles, from the back row to the front.
      var order = [], topY = (PAD + Y0 - 1) * k;
      st.cells.forEach(function (c, n) { if (c.b || c.p) order.push(n); });
      // At night a piece is as dark as on the map, with its lights over it.
      var draw = function (p, t, img, x, y, w, h) {
        if (!dark) { ctx.drawImage(img, x, y, w, h); return; }
        var lit = im[lightsOf(p, t)];
        if (p.world === 'heaven') { ctx.save(); ctx.shadowColor = 'rgba(255,220,140,.9)'; ctx.shadowBlur = 2.2 * k; ctx.drawImage(img, x, y, w, h); ctx.restore(); return; }
        ctx.drawImage(dim(img, Math.ceil(w), Math.ceil(h), p.beams ? '#7a8199' : p.slot === 'p' ? '#8f97ae' : '#5770b8'), x, y, w, h);
        if (lit) ctx.drawImage(lit, x, y, w, h);
      };
      order.sort(function (a, b) { return (a % N + Math.floor(a / N)) - (b % N + Math.floor(b / N)) || a - b; });
      order.forEach(function (n) {
        var c = st.cells[n], i = n % N, j = Math.floor(n / N), p, img, s, w, h, x, y, a;
        if (c.b && (img = im[srcOf(pieces[c.b], 0)])) {
          s = pieces[c.b].kind === 't' ? (roads ? 0.62 : 0.7) : (roads ? 0.7 : 0.8);
          w = s * 96 / N * k; h = w * img.naturalHeight / img.naturalWidth;
          x = (M + 50 + (i - j) * 50 / N - s * 48 / N) * k;
          y = (PAD + Y0 + (i + j + 1 + s) * 25 / N + s * 4.8 / N) * k - h;
          draw(pieces[c.b], 0, img, x, y, w, h);
          topY = Math.min(topY, y);
        }
        if (c.p && (img = im[srcOf(pieces[c.p], c.t)])) {
          p = pieces[c.p];
          w = p.w * 6 / N * k; h = w * img.naturalHeight / img.naturalWidth;
          a = stand(st, n, p, c.t);
          x = (M + 50 + (i + a[0] - j - a[1]) * 50 / N) * k;
          y = (PAD + Y0 + (i + a[0] + j + a[1] + 1 + a[2]) * 25 / N) * k - h * (c.t > 1 ? p.feet2 : p.feet);
          ctx.save();
          ctx.translate(x, y);
          if (c.t % 2) ctx.scale(-1, 1);
          if (dark) shineOn(ctx, p, c.t, w, h, reach(st, c.t, i + a[0] + a[2] / 2, j + a[1] + a[2] / 2));
          draw(p, c.t, img, -w / 2, 0, w, h);
          ctx.restore();
          topY = Math.min(topY, y);
        }
      });
      if (dark) topY = Math.max(0, Math.min(topY, (PAD + Y0 - 1) * k) - 5 * k);
      var cut = Math.max(0, Math.floor(topY - 3 * k));
      if (dark && !bare) moon(ctx, W - 11 * k, cut + 7 * k, 2.7 * k);
      var out = document.createElement('canvas');
      out.width = W; out.height = H - cut;
      out.getContext('2d').drawImage(cv, 0, -cut);
      return out;
    });
  };

  return {
    LETTER: LETTER, CODE: CODE, blank: blank, fresh: fresh, encode: encode, plain: plain, cleanName: cleanName, read: read, meets: meets,
    SIDES: SIDES, LANE: LANE, roadPic: roadPic, codeAt: codeAt, look: look, align: align, stand: stand,
    lightsOf: lightsOf, reach: reach, edge: edge, darkness: darkness, big: big, grand: grand, picOf: picOf, loadImg: loadImg, paint: paint, plan: plan
  };
};
// One piece of a city, from what build/play.php knows about it (the data-* values of its button in the City Builder). A
// square holds up to three (slot): ground (g), something built (b: a building or a tree) and someone standing there (p: a
// person or a vehicle). A person faces two ways and a vehicle four, with the back view for the far two (dirs).
window.CityPaint.piece = function (d, world, name) {
  'use strict';
  var fit = (d.fit || '').split(' ').map(Number), go = (d.go || 'walk .45').split(' ');
  var p = {
    code: d.code, kind: d.kind, world: world, src: d.src, rear: d.rear, name: name, needs: d.needs ? d.needs.split(' ') : [],
    slot: d.kind === 'g' ? 'g' : d.kind === 'p' || d.kind === 'v' ? 'p' : 'b', dirs: d.kind === 'v' ? 4 : d.kind === 'p' ? 2 : 1,
    lights: d.lights, lights2: d.lights2      // its lit windows or lamps at night, and those of the back view
  };
  if (p.slot === 'p') {
    p.w = fit[0] * (p.kind === 'p' ? 1.4 : 1.3); p.feet = fit[1]; p.feet2 = fit[2] || fit[1];
    p.how = go[0]; p.speed = Number(go[1]); p.sway = go[2] || '';      // how it gets around (VEHICLE_GO in build/vehicles.php)
    p.walk = d.walk;
    p.beams = p.kind === 'v' && p.how !== 'air' && (world === 'modern' || world === 'future');      // it has headlights
  }
  return p;
};
