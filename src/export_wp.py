#!/usr/bin/env python3
"""Экспорт генератора в WordPress-тему ХИММАКС.

Запуск: python3 src/export_wp.py
Пишет в wp/theme/himmaks/data/:
  pages/<key>-<lang>.html  готовые страницы (главная, о компании, доставка...) с абсолютными ссылками;
                           на главной вместо баннеров метка <!--HM:BANNERS-->
  chrome.json              куски для динамических страниц (шапка, подвал, форма, CTA) с метками @@...@@
  ui.json                  строки интерфейса, группы, назначения, фасовки, адреса страниц
  icons.json               SVG-иконки (как icon() в build.py)
и в wp/import/: products.json, banners.json — данные для одноразового импорта в WooCommerce.
Вёрстка остаётся в build.py: поправил там — запусти экспорт и залей тему.
"""
import json, re, sys
from pathlib import Path
from urllib.parse import urljoin

sys.path.insert(0, str(Path(__file__).resolve().parent))
import build as B

B.PREVIEW = False          # рабочий сайт: без noindex, образцов и пометок «ждёт проверки»
B.SITE_BASE = "/"
B.ARTICLES = True        # «Статьи» на WordPress: пункт меню и ссылка в подвале
OUT = B.ROOT / "wp" / "theme" / "himmaks" / "data"
IMP = B.ROOT / "wp" / "import"
ATTR = re.compile(r'(\s(?:href|src|action|data-src|poster|data-kz-href|data-kz-action)=")([^"]*)"')
SRCSET = re.compile(r'(\ssrcset=")([^"]*)"')


def absolute(html_, here):
    """Относительные ссылки страницы -> от корня сайта (/catalog/...), как они будут на himmaks.kz."""
    base = "/" + here

    def fix(u):
        if not u:  # пустая ссылка = эта же страница (логотип и RU на главной)
            return base
        return u if re.match(r"(https?:|/|#|mailto:|tel:|data:|@@)", u) else urljoin(base, u)

    html_ = ATTR.sub(lambda m: f'{m.group(1)}{fix(m.group(2))}"', html_)
    html_ = SRCSET.sub(lambda m: m.group(1) + ", ".join(
        " ".join([fix(p.split()[0])] + p.split()[1:]) for p in m.group(2).split(",")) + '"', html_)
    return html_


THEME = "/wp-content/themes/himmaks/"


def theme_paths(html_):
    """/assets/ и /img/ сайта лежат в папке темы."""
    html_ = re.sub(r'(?<=[\s"(,])/(assets|img)/', THEME + r"\1/", html_)
    return html_.replace(B.DOMAIN + "/img/", B.DOMAIN + THEME + "img/")


def thanks_fix(html_, L, U):
    # в quote_dialog путь «Спасибо» относительный внутри JS-строки: делаем абсолютным
    html_ = re.sub(r'window\.HM_THANKS="[^"]*"', f'window.HM_THANKS="/{U["thanks"][L]}"', html_)
    return theme_paths(html_)


