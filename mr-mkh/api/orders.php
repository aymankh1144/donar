<?php
/**
 * API الطلبات — api/orders.php
 */

require_once __DIR__ . '/../database.php';
header('Content-Type: application/json; charset=utf-8');

// ✅ إصلاح: CORS محدود بدلاً من wildcard
$allowedOrigins = [
    'https://mr-donar.com',
    'https://www.mr-donar.com',
    'http://localhost',
    'http://127.0.0.1',
];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowedOrigins) || preg_match('/^https?:\/\/.*\.ngrok(-free)?\.app$/', $origin) || preg_match('/^https?:\/\/.*\.ngrok\.io$/', $origin)) {
    header('Access-Control-Allow-Origin: ' . $origin);
} else {
    header('Access-Control-Allow-Origin: https://mr-donar.com');
}
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'place';

// ── GET: استعلام عن حالة طلب ──────────────────────────────
if ($method === 'GET' && $action === 'status') {
    $orderNum = trim($_GET['order_num'] ?? '');
    if (!$orderNum || !preg_match('/^ORD-\d{8}-\d{4}$/', $orderNum)) {
        echo json_encode(['success'=>false,'message'=>'رقم الطلب غير صالح']); exit;
    }

    $stmt = $db->prepare("SELECT order_num, status, created_at FROM orders WHERE order_num = ?");
    $stmt->execute([$orderNum]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) { echo json_encode(['success'=>false,'message'=>'الطلب غير موجود']); exit; }

    $labels = [
        'pending'   => ['ar'=>'بانتظار رد المطبخ',       'en'=>'Waiting for kitchen response'],
        'accepted'  => ['ar'=>'تم قبول طلبك',            'en'=>'Your order has been accepted'],
        'rejected'  => ['ar'=>'عذراً، تم رفض طلبك',     'en'=>'Sorry, your order was rejected'],
        'preparing' => ['ar'=>'طلبك قيد التحضير',        'en'=>'Your order is being prepared'],
        'ready'     => ['ar'=>'طلبك جاهز للتسليم',       'en'=>'Your order is ready for delivery'],
        'delivered' => ['ar'=>'تم تسليم الطلب',          'en'=>'Order delivered'],
    ];

    echo json_encode([
        'success'      => true,
        'order_num'    => $order['order_num'],
        'status'       => $order['status'],
        'status_label' => $labels[$order['status']] ?? ['ar'=>$order['status'],'en'=>$order['status']],
        'created_at'   => $order['created_at'],
    ]);
    exit;
}

// ── POST: معاينة كود الحسم (لا يستهلك الكود) ──────────────
if ($method === 'POST' && $action === 'check_code') {
    $b = json_decode(file_get_contents('php://input'), true) ?: [];
    if (codeThrottleExceeded($db)) {
        echo json_encode(['success'=>false,'message'=>'محاولات كثيرة، حاول لاحقاً']); exit;
    }
    [, $subtotal] = priceItems($db, is_array($b['items'] ?? null) ? $b['items'] : []);
    $v = validateDiscountCode($db, (string)($b['code'] ?? ''), $subtotal);
    if (!$v['ok']) {
        if (!empty($v['invalid'])) recordCodeFailure($db);
        echo json_encode(['success'=>false,'message'=>$v['message']]); exit;
    }
    echo json_encode([
        'success'  => true,
        'code'     => $v['code'],
        'percent'  => $v['percent'],
        'subtotal' => $subtotal,
        'discount' => $v['discount'],
        'total'    => $subtotal - $v['discount'],
    ]);
    exit;
}

