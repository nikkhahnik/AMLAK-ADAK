<?php
if (!defined('ABSPATH')) {
    exit;
}

function adak_meta_text_fields() {
    return [
        'city' => 'شهر',
        'area' => 'محله',
        'subArea' => 'زیرمحله',
        'parking' => 'پارکینگ',
        'deed' => 'سند',
        'buildingAge' => 'سن بنا',
        'orientation' => 'جهت',
    ];
}

function adak_meta_number_fields() {
    return [
        'areaM2' => 'متراژ (متر)',
        'bedrooms' => 'خواب',
        'floor' => 'طبقه',
        'totalFloors' => 'تعداد طبقات',
        'priceToman' => 'قیمت کل (تومان)',
        'depositToman' => 'رهن / ودیعه (تومان)',
        'rentToman' => 'اجارهٔ ماهانه (تومان)',
    ];
}

function adak_property_boxes() {
    add_meta_box('adak-property', 'مشخصات فایل', 'adak_property_box', 'property', 'normal', 'high');
    if(current_user_can('manage_options')) add_meta_box('adak-gallery', 'عکس‌های تأییدشده برای انتشار', 'adak_gallery_box', 'property', 'normal', 'high');
    add_meta_box('adak-internal', 'یادداشت داخلی', 'adak_internal_box', 'property', 'normal', 'default');
}

function adak_field_value($post_id, $key) {
    return get_post_meta($post_id, 'adak_' . $key, true);
}

