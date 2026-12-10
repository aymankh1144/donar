const cfg = window.MENU_CONFIG || { slogan_ar: '', slogan_en: '' };
const S = {
  lang: localStorage.getItem('lang') || 'ar',
  theme: localStorage.getItem('theme') || 'light',
  cfg,
};

const TX = {
  ar: {
    cats: 'الفئات', back: 'رجوع', arrow: '←', items_n: n => `${n} عنصر`,
    empty_cats: 'لا توجد فئات', empty_items: 'لا توجد وجبات', syp: 'ل.س',
    offers: 'العروض الخاصة', badge: 'خصم', ingredients: 'المكونات', features: 'المميزات', desc: 'الوصف',
    wa: 'واتساب', call: 'اتصال', fb: 'فيسبوك', ig: 'انستغرام', more: 'التفاصيل ←', add: 'أضف',
    view_cart: 'عرض السلة', cart_title: 'سلة الطلبات', total: 'الإجمالي', order_info: 'بيانات الطلب',
    order_type_title: 'طريقة الاستلام', dine_in: 'في المطعم', pickup: 'استلام مباشر', delivery: 'توصيل',
    table_ph: 'رقم الطاولة *', address_ph: 'العنوان بالتفصيل *',
    table_required: 'رقم الطاولة مطلوب', address_required: 'العنوان مطلوب',
    name_ph: 'الاسم *', phone_ph: 'رقم الهاتف *', notes_ph: 'ملاحظات إضافية (اختياري)',
    send_order: 'إرسال الطلب', sending: 'جارٍ الإرسال...', cart_empty: 'السلة فارغة',
    order_ok: 'تم استلام طلبك بنجاح. بانتظار رد المطبخ...',
    order_err: 'حدث خطأ أثناء إرسال الطلب. يرجى المحاولة مجدداً.',
    conn_err: 'تعذّر الاتصال بالخادم.', added: '✓ أُضيف:', search_ph: 'ابحث في القائمة...',
    loc_btn: 'استخدم موقعي الحالي', loc_hint: 'اضغط على الخريطة أو اسحب الدبوس لتحديد مكان التوصيل *',
    loc_set: '✓ تم تحديد الموقع — يمكنك سحب الدبوس لتعديله', loc_required: 'يرجى تحديد موقع التوصيل على الخريطة',
    loc_denied: 'لم يُسمح بالوصول لموقعك. حدّد موقعك بالضغط على الخريطة.',
    loc_unavailable: 'تعذّر تحديد موقعك. حدّد موقعك بالضغط على الخريطة.',
    map_fail: 'تعذّر تحميل الخريطة. تحقق من اتصالك بالإنترنت.',
    code_ph: 'كود الحسم (اختياري)', code_apply: 'تطبيق',
    code_ok: p => `✓ تم تطبيق الكود — خصم ${p}%`,
    code_confirm: 'تم تطبيق الكود. راجع الإجمالي ثم اضغط إرسال الطلب.',
    subtotal: 'المجموع', no_results: 'لا توجد نتائج لهذا البحث',
    offer_deal: 'عرض خاص', track_order: 'تابع طلبك', your_orders: 'طلباتك',
    phone_required: 'رقم الهاتف مطلوب',
    status: {
      pending:   { icon: '⏳', text: 'بانتظار رد المطبخ...' },
      accepted:  { icon: '✅', text: 'تم قبول طلبك. جارٍ التحضير قريباً.' },
      rejected:  { icon: '❌', text: 'عذراً، تم رفض طلبك.' },
      preparing: { icon: '🍳', text: 'طلبك قيد التحضير الآن.' },
      ready:     { icon: '🟢', text: 'طلبك جاهز للتسليم!' },
      delivered: { icon: '✔️', text: 'تم تسليم طلبك. شكراً لك!' },
    },
  },
  en: {
    cats: 'Categories', back: 'Back', arrow: '→', items_n: n => `${n} items`,
    empty_cats: 'No categories', empty_items: 'No items', syp: 'SYP',
    offers: 'Special Offers', badge: 'SALE', ingredients: 'Ingredients', features: 'Features', desc: 'Description',
    wa: 'WhatsApp', call: 'Call', fb: 'Facebook', ig: 'Instagram', more: 'Details →', add: 'Add',
    view_cart: 'View Cart', cart_title: 'Order Cart', total: 'Total', order_info: 'Order Details',
    order_type_title: 'Order Method', dine_in: 'Dine-in', pickup: 'Pickup', delivery: 'Delivery',
    table_ph: 'Table number *', address_ph: 'Full address *',
    table_required: 'Table number is required', address_required: 'Address is required',
    name_ph: 'Name *', phone_ph: 'Phone number *', notes_ph: 'Additional notes (optional)',
    send_order: 'Send Order', sending: 'Sending...', cart_empty: 'Cart is empty',
    order_ok: 'Your order has been received. Waiting for kitchen response...',
    order_err: 'An error occurred. Please try again.',
    conn_err: 'Could not connect to server.', added: '✓ Added:', search_ph: 'Search menu...',
    loc_btn: 'Use my current location', loc_hint: 'Tap the map or drag the pin to set the delivery spot *',
    loc_set: '✓ Location set — drag the pin to adjust', loc_required: 'Please set your delivery location on the map',
    loc_denied: 'Location access was denied. Tap the map to set it manually.',
    loc_unavailable: 'Could not get your location. Tap the map to set it manually.',
    map_fail: 'Could not load the map. Check your connection.',
    code_ph: 'Discount code (optional)', code_apply: 'Apply',
    code_ok: p => `✓ Code applied — ${p}% off`,
    code_confirm: 'Code applied. Review the total, then press Send Order.',
    subtotal: 'Subtotal', no_results: 'No results found',
    offer_deal: 'Special Offer', track_order: 'Track Your Order', your_orders: 'Your Orders',
    phone_required: 'Phone number is required',
    status: {
      pending:   { icon: '⏳', text: 'Waiting for kitchen response...' },
      accepted:  { icon: '✅', text: 'Your order has been accepted!' },
      rejected:  { icon: '❌', text: 'Sorry, your order was rejected.' },
      preparing: { icon: '🍳', text: 'Your order is being prepared.' },
      ready:     { icon: '🟢', text: 'Your order is ready for delivery!' },
      delivered: { icon: '✔️', text: 'Your order has been delivered. Thank you!' },
    },
  },
};

