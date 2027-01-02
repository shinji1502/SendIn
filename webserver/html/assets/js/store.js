/* ==========================================================================
   SendIn — Live MariaDB API Client & State Container (store.js)
   Seluruh autentikasi dan mutasi data langsung ke /api.php (PDO Prepared Statements).
   ========================================================================== */

(function (global) {
  'use strict';

  const API_URL = '/api.php';
  let currentState = null;
  let currentUser = null;

  function buildEmptyState() {
    return {
      dbConnected: true,
      dbError: null,
      role: null,
      products: [],
      orders: [],
      couriers: [],
      tariff: { base: 4300, baseKm: 2, perKm: 2000, perKg: 1000 },
      kpis: {
        totalOrders: 0,
        activeOrders: 0,
        doneOrders: 0,
        disputeOrders: 0,
        avgFee: 0,
        onlineCouriers: 0,
        totalCouriers: 0,
        onTimePct: null
      },
      slaTrend: [],
      courierOnline: true,
      activeCourierId: 0,
      availableImages: []
    };
  }

  function load() {
    if (!currentState) {
      currentState = buildEmptyState();
    }
    return currentState;
  }

  function getUser() {
    return currentUser;
  }

  function applyState(nextState, nextUser) {
    if (nextUser !== undefined) {
      currentUser = nextUser;
    }
    if (!nextState) return load();
    currentState = nextState;
    global.dispatchEvent(new CustomEvent('sendin:state-change', { detail: currentState }));
    return currentState;
  }

  function hasImage(file) {
    if (!file) return false;
    // Foto hasil upload admin berada di /uploads/produk/
    if (String(file).startsWith('/uploads/produk/') || String(file).startsWith('uploads/produk/')) {
      return true;
    }
    const st = load();
    const avail = Array.isArray(st.availableImages) && st.availableImages.length ? st.availableImages : null;
    if (!avail) return true;
    return avail.includes(file);
  }

  function nowDateFull() {
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const d = new Date();
    const hh = String(d.getHours()).padStart(2, '0');
    const mm = String(d.getMinutes()).padStart(2, '0');
    return `${d.getDate()} ${months[d.getMonth()]} ${d.getFullYear()} • ${hh}:${mm} WIB`;
  }

  function formatRp(num) {
    const n = Math.round(Number(num) || 0);
    return 'Rp' + n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function formatKm(num) {
    return Number(num).toFixed(1).replace('.', ',') + ' km';
  }

  function formatKg(grams) {
    return (Number(grams) / 1000).toFixed(1).replace('.', ',') + ' kg';
  }

  function calculateTariff(distanceKm, weightGrams, customTariff) {
    const t = customTariff || load().tariff;
    const extraKm = Math.max(0, Number(distanceKm) - Number(t.baseKm || 2));
    const weightKg = Math.max(0.1, Number(weightGrams) / 1000);
    const baseFee = Number(t.base);
    const distFee = Math.round(extraKm * Number(t.perKm));
    const weightFee = Math.round(weightKg * Number(t.perKg));
    const total = Math.round((baseFee + distFee + weightFee) / 100) * 100;
    return {
      distanceKm: Number(distanceKm),
      extraKm: Number(extraKm.toFixed(1)),
      weightKg: Number(weightKg.toFixed(2)),
      baseFee,
      distFee,
      weightFee,
      total
    };
  }

  function statusBadgeClass(status) {
    switch (status) {
      case 'Menunggu': return 'status-badge--menunggu';
      case 'Dijemput': return 'status-badge--dijemput';
      case 'Sedang Menuju Alamat Anda': return 'status-badge--transit';
      case 'Pesanan Tiba': return 'status-badge--tiba';
      case 'Dibatalkan':
      case 'Gagal':
        return 'status-badge--dibatalkan';
      default: return 'status-badge--menunggu';
    }
  }

  async function apiJson(action, payload) {
    const res = await fetch(`${API_URL}?action=${encodeURIComponent(action)}`, {
      method: payload !== undefined ? 'POST' : 'GET',
      headers: payload !== undefined ? { 'Content-Type': 'application/json' } : undefined,
      body: payload !== undefined ? JSON.stringify(payload) : undefined,
      credentials: 'same-origin'
    });
    const json = await res.json().catch(() => ({ ok: false, error: 'Respons server tidak valid.' }));
    if (!res.ok || !json.ok) {
      const err = new Error(json.error || `Gagal memproses permintaan (${res.status}).`);
      err.status = res.status; // 401 = belum login, 403 = role tidak sesuai
      throw err;
    }
    if (json.state) {
      applyState(json.state, json.user !== undefined ? json.user : undefined);
    } else if (json.user !== undefined) {
      currentUser = json.user;
    }
    return json;
  }

  // Endpoint sesi (me) — dipakai oleh halaman privat sebelum merender data
  async function me() {
    try {
      const json = await apiJson('me');
      currentUser = json.user || null;
      return currentUser;
    } catch (e) {
      currentUser = null;
      return null;
    }
  }

  async function checkAuth(requiredRole) {
    const user = await me();
    if (!user || (requiredRole && user.role !== requiredRole)) {
      const next = global.location.pathname + global.location.search;
      global.location.replace(`/login.html?next=${encodeURIComponent(next)}`);
      return null;
    }
    return user;
  }

  async function login(email, password, next) {
    return apiJson('login', { email, password, next: next || '' });
  }

  async function register(nama, phone, email, password, next) {
    return apiJson('register', { nama, phone, email, password, next: next || '' });
  }

  async function demoLogin(role, next) {
    return apiJson('demo_login', { role, next: next || '' });
  }

  async function logout() {
    currentUser = null;
    return apiJson('logout', {});
  }

  async function refresh() {
    try {
      const json = await apiJson('bootstrap');
      return json.state;
    } catch (e) {
      const fallback = buildEmptyState();
      fallback.dbConnected = false;
      fallback.dbError = e.message;
      return applyState(fallback);
    }
  }

  async function createAutoOrder({ productId, qty, buyerName, buyerPhone, address, note, distanceKm, destCoords }) {
    const [destLat, destLng] = Array.isArray(destCoords) ? destCoords : [-7.7595, 110.3765];
    const json = await apiJson('create_order', {
      productId,
      qty,
      buyerName,
      buyerPhone,
      address,
      note,
      distanceKm,
      destLat,
      destLng
    });
    return json.order;
  }

  async function updateOrderAddress(resi, newAddress, newNote) {
    await apiJson('update_address', { resi, address: newAddress, note: newNote });
    return true;
  }

  async function cancelOrder(resi) {
    await apiJson('cancel_order', { resi });
    return true;
  }

  async function updateOrderStatus(resi, nextStatus) {
    const json = await apiJson('update_order_status', { resi, status: nextStatus });
    return json.order;
  }

  async function markOrderFailed(resi, alasan) {
    const json = await apiJson('mark_order_failed', { resi, alasan });
    return json.order;
  }

  async function uploadPodPhoto(resi, fileOrBlob, note) {
    const fd = new FormData();
    fd.append('action', 'upload_pod');
    fd.append('resi', resi);
    fd.append('note', note || 'Diterima langsung oleh penerima');
    const filename = (fileOrBlob && fileOrBlob.name) ? fileOrBlob.name : `pod_${resi}.png`;
    fd.append('pod_photo', fileOrBlob, filename);

    const res = await fetch(`${API_URL}?action=upload_pod`, {
      method: 'POST',
      body: fd,
      credentials: 'same-origin'
    });
    const json = await res.json().catch(() => ({ ok: false, error: 'Gagal membaca respons upload.' }));
    if (!res.ok || !json.ok) {
      const err = new Error(json.error || 'Gagal mengunggah foto bukti terima.');
      err.status = res.status;
      throw err;
    }
    if (json.state) {
      applyState(json.state);
    }
    return json;
  }

  async function toggleCourierOnline() {
    const st = load();
    const json = await apiJson('toggle_courier_online', { courierId: st.activeCourierId });
    return Boolean(json.isOnline);
  }

  async function saveTariff(base, perKm, perKg) {
    const json = await apiJson('save_tariff', { base, perKm, perKg });
    return json.tariff;
  }

  async function saveCourier(courierData) {
    const json = await apiJson('save_courier', courierData);
    return json.couriers;
  }

  async function cycleCourierStatus(id) {
    const json = await apiJson('cycle_courier_status', { id });
    return json.courier;
  }

  async function saveProduct(prodData) {
    const json = await apiJson('save_product', prodData);
    return json.products;
  }

  async function uploadProductImage(file) {
    const fd = new FormData();
    fd.append('action', 'upload_product_image');
    fd.append('product_image', file, file.name || 'produk.jpg');

    const res = await fetch(`${API_URL}?action=upload_product_image`, {
      method: 'POST',
      body: fd,
      credentials: 'same-origin'
    });
    const json = await res.json().catch(() => ({ ok: false, error: 'Gagal membaca respons upload foto produk.' }));
    if (!res.ok || !json.ok) {
      const err = new Error(json.error || 'Gagal mengunggah foto produk.');
      err.status = res.status;
      throw err;
    }
    return json.image;
  }

  async function toggleProductActive(id) {
    const json = await apiJson('toggle_product', { id });
    return json.product;
  }

  async function deleteProduct(id) {
    const json = await apiJson('delete_product', { id });
    return json.result;
  }

  async function getUsers() {
    return apiJson('get_users');
  }

  async function updateUserRole(id, role) {
    return apiJson('update_user_role', { id, role });
  }

  async function deleteUser(id) {
    return apiJson('delete_user', { id });
  }

  global.SendInStore = {
    load,
    getUser,
    me,
    checkAuth,
    login,
    register,
    demoLogin,
    logout,
    refresh,
    hasImage,
    formatRp,
    formatKm,
    formatKg,
    nowDateFull,
    calculateTariff,
    statusBadgeClass,
    createAutoOrder,
    updateOrderAddress,
    cancelOrder,
    updateOrderStatus,
    markOrderFailed,
    uploadPodPhoto,
    toggleCourierOnline,
    saveTariff,
    saveCourier,
    cycleCourierStatus,
    saveProduct,
    uploadProductImage,
    toggleProductActive,
    deleteProduct,
    getUsers,
    updateUserRole,
    deleteUser
  };
  global.Store = global.SendInStore;
})(window);