<?php
/**
 * Раздел «Статьи» / «Мақалалар» (добавлен 14.12.2026).
 * Лента: /stati/ и /kz/maqalalar/, статья: /stati/<slug>/ и /kz/maqalalar/<slug>/, страницы ленты: …/page/2/.
 * Статьи — обычные записи WordPress («Записи → Добавить»). Язык записи: рубрика «Мақалалар (қазақша)» (slug maqalalar) — казахская лента,
 * все остальные записи — русская лента. Пока статей нет, на странице аккуратная заглушка.
 */
if (!defined('ABSPATH')) exit;

const HM_POSTS_PER_PAGE = 12;

function hm_at($L) {
    static $t = [
        'ru' => [
            'h' => 'Статьи',
            'title' => 'Статьи ХИММАКС: химия для воды, дезинфекция, промышленная химия',
            'desc' => 'Статьи ХИММАКС о химии для водоподготовки и бассейнов, дезинфицирующих средствах и промышленной химии.',
            'lead' => 'Полезные материалы о химической продукции от ХИММАКС.',
            'empty_h' => 'Скоро здесь появятся статьи',
            'empty_p' => 'Готовим материалы о химии для воды и бассейнов, дезинфицирующих средствах и промышленной химии. А пока поможем подобрать продукт и ответим на вопросы по телефону или в WhatsApp.',
            'read' => 'Читать статью',
            'prev' => 'Назад',
            'next' => 'Дальше',
            'page' => 'Страница',
            'months' => ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'],
        ],
        'kz' => [
            'h' => 'Мақалалар',
            'title' => 'ХИММАКС мақалалары: суға арналған химия, дезинфекция, өнеркәсіптік химия',
            'desc' => 'Су дайындау мен бассейнге арналған химия, дезинфекциялық құралдар және өнеркәсіптік химия туралы ХИММАКС мақалалары.',
            'lead' => 'ХИММАКС-тан химиялық өнімдер туралы пайдалы материалдар.',
            'empty_h' => 'Жақында мұнда мақалалар пайда болады',
            'empty_p' => 'Су мен бассейнге арналған химия, дезинфекциялық құралдар және өнеркәсіптік химия туралы материалдар дайындап жатырмыз. Әзірге өнімді таңдауға көмектесеміз және сұрақтарыңызға телефон немесе WhatsApp арқылы жауап береміз.',
            'read' => 'Мақаланы оқу',
            'prev' => 'Артқа',
            'next' => 'Әрі қарай',
            'page' => 'Бет',
            'months' => ['қаңтар', 'ақпан', 'наурыз', 'сәуір', 'мамыр', 'маусым', 'шілде', 'тамыз', 'қыркүйек', 'қазан', 'қараша', 'желтоқсан'],
        ],
    ];
    return $t[$L];
}

/** Язык записи: рубрика maqalalar — казахский, иначе русский */
function hm_post_lang($post) {
    return has_term('maqalalar', 'category', $post) ? 'kz' : 'ru';
}

/** Путь статьи без ведущего слеша: раскодированный (для сравнения с адресом запроса) или как в ссылке */
function hm_post_url($post, $encoded = false) {
    $slug = $encoded ? $post->post_name : rawurldecode($post->post_name);
    return hm_url('articles', hm_post_lang($post)) . $slug . '/';
}

function hm_post_query($L, $paged = 1) {
    $tax = ['taxonomy' => 'category', 'field' => 'slug', 'terms' => ['maqalalar'], 'operator' => $L === 'kz' ? 'IN' : 'NOT IN'];
    return new WP_Query(['post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => HM_POSTS_PER_PAGE,
        'paged' => max(1, (int) $paged), 'tax_query' => [$tax], 'ignore_sticky_posts' => true, 'no_found_rows' => false]);
}

function hm_post_date($post, $L) {
    $ts = get_post_time('U', false, $post);
    $m = hm_at($L)['months'][(int) date('n', $ts) - 1];
    return $L === 'kz' ? date('Y', $ts) . ' ж. ' . (int) date('j', $ts) . ' ' . $m : (int) date('j', $ts) . ' ' . $m . ' ' . date('Y', $ts);
}

