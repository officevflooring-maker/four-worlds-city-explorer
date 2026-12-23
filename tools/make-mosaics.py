# Lays the floors of the Roman mosaic maker (/play/mosaic/), tile by tile, the way a mosaic maker works: rows of stones
# follow the edge of a figure, one row goes around it, and the rest of the ground is laid in straight rows.
#
#   python tools/make-mosaics.py [names]      all layouts, or only the named ones (about 20 to 90 seconds each)
#   python tools/make-mosaics.py --pictures   the small pictures again, without laying the tiles again
#
# Needs numpy, scipy and Pillow. Writes public/data/mosaic/{name}.json (see code() for how the tiles are packed) and the small
# pictures public/assets/mosaic/{name}-160.webp, the first floor (floor-600.webp) and the patterns (pattern-{name}.webp). A layout that is live must not be laid
# again with other tiles: saved floors and shared links count the tiles. Give a changed layout a new name instead.
import json, math, os, re, sys
from concurrent.futures import ProcessPoolExecutor
import numpy as np
from PIL import Image, ImageDraw
from scipy import ndimage as ndi
from scipy.spatial import cKDTree, ConvexHull

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
S = float(os.environ.get('MOS_S', 2))    # pixels for one unit while the tiles settle
SIZE, BAND = 1014, 182                   # the whole floor and its border; the picture in the middle is 650
MID = SIZE - 2 * BAND


# ---------- Lines ----------
def path(d, step=3.0):
    """An SVG path as polylines (list of arrays of points)."""
    tok = re.findall(r'[A-Za-z]|-?(?:\d+\.\d*|\.\d+|\d+)(?:e-?\d+)?', d)
    out, cur, i, cmd = [], [], 0, ''
    x = y = sx = sy = 0.0
    px = py = None   # last control point

    def num():
        nonlocal i
        v = float(tok[i]); i += 1
        return v

    def curve(p0, p1, p2, p3):
        n = max(4, int((abs(p1[0] - p0[0]) + abs(p1[1] - p0[1]) + abs(p2[0] - p1[0]) + abs(p2[1] - p1[1]) + abs(p3[0] - p2[0]) + abs(p3[1] - p2[1])) / step))
        for k in range(1, n + 1):
            u = k / n; v = 1 - u
            cur.append((v**3 * p0[0] + 3 * v * v * u * p1[0] + 3 * v * u * u * p2[0] + u**3 * p3[0], v**3 * p0[1] + 3 * v * v * u * p1[1] + 3 * v * u * u * p2[1] + u**3 * p3[1]))
    while i < len(tok):
        if tok[i].isalpha():
            cmd = tok[i]; i += 1
            if cmd in 'Zz':
                if cur: out.append(np.array(cur)); cur = []
                x, y = sx, sy; px = None
                continue
        rel = cmd.islower(); c = cmd.upper(); ox, oy = (x, y) if rel else (0.0, 0.0)
        if c == 'M':
            if cur: out.append(np.array(cur))
            x, y = ox + num(), oy + num(); sx, sy = x, y; cur = [(x, y)]; cmd = 'l' if rel else 'L'; px = None
        elif c == 'L': x, y = ox + num(), oy + num(); cur.append((x, y)); px = None
        elif c == 'H': x = ox + num(); cur.append((x, y)); px = None
        elif c == 'V': y = oy + num(); cur.append((x, y)); px = None
        elif c == 'C':
            a, b, e, f = ox + num(), oy + num(), ox + num(), oy + num(); nx, ny = ox + num(), oy + num()
            curve((x, y), (a, b), (e, f), (nx, ny)); px, py = e, f; x, y = nx, ny
        elif c == 'S':
            a, b = (2 * x - px, 2 * y - py) if px is not None else (x, y)
            e, f = ox + num(), oy + num(); nx, ny = ox + num(), oy + num()
            curve((x, y), (a, b), (e, f), (nx, ny)); px, py = e, f; x, y = nx, ny
        elif c == 'Q':
            a, b = ox + num(), oy + num(); nx, ny = ox + num(), oy + num()
            curve((x, y), (x + 2 / 3 * (a - x), y + 2 / 3 * (b - y)), (nx + 2 / 3 * (a - nx), ny + 2 / 3 * (b - ny)), (nx, ny)); px = None; x, y = nx, ny
        else: raise ValueError('path command ' + cmd)
    if cur: out.append(np.array(cur))
    return out


def circle(cx, cy, r, n=180):
    a = np.linspace(0, 2 * math.pi, n, endpoint=False)
    return [np.c_[cx + r * np.cos(a), cy + r * np.sin(a)]]


def line(*p): return [np.array(p, float)]


def move(lines, x=0, y=0, k=1.0, turn=0.0, flip=False, about=(0, 0)):
    """Scale and turn about a point, then move."""
    c, s = math.cos(math.radians(turn)), math.sin(math.radians(turn))
    out = []
    for p in lines:
        q = (p - about) * k
        if flip: q = q * (-1, 1)
        out.append(np.c_[q[:, 0] * c - q[:, 1] * s + x, q[:, 0] * s + q[:, 1] * c + y])
    return out


def even(p, n=400):
    """The same line with its points at even steps."""
    s = np.r_[0, np.cumsum(np.hypot(*np.diff(p, axis=0).T))]; a = np.linspace(0, s[-1], n)
    return np.c_[np.interp(a, s, p[:, 0]), np.interp(a, s, p[:, 1])]


def beside(p, o):
    """A line that runs beside p, o units to its left."""
    g = np.gradient(p, axis=0); n = np.c_[-g[:, 1], g[:, 0]] / np.maximum(np.hypot(g[:, 0], g[:, 1]), 1e-6)[:, None]
    return p + n * o


def inset(p, gap):
    """A convex polygon with every side moved inwards."""
    p = np.array(p, float); n = len(p)
    if sum(p[i - 1][0] * p[i][1] - p[i][0] * p[i - 1][1] for i in range(n)) < 0: p = p[::-1]
    sides = []
    for i in range(n):
        a, b = p[i], p[(i + 1) % n]; d = (b - a) / (np.hypot(*(b - a)) or 1); sides.append((a + np.array((-d[1], d[0])) * gap, d))
    out = []
    for i in range(n):
        (a, d), (b, e) = sides[i - 1], sides[i]; k = d[0] * e[1] - d[1] * e[0]
        out.append(b if abs(k) < 1e-6 else a + d * (((b[0] - a[0]) * e[1] - (b[1] - a[1]) * e[0]) / k))
    return [tuple(q) for q in out]


