<?php
if (!defined('ABSPATH')) {
    exit;
}

function adak_register_types() {
    register_post_type('property', [
        'labels' => [
            'name' => 'فایل‌ها',
            'singular_name' => 'فایل',
            'add_new_item' => 'افزودن فایل',
            'edit_item' => 'ویرایش فایل',
            'view_item' => 'دیدن فایل',
            'search_items' => 'جست‌وجوی فایل',
            'not_found' => 'فایلی نیست',
        ],
        'public' => true,
        'publicly_queryable' => true,
        'show_ui' => true,
        'show_in_rest' => false,
        'has_archive' => false,
        'rewrite' => false,
        'query_var' => true,
        'menu_icon' => 'dashicons-building',
        'menu_position' => 5,
        'supports' => ['title', 'thumbnail', 'revisions'],
        'capability_type' => 'post',
        'capabilities' => ['publish_posts' => 'manage_options'],
        'map_meta_cap' => true,
    ]);

    register_post_type('adak_submission', [
        'labels' => [
            'name' => 'درخواست‌ها',
            'singular_name' => 'درخواست',
            'edit_item' => 'مشاهدهٔ درخواست',
            'search_items' => 'جست‌وجوی درخواست',
            'not_found' => 'درخواستی نیست',
        ],
        'public' => false,
        'publicly_queryable' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'show_in_rest' => false,
        'rewrite' => false,
        'exclude_from_search' => true,
        'menu_icon' => 'dashicons-email-alt',
        'supports' => ['title'],
        'capability_type' => 'post',
        'map_meta_cap' => true,
    ]);
}

function adak_rewrites() {
    add_rewrite_rule('^files/([0-9]{3,12})/?$', 'index.php?post_type=property&name=$matches[1]', 'top');
}

function adak_property_permalink($url, $post) {
    if ($post->post_type !== 'property') {
        return $url;
    }
    $code = get_post_meta($post->ID, 'adak_code', true);
    if (!$code) {
        $code = $post->post_name;
    }
    return home_url('/files/' . rawurlencode($code) . '/');
}

function adak_hide_private_submissions() {
    if (is_singular('adak_submission')) {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
        nocache_headers();
    }
}

add_action('init', 'adak_register_types');
add_action('init', 'adak_rewrites', 20);
add_filter('post_type_link', 'adak_property_permalink', 10, 2);
add_action('template_redirect', 'adak_hide_private_submissions');

// Enforce administrator publication even for direct WordPress edit paths.
add_filter('wp_insert_post_data',function($data,$postarr){
    if (($data['post_type']??'')==='property' && in_array($data['post_status']??'', ['publish','future'],true) && !current_user_can('manage_options')) $data['post_status']='pending';
    return $data;
},10,2);