function hm_post_excerpt($post, $words = 30) {
    $txt = has_excerpt($post) ? $post->post_excerpt : strip_shortcodes($post->post_content);
    $txt = trim(preg_replace('~\s+~u', ' ', wp_strip_all_tags(preg_replace('~<[^>]+>~', ' ', $txt))));  // теги → пробел, чтобы абзацы не слипались
    return wp_trim_words($txt, $words, '…');
}

/** Шапка с пунктом «Статьи» как текущим */
function hm_header_articles($L, $alts) {
    $h = str_replace(' aria-current="page"', '', hm_header($L, $alts));
    $href = 'href="/' . hm_url('articles', $L) . '"';
    return str_replace($href . '>', $href . ' aria-current="page">', $h);
}

function hm_articles_head_band($L, $crumbs, $h1, $lead) {
    return '<section class="product-head">
    <img class="head-bg" src="' . HM_URI . 'img/ui/head-catalog.webp" width="562" height="330" alt="" fetchpriority="high" decoding="async">
    <div class="container">
      ' . hm_crumbs_html($L, $crumbs) . '
      <h1>' . hm_e($h1) . '</h1>
      ' . ($lead !== '' ? '<p class="lead">' . $lead . '</p>' : '') . '
    </div>
  </section>';
}

// ------------------------------------------------------------ лента

function hm_render_articles($L, $paged = 1) {
    $t = hm_t($L);
    $a = hm_at($L);
    $q = hm_post_query($L, $paged);
    $base = hm_url('articles', $L);
    $here = $paged > 1 ? $base . "page/$paged/" : $base;
    $D = hm_ui()['domain'];
    $alts = hm_ui()['urls']['articles'];
    $c = hm_chrome($L);

    $cards = '';
    foreach ($q->posts as $p) {
        $href = '/' . hm_post_url($p, true);
        $img = has_post_thumbnail($p)
            ? '<a class="post-card-media" href="' . esc_url($href) . '" tabindex="-1" aria-hidden="true">' . get_the_post_thumbnail($p, 'medium_large', ['loading' => 'lazy', 'decoding' => 'async', 'alt' => '']) . '</a>'
            : '';
        $cards .= '<li class="post-card">' . $img . '<div class="post-card-body">'
            . '<p class="post-date"><time datetime="' . esc_attr(get_post_time('Y-m-d', false, $p)) . '">' . hm_e(hm_post_date($p, $L)) . '</time></p>'
            . '<h2 class="post-card-title"><a href="' . esc_url($href) . '">' . hm_e(get_the_title($p)) . '</a></h2>'
            . '<p class="post-excerpt">' . hm_e(hm_post_excerpt($p)) . '</p>'
            . '<a class="text-link" href="' . esc_url($href) . '">' . hm_e($a['read']) . '</a></div></li>';
    }

    if ($cards) {
        $body = '<ul class="posts">' . $cards . '</ul>';
        if ($q->max_num_pages > 1) {
            $link = fn($n) => '/' . ($n > 1 ? $base . "page/$n/" : $base);
            $body .= '<nav class="posts-pager" aria-label="' . hm_e($a['page']) . '">'
                . ($paged > 1 ? '<a class="btn btn-ghost btn-sm" href="' . $link($paged - 1) . '" rel="prev">' . hm_e($a['prev']) . '</a>' : '')
                . '<span>' . hm_e($a['page']) . ' ' . (int) $paged . ' / ' . (int) $q->max_num_pages . '</span>'
                . ($paged < $q->max_num_pages ? '<a class="btn btn-ghost btn-sm" href="' . $link($paged + 1) . '" rel="next">' . hm_e($a['next']) . '</a>' : '')
                . '</nav>';
        }
    } else {
        $body = '<div class="empty posts-empty">' . hm_icon('file-text', 'icon posts-empty-icon')
            . '<h2>' . hm_e($a['empty_h']) . '</h2><p>' . hm_e($a['empty_p']) . '</p>'
            . '<div class="actions"><a class="btn btn-primary btn-sm" href="/' . hm_url('catalog', $L) . '">' . hm_e($t['hero_cta']) . '</a>'
            . '<a class="btn btn-ghost btn-sm" href="' . esc_url(hm_wa_link($t['wa_hello'])) . '" target="_blank" rel="noopener">' . hm_icon('whatsapp') . hm_e($t['whatsapp']) . '</a></div></div>';
    }

    $bc = ['@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => $t['home'], 'item' => "$D/" . hm_url('home', $L)],
        ['@type' => 'ListItem', 'position' => 2, 'name' => $a['h'], 'item' => "$D/$base"]]];
    $title = $paged > 1 ? $a['title'] . ' | ' . $a['page'] . ' ' . (int) $paged : $a['title'];

    $head = hm_head($L, $title, $a['desc'], $here, $alts, HM_URI . 'img/ui/head-catalog.webp', [$bc], 'website', 'CollectionPage');
    if ($paged > 1) $head = hm_strip_alternates($head);  // у страниц ленты 2+ пары на другом языке может не быть
    echo $head;
    echo hm_header_articles($L, $alts);
    echo '<main id="main">
  ' . hm_articles_head_band($L, [[$a['h'], '']], $a['h'], hm_e($a['lead'])) . '
  <section class="container block posts-page" aria-label="' . hm_e($a['h']) . '">
    ' . $body . '
  </section>
  ' . hm_cta($L, $t['wa_hello']) . '
