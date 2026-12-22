# Draws the pictures of the guide "20 biomimicry examples for students" (build/teach.php, $NATURE) as small SVG files:
#   public/assets/nature/<name>.svg     the plant or animal, an arrow, and what people made
#   public/assets/nature/<name>-a.svg   only the plant or animal
#   public/assets/nature/<name>-b.svg   only what people made
# Every drawing is made here, by hand, so they are ours. Each half is 150 x 110.
# Run: python tools/nature-art.py      (then build the site again)
import os
from math import atan2, cos, pi, radians, sin, sqrt

OUT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'public', 'assets', 'nature')
INK = '#26344a'


def n(v):
    return ('%.1f' % v).rstrip('0').rstrip('.') if isinstance(v, float) else str(v)


def look(f, s, w, x=''):
    a = ' fill="%s"' % f
    if s:
        a += ' stroke="%s" stroke-width="%s"' % (s, n(w))
    return a + ((' ' + x) if x else '')


def P(d, f='none', s=INK, w=2.4, x=''):
    return '<path d="%s"%s/>' % (d, look(f, s, w, x))


def C(cx, cy, r, f, s=INK, w=2.4, x=''):
    return '<circle cx="%s" cy="%s" r="%s"%s/>' % (n(cx), n(cy), n(r), look(f, s, w, x))


def E(cx, cy, rx, ry, f, s=INK, w=2.4, x=''):
    return '<ellipse cx="%s" cy="%s" rx="%s" ry="%s"%s/>' % (n(cx), n(cy), n(rx), n(ry), look(f, s, w, x))


def R(x0, y0, w0, h0, f, r=0, s=INK, w=2.4, x=''):
    return '<rect x="%s" y="%s" width="%s" height="%s"%s%s/>' % (n(x0), n(y0), n(w0), n(h0), ' rx="%s"' % n(r) if r else '', look(f, s, w, x))


def L(x1, y1, x2, y2, s=INK, w=2.4, x=''):
    return '<path d="M%s %sL%s %s"%s/>' % (n(x1), n(y1), n(x2), n(y2), look('none', s, w, x))


def G(t, *parts):
    return '<g transform="%s">%s</g>' % (t, ''.join(parts))


def fill(d, *v):
    return d % tuple(n(float(q)) for q in v)


def drop(x, y, r, f='#d6ebfa'):   # a round drop of water with a shine
    shine = fill('M%s %sa%s %s 0 0 1 %s %s', x - r * .5, y - r * .05, r * .55, r * .55, r * .45, -r * .5)
    return C(x, y, r, f, '#3f7fb8', 1.8) + P(shine, s='#fff', w=1.8)


def tear(x, y, r, f='#7fb9e6'):   # a falling drop
    d = fill('M%s %sQ%s %s %s %sA%s %s 0 1 1 %s %sQ%s %s %s %sZ', x, y - r * 1.8, x + r * .35, y - r, x + r * .9, y - r * .3, r, r,
             x - r * .9, y - r * .3, x - r * .35, y - r, x, y - r * 1.8)
    return P(d, f, '#3f7fb8', 1.8)


def arrow(x1, y1, x2, y2, c, w=2.6, h=5.5):
    a = atan2(y2 - y1, x2 - x1)
    ax, ay = x2 - h * cos(a + .55), y2 - h * sin(a + .55)
    bx, by = x2 - h * cos(a - .55), y2 - h * sin(a - .55)
    return P(fill('M%s %sL%s %sM%s %sL%s %sL%s %s', x1, y1, x2, y2, ax, ay, x2, y2, bx, by), s=c, w=w)


def wave(x, y, k, step=16, h=4, c='#5b9bd1', w=2.6):
    d = fill('M%s %sq%s %s %s 0t%s 0', x, y, step / 4., -h, step / 2., step / 2.) + fill('t%s 0t%s 0', step / 2., step / 2.) * (k - 1)
    return P(d, s=c, w=w)


def spark(x, y, r, c='#f2b33d'):
    return P(fill('M%s %sQ%s %s %s %sQ%s %s %s %sQ%s %s %s %sQ%s %s %s %sZ', x, y - r, x, y, x + r, y, x, y, x, y + r, x, y, x - r, y, x, y, x, y - r), c, None)


def spiral(cx, cy, a, b, c, step=137.508):   # points packed like the seeds of a sunflower
    for k in range(a, b):
        r, t = c * sqrt(k), radians(k * step)
        yield cx + r * cos(t), cy + r * sin(t), t


def mirror(*parts):   # the same drawing on the other side
    return G('translate(150 0) scale(-1 1)', *parts)


# 1. Burdock burr, and a strip of hook-and-loop tape
def burr():
    o = P('M75 76C74 92 70 99 62 109', s='#5d7a3a', w=4.5) + P('M69 98C84 88 98 92 106 101C92 108 78 108 69 98Z', '#7aa758')
    for x, y in ((64, 6), (69, 3), (75, 1), (81, 3), (86, 6), (72, 5), (78, 5)):   # the purple flower on top
        o += L(75 + (x - 75) * .5, 28, x, y, '#a356b0', 3.4)
    for r0, r1, m, off, c, w in ((17, 37, 26, 0, '#6d7a34', 2.2), (10, 28, 18, .17, '#8b9a45', 2)):   # stiff bristles, each with a hook at its tip
        for k in range(m):
            a = 2 * pi * k / m + off
            ux, uy, tx, ty = cos(a), sin(a), -sin(a), cos(a)
            x1, y1 = 75 + r1 * ux, 51 + r1 * uy
            if y1 < 17:
                continue
            o += P(fill('M%s %sL%s %sq%s %s %s %s', 75 + r0 * ux, 51 + r0 * uy, x1, y1, 2.4 * ux + 1.4 * tx, 2.4 * uy + 1.4 * ty, -1.6 * ux + 3.4 * tx, -1.6 * uy + 3.4 * ty), s=c, w=w)
    o += C(75, 51, 19, '#9aa84e', '#5b6a2a')
    for x, y, t in spiral(75, 51, 1, 24, 3.4):
        o += P(fill('M%s %sl%s %s', x, y, 3 * cos(t), 3 * sin(t)), s='#5b6a2a', w=1.6)
    return o


