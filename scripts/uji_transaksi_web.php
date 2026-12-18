<?php
declare(strict_types=1);

/**
 * Uji konkurensi penyimpanan transaksi lewat TransaksiService::simpan (U13).
 *
 * Pemakaian:
 *   php scripts/uji_transaksi_web.php [jumlah_proses=20] [stok_awal=10]
 *
 * Skrip membuat produk uji sementara dengan stok awal tertentu, lalu menjalankan
 * sejumlah proses PHP paralel yang masing-masing membeli 1 unit produk itu.
 * Setelah selesai, produk dan transaksi uji dibersihkan (stok dikembalikan oleh trigger).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Skrip ini hanya dapat dijalankan dari CLI.\n");
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Repositories\PenggunaRepository;
use App\Repositories\ProdukRepository;
use App\Repositories\TransaksiRepository;
use App\Services\TransaksiService;

/**
 * Mode anak: satu panggilan TransaksiService::simpan setelah barrier dibuka.
 *
 * @param list<string> $args
 */
function jalankanAnak(array $args): never
{
    $idProduk = (int) ($args[2] ?? 0);
    $idPengguna = (int) ($args[3] ?? 0);
    $namaPelanggan = (string) ($args[4] ?? '');
    $barrier = (string) ($args[5] ?? '');

    if ($idProduk <= 0 || $idPengguna <= 0 || $barrier === '') {
        fwrite(STDERR, "Argumen worker tidak valid.\n");
        exit(2);
    }

    // Tunggu sampai seluruh proses siap, supaya panggilan simpan benar-benar bersamaan.
    $mulai = microtime(true);
    while (!is_file($barrier)) {
        if ((microtime(true) - $mulai) > 15.0) {
            break;
        }
        usleep(2000);
    }

    $hasil = TransaksiService::simpan($idPengguna, $namaPelanggan, [
        ['id_produk' => $idProduk, 'qty' => 1],
    ]);

    fwrite(STDOUT, json_encode($hasil, JSON_UNESCAPED_UNICODE) . PHP_EOL);
    exit(0);
}

if (($argv[1] ?? '') === '--worker') {
    jalankanAnak($argv);
}

$jumlahProses = isset($argv[1]) ? (int) $argv[1] : 20;
$stokAwal = isset($argv[2]) ? (int) $argv[2] : 10;

if ($jumlahProses < 1 || $jumlahProses > 200 || $stokAwal < 1 || $stokAwal > 10000) {
    fwrite(STDERR, "Pemakaian: php scripts/uji_transaksi_web.php [jumlah_proses 1-200] [stok_awal 1-10000]\n");
    exit(1);
}
if (isset($argv[3])) {
    fwrite(STDERR, "Argumen tambahan tidak dikenali.\n");
    exit(1);
}

$produkRepo = new ProdukRepository();
$transaksiRepo = new TransaksiRepository();
$penggunaRepo = new PenggunaRepository();

$pengguna = $penggunaRepo->findFirstActiveByPeran('kasir');
if ($pengguna === null) {
    $pengguna = $penggunaRepo->findFirstActiveByPeran('admin');
}
if ($pengguna === null) {
    fwrite(STDERR, "Gagal: belum ada pengguna aktif (admin/kasir). Jalankan scripts/buat_admin.php terlebih dahulu.\n");
    exit(1);
}
$idPengguna = (int) $pengguna['id_pengguna'];

$namaPelanggan = 'Uji Konkurensi ' . date('Ymd-His') . '-' . bin2hex(random_bytes(2));
$namaProduk = 'Produk Uji Konkurensi ' . date('Ymd-His') . '-' . bin2hex(random_bytes(2));

