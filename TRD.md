# TRD — Website Kasir & Admin MinimarketKu

| | |
| --- | --- |
| Versi | 1.0 (14 Desember 2026) |
| Mengacu pada | `PRD.md` v1.0 |
| Database | `database/001_minimarket_schema.sql` + `database/002_web.sql` |

Dokumen ini menjelaskan **bagaimana** website dibangun. Bila ada yang bertentangan dengan PRD, PRD yang menentukan *apa*; dokumen ini yang menentukan *bagaimana*.

---

## 1. Stack

| Komponen | Pilihan | Catatan |
| --- | --- | --- |
| Bahasa | PHP 8.2+ native, `declare(strict_types=1);` di setiap file | Tanpa framework |
| Database | MySQL 8.0.16+ (atau MariaDB 10.6+) | CHECK constraint butuh MySQL ≥ 8.0.16 |
| Akses DB | PDO (`pdo_mysql`) | Prepared statement saja |
| Frontend | HTML dari template PHP + CSS biasa + JavaScript vanilla | Tanpa build step, tanpa CDN |
| Ikon | SVG inline (set Lucide, disalin ke `public/assets/icons/`) | Tanpa emoji |
| Server | Apache (XAMPP/Laragon) untuk lokal; Nginx + PHP-FPM untuk server | Document root = `public/` |
| Dependensi | Tidak ada Composer package wajib | Autoload sederhana buatan sendiri |

## 2. Struktur folder

```
minimarket-web/
├── AGENTS.md  PRD.md  TRD.md  DESIGN.md
├── .env.example            # contoh konfigurasi (tanpa rahasia)
├── database/
│   ├── 001_minimarket_schema.sql   # skema + trigger (JANGAN diubah)
│   └── 002_web.sql                 # tabel tambahan website
├── scripts/
│   ├── buat_admin.php      # CLI: membuat akun admin pertama
│   └── uji_transaksi_web.php  # CLI: uji konkurensi lewat fungsi simpan web
├── app/
│   ├── bootstrap.php       # muat .env, autoload, session, error handler
│   ├── config.php          # baca konfigurasi menjadi konstanta/array
│   ├── Core/
│   │   ├── Database.php    # koneksi PDO tunggal
│   │   ├── Router.php      # pemetaan METHOD + path -> controller
│   │   ├── Request.php  Response.php
│   │   ├── Auth.php        # login, logout, user saat ini, cek peran
│   │   ├── Csrf.php        # token dan verifikasi
│   │   ├── View.php        # render template + layout
│   │   └── Flash.php       # pesan sekali tampil
│   ├── Repositories/       # SEMUA query SQL ada di sini
│   │   ├── ProdukRepository.php
│   │   ├── TransaksiRepository.php
│   │   ├── LogRepository.php
│   │   ├── LaporanRepository.php
│   │   └── PenggunaRepository.php
│   ├── Services/
│   │   └── TransaksiService.php   # alur simpan transaksi (bagian 6)
│   ├── Controllers/        # satu kelas per halaman/fitur
│   └── Views/
│       ├── layouts/app.php  layouts/auth.php  layouts/print.php
│       ├── partials/        # sidebar, topbar, flash, pagination, badge
│       └── <fitur>/*.php
├── public/                 # SATU-SATUNYA folder yang boleh diakses web
│   ├── index.php           # front controller
│   └── assets/css/app.css  assets/js/pos.js  assets/icons/*.svg
└── storage/logs/app.log    # tidak boleh bisa diakses web
```

Aturan: semua akses database lewat `Repositories/`. Controller tidak boleh berisi SQL. View tidak boleh mengakses database.

## 3. Konfigurasi (`.env`)

Format sama dengan bot (`KUNCI=nilai`, tanpa spasi di sekitar `=`). Letakkan `.env` **satu folder di atas `public/`** (di root proyek). Parser harus membuang BOM UTF-8 dan menangani akhir baris CRLF.

```
APP_ENV=local            # local | production
APP_DEBUG=false          # true hanya di lokal
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Jakarta
STOK_MENIPIS=10

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=minimarket_bot
DB_USER=root
DB_PASS=

SESSION_NAME=mmk_session
SESSION_LIFETIME_MIN=480
```

Bila `DB_NAME` atau `DB_USER` kosong, aplikasi berhenti dengan pesan di log, bukan di browser.

