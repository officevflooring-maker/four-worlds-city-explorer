# Makes the small walk pictures for the City Builder: four steps of every person side by side, each the size and place of
# the person's still picture (people-N-512.webp), so nobody jumps when they start to walk.
#   -> public/assets/worlds/{world}/walk-{people-1..6,worker-1..2}.webp   (4 x 192 by 192 pixels)
# The steps come from the 2048 x 512 walk strips of the game Good & Faithful, which are only read, never changed. Where a
# strip was drawn twice, the first drawing (_v1) has the evener steps.
# Usage: python tools/make-walks.py [world ...]     (needs Pillow and numpy; ART points to the game's art folder)
import os
import sys
import numpy as np
from PIL import Image

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
ART = os.environ.get('ART', 'C:/Users/ax707/Projects/good-and-faithful/good-and-faithful-game/art') + '/inbox/done'
FOLDER = {'green': 'elven'}
S = 192


def body(cell):
    """The figure's columns and rows: the widest run, so a speck from the step beside it is left out."""
    m = cell[:, :, 3] > 90
    col = m.sum(0) >= 2
    runs, start, last = [], None, None
    for x in np.where(col)[0]:
        if start is None:
            start = x
        elif x - last > 6:
            runs.append((start, last))
            start = x
        last = x
    runs.append((start, last))
    x0, x1 = max(runs, key=lambda r: r[1] - r[0])
    rows = np.where(m[:, x0:x1 + 1].any(1))[0]
    return x0, x1, rows[0], rows[-1]


def head(cell, box):
    """The middle of the head: what stays in place while the legs move."""
    x0, x1, y0, y1 = box
    part = cell[y0:y0 + int((y1 - y0) * .2), x0:x1 + 1, 3] > 90
    return x0 + np.where(part)[1].mean()


def clean(cell, world, name):
    """The same clean-up as tools/copy-people-vehicles.sh: no glow around the figure."""
    a = cell[:, :, 3]
    if world == 'medieval':
        a[a < 128] = 0
    if (world, name) == ('green', 'people-3'):
        a[((cell[:, :, :3].min(2) > 170) & (a < 240)) | (a < 60)] = 0
    return cell


def place(cell, k, dx, dy):
    """One step, k times as big and moved by dx, dy (in the still picture's 512 pixels), on a square of S pixels."""
    p, f, layers = cell.astype(np.float32), S / 512 * 4, []
    p[:, :, :3] *= p[:, :, 3:] / 255      # else the colors of see-through pixels bleed into the edges
    for z in range(4):
        pad = Image.new('F', (4 * S, 4 * S))
        pad.paste(Image.fromarray(p[:, :, z]).resize((round(512 * k * f),) * 2, Image.BICUBIC), (round(dx * f), round(dy * f)))
        layers.append(np.array(pad.resize((S, S), Image.BOX)))
    q = np.clip(np.stack(layers, 2), 0, 255)
    q[:, :, :3] = np.clip(q[:, :, :3] * 255 / np.maximum(q[:, :, 3:], 1), 0, 255)
    return Image.fromarray(q.round().astype(np.uint8), 'RGBA')


for world in sys.argv[1:] or ['egypt', 'roman', 'medieval', 'modern', 'green', 'future', 'heaven']:
    folder, total = f'{ROOT}/public/assets/worlds/{world}', 0
    for name in [f'people-{n}' for n in range(1, 7)] + ['worker-1', 'worker-2']:
        still = f'{folder}/{name}-512.webp'
        if not os.path.exists(still):
            continue
        src = f'{ART}/{FOLDER.get(world, world)}/{name.replace("-", "_")}'
        strip = np.array(Image.open(src + ('_v1.png' if os.path.exists(src + '_v1.png') else '.png')).convert('RGBA'))
        cells = [clean(strip[:, k * 512:k * 512 + 512].copy(), world, name) for k in range(4)]
        boxes = [body(c) for c in cells]
        for c, (x0, x1, y0, y1) in zip(cells, boxes):
            c[:, :max(0, x0 - 3)] = 0
            c[:, x1 + 4:] = 0
        # As big as the still picture, with the head in the same place in every step.
        pic = np.array(Image.open(still).convert('RGBA'))
        at = body(pic)
        k = (at[3] - at[2]) / (boxes[0][3] - boxes[0][2])
        x, dy = head(pic, at), at[2] - boxes[0][2] * k
        out = Image.new('RGBA', (4 * S, S))
        for n, (c, box) in enumerate(zip(cells, boxes)):
            out.paste(place(c, k, x - head(c, box) * k, dy), (n * S, 0))
        to = f'{folder}/walk-{name}.webp'
        out.save(to, quality=78, method=6, alpha_quality=85)
        total += os.path.getsize(to)
    print(f'{world}: {total // 1024} KB')
