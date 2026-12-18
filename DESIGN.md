# DESIGN — Website Kasir & Admin MinimarketKu

| | |
| --- | --- |
| Versi | 1.0 (14 Desember 2026) |
| Mengacu pada | `PRD.md` v1.0, `TRD.md` v1.0 |

Website ini alat kerja, bukan halaman promosi. Kasir memakainya berjam-jam setiap hari, jadi yang diutamakan adalah keterbacaan angka, kecepatan input, dan warna yang punya arti.

---

## 1. Prinsip

1. **Angka adalah isi utama.** Harga, stok, dan total memakai angka tabular, rata kanan, dan ukuran cukup besar.
2. **Warna punya arti, bukan hiasan.** Hijau = aman/berhasil, kuning = perlu perhatian, merah = habis/ditolak/berbahaya, teal = aksi utama. Warna tidak boleh dipakai di luar arti ini.
3. **Satu aksi utama per layar.** Hanya satu tombol berwarna penuh (primary) di setiap halaman.
4. **Tanpa emoji** di seluruh antarmuka, termasuk pesan dan judul. Pakai ikon SVG bila perlu.
5. **Tanpa estetika AI generik:** tidak ada gradien ungu, efek glow, glassmorphism, teks bergradien, atau border-radius yang sama di semua elemen.
6. **Bisa dipakai dengan keyboard.** Kasir harus bisa menyelesaikan transaksi tanpa mouse.

## 2. Token desain

Semua nilai ditulis sebagai CSS custom property di `:root` dalam `public/assets/css/app.css`. Komponen hanya boleh memakai token, bukan nilai hex langsung.

### 2.1 Warna

| Token | Hex | Pemakaian |
| --- | --- | --- |
| `--bg` | `#F6F5F2` | Latar halaman (abu hangat) |
| `--surface` | `#FFFFFF` | Kartu, tabel, form |
| `--surface-2` | `#EFEDE8` | Header tabel, baris zebra, area nonaktif |
| `--border` | `#DAD7D0` | Garis tepi, pemisah |
| `--text` | `#1C1B19` | Teks utama |
| `--text-2` | `#5C5A55` | Label, teks sekunder |
| `--text-3` | `#8A877F` | Metadata kecil saja (jangan untuk isi) |
| `--accent` | `#0F766E` | Tombol utama, tautan, fokus, menu aktif |
| `--accent-hover` | `#0B5E58` | Hover/tekan tombol utama |
| `--accent-soft` | `#E3F1EF` | Latar menu aktif, badge WEB |
| `--success` / `--success-soft` | `#15803D` / `#E6F4EA` | Stok aman, transaksi berhasil |
| `--warning` / `--warning-soft` | `#B45309` / `#FDF1E1` | Stok menipis, peringatan |
| `--danger` / `--danger-soft` | `#B91C1C` / `#FBE9E9` | Stok habis, penolakan trigger, tombol hapus |
| `--info` / `--info-soft` | `#1D4ED8` / `#E8EEFB` | Badge BOT, informasi netral |

Kontras teks utama dan semua warna fungsional di atas `--surface` memenuhi WCAG AA (≥ 4,5:1). `--text-3` hanya untuk teks ≥ 14 px yang tidak penting.

### 2.2 Tipografi

| Token | Nilai |
| --- | --- |
| `--font-sans` | `"IBM Plex Sans", system-ui, -apple-system, "Segoe UI", sans-serif` |
| `--font-mono` | `"IBM Plex Mono", ui-monospace, Consolas, monospace` |

Font IBM Plex (lisensi OFL) disimpan lokal di `public/assets/fonts/` (woff2, bobot 400/500/600). Tidak memakai CDN.

| Peran | Ukuran / tinggi baris / bobot |
| --- | --- |
| Judul halaman | 24 / 32 / 600 |
| Judul kartu | 16 / 24 / 600 |
| Isi | 14 / 20 / 400 |
| Label form, header tabel | 13 / 18 / 500 |
| Metadata kecil | 12 / 16 / 400 |
| Angka ringkasan (dashboard) | 28 / 36 / 600, mono |
| Total di POS | 32 / 40 / 600, mono |