const t = () => TX[S.lang] || TX.ar;
const escH = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const fmtMoney = n => Number(n).toLocaleString('ar-SY') + ' ' + t().syp;
const FOOD_SVG = `<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="width:48px;height:48px"><path d="M18 2v20M15 2v6c0 1.657 1.343 3 3 3s3-1.343 3-3V2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M6 2v5M9 2v5M6 7c0 1.657 1.343 3 3 3V22" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>`;
const CART_BTN_SVG = `<svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M11 9h2V6h3V4h-3V1h-2v3H8v2h3v3zm-4 9c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zm10 0c-1.1 0-1.99.9-1.99 2s.89 2 1.99 2 2-.9 2-2-.9-2-2-2zm-9.83-3.25l.03-.12.9-1.63h7.45c.75 0 1.41-.41 1.75-1.03l3.86-7.01L19.42 4h-.01l-1.1 2-2.76 5H8.53l-.13-.27L6.16 6l-.95-2-.94-2H1v2h2l3.6 7.59-1.35 2.45c-.16.28-.25.61-.25.96C5 15.1 6.1 16 7 16h12v-2H7.42c-.13 0-.25-.11-.25-.25z"/></svg>`;

let OFFERS_BY_ID = {};
let ITEMS_BY_ID = {};
let CART = []; // [{key, id, offer_id, name, price, qty}]
let ORDER_TYPE = 'pickup';
let DELIVERY_LOC = null;
let APPLIED_CODE = null;
let MAP = null;
let MARKER = null;
let _allItems = [];
let _pollTimer = null;
let _activeOrderNum = null;
let _recheckTimer = null;
let _sliderBound = false;

document.addEventListener('DOMContentLoaded', () => {
  applyTheme(S.theme, false);
  applyLang(S.lang, false);
  loadOffers();
  loadCategories();
  initTrackBtn();
  bindDelegatedEvents();

  const p = new URLSearchParams(location.search);
  const cat = parseInt(p.get('cat'), 10);
  if (cat > 0) showCategory(cat);
});

function bindDelegatedEvents() {
  document.addEventListener('click', e => {
    const addBtn = e.target.closest('[data-add-item]');
    if (addBtn) {
      e.stopPropagation();
      const itemId = parseInt(addBtn.dataset.addItem, 10) || 0;
      const offerId = parseInt(addBtn.dataset.addOffer || '0', 10) || null;
      if (offerId && OFFERS_BY_ID[offerId]) {
        const o = OFFERS_BY_ID[offerId];
        addToCart({
          id: o.item_id ? Number(o.item_id) : null,
          offer_id: Number(o.id),
          name: S.lang === 'ar' ? o.title_ar : o.title_en,
          price: Number(o.offer_price),
        });
        if (addBtn.dataset.closeModal) closeModal();
        return;
      }
      const item = ITEMS_BY_ID[itemId];
      if (item) {
        addToCart({
          id: Number(item.id),
          offer_id: null,
          name: S.lang === 'ar' ? item.name_ar : item.name_en,
          price: Number(item.price),
        });
        if (addBtn.dataset.closeModal) closeModal();
      }
      return;
    }

    const offerCard = e.target.closest('[data-offer-id]');
    if (offerCard) {
      openOfferSelection(parseInt(offerCard.dataset.offerId, 10));
      return;
    }

    const catCard = e.target.closest('[data-cat-id]');
    if (catCard) {
      e.preventDefault();
      showCategory(parseInt(catCard.dataset.catId, 10));
      return;
    }

    const itemCard = e.target.closest('[data-item-id]');
    if (itemCard) {
      openItemModal(parseInt(itemCard.dataset.itemId, 10));
      return;
    }

    const qtyBtn = e.target.closest('[data-cart-key][data-delta]');
    if (qtyBtn) {
      changeQty(qtyBtn.dataset.cartKey, parseInt(qtyBtn.dataset.delta, 10));
      return;
    }

    const remBtn = e.target.closest('[data-cart-remove]');
    if (remBtn) {
      removeFromCart(remBtn.dataset.cartRemove);
    }
  });
}

function applyTheme(v, save = true) {
  S.theme = v;
  if (save) localStorage.setItem('theme', v);
  document.body.classList.toggle('dark', v === 'dark');
  document.getElementById('theme-btn').textContent = v === 'dark' ? '☀️' : '🌙';
}
function toggleTheme() { applyTheme(S.theme === 'dark' ? 'light' : 'dark'); }

