<?php
declare(strict_types=1);

$user = requireRole(['PEMILIK', 'KASIR']);
$pdo = getDb();

$from = trim((string) ($_GET['from'] ?? ''));
$to = trim((string) ($_GET['to'] ?? ''));
$conds = [];
$params = [];
if ($from !== '') {
    $conds[] = 't.tgl_transaksi >= ?';
    $params[] = $from;
}
if ($to !== '') {
    $conds[] = 't.tgl_transaksi <= ?';
    $params[] = $to;
}
$where = count($conds) > 0 ? 'WHERE ' . implode(' AND ', $conds) : '';

$st1 = $pdo->prepare("SELECT t.status_bayar, COUNT(*)::int AS jumlah_transaksi, COALESCE(SUM(t.total_bayar),0) AS total_pendapatan FROM transaksi t {$where} GROUP BY t.status_bayar ORDER BY t.status_bayar ASC");
$st1->execute($params);
$lapPeriode = $st1->fetchAll();

$st2 = $pdo->prepare("SELECT l.id_layanan, l.nama_layanan, COUNT(dt.id_detail)::int AS jumlah_order, COALESCE(SUM(dt.jumlah),0) AS total_kuantitas, COALESCE(SUM(dt.subtotal),0) AS total_pendapatan FROM layanan l LEFT JOIN detail_transaksi dt ON l.id_layanan = dt.id_layanan LEFT JOIN transaksi t ON dt.id_transaksi = t.id_transaksi {$where} GROUP BY l.id_layanan, l.nama_layanan ORDER BY total_pendapatan DESC");
$st2->execute($params);
$lapLayanan = $st2->fetchAll();

$lapPelanggan = $pdo->query("SELECT pl.id_pelanggan, pl.nama_pelanggan, pl.no_hp, COUNT(t.id_transaksi)::int AS total_transaksi, COALESCE(SUM(t.total_bayar),0) AS total_belanja, MAX(t.tgl_transaksi) AS transaksi_terakhir FROM pelanggan pl LEFT JOIN transaksi t ON pl.id_pelanggan = t.id_pelanggan GROUP BY pl.id_pelanggan, pl.nama_pelanggan, pl.no_hp ORDER BY total_belanja DESC")->fetchAll();

$st4 = $pdo->prepare("SELECT bb.id_bahan, bb.nama_bahan, bb.satuan, bb.stok_tersedia, COALESCE(SUM(pb.jumlah_terpakai),0) AS total_terpakai, COUNT(pb.id_penggunaan)::int AS frekuensi_pakai FROM bahan_baku bb LEFT JOIN penggunaan_bahan pb ON bb.id_bahan = pb.id_bahan LEFT JOIN progress_track pt ON pb.id_progress = pt.id_progress LEFT JOIN detail_transaksi dt ON pt.id_detail = dt.id_detail LEFT JOIN transaksi t ON dt.id_transaksi = t.id_transaksi {$where} GROUP BY bb.id_bahan, bb.nama_bahan, bb.satuan, bb.stok_tersedia ORDER BY total_terpakai DESC");
$st4->execute($params);
$lapBahan = $st4->fetchAll();

// Ekspor CSV langsung dari PHP jika diminta
$export = (string) ($_GET['export'] ?? '');
if ($export !== '') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-' . $export . '.csv"');
    $out = fopen('php://output', 'w');
    if ($export === 'status') {
        fputcsv($out, ['Status Bayar', 'Jumlah Transaksi', 'Total Pendapatan']);
        foreach ($lapPeriode as $r) fputcsv($out, [$r['status_bayar'], $r['jumlah_transaksi'], $r['total_pendapatan']]);
    } elseif ($export === 'layanan') {
        fputcsv($out, ['ID', 'Layanan', 'Frekuensi Order', 'Total Kuantitas', 'Total Pendapatan']);
        foreach ($lapLayanan as $r) fputcsv($out, [$r['id_layanan'], $r['nama_layanan'], $r['jumlah_order'], $r['total_kuantitas'], $r['total_pendapatan']]);
    } elseif ($export === 'pelanggan') {
        fputcsv($out, ['ID', 'Pelanggan', 'No HP', 'Total Transaksi', 'Total Belanja']);
        foreach ($lapPelanggan as $r) fputcsv($out, [$r['id_pelanggan'], $r['nama_pelanggan'], $r['no_hp'], $r['total_transaksi'], $r['total_belanja']]);
    } elseif ($export === 'bahan') {
        fputcsv($out, ['ID', 'Bahan', 'Satuan', 'Frekuensi Pakai', 'Total Terpakai', 'Sisa Stok']);
        foreach ($lapBahan as $r) fputcsv($out, [$r['id_bahan'], $r['nama_bahan'], $r['satuan'], $r['frekuensi_pakai'], $r['total_terpakai'], $r['stok_tersedia']]);
    }
    fclose($out);
    exit;
}

