<?php
/**
 * Адреса сайта как на превью (src/build.py → urls()): тема сама решает, что показать.
 * Всё, что не нашлось, — страница 404. Админка, wp-json и файлы сюда не попадают.
 */
if (!defined('ABSPATH')) exit;

function hm_send($html, $status = 200) {
    status_header($status);
    header('Content-Type: text/html; charset=utf-8');
    $html = str_replace('data-endpoint=""', 'data-endpoint="' . esc_url(rest_url('hm/v1/quote')) . '"', $html);
    if (get_option('blog_public') === '0') {  // сайт закрыт от поиска, пока идёт сборка
        $html = preg_replace('~</title>~', "</title>\n<meta name=\"robots\" content=\"noindex, nofollow\">", $html, 1);
    }
    $html = hm_apply_pages($html);
    $html = str_replace('</head>', hm_counters(strpos($html, 'page-thanks') !== false) . '</head>', $html);
    echo $html;
    exit;
}

// Яндекс Метрика 114976489 (аккаунт tiu.metrika9) и GA4 G-T0CLME0TET (iprodkz, «Аналитика IPROD»).
// Страница «Спасибо» (после заявки) шлёт цель lead в Метрику и generate_lead в GA4. Редакторов сайта не считаем.
function hm_counters($thanks = false) {
    if (is_user_logged_in() && current_user_can('edit_posts')) return '';
    $ym = 114976489; $ga = 'G-T0CLME0TET';
    return "<script>(function(m,e,t,r,i,k,a){m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};m[i].l=1*new Date();"
        . "for(var j=0;j<document.scripts.length;j++){if(document.scripts[j].src===r){return;}}"
        . "k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)})"
        . "(window,document,'script','https://mc.yandex.ru/metrika/tag.js?id=$ym','ym');"
        . "ym($ym,'init',{ssr:true,webvisor:true,clickmap:true,ecommerce:'dataLayer',referrer:document.referrer,url:location.href,accurateTrackBounce:true,trackLinks:true});"
        . ($thanks ? "ym($ym,'reachGoal','lead');" : '') . "</script>\n"
        . "<script async src=\"https://www.googletagmanager.com/gtag/js?id=$ga\"></script>\n"
        . "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','$ga');"
        . ($thanks ? "gtag('event','generate_lead');" : '') . "</script>\n";
}

function hm_page_file($key, $L) {
    $html = file_get_contents(HM_DIR . "/data/pages/$key-$L.html");
    if ($key === 'home') $html = str_replace('<!--HM:BANNERS-->', hm_banners_html($L), $html);
    return $html;
}

function hm_buffer($fn) {
    ob_start();
    $fn();
    return ob_get_clean();
}

