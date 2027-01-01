"""City Detective's own pictures, painted by the kit itself from the sample case in Riverside (build/detectivepages.php):

  public/assets/city-detective/sample/{part}.webp   one page of each thing, for the product page before its script runs
  public/assets/city-detective/game.webp            the map with four helpers on it, for the game's page and the product page
  public/assets/city-detective/band.webp, card.webp the same map for the Play page
  public/assets/shop/city-detective-fan.webp        a case on a table, for the shop
  public/assets/shop/family-city-fan.webp           the same with the Founder's Kit's paper model, for the pack with both kits
  public/assets/og/city-detective.jpg, family-city.jpg, play-city-detective.jpg   with a title, for sharing and the checkout

Run it after changing a page of a case (public/js/citydetective.js), then build the site again:
  uv run -q --with pillow python tools/make-detective-pictures.py
"""
import json
import os
import shutil
import socket
import subprocess
import sys
import tempfile

from PIL import Image

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'public', 'assets')
CASE = os.path.join(OUT, 'city-detective')
SAMPLE = os.path.join(CASE, 'sample')
PAGES = ['extra', 'map', 'cards', 'notes', 'clues', 'sheet', 'badges', 'answer']

# Helpers that run in the page: a page as a canvas, a piece cut from one, and the map with the helpers on it.
HELP = """
window.paintPage = async (id, wide, cut) => {
  const p = AtlasCase.now().set.parts.find((x) => x.id === id).pages[0];
  const c = cut || [0, 0, p.w, p.h], k = wide / c[2], cv = document.createElement('canvas'), ctx = cv.getContext('2d');
  cv.width = Math.round(c[2] * k); cv.height = Math.round(c[3] * k);
  ctx.imageSmoothingQuality = 'high'; ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, cv.width, cv.height); ctx.scale(k, k); ctx.translate(-c[0], -c[1]); p.draw(ctx); return cv;
};
window.paintMap = (wide, hour, w, h, cx, cy, big, at) => {   // the map, wide across; w x h of it around the square (cx, cy); at: other squares for the helpers
  const S = AtlasCase.now().set, K = AtlasCase.kit(), D = AtlasCase.detective(), p = S.puzzle, n = p.city.n, full = document.createElement('canvas'), ctx = full.getContext('2d'), q = 560;
  full.width = full.height = wide; ctx.imageSmoothingQuality = 'high'; ctx.scale(wide / q, wide / q);
  K.tools.chart(ctx, 0, 0, q, p.city, S);
  const off = S.plan.off / S.plan.canvas.width * q, cell = (q - 2 * off) / n;
  p.walks.forEach((walk, i) => { const s = at ? { x: at[i][0], y: at[i][1] } : walk[hour], x = off + (s.x + .5) * cell, y = off + (s.y + .5) * cell, r = big || 17;
    ctx.save(); ctx.shadowColor = 'rgba(0,0,0,.5)'; ctx.shadowBlur = 9; ctx.shadowOffsetY = 3; K.tools.disc(ctx, x, y, r, '#fff'); ctx.restore();
    K.tools.disc(ctx, x, y, r * .87, D.COLORS[i]); K.tools.T(ctx, p.marks[i], x, y + r * .38, { f: 'N', s: r * 1.08, c: '#fff', a: 'c' }); });
  const cv = document.createElement('canvas'), k = wide / q, W = w || wide, H = h || wide;
  cx = cx || 0; cy = cy || 0;
  cv.width = W; cv.height = H;
  const clamp = (v, m) => Math.max(0, Math.min(m, v));
  cv.getContext('2d').drawImage(full, clamp((off + (cx + .5) * cell) * k - W / 2, wide - W), clamp((off + (cy + .5) * cell) * k - H / 2, wide - H), W, H, 0, 0, W, H);
  return cv;
};
window.paintBadge = (wide, name) => {   // one badge, without the paper around it
  const K = AtlasCase.kit().tools, c = AtlasCase.now().set.city, cv = document.createElement('canvas'), ctx = cv.getContext('2d'), r = 84;
  cv.width = cv.height = wide; ctx.scale(wide / 170, wide / 170);
  K.star(ctx, 85, 85, r, '#b3261e', 16, .9); K.disc(ctx, 85, 85, r * .84, '#fffdf6'); K.disc(ctx, 85, 85, r * .79, null, '#b3261e', 1);
  K.round(ctx, ('Detective of ' + c.name).toUpperCase(), 85, 85, r * .62, { f: 'N', s: r * .135, c: c.look.ink, t: .1, arc: Math.PI * 1.02 });
  K.T(ctx, name, 85, 97, { f: 'D', s: 31, c: '#b3261e', a: 'c', max: r });
  return cv;
};
"""
SCENE = """
(async (model) => {
  const old = document.getElementById('scene'); if (old) old.remove();
  const s = document.createElement('div');
  s.id = 'scene';
  s.innerHTML = '<style>#scene{position:absolute;left:0;top:0;width:1100px;height:697px}#scene>*{position:absolute;box-shadow:0 8px 22px rgb(40 28 6/.4);border-radius:3px}#scene>.bare{box-shadow:none;filter:drop-shadow(0 8px 12px rgb(40 28 6/.4))}</style>';
  const lay = (cv, w, x, y, turn, bare) => { cv.style.cssText = `width:${w}px;left:${x}px;top:${y}px;transform:rotate(${turn}deg)`; if (bare) cv.className = 'bare'; s.append(cv); };
  const B = window.BOXES;
  if (model) {
    const im = new Image(); im.src = '/assets/shop/founders-kit-fan.webp'; await im.decode();
    lay(im, 1000, 50, 0, 0, true);
    lay(await paintPage('cards', 900, B.card2), 212, 190, 410, 5);
    lay(await paintPage('cards', 900, B.card1), 212, 34, 400, -6);
    lay(await paintPage('clues', 1000, B.clue), 430, 632, 560, 4);
    lay(paintBadge(480, 'Ella'), 184, 424, 500, -9, true);
  } else {
    lay(await paintPage('extra', 1000), 390, 32, 40, -7);
    lay(await paintPage('map', 1300), 480, 372, 26, 2);
    lay(await paintPage('cards', 900, B.card1), 272, 796, 30, 6);
    lay(await paintPage('cards', 900, B.card2), 272, 812, 250, -3);
    lay(await paintPage('clues', 1000, B.clue), 480, 560, 556, 3);
    lay(paintBadge(560, 'Ella'), 214, 262, 462, -10, true);
  }
  [...document.body.children].forEach((q) => { if (q.tagName !== 'SCRIPT') q.style.display = 'none'; });
  document.documentElement.style.background = document.body.style.background = 'none';
  document.body.append(s); scrollTo(0, 0);
  return 0;
})(%s)
"""
OG = """
(async (title, line, tag, map) => {
  const s = document.getElementById('scene'), o = document.createElement('div');
  o.id = 'og';
  o.innerHTML = `<style>#og{position:absolute;left:0;top:0;width:1200px;height:630px;overflow:hidden;background:radial-gradient(circle at 70%% 40%%,#fff,#fff6e2 70%%);font-family:"Kit montserrat",sans-serif}
  #og h1{position:absolute;left:58px;top:60px;margin:0;font:400 64px/1.02 "Kit gloock",serif;color:#142039}#og>p{position:absolute;left:60px;top:214px;margin:0;font-size:28px;line-height:1.35;color:#3d4757}
  #og .t{position:absolute;left:60px;top:330px;font-size:21px;font-weight:700;color:#23396b;border:2px solid #23396b;border-radius:99px;padding:6px 18px}#og .b{position:absolute;left:60px;bottom:48px;font:400 27px/1 "Kit gloock",serif;color:#23396b}
  #og #scene{left:auto;right:6px;top:auto;bottom:40px;transform:scale(.72);transform-origin:100%% 100%%}#og .m{position:absolute;right:0;top:0;width:690px;height:630px;box-shadow:0 0 30px rgb(40 28 6/.35)}</style><h1>${title}</h1><p>${line}</p><span class="t">${tag}</span><div class="b">The Atlas of Cities</div>`;
  if (map) { const m = paintMap(1500, 0, 1380, 1260, 4, 4, 21); m.className = 'm'; o.append(m); if (s) s.remove(); } else o.append(s);
  [...document.body.children].forEach((q) => { if (q.tagName !== 'SCRIPT') q.style.display = 'none'; });
  document.body.append(o); scrollTo(0, 0); return 0;
})(%s)
"""
OPEN = "AtlasCase.refresh().then(() => AtlasCase.now().set.parts.length)"

