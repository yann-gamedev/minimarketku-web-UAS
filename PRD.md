# PRD — Website Kasir & Admin MinimarketKu

| | |
| --- | --- |
| Versi | 1.0 (14 Desember 2026) |
| Pemilik produk | Chris |
| Status | Disetujui untuk dibangun |
| Dokumen terkait | `TRD.md` (teknis), `DESIGN.md` (tampilan), `AGENTS.md` (aturan agent), `database/` (SQL) |

---

## 1. Ringkasan

MinimarketKu sudah punya bot Telegram yang bisa mencatat transaksi, mengubah harga/stok, dan menghapus transaksi. Semua aturan bisnisnya dijaga oleh **trigger MySQL** di database `minimarket`. Website ini adalah antarmuka kedua untuk **database yang sama**. Dengan website, kasir bisa melayani transaksi berisi banyak barang sekaligus, dan admin bisa mengelola produk, melihat riwayat, log, serta laporan penjualan.

Prinsip utama: **website tidak menghitung stok sendiri.** Semua validasi stok, perhitungan subtotal, audit perubahan, dan pengembalian stok tetap dikerjakan trigger yang sudah ada. Website hanya mengirim perintah INSERT/UPDATE/DELETE yang benar dan menampilkan hasil atau pesan penolakan dari trigger.

## 2. Latar belakang dan masalah

- Bot Telegram hanya bisa mencatat **satu produk per transaksi**. Pelanggan minimarket biasanya membeli beberapa barang sekaligus.
- Bot tidak menyediakan laporan penjualan per periode, pencarian riwayat, atau ekspor data.
- Bot belum punya konsep pengguna dan peran. Siapa pun yang tahu bot bisa mengubah harga.

## 3. Tujuan dan non-tujuan

**Tujuan**

1. Kasir bisa membuat transaksi multi-item dari browser (laptop atau tablet).
2. Admin bisa mengelola produk, pengguna, dan melihat laporan.
3. Website dan bot bisa dipakai **bersamaan** tanpa merusak data. Ini dijamin oleh trigger dan penguncian baris yang sudah diuji di paper.
4. Setiap perubahan tetap tercatat di `log_aktivitas` (oleh trigger, bukan oleh PHP).

**Non-tujuan (versi 1.0)**

- Pembayaran online, QRIS, atau integrasi payment gateway.
- Multi-toko atau multi-gudang.
- Barcode scanner khusus (input kode produk lewat keyboard tetap didukung).
- Aplikasi mobile atau API publik.
- Mengubah perilaku bot Telegram.

## 4. Asumsi

Asumsi ini diambil tanpa konfirmasi lebih lanjut. Ubah di sini bila salah, lalu sesuaikan TRD.

| No | Asumsi |
| --- | --- |
| A1 | Website memakai database yang sama dengan bot (skema `database/001_minimarket_schema.sql` + `002_web.sql`). |
| A2 | Ada dua peran: **admin** (pemilik toko) dan **kasir**. |
| A3 | Satu toko, satu mata uang (Rupiah, tanpa desimal), zona waktu Asia/Jakarta. |
| A4 | Perangkat kasir minimal tablet lebar 768 px; admin memakai laptop. |
| A5 | Pengguna website sedikit (di bawah 10 akun), jadi tidak perlu fitur lupa password lewat email; admin yang mereset password. |
| A6 | Ambang "stok menipis" = 10 unit, bisa diubah lewat konfigurasi. |

## 5. Pengguna dan peran

| Peran | Siapa | Kebutuhan utama |
| --- | --- | --- |
| Admin | Pemilik atau pengelola toko | Mengelola produk dan harga, melihat laporan, mengelola akun kasir, menghapus transaksi yang salah |
| Kasir | Pegawai di meja kasir | Membuat transaksi dengan cepat, melihat stok, mencetak struk |

### Matriks hak akses

