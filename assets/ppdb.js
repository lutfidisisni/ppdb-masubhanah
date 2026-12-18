/* PPDB MA Subhanah Subah — logika formulir multi-step.
   - Navigasi langkah + validasi per langkah (server tetap otoritatif)
   - Field kondisional: prestasi (jalur Prestasi), wali (tinggal bersama wali/lainnya)
   - Field otomatis: Tempat, Tanggal Lahir; Alamat Lengkap; alamat ortu/wali
   - Wilayah Indonesia via API publik emsifa, fallback ke input teks bila API gagal
   - Cek NIK via AJAX (cek-nik.php)
   - Ringkasan konfirmasi di langkah 7
   Kompatibel browser modern; tanpa library eksternal. */
(function () {
  'use strict';

  var form = document.getElementById('form-ppdb');
  if (!form) { return; }

  var steps = Array.prototype.slice.call(document.querySelectorAll('.form-step'));
  var indicators = Array.prototype.slice.call(document.querySelectorAll('#step-indicator li'));
  var btnPrev = document.getElementById('btn-prev');
  var btnNext = document.getElementById('btn-next');
  var btnSubmit = document.getElementById('btn-submit');
  var current = 0;

  function $(id) { return document.getElementById(id); }

  /* ---------- helpers ---------- */
  function val(id) {
    var el = $(id);
    return el ? el.value.trim() : '';
  }
  function hpValid(v) {
    var d = v.replace(/[^0-9]/g, '');
    if (d.indexOf('62') === 0 && d.length > 10) { d = '0' + d.slice(2); }
    return /^[0-9]{10,15}$/.test(d);
  }
  function tglValid(v) {
    var m = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(v);
    if (!m) { return false; }
    var d = parseInt(m[1], 10), mo = parseInt(m[2], 10), y = parseInt(m[3], 10);
    if (y < 1995 || y > new Date().getFullYear()) { return false; }
    var dt = new Date(y, mo - 1, d);
    return dt.getFullYear() === y && dt.getMonth() === mo - 1 && dt.getDate() === d;
  }
  /* Ketik angka saja — garis miring terisi otomatis (11102011 -> 11/10/2011). */
  function formatTgl(v) {
    var d = v.replace(/[^0-9]/g, '').slice(0, 8);
    var out = d.slice(0, 2);
    if (d.length > 2) { out += '/' + d.slice(2, 4); }
    if (d.length > 4) { out += '/' + d.slice(4, 8); }
    return out;
  }
  function initTanggalLahir() {
    var tgl = $('tanggal_lahir');
    if (!tgl) { return; }
    tgl.addEventListener('input', function () {
      var start = tgl.selectionStart || 0;
      var digitsBefore = tgl.value.slice(0, start).replace(/[^0-9]/g, '').length;
      var formatted = formatTgl(tgl.value);
      if (formatted === tgl.value) { return; }
      tgl.value = formatted;
      var pos = 0, seen = 0;
      while (pos < formatted.length && seen < digitsBefore) {
        if (/[0-9]/.test(formatted.charAt(pos))) { seen++; }
        pos++;
      }
      try { tgl.setSelectionRange(pos, pos); } catch (e) { /* abaikan */ }
    });
    tgl.addEventListener('blur', function () {
      var f = formatTgl(tgl.value);
      if (f !== tgl.value) {
        tgl.value = f;
        tgl.dispatchEvent(new Event('input', { bubbles: true }));
      }
    });
  }
  function markInvalid(el, msg) {
    var field = el.closest('.field');
    if (field) { field.classList.add('invalid'); }
    var old = el.parentNode.querySelector('.err.js-err');
    if (old) { old.parentNode.removeChild(old); }
    if (msg) {
      var div = document.createElement('div');
      div.className = 'err js-err';
      div.textContent = msg;
      el.parentNode.appendChild(div);
    }
    return false;
  }
  function clearInvalid(el) {
    var field = el.closest('.field');
    if (field) { field.classList.remove('invalid'); }
    var old = el.parentNode.querySelector('.err.js-err');
    if (old) { old.parentNode.removeChild(old); }
  }

  /* ---------- langkah kondisional ---------- */
  function pakaiWali() {
    var t = val('tinggal_bersama');
    return t === 'Bersama Wali' || t === 'Lainnya';
  }
  function updateConditional() {
    var prestasi = val('jalur') === 'Prestasi';
    var wrap = $('wrap-prestasi');
    if (wrap) { wrap.style.display = prestasi ? 'block' : 'none'; }
    if (!prestasi) {
      var jp = $('jenis_prestasi');
      if (jp) { jp.value = ''; jp.dispatchEvent(new Event('change', { bubbles: true })); }
      var nl = $('nama_lomba'); if (nl) { nl.value = ''; }
    }
    var indWali = $('ind-wali');
    if (indWali) { indWali.style.display = pakaiWali() ? '' : 'none'; }
  }
  function visibleSteps() {
    return steps.filter(function (s) {
      return s.id !== 'step-wali' || pakaiWali();
    });
  }

  /* ---------- field otomatis ---------- */
  function syncTTL() {
    var out = $('ttl_otomatis');
    if (!out) { return; }
    var tempat = val('tempat_lahir');
    var tgl = val('tanggal_lahir');
    out.value = (tempat && tgl) ? tempat + ', ' + tgl : (tempat || tgl);
  }
  function alamatLengkap() {
    var parts = [];
    if (val('dukuh_jalan')) { parts.push(val('dukuh_jalan')); }
    if (val('rt') || val('rw')) { parts.push('RT ' + val('rt') + '/RW ' + val('rw')); }
    if (val('desa')) { parts.push(val('desa')); }
    if (val('kecamatan')) { parts.push('Kec. ' + val('kecamatan')); }
    if (val('kabupaten')) { parts.push(val('kabupaten')); }
    if (val('provinsi')) { parts.push(val('provinsi')); }
    return parts.join(', ');
  }
  function syncAlamat() {
    var out = $('alamat_lengkap_otomatis');
    if (out) { out.value = alamatLengkap(); }
    var ortuSama = $('alamat_ortu_sama');
    var ortu = $('alamat_ortu');
    if (ortuSama && ortuSama.checked && ortu) {
      ortu.value = alamatLengkap();
      ortu.readOnly = true;
    }
    var waliSama = $('alamat_wali_sama');
    var wali = $('alamat_wali');
    if (waliSama && waliSama.checked && wali) {
      wali.value = alamatLengkap();
      wali.readOnly = true;
    }
  }
  function bindSync() {
    ['tempat_lahir', 'tanggal_lahir'].forEach(function (id) {
      var el = $(id);
      if (el) { el.addEventListener('input', syncTTL); }
    });
    ['dukuh_jalan', 'rt', 'rw', 'desa', 'kecamatan', 'kabupaten', 'provinsi'].forEach(function (id) {
      var el = $(id);
      if (el) { el.addEventListener('input', syncAlamat); }
    });
    var ortuSama = $('alamat_ortu_sama');
    if (ortuSama) {
      ortuSama.addEventListener('change', function () {
        var ortu = $('alamat_ortu');
        if (!ortu) { return; }
        if (ortuSama.checked) { ortu.value = alamatLengkap(); ortu.readOnly = true; }
        else { ortu.readOnly = false; }
      });
    }
    var waliSama = $('alamat_wali_sama');
    if (waliSama) {
      waliSama.addEventListener('change', function () {
        var wali = $('alamat_wali');
        if (!wali) { return; }
        if (waliSama.checked) { wali.value = alamatLengkap(); wali.readOnly = true; }
        else { wali.readOnly = false; }
      });
    }
    var jalur = $('jalur');
    if (jalur) { jalur.addEventListener('change', updateConditional); }
    var tinggal = $('tinggal_bersama');
    if (tinggal) { tinggal.addEventListener('change', updateConditional); }
  }

  /* ---------- wilayah Indonesia (API emsifa, fallback input teks) ----------
     Dropdown custom (bukan <datalist>): panel saran menempel di bawah input,
     tinggi dibatasi + bisa di-scroll — di HP tidak menutupi form. */
  // API wilayah emsifa v2 (Kepmendagri 2025: 38 provinsi, 83.762 desa/kelurahan, update mingguan).
  // v1 sudah tidak dipakai — datanya lama (34 provinsi, ada desa yang belum masuk).
  var API = 'https://www.emsifa.com/api-wilayah-indonesia/v2/';
  var maps = { provinsi: {}, kabupaten: {}, kecamatan: {}, desa: {} };
  var items = { provinsi: [], kabupaten: [], kecamatan: [], desa: [] };
  var activeCombo = null; // { input, panel, names, hi }

  function closeCombo() {
    if (!activeCombo) { return; }
    activeCombo.panel.hidden = true;
    activeCombo.input.setAttribute('aria-expanded', 'false');
    activeCombo = null;
  }
  function highlightCombo(opts) {
    if (!activeCombo) { return; }
    for (var i = 0; i < opts.length; i++) {
      opts[i].classList.toggle('active', i === activeCombo.hi);
    }
    if (activeCombo.hi >= 0 && opts[activeCombo.hi]) {
      opts[activeCombo.hi].scrollIntoView({ block: 'nearest' });
    }
  }
  function renderCombo(input, panel, names, q) {
    var query = (q || '').trim().toLowerCase();
    var shown = names.filter(function (n) {
      return query === '' || n.toLowerCase().indexOf(query) !== -1;
    }).slice(0, 50);
    panel.innerHTML = '';
    if (shown.length === 0) {
      var em = document.createElement('div');
      em.className = 'combo-item empty';
      em.textContent = query === '' ? 'Belum ada data — ketik nama wilayah.' : 'Tidak ada yang cocok — boleh ketik nama baru.';
      panel.appendChild(em);
    } else {
      shown.forEach(function (n) {
        var d = document.createElement('div');
        d.className = 'combo-item';
        d.setAttribute('role', 'option');
        d.textContent = n;
        d.addEventListener('mousedown', function (ev) {
          ev.preventDefault(); // cegah blur sebelum nilai terpilih
          pickCombo(input, panel, n);
        });
        panel.appendChild(d);
      });
    }
    var wasHidden = panel.hidden;
    panel.hidden = false;
    input.setAttribute('aria-expanded', 'true');
    // Panel bisa membuka di bawah lipatan layar (mis. Peminatan = field terakhir
    // langkah 1): gulirkan halaman secukupnya agar seluruh panel terlihat.
    // block:'nearest' = tidak bergerak bila panel sudah terlihat penuh.
    if (wasHidden && panel.scrollIntoView) { panel.scrollIntoView({ block: 'nearest' }); }
    activeCombo = { input: input, panel: panel, names: names, hi: -1 };
  }
  function pickCombo(input, panel, name) {
    input.value = name;
    closeCombo();
    input.dispatchEvent(new Event('input', { bubbles: true }));
    input.focus();
  }
  function fillList(listId, newItems, mapKey) {
    maps[mapKey] = {};
    items[mapKey] = [];
    newItems.forEach(function (it) {
      maps[mapKey][it.name] = it.id;
      items[mapKey].push(it.name);
    });
    // Bila panel level ini sedang terbuka, gambar ulang saringannya.
    if (activeCombo && activeCombo.panel.id === listId) {
      renderCombo(activeCombo.input, activeCombo.panel, items[mapKey], activeCombo.input.value);
    }
  }
  function setupCombo(inputId, listId, mapKey) {
    var input = $(inputId), panel = $(listId);
    if (!input || !panel) { return; }
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-expanded', 'false');
    input.setAttribute('aria-controls', listId);
    // Bungkus input + ikon chevron FontAwesome (panel tetap anak .field).
    var wrap = document.createElement('div');
    wrap.className = 'combo-wrap';
    var chev = document.createElement('i');
    chev.className = 'fa-solid fa-chevron-down combo-chevron';
    chev.setAttribute('aria-hidden', 'true');
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);
    wrap.appendChild(chev);
    input.classList.add('combo-input');
    // Nilai dari daftar API atau ketikan bebas? Aturan ini dipakai ketiga handler
    // di bawah: hanya nilai daftar yang diperlakukan seperti dropdown (pilih /
    // kosongkan); ketikan bebas diperlakukan seperti teks biasa (v4.1).
    function isListValue(v) {
      return v !== '' && items[mapKey] && items[mapKey].indexOf(v) !== -1;
    }
    input.addEventListener('focus', function () {
      if (input.disabled) { return; }
      // Pilih semua teks HANYA bila isinya nilai dari daftar — ketikan bebas
      // dibiarkan agar bisa diedit seperti teks biasa (v4.1: perbaikan live
      // 6 Des — select() tanpa syarat membuat ketikan bebas ikut terganti).
      if (isListValue(input.value)) { input.select(); }
      renderCombo(input, panel, items[mapKey], '');
    });
    input.addEventListener('mousedown', function (ev) {
      // Klik ulang saat field SUDAH fokus tidak memicu 'focus' sama sekali.
      // Hanya untuk nilai daftar; ketikan bebas dibiarkan (penempatan kursor
      // normal agar bisa diedit).
      if (document.activeElement === input && isListValue(input.value)) { ev.preventDefault(); input.select(); }
    });
    input.addEventListener('click', function () {
      // v4: TIGA versi mengandalkan input.select() semuanya kalah oleh mouse
      // (terbukti live 6 Des: klik ke field yang sudah fokus tetap menempel
      // "SempuKEPUH" / "LimpungBANYUPUTIH" — Chrome menaruh kursor lagi
      // setelah 'click', entah lewat apa). Berhenti melawan seleksi:
      // bila isi sekarang adalah nilai dari daftar, KOSONGKAN field dan
      // buka daftar penuh — mengetik mulai dari kosong sehingga tidak
      // mungkin ada dua nama yang menempel. Nilai ketikan bebas (bukan
      // dari daftar) dibiarkan agar tetap bisa diedit seperti teks biasa.
      var cur = input.value;
      if (isListValue(cur)) {
        input.value = '';
        // Turunan ikut tidak berlaku: kosongkan + nonaktifkan (aktif lagi
        // begitu induk dipilih ulang).
        var kids = { provinsi: ['kabupaten', 'kecamatan', 'desa'], kabupaten: ['kecamatan', 'desa'], kecamatan: ['desa'], desa: [] }[mapKey] || [];
        kids.forEach(function (cid) {
          var c = $(cid);
          if (c) { c.value = ''; c.disabled = true; }
          maps[cid] = {}; items[cid] = [];
          var cl = $('list-' + cid);
          if (cl) { cl.innerHTML = ''; }
        });
        // Segarkan pratinjau "Alamat Lengkap" (dan alamat ortu/wali bila sama)
        // — nilai yang dikosongkan tidak memicu event 'input' sendiri.
        if (typeof syncAlamat === 'function') { syncAlamat(); }
        renderCombo(input, panel, items[mapKey], '');
      }
      // Nilai ketikan bebas: biarkan apa adanya (edit teks normal).
    });
    input.addEventListener('input', function (ev) {
      if (input.disabled || !ev.isTrusted) { return; } // event sintetis: jangan buka panel
      renderCombo(input, panel, items[mapKey], input.value);
    });
    input.addEventListener('keydown', function (ev) {
      if (!activeCombo || activeCombo.panel !== panel) { return; }
      var opts = panel.querySelectorAll('.combo-item:not(.empty)');
      if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') {
        ev.preventDefault();
        if (opts.length === 0) { return; }
        activeCombo.hi = ev.key === 'ArrowDown'
          ? (activeCombo.hi + 1) % opts.length
          : (activeCombo.hi - 1 + opts.length) % opts.length;
        highlightCombo(opts);
      } else if (ev.key === 'Enter' && activeCombo.hi >= 0 && opts[activeCombo.hi]) {
        ev.preventDefault();
        pickCombo(input, panel, opts[activeCombo.hi].textContent);
      } else if (ev.key === 'Escape') {
        closeCombo();
      }
    });
    input.addEventListener('blur', function () {
      // Beri waktu klik (mousedown) pada item sebelum panel ditutup.
      setTimeout(function () { if (activeCombo && activeCombo.panel === panel) { closeCombo(); } }, 150);
    });
  }
  function fetchJSON(url) {
    return fetch(url).then(function (r) {
      if (!r.ok) { throw new Error('HTTP ' + r.status); }
      return r.json();
    }).then(function (j) {
      // API v2 membungkus hasil di { data: [...], meta: {...} }; v1 mengembalikan array langsung.
      return (j && j.data) ? j.data : j;
    });
  }
  function cascade(inputId, listId, mapKey, childInputId, childListId, childMapKey, endpoint) {
    var input = $(inputId);
    if (!input) { return; }
    input.addEventListener('input', function () {
      var name = input.value.trim();
      var id = maps[mapKey][name];
      var child = $(childInputId);
      if (child) { child.disabled = false; }
      if (!id) {
        // Nama tidak ada di API (atau API mati): biarkan anak jadi input bebas.
        maps[childMapKey] = {};
        items[childMapKey] = [];
        var cl = $(childListId);
        if (cl) { cl.innerHTML = ''; }
        return;
      }
      fetchJSON(API + endpoint + id + '.json')
        .then(function (res) { fillList(childListId, res, childMapKey); })
        .catch(function () { /* API gagal: input anak tetap bisa diketik manual */ });
    });
  }
  function initWilayah() {
    var prov = $('provinsi');
    if (!prov) { return; }
    var kab = $('kabupaten'), kec = $('kecamatan'), desa = $('desa');
    if (kab) { kab.disabled = true; }
    if (kec) { kec.disabled = true; }
    if (desa) { desa.disabled = true; }
    setupCombo('provinsi', 'list-provinsi', 'provinsi');
    setupCombo('kabupaten', 'list-kabupaten', 'kabupaten');
    setupCombo('kecamatan', 'list-kecamatan', 'kecamatan');
    setupCombo('desa', 'list-desa', 'desa');
    document.addEventListener('click', function (ev) {
      if (activeCombo && !activeCombo.panel.contains(ev.target) && ev.target !== activeCombo.input) {
        closeCombo();
      }
    });
    fetchJSON(API + 'provinces.json')
      .then(function (res) { fillList('list-provinsi', res, 'provinsi'); })
      .catch(function () { /* API gagal: semua input wilayah jadi teks biasa */ });
    cascade('provinsi', 'list-provinsi', 'provinsi', 'kabupaten', 'list-kabupaten', 'kabupaten', 'regencies/');
    cascade('kabupaten', 'list-kabupaten', 'kabupaten', 'kecamatan', 'list-kecamatan', 'kecamatan', 'districts/');
    cascade('kecamatan', 'list-kecamatan', 'kecamatan', 'desa', 'list-desa', 'desa', 'villages/');
    // Bila halaman dimuat ulang setelah error server (sticky values), aktifkan anak yang sudah terisi.
    ['provinsi', 'kabupaten', 'kecamatan'].forEach(function (id) {
      var el = $(id);
      if (el && el.value.trim() !== '') {
        el.dispatchEvent(new Event('input'));
      }
    });
    if (prov.value.trim() !== '' || kab.value.trim() !== '' || kec.value.trim() !== '') {
      if (kab) { kab.disabled = false; }
      if (kec) { kec.disabled = false; }
      if (desa) { desa.disabled = false; }
    }
  }

  /* ---------- dropdown custom untuk semua <select> ----------
     Popup native <select> di HP/emulasi bisa muncul terlepas dari field
     (di luar form). Dropdown custom memakai panel .combo-list yang sama
     seperti wilayah: menempel di bawah field, selalu di dalam form.
     <select> asli tetap ada (tersembunyi) dan nilainya yang dikirim —
     validasi & logika lama (termasuk 'change' untuk updateConditional)
     tidak berubah. Tanpa JS, <select> native tetap berfungsi. */
  function selectOptions(sel) {
    var opts = [];
    for (var i = 0; i < sel.options.length; i++) {
      var o = sel.options[i];
      if (o.value === '') { continue; } // placeholder "-- Pilih --"
      opts.push({ value: o.value, label: o.textContent });
    }
    return opts;
  }
  function syncSelectLabel(sel) {
    var input = sel._comboInput;
    if (!input) { return; }
    var v = sel.value;
    input.value = '';
    for (var i = 0; i < sel.options.length; i++) {
      if (sel.options[i].value === v) { input.value = sel.options[i].textContent; break; }
    }
  }
  function pickSelect(sel, input, panel, value) {
    sel.value = value;
    syncSelectLabel(sel);
    closeCombo();
    sel.dispatchEvent(new Event('change', { bubbles: true }));
    input.focus();
  }
  function renderSelectCombo(sel, input, panel, opts) {
    panel.innerHTML = '';
    opts.forEach(function (o) {
      var d = document.createElement('div');
      d.className = 'combo-item';
      d.setAttribute('role', 'option');
      d.textContent = o.label;
      if (o.value === sel.value) { d.classList.add('active'); }
      d.addEventListener('mousedown', function (ev) {
        ev.preventDefault(); // cegah blur sebelum nilai terpilih
        pickSelect(sel, input, panel, o.value);
      });
      panel.appendChild(d);
    });
    var wasHidden = panel.hidden;
    panel.hidden = false;
    input.setAttribute('aria-expanded', 'true');
    // Lihat catatan di renderCombo: panel yang membuka di bawah lipatan layar
    // (mis. Peminatan) harus digulirkan ke tampilan, kalau tidak hanya satu
    // item yang terlihat padahal isinya lengkap.
    if (wasHidden && panel.scrollIntoView) { panel.scrollIntoView({ block: 'nearest' }); }
    activeCombo = { input: input, panel: panel, names: [], hi: -1 };
  }
  function setupSelectCombo(sel) {
    var opts = selectOptions(sel);
    if (opts.length === 0) { return; }
    var wrap = document.createElement('div');
    wrap.className = 'combo-wrap';
    var input = document.createElement('input');
    input.type = 'text';
    input.className = 'input combo-input';
    input.readOnly = true;
    input.placeholder = '-- Pilih --';
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-expanded', 'false');
    var chev = document.createElement('i');
    chev.className = 'fa-solid fa-chevron-down combo-chevron';
    chev.setAttribute('aria-hidden', 'true');
    var panel = document.createElement('div');
    panel.className = 'combo-list';
    panel.setAttribute('role', 'listbox');
    panel.hidden = true;
    wrap.appendChild(input);
    wrap.appendChild(chev);
    sel.parentNode.insertBefore(wrap, sel.nextSibling);
    sel.parentNode.insertBefore(panel, wrap.nextSibling);
    sel.style.display = 'none';
    sel._comboInput = input;
    syncSelectLabel(sel);
    sel.addEventListener('change', function () { syncSelectLabel(sel); });
    function open() {
      renderSelectCombo(sel, input, panel, opts);
    }
    input.addEventListener('click', function () {
      if (activeCombo && activeCombo.panel === panel) { closeCombo(); return; }
      open();
    });
    input.addEventListener('keydown', function (ev) {
      if (!activeCombo || activeCombo.panel !== panel) {
        // Panel tertutup: panah/Enter/spasi membukanya.
        if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp' || ev.key === 'Enter' || ev.key === ' ') {
          ev.preventDefault();
          open();
        }
        return;
      }
      var items = panel.querySelectorAll('.combo-item');
      if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') {
        ev.preventDefault();
        if (items.length === 0) { return; }
        activeCombo.hi = ev.key === 'ArrowDown'
          ? (activeCombo.hi + 1) % items.length
          : (activeCombo.hi - 1 + items.length) % items.length;
        highlightCombo(items);
      } else if (ev.key === 'Enter' && activeCombo.hi >= 0 && items[activeCombo.hi]) {
        ev.preventDefault();
        pickSelect(sel, input, panel, opts[activeCombo.hi].value);
      } else if (ev.key === 'Escape') {
        closeCombo();
      }
    });
    input.addEventListener('blur', function () {
      // Beri waktu klik (mousedown) pada item sebelum panel ditutup.
      setTimeout(function () { if (activeCombo && activeCombo.panel === panel) { closeCombo(); } }, 150);
    });
  }
  function initSelectCombos() {
    var sels = document.querySelectorAll('#form-ppdb select');
    for (var i = 0; i < sels.length; i++) { setupSelectCombo(sels[i]); }
  }

  /* ---------- cek NIK via AJAX ---------- */
  var nikTimer = null;
  function initNikCheck() {
    var nik = $('nik');
    var hint = $('nik-hint');
    if (!nik || !hint) { return; }
    // Edit mode (admin/edit.php): URL cek + id yang dikecualikan diambil dari
    // atribut form; form publik tidak punya atribut itu -> perilaku lama.
    var cekUrl = form.getAttribute('data-cek-nik-url') || 'cek-nik.php';
    var kecuali = form.getAttribute('data-nik-kecuali') || '';
    nik.addEventListener('input', function () {
      clearTimeout(nikTimer);
      var v = nik.value.trim();
      if (!/^[0-9]{16}$/.test(v)) {
        hint.textContent = 'NIK harus tepat 16 digit angka dan belum pernah terdaftar.';
        hint.style.color = '';
        return;
      }
      nikTimer = setTimeout(function () {
        // POST agar NIK tidak tercatat di log akses server.
        var body = new URLSearchParams();
        body.set('nik', v);
        if (kecuali !== '') { body.set('kecuali', kecuali); }
        fetch(cekUrl, { method: 'POST', body: body })
          .then(function (r) { return r.json(); })
          .then(function (data) {
            if (data.error) {
              // Mis. kena batas permintaan: jangan simpulkan apa-apa.
              hint.textContent = 'NIK harus tepat 16 digit angka dan belum pernah terdaftar.';
              hint.style.color = '';
            } else if (data.exists) {
              hint.textContent = 'NIK ini sudah terdaftar. Bila Anda sudah mendaftar sebelumnya, hubungi panitia PPDB.';
              hint.style.color = '#b91c1c';
            } else {
              hint.textContent = 'NIK tersedia, belum terdaftar.';
              hint.style.color = '#0b6e4f';
            }
          })
          .catch(function () { /* abaikan: server akan cek ulang saat submit */ });
      }, 400);
    });
  }

  /* ---------- validasi per langkah (klien; server tetap otoritatif) ---------- */
  function req(step, id, msg) {
    var el = $(id);
    if (!el) { return true; }
    if (el.value.trim() === '') { return markInvalid(el, msg); }
    clearInvalid(el);
    return true;
  }
  function validateStep(idx) {
    var step = visibleSteps()[idx];
    if (!step) { return true; }
    var n = parseInt(step.getAttribute('data-step'), 10);
    var ok = true;
    if (n === 1) {
      ok = req(1, 'jalur', 'Jalur pendaftaran wajib dipilih.') && ok;
      if (val('jalur') === 'Prestasi') {
        ok = req(1, 'jenis_prestasi', 'Jenis prestasi wajib dipilih.') && ok;
        ok = req(1, 'nama_lomba', 'Nama lomba/event & tingkat wajib diisi.') && ok;
      }
      ok = req(1, 'peminatan', 'Program peminatan wajib dipilih.') && ok;
    } else if (n === 2) {
      ok = req(2, 'nama_lengkap', 'Nama lengkap wajib diisi.') && ok;
      var nik = $('nik');
      if (nik) {
        if (nik.value.trim() === '') { ok = markInvalid(nik, 'NIK wajib diisi.') && ok; }
        else if (!/^[0-9]{16}$/.test(nik.value.trim())) { ok = markInvalid(nik, 'NIK harus tepat 16 digit angka.') && ok; }
        else { clearInvalid(nik); }
      }
      ok = req(2, 'tempat_lahir', 'Tempat lahir wajib diisi.') && ok;
      var tgl = $('tanggal_lahir');
      if (tgl) {
        if (tgl.value.trim() === '') { ok = markInvalid(tgl, 'Tanggal lahir wajib diisi.') && ok; }
        else if (!tglValid(tgl.value.trim())) { ok = markInvalid(tgl, 'Tanggal lahir tidak valid. Format HH/BB/TTTT, contoh: 01/01/2010.') && ok; }
        else { clearInvalid(tgl); }
      }
      var hp = $('no_hp_siswa');
      if (hp) {
        if (!hpValid(hp.value.trim())) { ok = markInvalid(hp, 'Nomor HP siswa harus 10–15 digit angka.') && ok; }
        else { clearInvalid(hp); }
      }
    } else if (n === 3) {
      ['dukuh_jalan', 'provinsi', 'kabupaten', 'kecamatan', 'desa'].forEach(function (id) {
        ok = req(3, id, 'Field ini wajib diisi.') && ok;
      });
      ['rt', 'rw'].forEach(function (id) {
        var el = $(id);
        if (el) {
          if (el.value.trim() === '' || !/^[0-9]+$/.test(el.value.trim())) { ok = markInvalid(el, 'Wajib diisi angka.') && ok; }
          else { clearInvalid(el); }
        }
      });
    } else if (n === 4) {
      ['nama_ayah', 'nama_ibu'].forEach(function (id) {
        ok = req(4, id, 'Field ini wajib diisi.') && ok;
      });
      ['pendidikan_ayah', 'pekerjaan_ayah', 'pendidikan_ibu', 'pekerjaan_ibu'].forEach(function (id) {
        ok = req(4, id, 'Field ini wajib dipilih.') && ok;
      });
      var ortuSama = $('alamat_ortu_sama');
      if (ortuSama && !ortuSama.checked) {
        ok = req(4, 'alamat_ortu', 'Alamat orang tua wajib diisi.') && ok;
      }
      var ha = val('no_hp_ayah'), hi = val('no_hp_ibu');
      var elHa = $('no_hp_ayah'), elHi = $('no_hp_ibu');
      if (ha === '' && hi === '') {
        if (elHa) { ok = markInvalid(elHa, 'Nomor HP ayah atau ibu wajib diisi salah satu.') && ok; }
      } else {
        if (ha !== '' && !hpValid(ha) && elHa) { ok = markInvalid(elHa, 'Nomor HP ayah harus 10–15 digit angka.') && ok; }
        else if (elHa) { clearInvalid(elHa); }
        if (hi !== '' && !hpValid(hi) && elHi) { ok = markInvalid(elHi, 'Nomor HP ibu harus 10–15 digit angka.') && ok; }
        else if (elHi) { clearInvalid(elHi); }
      }
    } else if (n === 5) {
      ok = req(5, 'nama_wali', 'Nama wali wajib diisi.') && ok;
      ok = req(5, 'pendidikan_wali', 'Pendidikan terakhir wali wajib dipilih.') && ok;
      var hw = $('no_hp_wali');
      if (hw && hw.value.trim() !== '' && !hpValid(hw.value.trim())) {
        ok = markInvalid(hw, 'Nomor HP wali harus 10–15 digit angka.') && ok;
      } else if (hw) { clearInvalid(hw); }
    } else if (n === 6) {
      ok = req(6, 'asal_sekolah', 'Nama SMP/MTs asal wajib diisi.') && ok;
      ok = req(6, 'alamat_sekolah', 'Alamat sekolah asal wajib diisi.') && ok;
      var nisn = $('nisn');
      if (nisn && nisn.value.trim() !== '' && !/^[0-9]{10}$/.test(nisn.value.trim())) {
        ok = markInvalid(nisn, 'NISN harus 10 digit angka.') && ok;
      } else if (nisn) { clearInvalid(nisn); }
      ok = req(6, 'motivasi', 'Motivasi mendaftar wajib diisi.') && ok;
    }
    return ok;
  }

  /* ---------- ringkasan konfirmasi ---------- */
  var LABELS = {
    jalur: 'Jalur Pendaftaran', jenis_prestasi: 'Jenis Prestasi', nama_lomba: 'Nama Lomba/Event & Tingkat',
    peminatan: 'Program Peminatan', nama_lengkap: 'Nama Lengkap', nik: 'NIK',
    jenis_kelamin: 'Jenis Kelamin', tempat_lahir: 'Tempat Lahir', tanggal_lahir: 'Tanggal Lahir',
    no_hp_siswa: 'Nomor HP Siswa', tinggal_bersama: 'Tinggal Bersama', dukuh_jalan: 'Dukuh/Jalan',
    provinsi: 'Provinsi', kabupaten: 'Kabupaten/Kota', kecamatan: 'Kecamatan', desa: 'Desa/Kelurahan',
    rt: 'RT', rw: 'RW', nama_ayah: 'Nama Ayah', pendidikan_ayah: 'Pendidikan Terakhir Ayah',
    pekerjaan_ayah: 'Pekerjaan Ayah', nama_ibu: 'Nama Ibu', pendidikan_ibu: 'Pendidikan Terakhir Ibu',
    pekerjaan_ibu: 'Pekerjaan Ibu', alamat_ortu: 'Alamat Orang Tua', no_hp_ayah: 'Nomor HP Ayah',
    no_hp_ibu: 'Nomor HP Ibu', saudara_kandung: 'Saudara Kandung di MA Subhanah Subah',
    nama_wali: 'Nama Wali', hubungan_wali: 'Hubungan dengan Wali', pendidikan_wali: 'Pendidikan Terakhir Wali',
    pekerjaan_wali: 'Pekerjaan Wali', alamat_wali: 'Alamat Wali', no_hp_wali: 'Nomor HP Wali',
    asal_sekolah: 'Nama SMP/MTs Asal', alamat_sekolah: 'Alamat Sekolah Asal', nisn: 'NISN',
    motivasi: 'Motivasi Mendaftar'
  };
  var GROUPS = [
    ['Informasi Pendaftaran', ['jalur', 'jenis_prestasi', 'nama_lomba', 'peminatan']],
    ['Data Diri Siswa', ['nama_lengkap', 'nik', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'no_hp_siswa']],
    ['Alamat Siswa', ['tinggal_bersama', 'dukuh_jalan', 'provinsi', 'kabupaten', 'kecamatan', 'desa', 'rt', 'rw']],
    ['Data Orang Tua', ['nama_ayah', 'pendidikan_ayah', 'pekerjaan_ayah', 'nama_ibu', 'pendidikan_ibu', 'pekerjaan_ibu', 'alamat_ortu', 'no_hp_ayah', 'no_hp_ibu', 'saudara_kandung']],
    ['Data Wali', ['nama_wali', 'hubungan_wali', 'pendidikan_wali', 'pekerjaan_wali', 'alamat_wali', 'no_hp_wali']],
    ['Data Sekolah Asal', ['asal_sekolah', 'alamat_sekolah', 'nisn', 'motivasi']]
  ];
  function esc(s) {
    return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }
  function buildSummary() {
    var box = $('ringkasan');
    if (!box) { return; }
    var html = '';
    GROUPS.forEach(function (g) {
      if (g[0] === 'Data Wali' && !pakaiWali()) { return; }
      var rows = '';
      g[1].forEach(function (id) {
        if (id === 'jenis_prestasi' || id === 'nama_lomba') {
          if (val('jalur') !== 'Prestasi') { return; }
        }
        var el = $(id);
        var v = el ? el.value.trim() : '';
        if (id === 'jenis_kelamin') { v = v === 'L' ? 'Laki-laki' : (v === 'P' ? 'Perempuan' : v); }
        if (v === '') { v = '-'; }
        rows += '<tr><th>' + esc(LABELS[id] || id) + '</th><td>' + esc(v) + '</td></tr>';
      });
      // Baris otomatis
      if (g[0] === 'Data Diri Siswa') {
        rows += '<tr><th>Tempat, Tanggal Lahir</th><td>' + esc(val('ttl_otomatis') || '-') + '</td></tr>';
      }
      if (g[0] === 'Alamat Siswa') {
        rows += '<tr><th>Alamat Lengkap</th><td>' + esc(val('alamat_lengkap_otomatis') || '-') + '</td></tr>';
      }
      html += '<h4>' + esc(g[0]) + '</h4><table class="summary-table">' + rows + '</table>';
    });
    box.innerHTML = html;
  }

  /* ---------- navigasi ---------- */
  function showStep(idx) {
    var vis = visibleSteps();
    if (idx < 0) { idx = 0; }
    if (idx >= vis.length) { idx = vis.length - 1; }
    current = idx;
    steps.forEach(function (s) { s.classList.remove('active'); });
    vis[idx].classList.add('active');
    indicators.forEach(function (li) {
      var n = parseInt(li.getAttribute('data-step'), 10);
      li.classList.remove('active', 'done');
      if (li.id === 'ind-wali' && !pakaiWali()) { return; }
      var pos = vis.indexOf(steps[n - 1]);
      if (pos === idx) { li.classList.add('active'); }
      else if (pos !== -1 && pos < idx) { li.classList.add('done'); }
    });
    btnPrev.style.display = idx === 0 ? 'none' : '';
    var last = idx === vis.length - 1;
    btnNext.style.display = last ? 'none' : '';
    btnSubmit.style.display = last ? '' : 'none';
    if (last) { buildSummary(); }
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  btnNext.addEventListener('click', function () {
    if (!validateStep(current)) {
      var firstInvalid = visibleSteps()[current].querySelector('.field.invalid input, .field.invalid select, .field.invalid textarea');
      if (firstInvalid) {
        // Select tersembunyi (diganti dropdown custom): fokus ke input tampilan.
        if (firstInvalid.tagName === 'SELECT' && firstInvalid._comboInput) { firstInvalid._comboInput.focus(); }
        else { firstInvalid.focus(); }
      }
      return;
    }
    showStep(current + 1);
  });
  btnPrev.addEventListener('click', function () { showStep(current - 1); });

  /* ---------- init ---------- */
  initTanggalLahir(); // dulu, supaya TTL otomatis membaca tanggal yang sudah berformat
  bindSync();
  updateConditional();
  syncTTL();
  syncAlamat();
  initWilayah();
  initSelectCombos();
  initNikCheck();
  // Bila server mengembalikan error validasi, buka langkah yang bermasalah.
  var firstInvalid = document.querySelector('.field.invalid');
  if (firstInvalid) {
    var fs = firstInvalid.closest('.form-step');
    var idx = fs ? visibleSteps().indexOf(fs) : -1;
    showStep(idx >= 0 ? idx : 0);
  } else {
    showStep(0);
  }
})();
