<?php
/**
 * Админка «Страницы сайта»: тексты страниц, контакты, логотипы клиентов, файлы документов (RU и KZ).
 * Страницы собирает генератор (data/pages/*.html). Куски между <!--hm:имя--> и <!--/hm:имя--> PHP рисует заново
 * из полей ACF. Блок, который в админке не меняли, отдаётся как его собрал генератор.
 * Поля при первом входе в админку заполняются текстами из генератора (hm_pages_seed), дальше правки идут только из админки.
 */
if (!defined('ABSPATH')) exit;

/**
 * Поля: [путь, подпись, вид, подполя]. Путь — ключ строки в ui.json или site.* (контакты) / logos / doc_files.
 * Вид: s — строка, t — абзац, l — список (пункт на строку), S — одна строка на оба языка, r — повторитель, img — фото, tab — вкладка.
 * Подполя повторителя: [вид, подпись, имя]; вид icon / cat / S / b / img — общий для языков, s / t — RU и KZ.
 * Повторитель без имён подполей хранит кортеж как в ui.json (порядок подполей = порядок в кортеже).
 */
function hm_pages_spec() {
    $I = ['icon', 'Иконка'];
    return [
        'home' => ['Главная', [
            ['tab', 'Первый экран'],
            ['hero_h', 'Заголовок', 's'], ['hero_p', 'Текст под заголовком', 't'], ['hero_cta', 'Кнопка каталога', 's'],
            ['facts', 'Преимущества под кнопками', 'r', [$I, ['s', 'Текст']]],
            ['tab', 'О компании'],
            ['h_about', 'Заголовок', 's'], ['about_p', 'Абзацы', 'l'], ['about_list', 'Пункты с галочкой', 'l'],
            ['about_link', 'Кнопка', 's'], ['img_about', 'Фото', 'img'], ['about_img_alt', 'Что на фото (для поисковиков)', 's'],
            ['tab', 'Для каких задач'],
            ['h_apps', 'Заголовок', 's'], ['apps', 'Ссылки на группы каталога', 'r', [$I, ['s', 'Название'], ['cat', 'Группа каталога']]],
            ['tab', 'Документы и вопросы'],
            ['h_docs', 'Документы: заголовок', 's'], ['docs_p', 'Документы: текст', 't'], ['docs_btn', 'Документы: кнопка', 's'],
            ['faq_home_h', 'Вопросы: заголовок (сами вопросы — на странице «Вопросы и ответы», на главной первые пять)', 's'],
        ]],
        'about' => ['О компании', [
            ['tab', 'Начало страницы'],
            ['about_h', 'Заголовок', 's'], ['about_lead', 'Текст под заголовком', 't'],
            ['about_intro_h', 'Подзаголовок', 's'], ['about_body', 'Абзацы', 'l'],
            ['about_facts_h', 'Коротко о компании: заголовок', 's'], ['about_facts', 'Коротко о компании', 'r', [['s', 'Название'], ['s', 'Значение']]],
            ['tab', 'Кому поставляем'],
            ['clients_h', 'Заголовок', 's'], ['clients', 'Пункты', 'r', [$I, ['s', 'Текст']]],
            ['tab', 'Склад'],
            ['yard_h', 'Заголовок', 's'], ['yard', 'Абзацы', 'l'], ['yard_link', 'Кнопка', 's'],
            ['img_yard', 'Фото', 'img'], ['delivery_alt', 'Что на фото (для поисковиков)', 's'],
            ['tab', 'Как оформить заказ'],
            ['steps_h', 'Заголовок', 's'], ['steps', 'Шаги', 'r', [['s', 'Шаг'], ['t', 'Текст']]],
            ['tab', 'Почему «Химмакс»'],
            ['h_why', 'Заголовок (блок есть и в каталоге)', 's'], ['why', 'Пункты', 'r', [$I, ['s', 'Заголовок'], ['t', 'Текст']]],
        ]],
        'clients' => ['Нам доверяют', [
            ['clients_h1', 'Заголовок', 's'], ['clients_lead', 'Текст под заголовком', 't'], ['clients_h2', 'Заголовок над логотипами', 's'],
            ['logos', 'Клиенты', 'r', [['S', 'Название', 'name'], ['img', 'Логотип', 'upload'], ['S', 'Файл в теме (если логотип не загружен)', 'logo'],
                ['b', 'Белый логотип (тёмная плитка)', 'dark'], ['b', 'Круглый логотип', 'round']]],
        ]],
        'docs' => ['Документация', [
            ['docs_h', 'Заголовок', 's'], ['docs_lead', 'Текст под заголовком', 't'],
            ['doc_types_h', 'Какие документы присылаем: заголовок', 's'],
            ['doc_types', 'Виды документов', 'r', [['S', 'Якорь в адресе (не менять)'], $I, ['s', 'Название'], ['t', 'Текст']]],
            ['doc_files', 'Файлы для скачивания', 'r', [['s', 'Название', 'title'], ['file', 'Файл (PDF)', 'file']]],
            ['docs_note_h', 'Как получить документ: заголовок', 's'], ['docs_note', 'Как получить документ: абзацы', 'l'],
            ['docs_strip_h', 'Справа: заголовок', 's'], ['docs_strip_p', 'Справа: текст', 't'],
        ]],
        'delivery' => ['Доставка и оплата', [
            ['tab', 'Доставка'],
            ['delivery_h', 'Заголовок', 's'], ['delivery_lead', 'Текст под заголовком', 't'],
            ['ways_h', 'Как получить заказ: заголовок', 's'], ['ways', 'Способы', 'r', [$I, ['s', 'Название'], ['t', 'Текст']]],
            ['tab', 'Оплата и отзыв'],
            ['pay_h', 'Оплата: заголовок', 's'], ['pay', 'Способы оплаты', 'r', [$I, ['s', 'Название'], ['t', 'Пояснение']]], ['prepay', 'Строка про предоплату', 's'],
            ['review_h', 'Отзыв: заголовок', 's'], ['review.text', 'Отзыв: текст', 't'], ['review.who', 'Отзыв: кто написал', 's'],
            ['tab', 'Регионы и возврат'],
            ['regions_h', 'Регионы: заголовок', 's'], ['regions_main', 'Регионы: основной текст', 't'], ['regions_p', 'Регионы: строка под списком', 's'],
            ['returns_h', 'Возврат: заголовок', 's'], ['returns', 'Возврат: абзацы', 'l'],
        ]],
        'faq' => ['Вопросы и ответы', [
            ['faq_h', 'Заголовок', 's'], ['faq_lead', 'Текст под заголовком', 't'],
            ['faq', 'Вопросы (первые пять — и на главной)', 'r', [['s', 'Вопрос'], ['t', 'Ответ']]],
        ]],
        'contacts' => ['Контакты', [
            ['tab', 'Контакты компании'],
            ['site.phones', 'Телефоны (первый — в шапке сайта, первые два — в блоке «Связаться»)', 'r', [['S', 'Номер', 'text'], ['s', 'Подпись', 'note']]],
            ['site.whatsapp', 'WhatsApp: номер только цифрами, например 77782175547', 'S'],
            ['site.email', 'Почта', 'S'], ['site.address', 'Адрес', 's'], ['site.hours', 'Режим работы', 's'],
            ['tab', 'Страница «Контакты»'],
            ['contacts_h', 'Заголовок', 's'], ['contacts_lead', 'Текст под заголовком', 't'], ['c_route', 'Как проехать', 't'],
            ['c_strip_h', 'Нижний блок: заголовок', 's'], ['c_strip_p', 'Нижний блок: текст', 't'],
            ['tab', 'Блок «Связаться» внизу страниц'],
            ['cta_h', 'Заголовок', 's'], ['cta_p', 'Текст', 't'],
        ]],
    ];
}

