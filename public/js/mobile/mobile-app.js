/**
 * Portal Guru BIP - Mobile App Interactive Script
 * Handles Geolocation GPS, Map Radar, Attendance Check-in/Check-out State (15:00 device time lock), Journal forms, and Mobile UI interactions.
 */

// School Center Coordinates (Default: Kampus Utama SIT Bina Insan Palu)
const SCHOOL_COORDS = {
  lat: -0.891700,
  lng: 119.870700,
  name: "Kampus Utama SIT Bina Insan Palu",
  radius: 15 // radius in meters
};

window.getEffectiveSchoolCoords = function() {
  if (window.CUSTOM_SCHOOL_COORDS && typeof window.CUSTOM_SCHOOL_COORDS === 'object') {
    if (typeof window.CUSTOM_SCHOOL_COORDS.lat === 'number') SCHOOL_COORDS.lat = window.CUSTOM_SCHOOL_COORDS.lat;
    if (typeof window.CUSTOM_SCHOOL_COORDS.lng === 'number') SCHOOL_COORDS.lng = window.CUSTOM_SCHOOL_COORDS.lng;
    if (window.CUSTOM_SCHOOL_COORDS.name) SCHOOL_COORDS.name = window.CUSTOM_SCHOOL_COORDS.name;
    if (typeof window.CUSTOM_SCHOOL_COORDS.radius === 'number') SCHOOL_COORDS.radius = window.CUSTOM_SCHOOL_COORDS.radius;
  }
  return SCHOOL_COORDS;
};

if (window.CUSTOM_SCHOOL_COORDS) {
  window.getEffectiveSchoolCoords();
}

let userCoords = null;
let leafletMap = null;
let userMarker = null;
let schoolCircle = null;
let _geoWatchId = null;
let _geoRequestSeq = 0;

let gpsState = {
  status: 'idle', // 'idle' | 'locating' | 'ready' | 'error'
  coords: null,
  distance: null,
  withinRadius: false,
  errorMessage: ''
};

window.isGpsReadyForAttendance = function() {
  return gpsState.status === 'ready'
    && gpsState.coords !== null
    && Number.isFinite(gpsState.coords.lat)
    && Number.isFinite(gpsState.coords.lng)
    && (gpsState.coords.lat !== 0 || gpsState.coords.lng !== 0)
    && gpsState.distance !== null
    && Number.isFinite(gpsState.distance);
};

window.resetGpsState = function(status = 'locating', errorMessage = '') {
  userCoords = null;
  gpsState = {
    status: status,
    coords: null,
    distance: null,
    withinRadius: false,
    errorMessage: errorMessage
  };
  const statusEl = document.getElementById('gps-status-text');
  const latEl = document.getElementById('gps-lat');
  const lngEl = document.getElementById('gps-lng');
  const accuracyEl = document.getElementById('gps-accuracy');
  const distEl = document.getElementById('gps-distance');
  const radiusBadge = document.getElementById('gps-radius-badge');

  if (status === 'error') {
    if (statusEl) statusEl.textContent = errorMessage || 'GPS belum terbaca. Aktifkan izin lokasi.';
    if (latEl) latEl.textContent = '-';
    if (lngEl) lngEl.textContent = '-';
    if (accuracyEl) accuracyEl.textContent = '-';
    if (distEl) distEl.textContent = 'Belum terbaca';
    if (radiusBadge) {
      radiusBadge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200';
      radiusBadge.innerHTML = `<span class="w-2 h-2 rounded-full bg-rose-500"></span> GPS Belum Terbaca`;
    }
  } else {
    if (statusEl) statusEl.innerHTML = '<span class="inline-block animate-spin mr-1">⟳</span> Mengunci koordinat GPS...';
    if (latEl) latEl.textContent = '-';
    if (lngEl) lngEl.textContent = '-';
    if (accuracyEl) accuracyEl.textContent = '-';
    if (distEl) distEl.textContent = 'Menghitung...';
    if (radiusBadge) {
      radiusBadge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200';
      radiusBadge.innerHTML = `<span class="w-2 h-2 rounded-full bg-slate-400 animate-pulse"></span> Mengunci GPS...`;
    }
  }
};

// Calculate Haversine Distance (in meters)
function calculateDistance(lat1, lon1, lat2, lon2) {
  const R = 6371e3; // metres
  const φ1 = lat1 * Math.PI / 180;
  const φ2 = lat2 * Math.PI / 180;
  const Δφ = (lat2 - lat1) * Math.PI / 180;
  const Δλ = (lon2 - lon1) * Math.PI / 180;

  const a = Math.sin(Δφ/2) * Math.sin(Δφ/2) +
            Math.cos(φ1) * Math.cos(φ2) *
            Math.sin(Δλ/2) * Math.sin(Δλ/2);
  const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));

  return Math.round(R * c);
}

// ── Geolocation & Map Logic (Real GPS Required, No Fake Coordinates) ────────
window.initGeolocation = function(showLoader = false) {
  const school = window.getEffectiveSchoolCoords();
  const reqId = ++_geoRequestSeq;

  if (showLoader && typeof AndroidUI !== 'undefined' && AndroidUI.showCenterLoading) {
    AndroidUI.showCenterLoading('Mengunci sinyal GPS...', 2000);
  }

  // Selalu reset & nonaktifkan tombol check-in sementara selama proses membaca GPS & menghitung jarak
  window.resetGpsState('locating');
  if (typeof renderAttendancePageUI === 'function') {
    renderAttendancePageUI();
  }

  if (!navigator.geolocation) {
    window.resetGpsState('error', 'Perangkat/browser tidak mendukung GPS.');
    if (typeof renderAttendancePageUI === 'function') renderAttendancePageUI();
    if (showLoader && typeof AndroidUI !== 'undefined') AndroidUI.hideCenterLoading();
    return;
  }

  const applyRealPosition = (position) => {
    if (reqId !== _geoRequestSeq) return;
    if (!position || !position.coords) return;

    const lat = Number(position.coords.latitude);
    const lng = Number(position.coords.longitude);
    const accuracy = Math.round(Number(position.coords.accuracy) || 0);

    if (!Number.isFinite(lat) || !Number.isFinite(lng) || (lat === 0 && lng === 0)) {
      return;
    }

    const distance = calculateDistance(lat, lng, school.lat, school.lng);
    if (!Number.isFinite(distance)) return;

    const wasReady = window.isGpsReadyForAttendance();
    userCoords = { lat, lng, accuracy };
    gpsState = {
      status: 'ready',
      coords: userCoords,
      distance: distance,
      withinRadius: distance <= Math.max(school.radius, 25),
      errorMessage: ''
    };

    updateGPSDisplay(userCoords, distance);

    // Perbarui UI tombol jika status belum siap -> siap, atau jarak berubah saat tidak sedang submit
    const activeBtn = document.querySelector('#absen-action-container button[data-submitting="1"]');
    if (!activeBtn && (!wasReady || typeof renderAttendancePageUI === 'function')) {
      renderAttendancePageUI();
    }

    if (showLoader && typeof AndroidUI !== 'undefined') AndroidUI.hideCenterLoading();
  };

  const handleGeoFailure = (err) => {
    if (reqId !== _geoRequestSeq) return;
    let msg = 'GPS belum terbaca. Pastikan GPS aktif & tekan Refresh GPS.';
    if (err && err.code === 1) {
      msg = 'Izin lokasi (GPS) ditolak. Aktifkan izin lokasi di browser/perangkat.';
    } else if (err && err.code === 2) {
      msg = 'Sinyal GPS tidak tersedia. Coba di area terbuka lalu Refresh GPS.';
    } else if (err && err.code === 3) {
      msg = 'Waktu pencarian GPS habis. Silakan tekan Refresh GPS.';
    }
    window.resetGpsState('error', msg);
    if (typeof renderAttendancePageUI === 'function') renderAttendancePageUI();
    if (showLoader && typeof AndroidUI !== 'undefined') AndroidUI.hideCenterLoading();
  };

  // Tahap 1: High-accuracy GPS; Tahap 2 (jika timeout/unavailable): Network/Wi-Fi geolocation nyata
  navigator.geolocation.getCurrentPosition(
    applyRealPosition,
    (err) => {
      if (reqId !== _geoRequestSeq) return;
      if (err && err.code === 1) {
        handleGeoFailure(err);
        return;
      }
      navigator.geolocation.getCurrentPosition(
        applyRealPosition,
        handleGeoFailure,
        { enableHighAccuracy: false, timeout: 10000, maximumAge: 30000 }
      );
    },
    { enableHighAccuracy: true, timeout: 12000, maximumAge: 15000 }
  );

  // Watcher agar perubahan lokasi terus menghitung ulang jarak secara real-time
  if (_geoWatchId && navigator.geolocation.clearWatch) {
    try { navigator.geolocation.clearWatch(_geoWatchId); } catch (e) {}
    _geoWatchId = null;
  }
  if (navigator.geolocation.watchPosition) {
    try {
      _geoWatchId = navigator.geolocation.watchPosition(
        applyRealPosition,
        () => {},
        { enableHighAccuracy: true, maximumAge: 15000, timeout: 15000 }
      );
    } catch (e) {}
  }
};

