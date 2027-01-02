// The site's small server side (Cloudflare Worker). Every page, picture and script is still a plain file in public/,
// served by Cloudflare without this code: wrangler.jsonc sends only three kinds of address here.
//
//   /c/...      counting. public/js/site.js tells us "this page was opened" and "this Buy or share button was clicked".
//               We keep a number per day and page, and the website a visit came from. No cookies, no IP addresses,
//               nothing about the visitor or their device.
//   /stats/KEY/ the owner's private page with those numbers. KEY is in the database (settings: stats_key).
//   /dl/TOKEN/  a buyer's download page, and /dl/TOKEN/file.pdf the files. TOKEN is a pack's (the "Your downloads"
//               PDF that a pack sold on Etsy delivers holds this link; packs table) or an order's from our Stripe
//               store (orders table, made by src/store.js). The files are in the FILES store; atlas-products
//               packs.sh uploads them with PUT /dl/_put/file.pdf and the admin key. A file ending in .html is a
//               page for a TV: it opens in the browser, and with ?save it is saved. For the City Founder's Kit it is
//               the page that makes the buyer's PDFs (kitPage below).
//   /buy/SLUG/, /thanks/, /stripe-webhook   the Stripe store: see src/store.js.
//   /signup/, /signup/remove/   the free sampler's email list (on hold, Dec 28, 2026): see src/signup.js. The owner downloads the list
//               from /stats/KEY/signups.csv.
//
// Storage: DB is a D1 database (schema.sql), FILES a KV namespace. Both are free at this size.

import { buy, thanks, webhook, order } from './store.js';
import { signup, listOpen, listCounts, listCsv } from './signup.js';

const DAY = new Intl.DateTimeFormat('en-CA', { timeZone: 'America/Los_Angeles' });
const today = () => DAY.format(new Date());
const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const PRIVATE = { 'Cache-Control': 'private, no-store', 'X-Robots-Tag': 'noindex, nofollow', 'Referrer-Policy': 'no-referrer', 'X-Content-Type-Options': 'nosniff' };
const html = (body, status = 200) => new Response(body, { status, headers: { 'Content-Type': 'text/html; charset=utf-8', 'Content-Security-Policy': "default-src 'none'; style-src 'unsafe-inline'; img-src 'self'", ...PRIVATE } });
const text = (body, status = 200) => new Response(body, { status, headers: { 'Content-Type': 'text/plain; charset=utf-8', ...PRIVATE } });

async function sha256(s) {
  const d = await crypto.subtle.digest('SHA-256', new TextEncoder().encode(s));
  return [...new Uint8Array(d)].map((b) => b.toString(16).padStart(2, '0')).join('');
}
async function setting(env, k) {
  const row = await env.DB.prepare('SELECT v FROM settings WHERE k = ?').bind(k).first();
  return row ? row.v : null;
}
const bump = (env, table, col, value) =>
  env.DB.prepare(`INSERT INTO ${table} (day, ${col}, n) VALUES (?, ?, 1) ON CONFLICT (day, ${col}) DO UPDATE SET n = n + 1`).bind(today(), value);

/* ---------- counting ---------- */
// POST /c/v  {p: "/worlds/roman/", r: "pinterest.com"}   a page was opened
// POST /c/e  {n: "buy-city-builders"}                    a button was clicked ("share-play-city-builder": Share to Google Classroom)
async function count(request, env, ctx, kind) {
  if (request.method !== 'POST') return text('', 405);
  let data;
  try { data = JSON.parse((await request.text()).slice(0, 600)); } catch { return text('', 204); }
  const ua = request.headers.get('User-Agent') || '';
  if (/bot|crawl|spider|slurp|preview|headless|lighthouse|monitor|pingdom/i.test(ua)) return text('', 204);
  const work = [];
  if (kind === 'v') {
    const p = String(data.p || '');
    // only addresses shaped like this site's pages: lower-case words, at most four folders deep
    if (/^\/(?:[a-z0-9-]{1,60}\/){0,4}$/.test(p)) {
      work.push(bump(env, 'hits', 'path', p));
      let host = String(data.r || '').toLowerCase().replace(/^www\./, '');
      if (!/^[a-z0-9.-]{3,60}$/.test(host)) host = '(none)';
      if (host !== 'atlasofcities.org') work.push(bump(env, 'refs', 'host', host));
    }
  } else {
    const n = String(data.n || '');
    if (/^[a-z0-9-]{1,50}$/.test(n)) work.push(bump(env, 'events', 'name', n));
  }
  if (work.length) ctx.waitUntil(env.DB.batch(work).catch(() => {}));
  return text('', 204);
}

