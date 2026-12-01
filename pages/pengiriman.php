<?php
declare(strict_types=1);

$user = requireRole(['PEMILIK', 'KASIR', 'KURIR']);
$pdo = getDb();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verifyCsrf();
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'assign' && in_array($user['role'], ['PEMILIK', 'KASIR'], true)) {
            $idTrx = trim((string) ($_POST['id_transaksi'] ?? ''));
            $idKurir = trim((string) ($_POST['id_pegawai'] ?? ''));
            $alamat = trim((string) ($_POST['alamat_tujuan'] ?? ''));
            if ($idTrx === '' || $idKurir === '' || $alamat === '') {
                throw new RuntimeException('Nota, kurir, dan alamat tujuan wajib diisi.');
            }
            withTransaction(function (PDO $tx) use ($idTrx, $idKurir, $alamat) {
                $id = generateNextId($tx, 'pengiriman', 'id_pengiriman', 'KRM');
                $tx->prepare("INSERT INTO pengiriman (id_pengiriman, id_transaksi, id_pegawai, alamat_tujuan, status) VALUES (?, ?, ?, ?, 'Diproses')")
                   ->execute([$id, $idTrx, $idKurir, $alamat]);
            });
            setFlash('success', "Kurir ditugaskan untuk nota {$idTrx}.");
            redirect('/pengiriman');
        }

        if ($action === 'status') {
            if (!in_array($user['role'], ['PEMILIK', 'KURIR'], true)) {
                throw new RuntimeException('Hanya Kurir atau Pemilik yang dapat memperbarui status pengiriman.');
            }
            $idPeng = trim((string) ($_POST['id_pengiriman'] ?? ''));
            $next = trim((string) ($_POST['status'] ?? ''));
            if (!in_array($next, ['Diproses', 'Dikerjakan', 'Selesai'], true)) {
                throw new RuntimeException('Status pengiriman tidak valid.');
            }
            if ($user['role'] === 'KURIR') {
                $st = $pdo->prepare("UPDATE pengiriman SET status = ? WHERE id_pengiriman = ? AND id_pegawai = ?");
                $st->execute([$next, $idPeng, $user['id_pegawai']]);
            } else {
                $st = $pdo->prepare("UPDATE pengiriman SET status = ? WHERE id_pengiriman = ?");
                $st->execute([$next, $idPeng]);
            }
            setFlash('success', "Status pengiriman {$idPeng} diperbarui menjadi {$next}.");
            redirect('/pengiriman');
        }
    } catch (Throwable $e) {
        $error = friendlyPgError($e);
    }
}

$tab = (string) ($_GET['tab'] ?? 'aktif');
$params = [];
$where = '';
if ($user['role'] === 'KURIR') {
    $where = 'WHERE pr.id_pegawai = ?';
    $params[] = $user['id_pegawai'];
}

