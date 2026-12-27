const STATE = { cats: [], items: [], offers: [], codes: [], links: [], section: 'dashboard' };
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const getCsrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

document.addEventListener('DOMContentLoaded', () => {
  loadStats();
  bindDelegatedActions();
});

function bindDelegatedActions() {
  document.addEventListener('click', e => {
    const btn = e.target.closest('[data-act]');
    if (!btn) return;
    const id = parseInt(btn.dataset.id, 10);
    const act = btn.dataset.act;
    if (act === 'edit-cat') editCat(id);
    else if (act === 'del-cat') delCat(id);
    else if (act === 'edit-item') editItem(id);
    else if (act === 'del-item') delItem(id);
    else if (act === 'edit-offer') editOffer(id);
    else if (act === 'del-offer') delOffer(id);
    else if (act === 'edit-code') editCode(id);
    else if (act === 'del-code') delCode(id);
    else if (act === 'edit-link') editLink(id);
    else if (act === 'del-link') delLink(id);
  });
}

// ── NAV ──────────────────────────────────────────────────────
function showSec(name, btn) {
  document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
  document.querySelectorAll('.nav-tab').forEach(b => b.classList.remove('active'));
  document.getElementById('sec-' + name).classList.add('active');
  btn.classList.add('active');
  STATE.section = name;
  if (name === 'dashboard') loadStats();
  else if (name === 'cats') loadCats();
  else if (name === 'items') loadItems();
  else if (name === 'offers') loadOffers();
  else if (name === 'codes') loadCodes();
  else if (name === 'orders') loadOrders();
  else if (name === 'links') loadLinks();
}

// ── ADMIN API ────────────────────────────────────────────────
async function adm(params, files = null) {
  const fd = new FormData();
  Object.entries(params).forEach(([k, v]) => fd.append(k, v));
  if (files) Object.entries(files).forEach(([k, f]) => { if (f) fd.append(k, f); });
  const r = await fetch('../api/admin.php', {
    method: 'POST',
    headers: { 'X-CSRF-Token': getCsrf() },
    body: fd,
  });
  if (r.status === 401) { window.location.href = 'login.php'; return { success: false }; }
  return r.json();
}

async function admGet(params) {
  const r = await fetch('../api/admin.php?' + new URLSearchParams(params));
  if (r.status === 401) { window.location.href = 'login.php'; return { success: false }; }
  return r.json();
}

// بعد الحفظ/الحذف: نحدّث القائمة دون مسحها (بدون "جاري التحميل") ونُبقي موضع التمرير،
// ليعدّل المستخدم عدة وجبات متتالية دون أن تقفز الصفحة إلى الأعلى.
async function refreshKeepScroll(loader) {
  const y = window.scrollY;
  await loader(true);
  window.scrollTo(0, y);
}

// ── TOAST & MODAL ────────────────────────────────────────────
function toast(msg, type = '') {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.className = 'toast ' + type;
  setTimeout(() => t.classList.add('show'), 10);
  setTimeout(() => t.classList.remove('show'), 3000);
}
function openMod(id) { document.getElementById(id).classList.add('open'); }
function closeMod(id) { document.getElementById(id).classList.remove('open'); }

function previewImg(input, previewId, placeholderId) {
  if (!input.files[0]) return;
  const url = URL.createObjectURL(input.files[0]);
  const prev = document.getElementById(previewId);
  prev.onload = () => URL.revokeObjectURL(url);
  prev.src = url;
  prev.style.display = 'block';
  document.getElementById(placeholderId).style.display = 'none';
}
function resetImgPreview(previewId, placeholderId) {
  const prev = document.getElementById(previewId);
  prev.style.display = 'none';
  prev.src = '';
  document.getElementById(placeholderId).style.display = 'flex';
}

// ── STATS ────────────────────────────────────────────────────
async function loadStats() {
  const [cres, ires, ores] = await Promise.all([
    admGet({ action: 'get_categories' }),
    admGet({ action: 'get_items' }),
    admGet({ action: 'get_offers' }),
  ]);
  const catCount = cres.data?.length || 0;
  const itemCount = ires.data?.length || 0;
  const offerCount = ores.data?.length || 0;
  const activeOffers = ores.data?.filter(o => o.is_active == 1).length || 0;
  document.getElementById('stats').innerHTML = `
    <div class="stat"><div class="stat-n">${catCount}</div><div class="stat-l">الفئات</div></div>
    <div class="stat"><div class="stat-n">${itemCount}</div><div class="stat-l">الوجبات</div></div>
    <div class="stat"><div class="stat-n">${offerCount}</div><div class="stat-l">العروض</div></div>
    <div class="stat"><div class="stat-n">${activeOffers}</div><div class="stat-l">عروض نشطة</div></div>
  `;
}

