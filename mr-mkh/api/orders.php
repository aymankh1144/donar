<?php
/**
 * API الطلبات — api/orders.php
 */

require_once __DIR__ . '/../database.php';
header('Content-Type: application/json; charset=utf-8');
header('Vary: Origin');

$allowedOrigins = [
    'https://mr-donar.com',
    'https://www.mr-donar.com',
    'https://menu-r.mr-donar.com',
];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (
    in_array($origin, $allowedOrigins, true)
    || preg_match('#^https?://(localhost|127\.0\.0\.1)(:\d+)?$#', $origin)
    || preg_match('#^https://[a-z0-9-]+\.ngrok(-free)?\.app$#i', $origin)
) {
    header('Access-Control-Allow-Origin: ' . $origin);
} else {
    header('Access-Control-Allow-Origin: https://menu-r.mr-donar.com');
}
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'place';

// ── GET: استعلام عن حالة طلب ──────────────────────────────
if ($method === 'GET' && $action === 'status') {
    $orderNum = trim((string)($_GET['order_num'] ?? ''));
    if (!$orderNum || !preg_match('/^ORD-\d{8}-\d{4}$/', $orderNum)) {
        echo json_encode(['success' => false, 'message' => 'رقم الطلب غير صالح']);
        exit;
    }

    $stmt = $db->prepare("SELECT order_num, status, created_at FROM orders WHERE order_num = ?");
    $stmt->execute([$orderNum]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'الطلب غير موجود']);
        exit;
    }

    $labels = [
        'pending'   => ['ar' => 'بانتظار رد المطبخ',   'en' => 'Waiting for kitchen response'],
        'accepted'  => ['ar' => 'تم قبول طلبك',        'en' => 'Your order has been accepted'],
        'rejected'  => ['ar' => 'عذراً، تم رفض طلبك', 'en' => 'Sorry, your order was rejected'],
        'preparing' => ['ar' => 'طلبك قيد التحضير',    'en' => 'Your order is being prepared'],
        'ready'     => ['ar' => 'طلبك جاهز للتسليم',   'en' => 'Your order is ready for delivery'],
        'delivered' => ['ar' => 'تم تسليم الطلب',      'en' => 'Order delivered'],
    ];

    echo json_encode([
        'success'      => true,
        'order_num'    => $order['order_num'],
        'status'       => $order['status'],
        'status_label' => $labels[$order['status']] ?? ['ar' => $order['status'], 'en' => $order['status']],
        'created_at'   => $order['created_at'],
    ]);
    exit;
}

// ── POST: معاينة كود الحسم (لا يستهلك الكود) ──────────────
if ($method === 'POST' && $action === 'check_code') {
    $b = json_decode(file_get_contents('php://input'), true) ?: [];
    if (rateLimitExceeded($db, 'discount_code', 20, 600)) {
        echo json_encode(['success' => false, 'message' => 'محاولات كثيرة، حاول لاحقاً']);
        exit;
    }
    [$clean, $subtotal, $itemError] = priceItems($db, is_array($b['items'] ?? null) ? $b['items'] : []);
    if ($itemError !== null) {
        echo json_encode(['success' => false, 'field' => 'cart', 'message' => $itemError]);
        exit;
    }
    $v = validateDiscountCode($db, (string)($b['code'] ?? ''), $subtotal);
    if (!$v['ok']) {
        if (!empty($v['invalid'])) {
            recordRateLimitFailure($db, 'discount_code');
        }
        echo json_encode(['success' => false, 'message' => $v['message']]);
        exit;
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
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'الطريقة غير مدعومة']);
    exit;
}

if (rateLimitExceeded($db, 'place_order', 15, 300)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'تم إرسال طلبات كثيرة مؤقتاً، يرجى الانتظار قليلاً']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) {
    echo json_encode(['success' => false, 'message' => 'البيانات غير صالحة']);
    exit;
}

$customerName  = trim((string)($body['customer_name']  ?? ''));
$customerPhone = trim((string)($body['customer_phone'] ?? ''));
$notes         = trim((string)($body['notes']          ?? ''));
$items         = $body['items'] ?? [];

$orderType       = trim((string)($body['order_type'] ?? 'pickup'));
$tableNumber     = trim((string)($body['table_number'] ?? ''));
$deliveryAddress = trim((string)($body['delivery_address'] ?? ''));
$lat = $lng = null;