function applyLang(l, reload = true) {
  S.lang = l;
  localStorage.setItem('lang', l);
  document.documentElement.lang = l;
  document.documentElement.dir = l === 'ar' ? 'rtl' : 'ltr';
  document.getElementById('lang-btn').textContent = l === 'ar' ? 'EN' : 'ع';
  document.getElementById('cats-label').textContent = t().cats;
  document.getElementById('hero-slogan').textContent = l === 'ar' ? S.cfg.slogan_ar : S.cfg.slogan_en;
  document.getElementById('back-text').textContent = t().back;
  document.getElementById('back-arrow').textContent = t().arrow;

  const ol = document.getElementById('offers-label'); if (ol) ol.textContent = t().offers;
  const ob = document.getElementById('offers-badge'); if (ob) ob.textContent = t().badge;
  ['wa', 'call', 'fb', 'ig'].forEach(k => {
    const el = document.getElementById(k + '-label');
    if (el) el.textContent = t()[k];
  });

  const si = document.getElementById('search-input'); if (si) si.placeholder = t().search_ph;
  const se = document.getElementById('search-empty'); if (se) se.textContent = t().no_results;
  const cmt = document.querySelector('.cart-modal-title'); if (cmt) cmt.textContent = t().cart_title;
  const cbl = document.querySelector('.cart-bar-label'); if (cbl) cbl.textContent = t().view_cart;
  const ctr = document.querySelector('.cart-total-row > span:first-child'); if (ctr) ctr.textContent = t().total;
  const cft = document.querySelector('.cart-form-title'); if (cft) cft.textContent = t().order_info;
  const on = document.getElementById('order-name'); if (on) on.placeholder = t().name_ph;
  const op = document.getElementById('order-phone'); if (op) op.placeholder = t().phone_ph;
  const ono = document.getElementById('order-notes'); if (ono) ono.placeholder = t().notes_ph;
  const ott = document.querySelector('.order-type-title'); if (ott) ott.textContent = t().order_type_title;
  const otbl = document.querySelectorAll('#order-type-tabs .order-type-tab');
  if (otbl.length) {
    const keys = ['dine_in', 'pickup', 'delivery'];
    otbl.forEach((el, idx) => {
      const lb = el.querySelector('.ot-label');
      if (lb && keys[idx]) lb.textContent = t()[keys[idx]];
    });
  }
  const otb = document.getElementById('order-table'); if (otb) otb.placeholder = t().table_ph;
  const oad = document.getElementById('order-address'); if (oad) oad.placeholder = t().address_ph;
  const csb = document.getElementById('submit-btn-text'); if (csb) csb.textContent = t().send_order;
  const lbt = document.getElementById('loc-btn-text'); if (lbt) lbt.textContent = t().loc_btn;
  const ocd = document.getElementById('order-code'); if (ocd) ocd.placeholder = t().code_ph;
  const cab = document.getElementById('code-apply-btn'); if (cab) cab.textContent = t().code_apply;

  updateLocHint();
  updateTotals();
  updateCartBar();

  const adl = document.getElementById('app-dl-label');
  if (adl) adl.textContent = l === 'ar' ? 'حمّل تطبيق طلباتك بلس' : 'Download Talabatuk Plus App';
  const tol = document.getElementById('track-order-label');
  if (tol) tol.textContent = t().track_order;

  if (reload) {
    loadOffers();
    loadCategories();
  }
}
function toggleLang() { applyLang(S.lang === 'ar' ? 'en' : 'ar'); }

async function api(p) {
  const r = await fetch('api/menu.php?' + new URLSearchParams(p));
  return r.json();
}
function priceHTML(p) {
  return Number(p).toLocaleString('ar-SY') + ' <span class="item-currency">' + escH(t().syp) + '</span>';
}

async function loadOffers() {
  const sec = document.getElementById('offers-section');
  const track = document.getElementById('slider-track');
  const data = await api({ action: 'offers' }).catch(() => null);
  if (!data?.success || !data.data.length) {
    sec.style.display = 'none';
    return;
  }
  OFFERS_BY_ID = {};
  data.data.forEach(o => { OFFERS_BY_ID[Number(o.id)] = o; });
  sec.style.display = 'block';
  const cards = data.data.map(o => {
    const title = S.lang === 'ar' ? o.title_ar : o.title_en;
    const imgHtml = o.image_url
      ? `<img class="offer-img" src="${escH(o.image_url)}" alt="${escH(title)}" loading="lazy">`
      : `<div class="offer-img-ph">${FOOD_SVG}</div>`;
    return `<div class="offer-card" data-offer-id="${Number(o.id)}">
      <div class="offer-corner">-${Number(o.discount)}%</div>
      ${imgHtml}
      <div class="offer-body">
        <div class="offer-title">${escH(title)}</div>
        <div class="offer-prices">
          <span class="offer-old">${Number(o.original_price).toLocaleString('ar-SY')}</span>
          <span class="offer-new">${Number(o.offer_price).toLocaleString('ar-SY')} ${escH(t().syp)}</span>
          <span class="offer-discount">-${Number(o.discount)}%</span>
        </div>
      </div>
    </div>`;
  }).join('');
  track.innerHTML = cards + cards;
  enableSmartSlider();
}

async function loadCategories() {
  const grid = document.getElementById('cats-grid');
  grid.innerHTML = `<div class="loading-box"><div class="spinner"></div></div>`;
  const data = await api({ action: 'categories' }).catch(() => null);
  if (!data?.success || !data.data.length) {
    grid.innerHTML = `<div class="loading-box">${escH(t().empty_cats)}</div>`;
    return;
  }
  grid.className = 'stagger';
  grid.style.cssText = 'display:grid;grid-template-columns:repeat(2,1fr);gap:20px';
  grid.innerHTML = data.data.map(cat => `
    <a class="cat-card" href="?cat=${Number(cat.id)}" data-cat-id="${Number(cat.id)}"
       ontouchstart="this.classList.add('pressed')" ontouchend="this.classList.remove('pressed')" ontouchcancel="this.classList.remove('pressed')">
      <img class="cat-logo" src="assets/images/logo.jpg" alt="logo">
      <div class="cat-name">${escH(S.lang === 'ar' ? cat.name_ar : cat.name_en)}</div>
      <div class="cat-count">${escH(t().items_n(cat.item_count))}</div>
      <div class="cat-arrow">${escH(t().arrow)}</div>
    </a>`).join('');
}

