<?php
if (!defined('ABSPATH')) {
    exit;
}

function adak_page_seo_map() {
    $office = adak_asset('office/adak-office-front.webp');
    $og = adak_asset('og-adak.jpg');
    return [
        'front' => [
            'title' => 'املاک آداک | مشاور تخصصی خرید، فروش و اجاره املاک در کرج',
            'desc' => 'املاک آداک، دفتر مشاور املاک در رجایی‌شهر کرج. خرید، فروش و اجاره در گوهردشت، باغستان، رجایی‌شهر و جهانشهر. درخواست ملک یا ثبت ملک؛ تماس با دفتر.',
            'image' => $og,
        ],
        'files' => [
            'title' => 'فایل‌ها و درخواست‌ها | املاک آداک',
            'desc' => 'فایل‌های منتشرشدهٔ املاک آداک در کرج. مشخصات، عکس و قیمت هر ملک در صفحهٔ خودش است. نام مالک، تلفن مالک و پلاک منتشر نمی‌شود.',
            'image' => $og,
        ],
        'darkhast-melk' => [
            'title' => 'درخواست ملک | املاک آداک کرج',
            'desc' => 'درخواست خرید، اجاره یا پیش‌خرید را برای دفتر املاک آداک ثبت کنید. پیگیری با دفتر است و اطلاعات تماس شما منتشر نمی‌شود.',
            'image' => $og,
        ],
        'sabt-file' => [
            'title' => 'ثبت ملک | املاک آداک کرج',
            'desc' => 'ملک خود را برای فروش یا اجاره نزد املاک آداک ثبت کنید. مشخصات برای بررسی دفتر فرستاده می‌شود و نام و تلفن مالک منتشر نمی‌شود.',
            'image' => $og,
        ],
        'daftar-amlak-karaj' => [
            'title' => 'دفتر املاک کرج | املاک آداک رجایی‌شهر؛ نشانی و تماس',
            'desc' => 'دفتر املاک آداک در رجایی‌شهر کرج: نشانی، شمارهٔ مدیران دفتر، ساعت کاری و مشاورهٔ خرید، فروش و اجاره.',
            'image' => $office,
        ],
        'kharid-apartman-rajaei-shahr' => [
            'title' => 'خرید آپارتمان در رجایی‌شهر کرج | املاک آداک',
            'desc' => 'مشاورهٔ خرید و اجارهٔ آپارتمان در رجایی‌شهر کرج با املاک آداک. فایل‌های منتشرشده در بخش فایل‌ها هستند.',
            'image' => $og,
        ],
        'forosh-melk-karaj' => [
            'title' => 'فروش و اجارهٔ ملک در کرج | املاک آداک',
            'desc' => 'ملک خود را برای بررسی دفتر املاک آداک ثبت کنید. اطلاعات مالک و نشانی دقیق در سایت منتشر نمی‌شود.',
            'image' => adak_asset('office/adak-office-interior.webp'),
        ],
        'rahnama-bazdid-apartman' => [
            'title' => 'چک‌لیست بازدید آپارتمان قبل از خرید | املاک آداک',
            'desc' => 'هنگام بازدید حضوری آپارتمان چه چیزهایی را ببینید: ساختمان، نور، تأسیسات، مدارک و محله.',
            'image' => $office,
        ],
        'privacy' => [
            'title' => 'حریم خصوصی | املاک آداک',
            'desc' => 'آنچه در صفحات عمومی املاک آداک منتشر می‌شود و آنچه، از جمله تلفن مالک و یادداشت داخلی، منتشر نمی‌شود.',
            'image' => $og,
        ],
    ];
}

function adak_current_seo() {
    if (is_singular('property')) {
        $prop = adak_public_property(get_queried_object_id());
        $image = '';
        if (!empty($prop['photos'][0]['id'])) {
            $image = (string) wp_get_attachment_image_url((int) $prop['photos'][0]['id'], 'large');
        }
        if ($image === '') {
            $image = adak_asset('og-adak.jpg');
        }
        return [
            'title' => adak_seo_title($prop),
            'desc' => adak_seo_description($prop),
            'image' => $image,
            'url' => get_permalink(get_queried_object_id()),
            'property' => $prop,
        ];
    }
    $slug = is_front_page() ? 'front' : '';
    if (!$slug && is_page()) {
        $slug = (string) get_post_field('post_name', get_queried_object_id());
    }
    $map = adak_page_seo_map();
    if (!isset($map[$slug])) {
        return null;
    }
    if ($slug === 'files') {
        $query = adak_published_properties();
        if (!$query->have_posts()) {
            $map['files']['desc'] = 'فهرست عمومی املاک آداک فعلاً خالی است. درخواست خرید یا اجاره را ثبت کنید، یا ملک خود را برای بررسی دفتر بفرستید.';
        }
    }
    $map[$slug]['url'] = $slug === 'front' ? home_url('/') : home_url('/' . $slug . '/');
    return $map[$slug];
}

function adak_document_title($title) {
    $seo = adak_current_seo();
    if ($seo) {
        return $seo['title'];
    }
    return $title;
}