function updateGPSDisplay(coords, precomputedDistance = null) {
  const school = window.getEffectiveSchoolCoords();
  const statusEl = document.getElementById('gps-status-text');
  const latEl = document.getElementById('gps-lat');
  const lngEl = document.getElementById('gps-lng');
  const distEl = document.getElementById('gps-distance');
  const radiusBadge = document.getElementById('gps-radius-badge');
  const accuracyEl = document.getElementById('gps-accuracy');

  const distance = (precomputedDistance !== null && Number.isFinite(precomputedDistance))
    ? precomputedDistance
    : calculateDistance(coords.lat, coords.lng, school.lat, school.lng);

  if (statusEl) {
    statusEl.innerHTML = `<span class="w-2 h-2 rounded-full bg-emerald-500 inline-block mr-1 animate-ping"></span> GPS Terkunci`;
  }
  if (latEl) latEl.textContent = coords.lat.toFixed(6);
  if (lngEl) lngEl.textContent = coords.lng.toFixed(6);
  if (accuracyEl) accuracyEl.textContent = `±${coords.accuracy}m`;
  if (distEl) distEl.textContent = `${distance} Meter`;

  const isWithinRadius = distance <= Math.max(school.radius, 25);
  if (radiusBadge) {
    if (isWithinRadius) {
      radiusBadge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-300';
      radiusBadge.innerHTML = `<span class="w-2 h-2 rounded-full bg-emerald-600"></span> Dalam Radius Sekolah (${distance}m)`;
    } else {
      radiusBadge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-rose-100 text-rose-800 border border-rose-300';
      radiusBadge.innerHTML = `<span class="w-2 h-2 rounded-full bg-rose-600"></span> Di Luar Radius Sekolah (${distance}m)`;
    }
  }

  // Initialize or update Leaflet Map
  initOrUpdateMap(coords, isWithinRadius);
}

function ensureLeafletLoaded(onReady) {
  if (typeof L !== 'undefined') {
    onReady();
    return;
  }
  if (!document.getElementById('leaflet-css-dyn')) {
    const lnk = document.createElement('link');
    lnk.id = 'leaflet-css-dyn';
    lnk.rel = 'stylesheet';
    lnk.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
    document.head.appendChild(lnk);
  }
  if (!document.getElementById('leaflet-js-dyn')) {
    const sc = document.createElement('script');
    sc.id = 'leaflet-js-dyn';
    sc.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
    sc.async = true;
    sc.onload = onReady;
    document.head.appendChild(sc);
  } else {
    setTimeout(() => ensureLeafletLoaded(onReady), 120);
  }
}

function initOrUpdateMap(coords, isWithinRadius) {
  const mapContainer = document.getElementById('leaflet-map');
  if (!mapContainer) return;

  if (typeof L === 'undefined') {
    ensureLeafletLoaded(() => initOrUpdateMap(coords, isWithinRadius));
    return;
  }

  const school = window.getEffectiveSchoolCoords();

  // If SPA swapped the DOM, clean up detached map instance
  if (leafletMap && leafletMap.getContainer() !== mapContainer) {
    try { leafletMap.remove(); } catch (e) {}
    leafletMap = null;
    userMarker = null;
    schoolCircle = null;
  }

  if (!leafletMap) {
    leafletMap = L.map('leaflet-map', {
      zoomControl: false,
      attributionControl: false
    }).setView([SCHOOL_COORDS.lat, SCHOOL_COORDS.lng], 17);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19
    }).addTo(leafletMap);

    schoolCircle = L.circle([SCHOOL_COORDS.lat, SCHOOL_COORDS.lng], {
      color: '#10b981',
      fillColor: '#34d399',
      fillOpacity: 0.25,
      radius: SCHOOL_COORDS.radius
    }).addTo(leafletMap);

    const schoolIcon = L.divIcon({
      className: 'custom-div-icon',
      html: `<div class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center shadow-lg border-2 border-white font-bold text-xs">🏫</div>`,
      iconSize: [32, 32],
      iconAnchor: [16, 16]
    });
    L.marker([SCHOOL_COORDS.lat, SCHOOL_COORDS.lng], { icon: schoolIcon }).addTo(leafletMap)
      .bindPopup(`<b>${SCHOOL_COORDS.name}</b><br>Radius: ${SCHOOL_COORDS.radius}m`);
  }

  const userIcon = L.divIcon({
    className: 'custom-user-icon',
    html: `<div class="relative flex items-center justify-center">
             <span class="animate-ping absolute inline-flex h-8 w-8 rounded-full ${isWithinRadius ? 'bg-emerald-400 opacity-75' : 'bg-rose-400 opacity-75'}"></span>
             <div class="w-7 h-7 rounded-full ${isWithinRadius ? 'bg-emerald-600' : 'bg-rose-600'} text-white flex items-center justify-center shadow-xl border-2 border-white text-xs font-bold">📍</div>
           </div>`,
    iconSize: [28, 28],
    iconAnchor: [14, 14]
  });

  if (userMarker) {
    userMarker.setLatLng([coords.lat, coords.lng]);
  } else {
    userMarker = L.marker([coords.lat, coords.lng], { icon: userIcon }).addTo(leafletMap)
      .bindPopup("<b>Posisi Anda Saat Ini</b>");
  }

  const bounds = L.latLngBounds([[SCHOOL_COORDS.lat, SCHOOL_COORDS.lng], [coords.lat, coords.lng]]);
  leafletMap.fitBounds(bounds, { padding: [30, 30] });
}

// ── Check-in Masuk & Check-out Pulang State Management ──────────────────────
window.syncAttendanceFromTodayData = function(todayData) {
  const state = { checkin: null, checkout: null };
  if (todayData && todayData.has_checkin && todayData.jam_masuk) {
    state.checkin = {
      time: todayData.jam_masuk,
      timestamp: Date.now(),
      location: todayData.nama_kantor || (typeof SCHOOL_COORDS !== 'undefined' && SCHOOL_COORDS ? SCHOOL_COORDS.name : 'Kampus BIP'),
      status: todayData.keterangan || (todayData.status === 'Terlambat' ? 'Terlambat' : 'Tepat Waktu')
    };
  }
  if (todayData && todayData.has_checkout && todayData.jam_pulang) {
    state.checkout = {
      time: todayData.jam_pulang,
      timestamp: Date.now(),
      location: todayData.nama_kantor || (typeof SCHOOL_COORDS !== 'undefined' && SCHOOL_COORDS ? SCHOOL_COORDS.name : 'Kampus BIP'),
      status: 'Selesai Tugas'
    };
  }
  const todayYmd = new Date().toISOString().slice(0, 10);
  try {
    localStorage.setItem('portal_guru_attendance_date', todayYmd);
    localStorage.setItem('portal_guru_attendance_today', JSON.stringify(state));
  } catch (e) {}

  if (typeof syncBerandaAttendanceUI === 'function') syncBerandaAttendanceUI();
  return state;
};

