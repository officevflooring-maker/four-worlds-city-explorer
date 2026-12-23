# Draws the three steps of each unit study's experiment (build/unitpages.php, UNIT_PAGES) as small SVG files:
#   public/assets/units/<week>-1.svg, -2.svg, -3.svg     240 x 160, with nothing behind them, so they print well
# Every drawing is made here, by hand, so they are ours. The pens and brushes come from tools/nature-art.py.
# Run: python tools/unit-art.py      (then build the site again)
import importlib.util
import os
from math import cos, pi, radians, sin

HERE = os.path.dirname(os.path.abspath(__file__))
OUT = os.path.join(HERE, '..', 'public', 'assets', 'units')
spec = importlib.util.spec_from_file_location('nature_art', os.path.join(HERE, 'nature-art.py'))
art = importlib.util.module_from_spec(spec)
spec.loader.exec_module(art)
P, C, E, R, L, G, INK, fill, drop, tear, arrow = art.P, art.C, art.E, art.R, art.L, art.G, art.INK, art.fill, art.drop, art.tear, art.arrow
RED, WOOD, STONE, PAPER, SAND, WET, WATER = '#d9502f', '#c98f56', '#b9bfc9', '#fffdf6', '#ecd29a', '#c79f63', '#8cc6ea'


def dots(pts, c, r=1.4):
    return ''.join(C(x, y, r, c, None) for x, y in pts)


def grains(x0, x1, y0, y1, c, step=11):   # specks on sand, always the same ones
    return dots([(x + (k * 7) % 5, y0 + (k * 13 + int(y1 - y0) * k) % max(1, int(y1 - y0))) for k, x in enumerate(range(int(x0), int(x1), step))], c)


def turn(cx, cy, r, a, b, c=RED, w=3, h=7):   # an arrow around a point, from angle a to b
    pts = [(cx + r * cos(radians(a + (b - a) * k / 12.0)), cy + r * sin(radians(a + (b - a) * k / 12.0))) for k in range(13)]
    d = 'M' + 'L'.join(fill('%s %s', x, y) for x, y in pts[:-1])
    return P(d, s=c, w=w) + arrow(*pts[-2], *pts[-1], c, w, h)


def scissors(x, y, a=0, k=1.0):
    return G('translate(%s %s) rotate(%s) scale(%s)' % (x, y, a, k), L(0, 0, 34, -9, '#8d97a6', 5), L(0, 0, 34, 9, '#aab3c0', 5), E(-13, -8, 10, 7, 'none', RED, 4.5, 'transform="rotate(20 -13 -8)"'),
             E(-13, 8, 10, 7, 'none', RED, 4.5, 'transform="rotate(-20 -13 8)"'), C(0, 0, 2.6, '#fff', INK, 1.6))


