<?php
/**
 * Automated verification suite for mr-mkh using an isolated temporary SQLite database.
 * Run via CLI: php mr-mkh/tests/run_tests.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$tmpDir = sys_get_temp_dir() . '/donar_test_' . bin2hex(random_bytes(4));
mkdir($tmpDir, 0755, true);
$tmpDb = $tmpDir . '/test.db';
putenv('DONAR_DB_PATH=' . $tmpDb);
define('DB_PATH', $tmpDb);
define('UPLOADS_PATH', $tmpDir . '/uploads/');
define('ICONS_PATH', $tmpDir . '/icons/');

require_once __DIR__ . '/../database.php';

$passed = 0;
$failed = 0;

function assertTrue(bool $cond, string $label): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
    } else {
        $failed++;
        fwrite(STDERR, "FAIL: {$label}\n");
    }
}

function assertSame($expected, $actual, string $label): void {
    global $passed, $failed;
    if ($expected === $actual) {
        $passed++;
    } else {
        $failed++;
        fwrite(STDERR, "FAIL: {$label} (expected " . var_export($expected, true) . ", got " . var_export($actual, true) . ")\n");
    }
}

$db = getDB();

// 0. Schema versioning, timezone consistency, and legacy table cleanup
assertSame('Asia/Damascus', date_default_timezone_get(), 'PHP timezone defaults to Asia/Damascus');
assertSame(2, (int)$db->query('PRAGMA user_version')->fetchColumn(), 'PRAGMA user_version is set to 2');
$hasCodeAttempts = $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name='code_attempts'")->fetchColumn();
assertSame(false, $hasCodeAttempts, 'unused code_attempts table is dropped');

// 1. Fresh DB has no hardcoded admin credentials
assertSame(false, hasAdminCredentials($db), 'fresh DB must not contain hardcoded admin credentials');

// 2. Public settings never leak admin or Telegram secrets
$db->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)")->execute(['telegram_bot_token', 'SECRET_BOT_TOKEN']);
$db->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)")->execute(['telegram_chat_id', '-100999']);
$db->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)")->execute(['admin_username', 'Tester']);
$db->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)")->execute(['admin_password', password_hash('SecretPass123', PASSWORD_DEFAULT)]);

$pub = getPublicSettings($db);
assertTrue(!array_key_exists('telegram_bot_token', $pub), 'public settings must not expose telegram_bot_token');
assertTrue(!array_key_exists('telegram_chat_id', $pub), 'public settings must not expose telegram_chat_id');
assertTrue(!array_key_exists('telegram_webhook_secret', $pub), 'public settings must not expose telegram_webhook_secret');
assertTrue(!array_key_exists('admin_password', $pub), 'public settings must not expose admin_password');
assertTrue(!array_key_exists('admin_username', $pub), 'public settings must not expose admin_username');
assertTrue(array_key_exists('slogan_ar', $pub), 'public settings must include slogan_ar');

// 3. SVG sanitizer strips XSS vectors while keeping safe SVG geometry
$dirtySvg = '<svg viewBox="0 0 24 24" onload="alert(1)"><script>alert(2)</script><foreignObject><div>xss</div></foreignObject><path d="M0 0h24v24H0z" onclick="alert(3)" fill="currentColor"/></svg>';
$cleanSvg = sanitizeSvg($dirtySvg);
assertTrue($cleanSvg !== '', 'valid SVG geometry survives sanitization');
assertTrue(stripos($cleanSvg, '<script') === false, 'sanitizeSvg removes <script>');
assertTrue(stripos($cleanSvg, 'onload') === false, 'sanitizeSvg removes onload');
assertTrue(stripos($cleanSvg, 'onclick') === false, 'sanitizeSvg removes onclick');
assertTrue(stripos($cleanSvg, 'foreignObject') === false, 'sanitizeSvg removes foreignObject');
assertTrue(stripos($cleanSvg, '<path') !== false, 'sanitizeSvg preserves <path>');

// 4. safeUrl blocks dangerous schemes
assertSame('', safeUrl('javascript:alert(1)'), 'safeUrl rejects javascript:');
assertSame('', safeUrl('data:text/html,<script>alert(1)</script>'), 'safeUrl rejects data:');
assertSame('https://example.com', safeUrl('example.com'), 'safeUrl prefixes https://');
assertSame('tel:+963991234567', safeUrl('tel:+963991234567'), 'safeUrl allows tel:');

// 5. Upload helpers fail closed on fake image bytes
$fakeImg = $tmpDir . '/fake.jpg';
file_put_contents($fakeImg, "\xFF\xD8\xFF\xE0not-a-real-jpeg<?php echo 1; ?>");
$upRes = uploadImage(['tmp_name' => $fakeImg, 'error' => UPLOAD_ERR_OK, 'size' => filesize($fakeImg)], 'item');
assertSame(false, $upRes['success'], 'uploadImage rejects malformed JPEG without fallback copy');

$fakeSvg = $tmpDir . '/evil.svg';
file_put_contents($fakeSvg, '<html><script>alert(1)</script></html>');
$iconRes = uploadIcon(['tmp_name' => $fakeSvg, 'error' => UPLOAD_ERR_OK, 'size' => filesize($fakeSvg)]);
assertSame(false, $iconRes['success'], 'uploadIcon rejects non-SVG payload');

// 6. Discount validation & rate limiting
$db->prepare("INSERT INTO discount_codes (code, percent, max_uses, min_order, is_active) VALUES ('DONAR20', 20, 2, 5000, 1)")->execute();
$vLow = validateDiscountCode($db, 'donar20', 3000);
assertSame(false, $vLow['ok'], 'discount code rejects subtotal below min_order');
$vOk = validateDiscountCode($db, 'donar20', 10000);
assertSame(true, $vOk['ok'], 'discount code accepts valid case-insensitive code');
assertSame(2000.0, $vOk['discount'], 'discount calculates 20% of 10000');

// 7. Telegram HTML escaping handles backslashes & special HTML characters safely
$orderSample = [
    'order_num'        => 'ORD-20261210-0001',
    'customer_name'    => 'أحمد <script> & \\',
    'customer_phone'   => '+963991112233',
    'items'            => json_encode([['name' => 'دونر *دجاج*\\', 'qty' => 2, 'price' => 7500]], JSON_UNESCAPED_UNICODE),
    'notes'            => 'بدون بصل & صوص زيادة\\',
    'total'            => 12000,
    'subtotal'         => 15000,
    'discount_code'    => 'DONAR20',
    'discount_percent' => 20,
    'order_type'       => 'delivery',
    'table_number'     => '',
    'delivery_address' => 'حلب <b>الجميلية</b>',
    'latitude'         => 36.2021,
    'longitude'        => 37.1343,
];
$tgText = buildOrderText($orderSample, '🟢 <b>طلب جديد</b>');
assertTrue(strpos($tgText, '&lt;script&gt;') !== false, 'buildOrderText escapes HTML tags in customer name');
assertTrue(strpos($tgText, '&lt;b&gt;الجميلية&lt;/b&gt;') !== false, 'buildOrderText escapes HTML tags in address');
assertTrue(strpos($tgText, 'maps.google.com/?q=36.202100,37.134300') !== false, 'buildOrderText includes Google Maps link');
$plainFallback = telegramPlainTextFallback($tgText);
assertTrue(strpos($plainFallback, 'https://maps.google.com/?q=36.202100,37.134300') !== false, 'telegramPlainTextFallback preserves Google Maps URL');
assertTrue(strpos($plainFallback, '<b>طلب جديد</b>') === false, 'telegramPlainTextFallback strips formatting HTML tags');

// Cleanup temp directory
array_map('unlink', glob($tmpDir . '/uploads/*') ?: []);
array_map('unlink', glob($tmpDir . '/icons/*') ?: []);
@rmdir($tmpDir . '/uploads');
@rmdir($tmpDir . '/icons');
foreach (glob($tmpDir . '/*') ?: [] as $f) @unlink($f);
@rmdir($tmpDir);

echo "Unit tests: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
