"""The City Founder's Kit's own pictures, painted by the kit itself from the sample city Riverside (build/founderskit.php):

  public/assets/founders-kit/sample/{part}.webp    one page of each of the ten things, for the product page before its script runs
  public/assets/founders-kit/sample/table.webp     the paper model on its table, for the top of that page
  public/assets/shop/founders-kit-fan.webp         the model with the printed things around it, for the shop
  public/assets/og/founders-kit.jpg                the same with a title, for sharing and the checkout

Run it after changing a page of the kit (public/js/founderskit.js), then build the site again:
  uv run -q --with pillow python tools/make-kit-pictures.py
"""
import json
import os
import re
import shutil
import socket
import subprocess
import sys
import tempfile

from PIL import Image

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'public', 'assets')
SAMPLE = os.path.join(OUT, 'founders-kit', 'sample')

# The parts and the page to show, from the list the product page uses.
php = open(os.path.join(ROOT, 'build', 'founderskit.php'), encoding='utf-8').read()
block = php[php.index('const KIT_PARTS'):php.index('const KIT_SAMPLES')]
PARTS = re.findall(r"^  '(\w+)' => \['(?:[^'\\]|\\.)*', '(?:[^'\\]|\\.)*', ('s'|\d+),", block, re.M)
assert len(PARTS) == 10, PARTS

# Helpers that run in the page: a page of a part as a canvas, and a piece cut from one.
HELP = """
window.kitPage = (id, n) => { const s = AtlasKit.now().set, p = s.parts.find((x) => x.id === id); return p.pages[n === 's' ? Math.min(s.model.sheets, p.pages.length - 1) : +n]; };
window.kitPaint = (id, n, long, cut) => {
  const p = kitPage(id, n), c = cut || [0, 0, p.w, p.h], k = long / Math.max(c[2], c[3]), cv = document.createElement('canvas'), ctx = cv.getContext('2d');
  cv.width = Math.round(c[2] * k); cv.height = Math.round(c[3] * k);
  ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, cv.width, cv.height); ctx.scale(k, k); ctx.translate(-c[0], -c[1]); p.draw(ctx); return cv;
};
"""
# Everything lies on one table: the paper at the back, the model in front of it, money and cards at its feet.
SCENE = """
(() => {
  const old = document.getElementById('scene'); if (old) old.remove();
  const view = document.querySelector('.kt-view'), s = document.createElement('div');
  s.id = 'scene';
  s.innerHTML = '<style>#scene{position:absolute;left:0;top:0;width:1100px;height:697px}#scene>canvas{position:absolute;box-shadow:0 10px 26px rgb(40 28 6/.42);border-radius:3px}#scene>.kit-table{position:absolute;background:none;overflow:visible;border-radius:0;aspect-ratio:auto}</style>';
  const lay = (cv, w, x, y, turn) => { cv.style.cssText = `width:${w}px;left:${x}px;top:${y}px;transform:rotate(${turn}deg)`; s.append(cv); };
  lay(kitPaint('poster', 0, 1200), 268, 416, 22, 0);
  lay(kitPaint('news', 0, 1300), 330, 78, 34, -7);
  lay(kitPaint('map', 0, 1300), 418, 626, 42, 6);
  const t = document.createElement('div'); t.className = 'kit-table is-live'; t.style.cssText = 'left:178px;top:112px;width:726px;height:581px;--a:14deg'; t.append(view); s.append(t);
  const note = (n) => [34 + n % 2 * 276, 28 + Math.floor(n / 2) * 124, 268, 116];
  lay(kitPaint('money', 0, 700, note(0)), 250, 24, 440, -16);
  lay(kitPaint('money', 0, 700, note(4)), 250, 42, 500, -7);
  lay(kitPaint('money', 0, 700, note(8)), 250, 52, 562, 3);
  const card = (n) => [36 + n % 3 * 180, 18 + Math.floor(n / 3) * 252, 180, 252];
  lay(kitPaint('cards', 0, 700, card(0)), 142, 826, 470, -5);
  lay(kitPaint('cards', 0, 700, card(1)), 142, 934, 462, 7);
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
  #og h1{position:absolute;left:64px;top:64px;margin:0;font:700 60px/1 "Palatino Linotype",Georgia,serif;color:#142039}#og>p{position:absolute;left:66px;top:142px;margin:0;font-size:32px;line-height:1.3;color:#3d4757}
  #og .t{position:absolute;left:66px;top:252px;font-size:22px;font-weight:700;color:#23396b;border:2px solid #23396b;border-radius:99px;padding:6px 18px}#og .b{position:absolute;left:66px;bottom:50px;font:700 26px/1 "Palatino Linotype",Georgia,serif;color:#23396b}
  #og #scene{left:auto;right:6px;top:auto;bottom:0;transform:scale(.72);transform-origin:100% 100%}</style><h1>City Founder's Kit</h1><p>Print the city<br>your child built</p><span class="t">Print at home</span><div class="b">The Atlas of Cities</div>`;
  o.append(s); document.body.append(o); return 0;
})()
"""
OPEN = "document.querySelector('.kit-city').click();0"
WAIT = "new Promise((ok) => { const t = setInterval(() => { if (document.querySelectorAll('.kit-page canvas').length >= 10 && document.querySelector('.kt-view') && !document.querySelector('.is-busy')) { clearInterval(t); setTimeout(() => ok(0), 300); } }, 100); setTimeout(() => ok(1), 20000); })"
BIG = "document.head.insertAdjacentHTML('beforeend', '<style>.kit-table{position:absolute!important;left:0;top:0;width:1200px;height:960px;z-index:9999;border-radius:0!important}</style>'); document.body.append(document.querySelector('.kit-table')); 0"

