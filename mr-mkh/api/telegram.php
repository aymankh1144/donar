<?php
/**
 * Webhook تيليغرام — api/telegram.php
 * يستقبل ضغطات الأزرار من تيليغرام ويحدّث حالة الطلب
 */

require_once __DIR__ . '/../database.php';
header('Content-Type: application/json; charset=utf-8');

$db            = getDB();
$botToken      = getSetting($db, 'telegram_bot_token');
$chatId        = getSetting($db, 'telegram_chat_id');
$webhookSecret = getSetting($db, 'telegram_webhook_secret');

// Fail closed: webhook secret must be configured and match
$incoming = $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '';
if ($webhookSecret === '' || !hash_equals($webhookSecret, $incoming)) {
    http_response_code(403);
    echo json_encode(['ok' => false]);
    exit;
}

$update = json_decode(file_get_contents('php://input'), true);
if (!is_array($update) || empty($update['callback_query'])) {
    echo json_encode(['ok' => true]);
    exit;
}

$cb        = $update['callback_query'];
$cbId      = (string)($cb['id'] ?? '');
$msgId     = isset($cb['message']['message_id']) ? (int)$cb['message']['message_id'] : 0;
$msgChatId = (string)($cb['message']['chat']['id'] ?? '');
$data      = (string)($cb['data'] ?? '');

if ($chatId !== '' && $msgChatId !== '' && $msgChatId !== (string)$chatId) {
    answerCallback($botToken, $cbId, 'غير مصرح');
    http_response_code(403);
    echo json_encode(['ok' => false]);
    exit;
}

if (!preg_match('/^(accept|reject|preparing|ready|delivered)_(\d+)$/', $data, $m)) {
    answerCallback($botToken, $cbId, '');
    echo json_encode(['ok' => true]);
    exit;
}

$action  = $m[1];
$orderId = (int)$m[2];

$stmt = $db->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    answerCallback($botToken, $cbId, 'الطلب غير موجود');
    echo json_encode(['ok' => true]);
    exit;
}

$statusMap = [
    'accept'    => 'accepted',
    'reject'    => 'rejected',
    'preparing' => 'preparing',
    'ready'     => 'ready',
    'delivered' => 'delivered',
];
$allowedFrom = [
    'accept'    => ['pending'],
    'reject'    => ['pending'],
    'preparing' => ['accepted'],
    'ready'     => ['accepted', 'preparing'],
    'delivered' => ['accepted', 'preparing', 'ready'],
];

$currentStatus = (string)$order['status'];
if (!in_array($currentStatus, $allowedFrom[$action], true)) {
    answerCallback($botToken, $cbId, 'تم تحديث حالة الطلب مسبقاً');
    echo json_encode(['ok' => true]);
    exit;
}

$newStatus = $statusMap[$action];

$db->prepare("UPDATE orders SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?")
   ->execute([$newStatus, $orderId]);

$keyboard = buildKeyboard($newStatus, $orderId);

$statusLabels = [
    'accepted'  => '✅ مقبول — لم يبدأ التحضير بعد',
    'rejected'  => '❌ مرفوض',
    'preparing' => '🟠 قيد التحضير',
    'ready'     => '🟢 جاهز للتسليم',
    'delivered' => '✔️ تم التسليم',
];

if ($msgId > 0 && $botToken && $chatId) {
    $newText = buildOrderText(
        $order,
        '🟢 <b>طلب ' . escTgHtml((string)$order['order_num']) . '</b>',
        $statusLabels[$newStatus] ?? $newStatus
    );
    editMessage($botToken, $chatId, $msgId, $newText, $keyboard);
}

$cbLabels = [
    'accept'    => '✅ تم القبول',
    'reject'    => '❌ تم الرفض',
    'preparing' => '🟠 بدأ التحضير',
    'ready'     => '🟢 جاهز',
    'delivered' => '✔️ تم التسليم',
];
answerCallback($botToken, $cbId, $cbLabels[$action] ?? '');

echo json_encode(['ok' => true]);

function buildKeyboard(string $status, int $orderId): array {
    if ($status === 'accepted') {
        return ['inline_keyboard' => [[
            ['text' => '🟠 قيد التحضير',  'callback_data' => "preparing_{$orderId}"],
            ['text' => '🟢 جاهز للتسليم', 'callback_data' => "ready_{$orderId}"],
            ['text' => '✔️ تم التسليم',   'callback_data' => "delivered_{$orderId}"],
        ]]];
    }
    if ($status === 'preparing') {
        return ['inline_keyboard' => [[
            ['text' => '🟢 جاهز للتسليم', 'callback_data' => "ready_{$orderId}"],
            ['text' => '✔️ تم التسليم',   'callback_data' => "delivered_{$orderId}"],
        ]]];
    }
    if ($status === 'ready') {
        return ['inline_keyboard' => [[
            ['text' => '✔️ تم التسليم', 'callback_data' => "delivered_{$orderId}"],
        ]]];
    }
    return ['inline_keyboard' => []];
}

function editMessage(string $token, string $chatId, int $msgId, string $text, array $keyboard): void {
    $resp = telegramApiRequest($token, 'editMessageText', [
        'chat_id'      => $chatId,
        'message_id'   => $msgId,
        'text'         => $text,
        'parse_mode'   => 'HTML',
        'reply_markup' => json_encode($keyboard),
    ]);
    if (empty($resp['ok'])) {
        telegramApiRequest($token, 'editMessageText', [
            'chat_id'      => $chatId,
            'message_id'   => $msgId,
            'text'         => html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'reply_markup' => json_encode($keyboard),
        ]);
    }
}

function answerCallback(string $token, string $cbId, string $text): void {
    if ($cbId === '' || $token === '') return;
    telegramApiRequest($token, 'answerCallbackQuery', [
        'callback_query_id' => $cbId,
        'text'              => $text,
    ], 5);
}
