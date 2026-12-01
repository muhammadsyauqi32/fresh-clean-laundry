--
-- PostgreSQL database dump
--

\restrict U1mHOrU6Q6iMQzuqg0vhmfUJQGXVnCLxayhoxCjSlB6GFaXDqM171pecPdeRsSv

-- Dumped from database version 18.1
-- Dumped by pg_dump version 18.1

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

ALTER TABLE IF EXISTS ONLY public.transaksi DROP CONSTRAINT IF EXISTS transaksi_id_pelanggan_fkey;
ALTER TABLE IF EXISTS ONLY public.transaksi DROP CONSTRAINT IF EXISTS transaksi_id_pegawai_fkey;
ALTER TABLE IF EXISTS ONLY public.progress_track DROP CONSTRAINT IF EXISTS progress_track_id_pegawai_fkey;
ALTER TABLE IF EXISTS ONLY public.progress_track DROP CONSTRAINT IF EXISTS progress_track_id_detail_fkey;
ALTER TABLE IF EXISTS ONLY public.petugas_cuci DROP CONSTRAINT IF EXISTS petugas_cuci_id_pegawai_fkey;
ALTER TABLE IF EXISTS ONLY public.pengiriman DROP CONSTRAINT IF EXISTS pengiriman_id_transaksi_fkey;
ALTER TABLE IF EXISTS ONLY public.pengiriman DROP CONSTRAINT IF EXISTS pengiriman_id_pegawai_fkey;
ALTER TABLE IF EXISTS ONLY public.penggunaan_bahan DROP CONSTRAINT IF EXISTS penggunaan_bahan_id_progress_fkey;
ALTER TABLE IF EXISTS ONLY public.penggunaan_bahan DROP CONSTRAINT IF EXISTS penggunaan_bahan_id_bahan_fkey;
ALTER TABLE IF EXISTS ONLY public.kurir DROP CONSTRAINT IF EXISTS kurir_id_pegawai_fkey;
ALTER TABLE IF EXISTS ONLY public.kasir DROP CONSTRAINT IF EXISTS kasir_id_pegawai_fkey;
ALTER TABLE IF EXISTS ONLY public.detail_transaksi DROP CONSTRAINT IF EXISTS detail_transaksi_id_transaksi_fkey;
ALTER TABLE IF EXISTS ONLY public.detail_transaksi DROP CONSTRAINT IF EXISTS detail_transaksi_id_layanan_fkey;
DROP INDEX IF EXISTS public.idx_transaksi_tgl;
DROP INDEX IF EXISTS public.idx_transaksi_pelanggan;
DROP INDEX IF EXISTS public.idx_progress_detail;
DROP INDEX IF EXISTS public.idx_pengiriman_kurir;
DROP INDEX IF EXISTS public.idx_penggunaan_progress;
DROP INDEX IF EXISTS public.idx_detail_transaksi_trx;
ALTER TABLE IF EXISTS ONLY public.transaksi DROP CONSTRAINT IF EXISTS transaksi_pkey;
ALTER TABLE IF EXISTS ONLY public.progress_track DROP CONSTRAINT IF EXISTS progress_track_pkey;
ALTER TABLE IF EXISTS ONLY public.petugas_cuci DROP CONSTRAINT IF EXISTS petugas_cuci_pkey;
ALTER TABLE IF EXISTS ONLY public.pengiriman DROP CONSTRAINT IF EXISTS pengiriman_pkey;
ALTER TABLE IF EXISTS ONLY public.pengiriman DROP CONSTRAINT IF EXISTS pengiriman_id_transaksi_key;
ALTER TABLE IF EXISTS ONLY public.penggunaan_bahan DROP CONSTRAINT IF EXISTS penggunaan_bahan_pkey;
ALTER TABLE IF EXISTS ONLY public.pelanggan DROP CONSTRAINT IF EXISTS pelanggan_pkey;
ALTER TABLE IF EXISTS ONLY public.pelanggan DROP CONSTRAINT IF EXISTS pelanggan_no_hp_key;
ALTER TABLE IF EXISTS ONLY public.pegawai DROP CONSTRAINT IF EXISTS pegawai_pkey;
ALTER TABLE IF EXISTS ONLY public.pegawai DROP CONSTRAINT IF EXISTS pegawai_no_hp_key;
ALTER TABLE IF EXISTS ONLY public.layanan DROP CONSTRAINT IF EXISTS layanan_pkey;
ALTER TABLE IF EXISTS ONLY public.layanan DROP CONSTRAINT IF EXISTS layanan_nama_layanan_key;
ALTER TABLE IF EXISTS ONLY public.kurir DROP CONSTRAINT IF EXISTS kurir_pkey;
ALTER TABLE IF EXISTS ONLY public.kasir DROP CONSTRAINT IF EXISTS kasir_pkey;
ALTER TABLE IF EXISTS ONLY public.detail_transaksi DROP CONSTRAINT IF EXISTS detail_transaksi_pkey;
ALTER TABLE IF EXISTS ONLY public.bahan_baku DROP CONSTRAINT IF EXISTS bahan_baku_pkey;
ALTER TABLE IF EXISTS ONLY public.bahan_baku DROP CONSTRAINT IF EXISTS bahan_baku_nama_bahan_key;
DROP TABLE IF EXISTS public.transaksi;
DROP TABLE IF EXISTS public.progress_track;
DROP TABLE IF EXISTS public.petugas_cuci;
DROP TABLE IF EXISTS public.pengiriman;
DROP TABLE IF EXISTS public.penggunaan_bahan;
DROP TABLE IF EXISTS public.pelanggan;
DROP TABLE IF EXISTS public.pegawai;
DROP TABLE IF EXISTS public.layanan;
DROP TABLE IF EXISTS public.kurir;
DROP TABLE IF EXISTS public.kasir;
DROP TABLE IF EXISTS public.detail_transaksi;
DROP TABLE IF EXISTS public.bahan_baku;
SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: bahan_baku; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.bahan_baku (
    id_bahan character varying(10) NOT NULL,
    nama_bahan character varying(100) NOT NULL,
    stok_tersedia numeric(10,2) DEFAULT 0 NOT NULL,
    satuan character varying(20) NOT NULL,
    CONSTRAINT chk_bahan_stok_nonneg CHECK ((stok_tersedia >= (0)::numeric))
);


