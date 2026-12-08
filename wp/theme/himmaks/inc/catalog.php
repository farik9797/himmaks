<?php
/**
 * Каталог и карточка товара из WooCommerce + ACF. Разметка повторяет render_catalog / render_product
 * из src/build.py: правишь вёрстку там — правь и здесь.
 */
if (!defined('ABSPATH')) exit;

// ------------------------------------------------------------ данные товара

function hm_rows($name, $id) {
    $v = function_exists('get_field') ? get_field($name, $id) : null;
    return is_array($v) ? $v : [];
}

function hm_product($post) {
    $id = $post->ID;
    $slug = get_post_meta($id, 'hm_slug', true) ?: $post->post_name;
    $terms = wp_get_post_terms($id, 'product_cat', ['fields' => 'slugs']);
    $order = array_column(hm_ui()['cats'], 'slug');
    $cats = array_values(array_intersect($order, is_wp_error($terms) ? [] : $terms));
    $primary = get_field('hm_primary_cat', $id);
    if ($primary && in_array($primary, $cats, true)) $cats = array_values(array_unique(array_merge([$primary], $cats)));
    if (!$cats) $cats = [$order[0]];
    $packs = hm_rows('hm_packs', $id);
    // фасовки для карточки и фильтра; у гипохлорита шире, чем на его странице (листинг Satu)
    $card = get_post_meta($id, 'hm_card_packs', true) ?: array_column($packs, 'ru');
    $pk = [];
    foreach ($card as $p) foreach (hm_pack_classes($p) as $c) $pk[$c] = true;
    $wc = wc_get_product($id);
    $img_id = get_post_thumbnail_id($id);
    $src = $img_id ? wp_get_attachment_image_src($img_id, 'woocommerce_single') : null;
    $uses = get_field('hm_uses', $id) ?: [];
    $use_order = array_column(hm_ui()['uses'], 'key');
    return [
        'id' => $id, 'sku' => $wc ? $wc->get_sku() : '', 'slug' => $slug, 'slug_kz' => get_post_meta($id, 'hm_slug_kz', true) ?: $slug,
        'name' => ['ru' => $post->post_title, 'kz' => get_field('hm_name_kz', $id) ?: $post->post_title],
        'cats' => $cats, 'stock' => $wc ? $wc->is_in_stock() : true,
        'packs' => $packs, 'card_packs' => $card, 'pk' => array_values(array_intersect(['s', 'm', 'l'], array_keys($pk))),
        'uses' => array_values(array_intersect($use_order, $uses)),
        'img' => $src ? ['url' => $src[0], 'w' => $src[1], 'h' => $src[2], 'alt' => get_post_meta($img_id, '_wp_attachment_image_alt', true)] : null,
        'img_full' => $img_id ? wp_get_attachment_image_url($img_id, 'full') : null,
    ];
}

function hm_product_url($g, $L) {
    $cat = $g['cats'][0];
    return $L === 'kz' ? 'kz/katalog/' . hm_ui()['kz_cat'][$cat] . '/' . $g['slug_kz'] . '/'
                       : 'catalog/' . $cat . '/' . $g['slug'] . '/';
}

function hm_all_products() {
    static $all = null;
    if ($all === null) {
        $posts = get_posts(['post_type' => 'product', 'post_status' => 'publish', 'numberposts' => -1,
                            'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC']]);
        $all = array_map('hm_product', $posts);
        usort($all, fn($a, $b) => (int) !$a['stock'] <=> (int) !$b['stock']);  // сначала в наличии, порядок внутри сохраняется
    }
    return $all;
}

function hm_pack_text($packs, $L) {
    return implode(', ', array_map(fn($p) => $L === 'kz' ? ($p['kz'] ?: hm_pack_kz($p['ru'])) : $p['ru'], $packs));
}

// ------------------------------------------------------------ общие куски

function hm_chrome($L) { return hm_json('chrome')[$L]; }