function renderItemCard(item) {
  ITEMS_BY_ID[Number(item.id)] = item;
  const name = S.lang === 'ar' ? item.name_ar : item.name_en;
  const desc = S.lang === 'ar' ? item.description_ar : item.description_en;
  return `
    <div class="item-card fade-in" data-item-id="${Number(item.id)}">
      ${item.image_url ? `<img class="item-img" src="${escH(item.image_url)}" alt="${escH(name)}" loading="lazy">` : `<div class="item-img-ph">${FOOD_SVG}</div>`}
      <div class="item-body">
        <div class="item-name">${escH(name)}</div>
        ${desc ? `<div class="item-desc">${escH(desc)}</div>` : ''}
        <div class="item-footer">
          <div class="item-price">${priceHTML(item.price)}</div>
          <button type="button" class="add-to-cart-btn" data-add-item="${Number(item.id)}">
            ${CART_BTN_SVG}
            ${escH(t().add)}
          </button>
        </div>
      </div>
    </div>`;
}

async function showCategory(catId) {
  clearSearch(false);
  if (!catId) return;
  document.getElementById('home-view').style.display = 'none';
  document.getElementById('cat-view').style.display = 'block';
  history.pushState({ catId }, '', `?cat=${catId}`);
  window.scrollTo(0, 0);
  document.getElementById('cat-hero').innerHTML = `<div class="spinner" style="width:28px;height:28px;border-width:2px;margin:auto"></div>`;
  document.getElementById('items-grid').innerHTML = `<div class="loading-box"><div class="spinner"></div></div>`;

  const data = await api({ action: 'items', category_id: catId }).catch(() => null);
  if (!data?.success) {
    document.getElementById('cat-hero').innerHTML = '';
    document.getElementById('items-grid').innerHTML = `<div class="loading-box">${escH(t().empty_items)}</div>`;
    return;
  }
  const cat = data.category;
  const catName = S.lang === 'ar' ? cat.name_ar : cat.name_en;
  const catDesc = S.lang === 'ar' ? cat.description_ar : cat.description_en;
  document.getElementById('cat-hero').innerHTML = `<div><div class="cat-hero-name">${escH(catName)}</div><div class="cat-hero-desc">${escH(catDesc)}</div></div>`;
  if (!data.data.length) {
    document.getElementById('items-grid').innerHTML = `<div class="loading-box">${escH(t().empty_items)}</div>`;
    return;
  }
  document.getElementById('items-grid').innerHTML = data.data.map(renderItemCard).join('');
}

function openOfferSelection(offerId) {
  const offer = OFFERS_BY_ID[Number(offerId)];
  if (!offer) return;
  if (offer.item_id) {
    openItemModal(Number(offer.item_id), Number(offer.id));
    return;
  }
  // Standalone offer without linked item
  const modal = document.getElementById('item-modal');
  const content = document.getElementById('modal-content');
  const title = S.lang === 'ar' ? offer.title_ar : offer.title_en;
  modal.classList.add('open');
  document.body.style.overflow = 'hidden';
  content.innerHTML = `
    ${offer.image_url ? `<img class="modal-img" src="${escH(offer.image_url)}" alt="${escH(title)}">` : `<div class="modal-img-ph">${FOOD_SVG}</div>`}
    <div class="modal-body">
      <div class="modal-name">${escH(title)}</div>
      <div class="modal-price">
        <span class="modal-offer-old">${Number(offer.original_price).toLocaleString('ar-SY')}</span>
        <span>${priceHTML(offer.offer_price)}</span>
        <span class="offer-discount">-${Number(offer.discount)}%</span>
      </div>
      <button type="button" class="modal-cart-btn" data-add-item="0" data-add-offer="${Number(offer.id)}" data-close-modal="1">
        ${CART_BTN_SVG} ${escH(t().add)}
      </button>
    </div>`;
}

async function openItemModal(id, offerId = null) {
  const modal = document.getElementById('item-modal');
  const content = document.getElementById('modal-content');
  modal.classList.add('open');
  document.body.style.overflow = 'hidden';
  content.innerHTML = `<div style="padding:3rem;text-align:center"><div class="spinner"></div></div>`;
  const data = await api({ action: 'item', id }).catch(() => null);
  if (!data?.success) {
    closeModal();
    return;
  }
  const item = data.data;
  ITEMS_BY_ID[Number(item.id)] = item;
  const offer = offerId ? OFFERS_BY_ID[Number(offerId)] : null;
  const name = offer ? (S.lang === 'ar' ? offer.title_ar : offer.title_en) : (S.lang === 'ar' ? item.name_ar : item.name_en);
  const desc = S.lang === 'ar' ? item.description_ar : item.description_en;
  const ingr = S.lang === 'ar' ? item.ingredients_ar : item.ingredients_en;
  const feat = S.lang === 'ar' ? item.features_ar : item.features_en;
  const imgUrl = (offer && offer.image_url) ? offer.image_url : item.image_url;

  const ingrTags = ingr ? ingr.split(/[،,]+/).filter(x => x.trim()).map(i => `<span class="modal-tag">${escH(i.trim())}</span>`).join('') : '';
  const featTags = feat ? feat.split(/[،,]+/).filter(x => x.trim()).map(f => `<span class="modal-tag">✓ ${escH(f.trim())}</span>`).join('') : '';
  const priceBlock = offer
    ? `<span class="modal-offer-old">${Number(offer.original_price).toLocaleString('ar-SY')}</span><span>${priceHTML(offer.offer_price)}</span><span class="offer-discount">-${Number(offer.discount)}%</span>`
    : priceHTML(item.price);

  content.innerHTML = `
    ${imgUrl ? `<img class="modal-img" src="${escH(imgUrl)}" alt="${escH(name)}">` : `<div class="modal-img-ph">${FOOD_SVG}</div>`}
    <div class="modal-body">
      <div class="modal-name">${escH(name)}</div>
      <div class="modal-price">${priceBlock}</div>
      ${desc ? `<div class="modal-section-title">${escH(t().desc)}</div><div class="modal-text">${escH(desc)}</div>` : ''}
      ${ingrTags ? `<div class="modal-section-title">${escH(t().ingredients)}</div><div class="modal-tags">${ingrTags}</div>` : ''}
      ${featTags ? `<div class="modal-section-title">${escH(t().features)}</div><div class="modal-tags">${featTags}</div>` : ''}
      <button type="button" class="modal-cart-btn" data-add-item="${Number(item.id)}" ${offer ? `data-add-offer="${Number(offer.id)}"` : ''} data-close-modal="1">
        ${CART_BTN_SVG} ${escH(t().add)}
      </button>
    </div>`;
}

