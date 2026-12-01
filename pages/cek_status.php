<?php
declare(strict_types=1);

$q = trim((string) ($_GET['q'] ?? ''));
$results = null;
$error = '';

if ($q !== '') {
    try {
        $pdo = getDb();
        $stmt = $pdo->prepare("
            SELECT t.id_transaksi, t.tgl_transaksi, t.tgl_estimasi, t.status_bayar, t.total_bayar,
                   pl.nama_pelanggan, pl.no_hp
            FROM transaksi t
            JOIN pelanggan pl ON t.id_pelanggan = pl.id_pelanggan
            WHERE UPPER(t.id_transaksi) = UPPER(?)
               OR regexp_replace(pl.no_hp, '\\s+', '', 'g') = regexp_replace(?, '\\s+', '', 'g')
            ORDER BY t.tgl_transaksi DESC, t.id_transaksi DESC
        ");
        $stmt->execute([$q, $q]);
        $rows = $stmt->fetchAll();

        $results = [];
        foreach ($rows as $trx) {
            $idTrx = $trx['id_transaksi'];

            $itemsStmt = $pdo->prepare("
                SELECT dt.id_detail, l.nama_layanan, dt.jumlah, dt.satuan, dt.subtotal
                FROM detail_transaksi dt
                JOIN layanan l ON dt.id_layanan = l.id_layanan
                WHERE dt.id_transaksi = ?
                ORDER BY dt.id_detail ASC
            ");
            $itemsStmt->execute([$idTrx]);
            $items = $itemsStmt->fetchAll();

            $progStmt = $pdo->prepare("
                SELECT pt.id_progress, pt.id_detail, pt.tahapan, pt.status
                FROM progress_track pt
                JOIN detail_transaksi dt ON pt.id_detail = dt.id_detail
                WHERE dt.id_transaksi = ?
                ORDER BY pt.id_progress ASC
            ");
            $progStmt->execute([$idTrx]);
            $progByDetail = [];
            foreach ($progStmt->fetchAll() as $p) {
                $progByDetail[$p['id_detail']][] = $p;
            }
            foreach ($items as &$it) {
                $it['progress'] = $progByDetail[$it['id_detail']] ?? [];
            }
            unset($it);

            $delStmt = $pdo->prepare("
                SELECT pr.id_pengiriman, pr.alamat_tujuan, pr.status,
                       pg.nama_pegawai AS nama_kurir, kr.kendaraan
                FROM pengiriman pr
                JOIN kurir kr ON pr.id_pegawai = kr.id_pegawai
                JOIN pegawai pg ON kr.id_pegawai = pg.id_pegawai
                WHERE pr.id_transaksi = ?
            ");
            $delStmt->execute([$idTrx]);
            $trx['items'] = $items;
            $trx['pengiriman'] = $delStmt->fetch() ?: null;
            $results[] = $trx;
        }
    } catch (Throwable $e) {
        $error = friendlyPgError($e);
    }
}

renderHeader('Cek Status Laundry', '/cek-status');
?>
<div class="container page-section stack-lg">
  <div style="max-width:640px;">
    <h1 style="margin:0 0 10px; font-size: clamp(26px, 3.5vw, 40px); font-weight:500;">Cek Status Laundry</h1>
    <p class="muted" style="margin:0 0 20px;">
      Masukkan ID Transaksi (misalnya TR001) atau Nomor HP yang Anda daftarkan saat menyerahkan cucian.
    </p>
    <form method="GET" action="/cek-status" class="flex-row">
      <label for="cek-q" style="position:absolute; left:-9999px;">ID Transaksi atau Nomor HP</label>
      <input id="cek-q" name="q" type="text" required value="<?= h($q) ?>" placeholder="Contoh: TR001 atau 081234567890" class="input-pill" style="flex:1; min-width:220px;">
      <button type="submit" class="btn-primary">
        <?= iconSvg('search') ?>
        <span>Cari Status</span>
      </button>
    </form>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert-box error" role="alert"><?= h($error) ?></div>
  <?php elseif ($results !== null && count($results) === 0): ?>
    <div class="sharp-surface" style="padding:36px; text-align:center;">
      <h2 style="margin:0 0 8px; font-size:20px;">Transaksi tidak ditemukan</h2>
      <p class="muted" style="margin:0;">Tidak ada data cucian yang cocok dengan pencarian "<?= h($q) ?>".</p>
    </div>
  <?php elseif ($results !== null): ?>
    <div class="stack-md">
      <?php foreach ($results as $trx): ?>
        <article class="sharp-card" style="padding:28px;">
          <div class="flex-between" style="padding-bottom:20px; margin-bottom:20px; border-bottom:1px solid var(--border);">
            <div>
              <div class="flex-row" style="margin-bottom:6px;">
                <span class="font-mono-label" style="font-weight:700; color:var(--primary);"><?= h($trx['id_transaksi']) ?></span>
                <?= statusTag($trx['status_bayar'], $trx['status_bayar'] === 'LUNAS' ? 'primary' : 'alert') ?>
              </div>
              <h2 style="margin:0; font-size:22px; font-weight:500;"><?= h($trx['nama_pelanggan']) ?></h2>
              <div class="muted" style="font-size:14px;">HP: <?= h($trx['no_hp']) ?></div>
            </div>

            <div class="flex-row tabular-nums" style="gap:28px;">
              <div>
                <div class="font-mono-label muted" style="font-size:11px;">Tanggal Masuk</div>
                <div style="font-weight:500;"><?= formatDate($trx['tgl_transaksi']) ?></div>
              </div>
              <div>
                <div class="font-mono-label muted" style="font-size:11px;">Estimasi Selesai</div>
                <div style="font-weight:500;"><?= formatDate($trx['tgl_estimasi']) ?></div>
              </div>
              <div>
                <div class="font-mono-label muted" style="font-size:11px;">Total Biaya</div>
                <div style="font-size:18px; font-weight:600; color:var(--primary);"><?= formatRupiah($trx['total_bayar']) ?></div>
              </div>
            </div>
          </div>

          <div class="grid-2" style="gap:24px;">
            <div class="stack-sm">
              <div class="flex-row" style="font-weight:600;"><?= iconSvg('washer') ?><span>Rincian Layanan &amp; Progres</span></div>
              <?php foreach ($trx['items'] as $item): ?>
                <div class="sharp-surface" style="padding:16px;">
                  <div class="flex-between" style="margin-bottom:10px;">
                    <div>
                      <div style="font-weight:600;"><?= h($item['nama_layanan']) ?></div>
                      <div class="muted tabular-nums" style="font-size:13px;"><?= formatNumber($item['jumlah']) ?> <?= h($item['satuan']) ?></div>
                    </div>
                    <strong class="tabular-nums"><?= formatRupiah($item['subtotal']) ?></strong>
                  </div>
                  <?php if (count($item['progress']) === 0): ?>
                    <p class="muted" style="margin:0; font-size:13px;">Menunggu antrean pengerjaan oleh petugas cuci.</p>
                  <?php else: ?>
                    <div class="flex-row" style="gap:8px;">
                      <?php foreach ($item['progress'] as $p): ?>
                        <div style="padding:6px 10px; border:1px solid var(--border); background:var(--bg); font-size:13px;">
                          <strong><?= h($p['tahapan']) ?>:</strong> <?= h($p['status']) ?>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>

            <div class="stack-sm">
              <div class="flex-row" style="font-weight:600;"><?= iconSvg('truck') ?><span>Status Pengiriman</span></div>
              <?php if ($trx['pengiriman']): $del = $trx['pengiriman']; ?>
                <div class="sharp-surface stack-sm" style="padding:18px;">
                  <div class="flex-between">
                    <span class="font-mono-label muted" style="font-size:12px;"><?= h($del['id_pengiriman']) ?></span>
                    <?= statusTag($del['status'], $del['status'] === 'Selesai' ? 'primary' : 'default') ?>
                  </div>
                  <div>
                    <div class="font-mono-label muted" style="font-size:11px;">Kurir Bertugas</div>
                    <div style="font-weight:600;"><?= h($del['nama_kurir']) ?></div>
                    <div class="muted" style="font-size:13px;"><?= h($del['kendaraan']) ?></div>
                  </div>
                  <div>
                    <div class="font-mono-label muted" style="font-size:11px;">Alamat Tujuan</div>
                    <div style="font-size:14px;"><?= h($del['alamat_tujuan']) ?></div>
                  </div>
                </div>
              <?php else: ?>
                <div class="sharp-surface" style="padding:18px;">
                  <p class="muted" style="margin:0; font-size:14px;">Transaksi ini tidak menggunakan layanan antar-jemput kurir (ambil langsung di outlet).</p>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php renderFooter(); ?>
