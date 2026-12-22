"""Takes the soft white glow off five people pictures, and specks beside a sixth, so they stand cleanly on colored ground (the
people pages' line-up, the world maps). Everything outside the figure goes, and the half see-through pixels at its edge take the figure's own color.
Reads and rewrites public/assets/artwork/{world}/{name}.webp and the sizes made from it (tools/copy-people-vehicles.sh); run it
again after copying those pictures anew. Needs Python with Pillow and numpy.
Usage: python tools/clean-people.py   (skips pictures that are clean already)
"""
import os

import numpy as np
from PIL import Image

ASSETS = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), 'public', 'assets')
# picture: how deep a solid pale outline may be peeled (0: none), how light and how gray it is, and boxes (left, top, right,
# bottom) in which everything pale goes: the gaps on both sides of the baker's daughter's neck
PICTURES = {
    'green/people-2': (0, 0, 0, []),
    'green/people-3': (6, 190, 45, []),
    'green/people-5': (0, 0, 0, []),
    'green/people-6': (0, 0, 0, []),
    'medieval/people-1': (8, 170, 45, [(206, 112, 238, 130), (278, 100, 305, 130)]),
}
# picture: a box away from the figure where specks of the old background were left
SPECKS = {'green/worker-1': (40, 0, 120, 80)}
AROUND = [(-1, -1), (-1, 0), (-1, 1), (0, -1), (0, 1), (1, -1), (1, 0), (1, 1)]


def moved(m, dy, dx):
    """The array m, moved by dy and dx, with zeros where nothing moved in."""
    out = np.zeros_like(m)
    h, w = m.shape[:2]
    out[max(0, dy):h + min(0, dy), max(0, dx):w + min(0, dx)] = m[max(0, -dy):h + min(0, -dy), max(0, -dx):w + min(0, -dx)]
    return out


def clean(im, depth, light, gray, boxes):
    a = np.asarray(im.convert('RGBA')).astype(np.float32).copy()
    alpha, low, high = a[..., 3], a[..., :3].min(-1), a[..., :3].max(-1)
    solid = alpha >= 200
    pale = (low >= light) & (high - low <= gray)
    for _ in range(depth):
        near = sum(moved((~solid).astype(np.float32), *d) for d in AROUND) > 0
        solid &= ~(near & pale)
    for left, top, right, bottom in boxes:
        solid[top:bottom, left:right] &= ~((low >= 150) & (high - low <= 62))[top:bottom, left:right]
    solid &= sum(moved(solid.astype(np.float32), *d) for d in AROUND) >= 3   # no lone specks
    beside = sum(moved(solid.astype(np.float32), *d) for d in AROUND)
    color = sum(moved(a[..., :3] * solid[..., None], *d) for d in AROUND)
    edge = ~solid & (beside > 0)
    out = np.zeros_like(a)
    out[solid] = a[solid]
    out[edge, :3] = color[edge] / beside[edge][:, None]
    seen = np.where(alpha >= 200, beside * 255 / 8, alpha)   # where an outline was peeled, the edge is as solid as its neighbors
    out[edge, 3] = np.where(seen[edge] >= 40, seen[edge], 0)
    return Image.fromarray(out.clip(0, 255).astype(np.uint8), 'RGBA')


def paths(name):
    world, who = name.split('/')
    return world, who, os.path.join(ASSETS, 'artwork', world, who + '.webp')


def save(name, im):
    world, who, full = paths(name)
    im.save(full, 'WEBP', quality=90, method=6)
    im.resize((480, 480), Image.LANCZOS).save(full.replace('.webp', '-thumb.webp'), 'WEBP', quality=80, method=6)
    for size, quality in ((512, 85), (256, 82)):
        im.resize((size, size), Image.LANCZOS).save(os.path.join(ASSETS, 'worlds', world, f'{who}-{size}.webp'), 'WEBP', quality=quality, method=6)
    print('cleaned', name)


for name, how in PICTURES.items():
    im = Image.open(paths(name)[2]).convert('RGBA')
    a = np.asarray(im)
    glow = int(((a[..., 3] > 0) & (a[..., 3] < 128)).sum())
    pale = int(((a[..., 3] > 0) & (a[..., 3] < 200) & (a[..., :3].min(-1) > 170)).sum())
    if glow < 6000 and pale < 700:
        print('clean already', name)
        continue
    save(name, clean(im, *how))

for name, box in SPECKS.items():
    im = Image.open(paths(name)[2]).convert('RGBA')
    if im.crop(box).getextrema()[3][1] == 0:
        print('clean already', name)
        continue
    im.paste((0, 0, 0, 0), box)
    save(name, im)