function hm_head($L, $title, $desc, $here, $alts, $og, $nodes, $og_type = 'website', $page_type = 'WebPage') {
    $D = hm_ui()['domain'];
    $url = "$D/$here";
    $page = ['@type' => $page_type, '@id' => "$url#webpage", 'url' => $url, 'name' => $title, 'description' => $desc,
             'inLanguage' => hm_t($L)['lang'], 'isPartOf' => ['@id' => "$D/#website"],
             'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => "$D/$og"]];
    $out = [];
    foreach ($nodes as $x) {
        if ($x['@type'] === 'BreadcrumbList') { $x['@id'] = "$url#breadcrumb"; $page['breadcrumb'] = ['@id' => $x['@id']]; }
        elseif ($x['@type'] === 'Product') { $x['@id'] = "$url#product"; $x['mainEntityOfPage'] = ['@id' => $page['@id']]; $page['mainEntity'] = ['@id' => $x['@id']]; }
        elseif ($x['@type'] === 'ItemList') { $x['@id'] = "$url#items"; $page['mainEntity'] = ['@id' => $x['@id']]; }
        $out[] = $x;
    }
    $c = hm_json('chrome');
    $graph = ['@context' => 'https://schema.org', '@graph' => array_merge([$c['graph_org'], $c['graph_site'], $page], $out)];
    $ld = '<script type="application/ld+json">' . wp_json_encode($graph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';
    return strtr(hm_chrome($L)['head'], [
        '@@TITLE@@' => hm_e($title), '@@DESC@@' => hm_e($desc), '@@HERE@@' => $here,
        '@@ALT_RU@@' => $alts['ru'], '@@ALT_KZ@@' => $alts['kz'], '@@OG@@' => ltrim($og, '/'),
        '@@OGTYPE@@' => $og_type, '@@LD@@' => $ld,
    ]);
}

function hm_header($L, $alts) {
    return strtr(hm_chrome($L)['header'], ['"@@ALT_RU@@"' => '"/' . $alts['ru'] . '"', '"@@ALT_KZ@@"' => '"/' . $alts['kz'] . '"']);
}

function hm_cta($L, $wa_text) {
    return str_replace(rawurlencode('@@WA@@'), rawurlencode($wa_text), hm_chrome($L)['cta']);
}

function hm_quote($L, $product = null, $packs = []) {
    $c = hm_chrome($L);
    if ($product === null) return $c['quote_general'];
    $html = str_replace('@@PRODUCT@@', hm_e($product), $c['quote']);
    if ($packs) {
        $opts = implode('', array_map(fn($p) => '<option>' . hm_e($L === 'kz' ? ($p['kz'] ?: $p['ru']) : $p['ru']) . '</option>', $packs));
        return str_replace('<option>@@PACK@@</option>', $opts, $html);
    }
    $input = '<input name="pack" placeholder="' . hm_e(hm_t($L)['f_pack_ph']) . '">';
    return preg_replace('~<span class="select"><select name="pack">.*?</span>~s', $input, $html, 1);
}

function hm_goods_card($g, $L) {
    $t = hm_t($L);
    $name = $g['name'][$L];
    $href = '/' . hm_product_url($g, $L);
    $cat = hm_cat($g['cats'][0])[$L];
    $tail = str_ends_with($name, '»') ? '»' : '';
    $title = '<a href="' . $href . '">' . hm_e($tail ? mb_substr($name, 0, -1) : $name) . '</a>' . $tail;
    $img = $g['img'] ? '<img src="' . esc_url($g['img']['url']) . '" width="480" height="480" alt="' . hm_e($name) . '" loading="lazy" decoding="async">' : '';
    $stock = $g['stock'] ? '<p class="status">' . hm_icon('circle-check') . hm_e($t['in_stock']) . '</p>'
                         : '<p class="status status-off">' . hm_e($t['out_stock']) . '</p>';
    $cp = implode(', ', $g['card_packs']);
    $pack = $cp ? '<p class="card-pack">' . hm_e($t['f_pack_short']) . ': ' . hm_e($L === 'kz' ? hm_pack_kz($cp) : $cp) . '</p>' : '';
    return '<li class="card" data-cats="' . hm_e(implode(' ', $g['cats'])) . '" data-name="' . hm_e(mb_strtolower($name)) . '" data-stock="' . (int) $g['stock'] . '" '
        . 'data-use="' . hm_e(implode(' ', $g['uses'])) . '" data-pack="' . hm_e(implode(' ', $g['pk'])) . '">'
        . '<a class="card-media" href="' . $href . '" tabindex="-1" aria-hidden="true">' . $img . '</a>'
        . '<div class="card-body"><p class="card-cat">' . hm_e($cat) . '</p><h3 class="card-title">' . $title . '</h3>' . $pack . $stock
        . '<div class="card-actions"><button class="btn btn-primary btn-sm" type="button" data-quote data-product="' . hm_e($name) . '">' . hm_e($t['quote']) . '</button>'
        . '<a class="text-link card-more" href="' . $href . '">' . hm_e($t['more']) . '</a></div></div></li>';
}

function hm_crumbs_html($L, $items) {
    $t = hm_t($L);
    $li = '<li><a href="/' . hm_url('home', $L) . '">' . hm_e($t['home']) . '</a></li>';
    foreach ($items as $i => [$name, $href]) {
        $li .= $i === count($items) - 1 ? '<li aria-current="page">' . hm_e($name) . '</li>' : '<li><a href="' . $href . '">' . hm_e($name) . '</a></li>';
    }
    return '<nav class="crumbs" aria-label="breadcrumbs"><ol>' . $li . '</ol></nav>';
}

// ------------------------------------------------------------ каталог

function hm_render_catalog($L) {
    $t = hm_t($L);
    $here = hm_url('catalog', $L);
    $goods = hm_all_products();
    $cats = hm_ui()['cats'];
    $n = count($goods);
    $count = fn($fn) => count(array_filter($goods, $fn));
    $groups = '<label class="group"><input type="radio" name="cat" value="" checked><span>' . hm_e($t['all_goods']) . '</span><span class="group-n">' . $n . '</span></label>';
    foreach ($cats as $c) {
        $groups .= '<label class="group"><input type="radio" name="cat" value="' . $c['slug'] . '"><span>' . hm_e($c[$L]) . '</span><span class="group-n">'
            . $count(fn($g) => in_array($c['slug'], $g['cats'], true)) . '</span></label>';
    }
    $checks = function ($name, $opts, $key) use ($goods, $L, $count) {
        $h = '';
        foreach ($opts as $o) {
            $h .= '<label class="check"><input type="checkbox" name="' . $name . '" value="' . $o['key'] . '"><span>' . hm_e($o['label'][$L]) . '</span>'
                . '<span class="group-n">' . $count(fn($g) => in_array($o['key'], $g[$key], true)) . '</span></label>';
        }
        return $h;
    };
    $packed = $count(fn($g) => (bool) $g['pk']);
    $cards = implode('', array_map(fn($g) => hm_goods_card($g, $L), $goods));
    $lead = strtr($t['cat_lead'], ['{n}' => $n, '{g}' => count($cats), '{pos}' => hm_plural($n, $t['pos'])]);
    $D = hm_ui()['domain'];
    $bc = ['@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => $t['home'], 'item' => "$D/" . hm_url('home', $L)],
        ['@type' => 'ListItem', 'position' => 2, 'name' => $t['catalog'], 'item' => "$D/$here"]]];
    $items = ['@type' => 'ItemList', 'numberOfItems' => $n, 'itemListElement' => array_map(fn($i, $g) =>
        ['@type' => 'ListItem', 'position' => $i + 1, 'url' => "$D/" . hm_product_url($g, $L), 'name' => $g['name'][$L]], array_keys($goods), $goods)];
    $alts = hm_ui()['urls']['catalog'];
    $c = hm_chrome($L);

    echo hm_head($L, $t['cat_title'], $t['cat_desc'], $here, $alts, HM_URI . 'img/ui/head-catalog.webp', [$bc, $items], 'website', 'CollectionPage');
    echo hm_header($L, $alts);
    echo '<main id="main">
  <section class="product-head">
    <img class="head-bg" src="' . HM_URI . 'img/ui/head-catalog.webp" width="562" height="330" alt="" fetchpriority="high" decoding="async">
    <div class="container">
      ' . hm_crumbs_html($L, [[$t['catalog'], '']]) . '
      <h1>' . hm_e($t['cat_h']) . '</h1>
      <p class="lead">' . hm_e($lead) . '</p>
      <label class="search"><span class="visually-hidden">' . hm_e($t['search']) . '</span>' . hm_icon('search-check') . '<input type="search" name="q" placeholder="' . hm_e($t['search_ph']) . '" autocomplete="off"></label>
    </div>
  </section>
  <div class="container catalog-layout">
    <aside class="catalog-aside">
      <details class="filters" open>
        <summary>' . hm_icon('sliders-horizontal') . hm_e($t['filters']) . '</summary>
        <fieldset class="groups"><legend>' . hm_e($t['groups']) . '</legend>' . $groups . '</fieldset>
        <fieldset class="facet"><legend>' . hm_e($t['f_use']) . '</legend>' . $checks('fuse', hm_ui()['uses'], 'uses') . '</fieldset>
        <fieldset class="facet"><legend>' . hm_e($t['f_pack_short']) . '</legend>' . $checks('fpack', hm_ui()['pack_classes'], 'pk') . '
          <p class="facet-note">' . hm_e(strtr($t['pack_note'], ['{n}' => $packed, '{m}' => $n])) . '</p></fieldset>
        <label class="check"><input type="checkbox" name="stock"><span>' . hm_e($t['only_stock']) . '</span></label>
        <button class="text-link reset" type="button" data-reset>' . hm_e($t['reset']) . '</button>
      </details>
      <div class="aside-cta"><h2>' . hm_e($t['aside_h']) . '</h2><p>' . hm_e($t['aside_p']) . '</p>
        <button class="btn btn-primary btn-sm" type="button" data-quote data-general>' . hm_e($t['ask']) . '</button></div>
    </aside>
    <section class="catalog-main" aria-label="' . hm_e($t['catalog']) . '">
      <div class="toolbar">
        <p class="found" aria-live="polite">' . hm_e($t['found']) . ' <strong data-count>' . $n . '</strong></p>
        <label class="sort"><span>' . hm_e($t['sort']) . '</span><span class="select"><select name="sort"><option value="default">' . hm_e($t['sort_default']) . '</option><option value="az">' . hm_e($t['sort_az']) . '</option></select>' . hm_icon('chevron-down', 'icon select-chev') . '</span></label>
      </div>
      <ul class="cards" data-cards>' . $cards . '</ul>
      <div class="empty" hidden data-empty><h2>' . hm_e($t['empty_h']) . '</h2><p>' . hm_e($t['empty_p']) . '</p>
        <button class="btn btn-ghost btn-sm" type="button" data-reset>' . hm_e($t['reset']) . '</button></div>
      <button class="btn btn-ghost more-btn" type="button" data-more hidden>' . hm_e($t['show_more']) . '</button>
    </section>
  </div>
  ' . $c['why'] . '
  ' . hm_cta($L, $t['wa_hello']) . '
</main>
';
    echo $c['footer'] . hm_quote($L);
}

// ------------------------------------------------------------ карточка товара

function hm_render_product($post, $L) {
    $t = hm_t($L);
    $g = hm_product($post);
    $id = $g['id'];
    $here = hm_product_url($g, $L);
    $alts = ['ru' => hm_product_url($g, 'ru'), 'kz' => hm_product_url($g, 'kz')];
    $D = hm_ui()['domain'];
    $url = "$D/$here";
    $name = $g['name'][$L];
    $cat_slug = $g['cats'][0];
    $cat = hm_cat($cat_slug)[$L];
    $cat_url = '/' . hm_url('catalog', $L);
    $ids = $t['ids'];
    $f = fn($row, $k) => trim((string) ($row["{$k}_$L"] ?? '')) !== '' ? $row["{$k}_$L"] : ($row["{$k}_ru"] ?? '');
    $specs = array_values(array_filter(hm_rows('hm_specs', $id), fn($s) => trim($f($s, 'value')) !== ''));
    $key_specs = array_filter($specs, fn($s) => !empty($s['key']));
    $storage = array_values(array_filter(hm_rows('hm_storage', $id), fn($s) => trim($f($s, 'value')) !== ''));
    $apps = hm_rows('hm_apps', $id);
    $docs = hm_rows('hm_docs', $id);
    $short = get_field("hm_short_$L", $id) ?: strtr($t['lead_auto'], ['{cat}' => $cat]);
    $seo_t = get_field("hm_seo_title_$L", $id) ?: strtr($t['seo_title'], ['{name}' => $name]);
    $pack_seo = $g['packs'] ? strtr($t['seo_pack'], ['{packs}' => hm_pack_text($g['packs'], $L)]) : '';
    $seo_d = get_field("hm_seo_desc_$L", $id) ?: strtr($t['seo_desc'], ['{name}' => $name, '{pack}' => $pack_seo]);

    $desc_ru = apply_filters('the_content', $post->post_content);
    $desc_kz = $L === 'kz' ? (string) get_field('hm_desc_kz', $id) : '';
    $desc = $L === 'kz' && trim(wp_strip_all_tags($desc_kz)) !== '' ? $desc_kz : $desc_ru;
    $desc_lang = $L === 'kz' && $desc === $desc_ru ? ' lang="ru"' : '';
    $has_desc = trim(wp_strip_all_tags($desc)) !== '';

    $dl = fn($rows) => implode('', array_map(fn($s) => '<div class="spec-row"><dt>' . hm_e($f($s, 'label')) . '</dt><dd>' . hm_e($f($s, 'value')) . '</dd></div>', $rows));

    if ($g['img']) {
        $sq = $g['img']['w'] === $g['img']['h'] ? ' gallery-sq' : '';
        $gallery = '<button class="gallery-main" type="button" data-zoom aria-label="' . hm_e($t['zoom']) . '">'
            . '<img class="gallery-img' . $sq . '" src="' . esc_url($g['img']['url']) . '" width="' . $g['img']['w'] . '" height="' . $g['img']['h'] . '" alt="' . hm_e($g['img']['alt'] ?: $name) . '" fetchpriority="high" decoding="async">'
            . '<span class="zoom-hint">' . hm_icon('search-check') . '</span></button>';
    } else {
        $gallery = '<div class="gallery-empty">' . hm_icon('image') . '<p>' . hm_e($t['no_photo']) . '</p></div>';
    }
    $status = $g['stock'] ? '<p class="status">' . hm_icon('circle-check') . hm_e($t['in_stock']) . '</p>'
                          : '<p class="status status-off">' . hm_e($t['out_stock']) . '</p>';
    $packs = '';
    if ($g['packs']) {
        $packs = '<fieldset class="packs"><legend>' . hm_e($t['packs']) . '</legend><div class="pack-list">';
        foreach ($g['packs'] as $i => $p) {
            $v = hm_e($L === 'kz' ? ($p['kz'] ?: $p['ru']) : $p['ru']);
            $packs .= '<label class="pack"><input type="radio" name="pack" value="' . $v . '"' . ($i === 0 ? ' checked' : '') . '><span>' . $v . '</span></label>';
        }
        $packs .= '</div></fieldset>';
    }
    $apps_html = implode('', array_map(fn($a) => '<li class="app">' . hm_icon($a['icon'], 'icon app-icon') . '<h3>' . hm_e($f($a, 'title')) . '</h3>'
        . (trim($f($a, 'text')) !== '' ? '<p>' . hm_e($f($a, 'text')) . '</p>' : '') . '</li>', $apps));
    $doc_rows = '';
    foreach ($docs as $d) {
        $title = $f($d, 'title');
        $file = $d['file'] ?? null;
        $meta = $file ? strtoupper(pathinfo($file['filename'], PATHINFO_EXTENSION)) . ', ' . size_format($file['filesize']) : '';
        $act = $file
            ? '<a class="btn btn-ghost btn-sm" href="' . esc_url($file['url']) . '" target="_blank" rel="noopener">' . hm_icon('eye') . hm_e($t['doc_open']) . '</a>'
              . '<a class="btn btn-ghost btn-sm" href="' . esc_url($file['url']) . '" download>' . hm_icon('download') . hm_e($t['doc_download']) . '</a>'
            : '<a class="btn btn-ghost btn-sm" href="' . esc_url(hm_wa_link(strtr($t['doc_wa'], ['{doc}' => $title, '{product}' => $name]))) . '" target="_blank" rel="noopener">' . hm_icon('whatsapp') . hm_e($t['doc_request']) . '</a>';
        $doc_rows .= '<li class="doc">' . hm_icon('file-text', 'icon doc-icon') . '<div class="doc-text"><p class="doc-title">' . hm_e($title) . '</p>'
            . '<p class="doc-meta">' . hm_e($f($d, 'type')) . ($meta ? ', ' . hm_e($meta) : '') . '</p></div><div class="doc-actions">' . $act . '</div></li>';
    }
    $sections = [[$ids[0], $t['tabs'][0], $has_desc], [$ids[1], $t['tabs'][1], (bool) $apps], [$ids[2], $t['tabs'][2], (bool) $specs],
                 [$ids[3], $t['tabs'][3], (bool) $storage], [$ids[4], $t['tabs'][4], (bool) $docs]];
    $tabs = implode('', array_map(fn($s) => $s[2] ? '<li><a href="#' . $s[0] . '">' . hm_e($s[1]) . '</a></li>' : '', $sections));
    $same = array_slice(array_values(array_filter(hm_all_products(), fn($x) => in_array($cat_slug, $x['cats'], true) && $x['id'] !== $id)), 0, 8);
    $related = $same ? '<section class="container block" aria-labelledby="related-h"><div class="block-head"><h2 id="related-h">' . hm_e($t['h_related']) . '</h2>'
        . '<a class="text-link" href="' . $cat_url . '?cat=' . $cat_slug . '">' . hm_e($t['related_all']) . '</a></div>'
        . '<ul class="rail" tabindex="0">' . implode('', array_map(fn($x) => hm_goods_card($x, $L), $same)) . '</ul></section>' : '';

    $crumbs = [[$t['home'], "$D/" . hm_url('home', $L)], [$t['catalog'], "$D/" . hm_url('catalog', $L)],
               [$cat, "$D/" . hm_url('catalog', $L) . "?cat=$cat_slug"], [$name, $url]];
    $bc = ['@type' => 'BreadcrumbList', 'itemListElement' => array_map(fn($i, $c) =>
        ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1]], array_keys($crumbs), $crumbs)];
    $ld = ['@type' => 'Product', 'name' => $name, 'description' => $short, 'category' => $cat, 'url' => $url,
           'image' => $g['img_full'] ? [$g['img_full']] : [], 'sku' => $g['sku'] ?: (string) $id,
           'additionalProperty' => array_map(fn($s) => ['@type' => 'PropertyValue', 'name' => $f($s, 'label'), 'value' => $f($s, 'value')], $specs)];
    foreach ($specs as $s) {
        if (in_array($s['label_ru'], ['Страна производства', 'Страна производитель'], true)) { $ld['countryOfOrigin'] = ['@type' => 'Country', 'name' => $f($s, 'value')]; break; }
    }
    if (preg_match('~<p>(.*?)</p>~s', $desc, $m) && mb_strlen(wp_strip_all_tags($m[1])) > 60) $ld['description'] = html_entity_decode(wp_strip_all_tags($m[1]));
    $og = $g['img_full'] ? wp_parse_url($g['img_full'], PHP_URL_PATH) : HM_URI . 'img/logo.webp';
    $c = hm_chrome($L);
    $wa_text = strtr($t['wa_text'], ['{product}' => $name]);

    echo hm_head($L, $seo_t, $seo_d, $here, $alts, $og, [$bc, $ld], 'product', 'ItemPage');
    echo hm_header($L, $alts);
    echo '<main id="main">
  <section class="product-head">
    <img class="head-bg" src="' . HM_URI . 'img/ui/head-product.webp" width="711" height="426" alt="" loading="lazy" decoding="async">
    <div class="container">
      ' . hm_crumbs_html($L, [[$t['catalog'], $cat_url], [$cat, $cat_url . '?cat=' . $cat_slug], [$name, '']]) . '
      <h1>' . hm_e($name) . '</h1>
      <p class="lead">' . hm_e($short) . '</p>
    </div>
  </section>
  <section class="product-main container" aria-label="' . hm_e($name) . '">
    <div class="gallery">' . $gallery . '</div>
    <div class="buybox">
      ' . $status . '
      <h2 class="buybox-h">' . hm_e($t['key_specs']) . '</h2>
      <dl class="specs specs-key">' . $dl($key_specs) . '</dl>
      ' . $packs . '
      <div class="actions">
        <button class="btn btn-primary" type="button" data-quote>' . hm_e($t['quote']) . '</button>
        <a class="btn btn-ghost" href="' . esc_url(hm_wa_link($wa_text)) . '" target="_blank" rel="noopener" data-wa>' . hm_icon('whatsapp') . hm_e($t['whatsapp']) . '</a>
      </div>
      <p class="price-note">' . hm_e($t['price_note']) . '</p>
    </div>
  </section>
  <nav class="section-nav" aria-label="' . hm_e($name) . '"><div class="container"><ul>' . $tabs . '</ul></div></nav>
  <div class="container content-grid">
    ' . ($has_desc ? '<section id="' . $ids[0] . '" class="block block-desc"><h2>' . hm_e($t['h_desc']) . '</h2><div class="prose"' . $desc_lang . '>' . $desc . '</div></section>' : '') . '
    ' . ($apps ? '<section id="' . $ids[1] . '" class="block block-apps"><h2>' . hm_e($t['h_papps']) . '</h2><ul class="apps">' . $apps_html . '</ul></section>' : '') . '
  </div>
  <div class="band-light band-panels"><div class="container content-grid">
    ' . ($specs ? '<section id="' . $ids[2] . '" class="block"><h2>' . hm_e($t['h_specs']) . '</h2><dl class="specs specs-full">' . $dl($specs) . '</dl></section>' : '') . '
    ' . ($storage ? '<section id="' . $ids[3] . '" class="block"><h2>' . hm_e($t['h_storage']) . '</h2><dl class="specs specs-full">' . $dl($storage) . '</dl></section>' : '') . '
  </div></div>
  ' . ($docs ? '<section id="' . $ids[4] . '" class="container block block-docs">
    <div class="block-head"><h2>' . hm_e($t['h_pdocs']) . '</h2><a class="text-link" href="/' . hm_url('docs', $L) . '">' . hm_e($t['docs_all']) . '</a></div>
    <ul class="docs">' . $doc_rows . '</ul>
  </section>' : '') . '
  ' . $related . '
  ' . $c['why'] . '
  ' . hm_cta($L, $wa_text) . '