/** Блоки страниц: имя метки => [пути полей, от которых он зависит]. */
function hm_blocks_deps() {
    $ph = ['about' => ['about_h', 'about_lead'], 'contacts' => ['contacts_h', 'contacts_lead'], 'docs' => ['docs_h', 'docs_lead'],
           'delivery' => ['delivery_h', 'delivery_lead'], 'faq' => ['faq_h', 'faq_lead'], 'clients' => ['clients_h1', 'clients_lead']];
    $d = ['hphone' => ['site.phones'], 'fcontacts' => ['site.phones', 'site.email', 'site.whatsapp', 'site.address', 'site.hours'],
          'why' => ['h_why', 'why'], 'cta_text' => ['cta_h', 'cta_p'], 'cta_side' => ['site.phones', 'site.hours'],
          'hero' => ['hero_h', 'hero_p', 'hero_cta', 'facts'], 'home_about' => ['h_about', 'about_p', 'about_list', 'about_link'],
          'img_home_about' => ['img_about', 'about_img_alt'], 'home_apps' => ['h_apps', 'apps'],
          'home_docs' => ['h_docs', 'docs_p', 'docs_btn', 'site.whatsapp'], 'home_faq' => ['faq_home_h', 'faq'],
          'about_intro' => ['about_intro_h', 'about_body'], 'about_facts' => ['about_facts_h', 'about_facts'],
          'about_clients' => ['clients_h', 'clients'], 'about_yard' => ['yard_h', 'yard', 'yard_link'],
          'img_about_yard' => ['img_yard', 'delivery_alt'], 'about_steps' => ['steps_h', 'steps'],
          'contacts_list' => ['site.phones', 'site.email', 'site.whatsapp', 'site.address', 'site.hours', 'c_route'],
          'contacts_strip' => ['c_strip_h', 'c_strip_p'], 'doc_types' => ['doc_types_h', 'doc_types', 'doc_files', 'site.whatsapp'],
          'docs_note' => ['docs_note_h', 'docs_note'], 'docs_ask' => ['docs_strip_h', 'docs_strip_p'],
          'ways' => ['ways_h', 'ways'], 'pay' => ['pay_h', 'pay', 'prepay'], 'review' => ['review_h', 'review.text', 'review.who'],
          'regions_head' => ['regions_h', 'regions_main'], 'regions_p' => ['regions_p'], 'returns' => ['returns_h', 'returns'],
          'faq_page' => ['faq'], 'clients_block' => ['clients_h2', 'logos'],
          'thanks_hours' => ['site.hours'], 'thanks_phones' => ['site.phones']];
    foreach ($ph as $k => $keys) $d["ph_$k"] = $keys;
    return $d;
}

