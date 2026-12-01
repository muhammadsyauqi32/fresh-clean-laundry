<?php
declare(strict_types=1);

$user = requireRole(['PEMILIK']);
$pdo = getDb();
$error = '';
$editItem = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verifyCsrf();
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'create') {
            $nama = trim((string) ($_POST['nama_layanan'] ?? ''));
            $harga = (float) ($_POST['harga_per_satuan'] ?? 0);
            if ($nama === '' || $harga <= 0) {
                throw new RuntimeException('Nama layanan wajib diisi dan harga harus lebih dari 0.');
            }
            withTransaction(function (PDO $tx) use ($nama, $harga) {
                $id = generateNextId($tx, 'layanan', 'id_layanan', 'L');
                $tx->prepare("INSERT INTO layanan (id_layanan, nama_layanan, harga_per_satuan) VALUES (?, ?, ?)")->execute([$id, $nama, $harga]);
            });
            setFlash('success', "Layanan {$nama} berhasil ditambahkan.");
            redirect('/layanan');
        }

        if ($action === 'update') {
            $id = trim((string) ($_POST['id_layanan'] ?? ''));
            $nama = trim((string) ($_POST['nama_layanan'] ?? ''));
            $harga = (float) ($_POST['harga_per_satuan'] ?? 0);
            if ($id === '' || $nama === '' || $harga <= 0) {
                throw new RuntimeException('Nama layanan dan harga (> 0) wajib diisi.');
            }
            $pdo->prepare("UPDATE layanan SET nama_layanan = ?, harga_per_satuan = ? WHERE id_layanan = ?")->execute([$nama, $harga, $id]);
            setFlash('success', "Tarif layanan {$id} diperbarui.");
            redirect('/layanan');
        }

        if ($action === 'delete') {
            $id = trim((string) ($_POST['id_layanan'] ?? ''));
            $pdo->prepare("DELETE FROM layanan WHERE id_layanan = ?")->execute([$id]);
            setFlash('success', "Layanan {$id} dihapus.");
            redirect('/layanan');
        }
    } catch (Throwable $e) {
        $error = friendlyPgError($e);
    }
}

$editId = trim((string) ($_GET['edit'] ?? ''));
if ($editId !== '') {
    $st = $pdo->prepare("SELECT * FROM layanan WHERE id_layanan = ?");
    $st->execute([$editId]);
    $editItem = $st->fetch() ?: null;
}

$list = $pdo->query("SELECT * FROM layanan ORDER BY id_layanan ASC")->fetchAll();

renderHeader('Katalog Layanan', '/layanan');
?>
<div class="container page-section stack-lg">
  <div>
    <h1 style="margin:0 0 6px; font-size: clamp(26px, 3.5vw, 38px); font-weight:500;">Katalog Layanan &amp; Tarif</h1>
    <p class="muted" style="margin:0;">Kelola jenis layanan cuci dan tarif per satuan (khusus Pemilik).</p>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert-box error" role="alert"><?= h($error) ?></div>
  <?php endif; ?>

  <div class="grid-3" style="gap:24px; align-items:start;">
    <div class="sharp-card" style="padding:24px;">
      <h2 style="margin:0 0 16px; font-size:20px; font-weight:500;">
        <?= $editItem ? 'Edit Layanan ' . h($editItem['id_layanan']) : 'Tambah Layanan Baru' ?>
      </h2>
      <form method="POST" action="/layanan" class="stack-sm">
        <input type="hidden" name="_csrf" value="<?= h(csrfToken()) ?>">
        <input type="hidden" name="action" value="<?= $editItem ? 'update' : 'create' ?>">
        <?php if ($editItem): ?>
          <input type="hidden" name="id_layanan" value="<?= h($editItem['id_layanan']) ?>">
        <?php endif; ?>

        <div>
          <label for="lay-nama" class="field-label">Nama Layanan (Unik, maks. 30 karakter)</label>
          <input id="lay-nama" name="nama_layanan" type="text" maxlength="30" required value="<?= h($editItem['nama_layanan'] ?? '') ?>" class="input-field">
        </div>
        <div>
          <label for="lay-harga" class="field-label">Harga per Satuan (Rp &gt; 0)</label>
          <input id="lay-harga" name="harga_per_satuan" type="number" step="0.01" min="1" required value="<?= h($editItem['harga_per_satuan'] ?? '') ?>" class="input-field tabular-nums">
        </div>
        <div class="flex-row" style="padding-top:6px;">
          <button type="submit" class="btn-primary" style="flex:1;"><?= $editItem ? 'Simpan Perubahan' : 'Tambah Layanan' ?></button>
          <?php if ($editItem): ?>
            <a href="/layanan" class="btn-secondary">Batal</a>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <div class="sharp-card table-wrap" style="grid-column: span 2;">
      <table class="data-table tabular-nums">
        <thead>
          <tr><th>ID</th><th>Nama Layanan</th><th>Harga per Satuan</th><th style="text-align:right;">Aksi</th></tr>
        </thead>
        <tbody>
          <?php foreach ($list as $item): ?>
            <tr>
              <td class="font-mono-label" style="font-weight:700; color:var(--primary);"><?= h($item['id_layanan']) ?></td>
              <td><strong><?= h($item['nama_layanan']) ?></strong></td>
              <td><strong><?= formatRupiah($item['harga_per_satuan']) ?></strong></td>
              <td style="text-align:right; white-space:nowrap;">
                <div class="flex-row" style="justify-content:flex-end;">
                  <a href="/layanan?edit=<?= h($item['id_layanan']) ?>" class="btn-secondary btn-sm">Edit</a>
                  <form method="POST" action="/layanan" onsubmit="return confirm('Hapus layanan <?= h($item['nama_layanan']) ?>?');">
                    <input type="hidden" name="_csrf" value="<?= h(csrfToken()) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id_layanan" value="<?= h($item['id_layanan']) ?>">
                    <button type="submit" class="btn-danger btn-sm">Hapus</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php renderFooter(); ?>
