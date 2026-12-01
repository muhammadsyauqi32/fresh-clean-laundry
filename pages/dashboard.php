<?php
declare(strict_types=1);

$user = requireRole(['PEMILIK', 'KASIR', 'PETUGAS_CUCI', 'KURIR']);
$role = $user['role'];

$shortcutsByRole = [
    'KASIR' => [
        ['href' => '/transaksi/baru', 'title' => 'Terima Cucian Baru', 'sub' => 'Catat pesanan pelanggan dan cetak nota', 'icon' => 'plus', 'primary' => true],
        ['href' => '/transaksi', 'title' => 'Daftar Nota & Pembayaran', 'sub' => 'Tandai lunas atau cari nota transaksi', 'icon' => 'receipt', 'primary' => false],
        ['href' => '/pelanggan', 'title' => 'Data Pelanggan', 'sub' => 'Cari atau tambah nomor HP pelanggan', 'icon' => 'users', 'primary' => false],
    ],
    'PETUGAS_CUCI' => [
        ['href' => '/tracking', 'title' => 'Kerjakan Antrean Cucian', 'sub' => 'Update mencuci, setrika, packaging & deterjen', 'icon' => 'washer', 'primary' => true],
        ['href' => '/bahan-baku', 'title' => 'Cek & Tambah Stok Bahan', 'sub' => 'Lihat sisa deterjen, pelembut, dan plastik', 'icon' => 'flask', 'primary' => false],
    ],
    'KURIR' => [
        ['href' => '/pengiriman', 'title' => 'Lihat Tugas Antar-Jemput', 'sub' => 'Buka alamat tujuan dan update status pengiriman', 'icon' => 'truck', 'primary' => true],
    ],
    'PEMILIK' => [
        ['href' => '/transaksi/baru', 'title' => 'Terima Cucian Baru', 'sub' => 'Buat transaksi kasir baru', 'icon' => 'plus', 'primary' => true],
        ['href' => '/tracking', 'title' => 'Pantau Proses Cuci', 'sub' => 'Lihat antrean cuci & pemakaian bahan', 'icon' => 'washer', 'primary' => false],
        ['href' => '/laporan', 'title' => 'Laporan Pendapatan', 'sub' => 'Rekap harian, bulanan & ekspor CSV', 'icon' => 'chart', 'primary' => false],
    ],
];

$error = '';
$metrics = [
    'hari_ini' => 0,
    'bulan_ini' => 0,
    'lunas' => 0.0,
    'belum_lunas' => 0.0,
    'antrean' => 0,
    'pengiriman' => 0,
];
$stokMenipis = [];
$recentTrx = [];

