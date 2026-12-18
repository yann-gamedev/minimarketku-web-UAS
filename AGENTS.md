# AGENTS.md — Panduan untuk Coding Agent

Kamu membangun **website kasir dan admin MinimarketKu** dengan PHP native dan MySQL. Website ini memakai database yang sama dengan bot Telegram yang sudah berjalan. Bacalah file ini seluruhnya sebelum menulis kode.

## 1. Urutan baca dan sumber kebenaran

1. `AGENTS.md` (file ini): cara bekerja dan aturan yang tidak boleh dilanggar.
2. `PRD.md`: apa yang dibangun, peran, dan kriteria penerimaan (F1–F9).
3. `TRD.md`: bagaimana membangunnya (struktur folder, routing, alur transaksi, keamanan, pengujian).
4. `DESIGN.md`: tampilan, token warna, komponen, dan wireframe.
5. `database/001_minimarket_schema.sql` dan `database/002_web.sql`: skema yang berlaku.

Bila dokumen saling bertentangan: PRD menentukan *apa*, TRD menentukan *bagaimana*, DESIGN menentukan *tampilan*. Bila tetap tidak jelas, **berhenti dan tanyakan**. Jangan menebak.

## 2. Aturan yang tidak boleh dilanggar

1. **Jangan mengubah trigger, tabel bot, atau file `001_minimarket_schema.sql`.** Perubahan skema hanya lewat file migrasi baru (`database/003_*.sql` dan seterusnya), dan hanya setelah disetujui.
2. **Jangan menghitung atau mengubah stok dari PHP.** Tidak ada `UPDATE produk SET stok = stok - ...`, tidak ada pengecekan stok di PHP sebagai syarat simpan, tidak ada INSERT ke `log_aktivitas`. Semua itu tugas trigger (TRD 4.3).
3. **Simpan transaksi hanya lewat `TransaksiService::simpan()`** sesuai TRD bagian 6: satu transaksi database, item diurutkan berdasarkan `id_produk`, nomor dari `urutan_transaksi`, retry deadlock maksimal 3 kali.
4. **Semua SQL lewat prepared statement** dan hanya di folder `app/Repositories/`. Controller dan view tidak boleh berisi SQL.
5. **Semua output HTML lewat `e()`.** Semua POST wajib memakai token CSRF.
6. **Tidak ada rahasia di kode atau repo.** Token, password, IP server, dan nama database hanya di `.env` (yang ada di `.gitignore`). Jangan pernah membuat akun dengan password bawaan.
7. **Jangan menyentuh file bot** (`bot.php`, `poll.php`, `config.php` milik bot, `start.sh`) dan jangan menjalankan skrip yang menghapus atau membuat ulang tabel di database bersama.
8. **Jangan menambah dependensi** (Composer package, CDN, framework CSS/JS) tanpa persetujuan.
9. **Tanpa emoji** di UI, pesan, dan komentar kode. Ikuti token di `DESIGN.md`; jangan menulis warna hex langsung di komponen.
10. **Jangan mengaku selesai sebelum uji fase lulus** (bagian 6).

## 3. Konvensi kode