Semua angka (harga, stok, qty, total, ID transaksi) memakai `font-variant-numeric: tabular-nums` dan rata kanan di tabel. Kode produk dan ID transaksi memakai `--font-mono`.

### 2.3 Spasi, radius, bayangan

- Spasi (kelipatan 4): `--s-1: 4px`, `--s-2: 8px`, `--s-3: 12px`, `--s-4: 16px`, `--s-5: 24px`, `--s-6: 32px`, `--s-7: 48px`.
- Radius sesuai fungsi, sengaja tidak seragam: input dan tombol `6px`, kartu `10px`, modal `12px`, badge `999px` (pil), tabel di dalam kartu `0`.
- Bayangan hanya untuk elemen yang mengambang: dropdown dan modal `0 8px 24px rgba(28,27,25,.12)`. Kartu biasa memakai border, bukan bayangan.

## 3. Tata letak

### 3.1 Kerangka aplikasi (setelah login)

```
┌──────────────┬──────────────────────────────────────────────────────────┐
│ MinimarketKu │  Judul Halaman                          Nama · Peran  ▾  │
│              ├──────────────────────────────────────────────────────────┤
│ Dashboard    │                                                          │
│ Kasir (POS)  │   [ konten halaman, lebar maks. 1200 px, padding 24 ]   │
│ Produk       │                                                          │
│ Transaksi    │                                                          │
│ ──────────── │                                                          │
│ Log          │   (menu di bawah garis hanya untuk admin)                │
│ Laporan      │                                                          │
│ Pengguna     │                                                          │
└──────────────┴──────────────────────────────────────────────────────────┘
```

- Sidebar 232 px, latar `--surface`, border kanan `--border`. Menu aktif: latar `--accent-soft`, teks `--accent`, garis kiri 3 px `--accent`.
- Di bawah 1024 px, sidebar diperkecil menjadi ikon saja (64 px) dengan tooltip. Di bawah 768 px tidak didukung (lihat PRD A4).
- Menu yang tidak boleh diakses peran tersebut **tidak ditampilkan** (dan tetap diblokir di server).

### 3.2 Login

```
            ┌──────────────────────────────┐
            │  MinimarketKu                │
            │  Masuk ke sistem kasir       │
            │                              │
            │  Username  [______________]  │
            │  Password  [______________]  │
            │                              │
            │  [          Masuk         ]  │
            │  (pesan error di sini)       │
            └──────────────────────────────┘
```

Kartu 400 px di tengah layar, latar `--bg`. Tanpa gambar ilustrasi.

### 3.3 Dashboard

```
┌ Transaksi hari ini ┐ ┌ Item terjual ┐ ┌ Omzet hari ini (admin) ┐
│ 24                 │ │ 131          │ │ Rp 1.482.500           │
└────────────────────┘ └──────────────┘ └────────────────────────┘
┌ Stok perlu perhatian ───────────┐ ┌ Terlaris 30 hari ──────────┐
│ PRD-07 Roti        [Menipis] 8  │ │ 1 Susu ............. 64    │
│ PRD-03 Keju        [Habis]   0  │ │ 2 Roti ............. 59    │
└─────────────────────────────────┘ └────────────────────────────┘
┌ Transaksi terakhir ───────────────────────────────────────────┐
│ T871  [WEB]  Budi          3 item   Rp 37.500   14 Des 10.21  │
│ T870  [BOT]  Pelanggan U.  1 item   Rp  8.500   14 Des 10.02  │
└───────────────────────────────────────────────────────────────┘
```

### 3.4 Kasir (POS)

Layar terpenting. Dua kolom: pencarian (kiri, 60%) dan keranjang (kanan, 40%, menempel saat digulir).

