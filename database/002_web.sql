-- ============================================================================
--  002_web.sql — Tabel tambahan untuk website MinimarketKu
-- ============================================================================
--  Jalankan SEKALI, SETELAH 001_minimarket_schema.sql.
--  File ini TIDAK mengubah trigger dan TIDAK mengganggu bot Telegram:
--  semua kolom baru boleh NULL, dan tabel bot tidak disentuh selain
--  penambahan satu kolom opsional di tabel transaksi.
--
--  Kompatibel: MySQL 8.0.16+ dan MariaDB 10.6+.
-- ============================================================================

-- ----------------------------------------------------------------------------
-- 1. PENGGUNA WEBSITE (admin dan kasir)
--    Akun pertama dibuat lewat skrip CLI scripts/buat_admin.php (lihat TRD),
--    BUKAN lewat INSERT dengan password bawaan di file ini.
-- ----------------------------------------------------------------------------
CREATE TABLE pengguna (
    id_pengguna     INT AUTO_INCREMENT PRIMARY KEY,
    username        VARCHAR(50)  NOT NULL UNIQUE,
    nama_lengkap    VARCHAR(100) NOT NULL,
    password_hash   VARCHAR(255) NOT NULL,
    peran           ENUM('admin', 'kasir') NOT NULL DEFAULT 'kasir',
    aktif           TINYINT(1)   NOT NULL DEFAULT 1,
    login_terakhir  TIMESTAMP    NULL DEFAULT NULL,
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. PERCOBAAN LOGIN (pembatas brute force: maks. 5 gagal / 15 menit)
-- ----------------------------------------------------------------------------
CREATE TABLE percobaan_login (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50) NOT NULL,
    ip_address  VARCHAR(45) NOT NULL,
    berhasil    TINYINT(1)  NOT NULL,
    waktu       TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_percobaan (username, ip_address, waktu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. KAITKAN TRANSAKSI DENGAN KASIR WEBSITE
--    Transaksi dari bot tetap memakai kasir_telegram_id (id_pengguna = NULL).
--    Transaksi dari website mengisi id_pengguna dan sumber = 'WEB'.
--    Nilai kolom sumber: 'DATASET' | 'BOT' | 'WEB'.
-- ----------------------------------------------------------------------------
ALTER TABLE transaksi
    ADD COLUMN id_pengguna INT NULL AFTER kasir_telegram_id,
    ADD CONSTRAINT fk_transaksi_pengguna
        FOREIGN KEY (id_pengguna) REFERENCES pengguna (id_pengguna)
        ON DELETE SET NULL ON UPDATE CASCADE;

-- ----------------------------------------------------------------------------
-- 4. INDEKS UNTUK DASHBOARD, RIWAYAT, DAN LAPORAN
-- ----------------------------------------------------------------------------
CREATE INDEX idx_transaksi_tanggal ON transaksi (tanggal);
CREATE INDEX idx_transaksi_sumber  ON transaksi (sumber);
CREATE INDEX idx_log_waktu         ON log_aktivitas (waktu);
