import test from 'node:test';
import assert from 'node:assert/strict';
import submit from '../netlify/functions/submit.mjs';
let n=0;
const code=()=> 'ADK-'+(++n).toString(16).padStart(32,'0');
const payload=(kind='sabt')=>({code:code(),kind,agree:true,name:'نمونه',family:'نمونه',phone:'۰۹۱۲۳۴۵۶۷۸۹',deal:'فروش',category:'آپارتمان',areaM2:'100'});
const req=(p)=>new Request('https://example.test/api/submit',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(p)});
test('fails closed; no configured storage',async()=>{delete process.env.SUPABASE_URL;delete process.env.SUPABASE_SERVICE_ROLE_KEY;const r=await submit(req(payload()));assert.equal(r.status,503);assert.equal((await r.json()).ok,false);});
test('rejects invalid phone, bots and no consent',async()=>{for(const bad of [{phone:'091234567890'},{company:'bot'},{agree:false}]){const r=await submit(req({...payload(),...bad}));assert.equal(r.status,400);}});
test('save, retry, conflict and storage failure; mock durable RPC',async()=>{
 process.env.SUPABASE_URL='https://mock.supabase.co';process.env.SUPABASE_SERVICE_ROLE_KEY='mock-key';
 const old=globalThis.fetch;const db=new Map();
 globalThis.fetch=async (url,options)=>{assert.match(url,/\/rpc\/adak_save_intake$/);const {p_code,p_payload}=JSON.parse(options.body);let result='saved';if(db.has(p_code))result=JSON.stringify(db.get(p_code))===JSON.stringify(p_payload)?'duplicate':'conflict';else db.set(p_code,p_payload);return new Response(JSON.stringify(result),{status:200});};
 try{for(const kind of ['sabt','darkhast']){const p=payload(kind);if(kind==='sabt')p.photos=['UklGRiQAAABXRUJQVlA4IBgAAAAwAQCdASoQABAAAUAmJaQAA3AA/vz0AAA='];let r=await submit(req(p));assert.equal(r.status,201);assert.equal((await r.json()).saved,true);r=await submit(req(p));assert.equal(r.status,200);assert.equal((await r.json()).duplicate,true);r=await submit(req({...p,desc:'changed'}));assert.equal(r.status,409);}assert.equal(db.size,2);assert.equal([...db.values()].find(d=>d.kind==='sabt').photos_private.length,1);const invalid=await submit(req({...payload(),photos:['not-an-image']}));assert.equal(invalid.status,400);
 globalThis.fetch=async()=>new Response('error',{status:500});const r=await submit(req(payload()));assert.equal(r.status,503);assert.equal((await r.json()).ok,false);
 }finally{globalThis.fetch=old;delete process.env.SUPABASE_URL;delete process.env.SUPABASE_SERVICE_ROLE_KEY;}
});
