<?php
declare(strict_types=1);

$user = requireRole(['PEMILIK', 'KASIR']);
$pdo = getDb();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verifyCsrf();
        $action = (string) ($_POST['action'] ?? '');
        $id = trim((string) ($_POST['id_transaksi'] ?? ''));

        if ($action === 'lunas' && $id !== '') {
            $pdo->prepare("UPDATE transaksi SET status_bayar = 'LUNAS' WHERE id_transaksi = ?")->execute([$id]);
            setFlash('success', "Transaksi {$id} ditandai LUNAS.");
            redirect('/transaksi');
        }

        if ($action === 'delete' && $id !== '') {
            if ($user['role'] !== 'PEMILIK') {
                throw new RuntimeException('Hanya Pemilik yang berhak menghapus transaksi.');
            }
            $pdo->prepare("DELETE FROM transaksi WHERE id_transaksi = ?")->execute([$id]);
            setFlash('success', "Transaksi {$id} beserta seluruh data turunannya berhasil dihapus.");
            redirect('/transaksi');
        }
    } catch (Throwable $e) {
        $error = friendlyPgError($e);
    }
}

$status = trim((string) ($_GET['status'] ?? 'ALL'));
$from = trim((string) ($_GET['from'] ?? ''));
$to = trim((string) ($_GET['to'] ?? ''));
$q = trim((string) ($_GET['q'] ?? ''));

$conds = [];
$params = [];
if ($status !== '' && $status !== 'ALL') {
    $conds[] = 't.status_bayar = ?';
    $params[] = $status;
}
if ($from !== '') {
    $conds[] = 't.tgl_transaksi >= ?';
    $params[] = $from;
}
if ($to !== '') {
    $conds[] = 't.tgl_transaksi <= ?';
    $params[] = $to;
}
if ($q !== '') {
    $conds[] = '(t.id_transaksi ILIKE ? OR pl.nama_pelanggan ILIKE ? OR pl.no_hp ILIKE ?)';
    $like = "%{$q}%";
    array_push($params, $like, $like, $like);
}
$where = count($conds) > 0 ? 'WHERE ' . implode(' AND ', $conds) : '';

