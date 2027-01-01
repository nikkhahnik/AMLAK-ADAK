<?php
if (!defined('ABSPATH')) {
    exit;
}

function adak_form_fields() {
    return [
        'kind' => 60, 'code' => 40, 'family' => 80, 'name' => 80, 'phone' => 20, 'phone2' => 20,
        'gender' => 20, 'besttime' => 20, 'deal' => 30, 'category' => 30, 'city' => 40, 'area' => 80,
        'areaM2' => 10, 'areas' => 160, 'facing' => 120, 'street' => 120, 'alley' => 120, 'no' => 20,
        'floor' => 10, 'floors' => 10, 'perfloor' => 10, 'year' => 10, 'beds' => 6, 'deed' => 30,
        'amenities' => 240, 'price' => 40, 'permeter' => 40, 'deposit' => 40, 'rent' => 40,
        'nego' => 6, 'convert' => 6, 'amin' => 10, 'amax' => 10, 'bmin' => 40, 'bmax' => 40,
        'dmax' => 40, 'rmax' => 40, 'flex' => 6, 'desc' => 1200, 'matches' => 400, 'cat' => 20,
    ];
}

function adak_ascii_digits($value) {
    return strtr((string) $value, [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ]);
}

function adak_intake_table() {
    global $wpdb;
    return $wpdb->prefix . 'adak_intake';
}

function adak_install_intake() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $table = adak_intake_table();
    $charset = $wpdb->get_charset_collate();
    dbDelta("CREATE TABLE $table (
        code varchar(36) NOT NULL,
        payload longtext NOT NULL,
        payload_hash char(64) NOT NULL,
        created_at datetime NOT NULL,
        PRIMARY KEY  (code)
    ) $charset;");
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) === $table) {
        update_option('adak_intake_schema', '1', false);
    }
}
add_action('after_switch_theme', 'adak_install_intake');
add_action('admin_init', function () {
    if (get_option('adak_intake_schema') !== '1' && current_user_can('manage_options')) adak_install_intake();
});

function adak_handle_submit() {
    global $wpdb;
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') wp_send_json(['ok'=>false], 405);
    $raw = file_get_contents('php://input', false, null, 0, 1600001);
    if ($raw === false || strlen($raw) > 1600000) wp_send_json(['ok'=>false], 413);
    $body = json_decode($raw, true);
    if (!is_array($body) || !empty($body['company']) || ($body['agree'] ?? false) !== true) wp_send_json(['ok'=>false], 400);
    $nonce = is_string($body['nonce'] ?? null) ? $body['nonce'] : '';
    if (!wp_verify_nonce($nonce, 'adak_submit')) wp_send_json(['ok'=>false], 403);
    $code = $body['code'] ?? '';
    $kind = $body['kind'] ?? '';
    if (!is_string($code) || !preg_match('/^ADK-[a-f0-9]{32}$/D', $code) || !in_array($kind,['sabt','darkhast'],true)) wp_send_json(['ok'=>false],400);
    $phone = preg_replace('/[\s()-]/', '', adak_ascii_digits(is_string($body['phone'] ?? null) ? $body['phone'] : ''));
    if (!preg_match('/^09[0-9]{9}$/D', $phone)) wp_send_json(['ok'=>false],400);
    $data = [];
    foreach (adak_form_fields() as $key => $max) {
        $value = $body[$key] ?? '';
        if (is_array($value)) {
            if (count($value)>50 || array_filter($value, function($v){return !is_scalar($v);})) wp_send_json(['ok'=>false],400);
            $value = implode('، ', $value);
        }
        if (!is_scalar($value)) wp_send_json(['ok'=>false],400);
        $value = trim(wp_strip_all_tags((string)$value));
        if ($value !== '') $data[$key] = mb_substr($value,0,$max);
    }
    $data['phone'] = $phone;
    $data['kind'] = $kind;
    $data['code'] = $code;
    if (empty($data[$kind==='sabt'?'name':'family']) || empty($data['deal']) || empty($data['category'])) wp_send_json(['ok'=>false],400);
    if ($kind==='sabt' && empty($data['areaM2'])) wp_send_json(['ok'=>false],400);
    if ($kind==='sabt') {
        $photos=$body['photos']??[];
        if(!is_array($photos)||count($photos)>4)wp_send_json(['ok'=>false],400);
        foreach($photos as $photo){
            if(!is_string($photo)||strlen($photo)>350000)wp_send_json(['ok'=>false],400);
            $bytes=base64_decode($photo,true);
            $size=$bytes===false?false:@getimagesizefromstring($bytes);
            if(!$size||($size['mime']??'')!=='image/webp'||$size[0]>1280||$size[1]>1280)wp_send_json(['ok'=>false],400);
        }
        if($photos)$data['photos_private']=array_values($photos);
    }
    ksort($data);
    $payload = wp_json_encode($data, JSON_UNESCAPED_UNICODE);
    if (!$payload) wp_send_json(['ok'=>false],400);
    $hash = hash('sha256',$payload);
    $table = adak_intake_table();
    // A unique DB key, not a transient, is the idempotency guarantee.
    $wpdb->suppress_errors(true);
    $existing = $wpdb->get_var($wpdb->prepare("SELECT payload_hash FROM {$table} WHERE code=%s",$code));
    if ($existing !== null) {
        if (!hash_equals($existing,$hash)) wp_send_json(['ok'=>false,'error'=>'code_conflict'],409);
        wp_send_json(['ok'=>true,'saved'=>true,'code'=>$code,'duplicate'=>true]);
    }
    $bucket = 'adak_rl_' . hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? ''));
    $hits = (int)get_transient($bucket);
    if ($hits >= 20) wp_send_json(['ok'=>false],429);
    set_transient($bucket,$hits+1,MINUTE_IN_SECONDS);
    $insert = $wpdb->insert($table,['code'=>$code,'payload'=>$payload,'payload_hash'=>$hash,'created_at'=>current_time('mysql',true)],['%s','%s','%s','%s']);
    if ($insert !== 1) {
        $existing = $wpdb->get_var($wpdb->prepare("SELECT payload_hash FROM {$table} WHERE code=%s",$code));
        if ($existing !== null && hash_equals($existing,$hash)) wp_send_json(['ok'=>true,'saved'=>true,'code'=>$code,'duplicate'=>true]);
        wp_send_json(['ok'=>false,'error'=>$existing===null?'storage':'code_conflict'],$existing===null?503:409);
    }
    // Email is a notification only; a failed email does not invalidate a durable record.
    $admin = get_option('admin_email');
    $notified = $admin ? wp_mail($admin,'درخواست جدید آداک','کد پیگیری: '.$code.' — جزئیات در پنل خصوصی آداک است.') : false;
    wp_send_json(['ok'=>true,'saved'=>true,'code'=>$code,'notified'=>(bool)$notified],201);
}

