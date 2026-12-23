# The night sky over the world maps, for public/css/night.css: python tools/make-night-sky.py -> public/assets/night/*.svg
#   stars.svg          the bright stars, which a town's lights do not hide
#   stars-faint.svg    the faint ones and the Milky Way (not over the Modern Town)
#   moon.svg           and earth.svg, which stands over the Robotic Future instead: its city is on the Moon
#   far-{world}.svg    lights in the landscape behind the city, over horizon-1600.webp: read a new place off that picture
# The numbers come from a fixed seed, so a second run draws the same sky.
import math, os, random
OUT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'public', 'assets', 'night')
os.makedirs(OUT, exist_ok=True)


def write(name, text):
    open(os.path.join(OUT, name), 'wb').write(text.encode('utf-8'))
    print(name, len(text))


def dots(points, width, color, opacity=1):
    d = ''.join('M%d %dh0' % p for p in points)
    return '<path d="%s" stroke="%s" stroke-width="%s"%s/>' % (d, color, width, '' if opacity == 1 else ' stroke-opacity="%s"' % opacity)


R = random.Random(23)
W, H = 1600, 640


def spread(n, far, avoid=()):
    out = []
    while len(out) < n:
        p = (R.randrange(12, W - 12), R.randrange(8, H - 8))
        if all((p[0] - q[0]) ** 2 + (p[1] - q[1]) ** 2 > far * far for q in out + list(avoid)): out.append(p)
    return out


def svg(body, w=W, h=H):
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" fill="none" stroke-linecap="round">%s</svg>\n' % (w, h, body)


big = spread(16, 130)
mid = spread(34, 70, big)
write('stars.svg', svg(dots(big, 5.2, '#fff') + dots(mid[:22], 3.6, '#fff', .9) + dots(mid[22:], 3.6, '#ffe9c4', .9)))
small = spread(150, 34, big + mid)
band = []
while len(band) < 230:
    t = R.random()
    x, y = -40 + t * 1680, 250 - 190 * math.sin(t * 2.6) + 60 * t
    off = R.gauss(0, 30)
    p = (int(x + off * .3), int(y + off))
    if 4 < p[0] < W - 4 and 4 < p[1] < H - 4: band.append(p)
glow = ''.join('<ellipse cx="%d" cy="%d" rx="%d" ry="%d" transform="rotate(%d %d %d)" fill="url(#g)"/>' % (x, y, rx, ry, a, x, y) for x, y, rx, ry, a in [
    (170, 190, 330, 74, -24), (480, 90, 330, 84, -14), (810, 62, 340, 88, 4), (1130, 100, 340, 82, 16), (1440, 214, 330, 72, 26)])
write('stars-faint.svg', svg('<radialGradient id="g"><stop stop-color="#cfd8ff" stop-opacity=".2"/><stop offset=".5" stop-color="#b9c6ff" stop-opacity=".1"/><stop offset="1" stop-color="#b9c6ff" stop-opacity="0"/></radialGradient>'
      + glow + dots(small[:80], 2.6, '#fff', .75) + dots(small[80:], 2.2, '#cfdcff', .6) + dots(band[:90], 2.2, '#fff', .62) + dots(band[90:], 1.6, '#dfe6ff', .55)))

# The moon, almost full, with its dark plains.
write('moon.svg', svg('''
<radialGradient id="g"><stop offset=".36" stop-color="#fff3cf" stop-opacity=".5"/><stop offset=".6" stop-color="#fff3cf" stop-opacity=".16"/><stop offset="1" stop-color="#fff3cf" stop-opacity="0"/></radialGradient>
<radialGradient id="m" cx=".42" cy=".38" r=".7"><stop stop-color="#fffbe9"/><stop offset=".62" stop-color="#fbedc3"/><stop offset="1" stop-color="#e2cf97"/></radialGradient>
<circle cx="100" cy="100" r="100" fill="url(#g)"/><circle cx="100" cy="100" r="40" fill="url(#m)"/>
<g fill="#d9c793" fill-opacity=".62"><path d="M78 80c4-8 14-11 20-7s4 11-2 14-7 10-14 9-8-9-4-16z"/><path d="M104 88c5-4 14-3 17 3s-1 12-7 12-6 8-12 6-7-10-4-14 2-4 6-7z"/><path d="M84 108c5-2 11 1 11 6s-6 8-11 6-6-10 0-12z"/><circle cx="117" cy="117" r="5.5"/><circle cx="73" cy="101" r="4"/><circle cx="103" cy="126" r="4"/></g>
<g fill="#fffdf2" fill-opacity=".8"><circle cx="99" cy="131" r="2"/><circle cx="85" cy="97" r="1.6"/><circle cx="124" cy="83" r="1.8"/></g>'''.replace('\n', ''), 200, 200))