def velcro():
    o = R(12, 82, 126, 15, '#3f6fb5', 4)
    for x in range(22, 130, 12):
        o += P('M%d 82V71Q%d 63 %d 63.500Q%d 65 %d 70' % (x, x, x + 5, x + 10, x + 8), w=2.5)

    def top(x):
        return 47 - 30 * ((x - 12) / 126.0) ** 2.2
    for x in range(20, 128, 11):
        o += P(fill('M%s %sc-6 9 7 13 5 0', x, top(x) + 11), s='#5277ad', w=2)
    pts = [(x, top(x)) for x in range(12, 139, 9)]
    d = 'M' + 'L'.join(fill('%s %s', x, y) for x, y in pts) + 'L' + 'L'.join(fill('%s %s', x + 2, y + 13) for x, y in reversed(pts)) + 'Z'
    return o + P(d, '#7da7dd')


# 2. Lotus leaf, and a painted wall the rain washes clean
def lotus():
    o = P('M75 88C76 98 74 104 72 110', s='#4c8a4f', w=5) + P('M75 60L122 42C136 52 136 72 118 82C96 95 54 95 32 82C10 69 14 46 42 38C66 31 98 32 112 38Z', '#5aa861')
    for a in (165, 200, 235, 270, 300, 28, 60, 92, 125):
        o += L(75, 60, 75 + 47 * cos(radians(a)), 60 + 24 * sin(radians(a)), '#8fcf90', 2)
    o += drop(50, 50, 11) + drop(92, 40, 14) + drop(98, 70, 8)
    for x, y in ((87, 47), (92, 49), (97, 46)):
        o += C(x, y, 1.7, '#7a5a3a', None)
    return o


def paint():
    o = R(4, 2, 142, 98, '#efe3c8', 4) + P('M6 4H90Q97 14 92 26Q99 38 93 50Q99 62 93 74Q98 86 92 98H6Z', '#5fa9d6', None)
    for y in range(18, 98, 16):
        o += L(5, y, 145, y, INK, 1.2, 'opacity=".3"')
    for x, y, r in ((24, 40, 9), (52, 66, 10), (76, 30, 7), (28, 84, 7)):   # rain running down, with the dirt in it
        o += L(x, max(8, y - r - 22), x, y - r - 4, '#d3edfa', 5) + drop(x, y, r) + C(x - 2, y + r * .35, 1.6, '#7a5a3a', None) + C(x + 3, y + r * .2, 1.6, '#7a5a3a', None)
    o += R(104, 20, 15, 44, '#d9502f', 5) + P('M119 42H132V66', w=4) + R(126, 66, 12, 28, '#8a5a34', 4)
    return o + spark(60, 20, 8) + spark(74, 86, 7) + L(0, 104, 150, 104, '#6fa36a', 4)


# 3. Kingfisher, and the nose of a bullet train
def kingfisher():
    b = P('M36 57L10 48L14 66L38 68Z', '#2f79b8') + P('M34 60C38 42 60 34 78 40C92 34 108 40 108 52C108 62 98 68 88 70C72 82 42 80 34 60Z', '#e98a3c')
    b += P('M34 60C38 42 60 34 78 40C92 34 108 40 108 50C98 48 92 54 84 56C68 60 50 56 34 60Z', '#3b93d1') + P('M42 58C54 42 74 46 80 58C68 68 52 68 42 58Z', '#236ba6')
    b += P('M107 45L146 53L107 58Z', '#3b4150') + C(97, 48, 3.4, INK, '#fff', 1.6) + P('M84 60C88 56 92 57 94 61', s='#fff', w=3.4)
    return G('rotate(26 75 55)', b) + P('M112 106q6-8 4-14M126 107q8-5 12-12M100 107q-2-6-8-9', s='#5b9bd1', w=2.6)


def bullet():
    o = L(4, 96, 146, 96, '#8a95a3', 4) + P('M4 88V42Q4 34 14 34H62C96 36 126 60 146 82Q147 88 140 88Z', '#fff')
    o += P('M4 66H112C124 73 134 78 143 81Q147 88 140 88H4Z', '#cfd8e2') + P('M4 62H105L116 69H4Z', '#2f66b0', None) + P('M70 40C84 42 96 49 104 57H78Q72 50 70 40Z', '#34445f')
    for x in (12, 28, 44):
        o += R(x, 43, 10, 11, '#9cc7ea', 2.5, w=2)
    return o + P('M112 38q14 2 24 12M118 27q16 4 26 14', s='#9db4cc', w=2.4)


# 4. Owl, and the arm that takes power to a train
def owl():
    o = P('M43 44C30 60 32 84 46 96L56 60Z', '#7f5a38') + mirror(P('M43 44C30 60 32 84 46 96L56 60Z', '#7f5a38'))
    o += E(75, 66, 32, 38, '#b1835a') + E(75, 76, 20, 25, '#ead3b0', w=2)
    for x, y in ((66, 68), (75, 68), (84, 68), (70, 77), (80, 77), (75, 86)):
        o += P('M%d %dl3 4l3-4' % (x - 3, y), s='#9a6a3c', w=2)
    o += P('M46 42L44 18L62 30C70 27 80 27 88 30L106 18L104 42Z', '#b1835a')
    for x in (62, 88):
        o += C(x, 44, 14, '#f3e4c9') + C(x, 44, 7.5, '#f2b33d') + C(x, 44, 3.6, INK, None)
    o += P('M71 52L79 52L75 60Z', '#e8833a', w=2) + P('M64 103v5M70 104v4M80 104v4M86 103v5', s='#e8833a', w=3)
    comb = ''.join(L(37, y, 28 + (y - 50) * .05, y + 3, '#7f5a38', 2.4) for y in range(50, 90, 7))
    return o + comb + mirror(comb)


def pantograph():
    o = L(0, 12, 150, 12, '#6b7685', 3) + P('M30 12v-12M118 12v-12', s='#6b7685', w=2) + P('M0 88H150V110H0Z', '#fff') + R(-2, 98, 154, 6, '#2f66b0', 0, None)
    o += R(58, 80, 40, 8, '#8a95a3', 2) + P('M92 80L52 50L76 19', s='#8a95a3', w=7) + P('M92 80L52 50L76 19', s='#dfe5ec', w=2.6) + C(52, 50, 5, '#fff')
    o += R(48, 13, 56, 7, '#e8833a', 3)
    for x in range(52, 102, 6):
        o += L(x, 20, x, 26, INK, 2.2)
    return o + P('M112 34q8 4 16 0M116 44q8 4 16 0M18 34q8 4 16 0', s='#9db4cc', w=2.4)


