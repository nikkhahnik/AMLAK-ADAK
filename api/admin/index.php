<?php
/**
 * Admin API for amlakadak.ir on Apache/LiteSpeed shared hosting.
 * Port of netlify/functions/admin.mjs — identical request/response contract,
 * so admin/admin.js needs no change at all.
 *
 * Settings live in config.php next to this file (never in git). See config.sample.php.
 */
declare(strict_types=1);

const DATA       = 'properties.json';
const SESSION_H  = 8;
const SLUG_RE    = '/^[a-z0-9][a-z0-9-]{2,63}$/';
const UPLOAD_RE  = '#^/assets/uploads/[a-z0-9-]{3,64}-[a-z0-9]{4,16}-\d{1,3}\.jpg$#';
const IMG_RE     = '#^/assets/[a-z0-9/_.-]+\.(jpe?g|png|webp)$#i';
const CATS       = ['apartment', 'villa', 'commercial', 'land'];
const LOCK_MAX   = 5;
const LOCK_SEC   = 15 * 60;

$CFG = [];
$cfgFile = __DIR__ . '/config.php';
if (is_file($cfgFile)) { $CFG = (array) (require $cfgFile); }
function cfg(string $k, string $d = ''): string {
    global $CFG;
    $v = $CFG[$k] ?? getenv($k);
    return ($v === false || $v === null || $v === '') ? $d : (string) $v;
}

function out(int $status, array $body): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Byte-for-byte equivalent of JSON.stringify(value, null, 1) in Node. */
function json1(array $value): string {
    $s = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    return preg_replace_callback('/^(?: {4})+/m', static function (array $m): string {
        return str_repeat(' ', (int) (strlen($m[0]) / 4));
    }, $s);
}

function body(): array {
    $raw = file_get_contents('php://input') ?: '';
    $d = json_decode($raw, true);
    return is_array($d) ? $d : [];
}

// ---- auth ------------------------------------------------------------------
function secretKey(): string {
    return hash('sha256', 'adak-admin|' . cfg('ADMIN_PASSWORD') . '|' . (cfg('ADMIN_SESSION_SECRET') ?: cfg('GITHUB_TOKEN')) . '|' . cfg('ADMIN_USER'), true);
}
function sign(string $exp): string {
    return rtrim(strtr(base64_encode(hash_hmac('sha256', $exp, secretKey(), true)), '+/', '-_'), '=');
}
function makeToken(): string {
    $exp = (string) (int) round(microtime(true) * 1000 + SESSION_H * 3600000);
    return $exp . '.' . sign($exp);
}
/**
 * Read the Authorization header. Apache/LiteSpeed expose it in different places
 * (and sometimes not in $_SERVER at all), so check every one.
 */
function authHeader(): string {
    foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION', 'REDIRECT_REDIRECT_HTTP_AUTHORIZATION'] as $k) {
        if (!empty($_SERVER[$k])) return (string) $_SERVER[$k];
    }
    $all = [];
    if (function_exists('getallheaders')) {
        $all = getallheaders() ?: [];
    } elseif (function_exists('apache_request_headers')) {
        $all = apache_request_headers() ?: [];
    }
    foreach ($all as $name => $value) {
        if (strcasecmp((string) $name, 'Authorization') === 0) return (string) $value;
    }
    return '';
}
function validToken(): bool {
    $t = preg_replace('/^Bearer\s+/i', '', trim(authHeader()));
    $parts = explode('.', $t, 2);
    if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') return false;
    if ((float) $parts[0] < microtime(true) * 1000) return false;
    return hash_equals(sign($parts[0]), $parts[1]);
}
function sameSecret(string $a, string $b): bool {
    return hash_equals(hash('sha256', $a, true), hash('sha256', $b, true));
}

function lockFile(string $ip): string {
    return sys_get_temp_dir() . '/adak-admin-' . hash('sha256', 'lk|' . $ip) . '.json';
}
function failCount(string $ip): int {
    $f = lockFile($ip);
    if (!is_file($f)) return 0;
    $r = json_decode((string) @file_get_contents($f), true);
    if (!is_array($r) || (time() - (int) ($r['t'] ?? 0)) >= LOCK_SEC) return 0;
    return (int) ($r['n'] ?? 0);
}
function noteFail(string $ip): void {
    @file_put_contents(lockFile($ip), json_encode(['n' => failCount($ip) + 1, 't' => time()]), LOCK_EX);
}
function clearFails(string $ip): void { @unlink(lockFile($ip)); }

