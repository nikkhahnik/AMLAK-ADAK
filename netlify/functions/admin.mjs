// Private read-only intake admin API. No GitHub writes or publication.
// Required environment variables (set in Netlify → Site configuration → Environment variables):
//   ADMIN_USER       admin username
//   ADMIN_PASSWORD   admin password
//   ADMIN_SESSION_SECRET — high-entropy server-only session signing secret; existing GITHUB_TOKEN fallback during migration
// Optional: GITHUB_REPO (default nikkhahnik/AMLAK-ADAK), GITHUB_BRANCH (default main)
import crypto from 'node:crypto';

export const config = { path: '/api/admin/*' };

const env = (k, d = '') => (globalThis.Netlify?.env?.get(k) ?? process.env[k] ?? d);
const REPO = () => env('GITHUB_REPO', 'nikkhahnik/AMLAK-ADAK');
const BRANCH = () => env('GITHUB_BRANCH', 'main');
const DATA = 'properties.json';
const SESSION_H = 8;
const SLUG_RE = /^[a-z0-9][a-z0-9-]{2,63}$/;
const UPLOAD_RE = /^\/assets\/uploads\/[a-z0-9-]{3,64}-[a-z0-9]{4,16}-\d{1,3}\.jpg$/;
const CATS = new Set(['apartment', 'villa', 'commercial', 'land']);

// brute-force brake (per warm instance) — plus a fixed delay on every failed login
const fails = new Map();
const LOCK_MAX = 5, LOCK_MS = 15 * 60 * 1000;

const json = (status, body) => new Response(JSON.stringify(body), {
  status, headers: { 'Content-Type': 'application/json; charset=utf-8', 'Cache-Control': 'no-store' },
});
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const sha = (s) => crypto.createHash('sha256').update(String(s)).digest();
const same = (a, b) => crypto.timingSafeEqual(sha(a), sha(b));
const secret = () => sha('adak-admin|' + env('ADMIN_PASSWORD') + '|' + (env('ADMIN_SESSION_SECRET')||env('GITHUB_TOKEN')) + '|' + env('ADMIN_USER'));

function sign(exp) { return crypto.createHmac('sha256', secret()).update(String(exp)).digest('base64url'); }
function makeToken() { const exp = Date.now() + SESSION_H * 3600e3; return exp + '.' + sign(exp); }
function validToken(req) {
  const t = (req.headers.get('authorization') || '').replace(/^Bearer\s+/i, '');
  const [exp, sig] = t.split('.');
  if (!exp || !sig || Number(exp) < Date.now()) return false;
  try { return crypto.timingSafeEqual(Buffer.from(sig), Buffer.from(sign(exp))); } catch { return false; }
}

export default async (req) => {
  const route = new URL(req.url).pathname.replace(/^\/api\/admin\/?/, '');
  if (!env('ADMIN_USER') || !env('ADMIN_PASSWORD') || !(env('ADMIN_SESSION_SECRET')||env('GITHUB_TOKEN'))) {
    return json(503, { error: 'پنل هنوز راه‌اندازی نشده (تنظیمات Netlify کامل نیست).' });
  }
  try {
    if (route === 'login' && req.method === 'POST') {
      const ip = req.headers.get('x-nf-client-connection-ip') || 'x';
      const rec = fails.get(ip);
      if (rec && rec.n >= LOCK_MAX && Date.now() - rec.t < LOCK_MS) {
        return json(429, { error: 'به‌خاطر چند تلاش ناموفق، ورود ۱۵ دقیقه قفل شده است.' });
      }
      const b = await req.json().catch(() => ({}));
      const bot = (b.website && String(b.website).length) || !(Number(b.elapsed) >= 1500);
      const ok = !bot && same(String(b.username || ''), env('ADMIN_USER')) & same(String(b.password || ''), env('ADMIN_PASSWORD'));
      if (!ok) {
        fails.set(ip, { n: (rec && Date.now() - rec.t < LOCK_MS ? rec.n : 0) + 1, t: Date.now() });
        await sleep(1200);
        return json(401, { error: 'نام کاربری یا رمز عبور درست نیست.' });
      }
      fails.delete(ip);
      return json(200, { token: makeToken() });
    }
    if (!validToken(req)) return json(401, { error: 'لطفاً دوباره وارد شوید.' });
    if(req.method!=='GET')return json(409,{error:'انتشار مستقیم غیرفعال است؛ از بایگانی خصوصی استفاده کنید.'});

    if(route==='intake'&&req.method==='GET'){
      const url=env('SUPABASE_URL'),secret=env('SUPABASE_SERVICE_ROLE_KEY');
      if(!/^https:\/\/[a-z0-9-]+\.supabase\.co$/.test(url)||!secret)return json(503,{error:'پایگاه بایگانی خصوصی هنوز تنظیم نشده است.'});
      const query=new URL(req.url).searchParams;
      const offset=Math.min(100000,Math.max(0,Number(query.get('offset'))||0));
      const code=query.get('code');
      if(code&&!/^ADK-[a-f0-9]{32}$/.test(code))return json(400,{error:'کد نامعتبر'});
      const path=code?'?select=code,payload,created_at&code=eq.'+encodeURIComponent(code):'?select=code,payload,created_at&order=created_at.desc&limit=5&offset='+Math.floor(offset);
      const response=await fetch(url+'/rest/v1/adak_intake'+path,{headers:{apikey:secret,Authorization:'Bearer '+secret},signal:AbortSignal.timeout(12000)});
      if(!response.ok)return json(503,{error:'ارتباط با بایگانی برقرار نشد.'});
      const records=await response.json();
      return json(200,{records:records.map(row=>{if(code)return row;const {photos_private,...payload}=row.payload||{};return {...row,payload,photo_count:Array.isArray(photos_private)?photos_private.length:0};})});
    }
    return json(404, { error: 'مسیر نامعتبر' });
  } catch (e) {
    console.error('private admin error');
    if (e.status === 401 || e.status === 403) return json(502, { error: 'دسترسی به گیت‌هاب رد شد؛ کلید GITHUB_TOKEN را بررسی کنید.' });
    if (e.status === 409 || e.status === 422) return json(409, { error: 'هم‌زمان تغییر دیگری ثبت شد؛ صفحه را تازه کنید و دوباره ذخیره کنید.' });
    return json(500, { error: e.message && /[؀-ۿ]/.test(e.message) ? e.message : 'خطای سرور؛ چند لحظه بعد دوباره امتحان کنید.' });
  }
};
