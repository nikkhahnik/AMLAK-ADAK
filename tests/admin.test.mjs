import test from 'node:test';
import assert from 'node:assert/strict';
import admin from '../netlify/functions/admin.mjs';
test('archive requires manager login, never writes and hides private photo data in list',async()=>{
 Object.assign(process.env,{ADMIN_USER:'fixture',ADMIN_PASSWORD:'fixture-password',ADMIN_SESSION_SECRET:'fixture-random-signing-secret',SUPABASE_URL:'https://mock.supabase.co',SUPABASE_SERVICE_ROLE_KEY:'fixture-server'});
 const request=(path,body,token)=>new Request('https://example.test/api/admin/'+path,{method:body?'POST':'GET',headers:{'Content-Type':'application/json',...(token?{Authorization:'Bearer '+token}:{})},body:body?JSON.stringify(body):undefined});
 const old=globalThis.fetch;const code='ADK-'+'a'.repeat(32);
 try{
  let res=await admin(request('intake'));assert.equal(res.status,401);
  res=await admin(request('login',{username:'fixture',password:'fixture-password',elapsed:2000}));assert.equal(res.status,200);const token=(await res.json()).token;
  res=await admin(request('save',{listing:{}},token));assert.equal(res.status,409);
  globalThis.fetch=async url=>{assert.match(url,/mock\.supabase\.co\/rest\/v1\/adak_intake/);return new Response(JSON.stringify([{code,payload:{kind:'sabt',phone:'fixture',photos_private:['Zg==']},created_at:'fixture'}]),{status:200});};
  res=await admin(request('intake',null,token));assert.equal(res.status,200);const record=(await res.json()).records[0];assert.equal(record.photo_count,1);assert.equal(record.payload.photos_private,undefined);
  res=await admin(request('intake?code='+code,null,token));assert.equal(res.status,200);assert.equal((await res.json()).records[0].payload.photos_private.length,1);
 }finally{globalThis.fetch=old;for(const k of ['ADMIN_USER','ADMIN_PASSWORD','ADMIN_SESSION_SECRET','SUPABASE_URL','SUPABASE_SERVICE_ROLE_KEY'])delete process.env[k];}
});