try {
    $buat = $produkRepo->create($namaProduk, 'Uji', 1000, $stokAwal);
} catch (Throwable $e) {
    fwrite(STDERR, 'Gagal membuat produk uji: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
$idProduk = (int) $buat['id'];

$barrier = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mmk_uji_' . bin2hex(random_bytes(6)) . '.go';
$proses = [];
$gagalMulai = 0;

for ($i = 1; $i <= $jumlahProses; $i++) {
    $perintah = [
        PHP_BINARY,
        __FILE__,
        '--worker',
        (string) $idProduk,
        (string) $idPengguna,
        $namaPelanggan,
        $barrier,
    ];
    $pipes = [];
    $prosesHandle = proc_open(
        $perintah,
        [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ],
        $pipes,
        BASE_PATH
    );

    if (!is_resource($prosesHandle)) {
        $gagalMulai++;
        $proses[] = [
            'nomor' => $i,
            'handle' => null,
            'pipes' => [],
        ];
        continue;
    }

    fclose($pipes[0]);
    $proses[] = [
        'nomor' => $i,
        'handle' => $prosesHandle,
        'pipes' => $pipes,
    ];
}

// Buka barrier agar semua proses memanggil simpan pada saat yang hampir sama.
file_put_contents($barrier, 'go');

$hasilProses = [];
foreach ($proses as $item) {
    $nomor = $item['nomor'];
    if ($item['handle'] === null) {
        $hasilProses[] = [
            'nomor' => $nomor,
            'ok' => false,
            'jenis' => 'sistem',
            'id' => '',
            'pesan' => 'Proses gagal dijalankan.',
        ];
        continue;
    }

    $stdout = stream_get_contents($item['pipes'][1]);
    $stderr = stream_get_contents($item['pipes'][2]);
    fclose($item['pipes'][1]);
    fclose($item['pipes'][2]);
    $kodeKeluar = proc_close($item['handle']);

    $data = json_decode(trim((string) $stdout), true);
    if (!is_array($data) || !array_key_exists('ok', $data)) {
        $detail = trim((string) $stderr);
        if ($detail === '') {
            $detail = trim((string) $stdout);
        }
        $hasilProses[] = [
            'nomor' => $nomor,
            'ok' => false,
            'jenis' => 'sistem',
            'id' => '',
            'pesan' => 'Keluaran tidak valid (kode ' . $kodeKeluar . '): ' . $detail,
        ];
        continue;
    }

    if ($data['ok'] === true) {
        $idTransaksi = (string) ($data['id'] ?? '');
        if (preg_match('/^T[0-9]+$/', $idTransaksi) !== 1 || trim((string) $stderr) !== '' || $kodeKeluar !== 0) {
            $hasilProses[] = [
                'nomor' => $nomor,
                'ok' => false,
                'jenis' => 'sistem',
                'id' => $idTransaksi,
                'pesan' => 'Hasil sukses tidak konsisten: ' . trim((string) $stderr),
            ];
            continue;
        }

        $hasilProses[] = [
            'nomor' => $nomor,
            'ok' => true,
            'jenis' => 'berhasil',
            'id' => $idTransaksi,
            'pesan' => 'Tersimpan',
        ];
        continue;
    }

    $jenis = (string) ($data['jenis'] ?? 'sistem');
    $isStok = ($jenis === 'stok');
    if (!$isStok || trim((string) $stderr) !== '' || $kodeKeluar !== 0) {
        $pesan = (string) ($data['pesan'] ?? '');
        if (trim((string) $stderr) !== '') {
            $pesan .= ' | stderr: ' . trim((string) $stderr);
        }
        $hasilProses[] = [
            'nomor' => $nomor,
            'ok' => false,
            'jenis' => 'sistem',
            'id' => '',
            'pesan' => $pesan !== '' ? $pesan : 'Galat sistem.',
        ];
        continue;
    }

    $hasilProses[] = [
        'nomor' => $nomor,
        'ok' => false,
        'jenis' => 'stok',
        'id' => '',
        'pesan' => (string) ($data['pesan'] ?? 'Stok tidak mencukupi.'),
    ];
}

@unlink($barrier);

$berhasil = 0;
$ditolakStok = 0;
$errorSistem = $gagalMulai;
$lain = 0;
$idSukses = [];
foreach ($hasilProses as $baris) {
    if ($baris['ok']) {
        $berhasil++;
        $idSukses[] = $baris['id'];
    } elseif ($baris['jenis'] === 'stok') {
        $ditolakStok++;
    } elseif ($baris['jenis'] === 'sistem') {
        $errorSistem++;
    } else {
        $lain++;
    }
}

$produkSetelah = $produkRepo->findById($idProduk);
$stokAkhir = $produkSetelah === null ? -1 : (int) $produkSetelah['stok'];
$expectedBerhasil = min($jumlahProses, $stokAwal);
$expectedStokAkhir = max(0, $stokAwal - $jumlahProses);
$oversell = 0;
if ($berhasil > $stokAwal) {
    $oversell = $berhasil - $stokAwal;
} elseif ($stokAkhir < 0) {
    $oversell = 1;
}

echo "Uji konkurensi TransaksiService::simpan\n";
echo 'Produk uji: ' . $namaProduk . ' (id ' . $idProduk . ', stok awal ' . $stokAwal . ")\n";
echo 'Proses paralel: ' . $jumlahProses . ', masing-masing membeli 1 unit' . PHP_EOL;
echo PHP_EOL;
printf("%-8s %-10s %-8s %s\n", 'Proses', 'Hasil', 'ID', 'Keterangan');
echo str_repeat('-', 72) . PHP_EOL;
foreach ($hasilProses as $baris) {
    $label = $baris['ok'] ? 'BERHASIL' : ($baris['jenis'] === 'stok' ? 'DITOLAK' : 'ERROR');
    printf(
        "%-8d %-10s %-8s %s\n",
        $baris['nomor'],
        $label,
        $baris['id'] !== '' ? $baris['id'] : '-',
        $baris['pesan']
    );
}
echo str_repeat('-', 72) . PHP_EOL;
printf("Berhasil            : %d (harapan %d)\n", $berhasil, $expectedBerhasil);
printf("Ditolak stok        : %d\n", $ditolakStok);
printf("Error sistem        : %d\n", $errorSistem);
printf("Galat lain          : %d\n", $lain);
printf("Oversell            : %d\n", $oversell);
printf("Stok akhir produk   : %d (harapan %d)\n", $stokAkhir, $expectedStokAkhir);

$lulus = $berhasil === $expectedBerhasil
    && $errorSistem === 0
    && $lain === 0
    && $oversell === 0
    && $stokAkhir === $expectedStokAkhir;

// Bersihkan transaksi dan produk uji (trigger mengembalikan stok saat transaksi dihapus).
$bersihTransaksi = 0;
foreach ($idSukses as $idTransaksi) {
    $hapus = $transaksiRepo->hapus($idTransaksi);
    if ($hapus['ok']) {
        $bersihTransaksi++;
    }
}
$hapusProduk = $produkRepo->delete($idProduk);
$bersihProduk = $hapusProduk['ok'];
printf(
    "Pembersihan         : %d transaksi uji dihapus, produk uji %s\n",
    $bersihTransaksi,
    $bersihProduk ? 'dihapus' : 'GAGAL dihapus'
);
if ($bersihTransaksi !== count($idSukses) || !$bersihProduk) {
    $lulus = false;
}

echo PHP_EOL;
echo $lulus ? "HASIL: LULUS\n" : "HASIL: GAGAL\n";
exit($lulus ? 0 : 1);
