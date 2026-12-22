<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
?>
<main id="main"><div class="wrap page-hero" style="text-align:center;padding-bottom:64px">
<p class="kicker">۴۰۴</p>
<h1>این صفحه پیدا نشد</h1>
<p class="lead">نشانی ممکن است عوض شده باشد. فایل‌های منتشرشده، درخواست ملک، یا تماس با دفتر از اینجا در دسترس است.</p>
<div class="btn-row" style="justify-content:center"><a class="btn btn-navy" href="<?php echo esc_url(home_url('/files/')); ?>">فایل‌ها و درخواست‌ها</a><a class="btn btn-line" href="<?php echo esc_url(home_url('/')); ?>">خانه</a><a class="btn btn-line" href="<?php echo esc_url(adak_phone_cta()); ?>">تماس با دفتر</a></div>
</div></main>
<?php get_footer(); ?>
