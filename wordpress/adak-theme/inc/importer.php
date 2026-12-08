<?php
if (!defined('ABSPATH')) {
    exit;
}

function adak_ensure_page($slug, $title) {
    $existing = get_page_by_path($slug);
    if ($existing) {
        if ($existing->post_status !== 'publish') {
            wp_update_post(['ID' => $existing->ID, 'post_status' => 'publish']);
        }
        return (int) $existing->ID;
    }
    $pages = get_posts(['post_type' => 'page', 'post_status' => 'any', 'numberposts' => 100]);
    foreach ($pages as $page) {
        if ($page->post_title !== $title) {
            continue;
        }
        wp_update_post(['ID' => $page->ID, 'post_name' => $slug, 'post_status' => 'publish']);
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

function adak_sideload_photo($path, $parent, $caption) {
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $tmp = wp_tempnam(basename($path));
    if (!$tmp || !copy($path, $tmp)) {
        return 0;
    }
    $id = media_handle_sideload(['name' => basename($path), 'tmp_name' => $tmp], $parent, $caption);
    if (is_wp_error($id)) {
        @unlink($tmp);
        return 0;
    }
    update_post_meta($id, '_wp_attachment_image_alt', $caption);
    return (int) $id;
}

function adak_import_sample_property() {
    $found = get_posts([
        'post_type' => 'property',
        'post_status' => 'any',
        'meta_key' => 'adak_code',
        'meta_value' => '2673517',
        'posts_per_page' => 1,
        'fields' => 'ids',
    ]);
    if ($found) {
        return (int) $found[0];
    }
    $raw = file_get_contents(get_template_directory() . '/sample/property.json');
    $data = json_decode((string) $raw, true);
    if (!is_array($data)) {
        return 0;
    }
    $post_id = wp_insert_post([
        'post_type' => 'property',
        'post_status' => 'publish',
        'post_title' => $data['title'] ?? 'فایل',
        'post_name' => '2673517',
    ], true);
    if (is_wp_error($post_id) || !$post_id) {
        return 0;
    }
    $copy = ['code', 'deal', 'propertyType', 'city', 'area', 'subArea', 'areaM2', 'bedrooms', 'floor', 'totalFloors', 'priceToman', 'depositToman', 'rentToman', 'parking', 'deed', 'buildingAge', 'orientation', 'statusNote', 'locationText', 'mapLink', 'photoNote'];
    foreach ($copy as $key) {
        $value = $data[$key] ?? '';
        if ($value === null) {
            $value = '';
        }
        update_post_meta($post_id, 'adak_' . $key, is_scalar($value) ? (string) $value : '');
    }
    $features = isset($data['features']) && is_array($data['features']) ? array_values($data['features']) : [];
    update_post_meta($post_id, 'adak_features', wp_json_encode($features, JSON_UNESCAPED_UNICODE));
    update_post_meta($post_id, 'adak_internal_notes', (string) ($data['internalNotes'] ?? ''));
    $photos = [];
    foreach (($data['photos'] ?? []) as $photo) {
        $stem = isset($photo['file']) ? preg_replace('/\.(jpe?g|webp|png)$/i', '', (string) $photo['file']) : '';
        $file = get_template_directory() . '/sample/photos/' . $stem . '.jpg';
        if (!is_readable($file)) {
            continue;
        }
        $caption = (string) ($photo['caption'] ?? '');
        $attachment = adak_sideload_photo($file, $post_id, $caption);
        if ($attachment) {
            $photos[] = ['id' => $attachment, 'caption' => $caption];
        }
    }
    update_post_meta($post_id, 'adak_photos', wp_json_encode($photos, JSON_UNESCAPED_UNICODE));
    if ($photos) {
        set_post_thumbnail($post_id, $photos[0]['id']);
    }
    return (int) $post_id;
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
    ];
    $ids = [];
    foreach ($pages as $slug => $title) {
        $ids[$slug] = adak_ensure_page($slug, $title);
    }
    if (!empty($ids['home'])) {
        update_option('show_on_front', 'page');
        update_option('page_on_front', $ids['home']);
    }
    adak_import_sample_property();
    update_option('adak_imported', '1');
}

function adak_activate_theme() {
    adak_register_types();
    adak_rewrites();
    adak_import_site();
    flush_rewrite_rules();
}

add_action('after_switch_theme', 'adak_activate_theme');
