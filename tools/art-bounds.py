"""Where each world picture's drawing sits inside its transparent square, for build/build.php's art_crop().

Writes build/art-bounds.json: {"egypt/pyramid": [left, top, right, bottom, width / height], ...}, the edges as fractions of the picture,
with a little room kept around the drawing for its shadow. Run it after adding or retaking world pictures:
    python tools/art-bounds.py
"""
import glob, json, os, re
from PIL import Image

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
PAD = 0.03          # room kept around the drawing, as a share of the picture
out = {}
for f in sorted(glob.glob(os.path.join(ROOT, 'public', 'assets', 'worlds', '*', '*-960.webp'))):
    world = os.path.basename(os.path.dirname(f))
    name = re.sub(r'-960\.webp$', '', os.path.basename(f))
    im = Image.open(f)
    if im.mode != 'RGBA':
        continue
    w, h = im.size
    box = im.split()[-1].point(lambda a: 255 if a > 24 else 0).getbbox()
    if not box:
        continue
    l, t, r, b = box[0] / w - PAD, box[1] / h - PAD, box[2] / w + PAD, box[3] / h + PAD
    l, t, r, b = max(0, l), max(0, t), min(1, r), min(1, b)
    if (r - l) * (b - t) > 0.85:   # the drawing already fills the picture: nothing to gain
        continue
    out[f'{world}/{name}'] = [round(l, 4), round(t, 4), round(r, 4), round(b, 4), round(w / h, 4)]
with open(os.path.join(ROOT, 'build', 'art-bounds.json'), 'w', encoding='utf-8', newline='\n') as fh:
    json.dump(out, fh, indent=0, sort_keys=True)
print(len(out), 'pictures with room to crop')
