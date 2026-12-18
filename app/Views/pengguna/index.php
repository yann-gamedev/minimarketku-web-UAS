<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Format;
use App\Core\View;

/** @var list<array<string, mixed>> $pengguna */
/** @var int $idSaya */
?>
<section aria-labelledby="pengguna-heading">
    <h2 class="sr-only" id="pengguna-heading">Kelola pengguna</h2>

    <div class="page-toolbar">
        <p class="toolbar-note">Akun pengguna yang dapat masuk ke website. Akun tidak dapat dihapus agar riwayat transaksi tetap tersimpan.</p>
        <a class="btn btn-primary" href="/pengguna/tambah">
            <?= View::icon('plus', 16) ?>
            <span>Tambah pengguna</span>
        </a>
    </div>

    <?php if ($pengguna === []): ?>
        <div class="table-card">
            <div class="empty-state">
                <p>Belum ada pengguna.</p>
                <a class="btn btn-primary" href="/pengguna/tambah">Tambah pengguna</a>
            </div>
        </div>
    <?php else: ?>
        <div class="table-card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Username</th>
                            <th scope="col">Nama</th>
                            <th scope="col">Peran</th>
                            <th scope="col">Status</th>
                            <th scope="col">Login terakhir</th>
                            <th scope="col" class="num"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pengguna as $item): ?>
                            <?php
                            $id = (int) $item['id_pengguna'];
                            $aktif = (int) $item['aktif'] === 1;
                            $isSelf = $id === $idSaya;
                            $peran = (string) $item['peran'];
                            $peranLabel = $peran === 'admin' ? 'Admin' : 'Kasir';
                            $loginTerakhir = $item['login_terakhir'] === null ? null : (string) $item['login_terakhir'];
                            ?>
                            <tr>
                                <td class="mono"><?= e((string) $item['username']) ?></td>
                                <td><?= e((string) $item['nama_lengkap']) ?></td>
                                <td>
                                    <span class="badge badge-<?= $peran === 'admin' ? 'accent' : 'info' ?>"><?= e($peranLabel) ?></span>
                                </td>
                                <td>
                                    <span class="badge badge-<?= $aktif ? 'success' : 'neutral' ?>"><?= e($aktif ? 'Aktif' : 'Nonaktif') ?></span>
                                </td>
                                <td class="nowrap"><?= e(Format::tanggalWaktu($loginTerakhir)) ?></td>
                                <td>
                                    <div class="row-actions">
                                        <a class="btn btn-secondary btn-sm" href="/pengguna/<?= $id ?>/edit">
                                            <?= View::icon('pencil', 14) ?>
                                            <span>Edit</span>
                                        </a>
                                        <?php if ($isSelf): ?>
                                            <span class="row-note">Akun Anda</span>
                                        <?php else: ?>
                                            <form method="post" action="/pengguna/<?= $id ?>/status" class="row-form">
                                                <?= Csrf::field() ?>
                                                <button type="submit" class="btn <?= $aktif ? 'btn-danger' : 'btn-secondary' ?> btn-sm">
                                                    <span><?= e($aktif ? 'Nonaktifkan' : 'Aktifkan') ?></span>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</section>