ALTER TABLE public.bahan_baku OWNER TO postgres;

--
-- Name: detail_transaksi; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.detail_transaksi (
    id_detail character varying(10) NOT NULL,
    id_layanan character varying(10) NOT NULL,
    id_transaksi character varying(10) NOT NULL,
    jumlah numeric(10,2) NOT NULL,
    subtotal numeric(12,2) NOT NULL,
    satuan character varying(20) NOT NULL,
    CONSTRAINT chk_detail_jumlah_pos CHECK ((jumlah > (0)::numeric)),
    CONSTRAINT chk_detail_subtotal_pos CHECK ((subtotal > (0)::numeric))
);


ALTER TABLE public.detail_transaksi OWNER TO postgres;

--
-- Name: kasir; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.kasir (
    id_pegawai character varying(10) NOT NULL,
    shift_kerja character varying(50) NOT NULL
);


ALTER TABLE public.kasir OWNER TO postgres;

--
-- Name: kurir; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.kurir (
    id_pegawai character varying(10) NOT NULL,
    kendaraan character varying(50) NOT NULL,
    area_pengiriman character varying(100) NOT NULL
);


ALTER TABLE public.kurir OWNER TO postgres;

--
-- Name: layanan; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.layanan (
    id_layanan character varying(10) NOT NULL,
    nama_layanan character varying(100) NOT NULL,
    harga_per_satuan numeric(12,2) NOT NULL,
    CONSTRAINT chk_layanan_harga_pos CHECK ((harga_per_satuan > (0)::numeric))
);


ALTER TABLE public.layanan OWNER TO postgres;