tmp = tempfile.mkdtemp(prefix='kit-pictures-')
with socket.socket() as s:
    s.bind(('127.0.0.1', 0))
    port = s.getsockname()[1]
server = subprocess.Popen(['php', '-S', f'127.0.0.1:{port}', '-t', os.path.join(ROOT, 'public')], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
try:
    page = {'path': '/founders-kit/', 'w': 1366, 'h': 980}
    ready = lambda js, name: [{'wait': 300}, {'js': js, 'quiet': True}, {'js': HELP + ';0', 'quiet': True}, {'js': OPEN, 'quiet': True}, {'eq': WAIT, 'is': 0, 'label': f'{name}: the sample city is painted'}]
    jobs = [
        {'name': 'parts', **page, 'steps': ready('0', 'parts') + [{'save': f'{p}.png', 'from': f"kitPaint('{p}', {n}, 1120).toDataURL()"} for p, n in PARTS]},
        {'name': 'table', **page, 'steps': ready(BIG, 'table') + [{'js': 'scrollTo(0,0);0', 'quiet': True}, {'wait': 200}, {'shot': 'table.png', 'clip': {'x': 0, 'y': 0, 'width': 1200, 'height': 960}}]},
        {'name': 'fan', **page, 'dpr': 2, 'steps': ready('0', 'fan') + [{'js': SCENE, 'quiet': True}, {'wait': 400}, {'shot': 'fan.png', 'clear': True, 'clip': {'x': 0, 'y': 0, 'width': 1100, 'height': 697}},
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
for p, _ in PARTS:
    im = shot(p).convert('RGB')
    im.resize((round(im.width / 2), round(im.height / 2)), Image.LANCZOS).save(os.path.join(SAMPLE, p + '.webp'), quality=80, method=6)
shot('table').convert('RGB').save(os.path.join(SAMPLE, 'table.webp'), quality=80, method=6)
shot('fan').resize((1100, 697), Image.LANCZOS).save(os.path.join(OUT, 'shop', 'founders-kit-fan.webp'), quality=84, method=6)
shot('og').convert('RGB').resize((1200, 630), Image.LANCZOS).save(os.path.join(OUT, 'og', 'founders-kit.jpg'), quality=88, optimize=True)
shutil.rmtree(tmp, ignore_errors=True)
print('10 sample pages, the table, the shop picture and the share picture are in public/assets/. Build the site again.')
