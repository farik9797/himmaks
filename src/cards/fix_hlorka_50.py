"""Одноразово (10.12.2026): на мешке хлорки 132492249 «25%» -> «50%» (25% снят с производства, слова клиента).
Запускать только на исходной карточке: перерисовывает текст внутри синей плашки."""
from pathlib import Path
from PIL import Image, ImageDraw, ImageFont, ImageFilter
import numpy as np

P = Path(__file__).resolve().parent / "gen/132492249.png"
im = Image.open(P).convert("RGB")
a = np.asarray(im).astype(int)
X0, Y0, X1, Y1 = 220, 555, 515, 645            # плашка с запасом
box = a[Y0:Y1, X0:X1]
white = (box.min(axis=2) > 170)
ys, xs = np.nonzero(white[8:-8, 60:-60]); ys += 8; xs += 60  # текст, без края плашки
tx0, tx1, ty0, ty1 = xs.min() + X0, xs.max() + X0, ys.min() + Y0, ys.max() + Y0
print("текст", tx0, ty0, tx1, ty1)
# фон плашки: стираем белые буквы (маска с запасом) через inpaint
import cv2
m = np.zeros(a.shape[:2], np.uint8)
m[Y0:Y1, X0:X1][white] = 255
m[:, :tx0 - 4] = 0; m[:, tx1 + 5:] = 0; m[:ty0 - 3] = 0; m[ty1 + 4:] = 0
m = cv2.dilate(m, np.ones((7, 7), np.uint8))
bgr = cv2.inpaint(np.ascontiguousarray(a[:, :, ::-1].astype(np.uint8)), m, 6, cv2.INPAINT_TELEA)
im = Image.fromarray(bgr[:, :, ::-1].copy())
# новый текст той же высоты цифр
h = ty1 - ty0
font = ImageFont.truetype("/System/Library/Fonts/Supplemental/Arial Bold.ttf", 10)
for size in range(10, 300):
    f = ImageFont.truetype("/System/Library/Fonts/Supplemental/Arial Bold.ttf", size)
    if f.getbbox("50%")[3] - f.getbbox("50%")[1] >= h: font = f; break
layer = Image.new("L", im.size, 0)
d = ImageDraw.Draw(layer)
bb = font.getbbox("50%")
cx = (tx0 + tx1) / 2
d.text((cx - (bb[2] - bb[0]) / 2 - bb[0], ty0 - bb[1]), "50%", font=font, fill=255)
layer = layer.filter(ImageFilter.GaussianBlur(0.6))
col = tuple(int(v) for v in np.percentile(box[white], 90, axis=0))
im.paste(Image.new("RGB", im.size, col), (0, 0), layer)
im.save(P)
