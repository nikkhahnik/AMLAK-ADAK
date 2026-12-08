<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
?>
<main id="main"><div class="wrap page-hero">
<nav class="crumb"><a href="<?php echo esc_url(home_url('/')); ?>">خانه</a> / فروش و اجاره</nav>
<p class="kicker">مالکان</p>
<h1>فروش و اجارهٔ ملک در کرج</h1>
<p class="lead">ملک را برای بررسی دفتر ثبت کنید. مشاوران مشخصات را می‌بینند و با شما تماس می‌گیرند. اطلاعات مالک و نشانی دقیق در سایت منتشر نمی‌شود.</p>
<div class="btn-row"><a class="btn btn-navy" href="<?php echo esc_url(home_url('/sabt-file/')); ?>">ثبت ملک</a><a class="btn btn-line" href="<?php echo esc_url(adak_phone_cta()); ?>">تماس با دفتر</a></div>
</div>
<div class="wrap prose">
<h2>بعد از ثبت چه می‌شود</h2>
<p>فرم به دفتر می‌رسد. انتشار عمومی فقط بعد از تأیید دفتر است و نام، تلفن و پلاک مالک در سایت نمی‌آید.</p>
<h2>پرسش‌ها</h2>
<div class="faq">
<details><summary>چطور ملک را بسپارم؟</summary><p>فرم ثبت ملک را پر کنید یا به دفتر رجایی‌شهر بیایید.</p></details>
<details><summary>اطلاعات من منتشر می‌شود؟</summary><p>خیر. نام، شماره و نشانی دقیق ملک در صفحات عمومی نمی‌آید.</p></details>
<details><summary>فایل من روی سایت دیده می‌شود؟</summary><p>فقط اگر دفتر همان فایل را برای انتشار تأیید کند. نام، شماره و پلاک مالک در سایت نمی‌آید.</p></details>
</div>
</div></main>
<?php get_footer(); ?>