/* ---------- the owner's numbers ---------- */
// /stats/NUMBERS_KEY/numbers.json: page views per day for the last 15 days (Pacific days), and the pages, referring
// websites and button clicks of the 7 days ending yesterday. Plain counts only, as on the stats page.
async function numbers(env) {
  const ago = (n) => DAY.format(new Date(Date.now() - n * 86400000));
  const from = ago(7), to = ago(1);
  const [days, pages, refs, events] = (await env.DB.batch([
    env.DB.prepare('SELECT day, SUM(n) AS n FROM hits WHERE day >= ? GROUP BY day ORDER BY day').bind(ago(15)),
    env.DB.prepare('SELECT path, SUM(n) AS n FROM hits WHERE day BETWEEN ? AND ? GROUP BY path ORDER BY n DESC LIMIT 60').bind(from, to),
    env.DB.prepare('SELECT host, SUM(n) AS n FROM refs WHERE day BETWEEN ? AND ? GROUP BY host ORDER BY n DESC LIMIT 15').bind(from, to),
    env.DB.prepare('SELECT name, SUM(n) AS n FROM events WHERE day BETWEEN ? AND ? GROUP BY name ORDER BY n DESC LIMIT 30').bind(from, to),
  ])).map((r) => r.results);
  return new Response(JSON.stringify({ today: today(), from, to, days, pages, refs, events }),
    { headers: { 'Content-Type': 'application/json; charset=utf-8', ...PRIVATE } });
}

