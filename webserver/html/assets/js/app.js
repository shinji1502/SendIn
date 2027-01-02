// Controller utama halaman SendIn (menghubungkan UI .html ke /api.php)

(function (global) {
  'use strict';

  const Store = global.SendInStore;

  const CAT_ICONS = {
    Semua: 'M3 3h7v7H3zM14 3h7v7h-7zM14 14h7v7h-7zM3 14h7v7H3z',
    Kuliner: 'M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2M7 2v20M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3v7',
    Fashion: 'M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z',
    Kerajinan: 'M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z M3 6h18 M16 10a4 4 0 0 1-8 0',
    'Rumah Tangga': 'm3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z M9 22V12h6v10',
    Minuman: 'M17 8h1a4 4 0 1 1 0 8h-1M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z'
  };

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function showToast(msg) {
    let wrap = document.getElementById('toast-container');
    if (!wrap) {
      wrap = document.createElement('div');
      wrap.id = 'toast-container';
      wrap.className = 'toast-container';
      document.body.appendChild(wrap);
    }
    const el = document.createElement('div');
    el.className = 'toast';
    el.textContent = msg;
    wrap.appendChild(el);
    setTimeout(() => el.remove(), 3200);
  }

  function productFallbackHtml(alt) {
    return `<div class="img-fallback" style="background:linear-gradient(145deg,#F5F6F8 0%,#E8ECEF 100%);">
        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#0F1115" stroke-width="1.7" aria-hidden="true">
          <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" fill="#B8E62E"/>
          <path d="m3.3 7 8.7 5 8.7-5M12 22V12" stroke="#4D7C0F"/>
        </svg>
        <span style="color:#4B5563;">${escapeHtml(alt)}</span>
      </div>`;
  }

  function productImageHtml(imgFile, alt) {
    if (!imgFile || !Store.hasImage(imgFile)) {
      return productFallbackHtml(alt);
    }
    const raw = String(imgFile);
    const src = (raw.startsWith('/uploads/') || raw.startsWith('uploads/'))
      ? '/' + escapeHtml(raw.replace(/^\/+/, ''))
      : `/assets/images/${escapeHtml(raw)}`;
    return `<img src="${src}" alt="${escapeHtml(alt)}" width="320" height="240" loading="lazy" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
      <div class="img-fallback" style="display:none;">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#6B7280" stroke-width="1.8"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>
        <span>${escapeHtml(alt)}</span>
      </div>`;
  }

  function defaultPodSvgDataUrl() {
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="480" height="300" viewBox="0 0 480 300" fill="none">
      <rect width="480" height="300" fill="#DCE2E9"/>
      <rect y="200" width="480" height="100" fill="#B5BFC9"/>
      <rect x="36" y="34" width="110" height="166" rx="8" fill="#CBD5E1"/>
      <rect x="166" y="88" width="168" height="132" rx="12" fill="#C49A6C"/>
      <path d="M166 118H334" stroke="#A67C52" stroke-width="3"/>
      <rect x="230" y="88" width="40" height="132" fill="#B8E62E" fill-opacity="0.9"/>
      <rect x="180" y="138" width="38" height="26" rx="4" fill="#FFFFFF"/>
    </svg>`;
    return 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(svg);
  }

  function initMobileMenu() {
    const btn = document.getElementById('mobile-menu-toggle');
    const dlg = document.getElementById('mobile-nav-dialog');
    if (!btn || !dlg) return;
    btn.addEventListener('click', () => dlg.showModal());
    dlg.addEventListener('click', e => { if (e.target === dlg) dlg.close(); });
  }

  function syncOrderCounts() {
    const state = Store.load();
    const activeCount = state.orders.filter(
      o => o.status !== 'Pesanan Tiba' && o.status !== 'Dibatalkan' && o.status !== 'Gagal'
    ).length;
    document.querySelectorAll('[data-active-order-count]').forEach(el => {
      el.textContent = String(activeCount);
    });
  }

  // Modal alasan pengiriman gagal (pengganti prompt() bawaan browser)
  function openFailModal(resi, onDone) {
    const dlg = document.getElementById('fail-reason-modal');
    const form = document.getElementById('fail-reason-form');
    const input = document.getElementById('fail-reason-input');
    const resiEl = document.getElementById('fail-modal-resi');
    if (!dlg || !form || !input) return;

    if (resiEl) resiEl.textContent = resi;
    input.value = '';
    dlg.querySelectorAll('[data-fail-chip]').forEach(chip => {
      chip.classList.remove('is-active');
      chip.onclick = () => {
        input.value = chip.dataset.failChip;
        dlg.querySelectorAll('[data-fail-chip]').forEach(c => c.classList.toggle('is-active', c === chip));
      };
    });

    form.onsubmit = async e => {
      e.preventDefault();
      const alasan = input.value.trim();
      if (!alasan) {
        showToast('Mohon isi alasan pengiriman gagal.');
        return;
      }
      const btn = form.querySelector('button[type="submit"]');
      if (btn) btn.disabled = true;
      try {
        await Store.markOrderFailed(resi, alasan);
        dlg.close();
        if (typeof onDone === 'function') onDone();
      } catch (err) {
        showToast(err.message || 'Gagal melaporkan kendala pengiriman.');
      } finally {
        if (btn) btn.disabled = false;
      }
    };

    dlg.showModal();
  }

  // Halaman login, daftar, dan tombol demo
  function initLoginPage() {
    const form = document.getElementById('auth-form');
    if (!form) return;

    const params = new URLSearchParams(global.location.search);
    const nextUrl = params.get('next') || '';

    const tabMasuk = document.getElementById('tab-masuk');
    const tabDaftar = document.getElementById('tab-daftar');
    const modeInput = document.getElementById('auth-mode');
    const nameGroup = document.getElementById('register-name-group');
    const phoneGroup = document.getElementById('register-phone-group');
    const submitBtn = document.getElementById('auth-submit-btn');
    const errBox = document.getElementById('auth-error');

    function showError(msg) {
      if (!errBox) return;
      errBox.textContent = msg;
      errBox.style.display = msg ? 'block' : 'none';
    }

    tabMasuk?.addEventListener('click', () => {
      tabMasuk.classList.add('is-active');
      tabMasuk.setAttribute('aria-selected', 'true');
      tabDaftar.classList.remove('is-active');
      tabDaftar.setAttribute('aria-selected', 'false');
      modeInput.value = 'masuk';
      nameGroup.style.display = 'none';
      phoneGroup.style.display = 'none';
      submitBtn.textContent = 'Masuk';
      showError('');
    });

    tabDaftar?.addEventListener('click', () => {
      tabDaftar.classList.add('is-active');
      tabDaftar.setAttribute('aria-selected', 'true');
      tabMasuk.classList.remove('is-active');
      tabMasuk.setAttribute('aria-selected', 'false');
      modeInput.value = 'daftar';
      nameGroup.style.display = 'flex';
      phoneGroup.style.display = 'flex';
      submitBtn.textContent = 'Daftar & Mulai Belanja';
      showError('');
    });

    form.addEventListener('submit', async e => {
      e.preventDefault();
      showError('');
      const mode = modeInput.value;
      const email = document.getElementById('auth-email')?.value.trim() || '';
      const password = document.getElementById('auth-pass')?.value || '';
      const nama = document.getElementById('auth-nama')?.value.trim() || '';
      const phone = document.getElementById('auth-phone')?.value.trim() || '';

      submitBtn.disabled = true;
      try {
        const res = mode === 'daftar'
          ? await Store.register(nama, phone, email, password, nextUrl)
          : await Store.login(email, password, nextUrl);
        global.location.href = res.redirect || '/index.html';
      } catch (err) {
        showError(err.message || 'Gagal memproses akun.');
        submitBtn.disabled = false;
      }
    });

    // 3 tombol cepat akun demo terhubung ke endpoint demo_login
    document.querySelectorAll('[data-demo-role]').forEach(btn => {
      btn.addEventListener('click', async () => {
        showError('');
        btn.disabled = true;
        try {
          const res = await Store.demoLogin(btn.dataset.demoRole, nextUrl);
          global.location.href = res.redirect || '/index.html';
        } catch (err) {
          showError(err.message || 'Gagal masuk dengan akun demo.');
          btn.disabled = false;
        }
      });
    });

    // Dukung akses cepat via ?demo=pembeli|kurir|admin
    const autoDemo = params.get('demo');
    if (autoDemo && ['pembeli', 'kurir', 'admin'].includes(autoDemo)) {
      Store.demoLogin(autoDemo, nextUrl)
        .then(res => { global.location.href = res.redirect || '/index.html'; })
        .catch(err => showError(err.message || 'Gagal masuk akun demo.'));
    }
  }

  // Halaman beranda dan katalog produk UMKM
  function initStorefront() {
    const grid = document.getElementById('storefront-product-grid');
    if (!grid) return;

    const catGrid = document.getElementById('storefront-category-grid');
    const urlParams = new URLSearchParams(global.location.search);
    // Baca kategori & kata kunci pencarian dari URL (misal link footer ?cat=Kuliner atau navbar ?q=kopi)
    let activeCat = urlParams.get('cat') || 'Semua';
    const initialQ = urlParams.get('q') || '';
    let query = initialQ.trim().toLowerCase();
    if (initialQ) {
      document.querySelectorAll('[data-catalog-search]').forEach(inp => { inp.value = initialQ; });
    }

    document.querySelectorAll('[data-search-form]').forEach(f => {
      f.addEventListener('submit', e => {
        e.preventDefault();
        document.getElementById('kategori')?.scrollIntoView({ behavior: 'smooth' });
      });
    });

    function renderCategories(activeProducts) {
      if (!catGrid) return;
      // Hitung jumlah produk aktif per kategori dari DB; kategori kosong disembunyikan
      const counts = {};
      activeProducts.forEach(p => {
        counts[p.category] = (counts[p.category] || 0) + 1;
      });
      const list = [['Semua', `${activeProducts.length} Produk`, CAT_ICONS.Semua]];
      Object.keys(counts).forEach(cat => {
        list.push([cat, `${counts[cat]} Produk`, CAT_ICONS[cat] || CAT_ICONS.Kerajinan]);
      });

      if (activeCat !== 'Semua' && !counts[activeCat]) {
        activeCat = 'Semua';
      }

      catGrid.innerHTML = list.map(([cName, cCount, cPath]) => `
        <button type="button" class="category-card ${activeCat === cName ? 'is-active' : ''}" data-cat-filter="${escapeHtml(cName)}">
          <span class="category-card__icon" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0F1115" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="${cPath}"/></svg>
          </span>
          <strong style="font-size:13px;">${escapeHtml(cName)}</strong>
          <span class="category-card__count text-secondary" style="font-size:11px;">${escapeHtml(cCount)}</span>
        </button>
      `).join('');

      document.querySelectorAll('[data-cat-filter]').forEach(btn => {
        btn.onclick = () => {
          activeCat = btn.dataset.catFilter;
          render();
        };
      });
    }

    function render() {
      const state = Store.load();
      if (state.dbConnected === false) {
        grid.innerHTML = `<div class="card" style="grid-column:1/-1;text-align:center;padding:36px;">
          <p class="h3">Gagal memuat katalog produk</p>
          <p class="text-secondary" style="margin:6px 0 16px;">${escapeHtml(state.dbError || 'Koneksi database belum siap.')}</p>
          <button type="button" class="btn btn-primary btn-sm" onclick="location.reload()">Muat Ulang</button>
        </div>`;
        return;
      }
      const activeProducts = state.products.filter(p => p.active);
      renderCategories(activeProducts);

      const items = activeProducts.filter(p => {
        const matchCat = activeCat === 'Semua' || p.category === activeCat;
        const matchQ = !query
          || p.name.toLowerCase().includes(query)
          || p.store.toLowerCase().includes(query)
          || p.category.toLowerCase().includes(query);
        return matchCat && matchQ;
      });

      if (!items.length) {
        grid.innerHTML = `<div class="card" style="grid-column:1/-1;text-align:center;padding:36px;">
          <p class="h3">Produk tidak ditemukan</p>
          <p class="text-secondary" style="margin-top:6px;">Coba kata kunci atau kategori UMKM lainnya.</p>
        </div>`;
        return;
      }

      grid.innerHTML = items.map(p => `
        <article class="product-card">
          <a href="/produk.html?id=${p.id}" class="product-card__thumb">
            ${productImageHtml(p.image, p.name)}
            <div class="product-card__badges">
              <span class="pill-cat">${escapeHtml(p.category)}</span>
              <span class="pill-weight">${p.weight_gram}g</span>
            </div>
          </a>
          <div class="product-card__body">
            <span class="product-card__store">${escapeHtml(p.store)}</span>
            <a href="/produk.html?id=${p.id}" class="product-card__title">${escapeHtml(p.name)}</a>
            <div class="product-card__rating">
              <span style="color:#F59E0B;">★</span> ${p.rating} <span class="text-muted" style="font-weight:400;">(${p.sold})</span>
            </div>
          </div>
          <div class="product-card__footer">
            <span class="product-card__price">${Store.formatRp(p.price)}</span>
            <a href="/produk.html?id=${p.id}" class="btn btn-primary btn-sm">Beli</a>
          </div>
        </article>
      `).join('');
    }

    document.querySelectorAll('[data-catalog-search]').forEach(inp => {
      inp.addEventListener('input', () => {
        query = inp.value.trim().toLowerCase();
        render();
      });
    });

    render();
    global.addEventListener('sendin:state-change', render);
  }

  // Halaman detail produk dan checkout otomatis
  function initCheckout() {
    const form = document.getElementById('checkout-form');
    if (!form) return;

    const state = Store.load();
    const params = new URLSearchParams(global.location.search);
    const reqId = Number(params.get('id') || 2);
    const product = state.products.find(p => Number(p.id) === reqId) || state.products[0];

    if (!product) {
      form.innerHTML = `<p class="h3">Produk belum tersedia</p><p class="text-secondary">Pastikan database sudah di-import lalu muat ulang halaman.</p>`;
      return;
    }

    document.title = `${product.name} | Checkout Otomatis SendIn`;
    const bcCat = document.getElementById('prod-bc-cat');
    const bcName = document.getElementById('prod-bc-name');
    if (bcCat) bcCat.textContent = `${product.category} UMKM`;
    if (bcName) bcName.textContent = product.name;

    const galleryImgSlot = document.getElementById('prod-gallery-img');
    if (galleryImgSlot) galleryImgSlot.innerHTML = productImageHtml(product.image, product.name);
    const weightPill = document.getElementById('prod-weight-pill');
    if (weightPill) weightPill.textContent = `Berat Paket: ${product.weight_gram}g (${Store.formatKg(product.weight_gram)})`;
    const storeEl = document.getElementById('prod-store-info');
    if (storeEl) storeEl.textContent = `🏪 ${product.store} • ${product.store_address}`;
    const ratingEl = document.getElementById('prod-rating-info');
    if (ratingEl) ratingEl.innerHTML = `<span style="color:#F59E0B;">★</span> ${product.rating} (${product.sold} terjual)`;
    const titleEl = document.getElementById('prod-title');
    if (titleEl) titleEl.textContent = product.name;
    const descEl = document.getElementById('prod-desc');
    if (descEl) descEl.textContent = product.description || '';
    const stockLbl = document.getElementById('prod-stock-label');
    if (stockLbl) stockLbl.textContent = `Harga Satuan • Stok ${product.stock}`;
    const priceEl = document.getElementById('prod-price');
    if (priceEl) priceEl.textContent = Store.formatRp(product.price);

    // Pre-fill penerima dari sesi login jika tersedia
    const user = Store.getUser();
    const buyerNameInp = document.getElementById('buyer-name');
    const buyerPhoneInp = document.getElementById('buyer-phone');
    if (user?.name && buyerNameInp) buyerNameInp.value = user.name;
    if (user?.phone && buyerPhoneInp) buyerPhoneInp.value = user.phone;

    const stock = Number(product.stock) || 0;
    const isOutOfStock = stock <= 0;
    const maxQty = isOutOfStock ? 0 : stock;
    const storeCoords = Array.isArray(product.coords) ? product.coords : [-7.7926, 110.3658];
    let qty = isOutOfStock ? 0 : 1;

    const qtyMinusBtn = document.getElementById('qty-minus');
    const qtyPlusBtn = document.getElementById('qty-plus');
    const desktopSubmitBtn = form.querySelector('button[type="submit"]');
    const mobileCheckoutBtn = document.getElementById('mobile-checkout-btn');

    if (isOutOfStock) {
      if (qtyMinusBtn) qtyMinusBtn.disabled = true;
      if (qtyPlusBtn) qtyPlusBtn.disabled = true;
      if (desktopSubmitBtn) {
        desktopSubmitBtn.disabled = true;
        desktopSubmitBtn.textContent = 'Stok Habis';
      }
      if (mobileCheckoutBtn) {
        mobileCheckoutBtn.disabled = true;
        mobileCheckoutBtn.textContent = 'Stok Habis';
      }
    }

    // Hitung jarak tiap area preset dari koordinat gerai toko asli
    const areaSelect = document.getElementById('dest-area-select');
    if (areaSelect && global.SendInMap) {
      Array.from(areaSelect.options).forEach(opt => {
        const km = global.SendInMap.calcDistanceKm(storeCoords, [Number(opt.dataset.lat), Number(opt.dataset.lng)]);
        opt.dataset.km = String(km);
        opt.textContent = opt.textContent.replace(/\s*\([\d.,]+ km\)\s*$/, '') + ` (${String(km).replace('.', ',')} km)`;
      });
    }
    const firstOpt = areaSelect ? areaSelect.selectedOptions[0] : null;
    let distanceKm = firstOpt ? Number(firstOpt.dataset.km) || 4.2 : 4.2;
    let destCoords = firstOpt ? [Number(firstOpt.dataset.lat), Number(firstOpt.dataset.lng)] : [-7.7595, 110.3765];

    const qtyEl = document.getElementById('qty-value');
    const distEl = document.getElementById('calc-distance');
    const wtEl = document.getElementById('calc-weight');
    const feeEl = document.getElementById('calc-fee');
    const totalEl = document.getElementById('calc-grand-total');
    const mobTotalEl = document.getElementById('mobile-grand-total');

    function recalc() {
      const calcQty = Math.max(1, qty);
      const totalGrams = product.weight_gram * calcQty;
      const calc = Store.calculateTariff(distanceKm, totalGrams);
      const grand = isOutOfStock ? 0 : (product.price * qty) + calc.total;
      if (qtyEl) qtyEl.textContent = String(qty);
      if (distEl) distEl.textContent = Store.formatKm(calc.distanceKm);
      if (wtEl) wtEl.textContent = `${Store.formatKg(totalGrams)} (${totalGrams}g)`;
      if (feeEl) feeEl.textContent = Store.formatRp(calc.total);
      if (totalEl) totalEl.textContent = Store.formatRp(grand);
      if (mobTotalEl) mobTotalEl.textContent = Store.formatRp(grand);
    }

    qtyMinusBtn?.addEventListener('click', () => {
      if (qty > 1) { qty--; recalc(); }
    });
    qtyPlusBtn?.addEventListener('click', () => {
      // Jumlah beli tidak boleh melebihi stok produk
      if (isOutOfStock || qty >= maxQty) {
        showToast(isOutOfStock ? 'Maaf, stok produk sedang habis.' : `Stok tersedia hanya ${maxQty} item.`);
        return;
      }
      qty++;
      recalc();
    });

    areaSelect?.addEventListener('change', e => {
      const opt = e.target.selectedOptions[0];
      if (!opt) return;
      distanceKm = Number(opt.dataset.km || 4.2);
      const lat = Number(opt.dataset.lat || -7.7595);
      const lng = Number(opt.dataset.lng || 110.3765);
      destCoords = [lat, lng];
      const addrInp = document.getElementById('dest-address');
      if (addrInp && opt.dataset.address) addrInp.value = opt.dataset.address;
      if (mapCtrl) mapCtrl.updateDestination({ lat, lng });
      recalc();
    });

    const mapCtrl = global.SendInMap?.initRouteMap('checkout-map', {
      storeCoords,
      destCoords,
      storeLabel: product.store,
      storeAddress: product.store_address,
      destLabel: 'Alamat Anda',
      destAddress: 'Geser pin atau klik peta untuk ubah titik tujuan',
      interactiveDest: true,
      distanceKm,
      onDestChange: (km, coords) => {
        distanceKm = km;
        destCoords = coords;
        recalc();
      }
    });

    async function submitOrder(e) {
      if (e) e.preventDefault();
      if (isOutOfStock) {
        showToast('Maaf, stok produk ini sedang habis.');
        return;
      }
      const buyerName = buyerNameInp?.value.trim() || '';
      const buyerPhone = buyerPhoneInp?.value.trim() || '';
      const address = document.getElementById('dest-address')?.value.trim() || '';
      const note = document.getElementById('dest-note')?.value.trim() || '';
      if (!buyerName || !buyerPhone || !address) {
        showToast('Mohon lengkapi nama penerima, nomor telepon, dan alamat tujuan.');
        return;
      }
      const desktopBtn = form.querySelector('button[type="submit"]');
      const mobileBtn = document.getElementById('mobile-checkout-btn');
      if (desktopBtn) desktopBtn.disabled = true;
      if (mobileBtn) mobileBtn.disabled = true;
      try {
        const ord = await Store.createAutoOrder({
          productId: product.id,
          qty,
          buyerName,
          buyerPhone,
          address,
          note,
          distanceKm,
          destCoords
        });
        showToast(`Kurir ${ord.courierName} ditugaskan otomatis! Mengalihkan ke Pelacakan...`);
        setTimeout(() => {
          global.location.href = `/lacak.html?resi=${encodeURIComponent(ord.resi)}`;
        }, 400);
      } catch (err) {
        if (err.status === 401 || err.status === 403) {
          showToast('Silakan masuk sebagai Pembeli terlebih dahulu.');
          setTimeout(() => {
            global.location.href = '/login.html?next=' + encodeURIComponent(global.location.pathname + global.location.search);
          }, 900);
          return;
        }
        showToast(err.message || 'Gagal membuat pesanan.');
        if (desktopBtn) desktopBtn.disabled = false;
        if (mobileBtn) mobileBtn.disabled = false;
      }
    }

    form.addEventListener('submit', submitOrder);
    document.getElementById('mobile-checkout-btn')?.addEventListener('click', submitOrder);
    recalc();
  }

  // Halaman daftar pesanan pembeli
  function initOrdersPage() {
    const listEl = document.getElementById('orders-list');
    if (!listEl) return;

    let activeFilter = 'Semua';
    const editDlg = document.getElementById('edit-address-dialog');
    const editForm = document.getElementById('edit-address-form');

    function render() {
      const state = Store.load();
      const counts = {
        Semua: state.orders.length,
        Menunggu: state.orders.filter(o => o.status === 'Menunggu').length,
        Dijemput: state.orders.filter(o => o.status === 'Dijemput').length,
        'Sedang Menuju Alamat Anda': state.orders.filter(o => o.status === 'Sedang Menuju Alamat Anda').length,
        'Pesanan Tiba': state.orders.filter(o => o.status === 'Pesanan Tiba').length,
        Dibatalkan: state.orders.filter(o => o.status === 'Dibatalkan').length,
        Gagal: state.orders.filter(o => o.status === 'Gagal').length
      };

      document.querySelectorAll('[data-order-tab]').forEach(btn => {
        const key = btn.dataset.orderTab;
        const base = btn.dataset.label;
        btn.textContent = counts[key] ? `${base} (${counts[key]})` : base;
        btn.classList.toggle('is-active', key === activeFilter);
      });

      const filtered = activeFilter === 'Semua'
        ? state.orders
        : state.orders.filter(o => o.status === activeFilter);

      if (!filtered.length) {
        listEl.innerHTML = `<div class="card" style="text-align:center;padding:40px;">
          <p class="h3">Belum ada pesanan pada status ini</p>
          <p class="text-secondary" style="margin:6px 0 18px;">Jelajahi produk UMKM lokal Yogyakarta untuk mulai berbelanja.</p>
          <a href="/index.html#katalog" class="btn btn-primary">Belanja Sekarang</a>
        </div>`;
        return;
      }

      listEl.innerHTML = filtered.map(ord => {
        const isWaiting = ord.status === 'Menunggu';
        const isDone = ord.status === 'Pesanan Tiba';
        const isCanceled = ord.status === 'Dibatalkan' || ord.status === 'Gagal';
        const helperText = isWaiting
          ? 'Alamat masih dapat diubah atau dibatalkan sebelum kurir menjemput paket.'
          : isDone
            ? 'Paket tiba • Foto bukti serah terima tersedia untuk dilihat.'
            : isCanceled
              ? 'Pesanan dibatalkan atau gagal.'
              : 'Kurir sedang bertugas • Status otomatis sinkron real-time.';

        return `<article class="order-card">
          <div class="order-card__head">
            <div>
              <strong>${escapeHtml(ord.resi)}</strong>
              <div class="text-secondary" style="font-size:12px;">${escapeHtml(ord.date)} • SendIn Instan</div>
            </div>
            <span class="status-badge ${Store.statusBadgeClass(ord.status)}">${escapeHtml(ord.status)}</span>
          </div>
          <div class="order-card__body">
            <div class="order-card__thumb">${productImageHtml(ord.productImage, ord.productName)}</div>
            <div style="flex:1;min-width:0;">
              <div class="h3" style="font-size:16px;">${escapeHtml(ord.productName)} (${ord.qty}× • ${ord.weightGram}g)</div>
              <div class="text-secondary" style="font-size:13px;margin-top:2px;">${escapeHtml(ord.storeName)} • Ongkir ${Store.formatRp(ord.shippingFee)}</div>
              <div class="text-accent" style="font-size:12px;font-weight:600;margin-top:4px;">Kurir: ${escapeHtml(ord.courierName)} (${escapeHtml(ord.courierVehicle)})</div>
              <div class="text-muted" style="font-size:12px;margin-top:2px;">Tujuan: ${escapeHtml(ord.destAddress)}</div>
            </div>
            <div style="text-align:right;">
              <div class="text-secondary" style="font-size:12px;">Total Pesanan</div>
              <div class="h3" style="font-size:18px;">${Store.formatRp(ord.grandTotal)}</div>
            </div>
          </div>
          <div class="order-card__footer">
            <span class="text-secondary" style="font-size:12px;">${helperText}</span>
            <div class="order-card__actions">
              ${isWaiting ? `
                <button type="button" class="btn btn-outline btn-sm" data-edit-addr="${escapeHtml(ord.resi)}">Ubah Alamat</button>
                <button type="button" class="btn btn-danger-soft btn-sm" data-cancel-ord="${escapeHtml(ord.resi)}">Batalkan Pesanan</button>
              ` : ''}
              ${!isDone && !isCanceled ? `
                <a href="/lacak.html?resi=${encodeURIComponent(ord.resi)}" class="btn btn-primary btn-sm">Lacak Kiriman</a>
              ` : ''}
              ${isDone ? `
                <a href="/lacak.html?resi=${encodeURIComponent(ord.resi)}#bukti-foto" class="btn btn-secondary btn-sm">Lihat Foto Bukti Terima</a>
              ` : ''}
            </div>
          </div>
        </article>`;
      }).join('');

      listEl.querySelectorAll('[data-edit-addr]').forEach(btn => {
        btn.addEventListener('click', () => {
          const ord = Store.load().orders.find(o => o.resi === btn.dataset.editAddr);
          if (!ord || !editDlg) return;
          document.getElementById('edit-addr-resi').value = ord.resi;
          document.getElementById('edit-addr-input').value = ord.destAddress;
          document.getElementById('edit-note-input').value = ord.destNote || '';
          editDlg.showModal();
        });
      });

      listEl.querySelectorAll('[data-cancel-ord]').forEach(btn => {
        btn.addEventListener('click', async () => {
          if (!confirm(`Batalkan pesanan ${btn.dataset.cancelOrd}?`)) return;
          btn.disabled = true;
          try {
            await Store.cancelOrder(btn.dataset.cancelOrd);
            showToast('Pesanan berhasil dibatalkan di database.');
            render();
            syncOrderCounts();
          } catch (err) {
            showToast(err.message || 'Gagal membatalkan pesanan.');
            btn.disabled = false;
          }
        });
      });
    }

    document.querySelectorAll('[data-order-tab]').forEach(btn => {
      btn.addEventListener('click', () => {
        activeFilter = btn.dataset.orderTab;
        render();
      });
    });

    if (editForm) {
      editForm.addEventListener('submit', async e => {
        e.preventDefault();
        const resi = document.getElementById('edit-addr-resi').value;
        const addr = document.getElementById('edit-addr-input').value;
        const note = document.getElementById('edit-note-input').value;
        try {
          await Store.updateOrderAddress(resi, addr, note);
          showToast('Alamat tujuan berhasil diperbarui.');
          editDlg.close();
          render();
        } catch (err) {
          showToast(err.message || 'Gagal memperbarui alamat.');
        }
      });
    }

    render();
    global.addEventListener('sendin:state-change', render);
    global.addEventListener('focus', () => Store.refresh());
  }

  // Halaman pelacakan kiriman pembeli
  function initTrackingPage() {
    const root = document.getElementById('tracking-root');
    if (!root) return;

    const params = new URLSearchParams(global.location.search);
    const reqResi = params.get('resi');

    function render() {
      const state = Store.load();
      const ord = (reqResi && state.orders.find(o => o.resi.toLowerCase() === reqResi.toLowerCase()))
        || state.orders[0];

      if (!ord) {
        root.innerHTML = `<div class="card" style="text-align:center;padding:40px;">
          <p class="h3">Belum ada kiriman untuk dilacak</p>
          <p class="text-secondary" style="margin:6px 0 18px;">Buat pesanan terlebih dahulu untuk memantau posisi kurir secara real-time.</p>
          <a href="/index.html#katalog" class="btn btn-primary">Belanja Sekarang</a>
        </div>`;
        return;
      }

      const stepIdx = ord.status === 'Pesanan Tiba' ? 3 : ord.status === 'Sedang Menuju Alamat Anda' ? 2 : 1;
      const fillPct = stepIdx === 3 ? '100%' : stepIdx === 2 ? '50%' : '8%';

      document.getElementById('track-status-heading').textContent = ord.status;
      let etaLabel = `Estimasi tiba: ${ord.etaText}`;
      if (ord.status === 'Pesanan Tiba') {
        etaLabel = `Pesanan telah tiba (${ord.podTimestamp || 'Hari ini'})`;
      } else if (ord.status === 'Dibatalkan') {
        etaLabel = 'Pesanan dibatalkan sebelum dijemput kurir';
      } else if (ord.status === 'Gagal') {
        etaLabel = 'Pengiriman gagal, lihat keterangan pada riwayat status';
      }
      document.getElementById('track-eta-text').textContent = etaLabel;

      const badgeSlot = document.getElementById('track-status-badge');
      badgeSlot.className = `status-badge ${Store.statusBadgeClass(ord.status)}`;
      badgeSlot.textContent = ord.status;

      document.getElementById('stepper-fill').style.width = fillPct;
      document.querySelectorAll('.stepper__step').forEach((st, i) => {
        const num = i + 1;
        st.classList.remove('is-done', 'is-active');
        if (num < stepIdx || (stepIdx === 3 && num === 3)) {
          st.classList.add(stepIdx === 3 && num === 3 ? 'is-active' : 'is-done');
        } else if (num === stepIdx) {
          st.classList.add('is-active');
        }
      });

      document.getElementById('track-thumb').innerHTML = productImageHtml(ord.productImage, ord.productName);
      document.getElementById('track-item-title').textContent = `${ord.productName} (${ord.qty}× • ${ord.weightGram}g)`;
      document.getElementById('track-courier-info').textContent = `Kurir: ${ord.courierName} • ${ord.courierVehicle}`;
      document.getElementById('track-route-info').textContent = `${ord.storeName} → ${ord.destAddress} • Ongkir ${Store.formatRp(ord.shippingFee)}`;
      document.getElementById('track-resi-value').textContent = ord.resi;

      // Mini-map rute pengantaran pembeli (OpenStreetMap + pin toko, kurir, rumah)
      const mapMeta = document.getElementById('track-map-meta');
      if (mapMeta) {
        const estMin = Math.max(8, Math.round((Number(ord.distanceKm) || 4) * 3.3));
        mapMeta.textContent = `${Store.formatKm(ord.distanceKm)} • Estimasi ${estMin} menit`;
      }
      if (document.getElementById('buyer-track-map') && global.SendInMap) {
        const showCourierPin = ord.status === 'Dijemput' || ord.status === 'Sedang Menuju Alamat Anda';
        global.SendInMap.initRouteMap('buyer-track-map', {
          storeCoords: ord.storeCoords,
          destCoords: ord.destCoords,
          storeLabel: `UMKM: ${ord.storeName}`,
          storeAddress: ord.storeAddress,
          destLabel: 'Alamat Anda',
          destAddress: ord.destAddress,
          courierLabel: ord.courierName,
          courierVehicle: ord.courierVehicle,
          showCourier: showCourierPin,
          distanceKm: ord.distanceKm
        });
      }

      const tl = document.getElementById('track-timeline');
      tl.innerHTML = ord.timeline.map((row, idx) => `
        <div class="timeline-row ${idx === 0 ? 'is-active' : ''}">
          <div class="timeline-row__time">
            <span>${escapeHtml(row.day)}</span>
            <strong>${escapeHtml(row.time)}</strong>
          </div>
          <div class="timeline-row__rail">
            <span class="timeline-row__dot"></span>
            <span class="timeline-row__line"></span>
          </div>
          <div class="timeline-row__content">
            <div class="timeline-row__title">${escapeHtml(row.title)}</div>
            <div class="timeline-row__desc">${escapeHtml(row.desc)}</div>
          </div>
        </div>
      `).join('');

      const podImg = document.getElementById('track-pod-img');
      const podTs = document.getElementById('track-pod-ts');
      const podTitle = document.getElementById('track-pod-title');
      const podDesc = document.getElementById('track-pod-desc');
      if (ord.podPhoto || ord.status === 'Pesanan Tiba') {
        podImg.src = ord.podPhoto || defaultPodSvgDataUrl();
        podTs.textContent = ord.podTimestamp || 'Selesai';
        podTitle.textContent = 'Foto Bukti Terima Tersimpan ✓';
        podDesc.textContent = `${ord.podNote || 'Paket diterima di alamat tujuan.'} • Tersimpan otomatis: ${ord.podTimestamp || 'Hari ini'} (Khusus foto, tanpa tanda tangan).`;
      } else {
        podImg.src = defaultPodSvgDataUrl();
        podTs.textContent = 'Menunggu Tiba';
        podTitle.textContent = 'Tersedia otomatis saat status "Pesanan Tiba"';
        podDesc.textContent = 'Begitu kurir mengunggah foto paket di lokasi penerima, foto bukti serah terima langsung muncul di sini (tanpa tanda tangan digital).';
      }
    }

    document.getElementById('copy-resi-btn')?.addEventListener('click', () => {
      const val = document.getElementById('track-resi-value')?.textContent || '';
      if (navigator.clipboard) navigator.clipboard.writeText(val);
      showToast(`Nomor resi ${val} disalin.`);
    });

    render();
    global.addEventListener('sendin:state-change', render);
    global.addEventListener('focus', () => Store.refresh());
  }

  // Halaman beranda tugas dan riwayat kurir
  function initKurirHome() {
    const grid = document.getElementById('kurir-tasks-grid');
    if (!grid) return;

    let activeTab = 'aktif';

    function syncOnlineBtn() {
      const state = Store.load();
      document.querySelectorAll('[data-online-toggle]').forEach(btn => {
        btn.classList.toggle('is-offline', !state.courierOnline);
        const lbl = btn.querySelector('[data-online-label]');
        if (lbl) lbl.textContent = state.courierOnline ? 'Online' : 'Offline';
      });
    }

    function render() {
      const state = Store.load();
      syncOnlineBtn();

      const courier = state.couriers[0];
      if (courier) {
        const areaEl = document.getElementById('kurir-fleet-area');
        const infoEl = document.getElementById('kurir-fleet-info');
        if (areaEl) areaEl.textContent = courier.area;
        if (infoEl) infoEl.textContent = `${courier.vehicle} • Kapasitas ${courier.capacity}`;
      }

      const activeTasks = state.orders.filter(o => o.status !== 'Pesanan Tiba' && o.status !== 'Dibatalkan' && o.status !== 'Gagal');
      const historyTasks = state.orders.filter(o => o.status === 'Pesanan Tiba' || o.status === 'Gagal');
      const doneToday = state.orders.filter(o => o.status === 'Pesanan Tiba').length;

      document.querySelectorAll('[data-kpi-active]').forEach(el => { el.textContent = `${activeTasks.length} Paket`; });
      document.querySelectorAll('[data-kpi-done]').forEach(el => { el.textContent = `${doneToday} Paket`; });

      // Update label & status tab Tugas Aktif / Riwayat Tugas
      const tabCounts = { aktif: activeTasks.length, riwayat: historyTasks.length };
      document.querySelectorAll('[data-kurir-tab]').forEach(btn => {
        const key = btn.dataset.kurirTab;
        const base = btn.dataset.label || key;
        btn.textContent = `${base} (${tabCounts[key] ?? 0})`;
        btn.classList.toggle('is-active', key === activeTab);
      });

      const headingEl = document.getElementById('kurir-section-heading');
      const subEl = document.getElementById('kurir-section-sub');
      if (headingEl) {
        headingEl.textContent = activeTab === 'riwayat'
          ? 'Riwayat Tugas Selesai & Gagal'
          : 'Tugas Auto-Assigned (Urutan Rute Terdekat)';
      }
      if (subEl) {
        subEl.textContent = activeTab === 'riwayat'
          ? 'Catatan pengiriman yang telah selesai atau dilaporkan gagal'
          : 'Diurutkan otomatis (estimasi rute)';
      }

      if (activeTab === 'riwayat') {
        if (!historyTasks.length) {
          grid.innerHTML = `<div class="card" style="grid-column:1/-1;text-align:center;padding:40px;">
            <p class="h3">Belum ada riwayat tugas</p>
            <p class="text-secondary" style="margin-top:6px;">Pesanan yang sudah tiba atau dilaporkan gagal akan tampil di sini.</p>
          </div>`;
          return;
        }

        grid.innerHTML = historyTasks.map(ord => {
          const isDone = ord.status === 'Pesanan Tiba';
          const infoText = isDone
            ? `${ord.podTimestamp || ord.date} • ${ord.podNote || 'Diterima langsung oleh penerima'}`
            : (ord.timeline?.[0]?.desc || 'Pengiriman dilaporkan gagal');
          return `<article class="task-card">
            <div class="order-card__head">
              <div>
                <div class="h3" style="font-size:17px;">${escapeHtml(ord.resi)}</div>
                <div class="text-secondary" style="font-size:12px;">${escapeHtml(ord.date)} • ${Store.formatKm(ord.distanceKm)} • ${Store.formatKg(ord.weightGram)}</div>
              </div>
              <span class="status-badge ${Store.statusBadgeClass(ord.status)}">${escapeHtml(ord.status)}</span>
            </div>
            <div class="route-inset">
              <div class="route-point">
                <span class="route-point__dot route-point__dot--pickup"></span>
                <div>
                  <div style="font-weight:600;font-size:13px;">Jemput: ${escapeHtml(ord.storeName)} (UMKM)</div>
                  <div class="text-secondary" style="font-size:12px;">${escapeHtml(ord.storeAddress)}</div>
                </div>
              </div>
              <div class="route-point">
                <span class="route-point__dot route-point__dot--drop"></span>
                <div>
                  <div style="font-weight:600;font-size:13px;">Antar: ${escapeHtml(ord.buyerName)} (Pembeli)</div>
                  <div class="text-secondary" style="font-size:12px;">${escapeHtml(ord.destAddress)}</div>
                </div>
              </div>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;font-size:13px;">
              <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                <div class="mini-prod-thumb">${productImageHtml(ord.productImage, ord.productName)}</div>
                <span style="font-weight:500;">${ord.qty}× ${escapeHtml(ord.productName)} (${ord.weightGram}g)</span>
              </div>
              <strong class="text-accent" style="flex-shrink:0;">Ongkir ${Store.formatRp(ord.shippingFee)}</strong>
            </div>
            <div style="background:var(--color-bg-surface);padding:10px 12px;border-radius:10px;font-size:12px;" class="text-secondary">
              ${isDone ? '✓ ' : '⚠ '}${escapeHtml(infoText)}
            </div>
          </article>`;
        }).join('');
        return;
      }

      if (!activeTasks.length) {
        grid.innerHTML = `<div class="card" style="grid-column:1/-1;text-align:center;padding:40px;">
          <p class="h3">Semua tugas selesai!</p>
          <p class="text-secondary" style="margin-top:6px;">Tetap aktifkan mode Online untuk menerima penugasan otomatis berikutnya.</p>
        </div>`;
        return;
      }

      grid.innerHTML = activeTasks.map((ord, idx) => {
        const isFirst = idx === 0;
        let ctaHtml = '';
        if (ord.status === 'Menunggu') {
          ctaHtml = `<button type="button" class="btn btn-secondary btn-full" data-kurir-step="Dijemput" data-resi="${escapeHtml(ord.resi)}">Mulai Jemput di Gerai UMKM</button>`;
        } else if (ord.status === 'Dijemput') {
          ctaHtml = `<button type="button" class="btn btn-primary btn-full" data-kurir-step="Sedang Menuju Alamat Anda" data-resi="${escapeHtml(ord.resi)}">Konfirmasi: Sedang Menuju Alamat Anda</button>`;
        } else {
          ctaHtml = `<a href="/kurir/rute.html?resi=${encodeURIComponent(ord.resi)}" class="btn btn-primary btn-full">Buka Peta Rute &amp; Selesaikan</a>`;
        }

        return `<article class="task-card ${isFirst ? 'task-card--priority' : ''}">
          <div class="order-card__head">
            <div>
              <div class="h3" style="font-size:17px;">${escapeHtml(ord.resi)}</div>
              <div class="text-secondary" style="font-size:12px;">Rute #${idx + 1} • Auto-assigned • ${Store.formatKm(ord.distanceKm)} • ${Store.formatKg(ord.weightGram)}</div>
            </div>
            <span class="status-badge ${Store.statusBadgeClass(ord.status)}">${escapeHtml(ord.status)}</span>
          </div>
          <div class="route-inset">
            <div class="route-point">
              <span class="route-point__dot route-point__dot--pickup"></span>
              <div>
                <div style="font-weight:600;font-size:13px;">Jemput: ${escapeHtml(ord.storeName)} (UMKM)</div>
                <div class="text-secondary" style="font-size:12px;">${escapeHtml(ord.storeAddress)}</div>
              </div>
            </div>
            <div class="route-point">
              <span class="route-point__dot route-point__dot--drop"></span>
              <div>
                <div style="font-weight:600;font-size:13px;">Antar: ${escapeHtml(ord.buyerName)} (Pembeli)</div>
                <div class="text-secondary" style="font-size:12px;">${escapeHtml(ord.destAddress)}</div>
              </div>
            </div>
          </div>
          <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;font-size:13px;">
            <div style="display:flex;align-items:center;gap:10px;min-width:0;">
              <div class="mini-prod-thumb">${productImageHtml(ord.productImage, ord.productName)}</div>
              <span style="font-weight:500;">${ord.qty}× ${escapeHtml(ord.productName)} (${ord.weightGram}g)</span>
            </div>
            <strong class="text-accent" style="flex-shrink:0;">Ongkir ${Store.formatRp(ord.shippingFee)}</strong>
          </div>
          <div>${ctaHtml}</div>
        </article>`;
      }).join('');

      grid.querySelectorAll('[data-kurir-step]').forEach(btn => {
        btn.addEventListener('click', async () => {
          const resi = btn.dataset.resi;
          const next = btn.dataset.kurirStep;
          btn.disabled = true;
          try {
            await Store.updateOrderStatus(resi, next);
            showToast(`Status ${resi} diperbarui: ${next}`);
            if (next === 'Sedang Menuju Alamat Anda') {
              setTimeout(() => {
                global.location.href = `/kurir/rute.html?resi=${encodeURIComponent(resi)}`;
              }, 350);
            } else {
              render();
            }
          } catch (err) {
            showToast(err.message || 'Gagal memperbarui status.');
            btn.disabled = false;
          }
        });
      });
    }

    document.querySelectorAll('[data-kurir-tab]').forEach(btn => {
      btn.addEventListener('click', () => {
        activeTab = btn.dataset.kurirTab;
        render();
      });
    });

    document.querySelectorAll('[data-online-toggle]').forEach(btn => {
      btn.addEventListener('click', async () => {
        try {
          const isOnline = await Store.toggleCourierOnline();
          syncOnlineBtn();
          showToast(isOnline ? 'Mode Online aktif: Siap menerima tugas otomatis.' : 'Mode Offline: Penugasan dijeda sementara.');
        } catch (err) {
          showToast(err.message || 'Gagal mengubah status online.');
        }
      });
    });

    render();
    global.addEventListener('sendin:state-change', render);
    global.addEventListener('focus', () => Store.refresh());
  }

  // Halaman detail rute pengantaran kurir
  function initKurirRute() {
    const mapEl = document.getElementById('kurir-route-map');
    if (!mapEl) return;

    const params = new URLSearchParams(global.location.search);
    const reqResi = params.get('resi');
    const state = Store.load();
    const ord = (reqResi && state.orders.find(o => o.resi === reqResi))
      || state.orders.find(o => o.status !== 'Pesanan Tiba' && o.status !== 'Dibatalkan' && o.status !== 'Gagal')
      || state.orders[0];

    if (!ord) {
      const panel = document.querySelector('.rute-panel');
      if (panel) {
        panel.innerHTML = `<div class="card" style="text-align:center;padding:32px;">
          <p class="h3">Belum ada tugas pengantaran aktif</p>
          <a href="/kurir/index.html" class="btn btn-primary" style="margin-top:14px;">Kembali ke Beranda Tugas</a>
        </div>`;
      }
      return;
    }

    document.getElementById('rute-resi').textContent = ord.resi;
    document.getElementById('rute-buyer-name').textContent = ord.buyerName;
    document.getElementById('rute-buyer-phone').textContent = ord.buyerPhone;
    document.getElementById('rute-call-link').href = `tel:${ord.buyerPhone.replace(/[^0-9+]/g, '')}`;
    document.getElementById('rute-address').textContent = ord.destAddress;
    document.getElementById('rute-note').textContent = `Catatan: ${ord.destNote || 'Antar ke alamat penerima'}`;
    document.getElementById('rute-item').textContent = `${ord.qty}× ${ord.productName}`;
    document.getElementById('rute-store').textContent = `Gerai Jemput: ${ord.storeName} (${ord.storeAddress})`;
    document.getElementById('rute-weight').textContent = `Berat: ${Store.formatKg(ord.weightGram)}`;
    document.getElementById('rute-fee').textContent = `Ongkir: ${Store.formatRp(ord.shippingFee)}`;
    document.getElementById('rute-dist').textContent = `Jarak: ${Store.formatKm(ord.distanceKm)}`;
    document.getElementById('rute-eta-pill').textContent = `${Store.formatKm(ord.distanceKm)} • Estimasi ${Math.max(8, Math.round(ord.distanceKm * 3.3))} Menit (OpenStreetMap)`;

    const ctaBtn = document.getElementById('rute-primary-cta');
    const failBtn = document.getElementById('rute-fail-btn');
    const statusBanner = document.getElementById('rute-status-banner');
    const headerBadge = document.getElementById('rute-header-badge');
    const stepsBox = document.getElementById('rute-steps');

    function renderSteps(status) {
      if (!stepsBox) return;
      if (status === 'Menunggu') {
        stepsBox.innerHTML = `
          <strong class="text-accent">1. Jemput Paket di Gerai UMKM (Langkah Berikutnya)</strong>
          <span class="text-muted">2. Menuju Alamat Pembeli</span>
          <span class="text-muted">3. Tiba di Lokasi &amp; Unggah Foto Bukti Terima</span>`;
      } else if (status === 'Dijemput') {
        stepsBox.innerHTML = `
          <span class="text-secondary">1. Paket Dijemput dari UMKM ✓</span>
          <strong class="text-accent">2. Konfirmasi Menuju Alamat Pembeli</strong>
          <span class="text-muted">3. Tiba di Lokasi &amp; Unggah Foto Bukti Terima</span>`;
      } else if (status === 'Sedang Menuju Alamat Anda') {
        stepsBox.innerHTML = `
          <span class="text-secondary">1. Paket Dijemput dari UMKM ✓</span>
          <strong class="text-accent">2. Menuju Alamat Pembeli (Sedang Berlangsung)</strong>
          <span class="text-muted">3. Tiba di Lokasi &amp; Unggah Foto Bukti Terima</span>`;
      } else if (status === 'Pesanan Tiba') {
        stepsBox.innerHTML = `
          <span class="text-secondary">1. Paket Dijemput dari UMKM ✓</span>
          <span class="text-secondary">2. Menuju Alamat Pembeli ✓</span>
          <strong class="text-accent">3. Pesanan Tiba &amp; Foto Bukti Tersimpan ✓</strong>`;
      } else {
        stepsBox.innerHTML = `<strong style="color:#B91C1C;">Status Akhir: ${escapeHtml(status)}</strong>`;
      }
    }

    function syncAction() {
      const fresh = Store.load().orders.find(o => o.resi === ord.resi) || ord;
      const isActive = fresh.status === 'Menunggu' || fresh.status === 'Dijemput' || fresh.status === 'Sedang Menuju Alamat Anda';

      statusBanner.textContent = `✓ Status aktif: ${fresh.status} (Sinkron Live)`;
      if (headerBadge) {
        headerBadge.textContent = fresh.status;
        headerBadge.className = 'kpi-pill ' + (fresh.status === 'Pesanan Tiba' ? 'kpi-pill--emerald' : isActive ? 'kpi-pill--lime' : 'kpi-pill--dark');
      }
      renderSteps(fresh.status);

      if (failBtn) {
        failBtn.style.display = isActive ? 'inline-flex' : 'none';
        failBtn.onclick = () => {
          openFailModal(fresh.resi, () => {
            showToast(`Pengiriman ${fresh.resi} ditandai Gagal.`);
            setTimeout(() => { global.location.href = '/kurir/index.html'; }, 450);
          });
        };
      }

      if (fresh.status === 'Menunggu' || fresh.status === 'Dijemput') {
        ctaBtn.textContent = 'Konfirmasi: Sedang Menuju Alamat Anda';
        ctaBtn.onclick = async () => {
          ctaBtn.disabled = true;
          try {
            await Store.updateOrderStatus(fresh.resi, 'Sedang Menuju Alamat Anda');
            showToast('Status diperbarui: Sedang Menuju Alamat Anda');
            syncAction();
          } catch (err) {
            showToast(err.message || 'Gagal memperbarui status.');
          } finally {
            ctaBtn.disabled = false;
          }
        };
      } else if (fresh.status === 'Sedang Menuju Alamat Anda') {
        ctaBtn.textContent = 'Tiba di Lokasi & Foto Bukti';
        ctaBtn.onclick = () => {
          global.location.href = `/kurir/bukti.html?resi=${encodeURIComponent(fresh.resi)}`;
        };
      } else {
        ctaBtn.textContent = 'Kembali ke Beranda Tugas';
        ctaBtn.onclick = () => {
          global.location.href = '/kurir/index.html';
        };
      }
    }

    syncAction();

    global.SendInMap?.initRouteMap('kurir-route-map', {
      storeCoords: ord.storeCoords,
      destCoords: ord.destCoords,
      storeLabel: `UMKM: ${ord.storeName}`,
      storeAddress: ord.storeAddress,
      destLabel: `Tujuan: ${ord.buyerName}`,
      destAddress: ord.destAddress,
      courierLabel: ord.courierName,
      courierVehicle: ord.courierVehicle,
      showCourier: true,
      distanceKm: ord.distanceKm
    });
  }

  // Halaman unggah foto bukti serah terima kurir
  function initKurirBukti() {
    const fileInp = document.getElementById('pod-file-input');
    if (!fileInp) return;

    const params = new URLSearchParams(global.location.search);
    const reqResi = params.get('resi');
    const state = Store.load();
    const ord = (reqResi && state.orders.find(o => o.resi === reqResi))
      || state.orders.find(o => o.status !== 'Pesanan Tiba' && o.status !== 'Dibatalkan' && o.status !== 'Gagal')
      || state.orders[0];

    const backLink = document.getElementById('bukti-back-link');
    if (backLink && (reqResi || ord?.resi)) {
      backLink.href = `/kurir/rute.html?resi=${encodeURIComponent(reqResi || ord.resi)}`;
    }
    if (!ord) return;

    document.querySelectorAll('[data-pod-resi]').forEach(el => { el.textContent = ord.resi; });
    document.querySelectorAll('[data-pod-buyer]').forEach(el => { el.textContent = ord.buyerName; });
    document.getElementById('pod-sum-addr').textContent = ord.destAddress;
    document.getElementById('pod-sum-item').textContent = `${ord.qty}× ${ord.productName} • ${Store.formatKg(ord.weightGram)}`;
    document.getElementById('pod-sum-courier').textContent = `${ord.courierName} (${ord.courierVehicle})`;

    const previewWrap = document.getElementById('pod-preview-card');
    const previewImg = document.getElementById('pod-preview-img');
    const watermark = document.getElementById('pod-watermark');
    const submitBtn = document.getElementById('pod-submit-btn');
    const noteInp = document.getElementById('pod-note-input');
    let selectedFileOrBlob = null;
    let previewObjectUrl = null;

    function setPhoto(fileOrBlob, previewSrc) {
      if (previewObjectUrl) {
        URL.revokeObjectURL(previewObjectUrl);
        previewObjectUrl = null;
      }
      selectedFileOrBlob = fileOrBlob;
      if (fileOrBlob && previewSrc) {
        previewImg.src = previewSrc;
        watermark.textContent = `${Store.nowDateFull()} • ${ord.destAddress.split(',')[0]}`;
        previewWrap.style.display = 'flex';
        submitBtn.disabled = false;
      } else {
        previewWrap.style.display = 'none';
        submitBtn.disabled = true;
      }
    }

    // Tombol selesai tetap nonaktif sebelum foto dipilih
    setPhoto(null, null);

    fileInp.addEventListener('change', () => {
      const file = fileInp.files?.[0];
      if (!file) return;
      const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
      if (!validTypes.includes(file.type)) {
        showToast('Format foto harus JPG, PNG, atau WEBP.');
        fileInp.value = '';
        return;
      }
      if (file.size > 5 * 1024 * 1024) {
        showToast('Ukuran foto maksimal 5 MB.');
        fileInp.value = '';
        return;
      }
      previewObjectUrl = URL.createObjectURL(file);
      setPhoto(file, previewObjectUrl);
    });

    // Foto simulasi PNG asli agar alur upload multipart ke uploads/pod/ dapat diuji tanpa kamera
    document.getElementById('pod-use-sample-btn')?.addEventListener('click', () => {
      const canvas = document.createElement('canvas');
      canvas.width = 640;
      canvas.height = 400;
      const ctx = canvas.getContext('2d');
      ctx.fillStyle = '#DCE2E9';
      ctx.fillRect(0, 0, 640, 400);
      ctx.fillStyle = '#B5BFC9';
      ctx.fillRect(0, 265, 640, 135);
      ctx.fillStyle = '#C49A6C';
      ctx.fillRect(210, 115, 220, 175);
      ctx.fillStyle = '#B8E62E';
      ctx.fillRect(298, 115, 44, 175);
      ctx.fillStyle = '#FFFFFF';
      ctx.fillRect(228, 178, 56, 36);
      ctx.fillStyle = '#0F1115';
      ctx.font = 'bold 16px sans-serif';
      ctx.fillText(`SendIn POD • ${ord.resi}`, 24, 38);
      ctx.font = '14px sans-serif';
      ctx.fillText(`${Store.nowDateFull()}`, 24, 60);
      canvas.toBlob(blob => {
        if (!blob) return;
        const demoFile = new File([blob], `pod_${ord.resi}.png`, { type: 'image/png' });
        previewObjectUrl = URL.createObjectURL(demoFile);
        setPhoto(demoFile, previewObjectUrl);
        showToast('Foto bukti contoh siap diunggah ke server.');
      }, 'image/png');
    });

    document.getElementById('pod-retake-btn')?.addEventListener('click', () => {
      fileInp.value = '';
      setPhoto(null, null);
    });

    document.querySelectorAll('[data-note-chip]').forEach(chip => {
      chip.addEventListener('click', () => {
        noteInp.value = chip.dataset.noteChip;
        document.querySelectorAll('[data-note-chip]').forEach(c => c.classList.toggle('is-active', c === chip));
      });
    });

    submitBtn.addEventListener('click', async () => {
      if (!selectedFileOrBlob) return;
      submitBtn.disabled = true;
      submitBtn.textContent = 'Mengunggah Foto Bukti...';
      try {
        await Store.uploadPodPhoto(
          ord.resi,
          selectedFileOrBlob,
          noteInp.value.trim() || 'Diterima langsung oleh penerima'
        );
        showToast(`Pengiriman ${ord.resi} selesai! Foto disimpan di uploads/pod/ & MariaDB.`);
        setTimeout(() => {
          global.location.href = '/kurir/index.html';
        }, 650);
      } catch (err) {
        showToast(err.message || 'Gagal mengunggah foto bukti.');
        submitBtn.disabled = false;
        submitBtn.textContent = 'Selesaikan Pengiriman ✓';
      }
    });
  }

  // Halaman dashboard SLA admin
  function initAdminDashboard() {
    const tbl = document.getElementById('admin-recent-tbody');
    if (!tbl) return;

    const bulanId = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    function fmtShortDate(iso) {
      if (!iso) return '';
      const [y, m, d] = iso.split('-').map(Number);
      return `${d} ${bulanId[(m || 1) - 1]} ${y}`;
    }

    function render() {
      const state = Store.load();
      const kpis = state.kpis || {};
      const activeOrders = state.orders.filter(o => o.status !== 'Pesanan Tiba' && o.status !== 'Dibatalkan' && o.status !== 'Gagal');
      const onlineCouriers = state.couriers.filter(c => c.status !== 'Nonaktif');
      const avgFee = Number(kpis.avgFee || 0);

      const setPill = (el, text, ok) => {
        if (!el) return;
        el.textContent = text;
        el.classList.remove('kpi-pill--lime', 'kpi-pill--soft', 'kpi-pill--dark');
        el.classList.add(ok ? el.dataset.okClass : 'kpi-pill--dark');
      };

      const onTime = kpis.onTimePct;
      const kpiOnTime = document.getElementById('kpi-ontime-pct');
      if (kpiOnTime) kpiOnTime.textContent = (onTime === null || onTime === undefined) ? '-' : `${Number(onTime).toFixed(1).replace('.', ',')}%`;
      setPill(
        document.getElementById('kpi-ontime-pill'),
        (onTime === null || onTime === undefined) ? 'Belum ada pengiriman selesai' : (onTime >= 95 ? 'Target ≥95% ✓' : 'Di bawah target 95%'),
        onTime !== null && onTime !== undefined && onTime >= 95
      );
      setPill(
        document.getElementById('kpi-fee-pill'),
        avgFee === 0 ? 'Belum ada data' : (avgFee <= 10200 ? 'Target ≤Rp10.200 ✓' : 'Di atas target Rp10.200'),
        avgFee > 0 && avgFee <= 10200
      );

      const kpiTotal = document.getElementById('kpi-total-orders');
      if (kpiTotal) kpiTotal.textContent = `${state.orders.length} total pesanan tercatat`;
      const kpiFee = document.getElementById('kpi-avg-fee');
      if (kpiFee) kpiFee.textContent = Store.formatRp(avgFee);
      const kpiActive = document.getElementById('kpi-active-count');
      if (kpiActive) kpiActive.textContent = `${activeOrders.length} Paket`;
      const kpiOnline = document.getElementById('kpi-online-couriers');
      if (kpiOnline) kpiOnline.textContent = `${onlineCouriers.length} Kurir Online`;
      const kpiDispute = document.getElementById('kpi-dispute-count');
      if (kpiDispute) kpiDispute.textContent = `${Number(kpis.disputeOrders || 0)} Kasus`;
      document.querySelectorAll('[data-online-couriers-short]').forEach(el => {
        el.textContent = `${onlineCouriers.length} Online`;
      });

      // Grafik tren SLA 7 hari terakhir dari MariaDB
      const chartEl = document.getElementById('admin-sla-chart');
      const rangeEl = document.getElementById('admin-sla-range');
      const trend = Array.isArray(state.slaTrend) ? state.slaTrend : [];
      if (rangeEl && trend.length) {
        rangeEl.textContent = `${fmtShortDate(trend[0].date)} – ${fmtShortDate(trend[trend.length - 1].date)}`;
      }
      if (chartEl) {
        const barsHtml = trend.map(pt => {
          const pct = pt.pct;
          const heightPct = pct === null || pct === undefined ? 4 : Math.max(25, Math.min(95, (Number(pct) - 90) * 10));
          const label = pct === null || pct === undefined ? '–' : `${Number(pct).toFixed(1).replace('.', ',')}%`;
          return `<div class="sla-bar-col ${pt.today ? 'sla-bar-col--today' : ''}">
            <span class="sla-bar__pct">${label}</span>
            <div class="sla-bar ${pt.today ? 'sla-bar--today' : ''}" style="height:${Math.round(heightPct)}%;"></div>
            <span class="sla-bar__day">${escapeHtml(pt.day)}</span>
          </div>`;
        }).join('');
        chartEl.innerHTML = `<span class="sla-chart__target-label">Target ≥95%</span>
          <div class="sla-chart__target" aria-hidden="true"></div>${barsHtml}`;
      }

      const cList = document.getElementById('admin-active-couriers');
      if (cList) {
        cList.innerHTML = state.couriers.slice(0, 4).map(c => {
          const isAct = c.status === 'Mengantar';
          const pillCls = isAct ? 'kpi-pill--lime' : c.status === 'Tersedia' ? 'kpi-pill--emerald' : '';
          return `<div style="display:flex;justify-content:space-between;align-items:center;padding:10px 12px;border-radius:12px;background:var(--color-bg-surface);">
            <div>
              <div style="font-weight:600;font-size:13px;">${escapeHtml(c.name)}</div>
              <div class="text-secondary" style="font-size:11px;">${escapeHtml(c.vehicle)} • ${escapeHtml(c.area)}</div>
            </div>
            <span class="kpi-pill ${pillCls}" style="${!pillCls ? 'background:#E5E7EB;color:#6B7280;' : ''}">${escapeHtml(c.status)}</span>
          </div>`;
        }).join('');
      }

      tbl.innerHTML = state.orders.slice(0, 6).map(o => `
        <tr>
          <td><strong>${escapeHtml(o.resi)}</strong></td>
          <td>
            <div style="display:flex;align-items:center;gap:10px;">
              <div class="mini-prod-thumb" style="width:36px;height:36px;">${productImageHtml(o.productImage, o.productName)}</div>
              <div>
                <strong>${escapeHtml(o.productName)}</strong>
                <div class="text-secondary" style="font-size:11px;">${escapeHtml(o.storeName)}</div>
              </div>
            </div>
          </td>
          <td class="text-secondary">${escapeHtml(o.courierName)}</td>
          <td><strong>${Store.formatRp(o.shippingFee)}</strong></td>
          <td><span class="status-badge ${Store.statusBadgeClass(o.status)}">${escapeHtml(o.status)}</span></td>
          <td><a href="/admin/pantau.html?resi=${encodeURIComponent(o.resi)}" class="btn btn-secondary btn-sm" style="color:var(--color-accent-lime-bright);">Pantau</a></td>
        </tr>
      `).join('');
    }

    render();
    global.addEventListener('sendin:state-change', render);
    global.addEventListener('focus', () => Store.refresh());
  }

  // Halaman pantau pengiriman admin
  function initAdminPantau() {
    const listEl = document.getElementById('pantau-order-list');
    if (!listEl) return;

    const params = new URLSearchParams(global.location.search);
    let selectedResi = params.get('resi') || null;
    let activeFilter = 'Semua';
    let query = '';

    function renderDetail(ord) {
      if (!ord) return;
      const thumbSlot = document.getElementById('pantau-prod-thumb');
      if (thumbSlot) thumbSlot.innerHTML = productImageHtml(ord.productImage, ord.productName);
      document.getElementById('pantau-resi').textContent = ord.resi;
      document.getElementById('pantau-meta').textContent = `${ord.courierName} (${ord.courierVehicle}) • ${ord.buyerName}`;
      const bd = document.getElementById('pantau-badge');
      bd.className = `status-badge ${Store.statusBadgeClass(ord.status)}`;
      bd.textContent = ord.status;

      global.SendInMap?.initRouteMap('admin-pantau-map', {
        storeCoords: ord.storeCoords,
        destCoords: ord.destCoords,
        storeLabel: ord.storeName,
        storeAddress: ord.storeAddress,
        destLabel: ord.buyerName,
        destAddress: ord.destAddress,
        courierLabel: ord.courierName,
        courierVehicle: ord.courierVehicle,
        showCourier: true,
        distanceKm: ord.distanceKm
      });

      const tl = document.getElementById('pantau-timeline');
      tl.innerHTML = ord.timeline.map((row, idx) => `
        <div class="timeline-row ${idx === 0 ? 'is-active' : ''}">
          <div class="timeline-row__time"><span>${escapeHtml(row.day)}</span><strong>${escapeHtml(row.time)}</strong></div>
          <div class="timeline-row__rail"><span class="timeline-row__dot"></span><span class="timeline-row__line"></span></div>
          <div class="timeline-row__content">
            <div class="timeline-row__title">${escapeHtml(row.title)}</div>
            <div class="timeline-row__desc">${escapeHtml(row.desc)}</div>
          </div>
        </div>
      `).join('');

      document.getElementById('pantau-pod-img').src = ord.podPhoto || defaultPodSvgDataUrl();
      document.getElementById('pantau-pod-desc').textContent = ord.podTimestamp
        ? `${ord.podTimestamp} • ${ord.podNote || 'Foto bukti diterima'} (Foto saja tanpa tanda tangan).`
        : 'Menunggu kurir mengunggah foto bukti terima saat paket sampai (Foto saja tanpa tanda tangan).';
      document.getElementById('pantau-pod-tag').textContent = ord.status === 'Pesanan Tiba' ? 'Terverifikasi Sistem ✓' : 'Menunggu Bukti Foto';

      // Tombol admin untuk menandai pesanan aktif sebagai Gagal/Sengketa lewat modal SendIn
      const adminFailBtn = document.getElementById('pantau-fail-btn');
      if (adminFailBtn) {
        const isActive = ord.status === 'Menunggu' || ord.status === 'Dijemput' || ord.status === 'Sedang Menuju Alamat Anda';
        adminFailBtn.style.display = isActive ? 'inline-flex' : 'none';
        adminFailBtn.onclick = () => {
          openFailModal(ord.resi, () => {
            showToast(`Pesanan ${ord.resi} ditandai Gagal.`);
            render();
          });
        };
      }
    }

    function render() {
      const state = Store.load();
      const filtered = state.orders.filter(o => {
        const mF = activeFilter === 'Semua' || o.status === activeFilter;
        const mQ = !query || o.resi.toLowerCase().includes(query) || o.buyerName.toLowerCase().includes(query) || o.courierName.toLowerCase().includes(query);
        return mF && mQ;
      });

      if (!selectedResi || !filtered.some(o => o.resi === selectedResi)) {
        selectedResi = filtered[0]?.resi || state.orders[0]?.resi;
      }

      listEl.innerHTML = filtered.map(o => `
        <button type="button" class="pantau-item ${o.resi === selectedResi ? 'is-selected' : ''}" data-select-resi="${escapeHtml(o.resi)}">
          <div style="display:flex;justify-content:space-between;align-items:center;width:100%;">
            <strong>${escapeHtml(o.resi)}</strong>
            <strong>${Store.formatRp(o.shippingFee)}</strong>
          </div>
          <div><span class="status-badge ${Store.statusBadgeClass(o.status)}">${escapeHtml(o.status)}</span></div>
          <div style="display:flex;align-items:center;gap:10px;width:100%;">
            <div class="mini-prod-thumb" style="width:40px;height:40px;">${productImageHtml(o.productImage, o.productName)}</div>
            <div style="min-width:0;">
              <div style="font-size:13px;font-weight:600;">${escapeHtml(o.productName)} (${escapeHtml(o.storeName)})</div>
              <div class="text-secondary" style="font-size:12px;">Kurir Auto-Assigned: ${escapeHtml(o.courierName)}</div>
            </div>
          </div>
        </button>
      `).join('');

      listEl.querySelectorAll('[data-select-resi]').forEach(btn => {
        btn.addEventListener('click', () => {
          selectedResi = btn.dataset.selectResi;
          render();
        });
      });

      renderDetail(state.orders.find(o => o.resi === selectedResi));
    }

    document.querySelectorAll('[data-pantau-filter]').forEach(btn => {
      btn.addEventListener('click', () => {
        activeFilter = btn.dataset.pantauFilter;
        document.querySelectorAll('[data-pantau-filter]').forEach(b => b.classList.toggle('is-active', b === btn));
        render();
      });
    });

    document.getElementById('pantau-search')?.addEventListener('input', e => {
      query = e.target.value.trim().toLowerCase();
      render();
    });

    render();
    global.addEventListener('sendin:state-change', render);
    global.addEventListener('focus', () => Store.refresh());
  }

  // Halaman manajemen kurir dan tarif admin
  function initAdminKurirTarif() {
    const tbody = document.getElementById('admin-couriers-tbody');
    if (!tbody) return;

    const tabBtns = document.querySelectorAll('[data-kt-tab]');
    const tabPanels = document.querySelectorAll('[data-kt-panel]');
    const courierDlg = document.getElementById('courier-modal');
    const courierForm = document.getElementById('courier-form');

    tabBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        const target = btn.dataset.ktTab;
        tabBtns.forEach(b => b.classList.toggle('is-active', b.dataset.ktTab === target));
        tabPanels.forEach(p => { p.style.display = p.dataset.ktPanel === target ? 'block' : 'none'; });
      });
    });

    function renderCouriers() {
      const state = Store.load();
      if (!state.couriers.length) {
        tbody.innerHTML = `<tr>
          <td colspan="5" style="text-align:center;padding:28px;" class="text-secondary">
            Belum ada data kurir mitra terdaftar.
          </td>
        </tr>`;
        return;
      }
      tbody.innerHTML = state.couriers.map(c => {
        const stStyle = c.status === 'Mengantar'
          ? 'background:var(--color-accent-lime);color:var(--color-text-primary);'
          : c.status === 'Tersedia'
            ? 'background:var(--color-status-done-bg);color:var(--color-status-done-text);'
            : 'background:var(--color-border-default);color:var(--color-text-secondary);';
        return `<tr>
          <td><strong>${escapeHtml(c.name)}</strong></td>
          <td>${escapeHtml(c.vehicle)}</td>
          <td class="text-secondary">${escapeHtml(c.capacity)}</td>
          <td class="text-secondary">${escapeHtml(c.area)}</td>
          <td>
            <button type="button" class="kpi-pill" style="${stStyle}" data-cycle-courier="${c.id}" title="Klik untuk ganti status">● ${escapeHtml(c.status)}</button>
          </td>
        </tr>`;
      }).join('');

      tbody.querySelectorAll('[data-cycle-courier]').forEach(btn => {
        btn.addEventListener('click', async () => {
          btn.disabled = true;
          try {
            const updated = await Store.cycleCourierStatus(btn.dataset.cycleCourier);
            showToast(`Status ${updated.name} diubah menjadi ${updated.status}.`);
            renderCouriers();
          } catch (err) {
            showToast(err.message || 'Gagal mengubah status kurir.');
            btn.disabled = false;
          }
        });
      });
    }

    document.getElementById('add-courier-btn')?.addEventListener('click', () => {
      courierForm.reset();
      document.getElementById('c-id').value = '';
      document.getElementById('courier-modal-title').textContent = 'Tambah Kurir Mitra';
      courierDlg.showModal();
    });

    courierForm?.addEventListener('submit', async e => {
      e.preventDefault();
      try {
        await Store.saveCourier({
          id: document.getElementById('c-id').value ? Number(document.getElementById('c-id').value) : null,
          name: document.getElementById('c-name').value.trim(),
          vehicle: document.getElementById('c-vehicle').value.trim(),
          capacity: document.getElementById('c-capacity').value.trim(),
          area: document.getElementById('c-area').value.trim(),
          status: document.getElementById('c-status').value
        });
        courierDlg.close();
        showToast('Data kurir mitra berhasil disimpan ke MariaDB.');
        renderCouriers();
      } catch (err) {
        showToast(err.message || 'Gagal menyimpan data kurir.');
      }
    });

    const baseInp = document.getElementById('t-base');
    const kmInp = document.getElementById('t-per-km');
    const kgInp = document.getElementById('t-per-kg');
    const simKmInp = document.getElementById('sim-km');
    const simKgInp = document.getElementById('sim-kg');

    const initTariff = Store.load().tariff;
    baseInp.value = initTariff.base;
    kmInp.value = initTariff.perKm;
    kgInp.value = initTariff.perKg;

    function updateSim() {
      const custom = { base: Number(baseInp.value) || 0, baseKm: 2, perKm: Number(kmInp.value) || 0, perKg: Number(kgInp.value) || 0 };
      const km = Math.max(0.5, Number(simKmInp.value) || 4.2);
      const kg = Math.max(0.1, Number(simKgInp.value) || 0.8);
      const res = Store.calculateTariff(km, kg * 1000, custom);

      document.getElementById('sim-base-fee').textContent = Store.formatRp(res.baseFee);
      document.getElementById('sim-dist-label').textContent = `Tambahan Jarak (${res.extraKm.toFixed(1).replace('.', ',')} km × ${Store.formatRp(custom.perKm)})`;
      document.getElementById('sim-dist-fee').textContent = Store.formatRp(res.distFee);
      document.getElementById('sim-weight-label').textContent = `Biaya Berat (${kg.toFixed(1).replace('.', ',')} kg × ${Store.formatRp(custom.perKg)})`;
      document.getElementById('sim-weight-fee').textContent = Store.formatRp(res.weightFee);
      document.getElementById('sim-total').textContent = Store.formatRp(res.total);

      const slaCheck = document.getElementById('sim-sla-check');
      slaCheck.textContent = res.total <= 10200
        ? '✓ Sesuai target rata-rata ongkir ≤Rp10.200'
        : '⚠ Di atas target rata-rata ongkir Rp10.200';
    }

    [baseInp, kmInp, kgInp, simKmInp, simKgInp].forEach(inp => inp?.addEventListener('input', updateSim));

    document.getElementById('tariff-form')?.addEventListener('submit', async e => {
      e.preventDefault();
      try {
        await Store.saveTariff(baseInp.value, kmInp.value, kgInp.value);
        showToast('Pengaturan tarif otomatis disimpan di MariaDB & langsung berlaku di Checkout!');
        updateSim();
      } catch (err) {
        showToast(err.message || 'Gagal menyimpan pengaturan tarif.');
      }
    });

    renderCouriers();
    updateSim();
  }

  // Halaman kelola produk katalog admin
  function initAdminProducts() {
    const tbody = document.getElementById('admin-products-tbody');
    if (!tbody) return;

    const dlg = document.getElementById('product-drawer-modal');
    const form = document.getElementById('product-form');
    let activeCat = 'Semua';
    let query = '';

    function render() {
      const state = Store.load();
      const items = state.products.filter(p => {
        const mC = activeCat === 'Semua' || p.category === activeCat;
        const mQ = !query || p.name.toLowerCase().includes(query) || p.store.toLowerCase().includes(query);
        return mC && mQ;
      });

      tbody.innerHTML = items.map(p => `
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:12px;">
              <div class="mini-prod-thumb">${productImageHtml(p.image, p.name)}</div>
              <div>
                <strong>${escapeHtml(p.name)}</strong>
                <div class="text-secondary" style="font-size:12px;">${escapeHtml(p.store)}</div>
              </div>
            </div>
          </td>
          <td class="text-secondary">${escapeHtml(p.category)}</td>
          <td><strong>${Store.formatRp(p.price)}</strong></td>
          <td><strong class="text-accent">${p.weight_gram}g</strong></td>
          <td>${p.stock}</td>
          <td>
            <button type="button" class="switch ${p.active ? 'is-on' : ''}" data-toggle-prod="${p.id}">
              <span class="switch__track"><span class="switch__knob"></span></span>
              <span style="font-size:12px;font-weight:600;">${p.active ? 'Aktif' : 'Draft'}</span>
            </button>
          </td>
          <td>
            <div style="display:flex;gap:6px;">
              <button type="button" class="btn btn-outline btn-sm" style="border-color:var(--color-border-default);" data-edit-prod="${p.id}">Edit</button>
              <button type="button" class="btn btn-danger-soft btn-sm" data-del-prod="${p.id}">Hapus</button>
            </div>
          </td>
        </tr>
      `).join('');

      tbody.querySelectorAll('[data-toggle-prod]').forEach(btn => {
        btn.addEventListener('click', async () => {
          btn.disabled = true;
          try {
            const updated = await Store.toggleProductActive(btn.dataset.toggleProd);
            showToast(`${updated.name}: ${updated.active ? 'Aktif di katalog' : 'Disimpan sebagai Draft'}.`);
            render();
          } catch (err) {
            showToast(err.message || 'Gagal mengubah status produk.');
            btn.disabled = false;
          }
        });
      });

      tbody.querySelectorAll('[data-edit-prod]').forEach(btn => {
        btn.addEventListener('click', () => {
          const p = Store.load().products.find(x => Number(x.id) === Number(btn.dataset.editProd));
          if (!p || !dlg) return;
          document.getElementById('prod-modal-title').textContent = 'Edit Produk UMKM';
          document.getElementById('p-id').value = p.id;
          document.getElementById('p-name').value = p.name;
          const storeInp = document.getElementById('p-store');
          const storeAddrInp = document.getElementById('p-store-address');
          if (storeInp) storeInp.value = p.store || '';
          if (storeAddrInp) storeAddrInp.value = p.store_address || '';
          document.getElementById('p-cat').value = p.category;
          document.getElementById('p-price').value = p.price;
          document.getElementById('p-weight').value = p.weight_gram;
          document.getElementById('p-stock').value = p.stock;
          document.getElementById('p-image').value = p.image;
          const imgFileInp = document.getElementById('p-image-file');
          if (imgFileInp) imgFileInp.value = '';
          document.getElementById('p-desc').value = p.description || '';
          dlg.showModal();
        });
      });

      tbody.querySelectorAll('[data-del-prod]').forEach(btn => {
        btn.addEventListener('click', async () => {
          if (!confirm('Hapus produk ini dari katalog UMKM?')) return;
          btn.disabled = true;
          try {
            const res = await Store.deleteProduct(btn.dataset.delProd);
            showToast(res?.message || 'Produk dihapus dari katalog.');
            render();
          } catch (err) {
            showToast(err.message || 'Gagal menghapus produk.');
            btn.disabled = false;
          }
        });
      });
    }

    function openAddProductModal() {
      form.reset();
      document.getElementById('p-id').value = '';
      document.getElementById('p-image').value = 'kopi-robusta.jpeg';
      const imgFileInp = document.getElementById('p-image-file');
      if (imgFileInp) imgFileInp.value = '';
      document.getElementById('prod-modal-title').textContent = 'Tambah Produk UMKM';
      dlg.showModal();
    }

    document.getElementById('add-product-btn')?.addEventListener('click', openAddProductModal);

    form?.addEventListener('submit', async e => {
      e.preventDefault();
      const submitBtn = form.querySelector('button[type="submit"]');
      if (submitBtn) submitBtn.disabled = true;
      try {
        // Jika admin memilih file gambar baru, upload dulu ke uploads/produk/
        let imageVal = document.getElementById('p-image').value.trim() || 'kopi-robusta.jpeg';
        const imgFileInp = document.getElementById('p-image-file');
        const chosenFile = imgFileInp?.files?.[0];
        if (chosenFile) {
          imageVal = await Store.uploadProductImage(chosenFile);
          document.getElementById('p-image').value = imageVal;
        }

        await Store.saveProduct({
          id: document.getElementById('p-id').value ? Number(document.getElementById('p-id').value) : null,
          name: document.getElementById('p-name').value.trim(),
          store: document.getElementById('p-store')?.value.trim() || 'UMKM Mitra SendIn',
          store_address: document.getElementById('p-store-address')?.value.trim() || 'Jl. Kaliurang Km 5, Sleman',
          category: document.getElementById('p-cat').value,
          price: Number(document.getElementById('p-price').value) || 0,
          weight_gram: Number(document.getElementById('p-weight').value) || 250,
          stock: Number(document.getElementById('p-stock').value) || 10,
          image: imageVal,
          description: document.getElementById('p-desc').value.trim()
        });
        dlg.close();
        showToast('Produk UMKM berhasil disimpan ke MariaDB!');
        render();
      } catch (err) {
        showToast(err.message || 'Gagal menyimpan produk.');
      } finally {
        if (submitBtn) submitBtn.disabled = false;
      }
    });

    document.querySelectorAll('[data-prod-cat]').forEach(btn => {
      btn.addEventListener('click', () => {
        activeCat = btn.dataset.prodCat;
        document.querySelectorAll('[data-prod-cat]').forEach(b => b.classList.toggle('is-active', b === btn));
        render();
      });
    });

    document.getElementById('admin-prod-search')?.addEventListener('input', e => {
      query = e.target.value.trim().toLowerCase();
      render();
    });

    render();

    // Buka modal otomatis jika dibuka dari tombol "+ Tambah Produk UMKM" di Dashboard (?tambah=1)
    if (new URLSearchParams(global.location.search).get('tambah') === '1') {
      openAddProductModal();
    }
  }

  // Halaman moderasi akun admin
  async function initAdminAkun() {
    const tbody = document.getElementById('admin-akun-tbody');
    if (!tbody) return;

    let allUsers = [];
    let activeRole = 'semua';
    let query = '';

    function roleBadgeStyle(role) {
      if (role === 'admin') {
        return 'background:#0F1115;color:#C5F82A;';
      }
      if (role === 'kurir') {
        return 'background:#B8E62E;color:#0F1115;';
      }
      return 'background:#DBEAFE;color:#1D4ED8;';
    }

    function applySummary(res) {
      allUsers = Array.isArray(res.users) ? res.users : [];
      const sum = res.summary || { total: allUsers.length, pembeli: 0, kurir: 0, admin: 0 };

      const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = String(val); };
      setTxt('akun-kpi-total', sum.total);
      setTxt('akun-kpi-pembeli', sum.pembeli);
      setTxt('akun-kpi-kurir', sum.kurir);
      setTxt('akun-kpi-admin', sum.admin);

      const counts = { semua: sum.total, pembeli: sum.pembeli, kurir: sum.kurir, admin: sum.admin };
      document.querySelectorAll('[data-akun-role]').forEach(btn => {
        const key = btn.dataset.akunRole;
        const base = btn.dataset.label;
        btn.textContent = `${base} (${counts[key] ?? 0})`;
      });
    }

    function render() {
      const currentAdminId = Number(Store.getUser()?.id || 0);
      const filtered = allUsers.filter(u => {
        const matchRole = activeRole === 'semua' || u.role === activeRole;
        const matchQ = !query
          || u.name.toLowerCase().includes(query)
          || u.email.toLowerCase().includes(query);
        return matchRole && matchQ;
      });

      if (!filtered.length) {
        tbody.innerHTML = `<tr>
          <td colspan="6" style="text-align:center;padding:32px;" class="text-secondary">
            Tidak ada akun yang cocok dengan filter atau kata kunci pencarian.
          </td>
        </tr>`;
        return;
      }

      tbody.innerHTML = filtered.map(u => {
        const initials = (u.name || 'U')
          .trim()
          .split(/\s+/)
          .map(w => w[0] || '')
          .join('')
          .slice(0, 2)
          .toUpperCase();
        const isSelf = Number(u.id) === currentAdminId;
        const aksiHtml = isSelf
          ? `<span class="text-secondary" style="font-size:12px;">Akun Anda</span>`
          : `<button type="button" class="btn btn-danger-soft btn-sm" data-delete-user="${u.id}" data-user-name="${escapeHtml(u.name)}">Hapus</button>`;
        return `<tr>
          <td>
            <div style="display:flex;align-items:center;gap:10px;">
              <span class="kurir-avatar" style="width:32px;height:32px;font-size:12px;">${escapeHtml(initials)}</span>
              <div>
                <strong>${escapeHtml(u.name)}</strong>
                <div class="text-secondary" style="font-size:11px;">ID #${u.id}</div>
              </div>
            </div>
          </td>
          <td>${escapeHtml(u.email)}</td>
          <td><span class="kpi-pill" style="${roleBadgeStyle(u.role)}">${escapeHtml(u.roleLabel)}</span></td>
          <td>
            <div>${escapeHtml(u.phone || '-')}</div>
            ${u.extraInfo ? `<div class="text-secondary" style="font-size:11px;">${escapeHtml(u.extraInfo)}</div>` : ''}
          </td>
          <td class="text-secondary" style="white-space:nowrap;">${escapeHtml(u.registeredText)}</td>
          <td>${aksiHtml}</td>
        </tr>`;
      }).join('');

      // Hapus akun
      tbody.querySelectorAll('[data-delete-user]').forEach(btn => {
        btn.addEventListener('click', async () => {
          const uid = Number(btn.dataset.deleteUser);
          const nama = btn.dataset.userName || 'akun ini';
          if (!confirm(`Hapus akun ${nama} dari database?`)) return;
          btn.disabled = true;
          try {
            const res = await Store.deleteUser(uid);
            applySummary(res);
            render();
            showToast(`Akun ${nama} berhasil dihapus.`);
          } catch (err) {
            showToast(err.message || 'Gagal menghapus akun.');
            btn.disabled = false;
          }
        });
      });
    }

    document.querySelectorAll('[data-akun-role]').forEach(btn => {
      btn.addEventListener('click', () => {
        activeRole = btn.dataset.akunRole;
        document.querySelectorAll('[data-akun-role]').forEach(b => b.classList.toggle('is-active', b === btn));
        render();
      });
    });

    document.getElementById('admin-akun-search')?.addEventListener('input', e => {
      query = e.target.value.trim().toLowerCase();
      render();
    });

    try {
      const res = await Store.getUsers();
      applySummary(res);
      render();
    } catch (err) {
      tbody.innerHTML = `<tr><td colspan="6" style="text-align:center;padding:28px;color:#B91C1C;">${escapeHtml(err.message || 'Gagal memuat daftar akun.')}</td></tr>`;
    }
  }

  // Boot terpusat: cek sesi (untuk halaman privat) → muat data MariaDB → render layout → aktifkan modul halaman
  document.addEventListener('DOMContentLoaded', async () => {
    const reqRole = document.body.dataset.requireRole;
    if (reqRole) {
      const okUser = await Store.checkAuth(reqRole);
      if (!okUser) return;
    }

    if (document.getElementById('auth-form')) {
      initLoginPage();
      return;
    }

    const state = await Store.refresh();
    const user = Store.getUser();

    if (global.SendInLayout) {
      global.SendInLayout.init(state, user);
    }

    // Tampilkan halaman setelah validasi sesi & layout siap
    document.body.style.visibility = 'visible';

    initMobileMenu();
    syncOrderCounts();
    global.addEventListener('sendin:state-change', syncOrderCounts);

    initStorefront();
    initCheckout();
    initOrdersPage();
    initTrackingPage();
    initKurirHome();
    initKurirRute();
    initKurirBukti();
    initAdminDashboard();
    initAdminPantau();
    initAdminKurirTarif();
    initAdminProducts();
    initAdminAkun();

    document.querySelectorAll('[data-close-dialog]').forEach(btn => {
      btn.addEventListener('click', () => btn.closest('dialog')?.close());
    });
  });
})(window);
