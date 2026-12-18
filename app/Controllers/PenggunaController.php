<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Repositories\PenggunaRepository;
use PDOException;

/**
 * Kelola pengguna website (admin): tambah, ubah profil, status aktif, reset password.
 */
final class PenggunaController
{
    /** @var list<string> */
    private const PERAN = ['admin', 'kasir'];

    /**
     * @param array<string, string> $params
     */
    public function index(Request $request, array $params = []): void
    {
        $repo = new PenggunaRepository();

        View::render('pengguna/index', [
            'title' => 'Pengguna',
            'pengguna' => $repo->findAll(),
            'idSaya' => (int) Auth::id(),
        ], 'app');
    }

    /**
     * @param array<string, string> $params
     */
    public function tambah(Request $request, array $params = []): void
    {
        $repo = new PenggunaRepository();
        $old = [
            'username' => '',
            'nama_lengkap' => '',
            'peran' => 'kasir',
        ];
        $errors = [];

        if ($request->method() === 'POST') {
            $old = [
                'username' => trim((string) $request->post('username', '')),
                'nama_lengkap' => trim((string) $request->post('nama_lengkap', '')),
                'peran' => trim((string) $request->post('peran', '')),
            ];
            $password = (string) $request->post('password', '');
            $konfirmasi = (string) $request->post('password_konfirmasi', '');

            $username = $old['username'];
            if ($username === '') {
                $errors['username'] = 'Username wajib diisi.';
            } elseif (preg_match('/^[a-z0-9._]+$/', $username) !== 1) {
                $errors['username'] = 'Username hanya boleh huruf kecil, angka, titik, atau garis bawah.';
            } elseif (mb_strlen($username) > 50) {
                $errors['username'] = 'Username maksimal 50 karakter.';
            } elseif ($repo->existsByUsername($username)) {
                $errors['username'] = 'Username sudah dipakai.';
            }

            $nama = $old['nama_lengkap'];
            if ($nama === '') {
                $errors['nama_lengkap'] = 'Nama lengkap wajib diisi.';
            } elseif (mb_strlen($nama) > 100) {
                $errors['nama_lengkap'] = 'Nama lengkap maksimal 100 karakter.';
            }

            if (!in_array($old['peran'], self::PERAN, true)) {
                $errors['peran'] = 'Peran tidak valid.';
            }

            $errorPassword = self::validasiPassword($password, $konfirmasi);
            if ($errorPassword !== null) {
                $errors['password'] = $errorPassword;
            }

            if ($errors === []) {
                try {
                    $repo->create(
                        $username,
                        $nama,
                        password_hash($password, PASSWORD_DEFAULT),
                        $old['peran']
                    );
                    Flash::set('success', 'Pengguna ' . $username . ' berhasil ditambahkan.');
                    Response::redirect('/pengguna');
                } catch (PDOException $e) {
                    if ((int) ($e->errorInfo[1] ?? 0) !== 1062) {
                        throw $e;
                    }
                    $errors['username'] = 'Username sudah dipakai.';
                }
            }
        }

        View::render('pengguna/tambah', [
            'title' => 'Tambah Pengguna',
            'old' => $old,
            'errors' => $errors,
        ], 'app');
    }

    /**
     * @param array<string, string> $params
     */
    public function edit(Request $request, array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $repo = new PenggunaRepository();
        $pengguna = $id > 0 ? $repo->findById($id) : null;

        if ($pengguna === null) {
            (new ErrorController())->notFound($request);

            return;
        }

        $old = [
            'nama_lengkap' => (string) $pengguna['nama_lengkap'],
            'peran' => (string) $pengguna['peran'],
        ];
        $errors = [];
        $isSelf = $id === (int) Auth::id();

        if ($request->method() === 'POST') {
            $old = [
                'nama_lengkap' => trim((string) $request->post('nama_lengkap', '')),
                'peran' => trim((string) $request->post('peran', '')),
            ];

            if ($old['nama_lengkap'] === '') {
                $errors['nama_lengkap'] = 'Nama lengkap wajib diisi.';
            } elseif (mb_strlen($old['nama_lengkap']) > 100) {
                $errors['nama_lengkap'] = 'Nama lengkap maksimal 100 karakter.';
            }

            if (!in_array($old['peran'], self::PERAN, true)) {
                $errors['peran'] = 'Peran tidak valid.';
            } elseif ($isSelf && $old['peran'] !== (string) $pengguna['peran']) {
                $errors['peran'] = 'Anda tidak bisa menurunkan peran akun sendiri.';
            }

            if ($errors === []) {
                $repo->updateProfil($id, $old['nama_lengkap'], $old['peran']);
                Flash::set('success', 'Data pengguna ' . (string) $pengguna['username'] . ' berhasil diperbarui.');
                Response::redirect('/pengguna');
            }
        }

        View::render('pengguna/edit', [
            'title' => 'Edit Pengguna',
            'pengguna' => $pengguna,
            'old' => $old,
            'errors' => $errors,
            'isSelf' => $isSelf,
        ], 'app');
    }

    /**
     * @param array<string, string> $params
     */
    public function status(Request $request, array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $repo = new PenggunaRepository();
        $pengguna = $id > 0 ? $repo->findById($id) : null;

        if ($pengguna === null) {
            (new ErrorController())->notFound($request);

            return;
        }

        if ($id === (int) Auth::id()) {
            Flash::set('error', 'Anda tidak bisa menonaktifkan akun sendiri.');
            Response::redirect('/pengguna');
        }

        $aktifBaru = (int) $pengguna['aktif'] !== 1;
        $repo->setAktif($id, $aktifBaru);
        $username = (string) $pengguna['username'];

        Flash::set(
            'success',
            $aktifBaru
                ? 'Akun ' . $username . ' berhasil diaktifkan.'
                : 'Akun ' . $username . ' berhasil dinonaktifkan.'
        );
        Response::redirect('/pengguna');
    }

    /**
     * @param array<string, string> $params
     */
    public function reset(Request $request, array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $repo = new PenggunaRepository();
        $pengguna = $id > 0 ? $repo->findById($id) : null;

        if ($pengguna === null) {
            (new ErrorController())->notFound($request);

            return;
        }

        if ($id === (int) Auth::id()) {
            Flash::set('error', 'Gunakan halaman Ganti password untuk mengubah password akun sendiri.');
            Response::redirect('/pengguna/' . $id . '/edit');
        }

        $password = (string) $request->post('password_baru', '');
        $konfirmasi = (string) $request->post('password_konfirmasi', '');
        $error = self::validasiPassword($password, $konfirmasi);

        if ($error !== null) {
            Flash::set('error', $error);
            Response::redirect('/pengguna/' . $id . '/edit');
        }

        $repo->updatePasswordHash($id, password_hash($password, PASSWORD_DEFAULT));
        Flash::set('success', 'Password akun ' . (string) $pengguna['username'] . ' berhasil direset.');
        Response::redirect('/pengguna/' . $id . '/edit');
    }

    private static function validasiPassword(string $password, string $konfirmasi): ?string
    {
        if ($password === '') {
            return 'Password wajib diisi.';
        }

        if (mb_strlen($password) < Auth::PASSWORD_MIN_LENGTH) {
            return 'Password minimal 8 karakter.';
        }

        if (strlen($password) > Auth::PASSWORD_MAX_BYTES) {
            return 'Password maksimal 72 karakter.';
        }

        if ($password !== $konfirmasi) {
            return 'Konfirmasi password tidak sama.';
        }

        return null;
    }
}
