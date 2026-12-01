<?php
declare(strict_types=1);

$user = requireRole(['PEMILIK', 'KASIR']);
$pdo = getDb();
$error = '';
$editItem = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verifyCsrf();
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'create') {
            $nama = trim((string) ($_POST['nama_pelanggan'] ?? ''));
            $noHp = trim((string) ($_POST['no_hp'] ?? ''));
            $alamat = trim((string) ($_POST['alamat'] ?? ''));
            if ($nama === '' || strlen(preg_replace('/\s+/', '', $noHp)) < 10 || $alamat === '') {
                throw new RuntimeException('Nama, No. HP (minimal 10 digit), dan alamat wajib diisi.');
            }
            withTransaction(function (PDO $tx) use ($nama, $noHp, $alamat) {
                $id = generateNextId($tx, 'pelanggan', 'id_pelanggan', 'PL');
                $stmt = $tx->prepare("INSERT INTO pelanggan (id_pelanggan, nama_pelanggan, no_hp, alamat) VALUES (?, ?, ?, ?)");
                $stmt->execute([$id, $nama, $noHp, $alamat]);
            });
            setFlash('success', "Pelanggan {$nama} berhasil ditambahkan.");
            redirect('/pelanggan');
        }

        if ($action === 'update') {
            $id = trim((string) ($_POST['id_pelanggan'] ?? ''));
            $nama = trim((string) ($_POST['nama_pelanggan'] ?? ''));
            $noHp = trim((string) ($_POST['no_hp'] ?? ''));
            $alamat = trim((string) ($_POST['alamat'] ?? ''));
            if ($id === '' || $nama === '' || strlen(preg_replace('/\s+/', '', $noHp)) < 10 || $alamat === '') {
                throw new RuntimeException('Data pelanggan tidak lengkap atau No. HP kurang dari 10 digit.');
            }
            $stmt = $pdo->prepare("UPDATE pelanggan SET nama_pelanggan = ?, no_hp = ?, alamat = ? WHERE id_pelanggan = ?");
            $stmt->execute([$nama, $noHp, $alamat, $id]);
            setFlash('success', "Data pelanggan {$id} diperbarui.");
            redirect('/pelanggan');
        }

        if ($action === 'delete') {
            $id = trim((string) ($_POST['id_pelanggan'] ?? ''));
            $stmt = $pdo->prepare("DELETE FROM pelanggan WHERE id_pelanggan = ?");
            $stmt->execute([$id]);
            setFlash('success', "Pelanggan {$id} dihapus.");
            redirect('/pelanggan');
        }
    } catch (Throwable $e) {
        $error = friendlyPgError($e);
    }
}

$q = trim((string) ($_GET['q'] ?? ''));
$editId = trim((string) ($_GET['edit'] ?? ''));
if ($editId !== '') {
    $st = $pdo->prepare("SELECT * FROM pelanggan WHERE id_pelanggan = ?");
    $st->execute([$editId]);
    $editItem = $st->fetch() ?: null;
}

if ($q !== '') {
    $st = $pdo->prepare("SELECT * FROM pelanggan WHERE nama_pelanggan ILIKE ? OR no_hp ILIKE ? OR id_pelanggan ILIKE ? ORDER BY id_pelanggan ASC");
    $like = "%{$q}%";
    $st->execute([$like, $like, $like]);
    $list = $st->fetchAll();
} else {
    $list = $pdo->query("SELECT * FROM pelanggan ORDER BY id_pelanggan ASC")->fetchAll();
}

