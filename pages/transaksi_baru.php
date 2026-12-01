<?php
declare(strict_types=1);

$user = requireRole(['PEMILIK', 'KASIR']);
$pdo = getDb();
$error = '';
$quickError = '';
$existingCustomer = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verifyCsrf();
        $action = (string) ($_POST['action'] ?? 'create_trx');

        if ($action === 'quick_add_pelanggan') {
            $nama = trim((string) ($_POST['new_nama'] ?? ''));
            $noHp = trim((string) ($_POST['new_hp'] ?? ''));
            $alamat = trim((string) ($_POST['new_alamat'] ?? ''));
            if ($nama === '' || strlen(preg_replace('/\s+/', '', $noHp)) < 10 || $alamat === '') {
                throw new RuntimeException('Nama, No. HP (min 10 digit), dan alamat pelanggan baru wajib diisi.');
            }
            $chk = $pdo->prepare("SELECT * FROM pelanggan WHERE regexp_replace(no_hp, '\\s+', '', 'g') = regexp_replace(?, '\\s+', '', 'g') LIMIT 1");
            $chk->execute([$noHp]);
            $found = $chk->fetch();
            if ($found) {
                $existingCustomer = $found;
                $quickError = "Nomor HP sudah terdaftar atas nama {$found['nama_pelanggan']} ({$found['id_pelanggan']}). Klik 'Pilih Pelanggan Ini'.";
            } else {
                $newId = withTransaction(function (PDO $tx) use ($nama, $noHp, $alamat) {
                    $id = generateNextId($tx, 'pelanggan', 'id_pelanggan', 'PL');
                    $tx->prepare("INSERT INTO pelanggan (id_pelanggan, nama_pelanggan, no_hp, alamat) VALUES (?, ?, ?, ?)")->execute([$id, $nama, $noHp, $alamat]);
                    return $id;
                });
                setFlash('success', "Pelanggan {$nama} ({$newId}) ditambahkan dan siap dipilih.");
                redirect('/transaksi/baru?pl=' . urlencode($newId));
            }
        }

        if ($action === 'create_trx') {
            $idPelanggan = trim((string) ($_POST['id_pelanggan'] ?? ''));
            $tglMasuk = trim((string) ($_POST['tgl_transaksi'] ?? date('Y-m-d')));
            $tglEst = trim((string) ($_POST['tgl_estimasi'] ?? ''));
            $statusBayar = ($_POST['status_bayar'] ?? '') === 'LUNAS' ? 'LUNAS' : 'BELUM LUNAS';
            $layananIds = $_POST['item_layanan'] ?? [];
            $jumlahs = $_POST['item_jumlah'] ?? [];
            $satuans = $_POST['item_satuan'] ?? [];
            $antarJemput = !empty($_POST['antar_jemput']);
            $idKurir = trim((string) ($_POST['id_kurir'] ?? ''));
            $alamatTujuan = trim((string) ($_POST['alamat_tujuan'] ?? ''));

            if ($idPelanggan === '' || $tglEst === '') {
                throw new RuntimeException('Pelanggan dan tanggal estimasi wajib diisi.');
            }
            if ($tglEst < $tglMasuk) {
                throw new RuntimeException('Tanggal estimasi selesai tidak boleh lebih awal dari tanggal masuk.');
            }
            if (!is_array($layananIds) || count($layananIds) === 0) {
                throw new RuntimeException('Minimal 1 item layanan harus ditambahkan.');
            }

            $newTrxId = withTransaction(function (PDO $tx) use ($user, $idPelanggan, $tglMasuk, $tglEst, $statusBayar, $layananIds, $jumlahs, $satuans, $antarJemput, $idKurir, $alamatTujuan) {
                $kasirId = $user['role'] === 'KASIR' ? $user['id_pegawai'] : trim((string) ($_POST['id_kasir'] ?? ''));
                if ($kasirId === '') {
                    $kasirId = (string) ($tx->query("SELECT id_pegawai FROM kasir ORDER BY id_pegawai ASC LIMIT 1")->fetchColumn() ?: '');
                }
                if ($kasirId === '') {
                    throw new RuntimeException('Belum ada pegawai Kasir terdaftar.');
                }

                $hargaMap = [];
                foreach ($tx->query("SELECT id_layanan, harga_per_satuan FROM layanan")->fetchAll() as $l) {
                    $hargaMap[$l['id_layanan']] = (float) $l['harga_per_satuan'];
                }

                $computed = [];
                $total = 0.0;
                foreach ($layananIds as $idx => $lid) {
                    $lid = trim((string) $lid);
                    $qty = (float) ($jumlahs[$idx] ?? 0);
                    $sat = trim((string) ($satuans[$idx] ?? 'Kg')) ?: 'Kg';
                    if (!isset($hargaMap[$lid]) || $qty <= 0) {
                        throw new RuntimeException('Layanan dan jumlah (> 0) harus valid.');
                    }
                    $sub = round($qty * $hargaMap[$lid], 2);
                    $total = round($total + $sub, 2);
                    $computed[] = ['id_layanan' => $lid, 'jumlah' => $qty, 'satuan' => $sat, 'subtotal' => $sub];
                }

                $idTrx = generateNextId($tx, 'transaksi', 'id_transaksi', 'TR');
                $tglMasukTs = $tglMasuk . ' ' . date('H:i:s');
                $tglEstTs = $tglEst === $tglMasuk ? $tglEst . ' 23:59:59' : $tglEst . ' 17:00:00';
                $tx->prepare("INSERT INTO transaksi (id_transaksi, id_pelanggan, id_pegawai, tgl_transaksi, tgl_estimasi, status_bayar, total_bayar) VALUES (?, ?, ?, ?, ?, ?, ?)")
                   ->execute([$idTrx, $idPelanggan, $kasirId, $tglMasukTs, $tglEstTs, $statusBayar, $total]);

                foreach ($computed as $ci) {
                    $idDet = generateNextId($tx, 'detail_transaksi', 'id_detail', 'D');
                    $tx->prepare("INSERT INTO detail_transaksi (id_detail, id_layanan, id_transaksi, jumlah, subtotal, satuan) VALUES (?, ?, ?, ?, ?, ?)")
                       ->execute([$idDet, $ci['id_layanan'], $idTrx, $ci['jumlah'], $ci['subtotal'], $ci['satuan']]);
                }

                if ($antarJemput) {
                    if ($idKurir === '' || $alamatTujuan === '') {
                        throw new RuntimeException('Kurir dan alamat tujuan wajib diisi untuk layanan antar-jemput.');
                    }
                    $idPeng = generateNextId($tx, 'pengiriman', 'id_pengiriman', 'KRM');
                    $tx->prepare("INSERT INTO pengiriman (id_pengiriman, id_transaksi, id_pegawai, alamat_tujuan, status) VALUES (?, ?, ?, ?, 'Diproses')")
                       ->execute([$idPeng, $idTrx, $idKurir, $alamatTujuan]);
                }

                return $idTrx;
            });

            setFlash('success', "Transaksi {$newTrxId} berhasil disimpan.");
            redirect('/transaksi/' . $newTrxId);
        }
    } catch (Throwable $e) {
        $error = friendlyPgError($e);
    }
}

