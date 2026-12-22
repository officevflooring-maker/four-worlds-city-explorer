// Names in hieroglyphs: /play/hieroglyphs/, and a small one on two places of Ancient Egypt (build/hieroglyphs.php, which
// has the drawings). What is typed stays in this browser: it is not sent anywhere and not saved. A secret message travels
// inside its own link, after the #, a part that browsers never send to a website. A name becomes a list of parts, one for
// each letter or pair of letters. A part knows the signs it can be, and a tap on it shows the next one.
(() => {
  const sheet = document.getElementById('hg-signs');
  if (!sheet) return;
  const S = {};   // sign => its width, height, drawing and name
  sheet.querySelectorAll('symbol').forEach((s) => {
    const [, , w, h] = s.getAttribute('viewBox').split(' ').map(Number);
    S[s.id.slice(3)] = { w, h, d: s.innerHTML, n: s.dataset.n, stand: 'stand' in s.dataset };
  });
  const el = (tag, cls, text) => { const e = document.createElement(tag); if (cls) e.className = cls; if (text !== undefined) e.textContent = text; return e; };
  const n1 = (x) => Math.round(x * 10) / 10;

  // ---------- From letters to signs ----------
  // The first sign of a letter is used, unless a rule in pick() knows better. "k s" is two signs.
  const WAYS = {
    a: ['a', 'arm'], b: ['b'], c: ['k', 's'], d: ['d'], e: ['y', 'i'], f: ['f'], g: ['g', 'j'], h: ['h', 'hut'], i: ['i', 'y'], j: ['j', 'h', 'y'], k: ['k'], l: ['l', 'r'], m: ['m'],
    n: ['n'], o: ['o', 'lasso', 'w'], p: ['p'], q: ['q', 'k'], r: ['r'], s: ['s', 'z'], t: ['t', 'd'], u: ['w'], v: ['f'], w: ['w'], x: ['k s', 'z'], y: ['y', 'i'], z: ['z', 's'],
    ch: ['ch', 'k', 'sh'], sh: ['sh'], ph: ['f'], ck: ['k'], kh: ['kh', 'k'],
  };
  // Letters that are not on an English keyboard: accents fall off, and Russian and Ukrainian names are spelled out.
  const SPELL = { ß: 'ss', æ: 'ae', œ: 'oe', ø: 'o', ł: 'l', đ: 'd', þ: 'th', ı: 'i', а: 'a', б: 'b', в: 'v', г: 'g', ґ: 'g', д: 'd', е: 'e', ё: 'yo', є: 'ye', ж: 'j', з: 'z', и: 'i', і: 'i', ї: 'yi',
    й: 'y', к: 'k', л: 'l', м: 'm', н: 'n', о: 'o', п: 'p', р: 'r', с: 's', т: 't', у: 'u', ф: 'f', х: 'kh', ц: 'ts', ч: 'ch', ш: 'sh', щ: 'sh', ъ: '', ы: 'i', ь: '', э: 'e', ю: 'yu', я: 'ya' };
  const plain = (text) => text.toLowerCase().replace(/[ßæœøłđþıа-яёєіїґ]/g, (c) => SPELL[c] ?? c).normalize('NFD').replace(/[\u0300-\u036f'’`.]/g, '');
  // How a letter sounds in this word: C in Lucy, G in George, X in Xavier, CH in Michael and Charlotte.
  function pick(word, i, key, cyr) {
    const next = word[i + key.length] || '';
    if (key === 'c') return /[eiy]/.test(next) ? 's' : 'k';
    if (key === 'g') return !cyr && /[eiy]/.test(next) && word[i - 1] !== 'g' && next !== 'g' && !/^(gi[dlb]|ger[dt])/.test(word) ? 'j' : 'g';
    if (key === 'x') return i ? 'k s' : 'z';
    if (key === 'ch') return /[lr]/.test(next) || /mich(a|el$)|nich|z[ae]ch|malach|enoch|loch|koch|bach/.test(word) ? 'k' : /^(charl(o|en)|cher|chev|chey|chan(el|t))|mich(el|ell)|roch|chelle/.test(word) ? 'sh' : 'ch';
    return WAYS[key][0];
  }
  function parts(text, most = 4) {
    const cyr = /[\u0400-\u04ff]/.test(text);
    return plain(text).split(/[^a-z0-9]+/).filter(Boolean).slice(0, most).map((word) => {
      const out = [];
      for (let i = 0; i < word.length;) {
        const num = /^\d{1,6}/.exec(word.slice(i));
        if (num) { out.push({ say: num[0], ways: [numeral(+num[0]).join(' ')], at: 0 }); i += num[0].length; continue; }
        const pair = word.slice(i, i + 2), key = WAYS[pair] && pair.length === 2 ? pair : word[i];
        out.push({ say: key.toUpperCase(), ways: WAYS[key], at: Math.max(0, WAYS[key].indexOf(pick(word, i, key, cyr))), vowel: /^[aeiou]$/.test(key) && i > 0 });
        i += key.length;
      }
      return out;
    });
  }
  // A number: the biggest signs first, each as often as it is needed. Many small ones stand in two rows.
  function numeral(n) {
    const out = [];
    [['100000', 100000], ['10000', 10000], ['1000', 1000], ['o', 100], ['10', 10], ['1', 1]].forEach(([id, v]) => {
      const c = Math.floor(n / v);
      n %= v;
      if (!c) return;
      const key = id + 'x' + c;
      if (!S[key]) {
        const { w, h, d } = S[id], rows = h > 90 || c <= (id === '1' ? 4 : 2) ? 1 : 2, top = Math.ceil(c / rows), gap = id === '1' ? 10 : 5;
        let g = '';
        for (let k = 0; k < c; k++) {
          const r = k < top ? 0 : 1, m = r ? c - top : top;
          g += `<g transform="translate(${n1((k - r * top) * (w + gap) + (top - m) * (w + gap) / 2)} ${r * (h + 6)})">${d}</g>`;
        }
        S[key] = { w: top * (w + gap) - gap, h: rows * h + (rows - 1) * 6, d: g, n: `${c} × ${(v).toLocaleString('en-US')}`, lone: true };
      }
      out.push(key);
    });
    return out;
  }

  // ---------- From signs to a picture (the same sums as hg_groups() and hg_cartouche() in build/hieroglyphs.php) ----------
  const flat = (id) => S[id].h <= 56 && !S[id].lone;
  function groups(ids) {
    const out = [];
    for (let i = 0; i < ids.length;) {
      const g = [ids[i++]];
      let h = S[g[0]].h;
      while (flat(g[0]) && i < ids.length && g.length < 3 && flat(ids[i]) && h + 8 + S[ids[i]].h <= 116) { h += 8 + S[ids[i]].h; g.push(ids[i++]); }
      const k = Math.min(1, 100 / h);
      out.push({ g, w: Math.max(...g.map((x) => S[x].w)) * k, h: h * k, k });
    }
    return out;
  }
  // The signs side by side, 100 high: [width, drawing]. The first ones are painted; from number lit on they are only ink.
  const ink = (id) => (id === 'k' ? '#6b4a1e' : '#f3deaa');
  function line(ids, lit = Infinity) {
    let x = 0, o = '', n = 0;
    groups(ids).forEach(({ g, w, h, k }) => {
      let y = g.length === 1 && S[g[0]].stand ? 100 - h : (100 - h) / 2;
      g.forEach((id) => {
        o += `<g${n++ < lit ? '' : ` style="${Object.keys(base).map((c) => `--${c}:${ink(c)}`).join(';')}"`} transform="translate(${n1(x + (w - S[id].w * k) / 2)} ${n1(y)}) scale(${Math.round(k * 1000) / 1000})">${S[id].d}</g>`;
        y += (S[id].h + 8) * k;
      });
      x += w + 10;
    });
    return [x - 10, o];
  }
  function ring(w, h, end) {
    // w and h of the whole cartouche; its straight end is on the right, or at the bottom of a column. A whole number of twists goes around it.
    const tall = end === 'bottom', rw = w - (tall ? 18 : 29), rh = h - (tall ? 29 : 18), c = Math.min(56, rw / 2, rh / 2), r = `<rect x="9" y="9" width="${n1(rw)}" height="${n1(rh)}" rx="56"`;
    const round = 10 * Math.round((2 * (rw - 2 * c) + 2 * (rh - 2 * c) + 2 * Math.PI * c) / 10);
    const b = `<path d="${tall ? `M9 ${n1(h - 10)}H${n1(w - 9)}` : `M${n1(w - 10)} 9V${n1(h - 9)}`}"`;
    return `${r} fill="var(--in)" stroke="var(--k)" stroke-width="16"/>${r} fill="none" stroke="var(--go)" stroke-width="11"/>${r} fill="none" stroke="var(--gd)" stroke-width="11" pathLength="${round}" stroke-dasharray="2 8"/>`
      + `${b} stroke="var(--k)" stroke-width="18" stroke-linecap="round"/>${b} stroke="var(--go)" stroke-width="12.5" stroke-linecap="round"/>${b} stroke="var(--gd)" stroke-width="12.5" stroke-dasharray="2 8"/>`;
  }
  const cartouche = (ids) => { const [w, d] = line(ids); return { w: w + 98, h: 150, d: ring(w + 98, 150) + `<g transform="translate(42 25)">${d}</g>` }; };
  // A name from top to bottom: narrow signs share a row.
  function column(ids) {
    let y = 40, o = '';
    for (let i = 0; i < ids.length;) {
      const g = [ids[i++]];
      let w = S[g[0]].w, h = S[g[0]].h;
      while (i < ids.length && g.length < 3 && !S[g[0]].lone && !S[ids[i]].lone && w + 8 + S[ids[i]].w <= 106) { w += 8 + S[ids[i]].w; h = Math.max(h, S[ids[i]].h); g.push(ids[i++]); }
      const k = Math.min(1, 100 / w, 88 / h);
      let x = 75 - (w * k) / 2;
      g.forEach((id) => { o += `<g transform="translate(${n1(x)} ${n1(y + (h - S[id].h) * k)}) scale(${Math.round(k * 1000) / 1000})">${S[id].d}</g>`; x += (S[id].w + 8) * k; });
      y += h * k + 10;
    }
    return { w: 150, h: y + 40, d: ring(150, y + 40, 'bottom') + o };
  }

  // ---------- What the name is written on ----------
  const base = Object.fromEntries(sheet.dataset.colors.split(';').map((c) => c.split(':')));
  const all = (color, more) => Object.assign(Object.fromEntries(Object.keys(base).map((k) => [k, color])), more);
  const COLORS = {
    wall: base,
    papyrus: Object.assign({}, base, { in: '#f6e3b2', go: '#dca038' }),
    obelisk: all('#f6cf6c', { k: '#6b2f27', d: '#d99a3c', r: '#e6ab47', b: '#e6ab47', gd: '#b97a2f', in: '#d59a86' }),
    outline: all('#fff', { k: '#222', l: '#222', gd: '#222' }),
  };
  let seed = 1;
  const rnd = () => { seed = (seed * 16807) % 2147483647; return seed / 2147483647; };   // the same specks every time
  // The striped border of a painted tomb wall.
  function border(W, y, h, bare) {
    const n = Math.max(1, Math.round(W / (h * 9))) * 8, w = W / n, paint = ['#2a7fa8', '#fff2cf', '#5a9b57', '#fff2cf', '#b8562c', '#fff2cf', '#e5a93a', '#fff2cf'];
    let o = `<rect y="${n1(y)}" width="${W}" height="${n1(h)}" fill="${bare ? '#fff' : '#3a2413'}"/>`;
    for (let i = 0; i < n; i++) o += `<rect x="${n1(i * w + 1.5)}" y="${n1(y + 3)}" width="${n1(w - 3)}" height="${n1(h - 6)}" fill="${bare ? '#fff' : paint[i % 8]}"${bare ? ' stroke="#222" stroke-width="1.5"' : ''}/>`;
    return o;
  }
  const GROUND = {
    wall(W, H) {
      const f = Math.min(40, Math.max(18, H * 0.085));
      seed = 11;
      let o = `<rect width="${W}" height="${H}" fill="#efd9a6"/>`;
      for (let i = 0; i < 46; i++) o += `<ellipse cx="${n1(rnd() * W)}" cy="${n1(rnd() * H)}" rx="${n1(6 + rnd() * 70)}" ry="${n1(3 + rnd() * 16)}" fill="${i % 3 ? '#e6c98b' : '#f7e8c4'}" opacity=".5"/>`;
      return { o: o + border(W, 0, f) + border(W, H - f, f) + `<path d="M0 ${n1(f + 5)}H${W}M0 ${n1(H - f - 5)}H${W}" stroke="#b8562c" stroke-width="3"/>`, x: W * 0.05, y: f + 8, w: W * 0.9, h: H - 2 * f - 16 };
    },
    papyrus(W, H) {
      const x = W * 0.035, y = H * 0.06, w = W - 2 * x, h = H - 2 * y;
      seed = 5;
      const edge = [];
      const go = (ax, ay, bx, by, n) => { for (let i = 0; i < n; i++) edge.push(`${n1(ax + ((bx - ax) * i) / n + rnd() * 5 - 2.5)} ${n1(ay + ((by - ay) * i) / n + rnd() * 5 - 2.5)}`); };
      go(x, y, x + w, y, 34); go(x + w, y, x + w, y + h, 26); go(x + w, y + h, x, y + h, 34); go(x, y + h, x, y, 26);
      const d = `M${edge.join('L')}Z`;
      let o = `<rect width="${W}" height="${H}" fill="#7d9fb0"/><rect width="${W}" height="${H}" fill="#24506a" opacity=".35"/><path d="${d}" transform="translate(5 8)" fill="#17364a" opacity=".4"/><path d="${d}" fill="#e8c983"/><g clip-path="inset(0)">`;
      for (let i = 0, step = 9; i * step < h - 8; i++) o += `<path d="M${n1(x + 5)} ${n1(y + 5 + i * step)}H${n1(x + w - 5)}" stroke="${i % 4 ? '#d3ab5f' : '#c4974b'}" stroke-width="${n1(0.8 + rnd() * 2.4)}" opacity="${n1(0.3 + rnd() * 0.3)}"/>`;
      for (let i = 0, step = 26; i * step < w - 12; i++) o += `<path d="M${n1(x + 8 + i * step)} ${n1(y + 4)}V${n1(y + h - 4)}" stroke="#f6e2ad" stroke-width="${n1(2 + rnd() * 9)}" opacity=".28"/>`;
      return { o: `${o}</g><path d="${d}" fill="none" stroke="#a97c37" stroke-width="2.5"/>`, x: x + w * 0.035, y: y + 10, w: w * 0.93, h: h - 20 };
    },
    outline(W, H) {
      const f = Math.min(40, Math.max(18, H * 0.085));
      return { o: `<rect width="${W}" height="${H}" fill="#fff"/>` + border(W, 1, f, true) + border(W, H - f - 1, f, true), x: W * 0.04, y: f + 8, w: W * 0.92, h: H - 2 * f - 16 };
    },
  };
  // One cartouche for each word, in as many lines as make them biggest. A message has no rings: they are for names.
  function cartouches(words, area, plainly, lit = Infinity) {
    let left = lit;
    const c = words.map((ids) => {
      if (!plainly) return cartouche(ids);
      const [w, d] = line(ids, left);
      left = Math.max(0, left - ids.length);
      return { w, h: 100, d };
    });
    const gap = plainly ? 52 : 30, high = plainly ? 138 : 172, wide = (r) => r.reduce((a, b) => a + b.w + gap, -gap);
    let best = null;
    for (let cut = 0; cut < 2 ** (c.length - 1); cut++) {
      const rows = [[c[0]]];
      for (let i = 1; i < c.length; i++) if (cut & (1 << (i - 1))) rows.push([c[i]]); else rows[rows.length - 1].push(c[i]);
      const w = Math.max(...rows.map(wide)), h = rows.length * high - (plainly ? 38 : 22), k = Math.min((area.w - 20) / w, (area.h - 24) / h, plainly ? 1.5 : 2.1);
      if (!best || k > best.k) best = { rows, h, k };
    }
    let o = '', y = area.y + (area.h - best.h * best.k) / 2;
    best.rows.forEach((r) => {
      let x = area.x + (area.w - wide(r) * best.k) / 2;
      r.forEach((b) => { o += `<g transform="translate(${n1(x)} ${n1(y)}) scale(${Math.round(best.k * 1000) / 1000})">${plainly ? '' : `<rect x="8" y="12" width="${n1(b.w - 8)}" height="150" rx="62" fill="#5b3510" opacity="var(--shade)"/>`}${b.d}</g>`; x += (b.w + gap) * best.k; });
      y += high * best.k;
    });
    return o;
  }
  // A pair of obelisks above a temple wall, as they stood at a gate; one when there is no room for two.
  function obelisks(words, W, H) {
    const pair = W > H * 1.55, names = pair ? [words[0], words[1] || words[0]] : [words.flat()];
    const wallY = H * 0.86, tip = H * 0.05, a = Math.min(H * 0.36, W * (pair ? 0.2 : 0.42)), at = pair ? [W * 0.3, W * 0.7] : [W * 0.5];
    let o = `<defs><linearGradient id="hg-sky" x2="0" y2="1"><stop stop-color="#8fc9e6"/><stop offset=".7" stop-color="#e9f3ea"/><stop offset="1" stop-color="#fbe7bd"/></linearGradient></defs><rect width="${W}" height="${H}" fill="url(#hg-sky)"/>`
      + `<circle cx="${n1(W * 0.5)}" cy="${n1(H * (pair ? 0.3 : 0.2))}" r="${n1(H * 0.1)}" fill="#fff4cf" opacity="${pair ? 0.95 : 0}"/>`
      + `<path d="M0 ${n1(H * 0.8)}Q${n1(W * 0.2)} ${n1(H * 0.66)} ${n1(W * 0.45)} ${n1(H * 0.78)}T${W} ${n1(H * 0.72)}V${H}H0Z" fill="#f0cf8d"/>`;
    // the towers of the gate, with their flags
    const tower = (x, w, flip) => {
      const t = H * 0.36, y2 = H;
      return `<g transform="translate(${n1(x)} 0)${flip ? ' scale(-1 1)' : ''}"><path d="M${n1(w * 0.1)} ${n1(t)}H${n1(w * 0.9)}L${n1(w)} ${y2}H0Z" fill="#e2b975" stroke="#8a5a2a" stroke-width="2.5"/><path d="M${n1(w * 0.05)} ${n1(t)}H${n1(w * 0.95)}L${n1(w * 0.98)} ${n1(t - H * 0.045)}H${n1(w * 0.02)}Z" fill="#2a7fa8" stroke="#8a5a2a" stroke-width="2.5"/>`
        + `<path d="M${n1(w * 0.07)} ${n1(t + H * 0.03)}H${n1(w * 0.93)}" stroke="#b8562c" stroke-width="5"/><path d="M${n1(w * 0.26)} ${H}V${n1(H * 0.12)}M${n1(w * 0.62)} ${H}V${n1(H * 0.12)}" stroke="#8a4a22" stroke-width="5"/><path d="M${n1(w * 0.26)} ${n1(H * 0.12)}l${n1(w * 0.24)} 9l-${n1(w * 0.24)} 9ZM${n1(w * 0.62)} ${n1(H * 0.12)}l${n1(w * 0.24)} 9l-${n1(w * 0.24)} 9Z" fill="#b8562c"/></g>`;
    };
    const tw = pair ? W * 0.17 : W * 0.24;
    o += tower(pair ? W * 0.5 - tw * 1.16 : 0, tw) + tower(pair ? W * 0.5 + tw * 1.16 : W, tw, true);
    if (pair) o += `<path d="M${n1(W * 0.5 - tw * 0.3)} ${H}V${n1(H * 0.55)}H${n1(W * 0.5 + tw * 0.3)}V${H}Z" fill="#c8964f" stroke="#8a5a2a" stroke-width="2.5"/><path d="M${n1(W * 0.5 - tw * 0.36)} ${n1(H * 0.55)}h${n1(tw * 0.72)}v-${n1(H * 0.04)}h-${n1(tw * 0.72)}Z" fill="#2a7fa8" stroke="#8a5a2a" stroke-width="2.5"/>`;
    at.forEach((cx, i) => {
      // front and side of the shaft; it is wider at the foot, which the wall hides
      const top = a * 0.62, foot = a * 0.8, side = a * 0.13, y0 = tip + a * 0.52, y1 = H * 0.95;
      o += `<path d="M${n1(cx + top / 2)} ${n1(y0)}L${n1(cx + top / 2 + side)} ${n1(y0 - side * 0.5)}L${n1(cx + foot / 2 + side)} ${n1(y1)}H${n1(cx + foot / 2)}Z" fill="#a9604f"/><path d="M${n1(cx - top / 2)} ${n1(y0)}H${n1(cx + top / 2)}L${n1(cx + foot / 2)} ${n1(y1)}H${n1(cx - foot / 2)}Z" fill="#cf8c79"/>`
        + `<path d="M${n1(cx + top / 2)} ${n1(y0)}L${n1(cx + top / 2 + side)} ${n1(y0 - side * 0.5)}L${n1(cx + side * 0.4)} ${n1(tip)}Z" fill="#c9912f"/><path d="M${n1(cx - top / 2)} ${n1(y0)}H${n1(cx + top / 2)}L${n1(cx + side * 0.4)} ${n1(tip)}Z" fill="#f6cf5b"/>`;
      seed = 7 + i;
      for (let k = 0; k < 60; k++) { const y = y0 + rnd() * (y1 - y0), half = (top + ((foot - top) * (y - y0)) / (y1 - y0)) / 2; o += `<circle cx="${n1(cx + (rnd() * 2 - 1) * half * 0.94)}" cy="${n1(y)}" r="${n1(0.6 + rnd() * 1.5)}" fill="${k % 2 ? '#e6b3a3' : '#9d5545'}" opacity=".7"/>`; }
      o += `<path d="M${n1(cx - top / 2)} ${n1(y0)}H${n1(cx + top / 2)}L${n1(cx + side * 0.4)} ${n1(tip)}ZM${n1(cx + top / 2)} ${n1(y0)}L${n1(cx + top / 2 + side)} ${n1(y0 - side * 0.5)}L${n1(cx + side * 0.4)} ${n1(tip)}M${n1(cx - top / 2)} ${n1(y0)}L${n1(cx - foot / 2)} ${n1(y1)}M${n1(cx + top / 2)} ${n1(y0)}L${n1(cx + foot / 2)} ${n1(y1)}M${n1(cx + top / 2 + side)} ${n1(y0 - side * 0.5)}L${n1(cx + foot / 2 + side)} ${n1(y1)}" fill="none" stroke="#6b2f27" stroke-width="2.5" stroke-linejoin="round"/>`;
      // the name, again and again down to the wall when it is short
      const c = column(names[i]), room = wallY - y0 - 12, k = Math.min((top * 0.86) / c.w, room / c.h), times = Math.max(1, Math.min(4, Math.floor((room + 14 * k) / (c.h * k + 14 * k)))), step = room / times;
      for (let t = 0; t < times; t++) o += `<g transform="translate(${n1(cx - (c.w * k) / 2)} ${n1(y0 + 8 + t * step + (step - c.h * k) / 2)}) scale(${Math.round(k * 1000) / 1000})${i ? ` translate(${c.w} 0) scale(-1 1)` : ''}">${c.d}</g>`;
    });
    // the wall in front of the temple
    return o + `<rect y="${n1(wallY)}" width="${W}" height="${n1(H - wallY)}" fill="#e8c385"/>` + border(W, wallY, H * 0.05) + `<path d="M0 ${n1(H * 0.955)}H${W}" stroke="#c99a56" stroke-width="2"/>`;
  }
  function scene(look, W, H, words, o = {}) {
    const col = COLORS[look], style = Object.entries(col).map(([k, v]) => `--${k}:${v}`).join(';') + `;--shade:${look === 'outline' ? 0 : 0.22}`;
    let d = '';
    if (look === 'obelisk') d = obelisks(words, W, H);
    else { const g = GROUND[look](W, o.label ? H - 70 : H); d = g.o + cartouches(words, g, o.plainly, o.lit); }
    if (o.flip) d = `<g transform="translate(${W} 0) scale(-1 1)">${d}</g>`;
    if (o.label) d += `<rect y="${H - 70}" width="${W}" height="70" fill="${look === 'outline' ? '#fff' : '#142039'}"/><text x="40" y="${H - 23}" font-family="Georgia, serif" font-weight="700" font-size="40" fill="${look === 'outline' ? '#222' : '#fff'}">${o.label.replace(/[<>&]/g, '')}</text>`
      + `<text x="${W - 40}" y="${H - 25}" text-anchor="end" font-family="Verdana, sans-serif" font-size="24" fill="${look === 'outline' ? '#222' : '#f0b13c'}">atlasofcities.org</text>`;
    return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${W} ${H}" width="${W}" height="${H}" style="${style}">${d}</svg>`;
  }
  const use = (ids, z) => ids.map((id) => (S[id].lone ? `<svg viewBox="0 0 ${S[id].w} ${S[id].h}" width="${n1(S[id].w * z)}" height="${n1(S[id].h * z)}" aria-hidden="true">${S[id].d}</svg>`
    : `<svg viewBox="0 0 ${S[id].w} ${S[id].h}" width="${n1(S[id].w * z)}" height="${n1(S[id].h * z)}" aria-hidden="true"><use href="#hg-${id}"/></svg>`)).join('');

  // ---------- Secret messages: the text in the link is turned around, so that nobody reads it by accident ----------
  const pack = (text) => [...btoa(String.fromCharCode(...new TextEncoder().encode(text)))].reverse().join('').replace(/=/g, '').replace(/\+/g, '-').replace(/\//g, '_');
  const unpack = (code) => {
    try {
      const raw = atob([...code.replace(/-/g, '+').replace(/_/g, '/')].reverse().join(''));
      return new TextDecoder('utf-8', { fatal: true }).decode(Uint8Array.from(raw, (c) => c.charCodeAt(0))).slice(0, 60);
    } catch { return ''; }
  };

  // ---------- The maker: "full" on its own page, "small" on two places, "note" for a secret message ----------
  document.querySelectorAll('[data-hiero]').forEach((box) => {
    const $ = (q) => box.querySelector(q), input = $('.hg-in'), stage = $('.hg-stage'), list = $('.hg-chips'), say = $('.hg-say'), hint = $('.hg-hint');
    const full = box.dataset.hiero === 'full', note = box.dataset.hiero === 'note', page = box.closest('.hg-page');
    // A link with a secret message turns the big maker into a reader.
    const got = full && /^#m=(.+)/.exec(location.hash), secret = got && parts(unpack(got[1]), 8).length ? unpack(got[1]) : '', most = note || secret ? 8 : 4;
    let words = [], look = secret ? 'papyrus' : box.dataset.look || 'wall', flip = false, bare = false, tick = 0, mine = false, lit;
    const signs = () => words.map((w) => w.flatMap((p) => (p.off ? [] : p.ways[p.at].split(' ')))).filter((w) => w.length);
    const name = () => input.value.trim() || box.dataset.example;

    function draw() {
      const s = signs(), r = stage.getBoundingClientRect();
      if (!r.width) return;
      stage.innerHTML = scene(look, Math.round(r.width), Math.round(r.height), s.length ? s : [['egg']], { flip, plainly: note || !!secret, lit });
      stage.setAttribute('role', 'img');
      stage.setAttribute('aria-label', `${secret ? 'A secret message' : name() + ' in hieroglyphs'}: ${s.flat().map((id) => S[id].n).join(', ')}`);
    }
    function chips() {
      if (!list) return;
      list.textContent = '';
      words.forEach((w, wi) => {
        if (wi) list.append(el('li', 'hg-gap'));
        w.forEach((p) => {
          const li = el('li'), b = el('button', 'hg-chip' + (p.off ? ' off' : '')), art = el('span', 'hg-chip-art'), ids = p.ways[p.at].split(' ');
          b.type = 'button';
          art.innerHTML = use(ids, Math.min(0.5, 58 / ids.reduce((a, id) => a + S[id].w, 0)));
          b.append(art, el('b', '', p.say));
          b.setAttribute('aria-label', `${p.say}: ${p.off ? 'left out' : ids.map((id) => S[id].n).join(' and ')}. Change it`);
          b.addEventListener('click', () => {
            p.touched = true;
            if (p.off) { p.off = false; p.at = 0; } else if (p.at < p.ways.length - 1) p.at++; else if (signs().flat().length > 1) p.off = true; else p.at = 0;
            const at = [...list.querySelectorAll('.hg-chip')].indexOf(b);
            chips(); draw();
            list.querySelectorAll('.hg-chip')[at].focus({ preventScroll: true });
          });
          li.append(b);
          list.append(li);
        });
      });
      // A long name gets smaller cards, so that it stays on one line (or two, on a phone).
      list.style.zoom = 1;
      const cards = [...list.children], lines = () => new Set(cards.map((li) => li.offsetTop)).size, fit = list.clientWidth / cards.reduce((a, li) => a + li.offsetWidth + 6, -6), most1 = fit > 0.64 ? 1 : 2;
      let z = fit >= 1 ? 1 : fit > 0.64 ? fit : Math.max(0.64, Math.min(list.clientWidth > 600 ? 0.72 : 1, fit * 1.9));
      list.style.zoom = z;
      while (lines() > most1 && z > 0.55) list.style.zoom = z *= 0.97;
    }
    // What was changed by hand stays when more letters are typed after it.
    function read() {
      if (secret) { solve(); return; }
      const old = words.map((w) => w.slice());
      words = parts(name(), most);
      if (hint) hint.textContent = words.length ? hint.dataset.tip : 'Please type it with the letters A to Z.';
      if (!words.length) words = parts(box.dataset.example, most);
      words.forEach((w, wi) => w.forEach((p, i) => {
        const o = old[wi]?.[i];
        if (o?.touched && o.say === p.say) Object.assign(p, { at: Math.min(o.at, p.ways.length - 1), off: o.off, touched: true });
        else p.off = bare && !!p.vowel;
      }));
      chips(); draw();
      clearTimeout(tick);
      if (say) tick = setTimeout(() => { say.textContent = mine ? stage.getAttribute('aria-label') : ''; }, 700);
    }
    // Reading a message: every sign that is read turns from ink to paint. K and C are the same sign, so both are right.
    function solve() {
      const ids = (text) => parts(text, 8).flatMap((w) => w.flatMap((p) => p.ways[p.at].split(' '))), want = ids(secret), typed = ids(input.value);
      words = parts(secret, 8);
      lit = 0;
      while (lit < typed.length && typed[lit] === want[lit]) lit++;
      draw();
      const won = lit === want.length && typed.length === lit;
      box.classList.toggle('won', won);
      hint.textContent = won ? 'You read it! ' : lit < typed.length ? 'Not quite. Look again at the first sign without color.' : hint.dataset.tip;
      if (won) { const a = el('a', 'btn btn-sm', 'Write one back'); a.href = '#note-h'; hint.append(a); }
      if (say) say.textContent = won ? `You read it: ${secret}` : `${lit} of ${want.length} signs read`;
    }
    if (secret) {
      box.classList.add('hg-reads');
      $('h1').textContent = 'You got a secret message';
      $('.hg-form label').textContent = 'What does it say?';
      input.placeholder = '';
      input.maxLength = 60;
      hint.dataset.tip = 'Every sign you read turns to color.';
      page.querySelector('.hg-tip').textContent = 'Find each sign here, and tap it to type its letter.';
    }
    input.addEventListener('input', () => { mine = true; read(); });
    box.querySelectorAll('form').forEach((f) => f.addEventListener('submit', (e) => e.preventDefault()));
    box.querySelectorAll('[data-look]').forEach((b) => b !== box && b.addEventListener('click', () => {
      look = b.dataset.look;
      box.querySelectorAll('[data-look]').forEach((x) => x !== box && x.setAttribute('aria-pressed', x === b));
      stage.dataset.on = look;
      draw();
    }));
    $('[data-flip]')?.addEventListener('click', (e) => { flip = !flip; e.currentTarget.setAttribute('aria-pressed', flip); draw(); });
    $('[data-bare]')?.addEventListener('click', (e) => {
      bare = !bare;
      e.currentTarget.setAttribute('aria-pressed', bare);
      words.flat().forEach((p) => { if (p.vowel) p.off = bare; });
      chips(); draw();
    });
    $('[data-print]')?.addEventListener('click', () => { page.classList.toggle('print-note', note); window.print(); });
    // A small maker hands its name and what it is written on to the big one, which takes them out of the address again.
    $('[data-big]')?.addEventListener('click', (e) => { e.currentTarget.hash = `${look}=${encodeURIComponent(input.value.trim())}`; });
    const given = full && /^#(wall|papyrus|obelisk|outline)=(.*)/.exec(location.hash);
    if (given) {
      look = given[1];
      try { input.value = decodeURIComponent(given[2]).slice(0, input.maxLength); } catch { /* a broken link: start empty */ }
      history.replaceState(null, '', location.pathname);
      box.querySelectorAll('[data-look]').forEach((x) => x.setAttribute('aria-pressed', x.dataset.look === look));
      stage.dataset.on = look;
    }
    // The link with the message: the phone's own share window, or a copy.
    $('[data-send]')?.addEventListener('click', async () => {
      const url = location.origin + location.pathname + '#m=' + pack(name()), out = $('.hg-sent');
      try {
        if (navigator.share && matchMedia('(pointer: coarse)').matches) { await navigator.share({ title: 'A secret message in hieroglyphs', url }); return; }
        await navigator.clipboard.writeText(url);
        out.textContent = 'Copied! Paste it into a message to your friend.';
      } catch (err) { if (err.name !== 'AbortError') { out.textContent = 'Copy this link: '; const a = el('a', '', url); a.href = url; out.append(a); } }
    });
    $('[data-save]')?.addEventListener('click', async (e) => {
      const b = e.currentTarget, W = 1600, H = 900, im = new Image();
      b.disabled = true;
      try {
        im.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(scene(look, W, H, signs(), { flip, label: name() }));
        await im.decode();
        const c = el('canvas');
        c.width = W; c.height = H;
        c.getContext('2d').drawImage(im, 0, 0, W, H);
        const file = await new Promise((ok) => c.toBlob(ok));
        const a = el('a');
        a.href = URL.createObjectURL(file);
        a.download = (plain(name()).replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'name') + '-in-hieroglyphs.png';
        a.click();
        setTimeout(() => URL.revokeObjectURL(a.href), 5000);
      } catch { if (hint) hint.textContent = 'The picture could not be made in this browser. Print works too.'; }
      b.disabled = false;
    });
    // On paper the picture is as wide as the sheet.
    window.addEventListener('beforeprint', () => { stage.innerHTML = scene(look, 1000, 470, signs(), { flip, plainly: note || !!secret, lit }); });
    window.addEventListener('afterprint', () => { page.classList.remove('print-note'); draw(); });
    new ResizeObserver(() => { draw(); if (!secret) chips(); }).observe(stage);
    // A letter of the chart types itself.
    if (full) document.querySelectorAll('[data-type]').forEach((b) => b.addEventListener('click', () => {
      if (input.value.length + b.dataset.type.length > input.maxLength) return;
      input.value += b.dataset.type;
      if (input.value.length === b.dataset.type.length) input.value = b.dataset.type[0] + b.dataset.type.slice(1).toLowerCase();
      mine = true;
      read();
    }));
    box.hidden = false;
    read();
    box.classList.add('ready');
  });

  // ---------- Numbers ----------
  document.querySelectorAll('[data-hg-num]').forEach((box) => {
    const input = box.querySelector('input'), out = box.querySelector('.hg-num-out');
    const draw = () => {
      const n = Math.min(999999, Math.max(0, parseInt(input.value.replace(/\D/g, ''), 10) || 0));
      if (!n) { out.textContent = input.value ? 'The Egyptians had no sign for zero in a number.' : ''; out.setAttribute('aria-label', out.textContent || 'No number yet'); return; }
      // As big as fits, on two lines when there are many signs.
      const ids = numeral(n), need = ids.reduce((a, id) => a + S[id].w + 14, 0), room = out.clientWidth - 32;
      out.innerHTML = use(ids, need * 0.86 < room ? 0.86 : Math.min(0.86, (room * 1.7) / need));
      out.setAttribute('aria-label', `${n.toLocaleString('en-US')} in Egyptian numbers: ${ids.map((id) => S[id].n).join(', ')}`);
    };
    out.setAttribute('role', 'img');
    input.addEventListener('input', draw);
    draw();
    box.classList.add('ready');
  });

  // Another message opened in the same tab.
  window.addEventListener('hashchange', () => { if (/^#m=/.test(location.hash)) location.reload(); });

  // ---------- Crack the code: signs of the first name give letters of the second ----------
  document.querySelectorAll('[data-crack]').forEach((box) => {
    const known = box.querySelectorAll('.hg-oval > li[data-s]'), signs = box.querySelectorAll('.hg-oval button'), who = box.querySelector('.hg-who'), done = box.querySelector('.hg-done');
    const show = (b) => { b.classList.add('known'); b.lastElementChild.textContent = b.dataset.c; b.setAttribute('aria-label', `${b.dataset.c}, ${S[b.dataset.s].n}`); };
    signs.forEach((b) => b.addEventListener('click', () => {
      if (b.classList.contains('known')) return;
      const twin = [...known].find((k) => k.dataset.s === b.dataset.s);
      if (!twin) { b.classList.remove('no'); void b.offsetWidth; b.classList.add('no'); return; }
      twin.classList.add('known');
      show(b);
      if (box.querySelectorAll('button.known').length === 3 && done.hidden) who.hidden = false;
    }));
    who.addEventListener('click', (e) => {
      const b = e.target.closest('button');
      if (!b) return;
      if (!('right' in b.dataset)) { b.classList.add('wrong'); b.disabled = true; return; }
      signs.forEach(show);
      who.hidden = true;
      done.hidden = false;
    });
  });
})();
