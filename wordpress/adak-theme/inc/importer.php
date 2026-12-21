<?php
if (!defined('ABSPATH')) {
    exit;
}

function adak_ensure_page($slug, $title) {
    $existing = get_page_by_path($slug);
    if ($existing) {
        return (int) $existing->ID;
    }
    $pages = get_posts(['post_type' => 'page', 'post_status' => 'any', 'numberposts' => 100]);
    foreach ($pages as $page) {
        if ($page->post_title !== $title) {
            continue;
        }
        wp_update_post(['ID' => $page->ID, 'post_name' => $slug]);
        return (int) $page->ID;
    }
    $id = wp_insert_post([
        'post_type' => 'page',
        'post_status' => 'publish',
        'post_title' => $title,
        'post_name' => $slug,
        'post_content' => '',
    ], true);
    return is_wp_error($id) ? 0 : (int) $id;
}

function adak_import_site() {
    $pages = [
        'home' => 'خانه',
        'files' => 'فایل‌ها و درخواست‌ها',
        'darkhast-melk' => 'درخواست ملک',
        'sabt-file' => 'ثبت ملک',
        'daftar-amlak-karaj' => 'دفتر املاک کرج',
        'kharid-apartman-rajaei-shahr' => 'خرید آپارتمان در رجایی‌شهر',
        'forosh-melk-karaj' => 'فروش و اجاره ملک',
        'rahnama-bazdid-apartman' => 'چک‌لیست بازدید آپارتمان',
        'privacy' => 'حریم خصوصی',
        'mahale-gohardasht' => 'گوهردشت',
        'mahale-baghestan' => 'باغستان',
        'mahale-jahanshahr' => 'جهانشهر',
    ];
    $ids = [];
    foreach ($pages as $slug => $title) {
        $ids[$slug] = adak_ensure_page($slug, $title);
    }
    if (!empty($ids['home'])) {
        update_option('show_on_front', 'page');
        update_option('page_on_front', $ids['home']);
    }
    update_option('adak_imported', '1');
}

function adak_activate_theme() {
    adak_register_types();
    adak_rewrites();
    adak_import_site();
    flush_rewrite_rules();
}

add_action('after_switch_theme', 'adak_activate_theme');
