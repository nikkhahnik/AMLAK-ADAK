<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
echo adak_property_main(adak_public_property(get_queried_object_id()));
get_footer();
