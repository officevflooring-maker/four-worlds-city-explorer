"""The City Builder's road pieces: a straight road, a bend, a T, a crossing, a dead end and a bridge for each world.

The game's art has one straight road per world (tex_road.png: it runs from the top to the bottom, with a sidewalk or a
border on both sides, and repeats). The other shapes are bent and cut from that same picture, so they join exactly.

  public/assets/worlds/{world}/ground-road-256.webp            open at the top and the bottom
  public/assets/worlds/{world}/ground-road-bend-256.webp       open at the bottom and the right
  public/assets/worlds/{world}/ground-road-tee-256.webp        open at the left, the right and the bottom
  public/assets/worlds/{world}/ground-road-cross-256.webp      open on all sides
  public/assets/worlds/{world}/ground-road-end-256.webp        open at the bottom
  public/assets/worlds/{world}/ground-road-bridge-256.webp     as the straight road, between two low walls
  public/assets/thumbs/{world}/ground-road.webp                for the list of pieces

public/js/builder.js turns them to fit their neighbours. Usage: python tools/make-roads.py   (needs numpy and Pillow; the
source folder is only read, never changed. ART=folder reads another one.)
"""
import os
import sys

import numpy as np
from PIL import Image

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
ART = os.environ.get('ART', 'C:/Users/ax707/Projects/good-and-faithful/good-and-faithful-game/art/inbox/done')
S = 1024      # the size the shapes are drawn at
# world: [folder of the game's art, half the width of the road between its curbs, a strip of the road without a line in it
# (from, to), half the width of the line in the middle], all as a part of the picture's width
WORLDS = {
    'egypt': ['egypt', .400, (.125, .455), .035], 'roman': ['roman', .345, (.185, .440), .060],
    'medieval': ['medieval', .425, (.095, .440), .062], 'modern': ['modern', .335, (.195, .470), .022],
    'green': ['elven', .320, (.300, .450), .050], 'future': ['future', .345, (.255, .455), .030],
    'heaven': ['heaven', .330, (.215, .455), .035],
}
ZEBRA = {'modern': (232, 230, 224)}      # crossings with stripes to walk on, and their colour

ys, xs = np.mgrid[0:S, 0:S]
X, Y = (xs + .5) / S, (ys + .5) / S


def sample(t, col, along):
    """The straight road's colour at a place across it (0 left to 1 right) and along it (repeats), blended between pixels."""
    c = np.clip(col, 0, 1) * S - .5
    a = np.mod(along, 1) * S - .5
    c0, a0 = np.floor(c).astype(int), np.floor(a).astype(int)
    fc, fa = (c - c0)[..., None], (a - a0)[..., None]
    c1, a1 = np.clip(c0 + 1, 0, S - 1), (a0 + 1) % S
    c0, a0 = np.clip(c0, 0, S - 1), a0 % S
    return (t[a0, c0] * (1 - fc) + t[a0, c1] * fc) * (1 - fa) + (t[a1, c0] * (1 - fc) + t[a1, c1] * fc) * fa


def mix(a, b, w):
    w = np.clip(w, 0, 1)[..., None]
    return a * (1 - w) + b * w


def surface(t, lane, x, y):
    """The road without the line in its middle: a strip beside it, mirrored back and forth."""
    lo, hi = lane
    w = hi - lo
    u = np.mod(x - lo, 2 * w)
    return sample(t, lo + np.where(u > w, 2 * w - u, u), y)