// ── CATEGORIES ───────────────────────────────────────────────
async function loadCats(silent = false) {
  const grid = document.getElementById('cats-cards');
  if (!silent) grid.innerHTML = `<div class="orders-empty">⏳ جاري التحميل...</div>`;
  const res = await admGet({ action: 'get_categories' });
  STATE.cats = res.data || [];
  if (!STATE.cats.length) { grid.innerHTML = `<div class="orders-empty">لا توجد فئات</div>`; return; }
  grid.innerHTML = STATE.cats.map(c => `
    <div class="mgmt-card">
      <div class="mgmt-card-head">
        <div class="mgmt-card-thumb-placeholder">${esc(c.icon)}</div>
        <div>
          <div class="mgmt-card-title">${esc(c.name_ar)}</div>
          <div class="mgmt-card-sub">${esc(c.name_en)}</div>
        </div>
      </div>
      <div class="mgmt-card-body">🍽️ <span>${Number(c.item_count || 0)}</span> وجبة</div>
      <div class="mgmt-card-foot">
        <span class="badge badge-${c.is_active == 1 ? 'on' : 'off'}">${c.is_active == 1 ? 'نشط' : 'مخفي'}</span>
        <div class="act">
          <button type="button" class="btn-e" data-act="edit-cat" data-id="${Number(c.id)}">✏️ تعديل</button>
          <button type="button" class="btn-d" data-act="del-cat" data-id="${Number(c.id)}">🗑</button>
        </div>
      </div>
    </div>
  `).join('');
}

function openCatModal(cat = null) {
  document.getElementById('cat-mod-title').textContent = cat ? 'تعديل الفئة' : 'إضافة فئة';
  document.getElementById('cm-id').value = cat?.id || '';
  document.getElementById('cm-ar').value = cat?.name_ar || '';
  document.getElementById('cm-en').value = cat?.name_en || '';
  document.getElementById('cm-dar').value = cat?.description_ar || '';
  document.getElementById('cm-den').value = cat?.description_en || '';
  document.getElementById('cm-icon').value = cat?.icon || '🍽️';
  document.getElementById('cm-active').value = cat?.is_active ?? 1;
  openMod('cat-modal');
}
function editCat(id) { openCatModal(STATE.cats.find(c => c.id == id)); }

async function saveCat() {
  const id = document.getElementById('cm-id').value;
  const params = {
    action: id ? 'update_category' : 'add_category',
    name_ar: document.getElementById('cm-ar').value.trim(),
    name_en: document.getElementById('cm-en').value.trim(),
    description_ar: document.getElementById('cm-dar').value.trim(),
    description_en: document.getElementById('cm-den').value.trim(),
    icon: document.getElementById('cm-icon').value.trim() || '🍽️',
    is_active: document.getElementById('cm-active').value,
  };
  if (id) params.id = id;
  if (!params.name_ar || !params.name_en) { toast('يرجى إدخال الاسم', 'err'); return; }
  const btn = document.getElementById('cm-save'); btn.disabled = true;
  const res = await adm(params); btn.disabled = false;
  if (res.success) { toast('تم الحفظ ✓'); closeMod('cat-modal'); refreshKeepScroll(loadCats); loadStats(); }
  else toast(res.message || 'خطأ', 'err');
}

async function delCat(id) {
  const c = STATE.cats.find(x => x.id == id);
  if (!confirm(`حذف فئة "${c ? c.name_ar : ''}"؟\nسيتم حذف جميع الوجبات داخلها.`)) return;
  const res = await adm({ action: 'delete_category', id });
  if (res.success) { toast('تم الحذف'); refreshKeepScroll(loadCats); loadStats(); }
  else toast(res.message || 'خطأ', 'err');
}

// ── ITEMS ────────────────────────────────────────────────────
async function loadItems(silent = false) {
  const grid = document.getElementById('items-cards');
  const filter = document.getElementById('item-filter');
  if (!silent) grid.innerHTML = `<div class="orders-empty">⏳ جاري التحميل...</div>`;
  if (STATE.cats.length === 0) { const cr = await admGet({ action: 'get_categories' }); STATE.cats = cr.data || []; }
  const cur = filter.value;
  filter.innerHTML = `<option value="">كل الفئات</option>` + STATE.cats.map(c => `<option value="${Number(c.id)}" ${cur == c.id ? 'selected' : ''}>${esc(c.name_ar)}</option>`).join('');
  const params = { action: 'get_items' };
  if (filter.value) params.category_id = filter.value;
  const res = await admGet(params);
  STATE.items = res.data || [];
  if (!STATE.items.length) { grid.innerHTML = `<div class="orders-empty">لا توجد وجبات</div>`; return; }
  grid.innerHTML = STATE.items.map(item => `
    <div class="mgmt-card">
      <div class="mgmt-card-head">
        ${item.image_url
          ? `<img class="mgmt-card-thumb" src="../${esc(item.image_url)}" alt="">`
          : `<div class="mgmt-card-thumb-placeholder">${esc(STATE.cats.find(c => c.id == item.category_id)?.icon || '🍽️')}</div>`}
        <div>
          <div class="mgmt-card-title">${esc(item.name_ar)}</div>
          <div class="mgmt-card-sub">${esc(item.name_en)}</div>
        </div>
      </div>
      <div class="mgmt-card-body">
        💰 <span>${Number(item.price).toLocaleString('ar-SY')} ل.س</span>
        &nbsp;|&nbsp; 📂 ${esc(item.cat_name_ar || '')}
      </div>
      <div class="mgmt-card-foot">
        <span class="badge badge-${item.is_active == 1 ? 'on' : 'off'}">${item.is_active == 1 ? 'نشط' : 'مخفي'}</span>
        <div class="act">
          <button type="button" class="btn-e" data-act="edit-item" data-id="${Number(item.id)}">✏️ تعديل</button>
          <button type="button" class="btn-d" data-act="del-item" data-id="${Number(item.id)}">🗑</button>
        </div>
      </div>
    </div>
  `).join('');
}

