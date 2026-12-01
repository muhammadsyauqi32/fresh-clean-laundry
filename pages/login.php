<?php
declare(strict_types=1);

$selectedRole = $_GET['role'] ?? 'KASIR';
if (!in_array($selectedRole, ['KASIR', 'PETUGAS_CUCI', 'KURIR', 'PEMILIK'], true)) {
    $selectedRole = 'KASIR';
}

$error = '';
$staffOptions = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verifyCsrf();
        $role = (string) ($_POST['role'] ?? '');
        $idPegawai = trim((string) ($_POST['id_pegawai'] ?? ''));

        if ($role === 'PEMILIK') {
            loginUser([
                'id_pegawai' => 'PEMILIK',
                'nama_pegawai' => 'Pemilik Laundry',
                'role' => 'PEMILIK',
            ]);
            redirect('/dashboard');
        }

        $tableMap = [
            'KASIR' => 'kasir',
            'PETUGAS_CUCI' => 'petugas_cuci',
            'KURIR' => 'kurir',
        ];
        if (!isset($tableMap[$role]) || $idPegawai === '') {
            throw new RuntimeException('Peran atau pegawai tidak valid.');
        }

        $pdo = getDb();
        $stmt = $pdo->prepare("
            SELECT p.id_pegawai, p.nama_pegawai
            FROM pegawai p
            INNER JOIN {$tableMap[$role]} s ON p.id_pegawai = s.id_pegawai
            WHERE p.id_pegawai = ?
        ");
        $stmt->execute([$idPegawai]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Pegawai tidak terdaftar pada peran tersebut.');
        }

        loginUser([
            'id_pegawai' => $row['id_pegawai'],
            'nama_pegawai' => $row['nama_pegawai'],
            'role' => $role,
        ]);
        redirect('/dashboard');
    } catch (Throwable $e) {
        $error = friendlyPgError($e);
    }
}

