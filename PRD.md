# Product Requirements Document (PRD)
## Sistem Informasi Operasional & Transaksi — Fresh & Clean Laundry Express

> **Instruksi Desain UI/UX:** **Gunakan `DESIGN.md`** sebagai acuan utama untuk seluruh tampilan visual, palet warna, tipografi, tata letak, dan gaya komponen antarmuka website. PRD ini berfokus pada spesifikasi fungsional, arsitektur data, alur operasional, dan integrasi basis data PostgreSQL.

---

## 1. Ringkasan Proyek

**Fresh & Clean Laundry Express** adalah aplikasi web operasional dan transaksi berbasis basis data **PostgreSQL** untuk menggantikan pencatatan nota kertas manual pada usaha jasa laundry (cuci kiloan, cuci satuan, dan layanan antar-jemput).

Website ini mengimplementasikan secara penuh rancangan basis data dari Proyek Basis Data Fase 1–3 (`fresh_clean_laundry`) yang terdiri dari **12 tabel ternormalisasi (3NF)**, mencakup pengelolaan data master, transaksi kasir, pelacakan proses cuci, penugasan kurir, pengawasan pemakaian stok bahan baku, hingga pelacakan status oleh pelanggan.

---

## 2. Tujuan & Permasalahan yang Diselesaikan

| Permasalahan Bisnis (Fase 1) | Solusi Operasional di Website |
| :--- | :--- |
| Pencatatan nota manual rawan hilang, rekap pendapatan keliru, dan salah hitung biaya. | Pencatatan transaksi digital dengan kalkulasi otomatis `SUBTOTAL` dan `TOTAL_BAYAR`, serta laporan pendapatan otomatis per periode dan status bayar. |
| Tracking pengerjaan cucian tidak jelas saat ditanyakan pelanggan. | Modul `PROGRESS_TRACK` per item layanan (`DETAIL_TRANSAKSI`) yang mencatat tahapan, status, dan petugas cuci, serta halaman cek status untuk pelanggan. |
| Penugasan kurir antar-jemput tidak terstruktur dan rawan terlewat. | Modul `PENGIRIMAN` yang menghubungkan transaksi (`1:1`), kurir, kendaraan, alamat tujuan, dan pembaruan status pengiriman. |
| Pemakaian dan stok bahan baku (deterjen, pelembut, pemutih, dll.) tidak terkontrol. | Modul `PENGGUNAAN_BAHAN` yang terhubung ke proses pengerjaan dan otomatis mengurangi `STOK_TERSEDIA` pada `BAHAN_BAKU`, lengkap dengan validasi stok tidak boleh minus. |

---

## 3. Peran Pengguna & Hak Akses (*Major User Views*)

Mengacu pada *System Boundary* dan *Major User Views* Fase 1, sistem memiliki 3 kelompok pengguna utama (dengan peran pegawai yang dibedakan sesuai spesialisasi di basis data):

### 3.1. Pemilik Laundry (Admin / Owner)
- **Akses Penuh (*Maintain, Query, Report*):**
  - Mengelola data master `PEGAWAI` beserta spesialisasinya (`KASIR`, `PETUGAS_CUCI`, `KURIR`).
  - Mengelola katalog `LAYANAN` dan tarif `HARGA_PER_SATUAN`.
  - Mengelola data `PELANGGAN` dan `BAHAN_BAKU` (termasuk restock/tambah stok).
  - Melihat seluruh transaksi, proses pengerjaan, dan pengiriman.
  - **Otorisasi Khusus:** Menghapus data `TRANSAKSI` yang salah input (memicu `ON DELETE CASCADE` ke `DETAIL_TRANSAKSI`, `PROGRESS_TRACK`, `PENGGUNAAN_BAHAN`, dan `PENGIRIMAN`).
  - Mengakses **Dashboard Laporan Operasional & Pendapatan**.

### 3.2. Pegawai (Berdasarkan Subclass di PostgreSQL)
1. **Kasir (`KASIR`):**
   - *Maintain & Query* data `PELANGGAN`.
   - Membuat `TRANSAKSI` baru beserta multi-item `DETAIL_TRANSAKSI`.
   - Memperbarui `STATUS_BAYAR` (`BELUM LUNAS` $\rightarrow$ `LUNAS`).
   - Membuat dan mengatur entri `PENGIRIMAN` (memilih kurir untuk transaksi yang membutuhkan antar-jemput).