function hm_pfields() {
    static $f = null;
    if ($f === null) {
        $f = [];
        foreach (hm_pages_spec() as $page) foreach ($page[1] as $x) if ($x[0] !== 'tab') $f[$x[0]] = $x;
    }
    return $f;
}

/** Имя поля ACF по пути: site.phones -> hm_p_site_phones */
function hm_pname($path) { return 'hm_p_' . str_replace('.', '_', $path); }

/** Значения по умолчанию (как собрал генератор): ui.json + контакты + логотипы. */
function hm_pdefault($L) {
    $ui = hm_ui();
    return ['ui' => $ui['ui'][$L], 'site' => $ui['site'], 'logos' => $ui['client_logos'] ?? [], 'doc_files' => [], 'img_about' => '', 'img_yard' => ''];
}

function hm_pget($d, $path) {
    if (str_starts_with($path, 'site.')) return $d['site'][substr($path, 5)];
    if (in_array($path, ['logos', 'doc_files', 'img_about', 'img_yard'], true)) return $d[$path];
    $v = $d['ui'];
    foreach (explode('.', $path) as $k) $v = $v[$k];
    return $v;
}

function hm_pset(&$d, $path, $val) {
    if (str_starts_with($path, 'site.')) { $d['site'][substr($path, 5)] = $val; return; }
    if (in_array($path, ['logos', 'doc_files', 'img_about', 'img_yard'], true)) { $d[$path] = $val; return; }
    $parts = explode('.', $path);
    if (count($parts) === 2) $d['ui'][$parts[0]][$parts[1]] = $val; else $d['ui'][$path] = $val;
}

/** Значение из админки в виде, как в ui.json; null — поле пустое, остаётся текст генератора. */
function hm_pread($f, $L) {
    [$path, , $type] = $f;
    $n = hm_pname($path);
    $is_site = str_starts_with($path, 'site.');
    if ($type === 's' || $type === 't') {
        $v = trim((string) get_option("options_{$n}_{$L}", ''));
        if ($v === '') return null;
        return $is_site ? array_merge(hm_ui()['site'][substr($path, 5)], [$L => $v]) : $v;
    }
    if ($type === 'S') {
        $v = trim((string) get_option("options_$n", ''));
        return $v === '' ? null : $v;
    }
    if ($type === 'l') {
        $v = array_values(array_filter(array_map('trim', preg_split('/\r\n|\n|\r/', (string) get_option("options_{$n}_{$L}", '')))));
        return $v ?: null;
    }
    if ($type === 'img') {
        $id = (int) get_option("options_$n", 0);
        return $id ? $id : null;
    }
    // повторитель
    $rows = function_exists('get_field') ? get_field($n, 'option', false) : null;
    if (!$rows) return null;
    $out = [];
    foreach ($rows as $row) {
        $item = [];
        foreach ($f[3] as $i => $sub) {
            [$st] = $sub;
            $name = $sub[2] ?? "c$i";
            $pair = $st === 's' || $st === 't';
            $key = 'field_' . $n . '_' . $name;
            if ($pair) {
                $ru = trim((string) ($row["{$key}_ru"] ?? ''));
                $kz = trim((string) ($row["{$key}_kz"] ?? ''));
                $v = isset($sub[2]) ? ['ru' => $ru, 'kz' => $kz] : ($L === 'kz' ? $kz : $ru);
            } elseif ($st === 'b') {
                $v = !empty($row[$key]);
            } else {
                $v = $row[$key] ?? '';
                if ($st === 'S' || $st === 'icon' || $st === 'cat') $v = trim((string) $v);
            }
            if (isset($sub[2])) $item[$name] = $v; else $item[] = $v;
        }
        $out[] = $item;
    }
    // строки без текста (пустая строка в админке) не показываем
    $out = array_values(array_filter($out, fn($it) => implode('', array_map(fn($v) => is_array($v) ? implode('', $v) : (string) $v, $it)) !== ''));
    if ($path === 'site.phones') {
        $out = array_map(fn($p) => ['tel' => '+' . preg_replace('/\D/', '', $p['text']), 'text' => $p['text'], 'note' => $p['note']], $out);
        $out = array_values(array_filter($out, fn($p) => $p['text'] !== ''));
    }
    if ($path === 'logos') {
        $out = array_map(function ($c) {
            $x = ['name' => $c['name'], 'logo' => $c['logo']];
            if ($c['dark']) $x['dark'] = true;
            if ($c['round']) $x['round'] = true;
            if ($c['upload']) $x['upload'] = (int) $c['upload'];
            return $x;
        }, $out);
    }
    return $out ?: null;
}

