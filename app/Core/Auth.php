<?php
declare(strict_types=1);

namespace App\Core;

use App\Repositories\PercobaanLoginRepository;
use App\Repositories\PenggunaRepository;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Autentikasi, sesi pengguna, dan perubahan password.
 */
final class Auth
{
    public const MAX_FAILED_ATTEMPTS = 5;
    public const LOCKOUT_WINDOW_MIN = 15;
    public const PASSWORD_MIN_LENGTH = 8;
    public const PASSWORD_MAX_BYTES = 72;

    // Hash dummy agar waktu verifikasi username yang tidak ada sama dengan password salah.
    private const DUMMY_HASH = '$2y$10$kJ5GXI2GO6bOX0LnV/1yQOD9E0LaldtOt5DdO./knGfZABaRnpoaO';

    private static bool $sessionSynced = false;

    /**
     * Mencoba login. Mengembalikan ok=false beserta pesan yang aman ditampilkan.
     *
     * @return array{ok: bool, message: string, reason?: string}
     */
    public static function attempt(string $username, string $password, string $ipAddress): array
    {
        $username = trim($username);
        $loginName = mb_substr($username, 0, 50);

        $attempts = new PercobaanLoginRepository();
        $failures = $attempts->countRecentFailures($loginName, $ipAddress, self::LOCKOUT_WINDOW_MIN);
        if ($failures >= self::MAX_FAILED_ATTEMPTS) {
            $oldest = $attempts->oldestRecentFailure($loginName, $ipAddress, self::LOCKOUT_WINDOW_MIN);

            return [
                'ok' => false,
                'reason' => 'locked',
                'message' => self::lockoutMessage($oldest),
            ];
        }

        $users = new PenggunaRepository();
        $user = null;
        $hash = '';
        if ($username !== '' && $password !== '') {
            $user = $users->findByUsername($username);
            $hash = is_array($user) ? (string) $user['password_hash'] : '';
        }

        if ($hash !== '') {
            $passwordOk = password_verify($password, $hash);
        } else {
            // Samakan biaya verifikasi agar username tidak mudah ditebak lewat waktu respons.
            password_verify($password, self::DUMMY_HASH);
            $passwordOk = false;
        }

        if ($username === '' || $password === '' || !is_array($user) || $hash === '' || !$passwordOk) {
            $attempts->record($loginName, $ipAddress, false);

            return [
                'ok' => false,
                'reason' => 'invalid',
                'message' => 'Username atau password salah.',
            ];
        }

        if ((int) $user['aktif'] !== 1) {
            $attempts->record($loginName, $ipAddress, false);

            return [
                'ok' => false,
                'reason' => 'inactive',
                'message' => 'Akun Anda dinonaktifkan. Hubungi admin.',
            ];
        }

        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $users->updatePasswordHash((int) $user['id_pengguna'], password_hash($password, PASSWORD_DEFAULT));
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        self::$sessionSynced = false;
        $_SESSION['user'] = [
            'id_pengguna' => (int) $user['id_pengguna'],
            'username' => (string) $user['username'],
            'nama_lengkap' => (string) $user['nama_lengkap'],
            'peran' => (string) $user['peran'],
        ];
        $_SESSION['last_activity'] = time();

        Csrf::rotate();

        $users->updateLoginTerakhir((int) $user['id_pengguna']);
        $attempts->record($loginName, $ipAddress, true);

        return [
            'ok' => true,
            'message' => 'Login berhasil.',
        ];
    }

    public static function check(): bool
    {
        self::enforceIdle();
        $user = $_SESSION['user'] ?? null;

        return is_array($user) && isset($user['id_pengguna']);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        self::enforceIdle();
        $user = $_SESSION['user'] ?? null;

        return is_array($user) ? $user : null;
    }

    public static function id(): ?int
    {
        $user = self::user();

        return $user === null ? null : (int) $user['id_pengguna'];
    }

    public static function role(): ?string
    {
        $user = self::user();

        return $user === null ? null : (string) $user['peran'];
    }

    public static function logout(): void
    {
        self::clearSessionUser();
    }

