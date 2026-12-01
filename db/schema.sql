-- Skema Basis Data PostgreSQL: fresh_clean_laundry (12 Tabel 3NF - Fase 1-3)
-- Kompatibel dengan PRD Fresh & Clean Laundry Express

CREATE TABLE IF NOT EXISTS pelanggan (
    id_pelanggan   VARCHAR(10) PRIMARY KEY,
    nama_pelanggan VARCHAR(100) NOT NULL,
    no_hp          VARCHAR(20) NOT NULL UNIQUE,
    alamat         TEXT NOT NULL,
    CONSTRAINT chk_pelanggan_no_hp_len CHECK (char_length(regexp_replace(no_hp, '\s+', '', 'g')) >= 10)
);

CREATE TABLE IF NOT EXISTS pegawai (
    id_pegawai   VARCHAR(10) PRIMARY KEY,
    nama_pegawai VARCHAR(100) NOT NULL,
    no_hp        VARCHAR(20) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS kasir (
    id_pegawai  VARCHAR(10) PRIMARY KEY REFERENCES pegawai(id_pegawai) ON DELETE CASCADE,
    shift_kerja VARCHAR(50) NOT NULL
);

CREATE TABLE IF NOT EXISTS petugas_cuci (
    id_pegawai VARCHAR(10) PRIMARY KEY REFERENCES pegawai(id_pegawai) ON DELETE CASCADE,
    area_kerja VARCHAR(50) NOT NULL
);

CREATE TABLE IF NOT EXISTS kurir (
    id_pegawai      VARCHAR(10) PRIMARY KEY REFERENCES pegawai(id_pegawai) ON DELETE CASCADE,
    kendaraan       VARCHAR(50) NOT NULL,
    area_pengiriman VARCHAR(100) NOT NULL
);

CREATE TABLE IF NOT EXISTS layanan (
    id_layanan       VARCHAR(10) PRIMARY KEY,
    nama_layanan     VARCHAR(100) NOT NULL UNIQUE,
    harga_per_satuan NUMERIC(12, 2) NOT NULL,
    CONSTRAINT chk_layanan_harga_pos CHECK (harga_per_satuan > 0)
);

CREATE TABLE IF NOT EXISTS transaksi (
    id_transaksi  VARCHAR(10) PRIMARY KEY,
    id_pelanggan  VARCHAR(10) NOT NULL REFERENCES pelanggan(id_pelanggan) ON DELETE RESTRICT,
    id_pegawai    VARCHAR(10) NOT NULL REFERENCES kasir(id_pegawai) ON DELETE RESTRICT,
    tgl_transaksi DATE NOT NULL DEFAULT CURRENT_DATE,
    tgl_estimasi  DATE NOT NULL,
    status_bayar  VARCHAR(20) NOT NULL DEFAULT 'BELUM LUNAS',
    total_bayar   NUMERIC(12, 2) NOT NULL,
    CONSTRAINT chk_transaksi_estimasi CHECK (tgl_estimasi >= tgl_transaksi),
    CONSTRAINT chk_transaksi_status_bayar CHECK (status_bayar IN ('LUNAS', 'BELUM LUNAS')),
    CONSTRAINT chk_transaksi_total_pos CHECK (total_bayar > 0)
);

CREATE TABLE IF NOT EXISTS detail_transaksi (
    id_detail    VARCHAR(10) PRIMARY KEY,
    id_layanan   VARCHAR(10) NOT NULL REFERENCES layanan(id_layanan) ON DELETE RESTRICT,
    id_transaksi VARCHAR(10) NOT NULL REFERENCES transaksi(id_transaksi) ON DELETE CASCADE,
    jumlah       NUMERIC(10, 2) NOT NULL,
    subtotal     NUMERIC(12, 2) NOT NULL,
    satuan       VARCHAR(20) NOT NULL,
    CONSTRAINT chk_detail_jumlah_pos CHECK (jumlah > 0),
    CONSTRAINT chk_detail_subtotal_pos CHECK (subtotal > 0)
);

CREATE TABLE IF NOT EXISTS progress_track (
    id_progress VARCHAR(10) PRIMARY KEY,
    id_detail   VARCHAR(10) NOT NULL REFERENCES detail_transaksi(id_detail) ON DELETE CASCADE,
    id_pegawai  VARCHAR(10) NOT NULL REFERENCES petugas_cuci(id_pegawai) ON DELETE RESTRICT,
    tahapan     VARCHAR(50) NOT NULL,
    status      VARCHAR(30) NOT NULL
);

CREATE TABLE IF NOT EXISTS bahan_baku (
    id_bahan      VARCHAR(10) PRIMARY KEY,
    nama_bahan    VARCHAR(100) NOT NULL UNIQUE,
    stok_tersedia NUMERIC(10, 2) NOT NULL DEFAULT 0,
    satuan        VARCHAR(20) NOT NULL,
    CONSTRAINT chk_bahan_stok_nonneg CHECK (stok_tersedia >= 0)
);

CREATE TABLE IF NOT EXISTS penggunaan_bahan (
    id_penggunaan   VARCHAR(10) PRIMARY KEY,
    id_progress     VARCHAR(10) NOT NULL REFERENCES progress_track(id_progress) ON DELETE CASCADE,
    id_bahan        VARCHAR(10) NOT NULL REFERENCES bahan_baku(id_bahan) ON DELETE RESTRICT,
    jumlah_terpakai NUMERIC(10, 2) NOT NULL,
    CONSTRAINT chk_penggunaan_jumlah_pos CHECK (jumlah_terpakai > 0)
);

CREATE TABLE IF NOT EXISTS pengiriman (
    id_pengiriman VARCHAR(10) PRIMARY KEY,
    id_transaksi  VARCHAR(10) NOT NULL UNIQUE REFERENCES transaksi(id_transaksi) ON DELETE CASCADE,
    id_pegawai    VARCHAR(10) NOT NULL REFERENCES kurir(id_pegawai) ON DELETE RESTRICT,
    alamat_tujuan TEXT NOT NULL,
    status        VARCHAR(30) NOT NULL DEFAULT 'Diproses'
);

-- Indeks untuk pencarian cepat pada operasional harian & portal pelanggan
CREATE INDEX IF NOT EXISTS idx_transaksi_tgl ON transaksi(tgl_transaksi);
CREATE INDEX IF NOT EXISTS idx_transaksi_pelanggan ON transaksi(id_pelanggan);
CREATE INDEX IF NOT EXISTS idx_detail_transaksi_trx ON detail_transaksi(id_transaksi);
CREATE INDEX IF NOT EXISTS idx_progress_detail ON progress_track(id_detail);
CREATE INDEX IF NOT EXISTS idx_penggunaan_progress ON penggunaan_bahan(id_progress);
CREATE INDEX IF NOT EXISTS idx_pengiriman_kurir ON pengiriman(id_pegawai);