try {
    $pdo = getDb();
    $rows = $pdo->query("
        SELECT p.id_pegawai, p.nama_pegawai, k.shift_kerja, pc.area_kerja, kr.kendaraan
        FROM pegawai p
        LEFT JOIN kasir k ON p.id_pegawai = k.id_pegawai
        LEFT JOIN petugas_cuci pc ON p.id_pegawai = pc.id_pegawai
        LEFT JOIN kurir kr ON p.id_pegawai = kr.id_pegawai
        ORDER BY p.id_pegawai ASC
    ")->fetchAll();

    foreach ($rows as $r) {
        if ($r['shift_kerja']) {
            $staffOptions[] = ['id_pegawai' => $r['id_pegawai'], 'nama_pegawai' => $r['nama_pegawai'], 'role' => 'KASIR', 'detail' => $r['shift_kerja']];
        }
        if ($r['area_kerja']) {
            $staffOptions[] = ['id_pegawai' => $r['id_pegawai'], 'nama_pegawai' => $r['nama_pegawai'], 'role' => 'PETUGAS_CUCI', 'detail' => $r['area_kerja']];
        }
        if ($r['kendaraan']) {
            $staffOptions[] = ['id_pegawai' => $r['id_pegawai'], 'nama_pegawai' => $r['nama_pegawai'], 'role' => 'KURIR', 'detail' => $r['kendaraan']];
        }
    }
} catch (Throwable $e) {
    $error = $error ?: friendlyPgError($e);
}

$roleCards = [
    ['value' => 'KASIR', 'title' => 'Kasir', 'desc' => 'Terima cucian, buat nota, dan tandai pembayaran lunas', 'icon' => 'receipt'],
    ['value' => 'PETUGAS_CUCI', 'title' => 'Petugas Cuci', 'desc' => 'Catat proses cuci, setrika, packaging & pemakaian deterjen', 'icon' => 'washer'],
    ['value' => 'KURIR', 'title' => 'Kurir', 'desc' => 'Lihat daftar alamat pengantaran dan selesaikan pengiriman', 'icon' => 'truck'],
    ['value' => 'PEMILIK', 'title' => 'Pemilik Laundry', 'desc' => 'Akses penuh laporan pendapatan, harga layanan & pegawai', 'icon' => 'chart'],
];

$filteredStaff = array_values(array_filter($staffOptions, fn($s) => $s['role'] === $selectedRole));

renderHeader('Masuk ke Ruang Kerja', '/login');
?>
<div class="container page-section" style="max-width: 720px;">
  <div class="sharp-card stack-lg" style="padding: 32px;">
    <div>
      <h1 style="margin:0 0 8px; font-size:32px; font-weight:500;">Masuk ke Ruang Kerja</h1>
      <p class="muted" style="margin:0;">Langkah 1: Pilih tugas Anda hari ini. Langkah 2: Ketuk nama Anda untuk langsung mulai bekerja.</p>
    </div>

    <?php if ($error !== ''): ?>
      <div class="alert-box error" role="alert"><?= h($error) ?></div>
    <?php endif; ?>

    <div>
      <div style="font-size:14px; font-weight:600; margin-bottom:12px;">1. Pilih Tugas Anda</div>
      <div class="grid-2">
        <?php foreach ($roleCards as $rc):
            $active = $selectedRole === $rc['value'];
        ?>
          <a href="/login?role=<?= h($rc['value']) ?>"
             style="padding:16px; border:1px solid <?= $active ? 'var(--primary)' : 'var(--border)' ?>; background:<?= $active ? 'var(--accent-soft)' : 'var(--bg)' ?>; display:flex; align-items:flex-start; gap:12px;">
            <div style="padding:8px; border:1px solid <?= $active ? 'var(--primary)' : 'var(--border)' ?>; background:var(--bg); color:<?= $active ? 'var(--primary)' : 'var(--text)' ?>;">
              <?= iconSvg($rc['icon']) ?>
            </div>
            <div>
              <div style="font-weight:600; font-size:16px;"><?= h($rc['title']) ?></div>
              <div class="muted" style="font-size:13px; margin-top:2px;"><?= h($rc['desc']) ?></div>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <div style="border-top:1px solid var(--border); padding-top:24px;">
      <div style="font-size:14px; font-weight:600; margin-bottom:12px;">
        2. <?= $selectedRole === 'PEMILIK' ? 'Masuk sebagai Pemilik' : 'Ketuk Nama Anda untuk Masuk' ?>
      </div>

      <?php if ($selectedRole === 'PEMILIK'): ?>
        <form method="POST" action="/login">
          <input type="hidden" name="_csrf" value="<?= h(csrfToken()) ?>">
          <input type="hidden" name="role" value="PEMILIK">
          <button type="submit" class="btn-primary" style="width:100%;">Masuk sebagai Pemilik Laundry</button>
        </form>
      <?php elseif (count($filteredStaff) === 0): ?>
        <div class="sharp-surface" style="padding:20px; font-size:14px;">
          Belum ada pegawai terdaftar untuk tugas ini. Silakan masuk sebagai Pemilik untuk menambahkan pegawai atau jalankan <code>php db/setup.php</code>.
        </div>
      <?php else: ?>
        <div class="stack-sm">
          <?php foreach ($filteredStaff as $s): ?>
            <form method="POST" action="/login" class="sharp-surface flex-between" style="padding:16px;">
              <input type="hidden" name="_csrf" value="<?= h(csrfToken()) ?>">
              <input type="hidden" name="role" value="<?= h($selectedRole) ?>">
              <input type="hidden" name="id_pegawai" value="<?= h($s['id_pegawai']) ?>">
              <div>
                <div style="font-weight:600; font-size:17px;"><?= h($s['nama_pegawai']) ?></div>
                <div class="muted" style="font-size:13px;"><?= h($s['detail']) ?> (<?= h($s['id_pegawai']) ?>)</div>
              </div>
              <button type="submit" class="btn-primary btn-sm">Masuk</button>
            </form>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php renderFooter(); ?>
