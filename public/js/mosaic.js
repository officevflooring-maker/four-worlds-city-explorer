/* Make your own Roman mosaic (build/mosaicpage.php). A floor is a picture in the middle and a border around it; both are
   files with every tile in them (public/data/mosaic/, made by tools/make-mosaics.py). The colors are kept as one letter a tile. */
(async () => {
  'use strict';
  const root = document.querySelector('[data-mosaic]');
  if (!root) return;
  const SIZE = 1014, BAND = 182, STEP = 0.6;
  const LETTERS = '.wcyorpngbkea';   // links count the colors in this order: only add at the end
  const STONES = { w: ['#f3eee1', '#e9e1cd', '#f8f5ec'], c: ['#dcc797', '#cfb780', '#e6d5ac'], y: ['#dba63f', '#c99334', '#e6b757'], o: ['#c9743a', '#b8652f', '#d6874d'],
    r: ['#a93c2c', '#963124', '#b94c38'], p: ['#7a3b45', '#6b323c', '#8a4852'], n: ['#80593a', '#6f4b2f', '#8f6847'], g: ['#a29d94', '#918c83', '#b1aca3'],
    b: ['#31496a', '#283d5a', '#3d577b'], k: ['#2c2b2e', '#242327', '#39373b'], e: ['#55835a', '#48744d', '#64926a'], a: ['#5b9ab4', '#4c8aa5', '#6daac2'] };
  const MORTAR = '#b9ad97', BED = '#c9bfaa';
  const $ = (q) => root.querySelector(q), $$ = (q) => [...root.querySelectorAll(q)];
  const el = (n) => document.createElement(n), calm = matchMedia('(prefers-reduced-motion: reduce)');
  const stage = $('.mo-stage'), canvas = $('canvas'), mark = $('.mo-mark'), say = $('.mo-say'), undoB = $('[data-undo]');
  const names = { m: $$('[data-m]').map((b) => b.dataset.m), b: $$('[data-b]').map((b) => b.dataset.b) };
  const blanks = ['rows', 'rings', 'blank'];

  // ---------- The tiles ----------
  const files = {};
  async function file(name) {
    if (files[name]) return files[name];
    const answer = await fetch('/data/mosaic/' + name + '.json');
    if (!answer.ok) throw new Error(answer.status);
    const d = await answer.json(), s = d.p, num = (i) => { const c = s.charCodeAt(i); return c - (c > 92 ? 36 : 35); }, tiles = [];
    let at = 0;
    for (let i = 0; i < d.c.length; i++) {
      const n = +s[at], p = new Float32Array(n * 2);
      let x = num(at + 1) * 91 + num(at + 2), y = num(at + 3) * 91 + num(at + 4), mx = 0, my = 0;
      at += 5;
      for (let k = 0; k < n; k++) {
        if (k) { x += num(at) - 45; y += num(at + 1) - 45; at += 2; }
        p[k * 2] = x * STEP; p[k * 2 + 1] = y * STEP; mx += x * STEP / n; my += y * STEP / n;
      }
      tiles.push({ p, x: mx, y: my });
    }
    return (files[name] = { name, start: d.c, tiles });
  }

  let F = { m: '', b: '' }, T = [], col = [], split = 0, cells = [];   // the two files, all tiles, their colors, where the border begins
  const CELL = 26, SIDE = Math.ceil(SIZE / CELL);
  function put(m, b, colors) {
    F = { m: m.name, b: b.name }; split = m.tiles.length;
    T = m.tiles.map((t) => shift(t, BAND)).concat(b.tiles.map((t) => shift(t, 0)));
    col = [...(colors || m.start + b.start)];
    cells = Array.from({ length: SIDE * SIDE }, () => []);
    T.forEach((t, i) => {
      for (let r = Math.max(0, t.y0 / CELL | 0); r <= Math.min(SIDE - 1, t.y1 / CELL | 0); r++) for (let c = Math.max(0, t.x0 / CELL | 0); c <= Math.min(SIDE - 1, t.x1 / CELL | 0); c++) cells[r * SIDE + c].push(i);
    });
  }
  function shift(t, by) {
    const p = t.p.map((v) => v + by), n = p.length / 2, x = t.x + by, y = t.y + by, light = [];
    let x0 = 1e9, y0 = 1e9, x1 = -1e9, y1 = -1e9;
    for (let k = 0; k < n; k++) {
      const ax = p[k * 2], ay = p[k * 2 + 1], bx = p[(k * 2 + 2) % (n * 2)], by2 = p[(k * 2 + 3) % (n * 2)];
      x0 = Math.min(x0, ax); x1 = Math.max(x1, ax); y0 = Math.min(y0, ay); y1 = Math.max(y1, ay);
      let nx = by2 - ay, ny = ax - bx; const l = Math.hypot(nx, ny) || 1;
      if ((ax - x) * nx + (ay - y) * ny < 0) { nx = -nx; ny = -ny; }
      const lit = (-nx - ny) / l;
      light.push(lit > 0.35 ? 1 : lit < -0.35 ? -1 : 0);   // the sun stands at the top left
    }
    return { p, x, y, x0, y0, x1, y1, light };
  }
  function inside(p, x, y) {
    let on = false;
    for (let i = 0, j = p.length - 2; i < p.length; j = i, i += 2) if ((p[i + 1] > y) !== (p[j + 1] > y) && x < (p[j] - p[i]) * (y - p[i + 1]) / (p[j + 1] - p[i + 1]) + p[i]) on = !on;
    return on;
  }
  const around = (x, y) => (x < 0 || y < 0 || x >= SIZE || y >= SIZE ? [] : cells[(y / CELL | 0) * SIDE + (x / CELL | 0)]);
  // The tile at a spot, or the one next to it when the spot is a joint.
  function find(x, y) {
    let best = -1, near = 26;
    for (const i of around(x, y)) {
      if (inside(T[i].p, x, y)) return i;
      const d = Math.hypot(T[i].x - x, T[i].y - y);
      if (d < near) { near = d; best = i; }
    }
    return best;
  }
  let fold = 0;
  function partners(i) {
    if (i < 0) return [];
    if (!fold) return [i];
    const { x, y } = T[i], X = SIZE - x, Y = SIZE - y, all = [[x, y], [X, y]];
    if (fold > 2) all.push([x, Y], [X, Y]);
    if (fold > 4) all.push([y, x], [Y, x], [y, X], [Y, X]);
    return [...new Set(all.map(([a, b]) => find(a, b)).filter((k) => k >= 0))];
  }

  // ---------- Drawing ----------
  const rgb = (h) => [1, 3, 5].map((i) => parseInt(h.slice(i, i + 2), 16));
  const tones = { '.': Array(8).fill(BED) };
  for (const c in STONES) {
    const [a, b, d] = STONES[c].map(rgb);
    tones[c] = [[a, a, 0], [a, b, 0.5], [a, d, 0.5], [a, b, 0.9], [a, d, 0.9], [a, b, 0.25], [a, d, 0.25], [b, d, 0.5]].map(([p, q, u]) => 'rgb(' + p.map((v, i) => Math.round(v + (q[i] - v) * u)).join() + ')');
  }
  const tone = (i) => tones[col[i]][(Math.imul(i + 7, 2654435761) >>> 9) & 7];
  let grain;
  function stone(g) {   // the grain of the stone, the same for every tile
    if (!grain) {
      grain = el('canvas'); grain.width = grain.height = 192;
      const c = grain.getContext('2d'), d = c.createImageData(192, 192);
      let s = 9;
      for (let i = 0; i < d.data.length; i += 4) { s = (Math.imul(s, 1103515245) + 12345) >>> 0; const v = 128 + ((s >>> 16) % 78) - 39; d.data[i] = d.data[i + 1] = d.data[i + 2] = v; d.data[i + 3] = 74; }
      c.putImageData(d, 0, 0);
    }
    return g.createPattern(grain, 'repeat');
  }
  function shape(g, i, k) {
    const p = T[i].p;
    g.moveTo(p[0] * k, p[1] * k);
    for (let j = 2; j < p.length; j += 2) g.lineTo(p[j] * k, p[j + 1] * k);
    g.closePath();
  }
  function rims(g, list, k, side) {
    g.beginPath();
    for (const i of list) {
      if (col[i] === '.') continue;
      const { p, light } = T[i], n = light.length;
      for (let j = 0; j < n; j++) if (light[j] === side) { const e = (j + 1) % n; g.moveTo(p[j * 2] * k, p[j * 2 + 1] * k); g.lineTo(p[e * 2] * k, p[e * 2 + 1] * k); }
    }
    g.lineWidth = Math.max(0.8, 1.1 * k); g.lineCap = 'round';
    g.strokeStyle = side > 0 ? 'rgb(255 250 235 / .46)' : 'rgb(24 14 6 / .42)';
    g.stroke();
  }
  function tiles(g, list, k) {
    for (const i of list) { g.beginPath(); shape(g, i, k); g.fillStyle = tone(i); g.fill(); }
    g.beginPath(); for (const i of list) shape(g, i, k);
    g.globalCompositeOperation = 'overlay'; g.fillStyle = stone(g); g.fill(); g.globalCompositeOperation = 'source-over';
    rims(g, list, k, 1); rims(g, list, k, -1);
    g.beginPath(); let empty = false;
    for (const i of list) if (col[i] === '.') { shape(g, i, k); empty = true; }
    if (empty) { g.lineWidth = Math.max(0.7, 0.8 * k); g.strokeStyle = 'rgb(112 92 62 / .42)'; g.stroke(); }
  }
  function flat(g, px, list) {
    if (!list) { g.fillStyle = MORTAR; g.fillRect(0, 0, px, px); list = T.keys(); }
    tiles(g, [...list], px / SIZE);
  }
  // White tiles to color in, with a darker line where one color ends and the next begins (the same in build/mosaic.php).
  function lines(g, px) {
    const k = px / SIZE;
    g.fillStyle = '#fff'; g.fillRect(0, 0, px, px); g.lineJoin = g.lineCap = 'round';
    g.beginPath(); for (let i = 0; i < T.length; i++) shape(g, i, k);
    g.lineWidth = Math.max(0.6, 1.1 * k); g.strokeStyle = '#8d8475'; g.stroke();
    g.beginPath();
    for (let i = 0; i < T.length; i++) {
      const { p, x, y } = T[i];
      for (let j = 0; j < p.length; j += 2) {
        const ax = p[j], ay = p[j + 1], bx = p[(j + 2) % p.length], by = p[(j + 3) % p.length], l = Math.hypot(bx - ax, by - ay) || 1, mx = (ax + bx) / 2, my = (ay + by) / 2;
        let nx = (by - ay) / l, ny = (ax - bx) / l;
        if ((mx - x) * nx + (my - y) * ny < 0) { nx = -nx; ny = -ny; }
        let next; for (let far = 3; far < 10 && next === undefined; far += 2) next = around(mx + nx * far, my + ny * far).find((n) => inside(T[n].p, mx + nx * far, my + ny * far));   // over the joint
        if (next >= 0 && next !== i && LETTERS.indexOf(col[next]) < LETTERS.indexOf(col[i])) { g.moveTo(ax * k, ay * k); g.lineTo(bx * k, by * k); }
      }
    }
    g.lineWidth = Math.max(1.2, 3 * k); g.strokeStyle = '#3c352b'; g.stroke();
    g.lineWidth = 4 * k; g.strokeRect(2 * k, 2 * k, px - 4 * k, px - 4 * k);
  }
  // The room of a villa: the floor lies in it at a slant. [x, y] of the back corner, then how far a unit goes right and down.
  const ROOM = { x: 500, y: 420, a: 470 / SIZE, b: 235 / SIZE };
  const pics = {};
  const picture = (src) => pics[src] || (pics[src] = new Promise((ok, no) => { const i = new Image(); i.onload = () => ok(i); i.onerror = no; i.src = src; }));
  let room = null;
  async function furnish() {
    const d = stage.dataset, [walls, ...folk] = await Promise.all([picture(d.room), picture(d.woman), picture(d.boy)]);
    room = { walls, folk: [[folk[0], 724, 436, 206], [folk[1], 178, 558, 166]] };
  }
  function villa(g, px, floor) {
    const s = px / 1000, sky = g.createLinearGradient(0, 0, 0, px);
    sky.addColorStop(0, '#fbf5e6'); sky.addColorStop(1, '#ecdcb9');
    g.fillStyle = sky; g.fillRect(0, 0, px, px); g.imageSmoothingQuality = 'high';
    g.drawImage(room.walls, 0, 0, px, px);
    g.save(); g.setTransform(ROOM.a * s, ROOM.b * s, -ROOM.a * s, ROOM.b * s, ROOM.x * s, ROOM.y * s); g.drawImage(floor, 0, 0, SIZE, SIZE);
    const sun = g.createLinearGradient(0, 520, 640, 520); sun.addColorStop(0, 'rgb(255 246 214 / .34)'); sun.addColorStop(1, 'rgb(255 246 214 / 0)');   // through the open door
    g.fillStyle = sun; g.beginPath(); g.moveTo(0, 390); g.lineTo(640, 500); g.lineTo(640, 860); g.lineTo(0, 670); g.fill(); g.restore();
    for (const [who, x, y, w] of room.folk) {
      g.fillStyle = 'rgb(40 24 10 / .26)'; g.beginPath(); g.ellipse((x + w * 0.54) * s, (y + w * 0.94) * s, w * 0.25 * s, w * 0.075 * s, 0, 0, 7); g.fill();
      g.drawImage(who, x * s, y * s, w * s, w * s);
    }
  }

  const floor = el('canvas'), fg = floor.getContext('2d'), g = canvas.getContext('2d');
  let onScreen = 0, look = 'floor', tick = 0, dirty = new Set(), whole = true, ready = false;
  function render(target, px, view = look) {   // a whole new picture, for saving and printing
    const c = target.getContext('2d');
    if (view === 'lines') return lines(c, px);
    if (view === 'floor') return flat(c, px);
    const f = el('canvas'); f.width = f.height = slant(px); flat(f.getContext('2d'), f.width);
    villa(c, px, f);
  }
  function frame() {
    tick = 0;
    if (look === 'lines') { lines(g, canvas.width); whole = true; dirty.clear(); return; }
    if (whole) { flat(fg, floor.width); whole = false; } else if (dirty.size) flat(fg, floor.width, dirty);
    dirty.clear();
    if (look === 'villa' && room) villa(g, canvas.width, floor); else g.drawImage(floor, 0, 0, canvas.width, canvas.height);
  }
  function draw(all) { if (all) whole = true; if (!tick && !laying && ready) tick = requestAnimationFrame(frame); }
  const slant = (w) => Math.round(w * 0.8);   // the floor in the room is about half as wide as the picture: more dots would only flicker
  function fit() {   // as many dots as the screen shows
    const w = Math.round(Math.min(1400, stage.clientWidth * Math.min(3, devicePixelRatio || 1))), f = look === 'villa' ? slant(w) : w;
    if (!w || onScreen || (w === canvas.width && f === floor.width)) return;
    if (laying) stopLaying();
    canvas.width = canvas.height = w; floor.width = floor.height = f;
    whole = true; cancelAnimationFrame(tick); frame();
  }

  // ---------- A new pattern lays itself: first the figure, then the ground ----------
  let laying = 0;
  function stopLaying() { cancelAnimationFrame(laying); laying = 0; whole = true; }
  function lay(parts) {
    if (laying) stopLaying();
    if (!ready || calm.matches || look !== 'floor' || document.hidden) return draw(true);
    const mid = SIZE / 2, list = [];
    for (let i = 0; i < T.length; i++) if (col[i] !== '.' && parts.includes(i < split ? 'm' : 'b')) {
      const t = T[i], a = Math.atan2(t.y - mid, t.x - mid);
      list.push([i < split ? (col[i] === 'w' ? 0.5 : 0) + Math.hypot(t.x - mid, t.y - mid) / 920 * 0.9 : (a + Math.PI * 1.25) % (Math.PI * 2) / (Math.PI * 2), i]);
    }
    if (!list.length) return draw(true);
    list.sort((p, q) => p[0] - q[0]);
    const waiting = new Set(list.map((p) => p[1])), now = [...T.keys()].filter((i) => !waiting.has(i)), k = floor.width / SIZE, kept = col;
    fg.fillStyle = MORTAR; fg.fillRect(0, 0, floor.width, floor.width);
    if (now.length) tiles(fg, now, k);
    let done = 0, t0 = 0;
    const step = (t) => {
      t0 = t0 || t; const upto = Math.min(list.length, Math.ceil(list.length * (t - t0 + 30) / 950));
      if (col !== kept) { stopLaying(); return draw(true); }
      tiles(fg, list.slice(done, upto).map((p) => p[1]), k); done = upto;
      g.drawImage(floor, 0, 0, canvas.width, canvas.height);
      if (done < list.length) laying = requestAnimationFrame(step); else { laying = 0; draw(true); }
    };
    laying = requestAnimationFrame(step);
  }

  // ---------- What changes ----------
  let stoneNow = 'r', tool = 'lay', past = [];
  const keep = () => { past.push([F.m, F.b, col.join('')]); if (past.length > 60) past.shift(); };
  function save() { try { localStorage.setItem('atlas.mosaic', JSON.stringify(code())); } catch { /* no storage */ } }
  function show() {
    for (const [k, v] of [['m', F.m], ['b', F.b], ['c', stoneNow], ['tool', tool], ['fold', String(fold)], ['look', look]]) $$('[data-' + k + ']').forEach((b) => b.setAttribute('aria-pressed', b.dataset[k] === v));
    undoB.disabled = !past.length;
    let n = 0; for (const c of col) if (c !== '.') n++;
    $('.mo-count').textContent = n.toLocaleString('en-US') + (n === 1 ? ' tile' : ' tiles');
  }
  // colors: for every tile, or only for one part ('m' or 'b'): then the other part keeps what it has
  async function pick(m, b, colors, part, quiet) {
    let two;
    try { two = await Promise.all([file(m), file(b)]); } catch { return tell('That one did not load. Try again.'); }
    if (colors && colors.length !== two[0].start.length + two[1].start.length) colors = null;
    if (!quiet) keep();
    const old = col, cut = split;
    put(...two, colors);
    if (part === 'b') old.slice(0, cut).forEach((c, i) => { col[i] = c; });
    if (part === 'm') old.slice(cut).forEach((c, i) => { col[split + i] = c; });
    lay(part || 'mb');
    if (!quiet) save();
    show(); hint(cursor = -1);
  }
  function undo() {
    const last = past.pop();
    if (!last) return;
    if (last[0] === F.m && last[1] === F.b) { if (laying) stopLaying(); col = [...last[2]]; draw(true); save(); show(); } else pick(...last, '', true).then(save);
  }
  function lay1(i) {
    let any = false; const c = tool === 'out' ? '.' : stoneNow;
    for (const k of partners(i)) if (col[k] !== c) { col[k] = c; dirty.add(k); any = true; }
    if (any) { if (laying) stopLaying(); draw(); }
    return any;
  }
  function swap(i) {
    if (i < 0) return;
    const from = col[i], [a, z] = i < split ? [0, split] : [split, T.length];
    if (from === stoneNow) return tell(name(from) + ' already. Pick another stone.');
    keep(); if (laying) stopLaying();
    let n = 0;
    for (let k = a; k < z; k++) if (col[k] === from) { col[k] = stoneNow; n++; }
    draw(true); save(); show(); tell(n.toLocaleString('en-US') + (from === '.' ? ' new tiles.' : (n === 1 ? ' tile' : ' tiles') + ' swapped for ' + name(stoneNow).toLowerCase() + '.'));
  }
  const name = (c) => (c === '.' ? 'Empty' : $('[data-c="' + c + '"]').dataset.name);
  function tell(text) { say.textContent = text; }

  // ---------- Pointer and keys ----------
  function spot(e) {
    const r = canvas.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
    if (look !== 'villa') return [x * SIZE, y * SIZE];
    const u = (x * 1000 - ROOM.x) / ROOM.a, v = (y * 1000 - ROOM.y) / ROOM.b;
    return [(u + v) / 2, (v - u) / 2];
  }
  let held = null, cursor = -1;
  function hint(i) {   // a line around the tile that the next click changes
    mark.innerHTML = i < 0 ? '' : partners(i).map((k) => '<polygon points="' + [...T[k].p].map((v) => v.toFixed(1)).join(' ') + '"/>').join('');
  }
  canvas.addEventListener('pointerdown', (e) => {
    if (e.button || !T.length) return;
    cursor = -1; const i = find(...spot(e));
    if (look === 'lines') return tell('Print this one and color it in.');
    if (tool === 'swap') return swap(i);
    if (i < 0) return;
    keep(); held = { at: spot(e), id: e.pointerId, any: lay1(i) };
    try { canvas.setPointerCapture(e.pointerId); } catch { /* the pointer is gone */ }
  });
  canvas.addEventListener('pointermove', (e) => {
    if (held && held.id === e.pointerId) {
      for (const m of e.getCoalescedEvents?.().length ? e.getCoalescedEvents() : [e]) {
        const [x, y] = spot(m), [a, b] = held.at, n = Math.ceil(Math.hypot(x - a, y - b) / 7);
        for (let s = 1; s <= n; s++) { const i = find(a + (x - a) * s / n, b + (y - b) * s / n); if (i >= 0 && lay1(i)) held.any = true; }
        held.at = [x, y];
      }
    }
    if (e.pointerType === 'mouse' && look === 'floor') hint(find(...spot(e)));
  });
  const letGo = () => { if (!held) return; if (held.any) { save(); draw(true); } else past.pop(); held = null; show(); };
  for (const n of ['pointerup', 'lostpointercapture']) canvas.addEventListener(n, letGo);
  // the finger moves the page or zooms instead: what it laid on the way is taken back
  canvas.addEventListener('pointercancel', () => { const was = held && past.pop()?.[2]; held = null; if (was) [...was].forEach((c, i) => { if (col[i] !== c) { col[i] = c; dirty.add(i); } }); draw(); show(); });
  canvas.addEventListener('pointerleave', () => { if (cursor < 0) hint(-1); });
  canvas.addEventListener('keydown', (e) => {
    const way = { ArrowRight: [1, 0], ArrowLeft: [-1, 0], ArrowDown: [0, 1], ArrowUp: [0, -1] }[e.key];
    if (look === 'lines' || e.ctrlKey || e.metaKey || e.altKey) return;
    if (way) {
      e.preventDefault();
      if (cursor < 0) cursor = find(SIZE / 2, SIZE / 2);
      else {
        const t = T[cursor]; let best = -1, score = 1e9;
        for (let i = 0; i < T.length; i++) {
          const dx = T[i].x - t.x, dy = T[i].y - t.y, on = dx * way[0] + dy * way[1], off = Math.abs(dx * way[1]) + Math.abs(dy * way[0]);
          if (on > 5 && on + off * 2.2 < score) { score = on + off * 2.2; best = i; }
        }
        if (best >= 0) cursor = best;
      }
      hint(cursor); tell(name(col[cursor]) + ', ' + (cursor < split ? 'picture' : 'border') + '.');
    } else if ((e.key === ' ' || e.key === 'Enter') && cursor >= 0) {
      e.preventDefault();
      if (tool === 'swap') return swap(cursor);
      keep(); if (lay1(cursor)) { save(); tell(name(col[cursor]) + ' laid.'); } else past.pop();
      show(); hint(cursor);
    }
  });
  canvas.addEventListener('blur', () => { cursor = -1; hint(-1); });

  // ---------- Buttons ----------
  root.addEventListener('click', (e) => {
    const b = e.target.closest('button');
    if (!b) return;
    const d = b.dataset;
    if (d.c || d.tool) stage.classList.add('armed');
    if (d.c) { stoneNow = d.c; if (tool === 'out') tool = 'lay'; show(); tell(d.from); }
    else if (d.tool) { tool = d.tool; show(); tell({ lay: 'Tap or drag to lay ' + name(stoneNow).toLowerCase() + ' tiles.', swap: 'Tap a tile: every tile of that color turns ' + name(stoneNow).toLowerCase() + '.', out: 'Tap or drag to take tiles out.' }[tool]); }
    else if (d.fold) { fold = +d.fold; show(); tell(fold ? 'Now ' + fold + ' tiles at once, like in a mirror.' : 'One tile at a time.'); }
    else if (d.m) pick(d.m, F.b, null, 'm');
    else if (d.b) pick(F.m, d.b, null, 'b');
    else if (d.look) view(d.look);
    else if ('undo' in d) undo();
    else if ('again' in d) pick(F.m, F.b);
    else if ('mix' in d) mix();
    else if ('save' in d) download(b);
    else if ('print' in d) window.print();
    else if ('link' in d) link(b);
  });
  document.querySelectorAll('[data-floor]').forEach((b) => b.addEventListener('click', () => {
    const [m, n] = b.dataset.floor.split('-');
    root.scrollIntoView({ behavior: calm.matches ? 'auto' : 'smooth', block: 'start' });
    if (look !== 'floor') view('floor');
    pick(m, n);
  }));
  async function view(v) {
    if (laying) stopLaying();
    if (v === 'villa' && !room) try { await furnish(); } catch { return tell('The room did not load. Try again.'); }
    look = v; stage.dataset.on = v; hint(cursor = -1);
    fit(); draw(true); show();
  }

  // ---------- Surprise me: a picture, or a pattern that nobody has seen before ----------
  const any = (list) => list[Math.random() * list.length | 0];
  const PALETTES = ['kwr', 'bwya', 'rwyk', 'kwgb', 'nwoy', 'bwer', 'pwcn', 'kwab', 'ewyr', 'kcor'];
  async function mix() {
    const b = any(names.b.filter((n) => n !== 'blank' && n !== F.b));
    if (Math.random() < 0.5) return pick(any(names.m.filter((n) => !blanks.includes(n) && n !== F.m)), b);
    const m = any(['rows', 'rings']);
    let two; try { two = await Promise.all([file(m), file(b)]); } catch { return tell('That one did not load. Try again.'); }
    const c = any(PALETTES), n = c.length, half = 325, p = 2 + (Math.random() * 3 | 0), q = 1 + (Math.random() * 3 | 0), way = Math.random() * 4 | 0, petals = any([6, 8, 12]), bend = any([0, 1, 2]);
    const made = two[0].tiles.map((t) => {
      const dx = Math.abs(t.x - half), dy = Math.abs(t.y - half), x = Math.round(Math.max(dx, dy) / 26), y = Math.round(Math.min(dx, dy) / 26), r = Math.hypot(dx, dy) / 26;
      let v;
      if (m === 'rings' && r < 12.6) { const a = Math.atan2(t.y - half, t.x - half) / Math.PI / 2 * petals, u = Math.abs(((a % 1) + 1) % 1 - 0.5) * 2; v = Math.floor(r / p + u * (bend + 1)) + (r < 1.6 ? 1 : 0); }
      else if (m === 'rings') v = x + y;
      else v = [Math.floor((x + y) / p), Math.floor(x / p) + Math.floor(y / q), Math.floor(x * y / (p + 1)), Math.floor((x * x + y * y) / (p * 9))][way];
      return c[v % n];
    }).join('');
    pick(m, b, made + two[1].start);
  }

  // ---------- Links: the names of the two files, then what is different from them ----------
  const B64 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_';
  function code() {
    const start = files[F.m].start + files[F.b].start, now = col.map((c, i) => (c === start[i] ? 13 : LETTERS.indexOf(c)));   // 13: as in the file
    let end = now.length, out = '';
    while (end && now[end - 1] === 13) end--;
    for (let i = 0; i < end;) {
      let n = 1; while (i + n < end && now[i + n] === now[i] && n < 4095) n++;
      out += n < 4 ? B64[now[i] * 4 + n] : B64[now[i] * 4] + B64[n >> 6] + B64[n & 63];
      i += n;
    }
    return F.m + '-' + F.b + (out ? '-' + out : '');
  }
  async function open(text, quiet) {
    const [, m, b, more = ''] = /^([a-z]+)-([a-z]+)(?:-([\w-]*))?$/.exec(text || '') || [];
    if (!names.m.includes(m) || !names.b.includes(b)) return false;
    let two; try { two = await Promise.all([file(m), file(b)]); } catch { return false; }
    const colors = [...two[0].start + two[1].start];
    for (let i = 0, at = 0; i < more.length;) {
      const v = B64.indexOf(more[i++]), c = v >> 2;
      let n = v & 3; if (!n) { n = B64.indexOf(more[i]) * 64 + B64.indexOf(more[i + 1]); i += 2; }
      if (c < 13) for (let k = at; k < Math.min(colors.length, at + n); k++) colors[k] = LETTERS[c];
      at += n || 1;
    }
    await pick(m, b, colors.join(''), '', quiet);
    return true;
  }
  function note(b, text) { b.dataset.was ??= b.textContent; b.textContent = text; clearTimeout(b.tick); b.tick = setTimeout(() => { b.textContent = b.dataset.was; }, 2200); }
  async function link(b) {
    const url = location.origin + location.pathname + '#' + code();
    try {
      if (navigator.share && matchMedia('(pointer: coarse)').matches) { await navigator.share({ title: 'My Roman mosaic', url }); return; }
      await navigator.clipboard.writeText(url);
      note(b, 'Copied!');
    } catch (err) { if (err.name !== 'AbortError') window.prompt('Copy this link:', url); }
  }
  async function download(b) {
    b.disabled = true;
    try {
      const c = el('canvas'); c.width = c.height = 1600; render(c, 1600);
      const f = await new Promise((ok) => c.toBlob(ok, 'image/jpeg', 0.92)), a = el('a');
      a.href = URL.createObjectURL(f); a.download = 'my-roman-mosaic.jpg'; a.click();
      setTimeout(() => URL.revokeObjectURL(a.href), 5000);
    } catch { note(b, 'Try Print'); }
    b.disabled = false;
  }
  // on paper the picture is as sharp as the printer
  addEventListener('beforeprint', () => { if (!T.length) return; if (laying) stopLaying(); onScreen = canvas.width; canvas.width = canvas.height = 2000; render(canvas, 2000); });
  addEventListener('afterprint', () => { if (onScreen) { canvas.width = canvas.height = onScreen; onScreen = 0; whole = true; frame(); } });

  // ---------- Start: a floor from a link, the one from last time, or the first one ----------
  const linked = () => { try { return decodeURIComponent(location.hash.slice(1)); } catch { return ''; } };
  const arrived = () => { history.replaceState(null, '', location.pathname + location.search); save(); };
  let last = null; try { last = JSON.parse(localStorage.getItem('atlas.mosaic')); } catch { /* no storage */ }
  const own = typeof last === 'string' && await open(last, true), sent = linked(), came = sent && sent !== last && await open(sent, !own);   // a floor from a friend: Undo brings back your own
  if (came || (own && sent === last)) arrived();
  if (!own && !came && !(await open(root.dataset.mosaic, true))) return tell('The stones did not load. Reload the page to try again.');   // the picture on the page stays as it is
  ready = true; root.classList.add('on'); canvas.hidden = false;
  new ResizeObserver(fit).observe(stage); fit(); draw(true); show();
  if (own && came) tell('Undo brings back your own floor.');
  addEventListener('hashchange', async () => { if (await open(linked())) { arrived(); root.scrollIntoView({ block: 'start' }); } });
})();
