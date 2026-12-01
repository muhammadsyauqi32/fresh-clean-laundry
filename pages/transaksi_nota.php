<?php
declare(strict_types=1);

$user = requireRole(['PEMILIK', 'KASIR', 'PETUGAS_CUCI', 'KURIR']);
$pdo = getDb();
$id = trim((string) ($_GET['id'] ?? ''));

$trxStmt = $pdo->prepare("
    SELECT t.*, pl.nama_pelanggan, pl.no_hp AS hp_pelanggan, pl.alamat AS alamat_pelanggan,
           pg.nama_pegawai AS nama_kasir
    FROM transaksi t
    JOIN pelanggan pl ON t.id_pelanggan = pl.id_pelanggan
    JOIN pegawai pg ON t.id_pegawai = pg.id_pegawai
    WHERE t.id_transaksi = ?
");
$trxStmt->execute([$id]);
$trx = $trxStmt->fetch();

if (!$trx) {
    http_response_code(404);
    renderHeader('Nota Tidak Ditemukan', '/transaksi');
    echo '<div class="container page-section"><div class="alert-box error">Transaksi tidak ditemukan.</div><a href="/transaksi" class="btn-secondary">Kembali</a></div>';
    renderFooter();
    exit;
}

$itemsStmt = $pdo->prepare("
    SELECT dt.*, l.nama_layanan, l.harga_per_satuan
    FROM detail_transaksi dt
    JOIN layanan l ON dt.id_layanan = l.id_layanan
    WHERE dt.id_transaksi = ?
    ORDER BY dt.id_detail ASC
");
$itemsStmt->execute([$id]);
$items = $itemsStmt->fetchAll();

$delStmt = $pdo->prepare("
    SELECT pr.*, pg.nama_pegawai AS nama_kurir, kr.kendaraan
    FROM pengiriman pr
    JOIN kurir kr ON pr.id_pegawai = kr.id_pegawai
    JOIN pegawai pg ON kr.id_pegawai = pg.id_pegawai
    WHERE pr.id_transaksi = ?
");
$delStmt->execute([$id]);
$pengiriman = $delStmt->fetch() ?: null;

renderHeader('Nota ' . $trx['id_transaksi'], '/transaksi');
?>
<div class="container page-section stack-md" style="max-width:860px;">
  <div class="flex-between no-print">
    <a href="/transaksi" class="btn-secondary">Kembali ke Transaksi</a>
    <div class="flex-row">
      <?php if ($trx['status_bayar'] === 'BELUM LUNAS' && in_array($user['role'], ['PEMILIK', 'KASIR'], true)): ?>
        <form method="POST" action="/transaksi">
          <input type="hidden" name="_csrf" value="<?= h(csrfToken()) ?>">
          <input type="hidden" name="action" value="lunas">
          <input type="hidden" name="id_transaksi" value="<?= h($trx['id_transaksi']) ?>">
          <button type="submit" class="btn-outline"><?= iconSvg('check') ?><span>Tandai Lunas</span></button>
        </form>
      <?php endif; ?>
      <button type="button" onclick="window.print()" class="btn-primary"><?= iconSvg('print') ?><span>Cetak Nota</span></button>
    </div>
  </div>

  <article class="sharp-card stack-md" style="padding:36px;">
    <div class="flex-between" style="border-bottom:1px solid var(--border); padding-bottom:20px;">
      <div>
        <div class="font-mono-label" style="font-size:13px; font-weight:700; color:var(--primary);">Fresh &amp; Clean Laundry Express</div>
        <h1 style="margin:6px 0 4px; font-size:28px; font-weight:500;">Nota Transaksi <?= h($trx['id_transaksi']) ?></h1>
        <p class="muted" style="margin:0; font-size:14px;">Gunakan kode <strong><?= h($trx['id_transaksi']) ?></strong> pada halaman Cek Status untuk memantau progres cucian.</p>
      </div>
      <?= statusTag($trx['status_bayar'], $trx['status_bayar'] === 'LUNAS' ? 'primary' : 'alert') ?>
    </div>

    <div class="grid-2" style="font-size:14px;">
      <div>
        <div class="font-mono-label muted" style="font-size:11px;">Pelanggan</div>
        <div style="font-size:16px; font-weight:600;"><?= h($trx['nama_pelanggan']) ?></div>
        <div><?= h($trx['hp_pelanggan']) ?></div>
        <div class="muted"><?= h($trx['alamat_pelanggan']) ?></div>
      </div>
      <div class="tabular-nums" style="text-align:right;">
        <div class="font-mono-label muted" style="font-size:11px;">Informasi Nota</div>
        <div>Kasir: <?= h($trx['nama_kasir']) ?></div>
        <div>Tanggal Masuk: <?= formatDate($trx['tgl_transaksi']) ?></div>
        <div>Estimasi Selesai: <?= formatDate($trx['tgl_estimasi']) ?></div>
      </div>
    </div>

    <div class="table-wrap">
      <table class="data-table tabular-nums">
        <thead>
          <tr><th>Layanan</th><th>Harga</th><th>Jumlah</th><th style="text-align:right;">Subtotal</th></tr>
        </thead>
        <tbody>
          <?php foreach ($items as $it): ?>
            <tr>
              <td><strong><?= h($it['nama_layanan']) ?></strong></td>
              <td><?= formatRupiah($it['harga_per_satuan']) ?></td>
              <td><?= formatNumber($it['jumlah']) ?> <?= h($it['satuan']) ?></td>
              <td style="text-align:right;"><strong><?= formatRupiah($it['subtotal']) ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="3" style="text-align:right;" class="font-mono-label">Total Bayar</td>
            <td style="text-align:right; font-size:22px; font-weight:600; color:var(--primary);"><?= formatRupiah($trx['total_bayar']) ?></td>
          </tr>
        </tfoot>
      </table>
    </div>

    <?php if ($pengiriman): ?>
      <div class="sharp-surface" style="padding:16px; font-size:14px;">
        <div class="font-mono-label" style="font-size:11px; color:var(--primary); margin-bottom:4px;">
          Pengiriman Kurir (<?= h($pengiriman['id_pengiriman']) ?>)
        </div>
        <div>Kurir: <strong><?= h($pengiriman['nama_kurir']) ?></strong> (<?= h($pengiriman['kendaraan']) ?>) | Status: <strong><?= h($pengiriman['status']) ?></strong></div>
        <div class="muted">Tujuan: <?= h($pengiriman['alamat_tujuan']) ?></div>
      </div>
    <?php endif; ?>
  </article>
</div>
<?php renderFooter(); ?>
