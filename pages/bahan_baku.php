<?php
declare(strict_types=1);

$user = requireRole(['PEMILIK', 'PETUGAS_CUCI']);
$pdo = getDb();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verifyCsrf();
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'create') {
            $nama = trim((string) ($_POST['nama_bahan'] ?? ''));
            $stok = (float) ($_POST['stok_tersedia'] ?? 0);
            $satuan = trim((string) ($_POST['satuan'] ?? ''));
            if ($nama === '' || $stok < 0 || $satuan === '') {
                throw new RuntimeException('Nama bahan, stok awal (>= 0), dan satuan wajib diisi.');
            }
            withTransaction(function (PDO $tx) use ($nama, $stok, $satuan) {
                $id = generateNextId($tx, 'bahan_baku', 'id_bahan', 'B');
                $tx->prepare("INSERT INTO bahan_baku (id_bahan, nama_bahan, stok_tersedia, satuan) VALUES (?, ?, ?, ?)")
                   ->execute([$id, $nama, $stok, $satuan]);
            });
            setFlash('success', "Bahan baku {$nama} berhasil ditambahkan.");
            redirect('/bahan-baku');
        }

        if ($action === 'restock') {
            $id = trim((string) ($_POST['id_bahan'] ?? ''));
            $tambah = (float) ($_POST['tambah_stok'] ?? 0);
            if ($id === '' || $tambah <= 0) {
                throw new RuntimeException('Jumlah penambahan stok harus lebih dari 0.');
            }
            $pdo->prepare("UPDATE bahan_baku SET stok_tersedia = stok_tersedia + ? WHERE id_bahan = ?")->execute([$tambah, $id]);
            setFlash('success', "Stok bahan {$id} ditambah sebanyak {$tambah}.");
            redirect('/bahan-baku');
        }

        if ($action === 'delete') {
            if ($user['role'] !== 'PEMILIK') {
                throw new RuntimeException('Hanya Pemilik yang dapat menghapus bahan baku.');
            }
            $id = trim((string) ($_POST['id_bahan'] ?? ''));
            $pdo->prepare("DELETE FROM bahan_baku WHERE id_bahan = ?")->execute([$id]);
            setFlash('success', "Bahan baku {$id} dihapus.");
            redirect('/bahan-baku');
        }
    } catch (Throwable $e) {
        $error = friendlyPgError($e);
    }
}

