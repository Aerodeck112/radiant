"""Compune, pentru paginile-cheie, o planșă cu cele 4 lățimi (360 / 390 / 768 / 1440) una lângă alta.
Capturile complete (docs/screenshots/e2e/vizual/) nu intră în git; planșele (docs/screenshots/vizual-*.png) da.
Rulare după traseul 9: python3 tests/e2e/planse-vizuale.py"""
import os
from PIL import Image, ImageDraw, ImageFont

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..'))
SRC = os.path.join(ROOT, 'docs', 'screenshots', 'e2e', 'vizual')
OUT = os.path.join(ROOT, 'docs', 'screenshots')
PAGES = {'acasa': 'Prima pagină', 'radar-rezultat': 'Rezultatul Radarului', 'solicita-oferta': 'Cererea de ofertă',
         'admin-solicitari': 'Admin: solicitări', 'admin-contacte': 'Admin: lista CRM', 'admin-contacte-id': 'Admin: fișa contactului'}
WIDTHS = [360, 390, 768, 1440]
TOP = 1500   # px din partea de sus a fiecărei capturi
H = 820      # înălțimea fiecărei coloane în planșă
try:
    font = ImageFont.truetype('/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf', 18)
except OSError:
    font = ImageFont.load_default()
for key, title in PAGES.items():
    cols = []
    for w in WIDTHS:
        f = os.path.join(SRC, f'{key}-{w}.png')
        if not os.path.exists(f):
            continue
        im = Image.open(f).convert('RGB')
        im = im.crop((0, 0, im.width, min(im.height, int(TOP * im.width / max(w, 1)) if w > 800 else TOP)))
        s = H / im.height
        cols.append((w, im.resize((max(1, int(im.width * s)), H), Image.LANCZOS)))
    if not cols:
        continue
    gap, head = 24, 78
    sheet = Image.new('RGB', (sum(c.width for _, c in cols) + gap * (len(cols) + 1), H + head + gap), (236, 232, 224))
    d = ImageDraw.Draw(sheet)
    d.text((gap, 12), title, fill=(23, 24, 27), font=font)
    x = gap
    for w, c in cols:
        d.text((x, 46), f'{w}px', fill=(90, 92, 98), font=font)
        sheet.paste(c, (x, head))
        x += c.width + gap
    out = os.path.join(OUT, f'vizual-{key}.png')
    sheet.quantize(colors=128, method=Image.Quantize.FASTOCTREE).save(out, optimize=True)
    print(out, os.path.getsize(out) // 1024, 'KB')