add_action('template_redirect', function () {
    if (is_robots() || is_favicon()) return;
    $path = trim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
    $path = $path === '' || $path === 'index.php' ? '' : rawurldecode($path) . '/';

    if ($path === 'sitemap.xml/') hm_sitemap();
    if ($path === '') hm_route_preview();  // предпросмотр черновика статьи из админки

    foreach (hm_ui()['urls'] as $key => $by_lang) {
        foreach ($by_lang as $L => $p) {
            if ($p !== $path) continue;
            if ($key === 'catalog') hm_send(hm_buffer(fn() => hm_render_catalog($L)));
            if ($key === 'articles') hm_send(hm_buffer(fn() => hm_render_articles($L)));
            hm_send(hm_page_file($key, $L));
        }
    }

    if (preg_match('~^(?:catalog|kz/katalog)/([^/]+)/([^/]+)/$~', $path, $m)) {
        $L = str_starts_with($path, 'kz/') ? 'kz' : 'ru';
        // адрес товара хранится в hm_slug / hm_slug_kz; одноимённые товары различаются группой
        $posts = get_posts(['post_type' => 'product', 'numberposts' => 10, 'meta_query' => ['relation' => 'OR',
            ['key' => 'hm_slug', 'value' => $m[2]], ['key' => 'hm_slug_kz', 'value' => $m[2]]]]);
        if (!$posts && ($p = get_page_by_path($m[2], OBJECT, 'product')) && $p->post_status === 'publish') $posts = [$p];
        foreach ($posts as $post) {
            if (hm_product_url(hm_product($post), $L) === $path) hm_send(hm_buffer(fn() => hm_render_product($post, $L)));
        }
        if ($posts) { wp_safe_redirect('/' . hm_product_url(hm_product($posts[0]), $L), 301); exit; }
    }

    // Старые адреса сайта на Satu (до 12.2026): товар /p<id>-….html, SKU товара = id Satu
    if (preg_match('~^p(\d+)-[^/]*\.html/$~', $path, $m)) {
        $sku = in_array($m[1], ['96314076', '96314093'], true) ? 'gipohlorit-natriya' : $m[1];
        $pid = function_exists('wc_get_product_id_by_sku') ? wc_get_product_id_by_sku($sku) : 0;
        if ($pid && get_post_status($pid) === 'publish') { wp_safe_redirect('/' . hm_product_url(hm_product(get_post($pid)), 'ru'), 301); exit; }
    }
    $satu = ['product_list/' => 'catalog', 'about_us/' => 'about', 'contacts/' => 'contacts', 'delivery_info/' => 'delivery'];
    if (isset($satu[$path]) || preg_match('~^g\d+-[^/]*/$~', $path)) {
        wp_safe_redirect('/' . hm_url($satu[$path] ?? 'catalog', 'ru'), 301);
        exit;
    }

    // Страницы WooCommerce (магазин, корзина, кабинет) не нужны: каталог без корзины
    if (function_exists('is_woocommerce') && (is_shop() || is_cart() || is_checkout() || is_account_page() || is_product_taxonomy())) {
        wp_safe_redirect('/' . hm_url('catalog', 'ru'), 301);
        exit;
    }
    hm_route_articles($path);  // статьи и страницы ленты: /stati/<slug>/, /stati/page/2/
    hm_send(file_get_contents(HM_DIR . '/data/pages/404.html'), 404);
}, 0);

add_filter('robots_txt', function () {
    if (get_option('blog_public') === '0') return "User-agent: *\nDisallow: /\n";
    $D = hm_ui()['domain'];
    $clean = 'cat&q&use&pack';
    return "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\nDisallow: /spasibo/\nDisallow: /kz/rahmet/\n"
        . "Disallow: /*?*q=\nDisallow: /*?*use=\nDisallow: /*?*pack=\n\nUser-agent: Yandex\nDisallow: /wp-admin/\nDisallow: /spasibo/\nDisallow: /kz/rahmet/\n"
        . "Clean-param: $clean /catalog/\nClean-param: $clean /kz/katalog/\n\nSitemap: $D/sitemap.xml\n";
}, 99);

// Свой sitemap с парами RU/KZ; стандартный wp-sitemap выключаем
add_filter('wp_sitemaps_enabled', '__return_false');

function hm_sitemap() {
    $D = hm_ui()['domain'];
    $pairs = [];
    foreach (hm_ui()['urls'] as $key => $by_lang) {
        if ($key !== 'thanks' && $key !== 'articles') $pairs[] = [$by_lang, null, gmdate('Y-m-d')];  // ленту статей добавляет hm_sitemap_articles(), когда в ней есть записи
    }
    foreach (get_posts(['post_type' => 'product', 'post_status' => 'publish', 'numberposts' => -1]) as $post) {
        $g = hm_product($post);
        $pairs[] = [['ru' => hm_product_url($g, 'ru'), 'kz' => hm_product_url($g, 'kz')], $g['img_full'], get_the_modified_date('Y-m-d', $post)];
    }
    $rows = '';
    foreach ($pairs as [$alt, $img, $mod]) {
        foreach (['ru', 'kz'] as $L) {
            $rows .= "<url><loc>$D/{$alt[$L]}</loc><lastmod>$mod</lastmod>"
                . "<xhtml:link rel=\"alternate\" hreflang=\"ru\" href=\"$D/{$alt['ru']}\"/>"
                . "<xhtml:link rel=\"alternate\" hreflang=\"kk\" href=\"$D/{$alt['kz']}\"/>"
                . "<xhtml:link rel=\"alternate\" hreflang=\"x-default\" href=\"$D/{$alt['ru']}\"/>"
                . ($img ? '<image:image><image:loc>' . esc_url($img) . '</image:loc></image:image>' : '') . "</url>\n";
        }
    }
    if (function_exists('hm_sitemap_articles')) $rows .= hm_sitemap_articles($D);
    status_header(200);
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n"
        . $rows . "</urlset>\n";
    exit;
}