/** Текущие значения страницы: генератор, поверх — что заполнено в админке. */
function hm_pdata($L) {
    static $cache = [];
    if (!isset($cache[$L])) {
        $d = hm_pdefault($L);
        foreach (hm_pfields() as $path => $f) {
            $v = hm_pread($f, $L);
            if ($v !== null) hm_pset($d, $path, $v);
        }
        $cache[$L] = $d;
    }
    return $cache[$L];
}

// ---------------------------------------------------------------- вёрстка блоков (как в src/build.py)

function hm_paras($list) { return implode('', array_map(fn($x) => '<p>' . hm_e($x) . '</p>', $list)); }

function hm_faq_list($items, $h = 'h3') {
    $out = '<div class="faq">';
    foreach ($items as [$q, $a]) {
        $out .= '<details class="faq-item"><summary><' . $h . ' class="faq-q">' . hm_e($q) . '</' . $h . '>' . hm_icon('chevron-right', 'icon faq-chev')
            . '</summary><p>' . hm_e($a) . '</p></details>';
    }
    return $out . '</div>';
}

function hm_tel_li($ph, $L, $small = false) {
    $note = is_array($ph['note']) ? $ph['note'][$L] : $ph['note'];
    return $small
        ? '<li><a href="tel:' . hm_e($ph['tel']) . '">' . hm_icon('phone') . '<span>' . hm_e($ph['text']) . '<small>' . hm_e($note) . '</small></span></a></li>'
        : '<li><a href="tel:' . hm_e($ph['tel']) . '">' . hm_e($ph['text']) . '</a><span>' . hm_e($note) . '</span></li>';
}

function hm_ui_img($id, $theme_name, $w, $h, $alt) {
    if ($id && ($src = wp_get_attachment_image_src($id, 'large'))) {
        return '<img class="" src="' . esc_url($src[0]) . '" width="' . (int) $src[1] . '" height="' . (int) $src[2] . '" alt="' . hm_e($alt) . '" loading="lazy" decoding="async">';
    }
    return '<img class="" src="' . HM_URI . 'img/ui/' . $theme_name . '.webp" width="' . $w . '" height="' . $h . '" alt="' . hm_e($alt) . '" loading="lazy" decoding="async">';
}

