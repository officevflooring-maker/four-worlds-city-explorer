// Clean water: the rules of the game and every drawing of a water works (/play/clean-water/, the guide "How do cities get clean
// water?", the printables and the share picture). The game is in water.js; tools/make-water-pictures.sh makes the finished pictures.
//
// A water works is a row of machines, one behind the other. The water comes in from the left and each machine changes it.
// How cloudy water is gets measured in NTU: a clear river has less than 10, after a storm it can have hundreds. In the United
// States filtered tap water may never be above 1, and nearly always has to be at 0.3 or less.
window.WaterArt = (() => {
  'use strict';
  const f1 = v => Math.round(v * 10) / 10, clamp = (v, a, b) => Math.max(a, Math.min(b, v)), mix = (a, b, t) => a + (b - a) * t;
  const ease = t => { t = clamp(t, 0, 1); return t * t * (3 - 2 * t); };
  const dice = seed => () => { seed = (seed * 16807) % 2147483647; return (seed - 1) / 2147483646; };

  // ---------- Rules ----------
  // The machines and what they cost, in coins.
  const TOOLS = { screen: 1, clump: 2, rest: 2, filter: 3, salt: 8, germ: 1 };
  // big: leaves and sticks. sand sinks by itself, fine bits float for months, floc are fine bits that stick together: all three
  // in NTU. salt: sea water. germs: 1 many, 0.3 some, 0 none. mud: the color of what floats in it.
  const WATERS = [
    { id: 'river', big: 1, sand: 30, fine: 50, salt: 0, germs: 1, mud: [134, 96, 48] },
    { id: 'lake', big: 1, sand: 0, fine: 4, salt: 0, germs: 1, mud: [104, 140, 66] },
    { id: 'well', big: 0, sand: 0, fine: .2, salt: 0, germs: .3, mud: [150, 170, 150] },
    { id: 'glacier', big: 0, sand: 0, fine: 200, salt: 0, germs: 1, mud: [214, 226, 224] },
    { id: 'storm', big: 1, sand: 800, fine: 100, salt: 0, germs: 1, mud: [104, 66, 34] },
    { id: 'sea', big: 1, sand: 0, fine: 3, salt: 1, germs: 1, mud: [48, 128, 142] },
  ];
  const start = w => ({ big: w.big, sand: w.sand, fine: w.fine, floc: 0, salt: w.salt, germs: w.germs, made: false, guard: false });
  const cloud = s => s.sand + s.fine + s.floc;
  // What one machine does with the water s. ok false: it can't work with this water, why says what stops it.
  function use(s, tool) {
    const n = { ...s }, cloudy = cloud(s), no = why => ({ ok: false, why, s }), yes = why => ({ ok: true, why, s: n });
    if (tool === 'screen') { n.big = 0; return yes(s.big ? 'screen' : 'screen0'); }
    if (tool === 'clump') {
      if (s.big) return no('clumpBig');
      if (s.sand > 100) return no('clumpMud');
      if (s.fine < .5) return yes('clump0');
      n.floc = s.floc + s.fine * .99; n.fine = s.fine * .01; n.made = true;
      return yes('clump');
    }
    if (tool === 'rest') {
      const sinks = s.sand + s.floc;
      n.sand = Math.max(s.sand * .02, Math.min(s.sand, .2)); n.floc = Math.max(s.floc * .03, Math.min(s.floc, .6));
      return yes(sinks < 1 ? (s.fine > 1 ? 'restFine' : 'rest0') : s.big ? 'restBig' : s.floc > s.sand ? 'rest' : 'restSand');
    }
    if (tool === 'filter') {
      if (s.big) return no('filterBig');
      if (cloudy > 10) return no('filterMud');
      n.sand = n.floc = 0; n.fine = s.made || s.fine < .5 ? Math.max(.1, s.fine * .05) : s.fine * .6;
      n.germs = Math.min(s.germs, .3); n.guard = false;
      return yes(s.guard ? 'guard' : cloudy <= .3 ? 'filter0' : n.fine > .3 ? 'filterFine' : 'filter');
    }
    if (tool === 'salt') {
      if (s.big) return no('saltBig');
      if (cloudy > .5) return no('saltMud');
      n.salt = 0; n.sand = n.floc = 0; n.fine = .1; n.germs = Math.min(s.germs, .1); n.guard = false;
      return yes(s.guard ? 'guard' : s.salt ? 'salt' : 'salt0');
    }
    if (s.big || cloudy > 1) return no('germMud');
    n.germs = 0; n.guard = true;
    return yes(s.salt ? 'germSalt' : cloudy > .3 ? 'germCloudy' : 'germ');
  }
  // Clean enough to drink: nothing in it, and a little of the germ killer stays in it to guard the pipes.
  const done = s => !s.big && !s.salt && !s.germs && s.guard && cloud(s) <= .3;
  const cost = plan => plan.reduce((sum, t) => sum + TOOLS[t], 0);
  // The cheapest water works for this water.
  function best(w) {
    const key = s => [s.big, s.sand, s.fine, s.floc, s.germs].map(v => Math.round(v * 100)).join() + s.salt + s.guard + s.made, seen = new Set(), ways = [[0, start(w), []]];
    while (ways.length) {
      ways.sort((a, b) => a[0] - b[0]);
      const [c, s, plan] = ways.shift(), k = key(s);
      if (done(s)) return { cost: c, plan };
      if (seen.has(k) || plan.length > 7) continue;
      seen.add(k);
      for (const t in TOOLS) { const u = use(s, t); if (u.ok && key(u.s) !== k) ways.push([c + TOOLS[t], u.s, [...plan, t]]); }
    }
    return null;
  }
  const stars = (c, b) => c <= b ? 3 : c <= b + 3 ? 2 : 1;
  // A water nobody has seen before.
  function mystery(rnd) {
    const one = list => list[Math.floor(rnd() * list.length)], salt = rnd() < .25 ? 1 : 0;
    return { id: 'mystery', big: rnd() < .6 ? 1 : 0, sand: one(salt ? [0, 30] : [0, 30, 60, 500, 800]), fine: one([.2, 3, 6, 40, 90, 200]), salt, germs: one([.3, 1, 1]), mud: one(WATERS.filter(w => w.id !== 'well').map(w => w.mud)) };
  }
  // 80, 2.6, 0.1
  const ntu = s => { const v = cloud(s); return v >= 10 ? String(Math.round(v)) : v.toFixed(1); };

  // ---------- The water in a machine ----------
  const rgb = (c, a = 1) => `rgba(${c.map(Math.round).join()},${f1(a * 100) / 100})`, tone = (c, k) => c.map(v => clamp(k > 1 ? 255 - (255 - v) / k : v * k, 0, 255));
  // How much of the color of the mud you see. Clumps leave clear water between them.
  const haze = s => clamp(.44 * Math.log10(1 + s.fine + s.sand * .35 + s.floc * .03) + (s.salt ? .14 : 0), 0, .95);

  // One machine: the water that comes in (a), the water that goes out (b), and all the bits that swim through it.
  function cell(tool, a, b, mud, seed, rich = 1) {
    const rnd = dice(seed * 7919 + 17), list = [], many = (v, k, most) => Math.round(Math.min(most, k * Math.log10(1 + v)) * rich);
    const add = (kind, n, more) => { for (let i = 0; i < n; i++) list.push({ kind, i, n, o: (i + rnd() * .7) / n, y: rnd(), q: rnd(), e: rnd(), z: rnd() * 6.28, ...(more ? more(i) : {}) }); };
    const fine = many(a.fine, 17, 46), groups = clamp(Math.round(fine / 5), 2, Math.round(8 * rich)), gy = Array.from({ length: groups }, () => rnd());
    if (tool === 'clump' && a.fine >= .5) { for (let g = 0; g < groups; g++) list.push({ kind: 'group', g, o: g / groups, y: (g * .618 + gy[g] * .2) % 1, z: gy[g] * 6.28, q: gy[g] }); add('fine', fine, i => ({ g: i % groups })); }
    else add('fine', a.fine < .5 ? 0 : fine);
    add('sand', many(a.sand, 11, 32));
    add('floc', many(a.floc, 7, 17));
    if (a.salt) add('salt', Math.round(16 * rich));
    if (tool === 'germ') add('spark', Math.round(26 * rich));
    if (tool === 'air') add('bubble', Math.round(34 * rich));
    const leaves = tool === 'screen' && a.big ? Array.from({ length: Math.round(7 * Math.sqrt(rich)) }, (_, i) => ({ i, y: rnd(), q: rnd(), z: rnd() * 6.28 })) : [];
    const grains = tool === 'filter' ? Array.from({ length: Math.round(130 * rich) }, () => [rnd(), rnd(), rnd()]) : [], stones = tool === 'filter' ? Array.from({ length: Math.round(26 * rich) }, (_, i) => [rnd(), i % 2, rnd()]) : [];
    return { tool, a, b, mud, list, leaves, grains, stones, seed };
  }

  function fluff(g, x, y, r, z, mud, alpha) {      // a clump: a few soft balls that hold together
    g.globalAlpha = alpha;
    const light = Math.min(...mud) > 190;
    g.fillStyle = rgb(tone(mud, light ? .74 : .6));
    for (let k = 0; k < 6; k++) { const a = z + k * 1.05, d = r * .62; g.beginPath(); g.arc(x + Math.cos(a) * d, y + Math.sin(a) * d * .8, r * (.46 + .12 * (k % 3)), 0, 7); g.fill(); }
    g.fillStyle = rgb(tone(mud, light ? 1.3 : 1.25));
    for (let k = 0; k < 6; k++) { const a = z + k * 1.05, d = r * .52; g.beginPath(); g.arc(x + Math.cos(a) * d - r * .1, y + Math.sin(a) * d * .8 - r * .14, r * (.34 + .1 * (k % 3)), 0, 7); g.fill(); }
    g.globalAlpha = 1;
  }
  function leaf(g, x, y, z, s, kind) {
    g.save(); g.translate(x, y); g.rotate(z); g.scale(s, s);
    if (kind === 5) { g.fillStyle = '#f4f1ea'; g.strokeStyle = '#8f8b80'; g.lineWidth = 1; g.beginPath(); g.moveTo(-10, -5); g.quadraticCurveTo(-3, -9, 2, -5); g.quadraticCurveTo(7, -8, 11, -3); g.quadraticCurveTo(7, 1, 10, 6); g.quadraticCurveTo(2, 4, -3, 7); g.quadraticCurveTo(-7, 3, -11, 5); g.quadraticCurveTo(-7, 0, -10, -5); g.fill(); g.stroke(); g.beginPath(); g.moveTo(-5, -4); g.quadraticCurveTo(-1, 0, -4, 4); g.moveTo(3, -3); g.quadraticCurveTo(6, 0, 3, 4); g.stroke(); }
    else if (kind === 2) { g.strokeStyle = '#5b3d1e'; g.lineWidth = 2.4; g.lineCap = 'round'; g.beginPath(); g.moveTo(-13, 0); g.lineTo(12, 1.5); g.moveTo(-3, .5); g.lineTo(4, -6); g.moveTo(5, 1); g.lineTo(10, 6); g.stroke(); }
    else {
      g.fillStyle = ['#c8702a', '#7f9f36', '', '#d9a02f', '#a8462a'][kind] || '#c8702a'; g.strokeStyle = 'rgba(70,40,10,.55)'; g.lineWidth = .8;
      g.beginPath(); g.moveTo(-9, 0); g.quadraticCurveTo(-2, -7, 8, 0); g.quadraticCurveTo(-2, 7, -9, 0); g.fill(); g.stroke();
      g.beginPath(); g.moveTo(-12, 0); g.lineTo(6, 0); g.stroke();
    }
    g.restore();
  }

  // Draws one machine. c: a cell with its place: x, w (width), top (the rim), bottom, s (scale), age in seconds, enter (where the
  // water comes in: 'high' or 'low'), first (nothing stands before it). t: the clock.
  function paint(g, c, t) {
    const { x, w, top, bottom, s, tool, a, b, mud } = c, T = 5 * s, l = x + T, r = x + w - T, floor = bottom - 7 * s, full = top + 16 * s, age = c.age ?? 99;
    const wy = mix(floor - 2 * s, full, ease((age - .1) / .75)), high = full + 15 * s, low = floor - 9 * s, inY = c.enter === 'low' ? low : high, outY = tool === 'filter' ? low : high;
    const W = r - l, D = floor - full, front = (age - .3) / 1.5;      // how far the water is on its first run
    const light = Math.min(...mud) > 190, dark = rgb(tone(mud, light ? .55 : .5));
    const rect = (x, y, w, h, fill) => { g.fillStyle = fill; g.fillRect(x, y, w, h); };
    const box = (x, y, w, h, q, fill, line) => { g.beginPath(); g.roundRect ? g.roundRect(x, y, w, h, q) : g.rect(x, y, w, h); if (fill) { g.fillStyle = fill; g.fill(); } if (line) { g.strokeStyle = line; g.stroke(); } };
    g.save();
    // Concrete, open at the top.
    rect(x, top, w, bottom - top, '#cbc6b9');
    const back = g.createLinearGradient(0, top, 0, floor); back.addColorStop(0, '#a7a296'); back.addColorStop(.4, '#8d897e'); back.addColorStop(1, '#77736a');
    rect(l, top, W, floor - top, back);
    // The water. Its color changes on the way through.
    g.save(); g.beginPath(); g.rect(l, wy, W, floor - wy); g.clip();
    const clear = g.createLinearGradient(0, full, 0, floor); clear.addColorStop(0, '#a6e0f3'); clear.addColorStop(1, '#4fabd8');
    rect(l, wy, W, floor - wy, clear);
    const bed = mix(full, floor, .43), sand = mix(full, floor, .74), stone = mix(full, floor, .87), ha = haze(a), hb = haze(b);
    if (tool === 'filter') {
      rect(l, wy, W, bed - wy, rgb(mud, ha));
      const under = g.createLinearGradient(0, bed, 0, sand); under.addColorStop(0, rgb(mud, ha)); under.addColorStop(1, rgb(mud, hb));
      rect(l, bed, W, floor - bed, under);
    } else {
      const cut = { screen: [.5, .56], rest: [.15, .8], clump: [.3, .8], salt: [.53, .56], germ: [.3, .8], air: [.3, .9] }[tool], turn = g.createLinearGradient(l, 0, r, 0);
      turn.addColorStop(0, rgb(mud, ha)); turn.addColorStop(cut[0], rgb(mud, ha)); turn.addColorStop(cut[1], rgb(mud, hb)); turn.addColorStop(1, rgb(mud, hb));
      rect(l, wy, W, floor - wy, turn);
    }

    // Behind the bits: the bed of sand, the wall with tiny holes, the walls that lead the water up and down.
    if (tool === 'filter') {
      rect(l, bed, W, sand - bed, '#dcc08a');
      for (const [u, v, q] of c.grains) rect(l + u * W, mix(bed + s, sand - s, v), (1 + q) * s, (1 + q) * s, q > .66 ? '#b98f54' : q > .33 ? '#efdcb0' : '#c9a468');
      rect(l, sand, W, stone - sand, '#9a958c');
      g.lineWidth = .8 * s; g.strokeStyle = '#6f6b63';
      c.stones.forEach(([u, row, q], i) => { g.fillStyle = ['#c3beb3', '#aaa498', '#d5d0c5'][i % 3]; g.beginPath(); g.ellipse(l + (i + .5) / c.stones.length * W, mix(sand + 3.4 * s, stone - 3 * s, row), (3.6 + q * 1.8) * s, (2.7 + q) * s, q * 3, 0, 7); g.fill(); g.stroke(); });
      rect(l, stone, W, 1.6 * s, '#6d7a82');
      for (let i = 0; i < 9; i++) rect(l + (i + .35) / 9 * W, stone, 2.4 * s, 1.6 * s, '#d9f1fa');
    }
    if (tool === 'rest') {      // the mud on the bottom
      const h = (3 + 6.2 * Math.log10(1 + a.sand + a.floc)) * s * ease((age - .9) / 1.6), sum = a.sand + a.floc > 1;
      if (sum) {
        g.beginPath(); g.moveTo(l, floor); g.lineTo(l, floor - h * .86);
        g.bezierCurveTo(l + W * .22, floor - h * 1.3, l + W * .5, floor - h * 1.15, l + W * .72, floor - h * .6); g.quadraticCurveTo(l + W * .9, floor - h * .25, r, floor - h * .2); g.lineTo(r, floor); g.closePath();
        g.fillStyle = rgb(tone(mud, light ? .8 : .72)); g.fill(); g.strokeStyle = rgb(tone(mud, light ? .62 : .5)); g.lineWidth = 1.2 * s; g.stroke();
      }
    }
    const wall = [mix(l, r, .35), mix(l, r, .66)];
    if (tool === 'germ') { rect(wall[0] - 2 * s, top, 4 * s, D * .8 + (full - top), '#d8d4c8'); rect(wall[1] - 2 * s, full + D * .2, 4 * s, D * .8, '#d8d4c8'); }

    // The way of one bit through the machine. p: 0 at the wall where it comes in, 1 where it goes out.
    const lane = (q, p) => {
      let y = mix(wy + 9 * s, floor - 9 * s, q.y);
      if (tool === 'germ') y = p < .35 ? mix(inY, floor - (5 + q.y * 14) * s, ease(p / .3)) : p < .66 ? mix(floor - (5 + q.y * 14) * s, full + (5 + q.y * 14) * s, ease((p - .35) / .31)) : mix(full + (5 + q.y * 14) * s, outY, ease((p - .7) / .3));
      else y = p < .2 ? mix(inY, y, ease(p / .2)) : p > .82 ? mix(y, outY, ease((p - .82) / .18)) : y;
      return [mix(l, r, p), clamp(y + Math.sin(t * 1.2 + q.z) * 2.2 * s, wy + 2 * s, floor - 2 * s), clamp(Math.min(p * 12, (1 - p) * 12), 0, 1)];
    };
    const speed = tool === 'clump' ? 1 / 8.5 : 1 / 7.5, group = [];
    for (const q of c.list) {
      const p = (q.o + t * speed) % 1;
      if (p > front) continue;
      let [px, py, al] = lane(q, p);
      if (q.kind === 'group') {
        const k = ease((p - .16) / .42), turnY = Math.sin(t * .9 + q.z) * 7 * s;
        group[q.g] = [px + Math.cos(t * .9 + q.z) * 5 * s * (1 - k * .4), clamp(py + turnY, wy + 7 * s, floor - 7 * s), k, al];
        if (k > .3) fluff(g, group[q.g][0], group[q.g][1], (3 + 3.2 * q.q + 1.6) * s * (.4 + .6 * k), q.z + t * .25, mud, al * ease((k - .3) / .6));
        continue;
      }
      if (q.g !== undefined && q.kind === 'fine') {      // tiny bits on their way into a clump
        const m = group[q.g];
        if (!m) continue;
        const far = mix(26, 3, m[2]) * s * (.3 + .7 * q.q);
        px = clamp(m[0] + Math.cos(q.z + t * .5) * far * 1.25, l + s, r - s); py = clamp(m[1] + Math.sin(q.z + t * .5) * far, wy + 2 * s, floor - 2 * s); al = m[3];
      }
      if (tool === 'rest' && (q.kind === 'sand' || q.kind === 'floc') && !(q.i % 13 === 12)) {      // down it goes
        const land = (q.kind === 'sand' ? .34 : .5) + q.e * .3, from = mix(wy + 5 * s, floor - 24 * s, q.y * .55), to = floor - (4 + 5 * q.q) * s;
        px = mix(l + 2 * s, r, Math.min(p, land)); py = p < .14 ? mix(inY, from, ease(p / .14)) : mix(from, to, clamp((p - .14) / (land - .14), 0, 1) ** 1.35); al = clamp(Math.min(p * 12, (land + .16 - p) * 9), 0, 1);
        if (!al) continue;
      }
      if (tool === 'filter') {      // the water goes down through the sand
        const goal = l + (.06 + .88 * q.q) * W, rests = q.kind === 'sand' || q.kind === 'floc' || (a.made && q.i % 9);
        const y = p < .3 ? mix(inY, mix(wy + 6 * s, bed - 8 * s, q.y), ease(p / .3)) : rests ? mix(mix(wy + 6 * s, bed - 8 * s, q.y), bed - (1 + q.e * 5) * s, ease((p - .3) / .35)) : mix(mix(wy + 6 * s, bed - 8 * s, q.y), floor - 6 * s, (p - .3) / .7);
        px = mix(l + 2 * s, goal, ease(p / .5)) + (rests || p < .8 ? 0 : (r - goal) * ease((p - .8) / .2)); py = y; al = rests ? clamp(Math.min(p * 12, (1 - p) * 5), 0, 1) : (py > bed && py < stone ? .45 : 1) * clamp(Math.min(p * 12, (1 - p) * 12), 0, 1);
      }
      if (tool === 'salt') {      // only water gets through the wall
        const stop = mix(l, r, .5) - 3 * s;
        if (px > stop - q.e * 7 * s) { const u = clamp((p - .46) / .5, 0, 1); px = stop - q.e * 7 * s - u * W * .22; py = mix(py, floor - 5 * s, ease(u)); al = clamp((1 - u) * 5, 0, 1); }
      }
      if (tool === 'air' && q.kind === 'bubble') { px = l + (.05 + .9 * q.q) * W; const u = (q.o + t * (.28 + .2 * q.e)) % 1; py = mix(floor - 6 * s, wy + 2 * s, u); al = clamp(Math.min(u * 10, (1 - u) * 10), 0, 1); }
      g.globalAlpha = al;
      if (q.kind === 'fine') { g.fillStyle = dark; g.beginPath(); g.arc(px, py, (.85 + q.e * .55) * s, 0, 7); g.fill(); }
      else if (q.kind === 'sand') { g.fillStyle = q.e > .5 ? rgb(tone(mud, .55)) : '#c79b5c'; g.strokeStyle = 'rgba(60,35,10,.5)'; g.lineWidth = .5 * s; g.beginPath(); g.ellipse(px, py, (1.7 + q.q * 1.3) * s, (1.4 + q.e) * s, q.z, 0, 7); g.fill(); g.stroke(); }
      else if (q.kind === 'floc') fluff(g, px, py, (4 + 3 * q.q) * s, q.z + t * .1, mud, al);
      else if (q.kind === 'salt') { g.save(); g.translate(px, py); g.rotate(q.z + t * .3); g.fillStyle = '#fff'; g.strokeStyle = '#7f9aa6'; g.lineWidth = .7 * s; g.fillRect(-2 * s, -2 * s, 4 * s, 4 * s); g.strokeRect(-2 * s, -2 * s, 4 * s, 4 * s); g.restore(); }
      else if (q.kind === 'spark') { const k = ease((p - .1) / .25); g.globalAlpha = al * k * .95; g.fillStyle = '#f4ee9a'; g.beginPath(); g.arc(px, py, (1 + q.e) * s, 0, 7); g.fill(); }
      else if (q.kind === 'bubble') { g.strokeStyle = 'rgba(255,255,255,.95)'; g.lineWidth = .9 * s; g.beginPath(); g.arc(px, py, (1.3 + q.e * 2) * s, 0, 7); g.stroke(); }
      g.globalAlpha = 1;
    }

    // In front of the bits.
    if (tool === 'salt') {
      const m = mix(l, r, .54), h = floor - full + 8 * s;
      rect(m - 5 * s, full - 8 * s, 10 * s, h, '#f3efe4'); g.fillStyle = '#7b8b94';
      for (let i = 0; i < Math.floor(h / (4.4 * s)); i++) for (let k = 0; k < 3; k++) g.fillRect(m - 3.4 * s + k * 2.900 * s, full - 5.600 * s + (i + (k % 2) * .5) * 4.4 * s, 1.1 * s, 1.1 * s);
      g.strokeStyle = '#fff'; g.lineWidth = 2 * s; g.lineCap = 'round'; g.lineJoin = 'round';
      for (let i = 0; i < 3; i++) { const y = mix(full, floor, .28 + i * .25), q = l + W * .27 + Math.sin(t * 3 + i) * 1.6 * s; g.beginPath(); g.moveTo(q - 9 * s, y); g.lineTo(q + 4 * s, y); g.moveTo(q, y - 4 * s); g.lineTo(q + 4.500 * s, y); g.lineTo(q, y + 4 * s); g.stroke(); }
    }
    g.strokeStyle = 'rgba(255,255,255,.85)'; g.lineWidth = 1.8 * s; g.beginPath();      // the surface
    for (let i = 0; i <= 12; i++) { const px = l + W * i / 12, py = wy + .9 * s + Math.sin(t * 2 + i * .9 + x * .05) * .8 * s; i ? g.lineTo(px, py) : g.moveTo(px, py); }
    g.stroke();
    g.restore();

    if (tool === 'screen') {
      const m = mix(l, r, .53);
      g.lineCap = 'round';
      for (let i = 0; i < 6; i++) { const px = m + (i - 1) * 3.9 * s; g.strokeStyle = '#4f5d66'; g.lineWidth = 2.3 * s; g.beginPath(); g.moveTo(px + 5 * s, top - 7 * s); g.lineTo(px - 5 * s, floor); g.stroke(); g.strokeStyle = '#b9c6cd'; g.lineWidth = .8 * s; g.beginPath(); g.moveTo(px + 4.500 * s, top - 7 * s); g.lineTo(px - 5.500 * s, floor); g.stroke(); }
      box(m - 1 * s, top - 11 * s, 27 * s, 6 * s, 1.500 * s, '#6d7c86'); box(m + 10 * s, top - 19 * s, 11 * s, 9 * s, 2 * s, '#e0a531');
      for (const q of c.leaves) {      // what it holds back
        const go = ease((age - .5 - q.i * .1) / 1.1), u = q.i / c.leaves.length, tx = m - (12 + (q.i * 5 % 3) * 9) * s - u * 5 * s, ty = mix(full + 3 * s, floor - 14 * s, u * .92);
        if (go > 0) leaf(g, mix(l + 4 * s, tx, go), mix(inY, ty, go) + Math.sin(t * 1.4 + q.z) * 1.5 * s, q.z + Math.sin(t + q.z) * .15, s * .95, a.trash ? [5, 2, 3, 5, 2][q.i % 5] : q.i % 5);
      }
    }
    if (tool === 'clump') {
      for (const [n, at] of [[0, .36], [1, .72]]) {
        const cx = mix(l, r, at), k = Math.cos(t * 1.3 + n * 1.2);
        rect(cx - 1.1 * s, top - 6 * s, 2.2 * s, floor - 10 * s - top + 6 * s, '#5c6870');
        for (let i = 0; i < 3; i++) { const y = mix(full + 14 * s, floor - 14 * s, i / 2), half = (2.500 + 11.5 * Math.abs(i % 2 ? Math.sin(t * 1.3 + n * 1.2) : k)) * s; box(cx - half, y - 2.6 * s, half * 2, 5.2 * s, 1.500 * s, '#dfe5e8', '#5c6870'); }
        box(cx - 7 * s, top - 14 * s, 14 * s, 10 * s, 2 * s, '#e0a531', '#8a6112');
      }
      // The powder that makes the bits stick.
      const d = l + 5 * s;
      g.lineWidth = s; box(d - 7 * s, top - 28 * s, 14 * s, 18 * s, 2.500 * s, '#fdfdfb', '#7f8a90'); rect(d - 5 * s, top - 22 * s, 10 * s, 10.500 * s, '#c5cdf2'); rect(d - 1.2 * s, top - 10 * s, 2.4 * s, 8 * s, '#7f8a90');
      for (let i = 0; i < 3; i++) { const u = (t * .9 + i / 3) % 1; g.globalAlpha = 1 - u * .4; g.fillStyle = '#e6eafc'; g.beginPath(); g.arc(d, mix(top - 2 * s, full + 10 * s, u * u), 1.700 * s, 0, 7); g.fill(); } g.globalAlpha = 1;
    }
    if (tool === 'rest') {      // it takes hours
      const cx = r - 13 * s, cy = top - 12 * s, turn = age < 3 ? age * 4.4 : 13.2 + (t % 60) * .1;
      g.lineWidth = 1.700 * s; g.fillStyle = '#fffdf6'; g.strokeStyle = '#4f5d66'; g.beginPath(); g.arc(cx, cy, 9.5 * s, 0, 7); g.fill(); g.stroke();
      g.lineCap = 'round'; g.beginPath(); g.moveTo(cx, cy); g.lineTo(cx + Math.sin(turn) * 6.6 * s, cy - Math.cos(turn) * 6.6 * s); g.moveTo(cx, cy); g.lineTo(cx + Math.sin(turn / 12) * 4.200 * s, cy - Math.cos(turn / 12) * 4.200 * s); g.stroke();
    }
    if (tool === 'germ') {
      const d = l + 8 * s;
      g.lineWidth = s; box(d - 8 * s, top - 28 * s, 16 * s, 18 * s, 2.500 * s, '#fdfdfb', '#7f8a90'); rect(d - 6 * s, top - 22 * s, 12 * s, 10.500 * s, '#e9e05c'); rect(d - 1.200 * s, top - 10 * s, 2.400 * s, 8 * s, '#7f8a90');
      for (let i = 0; i < 3; i++) { const u = (t * .8 + i / 3) % 1; g.globalAlpha = 1 - u * .4; g.fillStyle = '#f0e96a'; g.beginPath(); g.arc(d, mix(top - 2 * s, full + 8 * s, u * u), 1.900 * s, 0, 7); g.fill(); } g.globalAlpha = 1;
    }
    if (tool === 'salt') { box(l - 1 * s, top - 15 * s, 17 * s, 11 * s, 3 * s, '#e0a531', '#8a6112'); rect(l + 5 * s, top - 4 * s, 4 * s, 12 * s, '#7f8a90'); }
    if (tool === 'air') { box(l + 2 * s, top - 14 * s, 16 * s, 10 * s, 3 * s, '#e0a531', '#8a6112'); rect(l + 8 * s, top - 4 * s, 3 * s, floor - top, '#6d7a82'); rect(l + 8 * s, floor - 5 * s, W - 12 * s, 3 * s, '#6d7a82'); }

    // The rim, and the hole in the wall where the water comes in.
    rect(x, top - 3.200 * s, T, 5 * s, '#ece8dd'); rect(r, top - 3.200 * s, T, 5 * s, '#ece8dd');
    g.strokeStyle = '#7d786b'; g.lineWidth = s; g.beginPath(); g.moveTo(l, top - 3 * s); g.lineTo(l, floor); g.lineTo(r, floor); g.lineTo(r, top - 3 * s); g.stroke();
    g.beginPath(); g.moveTo(x, top - 3 * s); g.lineTo(x, bottom); g.lineTo(x + w, bottom); g.lineTo(x + w, top - 3 * s); g.stroke();
    const hole = c.first ? (c.far || 13) * s : T + .5 * s;
    if (!c.shut) { rect(x - hole, inY - 6.500 * s, hole + T + s, 13 * s, '#8b8678'); rect(x - hole - s, inY - 5 * s, hole + T + 2.500 * s, 10 * s, '#7cc6e4'); rect(x - hole - s, inY - 5 * s, hole + T + 2.500 * s, 10 * s, rgb(mud, ha)); }
    if (c.open) { rect(r - s, outY - 6.500 * s, T + 14 * s, 13 * s, '#8b8678'); rect(r - 2 * s, outY - 5 * s, T + 16 * s, 10 * s, '#7cc6e4'); rect(r - 2 * s, outY - 5 * s, T + 16 * s, 10 * s, rgb(mud, hb)); }
    g.restore();
  }

  // How cloudy the water is, on a plate below a machine: red is too cloudy, green is clear enough to drink.
  function plate(g, x, y, s, water, font = 'sans-serif', alpha = 1) {
    const v = cloud(water), text = ntu(water);
    g.save(); g.globalAlpha = alpha; g.font = `700 ${f1(13 * s)}px ${font}`; g.textAlign = 'center'; g.textBaseline = 'middle';
    const w = Math.max(26 * s, g.measureText(text).width + 14 * s);
    g.beginPath(); g.roundRect ? g.roundRect(x - w / 2, y - 9 * s, w, 18 * s, 9 * s) : g.rect(x - w / 2, y - 9 * s, w, 18 * s);
    g.fillStyle = v <= .3 ? '#1f7a3f' : v <= 1 ? '#f2b52b' : '#a83222'; g.fill(); g.lineWidth = 1.4 * s; g.strokeStyle = '#fff'; g.stroke();
    g.fillStyle = v > .3 && v <= 1 ? '#2a1c05' : '#fff'; g.fillText(text, x, y + .8 * s); g.restore();
  }

  // What you see in one drop under the microscope: a circle of radius R around x, y. gone: 0 to 1 while the germs die.
  function lens(g, x, y, R, s, mud, t, gone = 0) {
    const rnd = dice(4711), u = R / 44, light = Math.min(...mud) > 190;
    g.save(); g.beginPath(); g.arc(x, y, R, 0, 7); g.clip();
    const w = g.createRadialGradient(x - R * .3, y - R * .4, R * .1, x, y, R); w.addColorStop(0, '#f2fbff'); w.addColorStop(1, '#bfe6f5'); g.fillStyle = w; g.fillRect(x - R, y - R, 2 * R, 2 * R);
    g.fillStyle = rgb(mud, Math.min(.42, haze(s) * .55)); g.fillRect(x - R, y - R, 2 * R, 2 * R);
    const spot = (i, v) => { const a = rnd() * 6.28, d = Math.sqrt(rnd()) * R * .86, z = rnd() * 6.28; return [x + Math.cos(a) * d + Math.sin(t * v + z) * 3 * u, y + Math.sin(a) * d + Math.cos(t * v * 1.3 + z) * 3 * u, z]; };
    const n = Math.floor(Math.min(34, 15 * Math.log10(1 + s.fine)));
    for (let i = 0; i < 34; i++) { const [px, py] = spot(i, .5); if (i < n) { g.fillStyle = rgb(tone(mud, light ? .55 : .5), .9); g.beginPath(); g.arc(px, py, (1.3 + i % 3 * .5) * u, 0, 7); g.fill(); } }
    const m = Math.round(Math.min(9, 3.400 * Math.log10(1 + s.sand)));
    for (let i = 0; i < 9; i++) { const [px, py, z] = spot(i, .3); if (i < m) { g.fillStyle = i % 2 ? '#c79b5c' : rgb(tone(mud, .6)); g.strokeStyle = 'rgba(60,35,10,.6)'; g.lineWidth = u; g.beginPath(); for (let k = 0; k < 6; k++) { const a = z + k * 1.047, q = (4 + (k * 7 + i) % 3) * u; k ? g.lineTo(px + Math.cos(a) * q, py + Math.sin(a) * q) : g.moveTo(px + Math.cos(a) * q, py + Math.sin(a) * q); } g.closePath(); g.fill(); g.stroke(); } }
    const f = Math.round(Math.min(4, 2.2 * Math.log10(1 + s.floc)));
    for (let i = 0; i < 4; i++) { const [px, py, z] = spot(i, .25); if (i < f) fluff(g, px, py, (8 + i % 2 * 3) * u, z, mud, .95); }
    for (let i = 0; i < 7; i++) { const [px, py, z] = spot(i, .4); if (s.salt) { g.save(); g.translate(px, py); g.rotate(z + t * .2); g.fillStyle = '#fff'; g.strokeStyle = '#6f8b98'; g.lineWidth = 1.1 * u; g.fillRect(-3.4 * u, -3.4 * u, 6.8 * u, 6.8 * u); g.strokeRect(-3.4 * u, -3.4 * u, 6.8 * u, 6.8 * u); g.restore(); } }
    const alive = Math.round(s.germs * 10);
    for (let i = 0; i < 10; i++) {
      const [px, py, z] = spot(i, gone ? .2 : 1.5);
      if (i >= alive) continue;
      const k = clamp(gone * 2.2 - i * .12, 0, 1);
      if (k >= 1) continue;
      g.save(); g.translate(px, py + k * 6 * u); g.rotate(z + Math.sin(t * 2 + z) * .5 * (1 - k)); g.scale(u * (1 - k * .35), u * (1 - k * .35)); g.globalAlpha = 1 - k;
      g.lineCap = 'round'; g.lineWidth = 1.3;
      if (i % 3 === 0) {      // a rod with a tail
        g.strokeStyle = '#2c7a3c'; g.beginPath(); for (let q = 0; q <= 8; q++) g[q ? 'lineTo' : 'moveTo'](-7 - q * 1.5, Math.sin(q * 1.2 + t * 9) * 2.2 * (q / 8)); g.stroke();
        g.fillStyle = k ? '#b9c7b5' : '#6cc46f'; g.beginPath(); g.ellipse(0, 0, 7.5, 4, 0, 0, 7); g.fill(); g.stroke(); g.fillStyle = '#2c7a3c'; g.beginPath(); g.arc(3, -.8, 1, 0, 7); g.fill();
      } else if (i % 3 === 1) {      // a ball with spikes
        g.strokeStyle = '#8a2f7a'; for (let q = 0; q < 8; q++) { g.beginPath(); g.moveTo(Math.cos(q * .785) * 4, Math.sin(q * .785) * 4); g.lineTo(Math.cos(q * .785) * 7, Math.sin(q * .785) * 7); g.stroke(); }
        g.fillStyle = k ? '#d3bfd0' : '#d66cc0'; g.beginPath(); g.arc(0, 0, 4.6, 0, 7); g.fill(); g.stroke();
      } else {      // a slipper with little hairs
        g.strokeStyle = '#a5521c'; for (let q = -2; q < 3; q++) { g.beginPath(); g.moveTo(q * 2.6, -3.4); g.lineTo(q * 2.6 + Math.sin(t * 8 + q), -6); g.moveTo(q * 2.6, 3.4); g.lineTo(q * 2.6 + Math.sin(t * 8 + q), 6); g.stroke(); }
        g.fillStyle = k ? '#dccbb9' : '#f0944a'; g.beginPath(); g.ellipse(0, 0, 7, 3.900, 0, 0, 7); g.fill(); g.stroke();
      }
      g.restore();
    }
    if (s.big) leaf(g, x - R * .3, y + R * .5, -.5, 2.3 * u, 1);
    g.restore();
    g.lineWidth = 3.4 * u; g.strokeStyle = '#33424c'; g.beginPath(); g.arc(x, y, R - 1.700 * u, 0, 7); g.stroke();
    g.lineWidth = 1.2 * u; g.strokeStyle = 'rgba(255,255,255,.85)'; g.beginPath(); g.arc(x, y, R - 5 * u, 3.5, 4.500); g.stroke();
  }

  // ---------- The land around it ----------
  // Where everything is in a stage of W x H pixels: the source on the left, room for the machines, the town on the right.
  function plan(W, H, n = 6) {
    const big = W >= 880, s = big ? clamp(H / 350, .86, 1.2) : clamp(H / 300, .8, 1.02), G = Math.round(H * (big ? .475 : .5));
    let src = Math.round((big ? 150 : 92) * s), town = Math.round((big ? 300 : 226) * s), slot = big ? (W - src - town) / 6 : Math.max(104 * s, (W - src - town) / n);
    if (big && slot < 92) { slot = 92; }
    return { W, H, s, G, n, src, slot, town, top: G + 4 * s, bottom: H - 27 * s, total: src + slot * n + town };
  }
  const spot = (P, i) => ({ x: P.src + i * P.slot, w: P.slot, top: P.top, bottom: P.bottom, s: P.s, first: !i });

  const DEFS = (P, w) => `<defs><linearGradient id="wa-earth${P.id || ''}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#a87b4e"/><stop offset=".6" stop-color="#8d6240"/><stop offset="1" stop-color="#6f4a30"/></linearGradient>`
    + `<linearGradient id="wa-raw${P.id || ''}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="${rgb(tone(w.mud, 1.15), .15 + haze(start(w)) * .85)}"/><stop offset="1" stop-color="${rgb(tone(w.mud, Math.min(...w.mud) > 190 ? .9 : .76), .3 + haze(start(w)) * .7)}"/></linearGradient>`
    + `<linearGradient id="wa-blue" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#a6e0f3"/><stop offset="1" stop-color="#4fabd8"/></linearGradient>`
    + `<linearGradient id="wa-steel" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#eef3f5"/><stop offset=".55" stop-color="#cdd8de"/><stop offset="1" stop-color="#97a8b2"/></linearGradient>`
    + `<filter id="wa-pale" color-interpolation-filters="sRGB"><feColorMatrix type="saturate" values=".1"/><feComponentTransfer><feFuncR type="linear" slope=".6" intercept=".32"/><feFuncG type="linear" slope=".6" intercept=".32"/><feFuncB type="linear" slope=".6" intercept=".32"/></feComponentTransfer></filter></defs>`;

  const TREE = '<path d="M-1.600 0h3.200v-8h-3.200z" fill="#6b4a2c"/><path d="M-10-10C-14-18-8-24-4-23C-3-30 7-30 8-23C14-22 14-12 9-9C5-6-6-6-10-10Z" fill="#4f8a3a"/><path d="M-6-17C-5-23 4-25 7-20C3-21-2-20-6-17Z" fill="#7bb150"/>';
  const FIR = '<path d="M-1.200 0h2.400v-5h-2.400z" fill="#6b4a2c"/><path d="M0-34L8-19H4.500L11-9H5.500L13-3H-13L-5.500-9H-11L-4.500-19H-8Z" fill="#2f6b45"/><path d="M0-34L8-19H4.500L11-9H5.500L13-3H3Z" fill="#245537"/>';
  const REED = '<path d="M-5 0C-5-10-7-15-9-19M-1 0C-1-13 0-19 1-25M3 0C4-9 6-14 9-18" stroke="#5c8a3a" stroke-width="1.700" fill="none" stroke-linecap="round"/><path d="M1-25v-7M9-18l2-5" stroke="#7a4d22" stroke-width="3" stroke-linecap="round"/>';
  const at = (x, y, s, inner) => `<g transform="translate(${f1(x)} ${f1(y)}) scale(${f1(s * 100) / 100})">${inner}</g>`;

  // The source, cut open like the rest: 'river', 'lake', 'well', 'glacier', 'storm', 'sea' or 'mystery'.
  function source(P, w) {
    const { G, s, src, H } = P, y = G + 10 * s, x1 = src, k = w.id, deep = 82 * s;
    let back = '', front = '';
    const pool = `M-4 ${f1(y)}H${f1(x1)}V${f1(y + 34 * s)}C${f1(x1 - 14 * s)} ${f1(y + 44 * s)} ${f1(x1 * .62)} ${f1(y + deep)} ${f1(x1 * .3)} ${f1(y + deep * .97)}S-4 ${f1(y + deep * .9)}-4 ${f1(y + deep * .9)}Z`;
    if (k === 'well') {
      const x = x1 * .5, a = H - 62 * s;
      let dots = '';
      const rnd = dice(33);
      for (let i = 0; i < 90; i++) dots += `<circle cx="${f1(rnd() * (x1 + 6))}" cy="${f1(a + 6 * s + rnd() * 62 * s)}" r="${f1((2.2 + rnd() * 3.4) * s)}" fill="${rnd() < .5 ? '#d9cba8' : '#b7a67f'}"/>`;
      front = `<path d="M-4 ${f1(a)}C${f1(x1 * .3)} ${f1(a - 7 * s)} ${f1(x1 * .7)} ${f1(a + 6 * s)} ${f1(x1)} ${f1(a)}S${f1(x1 + 60 * s)} ${f1(a + 34 * s)} ${f1(x1 + 150 * s)} ${H}H-4Z" fill="#6fbfe0"/>${dots}`
        + `<path d="M${f1(x)} ${f1(a + 34 * s)}V${f1(G - 8 * s)}" stroke="#6d7a82" stroke-width="${f1(10 * s)}"/><path d="M${f1(x)} ${f1(a + 34 * s)}V${f1(G - 8 * s)}" stroke="#a6e0f3" stroke-width="${f1(5 * s)}"/><path d="M${f1(x)} ${f1(G + 35 * s)}H${f1(x1)}" stroke="#6d7a82" stroke-width="${f1(13 * s)}"/><path d="M${f1(x)} ${f1(G + 35 * s)}H${f1(x1)}" stroke="#a6e0f3" stroke-width="${f1(8 * s)}"/><path d="M${f1(x - 5 * s)} ${f1(a + 20 * s)}h${f1(10 * s)}M${f1(x - 5 * s)} ${f1(a + 27 * s)}h${f1(10 * s)}M${f1(x - 5 * s)} ${f1(a + 34 * s)}h${f1(10 * s)}" stroke="#34566a" stroke-width="${f1(1.500 * s)}"/>`
        + at(x, G - 3 * s, s, '<path d="M-20 0v-22h40v22z" fill="#d9b98a" stroke="#7d5f38"/><path d="M-25-21L0-38L25-21Z" fill="#b4552f" stroke="#6f2f17"/><path d="M-6 0v-14h12v14z" fill="#6b4a2c"/><path d="M11-15h5v5h-5zM-16-15h5v5h-5z" fill="#bfe3f2" stroke="#7d5f38" stroke-width=".8"/>');
      back = at(x1 * .12, G - 5 * s, s * 1.1, TREE) + at(x1 * .92, G - 6 * s, s * .95, TREE);
      return { back, front };
    }
    const face = k === 'sea' ? '#3f9fc0' : k === 'lake' || k === 'mystery' ? '#8cc7dc' : rgb(tone(w.mud, k === 'glacier' ? 1 : 1.35));
    front = `<path d="M-4 ${f1(G - 3 * s)}H${f1(x1 - 1)}V${f1(y)}H-4Z" fill="${face}"/><path d="${pool}" fill="#6fbfe0"/><path d="${pool}" fill="url(#wa-raw${P.id || ''})"/><path d="M-4 ${f1(y)}H${f1(x1)}" stroke="#fff" stroke-opacity=".7" stroke-width="${f1(1.800 * s)}"/>`;
    const bits = (n, seed, f) => { const rnd = dice(seed); let o = ''; for (let i = 0; i < n; i++) { const u = rnd(), v = rnd(); o += f(x1 * (.04 + .88 * u), y + (8 + v * 54 * (1 - Math.max(0, u - .55))) * s, rnd()); } return o; };
    const dark = rgb(tone(w.mud, Math.min(...w.mud) > 190 ? .6 : .5));
    front += bits(Math.round(clamp(20 * Math.log10(1 + w.fine + w.sand), 4, 58)), 91, (x, yy, q) => `<circle cx="${f1(x)}" cy="${f1(yy)}" r="${f1((.8 + q * (w.sand > 100 ? 1.900 : 1)) * s)}" fill="${dark}"/>`);
    if (w.salt) front += bits(12, 57, (x, yy, q) => `<path transform="translate(${f1(x)} ${f1(yy)}) rotate(${Math.round(q * 90)})" d="M${f1(-2 * s)} ${f1(-2 * s)}h${f1(4 * s)}v${f1(4 * s)}h${f1(-4 * s)}z" fill="#fff" stroke="#7f9aa6" stroke-width=".7"/>`);
    // Leaves and a branch on the water.
    if (w.big) front += at(x1 * .24, y - .5 * s, s, '<path d="M-15 0C-5 2 6 2 16-1M-2 1L5-8M7 1L13 7" stroke="#5b3d1e" stroke-width="3" fill="none" stroke-linecap="round"/>') + at(x1 * .56, y + 4 * s, s, '<path d="M-9 0Q-2-7 8 0Q-2 7-9 0Z" fill="#c8702a" stroke="#6f3a10" stroke-width=".8"/>') + at(x1 * .78, y + 12 * s, s, '<path transform="rotate(50)" d="M-9 0Q-2-7 8 0Q-2 7-9 0Z" fill="#7f9f36" stroke="#4d6118" stroke-width=".8"/>');
    if (k === 'river' || k === 'storm') { back = `<path d="M${f1(x1 * .1)} ${f1(G - 2 * s)}C${f1(x1 * .5)} ${f1(G - 9 * s)} ${f1(x1 * .5)} ${f1(G - 14 * s)} ${f1(x1 * .3)} ${f1(G - 19 * s)}S${f1(x1 * .5)} ${f1(G - 27 * s)} ${f1(x1 * .66)} ${f1(G - 29 * s)}C${f1(x1 * .56)} ${f1(G - 24 * s)} ${f1(x1 * .6)} ${f1(G - 21 * s)} ${f1(x1 * .72)} ${f1(G - 17 * s)}S${f1(x1 * .95)} ${f1(G - 9 * s)} ${f1(x1 * .9)} ${f1(G)}Z" fill="${rgb(tone(w.mud, 1.35))}"/>`; front += at(x1 * .93, y + 2 * s, s * .9, REED); }
    if (k === 'lake' || k === 'mystery') { back = `<path d="M-4 ${f1(G - 20 * s)}C${f1(x1 * .5)} ${f1(G - 23 * s)} ${f1(x1 * .9)} ${f1(G - 17 * s)} ${f1(x1 * 1.04)} ${f1(G - 2 * s)}H-4Z" fill="#8cc7dc"/><path d="M${f1(x1 * .1)} ${f1(G - 13 * s)}h${f1(26 * s)}M${f1(x1 * .42)} ${f1(G - 8 * s)}h${f1(30 * s)}" stroke="#e4f5fb" stroke-width="${f1(1.500 * s)}" stroke-linecap="round"/>`; front += at(x1 * .9, y + 2 * s, s * .9, REED) + (k === 'lake' ? at(x1 * .36, y + 40 * s, s, '<path d="M-13 0C-6-8 6-7 12 0C6 7-6 8-13 0Z" fill="#c9d3a0" stroke="#5f6b33"/><path d="M11 0l8-6v12z" fill="#aebc7a" stroke="#5f6b33"/><circle cx="-7" cy="-1" r="1.300" fill="#26300f"/>') : ''); }
    if (k === 'glacier') back = `<path d="M-4 ${f1(G - 2 * s)}V${f1(G - 104 * s)}L${f1(x1 * .16)} ${f1(G - 122 * s)}L${f1(x1 * .34)} ${f1(G - 92 * s)}L${f1(x1 * .5)} ${f1(G - 74 * s)}L${f1(x1 * .7)} ${f1(G - 40 * s)}L${f1(x1 * 1.02)} ${f1(G - 2 * s)}Z" fill="#7f93a3"/><path d="M-4 ${f1(G - 104 * s)}L${f1(x1 * .16)} ${f1(G - 122 * s)}L${f1(x1 * .34)} ${f1(G - 92 * s)}L${f1(x1 * .25)} ${f1(G - 84 * s)}L${f1(x1 * .16)} ${f1(G - 92 * s)}L${f1(x1 * .06)} ${f1(G - 82 * s)}L-4 ${f1(G - 90 * s)}Z" fill="#fff"/><path d="M${f1(x1 * .02)} ${f1(G - 76 * s)}C${f1(x1 * .2)} ${f1(G - 70 * s)} ${f1(x1 * .22)} ${f1(G - 48 * s)} ${f1(x1 * .36)} ${f1(G - 34 * s)}S${f1(x1 * .56)} ${f1(G - 14 * s)} ${f1(x1 * .56)} ${f1(G)}H-4V${f1(G - 74 * s)}Z" fill="#dff1f8"/><path d="M${f1(x1 * .1)} ${f1(G - 60 * s)}l${f1(12 * s)} ${f1(9 * s)}M${f1(x1 * .02)} ${f1(G - 42 * s)}l${f1(26 * s)} ${f1(14 * s)}M${f1(x1 * .06)} ${f1(G - 22 * s)}l${f1(34 * s)} ${f1(12 * s)}M${f1(x1 * .34)} ${f1(G - 24 * s)}l${f1(10 * s)} ${f1(9 * s)}" stroke="#8fc3da" stroke-width="${f1(2 * s)}" stroke-linecap="round"/>` + at(x1 * .9, G - 4 * s, s * .9, FIR);
    if (k === 'sea') back = `<path d="M-4 ${f1(G - 34 * s)}H${f1(x1 * .8)}C${f1(x1)} ${f1(G - 30 * s)} ${f1(x1 * 1.1)} ${f1(G - 12 * s)} ${f1(x1 * 1.16)} ${f1(G - 1 * s)}H-4Z" fill="#3f9fc0"/><path d="M${f1(x1 * .8)} ${f1(G - 34 * s)}C${f1(x1)} ${f1(G - 30 * s)} ${f1(x1 * 1.1)} ${f1(G - 12 * s)} ${f1(x1 * 1.16)} ${f1(G - 1 * s)}H${f1(x1 * 1.4)}C${f1(x1 * 1.3)} ${f1(G - 14 * s)} ${f1(x1 * 1.16)} ${f1(G - 28 * s)} ${f1(x1 * .8)} ${f1(G - 34 * s)}Z" fill="#efdcae"/><path d="M${f1(x1 * .06)} ${f1(G - 24 * s)}h${f1(22 * s)}M${f1(x1 * .46)} ${f1(G - 17 * s)}h${f1(30 * s)}M${f1(x1 * .16)} ${f1(G - 9 * s)}h${f1(34 * s)}" stroke="#bfe6f2" stroke-width="${f1(1.600 * s)}" stroke-linecap="round"/>` + at(x1 * .42, G - 27 * s, s, '<path d="M-13 0H13L8 7H-8Z" fill="#a5532c"/><path d="M0-1V-30L15-4Z" fill="#fff" stroke="#8a949b" stroke-width=".7"/><path d="M-2-3V-24L-11-4Z" fill="#f0b93a"/>');
    if (k === 'storm') { let rain = ''; const rnd = dice(9); for (let i = 0; i < 46; i++) rain += `M${f1(rnd() * x1 * 2.6)} ${f1(rnd() * (G - 26 * s))}l${f1(-4 * s)} ${f1(13 * s)}`; back += `<path class="wa-rain" d="${rain}" stroke="#dce8f0" stroke-width="${f1(1.400 * s)}" stroke-linecap="round" opacity=".8"/>` + at(x1 * .5, 30 * s, s * 1.15, '<path d="M-52 12C-66 10-64-9-48-9C-46-26-20-28-13-15C-4-29 24-27 26-9C44-11 48 11 32 12Z" fill="#59646f"/><path d="M-44 8C-52 2-42-6-34-2C-28-14-10-12-6-4C6-14 20-6 20 2C10-2 6 4 0 4C-14-4-22 6-44 8Z" fill="#7a8692"/>'); }
    return { back, front };
  }

  // The water tower. full: 0 to 1, or nothing (then CSS fills it: .wa-tank).
  function tower(x, G, s, full) {
    const h = 60 * s, w = 54 * s, top = G - 122 * s, base = G - 5 * s, fill = full === undefined ? '' : ` style="transform:none"`, lv = h * .74 * (full === undefined ? 1 : full);
    return `<g fill="none" stroke-linecap="round"><path d="M${f1(x - 19 * s)} ${f1(top + h)}L${f1(x - 26 * s)} ${f1(base)}M${f1(x + 19 * s)} ${f1(top + h)}L${f1(x + 26 * s)} ${f1(base)}M${f1(x - 8 * s)} ${f1(top + h)}L${f1(x - 11 * s)} ${f1(base - 3 * s)}M${f1(x + 8 * s)} ${f1(top + h)}L${f1(x + 11 * s)} ${f1(base - 3 * s)}" stroke="#7f929d" stroke-width="${f1(3.200 * s)}"/><path d="M${f1(x - 21 * s)} ${f1(top + h + 16 * s)}H${f1(x + 21 * s)}M${f1(x - 23.500 * s)} ${f1(top + h + 36 * s)}H${f1(x + 23.500 * s)}M${f1(x - 20 * s)} ${f1(top + h + 3 * s)}L${f1(x + 23 * s)} ${f1(top + h + 34 * s)}M${f1(x + 20 * s)} ${f1(top + h + 3 * s)}L${f1(x - 23 * s)} ${f1(top + h + 34 * s)}" stroke="#a9b9c2" stroke-width="${f1(1.500 * s)}"/></g>`
      + `<path d="M${f1(x)} ${f1(top + h - 4 * s)}V${f1(base + 6 * s)}" stroke="#6d7a82" stroke-width="${f1(8 * s)}"/><path class="wa-pipe" d="M${f1(x)} ${f1(top + h - 4 * s)}V${f1(base + 8 * s)}" stroke="${full === undefined ? '#c3ccd1' : '#7cc6e4'}" stroke-width="${f1(4.400 * s)}"/>`
      + `<path d="M${f1(x - w / 2)} ${f1(top + 12 * s)}V${f1(top + h - 10 * s)}C${f1(x - w / 2)} ${f1(top + h + 5 * s)} ${f1(x + w / 2)} ${f1(top + h + 5 * s)} ${f1(x + w / 2)} ${f1(top + h - 10 * s)}V${f1(top + 12 * s)}Z" fill="url(#wa-steel)" stroke="#6d7f8a" stroke-width="${f1(1.300 * s)}"/><path d="M${f1(x - w / 2 - 3 * s)} ${f1(top + 13 * s)}L${f1(x)} ${f1(top - 7 * s)}L${f1(x + w / 2 + 3 * s)} ${f1(top + 13 * s)}Z" fill="#3f7fb0" stroke="#28587f" stroke-width="${f1(1.300 * s)}" stroke-linejoin="round"/>`
      + `<path d="M${f1(x - w / 2 + 7 * s)} ${f1(top + 17 * s)}h${f1(w - 14 * s)}v${f1(h * .6)}q${f1(-w / 2 + 7 * s)} ${f1(9 * s)} ${f1(-w + 14 * s)} 0z" fill="#4c5a63"/><g class="wa-tank"${fill}><path d="M${f1(x - w / 2 + 7 * s)} ${f1(top + 17 * s + h * .6 - lv * .8)}h${f1(w - 14 * s)}V${f1(top + 17 * s + h * .6)}q${f1(-w / 2 + 7 * s)} ${f1(9 * s)} ${f1(-w + 14 * s)} 0z" fill="url(#wa-blue)"/><path d="M${f1(x - w / 2 + 7 * s)} ${f1(top + 17 * s + h * .6 - lv * .8)}h${f1(w - 14 * s)}" stroke="#fff" stroke-width="${f1(1.800 * s)}"/></g>`;
  }
  const HOUSES = [['apartment-building', .84, 122, 8], ['older-home', .43, 90, 9], ['single-family-house', .66, 104, 0]];
  const HOUSES_SMALL = [['apartment-building', .82, 96, 8], ['single-family-house', .53, 88, 0]];
  const PIPES = (P, x0) => { const { G, s, town } = P, big = town > 260 * s, tx = x0 + 42 * s, y = G + 34 * s; return { tx, y, d: `M${f1(tx)} ${f1(G + 4 * s)}V${f1(y)}H${f1(x0 + town * (big ? .86 : .82))}` + (big ? [.43, .66, .86] : [.53, .82]).map(u => `M${f1(x0 + town * u)} ${f1(y)}V${f1(G - 8 * s)}`).join('') }; };
  function town(P) {
    const { G, s, total, town: w } = P, x0 = total - w, list = w > 260 * s ? HOUSES : HOUSES_SMALL;
    return list.map(([name, u, size, up]) => { const a = size * s; return `<image href="/assets/worlds/modern/${name}-${a > 118 ? 480 : 240}.webp" x="${f1(Math.min(total - a - 1, x0 + w * u - a / 2))}" y="${f1(G - up * s - a * .9)}" width="${f1(a)}" height="${f1(a)}"/>`; }).join('')
      + `<image href="/assets/worlds/modern/people-3-256.webp" x="${f1(x0 + w * (w > 260 * s ? .235 : .3))}" y="${f1(G - 29 * s)}" width="${f1(33 * s)}" height="${f1(33 * s)}"/>`;
  }

  // The land without the machines. The town is pale until it has water (.wet on the stage shows its colors).
  function land(P, w, o = {}) {
    const { H, G, s, total, src, slot, n } = P, rnd = dice(77), src_ = o.sourceless ? { back: '', front: '' } : source(P, w), left = o.sourceless || w.id === 'well' ? -4 : src - 2, x0 = total - P.town, pipes = PIPES(P, x0);
    const hw = Math.max(620, H * 2.4), hh = hw * 533 / 1600;
    let hills = '';
    for (let i = 0, x = -hw * .12; x < total; i++, x += hw - 1) hills += `<image href="/assets/worlds/modern/horizon-${hw > 900 ? 1600 : 960}.webp" width="${f1(hw)}" height="${f1(hh)}" transform="translate(${f1(i % 2 ? x + hw : x)} ${f1(G - 7 * s - hh * .838)})${i % 2 ? ' scale(-1 1)' : ''}" preserveAspectRatio="none"/>`;
    let stones = '';
    for (let i = 0, m = Math.round(total * (H - G) / 2600 / s / s); i < m; i++) { const x = rnd() * total, yy = G + 14 * s + rnd() * (H - G - 14 * s), a = (2 + rnd() * 5) * s; stones += `<ellipse cx="${f1(x)}" cy="${f1(yy)}" rx="${f1(a)}" ry="${f1(a * .62)}" fill="${rnd() < .5 ? '#c4a279' : '#58402c'}" opacity=".55"/>`; }
    let out = DEFS(P, w) + `<g class="wa-far">${hills}</g><path d="M-4 ${f1(G - 12 * s)}C${f1(total * .3)} ${f1(G - 17 * s)} ${f1(total * .7)} ${f1(G - 9 * s)} ${total + 4} ${f1(G - 13 * s)}V${f1(G + 2)}H-4Z" fill="#8fb552"/>${src_.back}`
      + `<rect x="-4" y="${f1(G)}" width="${f1(total + 8)}" height="${f1(H - G + 4)}" fill="url(#wa-earth${P.id || ''})"/><path d="M-4 ${f1(H - 40 * s)}C${f1(total * .2)} ${f1(H - 58 * s)} ${f1(total * .4)} ${f1(H - 24 * s)} ${f1(total * .6)} ${f1(H - 40 * s)}S${f1(total * .9)} ${f1(H - 30 * s)} ${total + 4} ${f1(H - 46 * s)}V${H + 4}H-4Z" fill="#5d3f2a" opacity=".5"/>${stones}`
      + `<path d="M${f1(left)} ${f1(G + 1.500 * s)}H${total + 4}" stroke="#5f4026" stroke-width="${f1(7 * s)}"/><path d="M${f1(left)} ${f1(G - 1.500 * s)}H${total + 4}" stroke="#6f9f3c" stroke-width="${f1(4.500 * s)}"/><path d="M${f1(left)} ${f1(G - 3.600 * s)}H${total + 4}" stroke="#b3d06a" stroke-width="${f1(1.500 * s)}"/>${src_.front}`;
    // Room for the machines.
    if (!o.bare) for (let i = 0; i < n; i++) { const x = src + i * slot; out += `<g class="wa-slot" data-i="${i}"><rect x="${f1(x + 5 * s)}" y="${f1(P.top + 6 * s)}" width="${f1(slot - 10 * s)}" height="${f1(P.bottom - P.top - 6 * s)}" rx="${f1(8 * s)}" fill="#3b2817" fill-opacity=".34" stroke="#f3e3c4" stroke-width="${f1(1.800 * s)}" stroke-dasharray="${f1(7 * s)} ${f1(6 * s)}"/><path d="M${f1(x + slot / 2)} ${f1((P.top + P.bottom) / 2 - 9 * s)}v${f1(24 * s)}m${f1(-12 * s)} ${f1(-12 * s)}h${f1(24 * s)}" stroke="#f3e3c4" stroke-width="${f1(4 * s)}" stroke-linecap="round"/></g>`; }
    if (!o.bare) out += `<g class="wa-lead" fill="none"></g>`;
    const line = (cls, col, wd) => `<path class="${cls}" d="${pipes.d}" fill="none" stroke="${col}" stroke-width="${f1(wd * s)}" stroke-linejoin="round"/>`;
    if (!o.townless) out += line('', '#5f6b73', 7) + line('wa-pipe', '#c3ccd1', 4) + tower(pipes.tx, G, Math.min(s, (G - 5) / 131), o.full) + (o.wet ? town(P) : `<g class="wa-dry" filter="url(#wa-pale)">${town(P)}</g><g class="wa-wet">${town(P)}</g>`);
    return out;
  }
  // The pipe from the last machine to the water tower, across the places that stayed free.
  function lead(P, used) {
    const { s, G, total, town: w, src, slot } = P, x = src + used * slot - 5 * s, y = P.top + 31 * s, tx = total - w + 42 * s;
    return `<path d="M${f1(x)} ${f1(y)}H${f1(tx)}V${f1(G)}" stroke="#5f6b73" stroke-width="${f1(13 * s)}" stroke-linejoin="round"/><path class="wa-run" d="M${f1(x)} ${f1(y)}H${f1(tx)}V${f1(G)}" stroke="#7cc6e4" stroke-width="${f1(8 * s)}" stroke-linejoin="round" pathLength="100"/><path class="wa-shine" d="M${f1(x)} ${f1(y)}H${f1(tx)}V${f1(G)}" stroke="#e8f8fe" stroke-width="${f1(2 * s)}" stroke-dasharray="${f1(9 * s)} ${f1(14 * s)}"/>`;
  }

  // A glass of this water with a star behind it: how clear is it?
  function glass(s, mud, w = 44, id = 'g') {
    const a = Math.min(.96, haze(s) * 1.18), rnd = dice(17), light = Math.min(...mud) > 190;
    let bits = '';
    const dot = (n, r, fill) => { for (let i = 0; i < n; i++) bits += `<circle cx="${f1(9 + rnd() * 26)}" cy="${f1(17 + rnd() * 30)}" r="${r}" fill="${fill}"/>`; };
    dot(Math.round(Math.min(26, 9 * Math.log10(1 + s.fine))), .8, rgb(tone(mud, light ? .6 : .5))); dot(Math.round(Math.min(12, 5 * Math.log10(1 + s.sand))), 1.5, rgb(tone(mud, .5))); dot(Math.round(Math.min(9, 4 * Math.log10(1 + s.floc))), 2.7, rgb(tone(mud, light ? .74 : 1.2), .95));
    if (s.big) bits += '<path d="M12 18Q18 12 26 17Q18 22 12 18Z" fill="#7f9f36" stroke="#4d6118" stroke-width=".7"/><path d="M24 24L34 20" stroke="#5b3d1e" stroke-width="2" stroke-linecap="round"/>';
    return `<svg viewBox="0 0 44 54" width="${w}" height="${f1(w * 54 / 44)}" aria-hidden="true"><path d="M22 18l3.600 7.600 8.200 1-6 5.700 1.600 8.200-7.400-4.100-7.400 4.100 1.600-8.200-6-5.700 8.200-1z" fill="#e0372b"/><path d="M6.500 13L9.500 49.500Q9.700 51 11.500 51H32.500Q34.300 51 34.500 49.500L37.500 13Z" fill="#7cc6e4" fill-opacity=".3"/><path d="M6.500 13L9.500 49.500Q9.700 51 11.500 51H32.500Q34.300 51 34.500 49.500L37.500 13Z" fill="${rgb(mud, a)}"/>${bits}<path d="M5 3L9.200 50Q9.500 52.500 12 52.500H32Q34.500 52.500 34.800 50L39 3" fill="none" stroke="#5d7a88" stroke-width="2" stroke-linejoin="round"/><path d="M6.300 13H37.700" stroke="#fff" stroke-width="1.500" stroke-opacity=".9"/><path d="M10.500 17L13 45" stroke="#fff" stroke-width="2" stroke-opacity=".55" stroke-linecap="round"/></svg>`;
  }

  return { TOOLS, WATERS, start, use, done, cloud, cost, best, stars, mystery, ntu, haze, cell, paint, plate, lens, plan, spot, land, lead, tower, glass, source, dice, DEFS, rgb, tone };
})();
