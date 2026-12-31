"""The Class Atlas Kit's own pictures, painted by the kit itself from the example class (CLASS_CITIES in build/cities.php):

  public/assets/class-atlas/sample/{part}.webp    one page of each thing, and the cover, for the product page before its script runs
  public/assets/shop/class-atlas-fan.webp         the wall map with the book, a page, two cards and an award in front of it, for the shop
  public/assets/og/class-atlas.jpg                the same with a title, for sharing and the checkout

Run it after changing a page of the kit (public/js/classatlas.js), then build the site again:
  uv run -q --with pillow python tools/make-atlas-pictures.py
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
SAMPLE = os.path.join(OUT, 'class-atlas', 'sample')

# name: part, page (as in data-page on the product page), and how wide the picture is
PAGES = {'cover': ('book', 0, 620), 'book': ('book', 'city', 700), 'map': ('map', 'whole', 980), 'awards': ('awards', 'one', 700),
         'cards': ('cards', 0, 620), 'walk': ('walk', 0, 620), 'numbers': ('numbers', 0, 620)}

# Helpers that run in the page: a page as a canvas, and a piece cut from one.
HELP = """
window.pageOf = (id, q) => { const p = AtlasClass.now().set.part(id).pages, x = p[q]; return typeof x === 'number' ? p[x] : x; };
window.paintPage = async (id, q, wide, cut) => {
  const p = pageOf(id, q); await p.before();
  const c = cut || [0, 0, p.w, p.h], k = wide / c[2], cv = document.createElement('canvas'), ctx = cv.getContext('2d');
  cv.width = Math.round(c[2] * k); cv.height = Math.round(c[3] * k);
  ctx.imageSmoothingQuality = 'high'; ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, cv.width, cv.height); ctx.scale(k, k); ctx.translate(-c[0], -c[1]); p.draw(ctx); p.after(); return cv;
};
"""
SCENE = """
(async () => {
  const old = document.getElementById('scene'); if (old) old.remove();
  const s = document.createElement('div');
  s.id = 'scene';
  s.innerHTML = '<style>#scene{position:absolute;left:0;top:0;width:1100px;height:697px}#scene>canvas{position:absolute;box-shadow:0 10px 26px rgb(40 28 6/.42);border-radius:3px}</style>';
  const lay = (cv, w, x, y, turn) => { cv.style.cssText = `width:${w}px;left:${x}px;top:${y}px;transform:rotate(${turn}deg)`; s.append(cv); };
  lay(await paintPage('map', 'whole', 1500), 618, 402, 34, 0);
  lay(await paintPage('book', 'city', 800), 300, 316, 226, 5);
  lay(await paintPage('book', 0, 900), 350, 88, 190, -5);
  const card = (n) => [(612 - 540) / 2 + n % 3 * 180 + 6, (792 - 756) / 2 + Math.floor(n / 3) * 252 + 6, 168, 240];
  lay(await paintPage('cards', 0, 400, card(2)), 122, 590, 474, -9);
  lay(await paintPage('awards', 'one', 1000), 384, 646, 396, 4);
  [...document.body.children].forEach((x) => { if (x.tagName !== 'SCRIPT') x.style.display = 'none'; });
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
  #og #scene{left:auto;right:10px;top:auto;bottom:14px;transform:scale(.72);transform-origin:100% 100%}</style><h1>Class Atlas Kit</h1><p>Print the cities<br>your students built</p><span class="t">For teachers</span><div class="b">The Atlas of Cities</div>`;
  o.append(s); document.body.append(o); return 0;
})()
"""
OPEN = "AtlasClass.refresh().then(() => AtlasClass.now().set.klass.list.length)"

tmp = tempfile.mkdtemp(prefix='atlas-pictures-')
with socket.socket() as s:
    s.bind(('127.0.0.1', 0))
    port = s.getsockname()[1]
server = subprocess.Popen(['php', '-S', f'127.0.0.1:{port}', '-t', os.path.join(ROOT, 'public')], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
try:
    page = {'path': '/class-atlas/', 'w': 1366, 'h': 980}
    ready = [{'wait': 400}, {'js': HELP + ';0', 'quiet': True}, {'eq': OPEN, 'is': 14, 'label': 'the example class is open'}]
    jobs = [
        {'name': 'pages', **page, 'steps': ready + [{'save': f'{n}.png', 'from': f"paintPage('{p}', '{q}', {w * 2}).then((c) => c.toDataURL())"} for n, (p, q, w) in PAGES.items()]},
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
shot('fan').resize((1100, 697), Image.LANCZOS).save(os.path.join(OUT, 'shop', 'class-atlas-fan.webp'), quality=84, method=6)
shot('og').convert('RGB').resize((1200, 630), Image.LANCZOS).save(os.path.join(OUT, 'og', 'class-atlas.jpg'), quality=88, optimize=True)
shutil.rmtree(tmp, ignore_errors=True)
print(f'{len(PAGES)} sample pages, the shop picture and the share picture are in public/assets/. Build the site again.')
