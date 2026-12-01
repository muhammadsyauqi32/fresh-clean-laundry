<?php
declare(strict_types=1);

$user = requireRole(['PEMILIK']);
$pdo = getDb();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verifyCsrf();
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'create') {
            $nama = trim((string) ($_POST['nama_pegawai'] ?? ''));
            $noHp = trim((string) ($_POST['no_hp'] ?? ''));
            $peran = (string) ($_POST['peran'] ?? '');
            if ($nama === '' || $noHp === '' || !in_array($peran, ['KASIR', 'PETUGAS_CUCI', 'KURIR'], true)) {
                throw new RuntimeException('Nama, No. HP, dan peran pegawai wajib diisi.');
            }

            withTransaction(function (PDO $tx) use ($nama, $noHp, $peran) {
                $id = generateNextId($tx, 'pegawai', 'id_pegawai', 'PG');
                $tx->prepare("INSERT INTO pegawai (id_pegawai, nama_pegawai, no_hp) VALUES (?, ?, ?)")->execute([$id, $nama, $noHp]);

                if ($peran === 'KASIR') {
                    $shift = trim((string) ($_POST['shift_kerja'] ?? ''));
                    if ($shift === '') throw new RuntimeException('Shift kerja wajib diisi untuk Kasir.');
                    $tx->prepare("INSERT INTO kasir (id_pegawai, shift_kerja) VALUES (?, ?)")->execute([$id, $shift]);
                } elseif ($peran === 'PETUGAS_CUCI') {
                    $area = trim((string) ($_POST['area_kerja'] ?? ''));
                    if ($area === '') throw new RuntimeException('Area kerja wajib diisi untuk Petugas Cuci.');
                    $tx->prepare("INSERT INTO petugas_cuci (id_pegawai, area_kerja) VALUES (?, ?)")->execute([$id, $area]);
                } elseif ($peran === 'KURIR') {
                    $kend = trim((string) ($_POST['kendaraan'] ?? ''));
                    $areaK = trim((string) ($_POST['area_pengiriman'] ?? ''));
                    if ($kend === '' || $areaK === '') throw new RuntimeException('Kendaraan dan area pengiriman wajib diisi untuk Kurir.');
                    $tx->prepare("INSERT INTO kurir (id_pegawai, kendaraan, area_pengiriman) VALUES (?, ?, ?)")->execute([$id, $kend, $areaK]);
                }
            });
            setFlash('success', "Pegawai {$nama} ({$peran}) berhasil ditambahkan.");
            redirect('/pegawai');
        }

        if ($action === 'delete') {
            $id = trim((string) ($_POST['id_pegawai'] ?? ''));
            $pdo->prepare("DELETE FROM pegawai WHERE id_pegawai = ?")->execute([$id]);
            setFlash('success', "Pegawai {$id} dihapus.");
            redirect('/pegawai');
        }
    } catch (Throwable $e) {
        $error = friendlyPgError($e);
    }
}