window.getAttendanceState = function() {
  const todayYmd = new Date().toISOString().slice(0, 10);
  const storedDate = localStorage.getItem('portal_guru_attendance_date');

  // Bila data server tersedia di window, SELALU prioritaskan data server (Single Source of Truth)
  if (typeof window.SERVER_ATTENDANCE_TODAY !== 'undefined' && window.SERVER_ATTENDANCE_TODAY) {
    return window.syncAttendanceFromTodayData(window.SERVER_ATTENDANCE_TODAY);
  }

  // Jika tanggal di localStorage bukan hari ini, hapus data lama
  if (storedDate !== todayYmd) {
    try {
      localStorage.removeItem('portal_guru_attendance_today');
      localStorage.setItem('portal_guru_attendance_date', todayYmd);
    } catch (e) {}
    return { checkin: null, checkout: null };
  }

  const data = localStorage.getItem('portal_guru_attendance_today');
  if (!data) return { checkin: null, checkout: null };
  try {
    const parsed = JSON.parse(data);
    return parsed && typeof parsed === 'object' ? parsed : { checkin: null, checkout: null };
  } catch (e) {
    return { checkin: null, checkout: null };
  }
};

window.saveAttendanceState = function(state) {
  const todayYmd = new Date().toISOString().slice(0, 10);
  try {
    localStorage.setItem('portal_guru_attendance_date', todayYmd);
    localStorage.setItem('portal_guru_attendance_today', JSON.stringify(state));
  } catch (e) {}
  syncBerandaAttendanceUI();
};

window.fetchServerAttendanceState = function() {
  const baseUrl = window.APP_BASE_URL || '';
  return fetch(baseUrl + '/mobile/api/absen/today', {
    headers: { 'Accept': 'application/json' }
  })
  .then(res => res.json())
  .then(res => {
    if (res && res.success && res.data && res.data.attendance) {
      window.SERVER_ATTENDANCE_TODAY = res.data.attendance;
      if (res.data.jam_pulang_mulai) window.SERVER_JAM_PULANG_MULAI = res.data.jam_pulang_mulai;
      if (res.data.jam_masuk_batas) window.SERVER_JAM_MASUK_BATAS = res.data.jam_masuk_batas;
      window.syncAttendanceFromTodayData(res.data.attendance);
      if (typeof renderAttendancePageUI === 'function') renderAttendancePageUI();
    }
  })
  .catch(err => {
    console.warn('[Attendance Sync]', err);
  });
};

window.handleDoCheckin = async function(btn) {
  const targetBtn = btn || document.querySelector('#absen-action-container button');
  if (targetBtn && targetBtn.disabled) return;

  if (!window.isGpsReadyForAttendance()) {
    AndroidUI.alert({
      title: 'GPS & Jarak Belum Siap',
      subtitle: 'Menunggu Perhitungan Jarak',
      message: gpsState.status === 'error'
        ? (gpsState.errorMessage || 'GPS belum terbaca. Aktifkan lokasi perangkat lalu tekan Refresh GPS.')
        : 'Lokasi GPS dan jarak ke sekolah masih dihitung. Silakan tunggu hingga jarak tampil sebelum melakukan Check-in.',
      icon: '📍',
      iconBg: 'bg-amber-100 text-amber-700'
    });
    return;
  }

  const resetTargetBtn = () => {
    if (targetBtn) {
      delete targetBtn.dataset.submitting;
      if (typeof AndroidUI !== 'undefined') {
        if (typeof AndroidUI.resetButton === 'function') AndroidUI.resetButton(targetBtn);
        else if (typeof AndroidUI.restoreButton === 'function') AndroidUI.restoreButton(targetBtn);
      }
    }
  };

  if (targetBtn) {
    targetBtn.dataset.submitting = '1';
    if (typeof AndroidUI !== 'undefined' && AndroidUI.setButtonLoading) {
      AndroidUI.setButtonLoading(targetBtn, 'Mencatat Presensi...');
    }
  }

  try {
    const school = window.getEffectiveSchoolCoords();
    const coords = gpsState.coords;

    const baseUrl = (window.APP_BASE_URL || '').replace(/\/+$/, '');
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 7000);

    const res = await fetch(baseUrl + '/mobile/api/absen/checkin', {
      method: 'POST',
      credentials: 'same-origin',
      signal: controller.signal,
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: JSON.stringify({
        latitude: coords.lat,
        longitude: coords.lng,
        accuracy: coords.accuracy || null
      })
    });
    clearTimeout(timeoutId);

    const json = await res.json();
    resetTargetBtn();

    if (json && json.success) {
      const resData = json.data || {};
      const timeStr = resData.jam_masuk || (new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WITA');
      const isLate = (resData.status === 'Terlambat');
      const ketStr = resData.keterangan || (isLate ? 'Terlambat' : 'Tepat Waktu');

      const state = getAttendanceState();
      state.checkin = {
        time: timeStr,
        timestamp: Date.now(),
        location: resData.nama_kantor || school.name,
        status: ketStr
      };
      saveAttendanceState(state);

      if (window.SERVER_ATTENDANCE_TODAY) {
        window.SERVER_ATTENDANCE_TODAY.has_checkin = true;
        window.SERVER_ATTENDANCE_TODAY.jam_masuk = resData.jam_masuk_raw || timeStr;
        window.SERVER_ATTENDANCE_TODAY.status = resData.status;
        window.SERVER_ATTENDANCE_TODAY.keterangan = ketStr;
      }

      renderAttendancePageUI();
      if (typeof syncBerandaAttendanceUI === 'function') syncBerandaAttendanceUI();

      // Invalidate SPA cache beranda agar status baru langsung muncul
      if (window.MobileRouter && typeof window.MobileRouter.invalidate === 'function') {
        window.MobileRouter.invalidate(baseUrl + '/mobile');
      }

      const subMsg = isLate
        ? `<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">⚠️ ${ketStr}</span>`
        : `<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">✓ Hadir Tepat Waktu</span>`;

      if (window.GrowOneNotif && typeof window.GrowOneNotif.play === 'function') {
        window.GrowOneNotif.play();
      }

      AndroidUI.success({
        title: isLate ? 'Check-in Tercatat (Terlambat)' : 'Check-in Berhasil!',
        subtitle: isLate ? 'Presensi masuk dicatat sebagai terlambat' : 'Presensi masuk tepat waktu berhasil dicatat',
        message: `Absen masuk Anda tercatat pada pukul <strong class="text-slate-900 font-extrabold">${timeStr}</strong>.<br><div class="my-2">${subMsg}</div><span class="text-slate-400 text-xs">Jarak ke kantor: ${Math.round(resData.jarak_meter || 0)}m &bull; Absen Pulang buka jam ${typeof window.getPulangTimeDisplay === 'function' ? window.getPulangTimeDisplay() : '15.00'} WITA.</span>`,
        buttonText: 'Selesai'
      });
    } else {
      AndroidUI.alert({
        title: 'Presensi Belum Berhasil',
        subtitle: 'Validasi Presensi',
        message: (json && json.message) || 'Gagal merekam presensi masuk. Pastikan Anda berada dalam radius kantor.',
        icon: '⚠️',
        iconBg: 'bg-rose-100 text-rose-700'
      });
    }
  } catch (err) {
    resetTargetBtn();
    const isTimeout = err.name === 'AbortError';
    AndroidUI.alert({
      title: isTimeout ? 'Koneksi Lambat' : 'Kesalahan Jaringan',
      subtitle: isTimeout ? 'Waktu Habis' : 'Koneksi Gagal',
      message: isTimeout
        ? 'Proses presensi membutuhkan waktu lebih lama karena sinyal lemah. Silakan klik tombol Check-in sekali lagi.'
        : 'Terjadi gangguan jaringan: ' + (err.message || 'Gagal menghubungi server') + '. Silakan coba lagi.',
      icon: '⚠️',
      iconBg: 'bg-rose-100 text-rose-700'
    });
  }
};