## 4. Database

### 4.1 Tabel yang ada (dari bot, jangan diubah)

| Tabel | Kolom penting | Dipakai website untuk |
| --- | --- | --- |
| `produk` | id_produk, kode_produk (unik), nama_produk (unik), kategori, harga, stok (CHECK ≥ 0), updated_at | Katalog, kelola produk, POS |
| `transaksi` | id_transaksi (PK, format `T###`), tanggal, kasir_telegram_id, **id_pengguna**, nama_pelanggan, total_item, total_harga, **sumber**, created_at | Simpan dan lihat transaksi |
| `detail_transaksi` | id_detail, id_transaksi (FK CASCADE), id_produk (FK RESTRICT), qty, subtotal | Item transaksi |
| `log_aktivitas` | id_log, jenis_trigger, tabel_terkait, aksi, keterangan, waktu | Halaman log (baca saja) |
| `urutan_transaksi` | nomor (AUTO_INCREMENT) | Penghasil nomor transaksi |
| `bot_sessions` | — | **Tidak dipakai website** |

`sumber` bernilai `'DATASET'`, `'BOT'`, atau `'WEB'`.

### 4.2 Tabel tambahan (`002_web.sql`)

| Tabel / perubahan | Isi |
| --- | --- |
| `pengguna` | id_pengguna, username (unik), nama_lengkap, password_hash, peran (`admin`/`kasir`), aktif, login_terakhir, created_at, updated_at |
| `percobaan_login` | id, username, ip_address, berhasil, waktu |
| `transaksi.id_pengguna` | FK ke `pengguna`, `ON DELETE SET NULL` |
| Indeks | `transaksi(tanggal)`, `transaksi(sumber)`, `log_aktivitas(waktu)` |

### 4.3 Trigger yang bekerja otomatis (sumber kebenaran aturan bisnis)

| Trigger | Kapan | Efek yang **tidak boleh** diduplikasi di PHP |
| --- | --- | --- |
| `trg_before_insert_detail` | Sebelum INSERT detail | Mengunci baris produk (`FOR UPDATE`), menolak bila stok < qty (SIGNAL 45000), menghitung `subtotal = harga × qty` |
| `trg_after_insert_detail` | Setelah INSERT detail | Mengurangi stok, menambah `total_item` dan `total_harga` di header, menulis log |
| `trg_after_update_produk` | Setelah UPDATE produk | Menulis log harga/stok lama vs baru |
| `trg_before_delete_transaksi` | Sebelum DELETE transaksi | Menolak bila `sumber = 'DATASET'` (SIGNAL 45000); mengembalikan stok; menulis log |

Konsekuensinya bagi PHP:

- Kirim `subtotal = 0` dan `total_item = total_harga = 0`; nilai sebenarnya diisi trigger.
- **Jangan** mengecek stok di PHP sebelum menyimpan sebagai syarat simpan. Pengecekan di PHP hanya boleh untuk tampilan (memberi peringatan di keranjang).
- **Jangan** menulis ke `log_aktivitas` dari PHP.
- **Jangan** menjalankan `UPDATE produk SET stok = stok - ...` dari PHP.

### 4.4 Pemasangan

1. Buat database kosong, lalu impor `001_minimarket_schema.sql`, lalu `002_web.sql` (sekali saja).
2. Di MySQL dengan binary log aktif, pembuatan trigger mungkin butuh hak `SUPER` atau `log_bin_trust_function_creators = 1`.
3. Buat admin pertama: `php scripts/buat_admin.php` (minta username, nama, dan password dari prompt terminal; password tidak ditampilkan saat diketik dan tidak boleh di-hardcode).

## 5. Routing

Semua request masuk ke `public/index.php`. Path dibaca dari `REQUEST_URI`. Apache memakai `.htaccess` rewrite ke `index.php`; Nginx memakai `try_files $uri /index.php?$query_string;`.