$roleFilter = strtoupper(trim((string) ($_GET['role'] ?? 'ALL')));
$rows = $pdo->query("
    SELECT p.id_pegawai, p.nama_pegawai, p.no_hp,
           k.shift_kerja, pc.area_kerja, kr.kendaraan, kr.area_pengiriman
    FROM pegawai p
    LEFT JOIN kasir k ON p.id_pegawai = k.id_pegawai
    LEFT JOIN petugas_cuci pc ON p.id_pegawai = pc.id_pegawai
    LEFT JOIN kurir kr ON p.id_pegawai = kr.id_pegawai
    ORDER BY p.id_pegawai ASC
")->fetchAll();

$list = [];
foreach ($rows as $r) {
    $peran = 'LAINNYA';
    if ($r['shift_kerja']) $peran = 'KASIR';
    elseif ($r['area_kerja']) $peran = 'PETUGAS_CUCI';
    elseif ($r['kendaraan']) $peran = 'KURIR';
    $r['peran'] = $peran;
    if ($roleFilter === 'ALL' || $peran === $roleFilter) {
        $list[] = $r;
    }
}

renderHeader('Data Pegawai', '/pegawai');
?>
<div class="container page-section stack-lg">
  <div>
    <h1 style="margin:0 0 6px; font-size: clamp(26px, 3.5vw, 38px); font-weight:500;">Data Pegawai &amp; Spesialisasi Peran</h1>
    <p class="muted" style="margin:0;">Pengelolaan tabel PEGAWAI dan subclass KASIR, PETUGAS_CUCI, serta KURIR dalam satu transaksi atomik.</p>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert-box error" role="alert"><?= h($error) ?></div>
  <?php endif; ?>

  <div class="grid-3" style="gap:24px; align-items:start;">
    <div class="sharp-card" style="padding:24px;">
      <h2 style="margin:0 0 16px; font-size:20px; font-weight:500;">Tambah Pegawai Baru</h2>
      <form method="POST" action="/pegawai" class="stack-sm">
        <input type="hidden" name="_csrf" value="<?= h(csrfToken()) ?>">
        <input type="hidden" name="action" value="create">
        <div>
          <label for="pg-nama" class="field-label">Nama Pegawai (Maks. 40 karakter)</label>
          <input id="pg-nama" name="nama_pegawai" type="text" maxlength="40" required class="input-field">
        </div>
        <div>
          <label for="pg-hp" class="field-label">Nomor HP (Unik, 10-15 digit)</label>
          <input id="pg-hp" name="no_hp" type="text" maxlength="15" required class="input-field">
        </div>
        <div>
          <label for="pg-peran" class="field-label">Spesialisasi Peran</label>
          <select id="pg-peran" name="peran" class="input-field" onchange="toggleSubRole(this.value)">
            <option value="KASIR">Kasir</option>
            <option value="PETUGAS_CUCI">Petugas Cuci</option>
            <option value="KURIR">Kurir</option>
          </select>
        </div>
        <div id="box-kasir">
          <label for="pg-shift" class="field-label">Shift Kerja</label>
          <select id="pg-shift" name="shift_kerja" class="input-field">
            <option value="Pagi">Pagi</option>
            <option value="Siang">Siang</option>
            <option value="Malam">Malam</option>
          </select>
        </div>
        <div id="box-cuci" style="display:none;">
          <label for="pg-area" class="field-label">Area Kerja (Maks. 20 karakter)</label>
          <input id="pg-area" name="area_kerja" type="text" maxlength="20" value="Cuci" class="input-field">
        </div>
        <div id="box-kurir" style="display:none;" class="stack-sm">
          <div>
            <label for="pg-kend" class="field-label">Kendaraan (Maks. 20 karakter)</label>
            <input id="pg-kend" name="kendaraan" type="text" maxlength="20" placeholder="Motor" class="input-field">
          </div>
          <div>
            <label for="pg-areak" class="field-label">Area Pengiriman (Maks. 30 karakter)</label>
            <input id="pg-areak" name="area_pengiriman" type="text" maxlength="30" placeholder="Dramaga" class="input-field">
          </div>
        </div>
        <button type="submit" class="btn-primary" style="width:100%;">Simpan Pegawai</button>
      </form>
    </div>

    <div class="stack-md" style="grid-column: span 2;">
      <div class="flex-row">
        <?php foreach (['ALL' => 'Semua Peran', 'KASIR' => 'Kasir', 'PETUGAS_CUCI' => 'Petugas Cuci', 'KURIR' => 'Kurir'] as $val => $lbl): ?>
          <a href="/pegawai?role=<?= $val ?>" class="<?= $roleFilter === $val ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' ?>"><?= $lbl ?></a>
        <?php endforeach; ?>
      </div>

      <div class="sharp-card table-wrap">
        <table class="data-table">
          <thead>
            <tr><th>ID</th><th>Nama Pegawai</th><th>No. HP</th><th>Peran</th><th>Detail Spesialisasi</th><th style="text-align:right;">Aksi</th></tr>
          </thead>
          <tbody>
            <?php foreach ($list as $p):
                $detail = match ($p['peran']) {
                    'KASIR' => 'Shift: ' . $p['shift_kerja'],
                    'PETUGAS_CUCI' => 'Area: ' . $p['area_kerja'],
                    'KURIR' => $p['kendaraan'] . ' (' . $p['area_pengiriman'] . ')',
                    default => '-',
                };
            ?>
              <tr>
                <td class="font-mono-label" style="font-weight:700; color:var(--primary);"><?= h($p['id_pegawai']) ?></td>
                <td><strong><?= h($p['nama_pegawai']) ?></strong></td>
                <td class="tabular-nums"><?= h($p['no_hp']) ?></td>
                <td><?= statusTag(str_replace('_', ' ', $p['peran']), 'primary') ?></td>
                <td style="font-size:14px;"><?= h($detail) ?></td>
                <td style="text-align:right;">
                  <form method="POST" action="/pegawai" onsubmit="return confirm('Hapus pegawai <?= h($p['nama_pegawai']) ?>?');">
                    <input type="hidden" name="_csrf" value="<?= h(csrfToken()) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id_pegawai" value="<?= h($p['id_pegawai']) ?>">
                    <button type="submit" class="btn-danger btn-sm">Hapus</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<script>
  function toggleSubRole(val) {
    document.getElementById('box-kasir').style.display = val === 'KASIR' ? 'block' : 'none';
    document.getElementById('box-cuci').style.display = val === 'PETUGAS_CUCI' ? 'block' : 'none';
    document.getElementById('box-kurir').style.display = val === 'KURIR' ? 'block' : 'none';
  }
</script>
<?php renderFooter(); ?>