$stmt = $pdo->prepare("
    SELECT t.id_transaksi, pl.nama_pelanggan, pl.no_hp AS hp_pelanggan,
           pg.nama_pegawai AS nama_kasir, t.tgl_transaksi, t.tgl_estimasi,
           t.status_bayar, t.total_bayar,
           (SELECT COUNT(*) FROM detail_transaksi dt WHERE dt.id_transaksi = t.id_transaksi) AS jumlah_item
    FROM transaksi t
    JOIN pelanggan pl ON t.id_pelanggan = pl.id_pelanggan
    JOIN pegawai pg ON t.id_pegawai = pg.id_pegawai
    {$where}
    ORDER BY t.tgl_transaksi DESC, t.id_transaksi DESC
");
$stmt->execute($params);
$list = $stmt->fetchAll();

renderHeader('Daftar Transaksi', '/transaksi');
?>
<div class="container page-section stack-lg">
  <div class="flex-between">
    <div>
      <h1 style="margin:0 0 6px; font-size: clamp(26px, 3.5vw, 38px); font-weight:500;">Daftar Transaksi Kasir</h1>
      <p class="muted" style="margin:0;">Pantau nota transaksi, status pelunasan, dan rincian layanan.</p>
    </div>
    <a href="/transaksi/baru" class="btn-primary"><?= iconSvg('plus') ?><span>Terima Cucian Baru</span></a>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert-box error" role="alert"><?= h($error) ?></div>
  <?php endif; ?>

  <form method="GET" action="/transaksi" class="sharp-surface" style="padding:16px; display:grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap:12px; align-items:end;">
    <div>
      <label for="trx-q" class="field-label">Cari Nota / Pelanggan</label>
      <input id="trx-q" name="q" type="text" value="<?= h($q) ?>" placeholder="TR001 / Nama / HP" class="input-field">
    </div>
    <div>
      <label for="trx-st" class="field-label">Status Bayar</label>
      <select id="trx-st" name="status" class="input-field">
        <option value="ALL" <?= $status === 'ALL' ? 'selected' : '' ?>>Semua Status</option>
        <option value="LUNAS" <?= $status === 'LUNAS' ? 'selected' : '' ?>>LUNAS</option>
        <option value="BELUM LUNAS" <?= $status === 'BELUM LUNAS' ? 'selected' : '' ?>>BELUM LUNAS</option>
      </select>
    </div>
    <div>
      <label for="trx-from" class="field-label">Dari Tanggal</label>
      <input id="trx-from" name="from" type="date" value="<?= h($from) ?>" class="input-field">
    </div>
    <div>
      <label for="trx-to" class="field-label">Sampai Tanggal</label>
      <input id="trx-to" name="to" type="date" value="<?= h($to) ?>" class="input-field">
    </div>
    <button type="submit" class="btn-outline" style="min-height:44px;"><?= iconSvg('search') ?><span>Filter</span></button>
  </form>

  <?php if (count($list) === 0): ?>
    <div class="sharp-surface" style="padding:36px; text-align:center;">
      <h2 style="margin:0 0 8px; font-size:20px;">Tidak ada transaksi ditemukan</h2>
      <p class="muted" style="margin:0 0 16px;">Ubah filter pencarian atau buat transaksi kasir baru.</p>
      <a href="/transaksi/baru" class="btn-primary">Terima Cucian Baru</a>
    </div>
  <?php else: ?>
    <div class="sharp-card table-wrap">
      <table class="data-table tabular-nums">
        <thead>
          <tr><th>ID Nota</th><th>Pelanggan</th><th>Kasir</th><th>Masuk / Estimasi</th><th>Total</th><th>Status Bayar</th><th style="text-align:right;">Aksi</th></tr>
        </thead>
        <tbody>
          <?php foreach ($list as $t): ?>
            <tr>
              <td>
                <a href="/transaksi/<?= h($t['id_transaksi']) ?>" class="font-mono-label" style="font-weight:700; color:var(--primary); text-decoration:underline;">
                  <?= h($t['id_transaksi']) ?>
                </a>
                <div class="muted" style="font-size:12px;"><?= (int) $t['jumlah_item'] ?> item</div>
              </td>
              <td>
                <strong><?= h($t['nama_pelanggan']) ?></strong>
                <div class="muted" style="font-size:12px;"><?= h($t['hp_pelanggan']) ?></div>
              </td>
              <td><?= h($t['nama_kasir']) ?></td>
              <td>
                <div><?= formatDate($t['tgl_transaksi']) ?></div>
                <div class="muted" style="font-size:12px;">Est: <?= formatDate($t['tgl_estimasi']) ?></div>
              </td>
              <td><strong><?= formatRupiah($t['total_bayar']) ?></strong></td>
              <td><?= statusTag($t['status_bayar'], $t['status_bayar'] === 'LUNAS' ? 'primary' : 'alert') ?></td>
              <td style="text-align:right; white-space:nowrap;">
                <div class="flex-row" style="justify-content:flex-end;">
                  <a href="/transaksi/<?= h($t['id_transaksi']) ?>" class="btn-secondary btn-sm">Nota</a>
                  <?php if ($t['status_bayar'] === 'BELUM LUNAS'): ?>
                    <form method="POST" action="/transaksi">
                      <input type="hidden" name="_csrf" value="<?= h(csrfToken()) ?>">
                      <input type="hidden" name="action" value="lunas">
                      <input type="hidden" name="id_transaksi" value="<?= h($t['id_transaksi']) ?>">
                      <button type="submit" class="btn-outline btn-sm"><?= iconSvg('check') ?><span>Lunas</span></button>
                    </form>
                  <?php endif; ?>
                  <?php if ($user['role'] === 'PEMILIK'): ?>
                    <form method="POST" action="/transaksi" onsubmit="return confirm('Hapus transaksi <?= h($t['id_transaksi']) ?>? Seluruh detail layanan, tracking, pemakaian bahan, dan pengiriman terkait akan ikut terhapus (ON DELETE CASCADE).');">
                      <input type="hidden" name="_csrf" value="<?= h(csrfToken()) ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id_transaksi" value="<?= h($t['id_transaksi']) ?>">
                      <button type="submit" class="btn-danger btn-sm">Hapus</button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php renderFooter(); ?>
