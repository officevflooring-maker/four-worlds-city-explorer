"""Makes the sharing picture (1200 x 630) of each people page: everyone of that world side by side in front of its horizon, in the
style of tools/make-og.sh. Writes public/assets/og/{world}/people.jpg. Run it again after a change to the people pictures.
Needs Python with Pillow, php, and Georgia Bold (Windows).
Usage: python tools/make-og-people.py [world]
"""
import json
import os
import subprocess
import sys

from PIL import Image, ImageDraw, ImageFilter, ImageFont

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
ASSETS = os.path.join(ROOT, 'public', 'assets')
SKY = {'roman': '#f3e2d6', 'modern': '#dde6f3', 'green': '#dfecd9', 'future': '#d7e9ec', 'egypt': '#f1e3c8', 'heaven': '#e9e5f5', 'medieval': '#f3e1e4'}
W, H, FEET, EDGE = 1200, 630, 606, 26   # the feet's line, and the free space at both sides
FONT = 'C:/Windows/Fonts/georgiab.ttf'

data = json.loads(subprocess.run(
    ['php', '-r', "require 'config.php'; require 'data.php'; require 'people.php'; echo json_encode(['site' => SITE_NAME, 'scale' => PEOPLE_SCALE, 'size' => PEOPLE_SIZE,"
     " 'title' => array_map(fn($p) => $p[0], $PEOPLE_INTRO), 'people' => array_map('array_keys', $PEOPLE)]);"],
    cwd=os.path.join(ROOT, 'build'), capture_output=True, text=True, encoding='utf-8', check=True).stdout)


def seen(im):
    """The part of a picture that can be seen."""
    return im.crop(im.getchannel('A').point(lambda a: 255 if a > 40 else 0).getbbox())


for world, files in data['people'].items():
    if len(sys.argv) > 1 and sys.argv[1] != world:
        continue
    card = Image.new('RGBA', (W, H), SKY[world])
    land = Image.open(os.path.join(ASSETS, f'worlds/{world}/horizon-1600.webp')).convert('RGBA')
    land = seen(land.resize((W, round(W * land.height / land.width)), Image.LANCZOS))
    card.alpha_composite(land, ((W - land.width) // 2, H - land.height + 6))
    # as tall as fits: neighbors may touch, but nobody disappears behind another or over the edge
    for tall in range(345, 200, -5):
        people = []
        for name in files:
            px = round(tall * data['scale'].get(world, 1) * data['size'].get(f'{world}/{name}', 1))
            people.append(seen(Image.open(os.path.join(ASSETS, f'worlds/{world}/{name}-512.webp')).convert('RGBA').resize((px, px), Image.LANCZOS)))
        free = W - 2 * EDGE - sum(im.width for im in people)
        if free / (len(people) - 1) > -.13 * W / len(people):
            break
    x = EDGE
    shade = Image.new('RGBA', (W, H), (30, 24, 12, 0))
    spots = []
    for im in people:
        spots.append((round(x), FEET - im.height))
        ImageDraw.Draw(shade).ellipse((x + im.width * .2, FEET - 16, x + im.width * .9, FEET + 8), fill=(30, 24, 12, 105))
        x += im.width + free / (len(people) - 1)
    card.alpha_composite(shade.filter(ImageFilter.GaussianBlur(6)))
    for im, at in zip(people, spots):
        card.alpha_composite(im, at)
    draw = ImageDraw.Draw(card)
    draw.text((W / 2, 86), data['site'], '#23396b', ImageFont.truetype(FONT, 34), 'mm')
    draw.text((W / 2, 160), data['title'][world], '#17202b', ImageFont.truetype(FONT, 66), 'mm')
    out = os.path.join(ASSETS, 'og', world, 'people.jpg')
    card.convert('RGB').save(out, quality=84, optimize=True, progressive=True)
    print(f'{world}/people.jpg', tall, round(free / (len(people) - 1)), os.path.getsize(out) // 1024, 'KB')