def ruler(x, y, w, h=15, up=False):
    o = R(x, y, w, h, '#f6d36b', 2)
    o += ''.join(L(x + 6 + k * 8, y, x + 6 + k * 8, y + (8 if k % 5 == 0 else 5), INK, 1.5) for k in range(int((w - 6) // 8)))
    return G('rotate(-90 %s %s)' % (x, y), o) if up else o


# ---------- Ancient Egypt: a sled on dry sand and on damp sand ----------
def sled(x, y):   # its front is at x + 92
    o = P(fill('M%s %sH%sQ%s %s %s %s', x + 2, y, x + 78, x + 90, y, x + 94, y - 12), s='#8a5a34', w=6)
    for dx in (14, 44, 72):
        o += R(x + dx - 3, y - 13, 6, 12, '#a87242', 1, w=1.8)
    o += R(x, y - 20, 84, 9, WOOD, 2)
    o += P(fill('M%s %sl4 -20q12 -6 24 0l3 20Z', x + 6, y - 20), STONE) + P(fill('M%s %sl3 -17q14 -7 27 1l5 16Z', x + 38, y - 20), '#a4abb8')
    return o + P(fill('M%s %sl4 -16q12 -7 23 1l4 15Z', x + 21, y - 39), '#cfd4dc') + C(x + 88, y - 15, 3.5, 'none', INK, 2)


def band(x0, x1, y):   # a rubber band from the sled to the finger that pulls it
    return P(fill('M%s %sC%s %s %s %s %s %sC%s %s %s %s %s %sZ', x0, y, x0 + 12, y - 7, x1 - 12, y - 6, x1, y, x1 - 12, y + 6, x0 + 12, y + 7, x0, y), 'none', RED, 3.4)


def egypt1():
    return P('M8 142H232', s='#8a5a34', w=5) + G('translate(-6 -26) scale(1.32)', sled(28, 124) + band(120, 152, 109)) + arrow(206, 50, 186, 98, RED, 3.4, 9)


def egypt2():
    o = P('M6 122Q30 119 60 121T108 118Q116 106 126 109Q136 112 144 122Q190 118 234 122V150H6Z', SAND, '#b98f4e') + grains(14, 230, 128, 146, '#b98f4e')
    return o + sled(14, 121) + band(106, 196, 106) + arrow(202, 106, 230, 106, INK, 3.4, 9) + ruler(104, 58, 100) + L(106, 76, 106, 98, INK, 1.6, 'stroke-dasharray="4 4"') + L(196, 76, 196, 98, INK, 1.6, 'stroke-dasharray="4 4"')


def egypt3():
    o = P('M6 122Q60 119 120 121T234 121V150H6Z', WET, '#8a6a3a') + grains(14, 230, 128, 146, '#8a6a3a')
    o += sled(14, 121) + band(106, 146, 106) + arrow(152, 106, 180, 106, INK, 3.4, 9) + ruler(104, 58, 100) + L(106, 76, 106, 98, INK, 1.6, 'stroke-dasharray="4 4"') + L(146, 76, 146, 98, INK, 1.6, 'stroke-dasharray="4 4"')
    jug = P('M0 0h26l-3 26q-10 4 -20 0Z', '#e39a6a') + P('M26 5q11 2 8 11q-3 6 -10 5', s=INK, w=2.6) + E(13, 0, 13, 3.6, WATER)
    return o + G('translate(214 26) rotate(-52)', G('translate(-13 -13)', jug)) + ''.join(tear(x, y, 4) for x, y in ((213, 58), (222, 72), (211, 86), (224, 98), (215, 110)))


# ---------- Ancient Rome: a bridge of paper ----------
def books(x, y, w=62):   # three books, one on the other; y is the table
    o = ''
    for k, (dx, c) in enumerate(((0, '#5277ad'), (4, '#c4553b'), (-2, '#5a9b57'))):
        o += R(x + dx, y - 19 * (k + 1), w, 18, c, 3) + R(x + dx + 5, y - 19 * (k + 1) + 4, w - 10, 10, '#fff8e6', 1, w=1.4) + L(x + dx + 7, y - 19 * (k + 1) + 9, x + dx + w - 7, y - 19 * (k + 1) + 9, '#c9bfa6', 1.2)
    return o


def coin(x, y, k=1.0):
    return E(x, y, 10 * k, 4 * k, '#f2b33d', '#9a6a10', 2) + P(fill('M%s %sv%sq%s %s %s 0v%s', x - 10 * k, y, 3.6 * k, 10 * k, 5 * k, 20 * k, -3.6 * k), '#dc9a28', '#9a6a10', 2) + E(x, y, 10 * k, 4 * k, '#f7c65a', '#9a6a10', 2)


def table():
    return P('M4 142H236', s='#8a5a34', w=5)


def rome1():
    o = table() + books(10, 140) + books(168, 140)
    o += P('M30 80Q120 128 210 80', s=INK, w=7) + P('M30 80Q120 128 210 80', s=PAPER, w=3.4)
    return o + coin(104, 96) + coin(128, 96) + coin(116, 89) + arrow(116, 44, 116, 74, RED, 3.2, 8)


def rome2():
    o = table() + books(10, 140) + books(168, 140)
    o += P('M75 139C80 70 160 70 165 139', s=INK, w=7) + P('M75 139C80 70 160 70 165 139', s=PAPER, w=3.4)
    return o + L(26, 80, 214, 80, INK, 7) + L(26, 80, 214, 80, PAPER, 3.4) + arrow(120, 128, 120, 98, RED, 3.2, 8)


def rome3():
    o = rome2().replace(arrow(120, 128, 120, 98, RED, 3.2, 8), '')
    for x in (98, 120, 142):
        for k in range(4):
            o += coin(x, 71 - 6 * k)
    for x in (109, 131):
        o += coin(x, 46) + coin(x, 40)
    return o + arrow(104, 100, 90, 122, RED, 3, 7) + arrow(136, 100, 150, 122, RED, 3, 7)


# ---------- The Middle Ages: a drawbridge on a shoebox ----------
def castle(door):   # the front of the box, drawn as a gate tower; door: 'cut', 'down' or 'up'
    o = P('M62 134V34h16v12h16V34h18v12h16V34h18v12h16V34h16V134Z', '#d9b98a')
    for x, y in ((70, 60), (152, 64), (74, 100), (156, 98), (68, 122), (150, 122)):
        o += P('M%d %dh14' % (x, y), s='#b08a58', w=2)
    if door == 'cut':
        return o + P('M98 134V94Q120 74 142 94V134', '#e6cda4', RED, 2.6, 'stroke-dasharray="7 5"') + L(98, 134, 142, 134, INK, 3)
    o += P('M98 134V94Q120 74 142 94V134Z', '#3c3327')
    return o


def pencil(x, y, w):
    return R(x, y, w, 9, '#f2b33d', 1) + R(x - 8, y, 9, 9, '#e58ba0', 3) + P(fill('M%s %sl13 4.500l-13 4.500Z', x + w, y), '#f3dcb2') + P(fill('M%s %sl5 1.700v1.600l-5 1.700Z', x + w + 8, y + 2.8), INK, None)


def middle1():
    return P('M10 136H230', s='#8fb070', w=5) + castle('cut') + scissors(196, 112, 196, 1.15)


def middle2():
    o = P('M10 136H230', s='#8fb070', w=5) + castle('down')
    o += P('M98 134H142L156 154H84Z', '#a87242') + L(112, 135, 106, 153, '#7c5028', 1.8) + L(128, 135, 134, 153, '#7c5028', 1.8)
    o += L(86, 152, 104, 84, '#5b6472', 2.2) + L(154, 152, 136, 84, '#5b6472', 2.2) + C(104, 83, 2.6, INK, None) + C(136, 83, 2.6, INK, None)
    return o + P('M104 83V64M136 83V64', s='#5b6472', w=2.2) + pencil(50, 56, 142)


def middle3():
    o = P('M10 136H230', s='#8fb070', w=5) + castle('up')
    o += P('M98 134H142L147 108H93Z', '#a87242') + L(112, 134, 109, 109, '#7c5028', 1.8) + L(128, 134, 131, 109, '#7c5028', 1.8)
    o += L(94, 110, 104, 84, '#5b6472', 2.2) + L(146, 110, 136, 84, '#5b6472', 2.2) + C(104, 83, 2.6, INK, None) + C(136, 83, 2.6, INK, None)
    o += P('M104 83V64M136 83V64', s='#5b6472', w=2.2) + pencil(50, 56, 142)
    for x in (100, 104, 108, 132, 136, 140):
        o += L(x, 55, x, 66, '#5b6472', 2.2)
    return o + turn(203, 60, 18, 215, 490) + arrow(210, 132, 210, 98, RED, 3.2, 8)


# ---------- How cities work: a water filter ----------
def bottle_top(x, y, f=''):   # the cut top, upside down: its neck points down. x is its middle, y its upper edge
    return P(fill('M%s %sV%sQ%s %s %s %sV%sH%sV%sQ%s %s %s %sV%sZ', x - 31, y, y + 34, x - 31, y + 52, x - 9, y + 62, y + 76, x + 9, y + 62, x + 31, y + 52, x + 31, y + 34, y), f or '#eaf6fc')


def bottle_base(x, y, level=0, c=WATER):   # the bottom half, open at the top; y is the table
    o = P(fill('M%s %sV%sQ%s %s %s %sH%sQ%s %s %s %sV%s', x - 37, y - 70, y - 8, x - 37, y, x - 29, y, x + 29, x + 37, y, x + 37, y - 8, y - 70), '#f3fafd')
    if level:
        o += P(fill('M%s %sV%sQ%s %s %s %sH%sQ%s %s %s %sV%sZ', x - 34, y - level, y - 8, x - 34, y - 3, x - 28, y - 3, x + 28, x + 34, y - 3, x + 34, y - 8, y - level), c, None)
    return o


def cities1():
    o = P('M4 150H236', s='#8a5a34', w=5)
    o += P('M46 22H64V38Q88 48 88 72V140Q88 148 80 148H30Q22 148 22 140V72Q22 48 46 38Z', '#eaf6fc') + R(43, 11, 24, 13, '#4f8fc9', 2)
    o += L(12, 88, 98, 88, RED, 3, 'stroke-dasharray="8 6"') + scissors(104, 88, 180, .9)
    return o + arrow(120, 116, 142, 116, INK, 3.4, 8) + bottle_base(190, 148) + bottle_top(190, 40)


def layers(x, y, full=True):   # cotton in the neck, then sand, then small stones
    o = P(fill('M%s %sQ%s %s %s %sV%sH%sV%sQ%s %s %s %sZ', x - 29, y + 40, x - 28, y + 51, x - 7, y + 60, y + 72, x + 7, y + 60, x + 28, y + 51, x + 29, y + 40), '#fff', None)
    o += ''.join(C(x + dx, y + dy, 6.5, '#fff', '#c3ccd6', 1.6) for dx, dy in ((-19, 45), (-7, 47), (6, 46), (18, 45), (-10, 54), (4, 55), (0, 65)))
    o += P(fill('M%s %sH%sV%sQ%s %s %s %sZ', x - 29, y + 21, x + 29, y + 39, x, y + 44, x - 29, y + 39), SAND, '#b98f4e', 1.6) + grains(x - 25, x + 24, y + 25, y + 37, '#b98f4e', 8)
    if full:
        for dx, dy, r, c in ((-22, 15, 6.5, '#a4abb8'), (-9, 16, 6, '#c3a88a'), (4, 15, 6.6, '#8d97a6'), (18, 15, 6.5, '#b9bfc9'), (-15, 6, 6, '#c9ced6'), (-2, 5, 6.4, '#a4abb8'), (11, 5, 6, '#b59a7c'), (23, 6, 4.6, '#8d97a6')):
            o += C(x + dx, y + dy, r, c, INK, 1.7)
    return o


def cities2():
    o = P('M4 150H236', s='#8a5a34', w=5) + bottle_base(84, 148) + bottle_top(84, 40) + layers(84, 40)
    for y, x0, c in ((49, 116, '#8d97a6'), (71, 116, '#d2a95c'), (87, 114, '#c3ccd6')):
        o += L(x0, y, 150, y, INK, 1.8, 'stroke-dasharray="4 4"')
    for dx, dy, r, c in ((-9, 2, 7, '#a4abb8'), (6, 3, 7.4, '#c3a88a'), (-1, -7, 6.6, '#c9ced6')):
        o += C(176 + dx, 45 + dy, r, c, INK, 1.8)
    o += P('M158 80Q166 64 178 64T198 80Z', SAND, '#b98f4e', 2) + dots(((172, 74), (180, 70), (186, 76), (177, 77)), '#b98f4e')
    return o + ''.join(C(176 + dx, 98 + dy, 7, '#fff', '#a9b4c1', 1.8) for dx, dy in ((-12, 3), (0, -3), (12, 2), (-4, 5), (7, 6)))


def cities3():
    o = P('M4 150H236', s='#8a5a34', w=5) + bottle_base(96, 148, 26) + bottle_top(96, 40) + layers(96, 40)
    o += P('M67 43H125V50Q96 56 67 50Z', '#a8855a', None, x='opacity=".55"') + tear(96, 126, 3.6, '#bfe0f3')
    cup = P('M0 0h40l-5 44h-30Z', '#f3fafd') + P('M1 3h26l-20 38h-2Z', '#a07a4c', None) + dots(((7, 10), (15, 8), (9, 22)), '#6d4f2c', 1.8)
    return o + P('M133 33Q112 32 108 48', s='#a07a4c', w=6.5) + G('translate(150 20) rotate(-100) scale(.86) translate(-20 -22)', cup)


# ---------- Nature: a paper seed that spins ----------
def nature1():
    o = R(66, 8, 62, 144, PAPER, 1) + L(97, 9, 97, 62, RED, 3) + L(66, 78, 86, 78, RED, 3) + L(108, 78, 128, 78, RED, 3)
    o += L(67, 66, 127, 66, '#5277ad', 2.2, 'stroke-dasharray="6 5"') + L(86, 80, 86, 151, '#5277ad', 2.2, 'stroke-dasharray="6 5"') + L(108, 80, 108, 151, '#5277ad', 2.2, 'stroke-dasharray="6 5"')
    return o + scissors(172, 78, 180, 1.15)


def nature2():
    o = P('M108 58L112 60V140H98V60Z', '#fffdf6') + P('M106 60C90 44 58 34 26 40L24 56C54 52 84 58 104 72Z', '#f3d9b8') + P('M104 60C122 44 154 34 186 40L188 56C158 52 128 58 108 72Z', '#fff1d8')
    o += P('M98 132V150q0 5 7 5t7 -5V128q0 -4 -4 -4t-4 4V146', s='#5b7fae', w=2.6)
    return o + arrow(60, 22, 52, 36, RED, 3, 7) + arrow(152, 22, 160, 36, RED, 3, 7)


def nature3():
    heli = P('M108 58L112 60V122H98V60Z', '#fffdf6') + P('M106 60C90 44 58 34 26 40L24 56C54 52 84 58 104 72Z', '#f3d9b8') + P('M104 60C122 44 154 34 186 40L188 56C158 52 128 58 108 72Z', '#fff1d8') + R(100, 116, 10, 14, '#5b7fae', 2)
    o = G('translate(8 -8) rotate(6 80 60) scale(.88)', heli)
    o += P('M38 84q62 26 126 0', s='#9db4cc', w=3) + arrow(156, 88, 166, 83, '#9db4cc', 3, 9)
    o += arrow(40, 112, 40, 148, INK, 3.2, 8) + arrow(166, 112, 166, 148, INK, 3.2, 8)
    return o + R(204, 38, 10, 9, '#8d97a6', 2) + C(209, 72, 24, '#fff', INK, 3) + ''.join(L(209 + 19 * cos(k * pi / 6), 72 + 19 * sin(k * pi / 6), 209 + 16 * cos(k * pi / 6), 72 + 16 * sin(k * pi / 6), INK, 1.8) for k in range(12)) \
        + L(209, 72, 209, 57, RED, 3) + L(209, 72, 219, 78, INK, 3) + C(209, 72, 2.4, INK, None)


# ---------- Mars and space: craters in a pan of flour ----------
def pan(y=112, top='#fdf8ec'):
    return P(fill('M14 %sL26 %sQ120 %s 214 %sL226 %sZ', y, y + 30, y + 46, y + 30, y), '#98a2b0') + E(120, y, 106, 27, '#c3cad3') + E(120, y + 2, 97, 22, top, '#a08b6c', 1.8)


def space_1():
    o = pan(top='#fdf8ec') + E(112, 114, 78, 16.5, '#a8714a', None)
    o += dots(((70, 78), (84, 66), (96, 84), (110, 72), (122, 86), (136, 74), (92, 56), (120, 58), (148, 86), (78, 92), (108, 92)), '#8a5636', 2)
    tin = R(0, 0, 40, 46, '#c4553b', 4) + R(0, 12, 40, 18, '#fff3dc', 0, w=1.8) + R(-2, -7, 44, 10, '#8d97a6', 3) + dots(((8, -3), (16, -3), (24, -3), (32, -3)), INK, 1.5)
    return o + G('translate(146 56) rotate(-128) scale(.86)', tin)


def space_2():
    o = pan(top='#a8714a') + G('translate(0 0)', ruler(24, 106, 98, 14, True))
    for x, y in ((92, 48), (152, 16)):
        o += L(x, y + 12, x, 102, INK, 2, 'stroke-dasharray="3 6"') + P(fill('M%s %sl8 -9l11 1l7 9l-4 10l-13 3l-10 -6Z', x - 12, y), STONE) + arrow(x, y + 24, x, y + 38, RED, 3, 7)
    return o


def space_3():
    o = pan(top='#a8714a')
    for x, y, rx, k in ((86, 112, 17, .7), (152, 114, 27, 1)):
        for j in range(14):
            a = 2 * pi * j / 14 + .2
            o += L(x + rx * 1.1 * cos(a), y + rx * .36 * sin(a), x + (rx * 1.1 + 15 * k * (1.35 if j % 2 else .8)) * cos(a), y + (rx * .36 + 6 * k * (1.3 if j % 2 else .8)) * sin(a), '#fdf8ec', 3.2)
        o += E(x, y, rx * 1.12, rx * .42, '#fdf8ec', '#7c5028', 1.6) + E(x, y + 1, rx * .8, rx * .27, '#d8c9ae', '#7c5028', 1.4)
    o += ruler(104, 58, 100) + L(122, 76, 122, 108, INK, 1.6, 'stroke-dasharray="4 4"') + L(182, 76, 182, 108, INK, 1.6, 'stroke-dasharray="4 4"')
    return o


# ---------- The story of Jesus: a house on the rock and a house on the sand ----------
def tray():
    return P('M8 132H232L222 150H18Z', '#4f8fc9') + L(8, 132, 232, 132, INK, 4)


def rock():
    return P('M22 131L30 108L58 98L96 101L110 115L112 131Z', '#a4abb8') + P('M36 122L58 110L92 113M66 128L80 119', s='#7b8494', w=2)


def heap():
    return P('M126 131Q150 104 176 103T228 131Z', SAND, '#b98f4e') + dots(((150, 122), (163, 114), (176, 124), (190, 116), (204, 125), (171, 108)), '#b98f4e')


def house(x, y, c='#c4553b'):   # a little house of toy bricks; x is its middle, y its floor
    o = ''
    for r in range(3):
        for k in range(3):
            o += R(x - 21 + 14 * k, y - 12 * (r + 1), 14, 12, ('#f2b33d', '#5a9b57', '#5277ad')[(k + r) % 3], 1.5, w=1.8)
    return o + R(x - 6, y - 17, 12, 17, '#fff3dc', 1, w=1.8) + P(fill('M%s %sL%s %sL%s %sZ', x - 27, y - 35, x, y - 58, x + 27, y - 35), c)


def jesus1():
    return tray() + rock() + heap()


def jesus2():
    return tray() + rock() + heap() + house(70, 100) + house(177, 104)


def jesus3():
    o = tray() + P('M126 131Q150 116 176 114T230 131Z', WET, '#8a6a3a') + rock() + house(70, 100)
    o += G('translate(182 118) rotate(24)', G('translate(-177 -104)', house(177, 104)))
    for x, y in ((24, 26), (46, 12), (74, 24), (102, 10), (128, 26), (154, 12), (184, 22), (212, 10), (30, 60), (112, 52), (134, 66), (222, 48), (118, 86), (150, 44)):
        o += L(x, y, x - 5, y + 15, '#3f8fd0', 3)
    return o + P('M20 140q8 -5 16 0t16 0t16 0M150 141q8 -5 16 0t16 0t16 0', s='#cfe6f6', w=2.6)


ART = {
    'egypt': (egypt1, egypt2, egypt3), 'rome': (rome1, rome2, rome3), 'middle-ages': (middle1, middle2, middle3), 'cities': (cities1, cities2, cities3),
    'nature': (nature1, nature2, nature3), 'space': (space_1, space_2, space_3), 'jesus': (jesus1, jesus2, jesus3),
}


def main():
    os.makedirs(OUT, exist_ok=True)
    total = 0
    for name, steps in ART.items():
        for k, fn in enumerate(steps, 1):
            s = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 160" width="240" height="160"><g stroke-linecap="round" stroke-linejoin="round">%s</g></svg>' % fn()
            with open(os.path.join(OUT, '%s-%d.svg' % (name, k)), 'wb') as h:
                h.write(s.encode('utf-8'))
            total += len(s)
    print('%d drawings, %d KB' % (3 * len(ART), total // 1024))


if __name__ == '__main__':
    main()
