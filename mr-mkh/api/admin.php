<?php
require_once __DIR__ . '/../database.php';
sessionBootstrap();
header('Content-Type: application/json; charset=utf-8');

$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$action = ($method === 'POST')
    ? ($_POST['action'] ?? '')
    : ($_GET['action'] ?? '');

$publicActions = ['auth_state', 'setup_admin', 'login'];
$readActions   = [
    'auth_state', 'check_auth', 'get_categories', 'get_items', 'get_item',
    'get_offers', 'get_orders', 'get_codes', 'get_social_links', 'check_webhook',
];

if (!in_array($action, $publicActions, true) && empty($_SESSION['admin_logged_in'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!in_array($action, $readActions, true)) {
    if ($method !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        exit;
    }
    if ($action !== 'login' && $action !== 'setup_admin') {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? null);
        if (!verifyCsrf(is_string($token) ? $token : null)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'انتهت صلاحية الجلسة (CSRF)، يرجى تحديث الصفحة']);
            exit;
        }
    }
}

$fail = function (string $m, int $code = 200): void {
    if ($code !== 200) {
        http_response_code($code);
    }
    echo json_encode(['success' => false, 'message' => $m]);
    exit;
};

switch ($action) {
    case 'auth_state':
        echo json_encode([
            'success'     => true,
            'logged_in'   => !empty($_SESSION['admin_logged_in']),
            'needs_setup' => !hasAdminCredentials($db),
            'username'    => $_SESSION['admin_username'] ?? '',
            'csrf_token'  => csrfToken(),
        ]);
        break;

    case 'setup_admin':
        if (hasAdminCredentials($db)) {
            $fail('تم إعداد حساب المدير مسبقاً', 403);
        }
        $u = trim((string)($_POST['username'] ?? ''));
        $p = (string)($_POST['password'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $u)) {
            $fail('اسم المستخدم: 3 إلى 40 حرفاً إنجليزياً أو رقماً');
        }
        if (strlen($p) < 8) {
            $fail('كلمة المرور يجب أن تكون 8 أحرف على الأقل');
        }
        $st = $db->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)");
        $st->execute(['admin_username', $u]);
        $st->execute(['admin_password', password_hash($p, PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username']  = $u;
        csrfToken();
        echo json_encode(['success' => true]);
        break;

    case 'login':
        if (!hasAdminCredentials($db)) {
            $fail('يرجى إنشاء حساب المدير أولاً');
        }
        if (rateLimitExceeded($db, 'admin_login', 10, 600)) {
            $fail('محاولات دخول كثيرة، يرجى الانتظار 10 دقائق', 429);
        }
        $u  = trim((string)($_POST['username'] ?? ''));
        $p  = (string)($_POST['password'] ?? '');
        $su = getSetting($db, 'admin_username');
        $sh = getSetting($db, 'admin_password');
        if ($u === $su && $sh !== '' && password_verify($p, $sh)) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username']  = $u;
            csrfToken();
            echo json_encode(['success' => true]);
        } else {
            recordRateLimitFailure($db, 'admin_login');
            $fail('بيانات الدخول غير صحيحة');
        }
        break;

    case 'logout':
        $_SESSION = [];
        session_destroy();
        echo json_encode(['success' => true]);
        break;

    case 'check_auth':
        echo json_encode([
            'success'    => true,
            'username'   => $_SESSION['admin_username'] ?? '',
            'csrf_token' => csrfToken(),
        ]);
        break;

    // ── CATEGORIES
    case 'get_categories':
        $rows = $db->query("SELECT * FROM categories ORDER BY sort_order,id")->fetchAll();
        $cntStmt = $db->prepare("SELECT COUNT(*) FROM items WHERE category_id=?");
        foreach ($rows as &$r) {
            $cntStmt->execute([$r['id']]);
            $r['item_count'] = (int)$cntStmt->fetchColumn();
        }
        echo json_encode(['success' => true, 'data' => $rows]);
        break;

    case 'add_category':
        $nameAr = trim((string)($_POST['name_ar'] ?? ''));
        $nameEn = trim((string)($_POST['name_en'] ?? ''));
        if ($nameAr === '' || $nameEn === '') $fail('الاسم العربي والإنجليزي مطلوبان');
        $s = $db->prepare("INSERT INTO categories (name_ar,name_en,description_ar,description_en,icon,sort_order) VALUES (?,?,?,?,?,?)");
        $max = (int)$db->query("SELECT COALESCE(MAX(sort_order),0)+1 FROM categories")->fetchColumn();
        $s->execute([$nameAr, $nameEn, trim((string)($_POST['description_ar'] ?? '')), trim((string)($_POST['description_en'] ?? '')), trim((string)($_POST['icon'] ?? '🍽️')) ?: '🍽️', $max]);
        echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
        break;

    case 'update_category':
        $nameAr = trim((string)($_POST['name_ar'] ?? ''));
        $nameEn = trim((string)($_POST['name_en'] ?? ''));
        if ($nameAr === '' || $nameEn === '') $fail('الاسم العربي والإنجليزي مطلوبان');
        $s = $db->prepare("UPDATE categories SET name_ar=?,name_en=?,description_ar=?,description_en=?,icon=?,is_active=? WHERE id=?");
        $s->execute([$nameAr, $nameEn, trim((string)($_POST['description_ar'] ?? '')), trim((string)($_POST['description_en'] ?? '')), trim((string)($_POST['icon'] ?? '🍽️')) ?: '🍽️', (int)($_POST['is_active'] ?? 1) ? 1 : 0, (int)($_POST['id'] ?? 0)]);
        echo json_encode(['success' => true]);
        break;

    case 'delete_category':
        $id = (int)($_POST['id'] ?? 0);
        $items = $db->prepare("SELECT image FROM items WHERE category_id=?");
        $items->execute([$id]);
        foreach ($items->fetchAll() as $it) {
            if ($it['image']) @unlink(UPLOADS_PATH . $it['image']);
        }
        $db->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
        echo json_encode(['success' => true]);
        break;

    // ── ITEMS
    case 'get_items':
        $cid = (int)($_GET['category_id'] ?? 0);
        if ($cid) {
            $s = $db->prepare("SELECT i.*,c.name_ar as cat_name_ar FROM items i JOIN categories c ON i.category_id=c.id WHERE i.category_id=? ORDER BY i.sort_order,i.id");
            $s->execute([$cid]);
        } else {
            $s = $db->query("SELECT i.*,c.name_ar as cat_name_ar FROM items i JOIN categories c ON i.category_id=c.id ORDER BY i.category_id,i.sort_order,i.id");
        }
        $items = $s->fetchAll();
        foreach ($items as &$it) {
            $it['image_url'] = $it['image'] ? 'assets/uploads/' . $it['image'] : '';
        }
        echo json_encode(['success' => true, 'data' => $items]);
        break;

    case 'get_item':
        $id = (int)($_GET['id'] ?? 0);
        $s = $db->prepare("SELECT * FROM items WHERE id=?");
        $s->execute([$id]);
        $item = $s->fetch();
        if ($item) {
            $item['image_url'] = $item['image'] ? 'assets/uploads/' . $item['image'] : '';
        }
        echo json_encode(['success' => true, 'data' => $item]);
        break;

    case 'add_item':
    case 'update_item':
        $isUpdate = $action === 'update_item';
        $catId    = (int)($_POST['category_id'] ?? 0);
        $price    = (float)($_POST['price'] ?? 0);
        $nameAr   = trim((string)($_POST['name_ar'] ?? ''));
        $nameEn   = trim((string)($_POST['name_en'] ?? ''));
        if ($nameAr === '' || $nameEn === '' || $catId <= 0 || $price < 0) {
            $fail('يرجى إدخال جميع الحقول المطلوبة بشكل صحيح');
        }
        $catChk = $db->prepare("SELECT id FROM categories WHERE id=?");
        $catChk->execute([$catId]);
        if (!$catChk->fetchColumn()) {
            $fail('الفئة المختارة غير موجودة');
        }

        $imageFile = '';
        if (!empty($_FILES['image']['name'])) {
            $res = uploadImage($_FILES['image'], 'item');
            if (!$res['success']) { echo json_encode($res); exit; }
            $imageFile = $res['filename'];
            if ($isUpdate) {
                $old = $db->prepare("SELECT image FROM items WHERE id=?");
                $old->execute([(int)($_POST['id'] ?? 0)]);
                $oldImg = $old->fetchColumn();
                if ($oldImg && $imageFile) @unlink(UPLOADS_PATH . $oldImg);
            }
        }
        $fields = [
            $nameAr, $nameEn,
            trim((string)($_POST['description_ar'] ?? '')), trim((string)($_POST['description_en'] ?? '')),
            trim((string)($_POST['ingredients_ar'] ?? '')), trim((string)($_POST['ingredients_en'] ?? '')),
            trim((string)($_POST['features_ar'] ?? '')), trim((string)($_POST['features_en'] ?? '')),
            $price, (int)($_POST['is_active'] ?? 1) ? 1 : 0, $catId,
        ];
        if ($isUpdate) {
            $id = (int)($_POST['id'] ?? 0);
            if ($imageFile) {
                $s = $db->prepare("UPDATE items SET name_ar=?,name_en=?,description_ar=?,description_en=?,ingredients_ar=?,ingredients_en=?,features_ar=?,features_en=?,price=?,is_active=?,category_id=?,image=? WHERE id=?");
                $s->execute(array_merge($fields, [$imageFile, $id]));
            } else {
                $s = $db->prepare("UPDATE items SET name_ar=?,name_en=?,description_ar=?,description_en=?,ingredients_ar=?,ingredients_en=?,features_ar=?,features_en=?,price=?,is_active=?,category_id=? WHERE id=?");
                $s->execute(array_merge($fields, [$id]));
            }
            echo json_encode(['success' => true, 'id' => $id]);
        } else {
            $maxSt = $db->prepare("SELECT COALESCE(MAX(sort_order),0)+1 FROM items WHERE category_id=?");
            $maxSt->execute([$catId]);
            $max = (int)$maxSt->fetchColumn();
            $s = $db->prepare("INSERT INTO items (name_ar,name_en,description_ar,description_en,ingredients_ar,ingredients_en,features_ar,features_en,price,is_active,category_id,image,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $s->execute(array_merge($fields, [$imageFile, $max]));
            echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
        }
        break;

    case 'delete_item':
        $id = (int)($_POST['id'] ?? 0);
        $img = $db->prepare("SELECT image FROM items WHERE id=?");
        $img->execute([$id]);
        $imgFile = $img->fetchColumn();
        if ($imgFile) @unlink(UPLOADS_PATH . $imgFile);
        $db->prepare("DELETE FROM items WHERE id=?")->execute([$id]);
        echo json_encode(['success' => true]);
        break;

    // ── OFFERS
    case 'get_offers':
        $rows = $db->query("SELECT o.*,i.name_ar as item_name FROM offers o LEFT JOIN items i ON o.item_id=i.id ORDER BY o.sort_order,o.id")->fetchAll();
        foreach ($rows as &$r) {
            $r['image_url'] = $r['image'] ? 'assets/uploads/' . $r['image'] : '';
            $orig = (float)$r['original_price'];
            $off  = (float)$r['offer_price'];
            $r['discount'] = $orig > 0 ? max(0, (int)round((1 - $off / $orig) * 100)) : 0;
        }
        echo json_encode(['success' => true, 'data' => $rows]);
        break;

    case 'add_offer':
    case 'update_offer':
        $isUpdate  = $action === 'update_offer';
        $titleAr   = trim((string)($_POST['title_ar'] ?? ''));
        $titleEn   = trim((string)($_POST['title_en'] ?? ''));
        $origPrice = (float)($_POST['original_price'] ?? 0);
        $offPrice  = (float)($_POST['offer_price'] ?? 0);
        $rawItemId = (int)($_POST['item_id'] ?? 0);
        $itemId    = $rawItemId > 0 ? $rawItemId : null;

        if ($titleAr === '' || $titleEn === '') $fail('عنوان العرض مطلوب');
        if ($origPrice <= 0) $fail('السعر الأصلي يجب أن يكون أكبر من صفر');
        if ($offPrice < 0 || $offPrice > $origPrice) $fail('سعر العرض يجب أن يكون بين 0 والسعر الأصلي');

        if ($itemId !== null) {
            $chk = $db->prepare("SELECT id FROM items WHERE id=?");
            $chk->execute([$itemId]);
            if (!$chk->fetchColumn()) $fail('الوجبة المرتبطة غير موجودة');
        }

        $imageFile = '';
        if (!empty($_FILES['image']['name'])) {
            $res = uploadImage($_FILES['image'], 'offer');
            if (!$res['success']) { echo json_encode($res); exit; }
            $imageFile = $res['filename'];
            if ($isUpdate) {
                $old = $db->prepare("SELECT image FROM offers WHERE id=?");
                $old->execute([(int)($_POST['id'] ?? 0)]);
                $oldImg = $old->fetchColumn();
                if ($oldImg && $imageFile) @unlink(UPLOADS_PATH . $oldImg);
            }
        }
        $fields = [$titleAr, $titleEn, $origPrice, $offPrice, $itemId, (int)($_POST['is_active'] ?? 1) ? 1 : 0];
        if ($isUpdate) {
            $id = (int)($_POST['id'] ?? 0);
            if ($imageFile) {
                $s = $db->prepare("UPDATE offers SET title_ar=?,title_en=?,original_price=?,offer_price=?,item_id=?,is_active=?,image=? WHERE id=?");
                $s->execute(array_merge($fields, [$imageFile, $id]));
            } else {
                $s = $db->prepare("UPDATE offers SET title_ar=?,title_en=?,original_price=?,offer_price=?,item_id=?,is_active=? WHERE id=?");
                $s->execute(array_merge($fields, [$id]));
            }
        } else {
            $max = (int)$db->query("SELECT COALESCE(MAX(sort_order),0)+1 FROM offers")->fetchColumn();
            $s = $db->prepare("INSERT INTO offers (title_ar,title_en,original_price,offer_price,item_id,is_active,image,sort_order) VALUES (?,?,?,?,?,?,?,?)");
            $s->execute(array_merge($fields, [$imageFile, $max]));
        }
        echo json_encode(['success' => true]);
        break;

    case 'delete_offer':
        $id = (int)($_POST['id'] ?? 0);
        $img = $db->prepare("SELECT image FROM offers WHERE id=?");
        $img->execute([$id]);
        $imgFile = $img->fetchColumn();
        if ($imgFile) @unlink(UPLOADS_PATH . $imgFile);
        $db->prepare("DELETE FROM offers WHERE id=?")->execute([$id]);
        echo json_encode(['success' => true]);
        break;

    // ── SETTINGS
    case 'update_settings':
        $allowed = [
            'restaurant_name_ar', 'restaurant_name_en', 'slogan_ar', 'slogan_en',
            'contact_phone', 'contact_whatsapp', 'contact_facebook', 'contact_instagram',
            'contact_show', 'telegram_bot_token', 'telegram_chat_id',
        ];
        $s = $db->prepare("INSERT OR REPLACE INTO settings (key,value) VALUES (?,?)");
        foreach ($allowed as $k) {
            if (isset($_POST[$k])) {
                $s->execute([$k, trim((string)$_POST[$k])]);
            }
        }
        if (!empty($_POST['new_password'])) {
            $cur = (string)($_POST['current_password'] ?? '');
            $new = (string)$_POST['new_password'];
            if (strlen($new) < 8) {
                $fail('كلمة المرور الجديدة يجب أن تكون 8 أحرف على الأقل');
            }
            $sh = getSetting($db, 'admin_password');
            if ($cur !== '' && $sh !== '' && password_verify($cur, $sh)) {
                $db->prepare("INSERT OR REPLACE INTO settings (key,value) VALUES ('admin_password',?)")
                   ->execute([password_hash($new, PASSWORD_DEFAULT)]);
            } else {
                $fail('كلمة المرور الحالية غير صحيحة');
            }
        }
        echo json_encode(['success' => true]);
        break;

    // ── ORDERS
    case 'get_orders':
        pruneOldOrders($db);
        $status = trim((string)($_GET['status'] ?? 'all'));
        if ($status === 'all') {
            $rows = $db->query("SELECT * FROM orders ORDER BY created_at DESC, id DESC LIMIT 200")->fetchAll();
        } else {
            $s = $db->prepare("SELECT * FROM orders WHERE status=? ORDER BY created_at DESC, id DESC LIMIT 200");
            $s->execute([$status]);
            $rows = $s->fetchAll();
        }
        echo json_encode(['success' => true, 'data' => $rows]);
        break;

    // ── DISCOUNT CODES
    case 'get_codes':
        echo json_encode(['success' => true, 'data' => $db->query("SELECT * FROM discount_codes ORDER BY id DESC")->fetchAll()]);
        break;

    case 'add_code':
    case 'update_code':
        $code = strtoupper(trim((string)($_POST['code'] ?? '')));
        if (!preg_match('/^[A-Z0-9_-]{3,30}$/', $code)) {
            $fail('الكود: من 3 إلى 30 حرفاً إنجليزياً أو رقماً (يُسمح بـ - و _)');
        }
        $percent = (float)($_POST['percent'] ?? 0);
        if ($percent <= 0 || $percent > 100) {
            $fail('نسبة الحسم يجب أن تكون بين 1 و 100');
        }
        $expires = trim((string)($_POST['expires_at'] ?? ''));
        if ($expires === '') {
            $expires = null;
        } else {
            $d = DateTime::createFromFormat('Y-m-d', $expires);
            if (!$d || $d->format('Y-m-d') !== $expires) {
                $fail('تاريخ الانتهاء غير صالح');
            }
        }
        $maxRaw  = trim((string)($_POST['max_uses'] ?? ''));
        $maxUses = $maxRaw === '' ? null : (int)$maxRaw;
        if ($maxUses !== null && $maxUses < 1) {
            $fail('الحد الأقصى للاستخدام يجب أن يكون 1 أو أكثر');
        }
        $minOrder = max(0.0, (float)($_POST['min_order'] ?? 0));
        $active   = (int)($_POST['is_active'] ?? 1) ? 1 : 0;
        try {
            if ($action === 'add_code') {
                $db->prepare("INSERT INTO discount_codes (code,percent,expires_at,max_uses,min_order,is_active) VALUES (?,?,?,?,?,?)")
                   ->execute([$code, $percent, $expires, $maxUses, $minOrder, $active]);
                echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
            } else {
                $db->prepare("UPDATE discount_codes SET code=?,percent=?,expires_at=?,max_uses=?,min_order=?,is_active=? WHERE id=?")
                   ->execute([$code, $percent, $expires, $maxUses, $minOrder, $active, (int)($_POST['id'] ?? 0)]);
                echo json_encode(['success' => true]);
            }
        } catch (PDOException $e) {
            $fail(str_contains($e->getMessage(), 'UNIQUE') ? 'هذا الكود موجود مسبقاً' : 'خطأ في قاعدة البيانات');
        }
        break;

    case 'delete_code':
        $db->prepare("DELETE FROM discount_codes WHERE id=?")->execute([(int)($_POST['id'] ?? 0)]);
        echo json_encode(['success' => true]);
        break;

    // ── TELEGRAM TEST & WEBHOOK
    case 'test_telegram':
        $token  = getSetting($db, 'telegram_bot_token');
        $chatId = getSetting($db, 'telegram_chat_id');
        if (!$token || !$chatId) $fail('يرجى إدخال التوكن والـ Chat ID أولاً');
        $r = telegramApiRequest($token, 'sendMessage', [
            'chat_id' => $chatId,
            'text'    => '✅ البوت يعمل بشكل صحيح — Mr. Donar',
        ]);
        echo json_encode(['success' => !empty($r['ok']), 'message' => $r['description'] ?? '']);
        break;

    case 'check_webhook':
        $token = getSetting($db, 'telegram_bot_token');
        if (!$token) $fail('لم يتم إدخال التوكن');
        $r = telegramApiRequest($token, 'getWebhookInfo');
        echo json_encode(['success' => !empty($r['ok']), 'webhook_info' => $r['result'] ?? null, 'message' => $r['description'] ?? '']);
        break;

    case 'register_webhook':
        $token = getSetting($db, 'telegram_bot_token');
        if (!$token) $fail('يرجى إدخال التوكن أولاً');
        $webhookUrl = trim((string)($_POST['webhook_url'] ?? ''));
        if (!$webhookUrl || !filter_var($webhookUrl, FILTER_VALIDATE_URL) || !str_starts_with(strtolower($webhookUrl), 'https://')) {
            $fail('يرجى إدخال رابط HTTPS صالح للـ Webhook');
        }
        $webhookUrl = rtrim($webhookUrl, '/') . '/api/telegram.php';
        $secret = getSetting($db, 'telegram_webhook_secret');
        if ($secret === '') {
            $secret = bin2hex(random_bytes(16));
            $db->prepare("INSERT OR REPLACE INTO settings (key,value) VALUES ('telegram_webhook_secret',?)")->execute([$secret]);
        }
        $r = telegramApiRequest($token, 'setWebhook', [
            'url'          => $webhookUrl,
            'secret_token' => $secret,
        ]);
        echo json_encode(['success' => !empty($r['ok']), 'url' => $webhookUrl, 'message' => $r['description'] ?? '']);
        break;

    // ── SOCIAL LINKS
    case 'get_social_links':
        $rows = $db->query("SELECT * FROM social_links ORDER BY sort_order,id")->fetchAll();
        foreach ($rows as &$r) {
            $r['icon_url'] = ($r['icon_type'] === 'upload' && $r['icon_value']) ? 'assets/icons/' . $r['icon_value'] : '';
        }
        echo json_encode(['success' => true, 'data' => $rows]);
        break;

    case 'add_social_link':
    case 'update_social_link':
        $isUpdate  = $action === 'update_social_link';
        $label     = trim((string)($_POST['label'] ?? ''));
        $url       = safeUrl((string)($_POST['url'] ?? ''));
        $color     = safeColor((string)($_POST['color'] ?? '#ffffff'));
        $iconType  = trim((string)($_POST['icon_type'] ?? 'svg'));
        $iconValue = trim((string)($_POST['icon_value'] ?? ''));
        $sortOrder = max(0, (int)($_POST['sort_order'] ?? 0));

        if ($label === '' || $url === '') $fail('التسمية والرابط الصالح مطلوبان');
        if (!in_array($iconType, ['svg', 'upload'], true)) $fail('نوع الأيقونة غير صالح');

        if (!empty($_FILES['icon_file']['name'])) {
            $res = uploadIcon($_FILES['icon_file']);
            if (!$res['success']) { echo json_encode($res); exit; }
            if ($isUpdate) {
                $old = $db->prepare("SELECT icon_type, icon_value FROM social_links WHERE id=?");
                $old->execute([(int)($_POST['id'] ?? 0)]);
                $oldRow = $old->fetch();
                if ($oldRow && $oldRow['icon_type'] === 'upload' && $oldRow['icon_value']) {
                    @unlink(ICONS_PATH . $oldRow['icon_value']);
                }
            }
            $iconValue = $res['filename'];
            $iconType  = 'upload';
        } elseif ($iconType === 'svg') {
            $iconValue = sanitizeSvg($iconValue);
            if ($iconValue === '') $fail('كود SVG غير صالح أو يحتوي عناصر غير مسموحة');
        } elseif ($isUpdate && $iconType === 'upload') {
            $old = $db->prepare("SELECT icon_value FROM social_links WHERE id=?");
            $old->execute([(int)($_POST['id'] ?? 0)]);
            $iconValue = (string)($old->fetchColumn() ?: '');
        }

        $active = (int)($_POST['is_active'] ?? 1) ? 1 : 0;
        if ($isUpdate) {
            $id = (int)($_POST['id'] ?? 0);
            $s = $db->prepare("UPDATE social_links SET label=?,url=?,icon_type=?,icon_value=?,color=?,sort_order=?,is_active=? WHERE id=?");
            $s->execute([$label, $url, $iconType, $iconValue, $color, $sortOrder, $active, $id]);
        } else {
            if (!isset($_POST['sort_order']) || $_POST['sort_order'] === '') {
                $sortOrder = (int)$db->query("SELECT COALESCE(MAX(sort_order),0)+1 FROM social_links")->fetchColumn();
            }
            $s = $db->prepare("INSERT INTO social_links (label,url,icon_type,icon_value,color,is_active,sort_order) VALUES (?,?,?,?,?,?,?)");
            $s->execute([$label, $url, $iconType, $iconValue, $color, $active, $sortOrder]);
        }
        echo json_encode(['success' => true]);
        break;

    case 'delete_social_link':
        $id  = (int)($_POST['id'] ?? 0);
        $row = $db->prepare("SELECT icon_type,icon_value FROM social_links WHERE id=?");
        $row->execute([$id]);
        $r = $row->fetch();
        if ($r && $r['icon_type'] === 'upload' && $r['icon_value']) @unlink(ICONS_PATH . $r['icon_value']);
        $db->prepare("DELETE FROM social_links WHERE id=?")->execute([$id]);
        echo json_encode(['success' => true]);
        break;

    case 'reorder_social_links':
        $ids = json_decode((string)($_POST['ids'] ?? '[]'), true);
        if (!is_array($ids)) $fail('بيانات الترتيب غير صالحة');
        $s = $db->prepare("UPDATE social_links SET sort_order=? WHERE id=?");
        foreach ($ids as $i => $id) $s->execute([(int)$i, (int)$id]);
        echo json_encode(['success' => true]);
        break;

    default:
        $fail('Unknown action', 400);
}
