<?php
/**
 * ХИММАКС. Страницы сайта отдаёт тема сама (inc/router.php):
 * информационные — готовым HTML из data/pages, каталог и товары — из WooCommerce (inc/catalog.php).
 */
if (!defined('ABSPATH')) exit;

define('HM_DIR', __DIR__);
define('HM_URI', '/wp-content/themes/himmaks/');

require HM_DIR . '/inc/data.php';
require HM_DIR . '/inc/acf.php';
require HM_DIR . '/inc/catalog.php';
require HM_DIR . '/inc/articles.php';
require HM_DIR . '/inc/leads.php';
require HM_DIR . '/inc/pages.php';
require HM_DIR . '/inc/router.php';

add_action('after_setup_theme', function () {
    add_theme_support('woocommerce');
    add_theme_support('post-thumbnails');
    add_theme_support('title-tag');
});

// Каталог без корзины: цена по запросу, заказ через форму или WhatsApp
add_filter('woocommerce_is_purchasable', '__return_false');
