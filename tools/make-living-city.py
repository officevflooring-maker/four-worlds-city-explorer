# The home page's city comes alive (build/living.php, public/js/life.js). This makes the three pictures for it:
#   public/assets/cities/life.webp        everyone who moves, on one sheet: a row of four steps for each person, then the vehicles,
#                                         two in a row, each from the front and from the back, and the boats
#   public/assets/cities/life-night.webp  the same at night: darker, with their lights on, and a soft light on the ground
#   public/assets/cities/life-mask.webp   where they can be seen: see-through where a building stands in front of their road
# "bash tools/make-classroom-pictures.sh home" draws the city and runs this; it needs php, Pillow and numpy.
# Usage: python tools/make-living-city.py folder   (with front-across.png and front-down.png: the pieces in front of each road)
import json
import os
import subprocess
import sys
import numpy as np
from PIL import Image, ImageFilter

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = ROOT + '/public/assets/cities/'
L = json.loads(subprocess.run(['php', '-r', 'foreach (array_merge(glob("build/worlds/*.php"), ["build/vehicles.php", "build/people.php", "build/living.php"]) as $f) require $f; echo json_encode(living_city());'],
                              cwd=ROOT, capture_output=True, check=True).stdout)
W, H = L['size']                # the city picture the places are measured on
K = 1335 / W                    # the sheet is sharp enough for a city this wide
CELL = round(L['cell'] * W * K / 100)
FOOT = L['foot']                # how far down its cell everyone stands
WARM, COOL = (255, 226, 160), (190, 240, 255)      # the light of a lantern, and in the Robotic Future


def small(path, box, w):
    """A picture, or the part of it in box, w pixels wide, with clean edges."""
    im = Image.open(ROOT + '/public' + path).convert('RGBA')
    im = im.crop(box) if box else im
    a = np.asarray(im).astype(np.float32)
    a[:, :, :3] *= a[:, :, 3:] / 255
    size = (round(w), round(w * im.height / im.width))
    b = np.stack([np.asarray(Image.fromarray(a[:, :, z]).resize(size, Image.LANCZOS)) for z in range(4)], 2).clip(0, 255)
    b[:, :, :3] = np.where(b[:, :, 3:] > 0, b[:, :, :3] * 255 / np.maximum(b[:, :, 3:], 1), 0).clip(0, 255)
    return Image.fromarray(b.astype(np.uint8), 'RGBA')


def cell(im, feet, dark=.34):
    """The picture in its cell, its feet or wheels at FOOT, with a soft shadow on the ground."""
    x, y = round((CELL - im.width) / 2), round(CELL * FOOT - im.height * feet)
    alpha = Image.new('L', (CELL, CELL))
    alpha.paste(im.getchannel('A'), (x, y))
    low = alpha.resize((CELL, round(CELL * .3)), Image.LANCZOS)
    shade = Image.new('L', (CELL, CELL))
    shade.paste(low, (0, round(CELL * FOOT * .7) + 1))
    shade = shade.filter(ImageFilter.GaussianBlur(CELL * .02)).point(lambda v: v * dark)
    out = Image.merge('RGBA', [Image.new('L', (CELL, CELL), v) for v in (24, 22, 28)] + [shade])
    top = Image.new('RGBA', (CELL, CELL))
    top.paste(im, (x, y))
    return Image.alpha_composite(out, top)


def night(im, feet, path, p):
    """The same cell at night, in the colors of the City Builder (builder.js, "Night"). The Heavenly City shines by itself."""
    x, y = round((CELL - im.width) / 2), round(CELL * FOOT - im.height * feet)
    top = Image.new('RGBA', (CELL, CELL))
    top.paste(im, (x, y))
    wide = im.width / (1.4 if '/walk-' in path else 1)      # a picture of someone on foot has room for their steps
    a, b = min(wide * .62, CELL * .47), min(wide * .3, CELL * .118)
    v, u = np.mgrid[0:CELL, 0:CELL] + .5
    r = np.hypot((u - CELL / 2) / a, (v - CELL * FOOT) / b)
    light = np.interp(r, [0, .5, 1], [.5, .26, 0]) * 255
    out = Image.merge('RGBA', [Image.new('L', (CELL, CELL), c) for c in (COOL if p['world'] == 'future' else WARM)] + [Image.fromarray(light.astype(np.uint8))])
    if p['world'] == 'heaven':
        glow = top.getchannel('A').filter(ImageFilter.GaussianBlur(CELL * .045))
        out = Image.alpha_composite(out, Image.merge('RGBA', [Image.new('L', (CELL, CELL), c) for c in (255, 220, 140)] + [glow]))
        return Image.alpha_composite(out, top)
    dark = np.asarray(top).astype(np.float32)
    dark[:, :, :3] *= np.array((122, 129, 153) if p.get('beams') else (143, 151, 174)) / 255
    out = Image.alpha_composite(out, Image.fromarray(dark.astype(np.uint8), 'RGBA'))
    lights = '/lights-'.join(path.rsplit('/', 1)).replace('-480.webp', '.webp')      # lit lamps and windows (tools/make-night.py)
    if os.path.isfile(ROOT + '/public' + lights):
        on = Image.new('RGBA', (CELL, CELL))
        on.paste(small(lights, None, im.width), (x, y))
        out = Image.alpha_composite(out, on)
    return out