--
-- Name: pegawai; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pegawai (
    id_pegawai character varying(10) NOT NULL,
    nama_pegawai character varying(100) NOT NULL,
    no_hp character varying(20) NOT NULL
);


ALTER TABLE public.pegawai OWNER TO postgres;

--
-- Name: pelanggan; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pelanggan (
    id_pelanggan character varying(10) NOT NULL,
    nama_pelanggan character varying(100) NOT NULL,
    no_hp character varying(20) NOT NULL,
    alamat text NOT NULL,
    CONSTRAINT chk_pelanggan_no_hp_len CHECK ((char_length(regexp_replace((no_hp)::text, '\s+'::text, ''::text, 'g'::text)) >= 10))
);


ALTER TABLE public.pelanggan OWNER TO postgres;

--
-- Name: penggunaan_bahan; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.penggunaan_bahan (
    id_penggunaan character varying(10) NOT NULL,
    id_progress character varying(10) NOT NULL,
    id_bahan character varying(10) NOT NULL,
    jumlah_terpakai numeric(10,2) NOT NULL,
    CONSTRAINT chk_penggunaan_jumlah_pos CHECK ((jumlah_terpakai > (0)::numeric))
);


ALTER TABLE public.penggunaan_bahan OWNER TO postgres;

--
-- Name: pengiriman; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pengiriman (
    id_pengiriman character varying(10) NOT NULL,
    id_transaksi character varying(10) NOT NULL,
    id_pegawai character varying(10) NOT NULL,
    alamat_tujuan text NOT NULL,
    status character varying(30) DEFAULT 'Diproses'::character varying NOT NULL
);


ALTER TABLE public.pengiriman OWNER TO postgres;

--
-- Name: petugas_cuci; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.petugas_cuci (
    id_pegawai character varying(10) NOT NULL,
    area_kerja character varying(50) NOT NULL
);


ALTER TABLE public.petugas_cuci OWNER TO postgres;

--
-- Name: progress_track; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.progress_track (
    id_progress character varying(10) NOT NULL,
    id_detail character varying(10) NOT NULL,
    id_pegawai character varying(10) NOT NULL,
    tahapan character varying(50) NOT NULL,
    status character varying(30) NOT NULL
);


ALTER TABLE public.progress_track OWNER TO postgres;

--
-- Name: transaksi; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.transaksi (
    id_transaksi character varying(10) NOT NULL,
    id_pelanggan character varying(10) NOT NULL,
    id_pegawai character varying(10) NOT NULL,
    tgl_transaksi date DEFAULT CURRENT_DATE NOT NULL,
    tgl_estimasi date NOT NULL,
    status_bayar character varying(20) DEFAULT 'BELUM LUNAS'::character varying NOT NULL,
    total_bayar numeric(12,2) NOT NULL,
    CONSTRAINT chk_transaksi_estimasi CHECK ((tgl_estimasi >= tgl_transaksi)),
    CONSTRAINT chk_transaksi_status_bayar CHECK (((status_bayar)::text = ANY ((ARRAY['LUNAS'::character varying, 'BELUM LUNAS'::character varying])::text[]))),
    CONSTRAINT chk_transaksi_total_pos CHECK ((total_bayar > (0)::numeric))
);


ALTER TABLE public.transaksi OWNER TO postgres;

--
-- Data for Name: bahan_baku; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.bahan_baku (id_bahan, nama_bahan, stok_tersedia, satuan) FROM stdin;
B002	Pelembut Pakaian Lavender	32.00	Liter
B003	Pemutih Oksigen Aman Warna	14.00	Liter
B004	Parfum Laundry Sakura	8.50	Liter
B005	Plastik Packaging Roll	120.00	Meter
B001	Deterjen Cair Konsentrat	50.50	Liter
\.