async function openItemModal(item = null) {
  if (STATE.cats.length === 0) { const cr = await admGet({ action: 'get_categories' }); STATE.cats = cr.data || []; }
  document.getElementById('im-title').textContent = item ? 'تعديل الوجبة' : 'إضافة وجبة';
  document.getElementById('im-id').value = item?.id || '';
  document.getElementById('im-ar').value = item?.name_ar || '';
  document.getElementById('im-en').value = item?.name_en || '';
  document.getElementById('im-price').value = item?.price || '';
  document.getElementById('im-dar').value = item?.description_ar || '';
  document.getElementById('im-den').value = item?.description_en || '';
  document.getElementById('im-ingr-ar').value = item?.ingredients_ar || '';
  document.getElementById('im-ingr-en').value = item?.ingredients_en || '';
  document.getElementById('im-feat-ar').value = item?.features_ar || '';
  document.getElementById('im-feat-en').value = item?.features_en || '';
  document.getElementById('im-active').value = item?.is_active ?? 1;
  document.getElementById('im-cat').innerHTML = STATE.cats.map(c => `<option value="${Number(c.id)}" ${item?.category_id == c.id ? 'selected' : ''}>${esc(c.name_ar)}</option>`).join('');
  document.getElementById('im-file').value = '';
  if (item?.image_url) {
    document.getElementById('im-preview').src = '../' + item.image_url;
    document.getElementById('im-preview').style.display = 'block';
    document.getElementById('im-placeholder').style.display = 'none';
  } else {
    resetImgPreview('im-preview', 'im-placeholder');
  }
  openMod('item-modal');
}
async function editItem(id) {
  const res = await admGet({ action: 'get_item', id });
  openItemModal(res.data);
}
async function saveItem() {
  const id = document.getElementById('im-id').value;
  const params = {
    action: id ? 'update_item' : 'add_item',
    name_ar: document.getElementById('im-ar').value.trim(),
    name_en: document.getElementById('im-en').value.trim(),
    description_ar: document.getElementById('im-dar').value.trim(),
    description_en: document.getElementById('im-den').value.trim(),
    ingredients_ar: document.getElementById('im-ingr-ar').value.trim(),
    ingredients_en: document.getElementById('im-ingr-en').value.trim(),
    features_ar: document.getElementById('im-feat-ar').value.trim(),
    features_en: document.getElementById('im-feat-en').value.trim(),
    price: document.getElementById('im-price').value,
    is_active: document.getElementById('im-active').value,
    category_id: document.getElementById('im-cat').value,
  };
  if (id) params.id = id;
  if (!params.name_ar || !params.name_en || !params.price) { toast('يرجى ملء الحقول المطلوبة *', 'err'); return; }
  const imgFile = document.getElementById('im-file').files[0];
  const btn = document.getElementById('im-save'); btn.disabled = true; btn.textContent = 'جاري الرفع...';
  const res = await adm(params, imgFile ? { image: imgFile } : null);
  btn.disabled = false; btn.textContent = 'حفظ الوجبة';
  if (res.success) { toast('تم الحفظ ✓'); closeMod('item-modal'); refreshKeepScroll(loadItems); loadStats(); }
  else toast(res.message || 'خطأ', 'err');
}
async function delItem(id) {
  const it = STATE.items.find(x => x.id == id);
  if (!confirm(`حذف "${it ? it.name_ar : ''}"؟`)) return;
  const res = await adm({ action: 'delete_item', id });
  if (res.success) { toast('تم الحذف'); refreshKeepScroll(loadItems); loadStats(); }
  else toast(res.message || 'خطأ', 'err');
}