function closeModal() {
  document.getElementById('item-modal').classList.remove('open');
  document.body.style.overflow = '';
}
function goBack() {
  document.getElementById('cat-view').style.display = 'none';
  document.getElementById('home-view').style.display = 'block';
  history.pushState({}, '', location.pathname);
  window.scrollTo(0, 0);
  loadCategories();
}
window.addEventListener('popstate', e => {
  if (e.state?.catId) showCategory(e.state.catId);
  else {
    document.getElementById('cat-view').style.display = 'none';
    document.getElementById('home-view').style.display = 'block';
  }
});
window.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

function enableSmartSlider() {
  if (_sliderBound) return;
  const slider = document.querySelector('.slider-wrap');
  if (!slider) return;
  _sliderBound = true;

  let isDown = false;
  let startX = 0;
  let scrollLeft = 0;
  let autoPlayTick = null;

  const startAutoPlay = () => {
    clearInterval(autoPlayTick);
    autoPlayTick = setInterval(() => {
      if (!slider.scrollWidth) return;
      const isRTL = document.documentElement.dir === 'rtl';
      if (isRTL) {
        slider.scrollLeft -= 1;
        if (Math.abs(slider.scrollLeft) >= (slider.scrollWidth / 2)) slider.scrollLeft = 0;
      } else {
        slider.scrollLeft += 1;
        if (slider.scrollLeft >= (slider.scrollWidth / 2)) slider.scrollLeft = 0;
      }
    }, 25);
  };
  const stopAutoPlay = () => clearInterval(autoPlayTick);

  slider.addEventListener('mousedown', e => {
    isDown = true;
    slider.style.cursor = 'grabbing';
    startX = e.pageX - slider.offsetLeft;
    scrollLeft = slider.scrollLeft;
    stopAutoPlay();
  });
  slider.addEventListener('mouseleave', () => { if (isDown) { isDown = false; slider.style.cursor = 'grab'; startAutoPlay(); } });
  slider.addEventListener('mouseup', () => { isDown = false; slider.style.cursor = 'grab'; startAutoPlay(); });
  slider.addEventListener('mousemove', e => {
    if (!isDown) return;
    e.preventDefault();
    const x = e.pageX - slider.offsetLeft;
    slider.scrollLeft = scrollLeft - (x - startX) * 2;
  });
  slider.addEventListener('touchstart', stopAutoPlay, { passive: true });
  slider.addEventListener('touchend', startAutoPlay);
  startAutoPlay();
}

async function globalSearch(query) {
  const q = query.trim();
  const clear = document.getElementById('search-clear');
  const results = document.getElementById('search-results');
  const empty = document.getElementById('search-empty');
  const cats = document.querySelector('.cats-wrap');

  clear.style.display = q ? 'block' : 'none';
  if (!q) {
    results.style.display = 'none';
    empty.style.display = 'none';
    cats.style.display = '';
    return;
  }

  if (!_allItems.length) {
    try {
      const data = await api({ action: 'all_items' });
      if (data.success) _allItems = data.data;
    } catch (e) { return; }
  }

  const lq = q.toLowerCase();
  const matched = _allItems.filter(i =>
    (i.name_ar || '').includes(q) ||
    (i.name_en || '').toLowerCase().includes(lq) ||
    (i.description_ar || '').includes(q) ||
    (i.description_en || '').toLowerCase().includes(lq)
  );

  cats.style.display = 'none';
  if (!matched.length) {
    results.style.display = 'none';
    empty.style.display = 'block';
    return;
  }
  empty.style.display = 'none';
  results.style.display = 'grid';
  results.innerHTML = matched.map(renderItemCard).join('');
}

function clearSearch(focusInput = true) {
  const input = document.getElementById('search-input');
  if (!input) return;
  input.value = '';
  globalSearch('');
  if (focusInput) input.focus();
}

// ── Order tracking ──────────────────────────────────────────
function startPolling(orderNum) {
  stopPolling();
  _activeOrderNum = orderNum;
  _pollTimer = setInterval(() => checkOrderStatus(orderNum), 8000);
  checkOrderStatus(orderNum);
}
function stopPolling() {
  if (_pollTimer) { clearInterval(_pollTimer); _pollTimer = null; }
}

async function checkOrderStatus(orderNum) {
  try {
    const res = await fetch('api/orders.php?action=status&order_num=' + encodeURIComponent(orderNum));
    const data = await res.json();
    if (!data.success) return;

    const saved = JSON.parse(localStorage.getItem('my_orders') || '[]');
    const idx = saved.findIndex(o => o.order_num === orderNum);
    if (idx !== -1) {
      saved[idx].status = data.status;
      localStorage.setItem('my_orders', JSON.stringify(saved));
    }

    const s = t().status[data.status];
    const overlay = document.getElementById('cart-overlay');
    if (s && overlay.classList.contains('open')) {
      const icon = document.getElementById('order-status-icon');
      const text = document.getElementById('order-status-text');
      if (text && text.dataset.mode === 'list') {
        renderOrderListView(saved);
      } else if (text) {
        if (icon && icon.style.display !== 'none') icon.textContent = s.icon;
        text.textContent = s.text + '  (' + orderNum + ')';
      }
    }

    if (['rejected', 'delivered'].includes(data.status)) {
      stopPolling();
      setTimeout(() => hideTrackBtn(), 120000);
    }
  } catch (e) {}
}

