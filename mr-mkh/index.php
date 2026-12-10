<?php
require_once __DIR__ . '/database.php';
sessionBootstrap();
$db       = getDB();
$settings = getPublicSettings($db);

$waNum  = preg_replace('/\D/', '', (string)($settings['contact_whatsapp'] ?? ''));
$fbUrl  = safeUrl((string)($settings['contact_facebook'] ?? ''), false);
$igUrl  = safeUrl((string)($settings['contact_instagram'] ?? ''), false);
$telUrl = safeUrl('tel:' . (string)($settings['contact_phone'] ?? ''), true);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title><?= htmlspecialchars($settings['restaurant_name_en'] ?? 'MR. DONAR') ?></title>
<link rel="icon" href="assets/images/logo.jpg">
<link rel="stylesheet" href="assets/vendor/leaflet/leaflet.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800&family=Cormorant+Garamond:wght@300;400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/menu.css">
</head>
<body data-page="home">
<div class="bg-layer"></div>
<div class="page">

<header class="header">
  <div class="header-inner">
    <div class="ctrl-group">
      <button type="button" class="ctrl-btn theme-btn" id="theme-btn" onclick="toggleTheme()">🌙</button>
      <button type="button" class="ctrl-btn" id="lang-btn" onclick="toggleLang()">EN</button>
    </div>
    <div style="width:40px"></div>
  </div>
</header>

<div id="home-view" class="main-content">
  <div class="hero fade-in">
    <div class="hero-text">
      <h1 class="hero-name"><?= htmlspecialchars($settings['restaurant_name_en'] ?? 'MR. DONAR') ?></h1>
      <p class="hero-slogan" id="hero-slogan"><?= htmlspecialchars($settings['slogan_ar'] ?? '') ?></p>
    </div>
    <img class="hero-logo" src="assets/images/logo.jpg" alt="MR.DONAR">
  </div>

  <div class="offers-section" id="offers-section" style="display:none">
    <div class="offers-header">
      <div class="offers-title"><span id="offers-label">العروض الخاصة</span></div>
      <span class="offers-badge" id="offers-badge">خصم</span>
    </div>
    <div class="slider-wrap"><div class="slider-track" id="slider-track"></div></div>
  </div>

  <div class="fancy-divider"><div class="dmd"></div><span id="cats-label">الفئات</span><div class="dmd"></div></div>

  <div class="search-wrap" id="global-search-wrap">
    <div class="search-box">
      <svg class="search-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
      </svg>
      <input type="text" id="search-input" class="search-input" placeholder="ابحث في القائمة..." oninput="globalSearch(this.value)" autocomplete="off">
      <button type="button" class="search-clear" id="search-clear" onclick="clearSearch()" style="display:none">✕</button>
    </div>
    <div id="search-results" class="search-results-wrap" style="display:none"></div>
    <div id="search-empty" class="search-empty" style="display:none"></div>
  </div>

  <div class="cats-wrap"><div id="cats-grid"><div class="loading-box"><div class="spinner"></div></div></div></div>
</div>

<div id="cat-view" class="main-content">
  <div class="cat-page">
    <button type="button" class="back-btn" onclick="goBack()"><span id="back-arrow">←</span> <span id="back-text">رجوع</span></button>
    <div class="cat-hero" id="cat-hero"><div class="spinner" style="width:28px;height:28px;border-width:2px;margin:auto"></div></div>
    <div id="items-grid" class="items-grid"></div>
  </div>
</div>

<div class="modal-overlay" id="item-modal" onclick="if(event.target===this)closeModal()">
  <div class="modal-wrap">
    <button type="button" class="modal-close" onclick="closeModal()">✕</button>
    <div class="modal-box" id="modal-content"></div>
  </div>
</div>

<?php if (!empty($settings['contact_show']) && $settings['contact_show'] == '1'): ?>
<footer class="contact-bar">
  <div class="contact-inner">
    <?php if ($waNum !== ''): ?>
    <a class="contact-btn btn-whatsapp" href="https://wa.me/<?= htmlspecialchars($waNum) ?>" target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg><span id="wa-label">واتساب</span></a>
    <?php endif; ?>
    <?php if ($telUrl !== ''): ?>
    <a class="contact-btn btn-call" href="<?= htmlspecialchars($telUrl) ?>"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02z"/></svg><span id="call-label">اتصال</span></a>
    <?php endif; ?>
    <?php if ($fbUrl !== ''): ?>
    <a class="contact-btn btn-facebook" href="<?= htmlspecialchars($fbUrl) ?>" target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg><span id="fb-label">فيسبوك</span></a>
    <?php endif; ?>
    <?php if ($igUrl !== ''): ?>
    <a class="contact-btn btn-instagram" href="<?= htmlspecialchars($igUrl) ?>" target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/></svg><span id="ig-label">انستغرام</span></a>
    <?php endif; ?>
  </div>