// ── OFFERS ───────────────────────────────────────────────────
async function loadOffers(silent = false) {
  const grid = document.getElementById('offers-cards');
  if (!silent) grid.innerHTML = `<div class="orders-empty">⏳ جاري التحميل...</div>`;
  const res = await admGet({ action: 'get_offers' });
  STATE.offers = res.data || [];
  if (!STATE.offers.length) { grid.innerHTML = `<div class="orders-empty">لا توجد عروض</div>`; return; }
  grid.innerHTML = STATE.offers.map(o => `
    <div class="mgmt-card">
      <div class="mgmt-card-head">
        ${o.image_url
          ? `<img class="mgmt-card-thumb" src="../${esc(o.image_url)}" alt="">`
          : `<div class="mgmt-card-thumb-placeholder">🔥</div>`}
        <div>
          <div class="mgmt-card-title">${esc(o.title_ar)}</div>
          <div class="mgmt-card-sub">${esc(o.title_en)}</div>
        </div>
      </div>
      <div class="mgmt-card-body">
        <span style="text-decoration:line-through;color:rgba(200,170,100,.35);font-size:12px">${Number(o.original_price).toLocaleString('ar-SY')} ل.س</span>
        &nbsp;→&nbsp; <span>${Number(o.offer_price).toLocaleString('ar-SY')} ل.س</span>
        &nbsp;&nbsp;<span style="color:#e74c3c">-${Number(o.discount)}%</span>
      </div>
      <div class="mgmt-card-foot">
        <span class="badge badge-${o.is_active == 1 ? 'on' : 'off'}">${o.is_active == 1 ? 'نشط' : 'مخفي'}</span>
        <div class="act">
          <button type="button" class="btn-e" data-act="edit-offer" data-id="${Number(o.id)}">✏️ تعديل</button>
          <button type="button" class="btn-d" data-act="del-offer" data-id="${Number(o.id)}">🗑</button>
        </div>
      </div>
    </div>
  `).join('');
}

async function openOfferModal(offer = null) {
  if (STATE.cats.length === 0) { const cr = await admGet({ action: 'get_categories' }); STATE.cats = cr.data || []; }
  const allItems = await admGet({ action: 'get_items' });
  STATE.items = allItems.data || [];
  document.getElementById('om-title').textContent = offer ? 'تعديل العرض' : 'إضافة عرض';
  document.getElementById('om-id').value = offer?.id || '';
  document.getElementById('om-ar').value = offer?.title_ar || '';
  document.getElementById('om-en').value = offer?.title_en || '';
  document.getElementById('om-orig').value = offer?.original_price || '';
  document.getElementById('om-offer').value = offer?.offer_price || '';
  document.getElementById('om-active').value = offer?.is_active ?? 1;
  document.getElementById('om-item').innerHTML = `<option value="">-- اختر وجبة --</option>`
    + STATE.items.map(i => `<option value="${Number(i.id)}" ${offer?.item_id == i.id ? 'selected' : ''}>${esc(i.name_ar)}</option>`).join('');
  document.getElementById('om-file').value = '';
  if (offer?.image_url) {
    document.getElementById('om-preview').src = '../' + offer.image_url;
    document.getElementById('om-preview').style.display = 'block';
    document.getElementById('om-placeholder').style.display = 'none';
  } else {
    resetImgPreview('om-preview', 'om-placeholder');
  }
  calcDiscount();
  openMod('offer-modal');
}
function calcDiscount() {
  const orig = parseFloat(document.getElementById('om-orig').value);
  const off = parseFloat(document.getElementById('om-offer').value);
  const prev = document.getElementById('discount-preview');
  if (orig > 0 && off >= 0 && off < orig) {
    document.getElementById('discount-val').textContent = Math.round((1 - off / orig) * 100) + '%';
    prev.style.display = 'block';
  } else {
    prev.style.display = 'none';
  }
}
async function editOffer(id) {
  const res = await admGet({ action: 'get_offers' });
  const offer = (res.data || []).find(o => o.id == id);
  openOfferModal(offer);
}
async function saveOffer() {
  const id = document.getElementById('om-id').value;
  const params = {
    action: id ? 'update_offer' : 'add_offer',
    title_ar: document.getElementById('om-ar').value.trim(),
    title_en: document.getElementById('om-en').value.trim(),
    original_price: document.getElementById('om-orig').value,
    offer_price: document.getElementById('om-offer').value,
    item_id: document.getElementById('om-item').value,
    is_active: document.getElementById('om-active').value,
  };
  if (id) params.id = id;
  if (!params.title_ar || !params.title_en || !params.original_price || params.offer_price === '') {
    toast('يرجى ملء الحقول المطلوبة *', 'err');
    return;
  }
  const imgFile = document.getElementById('om-file').files[0];
  const btn = document.getElementById('om-save'); btn.disabled = true; btn.textContent = 'جاري الحفظ...';
  const res = await adm(params, imgFile ? { image: imgFile } : null);
  btn.disabled = false; btn.textContent = 'حفظ العرض';
  if (res.success) { toast('تم الحفظ ✓'); closeMod('offer-modal'); refreshKeepScroll(loadOffers); loadStats(); }
  else toast(res.message || 'خطأ', 'err');
}
async function delOffer(id) {
  const o = STATE.offers.find(x => x.id == id);
  if (!confirm(`حذف عرض "${o ? o.title_ar : ''}"؟`)) return;
  const res = await adm({ action: 'delete_offer', id });
  if (res.success) { toast('تم الحذف'); refreshKeepScroll(loadOffers); loadStats(); }
  else toast(res.message || 'خطأ', 'err');
}

