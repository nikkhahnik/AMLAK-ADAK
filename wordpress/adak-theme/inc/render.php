<?php
if (!defined('ABSPATH')) {
    exit;
}

function adak_public_property($post_id) {
    $post_id = (int) $post_id;
    $features = json_decode((string) get_post_meta($post_id, 'adak_features', true), true);
    $photos = json_decode((string) get_post_meta($post_id, 'adak_photos', true), true);
    $keys = ['code', 'deal', 'propertyType', 'city', 'area', 'subArea', 'areaM2', 'bedrooms', 'floor', 'totalFloors', 'priceToman', 'depositToman', 'rentToman', 'parking', 'deed', 'buildingAge', 'orientation', 'statusNote', 'photoNote'];
    $prop = ['title' => get_the_title($post_id), 'features' => is_array($features) ? $features : [], 'photos' => is_array($photos) ? $photos : []];
    foreach ($keys as $key) {
        $prop[$key] = get_post_meta($post_id, 'adak_' . $key, true);
    }
    $prop['locationText']=''; $prop['mapLink']=''; // never expose exact address or coordinates
    return $prop;
}

function adak_photo_src($photo) {
    $id = (int) ($photo['id'] ?? 0);
    if (!$id) {
        return '';
    }
    return (string) (wp_get_attachment_image_url($id, 'large') ?: '');
}

function adak_picture($src, $alt, $attrs = '') {
    if ($src === '') {
        return '';
    }
    return '<img src="' . esc_url($src) . '" alt="' . esc_attr($alt) . '"' . $attrs . '>';
}

function adak_property_card($post_id, $level) {
    $prop = adak_public_property($post_id);
    $photos = $prop['photos'];
    $src = $photos ? adak_photo_src($photos[0]) : '';
    $alt = $photos ? (string) ($photos[0]['caption'] ?? '') : '';
    if ($src === '') {
        $src = adak_asset('adaak-symbol-96.png');
    }
    $media = adak_picture($src, $alt !== '' ? $alt : $prop['title'], ' loading="lazy"');
    $bits = '';
    $pill = adak_pill($prop);
    if ($pill !== '') {
        $bits .= '<span class="label">' . esc_html($pill) . '</span>';
    }
    $bits .= '<h' . (int) $level . '>' . esc_html($prop['title']) . '</h' . (int) $level . '>';
    $lead = adak_lead($prop);
    if ($lead !== '') {
        $bits .= '<p>' . esc_html($lead) . '</p>';
    }
    $specs = adak_specs_line($prop);
    if ($specs !== '') {
        $bits .= '<p class="file-specs">' . esc_html($specs) . '</p>';
    }
    $price = adak_card_price($prop);
    if ($price !== '') {
        $bits .= '<strong class="file-price">' . esc_html($price) . '</strong>';
    }
    if (adak_present($prop['code'])) {
        $bits .= '<p class="file-specs">کد فایل ' . esc_html(adak_fa($prop['code'])) . '</p>';
    }
    return '<a class="file-card" href="' . esc_url(get_permalink($post_id)) . '">' . $media . '<div>' . $bits . '</div></a>';
}

function adak_published_properties() {
    return new WP_Query([
        'post_type' => 'property',
        'post_status' => 'publish',
        'posts_per_page' => 60,
        'orderby' => 'date',
        'order' => 'DESC',
        'no_found_rows' => true,
    ]);
}

