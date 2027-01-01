"""The treasure hunt's own pictures, painted by the kit itself from the example hunt (HUNT_SAMPLE in build/treasurehunt.php):

  public/assets/treasure-hunt/sample/{part}.webp    one page of each thing, for the product page before its script runs
  public/assets/shop/treasure-hunt-fan.webp         five clues with the picture in pieces and two labels in front of them, for the shop
  public/assets/og/treasure-hunt.jpg                the same with a title, for sharing and the checkout

Run it after changing a page of the hunt (public/js/treasurehunt.js), then build the site again:
  uv run -q --with pillow python tools/make-hunt-pictures.py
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
SAMPLE = os.path.join(OUT, 'treasure-hunt', 'sample')

# The parts of the hunt: the clues are wider, because they are the biggest pictures on the page.
PAGES = {'egypt': 620, 'roman': 620, 'medieval': 620, 'modern': 620, 'green': 620, 'future': 620, 'city': 620, 'invite': 440, 'letter': 440, 'cards': 440, 'labels': 440, 'found': 440, 'plan': 440}

# Helpers that run in the page: a page as a canvas, and a piece cut from one.
HELP = """
window.paintPage = async (id, wide, cut) => {
  const p = AtlasHunt.now().set.parts.find((x) => x.id === id).pages[0];
  const c = cut || [0, 0, p.w, p.h], k = wide / c[2], cv = document.createElement('canvas'), ctx = cv.getContext('2d');
  cv.width = Math.round(c[2] * k); cv.height = Math.round(c[3] * k);
  ctx.imageSmoothingQuality = 'high'; ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, cv.width, cv.height); ctx.scale(k, k); ctx.translate(-c[0], -c[1]); p.draw(ctx); return cv;
};
"""
SCENE = """
(async () => {
  const old = document.getElementById('scene'); if (old) old.remove();
  const s = document.createElement('div');
  s.id = 'scene';
  s.innerHTML = '<style>#scene{position:absolute;left:0;top:0;width:1100px;height:697px}#scene>canvas{position:absolute;box-shadow:0 8px 22px rgb(40 28 6/.4);border-radius:3px}</style>';
  const lay = (cv, w, x, y, turn) => { cv.style.cssText = `width:${w}px;left:${x}px;top:${y}px;transform:rotate(${turn}deg)`; s.append(cv); };
  lay(await paintPage('roman', 800), 292, 38, 42, -8);
  lay(await paintPage('future', 800), 292, 776, 44, 8);
  lay(await paintPage('medieval', 800), 300, 282, 20, -3);
  lay(await paintPage('green', 800), 300, 528, 22, 3);
  lay(await paintPage('egypt', 900), 322, 56, 262, -4);
  const P = [(612 - 516) / 2, 122, 516 / 3, 496 / 2], piece = (k) => [P[0] + k % 3 * P[2], P[1] + Math.floor(k / 3) * P[3], P[2], P[3]], w = 166, x = 430, y = 216;
  for (const [k, dx, dy, turn] of [[0, -6, -2, -3], [1, 170, -14, 1.5], [3, -2, 226, 2], [4, 166, 232, -1], [5, 338, 222, 2.5], [2, 392, -46, 11]]) lay(await paintPage('city', 420, piece(k)), w, x + dx, y + dy, turn);
  [...document.body.children].forEach((q) => { if (q.tagName !== 'SCRIPT') q.style.display = 'none'; });
  document.documentElement.style.background = document.body.style.background = 'none';
  document.body.append(s); scrollTo(0, 0);
  return 0;
})()
"""
OG = """
(() => {
  const s = document.getElementById('scene'), o = document.createElement('div');
  o.id = 'og';
  o.innerHTML = `<style>#og{position:absolute;left:0;top:0;width:1200px;height:630px;overflow:hidden;background:radial-gradient(circle at 70% 40%,#fff,#fff6e2 70%);font-family:"Segoe UI",sans-serif}
  #og h1{position:absolute;left:58px;top:64px;margin:0;font:700 62px/1 "Palatino Linotype",Georgia,serif;color:#142039}#og>p{position:absolute;left:60px;top:146px;margin:0;font-size:31px;line-height:1.3;color:#3d4757}
  #og .t{position:absolute;left:60px;top:256px;font-size:22px;font-weight:700;color:#23396b;border:2px solid #23396b;border-radius:99px;padding:6px 18px}#og .b{position:absolute;left:60px;bottom:50px;font:700 26px/1 "Palatino Linotype",Georgia,serif;color:#23396b}
  #og #scene{left:auto;right:10px;top:auto;bottom:14px;transform:scale(.72);transform-origin:100% 100%}</style><h1>Treasure Hunt</h1><p>Clues made from your<br>own hiding places</p><span class="t">For birthdays</span><div class="b">The Atlas of Cities</div>`;
  o.append(s); document.body.append(o); return 0;
})()
"""
OPEN = "AtlasHunt.refresh().then(() => AtlasHunt.now().set.parts.length)"

tmp = tempfile.mkdtemp(prefix='hunt-pictures-')
with socket.socket() as s:
    s.bind(('127.0.0.1', 0))
    port = s.getsockname()[1]
server = subprocess.Popen(['php', '-S', f'127.0.0.1:{port}', '-t', os.path.join(ROOT, 'public')], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
try:
    page = {'path': '/treasure-hunt/', 'w': 1366, 'h': 980}
    ready = [{'wait': 400}, {'js': HELP + ';0', 'quiet': True}, {'eq': OPEN, 'is': 13, 'label': 'the example hunt is open'}]
    jobs = [
        {'name': 'pages', **page, 'steps': ready + [{'save': f'{n}.png', 'from': f"paintPage('{n}', {w * 2}).then((c) => c.toDataURL())"} for n, w in PAGES.items()]},
        {'name': 'fan', **page, 'dpr': 2, 'steps': ready + [{'js': SCENE, 'quiet': True}, {'wait': 400}, {'shot': 'fan.png', 'clear': True, 'clip': {'x': 0, 'y': 0, 'width': 1100, 'height': 697}},
            {'js': OG, 'quiet': True}, {'wait': 300}, {'shot': 'og.png', 'clip': {'x': 0, 'y': 0, 'width': 1200, 'height': 630}}]},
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
for n in PAGES:
    im = shot(n).convert('RGB')
    im.resize((round(im.width / 2), round(im.height / 2)), Image.LANCZOS).save(os.path.join(SAMPLE, n + '.webp'), quality=80, method=6)
shot('fan').resize((1100, 697), Image.LANCZOS).save(os.path.join(OUT, 'shop', 'treasure-hunt-fan.webp'), quality=84, method=6)
shot('og').convert('RGB').resize((1200, 630), Image.LANCZOS).save(os.path.join(OUT, 'og', 'treasure-hunt.jpg'), quality=88, optimize=True)
shutil.rmtree(tmp, ignore_errors=True)
print(f'{len(PAGES)} sample pages, the shop picture and the share picture are in public/assets/. Build the site again.')