# 5. Termite mound, and the Eastgate Centre
def termites():
    o = P('M22 106C28 82 42 76 45 56C47 38 58 34 62 16C65 7 76 8 78 20C82 36 95 40 98 58C102 78 120 84 126 106Z', '#cb9157')
    o += P('M70 100V22M70 78C58 74 56 66 57 58M70 66C82 62 84 54 83 48M70 90C88 88 98 84 100 76M70 92C52 90 44 88 42 82', s='#7f4f27', w=6) + E(70, 93, 24, 9, '#7f4f27', None)
    for x in (56, 64, 72, 80):
        o += E(x, 93, 3, 1.9, '#f3e4c9', None)
    return o + arrow(70, 18, 70, 1, '#d9502f', 3.2, 7) + arrow(6, 96, 27, 96, '#3f86c9', 3, 6.5) + arrow(144, 96, 122, 96, '#3f86c9', 3, 6.5) + L(0, 107, 150, 107, '#8f6a3f', 3)


def eastgate():
    o = R(20, 38, 110, 68, '#eadfc9', 2) + R(65, 38, 20, 68, '#bcd7ea', 0, w=2)
    for y in range(45, 98, 12):
        for x in (26, 38, 50, 90, 102, 114):
            o += R(x, y, 9, 7, '#5f86ad', 1, None)
    for x in range(26, 125, 14):
        o += R(x, 24, 8, 14, '#b9623f', 1, w=2)
    for x in (30, 58, 86, 114):
        o += arrow(x, 19, x, 5, '#d9502f', 2.8, 6)
    return o + arrow(2, 98, 18, 98, '#3f86c9', 3, 6) + arrow(148, 98, 132, 98, '#3f86c9', 3, 6) + L(0, 107, 150, 107, '#8a95a3', 3)


# 6. Humpback whale, and a bumpy-edged wind turbine
def whale():
    o = P('M118 50C124 40 122 28 112 22C124 20 134 24 137 32C140 22 146 18 150 18C150 34 142 46 130 56Z', '#4d6884')
    o += P('M6 56C14 32 54 24 88 36C104 42 114 46 128 48C124 62 104 74 74 78C36 84 8 76 6 56Z', '#4d6884') + P('M7 60C24 66 46 66 62 62C60 72 52 78 44 80C22 80 9 72 7 60Z', '#dfe7ee', w=2)
    for k in range(4):
        o += P('M%d %dC%d %d %d %d %d %d' % (14 + k * 4, 66 + k * 3, 24 + k * 5, 69 + k * 3, 36 + k * 4, 69 + k * 3, 48 + k * 2, 67 + k * 3), s='#9fb0c0', w=1.6)
    o += P('M50 64C44 72 46 76 50 79Q45 83 52 86Q48 91 56 93Q54 98 62 99Q63 104 72 104C78 98 72 80 66 66Z', '#6f8ba8') + C(30, 54, 2.6, INK, None)
    return o + P('M50 24c-2-8-10-10-14-6M50 24c2-8 10-10 14-6M50 24V12', s='#5b9bd1', w=2.6)


def turbine():
    blade = 'M-3 -5Q-10 -9 -6 -14Q-11 -19 -6.500 -23Q-11 -28 -6 -32Q-9 -37 -4 -41Q-4 -46 0 -50C6 -36 6 -18 3 -5Z'
    o = P('M71 48H79L84 108H66Z', '#e3e8ee') + ''.join(G('translate(75 46) rotate(%d)' % a, P(blade, '#fff', w=2.2)) for a in (12, 132, 252)) + C(75, 46, 6.5, '#8a95a3')
    return o + P('M12 40q10-6 20 0t20 0M8 54q8-5 16 0t16 0', s='#9db4cc', w=2.6) + L(30, 108, 120, 108, '#6fa36a', 4)


# 7. Shark, and a close look at a surface germs can't settle on
def shark():
    o = P('M56 40L74 14L84 42Z', '#7f8fa1') + P('M4 58C26 36 72 32 106 48L134 28C130 44 131 58 142 80L106 64C78 80 34 80 4 58Z', '#8fa0b2') + P('M8 61C36 70 72 70 104 63C78 80 34 80 8 61Z', '#f1f4f7', w=2)
    o += P('M58 66L46 94L80 70Z', '#7f8fa1') + C(24, 53, 2.6, INK, None) + P('M16 64Q24 66 32 63', w=2) + P('M42 48q-3 6 0 12M48 47q-3 6 0 13M54 46q-3 6 0 14', w=1.8)
    for x, y in ((66, 48), (74, 52), (82, 50), (90, 54), (70, 58), (80, 60), (98, 57), (64, 54)):
        o += P('M%d %dl3 2.400l-3 2.400' % (x, y), s='#5f7186', w=1.5)
    return o


def sharkskin():
    o = L(98, 76, 126, 102, '#8a5a34', 9) + C(68, 48, 40, '#eaf3fc', w=4)
    for cx, cy in ((68, 48), (43, 30), (93, 30), (43, 66), (93, 66), (68, 12), (68, 84)):
        for k in range(-3, 4):
            h, x = 15 - 3.6 * abs(k), cx + k * 6.2
            if (x - 68) ** 2 < 36 ** 2:
                edge = sqrt(37 ** 2 - (x - 68) ** 2)
                y0, y1 = max(cy - h, 48 - edge), min(cy + h, 48 + edge)
                if y1 - y0 > 3:
                    o += L(x, y0, x, y1, '#3f7fb8', 3.6)
    for x, y in ((124, 22), (134, 46), (118, 60)):
        o += P('M%d %dl4-3M%d %dl4 3M%d %dl-1-5' % (x + 5, y - 3, x + 5, y + 3, x - 1, y - 6), s='#4c7f3a', w=2) + C(x, y, 6, '#8cc06a', '#4c7f3a', 2) + C(x - 1.5, y - 1, 1.3, '#2f5526', None)
    return o