function adak_offer_nodes($prop) {
    $url = get_permalink(get_queried_object_id());
    $seller = ['@id' => home_url('/#agency')];
    $make = function ($name, $toman, $business, $unit = null) use ($url, $seller) {
        if (!adak_present($toman)) {
            return null;
        }
        $offer = [
            '@type' => 'Offer',
            'name' => $name,
            'price' => (string) ((int) $toman * 10),
            'priceCurrency' => 'IRR',
            'availability' => 'https://schema.org/InStock',
            'businessFunction' => $business,
            'seller' => $seller,
            'url' => $url,
        ];
        if ($unit) {
            $offer['priceSpecification'] = [
                '@type' => 'UnitPriceSpecification',
                'price' => $offer['price'],
                'priceCurrency' => 'IRR',
                'unitText' => $unit,
            ];
        }
        return $offer;
    };
    $deal = $prop['deal'] ?? '';
    if ($deal === 'sell') {
        $node = $make('فروش', $prop['priceToman'] ?? null, 'http://purl.org/goodrelations/v1#Sell');
        return $node ? [$node] : [];
    }
    if ($deal === 'rent') {
        $node = $make('اجاره', $prop['rentToman'] ?? null, 'http://purl.org/goodrelations/v1#LeaseOut', 'ماه');
        return $node ? [$node] : [];
    }
    return array_values(array_filter([
        $make('رهن', $prop['depositToman'] ?? null, 'http://purl.org/goodrelations/v1#LeaseOut'),
        $make('اجاره', $prop['rentToman'] ?? null, 'http://purl.org/goodrelations/v1#LeaseOut', 'ماه'),
    ]));
}

function adak_listing_schema($prop) {
    $types = ['apartment' => 'Apartment', 'villa' => 'House', 'commercial' => 'Place', 'land' => 'Place', 'office' => 'Place'];
    $about = ['@type' => $types[$prop['propertyType'] ?? ''] ?? 'Place', 'name' => $prop['title']];
    if (($prop['bedrooms'] ?? '') !== '') {
        $about['numberOfBedrooms'] = (int) $prop['bedrooms'];
    }
    if (adak_present($prop['areaM2'] ?? null)) {
        $about['floorSize'] = ['@type' => 'QuantitativeValue', 'value' => (float) $prop['areaM2'], 'unitCode' => 'MTK'];
    }
    $about['address'] = [
        '@type' => 'PostalAddress',
        'addressLocality' => $prop['area'] ?: ($prop['city'] ?: 'کرج'),
        'addressRegion' => 'البرز',
        'addressCountry' => 'IR',
    ];
    if (!empty($prop['mapLink']) && preg_match('/destination=([0-9.]+)(?:%2C|,)([0-9.]+)/', $prop['mapLink'], $match)) {
        $about['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float) $match[1], 'longitude' => (float) $match[2]];
    }
    $images = [];
    foreach ($prop['photos'] as $photo) {
        $src = adak_photo_src($photo);
        if ($src !== '') {
            $images[] = $src;
        }
    }
    $listing = [
        '@type' => 'RealEstateListing',
        'name' => adak_seo_title($prop),
        'description' => adak_seo_description($prop),
        'url' => get_permalink(get_queried_object_id()),
        'image' => $images,
        'provider' => ['@id' => home_url('/#agency')],
        'mainEntity' => $about,
    ];
    $offers = adak_offer_nodes($prop);
    if (count($offers) === 1) {
        $listing['offers'] = $offers[0];
    } elseif ($offers) {
        $listing['offers'] = $offers;
    }
    $crumbs = [
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'خانه', 'item' => home_url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'فایل‌ها و درخواست‌ها', 'item' => home_url('/files/')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $prop['title'], 'item' => get_permalink(get_queried_object_id())],
        ],
    ];
    return [$listing, $crumbs];
}

function adak_head_meta() {
    $seo = adak_current_seo();
    if (!$seo) {
        return;
    }
    $url = $seo['url'] ?? home_url('/');
    echo '<meta name="description" content="' . esc_attr($seo['desc']) . '">' . "\n";
    echo '<link rel="canonical" href="' . esc_url($url) . '">' . "\n";
    echo '<meta property="og:locale" content="fa_IR">' . "\n";
    echo '<meta property="og:site_name" content="املاک آداک">' . "\n";
    echo '<meta property="og:type" content="website">' . "\n";
    echo '<meta property="og:title" content="' . esc_attr($seo['title']) . '">' . "\n";
    echo '<meta property="og:description" content="' . esc_attr($seo['desc']) . '">' . "\n";
    echo '<meta property="og:url" content="' . esc_url($url) . '">' . "\n";
    echo '<meta property="og:image" content="' . esc_url($seo['image']) . '">' . "\n";
    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
    echo '<meta name="twitter:title" content="' . esc_attr($seo['title']) . '">' . "\n";
    echo '<meta name="twitter:description" content="' . esc_attr($seo['desc']) . '">' . "\n";
    echo '<meta name="twitter:image" content="' . esc_url($seo['image']) . '">' . "\n";
    $schemas = [];
    if (!empty($seo['property'])) {
        $schemas = adak_listing_schema($seo['property']);
    }
    foreach ($schemas as $schema) {
        $schema['@context'] = 'https://schema.org';
        echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
    }
}

add_filter('pre_get_document_title', 'adak_document_title');
add_action('wp_head', 'adak_head_meta', 1);
remove_action('wp_head', 'rel_canonical');
