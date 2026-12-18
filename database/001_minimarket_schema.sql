-- ============================================================================
--  minimarket_db_hosting.sql — Database Minimarket (Hasil Normalisasi Dataset Kaggle)
--  Sumber Data : dataset1_minimarket.csv (80 Transaksi, 12 Produk Unik)
--  Fitur Wajib : Trigger BEFORE INSERT, AFTER UPDATE, dan BEFORE DELETE
--  Revisi      : CHECK stok >= 0, SELECT ... FOR UPDATE, kolom transaksi.sumber
-- ============================================================================

-- Versi SHARED HOSTING: tanpa DROP/CREATE/USE DATABASE.
-- Dijalankan di database yang sudah ditentukan di .env (DB_NAME).
-- PERHATIAN: menghapus & membuat ulang tabel MinimarketKu (data bot lama hilang).
-- Tabel lain di database yang sama (mis. milik PustakaKu) TIDAK disentuh.
SET FOREIGN_KEY_CHECKS = 0;
DROP TRIGGER IF EXISTS trg_before_insert_detail;
DROP TRIGGER IF EXISTS trg_after_insert_detail;
DROP TRIGGER IF EXISTS trg_after_update_produk;
DROP TRIGGER IF EXISTS trg_before_delete_transaksi;
DROP TABLE IF EXISTS detail_transaksi;
DROP TABLE IF EXISTS transaksi;
DROP TABLE IF EXISTS produk;
DROP TABLE IF EXISTS log_aktivitas;
DROP TABLE IF EXISTS urutan_transaksi;
DROP TABLE IF EXISTS bot_sessions;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. TABEL PRODUK (12 Master Item Unik dari Dataset Kaggle)
-- ----------------------------------------------------------------------------
CREATE TABLE produk (
    id_produk INT AUTO_INCREMENT PRIMARY KEY,
    kode_produk VARCHAR(20) NOT NULL UNIQUE,
    nama_produk VARCHAR(100) NOT NULL UNIQUE,
    kategori VARCHAR(50) NOT NULL,
    harga INT NOT NULL DEFAULT 0,
    stok INT NOT NULL DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    -- Jaring pengaman terakhir: stok tidak boleh negatif dalam kondisi apa pun
    -- (MySQL >= 8.0.16 / MariaDB >= 10.2 benar-benar menegakkan CHECK)
    CONSTRAINT chk_stok_tidak_negatif CHECK (stok >= 0)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 2. TABEL TRANSAKSI (Header 80 Transaksi T001..T080 + Transaksi Baru Bot)
-- ----------------------------------------------------------------------------
CREATE TABLE transaksi (
    id_transaksi VARCHAR(20) PRIMARY KEY,
    tanggal DATE NOT NULL,
    kasir_telegram_id BIGINT NULL,
    nama_pelanggan VARCHAR(100) NOT NULL DEFAULT 'Pelanggan Umum',
    total_item INT NOT NULL DEFAULT 0,
    total_harga INT NOT NULL DEFAULT 0,
    -- 'DATASET' = transaksi historis hasil seeding CSV (stoknya tidak pernah dikurangi trigger)
    -- 'BOT'     = transaksi baru dari bot (stoknya dikurangi oleh trigger)
    sumber VARCHAR(10) NOT NULL DEFAULT 'BOT',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 3. TABEL DETAIL_TRANSAKSI (Rincian Item per Transaksi dari Kolom Item_1..N)
-- ----------------------------------------------------------------------------
CREATE TABLE detail_transaksi (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_transaksi VARCHAR(20) NOT NULL,
    id_produk INT NOT NULL,
    qty INT NOT NULL DEFAULT 1,
    subtotal INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_detail_transaksi FOREIGN KEY (id_transaksi)
        REFERENCES transaksi(id_transaksi) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_detail_produk FOREIGN KEY (id_produk)
        REFERENCES produk(id_produk) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 4. TABEL LOG_AKTIVITAS (Bukti Eksekusi Otomatis Trigger Database)
-- ----------------------------------------------------------------------------
CREATE TABLE log_aktivitas (
    id_log INT AUTO_INCREMENT PRIMARY KEY,
    jenis_trigger VARCHAR(30) NOT NULL,
    tabel_terkait VARCHAR(50) NOT NULL,
    aksi VARCHAR(50) NOT NULL,
    keterangan TEXT NOT NULL,
    waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 4b. TABEL URUTAN_TRANSAKSI (Penghasil nomor transaksi yang aman dari race)
--     Setiap INSERT menghasilkan nomor unik lewat AUTO_INCREMENT, sehingga dua
--     kasir yang bertransaksi bersamaan tidak pernah mendapat ID yang sama.
--     (Pengganti pola MAX(id)+1 yang rawan bentrok.)
-- ----------------------------------------------------------------------------
CREATE TABLE urutan_transaksi (
    nomor INT AUTO_INCREMENT PRIMARY KEY,
    dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB AUTO_INCREMENT=81;  -- T001..T080 sudah dipakai dataset

-- ----------------------------------------------------------------------------
-- 5. TABEL BOT_SESSIONS (Menyimpan State Percakapan Pengguna Telegram)
-- ----------------------------------------------------------------------------
CREATE TABLE bot_sessions (
    telegram_id BIGINT PRIMARY KEY,
    step VARCHAR(50) NOT NULL DEFAULT 'IDLE',
    temp_data TEXT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================================
-- INSERT DATA AWAL (SEEDING DARI DATASET KAGGLE: dataset1_minimarket.csv)
-- ============================================================================

INSERT INTO produk (id_produk, kode_produk, nama_produk, kategori, harga, stok) VALUES
(1, 'PRD-01', 'Biskuit', 'Makanan Ringan', 8500, 50),
(2, 'PRD-02', 'Gula', 'Sembako', 16000, 60),
(3, 'PRD-03', 'Keju', 'Produk Susu', 14000, 35),
(4, 'PRD-04', 'Kopi', 'Minuman', 12000, 45),
(5, 'PRD-05', 'Mie Instan', 'Makanan Instan', 3500, 100),
(6, 'PRD-06', 'Minyak Goreng', 'Sembako', 18500, 40),
(7, 'PRD-07', 'Roti', 'Roti & Kue', 13000, 30),
(8, 'PRD-08', 'Sabun', 'Perawatan Diri', 4500, 70),
(9, 'PRD-09', 'Shampo', 'Perawatan Diri', 15000, 40),
(10, 'PRD-10', 'Susu', 'Produk Susu', 17500, 55),
(11, 'PRD-11', 'Teh', 'Minuman', 7000, 65),
(12, 'PRD-12', 'Telur', 'Sembako', 28000, 45);

INSERT INTO transaksi (id_transaksi, tanggal, nama_pelanggan, total_item, total_harga) VALUES
('T001', '2026-11-01', 'Pelanggan Dataset #1', 9, 110000),
('T002', '2026-11-02', 'Pelanggan Dataset #2', 5, 86500),
('T003', '2026-11-03', 'Pelanggan Dataset #3', 10, 145500),
('T004', '2026-11-04', 'Pelanggan Dataset #4', 2, 30500),
('T005', '2026-11-05', 'Pelanggan Dataset #5', 2, 19000),
('T006', '2026-11-06', 'Pelanggan Dataset #6', 6, 80500),
('T007', '2026-11-07', 'Pelanggan Dataset #7', 7, 89000),
('T008', '2026-11-08', 'Pelanggan Dataset #8', 6, 72000),
('T009', '2026-11-09', 'Pelanggan Dataset #9', 7, 105000),
('T010', '2026-11-10', 'Pelanggan Dataset #10', 6, 68000),
('T011', '2026-11-11', 'Pelanggan Dataset #11', 6, 81000),
('T012', '2026-11-12', 'Pelanggan Dataset #12', 5, 67500),
('T013', '2026-11-13', 'Pelanggan Dataset #13', 5, 86500),
('T014', '2026-11-14', 'Pelanggan Dataset #14', 5, 57500),
('T015', '2026-11-15', 'Pelanggan Dataset #15', 3, 34000),
('T016', '2026-11-16', 'Pelanggan Dataset #16', 9, 121500),
('T017', '2026-11-17', 'Pelanggan Dataset #17', 8, 100000),
('T018', '2026-11-18', 'Pelanggan Dataset #18', 5, 66500),
('T019', '2026-11-19', 'Pelanggan Dataset #19', 8, 117500),
('T020', '2026-11-20', 'Pelanggan Dataset #20', 6, 95500),
('T021', '2026-11-21', 'Pelanggan Dataset #21', 8, 95500),
('T022', '2026-11-22', 'Pelanggan Dataset #22', 5, 81000),
('T023', '2026-11-23', 'Pelanggan Dataset #23', 6, 87500),
('T024', '2026-11-24', 'Pelanggan Dataset #24', 6, 95000),
('T025', '2026-11-25', 'Pelanggan Dataset #25', 5, 57000),
('T026', '2026-11-26', 'Pelanggan Dataset #26', 6, 76000),
('T027', '2026-11-27', 'Pelanggan Dataset #27', 7, 89000),
('T028', '2026-11-28', 'Pelanggan Dataset #28', 8, 92500),
('T029', '2026-11-01', 'Pelanggan Dataset #29', 5, 62000),
('T030', '2026-11-02', 'Pelanggan Dataset #30', 6, 81500),
('T031', '2026-11-03', 'Pelanggan Dataset #31', 9, 107000),
('T032', '2026-11-04', 'Pelanggan Dataset #32', 7, 102000),
('T033', '2026-11-05', 'Pelanggan Dataset #33', 3, 38000),
('T034', '2026-11-06', 'Pelanggan Dataset #34', 6, 78500),
('T035', '2026-11-07', 'Pelanggan Dataset #35', 6, 79500),
('T036', '2026-11-08', 'Pelanggan Dataset #36', 4, 47500),
('T037', '2026-11-09', 'Pelanggan Dataset #37', 6, 75500),
('T038', '2026-11-10', 'Pelanggan Dataset #38', 5, 55000),
('T039', '2026-11-11', 'Pelanggan Dataset #39', 7, 101000),
('T040', '2026-11-12', 'Pelanggan Dataset #40', 7, 86500),
('T041', '2026-11-13', 'Pelanggan Dataset #41', 5, 80500),
('T042', '2026-11-14', 'Pelanggan Dataset #42', 9, 108500),
('T043', '2026-11-15', 'Pelanggan Dataset #43', 7, 80500),
('T044', '2026-11-16', 'Pelanggan Dataset #44', 4, 50000),
('T045', '2026-11-17', 'Pelanggan Dataset #45', 5, 57000),
('T046', '2026-11-18', 'Pelanggan Dataset #46', 9, 102500),
('T047', '2026-11-19', 'Pelanggan Dataset #47', 7, 105500),
('T048', '2026-11-20', 'Pelanggan Dataset #48', 5, 77000),
('T049', '2026-11-21', 'Pelanggan Dataset #49', 9, 130500),
('T050', '2026-11-22', 'Pelanggan Dataset #50', 7, 69000),
('T051', '2026-11-23', 'Pelanggan Dataset #51', 8, 103000),
('T052', '2026-11-24', 'Pelanggan Dataset #52', 4, 53500),
('T053', '2026-11-25', 'Pelanggan Dataset #53', 5, 78000),
('T054', '2026-11-26', 'Pelanggan Dataset #54', 6, 72000),
('T055', '2026-11-27', 'Pelanggan Dataset #55', 4, 68500),
('T056', '2026-11-28', 'Pelanggan Dataset #56', 8, 100000),
('T057', '2026-11-01', 'Pelanggan Dataset #57', 5, 61500),
('T058', '2026-11-02', 'Pelanggan Dataset #58', 6, 73500),
('T059', '2026-11-03', 'Pelanggan Dataset #59', 9, 114000),
('T060', '2026-11-04', 'Pelanggan Dataset #60', 3, 45500),
('T061', '2026-11-05', 'Pelanggan Dataset #61', 8, 103500),
('T062', '2026-11-06', 'Pelanggan Dataset #62', 11, 129500),
('T063', '2026-11-07', 'Pelanggan Dataset #63', 7, 108000),
('T064', '2026-11-08', 'Pelanggan Dataset #64', 5, 81500),
('T065', '2026-11-09', 'Pelanggan Dataset #65', 7, 87000),
('T066', '2026-11-10', 'Pelanggan Dataset #66', 7, 110500),
('T067', '2026-11-11', 'Pelanggan Dataset #67', 3, 43000),
('T068', '2026-11-12', 'Pelanggan Dataset #68', 8, 120000),
('T069', '2026-11-13', 'Pelanggan Dataset #69', 9, 110500),
('T070', '2026-11-14', 'Pelanggan Dataset #70', 3, 58500),
('T071', '2026-11-15', 'Pelanggan Dataset #71', 2, 18500),
('T072', '2026-11-16', 'Pelanggan Dataset #72', 12, 157500),
('T073', '2026-11-17', 'Pelanggan Dataset #73', 3, 30500),
('T074', '2026-11-18', 'Pelanggan Dataset #74', 8, 96500),
('T075', '2026-11-19', 'Pelanggan Dataset #75', 6, 69000),
('T076', '2026-11-20', 'Pelanggan Dataset #76', 6, 91000),
('T077', '2026-11-21', 'Pelanggan Dataset #77', 7, 80500),
('T078', '2026-11-22', 'Pelanggan Dataset #78', 6, 73000),
('T079', '2026-11-23', 'Pelanggan Dataset #79', 4, 39500),
('T080', '2026-11-24', 'Pelanggan Dataset #80', 6, 79500);

INSERT INTO detail_transaksi (id_transaksi, id_produk, qty, subtotal) VALUES
('T001', 1, 1, 8500),
('T001', 2, 1, 16000),
('T001', 3, 1, 14000),
('T001', 4, 1, 12000),
('T001', 5, 1, 3500),
('T001', 6, 1, 18500),
('T001', 7, 1, 13000),
('T001', 10, 1, 17500),
('T001', 11, 1, 7000),
('T002', 2, 1, 16000),
('T002', 4, 1, 12000),
('T002', 7, 1, 13000),
('T002', 10, 1, 17500),
('T002', 12, 1, 28000),
('T003', 2, 1, 16000),
('T003', 3, 1, 14000),
('T003', 4, 1, 12000),
('T003', 6, 1, 18500),
('T003', 7, 1, 13000),
('T003', 8, 1, 4500),
('T003', 9, 1, 15000),
('T003', 10, 1, 17500),
('T003', 11, 1, 7000),
('T003', 12, 1, 28000),
('T004', 7, 1, 13000),
('T004', 10, 1, 17500),
('T005', 4, 1, 12000),
('T005', 11, 1, 7000),
('T006', 1, 1, 8500),
('T006', 5, 1, 3500),
('T006', 6, 1, 18500),
('T006', 8, 1, 4500),
('T006', 10, 1, 17500),
('T006', 12, 1, 28000),
('T007', 1, 1, 8500),
('T007', 2, 1, 16000),
('T007', 4, 1, 12000),
('T007', 5, 1, 3500),
('T007', 6, 1, 18500),
('T007', 7, 1, 13000),
('T007', 10, 1, 17500),
('T008', 5, 1, 3500),
('T008', 6, 1, 18500),
('T008', 7, 1, 13000),
('T008', 8, 1, 4500),
('T008', 9, 1, 15000),
('T008', 10, 1, 17500),
('T009', 1, 1, 8500),
('T009', 2, 1, 16000),
('T009', 7, 1, 13000),
('T009', 9, 1, 15000),
('T009', 10, 1, 17500),
('T009', 11, 1, 7000),
('T009', 12, 1, 28000),
('T010', 1, 1, 8500),
('T010', 5, 1, 3500),
('T010', 6, 1, 18500),
('T010', 7, 1, 13000),
('T010', 10, 1, 17500),
('T010', 11, 1, 7000),
('T011', 1, 1, 8500),
('T011', 2, 1, 16000),
('T011', 3, 1, 14000),
('T011', 4, 1, 12000),
('T011', 7, 1, 13000),
('T011', 10, 1, 17500),
('T012', 5, 1, 3500),
('T012', 6, 1, 18500),
('T012', 7, 1, 13000),
('T012', 9, 1, 15000),
('T012', 10, 1, 17500),
('T013', 2, 1, 16000),
('T013', 4, 1, 12000),
('T013', 7, 1, 13000),
('T013', 10, 1, 17500),
('T013', 12, 1, 28000),
('T014', 1, 1, 8500),
('T014', 4, 1, 12000),
('T014', 8, 1, 4500),
('T014', 9, 1, 15000),
('T014', 10, 1, 17500),
('T015', 4, 1, 12000),
('T015', 5, 1, 3500),
('T015', 6, 1, 18500),
('T016', 1, 1, 8500),
('T016', 2, 1, 16000),
('T016', 4, 1, 12000),
('T016', 7, 1, 13000),
('T016', 8, 1, 4500),
('T016', 9, 1, 15000),
('T016', 10, 1, 17500),
('T016', 11, 1, 7000),
('T016', 12, 1, 28000),
('T017', 2, 1, 16000),
('T017', 4, 1, 12000),
('T017', 5, 1, 3500),
('T017', 6, 1, 18500),
('T017', 7, 1, 13000),
('T017', 8, 1, 4500),
('T017', 9, 1, 15000),
('T017', 10, 1, 17500),
('T018', 3, 1, 14000),
('T018', 5, 1, 3500),
('T018', 6, 1, 18500),
('T018', 7, 1, 13000),
('T018', 10, 1, 17500),
('T019', 2, 1, 16000),
('T019', 3, 1, 14000),
('T019', 5, 1, 3500),
('T019', 6, 1, 18500),
('T019', 7, 1, 13000),
('T019', 10, 1, 17500),
('T019', 11, 1, 7000),
('T019', 12, 1, 28000),
('T020', 2, 1, 16000),
('T020', 3, 1, 14000),
('T020', 7, 1, 13000),
('T020', 10, 1, 17500),
('T020', 11, 1, 7000),
('T020', 12, 1, 28000),
('T021', 2, 1, 16000),
('T021', 3, 1, 14000),
('T021', 4, 1, 12000),
('T021', 5, 1, 3500),
('T021', 7, 1, 13000),
('T021', 8, 1, 4500),
('T021', 9, 1, 15000),
('T021', 10, 1, 17500),
('T022', 1, 1, 8500),
('T022', 3, 1, 14000),
('T022', 7, 1, 13000),
('T022', 10, 1, 17500),
('T022', 12, 1, 28000),
('T023', 2, 1, 16000),
('T023', 3, 1, 14000),
('T023', 4, 1, 12000),
('T023', 7, 1, 13000),
('T023', 9, 1, 15000),
('T023', 10, 1, 17500),
('T024', 1, 1, 8500),
('T024', 2, 1, 16000),
('T024', 4, 1, 12000),
('T024', 7, 1, 13000),
('T024', 10, 1, 17500),
('T024', 12, 1, 28000),
('T025', 2, 1, 16000),
('T025', 4, 1, 12000),
('T025', 5, 1, 3500),
('T025', 6, 1, 18500),
('T025', 11, 1, 7000),
('T026', 1, 1, 8500),
('T026', 2, 1, 16000),
('T026', 3, 1, 14000),
('T026', 7, 1, 13000),
('T026', 10, 1, 17500),
('T026', 11, 1, 7000),
('T027', 1, 1, 8500),
('T027', 2, 1, 16000),
('T027', 4, 1, 12000),
('T027', 5, 1, 3500),
('T027', 6, 1, 18500),
('T027', 7, 1, 13000),
('T027', 10, 1, 17500),
('T028', 1, 1, 8500),
('T028', 2, 1, 16000),
('T028', 3, 1, 14000),
('T028', 4, 1, 12000),
('T028', 5, 1, 3500),
('T028', 6, 1, 18500),
('T028', 7, 1, 13000),
('T028', 11, 1, 7000),
('T029', 2, 1, 16000),
('T029', 3, 1, 14000),
('T029', 4, 1, 12000),
('T029', 7, 1, 13000),
('T029', 11, 1, 7000),
('T030', 1, 1, 8500),
('T030', 2, 1, 16000),
('T030', 8, 1, 4500),
('T030', 10, 1, 17500),
('T030', 11, 1, 7000),
('T030', 12, 1, 28000),
('T031', 2, 1, 16000),
('T031', 4, 1, 12000),
('T031', 5, 1, 3500),
('T031', 6, 1, 18500),
('T031', 7, 1, 13000),
('T031', 8, 1, 4500),
('T031', 9, 1, 15000),
('T031', 10, 1, 17500),
('T031', 11, 1, 7000),
('T032', 1, 1, 8500),
('T032', 2, 1, 16000),
('T032', 4, 1, 12000),
('T032', 7, 1, 13000),
('T032', 10, 1, 17500),
('T032', 11, 1, 7000),
('T032', 12, 1, 28000),
('T033', 2, 1, 16000),
('T033', 5, 1, 3500),
('T033', 6, 1, 18500),
('T034', 3, 1, 14000),
('T034', 4, 1, 12000),
('T034', 5, 1, 3500),
('T034', 6, 1, 18500),
('T034', 7, 1, 13000),
('T034', 10, 1, 17500),
('T035', 2, 1, 16000),
('T035', 3, 1, 14000),
('T035', 4, 1, 12000),
('T035', 7, 1, 13000),
('T035', 10, 1, 17500),
('T035', 11, 1, 7000),
('T036', 2, 1, 16000),
('T036', 4, 1, 12000),
('T036', 8, 1, 4500),
('T036', 9, 1, 15000),
('T037', 2, 1, 16000),
('T037', 5, 1, 3500),
('T037', 6, 1, 18500),
('T037', 7, 1, 13000),
('T037', 10, 1, 17500),
('T037', 11, 1, 7000),
('T038', 3, 1, 14000),
('T038', 5, 1, 3500),
('T038', 7, 1, 13000),
('T038', 10, 1, 17500),
('T038', 11, 1, 7000),
('T039', 2, 1, 16000),
('T039', 7, 1, 13000),
('T039', 8, 1, 4500),
('T039', 9, 1, 15000),
('T039', 10, 1, 17500),
('T039', 11, 1, 7000),
('T039', 12, 1, 28000),
('T040', 1, 1, 8500),
('T040', 2, 1, 16000),
('T040', 4, 1, 12000),
('T040', 7, 1, 13000),
('T040', 8, 1, 4500),
('T040', 9, 1, 15000),
('T040', 10, 1, 17500),
('T041', 5, 1, 3500),
('T041', 6, 1, 18500),
('T041', 7, 1, 13000),
('T041', 10, 1, 17500),
('T041', 12, 1, 28000),
('T042', 1, 1, 8500),
('T042', 2, 1, 16000),
('T042', 4, 1, 12000),
('T042', 5, 1, 3500),
('T042', 6, 1, 18500),
('T042', 7, 1, 13000),
('T042', 8, 1, 4500),
('T042', 9, 1, 15000),
('T042', 10, 1, 17500),
('T043', 1, 1, 8500),
('T043', 2, 1, 16000),
('T043', 3, 1, 14000),
('T043', 7, 1, 13000),
('T043', 8, 1, 4500),
('T043', 10, 1, 17500),
('T043', 11, 1, 7000),
('T044', 7, 1, 13000),
('T044', 8, 1, 4500),
('T044', 9, 1, 15000),
('T044', 10, 1, 17500),
('T045', 5, 1, 3500),
('T045', 6, 1, 18500),
('T045', 7, 1, 13000),
('T045', 8, 1, 4500),
('T045', 10, 1, 17500),
('T046', 1, 1, 8500),
('T046', 2, 1, 16000),
('T046', 4, 1, 12000),
('T046', 5, 1, 3500),
('T046', 6, 1, 18500),
('T046', 8, 1, 4500),
('T046', 9, 1, 15000),
('T046', 10, 1, 17500),
('T046', 11, 1, 7000),
('T047', 2, 1, 16000),
('T047', 5, 1, 3500),
('T047', 6, 1, 18500),
('T047', 9, 1, 15000),
('T047', 10, 1, 17500),
('T047', 11, 1, 7000),
('T047', 12, 1, 28000),
('T048', 2, 1, 16000),
('T048', 4, 1, 12000),
('T048', 6, 1, 18500),
('T048', 7, 1, 13000),
('T048', 10, 1, 17500),
('T049', 2, 1, 16000),
('T049', 4, 1, 12000),
('T049', 5, 1, 3500),
('T049', 6, 1, 18500),
('T049', 7, 1, 13000),
('T049', 9, 1, 15000),
('T049', 10, 1, 17500),
('T049', 11, 1, 7000),
('T049', 12, 1, 28000),
('T050', 1, 1, 8500),
('T050', 5, 1, 3500),
('T050', 7, 1, 13000),
('T050', 8, 1, 4500),
('T050', 9, 1, 15000),
('T050', 10, 1, 17500),
('T050', 11, 1, 7000),
('T051', 1, 1, 8500),
('T051', 2, 1, 16000),
('T051', 3, 1, 14000),
('T051', 4, 1, 12000),
('T051', 5, 1, 3500),
('T051', 6, 1, 18500),
('T051', 7, 1, 13000),
('T051', 10, 1, 17500),
('T052', 2, 1, 16000),
('T052', 7, 1, 13000),
('T052', 10, 1, 17500),
('T052', 11, 1, 7000),
('T053', 2, 1, 16000),
('T053', 4, 1, 12000),
('T053', 5, 1, 3500),
('T053', 6, 1, 18500),
('T053', 12, 1, 28000),
('T054', 2, 1, 16000),
('T054', 4, 1, 12000),
('T054', 5, 1, 3500),
('T054', 6, 1, 18500),
('T054', 9, 1, 15000),
('T054', 11, 1, 7000),
('T055', 2, 1, 16000),
('T055', 10, 1, 17500),
('T055', 11, 1, 7000),
('T055', 12, 1, 28000),
('T056', 1, 1, 8500),
('T056', 2, 1, 16000),
('T056', 6, 1, 18500),
('T056', 7, 1, 13000),
('T056', 8, 1, 4500),
('T056', 9, 1, 15000),
('T056', 10, 1, 17500),
('T056', 11, 1, 7000),
('T057', 2, 1, 16000),
('T057', 3, 1, 14000),
('T057', 4, 1, 12000),
('T057', 8, 1, 4500),
('T057', 9, 1, 15000),
('T058', 3, 1, 14000),
('T058', 5, 1, 3500),
('T058', 6, 1, 18500),
('T058', 7, 1, 13000),
('T058', 10, 1, 17500),
('T058', 11, 1, 7000),
('T059', 2, 1, 16000),
('T059', 3, 1, 14000),
('T059', 4, 1, 12000),
('T059', 5, 1, 3500),
('T059', 6, 1, 18500),
('T059', 7, 1, 13000),
('T059', 8, 1, 4500),
('T059', 9, 1, 15000),
('T059', 10, 1, 17500),
('T060', 2, 1, 16000),
('T060', 4, 1, 12000),
('T060', 10, 1, 17500),
('T061', 2, 1, 16000),
('T061', 4, 1, 12000),
('T061', 6, 1, 18500),
('T061', 7, 1, 13000),
('T061', 8, 1, 4500),
('T061', 9, 1, 15000),
('T061', 10, 1, 17500),
('T061', 11, 1, 7000),
('T062', 1, 1, 8500),
('T062', 2, 1, 16000),
('T062', 3, 1, 14000),
('T062', 4, 1, 12000),
('T062', 5, 1, 3500),
('T062', 6, 1, 18500),
('T062', 7, 1, 13000),
('T062', 8, 1, 4500),
('T062', 9, 1, 15000),
('T062', 10, 1, 17500),
('T062', 11, 1, 7000),
('T063', 2, 1, 16000),
('T063', 3, 1, 14000),
('T063', 7, 1, 13000),
('T063', 8, 1, 4500),
('T063', 9, 1, 15000),
('T063', 10, 1, 17500),
('T063', 12, 1, 28000),
('T064', 2, 1, 16000),
('T064', 7, 1, 13000),
('T064', 10, 1, 17500),
('T064', 11, 1, 7000),
('T064', 12, 1, 28000),
('T065', 2, 1, 16000),
('T065', 4, 1, 12000),
('T065', 5, 1, 3500),
('T065', 6, 1, 18500),
('T065', 8, 1, 4500),
('T065', 9, 1, 15000),
('T065', 10, 1, 17500),
('T066', 2, 1, 16000),
('T066', 3, 1, 14000),
('T066', 7, 1, 13000),
('T066', 9, 1, 15000),
('T066', 10, 1, 17500),
('T066', 11, 1, 7000),
('T066', 12, 1, 28000),
('T067', 2, 1, 16000),
('T067', 4, 1, 12000),
('T067', 9, 1, 15000),
('T068', 2, 1, 16000),
('T068', 3, 1, 14000),
('T068', 4, 1, 12000),
('T068', 7, 1, 13000),
('T068', 8, 1, 4500),
('T068', 9, 1, 15000),
('T068', 10, 1, 17500),
('T068', 12, 1, 28000),
('T069', 1, 1, 8500),
('T069', 2, 1, 16000),
('T069', 3, 1, 14000),
('T069', 5, 1, 3500),
('T069', 6, 1, 18500),
('T069', 7, 1, 13000),
('T069', 8, 1, 4500),
('T069', 9, 1, 15000),
('T069', 10, 1, 17500),
('T070', 7, 1, 13000),
('T070', 10, 1, 17500),
('T070', 12, 1, 28000),
('T071', 3, 1, 14000),
('T071', 8, 1, 4500),
('T072', 1, 1, 8500),
('T072', 2, 1, 16000),
('T072', 3, 1, 14000),
('T072', 4, 1, 12000),
('T072', 5, 1, 3500),
('T072', 6, 1, 18500),
('T072', 7, 1, 13000),
('T072', 8, 1, 4500),
('T072', 9, 1, 15000),
('T072', 10, 1, 17500),
('T072', 11, 1, 7000),
('T072', 12, 1, 28000),
('T073', 1, 1, 8500),
('T073', 5, 1, 3500),
('T073', 6, 1, 18500),
('T074', 2, 1, 16000),
('T074', 3, 1, 14000),
('T074', 4, 1, 12000),
('T074', 5, 1, 3500),
('T074', 6, 1, 18500),
('T074', 7, 1, 13000),
('T074', 8, 1, 4500),
('T074', 9, 1, 15000),
('T075', 2, 1, 16000),
('T075', 4, 1, 12000),
('T075', 5, 1, 3500),
('T075', 7, 1, 13000),
('T075', 10, 1, 17500),
('T075', 11, 1, 7000),
('T076', 2, 1, 16000),
('T076', 3, 1, 14000),
('T076', 4, 1, 12000),
('T076', 6, 1, 18500),
('T076', 7, 1, 13000),
('T076', 10, 1, 17500),
('T077', 1, 1, 8500),
('T077', 5, 1, 3500),
('T077', 6, 1, 18500),
('T077', 7, 1, 13000),
('T077', 8, 1, 4500),
('T077', 9, 1, 15000),
('T077', 10, 1, 17500),
('T078', 2, 1, 16000),
('T078', 4, 1, 12000),
('T078', 6, 1, 18500),
('T078', 8, 1, 4500),
('T078', 9, 1, 15000),
('T078', 11, 1, 7000),
('T079', 2, 1, 16000),
('T079', 4, 1, 12000),
('T079', 8, 1, 4500),
('T079', 11, 1, 7000),
('T080', 2, 1, 16000),
('T080', 3, 1, 14000),
('T080', 4, 1, 12000),
('T080', 7, 1, 13000),
('T080', 10, 1, 17500),
('T080', 11, 1, 7000);

-- Tandai 80 transaksi hasil seeding sebagai data historis.
-- Seeding dijalankan SEBELUM trigger dibuat, jadi stok produk tidak pernah
-- dikurangi untuk transaksi ini. Penanda ini mencegah trigger BEFORE DELETE
-- "mengembalikan" stok yang tidak pernah keluar.
UPDATE transaksi SET sumber = 'DATASET';

-- ============================================================================
-- DEFINISI 3 TRIGGER WAJIB (BEFORE INSERT, AFTER UPDATE, BEFORE DELETE)
-- ============================================================================
DELIMITER $$

-- ----------------------------------------------------------------------------
-- TRIGGER 1: BEFORE INSERT pada tabel `detail_transaksi`
-- Fungsi:
--   1. Validasi stok produk sebelum item transaksi disimpan. Jika stok kurang,
--      batalkan INSERT dengan pesan error (SIGNAL SQLSTATE '45000').
--   2. Hitung otomatis kolom `subtotal` = harga produk * qty.
-- ----------------------------------------------------------------------------
CREATE TRIGGER trg_before_insert_detail
BEFORE INSERT ON detail_transaksi
FOR EACH ROW
BEGIN
    DECLARE v_stok INT;
    DECLARE v_harga INT;
    DECLARE v_nama VARCHAR(100);

    SELECT stok, harga, nama_produk
      INTO v_stok, v_harga, v_nama
      FROM produk
     WHERE id_produk = NEW.id_produk
       FOR UPDATE;  -- kunci baris produk sampai transaksi selesai, cegah dua kasir
                    -- membaca stok yang sama secara bersamaan (race condition)

    IF v_stok IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Produk tidak ditemukan!';
    END IF;

    IF v_stok < NEW.qty THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Stok produk tidak mencukupi untuk transaksi ini!';
    END IF;

    -- Otomatis hitung subtotal berdasarkan harga terbaru di master produk
    SET NEW.subtotal = v_harga * NEW.qty;
END$$

-- ----------------------------------------------------------------------------
-- TRIGGER TAMBAHAN PENDUKUNG TRANSAKSI (AFTER INSERT pada `detail_transaksi`)
-- Fungsi: Mengurangi stok produk & memperbarui total transaksi + catat log
-- ----------------------------------------------------------------------------
CREATE TRIGGER trg_after_insert_detail
AFTER INSERT ON detail_transaksi
FOR EACH ROW
BEGIN
    DECLARE v_nama VARCHAR(100);

    UPDATE produk
       SET stok = stok - NEW.qty
     WHERE id_produk = NEW.id_produk;

    UPDATE transaksi
       SET total_item  = total_item + NEW.qty,
           total_harga = total_harga + NEW.subtotal
     WHERE id_transaksi = NEW.id_transaksi;

    SELECT nama_produk INTO v_nama FROM produk WHERE id_produk = NEW.id_produk;

    INSERT INTO log_aktivitas (jenis_trigger, tabel_terkait, aksi, keterangan)
    VALUES (
        'BEFORE/AFTER INSERT',
        'detail_transaksi',
        'TRANSAKSI_BARU',
        CONCAT('Transaksi ', NEW.id_transaksi, ': terjual ', NEW.qty, 'x ', v_nama, ' (Subtotal Rp ', NEW.subtotal, ')')
    );
END$$

-- ----------------------------------------------------------------------------
-- TRIGGER 2: AFTER UPDATE pada tabel `produk`
-- Fungsi:
--   Mencatat secara otomatis setiap perubahan harga atau stok produk ke dalam
--   tabel `log_aktivitas` (audit trail perbandingan OLD vs NEW).
-- ----------------------------------------------------------------------------
CREATE TRIGGER trg_after_update_produk
AFTER UPDATE ON produk
FOR EACH ROW
BEGIN
    IF OLD.harga <> NEW.harga OR OLD.stok <> NEW.stok THEN
        INSERT INTO log_aktivitas (jenis_trigger, tabel_terkait, aksi, keterangan)
        VALUES (
            'AFTER UPDATE',
            'produk',
            'UPDATE_PRODUK',
            CONCAT(
                'Produk ', NEW.kode_produk, ' (', NEW.nama_produk, ') diubah -> ',
                'Harga: Rp ', OLD.harga, ' => Rp ', NEW.harga, ' | ',
                'Stok: ', OLD.stok, ' => ', NEW.stok
            )
        );
    END IF;
END$$

-- ----------------------------------------------------------------------------
-- TRIGGER 3: BEFORE DELETE pada tabel `transaksi`
-- Fungsi:
--   Sebelum data transaksi dihapus, kembalikan seluruh stok barang yang ada
--   di `detail_transaksi` ke tabel `produk` & catat penghapusan ke log.
-- ----------------------------------------------------------------------------
CREATE TRIGGER trg_before_delete_transaksi
BEFORE DELETE ON transaksi
FOR EACH ROW
BEGIN
    -- Transaksi historis dataset tidak boleh dihapus: stoknya tidak pernah
    -- dikurangi saat seeding, sehingga pengembalian stok akan menggelembungkan stok.
    IF OLD.sumber = 'DATASET' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Transaksi historis dataset tidak boleh dihapus!';
    END IF;

    -- Kembalikan stok semua item pada transaksi yang akan dihapus
    UPDATE produk p
      JOIN detail_transaksi d ON p.id_produk = d.id_produk
       SET p.stok = p.stok + d.qty
     WHERE d.id_transaksi = OLD.id_transaksi;

    -- Catat ke log aktivitas
    INSERT INTO log_aktivitas (jenis_trigger, tabel_terkait, aksi, keterangan)
    VALUES (
        'BEFORE DELETE',
        'transaksi',
        'HAPUS_TRANSAKSI',
        CONCAT(
            'Transaksi ', OLD.id_transaksi, ' (Pelanggan: ', OLD.nama_pelanggan,
            ', Total: Rp ', OLD.total_harga, ') dihapus. Stok barang otomatis dikembalikan.'
        )
    );
END$$

DELIMITER ;
