<?php
if (!defined('ABSPATH')) {
    exit;
}

function adak_form_fields() {
    return [
        'kind' => 60, 'code' => 40, 'family' => 80, 'name' => 80, 'phone' => 20, 'phone2' => 20,
        'gender' => 20, 'besttime' => 20, 'deal' => 30, 'category' => 30, 'city' => 40, 'area' => 80,
        'areaM2' => 10, 'areas' => 160, 'facing' => 120, 'street' => 120, 'alley' => 120, 'no' => 20,
        'floor' => 10, 'floors' => 10, 'perfloor' => 10, 'year' => 10, 'beds' => 6, 'deed' => 30,
        'amenities' => 240, 'price' => 40, 'permeter' => 40, 'deposit' => 40, 'rent' => 40,
        'nego' => 6, 'convert' => 6, 'amin' => 10, 'amax' => 10, 'bmin' => 40, 'bmax' => 40,
        'dmax' => 40, 'rmax' => 40, 'flex' => 6, 'desc' => 1200, 'matches' => 400, 'cat' => 20,
    ];
}

function adak_ascii_digits($value) {
    return strtr((string) $value, [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ]);
}

function adak_handle_submit() {
    $body = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($body)) {
        wp_send_json(['ok' => false], 400);
    }
    if (!empty($body['company'])) {
        wp_send_json(['ok' => true]);
    }
    $elapsed = (int) adak_ascii_digits($body['elapsed'] ?? 0);
    if ($elapsed > 0 && $elapsed < 2000) {
        wp_send_json(['ok' => true]);
    }
    $nonce = isset($body['nonce']) ? sanitize_text_field($body['nonce']) : '';
    if (!wp_verify_nonce($nonce, 'adak_submit')) {
        wp_send_json(['ok' => false, 'error' => 'nonce'], 403);
    }
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '0';
    $bucket = 'adak_rl_' . md5($ip);
    $hits = (int) get_transient($bucket);
    if ($hits >= 20) {
        wp_send_json(['ok' => false, 'error' => 'rate'], 429);
    }
    set_transient($bucket, $hits + 1, MINUTE_IN_SECONDS);
    $phone = preg_replace('/\D/', '', adak_ascii_digits($body['phone'] ?? ''));
    if (strlen($phone) < 11 || strpos($phone, '09') !== 0) {
        wp_send_json(['ok' => false, 'error' => 'phone'], 400);
    }
    $data = [];
    foreach (adak_form_fields() as $key => $max) {
        if (!isset($body[$key]) || $body[$key] === '' || $body[$key] === []) {
            continue;
        }
        $value = is_array($body[$key]) ? implode('، ', array_map('strval', $body[$key])) : (string) $body[$key];
        $value = trim(wp_strip_all_tags($value));
        if ($value === '') {
            continue;
        }
        $data[$key] = mb_substr($value, 0, $max);
    }
    $data['phone'] = $phone;
    $kind = (($data['kind'] ?? '') === 'sabt') ? 'sabt' : 'darkhast';
    $data['kind'] = $kind;
    $who = $data['name'] ?? ($data['family'] ?? 'بدون نام');
    $title = ($kind === 'sabt' ? 'ثبت ملک' : 'درخواست ملک') . ' — ' . $who;
    $id = wp_insert_post([
        'post_type' => 'adak_submission',
        'post_status' => 'private',
        'post_title' => $title,
    ], true);
    if (is_wp_error($id) || !$id) {
        wp_send_json(['ok' => false], 500);
    }
    update_post_meta($id, 'adak_payload', wp_json_encode($data, JSON_UNESCAPED_UNICODE));
    foreach ($data as $key => $value) {
        update_post_meta($id, 'adak_f_' . $key, $value);
    }
    $admin = get_option('admin_email');
    if ($admin) {
        $lines = [$title, ''];
        foreach ($data as $key => $value) {
            $lines[] = $key . ': ' . $value;
        }
        wp_mail($admin, $title, implode("\n", $lines));
    }
    wp_send_json(['ok' => true]);
}

function adak_submission_columns($columns) {
    return [
        'cb' => $columns['cb'] ?? '',
        'title' => 'عنوان',
        'adak_kind' => 'نوع',
        'adak_phone' => 'تلفن متقاضی',
        'date' => 'تاریخ',
    ];
}

function adak_submission_column($column, $post_id) {
    if ($column === 'adak_kind') {
        $kind = get_post_meta($post_id, 'adak_f_kind', true);
        echo esc_html($kind === 'sabt' ? 'ثبت ملک' : 'درخواست ملک');
    }
    if ($column === 'adak_phone') {
        echo esc_html(get_post_meta($post_id, 'adak_f_phone', true));
    }
}

function adak_submission_box() {
    add_meta_box('adak-submission', 'متن درخواست', 'adak_submission_box_html', 'adak_submission', 'normal', 'high');
}

function adak_submission_box_html($post) {
    $payload = json_decode((string) get_post_meta($post->ID, 'adak_payload', true), true);
    if (!is_array($payload)) {
        echo '<p>محتوایی ذخیره نشده است.</p>';
        return;
    }
    echo '<table class="widefat striped"><tbody>';
    foreach ($payload as $key => $value) {
        echo '<tr><th style="width:180px">' . esc_html($key) . '</th><td>' . esc_html($value) . '</td></tr>';
    }
    echo '</tbody></table>';
}

add_action('wp_ajax_adak_submit', 'adak_handle_submit');
add_action('wp_ajax_nopriv_adak_submit', 'adak_handle_submit');
add_filter('manage_adak_submission_posts_columns', 'adak_submission_columns');
add_action('manage_adak_submission_posts_custom_column', 'adak_submission_column', 10, 2);
add_action('add_meta_boxes', 'adak_submission_box');