--
-- Data for Name: detail_transaksi; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.detail_transaksi (id_detail, id_layanan, id_transaksi, jumlah, subtotal, satuan) FROM stdin;
DT001	L002	TR001	5.00	45000.00	Kg
DT002	L001	TR002	3.00	21000.00	Kg
DT003	L004	TR002	1.24	31000.00	Pcs
DT004	L003	TR003	3.00	45000.00	Kg
DT005	L001	TR004	1.00	7000.00	Kg
D001	L002	TR005	2.30	20700.00	Kg
\.


--
-- Data for Name: kasir; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.kasir (id_pegawai, shift_kerja) FROM stdin;
PG001	Pagi (07:00 - 15:00)
PG004	Siang (14:00 - 22:00)
\.


--
-- Data for Name: kurir; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.kurir (id_pegawai, kendaraan, area_pengiriman) FROM stdin;
PG003	Motor Box (D 4521 ABC)	Bandung Utara & Tengah
\.


--
-- Data for Name: layanan; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.layanan (id_layanan, nama_layanan, harga_per_satuan) FROM stdin;
L001	Cuci Kering Lipat (Kiloan)	7000.00
L002	Cuci Komplit Setrika (Kiloan)	9000.00
L003	Cuci Express 6 Jam (Kiloan)	15000.00
L004	Cuci Bed Cover / Selimut	25000.00
L005	Cuci Jas / Kebaya (Satuan)	30000.00
\.


--
-- Data for Name: pegawai; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.pegawai (id_pegawai, nama_pegawai, no_hp) FROM stdin;
PG001	Rina Kartika	081111222333
PG002	Dedi Kurniawan	081111222444
PG003	Tono Saputra	081111222555
PG004	Sari Wulandari	081111222666
PG005	Agus Setiawan	081111222777
\.


--
-- Data for Name: pelanggan; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.pelanggan (id_pelanggan, nama_pelanggan, no_hp, alamat) FROM stdin;
PL001	Budi Santoso	081234567890	Jl. Melati No. 12, Bandung
PL002	Siti Aminah	081298765432	Jl. Kenanga No. 5, Bandung
PL003	Andi Wijaya	081345678901	Komp. Permata Blok B3, Cimahi
PL004	Dewi Lestari	085678901234	Jl. Anggrek No. 28, Bandung
PL005	Rizky Pratama	087712345678	Jl. Dago Asri No. 9, Bandung
PL006	Budi Santoso	123123123123312	asddas
\.


--
-- Data for Name: penggunaan_bahan; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.penggunaan_bahan (id_penggunaan, id_progress, id_bahan, jumlah_terpakai) FROM stdin;
PB001	PR001	B001	0.25
PB002	PR001	B002	0.15
PB003	PR003	B001	0.20
\.


--
-- Data for Name: pengiriman; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.pengiriman (id_pengiriman, id_transaksi, id_pegawai, alamat_tujuan, status) FROM stdin;
K001	TR001	PG003	Jl. Melati No. 12, Bandung	Selesai
K002	TR002	PG003	Jl. Kenanga No. 5, Bandung	Selesai
K003	TR004	PG003	Jl. Melati No. 12, Bandung	Selesai
K004	TR003	PG003	Komp. Permata Blok B3, Cimahi	Diproses
\.


--
-- Data for Name: petugas_cuci; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.petugas_cuci (id_pegawai, area_kerja) FROM stdin;
PG002	Mesin Cuci & Pengering
PG005	Setrika & Packaging
\.


--
-- Data for Name: progress_track; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.progress_track (id_progress, id_detail, id_pegawai, tahapan, status) FROM stdin;
PR001	DT001	PG002	Mencuci	Completed
PR002	DT001	PG005	Packaging	Completed
PR005	DT004	PG005	Menyetrika	Completed
PR004	DT003	PG002	Pengeringan	Completed
PR003	DT002	PG002	Mencuci	Completed
\.