# 8. Gecko, and a gripper that lifts glass
def gecko():
    o = P('M75 74C76 92 88 104 106 100C94 98 84 88 84 72Z', '#6fae4c')
    for x1, y1, x2, y2 in ((66, 38, 42, 28), (84, 38, 108, 28), (67, 68, 44, 82), (84, 68, 108, 78)):
        o += L(x1, y1, x2, y2, INK, 10.5) + L(x1, y1, x2, y2, '#6fae4c', 6)
        s = 1 if x2 > 75 else -1
        for a in (-70, -35, 0, 35, 70):
            tx, ty = x2 + s * 9 * cos(radians(a)), y2 + 9 * sin(radians(a))
            o += L(x2, y2, tx, ty, INK, 5) + C(tx, ty, 3.4, '#cfe8b6', w=1.8)
        o += L((x1 + x2) / 2., (y1 + y2) / 2., x2, y2, '#6fae4c', 5)
    o += E(75, 54, 13, 27, '#6fae4c') + P('M75 6C87 6 90 18 86 27C82 33 68 33 64 27C60 18 63 6 75 6Z', '#6fae4c') + C(67, 17, 3.4, '#f2b33d', w=1.8) + C(83, 17, 3.4, '#f2b33d', w=1.8)
    for x, y in ((75, 40), (70, 50), (80, 54), (73, 63), (79, 70)):
        o += C(x, y, 2.4, '#e8833a', None)
    return o


def gripper():
    o = R(60, -4, 30, 16, '#8a95a3', 3) + R(68, 12, 14, 18, '#c9d0d8', 2) + R(40, 30, 70, 11, '#e8833a', 3)
    for x in range(45, 108, 5):
        o += L(x, 41, x + 1, 47, '#7a4a24', 1.8)
    o += R(24, 48, 102, 44, '#cfe8f8', 2) + P('M36 84L62 54M50 86L72 60M104 86L118 70', s='#fff', w=4)
    return o + arrow(10, 88, 10, 56, '#2f7a46', 3.2, 7) + arrow(140, 88, 140, 56, '#2f7a46', 3.2, 7)


# 9. Mussel, and glue that works under water
def mussel():
    o = P('M0 98C18 84 34 94 54 90C82 84 108 98 150 86V112H0Z', '#9aa1ab')
    for ex, ey in ((28, 92), (42, 92), (56, 90), (70, 89), (84, 90)):   # the threads that hold on
        o += P(fill('M52 66Q%s %s %s %s', (52 + ex) / 2 + 3, 82, ex, ey), s='#b9853a', w=2.4) + E(ex, ey, 4.5, 2.2, '#b9853a', None)
    o += P('M44 70C44 46 66 20 104 16C128 14 138 34 126 52C112 72 74 84 52 78Q44 76 44 70Z', '#6f8fc4')   # the far shell
    o += P('M44 70C40 44 58 14 96 8C120 5 134 22 124 42C112 64 74 80 52 78Q44 77 44 70Z', '#2f4c80')
    o += P('M50 70C50 48 66 24 98 17M56 72C60 54 76 36 108 24M64 73C74 60 90 50 116 36', s='#7fa3d8', w=2) + P('M46 66C46 58 48 50 52 43', s='#c9d9f2', w=2.6)
    return o + wave(2, 12, 2, 16, 5) + wave(2, 40, 2, 16, 5) + wave(128, 70, 2, 16, 5)


def glue():
    o = R(48, 42, 54, 58, '#f6c04d', 9) + P('M60 42L70 20H80L90 42Z', '#d9502f') + R(70, 10, 10, 10, '#d9502f', 2) + R(56, 56, 38, 30, '#fff', 4, w=2) + tear(75, 75, 7.5)
    for x, y, r in ((24, 72, 5), (34, 50, 3.5), (120, 60, 4.5), (130, 86, 6), (112, 34, 3)):
        o += C(x, y, r, '#eaf5fd', '#3f7fb8', 1.8)
    return o + wave(2, 10, 3, 18, 5) + wave(92, 10, 3, 18, 5) + wave(4, 98, 2, 18, 4) + wave(108, 100, 2, 18, 4)


# 10. Namib desert beetle, and a fog net
def beetle():
    o = P('M0 96C30 76 70 104 110 88C126 82 140 84 150 88V110H0Z', '#efd59c') + P('M6 18q12-7 24 0t24 0t24 0M84 10q12-7 24 0t24 0M96 26q10-6 20 0t20 0', s='#b9c6d3', w=3)
    for x1, y1, x2, y2, x3, y3 in ((60, 66, 52, 78, 44, 88), (72, 62, 70, 80, 62, 92), (90, 56, 96, 76, 90, 90), (54, 70, 40, 72, 34, 86), (98, 52, 114, 66, 112, 84)):
        o += P('M%d %dL%d %dL%d %d' % (x1, y1, x2, y2, x3, y3), w=3.2)
    o += G('rotate(-24 78 54)', E(46, 58, 11, 9, '#4a5060'), E(80, 54, 31, 18, '#3f4553'), P('M51 52C70 48 96 48 110 55', s='#6d7686', w=2), P('M38 54q-8-3-10-8M38 60q-8 1-12-2', w=2))
    for x, y, r in ((70, 40, 6), (86, 32, 7), (100, 26, 5), (60, 50, 4.5), (50, 60, 3.6)):
        o += drop(x, y, r)
    return o


def fognet():
    o = L(24, 6, 24, 106, '#8a5a34', 6) + L(126, 6, 126, 106, '#8a5a34', 6) + R(26, 14, 98, 54, '#eaf3fb', 0, w=2)
    for x in range(34, 124, 9):
        o += L(x, 14, x, 68, '#7f97b0', 1.4)
    for y in range(22, 68, 8):
        o += L(26, y, 124, y, '#7f97b0', 1.4)
    for x, y, r in ((44, 30, 4), (62, 46, 5), (80, 26, 4), (98, 50, 5), (112, 34, 4), (52, 58, 4)):
        o += drop(x, y, r)
    o += P('M22 70H128L124 80H26Z', '#8a95a3') + P('M100 88H122L118 106H104Z', '#3f86c9') + tear(111, 87, 3.6)
    return o + L(0, 107, 150, 107, '#b9a06a', 3)


# 11. A bird turning, and the Wright brothers' airplane
def bird():
    wing = P('M70 52C58 30 34 22 6 30L12 36L4 40L13 43L7 49L17 50C34 48 50 56 64 70Z', '#fff') + P('M6 30L12 36L4 40L13 43L7 49L17 50L30 47L26 27Z', '#6b7685')
    o = P('M66 82L58 104L75 98L92 104L84 82Z', '#e9eef3') + wing + mirror(wing)
    o += E(75, 64, 11, 24, '#fff') + C(75, 36, 8.5, '#fff') + P('M72 29L75 19L78 29Z', '#e8833a', w=2)
    return o + P('M20 66C12 70 10 78 16 84', s='#2f7a46', w=3) + arrow(12, 79, 17, 86, '#2f7a46', 3, 6) + P('M130 12C138 12 142 16 142 20', s='#2f7a46', w=3) + arrow(136, 13, 126, 11, '#2f7a46', 3, 6)