| Fitur | Admin | Kasir |
| --- | --- | --- |
| Login / logout / ganti password sendiri | Ya | Ya |
| Dashboard | Ya | Ya (tanpa omzet total) |
| Katalog produk (lihat) | Ya | Ya |
| Tambah / edit / hapus produk | Ya | Tidak |
| Transaksi baru (POS) | Ya | Ya |
| Riwayat transaksi (lihat) | Semua | Milik sendiri hari ini |
| Hapus transaksi | Ya | Tidak |
| Log aktivitas trigger | Ya | Tidak |
| Laporan + ekspor CSV | Ya | Tidak |
| Kelola pengguna | Ya | Tidak |

## 6. Fitur dan kriteria penerimaan

Setiap fitur diberi kode F1–F9. Kriteria penerimaan (KP) harus bisa diuji satu per satu.

### F1 — Login dan sesi

- **Cerita:** Sebagai pengguna, saya login dengan username dan password agar hanya orang berwenang yang bisa memakai kasir.
- **KP:**
  1. Login benar → masuk ke dashboard. Login salah → pesan umum "Username atau password salah" (tidak menyebut mana yang salah).
  2. Setelah 5 kali gagal dalam 15 menit untuk username + IP yang sama, login diblokir sementara dengan pesan yang jelas.
  3. Akun nonaktif tidak bisa login.
  4. Sesi berakhir otomatis setelah 8 jam tidak aktif. Logout menghapus sesi.
  5. Semua halaman selain login mengarahkan ke login bila belum masuk.
  6. Pengguna bisa mengganti password sendiri (wajib memasukkan password lama).

### F2 — Dashboard

- **Cerita:** Sebagai pengguna, saya ingin melihat kondisi toko hari ini dalam satu layar.
- **KP:**
  1. Kartu ringkasan: jumlah transaksi hari ini, total item terjual hari ini, omzet hari ini (admin saja).
  2. Daftar produk dengan stok menipis (≤ ambang) dan habis (0), diurutkan dari stok terkecil.
  3. 5 produk terlaris 30 hari terakhir.
  4. 5 transaksi terakhir dari semua sumber (WEB, BOT), dengan label sumber.

### F3 — Katalog produk

- **KP:**
  1. Tabel produk: kode, nama, kategori, harga, stok, dengan status stok (Aman / Menipis / Habis).
  2. Pencarian berdasarkan kode atau nama; filter kategori.
  3. Data selalu dibaca langsung dari database (stok yang diubah lewat bot langsung terlihat setelah halaman dimuat ulang).

### F4 — Kelola produk (admin)

- **KP:**
  1. Tambah produk: nama (unik), kategori, harga > 0, stok ≥ 0. Kode produk dibuat otomatis dengan format `PRD-NN`.
  2. Edit harga dan/atau stok. Perubahan tercatat otomatis oleh trigger AFTER UPDATE di log.
  3. Bila stok produk berubah oleh transaksi lain sejak form dibuka, penyimpanan ditolak dengan pesan "Data produk sudah berubah, muat ulang halaman", supaya hasil penjualan tidak tertimpa.
  4. Hapus produk hanya bisa bila produk belum pernah terjual. Bila sudah pernah terjual, tampilkan alasannya (dijaga oleh foreign key `ON DELETE RESTRICT`).

### F5 — Transaksi baru (POS)

- **Cerita:** Sebagai kasir, saya memasukkan beberapa barang ke keranjang lalu menyimpannya sebagai satu transaksi.
- **KP:**
  1. Kasir bisa mencari produk dengan mengetik kode atau nama, lalu menambahkannya ke keranjang.
  2. Keranjang menampilkan nama, harga satuan, qty (bisa diubah), dan subtotal sementara. Produk yang sama tidak muncul dua kali; qty-nya bertambah.
  3. Nama pelanggan opsional; kosong = "Pelanggan Umum".
  4. Tombol Simpan dinonaktifkan selama proses berjalan, sehingga klik ganda tidak membuat dua transaksi.
  5. Penyimpanan bersifat **semua atau tidak sama sekali**: jika satu barang ditolak trigger (stok tidak cukup), seluruh transaksi dibatalkan dan keranjang tetap ada untuk diperbaiki.
  6. Pesan penolakan menyebut produk yang bermasalah dan stok yang tersedia saat ini.
  7. Setelah berhasil: tampil ID transaksi, total yang dihitung trigger (bukan hitungan browser), dan tombol Cetak Struk.
  8. Transaksi tersimpan dengan `sumber = 'WEB'` dan `id_pengguna` kasir.

