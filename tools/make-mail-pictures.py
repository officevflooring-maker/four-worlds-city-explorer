"""City Mail's own pictures, painted by the letters themselves for the sample city of Riverside (build/citymail.php):

  public/assets/city-mail/{letter,card,envelope,permit,decide,key}.webp   pages, for the product page
  public/assets/city-mail/mailbox.webp, band.webp, card-play.webp         an envelope and a letter, for the free page and the ways to it
  public/assets/shop/city-mail-fan.webp                                   letters on a table, for the shop
  public/assets/og/city-mail.jpg, play-city-mail.jpg                      with a title, for sharing and the checkout

It needs the buyers' letters next to this repo (../atlas-products/city-mail/letters.js), for three pages without a letter on them.
Run it after changing a page, then build the site again:
  uv run -q --with pillow python tools/make-mail-pictures.py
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
MAIL = os.path.join(OUT, 'city-mail')
read = lambda *p: open(os.path.join(*p), encoding='utf-8').read()
LETTERS = read(ROOT, '..', 'atlas-products', 'city-mail', 'letters.js')
CITY = re.search(r"'riverside' => \[[\s\S]*?'(m8;[^']+)'", read(ROOT, 'build', 'cities.php')).group(1)

HELP = """
(async () => {
  const kit = FoundersKit(await (await fetch('/assets/founders-kit/city.json')).json()), M = CityMailLetters(CityMail(kit)), code = CITYCODE;
  const box = { child: 'Mia', code, name: 'Riverside', cast: M.cast(M.town(code, 'Riverside')), answers: {}, codes: {}, ps: '', from: '' };
  const sets = {}; for (const n of [1, 2, 4, 6]) sets[n] = await M.open(box, n, { paper: 'Letter' });
  const page = (n, id) => sets[n].parts.find((p) => p.id === id).pages[0];
  window.paintPage = (n, id, wide, cut) => { const p = page(n, id), c = cut || [0, 0, p.w, p.h], k = wide / c[2], cv = document.createElement('canvas'), ctx = cv.getContext('2d');
    cv.width = Math.round(c[2] * k); cv.height = Math.round(c[3] * k); ctx.imageSmoothingQuality = 'high'; ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, cv.width, cv.height); ctx.scale(k, k); ctx.translate(-c[0], -c[1]); p.draw(ctx); return cv; };
  const ENV = [87, 110, 438, 322];
  // the key alone: its page cut along the dashed line
  window.paintKey = (wide) => { const src = paintPage(6, 'key', 2400, [70, 246, 482, 190]), cv = document.createElement('canvas'), c = cv.getContext('2d'), k = wide / 482; cv.width = wide; cv.height = Math.round(190 * k);
    c.scale(k, k); c.beginPath(); const X = 182 - 70, Y = 338 - 246, E = 516 - 70; c.arc(X, Y, 91, 0, 7); c.rect(X + 70, Y - 20, E - X - 62, 40); c.rect(X + 78, Y - 29, 34, 58); c.rect(E - 93, Y, 42, 61); c.rect(E - 43, Y, 52, 75); c.clip(); c.drawImage(src, 0, 0, 482, 190); return cv; };
  window.scene = (kind, w, h) => {
    const s = document.createElement('div'); s.id = 'scene';
    s.innerHTML = '<style>#scene{position:absolute;left:0;top:0;width:' + w + 'px;height:' + h + 'px;overflow:hidden}#scene>*{position:absolute;box-shadow:0 8px 22px rgb(40 28 6/.4);border-radius:3px}#scene>.bare{box-shadow:none;filter:drop-shadow(0 8px 10px rgb(40 28 6/.45))}</style>';
    const lay = (cv, wd, x, y, turn, bare) => { cv.style.cssText = `width:${wd}px;left:${x}px;top:${y}px;transform:rotate(${turn}deg)`; if (bare) cv.className = 'bare'; s.append(cv); };
    if (kind === 'fan') { lay(paintPage(2, 'permit', 1300, [0, 0, 612, 420]), 520, 540, 30, 5); lay(paintPage(1, 'letter', 1200), 440, 60, 34, -5); lay(paintPage(1, 'envelope', 1200, ENV), 470, 528, 336, 3); lay(paintKey(900), 330, 730, 176, -12, true); }
    if (kind === 'mailbox') { lay(paintPage(1, 'letter', 1300), 500, 440, 30, 4); lay(paintPage(1, 'envelope', 1300, ENV), 590, 36, 250, -5); }
    if (kind === 'band') { s.style.background = 'radial-gradient(circle at 30% 30%,#f6e6c2,#dcc293)'; lay(paintPage(1, 'letter', 1500), 600, 640, 20, 3); lay(paintPage(1, 'envelope', 1300, ENV), 520, 70, 56, -4); }
    if (kind === 'card') { s.style.background = 'radial-gradient(circle at 40% 30%,#f6e6c2,#dcc293)'; lay(paintPage(1, 'letter', 1300), 420, 270, 40, 7); lay(paintPage(1, 'envelope', 1200, ENV), 430, 30, 112, -5); }
    [...document.body.children].forEach((q) => { if (q.tagName !== 'SCRIPT') q.style.display = 'none'; });
    document.documentElement.style.background = document.body.style.background = 'none'; document.body.append(s); scrollTo(0, 0); return 0;
  };
  window.og = (title, line, tag) => {
    const s = document.getElementById('scene'), o = document.createElement('div'); o.id = 'og';
    o.innerHTML = `<style>#og{position:absolute;left:0;top:0;width:1200px;height:630px;overflow:hidden;background:radial-gradient(circle at 70% 40%,#fff,#fff6e2 70%);font-family:"Kit montserrat",sans-serif}
    #og h1{position:absolute;left:58px;top:60px;margin:0;font:400 72px/1.02 "Kit gloock",serif;color:#142039}#og>p{position:absolute;left:60px;top:236px;margin:0;font-size:28px;line-height:1.35;color:#3d4757}
    #og .t{position:absolute;left:60px;top:352px;font-size:21px;font-weight:700;color:#23396b;border:2px solid #23396b;border-radius:99px;padding:6px 18px}#og .b{position:absolute;left:60px;bottom:48px;font:400 27px/1 "Kit gloock",serif;color:#23396b}
    #og #scene{left:auto;right:0;top:auto;bottom:40px;transform:scale(.74);transform-origin:100% 100%}</style><h1>${title}</h1><p>${line}</p><span class="t">${tag}</span><div class="b">The Atlas of Cities</div>`;
    o.append(s); document.body.append(o); scrollTo(0, 0); return 0;
  };
  return 1;
})()
""".replace('CITYCODE', json.dumps(CITY))

tmp = tempfile.mkdtemp(prefix='mail-pictures-')
with socket.socket() as s:
    s.bind(('127.0.0.1', 0))
    port = s.getsockname()[1]
server = subprocess.Popen(['php', '-S', f'127.0.0.1:{port}', '-t', os.path.join(ROOT, 'public')], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
PAGES = {'letter': 1, 'card': 1, 'envelope': 1, 'permit': 2, 'decide': 4, 'key': 6}
SCENES = {'fan': (1100, 697, ['City<br>Mail', 'Letters from the city<br>your child built', 'Print at home']), 'mailbox': (1000, 690, ['You’ve<br>got mail', 'Somebody lives in<br>the city you built', 'Free letter']), 'band': (1280, 480, None), 'card': (640, 480, None)}
try:
    page = {'path': '/founders-kit/', 'w': 1366, 'h': 980}
    ready = [{'wait': 300}, {'js': read(ROOT, 'public', 'js', 'citymail.js') + ';0', 'quiet': True}, {'js': LETTERS + ';0', 'quiet': True}, {'eq': HELP, 'is': 1, 'label': 'the letters are open'}]
    clip = lambda w, h: {'x': 0, 'y': 0, 'width': w, 'height': h}
    jobs = [{'name': 'pages', **page, 'steps': ready + [{'save': f'{n}.png', 'from': f"paintPage({k}, '{n}', 1000).toDataURL()"} for n, k in PAGES.items()]}]
    for name, (w, h, words) in SCENES.items():
        jobs.append({'name': name, **page, 'dpr': 2, 'steps': ready + [{'js': f"scene('{name}', {w}, {h})", 'quiet': True}, {'wait': 300}, {'shot': f'{name}-s.png', 'clear': True, 'clip': clip(w, h)}]
            + ([{'js': f'og({json.dumps(words)[1:-1]})', 'quiet': True}, {'wait': 300}, {'shot': f'{name}-og.png', 'clip': clip(1200, 630)}] if words else [])})
    cfg = os.path.join(tmp, 'steps.json')
    with open(cfg, 'w', encoding='utf-8') as f:
        json.dump({'base': f'http://127.0.0.1:{port}', 'jobs': jobs}, f)
    if subprocess.run(['node', os.path.join(ROOT, 'tools', 'browser.mjs'), cfg]).returncode:
        sys.exit('The browser stopped with an error; no picture was changed.')
finally:
    server.kill()

os.makedirs(MAIL, exist_ok=True)
shot = lambda n: Image.open(os.path.join(tmp, n + '.png'))
for n in PAGES:
    im = shot(n).convert('RGB')
    im.resize((640, round(640 * im.height / im.width)), Image.LANCZOS).save(os.path.join(MAIL, n + '.webp'), quality=82, method=6)
for n, to in {'fan': os.path.join('shop', 'city-mail-fan'), 'mailbox': os.path.join('city-mail', 'mailbox'), 'band': os.path.join('city-mail', 'band'), 'card': os.path.join('city-mail', 'card-play')}.items():
    im = shot(n + '-s')
    (im if n in ('fan', 'mailbox') else im.convert('RGB')).resize(SCENES[n][:2], Image.LANCZOS).save(os.path.join(OUT, to + '.webp'), quality=84, method=6)
for n, to in {'fan': 'city-mail', 'mailbox': 'play-city-mail'}.items():
    shot(n + '-og').convert('RGB').resize((1200, 630), Image.LANCZOS).save(os.path.join(OUT, 'og', to + '.jpg'), quality=88, optimize=True)
shutil.rmtree(tmp, ignore_errors=True)
print(f'{len(PAGES)} pages, four scenes and two share pictures are in public/assets/. Build the site again.')