def flyer():
    o = ''
    for x in (18, 40, 60, 90, 110, 132):
        o += L(x, 30 + (x - 75) * -.03, x, 74 + (x - 75) * .03, '#8a5a34', 2.4)
    for a, b in ((18, 40), (40, 60), (90, 110), (110, 132)):
        o += L(a, 32, b, 72, '#9db0c4', 1.2) + L(b, 32, a, 72, '#9db0c4', 1.2)
    o += P('M6 34C40 24 110 22 144 24L144 32C110 30 40 32 6 42Z', '#f3e6c8') + P('M6 80C40 74 110 72 144 70L144 78C110 80 40 82 6 88Z', '#f3e6c8')
    for x in (50, 100):
        o += E(x, 53, 3.4, 20, '#c99a63', w=2) + C(x, 53, 3, INK, None)
    o += E(75, 68, 15, 5, '#5f7fae', w=2) + C(62, 65, 4, '#f0c7a3', w=1.8) + P('M56 86L50 100H100L94 84', s='#8a5a34', w=2.6)
    return o + P('M12 26C12 18 18 14 24 14', s='#2f7a46', w=3) + arrow(12, 20, 12, 28, '#2f7a46', 3, 6) + P('M138 90C138 98 132 102 126 102', s='#2f7a46', w=3) + arrow(138, 96, 138, 86, '#2f7a46', 3, 6)


# 12. A cat in the dark, and road studs
def cat():
    o = P('M42 48L38 12L62 30C70 27 80 27 88 30L112 12L108 48C112 74 96 96 75 96C54 96 38 74 42 48Z', '#596079', '#161d2e') + P('M44 20L47 38L58 32ZM106 20L103 38L92 32Z', '#8a7f95', None)
    for x in (59, 91):
        o += C(x, 55, 17, '#f7e36b', None, x='opacity=".28"') + E(x, 55, 11.5, 9.5, '#f9ec7e', '#161d2e', 2) + E(x, 55, 2.6, 8, '#1b2233', None) + C(x - 4, 51, 2, '#fff', None)
    o += P('M71 70H79L75 75Z', '#e59a9a', '#161d2e', 1.8) + P('M75 75V79M75 79Q70 84 65 80M75 79Q80 84 85 80', s='#161d2e', w=2)
    o += P('M50 72L22 66M50 77L22 80M100 72L128 66M100 77L128 80', s='#c4cad8', w=1.8)
    return o + ''.join(C(x, y, 1.2, '#fff', None) for x, y in ((16, 14), (134, 22), (24, 36), (126, 44), (75, 10), (140, 92), (10, 96)))


def studs():
    o = P('M0 34H150V110H0Z', '#33503f', None) + P('M66 34H84L146 110H4Z', '#555d6e', None) + P('M66 34L4 110M84 34L146 110', s='#f1f4f8', w=2.4)
    for y, w in ((40, 1.6), (48, 2.2), (59, 3.1), (74, 4.3), (94, 6)):
        o += E(75, y, w * 3.4, w * 1.9, '#f7e36b', None, x='opacity=".3"') + R(75 - w * 1.9, y - w * .55, w * 3.8, w * 1.5, '#e8ebf0', w * .5, None)
        o += C(75 - w * .85, y, w * .62, '#fdf08a', None) + C(75 + w * .85, y, w * .62, '#fdf08a', None)
    return o + C(122, 14, 8, '#f3f0d8', None) + ''.join(C(x, y, 1.2, '#fff', None) for x, y in ((16, 12), (40, 20), (94, 9), (62, 6), (138, 26)))


# 13. Honeycomb, and a honeycomb panel
def hexa(cx, cy, r):
    return 'M' + 'L'.join(fill('%s %s', cx + r * cos(radians(60 * k + 30)), cy + r * sin(radians(60 * k + 30))) for k in range(6)) + 'Z'


def comb():
    o = ''
    for row in range(4):
        for col in range(6):
            x, y = 14 + col * 24.2 + (row % 2) * 12.1, 18 + row * 21
            if x < 140:
                o += P(hexa(x, y, 13.4), '#f6c04d' if (row * 3 + col * 2) % 5 else '#e39a2b', '#a8671c', 2.4)
    b = E(-7, -13, 12, 7, '#eaf5fd', w=1.8, x='transform="rotate(20 -7 -13)"') + E(6, -14, 12, 7, '#eaf5fd', w=1.8, x='transform="rotate(-20 6 -14)"')
    b += E(0, 0, 18, 11.5, '#f8d24c') + P('M-6 -10V10M2 -11V11M9 -9V9', s=INK, w=4) + C(-20, 0, 7, INK) + P('M-24 -6l-5-7M-19 -7l-1-8', w=2)
    return o + G('translate(100 74)', b)


def panel():
    o = P('M8 40H142V82H8Z', '#dfe5ec', None)
    for col in range(9):
        o += P(hexa(17 + col * 14.5, 48, 8.4), '#eef2f6', '#7d8896', 2) + P(hexa(17 + col * 14.5, 73.2, 8.4), '#eef2f6', '#7d8896', 2)
        if col < 8:
            o += P(hexa(24.2 + col * 14.5, 60.6, 8.4), '#eef2f6', '#7d8896', 2)
    o += R(6, 30, 138, 11, '#5f86ad', 2) + R(6, 81, 138, 11, '#5f86ad', 2)
    plane = P('M-26 2C-18 -3 6 -4 22 -3C28 -2 28 3 22 4L-22 5Z', '#fff', w=2) + P('M-4 0L-14 12H-8L8 1Z', '#c9d0d8', w=2) + P('M-22 1L-28 -8H-23L-14 -1Z', '#c9d0d8', w=2)
    return o + G('translate(75 13)', plane)