2. **Petugas Cuci (`PETUGAS_CUCI`):**
   - Melihat daftar antrean cucian dari `DETAIL_TRANSAKSI`.
   - Menambah dan memperbarui status tahapan pada `PROGRESS_TRACK` (mis. `Mencuci`, `Pengeringan`, `Menyetrika`, `Packaging`).
   - Mencatat pemakaian bahan baku (`PENGGUNAAN_BAHAN`) pada setiap proses pengerjaan.
3. **Kurir (`KURIR`):**
   - Melihat daftar tugas pengiriman miliknya pada `PENGIRIMAN`.
   - Memperbarui `STATUS` pengiriman (`Diproses`, `Dikerjakan`, `Selesai`).

### 3.3. Pelanggan (Customer Portal — Tanpa Login / Lookup)
- **Akses *Query* (Read-Only):**
  - Melacak status cucian dan pengiriman secara mandiri menggunakan **`ID_TRANSAKSI`** (mis. `TR001`) atau **`NO_HP`** pelanggan.
  - Melihat rincian nota (`DETAIL_TRANSAKSI`), status pembayaran (`STATUS_BAYAR`), estimasi selesai (`TGL_ESTIMASI`), tahapan pengerjaan (`PROGRESS_TRACK`), dan status pengiriman (`PENGIRIMAN`).

---

## 4. Arsitektur Basis Data (PostgreSQL — `fresh_clean_laundry`)

Aplikasi **wajib** terhubung langsung ke PostgreSQL menggunakan skema 12 tabel dari Proyek Fase 3 berikut:

1. **`PELANGGAN`** (`ID_PELANGGAN` PK, `NAMA_PELANGGAN`, `NO_HP` UNIQUE `LENGTH >= 10`, `ALAMAT`)
2. **`PEGAWAI`** (`ID_PEGAWAI` PK, `NAMA_PEGAWAI`, `NO_HP` UNIQUE)
3. **`KASIR`** (`ID_PEGAWAI` PK/FK $\rightarrow$ `PEGAWAI` `CASCADE`, `SHIFT_KERJA`)
4. **`PETUGAS_CUCI`** (`ID_PEGAWAI` PK/FK $\rightarrow$ `PEGAWAI` `CASCADE`, `AREA_KERJA`)
5. **`KURIR`** (`ID_PEGAWAI` PK/FK $\rightarrow$ `PEGAWAI` `CASCADE`, `KENDARAAN`, `AREA_PENGIRIMAN`)
6. **`LAYANAN`** (`ID_LAYANAN` PK, `NAMA_LAYANAN` UNIQUE, `HARGA_PER_SATUAN > 0`)
7. **`TRANSAKSI`** (`ID_TRANSAKSI` PK, `ID_PELANGGAN` FK `RESTRICT`, `ID_PEGAWAI` FK $\rightarrow$ `KASIR` `RESTRICT`, `TGL_TRANSAKSI`, `TGL_ESTIMASI >= TGL_TRANSAKSI`, `STATUS_BAYAR` IN `('LUNAS', 'BELUM LUNAS')`, `TOTAL_BAYAR > 0`)
8. **`DETAIL_TRANSAKSI`** (`ID_DETAIL` PK, `ID_LAYANAN` FK `RESTRICT`, `ID_TRANSAKSI` FK `CASCADE`, `JUMLAH > 0`, `SUBTOTAL > 0`, `SATUAN`)
9. **`PROGRESS_TRACK`** (`ID_PROGRESS` PK, `ID_DETAIL` FK `CASCADE`, `ID_PEGAWAI` FK $\rightarrow$ `PETUGAS_CUCI` `RESTRICT`, `TAHAPAN`, `STATUS`)
10. **`BAHAN_BAKU`** (`ID_BAHAN` PK, `NAMA_BAHAN` UNIQUE, `STOK_TERSEDIA >= 0`, `SATUAN`)
11. **`PENGGUNAAN_BAHAN`** (`ID_PENGGUNAAN` PK, `ID_PROGRESS` FK `CASCADE`, `ID_BAHAN` FK `RESTRICT`, `JUMLAH_TERPAKAI > 0`)
12. **`PENGIRIMAN`** (`ID_PENGIRIMAN` PK, `ID_TRANSAKSI` FK UNIQUE `CASCADE`, `ID_PEGAWAI` FK $\rightarrow$ `KURIR` `RESTRICT`, `ALAMAT_TUJUAN`, `STATUS`)