$tab = (string) ($_GET['tab'] ?? 'stok');
$list = $pdo->query("SELECT * FROM bahan_baku ORDER BY id_bahan ASC")->fetchAll();
$riwayat = $pdo->query("
    SELECT pb.id_penggunaan, pb.jumlah_terpakai, bb.nama_bahan, bb.satuan,
           pt.tahapan, dt.id_detail, dt.id_transaksi, pg.nama_pegawai AS nama_petugas
    FROM penggunaan_bahan pb
    JOIN bahan_baku bb ON pb.id_bahan = bb.id_bahan
    JOIN progress_track pt ON pb.id_progress = pt.id_progress
    JOIN detail_transaksi dt ON pt.id_detail = dt.id_detail
    JOIN pegawai pg ON pt.id_pegawai = pg.id_pegawai
    ORDER BY pb.id_penggunaan DESC
")->fetchAll();

renderHeader('Bahan Baku & Stok', '/bahan-baku');
?>
<div class="container page-section stack-lg">
  <div>
    <h1 style="margin:0 0 6px; font-size: clamp(26px, 3.5vw, 38px); font-weight:500;">Bahan Baku &amp; Kontrol Stok</h1>
    <p class="muted" style="margin:0;">Stok berkurang otomatis saat Petugas Cuci mencatat pemakaian pada proses cuci.</p>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert-box error" role="alert"><?= h($error) ?></div>
  <?php endif; ?>

  <div class="flex-row">
    <a href="/bahan-baku?tab=stok" class="<?= $tab === 'stok' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' ?>">Stok Bahan Baku (<?= count($list) ?>)</a>
    <a href="/bahan-baku?tab=riwayat" class="<?= $tab === 'riwayat' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' ?>">Riwayat Pemakaian (<?= count($riwayat) ?>)</a>
  </div>

  <?php if ($tab === 'stok'): ?>
    <div class="grid-3" style="gap:24px; align-items:start;">
      <div class="sharp-card" style="padding:24px;">
        <h2 style="margin:0 0 16px; font-size:20px; font-weight:500;">Tambah Bahan Baru</h2>
        <form method="POST" action="/bahan-baku" class="stack-sm">
          <input type="hidden" name="_csrf" value="<?= h(csrfToken()) ?>">
          <input type="hidden" name="action" value="create">
          <div>
            <label for="bb-nama" class="field-label">Nama Bahan (Unik)</label>
            <input id="bb-nama" name="nama_bahan" type="text" required class="input-field">
          </div>
          <div class="grid-2">
            <div>
              <label for="bb-stok" class="field-label">Stok Awal</label>
              <input id="bb-stok" name="stok_tersedia" type="number" step="0.01" min="0" value="10" required class="input-field tabular-nums">
            </div>
            <div>
              <label for="bb-sat" class="field-label">Satuan</label>
              <input id="bb-sat" name="satuan" type="text" value="Liter" required class="input-field">
            </div>
          </div>
          <button type="submit" class="btn-primary" style="width:100%;">Simpan Bahan</button>
        </form>
      </div>

      <div class="sharp-card table-wrap" style="grid-column: span 2;">
        <table class="data-table tabular-nums">
          <thead>
            <tr><th>ID</th><th>Nama Bahan</th><th>Stok Tersedia</th><th>Satuan</th><th style="text-align:right;">Restock / Aksi</th></tr>
          </thead>
          <tbody>
            <?php foreach ($list as $b): ?>
              <tr>
                <td class="font-mono-label" style="font-weight:700; color:var(--primary);"><?= h($b['id_bahan']) ?></td>
                <td><strong><?= h($b['nama_bahan']) ?></strong></td>
                <td style="font-weight:600; color:<?= (float) $b['stok_tersedia'] <= 15 ? 'var(--accent-alert)' : 'var(--text)' ?>;">
                  <?= formatNumber($b['stok_tersedia']) ?>
                </td>
                <td><?= h($b['satuan']) ?></td>
                <td style="text-align:right; white-space:nowrap;">
                  <div class="flex-row" style="justify-content:flex-end;">
                    <form method="POST" action="/bahan-baku" class="flex-row" style="gap:6px;">
                      <input type="hidden" name="_csrf" value="<?= h(csrfToken()) ?>">
                      <input type="hidden" name="action" value="restock">
                      <input type="hidden" name="id_bahan" value="<?= h($b['id_bahan']) ?>">
                      <input type="number" name="tambah_stok" step="0.01" min="0.01" value="5" class="input-field" style="width:80px; min-height:36px; padding:4px 8px;" aria-label="Jumlah restock">
                      <button type="submit" class="btn-outline btn-sm">+ Stok</button>
                    </form>
                    <?php if ($user['role'] === 'PEMILIK'): ?>
                      <form method="POST" action="/bahan-baku" onsubmit="return confirm('Hapus bahan <?= h($b['nama_bahan']) ?>?');">
                        <input type="hidden" name="_csrf" value="<?= h(csrfToken()) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id_bahan" value="<?= h($b['id_bahan']) ?>">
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
    </div>
  <?php else: ?>
    <div class="sharp-card table-wrap">
      <table class="data-table tabular-nums">
        <thead>
          <tr><th>ID Log</th><th>Bahan Baku</th><th>Jumlah Terpakai</th><th>Transaksi / Item</th><th>Tahapan</th><th>Petugas Cuci</th></tr>
        </thead>
        <tbody>
          <?php foreach ($riwayat as $r): ?>
            <tr>
              <td class="font-mono-label" style="font-weight:700; color:var(--primary);"><?= h($r['id_penggunaan']) ?></td>
              <td><strong><?= h($r['nama_bahan']) ?></strong></td>
              <td><strong><?= formatNumber($r['jumlah_terpakai']) ?> <?= h($r['satuan']) ?></strong></td>
              <td class="font-mono-label"><?= h($r['id_transaksi']) ?> / <?= h($r['id_detail']) ?></td>
              <td><?= h($r['tahapan']) ?></td>
              <td><?= h($r['nama_petugas']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php renderFooter(); ?>