# 14. Moth, with a close look at its eye, and a panel with no glare
def moth():
    half = P('M68 58C44 58 30 70 34 88C50 94 66 82 72 66Z', '#d9b98d') + P('M72 46C54 22 30 14 10 22C8 40 22 58 66 60Z', '#b58d60') + P('M20 28C34 30 50 38 60 50', s='#8a6840', w=2) + C(40, 38, 6, '#7a5a3a') + C(40, 38, 2.4, '#f2e3c4', None)
    o = half + mirror(half) + E(75, 60, 8, 24, '#8a6840') + C(75, 34, 8.5, '#8a6840') + C(69, 31, 3.8, INK, None) + C(81, 31, 3.8, INK, None)
    o += P('M71 26C66 16 60 10 52 8M79 26C84 16 90 10 98 8', w=2.2) + P('M66 18l-6 1M62 13l-6 2M58 10l-4 3M84 18l6 1M88 13l6 2M92 10l4 3', w=1.6)
    o += L(82, 32, 104, 70, INK, 1.8) + C(118, 86, 21, '#fff')
    for x, y in ((106, 80), (114, 80), (122, 80), (130, 80), (103, 89), (110, 89), (118, 89), (126, 89), (133, 89), (108, 98), (116, 98), (124, 98)):
        o += P('M%s %da3.600 5 0 0 1 7.200 0Z' % (n(x - 3.6), y + 3), '#7a6a9c', None)
    return o


def solar():
    o = P('M78 74L70 104M100 76L108 104M60 104H118', s='#6b7685', w=5) + P('M26 74L108 88L136 40L56 28Z', '#2f5f9e')
    for t in (.25, .5, .75):
        o += L(26 + 30 * t, 74 - 46 * t, 108 + 28 * t, 88 - 48 * t, '#9cc7ea', 1.8)
    for t in (.2, .4, .6, .8):
        o += L(26 + 82 * t, 74 + 14 * t, 56 + 80 * t, 28 + 12 * t, '#9cc7ea', 1.8)
    o += C(20, 18, 11, '#f9c846')
    for a in range(0, 360, 45):
        o += L(20 + 15 * cos(radians(a)), 18 + 15 * sin(radians(a)), 20 + 20 * cos(radians(a)), 18 + 20 * sin(radians(a)), '#e39a2b', 2.6)
    return o + arrow(40, 26, 62, 48, '#e39a2b', 3, 7) + arrow(56, 14, 86, 44, '#e39a2b', 3, 7) + arrow(78, 8, 108, 46, '#e39a2b', 3, 7)


# 15. Morpho butterfly, and cloth colored without dye
def morpho():
    half = P('M72 52C62 24 34 6 10 12C10 34 24 52 68 58Z', '#2f8fe8', '#17243d', 3.4) + P('M70 58C42 58 26 72 34 94C54 100 68 82 73 66Z', '#4aa7f2', '#17243d', 3.4)
    half += P('M20 18C38 24 56 38 66 52M24 32C40 38 54 46 64 54M42 88C50 80 60 70 68 62', s='#a5d6fb', w=2.4) + C(14, 18, 1.8, '#fff', None) + C(17, 27, 1.8, '#fff', None) + C(22, 36, 1.8, '#fff', None)
    return half + mirror(half) + E(75, 58, 5, 22, INK, None) + C(75, 34, 5, INK, None) + P('M73 30C70 20 66 14 60 12M77 30C80 20 84 14 90 12', w=2)


def shirt():
    d = 'M54 12C60 22 90 22 96 12L134 30L122 54L108 48V102H42V48L28 54L16 30Z'
    o = '<clipPath id="s"><path d="%s"/></clipPath><g clip-path="url(#s)">' % d + R(0, 0, 150, 110, '#2f8fe8', 0, None)
    for x, c in ((30, '#7cc0f7'), (62, '#1f74c7'), (94, '#7cc0f7'), (126, '#1f74c7'), (158, '#7cc0f7'), (190, '#1f74c7')):
        o += P('M%d -5L%d 115' % (x, x - 46), s=c, w=9)
    return o + '</g>' + P(d) + spark(128, 78, 10) + spark(20, 82, 8) + spark(140, 12, 6)


# 16. Mosquito, and a needle that hurts less
def mosquito():
    o = P('M0 92C40 84 100 84 150 92V110H0Z', '#f3c9a8', '#b97f5a', 2.4) + E(56, 28, 28, 8, '#e4eef6', w=1.8, x='transform="rotate(24 56 28)"') + E(48, 38, 26, 7, '#f3f8fc', w=1.8, x='transform="rotate(8 48 38)"')
    o += E(44, 58, 28, 7.5, '#8a8f9c', x='transform="rotate(-14 44 58)"') + P('M26 58l3 8M35 55l3 9M44 53l3 9M53 50l3 9', s='#565c6a', w=3)
    for d in ('M72 52L58 34L40 84', 'M76 54L70 74L58 88', 'M80 54L90 76L84 88', 'M82 50L104 40L116 86', 'M74 50L84 26L128 62L134 88'):
        o += P(d, w=2.2)
    o += C(76, 48, 10, '#6b7080') + C(90, 54, 6.5, '#6b7080') + C(92, 53, 2.6, '#d9502f', None) + P('M94 59L103 90', w=2.6)
    return o + P('M100 62l3 2l-1 3l3 2l-1 3l3 2', s='#6b7080', w=1.4) + P('M95 50L108 44M96 52L110 50', w=1.6)


def syringe():
    b = R(-34, -10, 56, 20, '#f4f9fd', 3) + R(-8, -8, 28, 16, '#9cd0f0', 1, None) + L(-54, 0, -10, 0, '#8a95a3', 4) + L(-10, -8, -10, 8, INK, 4) + L(-55, -10, -55, 10, INK, 5) + P('M-34 -15V15', w=4) + P('M22 -5H30V5H22Z', '#8a95a3')
    b += P('M-24 -10v5M-14 -10v5M-4 -10v5M6 -10v5M16 -10v5', w=1.8) + P('M30 0H64', w=2) + P('M42 -1l3-3l3 3l3-3l3 3l3-3l3 3', w=1.4)
    return G('translate(66 46) rotate(34)', b) + tear(128, 97, 4.4) + P('M96 20h20M106 10v20', s='#2f7a46', w=6)