$pelangganList = $pdo->query("SELECT * FROM pelanggan ORDER BY id_pelanggan ASC")->fetchAll();
$layananList = $pdo->query("SELECT * FROM layanan ORDER BY id_layanan ASC")->fetchAll();
$kurirList = $pdo->query("SELECT k.id_pegawai, p.nama_pegawai, k.kendaraan FROM kurir k JOIN pegawai p ON k.id_pegawai = p.id_pegawai ORDER BY k.id_pegawai ASC")->fetchAll();
$kasirList = $pdo->query("SELECT k.id_pegawai, p.nama_pegawai FROM kasir k JOIN pegawai p ON k.id_pegawai = p.id_pegawai ORDER BY k.id_pegawai ASC")->fetchAll();

$preselectedPl = trim((string) ($_GET['pl'] ?? ($pelangganList[0]['id_pelanggan'] ?? '')));
$today = date('Y-m-d');
$defaultEst = date('Y-m-d', strtotime('+2 days'));

renderHeader('Terima Cucian Baru', '/transaksi/baru');
?>
<div class="container page-section stack-lg">
  <div class="flex-between">
    <div>
      <h1 style="margin:0 0 6px; font-size: clamp(26px, 3.5vw, 38px); font-weight:500;">Terima Cucian Baru</h1>
      <p class="muted" style="margin:0;">1. Pilih pelanggan, 2. Tambah layanan &amp; berat/jumlah, 3. Simpan untuk cetak nota.</p>
    </div>
    <a href="/transaksi" class="btn-secondary">Daftar Transaksi</a>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert-box error" role="alert"><?= h($error) ?></div>
  <?php endif; ?>

  <?php if ($quickError !== ''): ?>
    <div class="alert-box error" role="alert">
      <div class="flex-between">
        <span><?= h($quickError) ?></span>
        <?php if ($existingCustomer): ?>
          <button type="button" class="btn-primary btn-sm" onclick="selectCustomer('<?= h($existingCustomer['id_pelanggan']) ?>', '<?= h($existingCustomer['alamat']) ?>')">
            Pilih <?= h($existingCustomer['nama_pelanggan']) ?>
          </button>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>

  <div class="grid-3" style="gap:24px; align-items:start;">
    <form method="POST" action="/transaksi/baru" id="trx-form" class="stack-md" style="grid-column: span 2;">
      <input type="hidden" name="_csrf" value="<?= h(csrfToken()) ?>">
      <input type="hidden" name="action" value="create_trx">

      <!-- 1. Pelanggan -->
      <div class="sharp-card stack-sm" style="padding:24px;">
        <div class="flex-between">
          <h2 style="margin:0; font-size:20px; font-weight:500;">1. Pilih Pelanggan</h2>
          <button type="button" class="btn-outline btn-sm" onclick="document.getElementById('quick-pl-box').style.display='block'">
            <?= iconSvg('plus') ?><span>Pelanggan Baru</span>
          </button>
        </div>

        <input type="text" id="pl-filter" placeholder="Ketik nama atau nomor HP pelanggan..." aria-label="Cari nama atau nomor HP pelanggan" class="input-pill" oninput="filterCustomers(this.value)">
        <input type="hidden" name="id_pelanggan" id="id_pelanggan" value="<?= h($preselectedPl) ?>" required>

        <div id="pl-selected-banner" class="sharp-surface flex-between" style="padding:12px 16px; border-color:var(--primary);">
          <?php
          $initPl = $pelangganList[0] ?? null;
          foreach ($pelangganList as $pl) {
              if ($pl['id_pelanggan'] === $preselectedPl) { $initPl = $pl; break; }
          }
          ?>
          <div>
            <div id="pl-sel-name" style="font-weight:600; font-size:16px;">
              <?= $initPl ? 'Terpilih: ' . h($initPl['nama_pelanggan']) : 'Belum ada pelanggan' ?>
            </div>
            <div id="pl-sel-meta" class="muted" style="font-size:13px;">
              <?= $initPl ? h($initPl['no_hp']) . ' | ' . h($initPl['alamat']) : '' ?>
            </div>
          </div>
        </div>

        <div id="pl-picker-list" class="customer-picker-list">
          <?php foreach ($pelangganList as $pl): ?>
            <button type="button"
                    class="customer-picker-item <?= $pl['id_pelanggan'] === $preselectedPl ? 'selected' : '' ?>"
                    data-id="<?= h($pl['id_pelanggan']) ?>"
                    data-nama="<?= h($pl['nama_pelanggan']) ?>"
                    data-hp="<?= h($pl['no_hp']) ?>"
                    data-alamat="<?= h($pl['alamat']) ?>"
                    onclick="selectCustomer('<?= h($pl['id_pelanggan']) ?>', '<?= h($pl['alamat']) ?>', '<?= h($pl['nama_pelanggan']) ?>', '<?= h($pl['no_hp']) ?>')">
              <div>
                <div style="font-weight:600; font-size:15px;"><?= h($pl['nama_pelanggan']) ?></div>
                <div class="muted" style="font-size:13px;"><?= h($pl['no_hp']) ?></div>
              </div>
              <span class="font-mono-label" style="font-size:11px; color:var(--primary); font-weight:700;">
                <?= $pl['id_pelanggan'] === $preselectedPl ? 'Dipilih' : 'Pilih' ?>
              </span>
            </button>
          <?php endforeach; ?>
        </div>

        <?php if ($user['role'] === 'PEMILIK'): ?>
          <div>
            <label for="id_kasir" class="field-label">Kasir Bertugas</label>
            <select id="id_kasir" name="id_kasir" class="input-field" required>
              <?php foreach ($kasirList as $k): ?>
                <option value="<?= h($k['id_pegawai']) ?>"><?= h($k['nama_pegawai']) ?> (<?= h($k['id_pegawai']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>
      </div>

      <!-- 2. Item Layanan -->
      <div class="sharp-card stack-sm" style="padding:24px;">
        <div class="flex-between">
          <h2 style="margin:0; font-size:20px; font-weight:500;">2. Pilih Layanan &amp; Jumlah</h2>
          <button type="button" class="btn-secondary btn-sm" onclick="addItemRow()"><?= iconSvg('plus') ?><span>Tambah Layanan Lain</span></button>
        </div>

        <div id="items-container" class="stack-sm">
          <div class="sharp-surface item-row pos-item-row">
            <div>
              <label class="field-label">Jenis Layanan</label>
              <select name="item_layanan[]" class="input-field layanan-select" onchange="recalcTotals()" required>
                <?php foreach ($layananList as $l): ?>
                  <option value="<?= h($l['id_layanan']) ?>" data-harga="<?= h($l['harga_per_satuan']) ?>">
                    <?= h($l['nama_layanan']) ?> (<?= formatRupiah($l['harga_per_satuan']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label class="field-label">Berat / Jumlah</label>
              <div class="flex-row" style="gap:4px; flex-wrap:nowrap;">
                <button type="button" class="btn-secondary btn-sm" onclick="stepInput(this, -0.5)">-</button>
                <input type="number" name="item_jumlah[]" step="0.01" min="0.01" value="1" class="input-field qty-input tabular-nums" style="text-align:center;" oninput="recalcTotals()" required>
                <button type="button" class="btn-secondary btn-sm" onclick="stepInput(this, 0.5)">+</button>
              </div>
            </div>
            <div>
              <label class="field-label">Satuan</label>
              <select name="item_satuan[]" class="input-field">
                <option value="Kg">Kg</option><option value="Pcs">Pcs</option><option value="Set">Set</option>
              </select>
            </div>
            <div class="tabular-nums" style="text-align:right;">
              <div class="font-mono-label muted" style="font-size:11px;">Subtotal</div>
              <strong class="row-subtotal">Rp 0</strong>
            </div>
            <button type="button" class="btn-danger btn-sm" onclick="removeItemRow(this)">Hapus</button>
          </div>
        </div>
      </div>

      <!-- 3. Estimasi & Pengantaran -->
      <div class="sharp-card stack-sm" style="padding:24px;">
        <h2 style="margin:0; font-size:20px; font-weight:500;">3. Jadwal Selesai &amp; Pengantaran</h2>
        <div class="flex-row">
          <button type="button" class="btn-secondary btn-sm" onclick="setEstDays(0)">Hari Ini</button>
          <button type="button" class="btn-secondary btn-sm" onclick="setEstDays(1)">Besok (+1 Hari)</button>
          <button type="button" class="btn-secondary btn-sm" onclick="setEstDays(2)">Lusa (+2 Hari)</button>
          <button type="button" class="btn-secondary btn-sm" onclick="setEstDays(3)">3 Hari</button>
        </div>
        <div class="grid-2">
          <div>
            <label for="tgl_transaksi" class="field-label">Tanggal Masuk</label>
            <input id="tgl_transaksi" name="tgl_transaksi" type="date" value="<?= h($today) ?>" class="input-field" required>
          </div>
          <div>
            <label for="tgl_estimasi" class="field-label">Tanggal Estimasi Selesai</label>
            <input id="tgl_estimasi" name="tgl_estimasi" type="date" value="<?= h($defaultEst) ?>" min="<?= h($today) ?>" class="input-field" required>
          </div>
        </div>

        <div style="border-top:1px solid var(--border); padding-top:14px;">
          <label class="flex-row" style="font-weight:600;">
            <input type="checkbox" name="antar_jemput" value="1" onchange="document.getElementById('kurir-box').style.display = this.checked ? 'grid' : 'none'" style="width:18px; height:18px;">
            <span>Cucian Perlu Diantar Kurir</span>
          </label>
          <div id="kurir-box" class="grid-2" style="display:none; margin-top:12px;">
            <div>
              <label for="id_kurir" class="field-label">Pilih Kurir</label>
              <select id="id_kurir" name="id_kurir" class="input-field">
                <?php foreach ($kurirList as $kr): ?>
                  <option value="<?= h($kr['id_pegawai']) ?>"><?= h($kr['nama_pegawai']) ?> (<?= h($kr['kendaraan']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="alamat_tujuan" class="field-label">Alamat Pengantaran</label>
              <input id="alamat_tujuan" name="alamat_tujuan" type="text" value="<?= h($pelangganList[0]['alamat'] ?? '') ?>" class="input-field">
            </div>
          </div>
        </div>
      </div>

      <!-- 4. Pembayaran & Simpan -->
      <div class="sharp-surface stack-sm" style="padding:24px;">
        <h2 style="margin:0; font-size:20px; font-weight:500;">4. Pembayaran</h2>
        <div class="grid-2">
          <label class="sharp-card flex-row" style="padding:14px;">
            <input type="radio" name="status_bayar" value="BELUM LUNAS" checked>
            <div><strong>Bayar Nanti (Belum Lunas)</strong><div class="muted" style="font-size:12px;">Bayar saat diambil / diantar</div></div>
          </label>
          <label class="sharp-card flex-row" style="padding:14px;">
            <input type="radio" name="status_bayar" value="LUNAS">
            <div><strong>Sudah Dibayar (Lunas)</strong><div class="muted" style="font-size:12px;">Pembayaran diterima di muka</div></div>
          </label>
        </div>
        <div class="flex-between" style="border-top:1px solid var(--border); padding-top:16px;">
          <span class="font-mono-label">Total Tagihan</span>
          <strong id="grand-total" class="tabular-nums" style="font-size:28px; color:var(--primary);">Rp 0</strong>
        </div>
        <button type="submit" class="btn-primary" style="width:100%;">Simpan &amp; Cetak Nota</button>
      </div>
    </form>

    <!-- Panel Tambah Pelanggan Cepat -->
    <div id="quick-pl-box" class="sharp-card stack-sm" style="padding:24px; display:<?= $quickError !== '' ? 'block' : 'none' ?>;">
      <div class="flex-between">
        <h2 style="margin:0; font-size:18px; font-weight:600;">Tambah Pelanggan Baru</h2>
        <button type="button" class="btn-secondary btn-sm" onclick="document.getElementById('quick-pl-box').style.display='none'">Tutup</button>
      </div>
      <form method="POST" action="/transaksi/baru" class="stack-sm" style="margin-top:12px;">
        <input type="hidden" name="_csrf" value="<?= h(csrfToken()) ?>">
        <input type="hidden" name="action" value="quick_add_pelanggan">
        <div>
          <label class="field-label">Nama Pelanggan</label>
          <input name="new_nama" type="text" required class="input-field">
        </div>
        <div>
          <label class="field-label">Nomor HP (Min. 10 digit)</label>
          <input name="new_hp" type="text" required minlength="10" class="input-field">
        </div>
        <div>
          <label class="field-label">Alamat Lengkap</label>
          <textarea name="new_alamat" rows="3" required class="input-field"></textarea>
        </div>
        <button type="submit" class="btn-primary" style="width:100%;">Simpan Pelanggan</button>
      </form>
    </div>
  </div>
</div>

<script>
  function formatRp(n) {
    return 'Rp ' + Math.round(n).toLocaleString('id-ID');
  }
  function recalcTotals() {
    var total = 0;
    document.querySelectorAll('.item-row').forEach(function(row) {
      var sel = row.querySelector('.layanan-select');
      var harga = parseFloat(sel.options[sel.selectedIndex]?.dataset?.harga || '0');
      var qty = parseFloat(row.querySelector('.qty-input').value || '0');
      var sub = Math.round(harga * qty * 100) / 100;
      total += sub;
      row.querySelector('.row-subtotal').textContent = formatRp(sub);
    });
    document.getElementById('grand-total').textContent = formatRp(total);
  }
  function stepInput(btn, delta) {
    var inp = btn.parentElement.querySelector('.qty-input');
    var next = Math.max(0.5, Math.round(((parseFloat(inp.value) || 0) + delta) * 100) / 100);
    inp.value = next;
    recalcTotals();
  }
  function addItemRow() {
    var c = document.getElementById('items-container');
    var clone = c.firstElementChild.cloneNode(true);
    clone.querySelector('.qty-input').value = '1';
    c.appendChild(clone);
    recalcTotals();
  }
  function removeItemRow(btn) {
    var c = document.getElementById('items-container');
    if (c.children.length > 1) {
      btn.closest('.item-row').remove();
      recalcTotals();
    }
  }
  function filterCustomers(q) {
    q = q.toLowerCase();
    document.querySelectorAll('.customer-picker-item').forEach(function(btn) {
      var text = (btn.dataset.nama + ' ' + btn.dataset.hp + ' ' + btn.dataset.id).toLowerCase();
      btn.style.display = text.includes(q) ? 'flex' : 'none';
    });
  }
  function selectCustomer(id, alamat, nama, hp) {
    document.getElementById('id_pelanggan').value = id;
    var alEl = document.getElementById('alamat_tujuan');
    if (alEl) alEl.value = alamat;
    if (nama) {
      document.getElementById('pl-sel-name').textContent = 'Terpilih: ' + nama;
      document.getElementById('pl-sel-meta').textContent = (hp || '') + ' | ' + alamat;
    }
    document.querySelectorAll('.customer-picker-item').forEach(function(btn) {
      var isSel = btn.dataset.id === id;
      btn.classList.toggle('selected', isSel);
      var tag = btn.querySelector('.font-mono-label');
      if (tag) tag.textContent = isSel ? 'Dipilih' : 'Pilih';
    });
    document.getElementById('quick-pl-box').style.display = 'none';
  }
  function setEstDays(days) {
    var base = document.getElementById('tgl_transaksi').value;
    var d = new Date(base + 'T00:00:00');
    d.setDate(d.getDate() + days);
    document.getElementById('tgl_estimasi').value = d.toISOString().slice(0, 10);
  }
  recalcTotals();
</script>
<?php renderFooter(); ?>
