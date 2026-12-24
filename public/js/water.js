// The clean water game (/play/clean-water/): put machines in a row until the water is clean enough to drink, for as few coins as
// you can. Every machine shows at once what it does with the water, and what stops it. The rules, the six waters and the
// drawings are in waterart.js.
(() => {
  'use strict';
  const box = document.querySelector('[data-water]'), A = window.WaterArt;
  if (!box || !A) return;
  const $ = s => box.querySelector(s), KEY = 'atlas.water', calm = matchMedia('(prefers-reduced-motion: reduce)');
  const stage = $('.wa-stage'), strip = $('.wa-land'), works = $('.wa-works'), lensBox = $('.wa-lens'), talk = $('.wa-talk'), say = $('.wa-say'), won = $('.wa-stars'), tools = $('.wa-tools'), end = $('.wa-done');
  const g = works.getContext('2d'), lg = lensBox.getContext('2d'), font = getComputedStyle(document.body).fontFamily;
  const T = JSON.parse(document.getElementById('water-data').textContent), LAST = A.WATERS.length - 1;
  const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
  let kept = {};
  try { const v = JSON.parse(localStorage.getItem(KEY)); if (v && typeof v === 'object' && !Array.isArray(v)) kept = v; } catch (e) {}
  if (!kept.done || typeof kept.done !== 'object' || Array.isArray(kept.done)) kept.done = {};      // id of a water => the cheapest plan so far
  const keep = () => { try { localStorage.setItem(KEY, JSON.stringify(kept)); } catch (e) {} };
  const run = (w, list) => { let s = A.start(w); const all = [s]; for (const t of list) { const u = Object.hasOwn(A.TOOLS, t) ? A.use(s, t) : { ok: false }; if (!u.ok) return null; all.push(s = u.s); } return all; };
  const mine = w => { const p = kept.done[w.id], r = Array.isArray(p) && p.length < 9 ? run(w, p) : null; return r && A.done(r.at(-1)) ? p : null; };
  const plural = (n, w) => n + ' ' + w + (n === 1 ? '' : 's');

  // id: 0 to 5, or 'any'. plan: the machines, states: the water before, between and after them, cells: how they are drawn.
  let id = 0, water, plan = [], states = [], cells = [], state = 'plan', goal = 0, P = null, cam = null, hand = null, seen, gone = 0, dies = 0, last = 0, on = true, low = false, timers = [];
  const clock = () => calm.matches ? 7.3 : performance.now() / 1000;
  const later = (f, ms) => timers.push(setTimeout(f, calm.matches ? Math.min(ms, 60) : ms));
  const hush = () => { timers.forEach(clearTimeout); timers = []; };

  // ---------- The picture ----------
  const sharp = (c, w, h) => { const d = Math.min(2, window.devicePixelRatio || 1); c.width = Math.round(w * d); c.height = Math.round(h * d); return d; };
  let dpr = 1, ldpr = 1, lsize = 0;
  function build() {
    const W = stage.clientWidth, H = stage.clientHeight;
    if (!W || !H) return;
    P = A.plan(W, H, Math.max(6, Math.min(8, plan.length + (state === 'won' || A.done(states.at(-1)) ? 0 : 1))));
    dpr = sharp(works, W, H); lsize = lensBox.clientWidth; ldpr = sharp(lensBox, lsize, lsize);
    strip.setAttribute('viewBox', `0 0 ${P.total} ${H}`); strip.setAttribute('width', P.total); strip.setAttribute('height', H);
    strip.innerHTML = A.land(P, water);
    cells.forEach(place);
    if (state === 'won') strip.querySelector('.wa-lead').innerHTML = A.lead(P, plan.length);
    cam = null;
    low = talk.offsetTop > H * .4;      // on small screens the guide stands on the numbers when the water is clean
    slots();
    draw();
  }
  const place = (c, i) => Object.assign(c, A.spot(P, i), { enter: i && cells[i - 1].tool === 'filter' ? 'low' : 'high' });
  const slots = () => strip.querySelectorAll('.wa-slot').forEach((s, i) => { s.classList.toggle('next', state === 'plan' && i === plan.length); s.style.visibility = i < plan.length ? 'hidden' : ''; });
  // On small screens the row is wider than the stage: look at the place for the next machine, and at the town when it has water.
  function aim() {
    const most = Math.max(0, P.total - P.W);
    if (hand !== null) return hand = Math.max(0, Math.min(most, hand));
    return state === 'won' ? most : Math.max(0, Math.min(most, P.src + (plan.length + .1) * P.slot - P.W * .56));
  }
  function draw() {
    if (!P) return;
    const t = clock(), to = aim();
    cam = cam === null || calm.matches || Math.abs(to - cam) < .4 ? to : cam + (to - cam) * (hand === null ? .09 : .5);
    strip.style.transform = `translate3d(${-cam}px,0,0)`;
    g.setTransform(dpr, 0, 0, dpr, 0, 0); g.clearRect(0, 0, P.W, P.H); g.translate(-cam, 0);
    const y = P.bottom + 13 * P.s;
    for (const c of cells) {
      c.age = calm.matches ? 99 : t - c.born;
      if (c.x + c.w < cam - 20 || c.x > cam + P.W + 40) continue;
      g.save();
      if (c.jam) g.translate(c.age < 1.1 ? Math.sin(c.age * 46) * 2.6 * P.s : 0, 0);
      A.paint(g, c, t);
      if (c.jam) stop(c);
      g.restore();
      if (!c.jam && !low) A.plate(g, c.x + c.w / 2, y, P.s, c.b, font, Math.max(0, Math.min(1, (c.age - 1.4) * 4)));
    }
    if (!low) A.plate(g, P.src * .52, y, P.s, states[0], font);
    if (dies) { gone = Math.min(1, (t - dies) / 1.7); if (calm.matches) gone = 1; }
    if (lsize < 9) return;      // on paper there is no lens
    lg.setTransform(ldpr, 0, 0, ldpr, 0, 0); lg.clearRect(0, 0, lsize, lsize);
    A.lens(lg, lsize / 2, lsize / 2, lsize / 2 - 1, seen, water.mud, t, gone);
  }
  function stop(c) {      // this machine can't work with this water
    const x = c.x + c.w / 2, y = (P.top + P.bottom) / 2 + 6 * P.s, r = Math.min(c.w * .27, 27 * P.s), k = Math.min(1, c.age * 5);
    g.fillStyle = 'rgba(200,36,26,.24)'; g.fillRect(c.x + 5 * P.s, P.top, c.w - 10 * P.s, P.bottom - P.top);
    g.translate(x, y); g.scale(k, k);
    g.beginPath(); g.arc(0, 0, r, 0, 7); g.fillStyle = '#c8241a'; g.fill(); g.lineWidth = 3 * P.s; g.strokeStyle = '#fff'; g.stroke();
    g.lineWidth = 5.5 * P.s; g.lineCap = 'round'; g.beginPath(); g.moveTo(-r * .4, -r * .4); g.lineTo(r * .4, r * .4); g.moveTo(r * .4, -r * .4); g.lineTo(-r * .4, r * .4); g.stroke();
  }
  function loop(ts) {
    if (calm.matches) return;
    requestAnimationFrame(loop);
    if (!on || document.hidden || ts - last < 30) return;      // about 30 pictures a second are enough
    last = ts;
    draw();
  }

  // ---------- Talking, and the test of the water ----------
  const star = n => [1, 2, 3].map(i => `<i class="${i <= n ? 'got' : ''}" style="--i:${i}"></i>`).join('');
  const speak = (text, stars) => { say.innerHTML = text; won.innerHTML = stars ? star(stars) : ''; won.hidden = !stars; };
  function test() {
    const c = A.cloud(seen), set = (n, text, ok) => { const li = $(`[data-t="${n}"]`); li.dataset.ok = ok ? 1 : 0; li.querySelector('b').textContent = text; li.querySelector('i').textContent = ok ? 'good' : 'not good yet'; };
    $('.wa-glass').innerHTML = A.glass(seen, water.mud, 44);
    set('cloud', A.ntu(seen), c <= .3);
    set('germs', seen.germs >= 1 ? 'many' : seen.germs >= .3 ? 'some' : seen.germs ? 'few' : 'none', !seen.germs);
    set('salt', seen.salt ? 'a lot' : 'none', !seen.salt);
  }
  // What changes with every machine.
  function show() {
    const c = A.cost(plan);
    $('.wa-sum b').textContent = c;
    $('.wa-sum span').textContent = c === 1 ? 'coin' : 'coins';
    $('[data-back]').disabled = $('[data-over]').disabled = !plan.length;
    $('.wa-list').innerHTML = plan.map((t, i) => `<li>${esc(T.tools[t])}: cloudiness ${A.ntu(states[i + 1])}</li>`).join('');
    slots();
  }
  function mode(s) {
    state = s;
    box.dataset.state = s;
    stage.classList.toggle('wet', s === 'won');
    tools.hidden = s === 'won';
    end.hidden = s !== 'won';
    low = talk.offsetTop > stage.clientHeight * .4;
    if (s !== 'won') { const l = strip.querySelector('.wa-lead'); if (l) l.innerHTML = ''; }
  }

  // ---------- Building ----------
  const draft = () => { if (id === 'any') return; if (plan.length) kept.draft = [id, plan]; else delete kept.draft; keep(); };
  function settle() {      // what still runs is finished at once
    hush();
    cells = cells.filter(c => !c.jam);
    cells.forEach(c => { c.born = -99; });
    seen = states.at(-1); dies = gone = 0;
  }
  function add(tool) {
    if (state === 'won') return;
    settle();
    if (A.done(states.at(-1))) return win();
    hand = null;
    const s = states.at(-1), i = plan.length;
    if (i > 7) { test(); return speak(T.full); }
    const u = A.use(s, tool), c = A.cell(tool, s, u.s, water.mud, i + 3);
    c.born = clock(); c.jam = !u.ok;
    cells.push(c);
    test();
    speak(T.say[u.why]);
    if (!u.ok) { place(c, i); draw(); return later(() => { settle(); draw(); }, calm.matches ? 60 : 1900); }
    plan.push(tool); states.push(u.s);
    draft();
    show();
    if (i + 1 >= P.n && i < 7 && !A.done(u.s)) { build(); cam = Math.max(0, aim() - P.slot); } else { place(c, i); draw(); }
    if (tool === 'germ') dies = clock() + .7;
    later(() => { seen = u.s; dies = gone = 0; test(); draw(); }, tool === 'germ' ? 2400 : 1500);
    if (A.done(u.s)) later(win, 2700);
  }
  function back() {
    settle();
    const from = state;
    if (!plan.length) return;
    if (from === 'won') mode('plan');
    plan.pop(); states.pop(); cells.pop();
    seen = states.at(-1); hand = null;
    draft(); test(); show(); build();
    speak(plan.length ? T.undone : T.hello[id] || T.any);
  }
  // A machine that this water did not need.
  function spare() {
    for (let i = 0; i < plan.length; i++) { const r = run(water, plan.filter((_, k) => k !== i)); if (r && A.done(r.at(-1))) return T.spare.replace('{m}', T.the[plan[i]]); }
    return T.other;
  }
  function win() {
    hush();
    const c = A.cost(plan), n = A.stars(c, goal), first = id !== 'any' && !mine(water), had = tools.contains(document.activeElement);
    seen = states.at(-1); dies = gone = 0; hand = null;
    mode('won');
    if (id !== 'any') {
      const old = mine(water);
      if (!old || c < A.cost(old)) kept.done[water.id] = plan.slice();
      delete kept.draft;
      keep();
      list();
    }
    test(); show();
    if (P.n > plan.length && P.n > 6) build(); else { strip.querySelector('.wa-lead').innerHTML = A.lead(P, plan.length); draw(); }
    speak('<b>' + T.clean + ' ' + plural(c, 'coin') + '.</b> ' + (n === 3 ? T.best : T.less.replace('{b}', goal) + ' ' + spare()), n);
    // What it is like in real life.
    const f = T.facts[id === 'any' ? 6 : id];
    $('.wa-fact').innerHTML = `<img src="${esc(f.img)}" alt="${esc(f.alt)}" width="${f.w}" height="${f.h}"><p><b>In real life</b>${esc(f.text)}${f.by ? `<small>${esc(f.by)}</small>` : ''}</p>`;
    const go = $('[data-next]');
    go.textContent = id === 'any' ? 'New mystery water' : id < LAST ? 'Next water' : 'Mystery water';
    $('[data-better]').hidden = n === 3;
    if (had) go.focus({ preventScroll: true });
    if (first && A.WATERS.every(mine)) $('.wa-all').hidden = false;
  }

  // ---------- The waters ----------
  function mini(w) {      // a small picture of where it comes from
    const Q = { id: '-' + w.id, G: 56, H: 100, s: .62, src: 162 }, s = A.source(Q, w);
    return `<svg viewBox="0 0 160 100" aria-hidden="true">${A.DEFS(Q, w)}<path d="M0 0H160V60H0z" fill="${w.id === 'storm' ? '#93a1aa' : '#b5dbef'}"/><path d="M0 44C26 34 48 40 74 34S130 28 160 38V60H0Z" fill="#7fa58a"/><path d="M0 50C40 42 90 54 160 45V62H0Z" fill="#8fb552"/>${s.back}<path d="M0 56H160V100H0z" fill="url(#wa-earth${Q.id})"/>${w.id === 'well' ? '<path d="M0 56H160" stroke="#6f9f3c" stroke-width="3"/>' : ''}${s.front}</svg>`;
  }
  function list() {
    $('.wa-waters').innerHTML = A.WATERS.map((w, i) => {
      const p = mine(w), n = p ? A.stars(A.cost(p), A.best(w).cost) : 0;
      return `<li><button type="button" data-water-n="${i}"${i === id ? ' aria-current="true"' : ''}>${mini(w)}<b>${i + 1}. ${esc(T.names[i])}</b><span class="wa-mini-stars" role="img" aria-label="${n ? plural(n, 'star') : 'not clean yet'}">${star(n)}</span></button></li>`;
    }).join('');
  }
  function open(next, move) {
    hush();
    id = next;
    water = id === 'any' ? A.mystery(Math.random) : A.WATERS[id];
    goal = A.best(water).cost;
    const d = kept.draft, old = id !== 'any' && Array.isArray(d) && d[0] === id && Array.isArray(d[1]) && d[1].length < 9 ? run(water, d[1]) : null;
    plan = old && !A.done(old.at(-1)) ? d[1].slice() : [];
    states = plan.length ? old : [A.start(water)];
    cells = plan.map((t, i) => Object.assign(A.cell(t, states[i], states[i + 1], water.mud, i + 3), { born: -99 }));
    seen = states.at(-1); dies = gone = 0; hand = null;
    stage.dataset.k = water.id;
    $('.wa-name span').textContent = id === 'any' ? 'Water' : `Water ${id + 1} of ${LAST + 1}`;
    $('.wa-name b').textContent = id === 'any' ? 'Mystery water' : T.names[id];
    $('[data-step="-1"]').disabled = id === 0;
    $('[data-step="1"]').disabled = id === LAST;
    $('.wa-name').classList.toggle('any', id === 'any');
    $('.wa-goal b').textContent = goal;
    speak(T.hello[id] || T.any);
    mode('plan');
    list(); test(); show(); build();
    if (move) box.scrollIntoView({ block: 'start', behavior: calm.matches ? 'auto' : 'smooth' });
  }

  box.addEventListener('click', e => {
    const b = e.target.closest('button');
    if (!b) return;
    const d = b.dataset;
    if (d.tool) add(d.tool);
    else if ('back' in d) back();
    else if ('better' in d) { settle(); mode('plan'); show(); build(); speak(spare()); tools.querySelector('button').focus({ preventScroll: true }); }
    else if ('over' in d) { delete kept.draft; keep(); open(id === 'any' ? 'any' : id); }
    else if ('next' in d) open(id === 'any' || id === LAST ? 'any' : id + 1, true);
    else if (d.step) open(id + +d.step);
    else if (d.waterN) open(+d.waterN, true);
    else if ('any' in d) open('any', true);
  });
  // A finger or the mouse can pull the row to the side where it is wider than the stage.
  let hold = null;
  stage.addEventListener('pointerdown', e => { if (P && P.total > P.W + 2 && !e.button && !e.target.closest('.wa-talk')) hold = { id: e.pointerId, x: e.clientX, cam }; });
  stage.addEventListener('pointermove', e => {
    if (!hold || e.pointerId !== hold.id || Math.abs(e.clientX - hold.x) < 5 && hand === null) return;
    if (!stage.hasPointerCapture(e.pointerId)) stage.setPointerCapture(e.pointerId);
    hand = hold.cam - (e.clientX - hold.x);
    if (calm.matches) draw();
  });
  ['pointerup', 'pointercancel'].forEach(n => stage.addEventListener(n, () => { hold = null; }));

  box.classList.add('on');
  // Where you were: the water with an unfinished row of machines, or the first one that is not clean yet.
  const todo = A.WATERS.findIndex(w => !mine(w)), d = kept.draft;
  open(Array.isArray(d) && Number.isInteger(d[0]) && A.WATERS[d[0]] ? d[0] : Math.max(0, todo));
  if (todo < 0) $('.wa-all').hidden = false;
  let wide = stage.clientWidth, tall = stage.clientHeight;
  if (window.ResizeObserver) new ResizeObserver(() => { if (stage.clientWidth === wide && stage.clientHeight === tall) return; wide = stage.clientWidth; tall = stage.clientHeight; build(); }).observe(stage);
  if (window.IntersectionObserver) new IntersectionObserver(l => { on = l.at(-1).isIntersecting; }).observe(stage);
  requestAnimationFrame(loop);
  calm.addEventListener?.('change', () => { build(); requestAnimationFrame(loop); });
})();
