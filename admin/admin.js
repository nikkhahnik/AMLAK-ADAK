(()=>{
'use strict';
const $=s=>document.querySelector(s), API='/api/admin';
let token=sessionStorage.getItem('adak_admin')||'', shownAt=Date.now(),offset=0,records=[];
function show(logged){$('#view-login').hidden=logged;$('#view-dash').hidden=!logged;if(!logged){shownAt=Date.now();$('#list').replaceChildren();records=[];}}
function toast(message){$('#toast').textContent=message;$('#toast').hidden=false;setTimeout(()=>$('#toast').hidden=true,5000);}
function logout(){token='';sessionStorage.removeItem('adak_admin');show(false);}
async function api(path,body){
 const res=await fetch(API+path,{method:body?'POST':'GET',headers:{'Content-Type':'application/json',...(token?{Authorization:'Bearer '+token}:{})},body:body?JSON.stringify(body):undefined,cache:'no-store'});
 const data=await res.json().catch(()=>({}));
 if(res.status===401&&!body)logout();
 if(!res.ok)throw Error(data.error||'ارتباط با سرور برقرار نشد.');
 return data;
}
const labels={kind:'نوع فرم',name:'نام مالک',family:'نام متقاضی',phone:'موبایل',phone2:'شماره جایگزین',city:'شهر',area:'محله',street:'خیابان',alley:'کوچه',no:'پلاک',areaM2:'متراژ',year:'سال ساخت',floor:'طبقه',floors:'تعداد طبقات',perfloor:'واحد در طبقه',beds:'خواب',facing:'جهت',deed:'سند',amenities:'امکانات',price:'قیمت اظهارشده',deposit:'ودیعه',rent:'اجاره',desc:'توضیحات داخلی'};
function node(tag,text){const n=document.createElement(tag);if(text!=null)n.textContent=text;return n;}
function render(){
 const list=$('#list'),q=$('#q').value.trim().toLowerCase();list.replaceChildren();
 const filtered=records.filter(r=>!q||JSON.stringify(r).toLowerCase().includes(q));
 $('#stats').textContent=records.length+' ثبت در این صفحه؛ هیچ انتشار خودکار انجام نمی‌شود.';
 if(!filtered.length){list.append(node('p','رکوردی در این صفحه وجود ندارد.'));return;}
 for(const r of filtered){
  const detail=node('details');detail.style.cssText='background:white;border:1px solid #d5dee4;border-radius:12px;padding:14px;margin:12px 0';
  detail.append(node('summary',(r.payload?.kind==='sabt'?'ثبت ملک':'درخواست ملک')+' — '+r.code+' — '+r.created_at));
  const table=node('dl');
  for(const [k,v] of Object.entries(r.payload||{})){const dt=node('dt',labels[k]||k),dd=node('dd',String(v));table.append(dt,dd);}
  detail.append(table);
  if(r.photo_count){
   const b=node('button','مشاهده تصاویر خصوصی ('+r.photo_count+')');b.className='btn ghost';b.type='button';
   b.onclick=async()=>{b.disabled=true;try{
    const out=await api('/intake?code='+encodeURIComponent(r.code));
    const images=out.records?.[0]?.payload?.photos_private||[];
    for(const encoded of images){if(typeof encoded!=='string'||!/^[A-Za-z0-9+/]+={0,2}$/.test(encoded))continue;const img=node('img');img.alt='عکس خصوصی';img.style.cssText='width:180px;height:150px;object-fit:contain;margin:6px';img.src='data:image/webp;base64,'+encoded;detail.append(img);}
    b.remove();
   }catch(e){b.disabled=false;toast(e.message);}};detail.append(b);
  }list.append(detail);
 }
 $('#prev').disabled=offset===0;$('#next').disabled=records.length<5;
}
async function load(){show(true);$('#stats').textContent='در حال دریافت…';try{records=(await api('/intake?offset='+offset)).records||[];render();}catch(e){if(token){$('#list').replaceChildren(node('p',e.message));$('#stats').textContent='خطا در دریافت بایگانی';}}}
$('#login-form').addEventListener('submit',async e=>{e.preventDefault();const b=$('#login-btn'),err=$('#login-error');err.hidden=true;b.disabled=true;try{const data=await api('/login',{username:$('#user').value.trim(),password:$('#pw').value,website:$('#website').value,elapsed:Date.now()-shownAt});token=data.token;sessionStorage.setItem('adak_admin',token);$('#pw').value='';offset=0;await load();}catch(x){err.textContent=x.message;err.hidden=false;}finally{b.disabled=false;}});
$('#pw-toggle').onclick=()=>{$('#pw').type=$('#pw').type==='password'?'text':'password';};
$('#logout').onclick=logout;$('#refresh').onclick=load;$('#q').addEventListener('input',render);
$('#prev').onclick=()=>{offset=Math.max(0,offset-5);load();};$('#next').onclick=()=>{offset+=5;load();};
if(token)load();else show(false);
})();
