<?php
if (!defined('ABSPATH')) exit;
add_action('admin_post_adak_print_archive',function(){
 if(!current_user_can('manage_options'))wp_die('دسترسی ندارید','',['response'=>403]);
 check_admin_referer('adak_print_archive');
 $codes=array_values(array_unique(array_filter((array)wp_unslash($_POST['codes']??[]),function($v){return is_string($v)&&preg_match('/^ADK-[a-f0-9]{32}$/D',$v);})));
 if(count($codes)<1||count($codes)>2)wp_die('یک یا دو فرم ثبت ملک را انتخاب کنید.');
 global $wpdb;$table=adak_intake_table();$records=[];
 foreach($codes as $code){
  $row=$wpdb->get_row($wpdb->prepare("SELECT payload,created_at FROM {$table} WHERE code=%s",$code),ARRAY_A);
  $d=json_decode($row['payload']??'',true);
  if(!is_array($d)||($d['kind']??'')!=='sabt')wp_die('فایل ثبت ملک یافت نشد.');
  unset($d['photos_private']);
  $d['created_at']=$row['created_at'];
  $id=get_posts(['post_type'=>'property','post_status'=>'any','meta_key'=>'_adak_private_archive_code','meta_value'=>$code,'fields'=>'ids','numberposts'=>1]);
  if($id){
   foreach(['owner_name'=>'name','owner_phone'=>'phone','phone2'=>'phone2','besttime'=>'besttime','street'=>'street','alley'=>'alley','plaque'=>'no','unit'=>'unit','postal_code'=>'postal_code','exact_address'=>'exact_address','unit_position'=>'unit_position','deed_area'=>'deed_area','units_per_floor'=>'perfloor','technical_year'=>'year','negotiated_price'=>'negotiated_price','agent_name'=>'agent_name','registered_date'=>'created_at','followup_date'=>'followup_date','private_photo_ref'=>'private_photo_ref'] as $k=>$label){
    $v=get_post_meta($id[0],'_adak_private_'.$k,true);if($v!=='')$d[$label]=$v;
   }
  }
  $records[]=$d;
 }
 nocache_headers();header('X-Robots-Tag: noindex, nofollow');
 ?><!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><title>فرم داخلی بایگانی آداک</title>
 <style>
 @page{size:A4 landscape;margin:8mm}*{box-sizing:border-box}body{font-family:Tahoma,Arial,sans-serif;color:#163b49;margin:0;background:#f4f6f7;font-size:10px}.sheet{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10mm;align-items:start;max-width:281mm;margin:auto}.form-card{background:white;padding:3mm;border:1px solid #bdd1d8;break-inside:avoid}.head{display:flex;align-items:center;justify-content:space-between;border-bottom:2px solid #163b49;padding-bottom:3mm;margin-bottom:2mm}.brand{font-size:18px;font-weight:bold}.brand img{width:30px;vertical-align:middle;margin-left:4px}.headline{font-weight:bold;font-size:15px}.subtitle{font-size:8px;color:#577780}.group{border:1px solid #b3c9ce;border-radius:4px;margin:2mm 0;overflow:hidden}.group h2{font-size:11px;background:#edf3f4;margin:0;padding:1.6mm}.grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1.6mm;padding:2mm}.field{min-height:8mm;border-bottom:1px solid #b6c8ce;overflow-wrap:anywhere;white-space:pre-wrap;line-height:1.4}.field b{display:block;color:#567782;font-size:8px}.wide{grid-column:span 3}.private{font-size:8px;margin-top:1mm}.toolbar{text-align:center;padding:10px;font-size:14px}.toolbar button{padding:10px 24px}.note{font-size:8px;line-height:1.4}@media print{body{background:white}.toolbar{display:none}.sheet{max-width:none}.form-card{border:0;padding:0}}
 </style><div class="toolbar"><button onclick="window.print()">چاپ / ذخیره PDF</button><p>اطلاعات محرمانه — فقط برای بایگانی داخلی</p></div><div class="sheet">
 <?php foreach($records as $d): ?>
 <article class="form-card"><header class="head"><div class="brand"><img src="<?php echo esc_url(adak_asset('adaak-symbol-96.png')); ?>" alt="">املاک آداک<br><span class="subtitle">سامانه ثبت و مدیریت فایل املاک</span></div><div class="headline">فرم ثبت فایل ملک<br><span class="subtitle">مشخصات، شرایط معامله و گزارش پیگیری</span></div></header>
 <?php
 $sections=[
 'مشخصات ثبت'=>['code'=>'کد فایل','created_at'=>'تاریخ ثبت','agent_name'=>'نام کارشناس','deal'=>'نوع معامله','category'=>'نوع ملک'],
 '۱. موقعیت و نشانی ملک'=>['city'=>'شهر','area'=>'محله و محدوده','exact_address'=>'آدرس کامل','street'=>'خیابان اصلی','alley'=>'کوچه و فرعی','no'=>'پلاک','floor'=>'طبقه','unit'=>'واحد','postal_code'=>'کدپستی','facing'=>'جهت ساختمان','unit_position'=>'موقعیت و نورگیری'],
 '۲. مشخصات فنی و امکانات'=>['deed_area'=>'متراژ سند','areaM2'=>'متراژ بنا','beds'=>'اتاق خواب','year'=>'سال ساخت','floors'=>'تعداد طبقات','floor'=>'طبقه ملک','perfloor'=>'واحد در طبقه','deed'=>'نوع سند','amenities'=>'امکانات'],
 '۳. قیمت و شرایط معامله'=>['price'=>'قیمت کل فروش اظهارشده','permeter'=>'قیمت هر متر','nego'=>'قابل مذاکره','deposit'=>'مبلغ رهن','rent'=>'اجاره ماهانه','convert'=>'قابل تبدیل','negotiated_price'=>'کف قیمت داخلی'],
 '۴. اطلاعات مالک و هماهنگی'=>['name'=>'نام و نام خانوادگی مالک','phone'=>'موبایل','phone2'=>'شماره جایگزین','besttime'=>'ساعت مناسب تماس','followup_date'=>'تاریخ پیگیری بعدی'],
 '۵. توضیحات و پیگیری'=>['desc'=>'توضیحات داخلی','private_photo_ref'=>'کد بایگانی عکس‌ها']
 ];
 foreach($sections as $section=>$fields){
  echo '<section class="group"><h2>'.esc_html($section).'</h2><div class="grid">';
  foreach($fields as $key=>$label){$v=$d[$key]??'';if($key==='private_photo_ref'&&$v==='')$v=$d['code']??'';echo '<div class="field'.(in_array($key,['exact_address','desc','amenities','private_photo_ref'],true)?' wide':'').'"><b>'.esc_html($label).'</b>'.esc_html($v!==''?$v:'—').'</div>';}
  echo '</div></section>';
 }
 ?>
 <footer class="private">محرمانه؛ فقط برای استفاده داخلی مجموعه. درج اطلاعات در این فرم مجوز انتشار نیست.</footer></article>
 <?php endforeach; ?></div></html><?php
 exit;
});