- PHP 8.2+, `declare(strict_types=1);` di setiap file, gaya PSR-12, indentasi 4 spasi.
- Nama kelas `PascalCase`, method dan variabel `camelCase`, konstanta `UPPER_SNAKE`.
- Istilah domain mengikuti nama di database dalam bahasa Indonesia (`produk`, `transaksi`, `pengguna`, `idProduk`, `namaPelanggan`). Istilah teknis tetap bahasa Inggris (`Repository`, `Controller`, `render`).
- Satu kelas per file; nama file sama dengan nama kelas. Autoload sederhana berbasis namespace `App\` → `app/`.
- Fungsi kecil dan jelas. Komentar menjelaskan *mengapa*, bukan *apa*.
- Pesan untuk pengguna dalam bahasa Indonesia sesuai DESIGN bagian 6. Pesan log dalam bahasa Inggris atau Indonesia, konsisten satu file.
- JavaScript vanilla di `public/assets/js/`, tanpa inline script kecuali konfigurasi kecil (misalnya token CSRF di atribut `data-`).

## 4. Cara bekerja

Pekerjaan dibagi per fase (bagian 5). Untuk setiap fase:

1. Baca bagian PRD, TRD, dan DESIGN yang relevan.
2. Tulis rencana singkat: file yang akan dibuat atau diubah, dan uji yang akan dijalankan. Tunggu persetujuan bila fase menyentuh database atau alur transaksi.
3. Kerjakan hanya cakupan fase itu. Jangan merapikan atau mengubah bagian lain tanpa diminta.
4. Jalankan uji fase (bagian 6) dan laporkan hasilnya apa adanya, termasuk yang gagal.
5. Berhenti dan tunggu review sebelum lanjut ke fase berikutnya.

### Git

- Bila prompt menyertakan `Branch: "..."` dan `Commit: "..."`, pakai **persis** nilai itu.
- Bila tidak, pakai branch `feat/fase-N-<ringkas>` (contoh `feat/fase-3-transaksi`) dan pesan commit berformat `feat(transaksi): simpan transaksi multi-item via trigger`.
- **Jangan pernah push ke `main`.** Push ke branch fase, lalu buat Pull Request berisi ringkasan perubahan dan hasil uji. Merge dilakukan manusia setelah review.
- Jangan commit `.env`, `storage/logs/*`, file dump database, atau file berisi kredensial.

## 5. Fase pekerjaan

| Fase | Cakupan | Selesai bila |
| --- | --- | --- |
| 1. Fondasi | Struktur folder (TRD 2), `.env.example`, `bootstrap.php`, loader `.env` (buang BOM, tangani CRLF), `Database` (PDO, timezone), `Router`, `View` + layout, `Csrf`, `Flash`, `Auth`, halaman login/logout/ganti password, `scripts/buat_admin.php`, halaman 403/404, CSS token dasar | U1, U2, U3 lulus; login berfungsi dengan akun dari `buat_admin.php` |
| 2. Produk | Katalog (F3), tambah, edit dengan syarat stok/harga awal (TRD 7.1), hapus dengan penanganan error 1451 (TRD 7.3) | U7, U8 lulus; perubahan tercatat di `log_aktivitas` oleh trigger |
| 3. Transaksi | `TransaksiService` (TRD 6), POS (`/pos`, `/api/produk/cari`, `/pos/simpan`), `pos.js`, riwayat, detail, struk, hapus transaksi, pembatasan kasir (TRD 7.5) | U4, U5, U6, U9, U10, U11, U13 lulus |
| 4. Pemantauan | Dashboard (F2), log aktivitas (F7) | Angka dashboard cocok dengan query manual di database |
| 5. Laporan dan pengguna | Laporan harian dan per produk + CSV (F8), kelola pengguna (F9) | U12 lulus; admin tidak bisa menonaktifkan dirinya sendiri |
| 6. Pengerasan | Header keamanan, pembatas login, rapikan pesan error, cek seluruh U1–U14 | Seluruh U1–U14 lulus; tidak ada error PHP di log saat uji |

## 6. Verifikasi sebelum menyatakan selesai

- `php -l` untuk setiap file PHP yang berubah (tidak boleh ada error sintaks).
- Jalankan aplikasi lokal: `php -S localhost:8000 -t public`, lalu uji manual skenario fase di TRD bagian 11.
- Untuk fase 3: jalankan `php scripts/uji_transaksi_web.php 20 10` dan laporkan tabel hasilnya. Hasil wajib: tepat 10 berhasil, 0 oversell, 0 error sistem.
- Cek `storage/logs/app.log`: tidak boleh ada error baru dari skenario normal.
- Laporkan: apa yang dikerjakan, file yang berubah, hasil uji (lulus/gagal per kode U), dan hal yang belum dikerjakan atau diragukan.

## 7. Kapan harus berhenti dan bertanya

- Butuh kolom atau tabel baru, atau ingin mengubah trigger.
- Kriteria di PRD tidak bisa dipenuhi dengan desain di TRD.
- Uji konkurensi (U13) gagal atau muncul deadlock yang tidak tertangani retry.
- Ingin menambah dependensi, mengubah struktur folder, atau menyimpang dari DESIGN.
- Menemukan data atau kredensial sensitif di repo.

## 8. Konteks singkat database

- Database bersama dipakai bot Telegram dan website **pada saat yang sama**.
- Sumber transaksi: `DATASET` (80 transaksi historis, tidak bisa dihapus), `BOT` (dari Telegram), `WEB` (dari website).
- Penolakan dari trigger datang sebagai `PDOException` dengan `errorInfo[0] === '45000'`. Pesannya ada di `errorInfo[2]`.
- Pelanggaran CHECK stok: kode error 3819 (MySQL) atau 4025 (MariaDB). Deadlock: 1213. Duplikat: 1062. Foreign key RESTRICT: 1451.
- Riwayat diurutkan dengan `created_at DESC, id_transaksi DESC`, bukan dengan string `id_transaksi`.
