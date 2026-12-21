<?php
// Shared-host equivalent of the durable intake endpoint; keys are server-side only.
declare(strict_types=1);
function response(int $status,array $body): void {
    http_response_code($status);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
    echo json_encode($body,JSON_UNESCAPED_UNICODE);exit;
}
if (($_SERVER['REQUEST_METHOD']??'')!=='POST') response(405,['ok'=>false]);
$raw=file_get_contents('php://input',false,null,0,1600001);
if ($raw===false||strlen($raw)>1600000) response(413,['ok'=>false]);
$b=json_decode($raw,true);
if (!is_array($b)||!empty($b['company'])||($b['agree']??false)!==true) response(400,['ok'=>false]);
$code=$b['code']??'';$kind=$b['kind']??'';
if(!is_string($code)||!preg_match('/^ADK-[a-f0-9]{32}$/D',$code)||!in_array($kind,['sabt','darkhast'],true)) response(400,['ok'=>false]);
$digits=array_combine(preg_split('//u','۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩',-1,PREG_SPLIT_NO_EMPTY),str_split('01234567890123456789'));
$phone=preg_replace('/[\s()-]/','',strtr(is_string($b['phone']??null)?$b['phone']:'',$digits));
if(!preg_match('/^09[0-9]{9}$/D',$phone))response(400,['ok'=>false]);
$fields=['kind'=>60,'code'=>40,'family'=>80,'name'=>80,'phone'=>20,'phone2'=>20,'gender'=>20,'besttime'=>20,'deal'=>30,'category'=>30,'city'=>40,'area'=>80,'areaM2'=>10,'areas'=>160,'facing'=>120,'street'=>120,'alley'=>120,'no'=>20,'floor'=>10,'floors'=>10,'perfloor'=>10,'year'=>10,'beds'=>6,'deed'=>30,'amenities'=>240,'price'=>40,'permeter'=>40,'deposit'=>40,'rent'=>40,'nego'=>6,'convert'=>6,'amin'=>10,'amax'=>10,'bmin'=>40,'bmax'=>40,'dmax'=>40,'rmax'=>40,'flex'=>6,'desc'=>1200,'matches'=>400,'cat'=>20];
$data=[];
foreach($fields as $key=>$max){
 $v=$b[$key]??'';
 if(is_array($v)){if(count($v)>50||array_filter($v,fn($x)=>!is_scalar($x)))response(400,['ok'=>false]);$v=implode('، ',$v);}
 if(!is_scalar($v))response(400,['ok'=>false]);
 $v=trim((string)$v);if($v!=='')$data[$key]=mb_substr($v,0,$max);
}
$data['phone']=$phone;
if(empty($data[$kind==='sabt'?'name':'family'])||empty($data['deal'])||empty($data['category'])||($kind==='sabt'&&empty($data['areaM2'])))response(400,['ok'=>false]);
if($kind==='sabt'){
 $photos=$b['photos']??[];
 if(!is_array($photos)||count($photos)>4)response(400,['ok'=>false]);
 foreach($photos as $p){
  if(!is_string($p)||strlen($p)>350000)response(400,['ok'=>false]);
  $bytes=base64_decode($p,true);$size=$bytes===false?false:@getimagesizefromstring($bytes);
  if(!$size||($size['mime']??'')!=='image/webp'||$size[0]>1280||$size[1]>1280)response(400,['ok'=>false]);
 }
 if($photos)$data['photos_private']=array_values($photos);
}
$url=getenv('SUPABASE_URL')?:'';$secret=getenv('SUPABASE_SERVICE_ROLE_KEY')?:'';
if(!preg_match('#^https://[a-z0-9-]+\.supabase\.co$#D',$url)||!$secret||!function_exists('curl_init'))response(503,['ok'=>false]);
$client=curl_init($url.'/rest/v1/rpc/adak_save_intake');
curl_setopt_array($client,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>12,CURLOPT_HTTPHEADER=>['apikey: '.$secret,'Authorization: Bearer '.$secret,'Content-Type: application/json'],CURLOPT_POSTFIELDS=>json_encode(['p_code'=>$code,'p_payload'=>$data],JSON_UNESCAPED_UNICODE)]);
$result=curl_exec($client);$status=curl_getinfo($client,CURLINFO_HTTP_CODE);curl_close($client);
$result=json_decode((string)$result,true);
if($status<200||$status>=300)response(503,['ok'=>false]);
if($result==='conflict')response(409,['ok'=>false,'error'=>'code_conflict']);
if(!in_array($result,['saved','duplicate'],true))response(503,['ok'=>false]);
response($result==='saved'?201:200,['ok'=>true,'saved'=>true,'code'=>$code,'duplicate'=>$result==='duplicate']);
