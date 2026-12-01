<?php
declare(strict_types=1);

$user = currentUser();
$layananList = [];
$dbReady = true;

try {
    $pdo = getDb();
    $layananList = $pdo->query("SELECT id_layanan, nama_layanan, harga_per_satuan FROM layanan ORDER BY id_layanan ASC")->fetchAll();
} catch (Throwable $e) {
    $dbReady = false;
}

renderHeader('Beranda', '/');
?>
<section class="band-surface" style="padding: 56px 0;">
  <div class="container grid-2" style="gap: 40px; align-items: center;">
    <div>
      <h1 style="font-size: clamp(28px, 4vw, 48px); font-weight: 500; line-height: 1.12; margin: 0 0 18px;">
        Lacak Status Cucian Anda Secara Langsung
      </h1>
      <p class="muted" style="font-size: 18px; margin: 0 0 28px; max-width: 560px;">
        Masukkan kode transaksi pada nota (contoh: TR001) atau nomor HP yang terdaftar untuk melihat tahapan pencucian, status pembayaran, dan jadwal pengantaran kurir.
      </p>
      <form action="/cek-status" method="GET" class="flex-row" style="max-width: 560px;">
        <label for="hero-lookup" class="field-label" style="position:absolute; left:-9999px;">ID Transaksi atau Nomor HP</label>
        <input id="hero-lookup" name="q" type="text" required placeholder="Contoh: TR001 atau 081234567890" class="input-pill" style="flex: 1; min-width: 220px;">
        <button type="submit" class="btn-primary">
          <?= iconSvg('search') ?>
          <span>Cek Status Cucian</span>
        </button>
      </form>
    </div>

    <div class="sharp-card" style="padding: 28px;">
      <div class="stack-md">
        <div class="flex-row" style="align-items:flex-start; gap:14px;">
          <div style="padding:10px; border:1px solid var(--border); background:var(--accent-soft); color:var(--primary);">
            <?= iconSvg('washer') ?>
          </div>
          <div>
            <h2 style="margin:0 0 4px; font-size:17px; font-weight:600;">Pantau Tahapan Pengerjaan</h2>
            <p class="muted" style="margin:0; font-size:14px;">Setiap item layanan dicatat mulai dari mencuci, pengeringan, menyetrika, hingga packaging.</p>
          </div>
        </div>

        <div style="border-top:1px solid var(--border); padding-top:18px;" class="flex-row">
          <div style="padding:10px; border:1px solid var(--border); background:var(--accent-soft); color:var(--primary);">
            <?= iconSvg('truck') ?>
          </div>
          <div style="flex:1;">
            <h2 style="margin:0 0 4px; font-size:17px; font-weight:600;">Informasi Kurir Antar-Jemput</h2>
            <p class="muted" style="margin:0; font-size:14px;">Transaksi dengan layanan antar-jemput menampilkan nama kurir, kendaraan, dan status pengiriman terkini.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="page-section">
  <div class="container">
    <div class="flex-between" style="margin-bottom: 24px;">
      <div>
        <h2 style="margin:0; font-size: clamp(24px, 3vw, 36px); font-weight:500;">Daftar Layanan &amp; Tarif</h2>
        <p class="muted" style="margin:6px 0 0;">Tarif resmi layanan cuci kiloan dan satuan Fresh &amp; Clean Laundry Express.</p>
      </div>
      <a href="/cek-status" class="btn-outline">Buka Portal Cek Status</a>
    </div>

    <?php if (!$dbReady): ?>
      <div class="sharp-surface" style="padding:28px;">
        <p style="margin:0 0 8px; font-weight:600;">Koneksi basis data PostgreSQL belum aktif.</p>
        <p class="muted" style="margin:0; font-size:14px;">
          Pastikan PostgreSQL berjalan dan <code>DATABASE_URL</code> di <code>.env</code> sudah benar, lalu jalankan <code>php db/setup.php</code>.
        </p>
      </div>
    <?php elseif (count($layananList) === 0): ?>
      <div class="sharp-surface" style="padding:28px;"><p class="muted" style="margin:0;">Belum ada data layanan tersimpan.</p></div>
    <?php else: ?>
      <div class="grid-4">
        <?php foreach ($layananList as $item): ?>
          <div class="sharp-card" style="padding: 24px; display:flex; flex-direction:column; justify-content:space-between; gap:16px;">
            <div>
              <div class="font-mono-label" style="font-size:12px; font-weight:700; color:var(--primary); margin-bottom:10px;">
                <?= h($item['id_layanan']) ?>
              </div>
              <h3 style="margin:0; font-size:18px; font-weight:500;"><?= h($item['nama_layanan']) ?></h3>
            </div>
            <div style="border-top:1px solid var(--border); padding-top:14px;" class="tabular-nums">
              <div style="font-size:22px; font-weight:600; color:var(--primary);"><?= formatRupiah($item['harga_per_satuan']) ?></div>
              <div class="muted" style="font-size:13px;">per satuan layanan</div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="band-surface" style="padding: 40px 0;">
  <div class="container flex-between">
    <div>
      <h2 style="margin:0 0 6px; font-size:26px; font-weight:500;">Portal Operasional Pegawai &amp; Pemilik</h2>
      <p class="muted" style="margin:0;">Masuk sesuai peran tugas Anda (Kasir, Petugas Cuci, Kurir, atau Pemilik) untuk mengelola transaksi harian.</p>
    </div>
    <a href="<?= $user ? '/dashboard' : '/login' ?>" class="btn-primary">
      <?= $user ? 'Buka Dashboard Operasional' : 'Masuk ke Portal Pegawai' ?>
    </a>
  </div>
</section>
<?php renderFooter(); ?>