# 17. Spider web, and a window birds can see
def web():
    cx, cy, o = 70, 52, ''
    ang, rad = [k * 45 + 10 for k in range(8)], [70, 60, 68, 58, 72, 60, 66, 58]
    for a, r in zip(ang, rad):
        o += L(cx, cy, cx + r * cos(radians(a)), cy + r * .82 * sin(radians(a)), '#6f7d92', 2)
    for q in (.2, .38, .56, .74, .9):
        pts = [(cx + r * q * cos(radians(a)), cy + r * .82 * q * sin(radians(a))) for a, r in zip(ang, rad)]
        d = fill('M%s %s', *pts[0])
        for k in range(8):
            (x0, y0), (x1, y1) = pts[k], pts[(k + 1) % 8]
            mx, my = (x0 + x1) / 2., (y0 + y1) / 2.
            d += fill('Q%s %s %s %s', mx + (cx - mx) * .22, my + (cy - my) * .22, x1, y1)
        o += P(d, s='#8493a8', w=1.8)
    s = P('M-7 -3L-17 -11L-22 -4M-8 1L-19 1L-24 8M-7 5L-15 12L-17 20M7 -3L17 -11L22 -4M8 1L19 1L24 8M7 5L15 12L17 20', w=2.2) + E(0, 4, 9, 11, '#3f4553') + C(0, -8, 6, '#3f4553') + P('M-3 2L3 8M3 2L-3 8', s='#e8833a', w=2)
    return o + L(104, 52, 104, 20, '#6f7d92', 1.8) + G('translate(104 66)', s)


def birdglass():
    o = R(8, 6, 76, 94, '#fff', 3) + R(15, 13, 62, 80, '#cfe8f8', 1, w=2)
    o += P('M20 86L70 18M24 24L72 82M46 15L40 92M17 50L75 56M30 92L74 40M18 36L62 92M18 70L52 14', s='#8f74cf', w=1.8) + R(2, 100, 88, 7, '#c9d0d8', 2)
    b = P('M-20 6L-32 2L-28 12Z', '#2f79b8') + P('M-22 8C-12 -8 8 -10 18 -4C22 -10 32 -8 32 0C32 8 22 14 6 16C-6 18 -18 14 -22 8Z', '#5aa3dc') + P('M31 -1L41 2L31 5Z', '#e8833a', w=2) + C(25, -1, 2, INK, None) + P('M-8 2C-6 -14 -18 -24 -26 -26C-24 -10 -20 0 -2 8Z', '#2f79b8')
    return o + G('translate(118 40) rotate(-32) scale(.72)', b) + P('M92 78C104 84 116 80 122 68', s='#2f7a46', w=3) + arrow(120, 74, 124, 62, '#2f7a46', 3, 6.5)


# 18. Boxfish, and a car with its shape
def boxfish():
    o = P('M108 52L138 36C134 50 134 62 140 76L108 64Z', '#e8a92f') + P('M62 24C66 12 84 12 90 24Z', '#e8a92f') + P('M64 92C70 102 84 102 90 92Z', '#e8a92f')
    o += P('M26 58C28 40 36 24 52 22H96C108 22 112 34 112 58C112 82 108 94 96 94H52C36 92 28 76 26 58Z', '#f8cf4a') + E(25, 62, 6, 7.5, '#f2b33d') + C(25, 62, 2, INK, None)
    for x, y in ((58, 36), (74, 32), (90, 36), (102, 46), (66, 50), (84, 50), (98, 62), (58, 80), (74, 84), (90, 80), (102, 78), (84, 68)):
        o += C(x, y, 3.6, '#3b4150', None)
    return o + C(46, 46, 7.5, '#fff') + C(45, 46, 3.4, INK, None) + P('M64 62C74 58 82 64 80 74C72 76 64 72 64 62Z', '#e8a92f', w=2)


def boxcar():
    o = P('M8 84C6 66 12 54 34 50C48 28 78 22 104 26C130 30 142 48 142 84Z', '#d3dbe4') + P('M42 50C54 34 70 31 80 31V52H46Z', '#4f7198', w=2) + P('M86 31C108 31 122 38 128 54H86Z', '#4f7198', w=2)
    o += L(10, 66, 140, 66, '#aab5c2', 2) + E(16, 64, 5, 4, '#fdf08a', w=1.8) + R(134, 58, 7, 9, '#d9502f', 2, w=1.8) + P('M92 60h9', w=2.6)
    for x in (38, 112):
        o += C(x, 86, 14, '#3b4150') + C(x, 86, 6.5, '#c9d0d8', w=2)
    return o + L(0, 101, 150, 101, '#8a95a3', 3)


# 19. Maple seed, and a spinning drone
def spin(x, y, rx, ry, c='#2f7a46'):
    return P(fill('M%s %sA%s %s 0 0 0 %s %s', x - rx, y, rx, ry, x + rx, y), s=c, w=2.8) + arrow(x + rx - 2, y + 5, x + rx + .5, y - 4, c, 2.8, 6.5)


def maple():
    o = P('M50 74C58 40 88 12 126 10C140 12 140 24 130 32C108 50 78 60 60 82Z', '#dfae6f') + P('M56 72C74 46 96 28 126 18M60 76C80 56 102 42 130 27M70 58C78 50 82 40 82 32M86 44C94 38 98 30 98 22M100 34C108 30 112 24 112 16', s='#a87840', w=1.8)
    o += E(50, 79, 14, 10.5, '#9a6a3c', x='transform="rotate(-28 50 79)"') + P('M42 82q6 2 12-4', s='#d9a566', w=2)
    return o + spin(58, 96, 36, 9) + P('M20 30q-6 10 0 20M32 22q-6 10 0 20', s='#9db4cc', w=2.4)


def drone():
    o = P('M58 70C66 40 92 14 128 10C141 12 140 24 130 32C108 50 82 58 66 80Z', '#9cc7ea') + P('M96 44L122 26L130 32C120 40 108 47 100 51Z', '#5f95c8', w=2) + L(64, 72, 126, 18, '#5f86ad', 2)
    o += R(34, 66, 34, 22, '#e8833a', 5) + R(42, 72, 12, 9, '#34445f', 1.5, w=1.6) + C(61, 76, 2.4, '#8df08a', None) + L(34, 77, 22, 77, INK, 3) + E(20, 77, 3, 14, '#c9d0d8', w=2)
    return o + spin(62, 98, 36, 9) + P('M20 26q-6 10 0 20M32 18q-6 10 0 20', s='#9db4cc', w=2.4)


