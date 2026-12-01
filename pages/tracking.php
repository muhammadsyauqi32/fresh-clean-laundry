<?php
declare(strict_types=1);

$user = requireRole(['PEMILIK', 'PETUGAS_CUCI', 'KASIR']);
$pdo = getDb();
$error = '';
$stages = ['Mencuci', 'Pengeringan', 'Menyetrika', 'Packaging'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verifyCsrf();
        if (!in_array($user['role'], ['PEMILIK', 'PETUGAS_CUCI'], true)) {
            throw new RuntimeException('Hanya Pemilik atau Petugas Cuci yang dapat mengubah proses cuci.');
        }
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'quick_status') {
            $idProgress = trim((string) ($_POST['id_progress'] ?? ''));
            $nextStatus = trim((string) ($_POST['status'] ?? ''));
            if (!in_array($nextStatus, ['Pending', 'In Progress', 'Completed'], true)) {
                throw new RuntimeException('Status tidak valid.');
            }
            $pdo->prepare("UPDATE progress_track SET status = ? WHERE id_progress = ?")->execute([$nextStatus, $idProgress]);
            setFlash('success', "Status tahapan diperbarui menjadi {$nextStatus}.");
            redirect('/tracking');
        }

        if ($action === 'add_progress') {
            $idDetail = trim((string) ($_POST['id_detail'] ?? ''));
            $tahapan = trim((string) ($_POST['tahapan'] ?? ''));
            $status = trim((string) ($_POST['status'] ?? ''));
            $useBahan = !empty($_POST['use_bahan']);
            $idBahan = trim((string) ($_POST['id_bahan'] ?? ''));
            $qtyBahan = (float) ($_POST['qty_bahan'] ?? 0);

            if ($idDetail === '' || $tahapan === '' || !in_array($status, ['Pending', 'In Progress', 'Completed'], true)) {
                throw new RuntimeException('Data tahapan cuci tidak lengkap.');
            }

            withTransaction(function (PDO $tx) use ($user, $idDetail, $tahapan, $status, $useBahan, $idBahan, $qtyBahan) {
                $petugasId = $user['role'] === 'PETUGAS_CUCI'
                    ? $user['id_pegawai']
                    : (string) ($tx->query("SELECT id_pegawai FROM petugas_cuci ORDER BY id_pegawai ASC LIMIT 1")->fetchColumn() ?: '');
                if ($petugasId === '') {
                    throw new RuntimeException('Belum ada Petugas Cuci terdaftar.');
                }

                $idProg = generateNextId($tx, 'progress_track', 'id_progress', 'PR');
                $tx->prepare("INSERT INTO progress_track (id_progress, id_detail, id_pegawai, tahapan, status) VALUES (?, ?, ?, ?, ?)")
                   ->execute([$idProg, $idDetail, $petugasId, $tahapan, $status]);

                if ($useBahan) {
                    if ($idBahan === '' || $qtyBahan <= 0) {
                        throw new RuntimeException('Pilih bahan baku dan masukkan jumlah terpakai (> 0).');
                    }
                    $st = $tx->prepare("SELECT nama_bahan, stok_tersedia, satuan FROM bahan_baku WHERE id_bahan = ? FOR UPDATE");
                    $st->execute([$idBahan]);
                    $b = $st->fetch();
                    if (!$b) {
                        throw new RuntimeException('Bahan baku tidak ditemukan.');
                    }
                    $curStok = (float) $b['stok_tersedia'];
                    if ($curStok - $qtyBahan < 0) {
                        throw new RuntimeException("Stok {$b['nama_bahan']} tidak mencukupi (tersedia {$curStok} {$b['satuan']}, diminta {$qtyBahan} {$b['satuan']}).");
                    }
                    $idPeng = generateNextId($tx, 'penggunaan_bahan', 'id_penggunaan', 'PB');
                    $tx->prepare("INSERT INTO penggunaan_bahan (id_penggunaan, id_progress, id_bahan, jumlah_terpakai) VALUES (?, ?, ?, ?)")
                       ->execute([$idPeng, $idProg, $idBahan, $qtyBahan]);
                    $tx->prepare("UPDATE bahan_baku SET stok_tersedia = stok_tersedia - ? WHERE id_bahan = ?")
                       ->execute([$qtyBahan, $idBahan]);
                }
            });

            setFlash('success', "Tahapan {$tahapan} ({$status}) berhasil dicatat.");
            redirect('/tracking');
        }
    } catch (Throwable $e) {
        $error = friendlyPgError($e);
    }
}

