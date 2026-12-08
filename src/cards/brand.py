"""Карточки товаров → site/img: квадрат, логотип ХИММАКС на белой плашке слева внизу.
uv run --with pillow python src/cards/brand.py"""
from pathlib import Path
from PIL import Image, ImageChops, ImageDraw, ImageFilter, ImageOps

R = Path(__file__).resolve().parents[2]
OUT = R / "site/img/p"
DUP = {"96314097": "122706142", "101996402": "102030217", "106106349": "106106342",
       "96314098": "96314061", "105419207": "105419299"}

logo = Image.open(R / "site/img/logo.webp").convert("RGB")
logo = logo.crop(ImageChops.difference(logo, Image.new("RGB", logo.size, "white")).point(lambda v: 255 if v > 24 else 0).getbbox())


def brand(im, S=1024):
    im = ImageOps.fit(im.convert("RGB"), (S, S), Image.LANCZOS)
    lw = int(S * 0.17); lg = logo.resize((lw, round(logo.height * lw / logo.width)), Image.LANCZOS)
    pad, m = int(S * 0.016), int(S * 0.03)
    bw, bh = lw + 2 * pad, lg.height + 2 * pad
    x, y = m, S - m - bh
    sh = Image.new("L", (S, S), 0)
    ImageDraw.Draw(sh).rounded_rectangle((x, y + 4, x + bw, y + bh + 4), int(S * 0.02), fill=90)
    im.paste((0, 0, 0), mask=sh.filter(ImageFilter.GaussianBlur(8)))
    ImageDraw.Draw(im).rounded_rectangle((x, y, x + bw, y + bh), int(S * 0.02), fill="white")
    im.paste(lg, (x + pad, y + pad))
    return im


def on_label(im, box, m=12):
    """Логотип на пустую этикетку товара: box — этикетка в координатах исходника."""
    x0, y0, x1, y1 = box
    w = x1 - x0 - 2 * m
    lg = logo.resize((w, round(logo.height * w / logo.width)), Image.LANCZOS)
    x, y = x0 + m, y0 + (y1 - y0 - lg.height) // 2
    area = im.crop((x, y, x + lg.width, y + lg.height))
    im.paste(ImageChops.multiply(area, lg), (x, y))  # белый фон логотипа = цвет этикетки
    return im


LABELS = {"gipohlorit-natriya": (503, 560, 673, 720)}  # этикетка на src/cards/gen/gipohlorit-natriya.png


if __name__ == "__main__":
    src = {p.stem: p for p in (R / "src/cards/gen").glob("*.png")} | {p.stem: p for p in (R / "src/cards").glob("*.webp")}
    src |= {k: src[v] for k, v in DUP.items()}
    gip = src.pop("gipohlorit-natriya")
    for sku, p in sorted(src.items()):
        brand(Image.open(p)).resize((480, 480), Image.LANCZOS).save(OUT / f"{sku}.webp", "WEBP", quality=82, method=6)
    g = brand(on_label(Image.open(gip).convert("RGB"), LABELS["gipohlorit-natriya"]))
    for w in (480, 800, 1024):
        gw = g.resize((w, w), Image.LANCZOS)
        gw.save(R / f"site/img/gipohlorit-natriya-karta-{w}.webp", "WEBP", quality=82, method=6)
        gw.save(R / f"site/img/gipohlorit-natriya-karta-{w}.avif", "AVIF", quality=60)
    assert all(Image.open(OUT / f"{s}.webp").size == (480, 480) for s in src)
    print(len(src), "+ гипохлорит")