</footer>
<?php endif; ?>

<div style="padding:2rem 1rem 2.5rem;text-align:center;background:var(--bg-secondary,#111);border-top:1px solid rgba(255,255,255,0.07)">
  <p style="font-family:'Cairo',sans-serif;font-size:0.85rem;color:rgba(200,170,100,0.5);margin-bottom:1.25rem;letter-spacing:1px" id="app-dl-label">حمّل تطبيق طلباتك بلس</p>
  <div style="display:flex;flex-wrap:wrap;gap:1rem;justify-content:center">
    <a href="https://apps.apple.com/us/app/talabatuk-plus/id6759189465" style="display:flex;align-items:center;background:#000;border-radius:1rem;padding:.75rem 1.25rem;text-decoration:none;border:1px solid #27272a;gap:.75rem" target="_blank" rel="noopener noreferrer">
      <svg viewBox="0 0 384 512" style="width:2rem;height:2rem;color:#fff;flex-shrink:0" fill="currentColor"><path d="M318.7 268.7c-.2-36.7 16.4-64.4 50-84.8-18.8-26.9-47.2-41.7-84.7-44.6-35.5-2.8-74.3 20.7-88.5 20.7-15 0-49.4-19.7-76.4-19.7C63.3 141.2 4 184.8 4 273.5q0 39.3 14.4 81.2c12.8 36.7 59 126.7 107.2 125.2 25.2-.6 43-17.9 75.8-17.9 31.8 0 48.3 17.9 76.4 17.9 48.6-.7 90.4-82.5 102.6-119.3-65.2-30.7-61.7-90-61.7-91.9zm-56.6-164.2c27.3-32.4 24.8-61.9 24-72.5-24.1 1.4-52 16.4-67.9 34.9-17.5 19.8-27.8 44.3-25.6 71.9 26.1 2 49.9-11.4 69.5-34.3z"/></svg>
      <div style="display:flex;flex-direction:column;align-items:flex-start;color:#fff">
        <span style="font-size:10px;opacity:.8;font-weight:300;font-family:'Cairo',sans-serif">Download on the</span>
        <span style="font-size:1.2rem;font-weight:700;font-family:'Cairo',sans-serif;line-height:1.2">App Store</span>
      </div>
    </a>
    <a href="https://play.google.com/store/apps/details?id=com.talabatukplus.user" style="display:flex;align-items:center;background:#000;border-radius:1rem;padding:.75rem 1.25rem;text-decoration:none;border:1px solid #27272a;gap:.75rem" target="_blank" rel="noopener noreferrer">
      <svg viewBox="0 0 512 512" style="width:2rem;height:2rem;color:#fff;flex-shrink:0" fill="currentColor"><path d="M325.3 234.3L104.6 13l280.8 161.2-60.1 60.1zM47 0C34 6.8 25.3 19.2 25.3 35.3v441.3c0 16.1 8.7 28.5 21.7 35.3l256.6-256L47 0zm425.2 225.6l-58.9-34.1-65.7 64.5 65.7 64.5 60.1-34.1c18-10.3 18-28.5-1.2-36.3zM104.6 499l280.8-161.2-60.1-60.1L104.6 499z"/></svg>
      <div style="display:flex;flex-direction:column;align-items:flex-start;color:#fff">
        <span style="font-size:10px;opacity:.8;font-weight:300;text-transform:uppercase;letter-spacing:.05em;font-family:'Cairo',sans-serif">GET IT ON</span>
        <span style="font-size:1.2rem;font-weight:700;font-family:'Cairo',sans-serif;line-height:1.2">Google Play</span>
      </div>
    </a>
    <a href="https://talabatukplus.com/downloads/talapatuk-plus-user.apk" download="Talabatuk-Plus.apk" style="display:flex;align-items:center;background:#000;border-radius:1rem;padding:.75rem 1.25rem;text-decoration:none;border:1px solid #27272a;gap:.75rem">
      <svg viewBox="0 0 24 24" style="width:2rem;height:2rem;color:#fff;flex-shrink:0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
      <div style="display:flex;flex-direction:column;align-items:flex-start;color:#fff">
        <span style="font-size:10px;opacity:.8;font-weight:300;text-transform:uppercase;letter-spacing:.05em;font-family:'Cairo',sans-serif">Direct Download</span>
        <span style="font-size:1.2rem;font-weight:700;font-family:'Cairo',sans-serif;line-height:1.2">تحميل مباشر APK</span>
      </div>
    </a>
  </div>