// ── POST: استقبال طلب جديد ────────────────────────────────
if ($method !== 'POST') {
    echo json_encode(['success'=>false,'message'=>'الطريقة غير مدعومة']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true);
if (!$body) {
    echo json_encode(['success'=>false,'message'=>'البيانات غير صالحة']);
    exit;
}

// ── التحقق من البيانات ─────────────────────────────────────
$customerName  = trim($body['customer_name']  ?? '');
$customerPhone = trim($body['customer_phone'] ?? '');
$notes         = trim($body['notes']          ?? '');
$items         = $body['items']               ?? [];

// ── نوع الطلب: dine_in (طاولة) / pickup (استلام مباشر) / delivery (توصيل) ──
$orderType       = trim($body['order_type'] ?? 'pickup');
$tableNumber     = trim($body['table_number'] ?? '');
$deliveryAddress = trim($body['delivery_address'] ?? '');
$lat = $lng = null;

if (!in_array($orderType, ['dine_in', 'pickup', 'delivery'], true)) {
    echo json_encode(['success'=>false,'message'=>'نوع الطلب غير صالح']); exit;
}
if ($orderType === 'dine_in') {
    if (!$tableNumber || strlen($tableNumber) > 10) {
        echo json_encode(['success'=>false,'message'=>'رقم الطاولة مطلوب']); exit;
    }
    $deliveryAddress = '';
} elseif ($orderType === 'delivery') {
    if (!$deliveryAddress || strlen($deliveryAddress) > 300) {
        echo json_encode(['success'=>false,'message'=>'عنوان التوصيل مطلوب']); exit;
    }
    // ✅ موقع الزبون على الخريطة إجباري للتوصيل
    $latRaw = $body['latitude']  ?? null;
    $lngRaw = $body['longitude'] ?? null;
    $locErr = ['success'=>false,'field'=>'location','message'=>'يرجى تحديد موقع التوصيل على الخريطة'];
    if (!is_numeric($latRaw) || !is_numeric($lngRaw)) { echo json_encode($locErr); exit; }
    $lat = round((float)$latRaw, 6);
    $lng = round((float)$lngRaw, 6);
    if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || ($lat == 0.0 && $lng == 0.0)) {
        echo json_encode($locErr); exit;
    }
    $tableNumber = '';
} else {
    $tableNumber = '';
    $deliveryAddress = '';
}

if (!$customerName) {
    echo json_encode(['success'=>false,'message'=>'اسم الزبون مطلوب']); exit;
}
if (strlen($customerName) > 80) {
    echo json_encode(['success'=>false,'message'=>'الاسم طويل جداً']); exit;
}
if (empty($items) || !is_array($items)) {
    echo json_encode(['success'=>false,'message'=>'السلة فارغة']); exit;
}
if (count($items) > 50) {
    echo json_encode(['success'=>false,'message'=>'عدد العناصر كبير جداً']); exit;
}

// ✅ جلب الأسعار من قاعدة البيانات بدلاً من الاعتماد على بيانات العميل
[$cleanItems, $serverTotal] = priceItems($db, $items);

if (empty($cleanItems)) {
    echo json_encode(['success'=>false,'message'=>'عناصر السلة غير صالحة']); exit;
}

// ── كود الحسم (اختياري) — يُتحقق منه ويُحسب في الخادم فقط ──
$discountCode = ''; $discountPercent = 0.0; $discountAmount = 0.0; $discountId = null;
$codeInput = trim((string)($body['discount_code'] ?? ''));
if ($codeInput !== '') {
    if (codeThrottleExceeded($db)) {
        echo json_encode(['success'=>false,'field'=>'discount_code','message'=>'محاولات كثيرة، حاول لاحقاً']); exit;
    }
    $v = validateDiscountCode($db, $codeInput, $serverTotal);
    if (!$v['ok']) {
        if (!empty($v['invalid'])) recordCodeFailure($db);
        echo json_encode(['success'=>false,'field'=>'discount_code','message'=>$v['message']]); exit;
    }
    $discountId      = $v['id'];
    $discountCode    = $v['code'];
    $discountPercent = $v['percent'];
    $discountAmount  = $v['discount'];
}
$subtotal   = $serverTotal;
$finalTotal = max(0, $subtotal - $discountAmount);