function adak_files_markup($place) {
    $query = adak_published_properties();
    if (!$query->have_posts()) {
        if ($place === 'home') {
            return '<div class="empty"><p class="kicker">فایل‌ها و درخواست‌ها</p><h2>فعلاً فایلی روی سایت منتشر نشده است</h2><p>فهرست عمومی ملک خالی است. هیچ نمونه، قیمت یا عکسی اینجا گذاشته نشده. درخواست خرید یا اجاره را ثبت کنید، یا اگر ملکی برای فروش و اجاره دارید مشخصاتش را بفرستید.</p><div class="btn-row"><a class="btn btn-navy" href="' . esc_url(home_url('/darkhast-melk/')) . '">ثبت درخواست</a><a class="btn btn-line" href="' . esc_url(home_url('/sabt-file/')) . '">ثبت ملک</a><a class="btn btn-line" href="' . esc_url(home_url('/files/')) . '">صفحهٔ فایل‌ها</a></div></div>';
        }
        return '<nav class="crumb"><a href="' . esc_url(home_url('/')) . '">خانه</a> / فایل‌ها و درخواست‌ها</nav><div class="empty"><p class="kicker">فایل‌ها و درخواست‌ها</p><h1>فعلاً فایلی روی سایت منتشر نشده است</h1><p class="lead">هیچ فایل، عکس، قیمت یا نشانی ملکی در این صفحه نیست. اگر دنبال خرید یا اجاره هستید درخواست بدهید. اگر ملکی برای فروش یا اجاره دارید، مشخصات را برای دفتر بفرستید.</p><div class="btn-row" style="justify-content:center"><a class="btn btn-navy" href="' . esc_url(home_url('/darkhast-melk/')) . '">ثبت درخواست</a><a class="btn btn-line" href="' . esc_url(home_url('/sabt-file/')) . '">ثبت ملک</a><a class="btn btn-line" href="' . esc_url(adak_phone_cta()) . '">تماس با دفتر</a></div></div>';
    }
    $cards = '';
    $level = $place === 'home' ? 3 : 2;
    foreach ($query->posts as $post) {
        $cards .= adak_property_card($post->ID, $level);
    }
    wp_reset_postdata();
    if ($place === 'home') {
        return '<p class="kicker">فایل‌ها و درخواست‌ها</p><h2>فایل‌های منتشرشده</h2><p class="section-lead">مشخصات و عکس فایل‌هایی که دفتر برای انتشار تأیید کرده است. نام مالک، تلفن مالک و پلاک در سایت نیست.</p><div class="file-grid">' . $cards . '</div><div class="btn-row" style="margin-top:18px"><a class="btn btn-navy" href="' . esc_url(home_url('/darkhast-melk/')) . '">ثبت درخواست</a><a class="btn btn-line" href="' . esc_url(home_url('/sabt-file/')) . '">ثبت ملک</a><a class="btn btn-line" href="' . esc_url(home_url('/files/')) . '">همهٔ فایل‌ها</a></div>';
    }
    return '<nav class="crumb"><a href="' . esc_url(home_url('/')) . '">خانه</a> / فایل‌ها و درخواست‌ها</nav><p class="kicker">فایل‌ها و درخواست‌ها</p><h1>فایل‌های منتشرشده</h1><p class="lead">مشخصات، عکس و قیمت هر فایل در صفحهٔ خودش است. نام مالک، تلفن مالک و شمارهٔ واحد یا پلاک منتشر نمی‌شود.</p><div class="file-grid">' . $cards . '</div><div class="btn-row" style="justify-content:center;margin-top:18px"><a class="btn btn-navy" href="' . esc_url(home_url('/darkhast-melk/')) . '">ثبت درخواست</a><a class="btn btn-line" href="' . esc_url(home_url('/sabt-file/')) . '">ثبت ملک</a><a class="btn btn-line" href="' . esc_url(adak_phone_cta()) . '">تماس با دفتر</a></div>';
}

