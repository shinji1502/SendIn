<?php
$pageTitle = 'Unggah Foto Bukti Terima — Portal Kurir SendIn';
$kurirNav = 'bukti';
$compactHeader = true;
// Tombol kembali membawa resi yang sedang dikerjakan
$ruteQuery = isset($_GET['resi']) ? '?resi=' . rawurlencode((string)$_GET['resi']) : '';
require_once __DIR__ . '/../includes/kurir-header.php';
?>

<header class="kurir-header" style="padding:18px 24px;">
  <div class="container" style="padding-inline:0;display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;">
    <div style="display:flex;align-items:center;gap:12px;">
      <a href="/kurir/rute.php<?= sendin_h($ruteQuery) ?>" aria-label="Kembali ke Peta Rute" style="display:inline-flex;color:#FFFFFF;">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      </a>
      <h1 class="h3" style="font-size:18px;">Unggah Foto Bukti Terima</h1>
      <span class="kpi-pill kpi-pill--lime">Foto Saja • Tanpa TTD</span>
    </div>

    <div style="display:inline-flex;align-items:center;gap:12px;padding:8px 14px;border-radius:12px;background:var(--color-bg-dark-elevated);border:1px solid var(--color-border-dark);font-size:13px;">
      <strong class="text-lime" data-pod-resi>SND-20261211-0042</strong>
      <span style="color:var(--color-text-muted);">•</span>
      <span>Penerima: <strong data-pod-buyer>Rina Wijaya</strong></span>
    </div>
  </div>
</header>

<main class="section" style="padding-top:28px;">
  <div class="container">
    <div class="pod-layout">
      <!-- Left Column: Camera / File Upload + Captured Preview (NO SIGNATURE PAD) -->
      <div style="display:flex;flex-direction:column;gap:18px;">
        <label class="upload-dropzone" for="pod-file-input">
          <span class="upload-dropzone__icon" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3Z"/><circle cx="12" cy="13" r="3"/></svg>
          </span>
          <strong class="h3" style="font-size:16px;">Ambil / Unggah Foto Barang di Lokasi Penerima</strong>
          <span class="text-secondary" style="font-size:12px;">Format JPG / PNG / WEBP maks. 5 MB • Wajib 1 foto bukti, tanpa tanda tangan digital</span>
          <input type="file" id="pod-file-input" name="pod_photo" accept="image/jpeg,image/png,image/webp" capture="environment" class="sr-only">
        </label>

        <div style="text-align:center;">
          <button type="button" id="pod-use-sample-btn" class="btn btn-outline btn-sm" style="border-color:var(--color-border-strong);">
            📷 Gunakan Foto Bukti Simulasi (Demo)
          </button>
        </div>

        <div id="pod-preview-card" class="pod-captured-card" style="display:none;">
          <div class="pod-captured-frame">
            <img id="pod-preview-img" src="" alt="Pratinjau foto bukti terima">
            <span id="pod-watermark" class="pod-watermark"></span>
          </div>
          <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
            <span class="text-accent" style="font-size:13px;font-weight:700;">✓ Foto bukti tersimpan • Siap diselesaikan</span>
            <button type="button" id="pod-retake-btn" class="btn btn-outline btn-sm" style="border-color:var(--color-border-strong);">↻ Ambil Ulang</button>
          </div>
        </div>
      </div>

      <!-- Right Column: Handover Summary + Optional Note + Active/Disabled Submit CTA -->
      <div style="display:flex;flex-direction:column;gap:18px;">
        <section class="card" style="display:flex;flex-direction:column;gap:10px;">
          <h2 class="h3">Ringkasan Serah Terima</h2>
          <div class="tariff-row"><span class="text-secondary">Nomor Resi</span><strong data-pod-resi>SND-20261211-0042</strong></div>
          <div class="tariff-row"><span class="text-secondary">Penerima</span><strong data-pod-buyer>Rina Wijaya</strong></div>
          <div class="tariff-row"><span class="text-secondary">Alamat Tujuan</span><strong id="pod-sum-addr" style="text-align:right;">Jl. Pogung Baru No. 10, Sleman</strong></div>
          <div class="tariff-row"><span class="text-secondary">Item &amp; Berat</span><strong id="pod-sum-item">1× Sepatu Batik Lokal • 0,8 kg</strong></div>
          <div class="tariff-row"><span class="text-secondary">Kurir Mitra</span><strong id="pod-sum-courier">Budi Santoso (Vario AB 4123 XY)</strong></div>
        </section>

        <section class="card" style="display:flex;flex-direction:column;gap:14px;">
          <div class="form-group">
            <label class="form-label" for="pod-note-input">Catatan Singkat (Opsional)</label>
            <input class="form-input" id="pod-note-input" type="text" value="Diterima langsung oleh penerima di teras rumah" placeholder="Contoh: diterima langsung / dititipkan di satpam">
          </div>

          <div class="note-chips">
            <button type="button" class="note-chip is-active" data-note-chip="Diterima langsung oleh penerima di teras rumah">Diterima langsung</button>
            <button type="button" class="note-chip" data-note-chip="Dititipkan di satpam / pos keamanan">Dititipkan di satpam</button>
            <button type="button" class="note-chip" data-note-chip="Ditaruh aman di teras rumah atas izin penerima">Ditaruh di teras</button>
          </div>

          <!-- Strictly disabled until a photo is selected/captured -->
          <button type="button" id="pod-submit-btn" class="btn btn-primary btn-lg btn-full" disabled>
            Selesaikan Pengiriman ✓
          </button>
        </section>

        <div class="disabled-annotation">
          <span class="overline text-secondary">ATURAN BUKTI SERAH TERIMA (PHOTO ONLY)</span>
          <p class="text-secondary" style="font-size:12px;">
            Tombol <strong>Selesaikan Pengiriman ✓</strong> otomatis nonaktif (abu-abu) sebelum foto paket diunggah. SendIn tidak menggunakan tanda tangan digital.
          </p>
        </div>
      </div>
    </div>
  </div>
</main>

<script>window.SENDIN_SEED = <?= $SENDIN_SEED_JSON ?>;</script>
<script src="/assets/js/store.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
