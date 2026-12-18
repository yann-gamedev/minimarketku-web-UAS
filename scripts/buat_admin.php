<?php
declare(strict_types=1);

/**
 * Membuat akun admin pertama lewat terminal.
 * Password tidak pernah ditulis di kode dan tidak ditampilkan saat diketik.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Skrip ini hanya dapat dijalankan dari CLI.\n");
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Auth;
use App\Repositories\PenggunaRepository;

function bacaBaris(string $label): string
{
    echo $label;
    $line = fgets(STDIN);

    return $line === false ? '' : trim($line);
}

function bacaPassword(string $label): string
{
    echo $label;

    $isTty = function_exists('stream_isatty') && @stream_isatty(STDIN);
    if (!$isTty) {
        $line = fgets(STDIN);

        return $line === false ? '' : trim($line);
    }

    if (DIRECTORY_SEPARATOR === '\\') {
        $command = 'powershell -NoProfile -Command "$s = Read-Host -AsSecureString; '
            . '$b = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($s); '
            . '[Runtime.InteropServices.Marshal]::PtrToStringBSTR($b)"';
        $output = shell_exec($command);
        echo PHP_EOL;

        return $output === null ? '' : trim($output);
    }

    shell_exec('stty -echo');
    $line = fgets(STDIN);
    shell_exec('stty echo');
    echo PHP_EOL;

    return $line === false ? '' : trim($line);
}

function gagal(string $message): never
{
    fwrite(STDERR, 'Gagal: ' . $message . PHP_EOL);
    exit(1);
}

try {
    $username = bacaBaris('Username admin: ');
    if ($username === '' || preg_match('/^[a-z0-9._]+$/', $username) !== 1 || mb_strlen($username) > 50) {
        gagal('username harus huruf kecil, angka, titik, atau garis bawah (maks. 50 karakter).');
    }

    $namaLengkap = bacaBaris('Nama lengkap: ');
    if ($namaLengkap === '' || mb_strlen($namaLengkap) > 100) {
        gagal('nama lengkap wajib diisi (maks. 100 karakter).');
    }

    $password = bacaPassword('Password (min. 8 karakter): ');
    if (mb_strlen($password) < Auth::PASSWORD_MIN_LENGTH) {
        gagal('password minimal 8 karakter.');
    }
    if (strlen($password) > Auth::PASSWORD_MAX_BYTES) {
        gagal('password maksimal 72 karakter.');
    }

    $konfirmasi = bacaPassword('Ulangi password: ');
    if ($password !== $konfirmasi) {
        gagal('konfirmasi password tidak sama.');
    }

    $repo = new PenggunaRepository();
    if ($repo->existsByUsername($username)) {
        gagal('username "' . $username . '" sudah dipakai.');
    }

    $repo->create($username, $namaLengkap, password_hash($password, PASSWORD_DEFAULT), 'admin');
} catch (Throwable $e) {
    gagal($e->getMessage());
}

echo 'Akun admin "' . $username . '" berhasil dibuat.' . PHP_EOL;
exit(0);
