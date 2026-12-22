"""Draws the QR codes that are printed on paper into public/assets/qr/.

<id>.svg opens a City Builder challenge, /play/city-builder/#challenge=<id> (CHALLENGES in build/cities.php). They are on the
challenge cards (/teachers/worksheets/city-builder-challenge-cards/).
week-<id>.svg opens a week of the homeschool page, /teachers/homeschool/#<id> (HOME_WEEKS in build/homeschool.php). They are on
the printed week plans.

Run it after adding a challenge or a week, then build the site:

    python tools/challenge-qr.py

ffmpeg makes the code (qrencodesrc) and reads each one back (quirc), so a code that does not scan stops the script.
Needs php, ffmpeg (a full build) and Pillow.
"""
import json
import re
import subprocess
import tempfile
from pathlib import Path

from PIL import Image

ROOT = Path(__file__).resolve().parent.parent
OUT = ROOT / 'public/assets/qr'
QUIET = 4  # empty squares around the code, as the standard asks


def php(code):
    return subprocess.run(['php', '-r', code], cwd=ROOT, capture_output=True, text=True, check=True).stdout


def squares(png):
    """The code as rows of True (dark) and False, read from the middle of every square."""
    im = Image.open(png).convert('L').point(lambda v: 0 if v < 128 else 255)
    box = Image.eval(im, lambda v: 255 - v).getbbox()
    im = im.crop(box)
    row = [im.getpixel((x, 0)) for x in range(im.width)]
    finder = row.index(255)  # the corner mark is seven squares wide
    n = round(im.width / (finder / 7))
    assert (n - 17) % 4 == 0, f'not a QR code size: {n}'
    size = im.width / n
    return [[im.getpixel((int((x + .5) * size), int((y + .5) * size))) == 0 for x in range(n)] for y in range(n)]


def svg(rows):
    n = len(rows) + 2 * QUIET
    path = ''
    for y, row in enumerate(rows):
        for run in re.finditer('1+', ''.join('1' if dark else '0' for dark in row)):
            path += f'M{run.start() + QUIET} {y + QUIET}h{len(run[0])}v1h-{len(run[0])}z'
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {n} {n}" shape-rendering="crispEdges"><path fill="#fff" d="M0 0h{n}v{n}H0z"/><path d="{path}"/></svg>\n'


def read_back(rows, png):
    """What a scanner reads from the squares that go into the SVG."""
    n = len(rows) + 2 * QUIET
    im = Image.new('RGB', (n, n), 'white')
    for y, row in enumerate(rows):
        for x, dark in enumerate(row):
            if dark:
                im.putpixel((x + QUIET, y + QUIET), (0, 0, 0))
    im.resize((n * 8, n * 8), Image.NEAREST).save(png)
    log = subprocess.run(['ffmpeg', '-hide_banner', '-nostdin', '-i', str(png), '-vf', 'quirc,metadata=mode=print', '-f', 'null', '-'], capture_output=True, text=True).stderr
    found = re.search(r'lavfi\.quirc\.0\.payload=(.*)', log)
    return found[1].strip() if found else None


def main():
    base = php('require "build/config.php"; echo SITE_URL;').rstrip('/')
    codes = {cid: f'{base}/play/city-builder/#challenge={cid}' for cid in json.loads(php('require "build/cities.php"; echo json_encode(array_keys(CHALLENGES));'))}
    weeks = re.search(r'const HOME_WEEKS = \[\n(.*?)\n\];', (ROOT / 'build/homeschool.php').read_text('utf-8'), re.S)[1]
    codes |= {f'week-{week}': f'{base}/teachers/homeschool/#{week}' for week in re.findall(r"^  '([a-z-]+)' => \[", weeks, re.M)}
    OUT.mkdir(parents=True, exist_ok=True)
    with tempfile.TemporaryDirectory() as tmp:
        for cid, link in codes.items():
            (Path(tmp) / 'link.txt').write_bytes(link.encode())
            subprocess.run(['ffmpeg', '-hide_banner', '-loglevel', 'error', '-nostdin', '-y', '-f', 'lavfi', '-i', 'qrencodesrc=textfile=link.txt:level=M:q=1480:Q=q*1.2', '-frames:v', '1', 'code.png'], cwd=tmp, check=True)
            rows = squares(Path(tmp) / 'code.png')
            got = read_back(rows, Path(tmp) / 'check.png')
            assert got == link, f'{cid}: the code reads {got!r}, not {link!r}'
            file = OUT / f'{cid}.svg'
            file.write_bytes(svg(rows).encode())
            print(f'{file.relative_to(ROOT).as_posix()}  {len(rows)} x {len(rows)}  {file.stat().st_size} bytes  reads {got}')


main()
