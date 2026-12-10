<?php
require_once __DIR__ . '/../database.php';
sessionBootstrap();
if (empty($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}
$db = getDB();
$settings = [];
foreach ($db->query("SELECT key, value FROM settings")->fetchAll() as $row) {
    $settings[$row['key']] = $row['value'];
}
$csrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="<?= htmlspecialchars($csrf) ?>">
<title>لوحة التحكم - MR. DONAR</title>
<link rel="icon" href="../assets/images/logo.jpg">
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

<header class="adm-header">
  <div class="adm-header-inner">
    <a class="adm-logo" href="#">
      <img src="../assets/images/logo.jpg" alt="logo">
      <span>MR. DONAR</span>
    </a>
    <nav class="adm-nav">
      <button type="button" class="nav-tab active" onclick="showSec('dashboard',this)">📊 الرئيسية</button>
      <button type="button" class="nav-tab" onclick="showSec('cats',this)">📂 الفئات</button>
      <button type="button" class="nav-tab" onclick="showSec('items',this)">🍽️ الوجبات</button>
      <button type="button" class="nav-tab" onclick="showSec('offers',this)">🔥 العروض</button>
      <button type="button" class="nav-tab" onclick="showSec('codes',this)">🏷️ أكواد الحسم</button>
      <button type="button" class="nav-tab" onclick="showSec('orders',this)">📋 الطلبات</button>
      <button type="button" class="nav-tab" onclick="showSec('links',this)">🔗 روابط الرئيسية</button>
      <button type="button" class="nav-tab" onclick="showSec('settings',this)">⚙️ الإعدادات</button>
    </nav>
    <div style="display:flex;gap:8px;align-items:center;flex-shrink:0">
      <a class="view-site" href="../index.php" target="_blank" rel="noopener noreferrer">🌐 الموقع</a>
      <button type="button" class="logout-btn" onclick="doLogout()">خروج</button>
    </div>
  </div>
</header>

<main class="adm-main">

  <div id="sec-dashboard" class="section active">
    <div class="sec-header"><span class="sec-title">لوحة التحكم الرئيسية</span></div>
    <div class="stats" id="stats"></div>
    <div style="background:var(--card);border:1px solid var(--border);border-radius:var(--radius);padding:1.25rem">
      <p style="color:rgba(200,170,100,.6);font-size:14px">مرحباً، <strong style="color:var(--gold2)"><?= htmlspecialchars($_SESSION['admin_username'] ?? '') ?></strong> 👋</p>
      <p style="color:rgba(200,170,100,.4);font-size:13px;margin-top:6px">استخدم القائمة أعلى لإدارة محتوى المطعم.</p>
    </div>
  </div>

  <div id="sec-cats" class="section">
    <div class="sec-header">
      <span class="sec-title">إدارة الفئات</span>
      <button type="button" class="btn-add" onclick="openCatModal()">+ إضافة فئة</button>
    </div>
    <div id="cats-cards" class="cards-grid"></div>
  </div>

  <div id="sec-items" class="section">
    <div class="sec-header">
      <span class="sec-title">إدارة الوجبات</span>
      <button type="button" class="btn-add" onclick="openItemModal()">+ إضافة وجبة</button>
    </div>
    <div class="filter-bar">
      <select id="item-filter" onchange="loadItems()">
        <option value="">كل الفئات</option>
      </select>
    </div>
    <div id="items-cards" class="cards-grid"></div>
  </div>

  <div id="sec-offers" class="section">
    <div class="sec-header">
      <span class="sec-title">إدارة العروض</span>
      <button type="button" class="btn-add" onclick="openOfferModal()">+ إضافة عرض</button>
    </div>
    <div id="offers-cards" class="cards-grid"></div>
  </div>

  <div id="sec-codes" class="section">
    <div class="sec-header">
      <span class="sec-title">أكواد الحسم</span>
      <button type="button" class="btn-add" onclick="openCodeModal()">+ إضافة كود</button>
    </div>
    <p style="color:rgba(200,170,100,.45);font-size:13px;margin-bottom:1rem">
      الزبون يدخل الكود عند الطلب فيُخصم من المبلغ تلقائياً. التحقق والحساب يتمان في الخادم. تُترك التواريخ والحدود فارغة لعدم التقييد.
    </p>
    <div id="codes-cards" class="cards-grid"></div>
  </div>

  <div id="sec-links" class="section">
    <div class="sec-header">
      <span class="sec-title">روابط الصفحة الرئيسية</span>
      <button type="button" class="btn-add" onclick="openLinkModal()">+ إضافة رابط</button>
    </div>
    <p style="color:rgba(200,170,100,.45);font-size:13px;margin-bottom:1rem">
      هذه الروابط تظهر كأيقونات دائرية في الصفحة الرئيسية (mr-donar.com). الترتيب يتحكم بموضع الأيقونة.
    </p>
    <div id="links-cards" class="cards-grid"></div>
  </div>

  <div id="sec-settings" class="section">
    <div class="sec-header"><span class="sec-title">الإعدادات</span></div>
    <div style="max-width:640px">
      <div class="settings-card">
        <div class="settings-title">معلومات المطعم</div>
        <div class="grid2">
          <div class="fg"><label>اسم المطعم (عربي)</label><input type="text" id="s-name-ar" value="<?= htmlspecialchars($settings['restaurant_name_ar'] ?? '') ?>"></div>
          <div class="fg"><label>Restaurant Name (English)</label><input type="text" id="s-name-en" value="<?= htmlspecialchars($settings['restaurant_name_en'] ?? '') ?>"></div>
          <div class="fg"><label>الشعار (عربي)</label><input type="text" id="s-slogan-ar" value="<?= htmlspecialchars($settings['slogan_ar'] ?? '') ?>"></div>
          <div class="fg"><label>Slogan (English)</label><input type="text" id="s-slogan-en" value="<?= htmlspecialchars($settings['slogan_en'] ?? '') ?>"></div>
        </div>
      </div>
      <div class="settings-card">
        <div class="settings-title">معلومات التواصل</div>
        <div class="fg"><label>رقم الواتساب (مع رمز الدولة مثال: 963991234567)</label><input type="text" id="s-wa" value="<?= htmlspecialchars($settings['contact_whatsapp'] ?? '') ?>" placeholder="963991234567"></div>
        <div class="fg"><label>رقم الهاتف للاتصال</label><input type="text" id="s-phone" value="<?= htmlspecialchars($settings['contact_phone'] ?? '') ?>" placeholder="+963 99 123 4567"></div>
        <div class="fg"><label>رابط صفحة فيسبوك</label><input type="text" id="s-fb" value="<?= htmlspecialchars($settings['contact_facebook'] ?? '') ?>" placeholder="https://facebook.com/..."></div>
        <div class="fg"><label>رابط حساب انستغرام</label><input type="text" id="s-ig" value="<?= htmlspecialchars($settings['contact_instagram'] ?? '') ?>" placeholder="https://instagram.com/..."></div>
        <div class="fg"><label>إظهار شريط التواصل</label>
          <select id="s-contact-show">
            <option value="1" <?= ($settings['contact_show'] ?? '1') === '1' ? 'selected' : '' ?>>نعم - إظهار</option>
            <option value="0" <?= ($settings['contact_show'] ?? '1') === '0' ? 'selected' : '' ?>>لا - إخفاء</option>
          </select>
        </div>
      </div>
      <div class="settings-card">
        <div class="settings-title">تغيير كلمة المرور</div>
        <div class="grid2">
          <div class="fg"><label>كلمة المرور الحالية</label><input type="password" id="s-cur-pass" placeholder="اتركها فارغة إذا لا تريد التغيير"></div>
          <div class="fg"><label>كلمة المرور الجديدة</label><input type="password" id="s-new-pass" placeholder="8 أحرف على الأقل"></div>
        </div>
      </div>

      <div class="settings-card">
        <div class="settings-title">🤖 بوت تيليغرام</div>
        <p style="color:rgba(200,170,100,.45);font-size:13px;margin-bottom:1rem;line-height:1.7">
          أنشئ بوتاً من <b>@BotFather</b> على تيليغرام واحصل على التوكن، ثم أرسل رسالة للبوت أو أضفه لمجموعة واحصل على الـ Chat ID.
        </p>
        <div class="fg">
          <label>Bot Token</label>
          <input type="text" id="s-bot-token" value="<?= htmlspecialchars($settings['telegram_bot_token'] ?? '') ?>" placeholder="123456789:AAF...">
        </div>
        <div class="fg">
          <label>Chat ID (معرّف المحادثة أو المجموعة)</label>
          <input type="text" id="s-chat-id" value="<?= htmlspecialchars($settings['telegram_chat_id'] ?? '') ?>" placeholder="-100123456789">
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:4px">
          <button type="button" class="save-btn" onclick="saveBotSettings()" style="max-width:200px">💾 حفظ إعدادات البوت</button>
          <button type="button" class="save-btn" onclick="testBot()" style="max-width:180px;background:rgba(37,211,102,.15);color:#25d366;border:1px solid rgba(37,211,102,.3)">🧪 اختبار البوت</button>
        </div>
        <div class="fg" style="margin-top:14px">
          <label style="margin-bottom:6px;display:block">رابط الموقع / ngrok (HTTPS) لتسجيل الـ Webhook</label>
          <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
            <input type="text" id="s-webhook-url" placeholder="https://xxxx.ngrok-free.app  أو  https://mr-donar.com" style="direction:ltr;flex:1;min-width:200px">
            <button type="button" class="save-btn" onclick="registerWebhook()" style="max-width:180px;background:rgba(33,150,243,.15);color:#64b5f6;border:1px solid rgba(33,150,243,.3);flex-shrink:0">🔗 تسجيل Webhook</button>
            <button type="button" class="save-btn" onclick="checkWebhook()" style="max-width:160px;background:rgba(255,193,7,.1);color:#ffc107;border:1px solid rgba(255,193,7,.3);flex-shrink:0">🔍 فحص الحالة</button>
          </div>
          <span style="font-size:11px;color:rgba(200,170,100,.35);display:block;margin-top:5px">سيُضاف /api/telegram.php للرابط تلقائياً</span>
        </div>
        <div id="bot-test-result" style="margin-top:10px;font-size:13px;display:none"></div>
      </div>

      <button type="button" class="save-btn" onclick="saveSettings()" style="max-width:220px">💾 حفظ الإعدادات</button>
    </div>
  </div>

  <div id="sec-orders" class="section">
    <div class="sec-header">
      <span class="sec-title">الطلبات <span id="orders-count-badge" style="background:rgba(212,175,55,.15);border:1px solid rgba(212,175,55,.3);border-radius:20px;padding:2px 10px;font-size:12px;margin-right:6px"></span></span>
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
        <select id="orders-filter" onchange="loadOrders()" style="background:rgba(212,175,55,.08);border:1px solid rgba(212,175,55,.25);color:var(--gold);border-radius:8px;padding:6px 12px;font-family:'Cairo',sans-serif;font-size:13px">
          <option value="all">جميع الطلبات</option>
          <option value="pending">⏳ بانتظار الرد</option>
          <option value="accepted">✅ مقبولة</option>
          <option value="preparing">🟠 قيد التحضير</option>
          <option value="ready">🟢 جاهزة</option>
          <option value="delivered">✔️ مُسلَّمة</option>
          <option value="rejected">❌ مرفوضة</option>
        </select>
        <button type="button" class="btn-add" onclick="loadOrders()" style="padding:6px 14px">🔄</button>
      </div>
    </div>
    <p style="font-size:12px;color:rgba(200,170,100,.4);margin-bottom:12px">⏱ تُحذف الطلبات تلقائياً بعد 7 أيام</p>
    <div id="orders-cards"></div>
  </div>

</main>

<!-- CAT MODAL -->
<div class="modal-ov" id="cat-modal" onclick="if(event.target===this)closeMod('cat-modal')">
<div class="modal">
  <div class="modal-hd"><span class="modal-title" id="cat-mod-title">إضافة فئة</span><button type="button" class="modal-close" onclick="closeMod('cat-modal')">✕</button></div>
  <input type="hidden" id="cm-id">
  <div class="grid2">
    <div class="fg"><label>الاسم (عربي) *</label><input type="text" id="cm-ar" placeholder="مثال: الفطور"></div>
    <div class="fg"><label>Name (English) *</label><input type="text" id="cm-en" placeholder="e.g. Breakfast"></div>
    <div class="fg"><label>وصف (عربي)</label><input type="text" id="cm-dar" placeholder="وصف مختصر"></div>
    <div class="fg"><label>Description (English)</label><input type="text" id="cm-den" placeholder="Short description"></div>
    <div class="fg"><label>أيقونة Emoji</label><input type="text" id="cm-icon" placeholder="🍽️" maxlength="4"></div>
    <div class="fg"><label>الحالة</label><select id="cm-active"><option value="1">نشط ✓</option><option value="0">مخفي</option></select></div>
  </div>
  <button type="button" class="save-btn" id="cm-save" onclick="saveCat()">حفظ الفئة</button>
</div></div>

<!-- ITEM MODAL -->
<div class="modal-ov" id="item-modal" onclick="if(event.target===this)closeMod('item-modal')">
<div class="modal">
  <div class="modal-hd"><span class="modal-title" id="im-title">إضافة وجبة</span><button type="button" class="modal-close" onclick="closeMod('item-modal')">✕</button></div>
  <input type="hidden" id="im-id">
  <div class="fg"><label>الفئة *</label><select id="im-cat"></select></div>
  <div class="grid2">
    <div class="fg"><label>الاسم (عربي) *</label><input type="text" id="im-ar" placeholder="مثال: بيض بفطر وجبنة"></div>
    <div class="fg"><label>Name (English) *</label><input type="text" id="im-en" placeholder="e.g. Eggs with Mushroom"></div>
  </div>
  <div class="fg"><label>السعر (ل.س) *</label><input type="number" id="im-price" placeholder="مثال: 4500" min="0" step="50"></div>
  <div class="fg"><label>وصف (عربي)</label><textarea id="im-dar" placeholder="وصف الوجبة بالعربية"></textarea></div>
  <div class="fg"><label>Description (English)</label><textarea id="im-den" placeholder="Item description in English"></textarea></div>
  <div class="fg"><label>المكونات (عربي) - افصل بفاصلة</label><input type="text" id="im-ingr-ar" placeholder="فطر، جبنة، بيض، زبدة"></div>
  <div class="fg"><label>Ingredients (English) - separate by comma</label><input type="text" id="im-ingr-en" placeholder="Mushrooms, Cheese, Eggs, Butter"></div>
  <div class="fg"><label>المميزات (عربي) - افصل بفاصلة</label><input type="text" id="im-feat-ar" placeholder="غني بالبروتين، صحي، طازج"></div>
  <div class="fg"><label>Features (English)</label><input type="text" id="im-feat-en" placeholder="High protein, Healthy, Fresh"></div>
  <div class="fg">
    <label>صورة الوجبة</label>
    <img id="im-preview" class="img-preview" alt="preview" onclick="document.getElementById('im-file').click()">
    <div class="img-prev-placeholder" id="im-placeholder" onclick="document.getElementById('im-file').click()">📷 اضغط لاختيار صورة</div>
    <input type="file" id="im-file" accept="image/*" style="display:none" onchange="previewImg(this,'im-preview','im-placeholder')">
  </div>
  <div class="fg"><label>الحالة</label><select id="im-active"><option value="1">نشط ✓</option><option value="0">مخفي</option></select></div>
  <button type="button" class="save-btn" id="im-save" onclick="saveItem()">حفظ الوجبة</button>
</div></div>

<!-- CODE MODAL -->
<div class="modal-ov" id="code-modal" onclick="if(event.target===this)closeMod('code-modal')">
<div class="modal">
  <div class="modal-hd"><span class="modal-title" id="cdm-title">إضافة كود حسم</span><button type="button" class="modal-close" onclick="closeMod('code-modal')">✕</button></div>
  <input type="hidden" id="cdm-id">
  <div class="grid2">
    <div class="fg"><label>الكود * (أحرف إنجليزية وأرقام)</label><input type="text" id="cdm-code" placeholder="DONAR10" maxlength="30" style="direction:ltr;text-transform:uppercase" autocomplete="off"></div>
    <div class="fg"><label>نسبة الحسم % *</label><input type="number" id="cdm-percent" placeholder="10" min="1" max="100" step="any"></div>
    <div class="fg"><label>تاريخ الانتهاء (اختياري)</label><input type="date" id="cdm-expires"></div>
    <div class="fg"><label>الحد الأقصى للاستخدام (اختياري)</label><input type="number" id="cdm-max" placeholder="بدون حد" min="1" step="1"></div>
    <div class="fg"><label>الحد الأدنى لقيمة الطلب ل.س (اختياري)</label><input type="number" id="cdm-min" placeholder="0" min="0" step="50"></div>
    <div class="fg"><label>الحالة</label><select id="cdm-active"><option value="1">نشط ✓</option><option value="0">موقوف</option></select></div>
  </div>
  <button type="button" class="save-btn" id="cdm-save" onclick="saveCode()">حفظ الكود</button>
</div></div>

<!-- OFFER MODAL -->
<div class="modal-ov" id="offer-modal" onclick="if(event.target===this)closeMod('offer-modal')">
<div class="modal">
  <div class="modal-hd"><span class="modal-title" id="om-title">إضافة عرض</span><button type="button" class="modal-close" onclick="closeMod('offer-modal')">✕</button></div>
  <input type="hidden" id="om-id">
  <div class="grid2">
    <div class="fg"><label>عنوان العرض (عربي) *</label><input type="text" id="om-ar" placeholder="مثال: عرض الدونر الذهبي"></div>
    <div class="fg"><label>Offer Title (English) *</label><input type="text" id="om-en" placeholder="e.g. Golden Donar Deal"></div>
    <div class="fg"><label>السعر الأصلي (ل.س) *</label><input type="number" id="om-orig" placeholder="10000" min="1" step="50" oninput="calcDiscount()"></div>
    <div class="fg"><label>سعر العرض (ل.س) *</label><input type="number" id="om-offer" placeholder="7500" min="0" step="50" oninput="calcDiscount()"></div>
  </div>
  <div class="fg" id="discount-preview" style="display:none">
    <div style="background:rgba(201,168,76,.1);border:1px solid rgba(201,168,76,.2);border-radius:9px;padding:10px 14px;font-size:14px;color:var(--gold2)">
      نسبة الخصم: <strong id="discount-val"></strong>
    </div>
  </div>
  <div class="fg"><label>الوجبة المرتبطة (اختياري)</label><select id="om-item"><option value="">-- اختر وجبة --</option></select></div>
  <div class="fg">
    <label>صورة العرض (اختياري - إذا تركته سيستخدم صورة الوجبة)</label>
    <img id="om-preview" class="img-preview" alt="preview" onclick="document.getElementById('om-file').click()">
    <div class="img-prev-placeholder" id="om-placeholder" onclick="document.getElementById('om-file').click()">📷 اضغط لاختيار صورة</div>
    <input type="file" id="om-file" accept="image/*" style="display:none" onchange="previewImg(this,'om-preview','om-placeholder')">
  </div>
  <div class="fg"><label>الحالة</label><select id="om-active"><option value="1">نشط ✓</option><option value="0">مخفي</option></select></div>
  <button type="button" class="save-btn" id="om-save" onclick="saveOffer()">حفظ العرض</button>
</div></div>

<!-- LINK MODAL -->
<div class="modal-ov" id="link-modal" onclick="if(event.target===this)closeMod('link-modal')">
<div class="modal">
  <div class="modal-hd"><span class="modal-title" id="lm-title">إضافة رابط</span><button type="button" class="modal-close" onclick="closeMod('link-modal')">✕</button></div>
  <input type="hidden" id="lm-id">
  <div class="grid2">
    <div class="fg"><label>التسمية (مثال: واتساب) *</label><input type="text" id="lm-label" placeholder="واتساب"></div>
    <div class="fg"><label>الرابط *</label><input type="text" id="lm-url" placeholder="https://wa.me/963..."></div>
    <div class="fg"><label>لون الأيقونة</label><input type="color" id="lm-color" value="#25d366" style="height:42px;padding:4px 8px;cursor:pointer"></div>
    <div class="fg"><label>الترتيب (رقم أصغر = أول)</label><input type="number" id="lm-order" value="0" min="0"></div>
  </div>
  <div class="fg">
    <label>نوع الأيقونة</label>
    <select id="lm-icon-type" onchange="toggleIconInput()">
      <option value="svg">كود SVG (للمطورين)</option>
      <option value="upload">رفع صورة/أيقونة (PNG/SVG)</option>
    </select>
  </div>
  <div id="lm-svg-wrap" class="fg">
    <label>كود SVG للأيقونة</label>
    <textarea id="lm-svg" rows="4" placeholder='<svg viewBox="0 0 24 24" width="20" height="20">...</svg>'></textarea>
    <p style="font-size:11px;color:rgba(201,168,76,.4);margin-top:4px">ابحث عن الأيقونة في fontawesome.com أو simpleicons.org وانسخ كود SVG</p>
  </div>
  <div id="lm-upload-wrap" class="fg" style="display:none">
    <label>ملف الأيقونة (PNG أو SVG — max 512KB)</label>
    <img id="lm-icon-preview" class="img-preview" alt="icon preview" style="height:80px;width:80px;border-radius:50%;cursor:pointer" onclick="document.getElementById('lm-icon-file').click()">
    <div class="img-prev-placeholder" id="lm-icon-placeholder" onclick="document.getElementById('lm-icon-file').click()">📷 اختر أيقونة</div>
    <input type="file" id="lm-icon-file" accept="image/png,image/svg+xml,image/webp,image/jpeg" style="display:none" onchange="previewImg(this,'lm-icon-preview','lm-icon-placeholder')">
  </div>
  <div class="fg"><label>الحالة</label><select id="lm-active"><option value="1">نشط ✓</option><option value="0">مخفي</option></select></div>
  <button type="button" class="save-btn" id="lm-save" onclick="saveLink()">حفظ الرابط</button>
</div></div>

<div class="toast" id="toast"></div>
<script src="../assets/js/admin.js"></script>
</body>
</html>
