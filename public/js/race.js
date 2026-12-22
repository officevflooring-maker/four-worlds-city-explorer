// Chariot race (/play/chariot-race/). One button for each driver: hold it and the horses run, let go before a turn, or the
// chariot slides out and tips over. One to four people play on one screen; the computer drives the other teams. The circus
// and the chariots are drawn by build/race.php, and the measures come from the page data in #race-data. Everything on the
// track is measured along it: q is how far a chariot has come (0 at the white line), r how far it is from the middle line.
// Races won stay in this browser only.
(function () {
  'use strict';
  var root = document.querySelector('[data-race]');
  var dataEl = document.getElementById('race-data');
  if (!root || !dataEl || !document.createElement('canvas').getContext) return;
  var DATA = JSON.parse(dataEl.textContent);

  // ---------- The race itself: numbers only ----------
  // <race>
  var LANES = DATA.lanes, GATES = [-15, 45, 105, 165], START = -232, MID = 106, TURN = Math.PI * MID, STEP = 1 / 120;
  // top speed, how fast the horses speed up and slow down, a walk, how fast a turn may be taken, how soon a chariot tips,
  // and how much slower the computer takes the turns at first
  var FEEL = {
    wide: { top: 262, go: 165, stop: 218, slow: 78, grip: 300, tip: 4.6, ease: 0 },
    tall: { top: 214, go: 150, stop: 205, slow: 66, grip: 205, tip: 4.6, ease: .09 }
  };
  var clamp = function (x, a, b) { return x < a ? a : x > b ? b : x; };
  var makeRace = function (board, cars, laps) {
    var L = DATA.boards[board].L;
    return { board: board, L: L, lap: 2 * L + 2 * TURN, laps: laps, line: L * DATA.finish, end: L * DATA.finish + laps * (2 * L + 2 * TURN), feel: FEEL[board], cars: cars, t: 0, out: 0, on: null };
  };
  // level: 0 for a first race, one more for every race won (up to 8)
  var makeCar = function (team, lane, level, human, board) {
    var rnd = Math.random;
    return {
      team: team, human: human, lane: lane, r: LANES[lane], gate: GATES[lane], q: START, v: 0, tip: 0, hold: false, down: 0, spin: 0, turn: 0, done: 0, place: 0,
      wait: human ? 0 : .1 + rnd() * .35, think: 0, bend: false, late: 0, wrecks: 0, step: rnd() * 4, sway: rnd() * 6.3,
      corner: human ? 1 : Math.min(.97, .8 - FEEL[board].ease * (1 - level / 8) + level * .024 + (rnd() - .5) * .05), early: 8 + rnd() * 24,
      top: human ? 1 : Math.min(1, .925 + level * .012 + (rnd() - .5) * .03), slips: Math.max(.012, .06 - level * .006)
    };
  };
  var inTurn = function (R, q) { if (q < 0) return false; var p = q % R.lap; return (p >= R.L && p < R.L + TURN) || p >= 2 * R.L + TURN; };
  var toTurn = function (R, q) { if (q < 0) return R.L - q; var p = q % R.lap; return p < R.L ? R.L - p : p < R.L + TURN ? 0 : p < 2 * R.L + TURN ? 2 * R.L + TURN - p : 0; };
  var gap = function (R, a, b) { var d = (b.q - a.q) % R.lap; return d > R.lap / 2 ? d - R.lap : d < -R.lap / 2 ? d + R.lap : d; };   // + when b is ahead
  // The nearest chariot in this lane between so far behind and so far ahead.
  var inLane = function (R, c, lane, back, front) {
    var best = null, at = 1e9;
    R.cars.forEach(function (o) {
      if (o === c || o.down > 0 || (Math.abs(o.r - LANES[lane]) > 29 && o.lane !== lane)) return;
      var d = gap(R, c, o);
      if (d > -back && d < front && Math.abs(d) < at) { at = Math.abs(d); best = o; }
    });
    return best;
  };
  // Every chariot keeps to the inside when it can, and swings out to pass a slower one.
  var choose = function (R, c) {
    var front = inLane(R, c, c.lane, 0, 118);
    if (c.lane > 0 && !c.bend && toTurn(R, c.q) > 40 && !inLane(R, c, c.lane - 1, 86, 124)) { c.lane--; return; }
    if (front && front.v < c.v + 14 && c.lane < 3 && !inLane(R, c, c.lane + 1, 86, 104)) c.lane++;
  };
  // The computer: slow down in time, and take the turn a little under the limit. Now and then a driver lets go too late.
  var steer = function (R, c) {
    if (c.late > 0) return true;
    var want = (c.done ? .72 : c.corner) * Math.sqrt(R.feel.grip * Math.min(c.r, LANES[c.lane] + 8));
    if (c.bend) return c.v < want;
    return toTurn(R, c.q) > (c.v * c.v - want * want) / (2 * R.feel.stop) + c.early;
  };
  var tell = function (R, what, c) { if (R.on) R.on(what, c); };
  var step = function (R, dt) {
    var f = R.feel;
    R.t += dt;
    R.cars.forEach(function (c) {
      if (c.wait > 0) { c.wait -= dt; return; }
      var bend = inTurn(R, c.q);
      if (bend !== c.bend) { c.bend = bend; c.late = !bend && !c.human && !c.done && Math.random() < c.slips ? .16 + Math.random() * .2 : bend ? c.late : 0; }
      if (bend && c.late > 0) c.late -= dt;
      if (c.down > 0) {
        c.down -= dt;
        c.v = Math.max(0, c.v - 420 * dt);
        c.spin += c.v * dt * .06;
        c.r = Math.min(168, c.r + c.v * dt * .35);
        if (c.down <= 0) { c.tip = 0; c.spin = 0; c.v = f.slow; c.lane = 3; tell(R, 'up', c); }
      } else {
        if (!c.human || c.done) c.hold = steer(R, c);
        if (c.hold) c.v += f.go * (1 - .6 * c.v / f.top) * dt;
        else c.v += (c.v > f.slow ? -f.stop : 60) * dt;
        c.v = Math.min(c.v, f.top * (c.done ? .6 : c.top));
        if (c.q > 0) { c.think -= dt; if (c.think <= 0) { choose(R, c); c.think = .12; } }
        var shift = (bend ? 44 : 76) * dt, was = c.r;
        c.r += clamp(LANES[c.lane] + (c.q > 0 ? 5 * Math.sin(c.q / 97 + c.sway) : 0) - c.r, -shift, shift);
        var over = bend ? c.v / Math.sqrt(f.grip * c.r) - 1 : 0;
        if (over > 0) {
          c.tip += over * f.tip * dt;
          c.r = Math.min(170, c.r + over * 105 * dt);
        } else c.tip = Math.max(0, c.tip - 1.5 * dt);
        c.turn += ((c.r - was) / dt - c.turn) * Math.min(1, dt * 7);   // smooth, so the horses' heads don't jump
        if (c.tip >= 1) { c.down = 2.1; c.hold = false; c.wrecks++; tell(R, 'wreck', c); }
      }
      // No chariot drives through another one: the one behind waits, two side by side push apart.
      R.cars.forEach(function (o) {
        if (o === c || o.down > 0 || c.down > 0 || o.wait > 0) return;
        var d = gap(R, c, o), side = o.r - c.r;
        if (Math.abs(side) < 27 && d > 0 && d < 84) c.v = Math.min(c.v, Math.max(20, o.v - (84 - d) * 1.6));
        else if (Math.abs(side) < 34 && Math.abs(d) < 72) c.r = clamp(c.r - (side > 0 ? 1 : -1) * 60 * dt, 50, 170);
      });
      var before = c.q;
      c.q += c.v * dt * (bend ? MID / c.r : 1);
      c.step = (c.step + c.v * dt / 15) % 4;
      if (Math.floor((before - R.line) / R.lap) !== Math.floor((c.q - R.line) / R.lap)) tell(R, 'line', c);
      if (!c.done && c.q >= R.end) { c.done = R.t; c.place = ++R.out; tell(R, 'done', c); }
    });
  };
  var byPlace = function (R) { return R.cars.slice().sort(function (a, b) { return a.place && b.place ? a.place - b.place : a.place ? -1 : b.place ? 1 : b.q - a.q; }); };
  var lapsDone = function (R, c) { return clamp(Math.floor((c.q - R.line) / R.lap), 0, R.laps); };
  // </race>

  // ---------- The page ----------
  var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var touch = window.matchMedia && window.matchMedia('(hover: none) and (pointer: coarse)').matches;
  var KEY = 'atlas.race';
  var store = {
    get: function () { try { var o = JSON.parse(localStorage.getItem(KEY)); return o && typeof o === 'object' && !Array.isArray(o) ? o : {}; } catch (e) { return {}; } },
    set: function (o) { try { localStorage.setItem(KEY, JSON.stringify(o)); } catch (e) {} }
  };
  var num = function (x) { x = Number(x); return x > 0 ? Math.floor(x) : 0; };
  var $ = function (s) { return root.querySelector(s); };
  var $$ = function (s) { return Array.prototype.slice.call(root.querySelectorAll(s)); };
  var shuffle = function (a) { for (var i = a.length - 1; i > 0; i--) { var j = Math.floor(Math.random() * (i + 1)), t = a[i]; a[i] = a[j]; a[j] = t; } return a; };
  var stage = $('.rc-stage'), run = $('.rc-run'), marks = $('.rc-marks'), ctx = run.getContext('2d'), mctx = marks.getContext('2d');
  var startBox = $('.rc-start'), endBox = $('.rc-end'), call = $('.rc-call'), say = $('.rc-say');
  var TEAMS = Object.keys(DATA.teams);
  // The teams that people drive, and the key of each. One person alone can press any key, or anywhere on the screen.
  var DRIVERS = { 2: ['red', 'blue'], 3: ['red', 'green', 'blue'], 4: ['red', 'white', 'green', 'blue'] };
  var KEYS = { 2: ['Q', 'P'], 3: ['Q', 'B', 'P'], 4: ['Q', 'C', 'M', 'P'] };
  var saved = store.get();
  var asked = location.hash.slice(1);   // a team picked on the chariot's page: #blue
  var players = 1, mine = TEAMS.indexOf(asked) > -1 ? asked : TEAMS.indexOf(saved.team) > -1 ? saved.team : 'red', laps = 3;
  // mode: idle, show (a race behind the first box), ready, run, end
  var mode = 'idle', R = null, board = 'wide', B = DATA.boards.wide, k = 1, raf = 0, last = 0, acc = 0, since = 0, after = 0;
  var held = {}, keyOf = {}, seen = true, puffs = [], hints = false, zone = 0, order = '';
  var sheet = null, art = new Image(), cell = 1;
  var racing = function () { return mode === 'run' || mode === 'ready'; };
  var people = function () { return R.cars.filter(function (c) { return c.human; }); };

  // ---------- From the track to the picture ----------
  var spot = function (a, b) { return B.tall ? [B.x + b, B.y - a] : [B.x + a, B.y + b]; };
  var ease = function (t) { t = clamp(t, 0, 1); return t * t * (3 - 2 * t); };
  // Where a chariot is, and which way it points.
  var place = function (c) {
    var L = R.L, q = c.q, a, b, h, t;
    if (q < 0) {
      t = (q + 190) / 170;
      a = q; b = c.gate + (c.r - c.gate) * ease(t);
      h = Math.atan((c.r - c.gate) * (ease(t + .01) - ease(t - .01)) / 3.4);
    } else {
      var p = q % R.lap;
      if (p < L) { a = p; b = c.r; h = 0; }
      else if (p < L + TURN) { t = (p - L) / MID; a = L + c.r * Math.sin(t); b = c.r * Math.cos(t); h = -t; }
      else if (p < 2 * L + TURN) { a = L - (p - L - TURN); b = -c.r; h = -Math.PI; }
      else { t = (p - 2 * L - TURN) / MID; a = -c.r * Math.sin(t); b = -c.r * Math.cos(t); h = -Math.PI - t; }
      h += Math.atan2(c.turn || 0, Math.max(60, c.v)) * .8;
    }
    var s = spot(a, b);
    return { x: s[0], y: s[1], h: h - (B.tall ? Math.PI / 2 : 0) };
  };

  // ---------- Drawing ----------
  var puff = function (p) {
    var t = p.t / p.life;
    ctx.globalAlpha = (1 - t) * p.a;
    ctx.fillStyle = p.c;
    ctx.beginPath(); ctx.arc(p.x, p.y, p.r + (p.to - p.r) * t, 0, 7); ctx.fill();
    ctx.globalAlpha = 1;
  };
  // Where to let go: arrows on the sand before each turn, during the first lap.
  var drawZone = function () {
    var d = B.tall ? 66 : 104, n = B.tall ? 3 : 4;
    ctx.save();
    ctx.globalAlpha = zone * .5; ctx.strokeStyle = '#d9701f'; ctx.lineWidth = 7; ctx.lineJoin = 'round'; ctx.lineCap = 'round';
    [[R.L, 1, 1], [0, -1, -1]].forEach(function (z) {
      for (var i = 0; i < n; i++) LANES.forEach(function (r) {
        var a = z[0] - z[1] * (14 + i * d / n), p1 = spot(a - z[1] * 7, z[2] * (r - 10)), p2 = spot(a + z[1] * 3, z[2] * r), p3 = spot(a - z[1] * 7, z[2] * (r + 10));
        ctx.beginPath(); ctx.moveTo(p1[0], p1[1]); ctx.lineTo(p2[0], p2[1]); ctx.lineTo(p3[0], p3[1]); ctx.stroke();
      });
    });
    ctx.restore();
  };
  var drawCar = function (c) {
    var p = c.at = place(c);
    ctx.save();
    ctx.translate(p.x, p.y);
    if (c.human && racing() && !c.down) {
      ctx.save(); ctx.rotate(p.h); ctx.beginPath(); ctx.ellipse(0, 0, 49, 25, 0, 0, 7);
      ctx.fillStyle = 'rgba(255,253,246,.5)'; ctx.fill(); ctx.lineWidth = 2; ctx.strokeStyle = DATA.colors[c.team][0]; ctx.stroke(); ctx.restore();
    }
    ctx.save(); ctx.translate(2.5, 5); ctx.rotate(p.h); ctx.beginPath(); ctx.ellipse(1, 0, 38, 17, 0, 0, 7); ctx.fillStyle = 'rgba(66,38,10,.24)'; ctx.fill(); ctx.restore();
    ctx.rotate(p.h + c.spin + (c.tip > .15 && !c.down ? Math.sin(R.t * 46) * c.tip * .13 : 0));
    if (c.down > 0) ctx.globalAlpha = c.down > 1.3 ? 1 : .55 + .35 * Math.sin(c.down * 22);
    ctx.drawImage(sheet, (c.v < 8 ? 1 : Math.floor(c.step)) * 100 * cell, TEAMS.indexOf(c.team) * 50 * cell, 100 * cell, 50 * cell, -50, -25, 100, 50);
    ctx.restore();
    // how close it is to tipping over
    if (c.tip > .05 && !c.down && c.human) {
      ctx.lineWidth = 5; ctx.lineCap = 'round';
      ctx.strokeStyle = 'rgba(255,255,255,.8)'; ctx.beginPath(); ctx.arc(p.x, p.y, 45, -2.3, -.84); ctx.stroke();
      ctx.strokeStyle = c.tip > .55 ? '#b3261e' : '#d9820f'; ctx.beginPath(); ctx.arc(p.x, p.y, 45, -2.3, -2.3 + 1.46 * Math.min(1, c.tip)); ctx.stroke();
    }
  };
  // A small sign above every chariot that a person drives: whose it is, or what to do now.
  var drawSign = function (c) {
    if (!c.human || c.done || !c.at || mode === 'ready') return;
    var many = players > 1, text = many ? keyOf[c.team] : 'You', bg = many ? DATA.colors[c.team][0] : '#fff', ink = many && c.team !== 'white' ? '#fff' : '#17202b', big = false;
    if (c.down > 0) { text = 'Shipwreck!'; bg = '#17202b'; ink = '#fff'; big = true; }
    else if (hints && lapsDone(R, c) < 2) {
      var lim = Math.sqrt(R.feel.grip * c.r), far = toTurn(R, c.q);
      if (c.bend ? c.v > lim * .97 : c.v > lim && far < (c.v * c.v - lim * lim) / (2 * R.feel.stop) + c.v * .2) { text = 'Let go!'; bg = '#b3261e'; ink = '#fff'; big = true; }
      else if (!c.hold && (!c.bend || c.v < lim * .85)) { text = 'Hold!'; bg = '#1d6b35'; ink = '#fff'; big = true; }
    }
    ctx.font = '700 ' + (big ? 17 : 13) + 'px system-ui, sans-serif';
    ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
    var w = Math.max(20, ctx.measureText(text).width + (big ? 20 : 13)), h = big ? 27 : 20, r = h / 2;
    var x = clamp(c.at.x, w / 2 + 4, B.w - w / 2 - 4), y = clamp(c.at.y - (big ? 44 : 36), h / 2 + 4, B.h), l = x - w / 2, t = y - r;
    ctx.beginPath();
    ctx.moveTo(l + r, t); ctx.arcTo(l + w, t, l + w, t + h, r); ctx.arcTo(l + w, t + h, l, t + h, r); ctx.arcTo(l, t + h, l, t, r); ctx.arcTo(l, t, l + w, t, r);
    ctx.closePath();
    ctx.fillStyle = bg; ctx.fill(); ctx.strokeStyle = 'rgba(23,32,43,.55)'; ctx.lineWidth = 1.2; ctx.stroke();
    ctx.fillStyle = ink; ctx.fillText(text, x, y + 1);
  };
  var draw = function () {
    ctx.setTransform(1, 0, 0, 1, 0, 0);
    ctx.clearRect(0, 0, run.width, run.height);
    if (!R || !sheet) return;
    ctx.setTransform(k, 0, 0, k, 0, 0);
    ctx.save();
    // under the roof of the gates nobody can see them
    ctx.beginPath();
    if (B.tall) ctx.rect(0, 0, B.w, B.y + 192); else ctx.rect(B.x - 192, 0, B.w, B.h);
    ctx.clip();
    if (zone > 0) drawZone();
    puffs.forEach(function (p) { if (!p.high) puff(p); });
    R.cars.forEach(drawCar);
    puffs.forEach(function (p) { if (p.high) puff(p); });
    ctx.restore();
    if (mode === 'run') R.cars.forEach(drawSign);
  };
  var dust = function (x, y, n, o) {
    for (var i = 0; i < n; i++) {
      var an = Math.random() * 6.3, d = Math.random() * (o.wide || 6), sp = (o.fast || 8) * (.4 + Math.random());
      puffs.push({ x: x + Math.cos(an) * d, y: y + Math.sin(an) * d, vx: Math.cos(an) * sp, vy: Math.sin(an) * sp, r: o.r || 2.5, to: (o.to || 9) * (.7 + Math.random() * .6), a: o.a || .42, life: (o.life || .6) * (.7 + Math.random() * .6), t: 0, c: Math.random() < .5 ? '#fbeccb' : '#d9b67c', high: !!o.high });
    }
  };
  // Dust behind the wheels, and two ruts that stay in the sand until the next race.
  var trail = function (dt) {
    puffs = puffs.filter(function (p) { p.t += dt; p.x += p.vx * dt; p.y += p.vy * dt; p.vx *= .96; p.vy *= .96; return p.t < p.life; });
    R.cars.forEach(function (c) {
      if (c.at && c.down > 0 && c.v > 25 && Math.random() < dt * 26) dust(c.at.x, c.at.y, 2, { wide: 18, fast: 26, r: 6, to: 20, a: .7, life: .9, high: true });
      if (!c.at || c.down > 0 || c.v < 30) { c.wheel = null; return; }
      var cos = Math.cos(c.at.h), sin = Math.sin(c.at.h), x = c.at.x - cos * 30, y = c.at.y - sin * 30, w = [[x - sin * 13, y + cos * 13], [x + sin * 13, y - cos * 13]];
      if (!calm && Math.random() < dt * c.v * (.07 + c.tip * .5)) dust(x, y, 1, { a: .3 + c.tip * .3, to: 8 + c.tip * 9 });
      if (c.wheel && c.q > -175) for (var i = 0; i < 2; i++) {
        mctx.beginPath(); mctx.moveTo(c.wheel[i][0], c.wheel[i][1]); mctx.lineTo(w[i][0], w[i][1]);
        mctx.strokeStyle = 'rgba(120,78,30,' + (.09 + c.tip * .25) + ')'; mctx.lineWidth = 1.8 + c.tip * 1.6; mctx.stroke();
      }
      c.wheel = w;
    });
  };
  // All the chariots, drawn once at the size they are needed.
  var paint = function () {
    if (!art.complete || !art.naturalWidth) return;
    cell = Math.min(k * 1.5, 4);
    sheet = document.createElement('canvas');
    sheet.width = Math.ceil(400 * cell); sheet.height = Math.ceil(200 * cell);
    sheet.getContext('2d').drawImage(art, 0, 0, sheet.width, sheet.height);
  };
  var tall = window.matchMedia('(max-aspect-ratio: 1/1)');
  var fit = function () {
    var now = tall.matches ? 'tall' : 'wide', w = stage.clientWidth;
    if (!w) return;
    if (now !== board && R) {
      // the phone was turned: the same place on the other picture
      var L2 = DATA.boards[now].L, lap2 = 2 * L2 + 2 * TURN;
      R.cars.forEach(function (c) {
        if (c.q > 0) {
          var n = Math.floor(c.q / R.lap), p = c.q % R.lap;
          c.q = n * lap2 + (p < R.L ? p / R.L * L2 : p < R.L + TURN ? p - R.L + L2 : p < 2 * R.L + TURN ? L2 + TURN + (p - R.L - TURN) / R.L * L2 : p - 2 * R.L + 2 * L2);
        }
        c.wheel = null;
      });
      R.board = now; R.L = L2; R.lap = lap2; R.line = L2 * DATA.finish; R.end = R.line + R.laps * lap2; R.feel = FEEL[now];
      puffs = [];
    }
    board = now; B = DATA.boards[board]; B.tall = board === 'tall';
    var dpr = Math.min(2, window.devicePixelRatio || 1), W = Math.round(w * dpr), H = Math.round(w * B.h / B.w * dpr);
    if (run.width !== W || run.height !== H) {
      run.width = marks.width = W; run.height = marks.height = H;
      k = W / B.w;
      mctx.setTransform(k, 0, 0, k, 0, 0); mctx.lineCap = 'round';
      paint();
    }
    draw();
  };

  // ---------- Eggs, dolphins and the list of places ----------
  var counters = function () {
    var on = R && mode !== 'idle' && mode !== 'show', n = on ? R.laps : 7, from = Math.floor((7 - n) / 2);
    var done = on ? Math.max.apply(null, R.cars.map(function (c) { return lapsDone(R, c); })) : 0;
    $$('[data-egg], [data-dolphin]').forEach(function (el) {
      var i = Number(el.getAttribute(el.hasAttribute('data-egg') ? 'data-egg' : 'data-dolphin')) - from;
      el.classList.toggle('off', i < 0 || i >= n);
      el.classList.toggle('gone', i >= 0 && i < done);
    });
    return done;
  };
  var list = function () {
    var now = byPlace(R), key = now.map(function (c) { return c.team; }).join();
    if (key !== order) {
      order = key;
      now.forEach(function (c, i) { var li = $('.rc-rank [data-team="' + c.team + '"]'); li.style.setProperty('--at', i); li.querySelector('b').textContent = i + 1; });
    }
    var lead = people().sort(function (a, b) { return b.q - a.q; })[0];
    var text = 'Lap ' + Math.min(R.laps, lapsDone(R, lead) + 1) + ' of ' + R.laps;
    if ($('.rc-lap').textContent !== text) $('.rc-lap').textContent = text;
  };
  var shoutTimer = 0;
  var shout = function (text, ms, cls) {
    call.textContent = text;
    call.className = 'rc-call on' + (cls ? ' ' + cls : '');
    clearTimeout(shoutTimer);
    shoutTimer = setTimeout(function () { call.className = 'rc-call'; }, ms);
  };

  // ---------- Sound: made here, so there is nothing to load ----------
  var ear = null, loud = saved.sound === true;
  var hear = function () {
    var AC = window.AudioContext || window.webkitAudioContext;
    if (!loud || !AC) return;
    if (!ear) {
      var ac = new AC(), n = ac.createBuffer(1, ac.sampleRate * 2, ac.sampleRate), d = n.getChannelData(0), b = 0;
      for (var i = 0; i < d.length; i++) { b = .97 * b + .03 * (Math.random() * 2 - 1); d[i] = b * 9; }
      var out = ac.createGain(), crowd = ac.createBufferSource(), tone = ac.createBiquadFilter(), vol = ac.createGain();
      out.gain.value = .5; out.connect(ac.destination);
      crowd.buffer = n; crowd.loop = true; tone.type = 'bandpass'; tone.frequency.value = 760; tone.Q.value = .5; vol.gain.value = 0;
      crowd.connect(tone); tone.connect(vol); vol.connect(out); crowd.start();
      ear = { ac: ac, noise: n, out: out, crowd: vol, hoof: 0 };
    }
    if (ear.ac.state === 'suspended') ear.ac.resume();
  };
  var cheer = function (to, sec) { if (ear) ear.crowd.gain.setTargetAtTime(loud ? to : 0, ear.ac.currentTime, sec || .4); };
  var thud = function (freq, vol, len) {
    if (!ear || !loud) return;
    var t = ear.ac.currentTime, s = ear.ac.createBufferSource(), f = ear.ac.createBiquadFilter(), g = ear.ac.createGain();
    s.buffer = ear.noise; f.type = 'bandpass'; f.frequency.value = freq; f.Q.value = 1.6;
    g.gain.setValueAtTime(vol, t); g.gain.exponentialRampToValueAtTime(.001, t + len);
    s.connect(f); f.connect(g); g.connect(ear.out); s.start(t, Math.random()); s.stop(t + len);
  };
  var horn = function (notes) {
    if (!ear || !loud) return;
    var t = ear.ac.currentTime;
    notes.forEach(function (n) {
      var o = ear.ac.createOscillator(), f = ear.ac.createBiquadFilter(), g = ear.ac.createGain(), a = t + n[1], z = a + n[2];
      o.type = 'sawtooth'; o.frequency.value = n[0]; f.type = 'lowpass'; f.frequency.value = 1300;
      g.gain.setValueAtTime(0, a); g.gain.linearRampToValueAtTime(.16, a + .03); g.gain.setValueAtTime(.14, z - .06); g.gain.linearRampToValueAtTime(0, z);
      o.connect(f); f.connect(g); g.connect(ear.out); o.start(a); o.stop(z);
    });
  };
  // Hooves: three beats and a rest, faster with the horses.
  var hooves = function (dt) {
    if (!ear || !loud) return;
    var c = people().filter(function (x) { return !x.down; })[0];
    if (!c || c.v < 20) return;
    var was = Math.floor(ear.hoof);
    ear.hoof = (ear.hoof + dt * (3 + c.v / 22)) % 4;
    var beat = Math.floor(ear.hoof);
    if (beat !== was && beat < 3) thud(beat === 2 ? 210 : 330, .5 + c.v / 700, .07);
  };

  // ---------- One frame after another ----------
  var go = function () { if (!raf) raf = requestAnimationFrame(frame); };
  var frame = function (now) {
    raf = 0;
    var dt = clamp((now - last) / 1000, 0, .08);
    last = now;
    if (mode === 'idle') return;
    if (mode === 'ready') ready(dt);
    if (mode !== 'ready') for (acc += dt; acc >= STEP; acc -= STEP) step(R, STEP);
    draw();
    trail(dt);
    var over = function (c) { return c.done; };
    if (mode === 'run') {
      list();
      hooves(dt);
      if (zone > 0 && people().some(function (c) { return c.q > R.lap; })) zone = Math.max(0, zone - dt);
      if (people().every(over)) { after += dt; if (after > 1.5) finish(); }
    } else if (mode !== 'ready' && R.cars.every(over)) {
      // the race behind a box ends quietly: the horses walk on for a moment, then nothing moves any more
      after += dt;
      if (after > 2.5) { if (mode === 'show') mode = 'idle'; return; }
    }
    if (seen || racing()) go();
  };
  var wake = function () { if (mode !== 'idle' && !raf && !(mode === 'end' && after > 2.5)) { last = performance.now(); go(); } };

  // A race that nobody plays, behind the first box.
  var show = function () {
    var cars = shuffle([0, 1, 2, 3]).map(function (lane, i) { var c = makeCar(TEAMS[i], lane, 5, false, board); c.q = 40 + i * 74; c.v = 150; c.wait = 0; return c; });
    R = makeRace(board, cars, 3);
    after = zone = 0; puffs = [];
    if (calm) { cars.forEach(function (c) { c.q = -60; c.v = 0; }); mode = 'idle'; draw(); return; }
    mode = 'show';
    wake();
  };

  // ---------- Before the start: the white cloth falls and the gates fly open ----------
  var begin = function () {
    hear();
    saved = store.get();
    saved.team = mine;
    store.set(saved);
    var level = Math.min(8, num(saved.level)), names = players > 1 ? DRIVERS[players] : [mine], lanes = shuffle([0, 1, 2, 3]);
    keyOf = {};
    if (players > 1) names.forEach(function (t, i) { keyOf[t] = KEYS[players][i]; });
    R = makeRace(board, TEAMS.map(function (t, i) { return makeCar(t, lanes[i], players > 1 ? 1 : level, names.indexOf(t) > -1, board); }), laps);
    R.on = news;
    held = {}; puffs = []; order = ''; after = since = acc = 0; zone = 1;
    hints = num(saved.races) < 2;
    mctx.save(); mctx.setTransform(1, 0, 0, 1, 0, 0); mctx.clearRect(0, 0, marks.width, marks.height); mctx.restore();
    startBox.hidden = endBox.hidden = true;
    root.classList.remove('open', 'cloth');
    root.classList.add('racing');
    root.setAttribute('data-many', players);
    document.documentElement.classList.add('rc-on');
    $$('.rc-pad').forEach(function (p) {
      var i = players > 1 ? names.indexOf(p.getAttribute('data-team')) : -1;
      p.hidden = i < 0;
      p.classList.remove('on');
      if (i > -1) { p.querySelector('kbd').textContent = KEYS[players][i]; p.setAttribute('data-spot', players + '-' + i); }
    });
    mode = 'ready';
    counters();
    $('.rc-lap').textContent = 'Lap 1 of ' + laps;
    TEAMS.forEach(function (t, i) { var li = $('.rc-rank [data-team="' + t + '"]'); li.style.setProperty('--at', i); li.querySelector('b').textContent = ''; li.classList.toggle('me', names.indexOf(t) > -1); });
    stage.focus({ preventScroll: true });
    // the whole track in view, under the site's bar where that one stays on the screen
    var bar = document.querySelector('.site-header'), top = bar && getComputedStyle(bar).position === 'sticky' ? bar.offsetHeight : 0;
    var box = stage.getBoundingClientRect(), high = window.innerHeight;
    if (box.top < top || box.bottom > high) window.scrollTo({ top: window.scrollY + box.top - top - Math.max(0, (high - top - box.height) / 2), behavior: calm ? 'auto' : 'smooth' });
    shout('Ready?', 1300);
    say.textContent = 'Get ready. The race starts when the white cloth falls.';
    last = performance.now();
    go();
  };
  var ready = function (dt) {
    var was = since;
    since += dt;
    if (was < 1.3 && since >= 1.3) { root.classList.add('cloth'); horn([[220, 0, .2], [330, .22, .2], [440, .44, .5]]); }
    if (since < 1.95) return;
    root.classList.add('open');
    mode = 'run';
    shout('Go!', 900, 'go');
    say.textContent = 'Go!';
    cheer(.5, .3);
  };
  var news = function (what, c) {
    if (what === 'wreck') {
      if (c.at) dust(c.at.x, c.at.y, calm ? 10 : 34, { wide: 26, fast: 46, r: 6, to: 25, a: .8, life: 1.2, high: true });
      thud(130, 1.2, .5); cheer(.85, .1); setTimeout(function () { if (racing()) cheer(.4, .8); }, 900);
      if (c.human && players === 1) say.textContent = 'Shipwreck! You took the turn too fast.';
    }
    if (what === 'line' || what === 'done') {
      var n = counters(), mark = lapsDone(R, c);
      if (what === 'line' && mark > 0 && mark === n && byPlace(R)[0] === c && n === R.laps - 1) { shout('Last lap!', 1100); cheer(.7, .3); }
      if (what === 'line' && mark > 0 && mark < R.laps && c.human && players === 1) say.textContent = 'Lap ' + (mark + 1) + ', place ' + (byPlace(R).indexOf(c) + 1);
    }
    if (what === 'done' && c.human) { cheer(.95, .15); if (c.place === 1) horn([[330, 0, .16], [440, .17, .16], [554, .34, .16], [659, .51, .6]]); }
  };

  // ---------- After the race ----------
  var PLACES = ['', 'You win!', 'Second place!', 'Third place!', 'Fourth place'];
  var secs = function (t) { return t.toFixed(1) + ' s'; };
  var finish = function () {
    // The others are still on their way: a copy of the race runs ahead to see when they get there.
    var G = JSON.parse(JSON.stringify(R)), n = 0;
    while (G.out < 4 && n++ < 180 / STEP) step(G, STEP);
    mode = 'end';
    after = 0;
    R.on = null;
    cheer(.12, 1.2);
    var now = byPlace(G), me = now.filter(function (c) { return c.human; })[0], extra = '';
    saved = store.get();
    saved.races = num(saved.races) + 1;
    if (players === 1) {
      if (me.place === 1) { saved.wins = num(saved.wins) + 1; if (num(saved.level) < 8) extra = 'The other drivers get faster now.'; saved.level = Math.min(8, num(saved.level) + 1); }
      else if (me.place === 4) saved.level = Math.max(0, num(saved.level) - 1);
      if (!saved.best || typeof saved.best !== 'object') saved.best = {};
      var id = board + laps, old = Number(saved.best[id]) || 0;
      if (!old || me.done < old) { saved.best[id] = Math.round(me.done * 10) / 10; if (old) extra = 'Your fastest race yet!'; }
    }
    var wrecked = G.cars.some(function (c) { return c.wrecks; }), facts = DATA.facts;
    $('.rc-fact').textContent = wrecked && !saved.told ? facts[0] : facts[saved.races % (facts.length - 1) + 1];
    if (wrecked) saved.told = 1;
    store.set(saved);
    $('.rc-title').textContent = players === 1 ? PLACES[me.place] : DATA.teams[now[0].team] + ' wins!';
    endBox.classList.toggle('won', players > 1 || me.place === 1);
    var ol = $('.rc-order');
    ol.innerHTML = '';
    now.forEach(function (c) {
      var li = document.createElement('li'), b = document.createElement('b'), i = document.createElement('span');
      if (c.human) li.className = 'me';
      b.textContent = DATA.teams[c.team] + (c.human ? players === 1 ? ' (you)' : ' (' + keyOf[c.team] + ')' : '');
      i.textContent = secs(c.done);
      li.append($('.rc-team[data-team="' + c.team + '"] .rc-pic').cloneNode(true), b, i);
      ol.appendChild(li);
    });
    var wins = num(saved.wins), p = $('.rc-palms');
    p.hidden = players > 1 || !wins;
    p.querySelector('i').style.setProperty('--n', Math.min(wins, 10));   // a palm branch for every win, as in Rome
    p.querySelector('b').textContent = wins + (wins === 1 ? ' win' : ' wins');
    p.querySelector('span').textContent = extra;
    root.classList.remove('racing');
    document.documentElement.classList.remove('rc-on');
    endBox.hidden = false;
    counters();
    say.textContent = $('.rc-title').textContent + ' ' + secs((players === 1 ? me : now[0]).done);
    // a key or a finger that is still down must not press the button
    var tries = 0, focus = function () {
      if (Object.keys(held).length && tries++ < 40) { setTimeout(focus, 100); return; }
      if (!endBox.hidden) $('[data-again]').focus({ preventScroll: true });
    };
    setTimeout(focus, 400);
  };
  var back = function () {
    root.classList.remove('racing', 'open', 'cloth');
    document.documentElement.classList.remove('rc-on');
    call.className = 'rc-call';
    held = {};
    endBox.hidden = true;
    startBox.hidden = false;
    cheer(0, .3);
    show();
    counters();
    $('[data-go]').focus({ preventScroll: true });
  };

  // ---------- Buttons, keys and fingers ----------
  var press = function (id, down) {
    if (down) held[id] = 1; else delete held[id];
    if (!R || !racing()) return;
    var any = Object.keys(held);
    people().forEach(function (c) {
      if (!c.done) c.hold = players === 1 ? any.length > 0 : any.some(function (h) { return h.split(':')[1] === c.team; });
    });
  };
  var typed = function (e) {
    var code = e.code || '';
    if (players === 1) return /^(Space|Enter|NumpadEnter|Arrow\w+|Key[A-Z])$/.test(code) ? 'key-' + code + ':one' : '';
    var i = KEYS[players].indexOf(code.replace('Key', ''));
    return i < 0 ? '' : 'key-' + code + ':' + DRIVERS[players][i];
  };
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && racing()) { e.preventDefault(); back(); return; }
    if (e.altKey || e.ctrlKey || e.metaKey) return;
    var id = typed(e);
    if (mode === 'end' && id && held[id]) { e.preventDefault(); return; }
    if (!racing() || (e.target.closest && e.target.closest('.rc-hud button') && /^(Space|Enter)$/.test(e.code))) return;
    if (id || e.code === 'Space') e.preventDefault();
    if (id && !e.repeat) press(id, true);
  });
  document.addEventListener('keyup', function (e) {
    var id = typed(e);
    if (id && held[id]) { if (mode === 'end') e.preventDefault(); press(id, false); }
  });
  document.addEventListener('pointerdown', function (e) {
    if (!racing() || (e.pointerType === 'mouse' && e.button) || !e.target.closest) return;
    var pad = e.target.closest('.rc-pad');
    if (players > 1) { if (pad) { pad.classList.add('on'); press('p' + e.pointerId + ':' + pad.getAttribute('data-team'), true); } return; }
    if (!e.target.closest('a, button, input')) press('p' + e.pointerId + ':one', true);
  });
  var lift = function (e) {
    Object.keys(held).forEach(function (h) {
      if (h.indexOf('p' + e.pointerId + ':') !== 0) return;
      press(h, false);
      var pad = $('.rc-pad[data-team="' + h.split(':')[1] + '"]');
      if (pad) pad.classList.remove('on');
    });
  };
  document.addEventListener('pointerup', lift);
  document.addEventListener('pointercancel', lift);
  window.addEventListener('blur', function () { Object.keys(held).forEach(function (h) { press(h, false); }); });
  // The page stays still while a finger holds the horses, and no menu opens.
  document.addEventListener('touchmove', function (e) { if (racing() && e.cancelable) e.preventDefault(); }, { passive: false });
  root.addEventListener('contextmenu', function (e) { if (racing()) e.preventDefault(); });
  document.addEventListener('visibilitychange', function () { if (document.hidden) cheer(0, .1); else { if (mode === 'run') cheer(.4, .3); wake(); } });

  var look = function () {
    var names = players > 1 ? DRIVERS[players] : [mine];
    $$('[data-players]').forEach(function (b) { b.setAttribute('aria-pressed', String(Number(b.getAttribute('data-players')) === players)); });
    $$('[data-laps]').forEach(function (b) { b.setAttribute('aria-pressed', String(Number(b.getAttribute('data-laps')) === laps)); });
    $$('.rc-team').forEach(function (b) {
      var i = names.indexOf(b.getAttribute('data-team')), key = b.querySelector('kbd');
      b.setAttribute('aria-pressed', String(i > -1));
      b.disabled = players > 1;
      key.textContent = players > 1 && i > -1 ? KEYS[players][i] : '';
      key.hidden = players < 2 || i < 0;
    });
    $('.rc-how').textContent = $('.rc-how').getAttribute('data-' + (touch ? 'touch-' : '') + (players > 1 ? 'many' : 'one'));
    $$('[data-sound]').forEach(function (b) { b.setAttribute('aria-pressed', String(loud)); });
  };
  root.addEventListener('click', function (e) {
    var b = e.target.closest('button');
    if (!b) return;
    if (b.hasAttribute('data-go') || b.hasAttribute('data-again')) { begin(); return; }
    if (b.hasAttribute('data-back')) { back(); return; }
    if (b.hasAttribute('data-players')) players = Number(b.getAttribute('data-players'));
    else if (b.hasAttribute('data-laps')) laps = Number(b.getAttribute('data-laps'));
    else if (b.classList.contains('rc-team')) mine = b.getAttribute('data-team');
    else if (b.hasAttribute('data-sound')) {
      loud = !loud;
      saved = store.get(); saved.sound = loud; store.set(saved);
      if (loud) { hear(); if (racing()) cheer(.5, .4); else horn([[330, 0, .16], [440, .18, .3]]); } else cheer(0, .1);
    }
    look();
  });

  art.onload = function () { paint(); draw(); };
  art.src = root.getAttribute('data-sprites');
  if (window.ResizeObserver) new ResizeObserver(fit).observe(stage); else window.addEventListener('resize', fit);
  if (window.IntersectionObserver) new IntersectionObserver(function (en) { seen = en[en.length - 1].isIntersecting; if (seen) wake(); }).observe(stage);
  startBox.hidden = false;
  root.classList.add('ready');
  look();
  fit();
  show();
})();