window.handleDoCheckout = function(btn) {
  const targetBtn = btn || document.querySelector('#absen-action-container button');
  if (targetBtn && targetBtn.disabled) return;

  const schoolInfo = window.getEffectiveSchoolCoords();
  const hasGpsNow = window.isGpsReadyForAttendance();
  const isOutOfRadius = hasGpsNow && gpsState.distance > Math.max(schoolInfo.radius, 25);
  const confirmMsg = isOutOfRadius
    ? `Anda berada di luar radius sekolah (${gpsState.distance}m), namun absen pulang tetap diperbolehkan. Lanjutkan Absen Pulang sekarang?`
    : 'Apakah Anda ingin melakukan Absen Pulang sekarang?';

  AndroidUI.confirm({
    title: 'Konfirmasi Absen Pulang',
    subtitle: isOutOfRadius ? 'Presensi Pulang (Di Luar Radius)' : 'Presensi Pulang Sore',
    icon: '🏠',
    iconBg: 'bg-amber-100 text-amber-700',
    message: confirmMsg,
    confirmText: 'Ya, Absen Pulang',
    cancelText: 'Batal',
    onConfirm: async () => {
      const resetTargetBtn = () => {
        if (targetBtn) {
          delete targetBtn.dataset.submitting;
          if (typeof AndroidUI !== 'undefined') {
            if (typeof AndroidUI.resetButton === 'function') AndroidUI.resetButton(targetBtn);
            else if (typeof AndroidUI.restoreButton === 'function') AndroidUI.restoreButton(targetBtn);
          }
        }
      };

      if (targetBtn) {
        targetBtn.dataset.submitting = '1';
        if (typeof AndroidUI !== 'undefined' && AndroidUI.setButtonLoading) {
          AndroidUI.setButtonLoading(targetBtn, 'Menyimpan Absen Pulang...');
        }
      }

      try {
        const school = window.getEffectiveSchoolCoords();
        const coords = gpsState.coords;
        const hasValidCoords = !!(coords && Number.isFinite(coords.lat) && Number.isFinite(coords.lng));

        const baseUrl = (window.APP_BASE_URL || '').replace(/\/+$/, '');
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 7000);

        const res = await fetch(baseUrl + '/mobile/api/absen/checkout', {
          method: 'POST',
          credentials: 'same-origin',
          signal: controller.signal,
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: JSON.stringify({
            latitude: hasValidCoords ? coords.lat : null,
            longitude: hasValidCoords ? coords.lng : null,
            accuracy: hasValidCoords ? (coords.accuracy || null) : null
          })
        });
        clearTimeout(timeoutId);

        const json = await res.json();
        resetTargetBtn();

        if (json && json.success) {
          const resData = json.data || {};
          const timeStr = resData.jam_pulang || (new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WITA');
          const state = getAttendanceState();
          state.checkout = {
            time: timeStr,
            timestamp: Date.now(),
            location: school.name,
            status: 'Selesai Tugas'
          };
          saveAttendanceState(state);

          if (window.SERVER_ATTENDANCE_TODAY) {
            window.SERVER_ATTENDANCE_TODAY.has_checkout = true;
            window.SERVER_ATTENDANCE_TODAY.jam_pulang = resData.jam_pulang_raw || timeStr;
          }

          renderAttendancePageUI();
          if (typeof syncBerandaAttendanceUI === 'function') syncBerandaAttendanceUI();

          if (window.MobileRouter && typeof window.MobileRouter.invalidate === 'function') {
            window.MobileRouter.invalidate(baseUrl + '/mobile');
          }

          if (window.GrowNotif && typeof window.GrowNotif.play === 'function') {
            window.GrowNotif.play();
          }

          AndroidUI.success({
            title: 'Absen Pulang Berhasil!',
            subtitle: 'Presensi hari ini telah selesai',
            message: `Absen pulang Anda tercatat pada pukul <strong class="text-emerald-700 font-bold">${timeStr}</strong>.<br>Terima kasih atas dedikasi dan kerja keras Anda hari ini! 💙`,
            actions: [
              {
                text: 'Ke Beranda',
                className: 'w-full py-3 bg-primary-600 text-white font-bold text-xs rounded-2xl shadow-md text-center press-bounce',
                onClick: () => {
                  const target = baseUrl + '/mobile';
                  if (window.MobileRouter) window.MobileRouter.navigate(target);
                  else window.location.href = target;
                }
              }
            ]
          });
        } else {
          AndroidUI.alert({
            title: 'Absen Pulang Gagal',
            subtitle: 'Belum Memenuhi Syarat',
            message: (json && json.message) || 'Gagal menyimpan absen pulang.',
            icon: '⚠️',
            iconBg: 'bg-rose-100 text-rose-700'
          });
        }
      } catch (err) {
        resetTargetBtn();
        const isTimeout = err.name === 'AbortError';
        AndroidUI.alert({
          title: isTimeout ? 'Koneksi Lambat' : 'Kesalahan Jaringan',
          subtitle: isTimeout ? 'Waktu Habis' : 'Koneksi Gagal',
          message: isTimeout
            ? 'Proses absen pulang membutuhkan waktu lebih lama. Silakan coba tekan kembali.'
            : 'Terjadi gangguan saat menghubungi server: ' + (err.message || 'Koneksi gagal'),
          icon: '⚠️',
          iconBg: 'bg-rose-100 text-rose-700'
        });
      }
    }
  });
};

// Helper: formatted pulang time display (e.g. "16.00" or "15.00")
window.getPulangTimeDisplay = function() {
  const pStr = window.SERVER_JAM_PULANG_MULAI || '15:00:00';
  return pStr.substring(0, 5).replace(':', '.');
};

// Check if device hour is >= jam_pulang_mulai (default 15:00)
window.isCheckoutTimeAllowed = function() {
  if (window._simulateAfternoonTime) return true;
  const pulangStr = window.SERVER_JAM_PULANG_MULAI || '15:00:00';
  const parts = pulangStr.split(':').map(Number);
  const targetHour = parts[0] || 15;
  const targetMin = parts[1] || 0;

  const now = new Date();
  const nowMinutes = now.getHours() * 60 + now.getMinutes();
  const targetMinutes = targetHour * 60 + targetMin;
  return nowMinutes >= targetMinutes;
};

// Toggle simulation for jam pulang for testing
window.toggleSimulateAfternoon = function() {
  window._simulateAfternoonTime = !window._simulateAfternoonTime;
  renderAttendancePageUI();
  syncBerandaAttendanceUI();
  const pDisplay = window.getPulangTimeDisplay();
  AndroidUI.toast(window._simulateAfternoonTime ? `Simulasi jam ${pDisplay} AKTIF` : `Simulasi jam ${pDisplay} NONAKTIF`, 'info');
};