/** Блок заново из данных $d. $inner — как собрал генератор (из него берём то, что в админке не правится). */
function hm_block_html($name, $d, $L, $inner) {
    $t = $d['ui'];
    $s = $d['site'];
    $u = fn($k) => '/' . hm_url($k, $L);
    $wa = fn($text) => 'https://wa.me/' . $s['whatsapp'] . '?text=' . rawurlencode($text);
    $card = fn($ic, $h, $x, $tag = 'li class="info-card"') => '<' . $tag . '><div class="c-head">' . hm_icon($ic) . '<h3>' . hm_e($h) . '</h3></div>' . ($x !== '' ? '<p>' . hm_e($x) . '</p>' : '') . '</li>';
    $heads = ['about' => ['about_h', 'about_lead'], 'contacts' => ['contacts_h', 'contacts_lead'], 'docs' => ['docs_h', 'docs_lead'],
              'delivery' => ['delivery_h', 'delivery_lead'], 'faq' => ['faq_h', 'faq_lead'], 'clients' => ['clients_h1', 'clients_lead']];
    if (str_starts_with($name, 'ph_')) {
        if (!isset($heads[substr($name, 3)])) return $inner;
        [$h1, $lead] = $heads[substr($name, 3)];
        return '<nav class="crumbs" aria-label="breadcrumbs"><ol><li><a href="' . $u('home') . '">' . hm_e($t['home']) . '</a></li><li aria-current="page">'
            . hm_e($t[$h1]) . '</li></ol></nav><h1>' . hm_e($t[$h1]) . '</h1><p class="lead">' . hm_e($t[$lead]) . '</p>';
    }
    switch ($name) {
        case 'hphone':
            $ph = $s['phones'][0];
            return '<a class="header-phone" href="tel:' . hm_e($ph['tel']) . '" aria-label="' . hm_e($ph['text']) . '">' . hm_icon('phone') . '<span>' . hm_e($ph['text']) . '</span></a>';
        case 'fcontacts':
            return implode('', array_map(fn($p) => hm_tel_li($p, $L, true), $s['phones']))
                . '<li><a href="mailto:' . hm_e($s['email']) . '">' . hm_icon('mail') . '<span>' . hm_e($s['email']) . '</span></a></li>'
                . '<li><a href="' . $wa($t['wa_hello']) . '" target="_blank" rel="noopener">' . hm_icon('whatsapp') . '<span>WhatsApp</span></a></li>'
                . '<li class="foot-addr">' . hm_icon('map-pin') . '<span>' . hm_e($s['address'][$L]) . '</span></li>'
                . '<li class="foot-addr">' . hm_icon('clock') . '<span>' . hm_e($s['hours'][$L]) . '</span></li>';
        case 'why':
            $items = implode('', array_map(fn($w) => '<li class="why-item">' . hm_icon($w[0], 'icon why-icon') . '<h3>' . hm_e($w[1]) . '</h3><p>' . hm_e($w[2]) . '</p></li>', $t['why']));
            return '<section class="container block block-why"><h2>' . hm_e($t['h_why']) . '</h2><ul class="why">' . $items . '</ul></section>';
        case 'cta_text':
            return '<h2>' . hm_e($t['cta_h']) . '</h2><p>' . hm_e($t['cta_p']) . '</p>';
        case 'cta_side':
            return '<ul class="cta-phones">' . implode('', array_map(fn($p) => hm_tel_li($p, $L), array_slice($s['phones'], 0, 2))) . '</ul><p class="cta-hours">' . hm_e($s['hours'][$L]) . '</p>';
        case 'thanks_hours':
            return '<p class="c-strong">' . hm_e($s['hours'][$L]) . '</p>';
        case 'thanks_phones':
            return implode('', array_map(fn($p) => str_replace('<a href=', '<a class="c-phone" href=', hm_tel_li($p, $L)), array_slice($s['phones'], 0, 2)));
        case 'hero':
            $facts = implode('', array_map(fn($f) => '<li>' . hm_icon($f[0]) . '<span>' . hm_e($f[1]) . '</span></li>', $t['facts']));
            return '<h1>' . hm_e($t['hero_h']) . '</h1><p class="lead">' . hm_e($t['hero_p']) . '</p><div class="actions hero-actions"><a class="btn btn-primary" href="' . $u('catalog') . '">'
                . hm_e($t['hero_cta']) . '</a><button class="btn btn-ghost btn-on-dark" type="button" data-quote data-general>' . hm_e($t['quote']) . '</button></div><ul class="hero-facts">' . $facts . '</ul>';
        case 'home_about':
            $list = implode('', array_map(fn($x) => '<li>' . hm_icon('circle-check') . '<span>' . hm_e($x) . '</span></li>', $t['about_list']));
            return '<h2>' . hm_e($t['h_about']) . '</h2>' . hm_paras($t['about_p']) . '<ul class="about-list">' . $list . '</ul><a class="btn btn-primary" href="' . $u('about') . '">' . hm_e($t['about_link']) . '</a>';
        case 'img_home_about':
            return hm_ui_img($d['img_about'], 'about', 562, 409, $t['about_img_alt']);
        case 'img_about_yard':
            return hm_ui_img($d['img_yard'], 'delivery', 562, 375, $t['delivery_alt']);
        case 'home_apps':
            $apps = implode('', array_map(fn($a) => '<li><a class="app-link" href="' . $u('catalog') . '?cat=' . hm_e($a[2]) . '">' . hm_icon($a[0]) . '<span>' . hm_e($a[1]) . '</span></a></li>', $t['apps']));
            return '<h2>' . hm_e($t['h_apps']) . '</h2><ul class="app-links">' . $apps . '</ul>';
        case 'home_docs':
            return '<div><h2>' . hm_e($t['h_docs']) . '</h2><p>' . hm_e($t['docs_p']) . '</p></div><a class="btn btn-ghost" href="' . $wa($t['docs_wa']) . '" target="_blank" rel="noopener">' . hm_icon('whatsapp') . hm_e($t['docs_btn']) . '</a>';
        case 'home_faq':
            return '<div class="block-head"><h2 id="faq-h">' . hm_e($t['faq_home_h']) . '</h2><a class="text-link" href="' . $u('faq') . '">' . hm_e($t['faq_all']) . '</a></div>' . hm_faq_list(array_slice($t['faq'], 0, 5));
        case 'faq_page':
            return hm_faq_list($t['faq'], 'h2');
        case 'about_intro':
            return '<section class="block"><h2 class="about-intro-h">' . hm_e($t['about_intro_h']) . '</h2><div class="prose">' . hm_paras($t['about_body']) . '</div></section>';
        case 'about_facts':
            $rows = implode('', array_map(fn($f) => '<div class="spec-row"><dt>' . hm_e($f[0]) . '</dt><dd>' . hm_e($f[1]) . '</dd></div>', $t['about_facts']));
            return '<section class="block" aria-labelledby="facts-h"><h2 id="facts-h" class="h-sm">' . hm_e($t['about_facts_h']) . '</h2><dl class="specs">' . $rows . '</dl></section>';
        case 'about_clients':
            return '<h2>' . hm_e($t['clients_h']) . '</h2><ul class="clients">' . implode('', array_map(fn($c) => '<li>' . hm_icon($c[0]) . '<span>' . hm_e($c[1]) . '</span></li>', $t['clients'])) . '</ul>';
        case 'about_yard':
            return '<h2>' . hm_e($t['yard_h']) . '</h2>' . hm_paras($t['yard']) . '<a class="btn btn-primary" href="' . $u('delivery') . '">' . hm_e($t['yard_link']) . '</a>';
        case 'about_steps':
            $steps = implode('', array_map(fn($x) => '<li><h3>' . hm_e($x[0]) . '</h3><p>' . hm_e($x[1]) . '</p></li>', $t['steps']));
            return '<div class="block-head"><h2>' . hm_e($t['steps_h']) . '</h2><button class="btn btn-primary btn-sm" type="button" data-quote data-general>' . hm_e($t['quote']) . '</button></div><ol class="steps steps-row">' . $steps . '</ol>';
        case 'contacts_list':
            $maps = preg_match('~<ul class="c-maps">.*?</ul>~s', $inner, $m) ? $m[0] : '';
            $phones = implode('', array_map(fn($p) => str_replace('<a href=', '<a class="c-phone" href=', hm_tel_li($p, $L)), $s['phones']));
            return '<section class="contact-item"><div class="c-head">' . hm_icon('phone') . '<h2>' . hm_e($t['c_phones']) . '</h2></div><ul class="c-phones">' . $phones . '</ul></section>'
                . '<section class="contact-item"><div class="c-head">' . hm_icon('send') . '<h2>' . hm_e($t['c_write']) . '</h2></div><div class="actions">'
                . '<a class="btn btn-primary btn-sm" href="' . $wa($t['wa_hello']) . '" target="_blank" rel="noopener">' . hm_icon('whatsapp') . hm_e($t['whatsapp']) . '</a>'
                . '<a class="btn btn-ghost btn-sm" href="mailto:' . hm_e($s['email']) . '">' . hm_icon('mail') . hm_e($s['email']) . '</a></div></section>'
                . '<section class="contact-item"><div class="c-head">' . hm_icon('map-pin') . '<h2>' . hm_e($t['c_address']) . '</h2></div><p class="c-strong">' . hm_e($s['address'][$L]) . '</p>'
                . '<p class="c-note">' . hm_e($t['c_route']) . '</p><p class="c-note">' . hm_e($t['c_maps']) . ':</p>' . $maps . '</section>'
                . '<section class="contact-item"><div class="c-head">' . hm_icon('clock') . '<h2>' . hm_e($t['c_hours']) . '</h2></div><p class="c-strong">' . hm_e($s['hours'][$L]) . '</p></section>';
        case 'contacts_strip':
            return '<div><h2>' . hm_e($t['c_strip_h']) . '</h2><p>' . hm_e($t['c_strip_p']) . '</p></div>';
        case 'doc_types':
            $types = '';
            foreach ($t['doc_types'] as [$id, $ic, $h, $x]) {
                $types .= '<li class="info-card" id="' . hm_e($id) . '"><div class="c-head">' . hm_icon($ic) . '<h3>' . hm_e($h) . '</h3></div><p>' . hm_e($x) . '</p>'
                    . '<a class="btn btn-ghost btn-sm" href="' . $wa(str_replace('{doc}', $h, $t['doc_req_wa'])) . '" target="_blank" rel="noopener">' . hm_icon('whatsapp') . hm_e($t['doc_req']) . '</a></li>';
            }
            $out = '<h2>' . hm_e($t['doc_types_h']) . '</h2><ul class="info-grid info-grid-2">' . $types . '</ul>';
            $files = '';
            foreach ($d['doc_files'] as $f) {
                $url = $f['file'] ? wp_get_attachment_url((int) $f['file']) : '';
                $title = $f['title'][$L] !== '' ? $f['title'][$L] : $f['title']['ru'];
                if (!$url || $title === '') continue;
                $files .= '<li class="info-card"><div class="c-head">' . hm_icon('file-text') . '<h3>' . hm_e($title) . '</h3></div>'
                    . '<a class="btn btn-ghost btn-sm" href="' . esc_url($url) . '" target="_blank" rel="noopener" download>' . hm_icon('download') . hm_e($t['doc_download']) . '</a></li>';
            }
            if ($files) {
                $h = $L === 'kz' ? 'Жүктеп алуға болатын құжаттар' : 'Документы для скачивания';
                $out .= '<h2 style="margin-top:2.5rem">' . $h . '</h2><ul class="info-grid info-grid-2">' . $files . '</ul>';
            }
            return $out;
        case 'docs_note':
            return '<section class="block"><h2>' . hm_e($t['docs_note_h']) . '</h2><div class="prose">' . hm_paras($t['docs_note']) . '</div></section>';
        case 'docs_ask':
            return '<h2 class="h-sm">' . hm_e($t['docs_strip_h']) . '</h2><p>' . hm_e($t['docs_strip_p']) . '</p>';
        case 'ways':
            return '<h2>' . hm_e($t['ways_h']) . '</h2><ul class="info-grid info-grid-3">' . implode('', array_map(fn($w) => $card($w[0], $w[1], $w[2]), $t['ways'])) . '</ul>';
        case 'pay':
            return '<h2>' . hm_e($t['pay_h']) . '</h2><ul class="pay-list">' . implode('', array_map(fn($p) => $card($p[0], $p[1], $p[2], 'li'), $t['pay'])) . '</ul>'
                . '<p class="prepay">' . hm_icon('circle-check') . '<span>' . hm_e($t['prepay']) . '</span></p>';
        case 'review':
            return '<h2 id="review-h" class="h-sm">' . hm_e($t['review_h']) . '</h2><figure class="review">' . hm_icon('quote', 'icon review-mark') . '<blockquote lang="ru"><p>'
                . hm_e($t['review']['text']) . '</p></blockquote><figcaption>' . hm_e($t['review']['who']) . '</figcaption></figure>';
        case 'regions_head':
            return '<div class="block-head"><h2>' . hm_e($t['regions_h']) . '</h2></div><p class="regions-main">' . hm_e($t['regions_main']) . '</p>';
        case 'regions_p':
            return '<p class="c-note">' . hm_e($t['regions_p']) . '</p>';
        case 'returns':
            return '<h2>' . hm_e($t['returns_h']) . '</h2><div class="prose">' . hm_paras($t['returns']) . '</div>';
        case 'clients_block':
            $tile = function ($c, $hidden) {
                $src = !empty($c['upload']) ? wp_get_attachment_url($c['upload']) : HM_URI . 'img/clients/' . $c['logo'];
                return '<li><figure class="logo-tile"><span class="logo-box' . (!empty($c['dark']) ? ' is-dark' : '') . '"><img src="' . esc_url($src) . '" alt="' . ($hidden ? '' : hm_e($c['name'])) . '"'
                    . (!empty($c['round']) ? ' class="is-round"' : '') . ' loading="lazy"></span><figcaption>' . hm_e($c['name']) . '</figcaption></figure></li>';
            };
            $all = $d['logos'];
            $half = intdiv(count($all) + 1, 2);
            $lanes = '';
            foreach (array_values(array_filter([array_slice($all, 0, $half), array_slice($all, $half)])) as $i => $r) {
                $lanes .= '<div class="marquee-lane' . ($i ? ' is-reverse' : '') . '" style="--dur: ' . max(30, count($r) * 5) . 's"><ul class="marquee-track">'
                    . implode('', array_map(fn($c) => $tile($c, false), $r)) . '</ul><ul class="marquee-track marquee-copy" aria-hidden="true">'
                    . implode('', array_map(fn($c) => $tile($c, true), $r)) . '</ul></div>';
            }
            return '<div class="container block-head"><h2 id="trust-h">' . hm_e($t['clients_h2']) . '</h2></div><div class="marquee" data-marquee>' . $lanes . '</div>';
    }
    return $inner;
}