> **Aturan Penanganan Error Integritas:** Jika pengguna mencoba menghapus data master (`PELANGGAN`, `PEGAWAI`, `LAYANAN`, `BAHAN_BAKU`) yang masih direferensikan oleh transaksi/proses (`ON DELETE RESTRICT`), backend wajib menangkap error `23503` (Foreign Key Violation) dari PostgreSQL dan menampilkan pesan yang jelas di UI bahwa data tidak dapat dihapus karena masih digunakan.

---

## 5. Spesifikasi Fungsional Mendetail (Modul & Fitur)

### 5.1. Modul Autentikasi / Switcher Peran (Operasional Internal)
- Menyediakan halaman login pegawai/pemilik (berbasis `ID_PEGAWAI` dan peran `Pemilik` / `Kasir` / `Petugas Cuci` / `Kurir`) agar setiap aksi pencatatan (`ID_PEGAWAI` pada `TRANSAKSI`, `PROGRESS_TRACK`, `PENGIRIMAN`) otomatis terisi sesuai pegawai yang sedang bertugas.
- Halaman utama publik menyediakan akses langsung ke **Cek Status Laundry (Portal Pelanggan)** tanpa perlu login.

### 5.2. Modul Dashboard Ringkasan (Pemilik & Pegawai)
Menampilkan metrik real-time dari PostgreSQL:
- Total transaksi hari ini & bulan berjalan (berdasarkan `TGL_TRANSAKSI`).
- Total pendapatan `LUNAS` vs piutang `BELUM LUNAS` (`SUM(TOTAL_BAYAR)` dikelompokkan per `STATUS_BAYAR`).
- Jumlah item cucian yang masih berstatus `Pending` / `In Progress` di `PROGRESS_TRACK`.
- Jumlah pengiriman yang masih `Diproses` / `Dikerjakan`.
- Peringatan stok bahan baku menipis pada `BAHAN_BAKU`.

### 5.3. Modul Manajemen Data Master (CRUD)
1. **Data Pelanggan (`/pelanggan`):**
   - Tambah, edit, cari (berdasarkan nama atau `NO_HP`), dan hapus pelanggan.
   - Auto-generate ID berprefiks `PL` (mis. `PL006`, `PL007`).
   - Validasi client & server: `NO_HP` minimal 10 digit dan unik.
2. **Data Pegawai & Peran (`/pegawai`):**
   - Pemilik dapat menambah pegawai ke `PEGAWAI` sekaligus mengisi tabel spesialisasinya (`KASIR` dengan `SHIFT_KERJA`, `PETUGAS_CUCI` dengan `AREA_KERJA`, atau `KURIR` dengan `KENDARAAN` dan `AREA_PENGIRIMAN`) dalam **satu database transaction (`BEGIN ... COMMIT`)**.
   - Filter daftar pegawai berdasarkan peran (Kasir / Petugas Cuci / Kurir).
3. **Data Layanan (`/layanan`):**
   - Tambah, ubah tarif `HARGA_PER_SATUAN`, dan hapus layanan (`L001`, dst.).
   - Validasi nama layanan unik dan harga `> 0`.

### 5.4. Modul Transaksi Kasir (`/transaksi`)
1. **Buat Transaksi Baru (`/transaksi/baru`):**
   - Pilih pelanggan yang sudah ada atau tambah pelanggan baru secara cepat.
   - Pilih tanggal estimasi selesai (`TGL_ESTIMASI >= TGL_TRANSAKSI`).
   - Tambahkan satu atau lebih item layanan ke `DETAIL_TRANSAKSI`:
     - Pilih `LAYANAN`, masukkan `JUMLAH` (mendukung desimal, mis. `2.50`) dan `SATUAN` (`Kg`, `Pcs`, dll.).
     - Sistem menghitung `SUBTOTAL = JUMLAH * HARGA_PER_SATUAN` secara otomatis.
     - Sistem menjumlahkan seluruh `SUBTOTAL` menjadi `TOTAL_BAYAR`.
   - Pilih `STATUS_BAYAR` (`BELUM LUNAS` default, atau `LUNAS`).
   - Opsional: Centang **"Butuh Layanan Antar-Jemput"** untuk langsung membuat entri `PENGIRIMAN` (pilih `KURIR`, isi `ALAMAT_TUJUAN` yang otomatis terisi dari alamat pelanggan dan bisa diedit).
   - Seluruh penyimpanan (`TRANSAKSI`, `DETAIL_TRANSAKSI`, dan opsional `PENGIRIMAN`) dijalankan dalam **satu transaksi atomik PostgreSQL**.