tmp = tempfile.mkdtemp(prefix='detective-pictures-')
with socket.socket() as s:
    s.bind(('127.0.0.1', 0))
    port = s.getsockname()[1]
server = subprocess.Popen(['php', '-S', f'127.0.0.1:{port}', '-t', os.path.join(ROOT, 'public')], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
try:
    page = {'path': '/city-detective/', 'w': 1366, 'h': 980}
    # the boxes of two cards and one clue on their pages (in points, US Letter)
    boxes = "window.BOXES={card1:[24,24,277,367],card2:[311,24,277,367],clue:[24,76,564,146]};0"
    ready = [{'wait': 500}, {'js': "document.querySelector('.kit-city').click();0", 'quiet': True}, {'js': HELP + ';' + boxes, 'quiet': True}, {'eq': OPEN, 'is': 8, 'label': 'the sample case is open'}]
    clip = lambda w, h: {'x': 0, 'y': 0, 'width': w, 'height': h}
    fan = lambda name, model, og: [{'js': SCENE % model, 'quiet': True}, {'wait': 400}, {'shot': name + '.png', 'clear': True, 'clip': clip(1100, 697)}, {'js': OG % json.dumps(og)[1:-1], 'quiet': True}, {'wait': 300}, {'shot': name + '-og.png', 'clip': clip(1200, 630)}]
    jobs = [
        {'name': 'pages', **page, 'steps': ready + [{'save': f'{n}.png', 'from': f"paintPage('{n}', 880).then((c) => c.toDataURL())"} for n in PAGES]
            + [{'save': 'game.png', 'from': "paintMap(1920, 0).toDataURL()"}, {'save': 'band.png', 'from': "paintMap(2600, 0, 2560, 960, 3.5, 2.5, 15, [[5,3],[4,3],[1,2],[6,2]]).toDataURL()"}, {'save': 'card.png', 'from': "paintMap(1900, 0, 1280, 960, 4, 2, 24).toDataURL()"}]},
        {'name': 'fan', **page, 'dpr': 2, 'steps': ready + fan('fan', 'false', ['City<br>Detective', 'Mystery cases in<br>your own city', 'Print at home', 0])},
        {'name': 'pack', **page, 'dpr': 2, 'steps': ready + fan('pack', 'true', ['Family<br>City Pack', 'Print your city.<br>Solve its mysteries.', 'Two kits', 0])},
        {'name': 'play', **page, 'steps': ready + [{'js': OG % json.dumps(['City<br>Detective', 'Who has the<br>wrong basket?', 'Free game', 1])[1:-1], 'quiet': True}, {'wait': 300}, {'shot': 'play-og.png', 'clip': clip(1200, 630)}]},
    ]
    cfg = os.path.join(tmp, 'steps.json')
    with open(cfg, 'w', encoding='utf-8') as f:
        json.dump({'base': f'http://127.0.0.1:{port}', 'jobs': jobs}, f)
    if subprocess.run(['node', os.path.join(ROOT, 'tools', 'browser.mjs'), cfg]).returncode:
        sys.exit('The browser stopped with an error; no picture was changed.')
finally:
    server.kill()

os.makedirs(SAMPLE, exist_ok=True)
shot = lambda n: Image.open(os.path.join(tmp, n + '.png'))
half = lambda im: im.resize((round(im.width / 2), round(im.height / 2)), Image.LANCZOS)
for n in PAGES:
    half(shot(n).convert('RGB')).save(os.path.join(SAMPLE, n + '.webp'), quality=80, method=6)
for n in ['game', 'band', 'card']:
    half(shot(n).convert('RGB')).save(os.path.join(CASE, n + '.webp'), quality=80, method=6)
for n, to in {'fan': 'city-detective', 'pack': 'family-city'}.items():
    shot(n).resize((1100, 697), Image.LANCZOS).save(os.path.join(OUT, 'shop', to + '-fan.webp'), quality=84, method=6)
for n, to in {'fan-og': 'city-detective', 'pack-og': 'family-city', 'play-og': 'play-city-detective'}.items():
    shot(n).convert('RGB').resize((1200, 630), Image.LANCZOS).save(os.path.join(OUT, 'og', to + '.jpg'), quality=88, optimize=True)
shutil.rmtree(tmp, ignore_errors=True)
print(f'{len(PAGES)} sample pages, three maps, two shop pictures and three share pictures are in public/assets/. Build the site again.')