rows = L['rows']
sheet, dark = Image.new('RGBA', (CELL * 4, CELL * rows)), Image.new('RGBA', (CELL * 4, CELL * rows))
for p in L['pics']:
    for n, (path, box, feet) in enumerate(p['cells']):
        im, at = small(path, box, p['w'] * W * K / 100), (CELL * (p['col'] + n), CELL * p['row'])
        sheet.paste(cell(im, feet, 0 if p.get('wet') else .34), at)
        dark.paste(night(im, feet, path, p), at)
sheet.save(OUT + 'life.webp', quality=70, method=6, alpha_quality=70)
dark.save(OUT + 'life-night.webp', quality=70, method=6, alpha_quality=70)

# The mask. For every pixel: who can be there, someone from the road across or from the road down? Then only what stands in
# front of that road hides them. Where nobody comes, only their light at night does: it counts a little.
front = {}
for road in ('across', 'down'):
    im = Image.open(sys.argv[1] + f'/front-{road}.png').convert('RGBA')
    front[road] = np.asarray(im.getchannel('A').crop((0, im.height - L['below'] - H, W, im.height - L['below']))).astype(np.float32)
reach = {r: np.zeros((H, W), np.float32) for r in front}
big, late = [s.resize((round(s.width / K), round(s.height / K)), Image.BILINEAR) for s in (sheet, dark)]
C = big.width / 4


def beams(look, size):
    """Where the headlights shine, with a cell to each side: .life .beams in night.css draws them."""
    v, u = np.mgrid[0:size * 3, 0:size * 3] + .5
    back = 'rear' in look
    x, y = u - size * (1 + (.26 if back else .72)), (v - size * (1 + (.54 if back else .77))) * 2
    a = np.pi / 4 * (5 if back else 1)
    along, across = x * np.cos(a) + y * np.sin(a), y * np.cos(a) - x * np.sin(a)
    return (along > 0) & (np.hypot(along / (.9 * size), across / (.275 * size)) < 1)


for r in L['runs']:
    if r['road'] not in reach:      # nothing stands in front of the river
        continue
    at = (round(C * r['col']), round(C * r['row']), round(C * r['col']) + round(C), round(C * r['row']) + round(C))
    c = (np.asarray(big.crop(at).getchannel('A')) > 60) + (np.asarray(late.crop(at).getchannel('A')) > 12) * 1e-4
    wide = np.zeros((c.shape[0] * 3, c.shape[1] * 3), np.float32)      # with room for the headlights
    if r.get('look'):
        wide += beams(r['look'], c.shape[0]) * 1e-4
    wide[c.shape[0]:c.shape[0] * 2, c.shape[1]:c.shape[1] * 2] += c
    c = wide[:, ::-1] if r['flip'] else wide
    (ax, ay), (bx, by) = r['from'], r['to']
    steps = 240
    for s in range(steps + 1):
        x = round((ax + (bx - ax) * s / steps) * W / 100 - c.shape[1] / 2)
        y = round((ay + (by - ay) * s / steps) * H / 100 - c.shape[0] * (1 + FOOT) / 3)
        x0, y0, x1, y1 = max(0, x), max(0, y), min(W, x + c.shape[1]), min(H, y + c.shape[0])
        if x1 > x0 and y1 > y0:
            reach[r['road']][y0:y1, x0:x1] += c[y0 - y:y1 - y, x0 - x:x1 - x]
hide = np.where(reach['across'] >= reach['down'], front['across'], front['down'])
both = (reach['across'] >= 1) & (reach['down'] >= 1) & (abs(front['across'] - front['down']) > 128)
used = (reach['across'] > 0) | (reach['down'] > 0)
print('pixels seen from both roads that only one of them should see:', int(both.sum()), 'of', int(((reach['across'] >= 1) | (reach['down'] >= 1)).sum()))
hide[~used] = 0
m = Image.fromarray((255 - hide).clip(0, 255).astype(np.uint8)).resize((W // 2, H // 2), Image.LANCZOS)
mask = Image.merge('RGBA', [Image.new('L', m.size)] * 3 + [m])
mask.save(OUT + 'life-mask.webp', lossless=True, method=6)
if len(sys.argv) > 2:      # to look at
    Image.fromarray(np.stack([hide, both * 255., used * 90.], 2).clip(0, 255).astype(np.uint8)).save(sys.argv[2])
for f in ('life.webp', 'life-night.webp', 'life-mask.webp'):
    print(f, os.path.getsize(OUT + f), Image.open(OUT + f).size)
