// Durable intake. Notification is not a storage acknowledgement.
export const config={path:'/api/submit'};
const env=k=>globalThis.Netlify?.env?.get(k)??process.env[k]??'';
const json=(status,body)=>new Response(JSON.stringify(body),{status,headers:{'Content-Type':'application/json; charset=utf-8','Cache-Control':'no-store'}});
const FIELDS = {
  // meta
  kind: 60,            // 'sabt' | 'darkhast'
  code: 40,            // tracking code shown to the user
  // identity / contact
  family: 80, name: 80, phone: 20, phone2: 20, gender: 20, besttime: 20,
  // deal / property
  deal: 30, category: 30, city: 40, area: 80, areaM2: 10, areas: 160, facing: 120,
  street: 120, alley: 120, no: 20, floor: 10, floors: 10, perfloor: 10,
  year: 10, beds: 6, deed: 30, amenities: 240,
  // price
  price: 40, permeter: 40, deposit: 40, rent: 40, nego: 6, convert: 6,
  // request-side budget / ranges
  amin: 10, amax: 10, bmin: 40, bmax: 40, dmax: 40, rmax: 40, flex: 6,
  // free text
  desc: 1200, matches: 400, cat: 20,
};


const digits=s=>String(s).replace(/[۰-۹]/g,d=>'۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/[٠-٩]/g,d=>'٠١٢٣٤٥٦٧٨٩'.indexOf(d));
const hits=[];
export default async function submit(req){
 if(req.method!=='POST')return json(405,{ok:false});
 let body;try{const raw=await req.text();if(raw.length>1600000)return json(413,{ok:false});body=JSON.parse(raw);}catch{return json(400,{ok:false});}
 if(!body||typeof body!=='object'||body.company||body.agree!==true||!/^ADK-[a-f0-9]{32}$/.test(body.code)||!['sabt','darkhast'].includes(body.kind))return json(400,{ok:false});
 const phone=digits(body.phone??'').replace(/[\s()-]/g,'');
 if(!/^09[0-9]{9}$/.test(phone))return json(400,{ok:false});
 const data={};
 for(const [k,max] of Object.entries(FIELDS)){
   const v=body[k];if(v==null||v==='')continue;
   if(typeof v==='object'&&(!Array.isArray(v)||v.length>50||v.some(x=>typeof x!=='string'&&typeof x!=='number')))return json(400,{ok:false});
   data[k]=(Array.isArray(v)?v.join('، '):String(v)).trim().slice(0,max);
 }
 data.phone=phone;
 if(!data[body.kind==='sabt'?'name':'family']||!data.deal||!data.category||body.kind==='sabt'&&!data.areaM2)return json(400,{ok:false});
 if(body.kind==='sabt'){
   const photos=body.photos??[];
   if(!Array.isArray(photos)||photos.length>4)return json(400,{ok:false});
   for(const p of photos){
    if(typeof p!=='string'||p.length>350000||p.length%4!==0||!/^[A-Za-z0-9+/]+={0,2}$/.test(p))return json(400,{ok:false});
    const bytes=Buffer.from(p,'base64');
    if(bytes.length<16||bytes.toString('ascii',0,4)!=='RIFF'||bytes.toString('ascii',8,12)!=='WEBP')return json(400,{ok:false});
   }
   if(photos.length)data.photos_private=photos;
 }
 const now=Date.now();while(hits.length&&now-hits[0]>60000)hits.shift();if(hits.length>=60)return json(429,{ok:false});hits.push(now);
 const url=env('SUPABASE_URL'),secret=env('SUPABASE_SERVICE_ROLE_KEY');
 if(!/^https:\/\/[a-z0-9-]+\.supabase\.co$/.test(url)||!secret)return json(503,{ok:false,error:'storage_unavailable'});
 try{
  const res=await fetch(url+'/rest/v1/rpc/adak_save_intake',{method:'POST',headers:{apikey:secret,Authorization:'Bearer '+secret,'Content-Type':'application/json'},body:JSON.stringify({p_code:body.code,p_payload:data}),signal:AbortSignal.timeout(12000)});
  const result=await res.json();
  if(!res.ok)return json(503,{ok:false,error:'storage_unavailable'});
  if(result==='conflict')return json(409,{ok:false,error:'code_conflict'});
  if(!['saved','duplicate'].includes(result))return json(503,{ok:false});
  return json(result==='saved'?201:200,{ok:true,saved:true,code:body.code,duplicate:result==='duplicate'});
 }catch{return json(503,{ok:false,error:'storage_unavailable'});}
}
