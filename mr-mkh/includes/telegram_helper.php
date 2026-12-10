<?php
/**
 * Telegram Bot API and order message formatting helpers.
 */

function escTgHtml(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function mapsUrl($lat, $lng): string {
    return sprintf('https://maps.google.com/?q=%.6f,%.6f', (float)$lat, (float)$lng);
}

/**
 * Build an HTML-formatted Telegram message for an order.
 * $o: row from orders table.
 */
function buildOrderText(array $o, string $titleHtml, string $statusLine = ''): string {
    $items = json_decode($o['items'] ?? '[]', true) ?: [];
    $itemsText = implode("\n", array_map(
        fn($i) => '  • ' . escTgHtml((string)($i['name'] ?? ''))
            . ' × ' . (int)($i['qty'] ?? 1)
            . ' — ' . number_format((float)($i['price'] ?? 0) * (int)($i['qty'] ?? 1), 0) . ' ل.س',
        $items
    ));

    $phoneLine = !empty($o['customer_phone']) ? "\n📞 <b>الهاتف:</b> " . escTgHtml((string)$o['customer_phone']) : '';
    $notesLine = !empty($o['notes'])          ? "\n📝 <b>ملاحظات:</b> " . escTgHtml((string)$o['notes'])          : '';

    $typeLabels = [
        'dine_in'  => '🍽️ في المطعم — طاولة رقم ' . escTgHtml((string)($o['table_number'] ?? '')),
        'pickup'   => '🏃 استلام مباشر من المطعم',
        'delivery' => '🛵 توصيل — ' . escTgHtml((string)($o['delivery_address'] ?? '')),
    ];
    $orderType = (string)($o['order_type'] ?? 'pickup');
    $typeLine  = "\n📍 <b>نوع الطلب:</b> " . ($typeLabels[$orderType] ?? escTgHtml($orderType));

    $locationLine = '';
    if ($orderType === 'delivery' && $o['latitude'] !== null && $o['longitude'] !== null) {
        $url = escTgHtml(mapsUrl($o['latitude'], $o['longitude']));
        $locationLine = "\n🗺️ <b>الموقع:</b> <a href=\"{$url}\">فتح على الخريطة</a>";
    }

    $codeLine  = '';
    $totalText = '💰 <b>الإجمالي:</b> ' . number_format((float)($o['total'] ?? 0), 0) . ' ل.س';
    if (!empty($o['discount_code'])) {
        $pct       = rtrim(rtrim(number_format((float)$o['discount_percent'], 2, '.', ''), '0'), '.');
        $codeLine  = "\n🏷️ <b>كود الحسم:</b> " . escTgHtml((string)$o['discount_code']) . " (خصم {$pct}%)";
        $totalText = '💰 <b>الإجمالي بعد الحسم:</b> ' . number_format((float)$o['total'], 0) . ' ل.س'
                   . ' (قبل الحسم: ' . number_format((float)$o['subtotal'], 0) . ')';
    }

    $text = $titleHtml . "\n"
          . "─────────────────\n"
          . $itemsText . "\n"
          . "─────────────────\n"
          . '👤 <b>الاسم:</b> ' . escTgHtml((string)($o['customer_name'] ?? ''))
          . $phoneLine
          . $typeLine
          . $locationLine
          . $notesLine
          . $codeLine . "\n"
          . $totalText;

    if ($statusLine !== '') {
        $text .= "\n─────────────────\n" . 'الحالة: ' . escTgHtml($statusLine);
    }
    return $text;
}

/**
 * Convert HTML Telegram text to plain text while preserving anchor URLs (e.g. map coordinates).
 */
function telegramPlainTextFallback(string $htmlText): string {
    $withLinks = preg_replace('/<a\s+href="([^"]+)"[^>]*>([^<]+)<\/a>/i', '$2: $1', $htmlText) ?? $htmlText;
    return html_entity_decode(strip_tags($withLinks), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Call Telegram Bot API and return decoded JSON array.
 */
function telegramApiRequest(string $token, string $method, array $payload = [], int $timeout = 8): array {
    if ($token === '' || !function_exists('curl_init')) {
        return ['ok' => false, 'description' => 'Telegram client unavailable'];
    }
    $ch = curl_init("https://api.telegram.org/bot{$token}/{$method}");
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $timeout,
    ];
    if (!empty($payload)) {
        $opts[CURLOPT_POST]       = true;
        $opts[CURLOPT_POSTFIELDS] = $payload;
    }
    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($raw === false) {
        return ['ok' => false, 'description' => $err ?: 'cURL error'];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : ['ok' => false, 'description' => 'Invalid JSON from Telegram'];
}