def main():
    p = json.loads((B.SRC / "product.json").read_text())
    U = B.urls(p)
    p["_urls"] = U["product"]
    goods = B.load_goods(p)
    (OUT / "pages").mkdir(parents=True, exist_ok=True)
    IMP.mkdir(parents=True, exist_ok=True)

    # 1. Готовые страницы. Баннеры главной рисует PHP из настроек сайта.
    real_slider = B.banner_slider
    B.banner_slider = lambda *a, **k: "<!--HM:BANNERS-->"
    pages = {
        "home": lambda L: B.render_home(L, p, goods, U), "about": lambda L: B.render_about(L, goods, U),
        "contacts": lambda L: B.render_contacts(L, U), "docs": lambda L: B.render_docs(L, U),
        "delivery": lambda L: B.render_delivery(L, U), "faq": lambda L: B.render_faq(L, U),
        "privacy": lambda L: B.render_privacy(L, U), "clients": lambda L: B.render_clients(L, U),
        "thanks": lambda L: B.render_thanks(L, U),
    }
    for key, fn in pages.items():
        for L in ("ru", "kz"):
            html_ = thanks_fix(absolute(fn(L), U[key][L]), L, U)
            (OUT / "pages" / f"{key}-{L}.html").write_text(html_)
    (OUT / "pages" / "404.html").write_text(theme_paths(B.render_404(U)))
    B.banner_slider = real_slider

    # 2. Куски для каталога и карточки товара (там товары из WooCommerce)
    alts = {"ru": "@@ALT_RU@@", "kz": "@@ALT_KZ@@"}
    chrome = {}
    for L in ("ru", "kz"):
        t = B.UI[L]
        chrome[L] = {
            "header": theme_paths(absolute(B.header(L, "", alts, "catalog", U), "")),
            "footer": theme_paths(absolute(B.footer(L, "", U), "")),
            "why": theme_paths(absolute(B.why_block(L), "")),
            "cta": theme_paths(absolute(B.cta_band(L, "", "@@WA@@"), "")),
            "quote": thanks_fix(absolute(B.quote_dialog(L, "", "@@PRODUCT@@", [{"label": {L: "@@PACK@@"}}]), ""), L, U),
            "quote_general": thanks_fix(absolute(B.quote_dialog(L, ""), ""), L, U),
        }
        h = B.head(L, "@@TITLE@@", "@@DESC@@", "@@HERE@@", alts, "@@OG@@", [], og_type="@@OGTYPE@@")
        h = re.sub(r'<script type="application/ld\+json">.*?</script>', "@@LD@@", h, flags=re.S)
        chrome[L]["head"] = theme_paths(absolute(h, ""))
    graph = B.schema_graph("ru", "", "", "", "img/logo.webp", [], "WebPage")["@graph"]
    chrome["graph_org"], chrome["graph_site"] = json.loads(theme_paths(json.dumps(graph[0], ensure_ascii=False))), graph[1]
    (OUT / "chrome.json").write_text(json.dumps(chrome, ensure_ascii=False))

    # 3. Строки и справочники
    ui = {
        "ui": B.UI, "cats": B.CATS, "kz_cat": B.KZ_CAT, "site": B.SITE, "domain": B.DOMAIN,
        "uses": [{"key": k, "label": lbl} for k, lbl, _ in B.USES], "use_icon": B.USE_ICON,
        "pack_classes": [{"key": k, "label": lbl} for k, lbl in B.PACK_CLASSES], "pack_kz": B.PACK_KZ,
        "urls": {k: v for k, v in U.items() if k != "product"}, "popular": B.POPULAR, "client_logos": B.CLIENTS,
    }
    (OUT / "ui.json").write_text(json.dumps(ui, ensure_ascii=False))
    icons = {f.stem: B.icon(f.stem, "@@CLS@@") for f in (B.SRC / "icons").glob("*.svg")}
    (OUT / "icons.json").write_text(json.dumps(icons, ensure_ascii=False))

    # 4. Товары для импорта
    details = json.loads((B.SRC / "satu-details.json").read_text())
    packs = json.loads((B.SRC / "catalog-packs.json").read_text())["packs"]
    items = []
    for order, g in enumerate(sorted(goods, key=lambda g: not g["stock"])):
        prod = p if g["page"] else B.satu_product(g, details.get(g["id"], {}), packs, U)
        def desc_html(blocks):
            out, in_list = "", False
            for tag, txt in blocks:
                if tag == "li" and not in_list:
                    out, in_list = out + "<ul>", True
                if tag != "li" and in_list:
                    out, in_list = out + "</ul>", False
                out += f"<{tag}>{B.E(txt)}</{tag}>"
            return out + ("</ul>" if in_list else "")
        kz_own = not prod.get("desc_lang", {}).get("kz")
        imgs = [f"site/{i}" if i.startswith("img/") else i for i in
                ([f"img/{im['base']}-{im['widths'][-1]}.webp" for im in prod["images"]] if g["page"]
                 else [g["img"]])]
        items.append({
            "sku": g["id"], "slug": g["urls"]["ru"].rstrip("/").rsplit("/", 1)[-1] if not g["page"] else p["slug"]["ru"],
            "name": g["name"], "name_kz": g.get("name_kz") or "", "cats": g["cats"], "stock": g["stock"],
            "order": order, "image": imgs[0], "image_alt": prod["images"][0]["alt"],
            "short": prod["short"], "seo": prod["seo"],
            "desc_ru": desc_html(prod["description"]["ru"]), "desc_kz": desc_html(prod["description"]["kz"]) if kz_own else "",
            "specs": [{"key": bool(s.get("key")), "label_ru": s["label"]["ru"], "label_kz": s["label"]["kz"],
                       "value_ru": s["value"]["ru"], "value_kz": s["value"]["kz"]} for s in prod["specs"]],
            "packs": [{"ru": k["label"]["ru"], "kz": k["label"]["kz"]} for k in prod["packs"]] if g["page"]
                     else [{"ru": x, "kz": B.pack_text([x], "kz")} for x in g["packs"]],
            "pack_hint": g["packs"],
            "uses": g["uses"],
            "apps": [{"icon": a["icon"], "title_ru": a["title"]["ru"], "title_kz": a["title"]["kz"],
                      "text_ru": a["text"]["ru"], "text_kz": a["text"]["kz"]} for a in prod["applications"]],
            "storage": [{"label_ru": s["label"]["ru"], "label_kz": s["label"]["kz"], "value_ru": s["value"]["ru"],
                         "value_kz": s["value"]["kz"]} for s in prod["storage"]],
            "docs": [{"type_ru": d["type"]["ru"], "type_kz": d["type"]["kz"], "title_ru": d["title"]["ru"],
                      "title_kz": d["title"]["kz"]} for d in prod["documents"] if not d["placeholder"]],
        })
        if g["page"]:
            items[-1]["slug"] = p["slug"]["ru"]
            items[-1]["slug_kz"] = p["slug"]["kz"]
            main = g["urls"]["ru"].split("/")[1]  # основная категория — та, что в адресе страницы
            items[-1]["cats"] = [main] + [c for c in g["cats"] if c != main]
    assert len({(i["cats"][0], i["slug"]) for i in items}) == len(items), "повтор адреса товара"
    (IMP / "products.json").write_text(json.dumps(items, ensure_ascii=False, indent=1))
    (IMP / "img").mkdir(exist_ok=True)
    import shutil as _sh
    for it in items:
        _sh.copy(B.ROOT / it["image"], IMP / "img" / Path(it["image"]).name)
    (IMP / "banners.json").write_text(json.dumps(B.load_banners(), ensure_ascii=False, indent=1))
    # 5. Стили, скрипты и картинки — в тему
    import shutil
    for d in ("assets", "img"):
        shutil.copytree(B.OUT / d, OUT.parent / d, dirs_exist_ok=True)
    print(f"страниц: {len(pages) * 2 + 1}, товаров: {len(items)}, иконок: {len(icons)}")


if __name__ == "__main__":
    main()