# 20. Sunflower, and a field of mirrors around a solar tower
def sunflower():
    o = ''
    for r, l, c, off in ((36, 15, '#f2a92c', 0), (31, 14, '#f9c846', 9)):
        for k in range(20):
            o += G('translate(75 55) rotate(%s)' % n(k * 18.0 + off), P('M0 %dC6 %d 5 %d 0 %dC-5 %d -6 %d 0 %dZ' % (-r + 14, -r + 6, -r - l + 8, -r - l + 1, -r - l + 8, -r + 6, -r + 14), c, '#b8781b', 1.6))
    o += C(75, 55, 27, '#6b4423')
    for x, y, t in spiral(75, 55, 1, 92, 2.62):
        o += E(x, y, 1.9, 1.15, '#e0b169', None, x='transform="rotate(%s %s %s)"' % (n(t * 180 / pi % 360), n(x), n(y)))
    return o


def mirrors():
    o = R(-6, -8, 162, 128, '#ecdcb6', 0, None)
    for x, y, t in spiral(75, 55, 12, 190, 5.6):
        if -1 < x < 151 and -1 < y < 111:
            o += R(x - 3.4, y - 2, 6.8, 4, '#4f8fd0', .6, '#2d5c93', 1, x='transform="rotate(%s %s %s)"' % (n((t * 180 / pi + 90) % 360), n(x), n(y)))
    for a in range(0, 360, 60):
        o += L(75 + 11 * cos(radians(a)), 55 + 11 * sin(radians(a)), 75 + 16 * cos(radians(a)), 55 + 16 * sin(radians(a)), '#e39a2b', 2.4)
    return o + C(75, 55, 8.5, '#f9c846') + C(75, 55, 3.6, '#fff', '#e39a2b', 1.6)


# One more, for "Copy a whole system": rain on a forest floor, and a rain garden by a street
def rain(*xs):
    return ''.join(L(x, y, x - 3, y + 9, '#5b9bd1', 2.6) for x, y in xs)


def forest():
    o = P('M0 76Q40 70 76 75T150 74V112H0Z', '#9a6f47') + P('M0 72Q40 66 76 71T150 70V80Q112 78 76 81T0 80Z', '#6fae4c', None)
    for x, h, c in ((30, 40, '#4f9a52'), (74, 52, '#3f8a46'), (118, 38, '#5aa861')):
        o += R(x - 4, 72 - h * .5, 8, h * .5, '#8a5a34') + C(x, 72 - h * .5 - h * .22, h * .42, c)
        o += P('M%d 74q-5 12 -13 17M%d 74q0 12 0 20M%d 74q5 12 13 17' % (x - 2, x, x + 2), s='#6b4423', w=2.2)
    o += rain((8, 6), (50, 4), (54, 34), (98, 8), (96, 36), (142, 14), (10, 40), (144, 44))
    return o + ''.join(arrow(x, 86, x, 103, '#bfe3f5', 3.4, 7) for x in (52, 96, 138))


def raingarden():
    o = P('M0 78H60Q74 96 98 96T140 78H150V112H0Z', '#9a6f47') + R(-4, 72, 62, 8, '#c9d0d8') + R(140, 72, 14, 8, '#c9d0d8')
    o += R(8, 36, 40, 36, '#f3e4c9') + P('M2 38L28 14L54 38Z', '#b9623f') + R(22, 52, 12, 20, '#7a5a3a', 1, w=2) + P('M52 38V68q0 6 8 8', s='#8a95a3', w=4)
    for x, y, h, c in ((74, 90, 22, '#e36f8f'), (88, 95, 30, '#f2b33d'), (104, 95, 26, '#a356b0'), (119, 91, 20, '#f2b33d')):
        o += P('M%d %dV%d' % (x, y, y - h), s='#4f9a52', w=3) + P('M%d %dq-8 -2 -9 -9q8 0 9 9ZM%d %dq8 -2 9 -9q-8 0 -9 9Z' % (x, y - 5, x, y - 9), '#6fae4c', w=1.6) + C(x, y - h, 5, c, w=1.8)
    o += rain((66, 6), (84, 18), (102, 6), (122, 16), (140, 6), (136, 38), (10, 6))
    return o + ''.join(arrow(x, 99, x, 111, '#bfe3f5', 3.2, 6) for x in (80, 98, 116))


ART = {
    'burr': (burr, velcro), 'lotus': (lotus, paint), 'kingfisher': (kingfisher, bullet), 'owl': (owl, pantograph), 'termites': (termites, eastgate),
    'whale': (whale, turbine), 'shark': (shark, sharkskin), 'gecko': (gecko, gripper), 'mussel': (mussel, glue), 'beetle': (beetle, fognet),
    'bird': (bird, flyer), 'cat': (cat, studs), 'comb': (comb, panel), 'moth': (moth, solar), 'morpho': (morpho, shirt),
    'mosquito': (mosquito, syringe), 'web': (web, birdglass), 'boxfish': (boxfish, boxcar), 'maple': (maple, drone), 'sunflower': (sunflower, mirrors), 'forest': (forest, raingarden),
}
NIGHT = {'cat': '#2b3654', 'studs': '#2b3654'}
LEAF, SKY = '#e6f1e2', '#e4edf9'


def half(fn, x, tint, i):   # one drawing on its colored panel, cut off at the panel's round corners
    return ('<clipPath id="c%d"><rect x="%d" width="158" height="120" rx="12"/></clipPath><g clip-path="url(#c%d)"><rect x="%d" width="158" height="120" fill="%s"/>' % (i, x, i, x, NIGHT.get(fn.__name__, tint))
            + '<g transform="translate(%d 5)" stroke-linecap="round" stroke-linejoin="round">%s</g></g>' % (x + 4, fn()))


def svg(w, body):
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d 120" width="%d" height="120">%s</svg>' % (w, w, body)


def main():
    os.makedirs(OUT, exist_ok=True)
    go = '<circle cx="170" cy="60" r="16" fill="#23396b" stroke="#fff" stroke-width="3"/><path d="M162 60h15M171 53.5l6.500 6.500-6.500 6.500" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>'
    total = 0
    for name, (a, b) in ART.items():
        files = {name: svg(340, half(a, 0, LEAF, 1) + half(b, 182, SKY, 2) + go), name + '-a': svg(158, half(a, 0, LEAF, 1)), name + '-b': svg(158, half(b, 0, SKY, 2))}
        for f, s in files.items():
            with open(os.path.join(OUT, f + '.svg'), 'wb') as h:
                h.write(s.encode('utf-8'))
        total += len(files[name])
    print('%d pictures, %d KB' % (len(ART), total // 1024))


if __name__ == '__main__':
    main()