</main>
';
    echo $c['footer'] . hm_quote($L);
}

function hm_strip_alternates($head) {
    return preg_replace('~<link rel="alternate" hreflang="[^"]*" href="[^"]*">\n?~', '', $head);
}

// ------------------------------------------------------------ статья

function hm_render_post($post, $noindex = false) {
    $L = hm_post_lang($post);
    $t = hm_t($L);
    $a = hm_at($L);
    $D = hm_ui()['domain'];
    $here = hm_post_url($post, true);
    $alts = hm_ui()['urls']['articles'];   // переключатель языка ведёт в ленту другого языка
    $title = get_the_title($post);
    $desc = hm_post_excerpt($post, 28);
    $img = has_post_thumbnail($post) ? (string) get_the_post_thumbnail_url($post, 'large') : '';
    $og = $img ? wp_make_link_relative($img) : HM_URI . 'img/ui/head-catalog.webp';
    $c = hm_chrome($L);

    $GLOBALS['post'] = $post;
    setup_postdata($post);
    $content = apply_filters('the_content', $post->post_content);
    wp_reset_postdata();

    $bc = ['@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => $t['home'], 'item' => "$D/" . hm_url('home', $L)],
        ['@type' => 'ListItem', 'position' => 2, 'name' => $a['h'], 'item' => "$D/" . hm_url('articles', $L)],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $title, 'item' => "$D/$here"]]];
    $art = ['@type' => 'Article', '@id' => "$D/$here#article", 'headline' => $title, 'description' => $desc,
            'datePublished' => get_post_time('c', true, $post), 'dateModified' => get_post_modified_time('c', true, $post),
            'inLanguage' => $t['lang'], 'mainEntityOfPage' => ['@id' => "$D/$here#webpage"], 'author' => ['@id' => "$D/#organization"],
            'publisher' => ['@id' => "$D/#organization"]];
    if ($img) $art['image'] = $img;

    $head = hm_strip_alternates(hm_head($L, $title . ' | ХИММАКС', $desc, $here, $alts, $og, [$bc, $art], 'article', 'WebPage'));
    if ($noindex) $head = preg_replace('~</title>~', "</title>\n<meta name=\"robots\" content=\"noindex, nofollow\">", $head, 1);
    echo $head;
    echo hm_header_articles($L, $alts);
    $date = '<time datetime="' . esc_attr(get_post_time('Y-m-d', false, $post)) . '">' . hm_e(hm_post_date($post, $L)) . '</time>';
    echo '<main id="main">
  ' . hm_articles_head_band($L, [[$a['h'], '/' . hm_url('articles', $L)], [$title, '']], $title, $date) . '
  <section class="container block">
    <article class="prose article-body">
      ' . ($img ? '<figure class="article-cover">' . get_the_post_thumbnail($post, 'large', ['decoding' => 'async']) . '</figure>' : '') . '
      ' . $content . '
    </article>
    <p class="article-back"><a class="text-link" href="/' . hm_url('articles', $L) . '">← ' . hm_e($a['h']) . '</a></p>
  </section>
  ' . hm_cta($L, $t['wa_hello']) . '
