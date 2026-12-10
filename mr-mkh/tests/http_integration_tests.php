<?php
/**
 * End-to-end HTTP integration tests against an isolated temporary SQLite database.
 * Run via CLI: php mr-mkh/tests/http_integration_tests.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$rootDir = realpath(__DIR__ . '/../../');
$router  = __DIR__ . '/router.php';
$tmpDir  = sys_get_temp_dir() . '/donar_http_' . bin2hex(random_bytes(4));
mkdir($tmpDir, 0755, true);
$tmpDb     = $tmpDir . '/test.db';
$cookieJar = $tmpDir . '/cookies.txt';

// Dynamically find an available ephemeral port
$sock = @stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
if (!$sock) {
    fwrite(STDERR, "Failed to bind ephemeral port: {$errstr}\n");
    exit(1);
}
$addr = stream_socket_get_name($sock, false);
fclose($sock);
$port = (int)substr((string)$addr, strrpos((string)$addr, ':') + 1);
$base = "http://127.0.0.1:{$port}";

$env = array_merge($_ENV, [
    'DONAR_DB_PATH' => $tmpDb,
    'PATH'          => getenv('PATH') ?: '/usr/local/bin:/usr/bin:/bin',
]);

$cmd  = sprintf('php -S 127.0.0.1:%d -t %s %s', $port, escapeshellarg($rootDir), escapeshellarg($router));
$proc = proc_open($cmd, [
    0 => ['pipe', 'r'],
    1 => ['file', $tmpDir . '/server.out', 'a'],
    2 => ['file', $tmpDir . '/server.err', 'a'],
], $pipes, $rootDir, $env);

$cleanup = function () use (&$proc, $tmpDir): void {
    if (is_resource($proc)) {
        $status = proc_get_status($proc);
        if (!empty($status['running'])) {
            proc_terminate($proc);
            usleep(100000);
            $status = proc_get_status($proc);
            if (!empty($status['running']) && function_exists('posix_kill') && !empty($status['pid'])) {
                @posix_kill((int)$status['pid'], 9);
            }
        }
        @proc_close($proc);
        $proc = null;
    }
    foreach (glob($tmpDir . '/*') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir($tmpDir);
};
register_shutdown_function($cleanup);

if (!is_resource($proc)) {
    fwrite(STDERR, "Failed to start test HTTP server\n");
    exit(1);
}

$ready = false;
for ($i = 0; $i < 30; $i++) {
    usleep(100000);
    $ch = curl_init("{$base}/mr-mkh/api/menu.php?action=settings");
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 1]);
    curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code === 200) {
        $ready = true;
        break;
    }
}

$passed = 0;
$failed = 0;
function ok(bool $cond, string $label): void {
    global $passed, $failed;
    if ($cond) { $passed++; }
    else { $failed++; fwrite(STDERR, "FAIL: {$label}\n"); }
}

function httpReq(string $url, string $method = 'GET', $body = null, array $headers = [], ?string $cookieJar = null): array {
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => $headers,
    ];
    if ($cookieJar !== null) {
        $opts[CURLOPT_COOKIEJAR]  = $cookieJar;
        $opts[CURLOPT_COOKIEFILE] = $cookieJar;
    }
    if ($body !== null) {
        $opts[CURLOPT_POSTFIELDS] = $body;
    }
    curl_setopt_array($ch, $opts);
    $raw  = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, (string)$raw, json_decode((string)$raw, true)];
}

if (!$ready) {
    fwrite(STDERR, "Test server did not become ready\n");
    exit(1);
}

// 1. Public pages & assets
foreach (['/', '/mr-donar/', '/mr-mkh/', '/mr-mkh/assets/css/menu.css', '/mr-mkh/assets/js/menu.js', '/mr-mkh/assets/css/admin.css', '/mr-mkh/assets/js/admin.js', '/mr-mkh/admin/login.php'] as $path) {
    [$c, $r] = httpReq($base . $path);
    ok($c === 200 && stripos($r, 'Fatal error') === false, "GET {$path} returns 200 without PHP fatal");
}

// 2. Protected directories return 403
foreach (['/mr-mkh/data/database.db', '/mr-mkh/includes/security.php', '/mr-mkh/tests/run_tests.php'] as $path) {
    [$c] = httpReq($base . $path);
    ok($c === 403, "GET {$path} returns 403");
}

// 3. menu.php?action=settings leaks no secrets
[, , $settingsResp] = httpReq("{$base}/mr-mkh/api/menu.php?action=settings");
ok(!empty($settingsResp['success']), 'menu settings succeeds');
$sd = $settingsResp['data'] ?? [];
ok(!isset($sd['telegram_bot_token']) && !isset($sd['telegram_chat_id']) && !isset($sd['telegram_webhook_secret']) && !isset($sd['admin_password']), 'menu settings exposes no secrets');

// 4. offers include item_category_id
[, , $offersResp] = httpReq("{$base}/mr-mkh/api/menu.php?action=offers");
ok(!empty($offersResp['data'][0]['item_category_id']), 'offers endpoint returns item_category_id');

// 5. Admin setup + login + CSRF protection
[, , $authState] = httpReq("{$base}/mr-mkh/api/admin.php?action=auth_state", 'GET', null, [], $cookieJar);
ok(($authState['needs_setup'] ?? false) === true, 'fresh DB reports needs_setup=true');

[, , $setupRes] = httpReq("{$base}/mr-mkh/api/admin.php", 'POST', ['action' => 'setup_admin', 'username' => 'AdminTest', 'password' => 'StrongPass123!'], [], $cookieJar);
ok(!empty($setupRes['success']), 'setup_admin creates admin and authenticates session');

[, , $checkAuth] = httpReq("{$base}/mr-mkh/api/admin.php?action=check_auth", 'GET', null, [], $cookieJar);
$csrf = $checkAuth['csrf_token'] ?? '';
ok($csrf !== '', 'check_auth provides CSRF token');

// Missing CSRF must fail with 403
[$noCsrfCode] = httpReq("{$base}/mr-mkh/api/admin.php", 'POST', ['action' => 'add_code', 'code' => 'NOCSRF', 'percent' => 10], [], $cookieJar);
ok($noCsrfCode === 403, 'mutating admin POST without CSRF returns 403');

// Valid CSRF adds code and standalone offer (item_id='')
[, , $addCodeRes] = httpReq("{$base}/mr-mkh/api/admin.php", 'POST', [
    'action' => 'add_code', 'code' => 'SAVE10', 'percent' => 10, 'is_active' => 1,
], ["X-CSRF-Token: {$csrf}"], $cookieJar);
ok(!empty($addCodeRes['success']), 'add_code succeeds with valid CSRF');

[, , $badOfferRes] = httpReq("{$base}/mr-mkh/api/admin.php", 'POST', [
    'action' => 'add_offer', 'title_ar' => 'عرض', 'title_en' => 'Deal', 'original_price' => 0, 'offer_price' => 0,
], ["X-CSRF-Token: {$csrf}"], $cookieJar);
ok(empty($badOfferRes['success']), 'add_offer rejects original_price=0');

[, , $goodOfferRes] = httpReq("{$base}/mr-mkh/api/admin.php", 'POST', [
    'action' => 'add_offer', 'title_ar' => 'عرض مستقل', 'title_en' => 'Standalone Deal', 'original_price' => 10000, 'offer_price' => 6000, 'item_id' => '', 'is_active' => 1,
], ["X-CSRF-Token: {$csrf}"], $cookieJar);
ok(!empty($goodOfferRes['success']), 'add_offer with empty item_id succeeds without FK error');

// 6. Orders: delivery requires location, offer pricing works server-side, discount applies
[, , $noLocRes] = httpReq("{$base}/mr-mkh/api/orders.php", 'POST', json_encode([
    'customer_name'    => 'أحمد',
    'customer_phone'   => '+963991234567',
    'order_type'       => 'delivery',
    'delivery_address' => 'حلب',
    'items'            => [['id' => 4, 'qty' => 1]],
]), ['Content-Type: application/json']);
ok(($noLocRes['field'] ?? '') === 'location', 'delivery order without coordinates is rejected');

[, , $placeRes] = httpReq("{$base}/mr-mkh/api/orders.php", 'POST', json_encode([
    'customer_name'    => 'أحمد العربي',
    'customer_phone'   => '+963991234567',
    'order_type'       => 'delivery',
    'delivery_address' => 'حلب - الفرقان',
    'latitude'         => 36.2021,
    'longitude'        => 37.1343,
    'discount_code'    => 'SAVE10',
    'items'            => [['id' => 4, 'offer_id' => 1, 'qty' => 2]],
    'total'            => 1,
]), ['Content-Type: application/json']);
ok(!empty($placeRes['success']), 'delivery order with offer_id and discount code succeeds');
ok((float)($placeRes['total'] ?? 0) === 13500.0, 'server prices offer_price (7500*2) with 10% discount => 13500');

// Deactivating an offer in cart must fail explicitly instead of silently charging full item price
$pdo = new PDO('sqlite:' . $tmpDb);
$pdo->exec("UPDATE offers SET is_active = 0 WHERE id = 1");
[, , $expiredOfferRes] = httpReq("{$base}/mr-mkh/api/orders.php", 'POST', json_encode([
    'customer_name'  => 'أحمد',
    'customer_phone' => '+963991234567',
    'order_type'     => 'pickup',
    'items'          => [['id' => 4, 'offer_id' => 1, 'qty' => 1]],
]), ['Content-Type: application/json']);
ok(empty($expiredOfferRes['success']) && ($expiredOfferRes['field'] ?? '') === 'cart', 'inactive offer is rejected with explicit cart error instead of silent fallback');

// 7. Telegram webhook fails closed without secret & enforces state transitions
[$tgBadCode] = httpReq("{$base}/mr-mkh/api/telegram.php", 'POST', json_encode(['callback_query' => ['id' => '1', 'data' => 'accept_1']]), ['Content-Type: application/json']);
ok($tgBadCode === 403, 'telegram webhook rejects missing secret with 403');

$secret = $pdo->query("SELECT value FROM settings WHERE key='telegram_webhook_secret'")->fetchColumn();
[$tgAcceptCode] = httpReq("{$base}/mr-mkh/api/telegram.php", 'POST', json_encode([
    'callback_query' => ['id' => 'cb1', 'data' => 'accept_1', 'message' => ['message_id' => 10, 'chat' => ['id' => '']]],
]), ['Content-Type: application/json', "X-Telegram-Bot-Api-Secret-Token: {$secret}"]);
ok($tgAcceptCode === 200, 'telegram webhook accepts valid secret');
$statusAfterAccept = $pdo->query("SELECT status FROM orders WHERE id = 1")->fetchColumn();
ok($statusAfterAccept === 'accepted', 'telegram callback transitions pending -> accepted');

httpReq("{$base}/mr-mkh/api/telegram.php", 'POST', json_encode([
    'callback_query' => ['id' => 'cb2', 'data' => 'reject_1', 'message' => ['message_id' => 10, 'chat' => ['id' => '']]],
]), ['Content-Type: application/json', "X-Telegram-Bot-Api-Secret-Token: {$secret}"]);
$statusAfterReject = $pdo->query("SELECT status FROM orders WHERE id = 1")->fetchColumn();
ok($statusAfterReject === 'accepted', 'telegram webhook blocks invalid transition accepted -> rejected');

echo "HTTP integration tests: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