// ── حفظ الطلب (داخل transaction حتى لا يُستهلك الكود دون طلب) ──
try {
    $db->beginTransaction();

    if ($discountId !== null) {
        // الشرط داخل UPDATE نفسه يمنع تجاوز الحد الأقصى عند طلبين متزامنين
        $u = $db->prepare("UPDATE discount_codes SET used_count = used_count + 1
                           WHERE id = ? AND is_active = 1 AND (max_uses IS NULL OR used_count < max_uses)");
        $u->execute([$discountId]);
        if ($u->rowCount() !== 1) {
            $db->rollBack();
            echo json_encode(['success'=>false,'field'=>'discount_code','message'=>'تم استنفاد عدد مرات استخدام هذا الكود']); exit;
        }
    }

    $orderNum = generateOrderNum($db);
    $stmt = $db->prepare("
        INSERT INTO orders (order_num, customer_name, customer_phone, items, notes, total, subtotal,
                            discount_code, discount_percent, discount_amount, status, order_type,
                            table_number, delivery_address, latitude, longitude, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
    ");
    $stmt->execute([
        $orderNum,
        $customerName,
        $customerPhone,
        json_encode($cleanItems, JSON_UNESCAPED_UNICODE),
        $notes,
        $finalTotal,
        $subtotal,
        $discountCode,
        $discountPercent,
        $discountAmount,
        $orderType,
        $tableNumber,
        $deliveryAddress,
        $lat,
        $lng,
    ]);
    $orderId = (int)$db->lastInsertId();
    $db->commit();
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    echo json_encode(['success'=>false,'message'=>'خطأ في قاعدة البيانات']); exit;
}

// ── إرسال تيليغرام ────────────────────────────────────────
$botToken = getSetting($db, 'telegram_bot_token');
$chatId   = getSetting($db, 'telegram_chat_id');
if ($botToken && $chatId) {
    $st = $db->prepare("SELECT * FROM orders WHERE id = ?");
    $st->execute([$orderId]);
    sendTelegramOrder($botToken, $chatId, $orderId, $st->fetch(PDO::FETCH_ASSOC), $db);
}

echo json_encode([
    'success'   => true,
    'order_num' => $orderNum,
    'total'     => $finalTotal,
    'message'   => 'تم استلام طلبك بنجاح',
]);

// ── تسعير السلة من قاعدة البيانات ─────────────────────────
// يعيد [العناصر المنظَّفة، المجموع الفرعي]
function priceItems(PDO $db, array $items): array {
    $clean = [];
    $total = 0;
    $stmt  = $db->prepare("SELECT id, name_ar, name_en, price FROM items WHERE id = ? AND is_active = 1");
    foreach (array_slice($items, 0, 50) as $item) {
        if (!is_array($item) || empty($item['id']) || empty($item['qty'])) continue;
        $qty = min(20, max(1, (int)$item['qty'])); // حد أقصى للكمية
        $stmt->execute([(int)$item['id']]);
        $dbItem = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$dbItem) continue; // تجاهل العناصر غير الموجودة
        $clean[] = [
            'id'      => $dbItem['id'],
            'name'    => $dbItem['name_ar'],
            'name_en' => $dbItem['name_en'],
            'price'   => (float)$dbItem['price'],
            'qty'     => $qty,
        ];
        $total += $dbItem['price'] * $qty;
    }
    return [$clean, $total];
}

// ── دالة إرسال تيليغرام ───────────────────────────────────
function sendTelegramOrder(string $token, string $chatId, int $orderId, array $order, PDO $db): void
{
    $text = buildOrderText($order, "🟢 *طلب جديد {$order['order_num']}*");

    $keyboard = ['inline_keyboard' => [[
        ['text' => '✅ قبول الطلب',  'callback_data' => "accept_{$orderId}"],
        ['text' => '❌ رفض الطلب',   'callback_data' => "reject_{$orderId}"],
    ]]];

    $payload = [
        'chat_id'      => $chatId,
        'text'         => $text,
        'parse_mode'   => 'Markdown',
        'reply_markup' => json_encode($keyboard),
    ];

    $ch = curl_init("https://api.telegram.org/bot{$token}/sendMessage");
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 8,
    ]);
    $response = curl_exec($ch);
    curl_close($ch);

    $resp = json_decode($response, true);
    if (!empty($resp['ok']) && !empty($resp['result']['message_id'])) {
        $db->prepare("UPDATE orders SET telegram_message_id = ? WHERE id = ?")
           ->execute([$resp['result']['message_id'], $orderId]);
    }
}