function adak_property_main($prop) {
    $photos = [];
    foreach ($prop['photos'] as $photo) {
        $src = adak_photo_src($photo);
        if ($src !== '') {
            $photos[] = ['src' => $src, 'caption' => (string) ($photo['caption'] ?? '')];
        }
    }
    $gallery = '';
    if ($photos) {
        $first = $photos[0];
        $total = adak_fa(count($photos));
        $label = $first['caption'] !== '' ? $first['caption'] . ' · ۱ از ' . $total : '۱ از ' . $total;
        $thumbs = '';
        foreach ($photos as $i => $photo) {
            $pressed = $i === 0 ? 'true' : 'false';
            $thumbs .= '<button type="button" class="prop-thumb" aria-label="' . esc_attr($photo['caption']) . '" aria-pressed="' . $pressed . '" data-caption="' . esc_attr($photo['caption']) . '" data-jpg="' . esc_url($photo['src']) . '" data-webp="">' . adak_picture($photo['src'], '') . '</button>';
        }
        $hero = adak_picture($first['src'], $first['caption'], ' data-hero fetchpriority="high"');
        $gallery = '<section class="prop-gallery" aria-label="عکس‌های ملک" data-gallery><div class="prop-viewer"><button type="button" data-enlarge aria-label="بزرگ‌نمایی عکس">' . $hero . '</button><span class="prop-caption" data-caption aria-live="polite">' . esc_html($label) . '</span></div><div class="prop-thumbs">' . $thumbs . '</div></section>';
        $gallery .= '<dialog class="prop-lightbox" data-lightbox aria-label="نمایش عکس ملک"><div class="prop-lightbox-tools"><button type="button" data-next>بعدی</button><button type="button" data-prev>قبلی</button><button type="button" data-close autofocus>بستن</button></div><img data-large alt=""></dialog>';
    }
    $stats = '';
    if (adak_present($prop['areaM2'] ?? null)) {
        $stats .= '<div class="prop-stat"><b>' . esc_html(adak_fa($prop['areaM2'])) . ' متر</b><span>زیربنا</span></div>';
    }
    if (($prop['bedrooms'] ?? '') !== '') {
        $stats .= '<div class="prop-stat"><b>' . esc_html(adak_fa($prop['bedrooms'])) . ' خواب</b><span>تعداد اتاق</span></div>';
    }
    $floor = adak_floor_bits($prop);
    if ($floor) {
        $sub = $floor[1] !== '' ? '<span>' . esc_html($floor[1]) . '</span>' : '';
        $stats .= '<div class="prop-stat"><b>' . esc_html($floor[0]) . '</b>' . $sub . '</div>';
    }
    $price = adak_price_block($prop);
    $price_html = '';
    if ($price && $price[1] !== '') {
        $extra = $price[2] !== '' ? '<span>' . esc_html($price[2]) . '</span>' : '';
        $price_html = '<div class="prop-price"><small>' . esc_html($price[0]) . '</small><strong>' . esc_html($price[1]) . '</strong>' . $extra . '</div>';
    }
    $features = '';
    foreach (adak_feature_items($prop) as $item) {
        $features .= '<li>' . esc_html($item) . '</li>';
    }
    $features_html = $features !== '' ? '<ul class="prop-features">' . $features . '</ul>' : '';
    $hint = adak_present($prop['statusNote'] ?? null) ? '<p class="prop-hint">' . esc_html($prop['statusNote']) . '</p>' : '';
    $visit = 'سلام، برای بازدید فایل ' . ($prop['code'] ?? '') . ' (' . ($prop['title'] ?? '') . ') پیام می‌دهم';
    $cta = '<div class="btn-row prop-cta"><a class="btn btn-navy" href="' . esc_url(adak_phone_cta()) . '">تماس با دفتر</a><a class="btn btn-line" href="' . esc_url(adak_whatsapp($visit)) . '" target="_blank" rel="noopener noreferrer">واتساپ</a></div>';
    $location = '';
    $map = (string) ($prop['mapLink'] ?? '');
    if ($map !== '' && !preg_match('#^https?://#i', $map)) {
        $map = '';
    }
    if (adak_present($prop['locationText'] ?? null) || $map !== '') {
        $text = adak_present($prop['locationText'] ?? null) ? '<p>' . esc_html($prop['locationText']) . '</p>' : '';
        $link = $map !== '' ? '<a class="btn btn-navy" href="' . esc_url($map) . '" target="_blank" rel="noopener noreferrer">مسیریابی در Google Maps</a>' : '';
        $location = '<section class="prop-location"><h2>موقعیت ملک</h2>' . $text . $link . '</section>';
    }
    $note = adak_present($prop['photoNote'] ?? null) ? '<p class="prop-photonote">املاک آداک · ' . esc_html($prop['photoNote']) . '</p>' : '';
    $lead = adak_lead($prop);
    $pill = adak_pill($prop);
    $info = '<div class="prop-info"><article class="prop-card">';
    if (adak_present($prop['code'] ?? null)) {
        $info .= '<p class="prop-code">کد فایل: ' . esc_html(adak_fa($prop['code'])) . '</p>';
    }
    if ($pill !== '') {
        $info .= '<span class="prop-pill">' . esc_html($pill) . '</span>';
    }
    if ($lead !== '') {
        $info .= '<p class="prop-lead">' . esc_html($lead) . '</p>';
    }
    $info .= '<h1 class="prop-title">' . esc_html($prop['title']) . '</h1>';
    if ($stats !== '') {
        $info .= '<div class="prop-stats">' . $stats . '</div>';
    }
    $info .= $price_html . $features_html . $hint . $cta . '</article>' . $location . $note . '</div>';
    return '<main id="main"><div class="wrap prop-page"><nav class="crumb"><a href="' . esc_url(home_url('/')) . '">خانه</a> / <a href="' . esc_url(home_url('/files/')) . '">فایل‌ها و درخواست‌ها</a> / ' . esc_html($prop['title']) . '</nav><div class="prop-shell">' . $gallery . $info . '</div></div></main>';
}