if (!in_array($orderType, ['dine_in', 'pickup', 'delivery'], true)) {
    echo json_encode(['success' => false, 'message' => 'نوع الطلب غير صالح']);
    exit;
}
if ($orderType === 'dine_in') {
    if ($tableNumber === '' || mb_strlen($tableNumber, 'UTF-8') > 10) {
        echo json_encode(['success' => false, 'message' => 'رقم الطاولة مطلوب']);
        exit;
    }
    $deliveryAddress = '';
} elseif ($orderType === 'delivery') {
    if ($deliveryAddress === '' || mb_strlen($deliveryAddress, 'UTF-8') > 300) {
        echo json_encode(['success' => false, 'message' => 'عنوان التوصيل مطلوب']);
        exit;
    }
    $latRaw = $body['latitude']  ?? null;
    $lngRaw = $body['longitude'] ?? null;
    $locErr = ['success' => false, 'field' => 'location', 'message' => 'يرجى تحديد موقع التوصيل على الخريطة'];
    if (!is_numeric($latRaw) || !is_numeric($lngRaw)) {
        echo json_encode($locErr);
        exit;
    }
    $lat = round((float)$latRaw, 6);
    $lng = round((float)$lngRaw, 6);
    if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || ($lat == 0.0 && $lng == 0.0)) {
        echo json_encode($locErr);
        exit;
    }
    $tableNumber = '';
} else {
    $tableNumber = '';
    $deliveryAddress = '';
}

if ($customerName === '') {
    echo json_encode(['success' => false, 'message' => 'اسم الزبون مطلوب']);
    exit;
}
if (mb_strlen($customerName, 'UTF-8') > 80) {
    echo json_encode(['success' => false, 'message' => 'الاسم طويل جداً']);
    exit;
}
if ($customerPhone === '' || !preg_match('/^[+\d\s().-]{6,20}$/', $customerPhone)) {
    echo json_encode(['success' => false, 'message' => 'رقم الهاتف غير صالح']);
    exit;
}
if (mb_strlen($notes, 'UTF-8') > 300) {
    echo json_encode(['success' => false, 'message' => 'الملاحظات طويلة جداً (الحد الأقصى 300 حرف)']);
    exit;
}
if (empty($items) || !is_array($items)) {
    echo json_encode(['success' => false, 'message' => 'السلة فارغة']);
    exit;
}
if (count($items) > 50) {
    echo json_encode(['success' => false, 'message' => 'عدد العناصر كبير جداً']);
    exit;
}

[$cleanItems, $serverTotal, $itemError] = priceItems($db, $items);

if ($itemError !== null) {
    echo json_encode(['success' => false, 'field' => 'cart', 'message' => $itemError]);
    exit;
}
if (empty($cleanItems)) {
    echo json_encode(['success' => false, 'message' => 'عناصر السلة غير صالحة']);
    exit;
}

$discountCode = '';
$discountPercent = 0.0;
$discountAmount = 0.0;
$discountId = null;
$codeInput = trim((string)($body['discount_code'] ?? ''));

if ($codeInput !== '') {
    if (rateLimitExceeded($db, 'discount_code', 20, 600)) {
        echo json_encode(['success' => false, 'field' => 'discount_code', 'message' => 'محاولات كثيرة، حاول لاحقاً']);
        exit;
    }
    $v = validateDiscountCode($db, $codeInput, $serverTotal);
    if (!$v['ok']) {
        if (!empty($v['invalid'])) {
            recordRateLimitFailure($db, 'discount_code');
        }
        echo json_encode(['success' => false, 'field' => 'discount_code', 'message' => $v['message']]);
        exit;
    }
    $discountId      = $v['id'];
    $discountCode    = $v['code'];
    $discountPercent = $v['percent'];
    $discountAmount  = $v['discount'];
}

$subtotal   = $serverTotal;
$finalTotal = max(0.0, $subtotal - $discountAmount);