</main>

<dialog class="modal modal-zoom" id="zoom-modal" aria-label="' . hm_e($name) . '">
  <button class="modal-close" type="button" data-close aria-label="' . hm_e($t['close']) . '">' . hm_icon('x') . '</button>
</dialog>
';
    echo $c['footer'] . hm_quote($L, $name, $g['packs']);
}

// ------------------------------------------------------------ баннеры главной

function hm_banners_html($L) {
    $t = hm_t($L);
    $today = current_time('Y-m-d');
    $rows = array_values(array_filter((array) get_field('hm_banners', 'option'), fn($b) =>
        !empty($b['active']) && (empty($b['from']) || $today >= $b['from']) && (empty($b['to']) || $today <= $b['to'])));
    if (!$rows) return '';
    $n = count($rows);
    $slides = '';
    foreach ($rows as $i => $b) {
        $cta_text = hm_e($b["cta_$L"] ?: $b['cta_ru']);
        if ($b['link'] === 'quote') {
            $cta = '<button class="btn btn-primary" type="button" data-quote data-general>' . $cta_text . '</button>';
        } else {
            $href = $b['link'] === 'cat' ? '/' . hm_url('catalog', $L) . ($b['cat'] ? '?cat=' . $b['cat'] : '') : $b['url'];
            $cta = '<a class="btn btn-primary" href="' . esc_url($href) . '">' . $cta_text . '</a>';
        }
        if (!empty($b['upload'])) {
            $img = '<img src="' . esc_url($b['upload']['url']) . '" width="' . (int) $b['upload']['width'] . '" height="' . (int) $b['upload']['height'] . '" alt="' . hm_e($b['upload']['alt']) . '" loading="lazy" decoding="async">';
        } else {
            $file = HM_DIR . '/img/ui/' . $b['image'] . '.webp';
            $sz = is_file($file) ? getimagesize($file) : [0, 0];
            $img = '<img class="" src="' . HM_URI . 'img/ui/' . esc_attr($b['image']) . '.webp" width="' . $sz[0] . '" height="' . $sz[1] . '" alt="" loading="lazy" decoding="async">';
        }
        $slides .= '<li class="banner" id="banner-' . ($i + 1) . '" data-type="' . esc_attr($b['link']) . '" aria-roledescription="' . hm_e($t['banner_slide']) . '" aria-label="' . ($i + 1) . ' / ' . $n . '">'
            . '<div class="banner-text"><h3>' . hm_e($b["title_$L"] ?: $b['title_ru']) . '</h3><p>' . hm_e($b["text_$L"] ?: $b['text_ru']) . '</p>' . $cta . '</div>'
            . '<div class="banner-media">' . $img . '</div></li>';
    }
    $nav = '';
    if ($n > 1) {
        $dots = '';
        for ($i = 0; $i < $n; $i++) $dots .= '<button class="banner-dot" type="button" data-to="' . $i . '" aria-label="' . hm_e($t['banner_go']) . ' ' . ($i + 1) . '"></button>';
        $nav = '<div class="banner-nav"><button class="icon-btn" type="button" data-slide="-1" aria-label="' . hm_e($t['prev']) . '">' . hm_icon('chevron-left') . '</button>'
            . '<div class="banner-dots">' . $dots . '</div><button class="icon-btn" type="button" data-slide="1" aria-label="' . hm_e($t['next']) . '">' . hm_icon('chevron-right') . '</button></div>';
    }
    return '<section class="container block banners" aria-roledescription="' . hm_e($t['banner_region']) . '" aria-label="' . hm_e($t['banners_h']) . '">'
        . '<ul class="banner-track" data-slider tabindex="0">' . $slides . '</ul>' . $nav . '</section>';
}