// ── DISCOUNT CODES ───────────────────────────────────────────
async function loadCodes(silent = false) {
  const grid = document.getElementById('codes-cards');
  if (!silent) grid.innerHTML = `<div class="orders-empty">⏳ جاري التحميل...</div>`;
  const res = await admGet({ action: 'get_codes' });
  STATE.codes = res.data || [];
  if (!STATE.codes.length) { grid.innerHTML = `<div class="orders-empty">لا توجد أكواد حسم</div>`; return; }
  const today = new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Damascus' });
  grid.innerHTML = STATE.codes.map(c => {
    const expired = c.expires_at && today > c.expires_at;
    const exhausted = c.max_uses !== null && Number(c.used_count) >= Number(c.max_uses);
    let badge = ['on', 'نشط'];
    if (Number(c.is_active) !== 1) badge = ['off', 'موقوف'];
    else if (expired) badge = ['warn', 'منتهي'];
    else if (exhausted) badge = ['warn', 'مُستنفد'];
    const uses = `${Number(c.used_count)} / ${c.max_uses === null ? '∞' : Number(c.max_uses)}`;
    return `<div class="mgmt-card">
      <div class="mgmt-card-head"><div>
        <div class="code-big">${esc(c.code)}</div>
        <div class="mgmt-card-sub">خصم <span style="color:#e74c3c">${Number(c.percent)}%</span></div>
      </div></div>
      <div class="mgmt-card-body">
        الاستخدام: <span>${uses}</span><br>
        ينتهي: <span>${c.expires_at ? esc(c.expires_at) : 'بدون تاريخ'}</span><br>
        الحد الأدنى: <span>${Number(c.min_order) > 0 ? Number(c.min_order).toLocaleString('ar-SY') + ' ل.س' : 'بدون حد'}</span>
      </div>
      <div class="mgmt-card-foot">
        <span class="badge badge-${badge[0]}">${badge[1]}</span>
        <div class="act">
          <button type="button" class="btn-e" data-act="edit-code" data-id="${Number(c.id)}">✏️ تعديل</button>
          <button type="button" class="btn-d" data-act="del-code" data-id="${Number(c.id)}">🗑</button>
        </div>
      </div>
    </div>`;
  }).join('');
}

function openCodeModal(c = null) {
  document.getElementById('cdm-title').textContent = c ? 'تعديل كود الحسم' : 'إضافة كود حسم';
  document.getElementById('cdm-id').value = c?.id ?? '';
  document.getElementById('cdm-code').value = c?.code ?? '';
  document.getElementById('cdm-percent').value = c?.percent ?? '';
  document.getElementById('cdm-expires').value = c?.expires_at ?? '';
  document.getElementById('cdm-max').value = c?.max_uses ?? '';
  document.getElementById('cdm-min').value = Number(c?.min_order) > 0 ? c.min_order : '';
  document.getElementById('cdm-active').value = c?.is_active ?? 1;
  openMod('code-modal');
}
function editCode(id) { openCodeModal(STATE.codes.find(c => c.id == id)); }

async function saveCode() {
  const id = document.getElementById('cdm-id').value;
  const params = {
    action: id ? 'update_code' : 'add_code',
    code: document.getElementById('cdm-code').value.trim(),
    percent: document.getElementById('cdm-percent').value,
    expires_at: document.getElementById('cdm-expires').value,
    max_uses: document.getElementById('cdm-max').value,
    min_order: document.getElementById('cdm-min').value || 0,
    is_active: document.getElementById('cdm-active').value,
  };
  if (id) params.id = id;
  if (!params.code || !params.percent) { toast('يرجى ملء الحقول المطلوبة *', 'err'); return; }
  const btn = document.getElementById('cdm-save'); btn.disabled = true; btn.textContent = 'جاري الحفظ...';
  const res = await adm(params);
  btn.disabled = false; btn.textContent = 'حفظ الكود';
  if (res.success) { toast('تم الحفظ ✓'); closeMod('code-modal'); refreshKeepScroll(loadCodes); }
  else toast(res.message || 'خطأ', 'err');
}
async function delCode(id) {
  const c = STATE.codes.find(x => x.id == id);
  if (!confirm(`حذف الكود "${c ? c.code : ''}"؟\nالطلبات السابقة التي استخدمته لا تتأثر.`)) return;
  const res = await adm({ action: 'delete_code', id });
  if (res.success) { toast('تم الحذف'); refreshKeepScroll(loadCodes); } else toast(res.message || 'خطأ', 'err');
}

// ── SETTINGS ─────────────────────────────────────────────────
async function saveSettings() {
  const params = {
    action: 'update_settings',
    restaurant_name_ar: document.getElementById('s-name-ar').value,
    restaurant_name_en: document.getElementById('s-name-en').value,
    slogan_ar: document.getElementById('s-slogan-ar').value,
    slogan_en: document.getElementById('s-slogan-en').value,
    contact_whatsapp: document.getElementById('s-wa').value,
    contact_phone: document.getElementById('s-phone').value,
    contact_facebook: document.getElementById('s-fb').value,
    contact_instagram: document.getElementById('s-ig').value,
    contact_show: document.getElementById('s-contact-show').value,
    telegram_bot_token: document.getElementById('s-bot-token').value.trim(),
    telegram_chat_id: document.getElementById('s-chat-id').value.trim(),
  };
  const np = document.getElementById('s-new-pass').value;
  const cp = document.getElementById('s-cur-pass').value;
  if (np) { params.new_password = np; params.current_password = cp; }
  const res = await adm(params);
  if (res.success) {
    toast('تم حفظ الإعدادات ✓');
    document.getElementById('s-new-pass').value = '';
    document.getElementById('s-cur-pass').value = '';
  } else {
    toast(res.message || 'خطأ', 'err');
  }
}