--
-- Data for Name: transaksi; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.transaksi (id_transaksi, id_pelanggan, id_pegawai, tgl_transaksi, tgl_estimasi, status_bayar, total_bayar) FROM stdin;
TR001	PL001	PG001	2026-11-16	2026-11-18	LUNAS	45000.00
TR003	PL003	PG004	2026-11-18	2026-11-18	LUNAS	45000.00
TR002	PL002	PG001	2026-11-17	2026-11-19	LUNAS	52000.00
TR004	PL001	PG001	2026-11-30	2026-12-02	BELUM LUNAS	7000.00
TR005	PL002	PG001	2026-12-01	2026-12-03	BELUM LUNAS	20700.00
\.


--
-- Name: bahan_baku bahan_baku_nama_bahan_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.bahan_baku
    ADD CONSTRAINT bahan_baku_nama_bahan_key UNIQUE (nama_bahan);


--
-- Name: bahan_baku bahan_baku_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.bahan_baku
    ADD CONSTRAINT bahan_baku_pkey PRIMARY KEY (id_bahan);


--
-- Name: detail_transaksi detail_transaksi_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.detail_transaksi
    ADD CONSTRAINT detail_transaksi_pkey PRIMARY KEY (id_detail);


--
-- Name: kasir kasir_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kasir
    ADD CONSTRAINT kasir_pkey PRIMARY KEY (id_pegawai);


--
-- Name: kurir kurir_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kurir
    ADD CONSTRAINT kurir_pkey PRIMARY KEY (id_pegawai);


--
-- Name: layanan layanan_nama_layanan_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.layanan
    ADD CONSTRAINT layanan_nama_layanan_key UNIQUE (nama_layanan);


--
-- Name: layanan layanan_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.layanan
    ADD CONSTRAINT layanan_pkey PRIMARY KEY (id_layanan);


--
-- Name: pegawai pegawai_no_hp_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pegawai
    ADD CONSTRAINT pegawai_no_hp_key UNIQUE (no_hp);


--
-- Name: pegawai pegawai_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pegawai
    ADD CONSTRAINT pegawai_pkey PRIMARY KEY (id_pegawai);


--
-- Name: pelanggan pelanggan_no_hp_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pelanggan
    ADD CONSTRAINT pelanggan_no_hp_key UNIQUE (no_hp);


--
-- Name: pelanggan pelanggan_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pelanggan
    ADD CONSTRAINT pelanggan_pkey PRIMARY KEY (id_pelanggan);


--
-- Name: penggunaan_bahan penggunaan_bahan_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.penggunaan_bahan
    ADD CONSTRAINT penggunaan_bahan_pkey PRIMARY KEY (id_penggunaan);


--
-- Name: pengiriman pengiriman_id_transaksi_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengiriman
    ADD CONSTRAINT pengiriman_id_transaksi_key UNIQUE (id_transaksi);


--
-- Name: pengiriman pengiriman_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengiriman
    ADD CONSTRAINT pengiriman_pkey PRIMARY KEY (id_pengiriman);


--
-- Name: petugas_cuci petugas_cuci_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.petugas_cuci
    ADD CONSTRAINT petugas_cuci_pkey PRIMARY KEY (id_pegawai);


--
-- Name: progress_track progress_track_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.progress_track
    ADD CONSTRAINT progress_track_pkey PRIMARY KEY (id_progress);


--
-- Name: transaksi transaksi_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.transaksi
    ADD CONSTRAINT transaksi_pkey PRIMARY KEY (id_transaksi);


--
-- Name: idx_detail_transaksi_trx; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_detail_transaksi_trx ON public.detail_transaksi USING btree (id_transaksi);


--
-- Name: idx_penggunaan_progress; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_penggunaan_progress ON public.penggunaan_bahan USING btree (id_progress);


--
-- Name: idx_pengiriman_kurir; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_pengiriman_kurir ON public.pengiriman USING btree (id_pegawai);


--
-- Name: idx_progress_detail; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_progress_detail ON public.progress_track USING btree (id_detail);


--
-- Name: idx_transaksi_pelanggan; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_transaksi_pelanggan ON public.transaksi USING btree (id_pelanggan);


