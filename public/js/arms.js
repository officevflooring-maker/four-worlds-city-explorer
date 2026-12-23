// Make your own coat of arms, and a game with the words of heralds (/play/coat-of-arms/, build/armspage.php). The shield is
// drawn here with the same sums as in build/arms.php, from the same numbers (/data/arms.json, written by that file).
// Everything stays in this browser. A link holds the shield after the #, as one line of text like
// "heater-plain-az-or-lion-or-1-lion": shape, pattern, its two colors, symbol, its color, how many, symbol on the helmet.
// The words on the ribbon are never part of a link.
(async () => {
  const box = document.querySelector('[data-maker]');
  if (!box) return;
  let D;
  try { D = await (await fetch('/data/arms.json')).json(); } catch { return; }   // the picture on the page stays as it is
  const el = (tag, cls, text) => { const e = document.createElement(tag); if (cls) e.className = cls; if (text !== undefined) e.textContent = text; return e; };
  const pick = (list) => list[Math.floor(Math.random() * list.length)];
  const shuffle = (list) => { for (let i = list.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [list[i], list[j]] = [list[j], list[i]]; } return list; };
  const hex = (c) => D.colors[c][0], metal = (c) => D.colors[c][3] === 1, group = (A) => D.patterns[A.p][1];
  const banded = (A) => group(A).length > 1;   // a band, a cross or a border lies on the field; else the field itself has two colors
  const n2 = (v) => Math.round(v * 100) / 100;
  const ORDER = ['1', '2', '3', 'd3', '4', '6', 'a2', 'a3', 'a4', 'o1', 'o3', 'o5', 'u1', 'u3', 'i1', 'i3', 'i6'];
  const spots = (A) => ORDER.filter((n) => D.places[group(A)][n]);

  // ---------- A coat of arms as one line of text ----------
  const KEYS = ['s', 'p', 'a', 'b', 'y', 'c', 'n', 'h'];
  const code = (A) => KEYS.map((k) => A[k]).join('-');
  function parse(text) {
    const v = String(text).split('-'), A = Object.fromEntries(KEYS.map((k, i) => [k, v[i]]));
    const good = v.length === 8 && [['s', D.shapes], ['p', D.patterns], ['a', D.colors], ['b', D.colors], ['y', D.symbols], ['c', D.colors]].every(([k, list]) => Object.hasOwn(list, A[k]))
      && (A.h === '' || Object.hasOwn(D.symbols, A.h)) && (A.n === '0' || spots(A).includes(A.n));
    return good ? A : null;
  }

  // ---------- Drawing (build/arms.php does the same) ----------
  let count = 0;
  const id = () => `ca${++count}`;
  // $color "var": in the colors of the page, for the buttons.
  function sym(y, color, line) {
    const d = D.art[y], css = color === 'var', dark = !line && color === 'sa';
    const fill = css ? 'var(--c)' : line ? '#fff' : hex(color), edge = css ? 'var(--ce)' : dark ? fill : line ? '#222' : D.ink, ink = css ? 'var(--ci)' : dark ? '#9a938a' : edge;
    let s = '';
    if (d.t) s += `<path d="${d.t}" stroke="${edge}" stroke-width="13" fill="none"/><path d="${d.t}" stroke="${fill}" stroke-width="6" fill="none"/>`;
    if (d.o) s += `<path d="${d.f}" fill="${fill}" stroke="${edge}" stroke-width="13" stroke-linejoin="round"/>${dark || css ? `<path d="${d.f}" fill="none" stroke="${css ? 'var(--cx)' : ink}" stroke-width="4"/>` : ''}`;
    else s += `<path d="${d.f}" fill="${fill}" fill-rule="evenodd"/>`;
    if (d.s) s += `<path d="${d.s}" fill="none" stroke="${ink}" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"/>`;
    if (d.k) s += `<path d="${d.k}" fill="${ink}" fill-rule="evenodd"/>`;
    if (dark && !d.o) s += `<path d="${d.f}" fill="none" stroke="${edge}" stroke-width="9" stroke-linejoin="round"/>`;
    return s;
  }
  function fit(y, [x, top, size, turn], foot) {
    const { w, h } = D.art[y], k = Math.min((size * (size > 190 ? 1.14 : 0.9)) / w, size / h);
    return `translate(${n2(x)} ${n2(top)})${turn ? ` rotate(${turn})` : ''} scale(${Math.round(k * 1e4) / 1e4}) translate(${n2(-w / 2)} ${n2(foot ? -h : -h / 2)})`;
  }
  function places(A) {
    if (A.n === '0') return [];
    const own = D.fits[A.s]?.[`${group(A)}.${A.n}`], list = D.places[group(A)][A.n];
    if (own) return own;
    const [, , size, [cx, cy]] = D.shapes[A.s], k = A.n[0] === 'o' ? 1 : size;
    return k === 1 ? list : list.map(([x, y, s, t]) => [cx + (x - 200) * k, cy + (y - 226) * k, s * k, t]);
  }
  function shield(A, line, flag) {
    const shape = flag ? D.flag : D.shapes[A.s][1], col = (c) => (line ? '#fff' : hex(c)), ink = line ? '#222' : D.ink, clip = id();
    const path = A.s === 'diamond' && !flag && A.p === 'chief' ? D.lowChief : D.patterns[A.p][4];
    let s = `<clipPath id="${clip}"><path d="${shape}"/></clipPath><g clip-path="url(#${clip})"><rect x="-20" y="-20" width="440" height="520" fill="${col(A.a)}"/>`;
    if (path === 'border') s += `<path d="${shape}" fill="none" stroke="${ink}" stroke-width="102"/><path d="${shape}" fill="none" stroke="${col(A.b)}" stroke-width="94"/>`;
    else if (path) s += `<path d="${path}" fill="${col(A.b)}" stroke="${ink}" stroke-width="4"${flag ? ' transform="translate(-20) scale(1.1 1)"' : ''}/>`;
    const at = places(flag ? { ...A, s: 'square' } : A), one = at.length && sym(A.y, A.c, line);
    if (at.length > 1) {
      const g = id();
      s += `<defs><g id="${g}">${one}</g></defs>` + at.map((p) => `<use href="#${g}" transform="${fit(A.y, p)}"/>`).join('');
    } else if (one) s += `<g transform="${fit(A.y, at[0])}">${one}</g>`;
    if (flag) s += '<path d="M60 -20C100 120 70 300 110 500H-20V-20ZM210 -20C170 160 230 320 190 500H270C310 330 250 170 290 -20ZM420 -20V500H356C390 330 340 170 372 -20Z" fill="#000" opacity=".07"/>';
    else if (!line) s += '<path d="M-20 0H400C250 70 96 210 60 480H-20Z" fill="#fff" opacity=".08"/>';
    return `${s}</g><path d="${shape}" fill="none" stroke="${ink}" stroke-width="${line ? 7 : 11}" stroke-linejoin="round"/>`;
  }
  // The cloth has a color outside and a metal inside, taken from the shield when it has them.
  function cloth(A) {
    const have = [A.a, ...(A.p === 'plain' ? [] : [A.b]), ...(A.n === '0' ? [] : [A.c])];
    return [have.find((c) => !metal(c)) || 'gu', have.find(metal) || 'ar'];
  }
  function kit(part, colors, line) {
    const ink = line ? '#222' : D.ink, fills = { 1: hex(colors[0]), 2: hex(colors[1]), s: '#c9d0d8', g: '#f0b62b', r: '#d9c79c', R: '#fbf3dc' };
    return D.kit[part].map(([role, d, w]) => {
      if (role === '-') return `<path d="${d}" fill="none" stroke="${ink}" stroke-width="${w}" stroke-linecap="round" opacity=".6"/>`;
      if (role === '.' || role === 'o') return `<path d="${d}" stroke="${role === 'o' && !line ? '#7a4d10' : ink}" stroke-width="${w}" stroke-linecap="round"/>`;
      if (role === 'h' || role === 'd') return line ? '' : `<path d="${d}" fill="${role === 'h' ? '#fff' : '#000'}" opacity="${role === 'h' ? '.5' : '.14'}"/>`;
      if (role === 'k') return `<path d="${d}" fill="${ink}"/>`;
      return `<path d="${d}" fill="${line ? '#fff' : fills[role]}" stroke="${ink}" stroke-width="${line ? Math.min(w, 4.5) : w}" stroke-linejoin="round"/>`;
    }).join('');
  }
  const FONT = "Georgia,'Times New Roman',serif", ruler = el('canvas').getContext('2d');
  function full(A, words, line) {
    const colors = cloth(A);
    let s = kit('cloth', colors, line);
    if (A.h) s += `<g transform="${fit(A.h, [450, 176, 178], true)}">${sym(A.h, A.c, line)}</g>`;
    s += kit('helm', colors, line) + kit('ring', colors, line) + kit('ribbon', colors, line);
    if (words) {
      const g = id();
      ruler.font = `700 50px ${FONT}`;
      const size = n2(Math.min(50, (50 * (610 - words.length * 1.5)) / ruler.measureText(words).width));
      s += `<path id="${g}" d="${D.kit.text}" fill="none"/><text font-family="${FONT}" font-weight="700" font-size="${size}" fill="${line ? '#222' : D.ink}" letter-spacing="1.5" text-anchor="middle"><textPath href="#${g}" startOffset="50%">${words.replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' })[c])}</textPath></text>`;
    }
    return `${s}<g transform="translate(250 398)">${shield(A, line)}</g>`;
  }
  const svg = (view, inner, more = '') => `<svg viewBox="${view}" aria-hidden="true"${more}>${inner}</svg>`;
  const small = (A) => svg(D.box.shield, shield(A));
  // The squire's own shield is a knight's shield, so ours is one too when he carries it.
  const MAN = '/assets/worlds/medieval/people-2-512.webp', held = (A) => `<g transform="matrix(.2661 -.0538 .0494 .2939 301.6 148.6)">${shield({ ...A, s: 'heater' })}</g>`;
  const WHOLE = { ...D.box, squire: '68 0 400 512' }, VIEW = { ...WHOLE, squire: '84 0 380 356' };   // on the screen he stands closer, so that the shield is larger
  const picture = (look, A, words) => (look === 'squire' ? `<image href="${MAN}" width="512" height="512"/>${held(A)}` : look === 'flag' ? D.pole + shield(A, false, true) : look === 'shield' ? shield(A) : full(A, words, look === 'line'));

  // ---------- Words (arms_words() in build/arms.php) ----------
  const NUMBERS = ['', 'one', 'two', 'three', 'four', 'five', 'six'];
  function words(A) {
    const [, g, herald, plain] = D.patterns[A.p], name = (k, i) => D.colors[A[k]][i], num = +A.n.replace(/\D/g, ''), how = A.n.replace(/\d/g, ''), y = D.symbols[A.y], up = (s) => s[0].toUpperCase() + s.slice(1);
    const h = `${num > 1 ? `${NUMBERS[num]} ${y[4]}` : y[3]}${A.n === '2' ? ' in fess' : A.n === 'd3' ? ' in pale' : ''} ${name('c', 2)}`, p = `${num > 1 ? NUMBERS[num] : 'a'} ${name('c', 1)} ${num > 1 ? y[2] : y[1]}`;
    if (g.length === 1) {
      const f = up(herald.replace('%A', name('a', 2)).replace('%B', name('b', 2))), q = up(plain.replace('%a', name('a', 1)).replace('%b', name('b', 1)));
      return num ? [`${f}, ${h}.`, `${q}, with ${p}${A.n === 'd3' ? ' in a column' : ''}.`] : [`${f}.`, `${q}.`];
    }
    const f = up(name('a', 2)), b = `${herald} ${name('b', 2)}`, q = `${up(name('a', 1))}, with `, band = plain.replace('%b', name('b', 1));
    if (!num) return [`${f}, ${b}.`, `${q}${band}.`];
    if (how === 'a') return [`${f}, ${b} between ${h}.`, `${q}${band} between ${p}.`];
    if (how === 'o') return [`${f}, on ${b} ${h}.`, `${q}${band}, and ${p} on it.`];
    if (how === 'u') return [`${f}, ${h}, ${b}.`, `${q}${p} below ${band}.`];
    return [`${f}, ${h} within ${b}.`, `${q}${p} inside ${band}.`];
  }
  // The words for colors get a dot of that color.
  const DOTS = Object.fromEntries(Object.values(D.colors).flatMap(([c, plain, word]) => [[plain, c], [word, c]]));
  function dotted(where, text, which) {
    where.textContent = '';
    text.split(new RegExp(`\\b(${Object.values(D.colors).map((c) => c[which]).join('|')})\\b`, 'i')).forEach((t, i) => {
      if (!(i % 2)) { where.append(t); return; }
      const b = el('span', 'ca-w', t);
      b.style.setProperty('--d', DOTS[t.toLowerCase()]);
      where.append(b);
    });
  }

  // ---------- Can people see it from far away? A metal on a color, or a color on a metal ----------
  const under = (A) => (A.n[0] === 'o' ? [A.b] : A.p === 'plain' || banded(A) ? [A.a] : [A.a, A.b]);   // what the symbol lies on
  function fault(A) {
    if (A.p !== 'plain' && A.a === A.b) return ['b', A.b, A.a];
    if (banded(A) && A.p !== 'border' && metal(A.a) === metal(A.b)) return ['b', A.b, A.a];
    if (A.n === '0') return null;
    const g = under(A), same = g.find((c) => c === A.c);
    if (same) return ['c', A.c, same];
    return g.every((c) => metal(c) === metal(A.c)) ? ['c', A.c, g[0]] : null;
  }
  const contrast = (on) => (on.every((c) => !metal(c)) ? ['or', 'ar'] : on.every(metal) ? ['gu', 'az', 'sa'] : ['gu', 'az', 'sa', 'or', 'ar']).find((c) => !on.includes(c));
  function mend(A) {
    for (let f, i = 0; i < 3 && (f = fault(A)); i++) A = { ...A, [f[0]]: contrast(f[0] === 'b' ? [A.a] : under(A)) };
    return A;
  }

  // ---------- The maker ----------
  const $ = (q) => box.querySelector(q), $$ = (q) => box.querySelectorAll(q), page = box.closest('.ca-page');
  const stage = $('.ca-stage'), input = $('#ca-motto'), counts = $('.ca-counts'), START = 'heater-plain-az-or-lion-or-1-lion', LOOKS = [...$$('[data-look]')].map((b) => b.dataset.look);
  let A = parse(START), look = 'full', where = 'shield', past = [], own = false;   // own: something was changed, so it is worth keeping

  const press = (list, on) => list.forEach((b) => b.setAttribute('aria-pressed', on(b)));
  function draw() {
    const [blazon, plain] = words(A), wrong = fault(A), ground = under(A)[0], dark = A.c === 'sa', saying = input.value.trim();
    stage.dataset.on = look;
    stage.innerHTML = svg(VIEW[look], picture(look, A, saying)).replace(' aria-hidden="true"', '') + (wrong && look !== 'line' ? '<span class="ca-warn" aria-hidden="true">Hard to see from far away</span>' : '');
    stage.firstChild.setAttribute('role', 'img');
    stage.firstChild.setAttribute('aria-label', (look === 'line' ? 'To color in: ' : 'Your coat of arms: ') + plain + (saying && (look === 'full' || look === 'line') ? ` The ribbon says: ${saying}` : ''));
    for (const [k, v] of Object.entries({ a: hex(A.a), b: hex(A.b), c: hex(A.c), g: hex(ground), ci: dark ? '#9a938a' : D.ink, ce: dark ? hex('sa') : D.ink, cx: dark ? '#9a938a' : 'none' })) page.style.setProperty(`--${k}`, v);
    press($$('[data-look]'), (b) => b.dataset.look === look);
    press($$('[data-s]'), (b) => b.dataset.s === A.s);
    press($$('[data-p]'), (b) => b.dataset.p === A.p);
    press($$('[data-k]'), (b) => A[b.dataset.k] === b.dataset.v);
    press($$('[data-y]'), (b) => b.dataset.y === (where === 'helmet' ? A.h : A.n === '0' ? '' : A.y));
    press($$('[data-where]'), (b) => b.dataset.where === where);
    press($$('[data-motto]'), (b) => b.textContent === saying);
    $('[data-row="b"]').classList.toggle('off', A.p === 'plain');
    $('.ca-many').classList.toggle('off', where === 'helmet' || A.n === '0');
    // how many: the same shield with other numbers
    if (!$('#ca-p-symbol').hidden) {
      counts.innerHTML = spots(A).map((n) => `<button type="button" class="ca-count" data-n="${n}" aria-pressed="${n === A.n}">${small({ ...A, n })}</button>`).join('');
      counts.querySelectorAll('button').forEach((b) => b.setAttribute('aria-label', words({ ...A, n: b.dataset.n })[1]));
    }
    dotted($('.ca-blazon'), blazon, 2);
    dotted($('.ca-plain'), plain, 1);
    $('.ca-far-pic').innerHTML = small(A);
    const v = $('.ca-verdict'), [, top, on] = wrong || [], name = (c) => D.colors[c][1], Name = (c) => name(c)[0].toUpperCase() + name(c).slice(1);
    v.textContent = !wrong ? 'Easy to see from far away.' : top === on ? `${Name(top)} on ${name(on)}? Nobody can see that. ` : `${Name(top)} on ${name(on)} is hard to see from far away. `;
    v.parentNode.classList.toggle('bad', !!wrong);
    if (wrong) { const b = el('button', 'chip', 'Fix it'); b.type = 'button'; b.addEventListener('click', () => { set(mend(A)); $('.ca-tabs [aria-selected="true"]').focus({ preventScroll: true }); }); v.append(b); }
    $('[data-undo]').disabled = !past.length;
    if (own) try { localStorage.setItem('atlas.arms', JSON.stringify({ arms: code(A), motto: input.value.trim(), look })); } catch { /* private window */ }
  }
  function set(next) {
    if (code(next) === code(A)) { draw(); return; }
    past.push(A);
    if (past.length > 80) past.shift();
    A = next;
    own = true;
    draw();
  }
  // Another pattern, or another place for the symbols: keep what still works, and never let anything disappear. A shield that kept
  // the heralds' rule goes on keeping it.
  function change(more) {
    const next = { ...A, ...more };
    if (next.n !== '0' && !spots(next).includes(next.n)) next.n = spots(next)[0];
    if (next.p !== 'plain' && (next.a === next.b || (banded(next) && next.p !== 'border' && metal(next.a) === metal(next.b)))) next.b = contrast([next.a]);
    if (next.n !== '0' && under(next).includes(next.c)) next.c = contrast(under(next));
    set(fault(A) ? next : mend(next));
  }
  function show(id) { look = id; own = true; draw(); }

  box.addEventListener('click', (e) => {
    const b = e.target.closest('button'), d = b?.dataset;
    if (!d) return;
    if ('look' in d) show(d.look);
    else if ('s' in d) set({ ...A, s: d.s });
    else if ('p' in d) change({ p: d.p });
    else if ('k' in d) set({ ...A, [d.k]: d.v });
    else if ('n' in d) { change({ n: d.n }); counts.querySelector(`[data-n="${A.n}"]`)?.focus({ preventScroll: true }); }
    else if ('where' in d) { where = d.where; if (where === 'helmet' && look !== 'line') look = 'full'; draw(); }
    else if ('y' in d) {
      if (where === 'helmet') set({ ...A, h: d.y });
      else if (!d.y) set({ ...A, n: '0' });
      else change({ y: d.y, n: A.n === '0' ? '1' : A.n, h: A.h === A.y ? d.y : A.h });   // the helmet has the same symbol, until it gets its own
    } else if ('motto' in d) { input.value = b.textContent; own = true; draw(); }
    else if ('undo' in d) { if (past.length) { A = past.pop(); draw(); if (b.disabled) $('[data-mix]').focus({ preventScroll: true }); } }
    else if ('mix' in d) mix();
    else if ('print' in d) window.print();
    else if ('save' in d) save(b);
    else if ('link' in d) link(b);
    else if (b.getAttribute('role') === 'tab') open(b);
  });
  $$('[data-y]').forEach((b) => { if (b.dataset.y) { const { w, h } = D.art[b.dataset.y]; b.innerHTML = `<svg viewBox="-8 -8 ${w + 16} ${h + 16}" aria-hidden="true">${sym(b.dataset.y, 'var')}</svg>`; } });
  input.addEventListener('input', () => { own = true; if (look !== 'line') look = 'full'; draw(); });

  // Shield, Colors, Symbol, Motto: one at a time.
  const tabs = [...$$('[role="tab"]')];
  function open(t) {
    tabs.forEach((x) => { const on = x === t; x.setAttribute('aria-selected', on); x.tabIndex = on ? 0 : -1; document.getElementById(x.getAttribute('aria-controls')).hidden = !on; });
    if (t.id === 'ca-tab-motto' && look !== 'line') look = 'full';   // only there the ribbon can be seen
    draw();
    const up = $('.ca-panels').getBoundingClientRect().top - $('.ca-tabs').getBoundingClientRect().bottom;   // on a phone the tabs stay in sight: begin at the top of the list
    if (up < -4) scrollBy({ top: up, behavior: 'instant' });
  }
  tabs.forEach((t, i) => t.addEventListener('keydown', (e) => {
    const to = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 }[e.key];
    if (to === undefined) return;
    e.preventDefault();
    const next = tabs[(to + tabs.length) % tabs.length];
    open(next);
    next.focus();
  }));

  // A surprise always keeps the rule of the heralds.
  function mix() {
    const hues = ['gu', 'az', 've', 'pu', 'sa'], metals = ['or', 'ar'], p = Math.random() < 0.3 ? 'plain' : pick(Object.keys(D.patterns)), dark = Math.random() < 0.65;
    const next = { s: Math.random() < 0.5 ? 'heater' : pick(Object.keys(D.shapes)), p, a: pick(dark ? hues : metals), b: pick(dark ? metals : hues), y: pick(Object.keys(D.symbols)), c: 'or', n: '0' };
    next.n = Math.random() < 0.1 && p !== 'plain' ? '0' : pick(spots(next));
    next.h = Math.random() < 0.7 ? next.y : pick(Object.keys(D.symbols));
    next.c = pick([...metals, ...hues].filter((c) => !fault({ ...next, c })));
    set(next.y === A.y && next.p === A.p ? { ...next, y: next.y === 'lion' ? 'eagle' : 'lion' } : next);
  }

  // ---------- Save, print, send ----------
  const load = async (src) => { const im = new Image(); im.src = src; await im.decode(); return im; };
  const paper = (view, w, h, inner) => load('data:image/svg+xml;charset=utf-8,' + encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="${view}" width="${w}" height="${h}">${inner}</svg>`));
  async function save(b) {
    b.disabled = true;
    try {
      const [x, y, w, h] = WHOLE[look].split(' ').map(Number), pad = look === 'squire' ? 0 : w * 0.05, sign = w * 0.06, k = 1400 / Math.max(w, h);
      const c = el('canvas'), W = c.width = Math.round((w + 2 * pad) * k), H = c.height = Math.round((h + 2 * pad + sign) * k), g = c.getContext('2d');
      const view = `${x - pad} ${y - pad} ${w + 2 * pad} ${h + 2 * pad + sign}`, art = look === 'squire' ? held(A) : picture(look, A, input.value.trim());
      g.fillStyle = '#fff';
      g.fillRect(0, 0, W, H);
      if (look === 'squire') g.drawImage(await load(MAN), -x * k, -y * k, 512 * k, 512 * k);
      g.drawImage(await paper(view, W, H, art), 0, 0, W, H);
      g.fillStyle = '#536072';
      g.font = `${Math.round(sign * k * 0.5)}px Verdana, sans-serif`;
      g.textAlign = 'center';
      g.fillText('atlasofcities.org', W / 2, H - sign * k * 0.45);
      const file = await new Promise((ok) => c.toBlob(ok)), a = el('a');
      a.href = URL.createObjectURL(file);
      a.download = 'my-coat-of-arms.png';
      a.click();
      setTimeout(() => URL.revokeObjectURL(a.href), 5000);
    } catch { note(b, 'Try Print'); }
    b.disabled = false;
  }
  addEventListener('beforeprint', () => stage.firstChild.setAttribute('viewBox', WHOLE[look]));
  addEventListener('afterprint', () => stage.firstChild.setAttribute('viewBox', VIEW[look]));
  // A button says for a moment what happened.
  function note(b, text) { b.dataset.was ??= b.textContent; b.textContent = text; clearTimeout(b.tick); b.tick = setTimeout(() => { b.textContent = b.dataset.was; }, 2200); }
  async function link(b) {
    const url = `${location.origin}${location.pathname}#${code(A)}`;
    try {
      if (navigator.share && matchMedia('(pointer: coarse)').matches) { await navigator.share({ title: 'My coat of arms', url }); return; }
      await navigator.clipboard.writeText(url);
      note(b, 'Copied!');
    } catch (err) { if (err.name !== 'AbortError') window.prompt('Copy this link:', url); }
  }

  // ---------- Start: a shield from a link, or the one from last time ----------
  function arrive() {
    const given = parse(decodeURIComponent(location.hash.slice(1)));
    if (!given) return false;
    history.replaceState(null, '', location.pathname);
    if (own) past.push(A);
    A = given;
    return true;
  }
  let sent = false;
  try { sent = arrive(); } catch { /* a broken link */ }
  const as = location.hash.slice(1);   // #squire: opens with the squire, who holds the shield
  if (sent) input.value = '';
  else {
    try {
      const was = JSON.parse(localStorage.getItem('atlas.arms')), old = was && parse(was.arms);
      if (old) { A = old; own = true; input.value = String(was.motto ?? '').slice(0, 28); if (LOOKS.includes(was.look)) look = was.look; }
    } catch { /* nothing saved */ }
    if (LOOKS.includes(as)) { look = as; history.replaceState(null, '', location.pathname); }
  }
  window.addEventListener('hashchange', () => { try { if (arrive()) { draw(); box.scrollIntoView(); } } catch { /* a broken link */ } });
  draw();
  box.classList.add('ready');

  // An old shield opens in the maker.
  page.querySelectorAll('.ca-old [data-arms]').forEach((b) => b.addEventListener('click', () => {
    look = 'shield';
    set({ ...parse(b.dataset.arms), h: parse(b.dataset.arms).y });
    box.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' });
    $('.ca-tabs [aria-selected="true"]').focus({ preventScroll: true });
  }));

  // ---------- Be the herald: hear the words, find the shield. Five rounds, each with a new kind of word ----------
  const game = page.querySelector('[data-herald]');
  if (!game) return;
  const HUES = ['gu', 'az', 've', 'pu', 'sa'], METALS = ['or', 'ar'], shields = game.querySelector('.ca-picks'), status = game.querySelector('.ca-answer p'), go = game.querySelector('.ca-answer button'), round = game.querySelector('.ca-round'), call = game.querySelector('.ca-call');
  let turn = 0, first = 0, tried = false;
  const other = (c, not = []) => pick((metal(c) ? METALS : HUES).filter((x) => x !== c && !not.includes(x)));
  const SAME = ['crown', 'bell', 'heart', 'key', 'rose', 'sword'];   // their names are the same in plain English
  function ask(n) {
    const [f, m] = Math.random() < 0.65 ? [pick(HUES), pick(METALS)] : [pick(METALS), pick(HUES)], base = { s: 'heater', p: 'plain', a: f, b: m, y: 'lion', c: m, n: '1', h: '' };
    const two = (list) => shuffle(list.slice());
    if (n === 0) { const q = { ...base, y: pick(['lion', 'eagle', 'castle']) }; return [q, { ...q, a: other(f) }, { ...q, c: other(m) }, { ...q, a: m, c: f }]; }
    if (n === 1) { const [p, o] = two(['halves', 'quarters', 'checks']), q = { ...base, p, n: '0' }, a = other(f); return [q, { ...q, p: o }, { ...q, a }, { ...q, p: o, a }]; }
    if (n === 2) { const [p, o, t] = two(['fess', 'bend', 'chevron', 'cross', 'saltire']), q = { ...base, p, n: '0' }; return [q, { ...q, p: o }, { ...q, a: m, b: f }, { ...q, p: t }]; }
    if (n === 3) {
      const [p, o] = two(['fess', 'chevron', 'saltire', 'cross']), many = (x) => spots({ p: x }).find((s) => s[0] === 'a'), q = { ...base, p, y: pick(SAME), n: many(p), c: m }, on = spots({ p }).filter((s) => s[0] === 'o').pop();
      return [q, { ...q, n: on, c: f }, { ...q, p: o, n: many(o) }, { ...q, a: other(f) }];
    }
    const [p, o] = two(['halves', 'quarters', 'checks']), a = pick(HUES), b = other(a), c = pick(METALS), q = { ...base, p, a, b, y: pick(SAME), c, n: '3' };
    return [q, { ...q, n: '1' }, { ...q, p: o }, { ...q, c: other(c) }];
  }
  function deal() {
    const list = ask(turn), right = code(list[0]);
    tried = false;
    round.textContent = `Shield ${turn + 1} of 5`;
    call.textContent = words(list[0])[0].replace(/\.$/, '');
    status.textContent = 'Which shield is it?';
    go.hidden = true;
    shields.innerHTML = '';
    shuffle(list).forEach((S, i) => {
      const b = el('button', 'ca-pick');
      b.type = 'button';
      b.innerHTML = small(S);
      b.setAttribute('aria-label', `Shield ${i + 1}: ${words(S)[1]}`);
      b.addEventListener('click', () => {
        if (!go.hidden || b.classList.contains('no')) return;
        if (code(S) !== right) {
          tried = true;
          b.classList.add('no');
          status.textContent = 'Not that one. It is ';
          status.append(el('b', '', words(S)[0]));
          return;
        }
        b.classList.add('yes');
        if (!tried) first++;
        turn++;
        status.textContent = `Yes! ${words(S)[1]}` + (turn === 5 ? ` You found ${first === 5 ? 'all five' : `${first} of 5`} on the first try.` : '');
        go.textContent = turn === 5 ? 'Play again' : 'Next';
        go.hidden = false;
        go.focus({ preventScroll: true });
      });
      shields.append(b);
    });
  }
  go.addEventListener('click', () => { if (turn === 5) turn = first = 0; deal(); shields.querySelector('button').focus({ preventScroll: true }); });
  deal();
  game.hidden = false;
  if (location.hash === '#parts') page.querySelector('#parts').scrollIntoView({ behavior: 'instant' });   // the game has just moved it down
})();