# Earth, for a city on the Moon: day on one side, night on the other.
write('earth.svg', svg('''
<radialGradient id="g"><stop offset=".38" stop-color="#8fd0ff" stop-opacity=".55"/><stop offset=".62" stop-color="#6fb8ff" stop-opacity=".15"/><stop offset="1" stop-color="#6fb8ff" stop-opacity="0"/></radialGradient>
<radialGradient id="o" cx=".4" cy=".36" r=".72"><stop stop-color="#5fb7f5"/><stop offset=".6" stop-color="#2275c4"/><stop offset="1" stop-color="#0d3f82"/></radialGradient>
<linearGradient id="n" x1=".12" y1=".1" x2=".95" y2=".86"><stop offset=".52" stop-color="#050a20" stop-opacity="0"/><stop offset=".78" stop-color="#050a20" stop-opacity=".78"/><stop offset="1" stop-color="#050a20" stop-opacity=".94"/></linearGradient>
<clipPath id="c"><circle cx="100" cy="100" r="42"/></clipPath>
<circle cx="100" cy="100" r="100" fill="url(#g)"/>
<g clip-path="url(#c)"><circle cx="100" cy="100" r="42" fill="url(#o)"/>
<path fill="#a9a05a" d="M82 78c6-4 15-5 21-2 3 1 6 1 9 1l5 8 6 9c-4 1-6 3-8 7l-5 7c-1 5-2 9-6 13s-7 2-8-3l-2-9c-2-4-3-6-3-9l-9-1c-6-1-9-5-8-11 1-5 4-8 8-10z"/>
<path fill="#5d8a45" d="M84 91c7-2 17-1 24 2 4 3 3 7 0 10l-6 7c-4 1-6-1-7-5l-1-6-8-1c-4-1-5-6-2-7z"/>
<path fill="#c7b679" d="M115 76c4-2 9-1 12 2s2 7-1 9-6-1-8-4z"/>
<path fill="#6f9a52" d="M83 66c5-5 13-8 21-7l12 3c3 2 2 4-1 5l-10 1c-3 0-4 3-8 3l-9 1c-4 0-7-3-5-6z"/>
<path fill="#6f9a52" d="M124 110c2-2 4 0 4 3s-2 8-4 7-2-8 0-10z"/>
<g stroke="#fff" stroke-width="4.4" stroke-opacity=".86"><path d="M66 92c7-3 13-1 18-5"/><path d="M70 116c8 3 14-1 21 2"/><path d="M88 134c8 2 14 1 20-2"/><path d="M108 70c6 1 10 0 15 3"/></g>
<g stroke="#fff" stroke-width="2.6" stroke-opacity=".7"><path d="M74 74c4-2 8-2 12-1"/><path d="M100 100c5 1 9-1 13 1"/><path d="M76 126c4 1 7 1 11 0"/></g>
<path fill="#fff" fill-opacity=".9" d="M84 60c9-5 23-5 32 0-9 3-23 3-32 0zM88 141c7 3 17 3 24 0-7-3-17-3-24 0z"/>
<circle cx="100" cy="100" r="42.5" fill="url(#n)"/></g>'''.replace('\n', ''), 200, 200))

# Lights far away in the landscape of each world: x and y in the picture, how far it shines, what color.
FIRE, WARM, COLD, RED, LIME = '#ffb25c', '#ffd98a', '#9fe8ff', '#ff5a4a', '#e6ff7a'
R = random.Random(5)
castle = [(1092, 77), (1085, 100), (1177, 54), (1206, 54), (1176, 77), (1221, 80), (1238, 81), (1254, 80), (1231, 52), (1267, 40), (1282, 56), (1293, 84), (1307, 96), (1344, 92), (1351, 115), (1242, 111), (1134, 86)]
towns = [(x + int(R.gauss(0, 34)), y + int(R.gauss(0, 5)), 5, R.choice([WARM, WARM, '#fff1cf'])) for x, y, n in [(190, 352, 9), (430, 356, 7), (720, 352, 12), (985, 350, 8), (1215, 356, 11), (1455, 350, 8)] for _ in range(n)]
FAR = {
    'egypt': (1600, 237, [(262, 116, 13, FIRE), (344, 122, 15, FIRE), (452, 118, 12, FIRE), (590, 112, 11, FIRE), (818, 126, 12, FIRE), (1012, 104, 13, FIRE), (1204, 106, 14, FIRE), (1228, 108, 10, FIRE), (1396, 110, 12, FIRE)]),
    'roman': (1600, 533, [(1134, 249, 46, '#ff6a3c'), (296, 398, 9, FIRE), (474, 452, 11, FIRE), (650, 424, 8, WARM), (768, 398, 8, WARM), (912, 402, 7, WARM), (1186, 424, 9, WARM), (1338, 432, 9, FIRE), (1420, 402, 8, WARM)]),
    'medieval': (1600, 240, [(x, y, 7, FIRE) for x, y in castle] + [(1161, 126, 13, FIRE), (1198, 126, 13, FIRE), (100, 121, 12, FIRE), (358, 141, 12, FIRE), (660, 138, 12, FIRE), (875, 128, 12, FIRE), (1526, 124, 12, FIRE)]),
    'modern': (1600, 533, towns),
    'green': (1600, 640, [(R.randrange(40, 1560), R.randrange(330, 520), R.choice([7, 8, 10]), LIME) for _ in range(26)]),
    'future': (1600, 533, [(141, 229, 15, RED), (965, 238, 15, RED), (1105, 262, 14, RED), (1437, 231, 15, RED), (92, 262, 9, COLD), (188, 250, 9, COLD), (1152, 304, 9, COLD), (1488, 266, 9, COLD), (147, 268, 8, COLD), (972, 276, 8, COLD), (1112, 296, 8, COLD), (1444, 268, 8, COLD)]),
}
for world, (w, h, lights) in FAR.items():
    colors = sorted({c for *_, c in lights})
    defs = ''.join('<radialGradient id="g%d"><stop stop-color="%s" stop-opacity=".8"/><stop offset=".35" stop-color="%s" stop-opacity=".3"/><stop offset="1" stop-color="%s" stop-opacity="0"/></radialGradient>' % (n, c, c, c) for n, c in enumerate(colors))
    glows = ''.join('<g fill="url(#g%d)">%s</g>' % (n, ''.join('<circle cx="%d" cy="%d" r="%d"/>' % (x, y, r) for x, y, r, c in lights if c == col)) for n, col in enumerate(colors))
    small = [(x, y) for x, y, r, c in lights if r < 40]
    write('far-%s.svg' % world, svg(defs + glows + dots(small, *(3, '#fff') if world == 'future' else (2.4, '#ffe2a6') if world != 'modern' else (2, '#ffe9bd')), w, h))
