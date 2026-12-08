<?php
/** Данные из генератора: строки интерфейса, куски вёрстки, иконки. */
if (!defined('ABSPATH')) exit;

function hm_json($name) {
    static $cache = [];
    if (!isset($cache[$name])) {
        $cache[$name] = json_decode(file_get_contents(HM_DIR . "/data/$name.json"), true);
    }
    return $cache[$name];
}

function hm_ui() { return hm_json('ui'); }
function hm_t($L) { return hm_ui()['ui'][$L]; }

function hm_icon($name, $cls = 'icon') {
    $icons = hm_json('icons');
    return isset($icons[$name]) ? str_replace('@@CLS@@', esc_attr($cls), $icons[$name]) : '';
}

function hm_cat($slug) {
    foreach (hm_ui()['cats'] as $c) if ($c['slug'] === $slug) return $c;
    return null;
}

/** Путь страницы от корня без ведущего слеша, как в urls() генератора: catalog/, kz/katalog/ */
function hm_url($key, $L) { return hm_ui()['urls'][$key][$L]; }

function hm_wa_link($text) {
    return 'https://wa.me/' . hm_ui()['site']['whatsapp'] . '?text=' . rawurlencode($text);
}

function hm_plural($n, $forms) {
    $n10 = $n % 10; $n100 = $n % 100;
    if ($n10 == 1 && $n100 != 11) return $forms[0];
    if ($n10 >= 2 && $n10 <= 4 && !($n100 >= 12 && $n100 <= 14)) return $forms[1];
    return $forms[2];
}

function hm_e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

/** Фасовка на казахском: замены из генератора (мешок → қап ...) */
function hm_pack_kz($txt) {
    foreach (hm_ui()['pack_kz'] as [$a, $b]) $txt = str_replace($a, $b, $txt);
    return $txt;
}

/** Класс фасовки для фильтра: до 5, 6-30, от 31 кг/л; мл — мелкая, еврокубы и бочки — крупная */
function hm_pack_classes($text) {
    if (mb_strpos($text, 'мл') !== false) return ['s'];
    preg_match_all('/\d+(?:,\d+)?/u', $text, $m);
    $out = [];
    foreach ($m[0] as $x) {
        $n = (float) str_replace(',', '.', $x);
        $out[$n <= 5 ? 's' : ($n <= 30 ? 'm' : 'l')] = true;
    }
    if (preg_match('/еврокуб|бочк/u', $text)) $out['l'] = true;
    return array_keys($out);
}