| Method | Path | Controller@aksi | Peran |
| --- | --- | --- | --- |
| GET/POST | `/login` | AuthController@login | Tamu |
| POST | `/logout` | AuthController@logout | Semua |
| GET/POST | `/akun/password` | AuthController@gantiPassword | Semua |
| GET | `/` | DashboardController@index | Semua |
| GET | `/produk` | ProdukController@index | Semua |
| GET/POST | `/produk/tambah` | ProdukController@tambah | Admin |
| GET/POST | `/produk/{id}/edit` | ProdukController@edit | Admin |
| POST | `/produk/{id}/hapus` | ProdukController@hapus | Admin |
| GET | `/pos` | PosController@index | Semua |
| GET | `/api/produk/cari?q=` | PosController@cari (JSON) | Semua |
| POST | `/pos/simpan` | PosController@simpan (JSON) | Semua |
| GET | `/transaksi` | TransaksiController@index | Semua (kasir: terbatas) |
| GET | `/transaksi/{id}` | TransaksiController@detail | Semua (kasir: terbatas) |
| GET | `/transaksi/{id}/struk` | TransaksiController@struk | Semua (kasir: terbatas) |
| POST | `/transaksi/{id}/hapus` | TransaksiController@hapus | Admin |
| GET | `/log` | LogController@index | Admin |
| GET | `/laporan/harian` | LaporanController@harian | Admin |
| GET | `/laporan/produk` | LaporanController@produk | Admin |
| GET | `/laporan/{jenis}/csv` | LaporanController@csv | Admin |
| GET/POST | `/pengguna`, `/pengguna/tambah`, `/pengguna/{id}/edit` | PenggunaController | Admin |
| POST | `/pengguna/{id}/status`, `/pengguna/{id}/reset` | PenggunaController | Admin |

Aturan: aksi yang mengubah data **hanya** lewat POST dengan token CSRF. Parameter `{id}` divalidasi (angka untuk produk/pengguna; regex `^T[0-9]+$` untuk transaksi). Peran salah → 403; data tidak ada → 404.

## 6. Alur simpan transaksi (bagian paling kritis)

`POST /pos/simpan` menerima JSON:

```json
{ "csrf": "...", "nama_pelanggan": "Budi", "items": [ { "id_produk": 4, "qty": 2 }, { "id_produk": 1, "qty": 1 } ] }
```

Validasi di PHP sebelum menyentuh DB: `items` 1–50 baris; `id_produk` bilangan bulat positif; `qty` bilangan bulat 1–999; `nama_pelanggan` maks. 80 karakter (kosong → "Pelanggan Umum"). Gabungkan item dengan `id_produk` sama (jumlahkan qty).

`TransaksiService::simpan()`:

```
urutkan items berdasarkan id_produk NAIK          // urutan kunci konsisten -> cegah deadlock
untuk percobaan = 1..3:
    BEGIN
    INSERT INTO urutan_transaksi () VALUES ()     // nomor unik, aman paralel
    id = 'T' + str_pad(lastInsertId, 3, '0', LEFT)
    INSERT INTO transaksi (id_transaksi, tanggal, id_pengguna, nama_pelanggan,
                           total_item, total_harga, sumber)
           VALUES (id, CURDATE(), :user, :nama, 0, 0, 'WEB')
    untuk setiap item (sudah terurut):
        INSERT INTO detail_transaksi (id_transaksi, id_produk, qty, subtotal)
               VALUES (id, :id_produk, :qty, 0)   // trigger: kunci, validasi, subtotal, kurangi stok
    COMMIT
    SELECT total_item, total_harga FROM transaksi WHERE id_transaksi = id
    kembalikan { ok: true, id, total_item, total_harga }
tangkap PDOException e:
    ROLLBACK bila masih dalam transaksi
    jika errorInfo[1] == 1213 (deadlock) atau 1062 (duplikat) dan percobaan < 3: ulangi
    jika errorInfo[0] == '45000': kembalikan { ok:false, jenis:'stok', pesan, id_produk_gagal }
    jika errorInfo[1] in (3819, 4025): kembalikan { ok:false, jenis:'stok', ... }   // CHECK: MySQL 3819, MariaDB 4025
    selain itu: log error, kembalikan { ok:false, jenis:'sistem', pesan umum }
```

Catatan:

- Untuk tahu produk mana yang ditolak, simpan `id_produk` item yang sedang di-INSERT saat exception terjadi. Setelah rollback, ambil stok terkini produk itu untuk pesan: "Stok Kopi tidak cukup. Tersedia 3, diminta 5."
- Nomor dari `urutan_transaksi` yang terpakai oleh transaksi gagal tidak dipakai ulang. Celah nomor itu wajar.
- Respons JSON: HTTP 200 untuk `ok:true`, 422 untuk penolakan stok, 500 untuk error sistem. Pesan tidak boleh memuat teks SQL mentah kecuali `APP_DEBUG=true`.

