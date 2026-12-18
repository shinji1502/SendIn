/* ==========================================================================
   SendIn — OpenStreetMap / Leaflet Map Engine (map.js)
   Custom 40x40px SVG Pins matching Figma SendIn/MapPin:
   - TokoUMKM (Jet Black + White Border + Storefront)
   - KurirMotor (Electric Lime + Jet Black Border + Motorcycle)
   - RumahPembeli (Jet Black + Electric Lime Border + Home)
   ========================================================================== */

(function (global) {
  'use strict';

  const PIN_HTML = {
    TokoUMKM: `<div class="sendin-pin sendin-pin--toko" title="Gerai UMKM">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <path d="M3 9.5L4.8 4.5C5.1 3.6 5.9 3 6.8 3H17.2C18.1 3 18.9 3.6 19.2 4.5L21 9.5" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M3 9.5C3 11 4.2 12 5.6 12C7 12 8.2 11 8.2 9.5C8.2 11 9.8 12 12 12C14.2 12 15.8 11 15.8 9.5C15.8 11 17 12 18.4 12C19.8 12 21 11 21 9.5" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M5 12V20H19V12" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M10 20V15.5H14V20" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
    </div>`,
    KurirMotor: `<div class="sendin-pin sendin-pin--kurir" title="Kurir Aktif">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <circle cx="5.5" cy="17.5" r="3" stroke="#0F1115" stroke-width="2.1"/>
        <circle cx="18.5" cy="17.5" r="3" stroke="#0F1115" stroke-width="2.1"/>
        <path d="M8.5 17.5H13L15.5 11H11.5L9.5 14H6" stroke="#0F1115" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M14 7H17L19 14.5" stroke="#0F1115" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/>
        <rect x="4" y="9" width="5" height="3.5" rx="1" fill="#0F1115"/>
      </svg>
    </div>`,
    RumahPembeli: `<div class="sendin-pin sendin-pin--rumah" title="Alamat Pembeli">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <path d="M3 10.5L12 3L21 10.5" stroke="#B8E62E" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M5.5 9.5V20H18.5V9.5" stroke="#B8E62E" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M9.5 20V14H14.5V20" stroke="#B8E62E" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
    </div>`
  };

  function makeIcon(type) {
    return global.L.divIcon({
      className: 'sendin-leaflet-icon',
      html: PIN_HTML[type] || PIN_HTML.TokoUMKM,
      iconSize: [40, 40],
      iconAnchor: [20, 20],
      popupAnchor: [0, -22]
    });
  }

  // Haversine road-adjusted distance (km)
  function calcDistanceKm(a, b) {
    const toRad = d => (d * Math.PI) / 180;
    const R = 6371;
    const dLat = toRad(b[0] - a[0]);
    const dLon = toRad(b[1] - a[1]);
    const lat1 = toRad(a[0]);
    const lat2 = toRad(b[0]);
    const h = Math.sin(dLat / 2) ** 2 + Math.cos(lat1) * Math.cos(lat2) * Math.sin(dLon / 2) ** 2;
    const straight = 2 * R * Math.asin(Math.sqrt(h));
    // Road detour factor ~1.22x for Yogyakarta city streets
    return Math.max(0.8, Number((straight * 1.22).toFixed(1)));
  }

  // Build crisp urban route waypoints between pickup and dropoff
  function buildRoutePoints(start, end) {
    const mid1 = [start[0] + (end[0] - start[0]) * 0.48, start[1]];
    const mid2 = [start[0] + (end[0] - start[0]) * 0.48, end[1]];
    return [start, mid1, mid2, end];
  }

  function renderOfflineFallback(el, opts) {
    el.innerHTML = `<div class="img-fallback" style="height:100%;background:#ECF2E8;position:relative;">
      <div style="display:flex;gap:14px;align-items:center;">
        ${PIN_HTML.TokoUMKM}
        <span style="font-weight:700;color:#0F1115;">━━━ ${opts.distanceKm || '4,2'} km ━━━</span>
        ${opts.showCourier ? PIN_HTML.KurirMotor + '<span style="font-weight:700;color:#0F1115;">━━━</span>' : ''}
        ${PIN_HTML.RumahPembeli}
      </div>
      <div style="color:#4D7C0F;font-size:12px;">Peta OpenStreetMap / Leaflet (${opts.storeLabel || 'UMKM'} → ${opts.destLabel || 'Tujuan'})</div>
    </div>`;
  }

  function initRouteMap(containerId, opts) {
    const el = document.getElementById(containerId);
    if (!el) return null;

    if (typeof global.L === 'undefined') {
      renderOfflineFallback(el, opts);
      return null;
    }

    // Destroy prior Leaflet instance if re-rendering (e.g. Admin Pantau selection switch)
    if (el._sendinMap) {
      el._sendinMap.remove();
      el._sendinMap = null;
    }

    const start = opts.storeCoords || [-7.7926, 110.3658]; // Jl. Malioboro
    let end = opts.destCoords || [-7.7595, 110.3765];      // Jl. Pogung Baru

    const map = global.L.map(el, {
      zoomControl: opts.zoomControl !== false,
      scrollWheelZoom: false
    });
    el._sendinMap = map;

    global.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 18,
      attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    const routePts = buildRoutePoints(start, end);
    const outerLine = global.L.polyline(routePts, { color: '#0F1115', weight: 7, opacity: 0.9 }).addTo(map);
    const innerLine = global.L.polyline(routePts, { color: '#B8E62E', weight: 3.5, dashArray: '10, 7' }).addTo(map);

    const storeMarker = global.L.marker(start, { icon: makeIcon('TokoUMKM') })
      .addTo(map)
      .bindPopup(`<strong>${opts.storeLabel || 'Gerai UMKM'}</strong><br>${opts.storeAddress || ''}`);

    const destMarker = global.L.marker(end, {
      icon: makeIcon('RumahPembeli'),
      draggable: Boolean(opts.interactiveDest)
    })
      .addTo(map)
      .bindPopup(`<strong>${opts.destLabel || 'Alamat Pembeli'}</strong><br>${opts.destAddress || ''}`);

    let courierMarker = null;
    if (opts.showCourier) {
      const midPos = [
        (routePts[1][0] + routePts[2][0]) / 2,
        (routePts[1][1] + routePts[2][1]) / 2
      ];
      courierMarker = global.L.marker(midPos, { icon: makeIcon('KurirMotor') })
        .addTo(map)
        .bindPopup(`<strong>${opts.courierLabel || 'Budi Santoso'}</strong><br>${opts.courierVehicle || 'Vario AB 4123 XY'}`);
    }

    const group = global.L.featureGroup([storeMarker, destMarker, ...(courierMarker ? [courierMarker] : [])]);
    map.fitBounds(group.getBounds().pad(0.28));

    function updateDestination(latlng) {
      end = [latlng.lat, latlng.lng];
      destMarker.setLatLng(end);
      const pts = buildRoutePoints(start, end);
      outerLine.setLatLngs(pts);
      innerLine.setLatLngs(pts);
      const km = calcDistanceKm(start, end);
      if (typeof opts.onDestChange === 'function') {
        opts.onDestChange(km, end);
      }
    }

    if (opts.interactiveDest) {
      map.on('click', e => updateDestination(e.latlng));
      destMarker.on('dragend', () => updateDestination(destMarker.getLatLng()));
    }

    setTimeout(() => map.invalidateSize(), 120);
    return { map, updateDestination };
  }

  global.SendInMap = {
    initRouteMap,
    calcDistanceKm
  };
})(window);