    /**
     * Mengubah password pengguna yang sedang login.
     *
     * @return array{ok: bool, message: string}
     */
    public static function changePassword(
        int $idPengguna,
        string $currentPassword,
        string $newPassword,
        string $confirmPassword
    ): array {
        if ($currentPassword === '') {
            return ['ok' => false, 'message' => 'Password lama wajib diisi.'];
        }

        if (mb_strlen($newPassword) < self::PASSWORD_MIN_LENGTH) {
            return ['ok' => false, 'message' => 'Password baru minimal 8 karakter.'];
        }

        if (strlen($newPassword) > self::PASSWORD_MAX_BYTES) {
            return ['ok' => false, 'message' => 'Password baru maksimal 72 karakter.'];
        }

        if ($newPassword !== $confirmPassword) {
            return ['ok' => false, 'message' => 'Konfirmasi password baru tidak sama.'];
        }

        if ($newPassword === $currentPassword) {
            return ['ok' => false, 'message' => 'Password baru harus berbeda dari password lama.'];
        }

        $users = new PenggunaRepository();
        $user = $users->findById($idPengguna);

        if (!is_array($user) || !password_verify($currentPassword, (string) $user['password_hash'])) {
            return ['ok' => false, 'message' => 'Password lama tidak sesuai.'];
        }

        $users->updatePasswordHash($idPengguna, password_hash($newPassword, PASSWORD_DEFAULT));

        return ['ok' => true, 'message' => 'Password berhasil diperbarui.'];
    }

    private static function enforceIdle(): void
    {
        if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
            return;
        }

        $lastActivity = (int) ($_SESSION['last_activity'] ?? 0);
        $lifetime = max(1, SESSION_LIFETIME_MIN) * 60;

        if ($lastActivity > 0 && (time() - $lastActivity) > $lifetime) {
            self::clearSessionUser();
            Flash::set('error', 'Sesi Anda berakhir karena tidak aktif. Silakan masuk kembali.');

            return;
        }

        if (!self::$sessionSynced) {
            self::$sessionSynced = true;
            self::syncSessionUser();
        }

        if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
            return;
        }

        $_SESSION['last_activity'] = time();
    }

    /**
     * Menyelaraskan sesi dengan data pengguna terbaru: perubahan nama/peran
     * langsung berlaku, sedangkan akun yang dinonaktifkan langsung keluar.
     */
    private static function syncSessionUser(): void
    {
        $idPengguna = (int) ($_SESSION['user']['id_pengguna'] ?? 0);
        if ($idPengguna <= 0) {
            self::clearSessionUser();

            return;
        }

        $users = new PenggunaRepository();
        $fresh = $users->findSessionById($idPengguna);

        if ($fresh === null) {
            self::clearSessionUser();
            Flash::set('error', 'Akun Anda tidak ditemukan. Silakan masuk kembali.');

            return;
        }

        if ((int) $fresh['aktif'] !== 1) {
            self::clearSessionUser();
            Flash::set('error', 'Akun Anda dinonaktifkan. Hubungi admin.');

            return;
        }

        $_SESSION['user'] = [
            'id_pengguna' => (int) $fresh['id_pengguna'],
            'username' => (string) $fresh['username'],
            'nama_lengkap' => (string) $fresh['nama_lengkap'],
            'peran' => (string) $fresh['peran'],
        ];
    }

    private static function clearSessionUser(): void
    {
        unset($_SESSION['user'], $_SESSION['last_activity']);
        self::$sessionSynced = false;

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        Csrf::reset();
    }

    private static function lockoutMessage(?string $oldestFailure): string
    {
        $remainingSeconds = self::LOCKOUT_WINDOW_MIN * 60;

        if ($oldestFailure !== null) {
            try {
                $oldest = new DateTimeImmutable($oldestFailure, new DateTimeZone(APP_TIMEZONE));
                $remainingSeconds = max(60, ($oldest->getTimestamp() + self::LOCKOUT_WINDOW_MIN * 60) - time());
            } catch (\Throwable) {
                // Pakai nilai bawaan bila waktu tidak dapat diurai.
            }
        }

        $minutes = max(1, (int) ceil($remainingSeconds / 60));

        return 'Terlalu banyak percobaan login yang gagal. Coba lagi dalam ' . $minutes . ' menit.';
    }
}
