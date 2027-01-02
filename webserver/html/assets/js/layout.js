// Render navbar, footer, header kurir, sidebar admin, dan modal profil

(function (global) {
  'use strict';

  function esc(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function renderLogo(variant, height) {
    const isLight = variant === 'light';
    const src = isLight ? '/assets/images/logo-light.jpeg' : '/assets/images/logo-dark.jpeg';
    const cls = isLight ? 'brand-logo--light' : 'brand-logo--dark';
    const h = height || '34px';
    return `<span class="brand-logo ${cls}"><img src="${src}" alt="SendIn" class="brand-logo__img" width="140" height="36" style="height:${esc(h)};"></span>`;
  }

  function bindLogoutTriggers(root) {
    (root || document).querySelectorAll('[data-logout-trigger]').forEach(el => {
      el.addEventListener('click', async e => {
        e.preventDefault();
        try {
          await global.SendInStore.logout();
        } finally {
          global.location.href = '/login.html';
        }
      });
    });
  }

  // Modal bersama untuk Edit Profil & Ganti Password (Pembeli & Kurir)
  function mountProfileModal(user) {
    if (!user) return;
    let dlg = document.getElementById('profile-modal');
    if (dlg) dlg.remove();

    dlg = document.createElement('dialog');
    dlg.id = 'profile-modal';
    dlg.className = 'sendin-modal';
    dlg.setAttribute('aria-labelledby', 'profile-modal-title');
    dlg.innerHTML = `
      <form id="profile-form" class="sendin-modal__inner">
        <div style="display:flex;justify-content:space-between;align-items:center;">
          <h2 id="profile-modal-title" class="h3">Edit Profil &amp; Kata Sandi</h2>
          <button type="button" data-close-dialog aria-label="Tutup" style="font-size:18px;padding:4px 8px;">✕</button>
        </div>

        <p class="text-secondary" style="font-size:12px;">Email akun: <strong>${esc(user.email)}</strong></p>
        <div id="prof-error" style="display:none;background:#FEE2E2;color:#B91C1C;padding:10px 12px;border-radius:10px;font-size:12px;font-weight:600;"></div>

        <div class="form-group">
          <label class="form-label" for="prof-name">Nama Lengkap</label>
          <input class="form-input" id="prof-name" type="text" required value="${esc(user.name)}">
        </div>

        <div class="form-group">
          <label class="form-label" for="prof-phone">No. HP / WhatsApp</label>
          <input class="form-input" id="prof-phone" type="tel" value="${esc(user.phone || '')}" placeholder="0812-3456-7890">
        </div>

        <hr style="border:none;border-top:1px solid var(--color-border-default);margin:2px 0;">
        <div class="text-secondary" style="font-size:12px;font-weight:600;">Ganti Kata Sandi (opsional, kosongkan jika tidak ingin mengubah)</div>

        <div class="form-group">
          <label class="form-label" for="prof-old-pass">Kata Sandi Lama</label>
          <input class="form-input" id="prof-old-pass" type="password" placeholder="Masukkan kata sandi saat ini">
        </div>

        <div class="form-group">
          <label class="form-label" for="prof-new-pass">Kata Sandi Baru</label>
          <input class="form-input" id="prof-new-pass" type="password" minlength="4" placeholder="Minimal 4 karakter">
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-top:4px;">
          <button type="button" data-logout-trigger class="btn btn-danger-soft btn-sm">Keluar Akun</button>
          <div style="display:flex;gap:8px;">
            <button type="button" class="btn btn-outline btn-sm" data-close-dialog style="border-color:var(--color-border-default);">Batal</button>
            <button type="submit" id="prof-submit-btn" class="btn btn-primary btn-sm">Simpan Profil ✓</button>
          </div>
        </div>
      </form>
    `;
    document.body.appendChild(dlg);

    dlg.addEventListener('click', e => { if (e.target === dlg) dlg.close(); });
    dlg.querySelectorAll('[data-close-dialog]').forEach(btn => {
      btn.addEventListener('click', () => dlg.close());
    });
    bindLogoutTriggers(dlg);

    const form = dlg.querySelector('#profile-form');
    const errBox = dlg.querySelector('#prof-error');
    const submitBtn = dlg.querySelector('#prof-submit-btn');

    form.addEventListener('submit', async e => {
      e.preventDefault();
      errBox.style.display = 'none';
      const name = dlg.querySelector('#prof-name').value.trim();
      const phone = dlg.querySelector('#prof-phone').value.trim();
      const oldPassword = dlg.querySelector('#prof-old-pass').value;
      const newPassword = dlg.querySelector('#prof-new-pass').value;

      submitBtn.disabled = true;
      submitBtn.textContent = 'Menyimpan...';
      try {
        await global.SendInStore.updateProfile({ name, phone, oldPassword, newPassword });
        dlg.close();
        global.location.reload();
      } catch (err) {
        errBox.textContent = err.message || 'Gagal memperbarui profil.';
        errBox.style.display = 'block';
        submitBtn.disabled = false;
        submitBtn.textContent = 'Simpan Profil ✓';
      }
    });

    document.querySelectorAll('[data-open-profile]').forEach(btn => {
      btn.addEventListener('click', e => {
        e.preventDefault();
        const mobDlg = document.getElementById('mobile-nav-dialog');
        if (mobDlg && mobDlg.open) mobDlg.close();
        const cur = global.SendInStore.getUser() || user;
        dlg.querySelector('#prof-name').value = cur.name || '';
        dlg.querySelector('#prof-phone').value = cur.phone || '';
        dlg.querySelector('#prof-old-pass').value = '';
        dlg.querySelector('#prof-new-pass').value = '';
        errBox.style.display = 'none';
        dlg.showModal();
      });
    });
  }

  function renderBuyerHeader(activeNav, user, state) {
    const slot = document.getElementById('app-header');
    if (!slot) return;

    const isAdmin = Boolean(user && user.role === 'admin');
    const orders = Array.isArray(state?.orders) ? state.orders : [];
    const activeCount = orders.filter(
      o => o.status !== 'Pesanan Tiba' && o.status !== 'Dibatalkan' && o.status !== 'Gagal'
    ).length;

    const authBtnHtml = user
      ? `<button type="button" data-open-profile class="navbar__user-btn navbar__login-btn" title="Edit profil &amp; ganti kata sandi">${esc(user.name)}</button>
         <button type="button" data-logout-trigger class="navbar__logout-btn navbar__login-btn" title="Keluar akun">
           <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
           <span>Keluar</span>
         </button>`
      : `<a href="/login.html" class="navbar__user-btn navbar__login-btn">Masuk</a>`;

    const mobileSearchHtml = activeNav === 'beranda'
      ? `<div class="mobile-search-bar">
          <form class="navbar__search" action="/index.html#kategori" method="get" role="search" data-search-form style="max-width:none;border-radius:12px;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#6B7280" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3" stroke-linecap="round"/></svg>
            <input type="search" name="q" placeholder="Cari kopi, batik, sambal UMKM..." data-catalog-search aria-label="Cari produk UMKM">
          </form>
        </div>`
      : '';

    const dbWarnHtml = state && state.dbConnected === false
      ? `<div role="alert" class="db-warn-banner">
          Database belum terhubung, katalog tidak bisa dimuat. Import <code>database/sendin_web.sql</code> lalu muat ulang halaman.
        </div>`
      : '';

    // Tentukan link aktif awal di beranda berdasarkan hash URL (default: beranda)
    let resolvedNav = activeNav;
    if (activeNav === 'beranda') {
      const hash = (global.location.hash || '').toLowerCase();
      if (hash === '#kategori') resolvedNav = 'kategori';
      else if (hash === '#katalog') resolvedNav = 'katalog';
      else resolvedNav = 'beranda';
    }

    slot.innerHTML = `
      <header class="site-header">
        <div class="container">
          <nav class="navbar" aria-label="Navigasi Utama">
            <div class="navbar__left">
              <button type="button" class="mobile-menu-btn" id="mobile-menu-toggle" aria-label="Buka menu">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
              </button>
              <a href="/index.html#beranda" aria-label="Beranda SendIn">${renderLogo('light', '36px')}</a>
              <div class="navbar__links">
                <a href="/index.html#beranda" data-nav-key="beranda" class="navbar__link ${resolvedNav === 'beranda' ? 'is-active' : ''}">Beranda</a>
                <a href="/index.html#kategori" data-nav-key="kategori" class="navbar__link ${resolvedNav === 'kategori' ? 'is-active' : ''}">Kategori</a>
                <a href="/index.html#katalog" data-nav-key="katalog" class="navbar__link ${resolvedNav === 'katalog' ? 'is-active' : ''}">Katalog</a>
                ${!isAdmin ? `<a href="/pesanan.html" data-nav-key="pesanan" class="navbar__link ${resolvedNav === 'pesanan' ? 'is-active' : ''}">Pesanan Saya</a>` : ''}
              </div>
            </div>

            <form class="navbar__search" action="/index.html#kategori" method="get" role="search" data-search-form>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#6B7280" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3" stroke-linecap="round"/></svg>
              <input type="search" name="q" placeholder="Cari produk UMKM lokal..." data-catalog-search aria-label="Cari produk UMKM">
            </form>

            <div class="navbar__actions">
              ${!isAdmin ? `<a href="/pesanan.html" class="icon-btn" aria-label="Pesanan Saya" title="Pesanan Saya">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>
                <span class="cart-count" data-active-order-count>${activeCount}</span>
              </a>` : ''}
              ${authBtnHtml}
            </div>
          </nav>
        </div>
        ${mobileSearchHtml}
      </header>
      ${dbWarnHtml}
      <dialog id="mobile-nav-dialog" class="sendin-modal" aria-label="Menu Navigasi">
        <div class="sendin-modal__inner">
          <div style="display:flex;justify-content:space-between;align-items:center;">
            ${renderLogo('light', '30px')}
            <button type="button" data-close-dialog aria-label="Tutup menu" style="font-size:20px;padding:4px 8px;">✕</button>
          </div>
          <div style="display:flex;flex-direction:column;gap:8px;">
            <a href="/index.html#beranda" class="btn btn-outline btn-full" style="border-color:var(--color-border-default);">Beranda &amp; Katalog UMKM</a>
            ${!isAdmin ? '<a href="/pesanan.html" class="btn btn-outline btn-full" style="border-color:var(--color-border-default);">Daftar Pesanan Saya</a>' : ''}
            ${(!user || user.role === 'kurir' || user.role === 'admin') ? '<hr style="border:none;border-top:1px solid var(--color-border-default);margin:4px 0;">' : ''}
            ${(!user || user.role === 'kurir') ? '<a href="/kurir/index.html" class="btn btn-secondary btn-full">Buka Portal Kurir Mitra</a>' : ''}
            ${(!user || user.role === 'admin') ? '<a href="/admin/index.html" class="btn btn-secondary btn-full">Buka Portal Admin UMKM</a>' : ''}
            ${user
              ? `<button type="button" data-open-profile class="btn btn-outline btn-full" style="border-color:var(--color-border-default);">Edit Profil &amp; Kata Sandi</button>
                 <button type="button" data-logout-trigger class="btn btn-primary btn-full">Keluar (${esc(user.name)})</button>`
              : `<a href="/login.html" class="btn btn-primary btn-full">Masuk / Akun Demo</a>`}
          </div>
        </div>
      </dialog>
    `;

    // Sinkronkan garis bawah aktif navbar saat berpindah section di halaman utama
    if (activeNav === 'beranda') {
      let skipScroll = false;
      const setActive = key => {
        slot.querySelectorAll('.navbar__link[data-nav-key]').forEach(link => {
          link.classList.toggle('is-active', link.dataset.navKey === key);
        });
      };

      slot.querySelectorAll('.navbar__link[data-nav-key]').forEach(link => {
        const key = link.dataset.navKey;
        if (key === 'beranda' || key === 'kategori' || key === 'katalog') {
          link.addEventListener('click', () => {
            // Tahan sementara agar event scroll tidak menimpa pilihan klik
            skipScroll = true;
            setActive(key);
            if (key === 'beranda') {
              global.scrollTo({ top: 0, behavior: 'smooth' });
            }
            setTimeout(() => { skipScroll = false; }, 450);
          });
        }
      });

      const syncFromScroll = () => {
        if (skipScroll) return;
        const katEl = document.getElementById('kategori');
        const prodEl = document.getElementById('katalog');
        const nearBottom = (global.innerHeight + global.scrollY) >= (document.body.offsetHeight - 80);
        const y = global.scrollY + 140;
        if (nearBottom || (prodEl && y >= prodEl.offsetTop)) {
          setActive('katalog');
        } else if (katEl && y >= katEl.offsetTop) {
          setActive('kategori');
        } else {
          setActive('beranda');
        }
      };

      global.addEventListener('hashchange', () => {
        const h = (global.location.hash || '').toLowerCase();
        if (h === '#katalog') setActive('katalog');
        else if (h === '#kategori') setActive('kategori');
        else setActive('beranda');
      });
      global.addEventListener('scroll', syncFromScroll, { passive: true });
    }

    bindLogoutTriggers(slot);
  }

  function renderBuyerFooter(activeNav, hideBottomNav, user) {
    const slot = document.getElementById('app-footer');
    if (!slot) return;

    const isAdmin = Boolean(user && user.role === 'admin');
    const hash = (global.location.hash || '').toLowerCase();
    const isKatalogTab = activeNav === 'katalog' || activeNav === 'kategori' || (activeNav === 'beranda' && (hash === '#katalog' || hash === '#kategori'));
    const isBerandaTab = activeNav === 'beranda' && !isKatalogTab;

    const bottomAccountItem = user
      ? `<button type="button" data-open-profile class="mobile-bottom-nav__item" style="background:none;border:none;cursor:pointer;">
          <span class="mobile-bottom-nav__pill">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          </span>
          <span>Profil</span>
        </button>`
      : `<a href="/login.html" class="mobile-bottom-nav__item ${activeNav === 'akun' ? 'is-active' : ''}">
          <span class="mobile-bottom-nav__pill">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          </span>
          <span>Masuk</span>
        </a>`;

    const bottomNavHtml = hideBottomNav
      ? ''
      : `<nav class="mobile-bottom-nav" aria-label="Navigasi Mobile">
          <a href="/index.html#beranda" class="mobile-bottom-nav__item ${isBerandaTab ? 'is-active' : ''}">
            <span class="mobile-bottom-nav__pill">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></svg>
            </span>
            <span>Beranda</span>
          </a>
          <a href="/index.html#katalog" class="mobile-bottom-nav__item ${isKatalogTab ? 'is-active' : ''}">
            <span class="mobile-bottom-nav__pill">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>
            </span>
            <span>Katalog</span>
          </a>
          ${!isAdmin ? `<a href="/pesanan.html" class="mobile-bottom-nav__item ${(activeNav === 'pesanan' || activeNav === 'lacak') ? 'is-active' : ''}">
            <span class="mobile-bottom-nav__pill">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>
            </span>
            <span>Pesanan</span>
          </a>` : ''}
          ${bottomAccountItem}
        </nav>`;

    // Link portal di footer disesuaikan agar pembeli tidak terlempar ke halaman login saat klik
    let footerPortalLinks = '';
    if (!user) {
      footerPortalLinks = `<a href="/kurir/index.html">Portal Kurir Mitra</a>
                <a href="/admin/index.html">Portal Admin UMKM</a>`;
    } else if (user.role === 'kurir') {
      footerPortalLinks = `<a href="/kurir/index.html">Portal Kurir Mitra</a>`;
    } else if (user.role === 'admin') {
      footerPortalLinks = `<a href="/admin/index.html">Portal Admin UMKM</a>`;
    } else {
      footerPortalLinks = `<a href="/pesanan.html">Daftar Pesanan Saya</a>`;
    }

    slot.innerHTML = `
      <footer class="site-footer">
        <div class="container">
          <div class="footer-grid">
            <div style="display:flex;flex-direction:column;gap:12px;">
              <a href="/index.html#beranda" aria-label="SendIn">${renderLogo('dark', '38px')}</a>
              <p style="font-size:13px;color:var(--color-text-muted);max-width:280px;">
                Platform Storefront UMKM &amp; Last-Mile Delivery real-time untuk wilayah Yogyakarta &amp; sekitarnya.
              </p>
            </div>

            <div>
              <div class="footer-col__title">BELANJA</div>
              <div class="footer-col__links">
                <a href="/index.html?cat=Kuliner#katalog">Kuliner Lokal</a>
                <a href="/index.html?cat=Fashion#katalog">Fashion &amp; Batik</a>
                <a href="/index.html?cat=Kerajinan#katalog">Kerajinan Jogja</a>
                <a href="/index.html#katalog">Semua Produk UMKM</a>
              </div>
            </div>

            <div>
              <div class="footer-col__title">LAYANAN</div>
              <div class="footer-col__links">
                <a href="/lacak.html">Lacak Kiriman</a>
                <a href="/produk.html?id=2">Cek Tarif Otomatis</a>
                ${footerPortalLinks}
              </div>
            </div>
          </div>

          <div class="footer-bottom">
            <span>© 2026 SendIn - UMKM Storefront &amp; Last-Mile Delivery Fleet Management (DIY Yogyakarta)</span>
          </div>
        </div>
      </footer>
      ${bottomNavHtml}
    `;
    bindLogoutTriggers(slot);
  }

  function renderKurirHeader(kurirNav, state, user) {
    const slot = document.getElementById('app-kurir-header');
    if (slot) {
      const courier = (state?.couriers && state.couriers[0]) || {
        name: user?.name || 'Budi Santoso',
        vehicle: 'Honda Vario • AB 4123 XY',
        area: 'Sleman Selatan'
      };
      const initials = (courier.name || 'BS')
        .trim()
        .split(/\s+/)
        .map(w => w[0] || '')
        .join('')
        .slice(0, 2)
        .toUpperCase() || 'BS';

      slot.innerHTML = `
        <header class="kurir-header">
          <div class="container">
            <div class="kurir-nav">
              <div class="kurir-nav__left">
                <a href="/kurir/index.html" aria-label="Beranda Kurir">${renderLogo('dark', '34px')}</a>
                <span class="kurir-badge">Kurir Mitra</span>
              </div>

              <div class="kurir-nav__right">
                <button type="button" class="online-toggle" data-online-toggle>
                  <span class="online-toggle__status">
                    <span class="online-toggle__dot" aria-hidden="true"></span>
                    <span data-online-label>Online</span>
                  </span>
                  <span class="online-toggle__switch"><span class="online-toggle__knob"></span></span>
                </button>

                <button type="button" data-open-profile class="kurir-profile-pill" title="Edit profil &amp; ganti kata sandi">
                  <span class="kurir-avatar">${esc(initials)}</span>
                  <span class="kurir-profile-pill__name">${esc(courier.name)}</span>
                </button>

                <button type="button" data-logout-trigger class="kurir-logout-btn" title="Keluar akun">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                  <span>Keluar</span>
                </button>
              </div>
            </div>
          </div>
        </header>
      `;
      bindLogoutTriggers(slot);
    }

    // Kurir fokus di halaman tugas tanpa bottom navigation pindah halaman
    const btmSlot = document.getElementById('app-kurir-bottomnav');
    if (btmSlot) {
      btmSlot.innerHTML = '';
    }
  }

  function renderAdminChrome(adminNav, state, user) {
    const kpis = state?.kpis || {};
    const onlineCouriers = Number(kpis.onlineCouriers || 0);
    const activeOrders = Number(kpis.activeOrders || 0);

    const topSlot = document.getElementById('app-admin-topbar');
    if (topSlot) {
      topSlot.innerHTML = `
        <header class="admin-mobile-topbar">
          <div style="display:flex;align-items:center;gap:10px;">
            <a href="/admin/index.html">${renderLogo('dark', '28px')}</a>
            <span class="kurir-badge">ADMIN</span>
          </div>
          <div style="display:flex;align-items:center;gap:10px;">
            <span style="display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:99px;background:var(--color-bg-dark-elevated);border:1px solid var(--color-border-dark);font-size:11px;font-weight:600;">
              <span style="width:7px;height:7px;border-radius:50%;background:var(--color-accent-lime-bright);"></span>
              <span data-online-couriers-short>${onlineCouriers} Online</span>
            </span>
            <a href="/index.html" style="font-size:12px;color:var(--color-text-muted);">Toko</a>
          </div>
        </header>
      `;
    }

    const sideSlot = document.getElementById('app-admin-sidebar');
    if (sideSlot) {
      const adminName = user?.name || 'Admin SendIn';
      const adminEmail = user?.email || 'admin@sendin.id';
      sideSlot.innerHTML = `
        <div>
          <div class="admin-sidebar__brand">
            <a href="/admin/index.html">${renderLogo('dark', '36px')}</a>
            <span class="overline overline--lime">PORTAL ADMIN UMKM</span>
          </div>

          <nav class="admin-sidebar__nav">
            <a href="/admin/index.html" class="admin-nav-item ${adminNav === 'sla' ? 'is-active' : ''}">
              <span class="admin-nav-item__left">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>
                <span>Dashboard SLA</span>
              </span>
            </a>
            <a href="/admin/pantau.html" class="admin-nav-item ${adminNav === 'pantau' ? 'is-active' : ''}">
              <span class="admin-nav-item__left">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                <span>Pantau Pengiriman</span>
              </span>
              <span class="admin-nav-badge" data-active-order-count>${activeOrders}</span>
            </a>
            <a href="/admin/produk.html" class="admin-nav-item ${adminNav === 'produk' ? 'is-active' : ''}">
              <span class="admin-nav-item__left">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>
                <span>Kelola Produk UMKM</span>
              </span>
            </a>
            <a href="/admin/kurir-tarif.html" class="admin-nav-item ${adminNav === 'kurir' ? 'is-active' : ''}">
              <span class="admin-nav-item__left">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2M15 18H9M19 18h2a1 1 0 0 0 1-1v-3.65l-3.48-4.35H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/></svg>
                <span>Kurir &amp; Tarif</span>
              </span>
            </a>
            <a href="/admin/akun.html" class="admin-nav-item ${adminNav === 'akun' ? 'is-active' : ''}">
              <span class="admin-nav-item__left">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span>Moderasi Akun</span>
              </span>
            </a>
          </nav>

          <div style="margin-top:24px;padding-top:18px;border-top:1px solid var(--color-border-dark);display:flex;flex-direction:column;gap:6px;">
            <a href="/index.html" class="admin-nav-item" style="font-size:13px;">↗ Lihat Storefront Pembeli</a>
          </div>
        </div>

        <div class="admin-sidebar__profile">
          <div style="display:flex;align-items:center;gap:10px;">
            <span class="kurir-avatar">AS</span>
            <div style="line-height:1.25;">
              <div style="font-size:13px;font-weight:700;">${esc(adminName)}</div>
              <div style="font-size:11px;color:var(--color-text-muted);">${esc(adminEmail)}</div>
            </div>
          </div>
          <button type="button" data-logout-trigger style="font-size:11px;color:var(--color-text-muted);" title="Keluar">Keluar</button>
        </div>
      `;
      bindLogoutTriggers(sideSlot);
    }

    const btmSlot = document.getElementById('app-admin-bottomnav');
    if (btmSlot) {
      btmSlot.innerHTML = `
        <nav class="admin-mobile-bottomnav" aria-label="Navigasi Admin Mobile">
          <a href="/admin/index.html" class="${adminNav === 'sla' ? 'is-active' : ''}"><span class="admin-mobile-bottomnav__pill">📊</span><span>SLA</span></a>
          <a href="/admin/pantau.html" class="${adminNav === 'pantau' ? 'is-active' : ''}"><span class="admin-mobile-bottomnav__pill">📍</span><span>Pantau</span></a>
          <a href="/admin/produk.html" class="${adminNav === 'produk' ? 'is-active' : ''}"><span class="admin-mobile-bottomnav__pill">📦</span><span>Produk</span></a>
          <a href="/admin/kurir-tarif.html" class="${adminNav === 'kurir' ? 'is-active' : ''}"><span class="admin-mobile-bottomnav__pill">🛵</span><span>Kurir</span></a>
          <a href="/admin/akun.html" class="${adminNav === 'akun' ? 'is-active' : ''}"><span class="admin-mobile-bottomnav__pill">👥</span><span>Akun</span></a>
        </nav>
      `;
    }
  }

  function init(state, user) {
    const ds = document.body.dataset;
    const layout = ds.layout || '';
    const activeNav = ds.activeNav || 'beranda';

    if (layout === 'buyer') {
      renderBuyerHeader(activeNav, user, state);
      renderBuyerFooter(activeNav, ds.hideBottomNav === 'true', user);
      mountProfileModal(user);
    } else if (layout === 'kurir') {
      renderKurirHeader(activeNav, state, user);
      mountProfileModal(user);
    } else if (layout === 'admin') {
      renderAdminChrome(activeNav, state, user);
    }
  }

  global.SendInLayout = {
    init,
    renderLogo
  };
})(window);
