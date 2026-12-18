<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

/**
 * Query baca-saja untuk log aktivitas trigger database.
 */
final class LogRepository
{
    public const PER_PAGE = 50;

    /** @var list<string> */
    public const JENIS_TRIGGER = [
        'BEFORE/AFTER INSERT',
        'AFTER UPDATE',
        'BEFORE DELETE',
    ];

    /**
     * Daftar log terbaru berhalaman dengan filter jenis trigger.
     *
     * @return array{
     *     rows: list<array<string, mixed>>,
     *     total: int,
     *     page: int,
     *     perPage: int
     * }
     */
    public function findPaginated(string $jenis, int $page): array
    {
        if (!in_array($jenis, self::JENIS_TRIGGER, true)) {
            $jenis = '';
        }

        $pdo = Database::connection();
        $whereSql = '';
        $params = [];
        if ($jenis !== '') {
            $whereSql = ' WHERE jenis_trigger = ?';
            $params[] = $jenis;
        }

        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM log_aktivitas' . $whereSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $perPage = self::PER_PAGE;
        $totalPages = $total === 0 ? 1 : (int) ceil($total / $perPage);
        $page = max(1, $page);
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $stmt = $pdo->prepare(
            'SELECT id_log, jenis_trigger, tabel_terkait, aksi, keterangan, waktu
               FROM log_aktivitas'
            . $whereSql
            . ' ORDER BY waktu DESC, id_log DESC'
            . ' LIMIT ? OFFSET ?'
        );

        $index = 0;
        foreach ($params as $value) {
            $index++;
            $stmt->bindValue($index, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue($index + 1, $perPage, PDO::PARAM_INT);
        $stmt->bindValue($index + 2, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'rows' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
        ];
    }
}