</main>
';
    echo $c['footer'] . hm_quote($L);
}

/** Маршруты раздела. Вызывается из inc/router.php до 404. */
function hm_route_articles($path) {
    if (!isset(hm_ui()['urls']['articles'])) return;
    $ru = preg_quote(hm_url('articles', 'ru'), '~');
    $kz = preg_quote(hm_url('articles', 'kz'), '~');

    if (preg_match("~^(?:($ru)|($kz))page/(\\d+)/$~", $path, $m)) {
        $L = $m[1] !== '' ? 'ru' : 'kz';
        $n = (int) $m[3];
        if ($n < 2) { wp_safe_redirect('/' . hm_url('articles', $L), 301); exit; }
        if ($n > hm_post_query($L, 1)->max_num_pages) return;  // нет такой страницы — 404
        hm_send(hm_buffer(fn() => hm_render_articles($L, $n)));
    }

    if (preg_match("~^(?:$ru|$kz)([^/]+)/$~", $path, $m)) {
        $post = get_page_by_path($m[1], OBJECT, 'post');
        if (!$post || $post->post_status !== 'publish') return;
        if (hm_post_url($post) !== $path) { wp_safe_redirect('/' . hm_post_url($post, true), 301); exit; }
        hm_send(hm_buffer(fn() => hm_render_post($post)));
    }
}

/** Предпросмотр черновика из админки (?p=ID&preview=true) — только для тех, кто может его править */
function hm_route_preview() {
    if (empty($_GET['preview'])) return;
    $id = (int) ($_GET['preview_id'] ?? $_GET['p'] ?? 0);
    if (!$id || !current_user_can('edit_post', $id)) return;
    $post = get_post($id);
    if (!$post || $post->post_type !== 'post') return;
    if (!empty($_GET['preview_id']) && ($rev = wp_get_post_autosave($id))) {
        $post = clone $post;
        $post->post_title = $rev->post_title;
        $post->post_content = $rev->post_content;
        $post->post_excerpt = $rev->post_excerpt;
    }
    if ($post->post_name === '') $post->post_name = (string) $post->ID;
    hm_send(hm_buffer(fn() => hm_render_post($post, true)));
}

// Ссылки на записи в админке («Посмотреть запись») — по адресам раздела
add_filter('post_link', function ($url, $post) {
    if ($post->post_status !== 'publish' || $post->post_name === '' || !isset(hm_ui()['urls']['articles'])) return $url;
    return home_url('/' . hm_post_url($post, true));
}, 10, 2);

/** Строки sitemap для раздела: лента (если есть статьи) и сами статьи */
function hm_sitemap_articles($D) {
    if (!isset(hm_ui()['urls']['articles'])) return '';
    $rows = '';
    foreach (['ru', 'kz'] as $L) {
        $q = hm_post_query($L, 1);
        if (!$q->posts) continue;
        $rows .= "<url><loc>$D/" . hm_url('articles', $L) . '</loc><lastmod>' . get_the_modified_date('Y-m-d', $q->posts[0]) . "</lastmod></url>\n";
    }
    foreach (get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1]) as $p) {
        $img = has_post_thumbnail($p) ? '<image:image><image:loc>' . esc_url(get_the_post_thumbnail_url($p, 'large')) . '</image:loc></image:image>' : '';
        $rows .= "<url><loc>$D/" . esc_html(hm_post_url($p, true)) . '</loc><lastmod>' . get_the_modified_date('Y-m-d', $p) . "</lastmod>$img</url>\n";
    }
    return $rows;
}