def shapes(t, R, lane, M, zebra):
    soft = 6 / S                                      # how softly one part runs into the next
    RHO = min(.11, (.5 - R) * .92)                    # how round the corners of the sidewalks are
    tall, wide = sample(t, X, Y), sample(t, Y, 1 - X)  # the road from top to bottom, and from left to right
    open_ = mix(surface(t, lane, X, Y), surface(t, lane, Y, 1 - X), np.full_like(X, .5)) if zebra is None and M < .04 else surface(t, lane, X, Y)
    full = np.ones_like(X)
    out = {'': (tall, full)}

    # Bend: the straight road swept around the lower right corner.
    r = np.hypot(1 - X, 1 - Y)
    turn = np.arctan2(1 - Y, 1 - X)                               # 0 at the bottom edge, pi/2 at the right edge
    out['-bend'] = (sample(t, 1 - r, 1 - turn / (np.pi / 2)), (1 - r) * S / 3)       # clear beyond the outer sidewalk

    # Dead end: the sidewalk runs around the top in a half circle.
    r = np.hypot(X - .5, Y - .5)
    arc = np.arctan2(.5 - Y, np.abs(X - .5)) / np.pi              # 0 at the sides, .5 at the top
    left, right = sample(t, .5 - r, .5 - arc * 1.2), sample(t, .5 + r, .5 - arc * 1.2)
    ring = mix(left, right, (X - .5) / (4 * soft) + .5)
    inside = mix(open_, ring, (r - (R - .05)) / .03)
    end = mix(inside, tall, (Y - .5) / (4 * soft) + .5)
    # The line in the middle stops before the end of the road.
    end = np.where(((np.abs(X - .5) < M + .02) & (Y < .62) & (Y > .56 - R))[..., None], mix(open_, end, (Y - .60) / .02), end)
    out['-end'] = (end, np.where(Y < .5, (.5 - r) * S / 3, 1))

    # Corner of the sidewalk between two arms, for one quarter: how deep a place lies behind the curb (rounded).
    def corner(base, qx, qy):
        """qx, qy: -1 or 1, the quarter. Draws the block of sidewalk there over the picture."""
        dx, dy = (X - .5) * qx - R, (Y - .5) * qy - R             # behind the curb of the upright and of the level road
        near = (dx > -.02) & (dy > -.02)
        block = mix(wide, tall, (dy - dx) / (2 * soft) + .5)       # the nearer road's own sidewalk; they meet on the diagonal
        cx, cy = RHO - dx, RHO - dy
        rr = np.hypot(cx, cy)
        depth = RHO - rr
        ang = np.arctan2(cy, cx) / (np.pi / 2)
        rounded = sample(t, .5 + qx * (R + depth), Y * 0 + ang * RHO * 1.6)
        inner = (cx > 0) & (cy > 0)
        block = np.where(inner[..., None], np.where((depth > -.03)[..., None], mix(open_, rounded, (depth + .012) / .012), open_), block)
        return np.where((near & (dx > 0) & (dy > 0))[..., None], block, base)

    core = np.maximum(np.abs(X - .5), np.abs(Y - .5))
    # Crossing: the arms, a plain middle and four corners.
    arms = np.where((np.abs(Y - .5) > np.abs(X - .5))[..., None], tall, wide)
    cross = mix(open_, arms, (core - (R - .05)) / .05)
    for qx in (-1, 1):
        for qy in (-1, 1):
            cross = corner(cross, qx, qy)
    if zebra:
        for u, v in ((X - .5, Y - .5), (Y - .5, X - .5)):       # u across the arm, v along it
            stripe = np.minimum(.018 - np.abs(np.mod(u + .036, .072) - .036), .045 - np.abs(np.abs(v) - (R + .075)))
            cross = mix(cross, open_, np.minimum(.060 - np.abs(np.abs(v) - (R + .075)), R - .03 - np.abs(u)) * S / 4)
            cross = mix(cross, np.array(zebra, dtype=np.float64), np.minimum(stripe, R - .03 - np.abs(u)) * S / 3 * .93)
    out['-cross'] = (cross, full)

    # T: the level road runs on, its lower sidewalk opens for the road going down.
    down = (Y > .5 + R) & (np.abs(X - .5) < R + .001)
    tee = np.where(down[..., None], tall, wide)
    gap = (np.abs(X - .5) < R - .02) & (np.abs(Y - .5 - R) < .035)
    tee = np.where(gap[..., None], open_, tee)
    for qx in (-1, 1):
        tee = corner(tee, qx, 1)
    out['-tee'] = (tee, full)

    # Bridge: a low wall with posts along both sides, made of the sidewalk's own stone.
    side = .5 - np.abs(X - .5)                                    # how far from the nearer side
    wall = min(.062, (.5 - R) * .62)
    stone = sample(t, np.where(X < .5, side, 1 - side), Y)
    pale = stone * .55 + np.mean(t[:, :int(wall * S)], axis=(0, 1)) * .45
    shade = np.clip((side - wall) / .045, 0, 1)                   # the wall's shadow on the sidewalk
    bridge = tall * (.62 + .38 * shade)[..., None]
    lit = np.clip(pale * 1.16 + 14, 0, 255)
    bridge = np.where((side < wall)[..., None], lit * (.80 + .20 * np.clip(np.minimum(side, wall - side) / .012, 0, 1))[..., None], bridge)
    v = np.abs(np.mod(Y, .25) - .125)                             # posts, four to a side
    deep = np.minimum(wall + .016 - side, .040 - v)
    bridge = np.where((deep > 0)[..., None], np.clip(lit * 1.07 + 6, 0, 255) * (.66 + .34 * np.clip(deep / .012, 0, 1))[..., None], bridge)
    out['-bridge'] = (bridge, full)
    return out


def main():
    for world, (folder, R, lane, M) in WORLDS.items():
        t = np.asarray(Image.open(f'{ART}/{folder}/tex_road.png').convert('RGB').resize((S, S)), dtype=np.float64)
        for name, (pic, clear) in shapes(t, R, lane, M, ZEBRA.get(world)).items():
            im = Image.fromarray(np.clip(np.dstack([pic, np.clip(clear, 0, 1) * 255]) + .5, 0, 255).astype(np.uint8), 'RGBA')
            if np.min(clear) >= 1:
                im = im.convert('RGB')
            if sys.argv[1:] == ['print']:      # python tools/make-roads.py print: twice the size, for the City Founder's Kit
                im.resize((512, 512), Image.LANCZOS).save(f'{ROOT}/public/assets/worlds/{world}/ground-road{name}-512.webp', quality=80, method=6)
                continue
            if len(sys.argv) > 1:      # python tools/make-roads.py FOLDER: big pictures to look at
                im.resize((512, 512), Image.LANCZOS).save(f'{sys.argv[1]}/{world}{name or "-straight"}.png')
                continue
            im.resize((256, 256), Image.LANCZOS).save(f'{ROOT}/public/assets/worlds/{world}/ground-road{name}-256.webp', quality=84, method=6)
            if not name:
                im.resize((96, 96), Image.LANCZOS).save(f'{ROOT}/public/assets/thumbs/{world}/ground-road.webp', quality=82, method=6)
        print('ok', world)


if __name__ == '__main__':
    main()
