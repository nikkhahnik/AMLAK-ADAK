<?php
if (!defined('ABSPATH')) {
    exit;
}

define('ADAK_VERSION', '1.1.0');

require get_template_directory() . '/inc/helpers.php';
require get_template_directory() . '/inc/price.php';
require get_template_directory() . '/inc/cpt.php';
require get_template_directory() . '/inc/meta.php';
require get_template_directory() . '/inc/render.php';
require get_template_directory() . '/inc/seo.php';
require get_template_directory() . '/inc/forms.php';
require get_template_directory() . '/inc/archive-print.php';
require get_template_directory() . '/inc/form-page.php';
require get_template_directory() . '/inc/importer.php';

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
});

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('adak', adak_asset('styles.css'), [], ADAK_VERSION);
    wp_enqueue_script('adak-app', adak_asset('app.js'), [], ADAK_VERSION, true);
    if (is_singular('property')) {
        wp_enqueue_script('adak-gallery', adak_asset('property-gallery.js'), [], ADAK_VERSION, true);
    }
}, 20);

add_action('wp_enqueue_scripts', function () {
    wp_dequeue_style('wp-block-library');
    wp_dequeue_style('wp-block-library-theme');
    wp_dequeue_style('global-styles');
    wp_dequeue_style('classic-theme-styles');
}, 100);

add_filter('wp_sitemaps_post_types', function ($types) {
    unset($types['adak_submission']);
    return $types;
});