### F6 — Riwayat transaksi

- **KP:**
  1. Daftar transaksi dengan filter rentang tanggal, sumber (DATASET/BOT/WEB), dan pencarian ID atau nama pelanggan; 20 baris per halaman.
  2. Halaman detail menampilkan item, qty, subtotal, total, kasir (nama pengguna web atau "Bot Telegram"), dan waktu.
  3. Admin bisa menghapus transaksi dengan konfirmasi. Stok dikembalikan oleh trigger BEFORE DELETE.
  4. Transaksi `DATASET` tidak menampilkan tombol hapus. Bila tetap dicoba lewat URL, penolakan trigger ditampilkan dengan benar.
  5. Kasir hanya melihat transaksi miliknya pada hari ini.

### F7 — Log aktivitas (admin)

- **KP:**
  1. Tabel log terbaru di atas, 50 baris per halaman, dengan filter jenis trigger.
  2. Kolom: waktu, jenis trigger, aksi, keterangan.
  3. Halaman ini hanya membaca; tidak ada tombol hapus atau edit log.

### F8 — Laporan (admin)

- **KP:**
  1. Laporan penjualan per hari untuk rentang tanggal: jumlah transaksi, item, dan omzet, beserta totalnya.
  2. Laporan per produk untuk rentang tanggal: qty terjual dan omzet, diurutkan dari terbesar.
  3. Filter sumber (semua/BOT/WEB/DATASET).
  4. Ekspor CSV untuk kedua laporan, bisa langsung dibuka di Excel.

### F9 — Kelola pengguna (admin)

- **KP:**
  1. Tambah pengguna: username (unik, huruf kecil/angka/titik/garis bawah), nama lengkap, peran, password awal minimal 8 karakter.
  2. Nonaktifkan atau aktifkan kembali akun (tidak menghapus, supaya riwayat transaksi tetap punya nama kasir).
  3. Reset password oleh admin.
  4. Admin tidak bisa menonaktifkan atau menurunkan peran akunnya sendiri.

## 7. Kebutuhan non-fungsional

| Aspek | Kebutuhan |
| --- | --- |
| Konsistensi data | Stok tidak boleh negatif dan tidak boleh tertimpa dalam kondisi apa pun, termasuk saat bot dan website dipakai bersamaan. |
| Keamanan | Password di-hash, seluruh form POST dilindungi CSRF, semua query memakai prepared statement, output di-escape, rahasia di `.env` di luar webroot. |
| Kinerja | Halaman dimuat kurang dari 1 detik di jaringan lokal; simpan transaksi 10 item kurang dari 1 detik. |
| Kompatibilitas | Chrome, Edge, dan Firefox versi terbaru; lebar layar ≥ 768 px. |
| Bahasa | Antarmuka berbahasa Indonesia. |
| Keterlacakan | Setiap perubahan data penting tercatat di `log_aktivitas` (oleh trigger). |

## 8. Ukuran keberhasilan

- 100% skenario uji di `TRD.md` bagian Pengujian lulus.
- Uji konkurensi (20 kasir bersamaan, stok 10) tetap menghasilkan 0 oversell saat transaksi dibuat lewat website.
- Kasir yang belum pernah memakai sistem bisa menyelesaikan transaksi 3 barang dalam kurang dari 1 menit.

## 9. Rilis bertahap

| Fase | Isi | Fitur |
| --- | --- | --- |
| 1 | Fondasi: struktur folder, konfigurasi, koneksi DB, layout, login | F1 |
| 2 | Produk | F3, F4 |
| 3 | Transaksi | F5, F6 |
| 4 | Pemantauan | F2, F7 |
| 5 | Laporan dan pengguna | F8, F9 |
| 6 | Pengerasan dan uji akhir | Semua |

## 10. Pertanyaan terbuka

- Apakah perlu cetak struk ke printer thermal 58 mm? Versi 1.0 hanya menyediakan halaman struk yang rapi saat dicetak dari browser.
- Apakah transaksi dari bot juga perlu dikaitkan ke akun pengguna web di masa depan?