function initTrackBtn() {
  const saved = JSON.parse(localStorage.getItem('my_orders') || '[]');
  if (!saved.length) return;
  const active = saved.filter(o => (Date.now() - o.ts) < 7200000 && !['delivered', 'rejected'].includes(o.status || ''));
  if (active.length) showTrackBtn(active[0].order_num);
}

function showTrackBtn(orderNum) {
  const btn = document.getElementById('track-order-btn');
  const label = document.getElementById('track-order-label');
  if (!btn) return;
  if (label) label.textContent = t().track_order;
  btn.style.display = 'flex';
  _activeOrderNum = orderNum;
}
function hideTrackBtn() {
  const btn = document.getElementById('track-order-btn');
  if (btn) btn.style.display = 'none';
}

function renderOrderListView(saved) {
  const textEl = document.getElementById('order-status-text');
  textEl.dataset.mode = 'list';
  const listHtml = saved.map(o => {
    const s = t().status[o.status || 'pending'];
    const ageMin = Math.max(0, Math.round((Date.now() - o.ts) / 60000));
    const timeStr = ageMin < 60
      ? (S.lang === 'ar' ? `منذ ${ageMin} دق` : `${ageMin}m ago`)
      : (S.lang === 'ar' ? `منذ ${Math.round(ageMin / 60)} س` : `${Math.round(ageMin / 60)}h ago`);
    return `<div style="background:rgba(0,0,0,.3);border:1px solid rgba(212,175,55,.2);border-radius:12px;padding:12px 14px;text-align:${S.lang === 'ar' ? 'right' : 'left'}">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
        <span style="color:#d4af37;font-weight:800;font-size:13px">${escH(o.order_num)}</span>
        <span style="font-size:11px;color:rgba(200,170,100,.4)">${escH(timeStr)}</span>
      </div>
      <div style="display:flex;align-items:center;gap:8px">
        <span style="font-size:24px">${escH(s?.icon || '⏳')}</span>
        <span style="font-size:13px;color:#fff;line-height:1.4">${escH(s?.text || '')}</span>
      </div>
    </div>`;
  }).join('');

  textEl.innerHTML = `<div style="width:100%;font-family:'Cairo',sans-serif">
    <div style="font-size:15px;font-weight:700;color:#d4af37;margin-bottom:12px;text-align:center">
      ${escH(t().your_orders)} (${saved.length})
    </div>
    <div style="display:flex;flex-direction:column;gap:8px">${listHtml}</div>
  </div>`;
}

function openTrackOrder() {
  const saved = JSON.parse(localStorage.getItem('my_orders') || '[]');
  if (!saved.length) return;
  document.getElementById('cart-form').style.display = 'none';
  const statusDiv = document.getElementById('order-status');
  statusDiv.style.display = 'flex';
  statusDiv.style.flexDirection = 'column';
  statusDiv.style.gap = '10px';
  statusDiv.style.padding = '1rem';
  statusDiv.style.overflowY = 'auto';

  document.getElementById('order-status-icon').style.display = 'none';
  renderOrderListView(saved);
  document.getElementById('cart-overlay').classList.add('open');
  document.body.style.overflow = 'hidden';

  const active = saved.find(o => !['delivered', 'rejected'].includes(o.status || ''));
  if (active) startPolling(active.order_num);
}

// ── Cart & Checkout ─────────────────────────────────────────
function toast(msg, type = 'ok') {
  const el = document.getElementById('toast');
  if (!el) return;
  el.textContent = msg;
  el.style.borderColor = type === 'err' ? '#e57373' : '';
  el.classList.add('show');
  clearTimeout(window.__toastTimer);
  window.__toastTimer = setTimeout(() => el.classList.remove('show'), 2500);
}

function selectOrderType(type) {
  ORDER_TYPE = type;
  document.querySelectorAll('#order-type-tabs .order-type-tab').forEach(el => {
    el.classList.toggle('active', el.dataset.type === type);
  });
  document.getElementById('order-table').classList.toggle('show', type === 'dine_in');
  document.getElementById('order-address').classList.toggle('show', type === 'delivery');
  document.getElementById('delivery-map-wrap').classList.toggle('show', type === 'delivery');
  if (type === 'delivery') initDeliveryMap();
}

function initDeliveryMap() {
  if (typeof L === 'undefined') {
    const h = document.getElementById('loc-hint');
    h.textContent = t().map_fail;
    h.className = 'loc-hint err';
    return;
  }
  if (!MAP) {
    MAP = L.map('delivery-map').setView([34.8, 38.99], 6);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19, attribution: '&copy; OpenStreetMap',
    }).addTo(MAP);
    MAP.on('click', e => setLoc(e.latlng.lat, e.latlng.lng, false));
  }
  updateLocHint();
  setTimeout(() => MAP.invalidateSize(), 60);
}

function setLoc(lat, lng, zoomIn) {
  DELIVERY_LOC = { lat: +lat.toFixed(6), lng: +lng.toFixed(6) };
  if (!MARKER) {
    MARKER = L.marker([lat, lng], { draggable: true }).addTo(MAP);
    MARKER.on('dragend', () => {
      const p = MARKER.getLatLng();
      DELIVERY_LOC = { lat: +p.lat.toFixed(6), lng: +p.lng.toFixed(6) };
      updateLocHint();
    });
  } else {
    MARKER.setLatLng([lat, lng]);
  }
  if (zoomIn) MAP.setView([lat, lng], 17);
  updateLocHint();
}

function updateLocHint() {
  const h = document.getElementById('loc-hint');
  if (!h || typeof L === 'undefined') return;
  h.textContent = DELIVERY_LOC ? t().loc_set : t().loc_hint;
  h.className = 'loc-hint' + (DELIVERY_LOC ? ' ok' : '');
}