try {
    $pdo = getDb();
    $trxRow = $pdo->query("
        SELECT
          COUNT(*) FILTER (WHERE tgl_transaksi = CURRENT_DATE) AS hari_ini,
          COUNT(*) FILTER (WHERE DATE_TRUNC('month', tgl_transaksi) = DATE_TRUNC('month', CURRENT_DATE)) AS bulan_ini
        FROM transaksi
    ")->fetch();
    $metrics['hari_ini'] = (int) ($trxRow['hari_ini'] ?? 0);
    $metrics['bulan_ini'] = (int) ($trxRow['bulan_ini'] ?? 0);

    foreach ($pdo->query("SELECT status_bayar, COALESCE(SUM(total_bayar),0) AS total FROM transaksi GROUP BY status_bayar")->fetchAll() as $r) {
        if ($r['status_bayar'] === 'LUNAS') $metrics['lunas'] = (float) $r['total'];
        else $metrics['belum_lunas'] = (float) $r['total'];
    }

    $metrics['antrean'] = (int) $pdo->query("SELECT COUNT(*) FROM progress_track WHERE status IN ('Pending', 'In Progress')")->fetchColumn();
    $metrics['pengiriman'] = (int) $pdo->query("SELECT COUNT(*) FROM pengiriman WHERE status IN ('Diproses', 'Dikerjakan')")->fetchColumn();

    $stokMenipis = $pdo->query("SELECT id_bahan, nama_bahan, stok_tersedia, satuan FROM bahan_baku WHERE stok_tersedia <= 15 ORDER BY stok_tersedia ASC")->fetchAll();
    $recentTrx = $pdo->query("
        SELECT t.id_transaksi, p.nama_pelanggan, t.tgl_transaksi, t.status_bayar, t.total_bayar
        FROM transaksi t
        JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
        ORDER BY t.tgl_transaksi DESC, t.id_transaksi DESC
        LIMIT 5
    ")->fetchAll();
} catch (Throwable $e) {
    $error = friendlyPgError($e);
}

renderHeader('Dashboard Operasional', '/dashboard');
?>
<div class="container page-section stack-lg">
  <div>
    <h1 style="margin:0 0 6px; font-size: clamp(26px, 3.5vw, 38px); font-weight:500;">Halo, <?= h($user['nama_pegawai']) ?></h1>
    <p class="muted" style="margin:0;">Anda masuk sebagai <?= h(str_replace('_', ' ', $role)) ?>. Pilih menu cepat di bawah untuk mulai bekerja.</p>
  </div>

  <div class="grid-3">
    <?php foreach ($shortcutsByRole[$role] as $sc): ?>
      <a href="<?= h($sc['href']) ?>"
         style="padding:24px; border:1px solid <?= $sc['primary'] ? 'var(--primary)' : 'var(--border)' ?>; background:<?= $sc['primary'] ? 'var(--primary)' : 'var(--surface)' ?>; color:<?= $sc['primary'] ? 'var(--on-primary)' : 'var(--text)' ?>; display:flex; align-items:flex-start; gap:14px;">
        <div style="padding:10px; border:1px solid currentColor; opacity:0.9;"><?= iconSvg($sc['icon']) ?></div>
        <div>
          <div style="font-size:18px; font-weight:600;"><?= h($sc['title']) ?></div>
          <div style="font-size:14px; margin-top:4px; opacity:0.85;"><?= h($sc['sub']) ?></div>
        </div>
      </a>
    <?php endforeach; ?>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert-box error" role="alert"><?= h($error) ?></div>
  <?php else: ?>
    <div class="grid-3 tabular-nums">
      <div class="sharp-card" style="padding:22px;">
        <div class="muted" style="font-size:13px; font-weight:500;">Nota Masuk Hari Ini / Bulan Ini</div>
        <div style="font-size:30px; font-weight:600; color:var(--primary); margin-top:8px;">
          <?= $metrics['hari_ini'] ?> / <?= $metrics['bulan_ini'] ?>
        </div>
      </div>

      <?php if ($role === 'PEMILIK' || $role === 'KASIR'): ?>
        <div class="sharp-card" style="padding:22px;">
          <div class="muted" style="font-size:13px; font-weight:500;">Uang Sudah Diterima (Lunas)</div>
          <div style="font-size:26px; font-weight:600; color:var(--primary); margin-top:8px;">
            <?= formatRupiah($metrics['lunas']) ?>
          </div>
        </div>
        <div class="sharp-card" style="padding:22px;">
          <div class="muted" style="font-size:13px; font-weight:500;">Tagihan Belum Dibayar</div>
          <div style="font-size:26px; font-weight:600; color:var(--accent-alert); margin-top:8px;">
            <?= formatRupiah($metrics['belum_lunas']) ?>
          </div>
        </div>
      <?php endif; ?>

      <div class="sharp-surface" style="padding:22px;">
        <div class="muted" style="font-size:13px; font-weight:500;">Cucian Sedang Dikerjakan</div>
        <div style="font-size:28px; font-weight:600; margin-top:8px;"><?= $metrics['antrean'] ?> item</div>
      </div>

      <div class="sharp-surface" style="padding:22px;">
        <div class="muted" style="font-size:13px; font-weight:500;">Pengantaran Kurir Aktif</div>
        <div style="font-size:28px; font-weight:600; margin-top:8px;"><?= $metrics['pengiriman'] ?> tugas</div>
      </div>

      <div class="sharp-surface" style="padding:22px;">
        <div class="muted" style="font-size:13px; font-weight:500;">Bahan Baku Hampir Habis</div>
        <div style="font-size:28px; font-weight:600; margin-top:8px; color:<?= count($stokMenipis) > 0 ? 'var(--accent-alert)' : 'var(--text)' ?>;">
          <?= count($stokMenipis) ?> bahan
        </div>
      </div>
    </div>

    <div class="grid-3" style="gap:24px;">
      <div class="sharp-card" style="padding:24px; grid-column: span 2;">
        <div class="flex-between" style="margin-bottom:16px;">
          <h2 style="margin:0; font-size:20px; font-weight:500;">Nota Terbaru</h2>
          <?php if ($role === 'PEMILIK' || $role === 'KASIR'): ?>
            <a href="/transaksi" style="color:var(--link); text-decoration:underline; font-size:14px;">Lihat Semua Nota</a>
          <?php endif; ?>
        </div>
        <?php if (count($recentTrx) === 0): ?>
          <p class="muted">Belum ada transaksi tercatat.</p>
        <?php else: ?>
          <div class="table-wrap">
            <table class="data-table tabular-nums">
              <thead>
                <tr><th>No. Nota</th><th>Pelanggan</th><th>Masuk</th><th>Total</th><th>Pembayaran</th></tr>
              </thead>
              <tbody>
                <?php foreach ($recentTrx as $t): ?>
                  <tr>
                    <td class="font-mono-label" style="font-weight:700;">
                      <a href="/transaksi/<?= h($t['id_transaksi']) ?>" style="color:var(--primary); text-decoration:underline;"><?= h($t['id_transaksi']) ?></a>
                    </td>
                    <td><strong><?= h($t['nama_pelanggan']) ?></strong></td>
                    <td><?= formatDate($t['tgl_transaksi']) ?></td>
                    <td><strong><?= formatRupiah($t['total_bayar']) ?></strong></td>
                    <td><?= statusTag($t['status_bayar'], $t['status_bayar'] === 'LUNAS' ? 'primary' : 'alert') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <div class="sharp-card" style="padding:24px;">
        <div class="flex-between" style="margin-bottom:16px;">
          <h2 style="margin:0; font-size:20px; font-weight:500;">Stok Bahan Menipis</h2>
          <?php if ($role === 'PEMILIK' || $role === 'PETUGAS_CUCI'): ?>
            <a href="/bahan-baku" style="color:var(--link); text-decoration:underline; font-size:14px;">Tambah Stok</a>
          <?php endif; ?>
        </div>
        <?php if (count($stokMenipis) === 0): ?>
          <p class="muted" style="font-size:14px;">Semua stok bahan baku masih aman (&gt; 15).</p>
        <?php else: ?>
          <div class="stack-sm">
            <?php foreach ($stokMenipis as $b): ?>
              <div class="flex-between" style="padding:10px 0; border-bottom:1px solid var(--border);">
                <div>
                  <div style="font-weight:500;"><?= h($b['nama_bahan']) ?></div>
                  <div class="font-mono-label muted" style="font-size:11px;"><?= h($b['id_bahan']) ?></div>
                </div>
                <strong class="tabular-nums" style="color:var(--accent-alert);"><?= formatNumber($b['stok_tersedia']) ?> <?= h($b['satuan']) ?></strong>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
</div>
<?php renderFooter(); ?>
