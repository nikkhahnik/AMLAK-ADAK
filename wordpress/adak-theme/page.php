<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
echo '<main id="main"><div class="wrap page-hero"><h1>' . esc_html(get_the_title()) . '</h1></div><div class="wrap prose">';
while (have_posts()) {
    the_post();
    the_content();
}
echo '</div></main>';
get_footer();