function useMyLocation() {
  if (!navigator.geolocation) { toast(t().loc_unavailable, 'err'); return; }
  initDeliveryMap();
  if (!MAP) return;
  const btn = document.getElementById('loc-btn');
  btn.disabled = true;
  navigator.geolocation.getCurrentPosition(
    pos => { btn.disabled = false; setLoc(pos.coords.latitude, pos.coords.longitude, true); },
    err => { btn.disabled = false; toast(err.code === 1 ? t().loc_denied : t().loc_unavailable, 'err'); },
    { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
  );
}

function setCodeMsg(text, kind) {
  const m = document.getElementById('code-msg');
  m.textContent = text || '';
  m.className = 'code-msg' + (kind ? ' ' + kind : '');
}

function clearCode() {
  APPLIED_CODE = null;
  setCodeMsg('');
  updateTotals();
}

function cartPayloadItems() {
  return CART.map(i => (i.offer_id ? { id: i.id, offer_id: i.offer_id, qty: i.qty } : { id: i.id, qty: i.qty }));
}

async function applyCode() {
  const input = document.getElementById('order-code');
  const code = input.value.trim();
  if (!code) { clearCode(); return false; }
  if (!CART.length) return false;
  const btn = document.getElementById('code-apply-btn');
  btn.disabled = true;
  let ok = false;
  try {
    const res = await fetch('api/orders.php?action=check_code', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ code, items: cartPayloadItems() }),
    });
    const d = await res.json();
    if (d.success) {
      APPLIED_CODE = { code: d.code, percent: d.percent };
      input.value = d.code;
      setCodeMsg(t().code_ok(d.percent), 'ok');
      ok = true;
    } else {
      APPLIED_CODE = null;
      setCodeMsg(d.message || t().order_err, 'err');
    }
  } catch (e) {
    APPLIED_CODE = null;
    setCodeMsg(t().conn_err, 'err');
  }
  btn.disabled = false;
  updateTotals();
  return ok;
}

function scheduleCodeRecheck() {
  clearTimeout(_recheckTimer);
  _recheckTimer = setTimeout(() => applyCode(), 400);
}

function updateTotals() {
  const sub = cartTotal();
  const disc = APPLIED_CODE ? Math.round(sub * APPLIED_CODE.percent / 100) : 0;
  const box = document.getElementById('cart-discount-lines');
  if (APPLIED_CODE && CART.length) {
    box.style.display = 'block';
    box.innerHTML = `<div class="cdl-row"><span>${escH(t().subtotal)}</span><span>${escH(fmtMoney(sub))}</span></div>`
      + `<div class="cdl-row cdl-disc"><span>🏷️ ${escH(APPLIED_CODE.code)} (-${Number(APPLIED_CODE.percent)}%)</span><span>-${escH(fmtMoney(disc))}</span></div>`;
  } else {
    box.style.display = 'none';
    box.innerHTML = '';
  }
  const disp = document.getElementById('cart-total-display');
  if (disp) disp.textContent = fmtMoney(Math.max(0, sub - disc));
}

function addToCart(entry) {
  const key = entry.offer_id ? `offer:${entry.offer_id}` : `item:${entry.id}`;
  const existing = CART.find(i => i.key === key);
  if (existing) {
    existing.qty = Math.min(20, existing.qty + 1);
  } else {
    CART.push({
      key,
      id: entry.id || null,
      offer_id: entry.offer_id || null,
      name: entry.name,
      price: Number(entry.price),
      qty: 1,
    });
  }
  updateCartBar();
  showCartToast(entry.name);
}

function removeFromCart(key) {
  CART = CART.filter(i => i.key !== key);
  if (!CART.length) clearCode();
  updateCartBar();
  renderCartItems();
}

function changeQty(key, delta) {
  const item = CART.find(i => i.key === key);
  if (!item) return;
  item.qty += delta;
  if (item.qty <= 0) {
    removeFromCart(key);
    return;
  }
  item.qty = Math.min(20, item.qty);
  updateCartBar();
  renderCartItems();
}

function cartTotal() {
  return CART.reduce((s, i) => s + i.price * i.qty, 0);
}

function updateCartBar() {
  const bar = document.getElementById('cart-bar');
  if (!bar) return;
  const count = CART.reduce((s, i) => s + i.qty, 0);
  document.getElementById('cart-bar-count').textContent = count;
  document.getElementById('cart-bar-total').textContent = fmtMoney(cartTotal());
  bar.style.display = CART.length ? 'flex' : 'none';
}

function showCartToast(name) {
  const el = document.createElement('div');
  el.className = 'cart-toast';
  el.textContent = `${t().added} ${name}`;
  document.body.appendChild(el);
  requestAnimationFrame(() => el.classList.add('show'));
  setTimeout(() => { el.classList.remove('show'); setTimeout(() => el.remove(), 400); }, 2000);
}

function renderCartItems() {
  const list = document.getElementById('cart-items-list');
  if (!CART.length) {
    list.innerHTML = `<div class="cart-empty">${escH(t().cart_empty)}</div>`;
    if (APPLIED_CODE) clearCode();
    else updateTotals();
    return;
  }
  list.innerHTML = CART.map(item => `
    <div class="cart-item">
      <div class="cart-item-name">${escH(item.name)}</div>
      <div class="cart-item-controls">
        <button type="button" class="qty-btn" data-cart-key="${escH(item.key)}" data-delta="-1">−</button>
        <span class="qty-num">${Number(item.qty)}</span>
        <button type="button" class="qty-btn" data-cart-key="${escH(item.key)}" data-delta="1">+</button>
        <span class="cart-item-price">${escH(fmtMoney(item.price * item.qty))}</span>
        <button type="button" class="cart-item-remove" data-cart-remove="${escH(item.key)}">🗑</button>
      </div>
    </div>`).join('');
  updateTotals();
  if (APPLIED_CODE) scheduleCodeRecheck();
}