async function doLogout() {
  await adm({ action: 'logout' });
  window.location.href = 'login.php';
}

// ── SOCIAL LINKS ─────────────────────────────────────────────
function sanitizeColorHex(c) {
  return /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(String(c || '').trim()) ? c.trim() : '#ffffff';
}

async function loadLinks(silent = false) {
  const grid = document.getElementById('links-cards');
  if (!silent) grid.innerHTML = `<div class="orders-empty">⏳ جاري التحميل...</div>`;
  const res = await admGet({ action: 'get_social_links' });
  STATE.links = res.data || [];
  if (!STATE.links.length) {
    grid.innerHTML = `<div class="orders-empty">لا توجد روابط — أضف أول رابط الآن</div>`;
    return;
  }
  grid.innerHTML = STATE.links.map(l => {
    const col = sanitizeColorHex(l.color);
    const shortUrl = l.url.length > 30 ? l.url.slice(0, 30) + '…' : l.url;
    const iconBox = l.icon_type === 'upload' && l.icon_url
      ? `<img src="../${esc(l.icon_url)}" style="width:36px;height:36px;border-radius:50%;object-fit:contain;background:#fff;padding:3px">`
      : `<span class="svg-slot" data-link-svg="${Number(l.id)}" style="color:${col};display:flex;align-items:center"></span>`;
    return `
    <div class="mgmt-card">
      <div class="mgmt-card-head">
        <div class="mgmt-card-thumb-placeholder" style="background:${col}22;border:1px solid ${col}44">${iconBox}</div>
        <div>
          <div class="mgmt-card-title">${esc(l.label)}</div>
          <div class="mgmt-card-sub" style="direction:ltr;font-size:11px">${esc(shortUrl)}</div>
        </div>
      </div>
      <div class="mgmt-card-body">🔢 ترتيب: <span>${Number(l.sort_order)}</span></div>
      <div class="mgmt-card-foot">
        <span class="badge badge-${l.is_active == 1 ? 'on' : 'off'}">${l.is_active == 1 ? 'نشط' : 'مخفي'}</span>
        <div class="act">
          <button type="button" class="btn-e" data-act="edit-link" data-id="${Number(l.id)}">✏️ تعديل</button>
          <button type="button" class="btn-d" data-act="del-link" data-id="${Number(l.id)}">🗑</button>
        </div>
      </div>
    </div>`;
  }).join('');

  // Render SVG previews safely using DOMParser
  const parser = new DOMParser();
  STATE.links.forEach(l => {
    if (l.icon_type !== 'svg' || !l.icon_value) return;
    const slot = grid.querySelector(`.svg-slot[data-link-svg="${Number(l.id)}"]`);
    if (!slot) return;
    const doc = parser.parseFromString(l.icon_value, 'image/svg+xml');
    const svg = doc.documentElement;
    if (svg && svg.nodeName.toLowerCase() === 'svg') {
      svg.querySelectorAll('script,foreignObject,iframe,object,embed').forEach(el => el.remove());
      svg.style.width = '28px';
      svg.style.height = '28px';
      slot.appendChild(document.importNode(svg, true));
    } else {
      slot.textContent = '🔗';
    }
  });
}

async function openLinkModal(link = null) {
  document.getElementById('lm-title').textContent = link ? 'تعديل الرابط' : 'إضافة رابط';
  document.getElementById('lm-id').value = link?.id || '';
  document.getElementById('lm-label').value = link?.label || '';
  document.getElementById('lm-url').value = link?.url || '';
  document.getElementById('lm-color').value = sanitizeColorHex(link?.color || '#25d366');
  document.getElementById('lm-order').value = link?.sort_order ?? 0;
  document.getElementById('lm-active').value = link?.is_active ?? 1;
  const type = link?.icon_type || 'svg';
  document.getElementById('lm-icon-type').value = type;
  document.getElementById('lm-svg').value = (type === 'svg') ? (link?.icon_value || '') : '';
  document.getElementById('lm-icon-file').value = '';
  resetImgPreview('lm-icon-preview', 'lm-icon-placeholder');
  if (type === 'upload' && link?.icon_url) {
    document.getElementById('lm-icon-preview').src = '../' + link.icon_url;
    document.getElementById('lm-icon-preview').style.display = 'block';
    document.getElementById('lm-icon-placeholder').style.display = 'none';
  }
  toggleIconInput();
  openMod('link-modal');
}

