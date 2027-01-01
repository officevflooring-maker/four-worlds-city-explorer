// City Detective on the screen (/play/city-detective/, build/citydetective.php): the first case of every city, free. The visitor's own
// cities come first. The case itself is made by citydetective.js; this is only the table it is played on. Nothing is sent anywhere.
(function () {
  'use strict';
  var root = document.querySelector('[data-detective="play"]');
  if (!root || !window.CityDetective || !window.FoundersKit || !window.fetch || !window.FontFace || !window.Proxy) return;
  var D = window.CityDetective, $ = function (s, el) { return (el || root).querySelector(s); }, all = function (s, el) { return Array.prototype.slice.call((el || root).querySelectorAll(s)); };
  var make = function (tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text !== undefined) e.textContent = text; return e; };
  var btn = function (text, cls, fn) { var b = make('button', cls || 'btn', text); b.type = 'button'; b.addEventListener('click', fn); return b; };
  var store = { get: function () { try { return JSON.parse(localStorage.getItem('atlas.detective')) || {}; } catch (e) { return {}; } }, set: function (v) { try { localStorage.setItem('atlas.detective', JSON.stringify(v)); } catch (e) {} } };
  var chips = $('.kit-cities'), names = $('[name=people]'), start = $('.dt-start'), table = $('.dt-table'), side = $('.dt-side'), grid = $('.dt-grid'), cells = $('.dt-cells'), marksBox = $('.dt-marks'), at = $('.dt-at'), say = $('.dt-say'), places = $('.dt-places ul');
  var kit = null, det = null, got = null, set = null, p = null, s = null, turn = 0;

  var load = function () {
    got = got || Promise.all([root.dataset.src, root.dataset.cases].map(function (u) { return fetch(u).then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); }); })).then(function (x) { kit = window.FoundersKit(x[0]); det = D(kit, x[1]); });
    got.catch(function () { got = null; });
    return got;
  };

  // ---------- The cities to choose from ----------
  var chip = function (code) {
    var li = make('li'), b = make('button', 'kit-city'), pic = make('canvas');
    b.type = 'button'; b.dataset.code = code; b.dataset.own = 1; b.setAttribute('aria-pressed', 'false'); pic.width = 240; pic.height = 140;
    b.append(pic, make('span', '', D.calledIn(code) || 'My City'), make('small', '', 'Your city')); li.append(b);
    chips.insertBefore(li, $('.kit-sample', chips));
    load().then(function () { var x = kit.read(code); return x && kit.art.paint(x.state, 480, 0, false, true); }).then(function (cv) { if (!cv) return; var c = pic.getContext('2d'), k = Math.min(240 / cv.width, 140 / cv.height); c.imageSmoothingQuality = 'high'; c.drawImage(cv, (240 - cv.width * k) / 2, (140 - cv.height * k) / 2, cv.width * k, cv.height * k); }).catch(function () {});
  };
  var press = function (b) { all('.kit-city').forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); }); };
  var chosen = function () { return $('.kit-city[aria-pressed=true]') || $('.kit-city'); };
  var tell = function (html) { say.innerHTML = html; say.hidden = !html; };

  // ---------- The map ----------
  var square = D.square, LET = 'ABCDEFGHIJ';
  var nameAt = function (k) { var e = p.city.st.cells[k], n = e.b ? kit.tools.place(e.b).name : /~road$/.test(e.g || '') ? 'Street' : /~water$/.test(e.g || '') ? 'Water' : ''; return n; };
  var keyOf = function (sq) { return sq.y * p.city.n + sq.x; };
  var paint = function () {
    var cv = $('canvas', grid), w = Math.round(Math.min(1500, (grid.clientWidth || 600) * Math.min(2, window.devicePixelRatio || 1))), ctx = cv.getContext('2d'), q = 560, f = set.plan.off / set.plan.canvas.width * 100;
    cv.width = cv.height = w; ctx.imageSmoothingQuality = 'high'; ctx.scale(w / q, w / q);
    kit.tools.chart(ctx, 0, 0, q, p.city, set);
    [cells, marksBox].forEach(function (b) { b.style.inset = f + '%'; });
    table.style.setProperty('--n', p.city.n); table.style.setProperty('--off', f + '%');
  };
  var map = function () {
    var n = p.city.n, k, b, list = {};
    cells.textContent = places.textContent = marksBox.textContent = '';
    $('.dt-cols').textContent = $('.dt-rows').textContent = '';
    for (k = 0; k < n; k++) { $('.dt-cols').append(make('span', '', LET.charAt(k))); $('.dt-rows').append(make('span', '', k + 1)); }
    for (k = 0; k < n * n; k++) { b = make('button'); b.type = 'button'; b.dataset.k = k; b.tabIndex = k ? -1 : 0; b.setAttribute('aria-label', square({ x: k % n, y: Math.floor(k / n) }) + (nameAt(k) ? ', ' + nameAt(k) : '')); cells.append(b); }
    p.city.st.cells.forEach(function (e, i) { if (e.b && kit.tools.P[e.b].kind === 'b') (list[nameAt(i)] = list[nameAt(i)] || []).push(square({ x: i % n, y: Math.floor(i / n) })); });
    Object.keys(list).sort().forEach(function (x) { var li = make('li', '', x + ' '); li.append(make('b', '', list[x].join(' '))); places.append(li); });
    grid.setAttribute('aria-label', 'Map of ' + p.city.name + '. Letters go from west to east, numbers from north to south.');
    paint();
  };
  // A helper's mark on the map. Two at the same square stand side by side.
  var mark = function (i, sq, cls, text) {
    var m = make('span', 'dt-mark ' + (cls || '')), n = p.city.n, twin = all('.dt-mark', marksBox).filter(function (x) { return +x.dataset.k === keyOf(sq); }).length,
      q = /is-big/.test(cls) ? [.5, .55] : [[.25, .27], [.75, .27], [.25, .75], [.75, .75]][Math.min(twin, 3)];   // in a corner, so the building stays in sight
    m.dataset.k = keyOf(sq); m.style.setProperty('--c', det.COLORS[i]); m.style.left = (sq.x + q[0]) / n * 100 + '%'; m.style.top = (sq.y + q[1]) / n * 100 + '%';
    m.append(make('b', '', p.marks[i])); if (text) m.append(make('small', '', text));
    marksBox.append(m);
    return m;
  };
  var clear = function () { marksBox.textContent = ''; all('.is-hit', cells).forEach(function (x) { x.classList.remove('is-hit'); }); };
  var note = function (text, kind) { at.textContent = text || ''; at.className = 'dt-at' + (kind ? ' is-' + kind : ''); };
  cells.addEventListener('click', function (e) { var b = e.target.closest('button'); if (b && s) tap(+b.dataset.k); });
  cells.addEventListener('keydown', function (e) {
    var n = p.city.n, b = e.target.closest('button'), k = b && +b.dataset.k, to = { ArrowRight: k % n < n - 1 ? k + 1 : k, ArrowLeft: k % n ? k - 1 : k, ArrowDown: k + n < n * n ? k + n : k, ArrowUp: k >= n ? k - n : k }[e.key];
    if (to === undefined) return;
    e.preventDefault(); b.tabIndex = -1; cells.children[to].tabIndex = 0; cells.children[to].focus();
  });

  // ---------- The panel beside the map ----------
  var face = function (i) { var d = make('span', 'dt-face', p.marks[i]); d.style.setProperty('--c', det.COLORS[i]); d.setAttribute('aria-hidden', 'true'); return d; };
  var panel = function (step, title, parts, focus) {
    side.textContent = '';
    all('.dt-steps li').forEach(function (li, k) { li.className = k < step - 1 ? 'is-done' : k === step - 1 ? 'is-now' : ''; if (k === step - 1) li.setAttribute('aria-current', 'step'); else li.removeAttribute('aria-current'); });
    var h = make('h2', '', title); h.tabIndex = -1; side.append(h);
    parts.forEach(function (x) { if (x) side.append(x); });
    table.dataset.step = step;
    if (focus !== false) h.focus({ preventScroll: true });
  };
  var see = function () { var r = side.getBoundingClientRect(); if (r.top < 0 || r.top > innerHeight * .5) table.scrollIntoView({ block: 'start', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); };
  var when = function (h) { return p.hours[h]; };

  // 0: what happened.
  var story = function () {
    var t = make('div', 'dt-news'), cv = make('canvas', 'dt-basket');
    cv.width = 160; cv.height = 144; var c = cv.getContext('2d'); c.scale(2.4, 2.4); det.basket(c, 3, 3, 60);
    var name = p.city.name === 'My City' ? 'City' : p.city.name.replace(/^the\s+/i, '');
    t.append(make('p', 'dt-paper', 'The ' + name + ' ' + (p.city.look.paper || 'News')), make('p', '', p.fill(p.story.text)));
    var tr = make('p', 'dt-trace'); tr.append(cv, make('span', '', p.fill(p.story.trace))); t.append(tr);
    clear(); note('');
    panel(0, p.story.head, [t, btn('Ask the helpers', 'btn btn-big', function () { s.i = s.h = 0; helper(); see(); })]);
  };

  // 1: everybody's stops.
  var helper = function () {
    var i = s.i, ol = make('ol', 'dt-card'), card = make('div', 'dt-who'), head = make('p', 'dt-name'), done = s.h >= p.hours.length, last = i === p.people.length - 1, foot = make('div', 'dt-go');
    card.style.setProperty('--c', det.COLORS[i]);
    head.append(face(i), make('b', '', p.people[i]), make('span', '', (i + 1) + ' of ' + p.people.length)); card.append(head, ol);
    p.hours.forEach(function (hour, h) {
      var li = make('li', h < s.h ? 'is-done' : h === s.h ? 'is-now' : ''); li.append(make('b', '', hour), make('span', '', p.says[i][h]));
      if (h < s.h) li.append(make('i', '', square(p.walks[i][h])));
      ol.append(li);
    });
    clear();
    for (var h = 0; h < Math.min(s.h, p.hours.length); h++) mark(i, p.walks[i][h], h === s.h - 1 ? 'is-new' : '', when(h));
    if (done) {
      foot.append(btn(last ? 'Listen to the neighbors' : 'Next: ' + p.people[i + 1], 'btn btn-big', function () { if (last) { s.k = 0; clue(); } else { s.i++; s.h = 0; helper(); } see(); }));
      if (!last && !i) foot.append(btn('Find the rest for me', 'btn btn-quiet', function () { s.k = 0; clue(); see(); }));
      note(last ? 'You know where everybody was.' : 'All of ' + p.people[i] + '’s stops are on the map.', 'good');
    } else {
      foot.append(btn('Show me', 'btn btn-quiet', function () { s.h++; helper(); }));
      if (!s.h) note('Find this place on the map and tap it. Any square tells you its name.');
      else if (p.lines[i][s.h].how === 'dir') note('Start at ' + square(p.walks[i][s.h - 1]) + '. North is up.');
      else note('Yes! Now find the next stop.', 'good');
    }
    panel(1, 'Where was ' + p.people[i] + '?', [card, foot], s.h === 0 || done);
  };

  // 2: one clue at a time.
  var clue = function () {
    var c = p.clues[s.k], box = make('blockquote', 'dt-clue'), pic = set.im(p.tellers[s.k].code), words = make('div'), row = make('div', 'dt-row'), foot = make('div', 'dt-go'), h = c.h;
    if (pic) { var im = make('canvas'); im.width = 200; im.height = 200; var q = Math.min(200 / pic.width, 200 / pic.height), x = im.getContext('2d'); x.imageSmoothingQuality = 'high'; x.drawImage(pic, (200 - pic.width * q) / 2, 200 - pic.height * q, pic.width * q, pic.height * q); box.append(im); }
    words.append(make('p', 'dt-teller', p.tellers[s.k].name), make('p', '', '“' + p.hints[s.k] + '”')); box.append(words);
    s.pick = {}; s.keep = function (i) { s.pick[i] = false; row.children[i].setAttribute('aria-pressed', 'false'); marks(); };
    clear();
    p.people.forEach(function (who, i) {
      var b = make('button', 'dt-pick'), gone = s.out[i] !== undefined;
      b.type = 'button'; b.append(face(i), make('span', '', who), make('small', '', square(p.walks[i][h]))); b.setAttribute('aria-pressed', String(gone)); b.disabled = gone;
      b.setAttribute('aria-label', who + ', at ' + square(p.walks[i][h]) + (gone ? '. Crossed out before.' : '. Cross out'));
      b.addEventListener('click', function () { s.pick[i] = !s.pick[i]; b.setAttribute('aria-pressed', String(!!s.pick[i])); marks(); });
      row.append(b);
    });
    var marks = function () { clear(); p.people.forEach(function (who, i) { mark(i, p.walks[i][h], s.out[i] !== undefined || s.pick[i] ? 'is-out' : ''); }); };
    marks();
    foot.append(btn('Check', 'btn btn-big', check));
    note('The map shows where everybody was at ' + when(h) + '.');
    panel(2, 'Clue ' + (s.k + 1) + ' of ' + p.clues.length, [box, make('p', 'dt-do', 'Who can’t be the one? Cross them out.'), row, foot]);
  };
  var check = function () {
    var h = p.clues[s.k].h, wrong = [], missing = [], hit = [];
    p.people.forEach(function (who, i) { if (s.out[i] !== undefined) return; var fits = p.table[i][s.k]; if (s.pick[i] && fits) wrong.push(i); if (!s.pick[i] && !fits) missing.push(i); if (s.pick[i] && !fits) hit.push(i); });
    wrong.forEach(s.keep);   // a cross that doesn't belong there goes away by itself
    if (wrong.length) return note(p.people[wrong[0]] + ' was at ' + square(p.walks[wrong[0]][h]) + ' at ' + when(h) + '. That fits the clue, so ' + p.people[wrong[0]] + ' stays.', 'bad');
    if (missing.length) return note(hit.length ? 'Right, and there is somebody else who doesn’t fit.' : 'Somebody doesn’t fit this clue. Look at the map.', 'bad');
    hit.forEach(function (i) { s.out[i] = s.k; });
    s.k++;
    if (s.k < p.clues.length) { clue(); note(kit.tools.list(hit.map(function (i) { return p.people[i]; })) + (hit.length > 1 ? ' are' : ' is') + ' out. Here is the next clue.', 'good'); return see(); }
    basket(); see();
  };

  // 3: where it is now.
  var basket = function () {
    var who = p.people[p.who], ul = make('ul', 'dt-notes');
    p.notes.forEach(function (x, k) { var li = make('li'); li.append(make('b', '', 'Note ' + (k + 1)), make('span', '', x)); ul.append(li); });
    clear(); p.walks[p.who].forEach(function (sq, h) { mark(p.who, sq, '', when(h)); });
    note('The basket is at one of these three stops. Tap it.');
    var lead = make('p', 'dt-found'); lead.append(face(p.who), make('span', '', 'Only ' + who + ' is left. ' + who + ' had the basket we are looking for, and put it down somewhere.'));
    panel(3, 'Where is the basket now?', [lead, ul]);
  };

  // 4: the end.
  var end = function () {
    var i, n = all('.kit-city').indexOf(chosen()), list = all('.kit-city'), next = list[(n + 1) % list.length], foot = make('div', 'dt-go'), badge = make('canvas', 'dt-badge'), c = badge.getContext('2d'), t = kit.tools;
    clear(); var m = mark(p.who, p.where, 'is-new is-big', 'Here!'); void m;
    badge.width = badge.height = 320; c.scale(2, 2);
    t.star(c, 80, 80, 78, '#b3261e', 16, .9); t.disc(c, 80, 80, 65, '#fffdf6'); t.disc(c, 80, 80, 61, null, '#b3261e', 1);
    t.round(c, ('Detective of ' + p.city.name).toUpperCase(), 80, 80, 48, { f: 'N', s: 10, c: p.city.look.ink, t: .1, arc: Math.PI * 1.05 });
    t.T(c, 'Case', 80, 80, { f: 'D', s: 25, c: '#b3261e', a: 'c' }); t.T(c, 'closed', 80, 102, { f: 'D', s: 25, c: '#b3261e', a: 'c' });
    badge.setAttribute('role', 'img'); badge.setAttribute('aria-label', 'A badge: Detective of ' + p.city.name + ', case closed.');
    foot.append(btn('Next case: ' + $('span', next).textContent, 'btn btn-big', function () { press(next); open(); }));
    var a = make('a', 'btn btn-quiet', 'Build a city of your own'); a.href = '/play/city-builder/'; foot.append(a);
    note(p.where.the.charAt(0).toUpperCase() + p.where.the.slice(1) + ', ' + square(p.where) + '. You found it!', 'good');
    panel(4, 'Case closed!', [badge, make('p', 'dt-end', p.fill(p.story.end)), foot]);
    s.step = 'end';
    if (location.protocol === 'https:') fetch('/c/e', { method: 'POST', body: JSON.stringify({ n: 'case-solved' }), keepalive: true }).catch(function () {});   // one more case was solved; nothing about whose
  };

  // A tap on the map.
  var tap = function (k) {
    var step = +table.dataset.step, n = p.city.n, sq = square({ x: k % n, y: Math.floor(k / n) }), here = nameAt(k), what = sq + (here ? ': ' + here : '');
    if (step === 1 && s.h < p.hours.length) {
      if (k === keyOf(p.walks[s.i][s.h])) { s.h++; return helper(); }
      return note(what + '. ' + (p.lines[s.i][s.h].how === 'dir' ? 'Not there. Start at ' + square(p.walks[s.i][s.h - 1]) + ' and count again.' : 'Not there. Look again.'), 'bad');
    }
    if (step === 3) {
      var h = p.walks[p.who].findIndex(function (q) { return keyOf(q) === k; });
      if (h < 0) return note(what + '. That is not one of ' + p.people[p.who] + '’s stops.', 'bad');
      if (keyOf(p.where) === k) return end();
      return note('Note ' + (p.fits[h].indexOf(false) + 1) + ' doesn’t fit ' + sq + '.', 'bad');
    }
    note(what + '.');
  };

  // ---------- Open a case ----------
  var open = function () {
    var b = chosen(), t = ++turn, keep = store.get();
    keep.people = names.value.trim(); store.set(keep);
    start.disabled = true; start.classList.add('is-busy'); tell('');
    return load().then(function () { return det.open(b.dataset.code, { name: b.dataset.name || '', people: names.value, level: 'easy', number: 1, parts: [] }); }).then(function (x) {
      if (t !== turn) return;
      set = x; p = x.puzzle; s = { i: 0, h: 0, k: 0, out: {}, pick: {} };
      $('.dt-first').hidden = true; table.hidden = false; $('.dt-over').hidden = false;
      map(); story(); table.scrollIntoView({ block: 'start' });
    }).catch(function (e) {
      if (t !== turn) return;
      $('.dt-first').hidden = false; table.hidden = true; $('.dt-over').hidden = true;
      var m = e && e.message;
      tell(m === 'few' ? 'A case needs at least six places with different names, and this city has ' + (e.have || 'none') + '. <a href="/play/city-builder/">Add a few buildings</a>, or choose another city.'
        : m === 'none' ? 'This city has too few places for a case. <a href="/play/city-builder/">Add a few buildings</a>, or choose another city.'
        : m === 'empty' ? 'Nothing stands in this city yet. <a href="/play/city-builder/">Add some buildings</a>, or choose another city.'
        : m === 'heaven' ? 'Nothing gets lost in the Heavenly City, so there is no case to solve. Choose another city.'
        : 'The case could not be opened. Please check your connection and try again.');
      if (!/^(few|none|empty|heaven)$/.test(m) && window.console) console.error(e);
    }).then(function () { start.disabled = false; start.classList.remove('is-busy'); });
  };

  // ---------- Start ----------
  names.value = store.get().people || '';
  D.mine().slice(0, 12).forEach(chip);
  press($('.kit-city', chips));
  all('[data-js]').forEach(function (e) { e.hidden = false; });
  chips.addEventListener('click', function (e) { var b = e.target.closest('.kit-city'); if (b) { press(b); tell(''); } });
  start.addEventListener('click', open);
  $('.dt-over').addEventListener('click', function () { turn++; s = null; table.hidden = true; $('.dt-over').hidden = true; $('.dt-first').hidden = false; $('.dt-first').scrollIntoView({ block: 'nearest' }); start.focus({ preventScroll: true }); });
  var size = 0; window.addEventListener('resize', function () { clearTimeout(size); size = setTimeout(function () { if (p && !table.hidden) paint(); }, 200); });
  var warm = function () { load().catch(function () {}); };
  if (document.readyState === 'complete') warm(); else window.addEventListener('load', warm);
  window.AtlasCasePlay = { now: function () { return { puzzle: p, state: s, set: set }; } };   // for tests
})();