$inImmediateTx = false;
try {
    // BEGIN IMMEDIATE serializes order_num generation and discount redemption across concurrent requests
    $db->exec('BEGIN IMMEDIATE');
    $inImmediateTx = true;

    pruneOldOrders($db);

    if ($discountId !== null) {
        $u = $db->prepare("UPDATE discount_codes SET used_count = used_count + 1
                           WHERE id = ? AND is_active = 1 AND (max_uses IS NULL OR used_count < max_uses)");
        $u->execute([$discountId]);
        if ($u->rowCount() !== 1) {
            $db->exec('ROLLBACK');
            $inImmediateTx = false;
            echo json_encode(['success' => false, 'field' => 'discount_code', 'message' => 'تم استنفاد عدد مرات استخدام هذا الكود']);
            exit;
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
    $db->exec('COMMIT');
    $inImmediateTx = false;
    recordRateLimitFailure($db, 'place_order');
} catch (Throwable $e) {
    if ($inImmediateTx) {
        try { $db->exec('ROLLBACK'); } catch (Throwable $ignored) {}
    }
    error_log('Order creation failed: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'خطأ في قاعدة البيانات']);
    exit;
}

$botToken = getSetting($db, 'telegram_bot_token');
$chatId   = getSetting($db, 'telegram_chat_id');
if ($botToken && $chatId) {
    $st = $db->prepare("SELECT * FROM orders WHERE id = ?");
    $st->execute([$orderId]);
    $orderRow = $st->fetch(PDO::FETCH_ASSOC);
    if ($orderRow) {
        sendTelegramOrder($botToken, $chatId, $orderId, $orderRow, $db);
    }
}

echo json_encode([
    'success'   => true,
    'order_num' => $orderNum,
    'total'     => $finalTotal,
    'message'   => 'تم استلام طلبك بنجاح',
]);

/**
 * Re-price cart entries strictly from active items and active offers in SQLite.
 * Supports {id, qty} and {id, qty, offer_id}. Returns [cleanItems, total, errorMessage].
 */
function priceItems(PDO $db, array $items): array {
    $clean = [];
    $total = 0.0;
    $itemStmt  = $db->prepare("SELECT id, name_ar, name_en, price FROM items WHERE id = ? AND is_active = 1");
    $offerStmt = $db->prepare("
        SELECT o.id, o.item_id, o.title_ar, o.title_en, o.offer_price,
               i.is_active AS item_active
        FROM offers o
        LEFT JOIN items i ON o.item_id = i.id
        WHERE o.id = ? AND o.is_active = 1
    ");

    foreach (array_slice($items, 0, 50) as $entry) {
        if (!is_array($entry) || empty($entry['qty'])) {
            continue;
        }
        $qty     = min(20, max(1, (int)$entry['qty']));
        $offerId = isset($entry['offer_id']) ? (int)$entry['offer_id'] : 0;
        $itemId  = isset($entry['id']) ? (int)$entry['id'] : 0;

        if ($offerId > 0) {
            $offerStmt->execute([$offerId]);
            $offer = $offerStmt->fetch(PDO::FETCH_ASSOC);
            if (!$offer || ($offer['item_id'] !== null && (int)$offer['item_active'] !== 1)) {
                return [[], 0.0, 'عذراً، انتهى أحد العروض في سلتك — يرجى تحديث السلة'];
            }
            $price = (float)$offer['offer_price'];
            $clean[] = [
                'id'       => $offer['item_id'] ? (int)$offer['item_id'] : null,
                'offer_id' => (int)$offer['id'],
                'name'     => $offer['title_ar'],
                'name_en'  => $offer['title_en'],
                'price'    => $price,
                'qty'      => $qty,
            ];
            $total += $price * $qty;
            continue;
        }

        if ($itemId <= 0) {
            continue;
        }
        $itemStmt->execute([$itemId]);
        $dbItem = $itemStmt->fetch(PDO::FETCH_ASSOC);
        if (!$dbItem) {
            continue;
        }
        $price = (float)$dbItem['price'];
        $clean[] = [
            'id'      => (int)$dbItem['id'],
            'name'    => $dbItem['name_ar'],
            'name_en' => $dbItem['name_en'],
            'price'   => $price,
            'qty'     => $qty,
        ];
        $total += $price * $qty;
    }
    return [$clean, $total, null];
}

function sendTelegramOrder(string $token, string $chatId, int $orderId, array $order, PDO $db): void {
    $text = buildOrderText($order, '🟢 <b>طلب جديد ' . escTgHtml((string)$order['order_num']) . '</b>');

    $keyboard = ['inline_keyboard' => [[
        ['text' => '✅ قبول الطلب', 'callback_data' => "accept_{$orderId}"],
        ['text' => '❌ رفض الطلب',  'callback_data' => "reject_{$orderId}"],
    ]]];

    $payload = [
        'chat_id'      => $chatId,
        'text'         => $text,
        'parse_mode'   => 'HTML',
        'reply_markup' => json_encode($keyboard),
    ];

    $resp = telegramApiRequest($token, 'sendMessage', $payload);
    if (empty($resp['ok'])) {
        error_log('Telegram sendMessage failed for order ' . $orderId . ': ' . ($resp['description'] ?? 'unknown'));
        // Fallback to plain text while preserving URLs (e.g. Google Maps link)
        $fallbackPayload = [
            'chat_id'      => $chatId,
            'text'         => telegramPlainTextFallback($text),
            'reply_markup' => json_encode($keyboard),
        ];
        $resp = telegramApiRequest($token, 'sendMessage', $fallbackPayload);
    }

    if (!empty($resp['ok']) && !empty($resp['result']['message_id'])) {
        $db->prepare("UPDATE orders SET telegram_message_id = ? WHERE id = ?")
           ->execute([(int)$resp['result']['message_id'], $orderId]);
    }
}
