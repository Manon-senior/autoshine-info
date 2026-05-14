/* ============================================
   AutoShine — Main JavaScript
   ============================================ */

document.addEventListener('DOMContentLoaded', () => {
  initNav();
  initGallery();
  initQtyControls();
  initCartButtons();
  initPhotoUpload();
  initCharRows();
  initConfirmDialogs();
  initFilterSearch();
  initAdminOrderForm();
  initDragOver();
});

/* ---- Navigation mobile toggle ---- */
function initNav() {
  const toggle = document.getElementById('navToggle');
  const links  = document.getElementById('navLinks');
  if (!toggle || !links) return;

  toggle.addEventListener('click', (e) => {
    e.stopPropagation();
    links.classList.toggle('open');
    toggle.classList.toggle('active');
  });

  // Close on outside click or nav link tap
  document.addEventListener('click', (e) => {
    if (!links.contains(e.target)) {
      links.classList.remove('open');
      toggle.classList.remove('active');
    }
  });

  // Close when a nav link is tapped on mobile
  links.querySelectorAll('.nav-link').forEach(a => {
    a.addEventListener('click', () => {
      links.classList.remove('open');
      toggle.classList.remove('active');
    });
  });
}

/* ---- Product image gallery ---- */
function initGallery() {
  const mainImg   = document.getElementById('galleryMain');
  const thumbs    = document.querySelectorAll('.gallery-thumb');
  if (!mainImg || thumbs.length === 0) return;

  thumbs.forEach((thumb, i) => {
    thumb.addEventListener('click', () => {
      const src = thumb.querySelector('img')?.src;
      if (!src) return;
      mainImg.src = src;
      thumbs.forEach(t => t.classList.remove('active'));
      thumb.classList.add('active');
    });
    if (i === 0) thumb.classList.add('active');
  });
}

/* ---- Quantity controls ---- */
function initQtyControls() {
  document.querySelectorAll('.qty-control').forEach(ctrl => {
    const input = ctrl.querySelector('.qty-input');
    const dec   = ctrl.querySelector('.qty-dec');
    const inc   = ctrl.querySelector('.qty-inc');
    if (!input) return;

    dec?.addEventListener('click', () => {
      const v = parseInt(input.value) || 1;
      if (v > 1) { input.value = v - 1; input.dispatchEvent(new Event('change')); }
    });
    inc?.addEventListener('click', () => {
      const v = parseInt(input.value) || 1;
      const max = parseInt(input.max) || 999;
      if (v < max) { input.value = v + 1; input.dispatchEvent(new Event('change')); }
    });
    input.addEventListener('change', () => {
      let v = parseInt(input.value) || 1;
      const min = parseInt(input.min) || 1;
      const max = parseInt(input.max) || 999;
      input.value = Math.min(max, Math.max(min, v));
    });
  });
}

