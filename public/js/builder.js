// City builder (/play/city-builder/): place buildings, people and vehicles from all seven worlds on a city of 36, 64
// or 100 squares, see which needs the city meets, name it, then save a picture, copy a link or print it. Every city is
// kept in this browser only (My cities), and the one on the map in the page address (#city=...); nothing is sent anywhere.
(function () {
  'use strict';
  var root = document.querySelector('[data-builder]');
  if (!root) return;

  var Y0 = 12, KEY = 'atlas.city', LIST = 'atlas.cities';   // KEY: the city on the map; LIST: all of them
  var LETTER = { g: 'egypt', r: 'roman', k: 'medieval', m: 'modern', e: 'green', f: 'future', h: 'heaven' };
  var CODE = {};
  Object.keys(LETTER).forEach(function (l) { CODE[LETTER[l]] = l; });
  var WORLD = { egypt: 'Ancient Egypt', roman: 'Ancient Rome', medieval: 'the Medieval Kingdom', modern: 'the Modern Town', green: 'the Green World', future: 'the Robotic Future', heaven: 'the Heavenly City' };
  var store = {
    get: function (k, d) { try { var v = localStorage.getItem(k); return v === null ? d : JSON.parse(v); } catch (e) { return d; } },
    set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  };
  var $ = function (sel) { return root.querySelector(sel); };
  var all = function (sel) { return Array.prototype.slice.call(root.querySelectorAll(sel)); };
  var norm = function (s) { return String(s).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim(); };
  var city = $('.builder-city'), view = $('.b-view'), tilesEl = $('.city-tiles'), cellBox = $('.bcells');
  var status = $('.b-status'), infoPic = $('.bi-pic'), hint = $('.b-hint'), nameEl = $('#city-name');
  var undoBtn = $('[data-act="undo"]'), redoBtn = $('[data-act="redo"]'), roadsBtn = $('[data-act="roads"]');
  var needEls = all('.need');
  var NEED = {};
  needEls.forEach(function (li) { NEED[li.dataset.need] = li.querySelector('.need-name').textContent; });

  // ---------- Pieces: read from the palette buttons ----------
  // Every square holds up to three: ground (g), something built (b: a building or a tree) and someone standing there
  // (p: a person or a vehicle). A person faces two ways and a vehicle four, with the back view for the far two.
  var KINDS = { g: 'ground', t: 'tree ground nature', b: 'building', p: 'person people', v: 'vehicle car' };
  var pieces = {}, pieceBtns = all('.piece');
  pieceBtns.forEach(function (b) {
    var d = b.dataset, w = b.closest('.pal-panel').dataset.world, slug = d.code.slice(1), fit = (d.fit || '').split(' ').map(Number);
    var p = pieces[d.code] = {
      code: d.code, kind: d.kind, world: w, src: d.src, rear: d.rear, name: b.textContent, needs: d.needs ? d.needs.split(' ') : [], pic: b.querySelector('img'), btn: b,
      slot: d.kind === 'g' ? 'g' : d.kind === 'p' || d.kind === 'v' ? 'p' : 'b', dirs: d.kind === 'v' ? 4 : d.kind === 'p' ? 2 : 1
    };
    if (p.slot === 'p') {
      var go = (d.go || 'walk .45').split(' ');
      p.w = fit[0] * (p.kind === 'p' ? 1.4 : 1.3); p.feet = fit[1]; p.feet2 = fit[2] || fit[1];
      p.how = go[0]; p.speed = Number(go[1]); p.sway = go[2] || '';      // how it gets around (VEHICLE_GO in build/vehicles.php)
      p.walk = d.walk;
      p.beams = p.kind === 'v' && p.how !== 'air' && (w === 'modern' || w === 'future');      // it has headlights
    }
    p.lights = d.lights; p.lights2 = d.lights2;      // its lit windows or lamps at night, and those of the back view
    p.url = d.kind === 'p' ? '/worlds/' + w + '/people/#' + slug : p.slot === 'g' || d.kind === 't' ? '' : '/worlds/' + w + '/' + slug + '/';
    p.title = ' ' + norm(p.name) + ' ';
    p.words = p.title + norm(WORLD[w] + ' ' + document.getElementById('pal-tab-' + w).textContent + ' ' + KINDS[d.kind] + ' ' + p.needs.map(function (n) { return NEED[n]; }).join(' ')) + ' ';
    if (/~road$/.test(p.code)) p.words += 'road street path bridge ';
    p.more = p.words;
    b.setAttribute('aria-pressed', 'false');
    if (p.needs.length) {
      var s = document.createElement('span');
      s.className = 'p-needs';
      s.setAttribute('aria-hidden', 'true');
      s.innerHTML = p.needs.map(function (n) { return '<svg class="ni"><use href="#n-' + n + '"/></svg>'; }).join('');
      b.appendChild(s);
      b.title = 'Gives your city: ' + p.needs.map(function (n) { return NEED[n].toLowerCase(); }).join(', ');
    }
  });
  var bases = {};
  all('[data-base]').forEach(function (b) { bases[b.dataset.base] = { tex: b.dataset.tex, road: b.dataset.road, btn: b }; });
  needEls.forEach(function (li) { li.querySelector('.need-btn').appendChild(document.createElement('span')).className = 'sr-only need-state'; });

  // Games finished and badges (see public/js/site.js) are kept in this browser only.
  var setDone = function (k) {
    var d = store.get('atlas.done', {}) || {};
    if (d[k]) return;
    d[k] = 1;
    store.set('atlas.done', d);
    if (window.atlasBadges) window.atlasBadges();
  };

  // ---------- The city ----------
  var blank = function (n) { var a = []; for (var k = 0; k < n * n; k++) a.push({ g: null, b: null, p: null, t: 0 }); return a; };
  var N = 6;
  var fresh = function (base, n, roads) { return { base: base, n: n, roads: roads, cells: blank(n) }; };   // it gets an id with its first piece
  var state = fresh('modern', 6, !!store.get('atlas.roads', false));
  var name = '';
  var tool = 'look', turn = 0;       // turn: the way the next person or vehicle faces
  var sel = null, moving = false;    // sel: {k, slot}, the piece tapped with Look
  var past = [], next = [];
  var SLOTS = ['p', 'b', 'g'];
  var isEmpty = function (c) { return !c.g && !c.b && !c.p; };
  var cityEmpty = function () { return state.cells.every(isEmpty); };
  var top = function (k) { var c = state.cells[k]; return SLOTS.filter(function (s) { return c[s]; })[0] || null; };
  var at = function (s) { return pieces[state.cells[s.k][s.slot]]; };
  var shuffle = function (a) { for (var i = a.length - 1; i > 0; i--) { var j = Math.floor(Math.random() * (i + 1)); var t = a[i]; a[i] = a[j]; a[j] = t; } return a; };
  var needText = function (p) {
    var n = p.needs.map(function (x) { return NEED[x].toLowerCase(); });
    return n.length < 2 ? n.join('') : n.slice(0, -1).join(', ') + ' and ' + n[n.length - 1];
  };

  // ---------- The line under the map: what you picked or tapped, and what you can do with it ----------
  // short: what a phone shows instead of the text, next to small drawings of the needs the piece meets (see builder.css).
  var acts = all('[data-sel]');
  var card = function (p, text, show, short) {
    var picked = !!show && show.indexOf('remove') > -1;
    status.textContent = '';
    infoPic.hidden = !p;
    root.classList.toggle('has-sel', picked);
    if (p) {
      infoPic.style.backgroundImage = 'url(' + (p.pic ? p.pic.src : p.src) + ')';
      infoPic.classList.toggle('bi-tex', !p.pic);
      var b = document.createElement('strong');
      b.textContent = p.name;
      status.append(b, ' ');
    }
    if (short === undefined) status.append(text);
    else {
      var few = document.createElement('span'), long = document.createElement('span');
      few.className = 't-short';
      long.className = 't-long';
      if (p && p.needs.length) few.innerHTML = '<span class="sr-only">gives your city ' + needText(p) + '. </span>' + p.needs.map(function (n) { return '<svg class="ni" aria-hidden="true"><use href="#n-' + n + '"/></svg>'; }).join('') + ' ';
      few.append(short);
      long.textContent = text;
      status.append(few, long);
    }
    if (p && p.url && picked) {
      var a = document.createElement('a');
      a.href = p.url;
      a.textContent = 'Read about it';
      status.append(' ', a);
    }
    acts.forEach(function (x) { x.hidden = !show || show.indexOf(x.dataset.sel) < 0; });
  };
  var say = function (text) { card(null, text); };
  var canDo = function (p) { return p.slot === 'g' ? ['remove'] : p.dirs > 1 ? ['move', 'turn', 'remove'] : ['move', 'remove']; };

  // ---------- Saving: a short code such as "m6;raqueduct.r~water+rolive-tree.mtaxi!2" ----------
  // World letter, squares per side, r for roads; then the squares, each with its pieces, and !1 to !3 for a turned one.
  // Links from before December 2026 have no size: they are 6 x 6.
  var encode = function (st, called) {
    var parts = st.cells.map(function (c) { return [c.g, c.b, c.p && c.p + (c.t ? '!' + c.t : '')].filter(Boolean).join('+'); });
    while (parts.length && !parts[parts.length - 1]) parts.pop();
    return CODE[st.base] + st.n + (st.roads ? 'r' : '') + ';' + parts.join('.') + (called ? '&name=' + encodeURIComponent(called) : '');
  };
  var plain = function (s) { try { return decodeURIComponent(s); } catch (e) { return s; } };
  var cleanName = function (s) { return s.replace(/[\u0000-\u001f<>]/g, '').replace(/\s+/g, ' ').trim().slice(0, 32); };
  var decode = function (s) {
    var m = /^([grkmefh])([3-68]|10)?(r?);([^&]*)(?:&name=([^&]*))?/.exec(s || '');      // 3 to 5: the small pictures of the challenges
    if (!m) return null;
    var n = Number(m[2]) || 6;
    var st = fresh(LETTER[m[1]], n, m[2] ? !!m[3] : !!store.get('atlas.roads', false));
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

  // My cities: every city with something in it stays in the list, the last one changed first. A city gets its id with its
  // first change, so someone else's city becomes a copy of your own once you change it.
  var cities = function () { var l = store.get(LIST, []); return Array.isArray(l) ? l.filter(function (x) { return x && x.id && read(x.code); }) : []; };
  var newId = function () { return Date.now().toString(36) + Math.floor(Math.random() * 1296).toString(36); };
  var setName = function (s) { name = nameEl.value = s; };
  var mineBtn = $('.b-mybtn'), mineDlg = $('.b-mine');
  var drawCount = function (n) { mineBtn.hidden = !n || !mineDlg.showModal; mineBtn.querySelector('span').textContent = n; };
  var save = function () {
    var code = encode(state, name), empty = cityEmpty();
    if (!state.id && !empty) state.id = newId();
    var list = cities().filter(function (x) { return x.id !== state.id; });
    if (!empty) list.unshift({ id: state.id, code: code, auto: state.auto ? 1 : 0 });
    store.set(LIST, list);
    store.set(KEY, code);
    try { history.replaceState(null, '', '#city=' + code); } catch (e) {}
    drawCount(list.length);
  };
  var drawUndo = function () { undoBtn.disabled = !past.length; redoBtn.disabled = !next.length; };
  var snap = function () { state.name = name; return JSON.stringify(state); };
  // Before every change: keeps the city as it is for Undo. auto: a random city nobody has changed yet.
  var remember = function () { arrive(); if (!state.id) state.id = newId(); past.push(snap()); if (past.length > 80) past.shift(); next = []; state.auto = 0; drawUndo(); };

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
  var traffic = function () { state.cells.forEach(function (c, k) { if (c.p) { var t = align(state, k, pieces[c.p], c.t); if (t !== c.t) { c.t = t; drawTile(k, 'p'); } } }); };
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

  // ---------- Drawing ----------
  var cells = [], looks = [], tileEls = {}, ghost = null, hi = false, hot = null;
  // The small pictures are sharp enough at the first zoom level; a zoomed-in map gets the bigger ones.
  var big = function (src) { return src.replace('-240.webp', '-480.webp').replace('-256.webp', '-512.webp'); };
  var picOf = function (p, t) { return t > 1 && p.rear ? p.rear : p.src; };
  var buildCells = function () {
    N = state.n;
    city.style.setProperty('--n', N);
    cellBox.textContent = '';
    Object.keys(tileEls).forEach(function (id) { tileEls[id].remove(); });
    cells = []; looks = []; tileEls = {}; hot = null;
    for (var k = 0; k < N * N; k++) {
      var c = document.createElement('button');
      c.type = 'button';
      c.className = 'bcell';
      c.tabIndex = k ? -1 : 0;
      c.setAttribute('data-k', k);
      c.style.setProperty('--i', k % N);
      c.style.setProperty('--j', Math.floor(k / N));
      c.appendChild(document.createElement('span')).className = 'bcell-g';
      cellBox.appendChild(c);
      cells.push(c);
    }
    all('[data-size]').forEach(function (b) { b.setAttribute('aria-pressed', String(Number(b.dataset.size) === N)); });
  };
  var setBase = function (w) {
    var b = bases[w];
    state.base = w;
    city.style.setProperty('--tex', 'url(' + b.tex + ')');
    city.style.setProperty('--roadtex', 'url(' + b.road + ')');
    city.className = city.className.replace(/\bworld-\w+/, 'world-' + w);
    Object.keys(bases).forEach(function (o) { bases[o].btn.setAttribute('aria-pressed', String(o === w)); });
    drawNight();
  };
  var drawRoads = function () {
    city.classList.toggle('no-roads', !state.roads);
    roadsBtn.setAttribute('aria-pressed', String(state.roads));
  };
  // The ground of the whole map, since a new road or river also changes the squares around it.
  var CORNER = ['0 0', '100% 0', '100% 100%', '0 100%'];
  var radii = function (v) { return [0, 1, 2, 3].map(function (n) { return v.round >> n & 1 ? 'calc(var(--cell) * .42)' : '0'; }).join(' '); };
  var drawGround = function () {
    state.cells.forEach(function (c, k) {
      var v = look(state, k, c.g), key = [v.src, v.turns, v.shut, v.round, v.wet.join(), v.under].join('|'), cell = cells[k], g = cell.firstChild;
      if (looks[k] === key) return;
      looks[k] = key;
      cell.className = cell.className.replace(/ ?\b(has-g|g-\w+)/g, '') + (c.g ? ' has-g g-' + v.kind : '') + (v.shape === '-bridge' ? ' g-bridge' : '');
      cell.style.backgroundImage = v.under ? 'url(' + pieces[v.under].src + ')' : '';
      g.style.backgroundImage = v.src ? 'url(' + v.src + ')' : '';
      g.style.rotate = v.turns ? v.turns * 90 + 'deg' : '';
      g.style.borderRadius = v.round ? radii(v) : '';
      SIDES.forEach(function (s, n) { g.style.setProperty('--e' + n, v.shut >> n & 1); });
      while (cell.childNodes.length > 1) cell.lastChild.remove();
      v.wet.forEach(function (code, n) {
        var w = cell.appendChild(document.createElement('span'));
        w.className = 'bw bw-' + n;
        w.style.backgroundImage = 'url(' + pieces[code].src + ')';
      });
      if (c.p) drawTile(k, 'p');
      if (c.b && /boat$/.test(c.b)) drawTile(k, 'b');
    });
    drawDark();
  };
  var label = function (k) {
    var c = state.cells[k];
    var what = [c.p, c.b, c.g].filter(Boolean).map(function (x, n) { return n ? pieces[x].name.toLowerCase() : pieces[x].name; });
    return 'Square ' + (k % N + 1) + ', ' + (Math.floor(k / N) + 1) + ': ' + (what.join(', ') || 'empty');
  };
  // Puts a piece's picture in a map tile (also used for the see-through one under the pointer).
  var dress = function (li, p, t, k) {
    var s = p.slot === 'p' ? stand(state, k, p, t) : [0, 0];
    li.className = 'tile' + (p.kind === 't' ? ' tile-tree' : p.slot === 'p' ? ' walker' + (chal && against(p.code, chal) ? ' bad' : '') : /boat$/.test(p.code) && /~water$/.test(state.cells[k].g) ? ' bob' : '');
    li.style.setProperty('--i', k % N + s[0]);
    li.style.setProperty('--j', Math.floor(k / N) + s[1]);
    if (p.slot === 'p') {
      li.style.setProperty('--w', p.w);
      li.style.setProperty('--f', s[2]);
      li.at = [k % N + s[0] + s[2] / 2, Math.floor(k / N) + s[1] + s[2] / 2];      // where the feet are, in squares
    }
    face(li, p, t);
  };
  var face = function (li, p, t) {
    var img = li.firstChild, src = picOf(p, t);
    if (hi) { src = big(src); if (p.rear) new Image().src = big(picOf(p, t > 1 ? 0 : 2)); }      // the other side is ready for a turn
    li.t = t;
    if (p.slot === 'p') { li.classList.toggle('flip', t % 2 === 1); li.style.setProperty('--b', t > 1 ? p.feet2 : p.feet); }
    if (img.getAttribute('src') !== src) img.src = src;
    light(li, p, t);
  };
  // The marks of the piece you tapped or are dragging.
  var marks = function (li, k, slot) {
    var is = function (s) { return !!s && s.k === k && s.slot === slot; };
    if (is(sel)) li.classList.add('sel');
    if (is(lift)) li.classList.add('lifted');
  };
  var drawTile = function (k, slot, pop) {
    var c = state.cells[k], id = slot + k, li = tileEls[id], p = c[slot] && pieces[c[slot]];
    if (!p) { if (li) { li.remove(); delete tileEls[id]; } return; }
    if (!li) {
      li = tileEls[id] = document.createElement('li');
      li.setAttribute('data-k', k);
      li.setAttribute('data-slot', slot);
      var img = document.createElement('img');
      img.alt = '';
      img.className = 'bt-img';
      img.draggable = false;
      li.appendChild(img);
      tilesEl.insertBefore(li, ghost);
    }
    dress(li, p, c.t, k);
    marks(li, k, slot);
    if (pop) { void li.offsetWidth; li.classList.add('pop'); }
  };
  var drawCell = function (k, pop, many) {     // many: more squares follow, the ground comes last
    drawTile(k, 'b', pop === 'b');
    drawTile(k, 'p', pop === 'p');
    cells[k].setAttribute('aria-label', label(k));
    if (!many) drawGround();
  };
  var drawCells = function () { for (var k = 0; k < N * N; k++) drawCell(k, '', true); drawGround(); };
  var metCount = 0, doneEl = $('.b-done'), opening = false;   // opening: a city being opened wins no badge or challenge
  // The needs a city meets, each with the first piece that meets it.
  var meets = function (st) {
    var met = {};
    st.cells.forEach(function (c) {
      [c.b, c.g].forEach(function (code) { if (code) pieces[code].needs.forEach(function (x) { met[x] = met[x] || pieces[code]; }); });
    });
    return met;
  };
  var drawHint = function () { hint.hidden = !(tool === 'look' && cityEmpty()); };
  var drawNeeds = function () {
    var met = meets(state), n = 0;
    needEls.forEach(function (li) {
      var p = met[li.dataset.need], by = li.querySelector('.need-by');
      li.classList.toggle('met', !!p);
      li.title = p ? 'Met by: ' + p.name : 'Not met yet. Tap to see what gives your city this.';
      li.querySelector('.need-state').textContent = p ? ' (met by ' + p.name + ')' : ' (not met yet)';
      by.style.backgroundImage = p ? 'url(' + (p.pic ? p.pic.src : p.src) + ')' : '';
      by.setAttribute('data-by', p ? p.name : '');
      if (p) n++;
    });
    $('.b-needs .b-score strong').textContent = n;
    $('.need-bar span').style.width = n / needEls.length * 100 + '%';
    doneEl.hidden = n < needEls.length;
    doneEl.textContent = n < needEls.length ? '' : 'All ' + n + ' needs met!';
    metCount = n;
    if (n === needEls.length && !opening) setDone('planner');
    drawChallenge();
    drawHint();
    wake();
  };
  var drawAll = function () {
    setSel(null);
    rest();
    if (cells.length !== state.n * state.n) buildCells();
    setBase(state.base);
    drawRoads();
    drawCells();
    drawNeeds();
    drawUndo();
  };
  var checkSharp = function () {
    var want = city.clientWidth * .77 / N * (window.devicePixelRatio || 1) > 300;
    if (want === hi) return;
    hi = want;
    drawCells();
  };

  // ---------- Challenges: goals checked after every change ----------
  var chalEl = document.getElementById('challenge-data');
  var CHAL = chalEl ? JSON.parse(chalEl.textContent) : {};
  var chalDone = store.get('atlas.challenges', {}) || {};
  var chal = store.get('atlas.challenge', null);
  if (!CHAL[chal]) chal = null;
  var FROM = { egypt: 'Egyptian', roman: 'Roman', medieval: 'medieval', modern: 'Modern Town', green: 'Green World', future: 'Future', heaven: 'Heavenly City' };
  var NEARBY = ['food', 'learn', 'nature'];                           // what a home needs close by in "A walking city"
  var gives = function (code, need) { return !!code && pieces[code].needs.indexOf(need) > -1; };
  // Does this piece break the rule of a challenge: one world only, or no roads and no vehicles?
  var against = function (code, id) {
    return !!code && CHAL[id].g.some(function (g) { return g[0] === 'only' ? pieces[code].world !== g[1] : g[0] === 'nocars' && (pieces[code].kind === 'v' || /~road$/.test(code)); });
  };
  var next4 = function (k) { return [0, 1, 2, 3].map(function (d) { return beside(k, d); }).filter(function (n) { return n > -1; }); };
  var touches = function (k, kind) { return groundOf(k) === kind || next4(k).some(function (n) { return groundOf(n) === kind; }); };
  var tally = function () {
    var t = { all: 0, only: {}, b: 0, per: {}, nature: 0, people: 0, cars: 0, homes: [], roads: [], water: [] };
    state.cells.forEach(function (c, k) {
      var ps = [c.g, c.b, c.p].filter(Boolean).map(function (code) { return pieces[code]; });
      ps.forEach(function (p) {
        t.all++;
        t.only[p.world] = (t.only[p.world] || 0) + 1;
        if (p.kind === 'b') { t.b++; t.per[p.world] = (t.per[p.world] || 0) + 1; }
      });
      if (ps.some(function (p) { return p.needs.indexOf('nature') > -1; })) t.nature++;
      if (c.p) t[pieces[c.p].kind === 'p' ? 'people' : 'cars']++;
      if (gives(c.b, 'homes')) t.homes.push(k);
      if (groundOf(k) === 'road') t.roads.push(k);
      if (groundOf(k) === 'water') t.water.push(k);
    });
    t.rivers = rivers(t);
    return t;
  };
  // Rivers and ponds: squares of water that touch, or run on under a bridge. n: how many squares; over: its bridges, a long
  // one counted once; across: from one edge of the map to the opposite one.
  var rivers = function (t) {
    var span = {}, seen = {}, list = [];
    t.roads.forEach(function (k) { if (look(state, k, state.cells[k].g).shape === '-bridge') span[k] = 1; });
    t.water.forEach(function (k) {
      if (seen[k]) return;
      var r = { n: 0, over: 0 }, edges = 0, todo = [k], x, i, j, d, to;
      seen[k] = 1;
      while (todo.length) {
        x = todo.pop(); i = x % N; j = Math.floor(x / N);
        r.n++;
        edges |= (i ? 0 : 1) | (i < N - 1 ? 0 : 2) | (j ? 0 : 4) | (j < N - 1 ? 0 : 8);
        for (d = 0; d < 4; d++) {
          to = beside(x, d);
          if (span[to]) {
            if (!seen[to] && !span[beside(to, d % 2 ? 2 : 3)]) r.over++;
            seen[to] = 1;
            to = beside(to, d);
          }
          if (to > -1 && groundOf(to) === 'water' && !seen[to]) { seen[to] = 1; todo.push(to); }
        }
      }
      r.across = (edges & 3) === 3 || (edges & 12) === 12;
      list.push(r);
    });
    return list;
  };
  // The buildings inside a ring of roads: those that a walk from outside the map, also across corners, reaches only over a road.
  var inside = function () {
    var seen = {}, todo = [[-1, -1]], at = function (i, j) { return (j + 1) * (N + 2) + i + 1; }, x, a, b;
    while (todo.length) {
      x = todo.pop();
      if (x[0] < -1 || x[1] < -1 || x[0] > N || x[1] > N || seen[at(x[0], x[1])] || codeAt(state, x[0], x[1]).slice(2) === 'road') continue;
      seen[at(x[0], x[1])] = 1;
      for (a = -1; a < 2; a++) for (b = -1; b < 2; b++) if (a || b) todo.push([x[0] + a, x[1] + b]);
    }
    return state.cells.filter(function (c, k) { return c.b && pieces[c.b].kind === 'b' && groundOf(k) !== 'road' && !seen[at(k % N, Math.floor(k / N))]; }).length;
  };
  // Goal g: is it met, how far along (and in fewer words, for a phone), and the squares that break it, each with the sign it
  // gets on the map (the icon of a need, or !). Then icons to show after the words.
  var goal = function (g, t) {
    var n = g[1], bad = [], x;
    var of = function (x, what) { return Math.min(x, n) + ' of ' + n + (what ? ' ' + what : ''); };
    var sign = function (list, icon) { return list.map(function (k) { return [k, icon || '']; }); };
    var over = function () { return state.cells.map(function (c, k) { return against(c.g, chal) || against(c.b, chal) ? k : -1; }).filter(function (k) { return k > -1; }); };
    switch (g[0]) {
      case 'needs': return [metCount >= n, of(metCount, 'needs')];
      case 'only': return [t.all > 0 && t.only[n] === t.all, 'Only ' + FROM[n] + ' pieces', / /.test(FROM[n]) ? 'Only ' + FROM[n] : '', sign(over())];
      case 'every':
        x = Object.keys(WORLD).filter(function (w) { return (t.per[w] || 0) >= n; }).length;
        return [x > 6, x + ' of 7 worlds with ' + n + ' buildings'];
      case 'max': return [t.b > 0 && t.b <= n, (t.b === 1 ? '1 building' : t.b + ' buildings') + ', ' + n + ' at most'];
      case 'nature': return [t.nature >= n, of(t.nature, 'squares of nature')];
      case 'water': return [t.water.length >= n, of(t.water.length, 'squares of water')];
      case 'homes': return [t.homes.length >= n, of(t.homes.length, 'homes')];
      case 'people': return [t.people >= n, of(t.people, 'people')];
      case 'cars': return [t.cars >= n, of(t.cars, 'vehicles')];
      case 'street':
        if (!state.roads) bad = t.homes.filter(function (k) { return !touches(k, 'road'); });      // the street grid reaches every square
        return [t.homes.length > 0 && !bad.length, 'Every home by a road', 'All by a road', sign(bad)];
      case 'near':
        t.homes.forEach(function (h) {
          var far = NEARBY.filter(function (need) {
            return !state.cells.some(function (c, k) { return (gives(c.b, need) || gives(c.g, need)) && Math.abs(k % N - h % N) + Math.abs(Math.floor(k / N) - Math.floor(h / N)) <= n; });
          });
          if (far.length) bad.push([h, far[0]]);
        });
        return [t.homes.length > 0 && !bad.length, 'Near every home:', 'Near:', bad, NEARBY];
      case 'river':
        x = Math.max.apply(null, [0].concat(t.rivers.map(function (r) { return r.n; })));
        return [x >= n, of(x, 'squares of river'), 'River: ' + of(x)];
      case 'across': return [t.rivers.some(function (r) { return r.across; }), 'River all the way across', 'River across'];
      case 'bridges':
        x = t.rivers.filter(function (r) { return r.across; });
        x = (x.length ? x : t.rivers).reduce(function (sum, r) { return sum + r.over; }, 0);
        return [x >= n, of(x, 'bridges')];
      case 'dry':
        bad = t.homes.filter(function (k) { return touches(k, 'water'); });
        return [t.homes.length > 0 && !bad.length, 'No home by the river', 'No home by it', sign(bad, 'water')];
      case 'ring':
        x = inside();
        if (!x) bad = t.roads.filter(function (k) { return next4(k).filter(function (m) { return groundOf(m) === 'road'; }).length < 2; });
        return [x >= n, of(x, 'buildings inside'), of(x, 'inside'), sign(bad)];
      case 'nocars':
        return [t.all > 0 && !t.roads.length && !t.cars && !state.roads, state.roads ? 'Turn the street grid off' : 'No roads or vehicles', state.roads ? 'Street grid off' : 'No roads or cars', sign(over())];
    }
    return [false, ''];
  };
  var goalsEl = $('.b-goals'), signsEl = city.appendChild(document.createElement('ul')), signsNow = '';
  signsEl.className = 'city-signs';
  signsEl.setAttribute('aria-hidden', 'true');
  // An orange sign over every square that breaks a goal. People and vehicles carry their own (dress), since they move.
  var drawSigns = function (list) {
    all('.city-tiles > .walker').forEach(function (li) { var c = state.cells[li.getAttribute('data-k')]; if (li !== ghost && c) li.classList.toggle('bad', !!chal && against(c.p, chal)); });
    var key = N + '|' + list.map(function (x) { return x + (state.cells[x[0]].b ? 'b' : ''); }).join('|');
    if (key === signsNow) return;
    signsNow = key;
    signsEl.textContent = '';
    list.forEach(function (x) {
      var li = signsEl.appendChild(document.createElement('li'));
      li.style.setProperty('--i', x[0] % N);
      li.style.setProperty('--j', Math.floor(x[0] / N));
      if (state.cells[x[0]].b) li.className = 'high';
      li.innerHTML = x[1] ? '<svg class="ni"><use href="#n-' + x[1] + '"/></svg>' : '!';
    });
  };
  // One goal in the bar over the map.
  var goalLine = function (r, tens) {
    var li = document.createElement('li'), bad = r[3] || [], broken = bad.length || (!r[0] && !!$('.walker.bad:not(.ghost)'));
    var add = function (cls, text) { var x = li.appendChild(document.createElement('span')); x.className = cls; x.textContent = text; return x; };
    li.className = (r[0] ? 'met' : r[3] && broken ? 'bad' : '') + (tens ? ' g-tens' : '');
    if (r[2]) { add('g-long', r[1]); add('g-short', r[2]); } else add('', r[1]);
    if (r[4]) {
      add('g-icons', '').innerHTML = r[4].map(function (need) { return '<svg class="ni" aria-hidden="true"><use href="#n-' + need + '"/></svg>'; }).join('');
      add('sr-only', ' ' + r[4].map(function (need) { return NEED[need].toLowerCase(); }).join(', '));
    }
    add('sr-only', r[0] ? ' (done)' : ' (not yet' + (bad.length ? ', look at ' + bad.slice(0, 3).map(function (x) { return 'square ' + (x[0] % N + 1) + ', ' + (Math.floor(x[0] / N) + 1); }).join('; ') : '') + ')');
    return li;
  };
  var doneCount = function () { return Object.keys(chalDone).filter(function (id) { return CHAL[id]; }).length; };
  var drawChallenge = function () {
    all('.chal').forEach(function (b) {
      var id = b.dataset.chal;
      b.setAttribute('aria-pressed', String(id === chal));
      b.classList.toggle('done', !!chalDone[id]);
    });
    $('.chal-n').textContent = doneCount();
    goalsEl.hidden = !chal;
    root.classList.toggle('has-goals', !!chal);
    if (!chal) { drawSigns([]); return; }
    var c = CHAL[chal], t = tally(), ul = $('.chal-goals'), pic = $('.chal-pic'), from = $('.chal[data-chal="' + chal + '"] img');
    var list = c.g.map(function (g) { return goal(g, t); }), won = list.every(function (r) { return r[0]; });
    $('.chal-title').textContent = c.t;
    if (pic && from && pic.getAttribute('src') !== from.getAttribute('src')) pic.src = from.getAttribute('src');
    drawSigns([].concat.apply([], list.map(function (r) { return r[3] || []; })));
    ul.textContent = '';
    if (won) ul.appendChild(goalLine([true, 'Challenge complete!', 'Complete!']));
    else list.forEach(function (r, k) { ul.appendChild(goalLine(r, c.g[k][0] === 'needs' && c.g[k][1] === needEls.length)); });
    goalsEl.classList.toggle('won', won);
    if (won && !opening && !chalDone[chal]) {
      chalDone[chal] = 1;
      store.set('atlas.challenges', chalDone);
      setDone('challenge');
      drawChallenge();
      setTimeout(function () { say('Challenge complete: ' + c.t + '! That makes ' + doneCount() + ' of ' + Object.keys(CHAL).length + '.'); }, 0);
    }
  };
  var setChallenge = function (id) {
    chal = id;
    store.set('atlas.challenge', chal);
    drawChallenge();
    if (!chal) return;
    // A challenge about one world opens its pieces, on its own ground while the city is still empty.
    var only = CHAL[chal].g.filter(function (g) { return g[0] === 'only'; })[0];
    if (only) {
      if (cityEmpty() && state.base !== only[1]) { setBase(only[1]); save(); }
      need = '';
      q.value = '';
      showWorld(only[1]);
    }
    say('Challenge: ' + CHAL[chal].d);
  };
  // From a link or a QR code a challenge starts with a new city, unless it is already under way. From the list it goes on with
  // the city on the map, unless that breaks its rule from the start.
  var startChallenge = function (id, linked) {
    var kept = !cityEmpty() && (linked ? chal !== id : state.cells.some(function (c) { return [c.g, c.b, c.p].some(function (code) { return against(code, id); }); }));
    var where = kept && newCity();
    setChallenge(id);
    if (where) say('Challenge: ' + CHAL[id].d + ' ' + where);
  };

  // ---------- Tools ----------
  var setSel = function (s) {
    if (sel && tileEls[sel.slot + sel.k]) tileEls[sel.slot + sel.k].classList.remove('sel');
    if (sel && cells[sel.k]) cells[sel.k].classList.remove('sel');
    sel = s;
    moving = false;
    city.classList.remove('moving');
    wake();
    if (!s) return;
    if (s.slot === 'g') cells[s.k].classList.add('sel');
    else if (tileEls[s.slot + s.k]) tileEls[s.slot + s.k].classList.add('sel');
  };
  var setTool = function (t) {
    setSel(null);
    tool = t;
    var p = pieces[t];
    pieceBtns.forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.code === t)); });
    all('.b-tool').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.tool === t)); });
    city.classList.toggle('placing', !!p);
    city.classList.toggle('placing-g', !!p && p.kind === 'g');
    city.classList.toggle('erasing', t === 'erase');
    drawHint();
    if (p && p.kind === 'g') drawPreview();
    if (p && /~road$/.test(t)) ['-end', '-bend', '-tee', '-cross', '-bridge'].forEach(function (s) { new Image().src = roadPic(p, s); });
    if (p && p.slot === 'p') turn = turn % p.dirs;
    drawGhost();
    if (!p) {
      say(t === 'erase' ? 'Eraser: tap anything on the map to remove it, or drag over it.' : 'Look: tap anything on the map to read about it, move it or remove it.');
      return;
    }
    var how = p.kind === 'g' ? 'Tap squares, or drag to paint.' : p.slot === 'p' ? 'Tap a square. Tap it again to turn it.' : 'Tap squares to build it.';
    card(p, (p.needs.length ? 'gives your city ' + needText(p) + '. ' : 'from ' + WORLD[p.world] + '. ') + how, ['done'], p.slot === 'b' ? 'Tap a square.' : how);
  };
  var showSel = function () {
    var p = at(sel);
    card(p, 'from ' + WORLD[p.world] + (p.needs.length ? '. Gives your city ' + needText(p) : '') + '.', canDo(p), '');
  };
  var movePiece = function (from, to) {
    arrive();
    if (from.k === to) { setSel(from); showSel(); return; }
    if (from.slot === 'p' && walking(to)) arrive(to);       // whoever passes there makes room
    var a = state.cells[from.k], b = state.cells[to], s = from.slot, p = pieces[a[s]], q = b[s] && pieces[b[s]], t = a.t;
    remember();
    a[s] = b[s];
    b[s] = p.code;
    if (s === 'p') { a.t = q ? align(state, from.k, q, b.t) : 0; b.t = align(state, to, p, t); }
    drawCell(from.k); drawCell(to, s); drawNeeds(); save();
    setSel({ k: to, slot: s });
    if (q) card(p, 'and ' + q.name + ' swapped places.', canDo(p), 'swapped places.'); else showSel();
  };
  var removeAt = function (k, slot) {
    var c = state.cells[k], p = pieces[c[slot]];
    remember();
    c[slot] = null;
    if (slot === 'p') c.t = 0;
    if (slot === 'g') traffic();
    setSel(null);
    drawCell(k); drawNeeds(); save();
    say(p.name + ' removed.');
  };
  var turnAt = function (k) {
    var c = state.cells[k], p = pieces[c.p];
    remember();
    do turn = c.t = (c.t + 1) % p.dirs; while (align(state, k, p, c.t) !== c.t);
    drawCell(k); save();
  };
  // One tap, click or Enter on a square; slot says which of its pieces the pointer is on, if any.
  var useCell = function (k, slot) {
    var c = state.cells[k], p = pieces[tool];
    arrive();
    if (p && p.slot === 'p' && walking(k)) arrive(k);
    if (moving && sel) { movePiece(sel, k); return; }
    if (p) {
      if (c[p.slot] === p.code) {
        if (p.slot === 'p') { turnAt(k); card(p, 'turned. Tap again to turn it more.', ['done']); }
        else card(p, 'is already there.', ['done']);
        return;
      }
      remember();
      c[p.slot] = p.code;
      if (p.slot === 'p') c.t = align(state, k, p, turn);
      if (p.slot === 'g') traffic();
      drawCell(k, p.slot); drawNeeds(); save();
      card(p, 'is in your city. ' + (p.slot !== 'p' ? 'Tap more squares.' : p.how === 'road' && groundOf(k) !== 'road' ? 'It drives once it is on a road.' : p.how === 'water' && groundOf(k) !== 'water' ? 'It sails once it is on water.' : 'Tap again to turn it.'), ['done']);
      return;
    }
    slot = slot || top(k);
    if (tool === 'erase') { if (slot) removeAt(k, slot); else say('Nothing to remove there.'); return; }
    if (!slot) { setSel(null); say('An empty square. Pick a piece to build here.'); return; }
    setSel({ k: k, slot: slot });
    showSel();
  };

  // ---------- Pointing: the topmost solid picture under the pointer, or the ground square ----------
  var alpha = {};
  var solid = function (img, x, y) {
    var m = alpha[img.src];
    if (!m) {
      if (!img.complete || !img.naturalWidth) return true;
      var w = 48, h = Math.max(1, Math.round(w * img.naturalHeight / img.naturalWidth));
      var cv = document.createElement('canvas');
      cv.width = w; cv.height = h;
      var cx = cv.getContext('2d', { willReadFrequently: true });
      cx.drawImage(img, 0, 0, w, h);
      try { m = alpha[img.src] = { w: w, h: h, a: cx.getImageData(0, 0, w, h).data }; } catch (e) { return true; }
    }
    var r = img.getBoundingClientRect(), fx = (x - r.left) / r.width;
    if (img.parentNode.classList.contains('flip')) fx = 1 - fx;
    var px = Math.floor(fx * m.w), py = Math.floor((y - r.top) / r.height * m.h);
    return px >= 0 && py >= 0 && px < m.w && py < m.h && m.a[(py * m.w + px) * 4 + 3] > 60;
  };
  var pick = function (x, y, groundOnly) {
    var els = document.elementsFromPoint(x, y);
    for (var i = 0; i < els.length; i++) {
      var el = els[i], li = el.parentNode;
      if (el.classList.contains('bt-img')) {
        // Someone on the way is in nobody's way: a new piece goes on the square behind them.
        if (!groundOnly && !(li.go && li.go.live && pieces[tool]) && solid(el, x, y)) return { k: Number(li.getAttribute('data-k')), slot: li.getAttribute('data-slot'), go: li.go };
        continue;
      }
      var cell = el.closest && el.closest('.bcell');
      if (cell) return { k: Number(cell.dataset.k), slot: null };
      if (el === city) break;
    }
    return null;
  };
  var paints = function () { var p = pieces[tool]; return !!p && p.kind === 'g'; };
  var lift = null;   // the piece being dragged, {k, slot}
  var drawGhost = function () {
    var from = lift || (moving && sel), p = from ? at(from) : pieces[tool], t = from ? state.cells[from.k].t : turn;
    if (hot === null || !p || p.kind === 'g') { if (ghost) ghost.hidden = true; return; }
    if (!ghost) {
      ghost = document.createElement('li');
      ghost.appendChild(document.createElement('img')).alt = '';
      tilesEl.appendChild(ghost);
    }
    ghost.hidden = false;
    dress(ghost, p, p.slot === 'p' ? align(state, hot, p, t) : 0, hot);
    ghost.classList.add('ghost');
  };
  // The ground under the pointer, as it would join the squares around it.
  var drawPreview = function () {
    if (!paints()) return;
    var v = hot === null ? { src: pieces[tool].src, turns: 0, round: 0 } : look(state, hot, tool);
    city.style.setProperty('--gprev', 'url(' + v.src + ')');
    city.style.setProperty('--gturn', v.turns * 90 + 'deg');
    city.style.setProperty('--ground', radii(v));
  };
  var setHot = function (k) {
    if (k === hot) return;
    if (hot !== null && cells[hot]) cells[hot].classList.remove('hot');
    hot = k;
    if (k !== null) cells[k].classList.add('hot');
    drawPreview();
    drawGhost();
  };
  var raf = 0, mx = 0, my = 0, press = null, drag = null, skipClick = false, skipPiece = false;
  city.addEventListener('pointermove', function (e) {
    if (e.pointerType !== 'mouse' || (press && press.on)) return;
    mx = e.clientX; my = e.clientY;
    if (!raf) raf = requestAnimationFrame(function () { raf = 0; var a = pick(mx, my, paints()); setHot(a ? (a.go && a.go.live ? a.go.at : a.k) : null); });
  });
  city.addEventListener('pointerleave', function () { if (!press && !drag) setHot(null); });

  // Dragging on the map: with a mouse, a piece moves to another square, the eraser rubs out, and a zoomed-in map slides;
  // ground (and, with a mouse, trees) paints one square after another.
  city.addEventListener('pointerdown', function (e) {
    skipClick = false;
    byKeys = false;
    if (!e.isPrimary || e.button !== 0) return;
    arrive();
    var p = pieces[tool], mouse = e.pointerType === 'mouse', a = pick(e.clientX, e.clientY, paints()), mode = '', on;
    // Someone you press stops at once, or a finger would miss them.
    held = (a && a.go) || null;
    heldTill = performance.now() + 800;
    if (p) mode = p.kind === 'g' || (p.kind === 't' && mouse) ? 'paint' : '';
    else if (tool === 'erase') mode = mouse ? 'rub' : '';
    else if (mouse && !moving) {
      // The square around a small piece, such as a car on its lane, lifts it too.
      if (a && !a.slot && !zoom && (on = top(a.k)) !== 'g') a.slot = on;
      mode = a && a.slot ? 'lift' : zoom ? 'slide' : '';
    }
    if (!mode || (!a && mode !== 'slide')) return;
    press = { id: e.pointerId, mode: mode, at: a, x: e.clientX, y: e.clientY, px: e.clientX, py: e.clientY, dx: 0, dy: 0, on: false, did: false, last: null, ground: null };
    if (mode === 'lift') {
      // A building is grabbed by its walls or its roof: follow the square it stands on, not the pointer itself.
      var r = cells[a.k].getBoundingClientRect();
      press.dx = e.clientX - (r.left + r.width / 2);
      press.dy = e.clientY - (r.top + r.height / 2);
    }
  });
  var stroke = function (a) {
    if (!a || a.k === press.last) return;
    press.last = a.k;
    var c = state.cells[a.k], p = pieces[tool], slot;
    if (press.mode === 'paint') {
      if (c[p.slot] === p.code) return;
      if (!press.did) { remember(); press.did = true; }
      c[p.slot] = p.code;
      drawCell(a.k, p.slot);
      return;
    }
    // The eraser takes one kind of thing per stroke: what stands on the ground, or the ground itself.
    slot = a.slot || top(a.k);
    if (!slot) return;
    if (press.ground === null) press.ground = slot === 'g';
    if (press.ground !== (slot === 'g')) return;
    if (!press.did) { remember(); press.did = true; }
    c[slot] = null;
    if (slot === 'p') c.t = 0;
    drawCell(a.k);
  };
  window.addEventListener('pointermove', function (e) {
    if (!press || e.pointerId !== press.id) return;
    if (!press.on) {
      if (Math.abs(e.clientX - press.x) + Math.abs(e.clientY - press.y) < 7) return;
      press.on = true;
      try { city.setPointerCapture(press.id); } catch (err) {}
      if (press.mode === 'lift') { setSel(null); lift = press.at; tileEls[lift.slot + lift.k].classList.add('lifted'); }
      if (press.mode === 'lift' || press.mode === 'slide') city.classList.add('dragging');
      else stroke(press.at);
    }
    var dx = e.clientX - press.px, dy = e.clientY - press.py, a = null;
    if (press.mode === 'slide') { view.scrollLeft -= dx; view.scrollTop -= dy; press.px = e.clientX; press.py = e.clientY; return; }
    // A quick stroke skips squares: look at every few pixels on the way.
    var steps = press.mode === 'lift' ? 1 : Math.max(1, Math.ceil((Math.abs(dx) + Math.abs(dy)) / 8));
    if (press.mode !== 'lift') arrive();
    for (var s = 1; s <= steps; s++) {
      a = pick(press.px + dx * s / steps - press.dx, press.py + dy * s / steps - press.dy, press.mode !== 'rub');
      if (press.mode !== 'lift') stroke(a);
    }
    press.px = e.clientX; press.py = e.clientY;
    setHot(a ? a.k : null);
  });
  var endPress = function (e, cancelled) {
    if (!press || (e && e.pointerId !== press.id)) return;
    var was = press, from = lift, to = hot;
    press = null;
    lift = null;
    if (!was.on) return;            // a plain tap: the click below does the work
    skipClick = true;
    setTimeout(function () { skipClick = false; }, 60);
    city.classList.remove('dragging');
    if (was.mode === 'lift') {
      if (tileEls[from.slot + from.k]) tileEls[from.slot + from.k].classList.remove('lifted');
      drawGhost();
      if (!cancelled && to !== null) movePiece(from, to);
      return;
    }
    if (was.did) { traffic(); drawNeeds(); save(); say(was.mode === 'paint' ? pieces[tool].name + ' painted.' : 'Rubbed out. Press Undo to bring it back.'); }
  };
  window.addEventListener('pointerup', function (e) { endPress(e, false); });
  window.addEventListener('pointercancel', function (e) { endPress(e, true); });

  // Dragging a piece from the list onto the map, with a mouse. (On a touch screen the list scrolls: tap, then tap.)
  root.addEventListener('dragstart', function (e) { e.preventDefault(); });
  $('.b-palette').addEventListener('pointerdown', function (e) {
    var b = e.target.closest('.piece');
    skipPiece = false;
    if (b && e.pointerType === 'mouse' && e.button === 0) drag = { p: pieces[b.dataset.code], x: e.clientX, y: e.clientY, pic: null };
  });
  window.addEventListener('pointermove', function (e) {
    if (!drag || e.pointerType !== 'mouse') return;
    if (!drag.pic) {
      if (Math.abs(e.clientX - drag.x) + Math.abs(e.clientY - drag.y) < 9) return;
      setTool(drag.p.code);
      drag.pic = document.createElement('div');
      drag.pic.className = 'drag-pic' + (drag.p.pic ? '' : ' bi-tex');
      drag.pic.style.backgroundImage = 'url(' + (drag.p.pic ? drag.p.pic.src : drag.p.src) + ')';
      root.appendChild(drag.pic);
    }
    var a = view.contains(document.elementFromPoint(e.clientX, e.clientY)) ? pick(e.clientX, e.clientY, true) : null;
    setHot(a ? a.k : null);
    drag.pic.style.left = e.clientX + 'px';
    drag.pic.style.top = e.clientY + 'px';
    drag.pic.style.opacity = a ? 0 : 1;
  });
  window.addEventListener('pointerup', function () {
    if (!drag) return;
    var d = drag, k = hot;
    drag = null;
    if (!d.pic) return;
    d.pic.remove();
    skipPiece = true;
    setTimeout(function () { skipPiece = false; }, 60);
    if (k === null) return;       // dropped outside the map: the piece stays picked
    arrive();
    if (state.cells[k][d.p.slot] !== d.p.code || (d.p.slot === 'p' && walking(k))) useCell(k);
    setTool('look');
    if (d.p.slot !== 'g') { setSel({ k: k, slot: d.p.slot }); showSel(); }
  });

  var focusCell = function (k) {
    byKeys = true;                // with the arrow keys everyone stands still
    arrive();
    cells.forEach(function (c, n) { c.tabIndex = n === k ? 0 : -1; });
    cells[k].focus({ preventScroll: true });
    setHot(k);
  };
  city.addEventListener('click', function (e) {
    if (skipClick) { skipClick = false; return; }
    arrive();
    var cell = e.target.closest('.bcell');
    var a = e.detail === 0 && cell ? { k: Number(cell.dataset.k), slot: null } : pick(e.clientX, e.clientY, paints());
    if (!a) return;
    cells.forEach(function (c, n) { c.tabIndex = n === a.k ? 0 : -1; });
    useCell(a.k, a.slot);
  });
  city.addEventListener('focusin', function (e) { var cell = e.target.closest('.bcell'); if (cell && cell.matches(':focus-visible')) { byKeys = true; setHot(Number(cell.dataset.k)); } });
  city.addEventListener('focusout', function (e) { byKeys = byKeys && city.contains(e.relatedTarget); setHot(null); wake(); });
  city.addEventListener('keydown', function (e) {
    var cell = e.target.closest('.bcell');
    if (!cell || e.ctrlKey || e.metaKey || e.altKey) return;
    var k = Number(cell.dataset.k), i = k % N, j = Math.floor(k / N);
    if (e.key === 'Delete' || e.key === 'Backspace') { e.preventDefault(); arrive(); if (top(k)) removeAt(k, top(k)); return; }
    var d = { ArrowRight: [1, 0], ArrowLeft: [-1, 0], ArrowDown: [0, 1], ArrowUp: [0, -1] }[e.key];
    if (!d) return;
    e.preventDefault();
    focusCell(Math.min(N - 1, Math.max(0, j + d[1])) * N + Math.min(N - 1, Math.max(0, i + d[0])));
  });
  document.addEventListener('keydown', function (e) {
    var typing = /^(INPUT|TEXTAREA|SELECT)$/.test((document.activeElement || {}).tagName || '');
    if (e.key === 'Escape') {
      if (root.classList.contains('opts-open')) { openMore(false); more.focus(); }
      else if (press && press.on) endPress(null, true);
      else if (moving) { moving = false; city.classList.remove('moving'); drawGhost(); showSel(); }
      else if (!typing && (tool !== 'look' || sel)) setTool('look');
      else if (full && !document.fullscreenElement && !typing) setFull(false);
      return;
    }
    if (typing || !(e.ctrlKey || e.metaKey) || e.altKey) return;
    var key = e.key.toLowerCase();
    if (key === 'z' && !e.shiftKey) { e.preventDefault(); actions.undo(); }
    else if (key === 'y' || (key === 'z' && e.shiftKey)) { e.preventDefault(); actions.redo(); }
  });

  // ---------- The list of pieces: one tab per world, or everything that matches a word or a need ----------
  var tabs = all('.pal-tab'), panels = all('.pal-panel'), q = $('#pal-q'), note = $('.pal-note'), palBox = $('.pal-panels');
  var world = 'modern', kind = '', need = '';
  // How well a piece fits the typed words: 0 its name has them, 1 a word in its name, world or need starts that way,
  // 2 the site's search index has them, 3 it has a longer word that starts that way, -1 not at all.
  var rank = function (p, words) {
    var whole = function (text) { return words.every(function (w) { return text.indexOf(' ' + w + ' ') > -1 || text.indexOf(' ' + w + 's ') > -1; }); };
    if (!words.length || whole(p.title)) return 0;
    if (words.every(function (w) { return p.words.indexOf(' ' + w) > -1; })) return 1;
    if (whole(p.more)) return 2;
    return words.every(function (w) { return w.length > 3 && p.more.indexOf(' ' + w) > -1; }) ? 3 : -1;
  };
  var drawList = function () {
    var words = norm(q.value).split(' ').filter(Boolean).map(function (w) { return w.length > 3 ? w.replace(/s$/, '') : w; });
    var finding = !!(words.length || need), n = 0;
    root.classList.toggle('finding', finding);
    panels.forEach(function (panel) {
      var here = 0, best = 4;
      Array.prototype.forEach.call(panel.querySelectorAll('li'), function (li) {
        var p = pieces[li.firstChild.dataset.code], k = p.kind === 't' ? 'g' : p.kind, r = rank(p, words);
        li.hidden = r < 0 || (!!kind && k !== kind) || (!!need && p.needs.indexOf(need) < 0);
        li.style.order = r > 0 ? r : '';      // else the style sheet's order (a tree and a building first on a small phone)
        if (!li.hidden) { here++; best = Math.min(best, r); }
      });
      panel.hidden = finding ? !here : panel.dataset.world !== world;
      panel.style.order = best;
      if (!panel.hidden) n += here;
    });
    $('.pal-none').hidden = n > 0;
    note.hidden = !need;
    if (need) note.firstChild.textContent = NEED[need] + ': ' + n + ' pieces from every world.';
    all('.pal-kinds .chip').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.kind === kind)); });
    needEls.forEach(function (li) { li.querySelector('.need-btn').setAttribute('aria-pressed', String(li.dataset.need === need)); });
    palBox.scrollTop = palBox.scrollLeft = 0;
  };
  var showWorld = function (w, focus) {
    world = w;
    tabs.forEach(function (t) {
      var on = t.id === 'pal-tab-' + w;
      t.setAttribute('aria-selected', String(on));
      t.tabIndex = on ? 0 : -1;
      if (on && focus) t.focus();
      if (on) t.parentNode.scrollLeft = t.offsetLeft - t.parentNode.clientWidth / 2 + t.offsetWidth / 2;
    });
    drawList();
  };
  tabs.forEach(function (t, n) {
    t.addEventListener('click', function () { need = ''; q.value = ''; showWorld(t.id.slice(8)); });
    t.addEventListener('keydown', function (e) {
      var d = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key];
      if (d) { e.preventDefault(); showWorld(tabs[(n + d + tabs.length) % tabs.length].id.slice(8), true); }
    });
  });
  // Typed words also look through the site's search index (what a place is about: "bread" finds the bakery).
  var indexed = false;
  var readIndex = function () {
    if (indexed) return;
    indexed = true;
    fetch('/data/search.json').then(function (r) { return r.json(); }).then(function (data) {
      var by = {};
      data.items.forEach(function (it) { by[it.u] = it; });
      Object.keys(pieces).forEach(function (c) { var it = by[pieces[c].url]; if (it) pieces[c].more += norm(it.n + ' ' + it.k + ' ' + it.d) + ' '; });
      if (q.value) drawList();
    }).catch(function () { indexed = false; });
  };
  q.addEventListener('focus', readIndex);
  q.addEventListener('input', function () { need = ''; readIndex(); drawList(); });
  q.addEventListener('keydown', function (e) { if (e.key === 'Enter') q.blur(); });
  note.querySelector('button').addEventListener('click', function () { need = ''; drawList(); });

  // ---------- Actions ----------
  // A random city from the world of the chosen ground: a street with a branch and a bridge over a river, one building for
  // each need, then more, with trees, and a few people and vehicles where nothing in front hides them. It is only a start:
  // four needs are left out for the player to find. A city built by hand stays in My cities; a second random city takes the
  // place of the first.
  var randomCity = function () {
    var w = state.base, L = CODE[w], total = N * N, used = {};
    var mine = Object.keys(pieces).map(function (c) { return pieces[c]; }).filter(function (p) { return p.world === w; });
    var some = function (k) { return shuffle(mine.filter(function (p) { return p.kind === k; })); };
    // A big city keeps its homes: they fill the squares that are left when every other building stands.
    var left = shuffle(['food', 'health', 'learn', 'lead', 'work', 'safety'].concat(N > 6 ? [] : 'homes')).slice(0, 4), again = state.auto || cityEmpty();
    var buildings = some('b').filter(function (p) { return !p.needs.some(function (x) { return left.indexOf(x) > -1; }); }), tree = some('t')[0];
    remember();
    if (!again) { state = fresh(w, N, state.roads); state.id = newId(); setName(''); }
    state.auto = 1;
    state.cells = blank(N);
    // The street runs along the front, where buildings don't hide it, and the river before it. a: the row, from the back; b: along it.
    var flip = Math.random() < .5, sq = function (a, b) { return flip ? a * N + b : b * N + a; };
    var branch = 1 + Math.floor(Math.random() * (N - 2)), street = [], back = [], river = [], x;
    for (x = 0; x < N; x++) {
      street.push(sq(N - 2, x));
      if (N > 8 && x !== branch) back.push(sq(4, x));
      if (x > (N > 6 ? 0 : 1) && x !== N - 2) (x > N - 2 ? street : back).push(sq(x, branch));
      if (x !== branch && Math.abs(x - branch) < 3) river.push(sq(N - 1, x));
    }
    street.concat(back).forEach(function (n) { state.cells[n].g = L + '~road'; });
    river.forEach(function (n) { state.cells[n].g = L + '~water'; });
    var free = shuffle(state.cells.map(function (c, n) { return n; }).filter(function (n) { return !state.cells[n].g; })), room = free.length;
    var put = function (p) { used[p.code] = 1; state.cells[free.pop()].b = p.code; };
    needEls.forEach(function (li) {
      var id = li.dataset.need;
      if (buildings.some(function (p) { return used[p.code] && p.needs.indexOf(id) > -1; })) return;
      var p = buildings.filter(function (x) { return !used[x.code] && x.needs.indexOf(id) > -1; })[0];
      if (p) put(p);
    });
    buildings.forEach(function (p) { if (!used[p.code] && free.length > room * .32) put(p); });
    var homes = buildings.filter(function (p) { return p.needs.indexOf('homes') > -1; });
    while (homes.length && free.length > room * .4) put(homes[Math.floor(Math.random() * homes.length)]);
    while (free.length > room * .14) state.cells[free.pop()].b = tree.code;
    free.slice(0, N / 2).forEach(function (n) { state.cells[n].g = L + '~plaza'; });
    var open = shuffle(state.cells.map(function (c, n) { return n; }).filter(function (n) {
      var ahead = n + N + 1, hidden = n % N < N - 1 && ahead < total && state.cells[ahead].b;
      return !hidden && street.concat(back, river).indexOf(n) < 0;
    }));
    // Vehicles drive on the street (a boat goes on the river), people stand on squares and sidewalks.
    shuffle(street);
    some('v').slice(0, N > 6 ? N - 4 : 3).concat(some('p').slice(0, N > 6 ? 8 : 5)).forEach(function (p, n) {
      var from = /boat/.test(p.code) ? river : p.kind === 'v' || n % 3 === 0 ? street : open, k = from.pop();
      if (k === undefined) return;
      state.cells[k].p = p.code;
      state.cells[k].t = align(state, k, p, Math.floor(Math.random() * p.dirs));
    });
    if (tool !== 'look') setTool('look');
    drawAll(); save();
    showWorld(w);
    say('A random city in ' + WORLD[w] + '. ' + (needEls.length - metCount) + ' needs are still missing: can you find them?');
  };
  var resize = function (n) {
    if (n === state.n) return;
    remember();
    var old = state.cells, m = state.n, cs = blank(n), lost = 0;
    old.forEach(function (c, k) {
      if (isEmpty(c)) return;
      var i = k % m, j = Math.floor(k / m);
      if (i < n && j < n) cs[j * n + i] = c; else lost++;
    });
    state.n = n;
    state.cells = cs;
    drawAll(); traffic(); save(); checkSharp();
    say('Your city has ' + n * n + ' squares now.' + (lost ? ' Some pieces did not fit: press Undo to bring them back.' : ''));
  };
  var loadImg = function (src) {
    return new Promise(function (ok) {
      var im = new Image();
      im.onload = function () { ok(im); };
      im.onerror = function () { ok(null); };
      im.src = src;
    });
  };
  // Draws a city on a canvas W pixels wide, with the same geometry as the CSS map. sharp: with the bigger pictures; dark: at
  // night, with everything as builder.css has it.
  var paint = function (st, W, sharp, dark) {
    // Units are the map's (1 = 1% of its width), with a margin on each side; the empty sky is cut off below.
    var N = st.n, M = 3, k = W / (100 + 2 * M), PAD = 8, H = Math.round((66 + PAD) * k), roads = st.roads;
    var base = bases[st.base], srcOf = function (p, t) { var s = picOf(p, t); return sharp ? big(s) : s; };
    var srcs = roads ? [base.tex, base.road] : [base.tex];
    var want = function (s) { if (srcs.indexOf(s) < 0) srcs.push(s); };
    var ground = st.cells.map(function (c, n) { return look(st, n, c.g); });
    ground.forEach(function (v) { [v.src].concat(v.under ? pieces[v.under].src : '', v.wet.map(function (g) { return pieces[g].src; })).forEach(function (s) { if (s) want(s); }); });
    st.cells.forEach(function (c) {
      if (c.b) want(srcOf(pieces[c.b], 0));
      if (c.p) want(srcOf(pieces[c.p], c.t));
      if (dark) [c.b && pieces[c.b].lights, c.p && lightsOf(pieces[c.p], c.t)].forEach(function (s) { if (s) want(s); });
    });
    // The colors of this world's road and curb, as the style sheet has them.
    var probe = document.createElement('div');
    probe.hidden = true;
    probe.className = 'builder-city world-' + st.base;
    root.appendChild(probe);
    var cs = getComputedStyle(probe), road = cs.getPropertyValue('--road').trim() || '#6b6e73', curb = cs.getPropertyValue('--curb').trim() || '#d9d6cf';
    probe.remove();
    return Promise.all(srcs.map(loadImg)).then(function (imgs) {
      var im = {};
      srcs.forEach(function (s, n) { im[s] = imgs[n]; });
      var cv = document.createElement('canvas');
      cv.width = W; cv.height = H;
      var ctx = cv.getContext('2d');
      var sky = ctx.createLinearGradient(0, 0, 0, H);
      sky.addColorStop(0, dark ? '#0b1233' : '#e8eff7'); sky.addColorStop(1, dark ? '#2b3a6e' : '#f7f5f0');
      ctx.fillStyle = sky; ctx.fillRect(0, 0, W, H);
      if (dark) for (var star = 0; star < 90; star++) {
        ctx.fillStyle = 'rgba(255,255,255,' + (.25 + star * 7 % 10 / 14) + ')';
        ctx.beginPath(); ctx.arc((star * 61.8034 % 100) / 100 * W, (star * 37.7 % 100) / 100 * H * .62, (.09 + star * 3 % 7 / 70) * k, 0, 7); ctx.fill();
      }
      var L = 70.71 * k, cell = L / N, rw = roads ? cell * 0.32 : 0;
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
      // Ground, in the map's tilted plane: a square turned 45 degrees and squashed to half height.
      ctx.save();
      ctx.translate((M + 50) * k, (PAD + Y0 + 25) * k);
      ctx.scale(1, 0.5);
      ctx.rotate(Math.PI / 4);
      ctx.translate(-L / 2, -L / 2);
      ctx.shadowColor = 'rgba(0,0,0,.25)'; ctx.shadowBlur = 3 * k; ctx.shadowOffsetY = 1.5 * k;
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
      if (dark) moon(ctx, W - 11 * k, cut + 7 * k, 2.7 * k);
      var out = document.createElement('canvas');
      out.width = W; out.height = H - cut;
      out.getContext('2d').drawImage(cv, 0, -cut);
      return out;
    });
  };
  // Saves the city on the map as a PNG file.
  var picture = function () {
    arrive();
    say('Making your picture\u2026');
    paint(state, 1600, true, night).then(function (out) {
      var o = out.getContext('2d'), W = out.width, k = W / 106;
      o.fillStyle = night ? '#fff' : '#17202b';
      o.font = 'bold ' + Math.round(2.6 * k) + 'px Georgia, serif';
      o.fillText(name || 'My city', 2.2 * k, out.height - 2.2 * k);
      o.fillStyle = night ? '#cfd8f0' : '#536072';
      o.font = Math.round(1.3 * k) + 'px Georgia, serif';
      o.textAlign = 'right';
      o.fillText('Made with The Atlas of Cities', W - 2.2 * k, out.height - 3.8 * k);
      o.fillText('atlasofcities.org', W - 2.2 * k, out.height - 2.1 * k);
      out.toBlob(function (blob) {
        if (!blob) { say('Sorry, the picture could not be made.'); return; }
        var a = document.createElement('a'), file = (norm(name).replace(/ /g, '-') || 'my-city') + '.png';
        a.href = URL.createObjectURL(blob);
        a.download = file;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(function () { URL.revokeObjectURL(a.href); }, 5000);
        say('Saved as ' + file + ' in your downloads.');
      }, 'image/png');
    });
  };
  var copyLink = function () {
    arrive();
    var link = location.origin + location.pathname + '#city=' + encode(state, name);
    var fallback = function () { window.prompt('Copy this link to share your city:', link); };
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(link).then(function () { say('Link copied. Anyone who opens it sees your city.'); }, fallback);
    } else fallback();
  };
  // A step is the city as it was. Undo of New city or Random city goes back to the city before, with its name, and takes
  // the new one off the list (Redo puts it back).
  var step = function (from, to, text) {
    if (!from.length) return;
    var s = JSON.parse(from.pop()), was = s.n === state.n ? folk.map(function (w) { return [w.code, off(w)]; }) : [];
    arrive();
    to.push(snap());
    if (s.id !== state.id) {
      setName(s.name);
      if (from === past) store.set(LIST, cities().filter(function (x) { return x.id !== state.id; }));
    }
    state = s;
    drawAll(); glide(was); save(); checkSharp();
    say(text);
  };

  // Full screen: the builder fills the window, and the whole screen where the browser allows it.
  var full = false, fullBtn = $('[data-act="full"]');
  var setFull = function (on) {
    if (on === full) return;
    full = on;
    root.classList.toggle('b-full', on);
    document.documentElement.classList.toggle('b-locked', on);
    Array.prototype.forEach.call(document.querySelectorAll('.site-header, .site-footer, .skip, main > :not(.builder)'), function (el) { el.inert = on; });
    fullBtn.setAttribute('aria-label', on ? 'Leave full screen' : 'Full screen');
    fullBtn.title = on ? 'Leave full screen' : 'Full screen';
    fullBtn.classList.toggle('on', on);
    var d = document.documentElement;
    if (on && d.requestFullscreen) d.requestFullscreen().catch(function () {});
    else if (!on && document.fullscreenElement) document.exitFullscreen();
    if (!on) root.scrollIntoView({ block: 'start' });
    checkSharp();
  };
  // On a small screen the first tap in the builder slides it into place: from there on everything is in view at once.
  var narrow = matchMedia('(max-width: 1000px)');
  var settle = function () {
    if (full || !narrow.matches) return;
    var box = function (s) { return $(s).getBoundingClientRect(); };
    var top = box('.b-view').top, pal = box('.b-palette'), under = pal.left < box('.b-view').left + 20;   // under: the pieces lie under the map, not beside it
    if (top < 0 || box('.b-info').bottom > innerHeight || (under && box('.b-needs').bottom > pal.top + 1)) root.scrollIntoView({ block: 'start', behavior: calm.matches ? 'auto' : 'smooth' });
  };
  document.addEventListener('fullscreenchange', function () { if (full && !document.fullscreenElement) setFull(false); });

  // Zoom: small squares on a phone get easier to tap.
  var LEVELS = [1, 1.5, 2, 3], zoom = 0, zoomBtns = all('[data-zoom]');
  var setZoom = function (n) {
    var cx = (view.scrollLeft + view.clientWidth / 2) / view.scrollWidth, cy = (view.scrollTop + view.clientHeight / 2) / view.scrollHeight;
    if (!zoom) { cx = .5; cy = .56; }
    zoom = Math.max(0, Math.min(LEVELS.length - 1, n));
    city.style.setProperty('--zoom', LEVELS[zoom]);
    view.classList.toggle('zoomed', zoom > 0);
    view.scrollLeft = cx * view.scrollWidth - view.clientWidth / 2;
    view.scrollTop = cy * view.scrollHeight - view.clientHeight / 2;
    zoomBtns[0].disabled = !zoom;
    zoomBtns[1].disabled = zoom === LEVELS.length - 1;
    checkSharp();
  };

  // My cities: a picture of each one, to open or delete. A deleted city can come back until the list closes.
  var openCity = function (x) {
    var d = read(x.code);
    state = d.state;
    state.id = x.id;
    state.auto = x.auto;
    setName(d.name);
    past = [];
    next = [];
    opening = true;
    drawAll(); save();
    opening = false;
    showWorld(state.base);
    checkSharp();
    say((name || 'Your city') + ' is on the map. Keep building!');
  };
  var newCity = function () {
    if (cityEmpty()) { say('This city is still empty. Pick a piece, then tap a square.'); return; }
    // Someone else's city is in My cities only once it has been changed.
    var where = cities().some(function (x) { return x.id === state.id; }) ? 'Your last city is in My cities.' : 'Undo brings the last city back.';
    remember();
    state = fresh(state.base, state.n, state.roads);
    setName('');
    drawAll(); save();
    say('A new city. ' + where);
    return where;
  };
  var mineTpl = $('.mine-tpl');
  var drawMine = function () {
    all('.mine').forEach(function (li) { li.remove(); });
    var todo = Promise.resolve();
    cities().forEach(function (x) {
      var d = read(x.code), li = mineTpl.content.firstElementChild.cloneNode(true), called = d.name || 'My city', del = li.querySelector('.mine-del'), at = null;
      var open = li.querySelector('.mine-open'), n = Object.keys(meets(d.state)).length;
      li.classList.toggle('now', x.id === state.id);
      li.querySelector('strong').textContent = called;
      li.querySelector('small').textContent = n + ' of ' + needEls.length + ' needs met';
      del.setAttribute('aria-label', 'Delete ' + called);
      open.addEventListener('click', function () { mineDlg.close(); openCity(x); });
      del.addEventListener('click', function () {
        var list = cities();
        if (at === null) {
          at = list.map(function (y) { return y.id; }).indexOf(x.id);
          store.set(LIST, list.filter(function (y) { return y.id !== x.id; }));
          if (x.id === state.id) { state = fresh(state.base, state.n, state.roads); setName(''); past = []; next = []; drawAll(); save(); say('Pick a piece, then tap a square on the map.'); }
        } else {
          list.splice(Math.max(0, at), 0, x);
          store.set(LIST, list);
          at = null;
        }
        open.disabled = at !== null;
        li.classList.toggle('gone', at !== null);
        li.classList.remove('now');
        del.textContent = at !== null ? 'Bring back' : 'Delete';
        del.setAttribute('aria-label', del.textContent + ' ' + called);
        drawCount(cities().length);
      });
      $('.mine-list').appendChild(li);
      // One after another, so a long list stays quick to open.
      todo = todo.then(function () { return paint(d.state, 400, false); }).then(function (cv) { cv.className = 'mine-pic'; li.querySelector('.mine-pic').replaceWith(cv); });
    });
  };

  var calm = matchMedia('(prefers-reduced-motion: reduce)');
  var actions = {
    undo: function () { step(past, next, 'Undone.'); },
    redo: function () { step(next, past, 'Done again.'); },
    fresh: function () { if (mineDlg.open) mineDlg.close(); newCity(); },
    mine: function () { drawMine(); mineDlg.showModal(); },
    closemine: function () { mineDlg.close(); },
    random: randomCity,
    roads: function () {
      remember();
      state.roads = !state.roads;
      store.set('atlas.roads', state.roads);
      drawRoads(); drawGround(); drawChallenge(); save();
      say(state.roads ? 'A street around every square. Press Street grid again to hide them.' : 'Street grid off. More room to build.');
    },
    challenges: function () {
      $('.b-chal').scrollIntoView({ block: 'start', behavior: calm.matches ? 'auto' : 'smooth' });
      ($('.chal:not(.done)') || $('.chal')).focus({ preventScroll: true });
    },
    full: function () { setFull(!full); },
    picture: picture,
    link: copyLink,
    print: function () { window.print(); },
    night: function () {
      var go = function () { drawNight(true); }, light = state.base === 'heaven', fade;
      late = !late;
      store.set('atlas.night', late);
      // The day fades into the night. Then the windows light up, one after another.
      if (fading || calm.matches || light || !document.startViewTransition) { if (fading) fading.skipTransition(); go(); }
      else {
        document.documentElement.classList.add('dusk');
        fade = fading = document.startViewTransition(go);
        fade.ready.catch(function () {});
        fade.finished.then(function () { fading = null; document.documentElement.classList.remove('dusk'); });
      }
      if (late && light) card(null, '“There will be no more night in the city, and they will have no need for the light of a lamp or of the sun. For the Lord God will shine on them, and they will reign forever and ever.” (Revelation 22:5)', undefined, '“There will be no more night in the city …” (Revelation 22:5)');
      else say(late ? 'Night falls. The windows light up, and the cars turn on their headlights.' : 'Good morning! The sun is up again.');
    },
    life: function () {
      alive = !alive;
      store.set('atlas.life', alive);
      drawLife(); wake();
      say(alive ? 'Everyone is on the move again.' : 'Everyone stands still.');
    }
  };
  var more = $('.b-more');
  var openMore = function (on) { root.classList.toggle('opts-open', on); more.setAttribute('aria-expanded', String(on)); };
  // The options under More lie over the map: they close once one is chosen, or with a tap beside them (on the map, that
  // tap does nothing else).
  document.addEventListener('click', function (e) {
    if (root.classList.contains('opts-open') && e.target.closest && e.target.closest('.b-view')) { openMore(false); e.stopPropagation(); }
  }, true);
  document.addEventListener('click', function (e) {
    var hit = function (s) { return e.target.closest && e.target.closest(s); };
    if (root.classList.contains('opts-open') && !hit('.b-more') && (hit('.b-opts .ctrl, .sw') || !hit('.b-opts'))) openMore(false);
    if (hit('.piece, .builder-city, .b-tool, .b-hint .btn, .b-opts .ctrl:not([data-act="challenges"]), .sw')) settle();
  });
  mineDlg.addEventListener('click', function (e) { if (e.target === mineDlg) mineDlg.close(); });   // a tap beside it
  root.addEventListener('click', function (e) {
    var hit = function (s) { return e.target.closest(s); }, b;
    if ((b = hit('.piece'))) { if (!skipPiece) setTool(tool === b.dataset.code ? 'look' : b.dataset.code); return; }
    if ((b = hit('.b-tool'))) { setTool(b.dataset.tool); return; }
    if ((b = hit('[data-base]'))) {
      if (b.dataset.base !== state.base) { remember(); setBase(b.dataset.base); save(); }
      need = '';
      q.value = '';
      showWorld(b.dataset.base);
      return;
    }
    if ((b = hit('[data-size]'))) { resize(Number(b.dataset.size)); return; }
    if ((b = hit('[data-zoom]'))) { setZoom(zoom + Number(b.dataset.zoom)); return; }
    if ((b = hit('[data-sel]'))) {
      var s = b.dataset.sel, k = sel && sel.k;
      if (s === 'done' || !sel) { setTool('look'); return; }
      if (s === 'turn') { turnAt(k); showSel(); return; }
      if (s === 'remove') removeAt(k, sel.slot);
      else { moving = true; city.classList.add('moving'); card(at(sel), 'is ready to move. Tap its new square.', ['done'], 'Tap its new square.'); }
      cells[k].focus({ preventScroll: true });
      return;
    }
    if ((b = hit('.need-btn'))) {
      var id = b.closest('.need').dataset.need;
      need = need === id ? '' : id;
      q.value = '';
      kind = '';
      drawList();
      if (need) $('.b-palette').scrollIntoView({ block: 'nearest', behavior: calm.matches ? 'auto' : 'smooth' });
      return;
    }
    if ((b = hit('.pal-kinds .chip'))) { kind = b.dataset.kind; drawList(); return; }
    if ((b = hit('.chal'))) {
      if (chal === b.dataset.chal) setChallenge(null); else startChallenge(b.dataset.chal);
      if (chal) root.scrollIntoView({ block: 'start', behavior: calm.matches ? 'auto' : 'smooth' });
      return;
    }
    if (hit('.chal-what')) { say('Challenge: ' + CHAL[chal].d); return; }
    if (hit('.chal-stop')) { setChallenge(null); say('Challenge stopped. Your city stays as it is.'); return; }
    if (hit('.b-more')) { openMore(!root.classList.contains('opts-open')); return; }
    if ((b = hit('[data-act]')) && actions[b.dataset.act]) actions[b.dataset.act]();
  });
  nameEl.addEventListener('input', function () { name = cleanName(nameEl.value); state.auto = 0; save(); });
  nameEl.addEventListener('change', function () { nameEl.value = name; });
  nameEl.addEventListener('keydown', function (e) { if (e.key === 'Enter') nameEl.blur(); });
  window.addEventListener('resize', checkSharp);

  // ---------- Night: a dark sky, lit windows, street lights and headlights ----------
  // late: the button is on; night: it is dark on the map. With the Heavenly City as the ground it never is (Revelation 22:5).
  var stage = $('.b-stage'), nightBtn = $('[data-act="night"]'), late = store.get('atlas.night', false) === true, night = false, darkEl = null, fading = null;
  var LAMP = { modern: '255,206,130', green: '255,206,120', future: '140,225,255', heaven: '255,240,205' };      // the color of the lights; the other worlds have torches and lanterns
  var lightsOf = function (p, t) { return t > 1 ? p.lights2 : p.lights; };
  // How much of the headlight beams fits on the map in front of a vehicle that faces way t at (x, y).
  var reach = function (st, t, x, y) { return Math.max(.06, Math.min(1, ([st.n - x, st.n - y, x + 1, y + 1][t] - .78 + (st.roads ? .16 : 0)) / .92)).toFixed(2); };
  var aim = function (li, len) { if (li.len !== len) li.style.setProperty('--len', li.len = len); };
  // The lights of a piece: a second picture over its own (tools/make-night.py). falling: they go on one after another.
  var light = function (li, p, t, falling) {
    var src = night && li !== ghost && lightsOf(p, t), g = li.glow;
    li.classList.toggle('shines', p.world === 'heaven');
    li.classList.toggle('beams', !!p.beams);
    li.classList.toggle('cool', p.world === 'future');
    li.classList.toggle('away', t > 1);
    if (p.beams) aim(li, reach(state, t, li.at[0], li.at[1]));
    if (!src) { if (g) { g.remove(); li.glow = null; } return; }
    if (!g) {
      g = li.glow = document.createElement('img');
      g.alt = '';
      g.className = 'bt-glow';
      g.draggable = false;
      g.style.setProperty('--late', falling ? (.5 + Math.random() * 1.4).toFixed(2) + 's' : '0s');
      g.onload = function () { g.classList.add('on'); };
      li.firstChild.after(g);
      if (p.lights2) new Image().src = lightsOf(p, t > 1 ? 0 : 2);      // the other side is ready for a turn
    }
    if (g.getAttribute('src') !== src) g.src = src;
  };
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
  // While the day fades, the map is only a picture that nobody can press. So a press ends the fade, and a click that fell
  // through it goes to the button that lies there. (When a finger lifts, the browser looks again by itself.)
  var missed = null;
  document.addEventListener('pointerdown', function () { missed = fading; if (fading) fading.skipTransition(); }, true);
  document.addEventListener('click', function (e) {
    var fade = missed, stage = nightBtn.parentNode;
    missed = null;
    if (fade && e.target.contains(stage)) fade.finished.then(function () {
      var b = document.elementFromPoint(e.clientX, e.clientY);
      b = b && b.closest('button:not(.bcell)');
      if (b && stage.contains(b)) b.click();
    });
  }, true);
  var drawDark = function () {
    if (!night) { if (darkEl) darkEl.remove(); return; }
    darkEl = darkness(state, 512, darkEl);
    darkEl.className = 'b-dark';
    darkEl.style.setProperty('--edge', (edge(state) * 100).toFixed(3) + '%');
    if (!darkEl.parentNode) city.querySelector('.city-ground').appendChild(darkEl);
  };
  var drawNight = function (falling) {
    night = late && state.base !== 'heaven';
    stage.classList.toggle('night', night);
    nightBtn.setAttribute('aria-pressed', String(late));
    nightBtn.title = late ? 'Back to day' : 'Your city at night';
    Object.keys(tileEls).forEach(function (id) {
      var li = tileEls[id], c = state.cells[id.slice(1)], p = c && pieces[c[id[0]]];
      if (p) light(li, p, li.t, falling);
    });
    drawDark();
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

  // ---------- Life: people walk, and vehicles drive on the roads ----------
  // The city keeps one square for everyone (state.cells); on the map they only look as if they were on their way from it.
  // arrive() gives them the square they have reached. It runs before every change, and before a picture or a link is made.
  // Everyone's own journey is in li.go. at: the square they are on; t: the way they face; x, y: where their feet are, in
  // squares; live: on the way. People: next, the square they walk to; cross, the road they walk over. Vehicles: from and to,
  // the ways they come and go; u, how far they are over their square (0 to 1); pace, their part of full speed.
  var WAYS = [[1, 0], [0, 1], [-1, 0], [0, -1]];                      // the ways to go, as t: right, down, left, up in the map's plane
  var GAP = .68, STOP = .62;                                          // between two vehicles, and where one stops before a crossing
  var LONG = { 1: .62, 2: 1.3, 3: .95 };                              // the way around a corner to the right, back, and to the left, in squares
  var lifeBtn = $('[data-act="life"]'), kept = store.get('atlas.life', null), alive = kept === null ? !calm.matches : !!kept;
  var stirred = false, shown = true, beating = 0, resting = 0, then = 0, gap = 0, folk = [], held = null, heldTill = 0, byKeys = false;
  var beside = function (k, d) { var i = k % N + WAYS[d][0], j = Math.floor(k / N) + WAYS[d][1]; return i < 0 || j < 0 || i >= N || j >= N ? -1 : j * N + i; };
  var groundOf = function (k) { return (state.cells[k].g || '').slice(2); };
  var around = function (w, k) { return [0, 1, 2, 3].filter(function (d) { var n = beside(k, d); return n > -1 && open(w.p, n); }); };
  // Cars need a road and boats need water; a drone flies over everything; people, animals and carts go wherever it is open.
  var open = function (p, k) {
    var g = groundOf(k);
    return p.how === 'air' || (!state.cells[k].b && (p.how === 'road' ? g === 'road' : p.how === 'water' ? g === 'water' : g !== 'water'));
  };
  // Someone can move if there is a square to go to; a vehicle has to stand on the right ground for it, too.
  var can = function (w) { return (w.p.kind === 'p' || open(w.p, w.k)) && around(w, w.k).length > 0; };
  var walking = function (k) { var li = tileEls['p' + k]; return !!(li && li.go && li.go.live); };
  // The road square that someone on foot crosses from square k that way (their path runs along the front sidewalks).
  var crossing = function (k, d) { var x = d < 2 ? beside(k, d) : k; return groundOf(x) === 'road' && look(state, x, state.cells[x].g).open & (d % 2 ? 2 : 4) ? x : -1; };
  var busy = function (x) { return folk.some(function (o) { return o.live && o.p.kind === 'v' && o.p.how !== 'air' && (o.at === x || (o.u > .3 && o.pace > 0 && beside(o.at, o.to) === x)); }); };
  // Where to go next from square k when coming that way: mostly straight on, back only from a dead end.
  var choose = function (w, k, t) {
    var foot = w.p.kind === 'p', road = groundOf(k) === 'road', sum = 0, r;
    var ways = around(w, k).map(function (d) {
      var n = beside(k, d), g = groundOf(n), x = foot ? crossing(k, d) : -1, f = d === t ? 3 : 1;
      if (d === (t + 2) % 4) f = foot ? .08 : .0001;
      if (g === 'road' || g === 'plaza') f *= foot ? 2.5 : 6;
      if (!foot && road && g !== 'road' && w.p.how === 'land') f = 1e-7;      // a cart stays on the road
      if (foot && folk.some(function (o) { return o !== w && o.p.kind === 'p' && (o.at === n || o.next === n); })) f *= .3;
      if (x > -1 && busy(x)) f = 0;                                            // look both ways first
      sum += f;
      return [d, f];
    });
    r = Math.random() * sum;
    for (var i = 0; i < ways.length; i++) if (ways[i][1] && (r -= ways[i][1]) <= 0) return ways[i][0];
    return -1;
  };
  // How far vehicle w can go on its square, with n as the next one (1 or more: on to n). It keeps behind the one ahead, lets
  // people cross, and waits while someone else turns on a crossing.
  var limit = function (w, n) {
    var far = 9;
    folk.forEach(function (o) {
      var from = o.live ? o.from : o.li.t, to = o.live ? o.to : from, u = o.live ? o.u : .5;
      if (o === w || o.p.how === 'air') return;
      if (o.p.kind === 'p') { if (o.live && o.cross === n && n > -1) far = Math.min(far, STOP); return; }
      if (o.at === w.at) { if (from === w.from && u > w.u) far = Math.min(far, u - GAP); }
      else if (o.at === n) {
        if (from === w.to) far = Math.min(far, 1 + u - GAP);
        else if (from !== (w.to + 2) % 4 || (to - from + 4) % 4 > 1) far = Math.min(far, STOP);
      }
    });
    return far;
  };
  // Where a vehicle is on its way over a square: straight on, around a corner, or around and back in the other lane.
  var along = function (w) {
    var i = w.at % N + .1, j = Math.floor(w.at / N) + .1, a = WAYS[w.from], b = WAYS[w.to], p = LANE[w.from], q = LANE[w.to], u = w.u, v = 1 - u;
    var ax = i - a[0] / 2 + p[0], ay = j - a[1] / 2 + p[1], bx = i + b[0] / 2 + q[0], by = j + b[1] / 2 + q[1], cx = i + p[0] + q[0], cy = j + p[1] + q[1];
    if (w.to === w.from) return [ax * v + bx * u, ay * v + by * u];
    if ((w.to + 2) % 4 !== w.from) return [ax * v * v + 2 * cx * v * u + bx * u * u, ay * v * v + 2 * cy * v * u + by * u * u];
    cx = a[0] * .75; cy = a[1] * .75;
    return [ax * v * v * v + 3 * (ax + cx) * v * v * u + 3 * (bx + cx) * v * u * u + bx * u * u * u, ay * v * v * v + 3 * (ay + cy) * v * v * u + 3 * (by + cy) * v * u * u + by * u * u * u];
  };
  // Where someone on foot goes on a square: the place they would stand on, give or take a step.
  var spot = function (w, k) { var s = stand(state, k, w.p, 0), f = s[2] > .3 ? .3 : 1; return [k % N + s[0] + s[2] / 2 + w.jx * f, Math.floor(k / N) + s[1] + s[2] / 2 + w.jy * f]; };
  // The pictures for the way: the four steps of a person (tools/make-walks.py), or a vehicle from both sides.
  var ready = function (w) {
    if (!w.pics) w.pics = (w.p.kind === 'v' ? [w.p.src, w.p.rear] : w.p.walk ? [w.p.walk] : []).map(function (s) { var im = new Image(); im.src = s; return im; });
    return w.pics.every(function (im) { return im.complete; });
  };
  // From one place to another, softly (s runs from 1 to 0).
  var slide = function (w, from, to) { w.sx = from[0] - to[0]; w.sy = from[1] - to[1]; w.s = 1; w.x = to[0]; w.y = to[1]; };
  var off = function (w) { var s = w.s * w.s * (3 - 2 * w.s); return [w.x + w.sx * s, w.y + w.sy * s]; };
  var begin = function (li, k) {
    var c = state.cells[k];
    if (li.steps) { li.steps.remove(); li.steps = null; }
    li.go = { li: li, code: c.p, p: pieces[c.p], k: k, at: k, live: false, wait: .7 + Math.random() * .9, s: 0, h: 0, sx: 0, sy: 0, x: li.at[0], y: li.at[1], pace: 0, dist: Math.random(), jx: Math.random() * .16 - .08, jy: Math.random() * .16 - .08 };
    return li.go;
  };
  var stroll = function (w) {      // on foot to the next square
    var d = choose(w, w.at, w.d), s;
    w.cross = -1; w.next = w.at; w.u = 0;
    if (d < 0) { w.rest = .5; return; }
    w.back = w.at; w.d = d; w.next = beside(w.at, d); w.cross = crossing(w.at, d);
    s = spot(w, w.next);
    w.way = [w.x, w.y, s[0], s[1]];
    w.far = Math.max(.2, Math.hypot(s[0] - w.x, s[1] - w.y));
    w.t = d === 1 || d === 2 ? 1 : 0;
  };
  var setOff = function (w) {
    if (!can(w) || !ready(w)) return false;
    var t = state.cells[w.k].t;
    w.at = w.k; w.t = t; w.rest = 0; w.cross = w.next = -1; w.late = 0; w.pace = 0;
    if (w.p.kind === 'p') { w.d = t; stroll(w); }
    else {
      w.from = t; w.to = choose(w, w.at, t);
      if (w.to < 0) return false;
      w.u = w.to === t ? .5 : w.to === (t + 2) % 4 ? .3 : .35;
      slide(w, off(w), along(w));
    }
    return w.live = true;
  };
  var halt = function (w) {
    var was = off(w);
    arrive();
    w.at = w.k; w.live = false; w.cross = w.next = -1; w.pace = 0; w.wait = .4 + Math.random() * .6;
    slide(w, was, w.li.at);
  };
  var stopped = function (w) {
    var is = function (s) { return !!s && s.slot === 'p' && s.k === w.k; };
    return !alive || byKeys || is(sel) || is(lift);
  };
  var walk = function (w, dt) {
    if (w.rest > 0) { if ((w.rest -= dt) <= 0) stroll(w); return; }
    if (w.next !== w.at && !open(w.p, w.next)) { stroll(w); return; }          // someone built there meanwhile
    w.u = Math.min(1, w.u + w.p.speed * dt / w.far);
    w.dist += w.p.speed * dt;
    w.x = w.way[0] + (w.way[2] - w.way[0]) * w.u;
    w.y = w.way[1] + (w.way[3] - w.way[1]) * w.u;
    if (w.u > .5) w.at = w.next;
    if (w.u < 1) return;
    w.cross = -1;
    if (Math.random() < (groundOf(w.at) === 'plaza' ? .35 : .08)) w.rest = 1 + Math.random() * 2.5; else stroll(w);
  };
  var drive = function (w, dt) {
    var n = beside(w.at, w.to), turn = (w.to - w.from + 4) % 4, far, s;
    if (!open(w.p, w.at)) { halt(w); return; }                                  // no road under it any more
    if (n < 0 || !open(w.p, n)) {
      if (turn !== 2 && w.u < .5) { s = off(w); w.to = choose(w, w.at, w.from); if (w.to < 0) w.to = (w.from + 2) % 4; slide(w, s, along(w)); }
      else if (w.u > .9) { s = off(w); w.from = w.to; w.to = (w.to + 2) % 4; w.u = .5; slide(w, s, along(w)); }
      n = beside(w.at, w.to); turn = (w.to - w.from + 4) % 4;
    }
    far = w.p.how === 'air' || w.late > 3 ? 9 : limit(w, n);
    s = Math.max(0, Math.min(1, (far - w.u) * 5));
    w.late = far < 1 && w.pace < .05 ? w.late + dt : far < 1 || w.late > 3 ? w.late : 0;
    w.pace = s < w.pace ? s : Math.min(s, w.pace + dt * 2);
    w.u += w.p.speed * w.pace * dt / (LONG[turn] || 1);
    w.dist += w.p.speed * w.pace * dt;
    if (w.u >= 1 && n > -1 && open(w.p, n)) {
      w.u -= 1; w.at = n; w.from = w.to; w.late = 0;
      w.to = choose(w, n, w.from);
      if (w.to < 0) w.to = (w.from + 2) % 4;
      turn = (w.to - w.from + 4) % 4;
    }
    s = along(w);
    w.x = s[0]; w.y = s[1];
    w.t = !turn || w.u < (turn === 2 ? .36 : .5) ? w.from : turn === 2 && w.u < .64 ? (w.from + 3) % 4 : w.to;
  };
  var move = function (w, dt) {
    if (stopped(w)) { if (w.live) halt(w); return; }
    if (!w.live) { if ((w.wait -= gap) <= 0 && !setOff(w)) w.wait = .5; return; }
    if (held === w && (press || then < heldTill)) { w.pace = 0; if (w.p.kind === 'p') w.rest = .1; return; }
    stirred = true;
    if (w.p.kind === 'p') walk(w, dt); else drive(w, dt);
  };
  // Puts someone where they are now. False if they stand on their square.
  var put = function (w) {
    var li = w.li, foot = w.p.kind === 'p', on = foot && w.live, steps = on && !(w.rest > 0), up = 0, a, b, z;
    li.classList.toggle('live', w.live || w.s > 0);
    li.classList.toggle('steps-on', on && !!w.p.walk);
    li.classList.toggle('flies', w.h > 0);
    if (!w.live && !w.s && !w.h) { if (li.style.translate) { li.style.translate = li.style.zIndex = ''; w.z = null; } return false; }
    if (w.live && li.t !== w.t) face(li, w.p, w.t);
    if (on) {
      if (!li.steps && w.p.walk) { a = li.steps = li.appendChild(document.createElement('span')); a.className = 'steps'; a.style.backgroundImage = 'url(' + w.p.walk + ')'; w.step = -1; }
      a = steps ? Math.floor(w.dist / .13) % 4 : 1;                                    // 1: the feet side by side
      if (a !== w.step && w.p.walk) { w.step = a; li.steps.style.backgroundPosition = a * 100 / 3 + '% 0'; }
      if (steps) up = Math.abs(Math.sin(w.dist / .26 * Math.PI)) * .12;
    } else if (w.p.sway === 'trot') up = Math.abs(Math.sin(then / 1000 * 2.6 * Math.PI + w.k)) * .16 * w.pace;
    else if (w.p.sway === 'float' && w.live) up = Math.sin(then / 600 + w.k) * .2;
    a = off(w);
    if (night && w.p.beams) aim(li, reach(state, li.t, a[0], a[1]));
    b = a[1] - li.at[1]; a = a[0] - li.at[0];
    li.style.translate = ((a - b) * 50 / N).toFixed(3) + 'cqw ' + ((a + b) * 25 / N - (up + w.h * 10) * 6 / N).toFixed(3) + 'cqw';
    if (w.h) li.style.setProperty('--h', (w.h * 60 / N).toFixed(2) + 'cqw');
    // Who is in front: someone on the front sidewalk passes before the squares behind it, a car on the far lane behind one on the near lane.
    a = w.at % N + Math.floor(w.at / N);
    if (steps && w.next !== w.back) { b = function (k) { return k % N + Math.floor(k / N); }; a = Math.min(b(w.back), b(w.next)) + 1; }
    z = w.h ? 900 : a * 4 + (foot ? 3 : w.t % 3 ? 1 : 2);
    if (z !== w.z) li.style.zIndex = w.z = z;
    return true;
  };
  var beat = function (now) {
    var dt = Math.min(.06, gap = Math.max(0, now - then) / 1000), more = false;      // gap: seconds since the last time
    beating = 0;
    then = now;
    folk = [];
    state.cells.forEach(function (c, k) { var li = c.p && tileEls['p' + k]; if (li) folk.push(li.go && li.go.code === c.p ? li.go : begin(li, k)); });
    folk.forEach(function (w) { move(w, dt); });
    folk.forEach(function (w) {
      var fly = w.p.how === 'air' && w.live ? 1 : 0;
      w.s = Math.max(0, w.s - dt / .5);
      w.h = Math.abs(fly - w.h) < .01 ? fly : w.h + (fly - w.h) * Math.min(1, dt * 2.5);
      more = put(w) || more;
    });
    lifeBtn.hidden = !folk.some(function (w) { return w.live || can(w); }) && !tilesEl.querySelector('.bob');
    if (more) wake();
    else if (folk.length && alive) resting = setTimeout(wake, 250);
  };
  var wake = function () {
    clearTimeout(resting);
    if (beating || !shown || document.hidden) return;
    then = Math.max(then, performance.now() - 300);
    beating = requestAnimationFrame(beat);
  };
  // Everyone's square becomes the one they are on. keep: a square to leave free, for a new piece.
  var arrive = function (keep) {
    var on, taken = {}, to = [];
    if (!stirred && keep === undefined) return;
    stirred = false;
    on = folk.filter(function (w) { return w.live && tileEls['p' + w.k] === w.li; });
    if (!on.length) return;
    state.cells.forEach(function (c, k) { if (c.p) taken[k] = 1; });
    on.forEach(function (w) { delete taken[w.k]; });
    if (keep !== undefined) taken[keep] = 1;
    // First those who are still on their own square, then the others; of two on one square, such as two cars side by side,
    // the second takes the nearest free one.
    [true, false].forEach(function (same) { on.forEach(function (w, n) { if ((w.at === w.k) === same && !taken[w.at]) taken[to[n] = w.at] = 1; }); });
    on.forEach(function (w, n) {
      if (to[n] !== undefined) return;
      var line = [w.at], seen = {}, k, d, m, best = -1;
      seen[w.at] = 1;
      while (line.length && best < 0) {
        k = line.shift();
        if (!taken[k]) { best = k; break; }
        for (d = 0; d < 4; d++) if ((m = beside(k, d)) > -1 && !seen[m] && open(w.p, m)) { seen[m] = 1; line.push(m); }
      }
      for (k = 0; best < 0; k++) if (!taken[k]) best = k;
      taken[to[n] = best] = 1;
    });
    on.forEach(function (w) { var c = state.cells[w.k]; c.p = null; c.t = 0; delete tileEls['p' + w.k]; });
    on.forEach(function (w, n) {
      var k = to[n], c = state.cells[k], was = w.k;
      c.p = w.code;
      c.t = align(state, k, w.p, w.t);
      w.k = k;
      tileEls['p' + k] = w.li;
      w.li.setAttribute('data-k', k);
      dress(w.li, w.p, c.t, k);
      marks(w.li, k, 'p');
      put(w);
      on[n] = was;
    });
    on.concat(to).forEach(function (k) { cells[k].setAttribute('aria-label', label(k)); });
  };
  // After Undo and Redo everyone glides back to the place they had then.
  var glide = function (was) {
    if (calm.matches) return;
    state.cells.forEach(function (c, k) {
      var li = c.p && tileEls['p' + k], best = -1, near = 99;
      if (!li) return;
      was.forEach(function (o, n) { var d = o && o[0] === c.p ? Math.hypot(o[1][0] - li.at[0], o[1][1] - li.at[1]) : 99; if (d < near) { near = d; best = n; } });
      if (best < 0 || near < .02) return;
      slide(begin(li, k), was[best][1], li.at);
      put(li.go);
      was[best] = null;
    });
  };
  // Everyone at once back on their square: another city, or a page to print.
  var rest = function () {
    Object.keys(tileEls).forEach(function (id) {
      var li = tileEls[id];
      if (!li.go) return;
      li.go = null;
      li.style.translate = li.style.zIndex = '';
      li.classList.remove('live', 'steps-on', 'flies');
    });
  };
  var drawLife = function () {
    city.classList.toggle('alive', alive);
    lifeBtn.classList.toggle('paused', !alive);
    lifeBtn.title = alive ? 'Stop everyone' : 'Let everyone move';
    lifeBtn.setAttribute('aria-label', lifeBtn.title);
  };
  drawLife();
  document.addEventListener('visibilitychange', wake);
  window.addEventListener('beforeprint', function () { arrive(); rest(); });
  window.addEventListener('afterprint', wake);
  if (window.IntersectionObserver) new IntersectionObserver(function (e) { shown = e[e.length - 1].isIntersecting; wake(); }).observe(view);

  // ---------- Start: a shared link first, then the city last on the map in this browser ----------
  var fromLink = function () { var h = /#city=(.*)$/.exec(location.hash); return h ? h[1] : ''; };
  var load = function () {
    var tidy = function (d) { return d ? encode(d.state, d.name) : ''; };
    var link = read(fromLink()), last = read(store.get(KEY, '')), d = link || last, code = tidy(d), list = cities();
    // Before My cities (December 2026) this browser kept one city: it becomes the first on the list.
    if (last && store.get(LIST, null) === null && !last.state.cells.every(isEmpty)) store.set(LIST, list = [{ id: newId(), code: tidy(last) }]);
    var own = list.filter(function (x) { return tidy(read(x.code)) === code; })[0];
    past = [];
    next = [];
    if (d) { state = d.state; state.id = own && own.id; state.auto = own && own.auto; setName(d.name); }
    opening = true;
    drawAll();
    opening = false;
    showWorld(state.base);
    checkSharp();
    drawCount(list.length);
    if (cityEmpty()) return;
    if (own || !link) say('Welcome back. Your city is just as you left it.');
    else say((name ? 'Welcome to ' + name + '. ' : 'Here is a shared city. ') + 'Change anything: it becomes your own copy.');
  };
  load();
  // From a building page (#pick=CODE): show that piece's world and pick it, ready to place.
  // From a teacher's link or QR code (#challenge=ID): start that challenge.
  var fromPage = function () {
    var m = /#pick=([a-z0-9~-]+)/.exec(location.hash), p = m && pieces[m[1]], c = /#challenge=([a-z-]+)/.exec(location.hash);
    if (c && CHAL[c[1]]) startChallenge(c[1], true);
    if (!p) return;
    showWorld(p.world);
    setTool(p.code);
    // Only the list moves: the map stays in view on a phone.
    var r = p.btn.getBoundingClientRect(), box = palBox.getBoundingClientRect();
    palBox.scrollTop += r.top - box.top - 40;
    palBox.scrollLeft += r.left - box.left - 40;
  };
  fromPage();
  // The example cities further down the page (#city=CODE) open on the map.
  document.addEventListener('click', function (e) {
    if (e.target.closest('a[href^="#city="]')) root.scrollIntoView({ block: 'start', behavior: calm.matches ? 'auto' : 'smooth' });
  });
  window.addEventListener('hashchange', function () { var linked = fromLink(); if (linked && linked !== encode(state, name)) load(); fromPage(); });
})();