function adak_intake_admin() {
    if (!current_user_can('manage_options')) wp_die('دسترسی ندارید',403);
    global $wpdb;
    $table = adak_intake_table();
    $page = max(1,absint($_GET['paged'] ?? 1));
    $rows = $wpdb->get_results($wpdb->prepare("SELECT code,payload,created_at FROM {$table} ORDER BY created_at DESC LIMIT 10 OFFSET %d",($page-1)*10),ARRAY_A);
    echo '<div class="wrap" dir="rtl"><h1>بایگانی خصوصی درخواست‌ها</h1><p>هیچ داده‌ای از این بایگانی مستقیماً منتشر نمی‌شود.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="adak_print_archive">';
    wp_nonce_field('adak_print_archive');
    $labels = ['kind'=>'نوع فرم','name'=>'نام مالک','family'=>'نام متقاضی','phone'=>'تلفن','phone2'=>'تلفن دوم','city'=>'شهر','area'=>'محله','street'=>'خیابان','alley'=>'کوچه','no'=>'پلاک','areaM2'=>'متراژ','year'=>'سال ساخت','floor'=>'طبقه','floors'=>'تعداد طبقات','perfloor'=>'واحد در طبقه','beds'=>'خواب','facing'=>'جهت','deed'=>'سند','amenities'=>'امکانات','price'=>'قیمت اظهارشده','deposit'=>'ودیعه','rent'=>'اجاره','desc'=>'توضیحات داخلی'];
    foreach ((array)$rows as $row) {
        if ((json_decode($row['payload'],true)['kind']??'')==='sabt') echo '<label><input type="checkbox" name="codes[]" value="'.esc_attr($row['code']).'"> انتخاب برای چاپ A4</label>';
        echo '<details style="margin:12px 0;background:#fff;padding:12px"><summary>'.esc_html($row['code'].' — '.$row['created_at']).'</summary><table class="widefat striped"><tbody>';
        foreach ((array)json_decode($row['payload'],true) as $key=>$value) {
            if($key==='photos_private'){
                echo '<tr><th>تصاویر خصوصی</th><td>';
                foreach((array)$value as $photo) echo '<img loading="lazy" alt="عکس خصوصی" style="max-width:180px;max-height:180px;margin:6px" src="data:image/webp;base64,'.esc_attr($photo).'">';
                echo '</td></tr>';
            }else echo '<tr><th>'.esc_html($labels[$key]??$key).'</th><td>'.esc_html($value).'</td></tr>';
        }
        echo '</tbody></table>';
        if ((json_decode($row['payload'],true)['kind']??'')==='sabt') {
            $url=wp_nonce_url(admin_url('admin-post.php?action=adak_archive_draft&code='.rawurlencode($row['code'])),'adak_archive_'.$row['code']);
            echo '<p><a class="button" href="'.esc_url($url).'">ساخت پیش‌نویس فایل برای بررسی مدیر</a></p>';
        }
        echo '</details>';
    }
    echo '<p><button class="button button-primary" type="submit">چاپ یک یا دو فرم انتخاب شده</button></p></form><p><a href="'.esc_url(add_query_arg('paged',max(1,$page-1))).'">قبلی</a> | <a href="'.esc_url(add_query_arg('paged',$page+1)).'">بعدی</a></p></div>';
}
add_action('admin_menu',function(){add_menu_page('بایگانی خصوصی آداک','بایگانی آداک','manage_options','adak-intake','adak_intake_admin','dashicons-archive');});