async function stats(env, key, file) {
  const real = await setting(env, 'stats_key');
  if (!real) return text('Not found', 404);
  // numbers only, for the weekly report (claude-bridge site_numbers.py): its own key, made from the stats key, opens
  // just the counts as JSON, never the orders or the email list
  if (key !== real) {
    if (file === 'numbers.json' && key === (await sha256(real + '|numbers')).slice(0, 32)) return await numbers(env);
    return text('Not found', 404);
  }
  // the email list as a spreadsheet file (src/signup.js)
  if (file === 'signups.csv') {
    return new Response(await listCsv(env), { headers: { 'Content-Type': 'text/csv; charset=utf-8', 'Content-Disposition': `attachment; filename="atlas-email-list-${today()}.csv"`, ...PRIVATE } });
  }
  const since = DAY.format(new Date(Date.now() - 29 * 86400000));
  const week = DAY.format(new Date(Date.now() - 6 * 86400000));
  const [days, pages, refs, events, totals, orders] = (await env.DB.batch([
    env.DB.prepare('SELECT day, SUM(n) AS n FROM hits WHERE day >= ? GROUP BY day ORDER BY day DESC').bind(since),
    env.DB.prepare('SELECT path, SUM(n) AS n FROM hits WHERE day >= ? GROUP BY path ORDER BY n DESC LIMIT 40').bind(since),
    env.DB.prepare('SELECT host, SUM(n) AS n FROM refs WHERE day >= ? GROUP BY host ORDER BY n DESC LIMIT 25').bind(since),
    env.DB.prepare('SELECT name, SUM(n) AS n FROM events WHERE day >= ? GROUP BY name ORDER BY n DESC LIMIT 60').bind(since),
    env.DB.prepare('SELECT SUM(CASE WHEN day = ?1 THEN n ELSE 0 END) AS d1, SUM(CASE WHEN day >= ?2 THEN n ELSE 0 END) AS d7, SUM(CASE WHEN day >= ?3 THEN n ELSE 0 END) AS d30, SUM(n) AS allTime FROM hits').bind(today(), week, since),
    // the store's orders (src/store.js): no names or emails are kept, so a buyer who lost their link is found by date and price
    env.DB.prepare('SELECT created, slug, amount, currency, live, token FROM orders ORDER BY created DESC LIMIT 100'),
  ])).map((r) => r.results);
  const list = await listCounts(env, new Date(Date.now() - 29 * 86400000).toISOString().slice(0, 10));
  const max = Math.max(1, ...days.map((d) => d.n));
  const t = totals[0] || {};
  const table = (rows, a, b, head) => rows.length
    ? `<table><tr><th>${head}</th><th class="n">Count</th></tr>${rows.map((r) => `<tr><td>${esc(r[a])}</td><td class="n">${r[b]}</td></tr>`).join('')}</table>`
    : '<p class="none">Nothing yet.</p>';
  const nice = (name) => name.replace(/^buy-/, 'Buy button: ').replace(/^dl-/, 'Pack download: ').replace(/^order-dl-/, 'Order download: ').replace(/^free-sampler-/, 'Free sampler download: ').replace(/^free-dominoes-/, 'Free City Dominoes download: ').replace(/^free-story-starters-/, 'Free Story Starters download: ').replace(/^free-builder-/, 'City Builder, row for grown-ups: ').replace(/^free-surprise-cards-/, 'Free surprise cards download: ').replace(/^free-shop-/, 'Shop page, first offer: ').replace(/^share-/, 'Shared to Google Classroom: ').replace(/^free-map-/, 'Class map: ').replace(/^kit-pdf$/, 'City Founder’s Kit: PDFs made').replace(/^atlas-pdf$/, 'Class Atlas Kit: PDFs made').replace(/^hunt-pdf$/, 'Treasure hunt: PDFs made').replace(/^years-pdf$/, 'Ten Years Later: PDFs made').replace(/^year-played$/, 'Ten Years Later: free year played').replace(/^free-first-clue$/, 'Treasure hunt: first clue printed free');
  const money = (o) => (o.currency || 'usd').toUpperCase() === 'USD' ? '$' + (o.amount / 100).toFixed(2) : (o.amount / 100).toFixed(2) + ' ' + esc(o.currency.toUpperCase());
  const liveOrders = orders.filter((o) => o.live);
  const orderRows = orders.length
    ? `<table><tr><th>When (UTC)</th><th>Product</th><th class="n">Paid</th><th>Download page</th></tr>${orders.map((o) => `<tr><td>${esc(o.created.slice(0, 16).replace('T', ' '))}</td><td>${esc(o.slug)}${o.live ? '' : ' <b>(test)</b>'}</td><td class="n">${money(o)}</td><td><a href="/dl/${esc(o.token)}/">open</a></td></tr>`).join('')}</table>`
    : '<p class="none">No orders yet.</p>';
  return html(`<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Atlas of Cities: visitor numbers</title><style>
body { font: 16px/1.5 system-ui, sans-serif; color: #1d2433; background: #f7f5f0; margin: 0; padding: 1.2rem; }
main { max-width: 900px; margin: 0 auto; } h1 { font-size: 1.5rem; margin: 0 0 .2rem; } h2 { font-size: 1.15rem; margin: 2rem 0 .5rem; }
.tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: .8rem; margin: 1rem 0; }
.tiles div { background: #fff; border: 1px solid #e2ddd2; border-radius: 12px; padding: .8rem 1rem; } .tiles b { display: block; font-size: 1.7rem; }
table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #e2ddd2; border-radius: 12px; overflow: hidden; }
th, td { text-align: left; padding: .4rem .8rem; border-top: 1px solid #eee8dc; font-size: .95rem; word-break: break-word; } th { border-top: 0; background: #efeadf; }
.n { text-align: right; white-space: nowrap; } .bar { display: inline-block; height: .7rem; background: #23396b; border-radius: 4px; vertical-align: middle; }
.none, .note { color: #5c6577; } .note { font-size: .9rem; }
</style></head><body><main>
<h1>The Atlas of Cities: visitor numbers</h1>
<p class="note">Page views counted by the site itself. No cookies, no IP addresses, nothing about any visitor is stored. Search robots are left out. Days are Pacific time. Keep this address private.</p>
<div class="tiles"><div><b>${t.d1 || 0}</b>page views today</div><div><b>${t.d7 || 0}</b>last 7 days</div><div><b>${t.d30 || 0}</b>last 30 days</div><div><b>${t.allTime || 0}</b>since counting began</div></div>
<h2>Page views by day (last 30 days)</h2>
${days.length ? `<table><tr><th>Day</th><th class="n">Views</th><th></th></tr>${days.map((d) => `<tr><td>${esc(d.day)}</td><td class="n">${d.n}</td><td><span class="bar" style="width:${Math.round(240 * d.n / max)}px"></span></td></tr>`).join('')}</table>` : '<p class="none">Nothing yet.</p>'}
<h2>Email list (free sampler page)</h2>
<p class="note">${listOpen(env) ? '' : '<b>On hold: nobody can join now.</b> '}Grown-ups who joined the list on the free sampler page: ${list.all} in all, ${list.d30} in the last 30 days. Each one ticked "I'm 18 or older" and was promised a few emails a year (new free pages, new packs and shop news). <a href="/stats/${esc(key)}/signups.csv">Download the list</a> (a spreadsheet file: address, date joined, page). It holds email addresses: keep the file private and delete old copies.</p>
<h2>Store orders (newest 100)</h2>
<p class="note">${liveOrders.length} real ${liveOrders.length === 1 ? 'order' : 'orders'} in this list. Paid with Stripe; the amount is before Stripe's fees and any sales tax. A buyer who lost their download page: find the order by time and price (Stripe's email to you shows both) and send them its link.</p>
${orderRows}
<h2>Buy buttons, downloads and other clicks (last 30 days)</h2>
${table(events.map((e) => ({ name: nice(e.name), n: e.n })), 'name', 'n', 'What')}
<h2>Where visits came from (last 30 days)</h2>
<p class="note">"(none)" means the address was typed, bookmarked, or opened from an app that does not say where it came from.</p>
${table(refs, 'host', 'n', 'Website')}
<h2>Most opened pages (last 30 days)</h2>
${table(pages, 'path', 'n', 'Page')}
</main></body></html>`);
}