--
-- Name: idx_transaksi_tgl; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_transaksi_tgl ON public.transaksi USING btree (tgl_transaksi);


--
-- Name: detail_transaksi detail_transaksi_id_layanan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.detail_transaksi
    ADD CONSTRAINT detail_transaksi_id_layanan_fkey FOREIGN KEY (id_layanan) REFERENCES public.layanan(id_layanan) ON DELETE RESTRICT;


--
-- Name: detail_transaksi detail_transaksi_id_transaksi_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.detail_transaksi
    ADD CONSTRAINT detail_transaksi_id_transaksi_fkey FOREIGN KEY (id_transaksi) REFERENCES public.transaksi(id_transaksi) ON DELETE CASCADE;


--
-- Name: kasir kasir_id_pegawai_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kasir
    ADD CONSTRAINT kasir_id_pegawai_fkey FOREIGN KEY (id_pegawai) REFERENCES public.pegawai(id_pegawai) ON DELETE CASCADE;


--
-- Name: kurir kurir_id_pegawai_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kurir
    ADD CONSTRAINT kurir_id_pegawai_fkey FOREIGN KEY (id_pegawai) REFERENCES public.pegawai(id_pegawai) ON DELETE CASCADE;


--
-- Name: penggunaan_bahan penggunaan_bahan_id_bahan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.penggunaan_bahan
    ADD CONSTRAINT penggunaan_bahan_id_bahan_fkey FOREIGN KEY (id_bahan) REFERENCES public.bahan_baku(id_bahan) ON DELETE RESTRICT;


--
-- Name: penggunaan_bahan penggunaan_bahan_id_progress_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.penggunaan_bahan
    ADD CONSTRAINT penggunaan_bahan_id_progress_fkey FOREIGN KEY (id_progress) REFERENCES public.progress_track(id_progress) ON DELETE CASCADE;


--
-- Name: pengiriman pengiriman_id_pegawai_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengiriman
    ADD CONSTRAINT pengiriman_id_pegawai_fkey FOREIGN KEY (id_pegawai) REFERENCES public.kurir(id_pegawai) ON DELETE RESTRICT;


--
-- Name: pengiriman pengiriman_id_transaksi_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengiriman
    ADD CONSTRAINT pengiriman_id_transaksi_fkey FOREIGN KEY (id_transaksi) REFERENCES public.transaksi(id_transaksi) ON DELETE CASCADE;


--
-- Name: petugas_cuci petugas_cuci_id_pegawai_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.petugas_cuci
    ADD CONSTRAINT petugas_cuci_id_pegawai_fkey FOREIGN KEY (id_pegawai) REFERENCES public.pegawai(id_pegawai) ON DELETE CASCADE;


--
-- Name: progress_track progress_track_id_detail_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.progress_track
    ADD CONSTRAINT progress_track_id_detail_fkey FOREIGN KEY (id_detail) REFERENCES public.detail_transaksi(id_detail) ON DELETE CASCADE;


--
-- Name: progress_track progress_track_id_pegawai_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.progress_track
    ADD CONSTRAINT progress_track_id_pegawai_fkey FOREIGN KEY (id_pegawai) REFERENCES public.petugas_cuci(id_pegawai) ON DELETE RESTRICT;


--
-- Name: transaksi transaksi_id_pegawai_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.transaksi
    ADD CONSTRAINT transaksi_id_pegawai_fkey FOREIGN KEY (id_pegawai) REFERENCES public.kasir(id_pegawai) ON DELETE RESTRICT;


--
-- Name: transaksi transaksi_id_pelanggan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.transaksi
    ADD CONSTRAINT transaksi_id_pelanggan_fkey FOREIGN KEY (id_pelanggan) REFERENCES public.pelanggan(id_pelanggan) ON DELETE RESTRICT;


--
-- PostgreSQL database dump complete
--

\unrestrict U1mHOrU6Q6iMQzuqg0vhmfUJQGXVnCLxayhoxCjSlB6GFaXDqM171pecPdeRsSv

