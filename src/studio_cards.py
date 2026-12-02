"""Единый студийный вид фото товаров: вырезаем товар из фона Satu (rembg, локально, бесплатно),
кладём на светлый фон сайта с мягкой тенью. Запуск: .venv-img/bin/python src/studio_cards.py OUT_DIR [id ...]"""
import sys
from pathlib import Path
from PIL import Image, ImageDraw, ImageFilter
from rembg import new_session, remove

SRC = Path(__file__).parent / "satu-img-orig"
SIZE, FILL = 480, 0.74            # товар занимает ~74% кадра
TOP, BOTTOM = (255, 255, 255), (0xEE, 0xF3, 0xF8)


def background():
    bg = Image.new("RGB", (1, SIZE))
    for y in range(SIZE):
        t = y / (SIZE - 1)
        bg.putpixel((0, y), tuple(round(a + (b - a) * t) for a, b in zip(TOP, BOTTOM)))
    return bg.resize((SIZE, SIZE))


def card(path, session):
    cut = remove(Image.open(path).convert("RGB"), session=session, post_process_mask=True)
    box = cut.getchannel("A").point(lambda a: 255 if a > 24 else 0).getbbox()
    if not box:                    # фото-текстура без предмета: оставляем как есть
        return None
    cut = cut.crop(box)
    k = SIZE * FILL / max(cut.size)
    cut = cut.resize((round(cut.width * k), round(cut.height * k)), Image.LANCZOS)
    x = (SIZE - cut.width) // 2
    y = round(SIZE * 0.5 - cut.height * 0.46)   # чуть выше центра, место под тень
    out = background()
    shadow = Image.new("L", (SIZE, SIZE), 0)
    floor = y + cut.height
    ImageDraw.Draw(shadow).ellipse((x + cut.width * 0.08, floor - 10, x + cut.width * 0.92, floor + 12), fill=90)
    out.paste((60, 75, 95), mask=shadow.filter(ImageFilter.GaussianBlur(9)))
    out.paste(cut, (x, y), cut)
    return out


if __name__ == "__main__":
    dst = Path(sys.argv[1]); dst.mkdir(parents=True, exist_ok=True)
    ids = sys.argv[2:] or [p.stem for p in sorted(SRC.glob("*.webp"))]
    session = new_session("isnet-general-use")
    for i in ids:
        img = card(SRC / f"{i}.webp", session)
        if img: img.save(dst / f"{i}.webp", quality=88)
        print(i, "ok" if img else "пропуск")
