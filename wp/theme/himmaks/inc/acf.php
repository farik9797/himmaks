<?php
/** Поля ACF Pro: карточка товара (RU и KZ) и баннеры главной в «Настройках сайта». */
if (!defined('ABSPATH')) exit;

add_action('acf/init', function () {
    if (!function_exists('acf_add_local_field_group')) return;

    acf_add_options_page([
        'page_title' => 'Настройки сайта', 'menu_title' => 'Настройки сайта',
        'menu_slug' => 'hm-settings', 'icon_url' => 'dashicons-admin-generic', 'position' => 59,
    ]);

    $pair = fn($key, $name, $label, $type = 'text') => [
        ['key' => "field_{$key}_ru", 'name' => "{$name}_ru", 'label' => "$label (RU)", 'type' => $type, 'wrapper' => ['width' => 50]],
        ['key' => "field_{$key}_kz", 'name' => "{$name}_kz", 'label' => "$label (KZ)", 'type' => $type, 'wrapper' => ['width' => 50]],
    ];
    $uses = [];
    foreach (hm_ui()['uses'] as $u) $uses[$u['key']] = $u['label']['ru'];
    $icons = array_combine(array_keys(hm_json('icons')), array_keys(hm_json('icons')));
    ksort($icons);

    acf_add_local_field_group([
        'key' => 'group_hm_product', 'title' => 'Карточка товара ХИММАКС', 'position' => 'normal',
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'product']]],
        'fields' => array_merge(
            [['key' => 'field_hm_tab_main', 'label' => 'Основное', 'type' => 'tab']],
            [['key' => 'field_hm_name_kz', 'name' => 'hm_name_kz', 'label' => 'Название (KZ)', 'type' => 'text',
              'instructions' => 'Пусто — как по-русски.']],
            $pair('hm_short', 'hm_short', 'Вводная строка под названием'),
            [['key' => 'field_hm_primary_cat', 'name' => 'hm_primary_cat', 'label' => 'Основная группа (для адреса и крошек)',
              'type' => 'select', 'choices' => array_column(hm_ui()['cats'], 'ru', 'slug'), 'allow_null' => 1]],
            [['key' => 'field_hm_uses', 'name' => 'hm_uses', 'label' => 'Назначение (фильтр каталога)', 'type' => 'checkbox', 'choices' => $uses]],
            [['key' => 'field_hm_desc_kz', 'name' => 'hm_desc_kz', 'label' => 'Описание (KZ)', 'type' => 'wysiwyg', 'media_upload' => 0,
              'instructions' => 'Русское описание — в основном редакторе товара. Пусто — на казахской странице русский текст.']],
            [['key' => 'field_hm_tab_specs', 'label' => 'Характеристики и фасовка', 'type' => 'tab']],
            [['key' => 'field_hm_specs', 'name' => 'hm_specs', 'label' => 'Характеристики', 'type' => 'repeater', 'layout' => 'table',
              'button_label' => 'Добавить строку', 'sub_fields' => array_merge(
                  [['key' => 'field_hm_spec_key', 'name' => 'key', 'label' => 'Рядом с фото', 'type' => 'true_false', 'ui' => 1]],
                  $pair('hm_spec_label', 'label', 'Название'), $pair('hm_spec_value', 'value', 'Значение'))]],
            [['key' => 'field_hm_packs', 'name' => 'hm_packs', 'label' => 'Фасовка', 'type' => 'repeater', 'layout' => 'table',
              'button_label' => 'Добавить фасовку', 'sub_fields' => [
                  ['key' => 'field_hm_pack_ru', 'name' => 'ru', 'label' => 'RU', 'type' => 'text'],
                  ['key' => 'field_hm_pack_kz', 'name' => 'kz', 'label' => 'KZ', 'type' => 'text']]]],
            [['key' => 'field_hm_storage', 'name' => 'hm_storage', 'label' => 'Хранение и отгрузка', 'type' => 'repeater', 'layout' => 'table',
              'button_label' => 'Добавить строку', 'sub_fields' => array_merge(
                  $pair('hm_st_label', 'label', 'Название'), $pair('hm_st_value', 'value', 'Значение'))]],
            [['key' => 'field_hm_tab_apps', 'label' => 'Применение и документы', 'type' => 'tab']],
            [['key' => 'field_hm_apps', 'name' => 'hm_apps', 'label' => 'Где применяется', 'type' => 'repeater', 'layout' => 'block',
              'button_label' => 'Добавить применение', 'sub_fields' => array_merge(
                  [['key' => 'field_hm_app_icon', 'name' => 'icon', 'label' => 'Иконка', 'type' => 'select', 'choices' => $icons]],
                  $pair('hm_app_title', 'title', 'Заголовок'), $pair('hm_app_text', 'text', 'Текст', 'textarea'))]],
            [['key' => 'field_hm_docs', 'name' => 'hm_docs', 'label' => 'Документы', 'type' => 'repeater', 'layout' => 'block',
              'button_label' => 'Добавить документ',
              'instructions' => 'Без файла кнопка «Запросить» открывает WhatsApp с названием документа.',
              'sub_fields' => array_merge(
                  $pair('hm_doc_type', 'type', 'Тип'), $pair('hm_doc_title', 'title', 'Название'),
                  [['key' => 'field_hm_doc_file', 'name' => 'file', 'label' => 'Файл (PDF)', 'type' => 'file', 'return_format' => 'array']])]],
            [['key' => 'field_hm_tab_seo', 'label' => 'SEO', 'type' => 'tab']],
            $pair('hm_seo_title', 'hm_seo_title', 'Title'),
            $pair('hm_seo_desc', 'hm_seo_desc', 'Description', 'textarea')
        ),
    ]);

    $images = [];
    foreach (glob(HM_DIR . '/img/ui/*.webp') as $f) $images[basename($f, '.webp')] = basename($f, '.webp');
    acf_add_local_field_group([
        'key' => 'group_hm_banners', 'title' => 'Баннеры на главной',
        'location' => [[['param' => 'options_page', 'operator' => '==', 'value' => 'hm-settings']]],
        'fields' => [['key' => 'field_hm_banners', 'name' => 'hm_banners', 'label' => 'Баннеры', 'type' => 'repeater',
            'layout' => 'block', 'button_label' => 'Добавить баннер',
            'instructions' => 'Показываются по порядку. Даты «с» и «по» необязательны: вне периода баннер скрыт.',
            'sub_fields' => array_merge(
                [['key' => 'field_hm_b_active', 'name' => 'active', 'label' => 'Показывать', 'type' => 'true_false', 'ui' => 1, 'default_value' => 1, 'wrapper' => ['width' => 20]],
                 ['key' => 'field_hm_b_from', 'name' => 'from', 'label' => 'С', 'type' => 'date_picker', 'return_format' => 'Y-m-d', 'display_format' => 'd.m.Y', 'wrapper' => ['width' => 40]],
                 ['key' => 'field_hm_b_to', 'name' => 'to', 'label' => 'По', 'type' => 'date_picker', 'return_format' => 'Y-m-d', 'display_format' => 'd.m.Y', 'wrapper' => ['width' => 40]]],
                $pair('hm_b_title', 'title', 'Заголовок'), $pair('hm_b_text', 'text', 'Текст', 'textarea'), $pair('hm_b_cta', 'cta', 'Кнопка'),
                [['key' => 'field_hm_b_link', 'name' => 'link', 'label' => 'Кнопка ведёт', 'type' => 'select',
                  'choices' => ['quote' => 'Форма запроса цены', 'cat' => 'Группа каталога', 'url' => 'Ссылка'], 'wrapper' => ['width' => 34]],
                 ['key' => 'field_hm_b_cat', 'name' => 'cat', 'label' => 'Группа', 'type' => 'select', 'choices' => array_column(hm_ui()['cats'], 'ru', 'slug'), 'allow_null' => 1, 'wrapper' => ['width' => 33]],
                 ['key' => 'field_hm_b_url', 'name' => 'url', 'label' => 'Ссылка', 'type' => 'text', 'wrapper' => ['width' => 33]],
                 ['key' => 'field_hm_b_image', 'name' => 'image', 'label' => 'Картинка из темы', 'type' => 'select', 'choices' => $images, 'wrapper' => ['width' => 50]],
                 ['key' => 'field_hm_b_upload', 'name' => 'upload', 'label' => 'Или своя картинка', 'type' => 'image', 'return_format' => 'array', 'wrapper' => ['width' => 50]]]
            )]],
    ]);
});
