<?php
if (!defined('ABSPATH')) {
    exit;
}
get_header();
$office = adak_asset('office/adak-office-front-800.webp');
$office_full = adak_asset('office/adak-office-front.webp');
$interior = adak_asset('office/adak-office-interior-800.webp');
$interior_full = adak_asset('office/adak-office-interior.webp');
?>
<main id="main">
<section class="hero">
<div class="wrap">
<p class="kicker">رجایی‌شهر · کرج</p>
<h1>املاک آداک</h1>
<p class="tagline">مشاور تخصصی خرید، فروش و اجاره املاک</p>
<p class="lead">املاک آداک از سال ۱۴۰۰ در حوزه معاملات ملکی فعالیت دارد. آداک در زبان فارسی به معنای جزیره است؛ زمینی استوار در میان آب. مفهومی که در هویت دفتر نمادی از آرامش، ثبات و اطمینان است.</p>
<div class="btn-row"><a class="btn btn-navy" href="<?php echo esc_url(adak_phone_cta()); ?>">تماس با دفتر</a><a class="btn btn-line" href="<?php echo esc_url(home_url('/darkhast-melk/')); ?>">ثبت درخواست</a><a class="btn btn-line" href="<?php echo esc_url(home_url('/sabt-file/')); ?>">ثبت ملک</a></div>
</div>
<figure class="hero-figure wrap"><img src="<?php echo esc_url($office); ?>" srcset="<?php echo esc_attr($office . ' 800w, ' . $office_full . ' 1672w'); ?>" sizes="(max-width:900px) 100vw, 960px" alt="نمای بیرونی دفتر املاک آداک در رجایی‌شهر کرج" width="1672" height="941" fetchpriority="high"><figcaption>دفتر املاک آداک، بلوار اشتراکی جنوبی، رجایی‌شهر</figcaption></figure>
</section>
<section class="section" id="services"><div class="wrap">
<h2>خرید، فروش و اجاره</h2>
<p class="section-lead">مسیر مشخص است: یا درخواست ملک می‌دهید، یا ملک خود را برای بررسی دفتر می‌فرستید، یا مستقیم تماس می‌گیرید.</p>
<div class="cards">
<article class="card"><span class="label">متقاضی</span><h3>درخواست ملک</h3><p>نوع معامله، محدوده، متراژ و بودجه را ثبت کنید تا دفتر پیگیری کند.</p><a class="btn btn-navy" href="<?php echo esc_url(home_url('/darkhast-melk/')); ?>">ثبت درخواست</a></article>
<article class="card"><span class="label">مالک</span><h3>ثبت ملک</h3><p>اگر قصد فروش یا اجاره دارید، مشخصات ملک را برای بررسی مشاوران بفرستید.</p><a class="btn btn-navy" href="<?php echo esc_url(home_url('/sabt-file/')); ?>">ثبت ملک</a></article>
<article class="card"><span class="label">دفتر</span><h3>تماس با دفتر</h3><p>مدیران دفتر، انامی و فلاحت‌پور، در رجایی‌شهر پاسخ‌گو هستند.</p><a class="btn btn-navy" href="<?php echo esc_url(home_url('/daftar-amlak-karaj/')); ?>">نشانی و تماس</a></article>
</div>
</div></section>
<section class="section" id="files"><div class="wrap">
<?php echo adak_files_markup('home'); ?>
</div></section>
<section class="section" id="areas"><div class="wrap">
<h2>محدودهٔ کار دفتر</h2>
<p class="section-lead">دفتر در رجایی‌شهر کرج است و برای این محله‌ها مشاوره می‌دهد.</p>
<ul class="areas"><li><a href="<?php echo esc_url(home_url('/mahale-gohardasht/')); ?>">گوهردشت</a></li><li><a href="<?php echo esc_url(home_url('/mahale-baghestan/')); ?>">باغستان</a></li><li><a href="<?php echo esc_url(home_url('/mahale-jahanshahr/')); ?>">جهانشهر</a></li><li><a href="<?php echo esc_url(home_url('/kharid-apartman-rajaei-shahr/')); ?>">رجایی‌شهر</a></li></ul>
<p class="note">شرح جداگانه‌ای برای هر محله در سایت نیست. برای جزئیات همان محدوده با دفتر صحبت کنید.</p>
</div></section>
<section class="section" id="about"><div class="wrap split">
<div>
<p class="kicker">درباره آداک</p>
<h2>اعتماد، اساس کار دفتر است</h2>
<p class="quote">«اصالت در هویت، دقت در انتخاب.»</p>
<p>در آداک تلاش می‌کنیم فضایی باشد که با آرامش و اتکا به نظر کارشناسی مشاوران، برای خرید، فروش یا اجاره ملک تصمیم بگیرید. اطلاعات مالک و نشانی دقیق ملک روی سایت منتشر نمی‌شود.</p>
</div>
<img src="<?php echo esc_url($interior); ?>" srcset="<?php echo esc_attr($interior . ' 800w, ' . $interior_full . ' 1672w'); ?>" sizes="(max-width:800px) 100vw, 520px" alt="داخل دفتر املاک آداک" width="1672" height="941" loading="lazy">
</div></section>
<section class="section" id="contact"><div class="wrap split">
<div>
<h2>ارتباط با دفتر</h2>
<p class="section-lead">برای مشاوره، پیگیری درخواست یا سپردن ملک تماس بگیرید یا به دفتر بیایید.</p>
<div class="managers">
<a href="tel:09126895443"><span><span>مدیر دفتر</span><strong>انامی</strong></span><b dir="ltr">۰۹۱۲ ۶۸۹ ۵۴۴۳</b></a>
<a href="tel:09123619831"><span><span>مدیر دفتر</span><strong>فلاحت‌پور</strong></span><b dir="ltr">۰۹۱۲ ۳۶۱ ۹۸۳۱</b></a>
</div>
<div class="btn-row" style="margin-top:16px"><a class="btn btn-navy" href="<?php echo esc_url(adak_phone_cta()); ?>">تماس با دفتر</a><a class="btn btn-line" href="<?php echo esc_url(adak_whatsapp()); ?>" target="_blank" rel="noopener noreferrer">واتساپ</a></div>
</div>
<ul class="contact-list">
<li><span>کرج، رجایی‌شهر، بلوار اشتراکی جنوبی، بین گلستان ۱۳ و ۱۴. <a href="https://maps.app.goo.gl/iCvg1iULJ1ab1wsk6" target="_blank" rel="noopener noreferrer">مسیر روی نقشه</a></span></li>
<li><span>ساعت کاری ۹ تا ۲۰. ساعت روزهای تعطیل جداگانه در سایت ثبت نشده؛ پیش از مراجعه تماس بگیرید.</span></li>
<li><a dir="ltr" href="<?php echo esc_url(adak_instagram()); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(adak_instagram_handle()); ?></a></li>
<li><a href="<?php echo esc_url(adak_whatsapp_channel()); ?>" target="_blank" rel="noopener noreferrer">کانال واتساپ آداک</a></li>
</ul>
</div></section>
</main>
<?php get_footer(); ?>
