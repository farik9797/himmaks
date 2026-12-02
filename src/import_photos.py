"""Готовые фото товаров → сайт. Кладёшь файлы в foto-tovarov/2-gotovye/ (имя начинается с id товара,
любой формат: png/jpg/webp), запускаешь: .venv-img/bin/python src/import_photos.py
Каждый файл: прозрачность → белый, не квадрат → обрезка по центру, 480x480 → site/img/p/<id>.webp."""
import json
import re
from pathlib import Path
from PIL import Image

ROOT = Path(__file__).resolve().parent.parent
INBOX, DST, SIZE = ROOT / "foto-tovarov/2-gotovye", ROOT / "site/img/p", 480
ids = {str(g["id"]) for g in json.loads((ROOT / "src/catalog-satu.json").read_text())}

done = 0
for f in sorted(INBOX.iterdir()):
    m = re.match(r"\d+", f.name)
    if f.name.startswith(".") or not m:
        continue
    if m.group() not in ids:
        print("нет такого товара:", f.name)
        continue
    im = Image.open(f).convert("RGBA")
    im = Image.alpha_composite(Image.new("RGBA", im.size, "white"), im).convert("RGB")
    s = min(im.size)
    im = im.crop(((im.width - s) // 2, (im.height - s) // 2, (im.width + s) // 2, (im.height + s) // 2))
    im.resize((SIZE, SIZE), Image.LANCZOS).save(DST / f"{m.group()}.webp", quality=88)
    print("ок:", f.name)
    done += 1
print(f"заменено {done}. Дальше: python3 src/build.py и выкладка (команда в PROGRESS.md)")