```
┌ Cari produk (/) ───────────────────────┐ ┌ Keranjang ──────────────────┐
│ [ kopi________________________ ]       │ │ Pelanggan [Pelanggan Umum]  │
│                                        │ │                             │
│ PRD-04  Kopi       Rp 12.000  Stok 45  │ │ Kopi        [-] 2 [+]  [x]  │
│ PRD-11  Teh        Rp  7.000  Stok 65  │ │ Rp 12.000          24.000   │
│ (Enter = tambah hasil pertama)         │ │ Biskuit     [-] 1 [+]  [x]  │
│                                        │ │ Rp 8.500            8.500   │
│                                        │ ├─────────────────────────────┤
│                                        │ │ 3 item                      │
│                                        │ │ Total        Rp 32.500      │
│                                        │ │ [   Simpan (Ctrl+Enter)   ] │
└────────────────────────────────────────┘ └─────────────────────────────┘
```

- Hasil pencarian muncul saat mengetik (debounce 200 ms, maks. 10 hasil). Produk stok 0 tetap tampil, tapi nonaktif dengan badge Habis.
- Bila qty di keranjang melebihi stok yang terakhir terbaca, baris diberi garis kiri `--warning` dan teks "Stok tersisa 3". Ini hanya peringatan; keputusan akhir tetap di trigger.
- Total di keranjang diberi label "perkiraan" kecil di bawahnya. Setelah tersimpan, layar sukses menampilkan total dari database.
- Pintasan keyboard: `/` fokus ke pencarian, `↑ ↓` pilih hasil, `Enter` tambah ke keranjang, `Ctrl+Enter` simpan, `Esc` kosongkan pencarian.
- Saat menyimpan: tombol berubah menjadi "Menyimpan..." dan nonaktif, seluruh keranjang terkunci.
- **Berhasil:** panel keranjang diganti panel hijau berisi ID transaksi, total, tombol Cetak Struk, dan tombol Transaksi Baru (mendapat fokus otomatis).
- **Ditolak trigger:** banner `--danger-soft` di atas keranjang berisi pesan (contoh: "Stok Kopi tidak cukup. Tersedia 1, diminta 2."). Baris produk yang gagal diberi garis kiri `--danger`. Keranjang tidak dikosongkan.

### 3.5 Produk (tabel)

```
[ Cari kode/nama ______ ] [ Semua kategori ▾ ]              [ Tambah produk ]
┌──────────┬───────────────┬──────────────┬───────────┬───────┬──────────┬─────┐
│ Kode     │ Nama          │ Kategori     │     Harga │  Stok │ Status   │     │
├──────────┼───────────────┼──────────────┼───────────┼───────┼──────────┼─────┤
│ PRD-01   │ Biskuit       │ Makanan Ring.│  Rp 8.500 │    47 │ [Aman]   │ Edit│
│ PRD-03   │ Keju          │ Produk Susu  │ Rp 14.000 │     0 │ [Habis]  │ Edit│
└──────────┴───────────────┴──────────────┴───────────┴───────┴──────────┴─────┘
```

Form edit memperlihatkan nilai saat ini di samping input ("Saat ini: Rp 12.000") dan catatan kecil: "Perubahan dicatat otomatis di log aktivitas."

### 3.6 Riwayat dan detail transaksi

- Tabel riwayat: ID (mono), tanggal-waktu, badge sumber, pelanggan, kasir, jumlah item, total (rata kanan).
- Detail: kartu header (ID, tanggal, pelanggan, kasir, sumber) + tabel item + baris total. Tombol Hapus (gaya danger, outline) hanya untuk admin dan hanya bila sumber bukan DATASET. Transaksi DATASET menampilkan catatan "Data historis, tidak bisa dihapus."

### 3.7 Log, laporan, pengguna

- Log: tabel padat (baris 36 px), badge jenis trigger: BEFORE/AFTER INSERT = `--success-soft`, AFTER UPDATE = `--info-soft`, BEFORE DELETE = `--danger-soft`.
- Laporan: filter rentang tanggal + sumber di atas, tabel hasil, baris total tebal di bawah, tombol "Unduh CSV" (sekunder).
- Pengguna: tabel username, nama, badge peran, status (Aktif/Nonaktif), login terakhir, aksi.

