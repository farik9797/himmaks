"""Горка кристаллов внизу карточки -> та же горка из вещества с фото клиента (порошок).
Силуэт берётся со старой горки и сглаживается, внутри — текстура с фото клиента.
uv run -q --with pillow --with opencv-python-headless --with numpy python src/cards/pile_swap.py
Перезаписывает исходники карточек; запускать один раз на исходной карточке."""
import numpy as np, cv2
from PIL import Image
D = __file__.rsplit('/', 1)[0] + '/'
# card, фото, crop фото, многоугольники вокруг старой горки и рассыпанных кристаллов (доли), вещество
JOBS = [
    ("gen/105420518.png", "client-photos/105420518-zhelezo.png", (60, 60, 340, 640),
     [[(0.40, 0.99), (0.70, 0.64), (1.0, 0.84), (1.0, 1.0)], [(0.30, 0.885), (0.62, 0.885), (0.62, 1.0), (0.30, 1.0)]], "iron"),
    ("96314071.webp", "client-photos/96314071-med.jpeg", (380, 280, 960, 1100),
     [[(0.22, 0.955), (0.60, 0.65), (1.0, 0.80), (1.0, 0.955)], [(0.64, 0.64), (0.78, 0.64), (0.78, 0.72), (0.64, 0.72)], [(0.10, 0.885), (0.40, 0.885), (0.40, 0.97), (0.10, 0.97)]], "copper"),
]

def colour(img, kind):
    hsv = cv2.cvtColor(img, cv2.COLOR_RGB2HSV).astype(int)
    H, Sa, V = hsv[..., 0], hsv[..., 1], hsv[..., 2]
    if kind == "iron": return (H > 60) & (H < 102) & (Sa > 30)
    # медь: яркие голубые кристаллы и блики; тёмно-синюю полосу мешка не берём
    return (H > 90) & (H < 112) & (((Sa > 90) & (V > 150)) | ((Sa > 35) & (V > 215)))

for card, photo, crop, polys, kind in JOBS:
    img = np.array(Image.open(D + card).convert("RGB")); h, w = img.shape[:2]
    reg = np.zeros((h, w), np.uint8)
    for p in polys: cv2.fillPoly(reg, [np.array([(x*w, y*h) for x, y in p], np.int32)], 1)
    om = (colour(img, kind) & reg.astype(bool)).astype(np.uint8)
    if kind == "iron":  # бледные кристаллы на полу тоже часть горки
        hv = cv2.cvtColor(img, cv2.COLOR_RGB2HSV).astype(int)
        pale = (hv[..., 0] > 60) & (hv[..., 0] < 100) & (hv[..., 1] > 12) & (hv[..., 2] > 110)
        pale[:int(0.86*h)] = False
        om = om | (pale & reg.astype(bool)).astype(np.uint8)
    # горка — самая большая компонента после закрытия; силуэт: верх и низ по столбцам, сглаженные
    cl = cv2.morphologyEx(om, cv2.MORPH_CLOSE, np.ones((25, 25), np.uint8))
    n, lab, st, _ = cv2.connectedComponentsWithStats(cl)
    pile = lab == 1 + np.argmax(st[1:, cv2.CC_STAT_AREA])
    # силуэт старой горки: верх по столбцам с запасом (минимум в окне), затем сглаживание
    cols = np.where(pile.any(0))[0]; x0, x1 = cols[0], cols[-1]
    top = np.zeros(x1 - x0 + 1); bot = np.zeros(x1 - x0 + 1)
    for x in cols: ys = np.where(pile[:, x])[0]; top[x - x0], bot[x - x0] = ys[0], ys[-1]
    k = max(9, (x1 - x0)//25)
    mn = np.array([top[max(0, i - k//2):i + k//2 + 1].min() for i in range(len(top))]) - 3
    sm = lambda v: np.convolve(np.pad(v, k, mode="edge"), np.ones(k)/k, "same")[k:-k]
    t, b = sm(mn), sm(bot)
    # плавный холм (гаусс) по пику и ширине старой горки; верх = выше из двух, без уступов
    hg = b - t; pk = int(np.argmax(sm(hg))); Hm = hg.max()*1.03
    on = np.where(hg > 0.04*hg.max())[0]
    xs = np.arange(len(t)); half = np.where(xs < pk, max(pk - on[0], 1), max(on[-1] - pk, 1))
    t = np.minimum(t, b.max() - Hm*np.exp(-(2.0*(xs - pk)/half)**2))
    t = sm(t)
    yy = np.arange(h)[:, None]
    m = np.zeros((h, w), np.float32)
    m[:, x0:x1+1] = ((yy >= t[None]) & (yy <= b[None] + 2)).astype(np.float32)
    m = cv2.GaussianBlur(m, (0, 0), 1.3)
    shadow = np.zeros((h, w), np.float32)
    # рассыпанные кристаллы вне новой горки — убрать
    # бледные кристаллы у края горки: в полосе 40 px вокруг неё берём и слабый цвет
    hsv = cv2.cvtColor(img, cv2.COLOR_RGB2HSV).astype(int)
    lo = ((hsv[..., 0] > 55) & (hsv[..., 0] < 112) & (hsv[..., 1] > 18)).astype(np.uint8)
    band = cv2.dilate((m > 0.5).astype(np.uint8), np.ones((81, 81), np.uint8)) & reg
    if kind == "copper": om = om | (lo & band)
    else:  # железо: бледный бирюзовый налёт старых кристаллов только на полу, ниже мешка
        pale = (hsv[..., 0] > 60) & (hsv[..., 0] < 100) & (hsv[..., 1] > 12) & (hsv[..., 2] > 110)
        floor = np.zeros((h, w), bool); floor[int(0.86*h):] = True
        om = om | (pale & band.astype(bool) & floor).astype(np.uint8)
    rest = cv2.dilate(om, np.ones((11, 11), np.uint8)); rest[m > 0.5] = 0
    img = cv2.inpaint(img, rest, 5, cv2.INPAINT_TELEA)
    img = (img*(1 - shadow[..., None])).astype(np.uint8)
    # текстура и объём
    bw, by = x1 - x0 + 1, int(np.nanmin(t)); bh = int(np.nanmax(b)) - by + 1
    ph = Image.open(D + photo).convert("RGB").crop(crop)
    sc = max(bw / ph.width, bh / ph.height)
    ph = np.array(ph.resize((int(ph.width*sc) + 1, int(ph.height*sc) + 1), Image.LANCZOS))[:bh, :bw].astype(np.float32)
    tex = np.zeros((h, w, 3), np.float32); hh = min(bh, h - by); tex[by:by+hh, x0:x0+bw] = ph[:hh]
    u = (np.arange(w)[None] - (x0 + x1) / 2) / (bw / 2)
    rel = np.clip((yy - by) / bh, 0, 1)
    shade = np.clip(1.06 - 0.10*rel - 0.14*u**2 - 0.05*u, 0.75, 1.1)
    a = m[..., None]
    out = img*(1 - a) + np.clip(tex*shade[..., None], 0, 255)*a
    Image.fromarray(out.astype(np.uint8)).save(D + card, **({"lossless": True} if card.endswith(".webp") else {}))
    print(card, "горка", x0, by, bw, bh)
