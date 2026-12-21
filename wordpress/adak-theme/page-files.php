<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
echo '<main id="main"><div class="wrap page-hero">' . adak_files_markup('files') . '</div></main>';
get_footer();
