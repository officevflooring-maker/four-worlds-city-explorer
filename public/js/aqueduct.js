// The aqueduct game (/play/aqueduct/): bring the water from the spring to the city. Pull the posts of the channel up and
// down, or draw it across the land. The land decides what gets built: a ditch, a bridge of arches or a tunnel. Then open
// the gate and see how far the water runs. The rules, the lands and the drawing are in aqueductart.js.
(() => {
  'use strict';
  const box = document.querySelector('[data-aqueduct]'), A = window.Aqueduct;
  if (!box || !A) return;
  const $ = s => box.querySelector(s), KEY = 'atlas.aqueduct', calm = matchMedia('(prefers-reduced-motion: reduce)');
  const stage = $('.aq-stage'), svg = $('.aq-pic'), rods = $('.aq-posts'), say = $('.aq-say'), talk = $('.aq-talk'), fact = $('.aq-fact'), won = $('.aq-stars');
  const T = JSON.parse(document.getElementById('aqueduct-data').textContent);
  const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
  let kept = {};
  try { const v = JSON.parse(localStorage.getItem(KEY)); if (v && typeof v === 'object' && !Array.isArray(v)) kept = v; } catch (e) {}
  if (!kept.lands || typeof kept.lands !== 'object' || Array.isArray(kept.lands)) kept.lands = {};      // number of a land => [weeks, stars, heights]
  const keep = () => { try { localStorage.setItem(KEY, JSON.stringify(kept)); } catch (e) {} };
  // The best plan of one of the eight lands, if what is saved still fits it.
  const mine = i => { const v = kept.lands[i], L = A.LANDS[i]; return Array.isArray(v) && Array.isArray(v[2]) && v[2].length === L.g.length && v[2].every(Number.isFinite) && v[2][0] === L.g[0] && v[2].at(-1) === L.end && !A.faults(v[2]).some(Boolean) ? { weeks: A.weeks(L, v[2]), h: v[2] } : null; };

  let id = 0, land, h, P, goal, sel = 1, tags = !!kept.tags, state = 'plan', at = 0, clock = 0, timers = [];      // state: plan, run, stuck, won
  const layer = {};
  const later = (f, ms) => timers.push(setTimeout(f, ms));
  const hush = () => { timers.forEach(clearTimeout); timers = []; cancelAnimationFrame(clock); };

  // ---------- The picture ----------
  function build() {
    const W = stage.clientWidth, H = stage.clientHeight;
    if (!W || !H) return;
    // On a phone the engineer talks above the land, else beside it.
    P = A.plan(land, A.size(W, H, talk.offsetWidth > W * .8 ? talk.offsetTop + Math.max(talk.offsetHeight, W < 400 ? 92 : 74) + 15 : W >= 700 ? 74 : 34));
    svg.setAttribute('viewBox', `0 0 ${W} ${H}`);
    svg.innerHTML = A.DEFS(P) + Object.keys(A.LAYERS).map(n => `<g data-n="${n}">${A.LAYERS[n](P, h)}</g>`).join('') + '<g data-n="splash"></g><g data-n="tags"></g>';
    svg.querySelectorAll('[data-n]').forEach(g => { layer[g.dataset.n] = g; });
    rods.innerHTML = '';
    for (let k = 1; k < P.N; k++) {
      const b = document.createElement('button');
      b.type = 'button';
      b.className = 'aq-knob';
      b.dataset.k = k;
      b.innerHTML = `<i>${k}</i>`;
      b.setAttribute('role', 'slider');
      b.setAttribute('aria-orientation', 'vertical');
      b.setAttribute('aria-label', 'Post ' + k);
      b.setAttribute('aria-valuemin', 0);
      b.setAttribute('aria-valuemax', 24);
      b.style.width = Math.min(44, P.cw) + 'px';
      rods.append(b);
    }
    // The card with the fact stands where the ground is high, so that it hides no bridge.
    if (W >= 700) {
      let best = [0, 1e9];
      for (let x = 14; x < W - P.right - 390; x += 24) { let low = 0; for (let q = x; q < x + 380; q += 20) low = Math.max(low, P.gy(q)); if (low < best[1] - 12) best = [x, low]; }
      fact.style.left = best[0] + 'px';
    } else fact.style.left = '';
    show();
  }
  const words = d => d > 1 ? `arches, ${d} steps high` : d < -1 ? `tunnel, ${-d} steps deep` : 'ditch';
  const plural = (n, w) => n + ' ' + w + (n === 1 ? '' : 's');
  // What changes with every pull at a post.
  function show() {
    if (!P) return;
    for (const n of ['bridge', 'pipe']) layer[n].innerHTML = A.LAYERS[n](P, h);
    rods.querySelectorAll('.aq-knob').forEach(b => {
      const k = +b.dataset.k, d = h[k - 1] - h[k];
      b.style.transform = `translate(${(P.X(k) - Math.min(44, P.cw) / 2).toFixed(1)}px, ${(P.Y(h[k]) - 22).toFixed(1)}px)`;
      b.classList.toggle('on', k === sel);
      b.tabIndex = k === sel ? 0 : -1;
      b.setAttribute('aria-valuenow', h[k]);
      b.setAttribute('aria-valuetext', `height ${h[k]}, ${words(h[k] - land.g[k])}, ${d < 0 ? plural(-d, 'step') + ' up' : d ? plural(d, 'step') + ' down' : 'flat'} from ${k > 1 ? 'post ' + (k - 1) : 'the spring'}`);
    });
    let t = '';
    if (tags && state !== 'won' && state !== 'run') A.faults(h).forEach((bad, k) => {
      if (!k) return;
      const d = h[k - 1] - h[k], x = P.X(k - .5), a = P.Y(h[k - 1]), b = P.Y(h[k]), r = Math.min(11, P.cw * .36), y = P.cw > 60 ? (a + b) / 2 - P.pipe * .5 - 13 : Math.min(a, b) - 24;      // on phones above both posts
      t += `<g class="aq-tag${bad ? ' bad' : ''}" transform="translate(${x.toFixed(1)} ${y.toFixed(1)})"><circle r="${r.toFixed(1)}"/>` + (bad === 'up' ? '<path d="M0 4.500V-4M-4-.5L0-4.500L4-.5"/>' : `<text y="${(r * .42).toFixed(1)}" font-size="${(r * 1.25).toFixed(1)}">${d}</text>`) + '</g>';
    });
    layer.tags.innerHTML = t;
    layer.splash.innerHTML = '';
    const d = h[sel] - land.g[sel], w = A.weeks(land, h);
    $('.aq-now b').textContent = 'Post ' + sel;
    $('.aq-now span').textContent = A.kind(d) + ', ' + plural(A.work(d), 'week');
    $('.aq-now i').className = 'aq-' + A.kind(d);
    $('[data-up]').disabled = h[sel] >= 24;
    $('[data-down]').disabled = h[sel] <= 0;
    $('.aq-weeks').textContent = w;
    $('.aq-weeks-w').textContent = (w === 1 ? 'week' : 'weeks') + ' of work';
  }
  const flow = far => { const d = far ? A.water(P, h, far) : ''; layer.water.querySelectorAll('path').forEach(p => p.setAttribute('d', d)); };

  // ---------- Talking ----------
  const speak = (text, stars) => { say.innerHTML = text; talk.classList.toggle('with-stars', !!stars); won.innerHTML = stars ? star(stars) : ''; won.hidden = !stars; };
  const star = n => [1, 2, 3].map(i => `<i class="${i <= n ? 'got' : ''}" style="--i:${i}"></i>`).join('');
  const mode = s => {
    state = s;
    box.dataset.state = s;
    box.classList.toggle('wet', s === 'won');
    const go = $('[data-open]');
    go.textContent = s === 'won' ? (id < 7 && typeof id === 'number' && id >= 0 ? 'Next land' : 'New land') : s === 'run' ? 'Stop' : 'Open the gate';
    go.classList.toggle('next', s === 'won');
  };

  // ---------- Pulling, drawing, keys ----------
  const height = y => Math.max(0, Math.min(24, Math.round((P.H - P.bottom - y) / P.u)));
  function edit() {
    if (state !== 'plan') { hush(); const from = state; mode('plan'); flow(0); fact.hidden = true; if (from === 'won') speak(T.better); }
  }
  function set(k, v) {
    if (k < 1 || k >= P.N) return;
    v = Math.max(0, Math.min(24, v));
    if (h[k] === v && sel === k && state === 'plan') return;
    edit();
    sel = k;
    if (h[k] !== v) { h[k] = v; kept.draft = [id, h]; keep(); }
    show();
  }
  let hold = null;      // the finger or the mouse: which post it pulls, or null while it draws
  const spot = e => { const r = stage.getBoundingClientRect(); return [e.clientX - r.left, e.clientY - r.top]; };
  const near = x => Math.max(1, Math.min(P.N - 1, Math.round((x - P.left) / P.cw)));
  stage.addEventListener('pointerdown', e => {
    if (!P || e.button || e.target.closest('.aq-talk, .aq-fact')) return;
    const [x, y] = spot(e), knob = e.target.closest('.aq-knob');
    if (!knob && (x < P.left - P.cw * .5 || x > P.X(P.N) + P.cw * .4)) return;
    hold = { id: e.pointerId, x, y, k: knob ? +knob.dataset.k : 0, from: knob ? h[+knob.dataset.k] : 0, moved: false, last: null, was: h.slice(), touch: e.pointerType === 'touch' };
    if (knob) { set(hold.k, h[hold.k]); knob.focus({ preventScroll: true }); }
    if (knob || !hold.touch) { stage.setPointerCapture(e.pointerId); if (!knob) e.preventDefault(); }
  });
  stage.addEventListener('pointermove', e => {
    if (!hold || e.pointerId !== hold.id) return;
    const [x, y] = spot(e);
    if (!hold.moved && Math.hypot(x - hold.x, y - hold.y) < (hold.k ? 3 : 7)) return;
    // A finger that goes up or down over the land scrolls the page.
    if (!hold.moved && !hold.k && hold.touch && Math.abs(y - hold.y) > Math.abs(x - hold.x)) { hold = null; return; }
    hold.moved = true;
    // A post follows the hand up and down; a hand that goes sideways draws.
    if (hold.k && Math.abs(x - hold.x) < Math.max(30, P.cw * .8)) return set(hold.k, hold.from + Math.round((hold.y - y) / Math.max(P.u, 11)));
    if (hold.k) { hold.last = [hold.x, P.Y(h[hold.k])]; hold.k = 0; }
    const [px, py] = hold.last || [hold.x, hold.y], a = Math.min(px, x), b = Math.max(px, x);
    for (let k = 1; k < P.N; k++) if (P.X(k) >= a - .5 && P.X(k) <= b + .5 || (k === near(x) && Math.abs(P.X(k) - x) < P.cw * .3)) set(k, height(b - a < 1 ? y : py + (y - py) * Math.max(0, Math.min(1, (P.X(k) - px) / (x - px)))));
    hold.last = [x, y];
  });
  stage.addEventListener('pointerup', e => {
    if (!hold || e.pointerId !== hold.id) return;
    if (!hold.moved && !hold.k) { const [x, y] = spot(e); set(near(x), height(y)); }
    hold = null;
  });
  stage.addEventListener('pointercancel', () => { if (hold && hold.moved) hold.was.forEach((v, k) => set(k, v)); hold = null; });
  const pick = k => { sel = Math.max(1, Math.min(P.N - 1, k)); show(); };
  rods.addEventListener('focusin', e => { const k = +e.target.dataset.k; if (k && k !== sel) pick(k); });
  rods.addEventListener('keydown', e => {
    const by = { ArrowUp: 1, ArrowDown: -1, PageUp: 3, PageDown: -3 }[e.key], go = { ArrowLeft: -1, ArrowRight: 1 }[e.key];
    if (by) set(sel, h[sel] + by); else if (go) { pick(sel + go); rods.children[sel - 1].focus(); } else return;
    e.preventDefault();
  });

  // ---------- The water ----------
  function run() {
    hush();
    fact.hidden = true;
    const bad = A.faults(h), stop = bad.findIndex(Boolean), kind = stop > 0 ? bad[stop] : '';
    // Uphill the water stops at the post, on a flat stretch half way, and a stretch that is too steep breaks at its end.
    const end = !kind ? P.N : kind === 'up' ? stop - 1 : kind === 'flat' ? stop - .5 : stop;
    mode('run');
    show();
    speak(T.run);
    const done = () => { at = end; flow(at || .02); kind ? fail(kind, stop) : win(); };
    if (calm.matches) return done();
    let last = performance.now();
    at = 0;
    const step = now => {
      const k = Math.min(P.N - 1, Math.floor(at)), d = Math.max(0, h[k] - h[k + 1]), pace = d > 2 ? 5.5 : d === 2 ? 3.6 : d ? 2.5 : 1.1;      // stretches in a second: the steeper, the faster
      at = Math.min(end, at + Math.min(.05, (now - last) / 1000) * pace);
      last = now;
      flow(at);
      if (at < end) clock = requestAnimationFrame(step); else done();
    };
    clock = requestAnimationFrame(step);
  }
  function fail(kind, k) {
    tags = kept.tags = true;
    keep();
    mode('stuck');
    if (k < P.N || k - 1 > 0) sel = kind === 'up' && k > 1 ? k - 1 : Math.min(k, P.N - 1);
    show();
    splash(kind, k);
    const name = n => n < 1 ? 'the spring' : n >= P.N ? 'the city' : 'post ' + n;
    speak(T[kind].replace('{a}', name(k - 1)).replace('{b}', name(k)));
  }
  // Drops where the water leaves the channel, or a puddle where it stands.
  function splash(kind, k) {
    const s = P.s, x = kind === 'flat' ? P.X(k - .5) : P.X(kind === 'up' ? k - 1 : k), y = kind === 'flat' ? P.Y(h[k]) : P.Y(h[kind === 'up' ? k - 1 : k]);
    let out = `<circle class="aq-ring" cx="${x}" cy="${y}" r="${16 * s}"/>`;
    if (kind === 'flat') for (let i = 0; i < 7; i++) out += `<circle cx="${x + (i - 4) * 7 * s}" cy="${y + (i % 2 ? 2.5 : 4) * s}" r="${1.8 * s}" fill="#7a5433"/>`;
    else for (let i = 0; i < 12; i++) { const a = kind === 'up' ? (i % 2 ? 1 : -1) * (6 + i * 1.6) : -8 + i * 6; out += `<circle class="aq-drop" style="--x:${(a * s).toFixed(1)}px;--y:${((kind === 'up' ? 40 + i * 4 : 26 + i % 4 * 12) * s).toFixed(1)}px;--u:${((kind === 'up' ? -6 : -22 - i % 5 * 9) * s).toFixed(1)}px;animation-delay:${i * 70}ms" cx="${x}" cy="${y - 3 * s}" r="${(2 + i % 3) * s}"/>`; }
    layer.splash.innerHTML = out;
  }

  // Where this plan costs more than the best one, in the words of an engineer.
  function hint() {
    const b = A.best(land).h;
    let worst = [0, 0];
    for (let k = 1; k < P.N; k++) { const more = A.work(h[k] - land.g[k]) - A.work(b[k] - land.g[k]); if (more > worst[0]) worst = [more, k]; }
    const k = worst[1];
    return (h[k] - land.g[k] > 1 ? T.tall : T.deep).replace('{n}', k);
  }
  function win() {
    const w = A.weeks(land, h), n = A.stars(w, goal), first = typeof id === 'number' && !mine(id), i = typeof id === 'number' ? id : null;
    mode('won');
    if (i !== null) {
      const old = mine(i);
      if (!old || w < old.weeks) { kept.lands[i] = [w, n, h.slice()]; }
      delete kept.draft;
      keep();
      lands();
    }
    show();
    speak('<b>' + (n === 3 ? T.three : n === 2 ? T.two : T.one).replace('{w}', plural(w, 'week')) + '</b> ' + (n === 3 ? (w === goal ? T.best : T.almost.replace('{b}', goal)) : hint()), n);
    // Then what it was like in real life.
    const f = T.facts[i === null ? id.n % T.facts.length : i];
    fact.innerHTML = (f.img ? `<img src="${esc(f.img)}" alt="${esc(f.alt)}" width="${f.w}" height="${f.h}">` : '') + `<p><b>In real life</b>${esc(f.text)}${f.by ? `<small>${esc(f.by)}</small>` : ''}</p>`;
    fact.classList.toggle('cut', !!f.cut);
    const card = () => { fact.hidden = false; };
    calm.matches ? card() : later(card, first ? 1600 : 900);
    if (i !== null && A.LANDS.every((_, k) => mine(k))) $('.aq-all').hidden = false;
  }

  // ---------- Lands ----------
  // A small drawing of a land, with the channel when it has one.
  function mini(L, way) {
    const N = L.g.length - 1, W = 160, H = 96, X = k => 12 + k * (W - 44) / N, Y = v => 90 - v * 3.15, ground = 'M0 ' + Y(L.g[0] + 3) + 'L' + L.g.map((v, k) => X(k) + ' ' + Y(v).toFixed(1)).join('L') + 'L' + W + ' ' + Y(L.g[N]);
    let bridge = '';
    if (way) for (let k = .25; k < N; k += .25) { const a = Math.floor(k), t = k - a, g = L.g[a] + (L.g[a + 1] - L.g[a]) * t, c = way[a] + (way[a + 1] - way[a]) * t; if (c - g > .8) bridge += `M${X(k).toFixed(1)} ${Y(c).toFixed(1)}V${Y(g).toFixed(1)}`; }
    return `<svg viewBox="0 0 ${W} ${H}" aria-hidden="true"><path d="M0 0H${W}V${H}H0z" fill="#cfe6f1"/><path d="M0 62C30 48 52 58 78 50S130 44 160 56V96H0Z" fill="#c4c98a"/><path d="${ground}V96H0Z" fill="#a27247"/><path d="${ground}" fill="none" stroke="#7f9c45" stroke-width="4" stroke-linejoin="round"/>`
      + (way ? `<path d="${bridge}" stroke="#e8cd9b" stroke-width="2.600"/><path d="M${way.map((v, k) => X(k).toFixed(1) + ' ' + Y(v).toFixed(1)).join('L')}" fill="none" stroke="#6b4a2c" stroke-width="5" stroke-linejoin="round"/><path d="M${way.map((v, k) => X(k).toFixed(1) + ' ' + Y(v).toFixed(1)).join('L')}" fill="none" stroke="#4fb0de" stroke-width="2.800" stroke-linejoin="round"/>` : `<circle cx="${X(0)}" cy="${Y(L.g[0])}" r="4.500" fill="#4fb0de" stroke="#fff" stroke-width="1.500"/>`)
      + `<path d="M${W - 26} ${Y(L.g[N]) + 1}v-13l10-7 10 7v13z" fill="${way ? '#c4603a' : '#b5aa9a'}"/></svg>`;
  }
  function lands() {
    $('.aq-lands').innerHTML = A.LANDS.map((L, i) => {
      const m = mine(i), n = m ? A.stars(m.weeks, A.best(L).weeks) : 0;
      return `<li><button type="button" data-land="${i}"${i === id ? ' aria-current="true"' : ''}>${mini(L, m && m.h)}<b>${i + 1}. ${esc(L.name)}</b><span class="aq-mini-stars" role="img" aria-label="${n ? plural(n, 'star') : 'not built yet'}">${star(n)}</span></button></li>`;
    }).join('');
  }
  function open(next, move) {
    hush();
    id = next;
    land = typeof id === 'number' ? A.LANDS[id] : A.random(id.n);
    goal = A.best(land).weeks;
    h = A.start(land);
    const d = kept.draft;
    if (typeof id === 'number' && Array.isArray(d) && d[0] === id && Array.isArray(d[1]) && d[1].length === h.length && d[1].every(v => Number.isInteger(v) && v >= 0 && v <= 24)) h = [land.g[0], ...d[1].slice(1, -1), land.end];
    sel = Math.max(1, A.faults(h).findIndex(Boolean) - (A.faults(h).find(Boolean) === 'up' ? 1 : 0));
    if (sel >= h.length - 1) sel = h.length - 2;
    $('.aq-name span').textContent = typeof id === 'number' ? `Land ${id + 1} of 8` : 'Land number';
    $('.aq-name b').textContent = typeof id === 'number' ? land.name : id.n;
    $('[data-step="-1"]').disabled = id === 0;
    $('[data-step="1"]').disabled = id === 7;
    $('.aq-name').classList.toggle('any', typeof id !== 'number');
    $('.aq-goal b').textContent = A.three(goal);
    $('.aq-class').classList.toggle('on', typeof id !== 'number');
    if (typeof id !== 'number') $('[name=land]').value = id.n;
    fact.hidden = true;
    speak(typeof id === 'number' ? T.hello[id] : T.any);
    mode('plan');
    lands();
    build();
    const hash = typeof id === 'number' ? '' : '#land=' + id.n;
    if (location.hash !== hash) history.replaceState(null, '', location.pathname + location.search + hash);
    if (move) { box.scrollIntoView({ block: 'start', behavior: calm.matches ? 'auto' : 'smooth' }); }
  }
  const any = () => { let n; do n = 1 + Math.floor(Math.random() * 9999); while (typeof id !== 'number' && id.n === n); return { n }; };
  const asked = () => { const m = location.hash.match(/^#land=(\d{1,6})$/); return m && +m[1] > 0 ? { n: +m[1] } : null; };

  box.addEventListener('click', e => {
    const b = e.target.closest('button');
    if (!b || b.classList.contains('aq-knob')) return;
    const d = b.dataset;
    if ('open' in d) state === 'run' ? edit() || (speak(T.stopped), show()) : state === 'won' ? open(typeof id === 'number' && id < 7 ? id + 1 : any(), true) : run();
    else if ('better' in d) { edit(); show(); }
    else if ('over' in d) { delete kept.draft; keep(); open(id); }
    else if ('up' in d) set(sel, h[sel] + 1);
    else if ('down' in d) set(sel, h[sel] - 1);
    else if (d.pick) pick(sel + +d.pick);
    else if (d.step) open(id + +d.step);
    else if (d.land) open(+d.land, true);
    else if ('any' in d) open(any(), true);
    else if ('copy' in d) {
      const link = location.origin + location.pathname + '#land=' + id.n, ok = () => { b.textContent = 'Copied'; later(() => { b.textContent = 'Copy the link'; }, 1800); };
      const old = () => { const t = document.createElement('textarea'); t.value = link; t.style.cssText = 'position:fixed;opacity:0'; document.body.append(t); t.select(); document.execCommand('copy'); t.remove(); ok(); };
      navigator.clipboard && navigator.clipboard.writeText ? navigator.clipboard.writeText(link).then(ok, old) : old();
    }
  });
  $('.aq-class form').addEventListener('submit', e => { e.preventDefault(); const n = parseInt($('[name=land]').value, 10); if (n > 0) open({ n: Math.min(999999, n) }, true); });
  window.addEventListener('hashchange', () => { const a = asked(); if (a && !(typeof id !== 'number' && id.n === a.n)) open(a); });

  box.classList.add('on');
  // Where you were: the land in the address, the one with an unfinished plan, or the first one that is not built yet.
  const todo = A.LANDS.findIndex((_, i) => !mine(i));
  open(asked() || (Array.isArray(kept.draft) && Number.isInteger(kept.draft[0]) && A.LANDS[kept.draft[0]] ? kept.draft[0] : Math.max(0, todo)));
  if (todo < 0) $('.aq-all').hidden = false;
  let wide = stage.clientWidth, tall = stage.clientHeight;
  if (window.ResizeObserver) new ResizeObserver(() => {
    if (stage.clientWidth === wide && stage.clientHeight === tall) return;
    wide = stage.clientWidth; tall = stage.clientHeight;
    build();
    if (state === 'run') run(); else if (state !== 'plan') flow(at);
  }).observe(stage);
})();
