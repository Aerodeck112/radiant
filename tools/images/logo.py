"""Generează variantele logoului oficial Radiant Consulting din imaginea primită de la client.

Sursa: tools/images/source/logo-radiant-original.jpg (2920 x 966, fundal alb, 300 dpi),
extrasă din antetul oficial al firmei. Rulare (din rădăcina depozitului): python3 tools/images/logo.py

Rezultate în site/assets/img/:
  logo-radiant.webp                   logoul complet, culorile originale, fundal transparent (pentru fundal deschis)
  logo-radiant-negativ.webp           același logo cu textul în ivoriu (pentru fundal închis: antet, subsol, admin)
  marca-radiant-360/560/880.webp      doar marca (cercul cu raze și R), transparentă
  marca-radiant-masca.webp            doar forma mărcii (alb pe transparent), pentru măștile CSS ale luminii
  logo-radiant-email.png              logoul pe fundal alb, pentru antetul e-mailurilor
  favicon-16/32/48.png, favicon.ico, apple-touch-icon.png, icon-192.png, icon-512.png, logo-512.png
Culorile și forma logoului nu se modifică; varianta negativă schimbă doar culoarea textului.
"""
import os
import numpy as np
from PIL import Image

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..'))
SRC = os.path.join(ROOT, 'tools', 'images', 'source', 'logo-radiant-original.jpg')
OUT = os.path.join(ROOT, 'site', 'assets', 'img')
IVORY = (246, 242, 233)
CARBON = (13, 14, 16)
MARK_END = 1000      # coloana după care începe textul (marca: 0–966, text: de la 1138)

rgb = np.asarray(Image.open(SRC).convert('RGB')).astype(np.float32)
h, w, _ = rgb.shape

# Fundal alb → transparent. Pixelii închiși rămân opaci; marginile netezite se „scot” de pe alb,
# ca logoul să arate la fel și pe fundal închis (fără halou alb).
mn = rgb.min(axis=2)
alpha = np.clip((250.0 - mn) / (250.0 - 200.0), 0, 1)
safe = np.maximum(alpha, 1e-3)[..., None]
color = np.clip((rgb - (1 - alpha[..., None]) * 255.0) / safe, 0, 255)
rgba = np.dstack([color, alpha * 255]).astype(np.uint8)
full = Image.fromarray(rgba, 'RGBA')


def trim(im, pad=0):
    box = im.getchannel('A').point(lambda a: 255 if a > 8 else 0).getbbox()
    im = im.crop(box)
    if pad:
        c = Image.new('RGBA', (im.width + 2 * pad, im.height + 2 * pad), (0, 0, 0, 0))
        c.paste(im, (pad, pad))
        im = c
    return im


def save(im, name, height):
    # Logoul apare la cel mult 60 px înălțime (subsol); 120 px acoperă ecranele 2x.
    im = im.resize((round(im.width * height / im.height), height), Image.LANCZOS)
    im.save(os.path.join(OUT, name + '.webp'), 'WEBP', quality=84, method=6, alpha_quality=70)
    return im


logo = trim(full)
# Negativ: doar textul devine ivoriu; marca rămâne neschimbată
neg = np.asarray(logo).copy()
neg[:, MARK_END:, :3] = IVORY
negative = Image.fromarray(neg, 'RGBA')
mark = trim(full.crop((0, 0, MARK_END, h)))
side = max(mark.size)
sq = Image.new('RGBA', (side, side), (0, 0, 0, 0))
sq.paste(mark, ((side - mark.width) // 2, (side - mark.height) // 2))
mark = sq

save(logo, 'logo-radiant', 120)
save(negative, 'logo-radiant-negativ', 120)
# Marca pentru pagini (pe telefon ~180 px, pe desktop până la 520 px): trei mărimi WebP pentru srcset.
# Razele cu degradeuri fine se comprimă greu; 72 e calitatea la care diferența nu se vede.
for px in (360, 560, 880):
    mark.resize((px, px), Image.LANCZOS).save(os.path.join(OUT, f'marca-radiant-{px}.webp'), 'WEBP', quality=72, method=6, alpha_quality=80)
# Masca pentru lumina de peste marcă: contează doar transparența, deci culoarea e albă uniformă (fișier mic)
mk = mark.resize((400, 400), Image.LANCZOS)
white = Image.new('RGBA', mk.size, (255, 255, 255, 0))
white.putalpha(mk.getchannel('A'))
white.save(os.path.join(OUT, 'marca-radiant-masca.webp'), 'WEBP', quality=30, method=6, alpha_quality=50)

# E-mail: PNG pe alb (clienții de e-mail nu afișează WebP), 2x pentru 240 px lățime
mail = Image.new('RGB', logo.size, (255, 255, 255))
mail.paste(logo, mask=logo.getchannel('A'))
mail = mail.resize((480, round(480 * logo.height / logo.width)), Image.LANCZOS)
mail.quantize(colors=128, method=Image.Quantize.MEDIANCUT).save(os.path.join(OUT, 'logo-radiant-email.png'), optimize=True)


def icon(size, pad_ratio, bg):
    c = Image.new('RGBA', (size, size), bg + (255,) if bg else (0, 0, 0, 0))
    inner = round(size * (1 - 2 * pad_ratio))
    m = mark.resize((inner, inner), Image.LANCZOS)
    c.alpha_composite(m, ((size - inner) // 2, (size - inner) // 2))
    return c


# Iconițe: marca pe ivoriu (rămâne lizibilă în file și pe ecranul telefonului, inclusiv în modul întunecat)
for s in (16, 32, 48):
    icon(s, 0.02, None).save(os.path.join(OUT, f'favicon-{s}.png'), optimize=True)
icon(48, 0.02, None).save(os.path.join(ROOT, 'site', 'favicon.ico'), sizes=[(16, 16), (32, 32), (48, 48)])
icon(180, 0.1, IVORY).convert('RGB').save(os.path.join(OUT, 'apple-touch-icon.png'), optimize=True)
icon(192, 0.1, IVORY).save(os.path.join(OUT, 'icon-192.png'), optimize=True)
icon(512, 0.1, IVORY).save(os.path.join(OUT, 'icon-512.png'), optimize=True)
lg = Image.new('RGBA', (512, 512), (255, 255, 255, 255))
l2 = logo.resize((472, round(472 * logo.height / logo.width)), Image.LANCZOS)
lg.alpha_composite(l2, (20, (512 - l2.height) // 2))
lg.convert('RGB').save(os.path.join(OUT, 'logo-512.png'), optimize=True)

for f in sorted(os.listdir(OUT)):
    if f.startswith(('logo', 'marca', 'favicon', 'icon', 'apple')):
        print(f, os.path.getsize(os.path.join(OUT, f)) // 1024, 'KB')
