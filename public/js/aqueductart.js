// Roman aqueducts: the rules of the game and every drawing of one (/play/aqueduct/, the two aqueduct guides, the printables
// and the share picture). The game is in aqueduct.js; tools/make-aqueduct-pictures.sh makes the finished pictures.
//
// A land is the ground cut open and seen from the side: its height at the spring, at every post and at the city, in steps.
// The channel has a height at every post too. Where it lies on the ground it is a covered ditch, above it a bridge of
// arches, below it a tunnel with shafts. Every stretch has to go down one or two steps.
window.Aqueduct = (() => {
  'use strict';
  const f1 = v => Math.round(v * 10) / 10;

  // ---------- Rules ----------
  // Weeks of work at one post: d is how many steps the channel runs above the ground (below it: less than 0).
  const work = d => d > 1 ? Math.floor(d * d / 2) + d - 1 : d < -1 ? 3 - d : 1;
  const kind = d => d > 1 ? 'arches' : d < -1 ? 'tunnel' : 'ditch';
  const weeks = (land, h) => land.g.reduce((sum, g, k) => k && k < land.g.length - 1 ? sum + work(h[k] - g) : sum, 0);
  // What is wrong with stretch k (from post k - 1 to post k), or nothing.
  const fault = (h, k) => { const d = h[k - 1] - h[k]; return d < 0 ? 'up' : d === 0 ? 'flat' : d > 2 ? 'steep' : ''; };
  const faults = h => h.map((v, k) => k ? fault(h, k) : '');

  // The least work a land can take, and one way to do it.
  function best(land) {
    const N = land.g.length - 1;
    let ways = new Map([[land.g[0], [0, [land.g[0]]]]]);
    for (let k = 1; k <= N; k++) {
      const next = new Map();
      for (const [v, [cost, path]] of ways) for (const d of [1, 2]) {
        const q = v - d, c = cost + (k < N ? work(q - land.g[k]) : 0);
        if (!next.has(q) || next.get(q)[0] > c) next.set(q, [c, [...path, q]]);
      }
      ways = next;
    }
    const way = ways.get(land.end);
    return way ? { weeks: way[0], h: way[1] } : null;
  }
  const three = b => Math.floor(b * 1.1), two = b => Math.floor(b * 1.35);
  const stars = (w, b) => w <= three(b) ? 3 : w <= two(b) ? 2 : 1;

  // ---------- Lands ----------
  // g: the ground, from the spring to the city; end: where the channel has to arrive; river: the post it flows at.
  const LANDS = [
    { name: 'First water', g: [17, 15, 15, 12, 11, 9, 8, 7, 5], end: 6 },
    { name: 'Over the stream', g: [17, 16, 14, 10, 8, 10, 10, 8, 5], end: 6, river: 4 },
    { name: 'Through the hill', g: [18, 16, 15, 19, 20, 17, 11, 9, 6], end: 7 },
    { name: 'The deep valley', g: [20, 18, 17, 8, 2, 6, 10, 9, 6], end: 7, river: 4 },
    { name: 'Two valleys', g: [21, 19, 14, 9, 15, 17, 15, 8, 3, 7, 6], end: 7, river: 8 },
    { name: 'Hill, valley, hill', g: [21, 19, 22, 23, 17, 7, 3, 9, 14, 10, 6], end: 7, river: 6 },
    { name: 'Across the plain', g: [19, 17, 12, 6, 4, 3, 3, 3, 3, 4, 5], end: 6 },
    { name: 'All the way to Rome', g: [23, 21, 24, 20, 11, 5, 10, 16, 9, 4, 6], end: 7, river: 5 },
  ];
  // Any number makes a land, and the same number always makes the same one, so a whole class can build in it.
  function random(n) {
    let a = (n * 2654435761 + 97) >>> 0;
    const rnd = () => { a = (a + 0x6d2b79f5) >>> 0; let t = Math.imul(a ^ (a >>> 15), 1 | a); t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t; return ((t ^ (t >>> 14)) >>> 0) / 4294967296; };
    for (let turn = 0; ; turn++) {
      const N = 10, top = 19 + Math.floor(rnd() * 4), end = top - 13 - Math.floor(rnd() * 4), bumps = [];
      for (let c = 1.5 + rnd() * 1.5, up = rnd() < .45; c < 9.2; c += 2 + rnd() * 2.2, up = rnd() < .2 ? up : !up) bumps.push([c, .8 + rnd() * .9, (up ? 1 : -1) * (up ? 3 + rnd() * 5 : 4 + rnd() * 8)]);
      const g = Array.from({ length: N + 1 }, (_, k) => Math.max(1, Math.min(24, Math.round(top - (top - end) * k / N + bumps.reduce((s, [c, w, h]) => s + h * Math.exp(-(((k - c) / w) ** 2)), 0) + rnd() * 1.6 - .8))));
      g[0] = top; g[N] = end - 1;
      if (g.some((v, k) => k && Math.abs(v - g[k - 1]) > 10) || g[1] > top + 2 || g[1] < top - 5 || Math.abs(g[N - 1] - end) > 5) continue;
      const land = { name: 'Land ' + n, n, g, end }, b = best(land), low = g.indexOf(Math.min(...g.slice(1, N)));
      if (!b || b.weeks < 45 || b.weeks > 260 || !faults([...g.slice(0, N), end]).some(Boolean)) continue;
      // Not too easy: few of all the ways are good ones.
      let all = 0, good = 0;
      const walk = (k, v, c) => { if (k > N) { if (v === end) { all++; good += c <= three(b.weeks); } return; } for (const d of [1, 2]) if (v - d - end >= N - k && v - d - end <= 2 * (N - k)) walk(k + 1, v - d, c + (k < N ? work(v - d - g[k]) : 0)); };
      walk(1, top, 0);
      if (good / all > .14 && turn < 300) continue;
      if (g[low] < 7 && low > 1 && low < N - 1) land.river = low;
      return land;
    }
  }
  const start = land => [...land.g.slice(0, -1), land.end];      // the channel lies on the ground, up and down with it

  // ---------- Drawing ----------
  // Where everything is: o.W and o.H the size, o.left and o.right the room for the spring and the city, o.top the sky.
  function plan(land, o) {
    const g = land.g, N = g.length - 1, cw = (o.W - o.left - o.right) / N, u = (o.H - o.top - o.bottom) / 24;
    const X = k => o.left + k * cw, Y = v => o.H - o.bottom - v * u;
    // The ground between the posts: a smooth line that never goes higher or lower than its two posts.
    const px = [-30, o.left * .3, o.left * .66, ...g.map((_, k) => X(k)), o.W + 30], pv = [g[0] + 6, g[0] + 3.2, g[0] + .1, ...g, g[N]];
    const s = px.map((x, i) => i ? (pv[i] - pv[i - 1]) / (x - px[i - 1]) : 0), m = px.map((_, i) => !i || i === px.length - 1 || s[i] * s[i + 1] <= 0 ? 0 : 2 * s[i] * s[i + 1] / (s[i] + s[i + 1]));
    const ground = x => {
      let i = 1;
      while (i < px.length - 1 && x > px[i]) i++;
      const w = px[i] - px[i - 1], t = Math.max(0, Math.min(1, (x - px[i - 1]) / w)), a = pv[i - 1], b = pv[i];
      return a * (2 * t ** 3 - 3 * t * t + 1) + b * (3 * t * t - 2 * t ** 3) + w * (m[i - 1] * (t ** 3 - 2 * t * t + t) + m[i] * (t ** 3 - t * t));
    };
    const band = x => { const t = Math.max(0, Math.min(1, (x - X(N) + cw * .3) / (o.right * .35))); return o.band + (o.city - o.band) * t * t * (3 - 2 * t); };
    return { ...o, land, N, cw, u, X, Y, m: Math.max(1, Math.round(cw / o.bay)), gy: x => Y(ground(x)), band };
  }
  // The height of the channel at x, in pixels.
  const channel = (P, h) => x => { const k = Math.max(0, Math.min(P.N - 1, Math.floor((x - P.left) / P.cw))), t = Math.max(0, Math.min(1, (x - P.X(k)) / P.cw)); return P.Y(h[k] + (h[k + 1] - h[k]) * t); };
  const along = (fn, a, b, step) => { const n = Math.max(1, Math.ceil(Math.abs(b - a) / step)); let d = ''; for (let i = 0; i <= n; i++) { const x = a + (b - a) * i / n; d += (i ? 'L' : '') + f1(x) + ' ' + f1(fn(x)); } return d; };
  const dice = seed => () => { seed = (seed * 16807) % 2147483647; return seed / 2147483647; };

  const DEFS = P => {
    const k = P.s;
    let blocks = '';
    [['#e8cd9b', 0, 0, 22], ['#dfc08a', 22, 0, 18], ['#e3c691', -9, 9, 20], ['#ebd3a5', 11, 9, 21], ['#dcbb83', 32, 9, 17]].forEach(([c, x, y, w]) => { blocks += `<rect x="${x + .5}" y="${y + .5}" width="${w - 1}" height="8" rx="1" fill="${c}"/>`; if (x + w > 40) blocks += `<rect x="${x - 39.5}" y="${y + .5}" width="${w - 1}" height="8" rx="1" fill="${c}"/>`; });
    return `<defs><linearGradient id="aq-sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#a9d3ee"/><stop offset=".55" stop-color="#dcecf0"/><stop offset="1" stop-color="#f3efdc"/></linearGradient>`
      + `<linearGradient id="aq-earth" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#b98a58"/><stop offset=".5" stop-color="#a27247"/><stop offset="1" stop-color="#7d5433"/></linearGradient>`
      + `<linearGradient id="aq-grass" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#b9bd68"/><stop offset="1" stop-color="#8fa84c"/></linearGradient>`
      + `<pattern id="aq-stone" width="40" height="18" patternUnits="userSpaceOnUse" patternTransform="scale(${k})"><rect width="40" height="18" fill="#c49a60"/>${blocks}</pattern>`
      + `<pattern id="aq-paving" width="22" height="10" patternUnits="userSpaceOnUse" patternTransform="scale(${k})"><rect width="22" height="10" fill="#cdb48b"/><path d="M.5 .5h10v4h-10zM11.500 .5h10v4h-10zM-5 5.500h10v4h-10zM6 5.500h10v4h-10zM17 5.500h10v4h-10z" fill="#e2cda6"/></pattern>`
      + `<filter id="aq-pale" color-interpolation-filters="sRGB"><feColorMatrix type="saturate" values=".12"/><feComponentTransfer><feFuncR type="linear" slope=".62" intercept=".3"/><feFuncG type="linear" slope=".62" intercept=".28"/><feFuncB type="linear" slope=".62" intercept=".24"/></feComponentTransfer></filter></defs>`;
  };

  const TREES = {
    cypress: '<path d="M-1.200 0h2.400v-5h-2.400z" fill="#6b4a2c"/><path d="M0-3C-6-7-6.500-20 0-40C6.500-20 6-7 0-3Z" fill="#4c6b3a"/><path d="M0-3C6-7 6.500-20 0-40C2.500-22 2.500-10 0-3Z" fill="#36512c"/>',
    pine: '<path d="M-1.300 0C-1-9 .4-13 0-20h2.200C2.600-12 1.300-7 1.700 0z" fill="#7a5433"/><path d="M-15-21C-14-29-6-33 1-33S17-29 17-21C11-18-9-18-15-21Z" fill="#5c7d3a"/><path d="M-12-25C-9-31-3-33 1-33S12-31 14-26C6-28-5-28-12-25Z" fill="#7d9d4d"/>',
    olive: '<path d="M-1.400 0C-1-4-2-6-3-9h5C1.500-6 1-3 1.600 0z" fill="#75583a"/><path d="M-10-10C-12-16-7-19-4-18C-2-23 6-22 6-18C11-19 13-13 9-10C5-7-6-7-10-10Z" fill="#8a9b62"/><path d="M-6-15C-4-20 3-21 5-17C2-18-2-17-6-15Z" fill="#a9b783"/>',
    bush: '<path d="M-7 0C-9-5-4-8-1-7C2-10 8-7 7-3C7-1 6 0 5 0Z" fill="#7c9546"/><path d="M-4-5C-2-8 3-8 5-5C2-6-1-6-4-5Z" fill="#9db35e"/>',
  };

  // Everything behind the channel: sky, far hills, the grass with its trees, the ground cut open.
  function land(P) {
    const { W, H, gy, band, u, s } = P, rnd = dice(P.land.g.reduce((a, v) => a * 31 % 9973 + v, 7) * 97 + 1), back = x => gy(x) - band(x), N = P.N;
    const hillsH = Math.max(H * .74, W * 533 / 1600 * .8), hillsW = hillsH * 1600 / 533;
    let out = `<rect width="${W}" height="${H}" fill="url(#aq-sky)"/><rect y="${f1(H * .72)}" width="${W}" height="${f1(H * .28)}" fill="#a9a55e"/>`
      + `<image href="/assets/worlds/roman/horizon-${W > 700 ? 1600 : 960}.webp" x="${f1(Math.min(0, (W - hillsW) * .62))}" y="${f1(H * .8 - hillsH)}" width="${f1(Math.max(W, hillsW))}" height="${f1(hillsH)}" preserveAspectRatio="none" opacity=".82"/>`;
    // A bank of trees far down in a valley, so that it looks deep.
    out += `<path d="M0 ${f1(H * .8)}${along(x => H * .78 + Math.sin(x / 90) * 5 + Math.sin(x / 37) * 3, 0, W, 24).replace(/^/, 'L')}V${H}H0Z" fill="#8c9a50"/>`;
    // The grass, as wide as the ground is deep, and what stands on it.
    out += `<path d="M-6 ${f1(gy(-6) + 4)}L${along(back, -6, W + 6, 8)}L${W + 6} ${f1(gy(W) + 4)}L${along(x => gy(x) + 3, W + 6, -6, 8)}Z" fill="url(#aq-grass)"/>`;
    out += `<path d="M${along(back, -6, W + 6, 8)}" fill="none" stroke="#cfd084" stroke-width="${f1(1.6 * s)}"/>`;
    const r = P.land.river;
    if (r) {
      const x = P.X(r), a = Math.min(30 * s, P.cw * .42), y = gy(x), yb = y - band(x);
      out += `<path d="M${f1(x - a * .7)} ${f1(yb)}C${f1(x - a * .2)} ${f1(yb + 3)} ${f1(x + a * .2)} ${f1(yb + 3)} ${f1(x + a * .5)} ${f1(yb)}L${f1(x + a)} ${f1(y + 4)}H${f1(x - a)}Z" fill="#6fb6d6"/><path d="M${f1(x - a * .4)} ${f1(yb + band(x) * .4)}h${f1(a * .5)}M${f1(x - a * .1)} ${f1(yb + band(x) * .7)}h${f1(a * .6)}" stroke="#d5edf7" stroke-width="${f1(1.4 * s)}" stroke-linecap="round"/>`;
    }
    const trees = [], step = 26 * s;
    for (let x = 8 * s + rnd() * 10; x < P.X(N) - 12 * s; x += step * (.55 + rnd() * 1.5)) {
      if (Math.abs(x - P.left * .72) < P.left * .36 || (r && Math.abs(x - P.X(r)) < 34 * s)) continue;
      const steep = Math.abs(gy(x + 6) - gy(x - 6)) / 12, w = rnd(), kind = steep > .9 ? 'bush' : w < .32 ? 'cypress' : w < .5 ? 'pine' : w < .8 ? 'olive' : 'bush';
      trees.push([gy(x) - band(x) * (.45 + rnd() * .5), `<g transform="translate(${f1(x)} ${f1(gy(x) - band(x) * (.4 + rnd() * .5))}) scale(${f1((.8 + rnd() * .35) * s * 10) / 10})">${TREES[kind]}</g>`]);
    }
    return out + trees.sort((a, b) => a[0] - b[0]).map(t => t[1]).join('');
  }
  function earth(P) {
    const { W, H, gy, s, u } = P, rnd = dice(P.land.g.reduce((a, v) => a * 17 % 7919 + v, 3) * 53 + 5);
    let out = `<path d="M-6 ${H + 4}L${along(gy, -6, W + 6, 6)}V${H + 4}Z" fill="url(#aq-earth)"/>`;
    // Layers, stones and roots: dark soil on top, clay, then rock.
    const layer = (a, b, wave) => x => P.Y(((P.H - P.bottom - gy(x)) / u) * a - b + Math.sin(x / (wave * s)) * .35);
    out += `<path d="M-6 ${H + 4}L${along(layer(.74, 1.6, 34), -6, W + 6, 14)}V${H + 4}Z" fill="#8f6340" opacity=".55"/><path d="M-6 ${H + 4}L${along(layer(.44, 1.4, 47), -6, W + 6, 14)}V${H + 4}Z" fill="#6d4a30" opacity=".6"/>`;
    let stones = '';
    for (let i = 0, n = Math.round(W * H / 5200 / (s * s)); i < n; i++) {
      const x = rnd() * W, top = gy(x) + 16 * s, y = top + rnd() * (H - top), w = (2.5 + rnd() * 6) * s, t = (y - top) / Math.max(1, H - top);
      if (H - top < 8) continue;
      stones += `<path d="M${f1(x - w)} ${f1(y)}q${f1(w * .3)} ${f1(-w * .8)} ${f1(w)} ${f1(-w * .7)}t${f1(w)} ${f1(w * .6)}q${f1(-w * .2)} ${f1(w * .6)} ${f1(-w)} ${f1(w * .6)}t${f1(-w)} ${f1(-w * .5)}z" fill="${rnd() < .5 ? '#c9a77c' : '#59402b'}" opacity="${f1(.35 + t * .25)}"/>`;
    }
    out += stones + `<path d="M${along(x => gy(x) + 4.5 * s, -6, W + 6, 6)}" fill="none" stroke="#5f4026" stroke-width="${f1(9 * s)}"/><path d="M${along(x => gy(x) + .5 * s, -6, W + 6, 6)}" fill="none" stroke="#6f9440" stroke-width="${f1(4.5 * s)}"/><path d="M${along(x => gy(x) - 1.4 * s, -6, W + 6, 6)}" fill="none" stroke="#a9c25c" stroke-width="${f1(1.6 * s)}"/>`;
    const r = P.land.river;
    if (r) {
      const x = P.X(r), a = Math.min(30 * s, P.cw * .42), y = gy(x);
      out += `<path d="M${f1(x - a)} ${f1(y - 1)}H${f1(x + a)}C${f1(x + a * .7)} ${f1(y + 13 * s)} ${f1(x - a * .7)} ${f1(y + 13 * s)} ${f1(x - a)} ${f1(y - 1)}Z" fill="#3f8fb8"/><path d="M${f1(x - a)} ${f1(y)}H${f1(x + a)}" stroke="#bfe3f2" stroke-width="${f1(2 * s)}"/>`;
    }
    // The square in front of the city's houses.
    const c = P.X(P.N) - 6 * s;
    return out + `<path d="M${f1(c + 12 * s)} ${f1(gy(W) - P.city - 8 * s)}H${W}v${f1(10 * s)}H${f1(c + 12 * s)}Z" fill="url(#aq-stone)"/><path d="M${f1(c + 10 * s)} ${f1(gy(W) - P.city - 8 * s)}H${W}" stroke="#f3e0b8" stroke-width="${f1(3 * s)}"/><path d="M${f1(c + 14 * s)} ${f1(gy(W) - P.city)}H${W}V${f1(gy(W) + 1)}H${f1(c)}Z" fill="url(#aq-paving)"/><path d="M${f1(c)} ${f1(gy(W) + 1.500)}H${W}" stroke="#a88a5e" stroke-width="${f1(4 * s)}"/>`;
  }

  // The bridge: stone from the channel down to the ground, in rows, with an arch in every bay.
  function bridge(P, h) {
    const { gy, s, N, m } = P, top = channel(P, h), under = x => top(x) + P.pipe * .5, bw = P.cw / m, pier = Math.max(5.5 * s, bw * .24), x0 = P.left, x1 = P.X(N);
    const parts = [];
    for (let x = x0, a = null; x <= x1 + 2; x += 2) {
      const over = x <= x1 && gy(x) - under(x) > 2;
      if (over && a === null) a = x;
      if (!over && a !== null) { if (x - a > 4) parts.push([a, Math.min(x, x1)]); a = null; }
    }
    let out = '';
    for (const [a, b] of parts) {
      let tall = 0;
      for (let x = a; x <= b; x += 4) tall = Math.max(tall, gy(x) - under(x));
      const row = Math.max(bw * 1.55, 44 * s), small = tall > row * 1.75, lines = [];      // where each row begins, below the channel
      lines.push(0);
      if (small) lines.push(bw * .62);
      while (lines[lines.length - 1] + row * 1.2 < tall) lines.push(lines[lines.length - 1] + row);
      let wall = `M${along(under, a, b, P.cw / 4)}L${along(x => Math.max(under(x), gy(x)) + 7 * s, b, a, 8)}Z`, inner = '', rings = '', shade = '', decks = '';
      lines.forEach((from, i) => {
        const to = lines[i + 1] ?? 1e4, half = small && !i, w = half ? bw / 2 : bw, p = half ? pier * .62 : pier * (1 + i * .1), first = Math.floor((a - x0) / w), last = Math.ceil((b - x0) / w);
        if (i) decks += `<path d="M${along(x => under(x) + from, ...clip(x => gy(x) - under(x) > from - 1, a, b), P.cw / 4)}"/>`;
        for (let j = first; j < last; j++) {
          const l = x0 + j * w + p / 2, r = x0 + (j + 1) * w - p / 2, mid = (l + r) / 2, rad = (r - l) / 2, lean = Math.abs(under(r) - under(l)) / (r - l);
          if (l < a || r > b) continue;
          const crown = under(mid) + from + rad * (Math.sqrt(1 + lean * lean) - 1) + (half ? 2.6 : 4.5) * s + (i ? 1.5 * s : 0), spring = crown + rad;
          const foot = x => Math.max(spring, Math.min(under(x) + to - 2 * s, gy(x) + 9 * s)), floor = Math.min(under(mid) + to, gy(mid));
          if (floor - crown < Math.max(7 * s, rad * .75)) continue;      // too low for an arch: a wall
          const arch = `M${f1(l)} ${f1(foot(l))}V${f1(spring)}A${f1(rad)} ${f1(rad)} 0 0 1 ${f1(r)} ${f1(spring)}V${f1(foot(r))}Z`, d = Math.min(rad * .55, (half ? 2.5 : 5) * s), up = Math.sqrt(rad * rad - d * d / 4);
          wall += arch;
          inner += `M${f1(l)} ${f1(foot(l))}V${f1(spring)}A${f1(rad)} ${f1(rad)} 0 0 1 ${f1(mid + d / 2)} ${f1(spring - up)}A${f1(rad)} ${f1(rad)} 0 0 0 ${f1(l + d)} ${f1(spring)}V${f1(foot(l + d))}Z`;
          if (!half) rings += `M${f1(l - 1.7 * s)} ${f1(spring)}A${f1(rad + 1.7 * s)} ${f1(rad + 1.7 * s)} 0 0 1 ${f1(r + 1.7 * s)} ${f1(spring)}`;
          if (!half && i + 1 < lines.length + 1) shade += `M${f1(r + p * .55)} ${f1(spring)}V${f1(Math.min(foot(r), gy(r) + 6))}h${f1(p * .45)}V${f1(spring)}Z`;
        }
      });
      out += `<path d="${wall}" fill="url(#aq-stone)" fill-rule="evenodd"/><path d="${inner}" fill="#9a7142"/><path d="${shade}" fill="#8a5f30" opacity=".3"/><path d="${rings}" fill="none" stroke="#f0dcb2" stroke-width="${f1(3.6 * s)}" stroke-dasharray="${f1(4.2 * s)} ${f1(.9 * s)}"/>`
        + `<g fill="none" stroke-linejoin="round"><g stroke="#8a6234" stroke-width="${f1(5 * s)}" transform="translate(0 ${f1(1.5 * s)})">${decks}</g><g stroke="#f3e0b8" stroke-width="${f1(3.4 * s)}">${decks}</g></g>`;
    }
    return out;
  }
  const clip = (ok, a, b) => { while (a < b && !ok(a)) a += 2; while (b > a && !ok(b)) b -= 2; return [a, b]; };

  // The channel itself, cut open: stone, the dark inside, and later the water.
  function pipe(P, h) {
    const { gy, s, N } = P, d = 'M' + P.land.g.map((_, k) => f1(P.X(k)) + ' ' + f1(P.Y(h[k]))).join('L'), t = P.pipe, top = channel(P, h);
    let shafts = '', rims = '', cranes = '';
    const spots = [];
    for (let k = .5; k < N; k += P.cw > 60 * s ? .5 : 1) if (k >= .5) spots.push(P.cw > 60 * s ? k : k + .5);
    for (const k of spots) {
      if (k >= N) continue;
      const x = P.X(k), y = top(x) - t * .3, g = gy(x);
      if (y - g < 7 * s) continue;
      shafts += `M${f1(x)} ${f1(y)}V${f1(g)}`;
      rims += `<path d="M${f1(x - 6.5 * s)} ${f1(g - 2.5 * s)}h${f1(13 * s)}v${f1(4 * s)}h${f1(-13 * s)}z" fill="#e8cd9b" stroke="#8a6234" stroke-width="${f1(.8 * s)}"/>`;
      if (y - g > 3 * P.u) cranes += `<g transform="translate(${f1(x)} ${f1(g - 2.5 * s)}) scale(${s})"><path d="M-8 0L-1.500-15M8 0L1.500-15M-7-12H7" stroke="#6b4a2c" stroke-width="2" stroke-linecap="round" fill="none"/><path d="M0-12V-3" stroke="#d9c39a" stroke-width="1"/><path d="M-2.500-4h5l-.7 4.500h-3.600z" fill="#8a6234"/></g>`;
    }
    return `<g fill="none" stroke-linejoin="round"><path d="${shafts}" stroke="#d2ab70" stroke-width="${f1(9 * s)}"/><path d="${shafts}" stroke="#4a3524" stroke-width="${f1(5.5 * s)}"/>`
      + `<path d="${d}" stroke="#8a6234" stroke-width="${f1(t + 1.6 * s)}"/><path d="${d}" stroke="#dcb77c" stroke-width="${f1(t)}"/><path d="${d}" stroke="#46331f" stroke-width="${f1(t * .56)}"/>`
      + `<path d="${d}" stroke="#f5e4c0" stroke-width="${f1(1.6 * s)}" transform="translate(0 ${f1(-t * .42)})"/></g>${rims}${cranes}`;
  }
  // The water, as far as stretch `at` (2.5: to the middle of the third).
  function water(P, h, at) {
    let d = `M${f1(P.X(0) - 5 * P.s)} ${f1(P.Y(h[0]))}`;
    for (let k = 0; k <= Math.min(P.N, Math.floor(at)); k++) d += `L${f1(P.X(k))} ${f1(P.Y(h[k]))}`;
    if (at < P.N && at % 1) { const x = P.X(at); d += `L${f1(x)} ${f1(channel(P, h)(x))}`; }
    return d;
  }

  // The spring: rocks, a pool and the gate.
  function spring(P) {
    const { s, land } = P, y = P.Y(land.g[0]), x = P.left, w = Math.min(P.left * .6, 72 * s) / s, at = `transform="translate(${f1(x - w * s)} ${f1(y)}) scale(${s})"`;
    return `<g ${at}><path d="M-17 6L-22-12L-15-31L-3-40L13-44L25-36L33-19L31 6Z" fill="#a39580"/><path d="M-17 6L-22-12L-15-31L-5-19L-8 6Z" fill="#b9ac95"/><path d="M-15-31L-3-40L13-44L25-36L11-27L-5-19Z" fill="#d2c8b3"/><path d="M25-36L33-19L31 6H20L19-15L11-27Z" fill="#7d705c"/><path d="M13-44L25-36L11-27L4-32Z" fill="#c3b79f"/><path d="M-20-24C-17-33-11-38-3-41C0-39 1-38 2-36C-6-34-12-30-15-26Z" fill="#8fa650"/>`
      + `<path d="M3-21C9-25 15-20 15-12L16 3H5L6-11Z" fill="#7fc6e6"/><path d="M8-19C11-15 10-8 10-1M12-17C14-12 13-6 13.500-1" stroke="#f4fbfe" stroke-width="1.700" fill="none" stroke-linecap="round"/>`
      + `<path d="M0-2H${f1(w - 5)}V7C${f1(w * .7)} 15 14 15 0-2Z" fill="#3f93bd"/><path d="M0-2H${f1(w - 5)}" stroke="#c5e8f5" stroke-width="2.400"/><path d="M12 3h12M20 7h9" stroke="#8ccbe6" stroke-width="1.500" stroke-linecap="round"/><path d="M-9 5L-7-5L2-7L6 0L3 7Z" fill="#c9bea8"/><path d="M2-7L6 0L3 7L-2 6Z" fill="#8f826d"/></g>`
      + `<g ${at}><g class="aq-gate"><path d="M${f1(w - 5)}-12h5v20h-5z" fill="#a5532c" stroke="#5a2f18" stroke-width="1.200"/></g><path d="M${f1(w - 8)} 8V-22M${f1(w + 3)}-8V-22M${f1(w - 11)}-22H${f1(w + 6)}" stroke="#6b4a2c" stroke-width="3" stroke-linecap="round" fill="none"/></g>`;
  }

  // The city: the water house at the end of the channel, lead pipes under the square, and buildings that use the water.
  const CITY = [['apartment-block', .53, .42, .82], ['public-baths', .79, .46, .2], ['public-fountain', .33, .32, .06]];
  const CITY_SMALL = [['apartment-block', .68, .62, .84], ['public-fountain', .56, .56, .04]];
  function city(P) {
    const w = P.right, list = w > 150 * P.s ? CITY : CITY_SMALL, y = P.gy(P.W), x = P.X(P.N);
    return list.map(([name, at, size, back]) => { const a = f1(w * size); return `<image href="/assets/worlds/roman/${name}-${a > 130 ? 480 : 240}.webp" x="${f1(Math.min(P.W - a - 2, x + w * at - a / 2))}" y="${f1(y - P.city * back - a * .93)}" width="${a}" height="${a}"/>`; }).join('');
  }
  function house(P, h) {
    const { s } = P, x = P.X(P.N), y = P.gy(P.W), t = P.Y(h[P.N]), w = Math.min(40 * s, P.right * .3), top = t - 16 * s;
    return `<g><path d="M${f1(x)} ${f1(top)}h${f1(w)}V${f1(y + 1)}h${f1(-w)}z" fill="url(#aq-stone)" stroke="#8a6234" stroke-width="${f1(s)}"/><path d="M${f1(x + 5 * s)} ${f1(y - 3 * s)}V${f1(t - 6 * s)}h${f1(w - 10 * s)}V${f1(y - 3 * s)}z" fill="#3c2c1d"/>`
      + `<path class="aq-tank" d="M${f1(x + 5 * s)} ${f1(y - 3 * s)}V${f1(t + 2 * s)}h${f1(w - 10 * s)}V${f1(y - 3 * s)}z" fill="#49a5d3"/>`
      + `<path d="M${f1(x - 5 * s)} ${f1(top + s)}L${f1(x + w / 2)} ${f1(top - 13 * s)}L${f1(x + w + 5 * s)} ${f1(top + s)}Z" fill="#c4603a" stroke="#7a3519" stroke-width="${f1(s)}" stroke-linejoin="round"/><path d="M${f1(x + w * .2)} ${f1(top)}L${f1(x + w * .45)} ${f1(top - 10 * s)}M${f1(x + w * .5)} ${f1(top)}V${f1(top - 11 * s)}M${f1(x + w * .8)} ${f1(top)}L${f1(x + w * .55)} ${f1(top - 10 * s)}" stroke="#8f3f1f" stroke-width="${f1(1.1 * s)}"/></g>`;
  }
  const pipes = P => {
    const { s } = P, x = P.X(P.N) + Math.min(40 * s, P.right * .3) - 8 * s, y = P.gy(P.W), w = P.right;
    return [[w * .37, 13], [w * .72, 20], [w * .92, 27]].slice(0, w > 150 * s ? 3 : 2).map(([to, d]) => `M${f1(x)} ${f1(y - 2)}V${f1(y + d * s)}H${f1(P.X(P.N) + to)}V${f1(y - 2)}`).join('');
  };

  // The picture in layers, from the back to the front. The game draws only the ones with an h again when a post moves.
  const LAYERS = {
    land: P => land(P),
    bridge: (P, h) => bridge(P, h),
    earth: P => earth(P) + (d => `<g fill="none" stroke-linejoin="round"><path d="${d}" stroke="#5e6670" stroke-width="${f1(5.4 * P.s)}"/><path d="${d}" stroke="#aab3bd" stroke-width="${f1(3 * P.s)}"/><path class="aq-lead" d="${d}" stroke="#5db7e2" stroke-width="${f1(2.4 * P.s)}"/></g>`)(pipes(P)),
    pipe: (P, h) => pipe(P, h),
    water: P => `<g fill="none" stroke-linejoin="round" stroke-linecap="round" transform="translate(0 ${f1(P.pipe * .07)})"><path class="aq-water" d="" stroke="#3f9fd3" stroke-width="${f1(P.pipe * .4)}"/><path class="aq-shine" d="" stroke="#d3effb" stroke-width="${f1(1.7 * P.s)}" stroke-dasharray="${f1(9 * P.s)} ${f1(15 * P.s)}"/></g>`,
    spring: P => spring(P),
    city: P => `<g class="aq-dry" filter="url(#aq-pale)">${city(P)}</g><g class="aq-wet">${city(P)}</g>`,
    house: (P, h) => house(P, h),
  };
  // All of it as one string, for the finished pictures. o.at: how far the water is.
  function draw(land_, h, o) {
    const P = plan(land_, o), d = o.at ? water(P, h, o.at) : '';
    return DEFS(P) + Object.keys(LAYERS).map(name => `<g>${LAYERS[name](P, h)}</g>`).join('').replace('class="aq-water" d=""', `class="aq-water" d="${d}"`).replace('class="aq-shine" d=""', `class="aq-shine" d="${d}"`);
  }

  // The same for any size of the page: phones get a small spring, a small city and thinner stones.
  function size(W, H, top) {
    const big = W >= 700, s = big ? Math.min(1, .55 + W * .45 / 1180) : .5 + W * .0003;
    return big ? { W, H, s, left: 96 * s, right: 272 * s, top, bottom: 18, band: 16 * s, city: 56 * s, bay: 43 * s, pipe: 17 * s }
      : { W, H, s, left: Math.round(W * .1), right: Math.round(W * .23), top, bottom: 12, band: 11, city: 30, bay: 30, pipe: 11 };
  }

  return { LANDS, LAYERS, DEFS, work, kind, weeks, fault, faults, best, stars, three, two, random, start, plan, size, channel, water, draw };
})();