function adak_submission_columns($columns) {
    return [
        'cb' => $columns['cb'] ?? '',
        'title' => 'عنوان',
        'adak_kind' => 'نوع',
        'adak_phone' => 'تلفن متقاضی',
        'date' => 'تاریخ',
    ];
}

function adak_submission_column($column, $post_id) {
    if ($column === 'adak_kind') {
        $kind = get_post_meta($post_id, 'adak_f_kind', true);
        echo esc_html($kind === 'sabt' ? 'ثبت ملک' : 'درخواست ملک');
    }
    if ($column === 'adak_phone') {
        echo esc_html(get_post_meta($post_id, 'adak_f_phone', true));
    }
}

function adak_submission_box() {
    add_meta_box('adak-submission', 'متن درخواست', 'adak_submission_box_html', 'adak_submission', 'normal', 'high');
}

function adak_submission_box_html($post) {
    $payload = json_decode((string) get_post_meta($post->ID, 'adak_payload', true), true);
    if (!is_array($payload)) {
        echo '<p>محتوایی ذخیره نشده است.</p>';
        return;
    }
    echo '<table class="widefat striped"><tbody>';
    foreach ($payload as $key => $value) {
        echo '<tr><th style="width:180px">' . esc_html($key) . '</th><td>' . esc_html($value) . '</td></tr>';
    }
    echo '</tbody></table>';
}

add_action('wp_ajax_adak_submit', 'adak_handle_submit');
add_action('wp_ajax_nopriv_adak_submit', 'adak_handle_submit');
add_filter('manage_adak_submission_posts_columns', 'adak_submission_columns');
add_action('manage_adak_submission_posts_custom_column', 'adak_submission_column', 10, 2);
add_action('add_meta_boxes', 'adak_submission_box');

add_action('admin_post_adak_archive_draft',function(){
    if(!current_user_can('manage_options'))wp_die('دسترسی ندارید',403);
    $code=sanitize_text_field(wp_unslash($_GET['code']??''));
    if(!preg_match('/^ADK-[a-f0-9]{32}$/D',$code))wp_die('کد نامعتبر');
    check_admin_referer('adak_archive_'.$code);
    global $wpdb;
    $table=adak_intake_table();
    $raw=$wpdb->get_var($wpdb->prepare("SELECT payload FROM {$table} WHERE code=%s",$code));
    $d=json_decode((string)$raw,true);
    if(!is_array($d)||($d['kind']??'')!=='sabt')wp_die('فایل یافت نشد');
    $old=get_posts(['post_type'=>'property','post_status'=>'any','meta_key'=>'_adak_private_archive_code','meta_value'=>$code,'fields'=>'ids','numberposts'=>1]);
    if($old){wp_safe_redirect(get_edit_post_link($old[0],'raw'));exit;}
    $id=wp_insert_post(['post_type'=>'property','post_status'=>'draft','post_title'=>'پیش‌نویس فایل ملک'],true);
    if(is_wp_error($id)||!$id)wp_die('پیش‌نویس ایجاد نشد');
    $private=['archive_code'=>$code,'owner_name'=>$d['name']??'','owner_phone'=>$d['phone']??'','phone2'=>$d['phone2']??'','besttime'=>$d['besttime']??'','street'=>$d['street']??'','alley'=>$d['alley']??'','plaque'=>$d['no']??'','units_per_floor'=>$d['perfloor']??'','technical_year'=>$d['year']??'','private_photo_ref'=>$code,'exact_address'=>implode('، ',array_filter([$d['city']??'',$d['area']??'',$d['street']??'',$d['alley']??'',$d['no']??''])),'negotiated_price'=>''];
    foreach($private as $k=>$v)update_post_meta($id,'_adak_private_'.$k,$v);
    unset($d['photos_private']); // originals stay only in the private intake table
    update_post_meta($id,'adak_internal_notes',wp_json_encode($d,JSON_UNESCAPED_UNICODE));
    // Only clearly public structural fields; public price, photos, description and title need manual review.
    $deal=['فروش'=>'sell','رهن و اجاره'=>'rahn'][$d['deal']??'']??'';
    $type=['آپارتمان'=>'apartment','ویلایی'=>'villa','زمین'=>'land','تجاری'=>'commercial','اداری'=>'office'][$d['category']??'']??'';
    if($deal)update_post_meta($id,'adak_deal',$deal);
    if($type)update_post_meta($id,'adak_propertyType',$type);
    foreach(['areaM2'=>'areaM2','beds'=>'bedrooms','floor'=>'floor','floors'=>'totalFloors'] as $from=>$to){
        $v=adak_ascii_digits($d[$from]??'');
        if(preg_match('/^[0-9]{1,6}$/D',$v))update_post_meta($id,'adak_'.$to,$v);
    }
    wp_safe_redirect(get_edit_post_link($id,'raw'));exit;
});
