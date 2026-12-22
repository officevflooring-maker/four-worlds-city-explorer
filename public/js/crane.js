// The treadwheel crane on the crane pages. build/crane.php draws it and says what it counts with (data-crane).
// Hold the button (or the wheel, or the space bar): the walkers turn the wheel, the wheel winds up the rope, the load goes up.
// Over the wall the arm leans out by itself and sets the load down.
(() => {
  const box = document.querySelector('[data-crane]');
  if (!box) return;
  const C = JSON.parse(box.dataset.crane);
  const one = s => box.querySelector(s), all = s => [...box.querySelectorAll(s)];
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const [AX, AY] = C.axle, [FX, FY] = C.foot, [RX, RY] = C.reach;
  const STEP = .7;          // meters
  const CLEAR = 12;         // a load passes over the wall with this much room
  const walkB = one('.cr-walk'), sayP = one('.cr-say'), callP = one('.cr-call'), stepsB = one('.cr-steps b');
  const arm = one('.cr-arm'), hang = one('.cr-hang'), head = one('.cr-head'), block = one('.cr-block');
  const stay = all('.cr-stay'), hoist = all('.cr-hoist'), more = all('.cr-more'), twist = all('.cr-hoist.cr-twist, .cr-more.cr-twist');
  const wheels = all('.cr-wheel'), men = all('.cr-man'), pics = all('.cr-load'), layers = all('.cr-layer[data-layer]');
  const legs = men.map(m => [m.querySelectorAll('.cr-near'), m.querySelectorAll('.cr-far')]);
  const n0 = v => Math.round(v * 10) / 10;
  const kg = v => v.toLocaleString('en-US') + ' kg';

  let i, n = 1, k = 0, x, y, hook, phase, steps, turn = 0, stride = 0, climb = 8, wound = 0, held = false, holdUntil = 0, told = false, tried = 0, last = 0, frame = 0, tweens = [];

  const load = () => C.loads[i];
  const gain = (kk = k) => C.gain[kk] * (C.by === 'wheel' ? 1 : C.wheel);
  const pull = (nn = n, kk = k) => 50 * nn * gain(kk);
  const strong = () => pull() >= load()[1];
  const top = l => l[4] - CLEAR;                       // how high the lower edge has to come
  const best = C.loads.reduce((sum, l) => {
    let least = Infinity;
    for (const nn of [1, 2]) C.gain.forEach((g, kk) => { if (pull(nn, kk) >= l[1]) least = Math.min(least, nn * gain(kk)); });
    return sum + least * (C.floor - top(l)) / C.m / STEP;
  }, 0);

  // The arm leans so far that the rope hangs at x.
  function lean(at) {
    const a = Math.asin((at + 9 - FX) / Math.hypot(RX, RY)) - Math.atan2(RX, -RY);
    return [a, FX + RX * Math.cos(a) - RY * Math.sin(a), FY + RX * Math.sin(a) + RY * Math.cos(a)];
  }
  const set = (list, name, value) => list.forEach(el => el.setAttribute(name, value));

  function draw() {
    const [a, tx, ty] = lean(x), hx = tx - 9, p = C.by === 'wheel' ? 1 : C.gain[k];
    arm.setAttribute('transform', `translate(${FX} ${FY}) rotate(${n0(a * 180 / Math.PI)})`);
    set(stay, 'd', `M${n0(tx)} ${n0(ty)}L700 402`);
    const off = p === 1 ? [0] : p === 3 ? [-6, 0, 6] : [-8, -4, 0, 4, 8];
    const end = n0(p === 1 ? hook - 6 : hook - 26);
    set(hoist, 'd', `M${AX - 6} ${AY}L${n0(tx + 7)} ${n0(ty - 6)}A9.5 9.5 0 0 0 ${n0(hx + off[0])} ${n0(ty)}V${end}`);
    set(more, 'd', p === 1 ? 'M0 0' : off.slice(1).map(o => `M${n0(hx + o)} ${n0(ty)}V${end}`).join(''));
    set(twist, 'stroke-dashoffset', n0(-wound));
    hang.setAttribute('transform', `translate(${n0(hx)} ${n0(hook)})`);
    if (head) {
      head.style.display = block.style.display = p === 1 ? 'none' : '';
      head.setAttribute('transform', `translate(${n0(hx)} ${n0(ty)})`);
    }
    const w = C.by === 'wheel' ? k : 0, R = +wheels[w].dataset.r;
    wheels.forEach((el, j) => { el.style.display = j === w ? '' : 'none'; });
    wheels[w].querySelector('.cr-turn').setAttribute('transform', `rotate(${n0(-turn / (R - 5) * 180 / Math.PI)})`);
    men.forEach((el, j) => {
      el.style.display = j < n ? '' : 'none';
      if (j < n) stand(el, legs[j], R - 9.5, (climb - j * Math.min(24, 1100 / R)) * Math.PI / 180, stride + j * 2.1);
    });
  }
  // One walker on the inside of the rim, a radians up from the lowest point. Each foot follows the rim.
  function stand(el, [near, far], r, a, t) {
    const at = b => [AX - r * Math.sin(b), AY + r * Math.cos(b)], [X, Y] = at(a);
    el.setAttribute('transform', `translate(${n0(X)} ${n0(Y)})`);
    [[near, t], [far, t + Math.PI]].forEach(([paths, s]) => {
      s = (s % 6.2832 + 6.2832) % 6.2832;
      const fx = -9.5 * Math.cos(s), up = s > Math.PI ? 7 * Math.sin(s) : 0;
      const [px, py] = at(a - fx / r), [qx, qy] = at(a - (fx - 4.5) / r);
      const x1 = px - X, y1 = py - Y - 1 + up, hy = -24, d = Math.min(25, Math.hypot(x1, y1 - hy)), b = Math.sqrt(Math.max(0, 12.7 * 12.7 - d * d / 4));
      const ux = x1 / d, uy = (y1 - hy) / d;            // the knee bends forward, to the left
      set(paths, 'd', `M0 ${hy}L${n0(x1 / 2 - uy * b)} ${n0((hy + y1) / 2 + ux * b)}L${n0(x1)} ${n0(y1)}L${n0(qx - X)} ${n0(qy - Y - 1 + up)}`);
    });
  }

  const say = t => { if (sayP.textContent !== t) sayP.textContent = t; };
  function call(t) {
    callP.textContent = t;
    callP.classList.remove('on');
    void callP.offsetWidth;
    callP.classList.add('on');
  }
  function bars() {
    const most = Math.max(...C.loads.map(l => l[1])) * 1.1, [, weight] = load();
    const row = (el, v) => { el.querySelector('u').style.width = Math.min(100, v / most * 100) + '%'; el.querySelector('b').textContent = kg(v); };
    one('[data-name]').textContent = load()[0];
    row(one('.cr-bar-load'), weight);
    row(one('.cr-bar-pull'), pull());
    one('.cr-bar-pull').classList.toggle('ok', strong());
    all('[data-n]').forEach(b => b.setAttribute('aria-pressed', +b.dataset.n === n));
    all('[data-k]').forEach(b => b.setAttribute('aria-pressed', +b.dataset.k === k));
  }
  const idle = on => box.classList.toggle('idle', on);
  const show = j => pics.forEach((el, q) => { el.style.display = q === j ? '' : 'none'; });

  function tween(ms, step, then) { tweens.push({ from: performance.now(), ms: calm ? Math.min(ms, 120) : ms, step, then }); run(); }
  const ease = t => t < .5 ? 2 * t * t : 1 - (2 - 2 * t) ** 2 / 2;

  function start() {
    i = 0; steps = 0; tried = 0; told = false; tweens = [];
    layers.forEach(l => l.classList.remove('on'));
    box.classList.remove('done');
    one('.cr-next').hidden = true;
    walkB.textContent = 'Hold to walk';
    stepsB.textContent = '0';
    next();
  }
  // The load stands on the sledge.
  function next() {
    phase = 'ground'; idle(true); x = C.start; y = C.floor; hook = y - load()[5]; climb = 8;
    show(i);
    one('.cr-six').setAttribute('transform', `translate(0 ${load()[5] - 13})`);
    bars();
    say(`Load ${i + 1} of ${C.loads.length}`);
    draw();
  }
  function arrive() {
    const l = load(), from = y;
    phase = 'over';
    say('');
    tween(850, t => { x = C.start + (l[2] - C.start) * ease(t); }, () =>
      tween(420, t => { y = from + (l[3] - from) * ease(t); hook = y - l[5]; }, () => {
        layers[i].classList.add('on');
        show(-1);
        if (i === C.loads.length - 1) finish();
        const low = hook, away = lean(C.start)[2] + 70;
        tween(380, t => { hook = low + (away - low) * ease(t); }, () => tween(650, t => { x = l[2] + (C.start - l[2]) * ease(t); }, () => {
          if (phase === 'done') return;
          i++;
          const down = C.floor - load()[5];
          tween(480, t => { hook = away + (down - away) * ease(t); }, next);
        }));
      }));
  }
  function finish() {
    phase = 'done';
    held = false;
    box.classList.add('done');
    one('.cr-next').hidden = false;
    const s = Math.round(steps), b = Math.round(best);
    say(`${C.done} You walked ${s.toLocaleString('en-US')} steps. ` + (s <= b * 1.01 ? 'Nobody can do it with fewer!' : `It works with ${b.toLocaleString('en-US')}. Take only as much pull as you need.`));
    walkB.textContent = 'Build again';
  }

  function tick(now) {
    frame = 0;
    const dt = Math.min(.05, (now - last) / 1000 || .016);
    last = now;
    for (const t of tweens.slice()) {
      const part = Math.min(1, (now - t.from) / t.ms);
      t.step(part);
      if (part === 1) { tweens.splice(tweens.indexOf(t), 1); t.then && t.then(); }
    }
    const walking = (held || now < holdUntil) && (phase === 'ground' || phase === 'up');
    if (walking) {
      if (strong()) idle(false);
      if (strong()) {
        const l = load(), meters = Math.min(C.speed * dt, (y - top(l)) / C.m * gain());
        phase = 'up';
        steps += n * meters / STEP;
        stepsB.textContent = Math.round(steps).toLocaleString('en-US');
        const rise = meters / gain() * C.m;
        y -= rise; hook -= rise;
        wound += rise * (C.by === 'wheel' ? 1 : C.gain[k]);
        turn += 62 * dt; stride += 62 * dt * Math.PI / 19;
        climb += (12 + 24 * l[1] / pull() - climb) * Math.min(1, dt * 6);
        if (y <= top(l) + .01) arrive();
      } else {
        // The walkers climb, and the wheel does not move: they slip back down.
        tried += dt;
        const up = 8 + 30 * Math.abs(Math.sin(tried * 2.4));
        stride += (up - climb) * .16; climb = up;
        if (sayP.textContent !== C.heavy) { say(C.heavy); call('Too heavy!'); }
      }
    } else {
      tried = 0;
      if (phase === 'up' && !told && !held) { told = true; say(C.rest); }
      if (phase !== 'up' && Math.abs(climb - 8) > .3) climb += (8 - climb) * Math.min(1, dt * 7);
    }
    draw();
    if (walking || tweens.length || (phase !== 'up' && Math.abs(climb - 8) > .3)) run();
  }
  function run() { if (!frame) { last = performance.now(); frame = requestAnimationFrame(tick); } }

  function press(on) {
    if (on && phase === 'done') { if (!tweens.length) start(); return; }
    if (on === held) return;
    held = on;
    walkB.classList.toggle('on', on);
    if (on) holdUntil = performance.now() + 350;       // a short tap is a few steps too
    run();
  }
  for (const el of [walkB, ...wheels, ...men]) {
    el.addEventListener('pointerdown', e => {
      if (e.button) return;
      if (el === walkB) try { el.setPointerCapture(e.pointerId); } catch { /* the finger is gone already */ }
      press(true);
    });
  }
  for (const ev of ['pointerup', 'pointercancel', 'blur']) addEventListener(ev, () => press(false));
  walkB.addEventListener('contextmenu', e => e.preventDefault());
  walkB.addEventListener('keydown', e => { if (e.key === ' ' || e.key === 'Enter') { e.preventDefault(); if (!e.repeat) press(true); } });
  walkB.addEventListener('keyup', e => { if (e.key === ' ' || e.key === 'Enter') { e.preventDefault(); press(false); } });
  walkB.addEventListener('blur', () => press(false));
  walkB.addEventListener('click', e => { if (e.detail === 0) { press(true); holdUntil = performance.now() + 900; press(false); } });   // screen readers and voice control

  box.addEventListener('click', e => {
    const b = e.target.closest('.cr-pick');
    if (!b || phase === 'done') return;
    if (b.dataset.n) n = +b.dataset.n;
    else if (+b.dataset.k !== k) {
      const kk = +b.dataset.k;
      if (phase === 'up') {                            // the load goes back to the ground first
        const from = y;
        phase = 'down';
        tween(500, t => { y = from + (C.floor - from) * ease(t); hook = y - load()[5]; }, () => { k = kk; next(); });
        return;
      }
      k = kk;
    }
    bars();
    if (sayP.textContent === C.heavy) say(strong() ? 'That is enough. Walk!' : C.heavy);
    draw();
  });

  one('.cr-play').hidden = false;
  box.classList.add('on');
  start();
})();