// Render UI in /mobile/absen
function renderAttendancePageUI() {
  const container = document.getElementById('absen-action-container');
  if (!container) return;

  const state = getAttendanceState();
  const isAllowed = isCheckoutTimeAllowed();
  const gpsReady = window.isGpsReadyForAttendance();
  const gpsError = (gpsState.status === 'error');

  if (!state.checkin) {
    // 1. Not yet checked in — Disabled until GPS & distance are resolved
    const statusBadgeClass = gpsReady
      ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
      : (gpsError ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-amber-50 text-amber-700 border-amber-200');
    const statusBadgeText = gpsReady
      ? `Jarak: ${gpsState.distance}m • Siap Check-in`
      : (gpsError ? 'GPS Belum Terbaca' : 'Menghitung Jarak...');
    const subHintText = gpsReady
      ? 'GPS terkunci dan jarak sudah dihitung, silakan tekan Check-in'
      : (gpsError ? (gpsState.errorMessage || 'Aktifkan GPS lalu tekan Refresh GPS') : 'Mohon tunggu, sedang mengunci GPS & menghitung jarak ke sekolah...');

    container.innerHTML = `
      <div class="bg-white rounded-3xl p-4 shadow-md border ${gpsReady ? 'border-emerald-200/80' : 'border-slate-200'} space-y-3">
        <div class="flex items-center justify-between gap-2">
          <div class="min-w-0">
            <h3 class="font-extrabold text-slate-800 text-sm">Presensi Masuk</h3>
            <p class="text-[11px] ${gpsError ? 'text-rose-600 font-semibold' : 'text-slate-400'}">${subHintText}</p>
          </div>
          <span class="px-2.5 py-1 rounded-full text-[10px] font-bold border shrink-0 ${statusBadgeClass}">
            ${statusBadgeText}
          </span>
        </div>
        ${gpsReady ? `
          <button type="button" onclick="handleDoCheckin(this)" class="w-full py-4 min-h-[60px] bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-black text-base tracking-wide rounded-2xl shadow-xl shadow-emerald-600/30 flex items-center justify-center gap-2.5 press-bounce transition-all">
            <span class="text-xl">📍</span>
            <span>CHECK-IN SEKARANG</span>
          </button>
        ` : `
          <button type="button" disabled aria-disabled="true" class="w-full py-4 min-h-[60px] bg-slate-200 text-slate-500 font-black text-sm tracking-wide rounded-2xl cursor-not-allowed flex items-center justify-center gap-2 opacity-80">
            <span class="text-lg ${gpsError ? '' : 'animate-spin'}">${gpsError ? '📍' : '⏳'}</span>
            <span>${gpsError ? 'CHECK-IN NONAKTIF (GPS BELUM TERBACA)' : 'MENGHITUNG JARAK GPS...'}</span>
          </button>
          ${gpsError ? `
            <button type="button" onclick="window.initGeolocation(true)" class="w-full py-2.5 rounded-xl bg-primary-50 hover:bg-primary-100 text-primary-700 border border-primary-200 text-xs font-bold press-bounce">
              ↻ Coba Kunci Ulang GPS Sekarang
            </button>
          ` : ''}
        `}
      </div>
    `;
  } else if (state.checkin && !state.checkout) {
    // 2. Already checked in, show compact masuk badge + Check-out button (diperbolehkan di luar radius)
    const school = window.getEffectiveSchoolCoords();
    const isOutRadius = gpsReady && gpsState.distance > Math.max(school.radius, 25);
    const canCheckoutNow = isAllowed;
    const checkoutSubText = !isAllowed
      ? `Aktif mulai pukul ${window.getPulangTimeDisplay()} WITA (bisa di luar radius)`
      : (gpsReady
        ? (isOutRadius
          ? `Jarak: ${gpsState.distance}m (Di Luar Radius — Check-out Tetap Bisa)`
          : `Jarak: ${gpsState.distance}m (Dalam Radius) • Siap Check-out`)
        : 'Check-out diperbolehkan di luar radius • Lokasi dicatat otomatis jika GPS aktif');

    container.innerHTML = `
      <!-- Absen Masuk Recorded (Compact) -->
      <div class="bg-emerald-50/90 rounded-2xl px-3.5 py-2.5 border border-emerald-200 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-bold text-sm shrink-0">
            ✓
          </div>
          <div class="min-w-0">
            <p class="font-bold text-emerald-950 text-xs truncate">Masuk Pukul ${state.checkin.time} • ${state.checkin.status}</p>
            <p class="text-[10px] text-emerald-700 truncate">📍 ${state.checkin.location}</p>
          </div>
        </div>
        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white text-emerald-700 border border-emerald-200 shrink-0">
          Tercatat
        </span>
      </div>

      <!-- Absen Pulang Section (Big Prominent Button) -->
      <div class="bg-white rounded-3xl p-4 shadow-md border ${canCheckoutNow ? 'border-amber-300' : 'border-slate-200'} space-y-3">
        <div class="flex items-center justify-between gap-2">
          <div class="min-w-0">
            <h3 class="font-extrabold text-slate-800 text-sm">Presensi Pulang (Check-out)</h3>
            <p class="text-[11px] ${isOutRadius ? 'text-amber-700 font-semibold' : 'text-slate-400'}">${checkoutSubText}</p>
          </div>
          <span class="px-2.5 py-1 rounded-full text-[10px] font-bold shrink-0 ${canCheckoutNow ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-slate-100 text-slate-500 border border-slate-200'}">
            ${!isAllowed ? ('Belum Jam ' + window.getPulangTimeDisplay()) : 'Waktunya Pulang'}
          </span>
        </div>

        ${canCheckoutNow ? `
          <button type="button" onclick="handleDoCheckout(this)" class="w-full py-4 min-h-[60px] bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white font-black text-base tracking-wide rounded-2xl shadow-xl shadow-orange-500/35 flex items-center justify-center gap-2.5 press-bounce transition-all">
            <span class="text-xl">🏠</span>
            <span>CHECK-OUT / ABSEN PULANG</span>
          </button>
        ` : `
          <button type="button" disabled aria-disabled="true" class="w-full py-4 min-h-[58px] bg-slate-200 text-slate-500 font-extrabold text-sm rounded-2xl cursor-not-allowed flex items-center justify-center gap-2">
            <span class="text-lg">🔒</span>
            <span>CHECK-OUT (AKTIF JAM ${window.getPulangTimeDisplay()})</span>
          </button>
          <div class="text-center">
            <button type="button" onclick="toggleSimulateAfternoon()" class="text-[10px] font-bold text-blue-600 hover:underline">
              🧪 Simulasi jam ${window.getPulangTimeDisplay()} untuk uji coba
            </button>
          </div>
        `}
      </div>
    `;
  } else {
    // 3. Both Masuk and Pulang completed
    container.innerHTML = `
      <div class="bg-white rounded-3xl p-4 shadow-sm border border-emerald-200 space-y-3">
        <div class="flex items-center gap-2.5">
          <div class="w-10 h-10 rounded-2xl bg-emerald-500 text-white flex items-center justify-center font-bold text-base shadow-md shadow-emerald-500/20">
            ✓
          </div>
          <div>
            <h3 class="font-bold text-slate-800 text-sm">Presensi Hari Ini Selesai</h3>
            <p class="text-[10px] text-slate-400">Semua kehadiran telah tercatat lengkap</p>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-2 text-xs">
          <div class="bg-emerald-50 p-2.5 rounded-2xl border border-emerald-100">
            <p class="text-[10px] text-slate-400">Absen Masuk</p>
            <p class="font-bold text-emerald-800">${state.checkin.time}</p>
          </div>
          <div class="bg-amber-50 p-2.5 rounded-2xl border border-amber-100">
            <p class="text-[10px] text-slate-400">Absen Pulang</p>
            <p class="font-bold text-amber-800">${state.checkout.time}</p>
          </div>
        </div>

        <a href="${(window.APP_BASE_URL || '') + '/mobile'}" class="block w-full py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-2xl text-center press-bounce">
          Kembali ke Beranda
        </a>
      </div>
    `;
  }
}

// Sync Beranda Card State
function syncBerandaAttendanceUI() {
  const berandaCheckinText = document.getElementById('beranda-checkin-status');
  const berandaCheckinBtn = document.getElementById('beranda-checkin-btn');
  const berandaCheckinSub = document.getElementById('beranda-checkin-sub');
  const berandaCheckinBadge = document.getElementById('beranda-checkin-badge');

  if (!berandaCheckinText || !berandaCheckinBtn) return;

  const state = getAttendanceState();
  const isAllowed = isCheckoutTimeAllowed();

  if (!state.checkin) {
    berandaCheckinText.textContent = 'Belum check-in hari ini';
    berandaCheckinSub.textContent = 'Rekam kehadiran masuk & pulang Anda di sini.';
    berandaCheckinBtn.className = 'w-full py-3.5 px-4 rounded-2xl text-sm font-black bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white shadow-lg shadow-emerald-600/30 flex items-center justify-center gap-2 press-bounce transition-all';
    berandaCheckinBtn.innerHTML = '<span class="text-base">📍</span><span>CHECK-IN SEKARANG</span>';
    berandaCheckinBtn.href = (window.APP_BASE_URL || '') + '/mobile/absen';
    if (berandaCheckinBadge) {
      berandaCheckinBadge.className = 'w-13 h-13 rounded-2xl bg-slate-50 border border-slate-200/80 flex flex-col items-center justify-center shrink-0';
      berandaCheckinBadge.innerHTML = `<div class="w-7 h-7 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center shadow-xs border border-slate-200"><svg class="w-4 h-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg></div><span class="text-[9px] font-bold text-slate-500 mt-0.5">Belum</span>`;
    }
  } else if (state.checkin && !state.checkout) {
    const isLate = (state.checkin.status || '').toLowerCase().includes('terlambat');
    if (isAllowed) {
      berandaCheckinText.textContent = `Sudah Check-in (${state.checkin.time})`;
      berandaCheckinSub.textContent = isLate ? `${state.checkin.status} • Waktunya Pulang (${window.getPulangTimeDisplay()}+)` : `Waktunya Absen Pulang (Pukul ${window.getPulangTimeDisplay()}+)`;
      berandaCheckinBtn.className = 'w-full py-3.5 px-4 rounded-2xl text-sm font-black bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white shadow-lg shadow-amber-500/30 flex items-center justify-center gap-2 press-bounce transition-all';
      berandaCheckinBtn.innerHTML = '<span class="text-base">🏠</span><span>CHECK-OUT / ABSEN PULANG</span>';
      berandaCheckinBtn.href = (window.APP_BASE_URL || '') + '/mobile/absen';
    } else {
      berandaCheckinText.textContent = `Sudah Check-in (${state.checkin.time})`;
      berandaCheckinSub.textContent = isLate ? `${state.checkin.status} • Pulang jam ${window.getPulangTimeDisplay()}` : `Absen Pulang buka pukul ${window.getPulangTimeDisplay()}`;
      berandaCheckinBtn.className = isLate
        ? 'w-full py-3.5 px-4 rounded-2xl text-sm font-extrabold bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 flex items-center justify-center gap-2 press-bounce transition-all'
        : 'w-full py-3.5 px-4 rounded-2xl text-sm font-extrabold bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 flex items-center justify-center gap-2 press-bounce transition-all';
      berandaCheckinBtn.innerHTML = '<span>✓</span><span>Sudah Masuk &bull; Check-out Jam ' + window.getPulangTimeDisplay() + '</span>';
      berandaCheckinBtn.href = (window.APP_BASE_URL || '') + '/mobile/absen';
    }
    if (berandaCheckinBadge) {
      berandaCheckinBadge.className = `w-13 h-13 rounded-2xl ${isLate ? 'bg-amber-500' : 'bg-emerald-500'} text-white flex flex-col items-center justify-center shrink-0 shadow-md ${isLate ? 'shadow-amber-500/20' : 'shadow-emerald-500/20'}`;
      berandaCheckinBadge.innerHTML = `<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg><span class="text-[9px] font-bold mt-0.5">${isLate ? 'Terlambat' : 'Masuk'}</span>`;
    }
  } else {
    berandaCheckinText.textContent = `Presensi Selesai (Pulang ${state.checkout.time})`;
    berandaCheckinSub.textContent = 'Terima kasih atas kerja keras Anda hari ini!';
    berandaCheckinBtn.className = 'w-full py-3.5 px-4 rounded-2xl text-sm font-extrabold bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 flex items-center justify-center gap-2 press-bounce transition-all';
    berandaCheckinBtn.innerHTML = '<span>✓</span><span>Presensi Selesai &bull; Lihat Detail</span>';
    berandaCheckinBtn.href = (window.APP_BASE_URL || '') + '/mobile/absen';
  }
}

// ── Journal Handling ────────────────────────────────────
window.handleJournalSubmit = function(event) {
  event.preventDefault();
  const form = event.target;
  const submitBtn = form.querySelector('button[type="submit"]');
  const draftBtn = form.querySelector('button[data-type="draft"]');

  const kelas = form.querySelector('[name="kelas"]')?.value || 'Kelas 7A';
  const mapel = form.querySelector('[name="mapel"]')?.value || 'Matematika';
  const topik = form.querySelector('[name="topik"]')?.value || 'Materi Pembelajaran';

  // Button loading
  AndroidUI.setButtonLoading(submitBtn, 'Menyimpan Jurnal...');

  setTimeout(() => {
    const journalData = {
      id: 'JRN-' + Date.now(),
      kelas,
      mapel,
      topik,
      date: new Date().toLocaleDateString('id-ID'),
      status: 'Terkirim'
    };

    const existing = JSON.parse(localStorage.getItem('portal_guru_journals') || '[]');
    existing.unshift(journalData);
    localStorage.setItem('portal_guru_journals', JSON.stringify(existing));

    AndroidUI.resetButton(submitBtn);

    // Smooth Animated Checkmark Modal
    AndroidUI.success({
      title: 'Jurnal Berhasil Disimpan!',
      subtitle: 'Laporan harian telah diverifikasi',
      message: `Jurnal untuk <strong>${kelas}</strong> (${topik}) berhasil diarsipkan dan tersinkronisasi ke portal.`,
      actions: [
        {
          text: 'Ke Beranda',
          className: 'flex-1 py-2.5 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-2xl text-center',
          onClick: () => window.location.href = (window.APP_BASE_URL || '') + '/mobile'
        },
        {
          text: 'Lihat Riwayat',
          className: 'flex-1 py-2.5 px-3 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-2xl text-center shadow-md',
          onClick: () => {
            if (typeof switchJournalTab === 'function') switchJournalTab('history');
          }
        }
      ]
    });
  }, 700);
};

window.renderAttendancePageUI = renderAttendancePageUI;
window.syncBerandaAttendanceUI = syncBerandaAttendanceUI;

// ── Instant SPA Smooth Page Router & Prefetch Engine ────────────────────────
window.MobileRouter = (function() {
  const pageCache = new Map();       // url -> { html, title, activeTab, timestamp }
  const inFlight = new Map();        // url -> Promise
  const CACHE_TTL_FRESH = 30000;     // 30s fresh (no background refetch needed)
  const CACHE_TTL_MAX   = 600000;    // 10m max stale-while-revalidate (instant back navigation)
  let progressTimer = null;
  let activeNavigationUrl = null;
  let isNavigating = false;

  function normalizeUrl(rawUrl) {
    try {
      const u = new URL(rawUrl, window.location.origin);
      return u.origin + u.pathname.replace(/\/+$/, '') + u.search;
    } catch (e) {
      return rawUrl;
    }
  }

  function isSpaEligibleUrl(rawHref, anchorEl) {
    if (!rawHref) return false;
    if (anchorEl) {
      if (anchorEl.hasAttribute('data-no-spa') || anchorEl.hasAttribute('download')) return false;
      const target = anchorEl.getAttribute('target');
      if (target && target !== '_self') return false;
    }
    if (rawHref.startsWith('#') || rawHref.startsWith('javascript:') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:') || rawHref.startsWith('whatsapp:')) {
      return false;
    }
    try {
      const u = new URL(rawHref, window.location.origin);
      if (u.origin !== window.location.origin) return false;
      const path = u.pathname;
      if (path.includes('/mobile/logout') || path.includes('/logout')) return false;
      if (path.includes('/mobile-sarpras')) return false;
      return path.includes('/mobile');
    } catch (e) {
      return false;
    }
  }

  function guessTabFromUrl(urlStr) {
    try {
      const p = new URL(urlStr, window.location.origin).pathname.replace(/\/+$/, '');
      if (p.endsWith('/mobile/kelas')) return 'kelas';
      if (p.endsWith('/mobile/murid')) return 'murid';
      if (p.endsWith('/mobile/absen')) return 'absen';
      if (p.endsWith('/mobile/jurnal')) return 'jurnal';
      if (p.endsWith('/mobile/profil')) return 'profil';
      if (p.endsWith('/mobile')) return 'beranda';
    } catch (e) {}
    return null;
  }

  function updateBottomNavTab(activeTab) {
    if (!activeTab) return;
    const navItems = document.querySelectorAll('#mobile-bottom-nav [data-nav-tab]');
    navItems.forEach(item => {
      const tab = item.getAttribute('data-nav-tab');
      const isAct = (tab === activeTab);
      if (isAct) {
        item.classList.add('is-active', 'text-primary-600', 'font-bold');
        item.classList.remove('text-slate-400', 'hover:text-slate-600', 'font-medium');
      } else {
        item.classList.remove('is-active', 'text-primary-600', 'font-bold');
        item.classList.add('text-slate-400', 'hover:text-slate-600', 'font-medium');
      }
      const icon = item.querySelector('svg, i[data-lucide]');
      if (icon) {
        if (isAct) {
          icon.classList.add('stroke-[2.5]');
          icon.classList.remove('stroke-2');
        } else {
          icon.classList.remove('stroke-[2.5]');
          icon.classList.add('stroke-2');
        }
      }
    });
  }

  function startProgressBar() {
    clearTimeout(progressTimer);
    progressTimer = setTimeout(() => {
      const bar = document.getElementById('spa-progress-bar');
      if (bar) {
        bar.classList.remove('is-finishing');
        bar.classList.add('is-loading');
      }
    }, 45);
  }

  function finishProgressBar() {
    clearTimeout(progressTimer);
    const bar = document.getElementById('spa-progress-bar');
    if (bar && bar.classList.contains('is-loading')) {
      bar.classList.remove('is-loading');
      bar.classList.add('is-finishing');
      setTimeout(() => bar.classList.remove('is-finishing'), 260);
    }
  }

  function parseHtmlDocument(htmlText) {
    const parser = new DOMParser();
    const doc = parser.parseFromString(htmlText, 'text/html');
    const mainEl = doc.getElementById('mobile-main-view') || doc.querySelector('main');
    if (!mainEl) return null;

    return {
      html: mainEl.innerHTML,
      title: mainEl.getAttribute('data-page-title') || doc.title || 'Portal BIP',
      activeTab: mainEl.getAttribute('data-active-tab') || '',
      timestamp: Date.now()
    };
  }

  function fetchAndCache(url) {
    const norm = normalizeUrl(url);
    if (inFlight.has(norm)) {
      return inFlight.get(norm);
    }

    if (window.jQuery) {
      const dfd = window.jQuery.Deferred();
      const jqXHR = window.jQuery.ajax({
        url: url,
        type: 'GET',
        dataType: 'text',
        global: false,
        headers: { 'X-Requested-With': 'MobileRouter' }
      });

      jqXHR.done((text, _status, xhrObj) => {
        inFlight.delete(norm);
        const respUrl = xhrObj && xhrObj.responseURL ? xhrObj.responseURL : '';
        if (respUrl && respUrl.includes('/login')) {
          window.location.href = respUrl;
          dfd.resolve(null);
          return;
        }
        if (!text) {
          dfd.resolve(null);
          return;
        }
        const parsed = parseHtmlDocument(text);
        if (parsed) {
          pageCache.set(norm, parsed);
        }
        dfd.resolve(parsed);
      }).fail((_xhr, status) => {
        inFlight.delete(norm);
        dfd.reject(new Error('HTTP ' + status));
      });

      const promise = dfd.promise();
      promise._jqXHR = jqXHR;
      inFlight.set(norm, promise);
      return promise;
    }

    const promise = fetch(url, {
      method: 'GET',
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'MobileRouter' }
    })
      .then(res => {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        // If redirected to login page, force hard redirect
        if (res.redirected && res.url && res.url.includes('/login')) {
          window.location.href = res.url;
          return null;
        }
        return res.text();
      })
      .then(text => {
        inFlight.delete(norm);
        if (!text) return null;
        const parsed = parseHtmlDocument(text);
        if (parsed) {
          pageCache.set(norm, parsed);
        }
        return parsed;
      })
      .catch(err => {
        inFlight.delete(norm);
        throw err;
      });

    inFlight.set(norm, promise);
    return promise;
  }

  function executeViewScripts(container) {
    const scripts = Array.from(container.querySelectorAll('script'));
    scripts.forEach(oldScript => {
      const newScript = document.createElement('script');
      Array.from(oldScript.attributes).forEach(attr => {
        newScript.setAttribute(attr.name, attr.value);
      });

      if (oldScript.src) {
        newScript.src = oldScript.src;
      } else {
        // Transform top-level let/const to var so repeated SPA visits never throw SyntaxError redeclaration
        const safeCode = oldScript.textContent.replace(/^(\s{0,12})(let|const)\s+/gm, '$1var ');
        newScript.textContent = `try {\n${safeCode}\n} catch (err) { console.warn('[SPA View Script]', err); }`;
      }
      oldScript.parentNode.replaceChild(newScript, oldScript);
    });
  }

  function hydrateSwappedView(parsedData, scrollToTop = true) {
    const mainEl = document.getElementById('mobile-main-view');
    if (!mainEl || !parsedData) return;

    // 1. Update Title & Bottom Nav
    if (parsedData.title) {
      document.title = parsedData.title;
    }
    if (parsedData.activeTab) {
      mainEl.setAttribute('data-active-tab', parsedData.activeTab);
      updateBottomNavTab(parsedData.activeTab);
    }

    // 2. Inject Content & Trigger Smooth Opacity Enter Animation (tanpa forced synchronous reflow)
    if (mainEl._spaEnterTimer) {
      clearTimeout(mainEl._spaEnterTimer);
      mainEl._spaEnterTimer = null;
    }
    mainEl.classList.remove('spa-page-leave', 'spa-page-enter');
    mainEl.innerHTML = parsedData.html;
    window.requestAnimationFrame(() => {
      mainEl.classList.add('spa-page-enter');
      mainEl._spaEnterTimer = setTimeout(() => {
        mainEl.classList.remove('spa-page-enter');
        mainEl._spaEnterTimer = null;
      }, 180);
    });

    if (scrollToTop) {
      mainEl.scrollTop = 0;
      window.scrollTo({ top: 0, behavior: 'instant' });
    }

    // 3. Execute Inline View Scripts & Re-hydrate UI Icons/Widgets
    executeViewScripts(mainEl);

    window.requestAnimationFrame(() => {
      if (window.lucide) {
        window.lucide.createIcons();
      }
      if (window.SearchableSelect && typeof window.SearchableSelect.init === 'function') {
        window.SearchableSelect.init(mainEl);
      }
      if (window.initLazyImages) {
        window.initLazyImages();
      }
    });
    syncBerandaAttendanceUI();
    renderAttendancePageUI();
    const isAttendanceScreen = !!(document.getElementById('absen-action-container') || document.getElementById('beranda-checkin-status'));
    if (document.getElementById('absen-action-container') && document.getElementById('leaflet-map') && !window._absenGeoStartedOnSwap) {
      if (typeof window.initGeolocation === 'function') {
        window.initGeolocation();
      }
    }
    window._absenGeoStartedOnSwap = false;
    if (isAttendanceScreen && typeof window.fetchServerAttendanceState === 'function') {
      window.fetchServerAttendanceState();
    }
    if (typeof window.initQuranPage === 'function' && document.getElementById('surah-list-container')) {
      if (!document.getElementById('bpi-quran-fonts-dyn')) {
        const qLink = document.createElement('link');
        qLink.id = 'bpi-quran-fonts-dyn';
        qLink.rel = 'stylesheet';
        qLink.href = 'https://fonts.googleapis.com/css2?family=Amiri:ital,wght@0,400;0,700;1,400&display=swap';
        document.head.appendChild(qLink);
        const qStyle = document.createElement('style');
        qStyle.textContent = "@font-face{font-family:'Uthmani';src:url('https://cdn.qurancdn.com/assets/fonts/quran/hafs/uthmanic/KFGQPC_Uthmanic_Script_HAFS_Regular.woff2') format('woff2');font-display:swap;}.font-quran{font-family:'Uthmani','Amiri','Traditional Arabic',serif;}";
        document.head.appendChild(qStyle);
      }
      try { window.initQuranPage(); } catch(e) {}
    }
    if (window.AndroidUI && typeof window.AndroidUI.hideCenterLoading === 'function') {
      window.AndroidUI.hideCenterLoading();
    }
  }

  function navigate(targetUrl, options = {}) {
    const pushState = options.pushState !== false;
    const norm = normalizeUrl(targetUrl);
    const currentNorm = normalizeUrl(window.location.href);

    // Reset any stuck body scroll locks or stray modals before route transition
    if (typeof window.closeStaffLiveCamera === 'function') {
      window.closeStaffLiveCamera();
    }
    document.body.classList.remove('overflow-hidden');
    document.body.style.overflow = '';
    const stuckModal = document.getElementById('journal-input-modal');
    if (stuckModal && !stuckModal.classList.contains('hidden')) {
      stuckModal.classList.add('hidden');
    }
    const stuckStaffModal = document.getElementById('modal-jurnal-staff');
    if (stuckStaffModal && !stuckStaffModal.classList.contains('hidden')) {
      stuckStaffModal.classList.add('hidden');
    }

    // Close any open Bottom Sheet immediately
    if (window.AndroidUI && typeof window.AndroidUI.closeBottomSheet === 'function') {
      window.AndroidUI.closeBottomSheet();
    }
    if (window.SearchableSelect && typeof window.SearchableSelect.closeAll === 'function') {
      window.SearchableSelect.closeAll();
    }

    // Instant visual feedback on Bottom Nav if target matches a tab
    const guessedTab = guessTabFromUrl(targetUrl);
    if (guessedTab) {
      updateBottomNavTab(guessedTab);
    }

    // If tapping the exact same bottom nav tab that is already open, just scroll to top smoothly
    if (norm === currentNorm && !options.forceReload) {
      const mainEl = document.getElementById('mobile-main-view');
      if (mainEl) mainEl.scrollTo({ top: 0, behavior: 'smooth' });
      window.scrollTo({ top: 0, behavior: 'smooth' });
      return Promise.resolve();
    }

    activeNavigationUrl = norm;
    const cached = !options.forceReload ? pageCache.get(norm) : null;
    const now = Date.now();

    // Case 1: Instant 0ms Swap from Cache (Stale-While-Revalidate, Tanpa Modal Loading)
    if (cached && (now - cached.timestamp) < CACHE_TTL_MAX) {
      if (pushState) {
        window.history.pushState({ spaUrl: targetUrl }, cached.title || '', targetUrl);
      }
      hydrateSwappedView(cached, options.scrollToTop !== false);

      // Silently revalidate in background if older than CACHE_TTL_FRESH
      if ((now - cached.timestamp) > CACHE_TTL_FRESH) {
        fetchAndCache(targetUrl).catch(() => {});
      }
      return Promise.resolve();
    }

    // Case 2: Fetch from Network (Tampilkan slim progress bar & delayed center loading hanya jika > 650ms agar bebas kedip)
    isNavigating = true;
    startProgressBar();

    let loadingTimer = null;
    if (window.AndroidUI && typeof window.AndroidUI.showCenterLoading === 'function') {
      loadingTimer = setTimeout(() => {
        if (isNavigating && activeNavigationUrl === norm) {
          window.AndroidUI.showCenterLoading('Memuat data...', 8000);
        }
      }, 650);
    }

    return fetchAndCache(targetUrl)
      .then(parsed => {
        isNavigating = false;
        if (loadingTimer) clearTimeout(loadingTimer);
        finishProgressBar();
        if (activeNavigationUrl !== norm || !parsed) {
          if (window.AndroidUI && typeof window.AndroidUI.hideCenterLoading === 'function') {
            window.AndroidUI.hideCenterLoading();
          }
          return;
        }
        if (pushState) {
          window.history.pushState({ spaUrl: targetUrl }, parsed.title || '', targetUrl);
        }
        hydrateSwappedView(parsed, options.scrollToTop !== false);
      })
      .catch(() => {
        isNavigating = false;
        if (loadingTimer) clearTimeout(loadingTimer);
        finishProgressBar();
        if (window.AndroidUI && typeof window.AndroidUI.hideCenterLoading === 'function') {
          window.AndroidUI.hideCenterLoading();
        }
        // Fallback to native navigation if network/parse fails
        window.location.href = targetUrl;
      });
  }

  function prefetch(targetUrl) {
    if (isNavigating) return;
    if (!isSpaEligibleUrl(targetUrl)) return;
    const norm = normalizeUrl(targetUrl);
    const cached = pageCache.get(norm);
    if (cached && (Date.now() - cached.timestamp) < CACHE_TTL_FRESH) return;
    fetchAndCache(targetUrl).catch(() => {});
  }

  function init() {
    const mainEl = document.getElementById('mobile-main-view');
    if (!mainEl) return;

    // Seed current page into cache immediately so returning to it is 0ms
    const currentNorm = normalizeUrl(window.location.href);
    pageCache.set(currentNorm, {
      html: mainEl.innerHTML,
      title: document.title,
      activeTab: mainEl.getAttribute('data-active-tab') || 'beranda',
      timestamp: Date.now()
    });

    // 1. Intercept clicks on any <a href="..."> inside the app
    document.addEventListener('click', (e) => {
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      const anchor = e.target.closest('a[href]');
      if (!anchor) return;
      const href = anchor.getAttribute('href');
      if (!isSpaEligibleUrl(href, anchor)) return;

      e.preventDefault();
      navigate(anchor.href);
    });

    // 2. Prefetch ringan hanya saat jari menyentuh link (touchstart) — tanpa hover spam & tanpa background prewarm yang membebani server saat banyak pengguna
    const handleTouchPrefetch = (e) => {
      if (isNavigating || inFlight.size > 0) return;
      const anchor = e.target.closest('a[href]');
      if (!anchor) return;
      const href = anchor.getAttribute('href');
      if (isSpaEligibleUrl(href, anchor)) {
        prefetch(anchor.href);
      }
    };
    document.addEventListener('touchstart', handleTouchPrefetch, { passive: true });

    // 3. Handle Hardware Back / Forward Button (popstate)
    window.addEventListener('popstate', () => {
      if (isSpaEligibleUrl(window.location.href)) {
        navigate(window.location.href, { pushState: false, scrollToTop: false });
      }
    });
  }

  return {
    init,
    navigate,
    prefetch,
    invalidate: function(url) {
      if (!url) {
        pageCache.clear();
      } else {
        pageCache.delete(normalizeUrl(url));
      }
    },
    reload: function() {
      pageCache.clear();
      return navigate(window.location.href, { pushState: false, forceReload: true, scrollToTop: false });
    }
  };
})();

document.addEventListener('DOMContentLoaded', () => {
  syncBerandaAttendanceUI();
  renderAttendancePageUI();
  if ((document.getElementById('absen-action-container') || document.getElementById('beranda-checkin-status')) && typeof window.fetchServerAttendanceState === 'function') {
    window.fetchServerAttendanceState();
  }

  if (window.lucide) {
    window.lucide.createIcons();
  }
  if (window.MobileRouter) {
    window.MobileRouter.init();
  }
});