function toggleIconInput() {
  const t = document.getElementById('lm-icon-type').value;
  document.getElementById('lm-svg-wrap').style.display = t === 'svg' ? '' : 'none';
  document.getElementById('lm-upload-wrap').style.display = t === 'upload' ? '' : 'none';
}

async function editLink(id) {
  const res = await admGet({ action: 'get_social_links' });
  const link = (res.data || []).find(l => l.id == id);
  openLinkModal(link);
}

async function saveLink() {
  const id = document.getElementById('lm-id').value;
  const iconType = document.getElementById('lm-icon-type').value;
  let url = document.getElementById('lm-url').value.trim();
  if (url && !url.match(/^(https?:\/\/|tel:|mailto:|\/\/)/i)) {
    url = 'https://' + url;
    document.getElementById('lm-url').value = url;
  }
  const params = {
    action: id ? 'update_social_link' : 'add_social_link',
    label: document.getElementById('lm-label').value.trim(),
    url,
    color: document.getElementById('lm-color').value,
    sort_order: document.getElementById('lm-order').value,
    is_active: document.getElementById('lm-active').value,
    icon_type: iconType,
    icon_value: iconType === 'svg' ? document.getElementById('lm-svg').value.trim() : '',
  };
  if (id) params.id = id;
  if (!params.label || !params.url) { toast('يرجى إدخال التسمية والرابط', 'err'); return; }
  const iconFile = document.getElementById('lm-icon-file').files[0];
  const btn = document.getElementById('lm-save'); btn.disabled = true; btn.textContent = 'جاري الحفظ...';
  const res = await adm(params, (iconType === 'upload' && iconFile) ? { icon_file: iconFile } : null);
  btn.disabled = false; btn.textContent = 'حفظ الرابط';
  if (res.success) { toast('تم الحفظ ✓'); closeMod('link-modal'); refreshKeepScroll(loadLinks); }
  else toast(res.message || 'خطأ', 'err');
}

async function delLink(id) {
  const l = STATE.links.find(x => x.id == id);
  if (!confirm(`حذف الرابط "${l ? l.label : ''}"؟`)) return;
  const res = await adm({ action: 'delete_social_link', id });
  if (res.success) { toast('تم الحذف'); refreshKeepScroll(loadLinks); }
  else toast(res.message || 'خطأ', 'err');
}

// ── TELEGRAM BOT ─────────────────────────────────────────────
async function saveBotSettings() {
  const token = document.getElementById('s-bot-token').value.trim();
  const chatId = document.getElementById('s-chat-id').value.trim();
  const res = await adm({ action: 'update_settings', telegram_bot_token: token, telegram_chat_id: chatId });
  if (res.success) toast('تم حفظ إعدادات البوت ✓');
  else toast(res.message || 'خطأ في الحفظ', 'err');
}

async function testBot() {
  const result = document.getElementById('bot-test-result');
  result.style.display = 'block';
  result.style.color = 'rgba(200,170,100,.6)';
  result.textContent = '⏳ جارٍ الاختبار...';
  const res = await adm({ action: 'test_telegram' });
  if (res.success) {
    result.style.color = '#25d366';
    result.textContent = '✅ البوت يعمل بشكل صحيح!';
  } else {
    result.style.color = '#e57373';
    result.textContent = '❌ ' + (res.message || 'فشل الاتصال — تحقق من التوكن والـ Chat ID');
  }
}

async function registerWebhook() {
  const result = document.getElementById('bot-test-result');
  const webhookUrl = (document.getElementById('s-webhook-url')?.value || '').trim();
  if (!webhookUrl) {
    result.style.display = 'block';
    result.style.color = '#e57373';
    result.textContent = '❌ يرجى إدخال رابط HTTPS أولاً';
    return;
  }
  result.style.display = 'block';
  result.style.color = 'rgba(200,170,100,.6)';
  result.textContent = '⏳ جارٍ تسجيل الـ Webhook...';
  const res = await adm({ action: 'register_webhook', webhook_url: webhookUrl }).catch(() => ({ success: false }));
  if (res.success) {
    result.style.color = '#64b5f6';
    result.textContent = '✅ تم تسجيل الـ Webhook على: ' + (res.url || '');
  } else {
    result.style.color = '#e57373';
    result.textContent = '❌ ' + (res.message || 'فشل التسجيل');
  }
}

async function checkWebhook() {
  const result = document.getElementById('bot-test-result');
  result.style.display = 'block';
  result.style.color = 'rgba(200,170,100,.6)';
  result.textContent = '⏳ جارٍ فحص حالة الـ Webhook...';
  const res = await admGet({ action: 'check_webhook' }).catch(() => ({ success: false }));
  if (res.success && res.webhook_info) {
    const w = res.webhook_info;
    const url = w.url || '(لا يوجد رابط)';
    const pending = Number(w.pending_update_count || 0);
    const lastErr = w.last_error_message || '';
    result.style.color = w.url ? '#64b5f6' : '#e57373';
    result.innerHTML = `<b>Webhook URL:</b> ${esc(url)}<br>`
      + `<b>طلبات معلّقة:</b> ${pending}<br>`
      + (lastErr ? `<b style="color:#e57373">آخر خطأ:</b> ${esc(lastErr)}` : '<span style="color:#4caf50">✅ لا توجد أخطاء</span>');
  } else {
    result.style.color = '#e57373';
    result.textContent = '❌ فشل الفحص — ' + (res.message || '');
  }
}

