import sys
from pathlib import Path
from PIL import Image, ImageDraw, ImageFilter, ImageOps
S = Path(sys.argv[1]); R = Path(sys.argv[2]); OUT = S / "out"; OUT.mkdir(exist_ok=True)
def cut(n, crop=None):
    im = Image.open(S / "cut" / f"{n}.png").convert("RGBA")
    if crop: im = im.crop((int(crop[0]*im.width), 0, int(crop[1]*im.width), im.height))
    return im.crop(im.getbbox())
def place(card, prod, cx, base, h, sh=0.35):
    w = round(prod.width * h / prod.height); p = prod.resize((w, h), Image.LANCZOS)
    x, y = round(cx - w / 2), base - h
    # тень под предметом
    shadow = Image.new("L", card.size, 0); d = ImageDraw.Draw(shadow)
    d.ellipse([x + w*0.05, base - h*0.04, x + w*0.95, base + h*0.05], fill=int(255*sh))
    shadow = shadow.filter(ImageFilter.GaussianBlur(h*0.04))
    card = Image.composite(Image.new("RGBA", card.size, (40, 50, 70, 255)), card, shadow)
    card.alpha_composite(p, (x, y)); return card
# (артикул, исходник, вырезка, обрезка по ширине, центр x, низ, высота) — координаты в пикселях 1024
JOBS = [
    ("96314066", "image7", None, 690, 870, 650),
    ("96314082", "image9", None, 700, 860, 600),
    ("96314089", "image16", None, 640, 885, 600),
    ("96314083", "image11", None, 620, 900, 660),
    ("96314084", "image13", None, 755, 925, 860),
    ("96314085", "image12", None, 640, 885, 700),
    ("96314086", "image14", None, 655, 885, 790),
]
for sku, n, crop, cx, base, h in JOBS:
    card = Image.open(R / f"src/cards/gen/{sku}.png").convert("RGBA")
    place(card, cut(n, crop), cx, base, h).convert("RGB").save(OUT / f"{sku}.png")
# круглые вставки: подбираем окружность по белому кольцу вокруг оценки
def fit(im, cx, cy, r):
    g = ImageOps.grayscale(im).load(); best = None
    import math
    for dx in range(-30, 31, 3):
        for dy in range(-30, 31, 3):
            for dr in range(-30, 31, 3):
                X, Y, RR = cx+dx, cy+dy, r+dr; s = 0
                for k in range(120):
                    a = k * math.pi / 60; px, py = int(X + RR*math.cos(a)), int(Y + RR*math.sin(a))
                    if 0 <= px < im.width and 0 <= py < im.height: s += g[px, py] > 225
                if not best or s > best[0]: best = (s, X, Y, RR)
    return best
for sku, src, photo, est in [("96314071", R / "src/cards/96314071.webp", "image2.jpeg", (1035, 596, 190)),
                             ("105420518", R / "src/cards/gen/105420518.png", "image4.png", (832, 205, 160))]:
    card = Image.open(src).convert("RGBA"); s, X, Y, RR = fit(card, *est); print(sku, s, X, Y, RR)
    inner = RR - max(6, RR // 18)  # внутри белого кольца
    ph = Image.open(S / "pravka/media" / photo).convert("RGB")
    ph = ImageOps.fit(ph, (2*inner, 2*inner), Image.LANCZOS)
    m = Image.new("L", ph.size, 0); ImageDraw.Draw(m).ellipse([0, 0, 2*inner-1, 2*inner-1], fill=255)
    card.paste(ph, (X - inner, Y - inner), m.filter(ImageFilter.GaussianBlur(1)))
    card.convert("RGB").save(OUT / f"{sku}.png")
