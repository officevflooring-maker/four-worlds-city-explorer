"""The fonts of the City Founder's Kit (public/js/founderskit.js), cut down to the letters it needs.

  uv run --with fonttools python tools/kit-fonts.py

Free fonts (SIL Open Font License; Yellowtail: Apache License 2.0), from the folders of the owner's other projects. The kit
draws its pages with them in the browser and puts them inside the PDF, so they are plain TrueType files: no hints, no
ligatures (each letter stays a letter), kerning kept."""
import os
from fontTools import subset
from fontTools.ttLib import TTFont

P = 'C:/Users/ax707/Projects/'
OUT = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), 'public/assets/founders-kit/fonts')
LATIN = list(range(0x20, 0x7f)) + list(range(0xa0, 0x180)) + [0x2013, 0x2014, 0x2018, 0x2019, 0x201c, 0x201d, 0x2022, 0x2026, 0x2212, 0xd7, 0x2116]
CYRILLIC = list(range(0x400, 0x460)) + [0x490, 0x491]
FONTS = {
    'gloock': ('cityhill-teens-social/brand/fonts/Gloock-Regular.ttf', LATIN),            # headlines
    'cinzel': ('this-generation/_working/pdf/cinzel-700.ttf', LATIN),                      # the charter
    'lora': ('this-generation/_working/pdf/lora-400.ttf', LATIN),                          # reading text
    'lora-italic': ('this-generation/_working/pdf/lora-italic-400.ttf', LATIN),
    'montserrat': ('vision-flooring-website/_working/print/shared/fonts/Montserrat-Bold.ttf', LATIN + CYRILLIC),   # labels, and names the others can't spell
    'yellowtail': ('cityhill-teens-social/brand/fonts/Yellowtail-Regular.ttf', LATIN),     # the postcards
}
for name, (src, chars) in FONTS.items():
    f = TTFont(P + src)
    o = subset.Options()
    o.layout_features = ['kern', 'mark', 'mkmk']
    o.hinting = False
    o.name_IDs = [0, 1, 2, 4, 5, 6, 13, 14]
    o.notdef_outline = True
    s = subset.Subsetter(o)
    s.populate(unicodes=chars)
    s.subset(f)
    to = f'{OUT}/{name}.ttf'
    f.save(to)
    print(name, os.path.getsize(to) // 1024, 'KB', len(f.getGlyphOrder()), 'glyphs')
