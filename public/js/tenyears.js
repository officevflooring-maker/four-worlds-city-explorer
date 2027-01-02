// Ten Years Later (/ten-years-later/): what a year does to the cities a class has built in the City Builder. This file has what both
// pages need: how a city is read, how its squares are marked, one year on the screen in four steps (the news, the question with the
// maps, the cities with their marks, the real world), and the one year that is free, "The river rises". The other nine years, halftime and everything to print are in the
// buyer's script (atlas-products ten-years/, FILES store). Nothing is sent anywhere.
//   var ty = TenYears(kit)           kit: FoundersKit(data), for the pieces and the pens
//   ty.see(state)                    a city as the rules see it: homes, buildings, water, roads, steps()
//   year.check(see) → {r: 0 hard, 1 so-so, 2 good, bad: [squares], ok: [squares], src: [squares], say: one sentence}
//   year.limits                      [hard, so-so, good] in words, as check() counts them; year.plain: homes are not what it looks at
//   ty.play(box, year, list, o)      the four steps in a box. list: [{n: city, w: who, st: state}]; o: see there
window.TenYears = function (kit) {
  'use strict';
  var art = kit.art;
  var el = function (tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text !== undefined && text !== null && text !== '') e.textContent = text; return e; };
  var count = function (n, one, many) { return n + ' ' + (n === 1 ? one : many || one + 's'); };
  var number = function (n) { return String(n).replace(/\B(?=(\d{3})+$)/g, ','); };

  // ---------- A city as the rules see it ----------
  var see = function (st) {
    var n = st.n, squares = st.cells.map(function (c, k) {
      var b = c.b ? kit.tools.place(c.b) : null, g = c.g ? c.g.slice(2) : '';
      return { k: k, x: k % n, y: Math.floor(k / n), b: b && b.kind === 'b' ? b : null, tree: !!b && b.kind === 't', g: g, needs: (b ? b.needs : []).concat(g === 'water' ? ['water'] : g === 'plaza' ? ['meet'] : []) };
    });
    var pick = function (f) { return squares.filter(f).map(function (s) { return s.k; }); };
    var next = function (k) { var s = squares[k]; return [[0, -1], [1, 0], [0, 1], [-1, 0]].map(function (d) { var x = s.x + d[0], y = s.y + d[1]; return x < 0 || y < 0 || x >= n || y >= n ? -1 : y * n + x; }).filter(function (m) { return m >= 0; }); };
    var steps = function (a, b) { return Math.abs(squares[a].x - squares[b].x) + Math.abs(squares[a].y - squares[b].y); };
    var S = {
      n: n, grid: !!st.roads, squares: squares, pick: pick, next: next, steps: steps,
      with: function (need) { return pick(function (s) { return s.needs.indexOf(need) >= 0; }); },
      near: function (k, list, most) { return list.some(function (m) { return steps(k, m) <= most; }); },
      name: function (k) { return squares[k].b ? squares[k].b.name : ''; },
      // "Farmhouse, Town house and 2 more". The same kind twice: "2 x Farmhouse"
      names: function (ks) {
        var all = [], n = {};
        ks.forEach(function (k) { var s = S.name(k); if (!n[s]) all.push(s); n[s] = (n[s] || 0) + 1; });
        var shown = all.length > 3 ? all.slice(0, 2) : all, rest = ks.length - shown.reduce(function (t, s) { return t + n[s]; }, 0);
        shown = shown.map(function (s) { return n[s] > 1 ? n[s] + ' \u00d7 ' + s : s; });
        if (rest) shown.push(rest + ' more');
        return shown.length < 2 ? shown.join('') : shown.slice(0, -1).join(', ') + ' and ' + shown[shown.length - 1];
      },
      // Squares that hang together: groups of neighbors out of a list
      groups: function (list) {
        var left = list.slice(), out = [];
        while (left.length) {
          var g = [left.shift()];
          for (var i = 0; i < g.length; i++) next(g[i]).forEach(function (m) { var at = left.indexOf(m); if (at >= 0) g.push(left.splice(at, 1)[0]); });
          out.push(g);
        }
        return out;
      }
    };
    S.homes = S.with('homes');
    S.built = pick(function (s) { return s.b; });
    S.roads = pick(function (s) { return s.g === 'road'; });
    S.water = pick(function (s) { return s.g === 'water'; });
    return S;
  };
  // Most years look at the homes: none in trouble is a good year, up to a third is so-so.
  var grade = function (bad, all) { return !bad ? 2 : bad * 3 <= all ? 1 : 0; };
  var HOMES = ['More than a third of the homes are in trouble.', 'Up to a third of the homes are in trouble.', 'No home is in trouble.'];

  var RIVER = {
    id: 'river', title: 'The river rises', look: 'rain', land: 'medieval', labels: ['Flooded', 'A few wet floors', 'Stayed dry'], icon: 'drop',
    story: 'It has rained for two weeks. The water comes over the bank and runs one square to every side.',
    ask: 'Does a home in your city stand right beside the water?',
    rule: 'Homes that share a side with a water square get wet.', limits: HOMES,
    bad: 'Wet floors', ok: 'A dry home', src: 'Water',
    check: function (c) {
      var bad = c.homes.filter(function (k) { return c.next(k).some(function (m) { return c.squares[m].g === 'water'; }) || c.squares[k].g === 'water'; }), ok = c.homes.filter(function (k) { return bad.indexOf(k) < 0; }), all = c.homes.length;
      var r = !c.water.length ? 2 : !all ? 1 : grade(bad.length, all);
      return { r: r, bad: bad, ok: ok, src: c.water, say: !c.water.length ? 'There is no water square on this map, so nothing ran over.' : !all ? 'Nobody lives here yet, so nobody had to move. This city needs homes.'
        : !bad.length ? 'No home stands beside the water.' : (bad.length === all && all > 1 ? 'All ' + all + ' homes' : bad.length + ' of ' + count(all, 'home')) + ' got wet: ' + c.names(bad) + '.' };
    },
    real: ['In the Netherlands', 'The Dutch gave their big rivers more room. At 34 places they dug new channels, made the land beside the river lower, or moved the dikes back. When the water rises now, it can spread out over the fields.'],
    talk: 'People want water close to home, and not too close. What could stand on the squares beside a river?'
  };

  // ---------- A city with its marks ----------
  // Where a square is on a city painted W wide (the geometry of CityPaint.paint). cut: what was cut off above.
  var spot = function (n, k, W, H) {
    var u = W / 106, i = k % n, j = Math.floor(k / n), cut = Math.round(74 * u) - H;
    return { x: (53 + (i - j) * 50 / n) * u, y: (20 + (i + j + 1) * 25 / n) * u - cut, w: 50 / n * u, h: 25 / n * u };
  };
  var COLORS = { bad: '#c62f2f', ok: '#1f7a3d', src: '#1f6fd0', home: '#23396b' }, painted = {}, queue = Promise.resolve();
  var house = function (ctx, x, y, r) {   // the sign for a home, before anybody knows how the year goes
    ctx.beginPath(); ctx.arc(x, y, r, 0, 7); ctx.fillStyle = '#fff'; ctx.fill(); ctx.strokeStyle = COLORS.home; ctx.lineWidth = Math.max(1.2, r * .16); ctx.stroke();
    ctx.save(); ctx.translate(x, y); ctx.scale(r / 12, r / 12); ctx.fillStyle = COLORS.home; ctx.beginPath(); ctx.moveTo(0, -7.4); ctx.lineTo(7.4, -.6); ctx.lineTo(5, -.6); ctx.lineTo(5, 6); ctx.lineTo(1.7, 6); ctx.lineTo(1.7, 1.4); ctx.lineTo(-1.7, 1.4); ctx.lineTo(-1.7, 6); ctx.lineTo(-5, 6); ctx.lineTo(-5, -.6); ctx.lineTo(-7.4, -.6); ctx.closePath(); ctx.fill(); ctx.restore();
  };
  var mark = function (ctx, s, kind, icon) {
    if (kind === 'home') { var W = ctx.canvas.width; house(ctx, s.x, s.y + s.h * .28, Math.max(W / 60, Math.min(s.w * .36, W / 42))); return; }
    ctx.beginPath(); ctx.moveTo(s.x, s.y - s.h); ctx.lineTo(s.x + s.w, s.y); ctx.lineTo(s.x, s.y + s.h); ctx.lineTo(s.x - s.w, s.y); ctx.closePath();
    ctx.globalAlpha = kind === 'src' ? .3 : .4; ctx.fillStyle = COLORS[kind]; ctx.fill(); ctx.globalAlpha = 1;
    ctx.strokeStyle = '#fff'; ctx.lineWidth = Math.max(1.6, s.w * .07); ctx.stroke(); ctx.strokeStyle = COLORS[kind]; ctx.lineWidth = Math.max(1, s.w * .035); ctx.stroke();
    if (kind === 'src') return;
    var r = Math.max(9, Math.min(s.w * .44, 30)), x = s.x, y = s.y - s.h * .1;
    ctx.beginPath(); ctx.arc(x, y, r, 0, 7); ctx.fillStyle = '#fff'; ctx.fill(); ctx.beginPath(); ctx.arc(x, y, r * .86, 0, 7); ctx.fillStyle = COLORS[kind]; ctx.fill();
    ctx.save(); ctx.translate(x, y); ctx.scale(r / 12, r / 12); ctx.strokeStyle = ctx.fillStyle = '#fff'; ctx.lineWidth = 2.6; ctx.lineCap = ctx.lineJoin = 'round'; ctx.beginPath();
    if (kind === 'ok') { ctx.moveTo(-4.8, .4); ctx.lineTo(-1.4, 3.8); ctx.lineTo(5, -3.6); ctx.stroke(); }
    else if (icon === 'drop') { ctx.moveTo(0, -6.4); ctx.bezierCurveTo(5.6, .2, 4.6, 5.4, 0, 5.4); ctx.bezierCurveTo(-4.6, 5.4, -5.6, .2, 0, -6.4); ctx.fill(); }
    else if (icon === 'flame') { ctx.moveTo(.6, -7); ctx.bezierCurveTo(1.4, -3, 5.4, -1.4, 5.2, 2); ctx.bezierCurveTo(5, 7.4, -5, 7.4, -5.2, 2); ctx.bezierCurveTo(-5.3, -.4, -3.6, -1.6, -3, -3.2); ctx.bezierCurveTo(-2, -2.4, -1, -3.4, .6, -7); ctx.fill(); }
    else { ctx.moveTo(-3.6, -3.6); ctx.lineTo(3.6, 3.6); ctx.moveTo(3.6, -3.6); ctx.lineTo(-3.6, 3.6); ctx.stroke(); }
    ctx.restore();
  };
  // A canvas of the city, W pixels wide; got: what a year found (marks), dark: at night
  var picture = function (st, W, got, year, dark) {
    var key = art.encode(st) + '|' + W + (dark ? '|n' : '');
    painted[key] = painted[key] || (queue = queue.catch(function () {}).then(function () { return art.paint(st, W, W > 700 ? 1 : 0, dark, true); }));
    return painted[key].then(function (from) {
      var cv = el('canvas'), ctx = cv.getContext('2d');
      cv.width = from.width; cv.height = from.height;
      ctx.drawImage(from, 0, 0);
      if (got) [['src', got.src], ['ok', got.ok], ['bad', got.bad], ['home', got.home]].forEach(function (m) { (m[1] || []).forEach(function (k) { mark(ctx, spot(st.n, k, cv.width, cv.height), m[0], year && year.icon); }); });
      return cv;
    });
  };

  // ---------- One year on the screen ----------
  var SUN = '<span class="ty-sun"></span>', SKY = { rain: '<span class="ty-rain"></span>', sun: SUN, heat: SUN, night: '<span class="ty-glow"></span>', day: '', wind: '', snow: '', fair: '<span class="ty-flags"></span>' };
  var banner = function (year, no, of) {
    var b = el('div', 'ty-news is-' + year.look), words = el('div', 'ty-words');
    if (year.land) b.innerHTML = '<div class="ty-sky" aria-hidden="true">' + (SKY[year.look] || '') + '<img src="/assets/worlds/' + year.land + '/horizon-1600.webp" alt=""></div>'; else b.classList.add('is-plain');
    if (no) words.append(el('p', 'ty-no', 'Year ' + no + (of ? ' of ' + of : '')));
    words.append(el('h2', '', year.title), el('p', 'ty-story', year.story));
    b.append(words);
    return b;
  };
  // o: no, of: which year it is; guess: a number or null; onGuess(n); people() → [before, change] for the whole class; step: 0 to 3;
  // onStep(step). Gives {step(n), at(), steps: 4, close()}.
  var play = function (box, year, list, o) {
    o = o || {};
    var seen = list.map(function (x) { return see(x.st); }), got = seen.map(function (c) { return year.check(c); }), before = function (i) { return year.plain ? null : { home: seen[i].homes }; }, at = -1, turn = 0, guess = typeof o.guess === 'number' ? Math.min(o.guess, list.length) : null;
    var homeKey = function () { var li = el('li', 'is-home'), cv = el('canvas'); cv.width = cv.height = 44; house(cv.getContext('2d'), 22, 22, 20); li.append(cv, document.createTextNode('A home')); return li; };
    var news = function () { var page = el('div', 'ty-step'); page.append(banner(year, o.no, o.of)); return page; };
    // The question, its rule, the guess and the maps as they are: everything a class needs to find out by itself
    var question = function () {
      var page = el('div', 'ty-step'), ask = el('div', 'ty-ask'), top = el('div', 'ty-top2'), lim = el('ul', 'ty-limits'), g = el('div', 'ty-guess'), out = el('output', '', guess === null ? '?' : guess), less = el('button', 'ty-pm', '\u2212'), more = el('button', 'ty-pm', '+');
      [[2, 'Good'], [1, 'So-so'], [0, 'Hard']].forEach(function (r) { var li = el('li', 'is-r' + r[0]); li.append(el('b', '', r[1]), document.createTextNode(year.limits[r[0]])); lim.append(li); });
      ask.append(el('h2', '', year.ask), el('p', '', year.rule), lim);
      less.type = more.type = 'button'; less.setAttribute('aria-label', 'One less'); more.setAttribute('aria-label', 'One more');
      var say = function (d) { guess = Math.max(0, Math.min(list.length, (guess === null ? (d > 0 ? 0 : 1) : guess) + d)); out.textContent = guess; if (o.onGuess) o.onGuess(guess); };
      less.addEventListener('click', function () { say(-1); }); more.addEventListener('click', function () { say(1); });
      g.append(el('p', '', list.length > 1 ? 'How many of our ' + list.length + ' cities will have a good year?' : 'Will it be a good year? 1 is yes, 0 is no.'), less, out, more);
      top.append(ask, g);
      var maps = el('ul', 'ty-grid ty-maps' + (list.length < 7 ? ' is-few' : '')), hint = el('ul', 'ty-key');
      list.forEach(function (x, i) { var li = el('li'), b = el('button', 'ty-city'), pic = el('span', 'ty-pic'); b.type = 'button'; b.append(pic, el('b', '', x.n), el('small', '', x.w || '')); b.addEventListener('click', function () { closer(i, true); }); li.append(b); maps.append(li); picture(x.st, 480, before(i), year, false).then(function (cv) { cv.setAttribute('aria-hidden', 'true'); pic.append(cv); }).catch(function () {}); });
      if (!year.plain) hint.append(homeKey());
      hint.append(el('li', '', 'Click a map to see it large.'));
      page.append(top, hint, maps);
      return page;
    };
    var show = function () {
      var page = el('div', 'ty-step'), head = el('div', 'ty-head'), sums = el('ul', 'ty-sums'), good = got.filter(function (x) { return x.r === 2; }).length, grid = el('ul', 'ty-grid'), ppl = o.people && o.people();
      head.append(el('h2', '', year.title), el('p', 'ty-count', list.length < 2 ? got[0].say : guess === null ? good + ' of ' + list.length + ' cities had a good year.' : 'You said ' + guess + '. It was ' + good + '.'));
      if (ppl) { var p = el('p', 'ty-p', 'All our cities: ' + number(ppl[0] + ppl[1]) + ' people '); p.append(el('i', 'is-r' + (ppl[1] < 0 ? 0 : 2), (ppl[1] < 0 ? '\u2212' : '+') + number(Math.abs(ppl[1])))); head.append(p); }
      [2, 1, 0].forEach(function (r) { var n = got.filter(function (x) { return x.r === r; }).length, li; if (!n && list.length < 2) return; li = el('li', 'is-r' + r); li.append(el('b', '', n), el('span', '', year.labels[r])); sums.append(li); });
      list.forEach(function (x, i) {
        var li = el('li'), b = el('button', 'ty-city is-r' + got[i].r), pic = el('span', 'ty-pic'), name = el('b', '', x.n);
        b.type = 'button';
        b.append(pic, name, el('small', '', x.w || ''), el('span', 'ty-r', label(year, got[i])));
        b.addEventListener('click', function () { closer(i, false); });
        li.append(b); grid.append(li);
        var t = turn;
        picture(x.st, 480, got[i], year, year.look === 'night').then(function (cv) { if (t === turn) { cv.setAttribute('aria-hidden', 'true'); pic.append(cv); } }).catch(function () {});
      });
      grid.classList.toggle('is-few', list.length < 7);
      page.append(head, sums, grid, el('p', 'ty-hint', 'Click a city to see its squares.'));
      return page;
    };
    var real = function () {
      var page = el('div', 'ty-step'), b = banner({ look: year.look, land: year.realLand, title: year.real[0], story: year.real[1] }), talk = el('div', 'ty-talk');
      b.classList.add('is-real');
      b.querySelector('.ty-words').prepend(el('p', 'ty-no', 'From the real world'));
      talk.append(el('h3', '', 'Talk about it'), el('p', '', year.talk));
      page.append(b, talk);
      return page;
    };
    // One city, large. Left and right go through the class. plain: before the answer, with only the homes marked
    var dlg = null, plain = false;
    var closer = function (i, p) {
      if (p !== undefined) plain = p;
      if (!dlg) {
        dlg = el('dialog', 'ty-look');
        dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
        dlg.addEventListener('close', function () { dlg.remove(); dlg = null; });
        dlg.addEventListener('keydown', function (e) { var d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0; if (d && list.length > 1) { e.stopPropagation(); closer((+dlg.dataset.i + d + list.length) % list.length); } });
        box.append(dlg); dlg.showModal();
      }
      var x = list[i], r = plain ? before(i) || {} : got[i], say = plain ? year.ask + ' ' + year.rule : r.say, head = el('div', 'ty-look-h'), pic = el('div', 'ty-look-pic', 'Painting the city\u2026'), key = el('ul', 'ty-key'), row = el('p', 'ty-look-go');
      dlg.dataset.i = i; dlg.textContent = '';
      head.append(el('h2', '', x.n), el('p', '', x.w || '')); if (!plain) head.append(el('span', 'ty-r is-r' + r.r, label(year, r)));
      if (plain && !year.plain) key.append(homeKey());
      // The key names only what can be seen: a square under a check or a cross does not show its blue
      var top = (r.bad || []).concat(r.ok || []), blue = (r.src || []).filter(function (k) { return top.indexOf(k) < 0; });
      [['bad', r.bad, year.bad], ['ok', r.ok, year.ok], ['src', blue, year.src]].forEach(function (m) { if (m[1] && m[1].length && m[2]) { var li = el('li', 'is-' + m[0]); li.append(el('i'), document.createTextNode(m[2])); key.append(li); } });
      [['\u2190 Previous', -1], ['Next \u2192', 1]].forEach(function (s) { var b = el('button', 'btn btn-quiet', s[0]); b.type = 'button'; b.hidden = list.length < 2; b.addEventListener('click', function () { closer((i + s[1] + list.length) % list.length); }); row.append(b); });
      var x2 = el('button', 'btn', 'Close'); x2.type = 'button'; x2.addEventListener('click', function () { dlg.close(); }); row.append(x2);
      dlg.append(head, el('p', 'ty-say', say), pic, key, row);
      x2.focus();
      picture(x.st, 1100, r, year, !plain && year.look === 'night').then(function (cv) { if (dlg && +dlg.dataset.i === i) { pic.textContent = ''; cv.setAttribute('role', 'img'); cv.setAttribute('aria-label', 'The map of ' + x.n + '. ' + say); pic.append(cv); } });
    };
    var step = function (n) {
      turn++; at = n;
      box.textContent = '';
      box.append([news, question, show, real][n]());
      if (o.onStep) o.onStep(n);
    };
    step(o.step || 0);
    return { step: step, steps: 4, at: function () { return at; }, results: got, close: function () { turn++; if (dlg) dlg.close(); box.textContent = ''; } };
  };

  // What a city's year is called on its card. A map without homes has no good or hard year yet.
  var label = function (year, r) { return /^Nobody lives here/.test(r.say) ? 'No homes yet' : year.labels[r.r]; };
  return { see: see, grade: grade, HOMES: HOMES, house: house, label: label, RIVER: RIVER, picture: picture, play: play, banner: banner, el: el, count: count, number: number };
};