renderHeader('Data Pelanggan', '/pelanggan');
?>
<div class="container page-section stack-lg">
  <div class="flex-between">
    <div>
      <h1 style="margin:0 0 6px; font-size: clamp(26px, 3.5vw, 38px); font-weight:500;">Data Master Pelanggan</h1>
      <p class="muted" style="margin:0;">Kelola profil pelanggan, nomor HP unik (minimal 10 digit), dan alamat antar-jemput.</p>
    </div>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert-box error" role="alert"><?= h($error) ?></div>
  <?php endif; ?>

  <div class="grid-3" style="gap:24px; align-items:start;">
    <div class="sharp-card" style="padding:24px;">
      <h2 style="margin:0 0 16px; font-size:20px; font-weight:500;">
        <?= $editItem ? 'Edit Pelanggan ' . h($editItem['id_pelanggan']) : 'Tambah Pelanggan Baru' ?>
      </h2>
      <form method="POST" action="/pelanggan" class="stack-sm">
        <input type="hidden" name="_csrf" value="<?= h(csrfToken()) ?>">
        <input type="hidden" name="action" value="<?= $editItem ? 'update' : 'create' ?>">
        <?php if ($editItem): ?>
          <input type="hidden" name="id_pelanggan" value="<?= h($editItem['id_pelanggan']) ?>">
        <?php endif; ?>

        <div>
          <label for="pl-nama" class="field-label">Nama Pelanggan (Maks. 40 karakter)</label>
          <input id="pl-nama" name="nama_pelanggan" type="text" maxlength="40" required value="<?= h($editItem['nama_pelanggan'] ?? '') ?>" class="input-field">
        </div>
        <div>
          <label for="pl-hp" class="field-label">Nomor HP (10-15 digit, Unik)</label>
          <input id="pl-hp" name="no_hp" type="text" minlength="10" maxlength="15" required value="<?= h($editItem['no_hp'] ?? '') ?>" class="input-field">
        </div>
        <div>
          <label for="pl-alamat" class="field-label">Alamat Lengkap</label>
          <textarea id="pl-alamat" name="alamat" rows="3" required class="input-field"><?= h($editItem['alamat'] ?? '') ?></textarea>
        </div>
        <div class="flex-row" style="padding-top:6px;">
          <button type="submit" class="btn-primary" style="flex:1;"><?= $editItem ? 'Simpan Perubahan' : 'Tambah Pelanggan' ?></button>
          <?php if ($editItem): ?>
            <a href="/pelanggan" class="btn-secondary">Batal</a>
          <?php endif; ?>
        </div>
      </form>
    </div>

    <div class="stack-md" style="grid-column: span 2;">
      <form method="GET" action="/pelanggan" class="flex-row">
        <input type="text" name="q" value="<?= h($q) ?>" placeholder="Cari nama, No. HP, atau ID (PL...)" aria-label="Cari pelanggan" class="input-pill" style="flex:1;">
        <button type="submit" class="btn-outline"><?= iconSvg('search') ?><span>Cari</span></button>
      </form>

      <?php if (count($list) === 0): ?>
        <div class="sharp-surface" style="padding:32px; text-align:center;"><p class="muted" style="margin:0;">Tidak ada data pelanggan ditemukan.</p></div>
      <?php else: ?>
        <div class="sharp-card table-wrap">
          <table class="data-table">
            <thead>
              <tr><th>ID</th><th>Nama</th><th>No. HP</th><th>Alamat</th><th style="text-align:right;">Aksi</th></tr>
            </thead>
            <tbody>
              <?php foreach ($list as $p): ?>
                <tr>
                  <td class="font-mono-label" style="font-weight:700; color:var(--primary);"><?= h($p['id_pelanggan']) ?></td>
                  <td><strong><?= h($p['nama_pelanggan']) ?></strong></td>
                  <td class="tabular-nums"><?= h($p['no_hp']) ?></td>
                  <td><?= h($p['alamat']) ?></td>
                  <td style="text-align:right; white-space:nowrap;">
                    <div class="flex-row" style="justify-content:flex-end;">
                      <a href="/pelanggan?edit=<?= h($p['id_pelanggan']) ?>" class="btn-secondary btn-sm">Edit</a>
                      <form method="POST" action="/pelanggan" onsubmit="return confirm('Hapus pelanggan <?= h($p['nama_pelanggan']) ?>?');">
                        <input type="hidden" name="_csrf" value="<?= h(csrfToken()) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id_pelanggan" value="<?= h($p['id_pelanggan']) ?>">
                        <button type="submit" class="btn-danger btn-sm">Hapus</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php renderFooter(); ?>