/** Подставить правки из админки в готовую страницу. $force — перерисовать все блоки (для проверки вёрстки). */
function hm_apply_pages($html, $force = false) {
    if (strpos($html, '<!--hm:') === false) return $html;
    $L = strpos($html, '<html lang="kk"') !== false ? 'kz' : 'ru';
    $d = hm_pdata($L);
    $def = hm_pdefault($L);
    $deps = hm_blocks_deps();
    $html = preg_replace_callback('~<!--hm:([a-z_]+)-->(.*?)<!--/hm:\1-->~s', function ($m) use ($d, $def, $deps, $L, $force) {
        $keys = $deps[$m[1]] ?? [];
        $same = !$force;
        foreach ($keys as $k) if ($same && hm_pget($d, $k) != hm_pget($def, $k)) $same = false;
        return $same ? $m[2] : hm_block_html($m[1], $d, $L, $m[2]);
    }, $html);
    // почта и WhatsApp встречаются и вне блоков (кнопки, разметка для поисковиков)
    if ($d['site']['email'] !== $def['site']['email']) $html = str_replace($def['site']['email'], $d['site']['email'], $html);
    if ($d['site']['whatsapp'] !== $def['site']['whatsapp']) $html = str_replace('wa.me/' . $def['site']['whatsapp'], 'wa.me/' . $d['site']['whatsapp'], $html);
    return $html;
}