function openCartModal() {
  renderCartItems();
  const savedOrders = JSON.parse(localStorage.getItem('my_orders') || '[]');
  const lastOrder = savedOrders[0];
  const isPending = lastOrder && (Date.now() - lastOrder.ts) < 3600000;
  const textEl = document.getElementById('order-status-text');
  if (isPending && CART.length === 0) {
    document.getElementById('cart-form').style.display = 'none';
    document.getElementById('order-status').style.display = 'flex';
    const savedStatus = lastOrder.status || 'pending';
    const statusObj = t().status[savedStatus] || t().status.pending;
    document.getElementById('order-status-icon').style.display = '';
    document.getElementById('order-status-icon').textContent = statusObj.icon;
    textEl.dataset.mode = 'single';
    textEl.textContent = statusObj.text + '  (' + lastOrder.order_num + ')';
    startPolling(lastOrder.order_num);
  } else {
    document.getElementById('order-status').style.display = 'none';
    document.getElementById('order-status-icon').style.display = '';
    textEl.dataset.mode = 'single';
    document.getElementById('cart-form').style.display = 'block';
  }
  document.getElementById('cart-overlay').classList.add('open');
  document.body.style.overflow = 'hidden';
  if (MAP && ORDER_TYPE === 'delivery') setTimeout(() => MAP.invalidateSize(), 100);
}

function closeCartModal() {
  document.getElementById('cart-overlay').classList.remove('open');
  document.body.style.overflow = '';
}

async function submitOrder() {
  if (!CART.length) return;

  const name = document.getElementById('order-name').value.trim();
  const phone = document.getElementById('order-phone').value.trim();
  const notes = document.getElementById('order-notes').value.trim();
  const tableNumber = document.getElementById('order-table').value.trim();
  const deliveryAddress = document.getElementById('order-address').value.trim();

  if (!phone) { toast(t().phone_required, 'err'); return; }
  if (!name) {
    const ne = document.getElementById('order-name');
    ne.focus();
    ne.style.borderColor = '#e57373';
    setTimeout(() => { ne.style.borderColor = ''; }, 2000);
    return;
  }
  if (ORDER_TYPE === 'dine_in' && !tableNumber) {
    toast(t().table_required, 'err');
    document.getElementById('order-table').focus();
    return;
  }
  if (ORDER_TYPE === 'delivery' && !deliveryAddress) {
    toast(t().address_required, 'err');
    document.getElementById('order-address').focus();
    return;
  }
  if (ORDER_TYPE === 'delivery' && !DELIVERY_LOC) {
    toast(t().loc_required, 'err');
    document.getElementById('delivery-map-wrap').scrollIntoView({ block: 'center', behavior: 'smooth' });
    return;
  }

  const typedCode = document.getElementById('order-code').value.trim();
  if (typedCode && (!APPLIED_CODE || APPLIED_CODE.code.toLowerCase() !== typedCode.toLowerCase())) {
    const applied = await applyCode();
    if (applied) toast(t().code_confirm);
    return;
  }

  const btn = document.getElementById('cart-submit-btn');
  btn.disabled = true;
  const sbt = document.getElementById('submit-btn-text');
  if (sbt) sbt.textContent = t().sending;

  const textEl = document.getElementById('order-status-text');
  textEl.dataset.mode = 'single';

  try {
    const res = await fetch('api/orders.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        customer_name: name,
        customer_phone: phone,
        notes,
        items: cartPayloadItems(),
        order_type: ORDER_TYPE,
        table_number: ORDER_TYPE === 'dine_in' ? tableNumber : '',
        delivery_address: ORDER_TYPE === 'delivery' ? deliveryAddress : '',
        latitude: ORDER_TYPE === 'delivery' ? DELIVERY_LOC.lat : null,
        longitude: ORDER_TYPE === 'delivery' ? DELIVERY_LOC.lng : null,
        discount_code: APPLIED_CODE ? APPLIED_CODE.code : '',
      }),
    });
    const data = await res.json();

    if (!data.success && data.field) {
      toast(data.message || t().order_err, 'err');
      if (data.field === 'discount_code') {
        setCodeMsg(data.message, 'err');
        APPLIED_CODE = null;
        updateTotals();
      }
      btn.disabled = false;
      if (sbt) sbt.textContent = t().send_order;
      return;
    }

    document.getElementById('cart-form').style.display = 'none';
    document.getElementById('order-status').style.display = 'flex';
    document.getElementById('order-status-icon').style.display = '';

    if (data.success) {
      document.getElementById('order-status-icon').textContent = '⏳';
      textEl.textContent = t().order_ok + '  (' + data.order_num + ')';
      const savedOrders = JSON.parse(localStorage.getItem('my_orders') || '[]');
      savedOrders.unshift({ order_num: data.order_num, ts: Date.now(), status: 'pending' });
      localStorage.setItem('my_orders', JSON.stringify(savedOrders.slice(0, 10)));
      CART = [];
      updateCartBar();
      document.getElementById('order-table').value = '';
      document.getElementById('order-address').value = '';
      document.getElementById('order-code').value = '';
      clearCode();
      DELIVERY_LOC = null;
      if (MARKER && MAP) { MAP.removeLayer(MARKER); MARKER = null; }
      updateLocHint();
      showTrackBtn(data.order_num);
      startPolling(data.order_num);
    } else {
      document.getElementById('order-status-icon').textContent = '❌';
      textEl.textContent = data.message || t().order_err;
    }
  } catch (e) {
    document.getElementById('cart-form').style.display = 'none';
    document.getElementById('order-status').style.display = 'flex';
    document.getElementById('order-status-icon').style.display = '';
    document.getElementById('order-status-icon').textContent = '❌';
    textEl.textContent = t().conn_err;
  }

  btn.disabled = false;
  if (sbt) sbt.textContent = t().send_order;
}