/* ---- Add to cart AJAX ---- */
function initCartButtons() {
  document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
      const productId = btn.dataset.productId;
      const qtyInput  = document.querySelector('.qty-input');
      const qty       = qtyInput ? parseInt(qtyInput.value) || 1 : 1;

      btn.disabled = true;
      btn.classList.add('btn-loading');
      const originalHTML = btn.innerHTML;
      btn.innerHTML = '<span>Добавляем...</span>';

      try {
        const res  = await fetch('/api/cart.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'add', product_id: productId, quantity: qty }),
        });
        const data = await res.json();

        if (data.success) {
          showToast('Товар добавлен в корзину', 'success');
          updateCartBadge(data.cart_count);
          btn.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg><span>В корзине</span>`;
          setTimeout(() => { btn.innerHTML = originalHTML; btn.disabled = false; btn.classList.remove('btn-loading'); }, 2200);
        } else {
          showToast(data.message || 'Ошибка добавления', 'error');
          btn.innerHTML = originalHTML;
          btn.disabled = false;
          btn.classList.remove('btn-loading');
        }
      } catch {
        showToast('Ошибка сети', 'error');
        btn.innerHTML = originalHTML;
        btn.disabled = false;
        btn.classList.remove('btn-loading');
      }
    });
  });
}

/* ---- Cart badge update ---- */
function updateCartBadge(count) {
  const badge = document.getElementById('cartBadge');
  if (!badge) return;
  badge.textContent = count;
  if (count > 0) {
    badge.classList.remove('cart-badge-hidden');
    badge.classList.add('pop');
    setTimeout(() => badge.classList.remove('pop'), 400);
  } else {
    badge.classList.add('cart-badge-hidden');
  }
}

/* ---- Cart item quantity & remove ---- */
document.querySelectorAll && (() => {
  document.querySelectorAll('[data-cart-update]').forEach(input => {
    let timer;
    input.addEventListener('change', () => {
      clearTimeout(timer);
      timer = setTimeout(() => updateCartItem(input), 600);
    });
  });

  document.querySelectorAll('[data-cart-remove]').forEach(btn => {
    btn.addEventListener('click', async () => {
      const itemId = btn.dataset.cartRemove;
      btn.disabled = true;
      try {
        const res  = await fetch('/api/cart.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'remove', item_id: itemId }),
        });
        const data = await res.json();
        if (data.success) {
          const row = btn.closest('[data-cart-row]');
          if (row) { row.style.opacity = '0'; row.style.transform = 'translateX(-20px)'; setTimeout(() => row.remove(), 250); }
          updateCartBadge(data.cart_count);
          updateCartTotal(data.total);
          if (data.cart_count === 0) location.reload();
        }
      } catch { showToast('Ошибка', 'error'); btn.disabled = false; }
    });
  });
})();

async function updateCartItem(input) {
  const itemId = input.dataset.cartUpdate;
  const qty    = parseInt(input.value) || 1;
  try {
    const res  = await fetch('/api/cart.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'update', item_id: itemId, quantity: qty }),
    });
    const data = await res.json();
    if (data.success) {
      const row = input.closest('[data-cart-row]');
      if (row) {
        const total = row.querySelector('[data-item-total]');
        if (total) total.textContent = data.item_total;
      }
      updateCartBadge(data.cart_count);
      updateCartTotal(data.total);
    }
  } catch {}
}

function updateCartTotal(total) {
  const el = document.getElementById('cartTotal');
  if (el) el.textContent = total;
}

/* ---- Сжатие изображения через Canvas (макс. 1200px, качество 0.85) ---- */
function compressImage(file) {
  return new Promise(function(resolve) {
    var reader = new FileReader();
    reader.onload = function(e) {
      var img = new Image();
      img.onload = function() {
        var MAX_W = 1200, MAX_H = 1600, QUALITY = 0.85;
        var w = img.width, h = img.height;
        if (w > MAX_W) { h = Math.round(h * MAX_W / w); w = MAX_W; }
        if (h > MAX_H) { w = Math.round(w * MAX_H / h); h = MAX_H; }
        var canvas = document.createElement('canvas');
        canvas.width = w; canvas.height = h;
        canvas.getContext('2d').drawImage(img, 0, 0, w, h);
        canvas.toBlob(function(blob) {
          resolve(new File([blob], file.name.replace(/\.[^.]+$/, '.jpg'), { type: 'image/jpeg' }));
        }, 'image/jpeg', QUALITY);
      };
      img.src = e.target.result;
    };
    reader.readAsDataURL(file);
  });
}

/* ---- Photo upload & preview ---- */
function initPhotoUpload() {
  const zone    = document.getElementById('photoUploadZone');
  const input   = document.getElementById('photoInput');
  const preview = document.getElementById('photosPreview');
  const counter = document.getElementById('photoCount');
  if (!zone || !input) return;

  const MAX = 6;

  input.addEventListener('change', () => {
    const files = Array.from(input.files);
    const current  = preview ? preview.querySelectorAll('.photo-preview-item:not([data-existing])').length : 0;
    const existing = preview ? preview.querySelectorAll('[data-existing]').length : 0;
    const slots = MAX - existing - current;
    const toAdd = files.slice(0, slots);

    if (files.length > slots) {
      showToast(`Можно добавить не более ${MAX} фотографий. Добавлено: ${toAdd.length}`, 'info');
    }

    toAdd.forEach(function(file) {
      compressImage(file).then(function(compressed) {
        addPhotoPreview(compressed, preview, counter, MAX);
        updatePhotoCount(preview, counter, MAX);
      });
    });
    input.value = '';
  });

  zone.addEventListener('click', (e) => { if (e.target !== input) input.click(); });
}

function addPhotoPreview(file, container, counter, max) {
  if (!container) return;
  var reader = new FileReader();
  reader.onload = function(e) {
    var item = document.createElement('div');
    item.className = 'photo-preview-item';
    item.dataset.new = '1';
    item.innerHTML =
      '<img src="' + e.target.result + '" alt="">' +
      '<button type="button" class="photo-delete" title="Удалить" onclick="removePhotoPreview(this, \'' + (counter ? counter.id : 'photoCount') + '\', ' + max + ')">×</button>';

    var realInput = document.createElement('input');
    realInput.type = 'file';
    realInput.name = 'photos[]';
    realInput.style.display = 'none';
    var dt = new DataTransfer();
    dt.items.add(file);
    realInput.files = dt.files;
    item.appendChild(realInput);

    container.appendChild(item);
    updatePhotoCount(container, counter, max);
  };
  reader.readAsDataURL(file);
}

function removePhotoPreview(btn, counterId, max) {
  const item = btn.closest('.photo-preview-item');
  item.style.opacity = '0'; item.style.transform = 'scale(0.8)';
  setTimeout(() => {
    item.remove();
    const counter = document.getElementById(counterId);
    const preview = document.getElementById('photosPreview');
    updatePhotoCount(preview, counter, max);
  }, 200);
}

function updatePhotoCount(preview, counter, max) {
  if (!preview || !counter) return;
  const count = preview.querySelectorAll('.photo-preview-item').length;
  counter.textContent = count;
  const zone = document.getElementById('photoUploadZone');
  if (zone) zone.style.display = count >= max ? 'none' : '';
}

/* ---- Admin: dynamic char rows ---- */
function initCharRows() {
  const addBtn = document.getElementById('addCharBtn');
  const container = document.getElementById('charsContainer');
  if (!addBtn || !container) return;

  let idx = container.querySelectorAll('.char-row').length;

  addBtn.addEventListener('click', () => {
    const row = document.createElement('div');
    row.className = 'char-row';
    row.innerHTML = `
      <input type="text" name="char_names[]" class="form-control" placeholder="Название">
      <input type="text" name="char_values[]" class="form-control" placeholder="Значение">
      <button type="button" class="char-remove-btn" onclick="this.closest('.char-row').remove()">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    `;
    container.appendChild(row);
    idx++;
  });
}

/* ---- Confirm dialogs ---- */
function initConfirmDialogs() {
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', (e) => {
      if (!confirm(el.dataset.confirm)) e.preventDefault();
    });
  });
}

/* ---- Product search & filter ---- */
function initFilterSearch() {
  const search = document.getElementById('productSearch');
  const filter = document.getElementById('categoryFilter');
  const cards  = document.querySelectorAll('.product-card');
  const empty  = document.getElementById('productsEmpty');
  if (!cards.length) return;

  function applyFilter() {
    const q   = (search?.value || '').toLowerCase();
    const cat = filter?.value || '';
    let visible = 0;

    cards.forEach(card => {
      const name     = card.dataset.name?.toLowerCase() || '';
      const category = card.dataset.category || '';
      const match    = (!q || name.includes(q)) && (!cat || category === cat);
      card.style.display = match ? '' : 'none';
      if (match) visible++;
    });

    if (empty) empty.style.display = visible === 0 ? '' : 'none';
  }

  search?.addEventListener('input', applyFilter);
  filter?.addEventListener('change', applyFilter);
}

/* ---- Admin order status form ---- */
function initAdminOrderForm() {
  document.querySelectorAll('.order-status-form').forEach(form => {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = form.querySelector('[type=submit]');
      btn.disabled = true;

      const formData = new FormData(form);
      try {
        const res  = await fetch(form.action, {
          method: 'POST',
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          body: formData,
        });
        const data = await res.json();
        if (data.success) {
          showToast('Статус заказа обновлён', 'success');
          const badge = form.closest('.order-card, tr')?.querySelector('.status-badge');
          if (badge && data.status_label) {
            badge.textContent = data.status_label;
            badge.className = 'status-badge ' + data.status_class;
          }
        } else {
          showToast(data.message || 'Ошибка обновления', 'error');
        }
      } catch { showToast('Ошибка сети', 'error'); }

      btn.disabled = false;
    });
  });
}

/* ---- Drag over upload zone ---- */
function initDragOver() {
  const zone = document.getElementById('photoUploadZone');
  if (!zone) return;
  ['dragenter','dragover'].forEach(e => zone.addEventListener(e, ev => { ev.preventDefault(); zone.classList.add('drag-over'); }));
  ['dragleave','drop'].forEach(e => zone.addEventListener(e, () => zone.classList.remove('drag-over')));
}

/* ---- Toast notifications ---- */
function showToast(message, type = 'info') {
  const container = document.getElementById('toast-container');
  if (!container) return;

  const icons = {
    success: '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
    error:   '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
    info:    '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#60a5fa" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>',
  };

  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.innerHTML = `${icons[type] || ''}<span>${message}</span>`;
  container.appendChild(toast);

  setTimeout(() => {
    toast.classList.add('out');
    setTimeout(() => toast.remove(), 350);
  }, 3200);
}

/* ---- Global remove photo (called from inline onclick) ---- */
window.removePhotoPreview = removePhotoPreview;