def cut(p, size):
    """A polygon cut off at the edge of the board."""
    for ax, lim, up in ((0, 0, 1), (0, size, -1), (1, 0, 1), (1, size, -1)):
        q = []
        for i in range(len(p)):
            a, b = p[i - 1], p[i]; ia, ib = (a[ax] - lim) * up >= -1e-9, (b[ax] - lim) * up >= -1e-9
            if ia != ib: u = (lim - a[ax]) / (b[ax] - a[ax]); q.append((a[0] + (b[0] - a[0]) * u, a[1] + (b[1] - a[1]) * u))
            if ib: q.append(tuple(b))
        p = q
        if len(p) < 3: return []
    return p


def area(p): return abs(sum(p[i - 1][0] * p[i][1] - p[i][0] * p[i - 1][1] for i in range(len(p)))) / 2


# ---------- The board: which tile every spot belongs to ----------
class Board:
    def __init__(self, size):
        self.size = size
        self.n = int(round(size * S))
        self.T = np.full((self.n, self.n), -1, np.int32)      # which tile a spot belongs to
        self.free = np.ones((self.n, self.n), bool)           # nothing laid here yet
        self.tiles = []                                       # the color of each tile
        self.exact = []                                       # tiles cut to size: (color, polygon)
        yy, xx = np.mgrid[0:self.n, 0:self.n]
        self.xx, self.yy = (xx + .5) / S, (yy + .5) / S

    def mask(self, lines):
        im = np.zeros((self.n, self.n), bool)
        for p in lines:
            a = Image.new('1', (self.n, self.n))
            ImageDraw.Draw(a).polygon([tuple(q) for q in (p * S)], fill=1)
            im ^= np.array(a)
        return im

    def tile(self, color, p):
        """One tile cut to size."""
        p = cut([tuple(q) for q in p], self.size)
        if p and area(p) > 45:
            self.exact.append((color, p)); self.free &= ~self.mask([np.array(p)])

    def stroke(self, lines, color, t, width=None, closed=False, clip=None):
        """One row of tiles along a line. color: a letter, or a list to repeat along the row."""
        w = width or t
        for p in lines:
            if closed: p = np.vstack([p, p[:1]])
            seg = np.hypot(*np.diff(p, axis=0).T); L = seg.sum()
            if L < t * .3: continue
            s = np.r_[0, np.cumsum(seg)]; m = max(3, int(L * S * 1.5))
            at = np.linspace(0, L, m); q = np.c_[np.interp(at, s, p[:, 0]), np.interp(at, s, p[:, 1])]
            x0, y0 = np.maximum(((q.min(0) - w) * S).astype(int), 0); x1, y1 = np.minimum(((q.max(0) + w) * S).astype(int) + 1, self.n)
            if x1 <= x0 or y1 <= y0: continue
            sub = np.c_[self.xx[y0:y1, x0:x1].ravel(), self.yy[y0:y1, x0:x1].ravel()]
            dist, near = cKDTree(q).query(sub, distance_upper_bound=w / 2 + .01, workers=4)
            ok = np.isfinite(dist)
            if not closed: ok &= (near > 0) & (near < m - 1)
            ok &= self.free[y0:y1, x0:x1].ravel()
            if clip is not None: ok &= clip[y0:y1, x0:x1].ravel()
            count = max(1, int(round(L / t))); idx = np.minimum((at[np.minimum(near, m - 1)] / L * count).astype(int), count - 1)
            base = len(self.tiles)
            T = self.T[y0:y1, x0:x1].ravel().copy(); T[ok] = base + idx[ok]; self.T[y0:y1, x0:x1] = T.reshape(y1 - y0, x1 - x0)
            F = self.free[y0:y1, x0:x1].ravel().copy(); F[ok] = False; self.free[y0:y1, x0:x1] = F.reshape(y1 - y0, x1 - x0)
            for k in range(count): self.tiles.append(color if isinstance(color, str) else color[k % len(color)])

    def fill(self, mask, colors, t, rows=None, rest=None, iters=14):
        """A shape filled with rows that follow its edge. colors: one for each row from the edge inwards (the last one goes on).
        rows: after so many rows, straight rows in color rest."""
        mask = mask & self.free
        lab, n = ndi.label(mask)
        if not n: return
        sizes = ndi.sum(mask, lab, range(1, n + 1))
        for r in range(1, n + 1):
            if sizes[r - 1] >= (t * S) ** 2 * .12: self._fill(lab == r, colors, t, rows, rest, iters)

    def _fill(self, mask, colors, t, rows, rest, iters):
        box = ndi.find_objects(mask.astype(int))[0]
        y0, x0 = max(box[0].start - 2, 0), max(box[1].start - 2, 0); y1, x1 = min(box[0].stop + 2, self.n), min(box[1].stop + 2, self.n)
        m = np.pad(mask[y0:y1, x0:x1], 1)
        d = ndi.distance_transform_edt(m) / S
        ring = m if rows is None else m & (d < rows * t)
        gy, gx = np.gradient(ndi.gaussian_filter(d, t * S * .22))
        P = np.argwhere(ring)                       # row, column
        seeds, k = [], 0
        while (rows is None or k < rows) and (k + .5) * t < d.max() + .01:
            for c in contours(d, (k + .5) * t):
                seg = np.hypot(*np.diff(c, axis=0).T); L = seg.sum() / S
                if L < t * .8: continue
                cnt = max(1, int(round(L / t))); s = np.r_[0, np.cumsum(seg)] / S
                at = (np.arange(cnt) + .5) / cnt * L
                seeds += list(np.c_[np.interp(at, s, c[:, 0]), np.interp(at, s, c[:, 1])])
            k += 1
        seeds = np.array(seeds).reshape(-1, 2)
        if len(seeds):                              # too close together: only one of them stays
            keep = np.ones(len(seeds), bool)
            for a, b in sorted(cKDTree(seeds).query_pairs(t * S * .55)):
                if keep[a] and keep[b]: keep[b] = False
            seeds = seeds[keep]
        Q = P[(P[:, 0] % 3 == 0) & (P[:, 1] % 3 == 0)]   # where no tile is near yet
        if len(Q) < 60: Q = P
        deep = d[Q[:, 0], Q[:, 1]] * S * .35
        for _ in range(12):
            far = cKDTree(seeds).query(Q, workers=4)[0] if len(seeds) else np.full(len(Q), 1e9)
            score = np.where(far < t * S * .78, -1, np.minimum(far, t * S * 1.2) + deep)
            order = np.argsort(-score, kind='stable')[:(score >= 0).sum()]
            if not len(order): break
            new = []; near = {}; g = t * S * .92
            for j in order.tolist():
                y, x = Q[j]; c = (int(y // g), int(x // g))
                if any(math.hypot(y - q[0], x - q[1]) < g for a in (-1, 0, 1) for e in (-1, 0, 1) for q in near.get((c[0] + a, c[1] + e), ())): continue
                near.setdefault(c, []).append((y, x)); new.append((y + 0.0, x + 0.0))
            seeds = np.vstack([seeds, new]) if len(seeds) else np.array(new)
        full, some = P, P[(P[:, 0] % 2 == 0) & (P[:, 1] % 2 == 0)]
        for it in range(iters + 1):                 # the tiles settle: each is a square that lies along the edge
            P = full if it == iters or len(some) < 40 else some
            i = np.clip(seeds.round().astype(int), 0, np.array(d.shape) - 1)
            ang = np.arctan2(gy[i[:, 0], i[:, 1]], gx[i[:, 0], i[:, 1]]); ca, sa = np.cos(ang), np.sin(ang)
            kn = min(9, len(seeds))
            near = cKDTree(seeds).query(P, k=kn, workers=4)[1].reshape(len(P), kn)
            dy = P[:, :1] - seeds[near, 0]; dx = P[:, 1:] - seeds[near, 1]
            u = np.abs(dx * ca[near] + dy * sa[near]); v = np.abs(-dx * sa[near] + dy * ca[near])
            own = near[np.arange(len(P)), (np.maximum(u, v) + .06 * (u + v)).argmin(1)]
            if it == iters: break
            cnt = np.bincount(own, minlength=len(seeds))
            cy = np.bincount(own, P[:, 0], len(seeds)); cx = np.bincount(own, P[:, 1], len(seeds))
            good = cnt > (t * S) ** 2 * (.2 if P is full else .05)
            if not good.any(): good[cnt.argmax()] = True
            seeds = np.c_[cy, cx][good] / cnt[good][:, None]
        base = len(self.tiles)
        self.T[y0:y1, x0:x1][P[:, 0] - 1, P[:, 1] - 1] = base + own; self.free[y0:y1, x0:x1][P[:, 0] - 1, P[:, 1] - 1] = False
        i = np.clip(seeds.round().astype(int), 0, np.array(d.shape) - 1)
        self.tiles += [colors[min(int(r), len(colors) - 1)] for r in d[i[:, 0], i[:, 1]] / t]
        if rows is not None:
            inner = np.zeros_like(self.free); inner[y0:y1, x0:x1] = (m & (d >= rows * t))[1:-1, 1:-1]
            self.grid(inner, rest or colors[-1], t)

    def grid(self, mask, color, t):
        """Straight rows. color: a letter, or a function of the place."""
        mask = mask & self.free
        n = int(round(self.size / t)); g = self.size / n
        cell = np.minimum((self.yy / g).astype(int), n - 1) * n + np.minimum((self.xx / g).astype(int), n - 1)
        count = np.bincount(cell[mask], minlength=n * n)
        ok = np.where(count > .42 * (g * S) ** 2)[0]
        if not len(ok): return
        cy = np.bincount(cell[mask], self.yy[mask], n * n)[ok] / count[ok]; cx = np.bincount(cell[mask], self.xx[mask], n * n)[ok] / count[ok]
        new = np.full(n * n, -1); new[ok] = np.arange(len(ok))
        base = len(self.tiles); own = new[cell]
        lost = mask & (own < 0)                     # small leftovers go to the nearest tile
        if lost.any():
            dist, near = cKDTree(np.c_[cy, cx]).query(np.c_[self.yy[lost], self.xx[lost]])
            near[dist > g * 1.05] = -1; own[lost] = near
        put = mask & (own >= 0)
        self.T[put] = base + own[put]; self.free[put] = False
        self.tiles += [color if isinstance(color, str) else color(cx[k], cy[k]) for k in range(len(ok))]

    def polygons(self, gap):
        """The tiles as polygons with a joint around each."""
        if self.free.any():                         # slivers nobody laid: to the tile next to them
            dist, at = ndi.distance_transform_edt(self.T < 0, return_indices=True)
            put = self.free & (dist < 5 * S); self.T[put] = self.T[at[0][put], at[1][put]]
        T = np.pad(self.T, 1, constant_values=-9)
        edge = np.zeros_like(T, bool)
        df = np.diff(T, axis=0) != 0; edge[1:][df] = True; edge[:-1][df] = True
        df = np.diff(T, axis=1) != 0; edge[:, 1:][df] = True; edge[:, :-1][df] = True
        dist = ndi.distance_transform_edt(~edge) / S
        inner = np.where(dist[1:-1, 1:-1] >= gap - .5 / S, self.T, -1)
        boxes = ndi.find_objects(inner + 1)
        out = [(c, inset(p, gap)) for c, p in self.exact]
        for k, c in enumerate(self.tiles):
            b = boxes[k] if k < len(boxes) else None
            if b is None: continue
            m = inner[b] == k
            lab, n = ndi.label(m)
            if n > 1: m = lab == 1 + np.argmax(ndi.sum(m, lab, range(1, n + 1)))
            pts = np.argwhere(m)
            if len(pts) < 5 * S * S: continue
            corners = np.vstack([pts + o for o in ((0, 0), (0, 1), (1, 0), (1, 1))])
            try: h = corners[ConvexHull(corners).vertices]
            except Exception: continue
            p = simplify(np.c_[h[:, 1] + b[1].start, h[:, 0] + b[0].start] / S, 1.0)
            if len(p) >= 3 and area(p) > 14: out.append((c, p))
        return out


def simplify(p, eps):
    """Fewer points for a closed polygon: takes out the point that matters least."""
    p = [tuple(q) for q in p]
    while len(p) > 4:
        best, at = 1e9, -1
        for i in range(len(p)):
            a, b, c = p[i - 1], p[i], p[(i + 1) % len(p)]
            L = math.hypot(c[0] - a[0], c[1] - a[1]) or 1e-6
            h = abs((c[0] - a[0]) * (a[1] - b[1]) - (a[0] - b[0]) * (c[1] - a[1])) / L
            if h < best: best, at = h, i
        if best > eps and len(p) <= 7: break
        del p[at]
    return p


def contours(d, level):
    """Closed lines where d is level, as lists of (row, column)."""
    a = d >= level
    code = a[:-1, :-1] * 1 + a[:-1, 1:] * 2 + a[1:, 1:] * 4 + a[1:, :-1] * 8
    ys, xs = np.where((code > 0) & (code < 15))
    side = lambda e, y, x: (((y, x), (y, x + 1)), ((y, x + 1), (y + 1, x + 1)), ((y + 1, x), (y + 1, x + 1)), ((y, x), (y + 1, x)))[e]
    SEG = {1: [(3, 0)], 2: [(0, 1)], 3: [(3, 1)], 4: [(1, 2)], 5: [(3, 0), (1, 2)], 6: [(0, 2)], 7: [(3, 2)], 8: [(2, 3)], 9: [(2, 0)], 10: [(0, 1), (2, 3)], 11: [(2, 1)], 12: [(1, 3)], 13: [(1, 0)], 14: [(0, 3)]}
    nxt = {}
    for y, x in zip(ys.tolist(), xs.tolist()):
        for p, q in SEG[int(code[y, x])]: nxt[side(p, y, x)] = side(q, y, x)

    def at(k):
        (r0, c0), (r1, c1) = k
        v0, v1 = d[r0, c0], d[r1, c1]
        f = .5 if v0 == v1 else (level - v0) / (v1 - v0)
        return (r0 + (r1 - r0) * f, c0 + (c1 - c0) * f)
    out = []
    while nxt:
        k0 = next(iter(nxt)); k = k0; ln = [at(k)]
        while k in nxt:
            k = nxt.pop(k); ln.append(at(k))
            if k == k0: break
        out.append(np.array(ln))
    return out


# ---------- Pictures for the middle (650 wide) ----------
M = MID; t = M / 36
HEART = path('M0 1C-.36 .62 -.98 .30 -.98 -.26C-.98 -.66 -.70 -.86 -.44 -.86C-.22 -.86 -.06 -.72 0 -.50C.06 -.72 .22 -.86 .44 -.86C.70 -.86 .98 -.66 .98 -.26C.98 .30 .36 .62 0 1Z', .05)


def figure(name, x, y, k, flip=False):
    """An outline of the coat of arms maker."""
    with open(os.path.join(ROOT, 'build', 'arms-symbols.json'), encoding='utf-8') as f: d = json.load(f)[name]
    return move(path(d['f']), x, y, k, 0, flip, about=(d['w'] / 2, d['h'] / 2))


def ground(B, c='w'): B.fill(B.free.copy(), [c], t, rows=1, rest=c)
def eye(B, x, y, r=8, c='w'): B.fill(B.mask(circle(x, y, r)), [c], r * 2.2)


def dolphin():
    B = Board(M); body = B.mask(figure('dolphin', 330, 312, .93))
    eye(B, 205, 208, 10); B.fill(body, ['b', 'a', 'g', 'w'], t)
    for x, y, n in ((52, 470, 2), (140, 548, 2), (52, 84, 1), (400, 300, 1)): B.stroke(path(f'M{x} {y}q13 -15 26 0' + 'q13 15 26 0q13 -15 26 0' * n, 2), 'b', t * .92, t * .9)
    ground(B); return B


LETTERS = {'C': [[(3, 0), (0, 0), (0, 4), (3, 4)]], 'A': [[(0, 4), (1.5, 0), (3, 4)], [(.8, 2.7), (2.2, 2.7)]], 'V': [[(0, 0), (1.5, 4), (3, 0)]],
           'E': [[(3, 0), (0, 0), (0, 4), (3, 4)], [(0, 2), (2.3, 2)]], 'N': [[(0, 4), (0, 0), (3, 4), (3, 0)]], 'M': [[(0, 4), (0, 0), (1.75, 2.6), (3.5, 0), (3.5, 4)]]}


def dog():
    B = Board(M); u = 12.3; x = (M - 45.1 * u) / 2 + u * .2
    for ch in 'CAVE CANEM':
        if ch == ' ': x += u * 2.4; continue
        for p in LETTERS[ch]:
            q = np.array(p, float) * u + (x, 562)
            for a, b in ((0, 1), (-1, -2)): v = q[a] - q[b]; q[a] = q[a] + v / np.hypot(*v) * u * .5   # square ends
            B.stroke([q], 'k', u)
        x += u * ((3.5 if ch == 'M' else 3) + 1.9)
    k = .84; at = lambda a, b: (330 + (a - 253) * k, 283 + (b - 300) * k)
    body = B.mask(figure('hound', 330, 283, k)); eye(B, *at(86, 46), 7)
    B.fill(B.mask([np.array([at(78, 150), at(168, 122), at(176, 150), at(86, 180)])]) & body, ['r'], t)
    B.fill(body, ['k', 'k', 'g'], t * .92); ground(B); return B


def horse():
    B = Board(M); body = B.mask(figure('horse', 330, 325, .98)); eye(B, 243, 90, 7, 'k')
    mane = B.mask(line((240, 34), (300, 38), (352, 60), (402, 92), (445, 108), (404, 140), (414, 190), (452, 204), (424, 230), (432, 272), (394, 264), (352, 238), (368, 190), (368, 142), (342, 96), (304, 72), (262, 70)))
    B.fill(body & mane, ['k', 'n'], t); B.fill(body & (B.xx > 446) & (B.yy > 372), ['k', 'n'], t)
    B.fill(body, ['n', 'o', 'o', 'y'], t); ground(B); return B


def rooster():
    B = Board(M); body = B.mask(figure('rooster', 330, 325, .98)); X, Y = B.xx, B.yy
    eye(B, 172, 104, 7, 'k')
    B.fill(body & (Y < 76) & (X < 260), ['r'], t); B.fill(body & (X < 138) & (Y > 96) & (Y < 134), ['y'], t); B.fill(body & (X < 170) & (Y > 133) & (Y < 196) & (X + Y * .5 < 252), ['r'], t)
    B.fill(body & (X > 386 + (Y - 235) * .5) & (Y < 372), ['k', 'e', 'a'], t)
    B.fill(body & (Y > 500), ['y'], t)
    B.fill(body, ['n', 'r', 'o', 'y'], t); ground(B); return B


def elephant():
    B = Board(M)
    skin = path('M176 176C214 142 262 150 294 178C356 144 446 146 506 184C560 220 578 292 574 356V540H484L478 436C440 452 384 454 340 444L338 540H246L240 408C218 400 202 384 190 362C176 372 160 370 150 358C140 420 140 480 112 522C96 544 58 538 62 510C80 460 74 400 78 336C82 268 116 206 176 176Z')
    eye(B, 158, 248)
    B.fill(B.mask(path('M170 344C150 392 118 424 84 420C116 400 128 372 134 336Z')), ['w'], t)
    B.fill(B.mask(path('M236 190C312 188 352 254 326 334C306 384 250 372 232 322C216 274 208 220 236 190Z')), ['b', 'g', 'c'], t)
    B.fill(B.mask(skin), ['b', 'g'], t); B.stroke(path('M572 250C604 280 604 330 596 372'), 'b', t, 12)
    for x in (30, 200, 400, 590): B.stroke(path(f'M{x} 596C{x + 3} 580 {x + 1} 568 {x - 5} 556'), 'e', t * .8, 11); B.stroke(path(f'M{x + 17} 596C{x + 16} 584 {x + 20} 574 {x + 27} 564'), 'e', t * .8, 11)
    B.stroke(line((9, 607), (M - 9, 607)), ['n', 'n', 'y'], t); ground(B); return B


def peacock():
    B = Board(M); cx, cy = 325, 420
    body = path('M325 214C352 214 362 236 354 262C348 292 378 336 390 400C402 474 366 530 325 530C284 530 248 474 260 400C272 336 302 292 296 262C288 236 298 214 325 214Z')
    B.fill(B.mask(path('M312 244H338L325 268Z')), ['y'], 14); eye(B, 309, 236, 6); eye(B, 341, 236, 6)
    B.fill(B.mask(body), ['b', 'a'], t)
    for a in (-24, 0, 24):
        s, c = math.sin(math.radians(a)), math.cos(math.radians(a)); x, y = 325 + 62 * s, 212 - 50 * c
        B.stroke(line((325 + 14 * s, 206), (x, y + 6)), 'b', 12, 8); B.fill(B.mask(circle(x, y - 6, 11)), ['a'], 20)
    for R, n in ((262, 11), (186, 8)):
        for k in range(n):
            a = math.radians(-90 + (k - (n - 1) / 2) * (20 if R > 200 else 25)); x, y = cx + R * math.cos(a), cy + R * math.sin(a)
            if abs(x - cx) > 60 or R > 200 and k != n // 2: B.fill(B.mask(circle(x, y, 27)), ['y', 'b'], 15)
    fan = ((B.xx - cx) ** 2 + (B.yy - cy) ** 2 < 306 ** 2) & (B.yy < cy + 46 + abs(B.xx - cx) * .22)
    B.fill(fan, ['k', 'e'], t)
    for x in (300, 350): B.stroke(line((x, 528), (x, 590)), 'o', t, 12); B.stroke(line((x - 24, 596), (x + 24, 596)), 'o', t, 12)
    ground(B); return B


def ship():
    B = Board(M)
    sail = path('M178 128H456C470 196 470 270 452 336H184C164 270 164 196 178 128Z')
    hull = path('M70 372L140 400H470C516 396 540 352 542 296C542 262 518 258 512 280C500 250 530 226 560 238C600 254 602 330 584 396C564 470 506 520 420 520H226C150 520 96 456 70 372Z')
    m = B.mask(sail)
    B.stroke(line((317, 60), (317, 128)), 'n', t); B.stroke(line((160, 118), (474, 118)), 'n', t)
    B.stroke(path('M326 62C352 50 372 74 398 60'), 'r', t); B.stroke(path('M326 80C352 68 372 92 398 78'), 'r', t)
    for i in range(5): B.fill(m & (B.xx >= 164 + i * 61) & (B.xx < 164 + i * 61 + 61.5), ['r' if i % 2 == 0 else 'c'], t)
    B.stroke(line((317, 336), (317, 400)), 'n', t)
    eye(B, 128, 428, 12); B.fill(B.mask(circle(128, 428, 26)), ['k'], t)
    h = B.mask(hull); B.stroke(line((100, 452), (570, 452)), 'y', t, clip=h)
    for i in range(6): B.stroke(line((214 + i * 46, 470), (184 + i * 46, 566)), 'c', t, 12)
    B.fill(h, ['n', 'o', 'n'], t); s = np.linspace(0, M, 300)
    for y, c, o in ((556, 'b', 0), (556 + t, 'a', 0), (610, 'b', 30), (610 + t, 'a', 30)): B.stroke([np.c_[s, y + 9 * np.sin((s + o) / 21)]], c, t)
    ground(B); return B


def bread():
    B = Board(M); o = 22
    for x, y in ((238, 214 + o), (325, 206 + o), (412, 214 + o), (281, 134 + o), (369, 134 + o)):
        for a in ((-22, 0, 22, 0), (0, -22, 0, 22)): B.stroke(line((x + a[0], y + a[1]), (x + a[2], y + a[3])), 'n', 14, 9)
        B.fill(B.mask(circle(x, y, 43)), ['o', 'c'], 15)
    m = B.mask(move(path('M182 262H468C446 330 438 410 444 486H206C212 410 204 330 182 262Z'), 0, o)); u = 268 + o
    B.stroke(line((178, u), (472, u)), 'n', t); B.stroke(line((180, u + t), (470, u + t)), 'y', t, clip=m); B.stroke(line((204, u + 210), (446, u + 210)), 'n', t)
    B.grid(m, lambda x, y: 'n' if (int(x / t / 2) + int(y / t)) % 2 else 'y', t)
    fish = path('M0 -175C46 -128 62 -20 16 98L52 160C22 148 -22 148 -52 160L-16 98C-62 -20 -46 -128 0 -175Z'); fin = path('M40 -40L74 0L50 44ZM-40 -40L-74 0L-50 44Z')
    for x, c in ((92, ['b', 'a', 'w']), (558, ['r', 'o', 'w'])):
        eye(B, x - 13, 234 + o); B.fill(B.mask(move(fish, x, 352 + o)), c, t); B.fill(B.mask(move(fin, x, 352 + o)), [c[0]], t)
    ground(B); return B


def cup():
    B = Board(M)
    bowl = path('M200 196H450L438 226C456 310 436 396 360 436L356 470C356 490 404 498 416 524V540H234V524C246 498 294 490 294 470L290 436C214 396 194 310 212 226Z')
    for s in (1, -1):
        h = path('M216 236C140 200 104 262 132 316C150 350 196 352 214 380')[0]
        if s < 0: h = np.c_[M - h[:, 0], h[:, 1]]
        h = even(h); B.stroke([beside(h, -s * t / 2)], 'n', t); B.stroke([beside(h, s * t / 2)], 'y', t)
    B.stroke(line((222, 250), (428, 250)), 'r', t); B.stroke(line((222, 250 + t), (428, 250 + t)), 'c', t)
    B.fill(B.mask(bowl), ['n', 'o', 'y', 'c'], t)
    for s in (1, -1):
        X = lambda x: x if s > 0 else M - x
        for d in ('M316 190C300 130 240 92 176 104', 'M176 104C120 116 76 170 72 236'): p = path(d)[0]; B.stroke([np.c_[[X(x) for x in p[:, 0]], p[:, 1]]], 'n', t * .9, 13)
        for x, y, a in ((232, 62, 200), (128, 82, 150), (56, 292, 20), (186, 154, 40)): B.fill(B.mask(move(HEART, X(x), y, 31, a * s)), ['e'], t * .95)
        for x, y in ((120, 424), (99, 460), (141, 460), (120, 496)): B.fill(B.mask(circle(X(x), y, 20)), ['p'], 19)
    ground(B); return B


def flower():
    B = Board(M); c = M / 2
    for r, z in ((292, 'k'), (292 - t, 'y'), (292 - 2 * t, 'k')): B.stroke(circle(c, c, r), z, t, closed=True)
    B.fill(B.mask(circle(c, c, 44)), ['r', 'y'], t)
    small = path('M0 -40C-34 -70 -40 -112 0 -160C40 -112 34 -70 0 -40Z'); big = path('M0 -96C-62 -120 -78 -186 0 -242C78 -186 62 -120 0 -96Z')
    for k in range(8): B.fill(B.mask(move(small, c, c, 1, 45 * k)), ['e', 'c'], t * .95)
    for k in range(8): B.fill(B.mask(move(big, c, c, 1, 45 * k + 22.5)), ['r', 'o', 'w'] if k % 2 else ['b', 'a', 'w'], t * .95)
    for x, y in ((62, 62), (M - 62, 62), (M - 62, M - 62), (62, M - 62)): B.fill(B.mask(circle(x, y, 32)), ['e', 'y'], t)
    ground(B); return B


def knot():
    B = Board(M); q = M / 40; a, b, r = 92, 232, 92
    # half a loop: up the left side, over the top, down the right side; every quarter of a loop has one crossing in it
    ring = even(path(f'M{-a} 0V{r - b}C{-a} {r - b - r * .552} {-r * .552} {-b} 0 {-b}C{r * .552} {-b} {a} {r - b - r * .552} {a} {r - b}V0', 1)[0], 900)
    turn = lambda p, k: np.linalg.matrix_power(np.array([[0, -1], [1, 0]]), k).dot(p.T).T
    part = lambda k, h: even(turn(ring, k)[:451] if h == 0 else turn(ring, k)[449:], 260) + M / 2
    for h in (0, 1):                                    # the parts on top first
        for k in range(4):
            c = 'kbawk' if k % 2 else 'krywk'
            for i in (0, 4, 1, 2, 3): B.stroke([beside(part(k, h), (i - 2) * q)], c[i], q)
    for x, y in ((88, 88), (M - 88, 88), (M - 88, M - 88), (88, M - 88)): B.fill(B.mask(circle(x, y, 44)), ['k', 'r', 'y'], t)
    ground(B); return B


def star():
    B = Board(M); c = M / 2; a, n = 166.0, 9
    p = lambda k: np.array([math.cos(math.radians(k)), math.sin(math.radians(k))]) * a / n
    for k in range(8):
        u, v = p(45 * k), p(45 * k + 45); look = 'krwyr' if k % 2 else 'kbwab'
        for i in range(n):
            for j in range(n): B.tile(look[min(i, j, n - 1 - i, n - 1 - j)], [c + u * i + v * j, c + u * (i + 1) + v * j, c + u * (i + 1) + v * (j + 1), c + u * i + v * (j + 1)])
    for x, y in ((74, 74), (M - 74, 74), (M - 74, M - 74), (74, M - 74)): B.fill(B.mask(circle(x, y, 38)), ['r', 'y'], t)
    ground(B); return B


def cubes():
    B = Board(M); w = M / 5; h = w / math.sqrt(3); n = 4
    up, right, left = np.array((0, -h)) / n, np.array((w / 2, h / 2)) / n, np.array((-w / 2, h / 2)) / n
    for r in range(-1, 6):
        for q in range(-1, 7):
            O = np.array(((q + (.5 if r % 2 else 0)) * w, M / 2 + (r - 2) * 1.5 * h))
            for c, u, v in (('w', -right, -left), ('o', -right, -up), ('b', -left, -up)):
                for i in range(n):
                    for j in range(n): B.tile(c, [O + u * i + v * j, O + u * (i + 1) + v * j, O + u * (i + 1) + v * (j + 1), O + u * i + v * (j + 1)])
    return B


def swirl():
    B = Board(M); c = M / 2; n, f = 14, 1.31; rad = [60.0]
    while rad[-1] * f < 312: rad.append(rad[-1] * f)
    rad.append(min(rad[-1] * f, 314))
    B.fill(B.mask(circle(c, c, 40)), ['r', 'y'], t); B.stroke(circle(c, c, 50), 'k', t, closed=True)
    for i, (a, b) in enumerate(zip(rad, rad[1:])):
        s = max(12, min(t, (b - a) / 2.6)); at = lambda r, u, k: (c + r * math.cos(2 * math.pi * (k + u + i * .5) / n), c + r * math.sin(2 * math.pi * (k + u + i * .5) / n))
        for k in range(n):
            arc = lambda r, u0, u1: [at(r, u, k) for u in np.linspace(u0, u1, 14)]
            side = lambda r0, r1, u0, u1: [at(r0 + (r1 - r0) * v, u0 + (u1 - u0) * v, k) for v in np.linspace(0, 1, 12)]
            B.fill(B.mask([np.array(arc(b, 0, 1) + side(b, a, 1, .5)[1:] + side(a, b, .5, 0)[1:-1])]), ['k'], s)
            B.fill(B.mask([np.array(arc(a, .5, 1.5) + side(a, b, 1.5, 1)[1:] + side(b, a, 1, .5)[1:-1])]), ['w'], s)
    B.stroke(circle(c, c, 314), 'r', t, closed=True)
    ground(B); return B


def rows():
    B = Board(M); g = M / 25
    for i in range(25):
        for j in range(25): B.tile('.', [(j * g, i * g), (j * g + g, i * g), (j * g + g, i * g + g), (j * g, i * g + g)])
    return B


def rings():
    B = Board(M); c = M / 2; g = M / 25; at = lambda r, a: (c + r * math.cos(a), c + r * math.sin(a))
    B.tile('.', [at(g / 2, 2 * math.pi * (k + .5) / 8) for k in range(8)])
    for k in range(1, 13):
        n = 4 * max(1, round(2 * math.pi * k / 4)); s = 2 * math.pi / n   # in fours, so that mirrors work
        for i in range(n): B.tile('.', [at(g * (k - .5), i * s), at(g * (k + .5), i * s), at(g * (k + .5), (i + .5) * s), at(g * (k + .5), (i + 1) * s), at(g * (k - .5), (i + 1) * s)])
    B.free &= (B.xx - c) ** 2 + (B.yy - c) ** 2 > c * c
    B.grid(B.free.copy(), '.', g); return B


# ---------- Borders (182 wide, around the picture) ----------
ARC = math.pi / 2 * BAND / 2; ROUND = 4 * (MID + ARC)


def frame(s, v):
    """A spot of the border: s along the middle of the band (clockwise from the top left), v from -91 (outside) to 91 (inside)."""
    s = s % ROUND; k = int(s // (MID + ARC)); a = s - k * (MID + ARC); h = BAND / 2
    if a <= MID: x, y = BAND + a, h + v
    else: w = -math.pi / 2 + (a - MID) / h; x, y = SIZE - BAND + math.cos(w) * (h - v), BAND + math.sin(w) * (h - v)
    for _ in range(k): x, y = SIZE - y, x
    return x, y


def bend(p): return np.array([frame(s, v) for s, v in p])


def band():
    B = Board(SIZE); B.free &= ~((B.xx > BAND) & (B.xx < SIZE - BAND) & (B.yy > BAND) & (B.yy < SIZE - BAND)); return B


def edge(B, color, q, inside=False):
    """One row along the outer or the inner edge."""
    o = BAND - q / 2 if inside else q / 2; c = np.array([(o, o), (SIZE - o, o), (SIZE - o, SIZE - o), (o, SIZE - o)])
    for k in range(4): v = np.sign(c[(k + 1) % 4] - c[k]) * q / 2; B.stroke([np.array([c[k] - v, c[(k + 1) % 4] - v])], color, q)


def rope():
    B = band(); q = BAND / 11; n = 32; hp = ROUND / n; piece = {}
    for k in range(n):
        s = np.linspace(k * hp, (k + 1) * hp, 60)
        for z, sign in (('A', 1), ('B', -1)): piece[z, k] = bend(np.c_[s, sign * 3 * q * np.cos(np.pi * s / hp)])
    for over in (True, False):
        for k in range(n):
            z = 'AB'[(k + (not over)) % 2]; c = 'krywk' if z == 'A' else 'kbawk'
            for i in (0, 4, 1, 3, 2): B.stroke([beside(piece[z, k], (i - 2) * q)], c[i], q)
    for k in range(n): B.fill(B.mask(circle(*frame(k * hp, 0), q * .6)), ['w'], q)
    B.fill(B.free.copy(), ['k'], q); return B


def waves():
    B = band(); q = BAND / 9; n = 28; P = ROUND / n; lo, hi = 91 - q, -91 + q * 1.6
    edge(B, 'w', q); edge(B, 'b', q, True)
    one = path('M0 1C.34 1 .50 .55 .52 .05C.54 -.55 .80 -1 1.14 -.92C1.44 -.84 1.50 -.38 1.24 -.22C1.12 -.15 1.00 -.22 .98 -.34C1.06 -.30 1.16 -.34 1.17 -.46C1.18 -.62 1.00 -.64 .92 -.50C.78 -.22 .92 .55 1.60 1Z', step=.02)[0]
    sea = np.zeros_like(B.free)
    for k in range(n): sea |= B.mask([bend([((u + k) * P, (v + 1) / 2 * (lo - hi) + hi) for u, v in one])])
    B.fill(sea, ['b', 'a'], q); B.fill(B.free.copy(), ['w'], q); return B


def ivy():
    B = band(); q = BAND / 10; n = 24; hp = ROUND / n; s = np.linspace(0, ROUND, 1200)
    edge(B, 'k', q); edge(B, 'k', q, True)
    B.stroke([bend(np.c_[s, 1.9 * q * np.cos(np.pi * s / hp)])[:-1]], 'n', q * .9, closed=True)
    for k in range(n):                                  # a leaf in every bend of the stem
        x, y = frame(k * hp, 1.7 * q * (1 if k % 2 else -1)); x2, y2 = frame(k * hp, 0)
        B.fill(B.mask(move(HEART, x, y, 2.15 * q, math.degrees(math.atan2(y - y2, x - x2)) - 90)), ['e'], q)
    B.fill(B.free.copy(), ['w'], q); return B


def cells(rows, corner):
    """Straight rows of 26: rows[r] repeats along the 25 tiles of every side, corner is 7 by 7."""
    B = band(); g, n = 26, SIZE // 26; pic = {}
    for r in range(7):
        for c in range(32):
            i, j = r, c
            for _ in range(4): pic[i, j] = corner[r][c] if c < 7 else rows[r][(c - 7) % len(rows[r])]; i, j = j, n - 1 - i
    for (i, j), c in sorted(pic.items()): B.tile(c, [(j * g, i * g), (j * g + g, i * g), (j * g + g, i * g + g), (j * g, i * g + g)])
    return B


def key(): return cells(['r', 'w', 'wkkkk', 'wkwwk', 'wkwkk', 'wkwww', 'k'], ['rrrrrrr', 'rwwwwww', 'rwkkkkk', 'rwkwwwk', 'rwkwrwk', 'rwkwwwk', 'rwkkkkk'])
def checks(): return cells(['r', 'w', 'wk', 'kw', 'wk', 'w', 'r'], ['rrrrrrr', 'rwwwwww', 'rwkwkwk', 'rwwkwkw', 'rwkwkwk', 'rwwkwww', 'rwkwkwr'])
def bands(): return cells(['r', 'r', 'w', 'y', 'w', 'k', 'k'], ['rrrrrrr', 'rrrrrrr', 'rrwwwww', 'rrwyyyy', 'rrwywww', 'rrwywkk', 'rrwywkk'])
def steps(): return cells(['k', 'w', 'wwrww', 'wrrrw', 'rrrrr', 'w', 'k'], ['kkkkkkk', 'kwwwwww', 'kwwrwww', 'kwrrrww', 'kwwrwww', 'kwwwwww', 'kwwwwwk'])
def blank(): return cells(['.'] * 7, ['.......'] * 7)


PICTURES = ['dolphin', 'dog', 'horse', 'rooster', 'elephant', 'peacock', 'ship', 'bread', 'cup', 'flower', 'star', 'knot', 'swirl', 'cubes', 'rows', 'rings']
BORDERS = ['rope', 'waves', 'key', 'ivy', 'checks', 'steps', 'bands', 'blank']


# The patterns the page tells about: the floor each one opens, and the part of it in its picture.
EDGE, WHOLE = (0, 0, 560, 560), (150, 150, 864, 864)
PATTERNS = [('rope', ('flower', 'rope'), EDGE), ('waves', ('dolphin', 'waves'), EDGE), ('key', ('horse', 'key'), EDGE), ('ivy', ('peacock', 'ivy'), EDGE),
            ('knot', ('knot', 'bands'), WHOLE), ('cubes', ('cubes', 'steps'), WHOLE), ('swirl', ('swirl', 'checks'), WHOLE), ('cup', ('cup', 'rope'), WHOLE)]


# ---------- Files ----------
STEP = .6    # tiles are written in steps of .6 units


def code(polys):
    """The tiles in one short text: how many corners, the first corner (two signs for x, two for y), then the way to every next corner (one sign each)."""
    sign = lambda v: chr(v + 35 + (v >= 57))            # 0 to 90, without the backslash
    out = []
    for _, p in polys:
        q = [(int(round(x / STEP)), int(round(y / STEP))) for x, y in p]
        q = [a for i, a in enumerate(q) if a != q[i - 1]]
        i = 1
        while i < len(q):                               # a side that is too long for one sign: a corner in its middle
            if max(abs(q[i][0] - q[i - 1][0]), abs(q[i][1] - q[i - 1][1])) > 45: q.insert(i, ((q[i][0] + q[i - 1][0]) // 2, (q[i][1] + q[i - 1][1]) // 2))
            else: i += 1
        s = str(len(q)) + ''.join(sign(v // 91) + sign(v % 91) for v in q[0])
        for a, b in zip(q, q[1:]):
            s += sign(b[0] - a[0] + 45) + sign(b[1] - a[1] + 45)
        out.append(s)
    return ''.join(out)


def decode(d):
    s, i, out = d['p'], 0, []
    num = lambda c: ord(c) - 35 - (ord(c) > 92)
    for c in d['c']:
        n = int(s[i]); x, y = num(s[i + 1]) * 91 + num(s[i + 2]), num(s[i + 3]) * 91 + num(s[i + 4]); i += 5; p = [(x * STEP, y * STEP)]
        for _ in range(n - 1): x += num(s[i]) - 45; y += num(s[i + 1]) - 45; i += 2; p.append((x * STEP, y * STEP))
        out.append((c, p))
    return out


# Every color is three stones that could come out of the same quarry (the page uses the same ones, public/js/mosaic.js).
COLORS = {'w': ('#f3eee1', '#e9e1cd', '#f8f5ec'), 'c': ('#dcc797', '#cfb780', '#e6d5ac'), 'y': ('#dba63f', '#c99334', '#e6b757'), 'o': ('#c9743a', '#b8652f', '#d6874d'),
          'r': ('#a93c2c', '#963124', '#b94c38'), 'p': ('#7a3b45', '#6b323c', '#8a4852'), 'n': ('#80593a', '#6f4b2f', '#8f6847'), 'g': ('#a29d94', '#918c83', '#b1aca3'),
          'b': ('#31496a', '#283d5a', '#3d577b'), 'k': ('#2c2b2e', '#242327', '#39373b'), 'e': ('#55835a', '#48744d', '#64926a'), 'a': ('#5b9ab4', '#4c8aa5', '#6daac2')}
MORTAR = '#b9ad97'


def draw(polys, box, px, seed=3):
    """A picture of laid tiles: box is the part of the floor it shows."""
    up = 3 if px < 1500 else 2; k = px * up / (box[2] - box[0]); im = Image.new('RGB', (px * up, px * up), MORTAR); dr = ImageDraw.Draw(im); rnd = np.random.default_rng(seed)
    rgb = lambda z: np.array([int(z[i:i + 2], 16) for i in (1, 3, 5)], float)
    for c, p in polys:
        q = [((x - box[0]) * k, (y - box[1]) * k) for x, y in p]
        if c == '.':                                    # an empty bed: only the mark of the tile
            dr.polygon(q, fill='#cdc3af', outline='#8f8268'); continue
        one, two = rgb(COLORS[c][0]), rgb(COLORS[c][1 + int(rnd.random() * 2)])
        col = np.clip((one + (two - one) * rnd.random()) * (1 + rnd.normal(0, .018)), 0, 255); dr.polygon(q, fill=tuple(int(z) for z in col))
        mx, my = sum(z[0] for z in q) / len(q), sum(z[1] for z in q) / len(q)
        for i in range(len(q)):
            a, b = q[i - 1], q[i]; nx, ny = b[1] - a[1], a[0] - b[0]; L = math.hypot(nx, ny) or 1
            if (a[0] - mx) * nx + (a[1] - my) * ny < 0: nx, ny = -nx, -ny
            lit = (-nx - ny) / L / 1.414; e = np.clip(col + lit * (46 if lit > 0 else 52), 0, 255)
            dr.line([a, b], fill=tuple(int(z) for z in e), width=max(1, int(k * .9)))
    return im.resize((px, px), Image.LANCZOS)


def load(name):
    with open(os.path.join(ROOT, 'public', 'data', 'mosaic', name + '.json'), encoding='utf-8') as f: return decode(json.load(f))


def floor(picture, border): return [(c, [(x + BAND, y + BAND) for x, y in p]) for c, p in load(picture)] + load(border)


def lay(name):
    B = globals()[name](); P = B.polygons(.95 if name in ('rope', 'swirl') else 1.05)
    P.sort(key=lambda z: (round(sum(q[1] for q in z[1]) / len(z[1]) / 6), sum(q[0] for q in z[1]) / len(z[1])))    # from top to bottom
    os.makedirs(os.path.join(ROOT, 'public', 'data', 'mosaic'), exist_ok=True)
    with open(os.path.join(ROOT, 'public', 'data', 'mosaic', name + '.json'), 'w', encoding='utf-8', newline='\n') as f: json.dump({'c': ''.join(c for c, _ in P), 'p': code(P)}, f, separators=(',', ':'))
    small(name); return name, len(P)


def small(name):
    os.makedirs(os.path.join(ROOT, 'public', 'assets', 'mosaic'), exist_ok=True)
    draw(load(name), (0, 0, MID, MID) if name in PICTURES else (0, 0, 560, 560), 160).save(os.path.join(ROOT, 'public', 'assets', 'mosaic', name + '-160.webp'), quality=74, method=6)


if __name__ == '__main__':
    names = [a for a in sys.argv[1:] if not a.startswith('-')]; everything = not names
    if '--pictures' in sys.argv: [small(n) for n in names or PICTURES + BORDERS]
    else:
        with ProcessPoolExecutor(4) as pool:
            for n, k in pool.map(lay, names or PICTURES + BORDERS): print(n, k, 'tiles', flush=True)
    if everything:
        at = lambda name: os.path.join(ROOT, 'public', 'assets', 'mosaic', name + '.webp')
        draw(floor('dolphin', 'rope'), (0, 0, SIZE, SIZE), 600).save(at('floor-600'), quality=72, method=6)
        for name, two, box in PATTERNS: draw(floor(*two), box, 320).save(at('pattern-' + name), quality=74, method=6)
