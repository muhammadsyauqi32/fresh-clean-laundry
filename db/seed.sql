-- Data Awal (Seed) Fresh & Clean Laundry Express
-- Idempotent (ON CONFLICT DO NOTHING)

INSERT INTO pelanggan (id_pelanggan, nama_pelanggan, no_hp, alamat) VALUES
  ('PL001', 'Budi Santoso', '081234567890', 'Jl. Melati No. 12, Bandung'),
  ('PL002', 'Siti Aminah', '081298765432', 'Jl. Kenanga No. 5, Bandung'),
  ('PL003', 'Andi Wijaya', '081345678901', 'Komp. Permata Blok B3, Cimahi'),
  ('PL004', 'Dewi Lestari', '085678901234', 'Jl. Anggrek No. 28, Bandung'),
  ('PL005', 'Rizky Pratama', '087712345678', 'Jl. Dago Asri No. 9, Bandung')
ON CONFLICT DO NOTHING;

INSERT INTO pegawai (id_pegawai, nama_pegawai, no_hp) VALUES
  ('PG001', 'Rina Kartika', '081111222333'),
  ('PG002', 'Dedi Kurniawan', '081111222444'),
  ('PG003', 'Tono Saputra', '081111222555'),
  ('PG004', 'Sari Wulandari', '081111222666'),
  ('PG005', 'Agus Setiawan', '081111222777')
ON CONFLICT DO NOTHING;

INSERT INTO kasir (id_pegawai, shift_kerja) VALUES
  ('PG001', 'Pagi (07:00 - 15:00)'),
  ('PG004', 'Siang (14:00 - 22:00)')
ON CONFLICT DO NOTHING;

INSERT INTO petugas_cuci (id_pegawai, area_kerja) VALUES
  ('PG002', 'Mesin Cuci & Pengering'),
  ('PG005', 'Setrika & Packaging')
ON CONFLICT DO NOTHING;

INSERT INTO kurir (id_pegawai, kendaraan, area_pengiriman) VALUES
  ('PG003', 'Motor Box (D 4521 ABC)', 'Bandung Utara & Tengah')
ON CONFLICT DO NOTHING;

INSERT INTO layanan (id_layanan, nama_layanan, harga_per_satuan) VALUES
  ('L001', 'Cuci Kering Lipat (Kiloan)', 7000.00),
  ('L002', 'Cuci Komplit Setrika (Kiloan)', 9000.00),
  ('L003', 'Cuci Express 6 Jam (Kiloan)', 15000.00),
  ('L004', 'Cuci Bed Cover / Selimut', 25000.00),
  ('L005', 'Cuci Jas / Kebaya (Satuan)', 30000.00)
ON CONFLICT DO NOTHING;

INSERT INTO bahan_baku (id_bahan, nama_bahan, stok_tersedia, satuan) VALUES
  ('B001', 'Deterjen Cair Konsentrat', 45.50, 'Liter'),
  ('B002', 'Pelembut Pakaian Lavender', 32.00, 'Liter'),
  ('B003', 'Pemutih Oksigen Aman Warna', 14.00, 'Liter'),
  ('B004', 'Parfum Laundry Sakura', 8.50, 'Liter'),
  ('B005', 'Plastik Packaging Roll', 120.00, 'Meter')
ON CONFLICT DO NOTHING;

INSERT INTO transaksi (id_transaksi, id_pelanggan, id_pegawai, tgl_transaksi, tgl_estimasi, status_bayar, total_bayar) VALUES
  ('TR001', 'PL001', 'PG001', CURRENT_DATE - INTERVAL '2 days', CURRENT_DATE, 'LUNAS', 45000.00),
  ('TR002', 'PL002', 'PG001', CURRENT_DATE - INTERVAL '1 day', CURRENT_DATE + INTERVAL '1 day', 'BELUM LUNAS', 52000.00),
  ('TR003', 'PL003', 'PG004', CURRENT_DATE, CURRENT_DATE, 'LUNAS', 45000.00)
ON CONFLICT DO NOTHING;

INSERT INTO detail_transaksi (id_detail, id_layanan, id_transaksi, jumlah, subtotal, satuan) VALUES
  ('DT001', 'L002', 'TR001', 5.00, 45000.00, 'Kg'),
  ('DT002', 'L001', 'TR002', 3.00, 21000.00, 'Kg'),
  ('DT003', 'L004', 'TR002', 1.24, 31000.00, 'Pcs'),
  ('DT004', 'L003', 'TR003', 3.00, 45000.00, 'Kg')
ON CONFLICT DO NOTHING;

INSERT INTO progress_track (id_progress, id_detail, id_pegawai, tahapan, status) VALUES
  ('PR001', 'DT001', 'PG002', 'Mencuci', 'Completed'),
  ('PR002', 'DT001', 'PG005', 'Packaging', 'Completed'),
  ('PR003', 'DT002', 'PG002', 'Mencuci', 'In Progress'),
  ('PR004', 'DT003', 'PG002', 'Pengeringan', 'Pending'),
  ('PR005', 'DT004', 'PG005', 'Menyetrika', 'In Progress')
ON CONFLICT DO NOTHING;

INSERT INTO penggunaan_bahan (id_penggunaan, id_progress, id_bahan, jumlah_terpakai) VALUES
  ('PB001', 'PR001', 'B001', 0.25),
  ('PB002', 'PR001', 'B002', 0.15),
  ('PB003', 'PR003', 'B001', 0.20)
ON CONFLICT DO NOTHING;

INSERT INTO pengiriman (id_pengiriman, id_transaksi, id_pegawai, alamat_tujuan, status) VALUES
  ('K001', 'TR001', 'PG003', 'Jl. Melati No. 12, Bandung', 'Selesai'),
  ('K002', 'TR002', 'PG003', 'Jl. Kenanga No. 5, Bandung', 'Diproses')
ON CONFLICT DO NOTHING;