2. **Daftar & Detail Nota Transaksi (`/transaksi` & `/transaksi/:id`):**
   - Tabel daftar transaksi dengan filter `STATUS_BAYAR` dan rentang tanggal `TGL_TRANSAKSI`.
   - Tombol **"Tandai Lunas"** untuk mengubah `STATUS_BAYAR` menjadi `LUNAS`.
   - Tombol **"Hapus Transaksi"** khusus **Pemilik** (dengan dialog konfirmasi bahwa seluruh detail, tracking, pemakaian bahan, dan pengiriman terkait akan ikut terhapus).
   - Tampilan **Cetak / Preview Nota** berisi info pelanggan, kasir, rincian layanan, total biaya, dan kode `ID_TRANSAKSI` untuk pelacakan pelanggan.

### 5.5. Modul Pelacakan Proses Cucian (`/tracking`)
- Menampilkan daftar item `DETAIL_TRANSAKSI` beserta status progres terbarunya dari `PROGRESS_TRACK`.
- Petugas Cuci dapat menambahkan/memperbarui log tahapan (`ID_PROGRESS`, mis. `PR006`):
  - Pilih `TAHAPAN` (mis. `Mencuci`, `Pengeringan`, `Menyetrika`, `Packaging`).
  - Pilih `STATUS` (mis. `Pending`, `In Progress`, `Completed`).
  - `ID_PEGAWAI` terisi dari petugas cuci yang bertugas.
- **Integrasi Pemakaian Bahan Baku:** Pada form update proses cuci, petugas dapat langsung mencatat bahan baku yang digunakan (`PENGGUNAAN_BAHAN`):
  - Pilih `ID_BAHAN` dan masukkan `JUMLAH_TERPAKAI` (`> 0`).
  - Dalam satu transaksi PostgreSQL: sistem menyisipkan baris ke `PENGGUNAAN_BAHAN` **dan sekaligus** mengurangi `BAHAN_BAKU.STOK_TERSEDIA = STOK_TERSEDIA - JUMLAH_TERPAKAI`.
  - Jika `STOK_TERSEDIA` tidak mencukupi (akan menjadi `< 0`), transaksi dibatalkan (`ROLLBACK`) dan UI menampilkan pesan stok tidak cukup.

### 5.6. Modul Pengiriman & Kurir (`/pengiriman`)
- Menampilkan daftar pengiriman (`PENGIRIMAN`) yang terhubung ke transaksi (`ID_TRANSAKSI`, nama pelanggan, no HP, alamat tujuan, nama kurir, kendaraan, status).
- Kasir/Pemilik dapat menugaskan pengiriman untuk transaksi yang belum memiliki entri di `PENGIRIMAN` (menjaga aturan `UNIQUE(ID_TRANSAKSI)`).
- Kurir dapat memperbarui `STATUS` pengiriman (`Diproses` $\rightarrow$ `Dikerjakan` $\rightarrow$ `Selesai`).