// ---------------------------------------------------------------- поля ACF

add_action('acf/init', function () {
    if (!function_exists('acf_add_local_field_group')) return;
    acf_add_options_page(['page_title' => 'Страницы сайта', 'menu_title' => 'Страницы сайта', 'menu_slug' => 'hm-pages',
        'icon_url' => 'dashicons-admin-page', 'position' => 58, 'redirect' => true]);
    $icons = array_combine(array_keys(hm_json('icons')), array_keys(hm_json('icons')));
    ksort($icons);
    $cats = array_column(hm_ui()['cats'], 'ru', 'slug');
    $one = function ($st, $key, $name, $label, $width = null) use ($icons, $cats) {
        $f = ['key' => $key, 'name' => $name, 'label' => $label];
        $map = ['S' => ['type' => 'text'], 'icon' => ['type' => 'select', 'choices' => $icons], 'cat' => ['type' => 'select', 'choices' => $cats],
                'b' => ['type' => 'true_false', 'ui' => 1], 'img' => ['type' => 'image', 'return_format' => 'id', 'preview_size' => 'medium'],
                'file' => ['type' => 'file', 'return_format' => 'id'], 's' => ['type' => 'text'], 't' => ['type' => 'textarea', 'rows' => 3, 'new_lines' => '']];
        $f += $map[$st];
        if ($width) $f['wrapper'] = ['width' => $width];
        return $f;
    };
    foreach (hm_pages_spec() as $slug => [$title, $fields]) {
        acf_add_options_sub_page(['page_title' => $title, 'menu_title' => $title, 'parent_slug' => 'hm-pages', 'menu_slug' => "hm-pages-$slug"]);
        $acf = [];
        foreach ($fields as $i => $f) {
            if ($f[0] === 'tab') { $acf[] = ['key' => "field_hm_p_tab_{$slug}_$i", 'label' => $f[1], 'type' => 'tab']; continue; }
            [$path, $label, $type] = $f;
            $n = hm_pname($path);
            if (in_array($type, ['s', 't', 'l'], true)) {
                foreach (['ru' => 'RU', 'kz' => 'KZ'] as $L => $LL) {
                    $x = $one($type === 'l' ? 't' : $type, "field_{$n}_$L", "{$n}_$L", "$label ($LL)", 50);
                    if ($type === 'l') { $x['rows'] = 6; $x['instructions'] = 'Каждый пункт — с новой строки.'; }
                    $acf[] = $x;
                }
            } elseif ($type === 'r') {
                $subs = [];
                foreach ($f[3] as $j => $sub) {
                    $sn = $sub[2] ?? "c$j";
                    if ($sub[0] === 's' || $sub[0] === 't') {
                        $subs[] = $one($sub[0], "field_{$n}_{$sn}_ru", "{$sn}_ru", "$sub[1] (RU)");
                        $subs[] = $one($sub[0], "field_{$n}_{$sn}_kz", "{$sn}_kz", "$sub[1] (KZ)");
                    } else {
                        $subs[] = $one($sub[0], "field_{$n}_{$sn}", $sn, $sub[1]);
                    }
                }
                $acf[] = ['key' => "field_$n", 'name' => $n, 'label' => $label, 'type' => 'repeater', 'layout' => 'block',
                          'button_label' => 'Добавить', 'sub_fields' => $subs, 'collapsed' => $subs[0]['key']];
            } else {
                $acf[] = $one($type, "field_$n", $n, $label);
            }
        }
        acf_add_local_field_group(['key' => "group_hm_pages_$slug", 'title' => $title, 'fields' => $acf, 'style' => 'seamless',
            'location' => [[['param' => 'options_page', 'operator' => '==', 'value' => "hm-pages-$slug"]]]]);
    }
});

