<?php
if (!defined('ABSPATH')) {
    exit;
}

function adak_fa($n) {
    if (is_float($n) && floor($n) == $n) {
        $n = (int) $n;
    }
    return strtr((string) $n, [
        '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
        '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
    ]);
}

function adak_present($value) {
    return $value !== null && $value !== '' && $value !== [];
}

function adak_format_toman($amount) {
    $amount = (int) round((float) $amount);
    if ($amount <= 0) {
        return '';
    }
    $milliard = intdiv($amount, 1000000000);
    $amount = $amount % 1000000000;
    $million = intdiv($amount, 1000000);
    $amount = $amount % 1000000;
    $thousand = intdiv($amount, 1000);
    $rest = $amount % 1000;
    $chunks = [];
    if ($milliard) {
        $chunks[] = adak_fa($milliard) . ' میلیارد';
    }
    if ($million) {
        $chunks[] = adak_fa($million) . ' میلیون';
    }
    if ($thousand) {
        $chunks[] = adak_fa($thousand) . ' هزار';
    }
    if ($rest && !$chunks) {
        $chunks[] = adak_fa($rest);
    } elseif ($rest && !$milliard) {
        $chunks[] = adak_fa($rest);
    }
    return implode(' و ', $chunks) . ' تومان';
}

function adak_price_per_meter($total, $area) {
    $area = (float) $area;
    $total = (float) $total;
    if ($area <= 0 || $total <= 0) {
        return 0;
    }
    $step = 10000;
    return (int) floor(($total / $area) / $step + 0.5) * $step;
}

function adak_deals() {
    return ['sell' => 'فروش', 'rent' => 'اجاره', 'rahn' => 'رهن'];
}

function adak_types() {
    return [
        'apartment' => 'آپارتمان',
        'villa' => 'ویلا',
        'commercial' => 'تجاری',
        'land' => 'زمین',
        'office' => 'دفتر کار',
    ];
}

function adak_deal_label($prop) {
    $deal = $prop['deal'] ?? '';
    if ($deal === 'rahn' && adak_present($prop['rentToman'] ?? null)) {
        return 'رهن و اجاره';
    }
    $deals = adak_deals();
    return $deals[$deal] ?? '';
}

function adak_type_label($prop) {
    $types = adak_types();
    return $types[$prop['propertyType'] ?? ''] ?? '';
}

function adak_pill($prop) {
    return trim(adak_deal_label($prop) . ' ' . adak_type_label($prop));
}

function adak_lead($prop) {
    $place = [];
    foreach (['city', 'area'] as $key) {
        if (adak_present($prop[$key] ?? null)) {
            $place[] = $prop[$key];
        }
    }
    $place = implode('، ', $place);
    $sub = adak_present($prop['subArea'] ?? null) ? $prop['subArea'] : '';
    if ($place && $sub) {
        return $place . ' • ' . $sub;
    }
    return $place ?: $sub;
}

function adak_floor_bits($prop) {
    if (!adak_present($prop['floor'] ?? null) && ($prop['floor'] ?? null) !== 0 && ($prop['floor'] ?? null) !== '0') {
        return null;
    }
    if (!array_key_exists('floor', $prop) || $prop['floor'] === '' || $prop['floor'] === null) {
        return null;
    }
    $bold = ((string) $prop['floor'] === '0') ? 'همکف' : 'طبقهٔ ' . adak_fa($prop['floor']);
    $sub = adak_present($prop['totalFloors'] ?? null) ? 'از ' . adak_fa($prop['totalFloors']) . ' طبقه' : '';
    return [$bold, $sub];
}

function adak_specs_line($prop) {
    $bits = [];
    if (adak_present($prop['areaM2'] ?? null)) {
        $bits[] = adak_fa($prop['areaM2']) . ' متر';
    }
    if (adak_present($prop['bedrooms'] ?? null) || ($prop['bedrooms'] ?? null) === 0 || ($prop['bedrooms'] ?? null) === '0') {
        if (($prop['bedrooms'] ?? '') !== '') {
            $bits[] = adak_fa($prop['bedrooms']) . ' خواب';
        }
    }
    $floor = adak_floor_bits($prop);
    if ($floor) {
        $bits[] = $floor[0];
    }
    return implode(' · ', $bits);
}