### 3.8 Struk (cetak)

Layout `print`: lebar 58 mm, font mono 11 px, tanpa sidebar. Isi: nama toko, ID transaksi, tanggal-waktu, kasir, daftar item (nama, qty × harga, subtotal), total, "Terima kasih". Tombol cetak disembunyikan saat dicetak (`@media print`).

## 4. Komponen

| Komponen | Spesifikasi |
| --- | --- |
| Tombol primary | Latar `--accent`, teks putih, tinggi 36 px (POS: 44 px), padding 0 16 px, radius 6 px |
| Tombol secondary | Latar `--surface`, border `--border`, teks `--text` |
| Tombol danger | Outline: border dan teks `--danger`; versi penuh hanya di modal konfirmasi hapus |
| Input / select | Tinggi 36 px, border `--border`, radius 6 px; fokus: border `--accent` + ring 3 px `--accent-soft`; error: border `--danger` + pesan di bawah (12 px, `--danger`) |
| Badge stok | Pil, 12 px/500: Aman (`--success` di `--success-soft`), Menipis (`--warning` di `--warning-soft`), Habis (`--danger` di `--danger-soft`) |
| Badge sumber | WEB (`--accent` di `--accent-soft`), BOT (`--info` di `--info-soft`), DATASET (`--text-2` di `--surface-2`) |
| Alert / flash | Garis kiri 3 px warna fungsional + latar soft; ikon SVG 16 px; bisa ditutup |
| Modal konfirmasi | Lebar 420 px; judul berupa pertanyaan ("Hapus transaksi T871?"); isi menyebut akibatnya ("Stok 3 produk akan dikembalikan."); tombol Batal (secondary, fokus awal) dan Hapus (danger penuh) |
| Tabel | Header `--surface-2` 13 px/500; baris 44 px; hover `--surface-2`; angka rata kanan |
| Pagination | "Menampilkan 1–20 dari 82" + tombol Sebelumnya/Berikutnya |
| Empty state | Teks satu kalimat + satu aksi, misalnya "Belum ada transaksi hari ini. [Buka kasir]" |

## 5. Status dan umpan balik

| Keadaan | Tampilan |
| --- | --- |
| Memuat | Teks "Memuat..." atau skeleton abu `--surface-2`; tombol nonaktif |
| Kosong | Empty state (bagian 4) |
| Berhasil | Flash hijau di atas konten, hilang otomatis setelah 5 detik |
| Ditolak trigger | Alert merah dengan pesan dari database dalam bahasa yang jelas |
| Error sistem | Alert merah: "Terjadi kesalahan sistem. Coba lagi atau hubungi admin." (tanpa detail teknis) |
| 403 / 404 | Halaman sederhana dengan judul, satu kalimat, dan tautan kembali ke dashboard |

## 6. Gaya bahasa antarmuka

- Bahasa Indonesia baku tapi singkat. Pakai kata kerja di tombol: "Simpan", "Hapus", "Tambah produk", bukan "OK" atau "Submit".
- Format: `Rp 12.000`, `14 Des 2026`, `14 Des 2026 10.21`, `3 item`.
- Pesan error menyebut apa yang salah dan apa yang bisa dilakukan: "Stok Kopi tidak cukup. Tersedia 1, diminta 2. Kurangi jumlahnya lalu simpan lagi."
- Tanpa emoji dan tanpa tanda seru berlebihan.

## 7. Aksesibilitas

- Semua input punya `<label>` yang terhubung. Ikon tanpa teks wajib punya `aria-label`.
- Fokus keyboard selalu terlihat (ring `--accent-soft` + border `--accent`).
- Status tidak hanya dibedakan dengan warna: badge selalu memuat teks (Aman/Menipis/Habis).
- Banner hasil simpan transaksi memakai `role="status"` (berhasil) atau `role="alert"` (ditolak).