// ── ORDERS ───────────────────────────────────────────────────
const ORDER_STATUS_LABELS = {
  pending:   '⏳ بانتظار الرد',
  accepted:  '✅ مقبول',
  rejected:  '❌ مرفوض',
  preparing: '🟠 قيد التحضير',
  ready:     '🟢 جاهز',
  delivered: '✔️ مُسلَّم',
};
const ORDER_STATUS_COLORS = {
  pending:   'rgba(212,175,55,.3)',
  accepted:  'rgba(37,211,102,.3)',
  rejected:  'rgba(229,115,115,.3)',
  preparing: 'rgba(255,152,0,.3)',
  ready:     'rgba(37,211,102,.4)',
  delivered: 'rgba(100,181,246,.3)',
};

function parseUtcDate(str) {
  if (!str) return new Date();
  const iso = str.includes('T') ? str : str.replace(' ', 'T') + 'Z';
  const d = new Date(iso);
  return isNaN(d.getTime()) ? new Date(str) : d;
}

async function loadOrders() {
  const container = document.getElementById('orders-cards');
  const badge = document.getElementById('orders-count-badge');
  const filter = document.getElementById('orders-filter').value;
  container.innerHTML = `<div class="orders-empty">⏳ جاري التحميل...</div>`;

  const res = await admGet({ action: 'get_orders', status: filter });
  const orders = res.data || [];
  if (badge) badge.textContent = orders.length ? `${orders.length} طلب` : '';
  if (!orders.length) { container.innerHTML = `<div class="orders-empty">📭 لا توجد طلبات</div>`; return; }

  function orderTypeHtml(o) {
    const type = o.order_type || 'pickup';
    if (type === 'dine_in') return `<div class="order-type-badge">🍽️ في المطعم — طاولة رقم ${esc(o.table_number) || '-'}</div>`;
    if (type === 'delivery') {
      const hasLoc = o.latitude !== null && o.longitude !== null;
      const map = hasLoc
        ? `<br><a class="order-map-link" target="_blank" rel="noopener noreferrer" href="https://maps.google.com/?q=${Number(o.latitude).toFixed(6)},${Number(o.longitude).toFixed(6)}">🗺️ فتح الموقع على الخريطة</a>`
        : '';
      return `<div class="order-type-badge">🛵 توصيل — ${esc(o.delivery_address) || '-'}</div>${map}`;
    }
    return `<div class="order-type-badge">🏃 استلام مباشر</div>`;
  }

  container.innerHTML = orders.map(o => {
    const items = JSON.parse(o.items || '[]');
    const color = ORDER_STATUS_COLORS[o.status] || 'rgba(212,175,55,.2)';
    const label = ORDER_STATUS_LABELS[o.status] || esc(o.status);
    const date = parseUtcDate(o.created_at);
    const diffMin = Math.max(0, Math.round((Date.now() - date.getTime()) / 60000));
    const timeStr = diffMin < 60
      ? `منذ ${diffMin} دقيقة`
      : diffMin < 1440
        ? `منذ ${Math.round(diffMin / 60)} ساعة`
        : date.toLocaleDateString('ar-SY');

    const itemsHtml = items.map(i =>
      `<div>• ${esc(i.name)} <span style="color:var(--gold)">×${Number(i.qty)}</span> — ${Number(i.price * i.qty).toLocaleString('ar-SY')} ل.س</div>`
    ).join('');

    return `<div class="order-card">
      <div class="order-card-head">
        <span class="order-num">${esc(o.order_num)}</span>
        <span class="order-badge" style="background:${color}">${label}</span>
      </div>
      <div class="order-customer">${esc(o.customer_name)}</div>
      ${o.customer_phone ? `<div class="order-phone">📞 ${esc(o.customer_phone)}</div>` : ''}
      ${orderTypeHtml(o)}
      <div class="order-items">${itemsHtml}</div>
      ${o.notes ? `<div class="order-notes">📝 ${esc(o.notes)}</div>` : ''}
      ${o.discount_code ? `<div class="order-discount-badge">🏷️ كود ${esc(o.discount_code)} — خصم ${Number(o.discount_percent)}% (قبل الحسم: ${Number(o.subtotal).toLocaleString('ar-SY')} ل.س)</div>` : ''}
      <div class="order-footer">
        <span class="order-total">${Number(o.total).toLocaleString('ar-SY')} ل.س</span>
        <span class="order-time">🕐 ${esc(timeStr)}</span>
      </div>
    </div>`;
  }).join('');
}

window.addEventListener('keydown', e => {
  if (e.key === 'Escape') document.querySelectorAll('.modal-ov.open').forEach(m => m.classList.remove('open'));
});