function adak_price_block($prop) {
    $deal = $prop['deal'] ?? '';
    if ($deal === 'sell' && adak_present($prop['priceToman'] ?? null)) {
        $per = adak_price_per_meter($prop['priceToman'], $prop['areaM2'] ?? 0);
        $extra = $per ? 'متری حدود ' . adak_format_toman($per) : '';
        return ['قیمت کل', adak_format_toman($prop['priceToman']), $extra];
    }
    if ($deal === 'rent' && adak_present($prop['rentToman'] ?? null)) {
        return ['اجارهٔ ماهانه', adak_format_toman($prop['rentToman']), ''];
    }
    if ($deal === 'rahn' && (adak_present($prop['depositToman'] ?? null) || adak_present($prop['rentToman'] ?? null))) {
        $main = adak_present($prop['depositToman'] ?? null) ? adak_format_toman($prop['depositToman']) : '';
        $extra = adak_present($prop['rentToman'] ?? null) ? 'اجارهٔ ماهانه ' . adak_format_toman($prop['rentToman']) : '';
        $label = $main ? 'رهن' : 'اجارهٔ ماهانه';
        if (!$main) {
            $main = str_replace('اجارهٔ ماهانه ', '', $extra);
            $extra = '';
        }
        return [$label, $main, $extra];
    }
    return null;
}

function adak_card_price($prop) {
    $block = adak_price_block($prop);
    if (!$block || $block[1] === '') {
        return '';
    }
    if (($prop['deal'] ?? '') === 'sell' || ($prop['deal'] ?? '') === 'rent') {
        return $block[1];
    }
    $parts = array_filter([
        ($block[0] === 'رهن' && $block[1] !== '') ? 'رهن ' . $block[1] : $block[1],
        $block[2],
    ]);
    return implode(' · ', $parts);
}

function adak_feature_items($prop) {
    $items = [];
    foreach (['parking', 'deed', 'buildingAge', 'orientation'] as $key) {
        if (adak_present($prop[$key] ?? null)) {
            $items[] = (string) $prop[$key];
        }
    }
    foreach (($prop['features'] ?? []) as $item) {
        if (adak_present($item)) {
            $items[] = (string) $item;
        }
    }
    $seen = [];
    foreach ($items as $item) {
        if (!in_array($item, $seen, true)) {
            $seen[] = $item;
        }
    }
    return $seen;
}

function adak_seo_title($prop) {
    $kind = adak_type_label($prop);
    if ($kind && adak_present($prop['areaM2'] ?? null) && adak_present($prop['area'] ?? null)) {
        return $kind . ' ' . adak_fa($prop['areaM2']) . ' متری ' . $prop['area'] . ' | املاک آداک';
    }
    return ($prop['title'] ?? 'فایل ملکی') . ' | املاک آداک';
}

function adak_seo_description($prop) {
    $bits = array_filter([adak_pill($prop)]);
    if (adak_present($prop['areaM2'] ?? null)) {
        $bits[] = adak_fa($prop['areaM2']) . ' متری';
    }
    if (adak_present($prop['area'] ?? null)) {
        $bits[] = 'در ' . $prop['area'];
    }
    $sentence = implode(' ', $bits);
    if (adak_present($prop['bedrooms'] ?? null) || ($prop['bedrooms'] ?? '') === '0') {
        if (($prop['bedrooms'] ?? '') !== '') {
            $sentence .= '؛ ' . adak_fa($prop['bedrooms']) . ' خواب';
        }
    }
    $floor = adak_floor_bits($prop);
    if ($floor) {
        $sentence .= '، ' . $floor[0];
        if ($floor[1] !== '') {
            $sentence .= ' ' . $floor[1];
        }
    }
    $block = adak_price_block($prop);
    if ($block && $block[1] !== '') {
        $sentence .= '. ' . $block[0] . ' ' . $block[1];
    }
    $sentence .= '. کد ' . adak_fa($prop['code'] ?? '') . '. هماهنگی بازدید با املاک آداک.';
    return mb_substr($sentence, 0, 180);
}