## 7. Aturan per fitur

### 7.1 Edit produk (cegah stok tertimpa)

Form edit menyimpan `stok_awal` dan `harga_awal` (hidden). Penyimpanan:

```sql
UPDATE produk SET harga = :harga_baru, stok = :stok_baru
 WHERE id_produk = :id AND stok = :stok_awal AND harga = :harga_awal
```

Bila `rowCount() = 0`, cek apakah produk masih ada. Bila ada, tampilkan "Data produk sudah berubah sejak form dibuka (mungkin ada penjualan). Muat ulang dan periksa lagi." Jangan pernah menimpa tanpa syarat ini.

### 7.2 Tambah produk

Kode otomatis: `SELECT MAX(CAST(SUBSTRING(kode_produk, 5) AS UNSIGNED)) FROM produk WHERE kode_produk REGEXP '^PRD-[0-9]+$'`, lalu `PRD-` + nomor berikutnya (min. 2 digit). Bila INSERT gagal karena duplikat (1062) pada kode, ulangi sekali. Bila gagal karena nama duplikat, tampilkan "Nama produk sudah dipakai".

### 7.3 Hapus produk

`DELETE FROM produk WHERE id_produk = ?`. Error 1451 (FK RESTRICT) → "Produk ini sudah pernah terjual sehingga tidak bisa dihapus."

### 7.4 Hapus transaksi

`DELETE FROM transaksi WHERE id_transaksi = ?`. SIGNAL 45000 → tampilkan pesan trigger apa adanya ("Transaksi historis dataset tidak boleh dihapus!"). Sukses → flash "Transaksi T### dihapus, stok dikembalikan."

### 7.5 Pembatasan kasir

Di repository, kasir selalu ditambah syarat `AND t.id_pengguna = :id_saya AND t.tanggal = CURDATE()`, baik untuk daftar maupun detail dan struk. Jangan hanya menyembunyikan di tampilan.

## 8. Query rujukan

```sql
-- Dashboard: ringkasan hari ini
SELECT COUNT(*) AS jumlah_trx, COALESCE(SUM(total_item),0) AS item, COALESCE(SUM(total_harga),0) AS omzet
  FROM transaksi WHERE tanggal = CURDATE();

-- Dashboard: stok menipis
SELECT kode_produk, nama_produk, stok FROM produk WHERE stok <= :ambang ORDER BY stok ASC, nama_produk;

-- Dashboard: terlaris 30 hari
SELECT p.nama_produk, SUM(d.qty) AS qty
  FROM detail_transaksi d JOIN transaksi t ON t.id_transaksi = d.id_transaksi
  JOIN produk p ON p.id_produk = d.id_produk
 WHERE t.tanggal >= CURDATE() - INTERVAL 30 DAY
 GROUP BY p.id_produk, p.nama_produk ORDER BY qty DESC LIMIT 5;

-- Laporan harian
SELECT tanggal, COUNT(*) AS jumlah_trx, SUM(total_item) AS item, SUM(total_harga) AS omzet
  FROM transaksi WHERE tanggal BETWEEN :dari AND :sampai [AND sumber = :sumber]
 GROUP BY tanggal ORDER BY tanggal;

-- Laporan per produk
SELECT p.kode_produk, p.nama_produk, SUM(d.qty) AS qty, SUM(d.subtotal) AS omzet
  FROM detail_transaksi d JOIN transaksi t ON t.id_transaksi = d.id_transaksi
  JOIN produk p ON p.id_produk = d.id_produk
 WHERE t.tanggal BETWEEN :dari AND :sampai [AND t.sumber = :sumber]
 GROUP BY p.id_produk, p.kode_produk, p.nama_produk ORDER BY omzet DESC;
```

Untuk urutan riwayat, pakai `ORDER BY t.created_at DESC, t.id_transaksi DESC`. Jangan urutkan berdasarkan string `id_transaksi` saja, karena `T1000` akan berada sebelum `T999`.

## 9. Keamanan

