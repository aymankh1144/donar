<?php
/**
 * Discount code validation and calculation helpers.
 */

function calcDiscountAmount(float $subtotal, float $percent): float {
    return (float)round($subtotal * $percent / 100);
}

/**
 * Validate a discount code against DB rules.
 * Returns ['ok' => true, 'id', 'code', 'percent', 'discount'] or ['ok' => false, 'message', ...].
 */
function validateDiscountCode(PDO $db, string $code, float $subtotal): array {
    $code = trim($code);
    $invalid = ['ok' => false, 'invalid' => true, 'message' => 'كود الحسم غير صحيح'];
    if (!preg_match('/^[A-Za-z0-9_-]{3,30}$/', $code)) {
        return $invalid;
    }

    $st = $db->prepare("SELECT * FROM discount_codes WHERE code = ?");
    $st->execute([$code]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row || !(int)$row['is_active']) {
        return $invalid;
    }

    if (!empty($row['expires_at'])) {
        $today = (new DateTime('now', new DateTimeZone('Asia/Damascus')))->format('Y-m-d');
        if ($today > $row['expires_at']) {
            return ['ok' => false, 'message' => 'انتهت صلاحية كود الحسم'];
        }
    }
    if ($row['max_uses'] !== null && (int)$row['used_count'] >= (int)$row['max_uses']) {
        return ['ok' => false, 'message' => 'تم استنفاد عدد مرات استخدام هذا الكود'];
    }
    if ((float)$row['min_order'] > 0 && $subtotal < (float)$row['min_order']) {
        return [
            'ok'      => false,
            'message' => 'الحد الأدنى للطلب لاستخدام هذا الكود هو ' . number_format((float)$row['min_order'], 0) . ' ل.س',
        ];
    }

    $percent = (float)$row['percent'];
    return [
        'ok'       => true,
        'id'       => (int)$row['id'],
        'code'     => $row['code'],
        'percent'  => $percent,
        'discount' => calcDiscountAmount($subtotal, $percent),
    ];
}