// ---- router ----------------------------------------------------------------
$route  = preg_replace('#^/api/admin/?#', '', parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (cfg('ADMIN_USER') === '' || cfg('ADMIN_PASSWORD') === '' || (cfg('ADMIN_SESSION_SECRET') ?: cfg('GITHUB_TOKEN')) === '') {
    out(503, ['error' => 'پنل هنوز راه‌اندازی نشده (فایل config.php کامل نیست).']);
}

try {
    if ($route === 'login' && $method === 'POST') {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'x');
        if (failCount($ip) >= LOCK_MAX) {
            out(429, ['error' => 'به‌خاطر چند تلاش ناموفق، ورود ۱۵ دقیقه قفل شده است.']);
        }
        $b = body();
        $bot = (isset($b['website']) && (string) $b['website'] !== '') || !((float) ($b['elapsed'] ?? 0) >= 1500);
        $ok = !$bot
            && sameSecret((string) ($b['username'] ?? ''), cfg('ADMIN_USER'))
            && sameSecret((string) ($b['password'] ?? ''), cfg('ADMIN_PASSWORD'));
        if (!$ok) {
            noteFail($ip);
            usleep(1200000);
            out(401, ['error' => 'نام کاربری یا رمز عبور درست نیست.']);
        }
        clearFails($ip);
        out(200, ['token' => makeToken()]);
    }

    if (!validToken()) out(401, ['error' => 'لطفاً دوباره وارد شوید.']);
    if ($method !== 'GET') out(409, ['error' => 'ویرایش و انتشار از پنل قدیمی غیرفعال است؛ از بایگانی خصوصی و تأیید مدیر استفاده کنید.']);

    if ($route === 'intake' && $method === 'GET') {
        $url=cfg('SUPABASE_URL');$secret=cfg('SUPABASE_SERVICE_ROLE_KEY');
        if(!preg_match('#^https://[a-z0-9-]+\.supabase\.co$#D',$url)||!$secret)out(503,['error'=>'پایگاه بایگانی خصوصی هنوز تنظیم نشده است.']);
        $code=is_string($_GET['code']??null)?$_GET['code']:'';
        if($code&&!preg_match('/^ADK-[a-f0-9]{32}$/D',$code))out(400,['error'=>'کد نامعتبر']);
        $offset=min(100000,max(0,(int)($_GET['offset']??0)));
        $query=$code?'?select=code,payload,created_at&code=eq.'.rawurlencode($code):'?select=code,payload,created_at&order=created_at.desc&limit=5&offset='.$offset;
        $ch=curl_init($url.'/rest/v1/adak_intake'.$query);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>12,CURLOPT_HTTPHEADER=>['apikey: '.$secret,'Authorization: Bearer '.$secret]]);
        $result=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
        if($status!==200)out(503,['error'=>'ارتباط با بایگانی برقرار نشد.']);
        $rows=json_decode((string)$result,true);
        if(!is_array($rows))out(503,['error'=>'پاسخ بایگانی معتبر نیست.']);
        if(!$code)foreach($rows as &$row){$row['photo_count']=count((array)($row['payload']['photos_private']??[]));unset($row['payload']['photos_private']);}unset($row);
        out(200,['records'=>$rows]);
    }

    out(404, ['error' => 'مسیر نامعتبر']);
} catch (Throwable $e) {
    error_log('[adak-admin] private archive error');
    $code = (int) $e->getCode();
    if ($code === 401 || $code === 403) out(502, ['error' => 'دسترسی به گیت‌هاب رد شد؛ کلید GITHUB_TOKEN را بررسی کنید.']);
    if ($code === 409 || $code === 422) out(409, ['error' => 'هم‌زمان تغییر دیگری ثبت شد؛ صفحه را تازه کنید و دوباره ذخیره کنید.']);
    $msg = $e->getMessage();
    out(500, ['error'=>'خطای سرور؛ چند لحظه بعد دوباره امتحان کنید.']);
}
