/* ==========================================================================
   SendIn — Shared localStorage State Engine (store.js)
   Syncs live updates across Portal Pembeli, Portal Kurir, and Portal Admin
   ========================================================================== */

(function (global) {
  'use strict';

  const STORAGE_KEY = 'sendin_state_v3';

  function normalizeImageExt(file) {
    if (!file || typeof file !== 'string') return '';
    return file.replace(/\.jpg$/i, '.jpeg');
  }

  function hasImage(file) {
    const avail = global.SENDIN_SEED && Array.isArray(global.SENDIN_SEED.availableImages)
      ? global.SENDIN_SEED.availableImages
      : null;
    if (!file) return false;
    const clean = normalizeImageExt(file);
    if (!avail) return true;
    return avail.includes(clean) || avail.includes(file);
  }

  function clone(obj) {
    return JSON.parse(JSON.stringify(obj));
  }

  function nowTimeStr() {
    const d = new Date();
    const hh = String(d.getHours()).padStart(2, '0');
    const mm = String(d.getMinutes()).padStart(2, '0');
    return `${hh}:${mm}`;
  }

  function nowDateFull() {
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const d = new Date();
    return `${d.getDate()} ${months[d.getMonth()]} ${d.getFullYear()} • ${nowTimeStr()} WIB`;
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

  function getDefaultState() {
    const seed = global.SENDIN_SEED || {};
    return {
      products: clone(seed.products || []),
      orders: clone(seed.orders || []),
      couriers: clone(seed.couriers || []),
      tariff: clone(seed.tariff || { base: 4300, baseKm: 2, perKm: 2000, perKg: 1000 }),
      slaTrend: clone(seed.slaTrend || []),
      courierOnline: true,
      activeCourierId: 1
    };
  }

  function load() {
    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      if (!raw) {
        const init = getDefaultState();
        save(init);
        return init;
      }
      const parsed = JSON.parse(raw);
      if (!parsed || !Array.isArray(parsed.products) || !Array.isArray(parsed.orders)) {
        const init = getDefaultState();
        save(init);
        return init;
      }
      // Ensure any cached .jpg filenames migrate cleanly to .jpeg
      let mutated = false;
      parsed.products.forEach(p => {
        if (p.image && /\.jpg$/i.test(p.image)) {
          p.image = normalizeImageExt(p.image);
          mutated = true;
        }
      });
      parsed.orders.forEach(o => {
        if (o.productImage && /\.jpg$/i.test(o.productImage)) {
          o.productImage = normalizeImageExt(o.productImage);
          mutated = true;
        }
      });
      if (mutated) save(parsed);
      return parsed;
    } catch (e) {
      return getDefaultState();
    }
  }

  function save(state) {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
    } catch (e) {
      // Ignore quota errors if very large photo uploaded; keep runtime state
      console.warn('SendInStore save warning:', e);
    }
    global.dispatchEvent(new CustomEvent('sendin:state-change', { detail: state }));
  }

  function resetDemo() {
    localStorage.removeItem(STORAGE_KEY);
    const fresh = getDefaultState();
    save(fresh);
    return fresh;
  }

  // Exact shipping fee formula matching Admin Tab 2 Tarif Otomatis
  // Default: Rp4.300 (0-2 km) + (max(0, km - 2) * Rp2.000) + (kg * Rp1.000)
  // Example: 4.2 km & 0.8 kg => 4300 + (2.2 * 2000 = 4400) + (0.8 * 1000 = 800) = Rp9.500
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
      case 'Dibatalkan': return 'status-badge--dibatalkan';
      default: return 'status-badge--menunggu';
    }
  }

  // Auto-assign nearest available courier (NO manual courier assignment!)
  function createAutoOrder({ productId, qty, buyerName, buyerPhone, address, note, distanceKm, destCoords }) {
    const state = load();
    const product = state.products.find(p => Number(p.id) === Number(productId)) || state.products[0];
    const quantity = Math.max(1, Number(qty) || 1);
    const totalGrams = product.weight_gram * quantity;
    const calc = calculateTariff(distanceKm, totalGrams, state.tariff);

    // Pick nearest available courier (prefer Budi Santoso if available/online for demo continuity)
    const activeCourier = state.couriers.find(c => c.status === 'Tersedia')
      || state.couriers.find(c => c.status === 'Mengantar')
      || state.couriers[0];

    const now = new Date();
    const ymd = `${now.getFullYear()}${String(now.getMonth() + 1).padStart(2, '0')}${String(now.getDate()).padStart(2, '0')}`;
    const seq = String(Math.floor(1000 + Math.random() * 8999));
    const resi = `SND-${ymd}-${seq}`;

    const newOrder = {
      resi,
      date: 'Hari ini',
      productId: product.id,
      productName: product.name,
      productImage: product.image,
      storeName: product.store,
      storeAddress: product.store_address,
      storeCoords: product.coords || [-7.7926, 110.3658],
      qty: quantity,
      weightGram: totalGrams,
      distanceKm: calc.distanceKm,
      shippingFee: calc.total,
      itemTotal: product.price * quantity,
      grandTotal: (product.price * quantity) + calc.total,
      buyerName: buyerName || 'Rina Wijaya',
      buyerPhone: buyerPhone || '0812-3456-7890',
      destAddress: address || 'Jl. Pogung Baru No. 10, Sinduadi, Sleman',
      destNote: note || 'Rumah pagar hijau sebelah warung kelontong',
      destCoords: destCoords || [-7.7595, 110.3765],
      courierId: activeCourier.id,
      courierName: activeCourier.name,
      courierVehicle: activeCourier.vehicle,
      status: 'Menunggu',
      etaText: 'Hari ini, ± 25 – 35 menit',
      podPhoto: null,
      podTimestamp: null,
      podNote: null,
      timeline: [
        {
          day: 'Hari ini',
          time: nowTimeStr(),
          title: `Kurir terdekat (${activeCourier.name}) ditugaskan otomatis`,
          desc: `${activeCourier.vehicle} • Menuju gerai ${product.store} (jarak jemput 1,1 km)`
        },
        {
          day: 'Hari ini',
          time: nowTimeStr(),
          title: 'Pesanan dibuat oleh pembeli',
          desc: `Tarif otomatis ${formatRp(calc.total)} dikonfirmasi untuk ${formatKm(calc.distanceKm)} (${formatKg(totalGrams)})`
        }
      ]
    };

    state.orders.unshift(newOrder);
    save(state);
    return newOrder;
  }

  // Buyer conditional actions — ONLY allowed when status === 'Menunggu'
  function updateOrderAddress(resi, newAddress, newNote) {
    const state = load();
    const ord = state.orders.find(o => o.resi === resi);
    if (!ord || ord.status !== 'Menunggu') return false;
    ord.destAddress = newAddress.trim();
    if (typeof newNote === 'string') ord.destNote = newNote.trim();
    ord.timeline.unshift({
      day: 'Hari ini',
      time: nowTimeStr(),
      title: 'Alamat pengantaran diperbarui pembeli',
      desc: ord.destAddress
    });
    save(state);
    return true;
  }

  function cancelOrder(resi) {
    const state = load();
    const ord = state.orders.find(o => o.resi === resi);
    if (!ord || ord.status !== 'Menunggu') return false;
    ord.status = 'Dibatalkan';
    ord.timeline.unshift({
      day: 'Hari ini',
      time: nowTimeStr(),
      title: 'Pesanan dibatalkan oleh pembeli',
      desc: 'Dibatalkan sebelum kurir menjemput paket di gerai UMKM'
    });
    save(state);
    return true;
  }

  // Courier 1-tap status progression (syncs live to Buyer & Admin!)
  function updateOrderStatus(resi, nextStatus, opts = {}) {
    const state = load();
    const ord = state.orders.find(o => o.resi === resi);
    if (!ord) return null;

    ord.status = nextStatus;
    if (nextStatus === 'Dijemput') {
      ord.timeline.unshift({
        day: 'Hari ini',
        time: nowTimeStr(),
        title: `Paket dijemput dari ${ord.storeName}`,
        desc: `${ord.storeAddress} • Berat terverifikasi ${ord.weightGram}g`
      });
    } else if (nextStatus === 'Sedang Menuju Alamat Anda') {
      ord.timeline.unshift({
        day: 'Hari ini',
        time: nowTimeStr(),
        title: `Kurir ${ord.courierName} sedang menuju alamat Anda`,
        desc: `${ord.courierVehicle} • Estimasi tiba 14 menit lagi`
      });
    } else if (nextStatus === 'Pesanan Tiba') {
      const ts = nowDateFull();
      ord.podPhoto = opts.podPhoto || null;
      ord.podTimestamp = ts;
      ord.podNote = opts.podNote || 'Diterima langsung oleh penerima';
      ord.timeline.unshift({
        day: 'Hari ini',
        time: nowTimeStr(),
        title: 'Pesanan tiba & foto bukti terima diunggah',
        desc: `${ord.podNote} • ${ts} (Foto Saja, Tanpa TTD)`
      });
    }

    save(state);
    return ord;
  }

  function toggleCourierOnline() {
    const state = load();
    state.courierOnline = !state.courierOnline;
    const c = state.couriers.find(x => x.id === state.activeCourierId);
    if (c) {
      c.status = state.courierOnline ? 'Mengantar' : 'Nonaktif';
    }
    save(state);
    return state.courierOnline;
  }

  // Admin: Tariff & Courier Management
  function saveTariff(base, perKm, perKg) {
    const state = load();
    state.tariff = {
      base: Math.max(0, Number(base) || 4300),
      baseKm: 2,
      perKm: Math.max(0, Number(perKm) || 2000),
      perKg: Math.max(0, Number(perKg) || 1000)
    };
    save(state);
    return state.tariff;
  }

  function saveCourier(courierData) {
    const state = load();
    if (courierData.id) {
      const idx = state.couriers.findIndex(c => Number(c.id) === Number(courierData.id));
      if (idx >= 0) state.couriers[idx] = { ...state.couriers[idx], ...courierData };
    } else {
      const nextId = state.couriers.reduce((m, c) => Math.max(m, Number(c.id)), 0) + 1;
      state.couriers.push({ id: nextId, ...courierData });
    }
    save(state);
    return state.couriers;
  }

  function cycleCourierStatus(id) {
    const state = load();
    const c = state.couriers.find(x => Number(x.id) === Number(id));
    if (!c) return null;
    const cycle = ['Tersedia', 'Mengantar', 'Nonaktif'];
    c.status = cycle[(cycle.indexOf(c.status) + 1) % cycle.length];
    save(state);
    return c;
  }

  // Admin: Product Catalog CRUD
  function saveProduct(prodData) {
    const state = load();
    if (prodData.id) {
      const idx = state.products.findIndex(p => Number(p.id) === Number(prodData.id));
      if (idx >= 0) state.products[idx] = { ...state.products[idx], ...prodData };
    } else {
      const nextId = state.products.reduce((m, p) => Math.max(m, Number(p.id)), 0) + 1;
      state.products.unshift({
        id: nextId,
        rating: 4.9,
        sold: 1,
        store: 'UMKM Mitra SendIn',
        store_address: 'Jl. Kaliurang Km 5, Sleman',
        coords: [-7.7525, 110.3822],
        active: true,
        ...prodData
      });
    }
    save(state);
    return state.products;
  }

  function toggleProductActive(id) {
    const state = load();
    const p = state.products.find(x => Number(x.id) === Number(id));
    if (!p) return null;
    p.active = !p.active;
    save(state);
    return p;
  }

  function deleteProduct(id) {
    const state = load();
    state.products = state.products.filter(x => Number(x.id) !== Number(id));
    save(state);
    return state.products;
  }

  global.SendInStore = {
    load,
    save,
    resetDemo,
    hasImage,
    normalizeImageExt,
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
    toggleCourierOnline,
    saveTariff,
    saveCourier,
    cycleCourierStatus,
    saveProduct,
    toggleProductActive,
    deleteProduct
  };
})(window);