$st = $pdo->prepare("
    SELECT pr.id_pengiriman, pr.id_transaksi, pr.id_pegawai AS id_kurir, pr.alamat_tujuan, pr.status,
           pl.nama_pelanggan, pl.no_hp AS hp_pelanggan,
           pg.nama_pegawai AS nama_kurir, kr.kendaraan, t.tgl_estimasi
    FROM pengiriman pr
    JOIN transaksi t ON pr.id_transaksi = t.id_transaksi
    JOIN pelanggan pl ON t.id_pelanggan = pl.id_pelanggan
    JOIN kurir kr ON pr.id_pegawai = kr.id_pegawai
    JOIN pegawai pg ON kr.id_pegawai = pg.id_pegawai
    {$where}
    ORDER BY pr.id_pengiriman DESC
");
$st->execute($params);
$allRows = $st->fetchAll();

$filtered = array_values(array_filter($allRows, function ($r) use ($tab) {
    if ($tab === 'ALL') return true;
    if ($tab === 'Selesai') return $r['status'] === 'Selesai';
    return $r['status'] === 'Diproses' || $r['status'] === 'Dikerjakan';
}));

$unassigned = [];
$kurirs = [];
if (in_array($user['role'], ['PEMILIK', 'KASIR'], true)) {
    $unassigned = $pdo->query("
        SELECT t.id_transaksi, pl.nama_pelanggan, pl.alamat
        FROM transaksi t
        JOIN pelanggan pl ON t.id_pelanggan = pl.id_pelanggan
        LEFT JOIN pengiriman pr ON t.id_transaksi = pr.id_transaksi
        WHERE pr.id_pengiriman IS NULL
        ORDER BY t.tgl_transaksi DESC, t.id_transaksi DESC
    ")->fetchAll();
    $kurirs = $pdo->query("SELECT k.id_pegawai, p.nama_pegawai, k.kendaraan FROM kurir k JOIN pegawai p ON k.id_pegawai = p.id_pegawai ORDER BY k.id_pegawai ASC")->fetchAll();
}

renderHeader('Daftar Pengantaran Kurir', '/pengiriman');
?>
<div class="container page-section stack-lg">
  <div class="flex-between">
    <div>
      <h1 style="margin:0 0 6px; font-size: clamp(26px, 3.5vw, 38px); font-weight:500;">Daftar Pengantaran Kurir</h1>
      <p class="muted" style="margin:0;">Lihat alamat tujuan, hubungi pelanggan langsung, dan perbarui status pengantaran dengan satu ketukan.</p>
    </div>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert-box error" role="alert"><?= h($error) ?></div>
  <?php endif; ?>

  <?php if (count($unassigned) > 0 && in_array($user['role'], ['PEMILIK', 'KASIR'], true)): ?>
    <form method="POST" action="/pengiriman" class="sharp-surface" style="padding:20px; display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:12px; align-items:end;">
      <input type="hidden" name="_csrf" value="<?= h(csrfToken()) ?>">
      <input type="hidden" name="action" value="assign">
      <div>
        <label class="field-label">Nota Belum Ada Pengiriman</label>
        <select name="id_transaksi" class="input-field" onchange="document.getElementById('assign-alamat').value = this.options[this.selectedIndex].dataset.alamat" required>
          <?php foreach ($unassigned as $u): ?>
            <option value="<?= h($u['id_transaksi']) ?>" data-alamat="<?= h($u['alamat']) ?>"><?= h($u['id_transaksi']) ?> - <?= h($u['nama_pelanggan']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="field-label">Pilih Kurir</label>
        <select name="id_pegawai" class="input-field" required>
          <?php foreach ($kurirs as $k): ?>
            <option value="<?= h($k['id_pegawai']) ?>"><?= h($k['nama_pegawai']) ?> (<?= h($k['kendaraan']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="field-label">Alamat Tujuan</label>
        <input id="assign-alamat" name="alamat_tujuan" type="text" value="<?= h($unassigned[0]['alamat']) ?>" class="input-field" required>
      </div>
      <button type="submit" class="btn-primary btn-sm" style="min-height:44px;">Tugaskan Kurir</button>
    </form>
  <?php endif; ?>

  <div class="flex-row">
    <a href="/pengiriman?tab=aktif" class="<?= $tab === 'aktif' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' ?>">Perlu Diantar</a>
    <a href="/pengiriman?tab=Selesai" class="<?= $tab === 'Selesai' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' ?>">Sudah Selesai</a>
    <a href="/pengiriman?tab=ALL" class="<?= $tab === 'ALL' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' ?>">Semua (<?= count($allRows) ?>)</a>
  </div>

  <?php if (count($filtered) === 0): ?>
    <div class="sharp-surface" style="padding:36px; text-align:center;">
      <h2 style="margin:0 0 8px; font-size:20px;">Tidak ada tugas pengiriman di tab ini</h2>
      <p class="muted" style="margin:0;">Cek tab 'Sudah Selesai' atau tugaskan kurir baru untuk transaksi yang butuh antar-jemput.</p>
    </div>
  <?php else: ?>
    <div class="grid-3">
      <?php foreach ($filtered as $row): ?>
        <article class="sharp-card" style="padding:22px; display:flex; flex-direction:column; justify-content:space-between; gap:16px;">
          <div class="stack-sm">
            <div class="flex-between">
              <span class="font-mono-label" style="font-size:12px; font-weight:700; color:var(--primary);">
                <?= h($row['id_pengiriman']) ?> · Nota <?= h($row['id_transaksi']) ?>
              </span>
              <?= statusTag($row['status'], $row['status'] === 'Selesai' ? 'primary' : 'default') ?>
            </div>
            <div>
              <h2 style="margin:0; font-size:20px; font-weight:500;"><?= h($row['nama_pelanggan']) ?></h2>
              <a href="tel:<?= h($row['hp_pelanggan']) ?>" style="color:var(--primary); text-decoration:underline; font-size:15px; font-weight:500;">
                Hubungi: <?= h($row['hp_pelanggan']) ?>
              </a>
            </div>
            <div class="sharp-surface" style="padding:14px;">
              <div class="font-mono-label muted" style="font-size:11px; margin-bottom:4px;">Alamat Pengantaran</div>
              <div style="font-size:15px;"><?= h($row['alamat_tujuan']) ?></div>
            </div>
            <div class="flex-between muted" style="font-size:13px;">
              <span>Kurir: <strong style="color:var(--text);"><?= h($row['nama_kurir']) ?></strong></span>
              <span class="tabular-nums">Target: <?= formatDate($row['tgl_estimasi']) ?></span>
            </div>
          </div>

          <?php if ($row['status'] !== 'Selesai' && in_array($user['role'], ['PEMILIK', 'KURIR'], true)): ?>
            <div class="stack-sm" style="border-top:1px solid var(--border); padding-top:12px;">
              <?php if ($row['status'] === 'Diproses'): ?>
                <form method="POST" action="/pengiriman">
                  <input type="hidden" name="_csrf" value="<?= h(csrfToken()) ?>">
                  <input type="hidden" name="action" value="status">
                  <input type="hidden" name="id_pengiriman" value="<?= h($row['id_pengiriman']) ?>">
                  <input type="hidden" name="status" value="Dikerjakan">
                  <button type="submit" class="btn-primary" style="width:100%;"><?= iconSvg('truck') ?><span>Mulai Antar Sekarang</span></button>
                </form>
              <?php endif; ?>
              <form method="POST" action="/pengiriman">
                <input type="hidden" name="_csrf" value="<?= h(csrfToken()) ?>">
                <input type="hidden" name="action" value="status">
                <input type="hidden" name="id_pengiriman" value="<?= h($row['id_pengiriman']) ?>">
                <input type="hidden" name="status" value="Selesai">
                <button type="submit" class="<?= $row['status'] === 'Dikerjakan' ? 'btn-primary' : 'btn-outline' ?>" style="width:100%;">
                  <?= iconSvg('check') ?><span>Tandai Sudah Diterima</span>
                </button>
              </form>
            </div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php renderFooter(); ?>
