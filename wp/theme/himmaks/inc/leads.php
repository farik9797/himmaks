<?php
/**
 * Заявки с формы «Запросить цену»: POST /wp-json/hm/v1/quote.
 * Сохраняются в админке (Заявки) и уходят письмом на почту из ui.json (site.email).
 */
if (!defined('ABSPATH')) exit;

add_action('init', function () {
    register_post_type('hm_lead', [
        'label' => 'Заявки', 'labels' => ['name' => 'Заявки', 'singular_name' => 'Заявка', 'all_items' => 'Все заявки'],
        'public' => false, 'show_ui' => true, 'menu_icon' => 'dashicons-email-alt', 'menu_position' => 25,
        'supports' => ['title', 'editor'], 'capability_type' => 'post', 'map_meta_cap' => true,
        'capabilities' => ['create_posts' => 'do_not_allow'],
    ]);
});

add_action('rest_api_init', function () {
    register_rest_route('hm/v1', '/quote', [
        'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => 'hm_quote_submit',
    ]);
});

function hm_quote_submit(WP_REST_Request $r) {
    $f = [];
    foreach (['product' => 200, 'name' => 100, 'phone' => 40, 'pack' => 100, 'region' => 100, 'comment' => 2000] as $k => $max) {
        $f[$k] = mb_substr(sanitize_textarea_field((string) $r->get_param($k)), 0, $max);
    }
    if ($r->get_param('website')) return new WP_REST_Response(['ok' => true], 200);  // ловушка для ботов
    if ($f['name'] === '' || strlen(preg_replace('/\D/', '', $f['phone'])) < 10) {
        return new WP_REST_Response(['ok' => false, 'error' => 'validation'], 422);
    }
    // не больше 5 заявок с одного адреса за 10 минут
    $key = 'hm_q_' . md5($_SERVER['REMOTE_ADDR'] ?? '');
    $n = (int) get_transient($key);
    if ($n >= 5) return new WP_REST_Response(['ok' => false, 'error' => 'rate'], 429);
    set_transient($key, $n + 1, 10 * MINUTE_IN_SECONDS);

    $labels = ['product' => 'Товар', 'name' => 'Имя', 'phone' => 'Телефон', 'pack' => 'Фасовка', 'region' => 'Регион', 'comment' => 'Комментарий'];
    $lines = [];
    foreach ($labels as $k => $l) if ($f[$k] !== '') $lines[] = "$l: {$f[$k]}";
    $page = esc_url_raw((string) $r->get_header('referer'));
    if ($page) $lines[] = "Страница: $page";
    $body = implode("\n", $lines);
    $title = 'Заявка: ' . ($f['product'] ?: 'общий вопрос') . ' — ' . $f['name'];

    $id = wp_insert_post(['post_type' => 'hm_lead', 'post_status' => 'private', 'post_title' => $title, 'post_content' => $body], true);
    $sent = wp_mail(hm_ui()['site']['email'], $title, $body);
    if (is_wp_error($id) && !$sent) return new WP_REST_Response(['ok' => false, 'error' => 'save'], 500);
    if (!is_wp_error($id)) update_post_meta($id, 'hm_mail_sent', $sent ? 1 : 0);
    return new WP_REST_Response(['ok' => true], 200);
}