| Ancaman | Penanganan wajib |
| --- | --- |
| SQL injection | Hanya prepared statement; `PDO::ATTR_EMULATE_PREPARES = false`; nama kolom untuk sort dari whitelist |
| XSS | Semua output lewat `e()` (`htmlspecialchars` ENT_QUOTES, UTF-8); data JSON lewat `json_encode` dengan `JSON_HEX_TAG` |
| CSRF | Token acak 32 byte per sesi; wajib di semua POST (form hidden atau field JSON); bandingkan dengan `hash_equals` |
| Password | `password_hash(PASSWORD_DEFAULT)`; `password_verify`; `password_needs_rehash` saat login |
| Sesi | `session_regenerate_id(true)` setelah login; cookie `HttpOnly`, `SameSite=Lax`, `Secure` bila HTTPS; batas idle 8 jam |
| Brute force | Tolak login bila ≥ 5 gagal dalam 15 menit untuk username + IP (tabel `percobaan_login`) |
| Akses | Cek login dan peran di router/controller, bukan hanya menyembunyikan menu |
| Rahasia | `.env` di luar `public/`; tidak ada kredensial di repo; `storage/` tidak bisa diakses web |
| Error | `APP_DEBUG=false` di server: pesan umum ke pengguna, detail ke `storage/logs/app.log` |
| CSV injection | Sel yang diawali `=`, `+`, `-`, `@` diberi awalan `'` saat ekspor |
| Header | `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: same-origin` |

## 10. Format data

- Rupiah: `Rp 12.000` (pemisah ribuan titik, tanpa desimal). Simpan sebagai INT.
- Tanggal tampil: `14 Des 2026`; waktu: `14 Des 2026 10.21`. Koneksi PDO menjalankan `SET time_zone = '+07:00'` (atau sesuai `APP_TIMEZONE`).
- CSV: UTF-8 dengan BOM, pemisah `;` (supaya Excel berbahasa Indonesia membaca kolom dengan benar), nama file `laporan-harian-2026-12-01_2026-12-14.csv`.

## 11. Pengujian

Setiap fase dianggap selesai bila semua uji fase itu lulus.

| Kode | Skenario | Hasil yang diharapkan |
| --- | --- | --- |
| U1 | Login benar / salah / akun nonaktif / 6× salah | Sesuai F1 |
| U2 | Akses `/log` sebagai kasir | 403 |
| U3 | POST tanpa token CSRF | 419 atau 403, data tidak berubah |
| U4 | Transaksi 3 produk berbeda | Total = jumlah harga × qty dari DB; stok tiap produk berkurang; 3 log TRANSAKSI_BARU |
| U5 | Transaksi dengan 1 produk melebihi stok | Seluruh transaksi batal; stok semua produk tidak berubah; pesan menyebut produk yang gagal |
| U6 | Klik Simpan dua kali cepat | Hanya 1 transaksi |
| U7 | Edit stok saat ada penjualan di antara buka form dan simpan | Penyimpanan ditolak (7.1) |
| U8 | Hapus produk yang pernah terjual | Ditolak dengan pesan 7.3 |
| U9 | Hapus transaksi WEB / DATASET | WEB: terhapus dan stok kembali; DATASET: ditolak trigger |
| U10 | Kasir membuka `/transaksi/T001` | 404 |
| U11 | Input `<script>` di nama pelanggan | Tampil sebagai teks |
| U12 | Ekspor CSV, buka di Excel | Kolom rapi, angka benar |
| U13 | `php scripts/uji_transaksi_web.php 20 10` (20 proses paralel memanggil `TransaksiService::simpan`, stok 10) | Tepat 10 berhasil, 0 oversell, 0 error sistem |
| U14 | Transaksi lewat bot dan website bersamaan | Stok akhir konsisten; keduanya tercatat di log |

Sebelum setiap commit: `php -l` untuk semua file PHP yang berubah.

## 12. Deployment

- **Lokal:** XAMPP/Laragon dengan MySQL 8, atau `php -S localhost:8000 -t public` untuk pengembangan cepat.
- **Server (Pterodactyl):** arahkan document root Nginx ke `minimarket-web/public`. File bot (`bot.php`, `poll.php`) tetap berjalan terpisah dan tidak boleh ditimpa. `.env` website boleh memakai kredensial DB yang sama dengan bot, tapi disimpan di root proyek website, di luar `public/`.
- Jangan menyertakan `database/*.sql` atau `scripts/` di folder yang bisa diakses web.
