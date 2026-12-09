# Разовая правка 09.12: бледный клин у левого края горки на gen/105420518.png закрашен полом (клон 210 px левее). Уже применено.
import sys, numpy as np, cv2
from PIL import Image
p = sys.argv[1]
img = np.array(Image.open(p).convert("RGB")).astype(np.float32)
hsv = cv2.cvtColor(img.astype(np.uint8), cv2.COLOR_RGB2HSV).astype(int)
green = ((hsv[..., 0] > 30) & (hsv[..., 0] < 60) & (hsv[..., 1] > 45)).astype(np.uint8)
n, lab, st, _ = cv2.connectedComponentsWithStats(green)
mound = (lab == 1 + np.argmax(st[1:, cv2.CC_STAT_AREA])).astype(np.uint8)
mound = cv2.morphologyEx(mound, cv2.MORPH_CLOSE, np.ones((9, 9), np.uint8))
R = np.zeros(mound.shape, np.float32); R[900:1024, 395:600] = 1
R[cv2.dilate(mound, np.ones((3, 3), np.uint8)) > 0] = 0
src = np.roll(img, 210, axis=1)  # пол на 210 px левее, те же строки
a = cv2.GaussianBlur(R, (0, 0), 3)[..., None]
a[mound[..., None] > 0] = 0
out = img*(1 - a) + src*a
Image.fromarray(out.clip(0, 255).astype(np.uint8)).save(p)