/** Первое заполнение полей текстами генератора. Поле, которое уже есть в базе, не трогаем. */
function hm_pages_seed() {
    $ru = hm_pdefault('ru');
    $kz = hm_pdefault('kz');
    foreach (hm_pfields() as $path => $f) {
        $type = $f[2];
        $n = hm_pname($path);
        if ($type === 'img') continue;
        if (in_array($type, ['s', 't', 'l'], true)) {
            foreach (['ru' => $ru, 'kz' => $kz] as $L => $d) {
                if (get_option("options_{$n}_$L") !== false) continue;
                $v = hm_pget($d, $path);
                if (str_starts_with($path, 'site.')) $v = $v[$L];
                update_field("field_{$n}_$L", is_array($v) ? implode("\n", $v) : $v, 'option');
            }
        } elseif ($type === 'S') {
            if (get_option("options_$n") === false) update_field("field_$n", hm_pget($ru, $path), 'option');
        } elseif ($type === 'r') {
            if (get_option("options_$n") !== false) continue;
            $a = hm_pget($ru, $path);
            $b = hm_pget($kz, $path);
            $rows = [];
            foreach ($a as $i => $item) {
                $row = [];
                foreach ($f[3] as $j => $sub) {
                    $sn = $sub[2] ?? "c$j";
                    $va = isset($sub[2]) ? ($item[$sn] ?? '') : $item[$j];
                    $vb = isset($sub[2]) ? ($b[$i][$sn] ?? '') : ($b[$i][$j] ?? '');
                    if ($sub[0] === 's' || $sub[0] === 't') {
                        $row["field_{$n}_{$sn}_ru"] = is_array($va) ? $va['ru'] : $va;
                        $row["field_{$n}_{$sn}_kz"] = is_array($va) ? $va['kz'] : $vb;
                    } elseif ($sub[0] === 'b') {
                        $row["field_{$n}_{$sn}"] = !empty($va) ? 1 : 0;
                    } elseif ($sub[0] !== 'img' && $sub[0] !== 'file') {
                        $row["field_{$n}_{$sn}"] = $va;
                    }
                }
                $rows[] = $row;
            }
            if ($rows) update_field("field_$n", $rows, 'option');
        }
    }
}

add_action('admin_init', function () {
    if (!function_exists('update_field') || !current_user_can('manage_options')) return;
    if (get_option('hm_pages_seeded') === '1') return;
    hm_pages_seed();
    update_option('hm_pages_seeded', '1', false);
});

// Сброс кеша страниц не нужен: тема отдаёт их без кеша. Кеш хостинга (если появится) — сбрасывать после правок.
