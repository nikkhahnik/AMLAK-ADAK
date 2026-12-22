<?php
if (!defined('ABSPATH')) {
    exit;
}

function adak_href($path) {
    $relative = wp_make_link_relative(home_url($path));
    return $relative === '' ? '/' : $relative;
}

function adak_asset($path) {
    return get_template_directory_uri() . '/assets/' . ltrim($path, '/');
}

function adak_phone_cta() {
    return 'tel:09126895443';
}

function adak_whatsapp($text = '') {
    $url = 'https://wa.me/989196589769';
    if ($text !== '') {
        $url .= '?text=' . rawurlencode($text);
    }
    return $url;
}

function adak_instagram() {
    return 'https://www.instagram.com/realestate.adak.ir/';
}

function adak_instagram_handle() {
    return '@realestate.adak.ir';
}

function adak_whatsapp_channel() {
    return 'https://whatsapp.com/channel/0029VbE8SYZATRSrBtNgYV3d';
}