renderHeader('Laporan Operasional', '/laporan');
?>
<div class="container page-section stack-lg">
  <div class="flex-between no-print">
    <div>
      <h1 style="margin:0 0 6px; font-size: clamp(26px, 3.5vw, 38px); font-weight:500;">Laporan Operasional &amp; Pendapatan</h1>
      <p class="muted" style="margin:0;">Rekapitulasi transaksi, histori pelanggan, layanan terlaris, dan konsumsi bahan baku.</p>
    </div>
    <button type="button" onclick="window.print()" class="btn-primary"><?= iconSvg('print') ?><span>Cetak Laporan</span></button>
  </div>

  <form method="GET" action="/laporan" class="no-print sharp-surface" style="padding:16px; display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap:12px; align-items:end; max-width:680px;">
    <div>
      <label for="lap-from" class="field-label">Dari Tanggal</label>
      <input id="lap-from" name="from" type="date" value="<?= h($from) ?>" class="input-field">
    </div>
    <div>
      <label for="lap-to" class="field-label">Sampai Tanggal</label>
      <input id="lap-to" name="to" type="date" value="<?= h($to) ?>" class="input-field">
    </div>
    <button type="submit" class="btn-outline" style="min-height:44px;"><?= iconSvg('search') ?><span>Filter Periode</span></button>
  </form>

  <!-- 1 -->
  <section class="sharp-card stack-sm" style="padding:24px;">
    <div class="flex-between">
      <h2 style="margin:0; font-size:20px; font-weight:500;">1. Rekapitulasi Transaksi per Status Pembayaran</h2>
      <a href="/laporan?export=status&from=<?= urlencode($from) ?>&to=<?= urlencode($to) ?>" class="no-print btn-secondary btn-sm"><?= iconSvg('download') ?><span>Ekspor CSV</span></a>
    </div>
    <div class="table-wrap">
      <table class="data-table tabular-nums">
        <thead><tr><th>Status Bayar</th><th>Jumlah Transaksi</th><th style="text-align:right;">Total Nilai</th></tr></thead>
        <tbody>
          <?php foreach ($lapPeriode as $r): ?>
            <tr><td><strong><?= h($r['status_bayar']) ?></strong></td><td><?= (int) $r['jumlah_transaksi'] ?></td><td style="text-align:right;"><strong><?= formatRupiah($r['total_pendapatan']) ?></strong></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <!-- 2 -->
  <section class="sharp-card stack-sm" style="padding:24px;">
    <div class="flex-between">
      <h2 style="margin:0; font-size:20px; font-weight:500;">2. Layanan Terlaris &amp; Pendapatan per Layanan</h2>
      <a href="/laporan?export=layanan&from=<?= urlencode($from) ?>&to=<?= urlencode($to) ?>" class="no-print btn-secondary btn-sm"><?= iconSvg('download') ?><span>Ekspor CSV</span></a>
    </div>
    <div class="table-wrap">
      <table class="data-table tabular-nums">
        <thead><tr><th>ID</th><th>Nama Layanan</th><th>Frekuensi Order</th><th>Total Kuantitas</th><th style="text-align:right;">Pendapatan</th></tr></thead>
        <tbody>
          <?php foreach ($lapLayanan as $r): ?>
            <tr><td class="font-mono-label" style="font-weight:700; color:var(--primary);"><?= h($r['id_layanan']) ?></td><td><strong><?= h($r['nama_layanan']) ?></strong></td><td><?= (int) $r['jumlah_order'] ?>x</td><td><?= formatNumber($r['total_kuantitas']) ?></td><td style="text-align:right;"><strong><?= formatRupiah($r['total_pendapatan']) ?></strong></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <!-- 3 -->
  <section class="sharp-card stack-sm" style="padding:24px;">
    <div class="flex-between">
      <h2 style="margin:0; font-size:20px; font-weight:500;">3. Histori Transaksi per Pelanggan</h2>
      <a href="/laporan?export=pelanggan" class="no-print btn-secondary btn-sm"><?= iconSvg('download') ?><span>Ekspor CSV</span></a>
    </div>
    <div class="table-wrap">
      <table class="data-table tabular-nums">
        <thead><tr><th>ID</th><th>Pelanggan</th><th>No. HP</th><th>Jumlah Transaksi</th><th>Transaksi Terakhir</th><th style="text-align:right;">Total Belanja</th></tr></thead>
        <tbody>
          <?php foreach ($lapPelanggan as $r): ?>
            <tr><td class="font-mono-label" style="font-weight:700; color:var(--primary);"><?= h($r['id_pelanggan']) ?></td><td><strong><?= h($r['nama_pelanggan']) ?></strong></td><td><?= h($r['no_hp']) ?></td><td><?= (int) $r['total_transaksi'] ?></td><td><?= formatDate($r['transaksi_terakhir']) ?></td><td style="text-align:right;"><strong><?= formatRupiah($r['total_belanja']) ?></strong></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <!-- 4 -->
  <section class="sharp-card stack-sm" style="padding:24px;">
    <div class="flex-between">
      <h2 style="margin:0; font-size:20px; font-weight:500;">4. Konsumsi Bahan Baku &amp; Sisa Stok</h2>
      <a href="/laporan?export=bahan&from=<?= urlencode($from) ?>&to=<?= urlencode($to) ?>" class="no-print btn-secondary btn-sm"><?= iconSvg('download') ?><span>Ekspor CSV</span></a>
    </div>
    <div class="table-wrap">
      <table class="data-table tabular-nums">
        <thead><tr><th>ID</th><th>Nama Bahan</th><th>Frekuensi Pakai</th><th>Total Terpakai</th><th style="text-align:right;">Sisa Stok</th></tr></thead>
        <tbody>
          <?php foreach ($lapBahan as $r): ?>
            <tr><td class="font-mono-label" style="font-weight:700; color:var(--primary);"><?= h($r['id_bahan']) ?></td><td><strong><?= h($r['nama_bahan']) ?></strong></td><td><?= (int) $r['frekuensi_pakai'] ?>x</td><td><?= formatNumber($r['total_terpakai']) ?> <?= h($r['satuan']) ?></td><td style="text-align:right;"><strong><?= formatNumber($r['stok_tersedia']) ?> <?= h($r['satuan']) ?></strong></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>
<?php renderFooter(); ?>
