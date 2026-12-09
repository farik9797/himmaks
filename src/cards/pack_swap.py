import sys
from pathlib import Path
import numpy as np, cv2
from PIL import Image, ImageDraw, ImageFilter
from rembg import remove, new_session
S = Path(sys.argv[1]); R = Path(sys.argv[2]); OUT = S / "out"; OUT.mkdir(exist_ok=True)
sess = new_session("isnet-general-use")
def solid(im, orig):
    """Непрозрачная вырезка: цвет из исходного фото, альфа > 40, дыры внутри силуэта закрыты."""
    a = np.array(im.split()[-1]); im = orig.convert("RGB").convert("RGBA"); m = (a > 40).astype(np.uint8) * 255
    ff = m.copy(); h, w = m.shape; mask = np.zeros((h + 2, w + 2), np.uint8)
    cv2.floodFill(ff, mask, (0, 0), 255); holes = cv2.bitwise_not(ff); m = m | holes
    m = cv2.GaussianBlur(m, (3, 3), 0); im.putalpha(Image.fromarray(m)); return im.crop(im.getbbox())
def erase(card, box, mode="rembg"):
    """Стираем старый товар: маска rembg внутри рамки, расширенная, и inpaint по фону."""
    rgb = card.convert("RGB"); x0, y0, x1, y1 = box
    m = np.zeros((rgb.height, rgb.width), np.uint8)
    if mode == "box":  # белый флакон на белом фоне rembg не видит: стираем всю рамку
        m[y0:y1, x0:x1] = 255
    else:
        crop = np.array(remove(rgb.crop(box), session=sess, only_mask=True))
        m[y0:y1, x0:x1] = (crop > 40).astype(np.uint8) * 255
    m = cv2.dilate(m, np.ones((15, 15), np.uint8), iterations=2)
    # плашка с названием (тёмно-синяя, верх-лево) не должна протекать в заливку: стираем и её, потом возвращаем
    a = np.array(rgb).astype(int); r, g, b = a[..., 0], a[..., 1], a[..., 2]
    plate = ((b > r + 50) & (b > g + 30) & (r < 70) & (b < 170)).astype(np.uint8) * 255  # #1b2f7a, не бассейн
    plate[rgb.height // 2:, :] = 0
    plate = cv2.morphologyEx(plate, cv2.MORPH_CLOSE, np.ones((25, 25), np.uint8))
    n, lab, st, _ = cv2.connectedComponentsWithStats(plate)
    big = max(range(1, n), key=lambda i: st[i, cv2.CC_STAT_AREA]) if n > 1 else 0
    pm = np.zeros_like(plate)
    if big:  # плашка: пиксели компоненты с закрытыми дырами (белый текст и подзаголовок внутри)
        pm[lab == big] = 255; ff = pm.copy(); fm = np.zeros((pm.shape[0] + 2, pm.shape[1] + 2), np.uint8)
        cv2.floodFill(ff, fm, (pm.shape[1] - 1, pm.shape[0] - 1), 255); pm |= cv2.bitwise_not(ff)
    out = cv2.inpaint(cv2.cvtColor(np.array(rgb), cv2.COLOR_RGB2BGR), m | cv2.dilate(pm, np.ones((9, 9), np.uint8)), 25, cv2.INPAINT_TELEA)
    out = Image.fromarray(cv2.cvtColor(out, cv2.COLOR_BGR2RGB))
    keep = cv2.dilate(pm, np.ones((9, 9), np.uint8))  # оригинал плашки с краем
    out.paste(rgb, (0, 0), Image.fromarray(keep))
    return out.convert("RGBA")
def place(card, prod, cx, base, h, sh=0.35):
    w = round(prod.width * h / prod.height); p = prod.resize((w, h), Image.LANCZOS); x, y = round(cx - w / 2), base - h
    shadow = Image.new("L", card.size, 0)
    ImageDraw.Draw(shadow).ellipse([x + w*0.04, base - h*0.035, x + w*0.96, base + h*0.04], fill=int(255*sh))
    shadow = shadow.filter(ImageFilter.GaussianBlur(h*0.035))
    card = Image.composite(Image.new("RGBA", card.size, (40, 50, 70, 255)), card, shadow)
    card.alpha_composite(p, (x, y)); return card
# (артикул, фото клиента, рамка старого товара x0,y0,x1,y1, центр x, низ, высота нового) — пиксели 1024
JOBS = [("96314066", "image7", (470, 230, 940, 890), 700, 875, 600),
        ("96314082", "image9", (495, 290, 930, 870), 710, 860, 560),
        ("96314089", "image16", (380, 305, 985, 905), 645, 890, 540, "box"),
        ("96314083", "image11", (440, 235, 935, 905), 680, 900, 660, "box"),
        ("96314084", "image13", (485, 60, 795, 935), 640, 925, 850, "box"),
        ("96314085", "image12", (495, 200, 865, 890), 680, 885, 660, "box"),
        ("96314086", "image14", (515, 90, 800, 900), 660, 890, 780, "box")]
only = set(sys.argv[3:])
for sku, n, box, cx, base, h, *mode in JOBS:
    if only and sku not in only: continue
    card = erase(Image.open(R / f"src/cards/gen/{sku}.png").convert("RGBA"), box, *mode)
    card.convert("RGB").save(OUT / f"{sku}-clean.png")
    orig = Image.open(next((S / "pravka/media").glob(n + ".*")))
    prod = solid(Image.open(S / "cut" / f"{n}.png").convert("RGBA"), orig)
    place(card, prod, cx, base, h).convert("RGB").save(OUT / f"{sku}.png")
