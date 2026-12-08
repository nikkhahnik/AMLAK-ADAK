<?php
if (!defined('ABSPATH')) {
    exit;
}

function adak_render_form_document($file) {
    $path = get_template_directory() . '/forms/' . $file;
    $html = is_readable($path) ? file_get_contents($path) : '';
    if ($html === '') {
        status_header(500);
        echo 'فرم پیدا نشد.';
        return;
    }
    $home = untrailingslashit(home_url());
    $html = str_replace('https://amlakadak.ir', $home, $html);
    $asset = trailingslashit(get_template_directory_uri()) . 'assets/';
    $html = str_replace('src="/theme.js"', 'src="' . esc_url(get_template_directory_uri() . '/assets/theme.js') . '"', $html);
    $html = str_replace('/assets/', $asset, $html);
    $paths = [
        '/kharid-apartman-rajaei-shahr/' => home_url('/kharid-apartman-rajaei-shahr/'),
        '/rahnama-bazdid-apartman/' => home_url('/rahnama-bazdid-apartman/'),
        '/forosh-melk-karaj/' => home_url('/forosh-melk-karaj/'),
        '/daftar-amlak-karaj/' => home_url('/daftar-amlak-karaj/'),
        '/darkhast-melk/' => home_url('/darkhast-melk/'),
        '/privacy.html' => home_url('/privacy/'),
        '/sabt-file/' => home_url('/sabt-file/'),
        '/files/' => home_url('/files/'),
    ];
    foreach ($paths as $from => $to) {
        $html = str_replace('href="' . $from . '"', 'href="' . esc_url($to) . '"', $html);
    }
    $html = str_replace('href="/"', 'href="' . esc_url(home_url('/')) . '"', $html);
    $html = preg_replace('/<a[^>]*>\s*دفتر:\s*۰۹۱۲[^<]*<\/a>/u', '', $html);
    $boot = '<script>window.ADAK_FORM=' . wp_json_encode([
        'url' => admin_url('admin-ajax.php') . '?action=adak_submit',
        'nonce' => wp_create_nonce('adak_submit'),
    ]) . ';</script>';
    $html = str_replace('</head>', $boot . '</head>', $html);
    $old = "try{fetch('/api/submit',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(p)}).catch(()=>{});}catch(e){}";
    $new = "try{if(window.ADAK_FORM){p.nonce=window.ADAK_FORM.nonce;}fetch((window.ADAK_FORM&&window.ADAK_FORM.url)||'/api/submit',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(p)}).catch(()=>{});}catch(e){}";
    $html = str_replace($old, $new, $html);
    echo $html;
}