$tab = (string) ($_GET['tab'] ?? 'aktif');
$q = trim((string) ($_GET['q'] ?? ''));

$items = $pdo->query("
    SELECT dt.id_detail, dt.id_transaksi, dt.jumlah, dt.satuan,
           l.nama_layanan, t.tgl_estimasi, t.tgl_transaksi, pl.nama_pelanggan
    FROM detail_transaksi dt
    JOIN layanan l ON dt.id_layanan = l.id_layanan
    JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
    JOIN pelanggan pl ON t.id_pelanggan = pl.id_pelanggan
    ORDER BY t.tgl_estimasi ASC, t.id_transaksi DESC, dt.id_detail ASC
")->fetchAll();

$logs = $pdo->query("
    SELECT pt.*, pg.nama_pegawai AS nama_petugas
    FROM progress_track pt
    JOIN pegawai pg ON pt.id_pegawai = pg.id_pegawai
    ORDER BY pt.id_progress ASC
")->fetchAll();

$usages = $pdo->query("
    SELECT pb.*, bb.nama_bahan, bb.satuan
    FROM penggunaan_bahan pb
    JOIN bahan_baku bb ON pb.id_bahan = bb.id_bahan
    ORDER BY pb.id_penggunaan ASC
")->fetchAll();

$bahanList = $pdo->query("SELECT * FROM bahan_baku ORDER BY id_bahan ASC")->fetchAll();

$usageByProg = [];
foreach ($usages as $u) {
    $usageByProg[$u['id_progress']][] = $u;
}
$logsByDetail = [];
foreach ($logs as $l) {
    $l['bahan'] = $usageByProg[$l['id_progress']] ?? [];
    $logsByDetail[$l['id_detail']][] = $l;
}

// Bungkus per Nota Transaksi agar rapi meski orderan banyak
$orders = [];
foreach ($items as $it) {
    $it['logs'] = $logsByDetail[$it['id_detail']] ?? [];
    if ($q !== '' && stripos($it['id_transaksi'] . ' ' . $it['nama_pelanggan'] . ' ' . $it['nama_layanan'], $q) === false) {
        continue;
    }
    $trxId = $it['id_transaksi'];
    if (!isset($orders[$trxId])) {
        $orders[$trxId] = [
            'id_transaksi' => $trxId,
            'nama_pelanggan' => $it['nama_pelanggan'],
            'tgl_estimasi' => $it['tgl_estimasi'],
            'items' => [],
            'all_done' => true,
        ];
    }
    $pkgDone = false;
    foreach ($it['logs'] as $lg) {
        if ($lg['tahapan'] === 'Packaging' && $lg['status'] === 'Completed') {
            $pkgDone = true;
        }
    }
    if (!$pkgDone) {
        $orders[$trxId]['all_done'] = false;
    }
    $orders[$trxId]['items'][] = $it;
}

$visibleOrders = array_values(array_filter($orders, function ($ord) use ($tab) {
    return $tab === 'semua' ? true : !$ord['all_done'];
}));

renderHeader('Antrean Cuci', '/tracking');
?>
<div class="container page-section stack-lg">
  <div>
    <h1 style="margin:0 0 6px; font-size: clamp(26px, 3.5vw, 38px); font-weight:500;">Antrean &amp; Proses Cucian</h1>
    <p class="muted" style="margin:0;">Order dikelompokkan per nota pelanggan. Klik nota untuk membuka atau menutup rincian tahapan.</p>
  </div>

  <div class="flex-between">
    <div class="flex-row">
      <a href="/tracking?tab=aktif&q=<?= urlencode($q) ?>" class="<?= $tab === 'aktif' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' ?>">Perlu Dikerjakan (<?= count(array_filter($orders, fn($o) => !$o['all_done'])) ?>)</a>
      <a href="/tracking?tab=semua&q=<?= urlencode($q) ?>" class="<?= $tab === 'semua' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' ?>">Semua Nota (<?= count($orders) ?>)</a>
    </div>
    <form method="GET" action="/tracking" class="flex-row">
      <input type="hidden" name="tab" value="<?= h($tab) ?>">
      <input type="text" name="q" value="<?= h($q) ?>" placeholder="Cari nota atau nama pelanggan..." aria-label="Cari nota atau nama pelanggan" class="input-pill" style="min-height:40px; width:250px;">
      <button type="submit" class="btn-outline btn-sm">Cari</button>
    </form>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert-box error" role="alert"><?= h($error) ?></div>
  <?php endif; ?>

  <?php if (count($visibleOrders) === 0): ?>
    <div class="sharp-surface" style="padding:36px; text-align:center;">
      <h2 style="margin:0 0 8px; font-size:20px;">Tidak ada antrean pada tampilan ini</h2>
      <p class="muted" style="margin:0;">Semua cucian pada filter ini sudah selesai atau belum ada pesanan masuk.</p>
    </div>
  <?php else: ?>
    <div class="stack-sm">
      <?php foreach ($visibleOrders as $ordIdx => $ord): ?>
        <details class="sharp-card" <?= $ordIdx < 3 ? 'open' : '' ?>>
          <summary style="padding:18px 22px; background:var(--surface); border-bottom:1px solid var(--border); display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:12px; list-style:none;">
            <div class="flex-row" style="gap:12px;">
              <span class="font-mono-label" style="font-weight:700; color:var(--primary); font-size:14px;"><?= h($ord['id_transaksi']) ?></span>
              <strong style="font-size:18px;"><?= h($ord['nama_pelanggan']) ?></strong>
              <span class="status-tag"><?= count($ord['items']) ?> layanan</span>
            </div>
            <div class="flex-row">
              <span class="muted tabular-nums" style="font-size:13px;">Target Selesai: <strong><?= formatDate($ord['tgl_estimasi']) ?></strong></span>
              <?= statusTag($ord['all_done'] ? 'Selesai Semua' : 'Dalam Proses', $ord['all_done'] ? 'primary' : 'default') ?>
            </div>
          </summary>

          <div style="padding:18px 22px;" class="stack-md">
            <?php foreach ($ord['items'] as $it):
                $logByStage = [];
                foreach ($it['logs'] as $lg) {
                    $logByStage[$lg['tahapan']] = $lg;
                }
                $nextStage = 'Packaging';
                foreach ($stages as $s) {
                    if (($logByStage[$s]['status'] ?? '') !== 'Completed') {
                        $nextStage = $s;
                        break;
                    }
                }
            ?>
              <div class="sharp-surface stack-sm" style="padding:16px;">
                <div class="flex-between">
                  <div>
                    <strong style="font-size:17px;"><?= h($it['nama_layanan']) ?></strong>
                    <span class="muted tabular-nums" style="margin-left:8px; font-size:14px;">(<?= formatNumber($it['jumlah']) ?> <?= h($it['satuan']) ?>)</span>
                  </div>
                  <?php if (in_array($user['role'], ['PEMILIK', 'PETUGAS_CUCI'], true)): ?>
                    <button type="button" class="btn-primary btn-sm" onclick="toggleAddForm('<?= h($it['id_detail']) ?>')">
                      <?= iconSvg('plus') ?><span>Catat Tahapan (<?= h($nextStage) ?>)</span>
                    </button>
                  <?php endif; ?>
                </div>

                <!-- 4 Tahap Terpadu (Tanpa Duplikasi Kartu di Bawah) -->
                <div class="grid-4">
                  <?php foreach ($stages as $idx => $stName):
                      $lg = $logByStage[$stName] ?? null;
                      $stVal = $lg['status'] ?? null;
                      $isDone = $stVal === 'Completed';
                      $isAct = $stVal !== null && !$isDone;
                  ?>
                    <div style="padding:12px; border:1px solid <?= ($isDone || $isAct) ? 'var(--primary)' : 'var(--border)' ?>; background:<?= $isDone ? 'var(--primary)' : ($isAct ? 'var(--accent-soft)' : 'var(--bg)') ?>; color:<?= $isDone ? 'var(--on-primary)' : 'var(--text)' ?>; display:flex; flex-direction:column; justify-content:space-between; gap:8px;">
                      <div>
                        <div style="font-weight:600; font-size:14px;"><?= ($idx + 1) ?>. <?= h($stName) ?></div>
                        <div class="font-mono-label" style="font-size:11px; margin-top:2px; opacity:0.9;">
                          <?= h($stVal ?? 'Belum Mulai') ?>
                        </div>
                        <?php if ($lg): ?>
                          <div style="font-size:12px; margin-top:4px; opacity:0.85;">
                            Oleh: <?= h($lg['nama_petugas']) ?>
                          </div>
                          <?php if (count($lg['bahan']) > 0): ?>
                            <div style="font-size:12px; margin-top:2px; opacity:0.9;" class="tabular-nums">
                              <?php foreach ($lg['bahan'] as $bh): ?>
                                <div>+ <?= h($bh['nama_bahan']) ?> (<?= formatNumber($bh['jumlah_terpakai']) ?> <?= h($bh['satuan']) ?>)</div>
                              <?php endforeach; ?>
                            </div>
                          <?php endif; ?>
                        <?php endif; ?>
                      </div>

                      <?php if ($isAct && in_array($user['role'], ['PEMILIK', 'PETUGAS_CUCI'], true)): ?>
                        <form method="POST" action="/tracking" style="margin:0;">
                          <input type="hidden" name="_csrf" value="<?= h(csrfToken()) ?>">
                          <input type="hidden" name="action" value="quick_status">
                          <input type="hidden" name="id_progress" value="<?= h($lg['id_progress']) ?>">
                          <input type="hidden" name="status" value="Completed">
                          <button type="submit" class="btn-secondary btn-sm" style="width:100%; border-color:var(--primary); color:var(--primary);">
                            <?= iconSvg('check') ?><span>Selesai</span>
                          </button>
                        </form>
                      <?php endif; ?>
                    </div>
                  <?php endforeach; ?>
                </div>

                <?php if (in_array($user['role'], ['PEMILIK', 'PETUGAS_CUCI'], true)): ?>
                  <form id="form-<?= h($it['id_detail']) ?>" method="POST" action="/tracking" class="sharp-card stack-sm" style="display:none; padding:16px;">
                    <input type="hidden" name="_csrf" value="<?= h(csrfToken()) ?>">
                    <input type="hidden" name="action" value="add_progress">
                    <input type="hidden" name="id_detail" value="<?= h($it['id_detail']) ?>">
                    <div class="stack-sm">
                      <div>
                        <div class="field-label">1. Ketuk Tahapan Pengerjaan</div>
                        <div class="tap-choice-grid">
                          <?php foreach ($stages as $st): ?>
                            <label class="tap-choice">
                              <input type="radio" name="tahapan" value="<?= h($st) ?>" <?= $st === $nextStage ? 'checked' : '' ?>>
                              <span><?= h($st) ?></span>
                            </label>
                          <?php endforeach; ?>
                        </div>
                      </div>
                      <div>
                        <div class="field-label">2. Ketuk Status Pengerjaan</div>
                        <div class="tap-choice-grid">
                          <?php foreach (['In Progress', 'Completed', 'Pending'] as $stOpt): ?>
                            <label class="tap-choice">
                              <input type="radio" name="status" value="<?= h($stOpt) ?>" <?= $stOpt === 'In Progress' ? 'checked' : '' ?>>
                              <span><?= h($stOpt) ?></span>
                            </label>
                          <?php endforeach; ?>
                        </div>
                      </div>
                    </div>
                    <label class="flex-row" style="font-weight:500;">
                      <input type="checkbox" name="use_bahan" value="1" onchange="document.getElementById('bh-<?= h($it['id_detail']) ?>').style.display = this.checked ? 'grid' : 'none'">
                      <span>Pakai Deterjen / Bahan Baku (Potong Stok Otomatis)</span>
                    </label>
                    <div id="bh-<?= h($it['id_detail']) ?>" class="grid-2" style="display:none;">
                      <div>
                        <label class="field-label">Bahan Baku</label>
                        <select name="id_bahan" class="input-field">
                          <?php foreach ($bahanList as $b): ?>
                            <option value="<?= h($b['id_bahan']) ?>"><?= h($b['nama_bahan']) ?> (Sisa: <?= formatNumber($b['stok_tersedia']) ?> <?= h($b['satuan']) ?>)</option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                      <div>
                        <label class="field-label">Jumlah Terpakai</label>
                        <input type="number" name="qty_bahan" step="0.01" min="0.01" value="0.25" class="input-field tabular-nums">
                      </div>
                    </div>
                    <div class="flex-row">
                      <button type="submit" class="btn-primary btn-sm">Simpan Tahapan</button>
                      <button type="button" class="btn-secondary btn-sm" onclick="toggleAddForm('<?= h($it['id_detail']) ?>')">Batal</button>
                    </div>
                  </form>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </details>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<script>
  function toggleAddForm(id) {
    var el = document.getElementById('form-' + id);
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
  }
</script>
<?php renderFooter(); ?>
