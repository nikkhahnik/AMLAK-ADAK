<?php
if (!defined('ABSPATH')) {
    exit;
}
$uri = get_template_directory_uri();
?><!doctype html>
<html lang="fa-IR" dir="rtl">
<head>
<meta charset="utf-8">
<script src="<?php echo esc_url($uri); ?>/assets/theme.js"></script>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" href="<?php echo esc_url(adak_asset('favicon.svg')); ?>" type="image/svg+xml">
<link rel="preload" href="<?php echo esc_url(adak_asset('fonts/vazirmatn-arabic-wght-normal.woff2')); ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?php echo esc_url(adak_asset('fonts/vazirmatn-latin-wght-normal.woff2')); ?>" as="font" type="font/woff2" crossorigin>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main">رفتن به محتوای اصلی</a>
<header class="site-header"><div class="wrap bar">
<a class="brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="املاک آداک، صفحه اصلی"><img src="<?php echo esc_url(adak_asset('adaak-symbol-96.png')); ?>" alt="" width="46" height="38"><span><span class="brand-fa">املاک آداک</span><span class="brand-en" lang="en">ADAAK Real Estate</span></span></a>
<nav class="main-nav" id="main-nav" aria-label="منوی اصلی"><a href="<?php echo esc_url(adak_href('/files/')); ?>">فایل‌ها و درخواست‌ها</a><a href="<?php echo esc_url(adak_href('/darkhast-melk/')); ?>">درخواست ملک</a><a href="<?php echo esc_url(adak_href('/sabt-file/')); ?>">ثبت ملک</a><a href="<?php echo esc_url(adak_href('/daftar-amlak-karaj/')); ?>">دفتر</a></nav>
<div class="header-actions"><button class="theme-toggle" type="button" aria-label="تغییر حالت روز و شب" title="روز / شب"><svg class="i-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></svg><svg class="i-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4.2"/><path d="M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.3 5.3l1.4 1.4M17.3 17.3l1.4 1.4M5.3 18.7l1.4-1.4M17.3 6.7l1.4-1.4"/></svg></button><a class="btn btn-navy head-call" href="<?php echo esc_url(adak_phone_cta()); ?>" aria-label="تماس با دفتر املاک آداک"><svg class="icon" aria-hidden="true"><use href="<?php echo esc_url(adak_asset('icons.svg')); ?>#phone"/></svg><span>تماس با دفتر</span></a><button class="menu-toggle" id="menu-toggle" type="button" aria-expanded="false" aria-controls="main-nav" aria-label="باز کردن منو"><svg class="icon" aria-hidden="true"><use href="<?php echo esc_url(adak_asset('icons.svg')); ?>#menu"/></svg></button></div>
</div></header>