function adak_property_box($post) {
    wp_nonce_field('adak_property', 'adak_property_nonce');
    echo '<p>عنوان نوشته همان تیتر صفحه است. فیلد خالی در سایت نشان داده نمی‌شود. نام مالک، تلفن مالک، شمارهٔ واحد و پلاک را اینجا ننویسید.</p>';
    echo '<p><label>کد فایل<br><input class="widefat" name="adak_code" inputmode="numeric" value="' . esc_attr(adak_field_value($post->ID, 'code')) . '"></label></p>';
    echo '<p><label>نوع معامله<br><select name="adak_deal">';
    foreach (adak_deals() as $value => $label) {
        echo '<option value="' . esc_attr($value) . '"' . selected(adak_field_value($post->ID, 'deal'), $value, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select></label></p>';
    echo '<p><label>نوع ملک<br><select name="adak_propertyType">';
    foreach (adak_types() as $value => $label) {
        echo '<option value="' . esc_attr($value) . '"' . selected(adak_field_value($post->ID, 'propertyType'), $value, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select></label></p>';
    foreach (adak_meta_text_fields() as $key => $label) {
        echo '<p><label>' . esc_html($label) . '<br><input class="widefat" name="adak_' . esc_attr($key) . '" value="' . esc_attr(adak_field_value($post->ID, $key)) . '"></label></p>';
    }
    foreach (adak_meta_number_fields() as $key => $label) {
        echo '<p><label>' . esc_html($label) . '<br><input class="widefat" name="adak_' . esc_attr($key) . '" inputmode="numeric" value="' . esc_attr(adak_field_value($post->ID, $key)) . '"></label></p>';
    }
    $features = json_decode((string) adak_field_value($post->ID, 'features'), true);
    $feature_text = is_array($features) ? implode("\n", $features) : '';
    echo '<p><label>امکانات، هر کدام یک خط<br><textarea class="widefat" rows="6" name="adak_features">' . esc_textarea($feature_text) . '</textarea></label></p>';
    echo '<p><label>یادداشت وضعیت<br><textarea class="widefat" rows="3" name="adak_statusNote">' . esc_textarea(adak_field_value($post->ID, 'statusNote')) . '</textarea></label></p>';
    echo '<p><label>متن موقعیت عمومی<br><textarea class="widefat" rows="2" name="adak_locationText">' . esc_textarea(adak_field_value($post->ID, 'locationText')) . '</textarea></label></p>';
    echo '<p><label>پیوند نقشه<br><input class="widefat" type="url" name="adak_mapLink" value="' . esc_attr(adak_field_value($post->ID, 'mapLink')) . '"></label></p>';
    echo '<p><label>یادداشت عکس<br><input class="widefat" name="adak_photoNote" value="' . esc_attr(adak_field_value($post->ID, 'photoNote')) . '"></label></p>';
}

function adak_gallery_box($post) {
    $photos = json_decode((string) get_post_meta($post->ID, 'adak_photos', true), true);
    if (!is_array($photos)) {
        $photos = [];
    }
    echo '<p>فقط عکس‌هایی که مدیر برای دسترسی عمومی تأیید کرده اضافه کنید؛ رسانه وردپرس URL قابل دسترسی دارد.</p><div id="adak-photos">';
    foreach ($photos as $photo) {
        $id = (int) ($photo['id'] ?? 0);
        $url = $id ? wp_get_attachment_image_url($id, 'thumbnail') : '';
        echo '<div class="adak-photo-row">';
        if ($url) {
            echo '<img src="' . esc_url($url) . '" alt="" width="72" height="72" style="object-fit:cover">';
        }
        echo '<input type="hidden" name="adak_photo_id[]" value="' . esc_attr($id) . '">';
        echo '<input type="text" name="adak_photo_caption[]" class="widefat" value="' . esc_attr($photo['caption'] ?? '') . '" placeholder="شرح عکس">';
        echo '<button type="button" class="button adak-photo-remove">حذف</button></div>';
    }
    echo '</div><p><button type="button" class="button" id="adak-add-photos">افزودن عکس</button></p>';
}

function adak_internal_box($post) {
    echo '<p>این یادداشت فقط در مدیریت دیده می‌شود و در صفحهٔ عمومی نمی‌آید.</p>';
    foreach (['owner_name'=>'نام و نام خانوادگی مالک','owner_phone'=>'تلفن مالک','phone2'=>'شماره جایگزین','besttime'=>'ساعت مناسب تماس','exact_address'=>'آدرس کامل','street'=>'خیابان اصلی','alley'=>'کوچه و فرعی','plaque'=>'پلاک','unit'=>'واحد','postal_code'=>'کدپستی','unit_position'=>'موقعیت واحد و نورگیری','deed_area'=>'متراژ سند','units_per_floor'=>'واحد در طبقه','technical_year'=>'سال ساخت','negotiated_price'=>'کف قیمت مذاکره','agent_name'=>'نام کارشناس','registered_date'=>'تاریخ ثبت','followup_date'=>'تاریخ پیگیری بعدی','private_photo_ref'=>'کد عکس‌های ملک','archive_code'=>'کد بایگانی'] as $key=>$label) {
        echo '<p><label>'.esc_html($label).'<br><input class="widefat" name="adak_private_'.esc_attr($key).'" value="'.esc_attr(get_post_meta($post->ID,'_adak_private_'.$key,true)).'"></label></p>';
    }
    echo '<textarea class="widefat" rows="4" name="adak_internalNotes">' . esc_textarea(get_post_meta($post->ID, 'adak_internal_notes', true)) . '</textarea>';
}

function adak_digits($value) {
    $map = ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9'];
    $value = strtr((string) $value, $map);
    return preg_replace('/[^\d]/', '', $value);
}

function adak_save_property($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!isset($_POST['adak_property_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['adak_property_nonce'])), 'adak_property')) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    $code = adak_digits(wp_unslash($_POST['adak_code'] ?? ''));
    if ($code !== '' && !preg_match('/^[0-9]{3,12}$/', $code)) {
        $code = '';
    }
    update_post_meta($post_id, 'adak_code', $code);
    $deal = sanitize_key(wp_unslash($_POST['adak_deal'] ?? ''));
    if (!isset(adak_deals()[$deal])) {
        $deal = 'sell';
    }
    update_post_meta($post_id, 'adak_deal', $deal);
    $type = sanitize_key(wp_unslash($_POST['adak_propertyType'] ?? ''));
    if (!isset(adak_types()[$type])) {
        $type = 'apartment';
    }
    update_post_meta($post_id, 'adak_propertyType', $type);
    foreach (array_keys(adak_meta_text_fields()) as $key) {
        update_post_meta($post_id, 'adak_' . $key, sanitize_text_field(wp_unslash($_POST['adak_' . $key] ?? '')));
    }
    foreach (array_keys(adak_meta_number_fields()) as $key) {
        update_post_meta($post_id, 'adak_' . $key, adak_digits(wp_unslash($_POST['adak_' . $key] ?? '')));
    }
    $lines = preg_split('/\r\n|\r|\n/', (string) wp_unslash($_POST['adak_features'] ?? ''));
    $features = [];
    foreach ($lines as $line) {
        $line = sanitize_text_field($line);
        if ($line !== '' && count($features) < 40) {
            $features[] = mb_substr($line, 0, 80);
        }
    }
    update_post_meta($post_id, 'adak_features', wp_json_encode($features, JSON_UNESCAPED_UNICODE));
    update_post_meta($post_id, 'adak_statusNote', sanitize_textarea_field(wp_unslash($_POST['adak_statusNote'] ?? '')));
    update_post_meta($post_id, 'adak_locationText', sanitize_textarea_field(wp_unslash($_POST['adak_locationText'] ?? '')));
    $map = esc_url_raw(wp_unslash($_POST['adak_mapLink'] ?? ''));
    if ($map && !preg_match('#^https?://#i', $map)) {
        $map = '';
    }
    update_post_meta($post_id, 'adak_mapLink', $map);
    update_post_meta($post_id, 'adak_photoNote', sanitize_text_field(wp_unslash($_POST['adak_photoNote'] ?? '')));
    update_post_meta($post_id, 'adak_internal_notes', sanitize_textarea_field(wp_unslash($_POST['adak_internalNotes'] ?? '')));

    foreach (['owner_name','owner_phone','phone2','besttime','exact_address','street','alley','plaque','unit','postal_code','unit_position','deed_area','units_per_floor','technical_year','negotiated_price','agent_name','registered_date','followup_date','private_photo_ref','archive_code'] as $key) {
        update_post_meta($post_id,'_adak_private_'.$key,sanitize_text_field(wp_unslash($_POST['adak_private_'.$key] ?? '')));
    }
    if(current_user_can('manage_options')) {
    $ids = isset($_POST['adak_photo_id']) ? (array) wp_unslash($_POST['adak_photo_id']) : [];
    $captions = isset($_POST['adak_photo_caption']) ? (array) wp_unslash($_POST['adak_photo_caption']) : [];
    $photos = [];
    foreach ($ids as $i => $id) {
        $id = (int) $id;
        if ($id <= 0 || get_post_type($id) !== 'attachment') {
            continue;
        }
        $photos[] = ['id' => $id, 'caption' => sanitize_text_field($captions[$i] ?? '')];
    }
    update_post_meta($post_id, 'adak_photos', wp_json_encode($photos, JSON_UNESCAPED_UNICODE));
    if (!empty($photos)) {
        set_post_thumbnail($post_id, $photos[0]['id']);
    }

    }
    if ($code && get_post_field('post_name', $post_id) !== $code) {
        remove_action('save_post_property', 'adak_save_property');
        wp_update_post(['ID' => $post_id, 'post_name' => $code]);
        add_action('save_post_property', 'adak_save_property');
    }
}

function adak_admin_assets($hook) {
    if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
        return;
    }
    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== 'property') {
        return;
    }
    wp_enqueue_media();
    wp_enqueue_script('adak-property-admin', get_template_directory_uri() . '/assets/admin-property.js', ['jquery'], ADAK_VERSION, true);
}

add_action('add_meta_boxes', 'adak_property_boxes');
add_action('save_post_property', 'adak_save_property');
add_action('admin_enqueue_scripts', 'adak_admin_assets');
