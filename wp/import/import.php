<?php
/**
 * Импорт товаров и баннеров ХИММАКС в WooCommerce (повторный запуск обновляет по артикулу).
 * Локально:  wp eval-file wp/import/import.php <папка с products.json, banners.json и img/>
 * На хостинге: вызывается одноразовым скриптом после wp-load.php с $HM_IMPORT_DIR.
 */
if (!defined('ABSPATH')) exit("нужен WordPress\n");
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$dir = rtrim($HM_IMPORT_DIR ?? ($args[0] ?? __DIR__), '/');
$replace_img = array_map('strval', $HM_REPLACE_IMG ?? array_filter(explode(',', $args[1] ?? '')));
$items = json_decode(file_get_contents("$dir/products.json"), true);
$banners = json_decode(file_get_contents("$dir/banners.json"), true);
if (!$items || !function_exists('update_field') || !function_exists('wc_get_product_id_by_sku')) exit("нет данных, ACF или WooCommerce\n");

// Адреса товаров как на превью: /catalog/<группа>/<товар>/
update_option('woocommerce_permalinks', array_merge((array) get_option('woocommerce_permalinks'), [
    'product_base' => '/catalog/%product_cat%/', 'category_base' => 'kategoriya', 'tag_base' => 'metka', 'use_verbose_page_rules' => false,
]));

// Группы в порядке генератора
$term_ids = [];
foreach (hm_ui()['cats'] as $i => $c) {
    $t = get_term_by('slug', $c['slug'], 'product_cat');
    $id = $t ? $t->term_id : wp_insert_term($c['ru'], 'product_cat', ['slug' => $c['slug']])['term_id'];
    wp_update_term($id, 'product_cat', ['name' => $c['ru']]);
    update_term_meta($id, 'order', $i);
    $term_ids[$c['slug']] = $id;
}

$made = $updated = 0;
foreach ($items as $it) {
    $pid = wc_get_product_id_by_sku($it['sku']);
    $p = $pid ? wc_get_product($pid) : new WC_Product_Simple();
    $pid ? $updated++ : $made++;
    $p->set_name($it['name']);
    $p->set_slug($it['slug']);
    $p->set_sku($it['sku']);
    $p->set_status('publish');
    $p->set_catalog_visibility('visible');
    $p->set_description($it['desc_ru']);
    $p->set_menu_order($it['order']);
    $p->set_stock_status($it['stock'] ? 'instock' : 'outofstock');
    $p->set_category_ids(array_map(fn($s) => $term_ids[$s], $it['cats']));
    $pid = $p->save();

    // замена фото: артикулы в $HM_REPLACE_IMG (или --replace-img=1,2 в wp eval-file) — старое вложение удаляется
    if (in_array($it['sku'], $replace_img, true) && ($old = get_post_thumbnail_id($pid))) {
        delete_post_thumbnail($pid);
        wp_delete_attachment($old, true);
    }
    if (!get_post_thumbnail_id($pid)) {
        $src = "$dir/img/" . basename($it['image']);
        if (is_file($src)) {
            $tmp = wp_tempnam($src);
            copy($src, $tmp);
            $att = media_handle_sideload(['name' => $it['slug'] . '.webp', 'tmp_name' => $tmp], $pid, $it['name']);
            if (!is_wp_error($att)) {
                set_post_thumbnail($pid, $att);
                update_post_meta($att, '_wp_attachment_image_alt', $it['image_alt']['ru']);
            } else {
                echo "фото {$it['sku']}: {$att->get_error_message()}\n";
            }
        } else {
            echo "нет файла фото: $src\n";
        }
    }

    $fields = [
        'field_hm_name_kz' => $it['name_kz'], 'field_hm_short_ru' => $it['short']['ru'], 'field_hm_short_kz' => $it['short']['kz'],
        'field_hm_primary_cat' => $it['cats'][0], 'field_hm_uses' => $it['uses'], 'field_hm_desc_kz' => $it['desc_kz'],
        'field_hm_specs' => $it['specs'], 'field_hm_packs' => $it['packs'], 'field_hm_storage' => $it['storage'],
        'field_hm_apps' => $it['apps'], 'field_hm_docs' => $it['docs'],
        'field_hm_seo_title_ru' => $it['seo']['ru']['title'], 'field_hm_seo_title_kz' => $it['seo']['kz']['title'],
        'field_hm_seo_desc_ru' => $it['seo']['ru']['description'], 'field_hm_seo_desc_kz' => $it['seo']['kz']['description'],
    ];
    foreach ($fields as $k => $v) update_field($k, $v, $pid);
    if ($it['pack_hint'] !== array_column($it['packs'], 'ru')) update_post_meta($pid, 'hm_card_packs', $it['pack_hint']);
    else delete_post_meta($pid, 'hm_card_packs');
    // адрес товара: WP делает post_name уникальным (-2), а у одноимённых товаров в разных группах адрес свой
    update_post_meta($pid, 'hm_slug', $it['slug']);
    if (!empty($it['slug_kz'])) update_post_meta($pid, 'hm_slug_kz', $it['slug_kz']);
    else delete_post_meta($pid, 'hm_slug_kz');
}

$rows = [];
foreach ($banners as $b) {
    $l = $b['link'];
    $q = [];
    if (!empty($l['query'])) parse_str(ltrim($l['query'], '?'), $q);
    $rows[] = [
        'active' => 1, 'from' => $b['from'] ?: '', 'to' => $b['to'] ?: '',
        'title_ru' => $b['title']['ru'], 'title_kz' => $b['title']['kz'], 'text_ru' => $b['text']['ru'], 'text_kz' => $b['text']['kz'],
        'cta_ru' => $b['cta']['ru'], 'cta_kz' => $b['cta']['kz'],
        'link' => !empty($l['quote']) ? 'quote' : (!empty($l['url']) ? 'url' : 'cat'),
        'cat' => $q['cat'] ?? '', 'url' => $l['url'] ?? '', 'image' => $b['image'], 'upload' => '',
    ];
}
update_field('field_hm_banners', $rows, 'option');
flush_rewrite_rules();
echo "товаров: новых $made, обновлено $updated; баннеров: " . count($rows) . "\n";