</div>

</div>
<div class="toast" id="toast"></div>

<button type="button" id="track-order-btn" onclick="openTrackOrder()">
  <span class="track-dot"></span>
  <span id="track-order-label">تابع طلبك</span>
</button>

<div class="cart-bar" id="cart-bar" style="display:none" onclick="openCartModal()">
  <div class="cart-bar-inner">
    <span class="cart-bar-count" id="cart-bar-count">0</span>
    <span class="cart-bar-label">عرض السلة</span>
    <span class="cart-bar-total" id="cart-bar-total">0 ل.س</span>
  </div>
</div>

<div class="cart-overlay" id="cart-overlay" onclick="if(event.target===this)closeCartModal()">
  <div class="cart-modal" id="cart-modal">
    <div class="cart-modal-header">
      <span class="cart-modal-title">سلة الطلبات</span>
      <button type="button" class="cart-modal-close" onclick="closeCartModal()">✕</button>
    </div>

    <div class="cart-items-list" id="cart-items-list"></div>
    <div class="cart-discount-lines" id="cart-discount-lines"></div>
    <div class="cart-total-row">
      <span>الإجمالي</span>
      <span id="cart-total-display">0 ل.س</span>
    </div>

    <div class="cart-form" id="cart-form">
      <div class="cart-form-title">بيانات الطلب</div>
      <div class="order-type-title" style="font-size:13px;color:rgba(212,175,55,.7);margin-bottom:8px;font-family:'Cairo',sans-serif">طريقة الاستلام</div>
      <div class="order-type-tabs" id="order-type-tabs">
        <div class="order-type-tab" data-type="dine_in" onclick="selectOrderType('dine_in')">
          <span class="ot-icon">🍽️</span><span class="ot-label">في المطعم</span>
        </div>
        <div class="order-type-tab active" data-type="pickup" onclick="selectOrderType('pickup')">
          <span class="ot-icon">🏃</span><span class="ot-label">استلام مباشر</span>
        </div>
        <div class="order-type-tab" data-type="delivery" onclick="selectOrderType('delivery')">
          <span class="ot-icon">🛵</span><span class="ot-label">توصيل</span>
        </div>
      </div>

      <input type="text" id="order-table" class="cart-input order-type-extra" placeholder="رقم الطاولة *" maxlength="10" inputmode="numeric">
      <textarea id="order-address" class="cart-input cart-textarea order-type-extra" placeholder="العنوان بالتفصيل *" rows="2" maxlength="300"></textarea>
      <div class="delivery-map-wrap" id="delivery-map-wrap">
        <button type="button" class="loc-btn" id="loc-btn" onclick="useMyLocation()">📍 <span id="loc-btn-text">استخدم موقعي الحالي</span></button>
        <div id="delivery-map"></div>
        <div class="loc-hint" id="loc-hint"></div>
      </div>

      <input type="text" id="order-name" class="cart-input" placeholder="الاسم *" maxlength="80">
      <input type="tel" id="order-phone" class="cart-input" placeholder="رقم الهاتف *" maxlength="20" required>
      <textarea id="order-notes" class="cart-input cart-textarea" placeholder="ملاحظات إضافية (اختياري)" rows="3" maxlength="300"></textarea>
      <div class="discount-row">
        <input type="text" id="order-code" class="cart-input" placeholder="كود الحسم (اختياري)" maxlength="30" autocomplete="off" autocapitalize="characters" spellcheck="false" oninput="if(APPLIED_CODE&&this.value.trim().toLowerCase()!==APPLIED_CODE.code.toLowerCase())clearCode()">
        <button type="button" class="code-apply-btn" id="code-apply-btn" onclick="applyCode()">تطبيق</button>
      </div>
      <div class="code-msg" id="code-msg"></div>
      <button type="button" class="cart-submit-btn" id="cart-submit-btn" onclick="submitOrder()">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
        <span id="submit-btn-text">إرسال الطلب</span>
      </button>
    </div>

    <div class="order-status" id="order-status" style="display:none">
      <div class="order-status-icon" id="order-status-icon">⏳</div>
      <div class="order-status-text" id="order-status-text">جارٍ إرسال طلبك...</div>
    </div>
  </div>
</div>

<script>
window.MENU_CONFIG = <?= json_encode([
    'slogan_ar' => $settings['slogan_ar'] ?? '',
    'slogan_en' => $settings['slogan_en'] ?? '',
], JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="assets/vendor/leaflet/leaflet.js"></script>
<script src="assets/js/menu.js"></script>
</body>
</html>