### 5.7. Modul Bahan Baku & Stok (`/bahan-baku`)
- Menampilkan daftar `BAHAN_BAKU` (`ID_BAHAN`, `NAMA_BAHAN`, `STOK_TERSEDIA`, `SATUAN`).
- Fitur **Tambah Bahan Baru** dan **Restock (+ Tambah Stok)** untuk memperbarui `STOK_TERSEDIA`.
- Tab **Riwayat Pemakaian Bahan** yang menampilkan hasil *join* `PENGGUNAAN_BAHAN`, `PROGRESS_TRACK`, `DETAIL_TRANSAKSI`, dan `BAHAN_BAKU` (sesuai Query Mission Objective #4).

### 5.8. Modul Laporan & Mission Objectives (`/laporan`)
Mengimplementasikan seluruh *Data Queries* Fase 1 & 5 kueri *Mission Objectives* Fase 3 dalam bentuk tabel interaktif dan tombol ekspor CSV/Print:
1. Laporan Transaksi per Periode & Status Pembayaran (`COUNT`, `SUM(TOTAL_BAYAR)`).
2. Histori Transaksi per Pelanggan.
3. Rekapitulasi Layanan Terlaris & Pendapatan per Layanan.
4. Laporan Konsumsi Bahan Baku per Periode.

### 5.9. Portal Pelanggan (`/cek-status`)
- Halaman publik sederhana dengan kolom pencarian `ID_TRANSAKSI` atau `NO_HP`.
- Menampilkan ringkasan nota, status bayar, daftar item layanan yang sedang dikerjakan beserta progress tahapan cucian (`PROGRESS_TRACK`), serta status pengiriman kurir (`PENGIRIMAN`).

---

## 6. Spesifikasi API / Endpoint Backend

| Method | Endpoint | Fungsi Utama |
| :--- | :--- | :--- |
| `GET` | `/api/dashboard` | Ringkasan metrik harian/bulanan, antrean proses, stok menipis. |
| `GET/POST/PUT/DELETE` | `/api/pelanggan` | CRUD tabel `PELANGGAN`. |
| `GET/POST/PUT/DELETE` | `/api/pegawai` | CRUD `PEGAWAI` + subclass `KASIR`/`PETUGAS_CUCI`/`KURIR`. |
| `GET/POST/PUT/DELETE` | `/api/layanan` | CRUD tabel `LAYANAN`. |
| `GET/POST/DELETE` | `/api/transaksi` | Daftar transaksi (filter tanggal/status), buat transaksi + detail + pengiriman, hapus (khusus Pemilik). |
| `PATCH` | `/api/transaksi/:id/bayar` | Update `STATUS_BAYAR` (`LUNAS`/`BELUM LUNAS`). |
| `GET/POST/PATCH` | `/api/tracking` | Daftar & tambah/update `PROGRESS_TRACK` + catat `PENGGUNAAN_BAHAN` & potong stok atomik. |
| `GET/POST/PATCH` | `/api/pengiriman` | Daftar pengiriman, assign kurir, update status pengiriman. |
| `GET/POST/PATCH/DELETE` | `/api/bahan-baku` | CRUD `BAHAN_BAKU`, restock, dan riwayat `PENGGUNAAN_BAHAN`. |
| `GET` | `/api/laporan` | Agregasi pendapatan per periode/status bayar & pemakaian bahan. |
| `GET` | `/api/cek-status?q=...` | Lookup publik status transaksi, proses cuci, dan pengiriman untuk pelanggan. |

---

## 7. Kebutuhan Non-Fungsional & Teknis

1. **Integritas Transaksional (ACID):** Operasi multi-tabel (pembuatan transaksi beserta detailnya, pembuatan pegawai + subclass, pencatatan pemakaian bahan + pengurangan stok) **wajib** dibungkus dalam `BEGIN ... COMMIT / ROLLBACK` di PostgreSQL.
2. **Validasi Ganda:** Seluruh aturan `CHECK` dan `UNIQUE` di PostgreSQL juga divalidasi di sisi form frontend dan backend sebelum kueri dikirim agar pesan error ramah bagi pengguna.
3. **Desain Antarmuka:** **Gunakan `DESIGN.md`** untuk seluruh keputusan visual (warna, tipografi, spacing, komponen, mode terang/gelap, dan responsivitas).
4. **Koneksi Database:** Menggunakan environment variable `DATABASE_URL` yang mengarah ke database PostgreSQL `fresh_clean_laundry` (kompatibel dengan skema dan data awal dari Proyek Fase 3).

---

## 8. Kriteria Penerimaan (*Acceptance Criteria*)

Website dinyatakan selesai dan siap beroperasi apabila:
- [ ] Seluruh 12 tabel PostgreSQL pada Fase 3 terhubung dan dapat dioperasikan tanpa mengubah struktur skema utama.
- [ ] Pembuatan transaksi multi-layanan menghitung `SUBTOTAL` dan `TOTAL_BAYAR` dengan akurat hingga 2 angka desimal (`NUMERIC(12,2)`).
- [ ] Pencatatan penggunaan bahan baku otomatis mengurangi `STOK_TERSEDIA` dan menolak input apabila stok akan menjadi negatif.
- [ ] Satu transaksi maksimal hanya memiliki 1 data pengiriman (`UNIQUE(ID_TRANSAKSI)`).
- [ ] Penghapusan data master yang masih terikat transaksi ditolak dengan pesan error yang jelas (`ON DELETE RESTRICT`), sedangkan penghapusan transaksi oleh Pemilik membersihkan seluruh data turunannya (`ON DELETE CASCADE`).
- [ ] Pelanggan dapat mengecek status cucian dan pengiriman melalui `/cek-status` menggunakan `ID_TRANSAKSI` atau `NO_HP`.
- [ ] Seluruh tampilan UI mengikuti spesifikasi pada `DESIGN.md`.