/* ---------- downloads: a pack's page (sold on Etsy) or an order's page (our Stripe store) ---------- */
const mb = (bytes) => bytes < 1e5 ? Math.ceil(bytes / 1024) + ' KB' : (bytes / 1048576).toFixed(1) + ' MB';
const SITES = {
  atlas: { name: 'The Atlas of Cities', home: 'https://atlasofcities.org/', line: 'seven illustrated cities, free games and lessons.', use: 'your own home or one classroom' },
  esp: { name: 'Every Stone Speaks', home: 'https://everystonespeaks.com/', line: 'free Bible lessons for kids, in pictures.', use: 'your own family, class or church' },
};
async function pack(env, token) {
  if (!/^[A-Za-z0-9]{20,64}$/.test(token)) return null;
  const row = await env.DB.prepare('SELECT slug, title, files FROM packs WHERE token = ?').bind(token).first();
  if (!row) {
    const o = await order(env, token);
    if (o) o.order = true;
    return o;
  }
  try { row.files = JSON.parse(row.files); } catch { return null; }
  row.site = 'atlas';
  return row;
}
// files: [{name: "City Builders", note: "A card game", letter: ["city-builders-letter.pdf", bytes], a4: [...]}]
// A kit can also hold a screen, one web page that runs on the buyer's TV: {name, note, screen: ["before-the-water-returns.html", bytes]}
// A package can hold one of the kits below, which opens at /dl/TOKEN/class-atlas/: {name, note, kit: "class-atlas"}
const SCREEN_CSP = "default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; img-src data: blob:; font-src data:; base-uri 'none'; form-action 'none'; frame-ancestors 'none'";
function packPage(p, isNew) {
  const site = SITES[p.site] || SITES.atlas;
  const link = (f, label) => f ? `<a class="dl" href="${esc(f[0])}" download>${label} <span>${mb(f[1])}</span></a>` : '';
  const play = (f) => f ? `<a class="dl" href="${esc(f[0])}" target="_blank">Open it</a><a class="dl quiet" href="${esc(f[0])}?save" download>Save it <span>${mb(f[1])}</span></a>` : '';
  const rows = p.files.map((f) => `<li><div><b>${esc(f.name)}</b><span class="what">${esc(f.note || '')}</span></div><div class="links">${link(f.letter, 'US Letter')}${link(f.a4, 'A4')}${play(f.screen)}${f.kit ? `<a class="dl" href="${esc(f.kit)}/">Open your kit</a>` : ''}</div></li>`).join('');
  const lead = p.files.some((f) => f.screen) ? 'Your kit is here, with the pages to print' : (p.order ? 'Your printables are here' : 'Thank you for buying! Every printable is here');
  const help = p.order
    ? 'Something not working, or lost this page? Write to the support address on your payment receipt, and we will put it right.'
    : 'Something not working? Send us a message through the shop you bought from, and we will put it right.';
  const testNote = p.test ? '<p class="test">This was a TEST purchase (Stripe test mode). No money changed hands.</p>' : '';
  const hello = isNew ? '<p class="new"><b>Thank you for your order!</b> Your payment went through. Bookmark this page now: it is your own link to your downloads.</p>' : '';
  let main;
  if (p.license) {
    const open = `${p.open || 'https://life-rpg.atlasofcities.org/'}unlock/?key=${encodeURIComponent(p.license)}`;
    main = `<p>Thank you for buying Life RPG! Here is your key. Open the game with the button on each phone, tablet or computer you play on (up to 10 devices), or type the key on the game's unlock page.</p>
<p class="key">${esc(p.license)}</p>
<p><a class="dl" href="${esc(open)}">Open Life RPG</a></p>
<p class="tips">Keep this page (bookmark it) or write the key down: you need it to unlock a new device. Please don't share it.</p>`;
  } else if (!p.files.length) {
    main = '<p>Your files are being prepared. Please reload this page in a little while.</p>';
  } else {
    const kits = p.files.every((f) => f.kit);   // a package of kits has nothing to download: each kit makes its own PDFs, for either paper
    main = kits ? `<p>Your ${p.files.length} kits are here. Open one, choose a city and make your PDF. Bookmark this page: it is the way back to ${p.files.length === 2 ? 'both' : 'all'} of them.</p>
<ul>${rows}</ul>
<p class="tips">The kits are for ${site.use}, so please don't share the PDFs or this page's address.</p>` : `<p>${lead} in two paper sizes. Choose <b>US Letter</b> in the United States and Canada, and <b>A4</b> almost everywhere else. Bookmark this page: you can come back and download again whenever you like.</p>
<ul>${rows}</ul>
<p class="tips">Print at 100% or "actual size". The files are for ${site.use}, so please don't share them or this page's address.</p>`;
  }
  return html(`<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>${esc(p.title)}: your downloads | ${esc(site.name)}</title><style>
body { font: 17px/1.55 system-ui, -apple-system, "Segoe UI", sans-serif; color: #1d2433; background: #f7f5f0; margin: 0; }
header { background: #142039; color: #fff; padding: 1.4rem 1.2rem; } header p { margin: 0; color: #f0c674; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; font-size: .8rem; }
h1 { font: 700 1.7rem/1.2 Georgia, "Times New Roman", serif; margin: .2rem 0 0; }
main { max-width: 780px; margin: 0 auto; padding: 1.2rem; } header > div { max-width: 780px; margin: 0 auto; }
ul { list-style: none; padding: 0; margin: 1.2rem 0; } li { background: #fff; border: 1px solid #e2ddd2; border-radius: 14px; padding: .9rem 1rem; margin: 0 0 .7rem; display: flex; flex-wrap: wrap; gap: .6rem 1rem; align-items: center; justify-content: space-between; }
li b { display: block; font-size: 1.05rem; } .what { color: #5c6577; font-size: .92rem; }
.links { display: flex; gap: .5rem; flex-wrap: wrap; }
.dl { display: inline-block; background: #23396b; color: #fff; text-decoration: none; font-weight: 700; padding: .65rem 1rem; border-radius: 999px; min-height: 24px; }
.dl span { font-weight: 400; opacity: .85; font-size: .88rem; } .dl:hover, .dl:focus { background: #142039; }
.dl.quiet { background: #fff; color: #23396b; box-shadow: inset 0 0 0 2px #23396b; } .dl.quiet:hover, .dl.quiet:focus { background: #e8ecf5; }
.tips { color: #3a4353; font-size: .95rem; } a { color: #23396b; }
.new { background: #e9f3e6; border: 1px solid #b9d7b0; border-radius: 12px; padding: .8rem 1rem; }
.test { background: #fff3cd; border: 1px solid #e6cf7a; border-radius: 12px; padding: .8rem 1rem; font-weight: 700; }
.key { font: 700 1.5rem/1.3 ui-monospace, Menlo, Consolas, monospace; background: #fff; border: 2px dashed #23396b; border-radius: 12px; padding: .8rem 1rem; text-align: center; letter-spacing: .04em; word-break: break-all; }
</style></head><body>
<header><div><p>${esc(site.name)} · Your downloads</p><h1>${esc(p.title)}</h1></div></header>
<main>
${testNote}${hello}${main}
<p class="tips">${help}</p>
<p class="tips"><a href="${site.home}">${esc(site.home.replace(/^https:\/\/|\/$/g, ''))}</a>: ${site.line}</p>
</main></body></html>`);
}
// The six kits have no files. Their buyer's page is the site's own page (build/founderskit.php, classatlas.php, treasurehunt.php, detectivepages.php, citymail.php, tenyears.php) with the
// buyer's script in it, which makes the PDFs in the buyer's browser. The scripts are in the FILES store and not in this repo.
const KITS = {
  'founders-kit': { page: '/founders-kit/maker/', script: 'f:founders-kit-maker.js', covers: 'every city your family builds' },
  'class-atlas': { page: '/class-atlas/maker/', script: 'f:class-atlas-maker.js', covers: 'every class you teach' },
  'ten-years': { page: '/ten-years-later/maker/', script: 'f:ten-years-maker.js', covers: 'every class you teach' },
  'treasure-hunt': { page: '/treasure-hunt/maker/', script: 'f:treasure-hunt-maker.js', covers: 'as many hunts as you like' },
  'city-detective': { page: '/city-detective/maker/', script: 'f:city-detective-maker.js', covers: 'as many cases as you like' },
  'city-mail': { page: '/city-mail/maker/', script: 'f:city-mail-maker.js', covers: 'every child in your family' },
};
const KIT_CSP = "default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; script-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'";
// home: the page's own address after /dl/, "TOKEN" or, in a package, "TOKEN/class-atlas"
async function kitPage(request, env, p, slug, home, file) {
  const KIT = KITS[slug];
  if (!KIT) return text('Not found', 404);
  if (file === 'maker.js') {
    const js = await env.FILES.get(KIT.script, { type: 'stream' });
    return js ? new Response(js, { headers: { 'Content-Type': 'text/javascript; charset=utf-8', ...PRIVATE } }) : text('Not ready yet. Please try again in a little while.', 503);
  }
  if (file !== '') return text('Not found', 404);
  const url = new URL(request.url);
  const page = await env.ASSETS.fetch(new Request(new URL(KIT.page, url)));
  if (!page.ok) return text('This page is being updated. Please try again in a minute.', 503);
  const note = (p.test ? '<p class="kit-note kit-test">This was a TEST purchase (Stripe test mode). No money changed hands.</p>' : '')
    + (url.searchParams.has('new') ? '<p class="kit-note"><b>Thank you for your order!</b> Your payment went through. Bookmark this page now: it is your own link to the kit, for ' + KIT.covers + '.</p>' : '')
    + (home.includes('/') ? `<p><a class="btn btn-quiet btn-sm" href="../"><span aria-hidden="true">&larr;</span> All files of ${esc(p.title)}</a></p>` : '');
  const body = (await page.text())
    .replace('class="kit-maker"', 'class="kit-maker is-open"')
    .replace('<!--kit-note-->', () => note)
    .replace('<!--kit-script-->', () => `<script src="/dl/${home}/maker.js" defer></script>`);
  return new Response(body, { headers: { 'Content-Type': 'text/html; charset=utf-8', 'Content-Security-Policy': KIT_CSP, ...PRIVATE } });
}
async function downloads(request, env, ctx, parts) {
  // upload (atlas-products packs.sh): PUT /dl/_put/<file>, with the admin key in the X-Key header
  if (parts[0] === '_put') {
    if (request.method !== 'PUT') return text('', 405);
    const hash = await setting(env, 'admin_key_sha256');
    if (!hash || (await sha256(request.headers.get('X-Key') || '')) !== hash) return text('Not found', 404);
    const name = parts[1] || '';
    if (!/^[a-z0-9-]{1,80}\.(pdf|html)$/.test(name) || !request.body) return text('Bad file name', 400);
    await env.FILES.put('f:' + name, request.body);
    return text('stored ' + name + '\n');
  }
  if (request.method !== 'GET' && request.method !== 'HEAD') return text('', 405);
  const p = await pack(env, parts[0] || '');
  if (!p) return html('<!doctype html><meta charset="utf-8"><title>Not found</title><body style="font:17px system-ui;padding:2rem"><h1>Download page not found</h1><p>Please open your download link again, or copy the whole address. If it still does not work, write to us: through the shop you bought from, or to the support address on your payment receipt.</p>', 404);
  if (parts.length === 1) return Response.redirect(new URL(`/dl/${parts[0]}/`, request.url).toString(), 301);
  const file = parts[1];
  if (p.kit) return await kitPage(request, env, p, p.slug, parts[0], file);
  if (p.files.some((f) => f.kit && f.kit === file)) {
    if (parts.length === 2) return Response.redirect(new URL(`/dl/${parts[0]}/${file}/`, request.url).toString(), 301);
    return await kitPage(request, env, p, file, `${parts[0]}/${file}`, parts[2]);
  }
  const ask = new URL(request.url).searchParams;
  if (file === '') return packPage(p, ask.has('new'));
  const entry = p.files.flatMap((f) => [f.letter, f.a4, f.screen]).find((f) => f && f[0] === file);
  if (!entry) return text('Not found', 404);
  const screen = file.endsWith('.html');
  const headers = { 'Content-Type': screen ? 'text/html; charset=utf-8' : 'application/pdf', 'Content-Length': String(entry[1]), ...PRIVATE };
  // no-transform: otherwise Cloudflare writes its visitor script into the page, also into the copy the buyer saves
  if (screen) { headers['Content-Security-Policy'] = SCREEN_CSP; headers['Cache-Control'] += ', no-transform'; }
  if (!screen || ask.has('save')) headers['Content-Disposition'] = `attachment; filename="${file}"`;
  if (request.method === 'HEAD') return new Response(null, { headers });
  const body = await env.FILES.get('f:' + file, { type: 'stream' });
  if (!body) return text('This file is not ready yet. Please try again in a little while.', 503);
  ctx.waitUntil(env.DB.batch([bump(env, 'events', 'name', (p.order ? 'order-dl-' : 'dl-') + p.slug)]).catch(() => {}));
  return new Response(body, { headers });
}

export default {
  async fetch(request, env, ctx) {
    const url = new URL(request.url);
    const parts = url.pathname.split('/').slice(1);   // "/dl/abc/" -> ["dl", "abc", ""]
    try {
      if (parts[0] === 'c' && (parts[1] === 'v' || parts[1] === 'e')) return await count(request, env, ctx, parts[1]);
      if (parts[0] === 'stats' && parts[1]) return await stats(env, parts[1], parts[2] || '');
      if (parts[0] === 'signup') return await signup(request, env, parts[1] || '');
      if (parts[0] === 'dl' && parts[1]) return await downloads(request, env, ctx, parts.slice(1));
      if (parts[0] === 'buy' && parts[1]) {
        if (parts.length === 2) return Response.redirect(new URL(`/buy/${parts[1]}/${url.search}`, request.url).toString(), 301);
        return await buy(request, env, parts[1]);
      }
      if (parts[0] === 'thanks') return await thanks(request, env);
      if (parts[0] === 'stripe-webhook') return await webhook(request, env);
    } catch (e) {
      console.error(e);
      return text('Something went wrong. Please try again in a minute.', 500);
    }
    // anything else is one of the site's own files (or its "page not found" page)
    return env.ASSETS.fetch(request);
  },
};
