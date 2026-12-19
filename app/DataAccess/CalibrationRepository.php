<?php
/**
 * DATA ACCESS LAYER
 * All SQL for the Calibration_Records table.
 *
 * Every write that is restricted by a business rule also carries that rule
 * in its WHERE clause (owner + status = 'Pending'), so the database itself
 * refuses the change even if a check higher up were bypassed or two
 * requests raced each other.
 */

declare(strict_types=1);

namespace App\DataAccess;

use PDO;

final class CalibrationRepository
{
    /** @var PDO */
    private $db;

    private const SELECT_WITH_SUBMITTER =
        'SELECT r.calibration_id, r.user_id, r.equipment_name, r.equipment_id,
                r.calibration_date, r.calibration_result, r.status, r.created_at,
                u.name AS submitted_by, u.email AS submitter_email
           FROM Calibration_Records r
           JOIN Users u ON u.user_id = r.user_id';

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function create(int $userId, array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO Calibration_Records
                (user_id, equipment_name, equipment_id, calibration_date, calibration_result, status)
             VALUES (?, ?, ?, ?, ?, 'Pending')"
        );
        $stmt->execute([
            $userId,
            $data['equipment_name'],
            $data['equipment_id'],
            $data['calibration_date'],
            $data['calibration_result'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(self::SELECT_WITH_SUBMITTER . ' WHERE r.calibration_id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * List records with optional filters.
     *
     * @param int|null    $userId  only this user's records (null = everyone)
     * @param string|null $search  matches equipment name / ID (and submitter name when listing everyone)
     * @param string|null $status  Pending | Approved | Rejected (null = all)
     */
    public function search(?int $userId, ?string $search, ?string $status): array
    {
        $sql = self::SELECT_WITH_SUBMITTER . ' WHERE 1 = 1';
        $params = [];

        if ($userId !== null) {
            $sql .= ' AND r.user_id = ?';
            $params[] = $userId;
        }

        if ($status !== null) {
            $sql .= ' AND r.status = ?';
            $params[] = $status;
        }

        if ($search !== null && $search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            if ($userId === null) {
                $sql .= ' AND (r.equipment_name LIKE ? OR r.equipment_id LIKE ? OR u.name LIKE ?)';
                array_push($params, $like, $like, $like);
            } else {
                $sql .= ' AND (r.equipment_name LIKE ? OR r.equipment_id LIKE ?)';
                array_push($params, $like, $like);
            }
        }

        $sql .= ' ORDER BY r.created_at DESC, r.calibration_id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Count records per status, optionally for one user. */
    public function countByStatus(?int $userId = null): array
    {
        $counts = ['Pending' => 0, 'Approved' => 0, 'Rejected' => 0];
        $sql = 'SELECT status, COUNT(*) AS total FROM Calibration_Records';
        $params = [];
        if ($userId !== null) {
            $sql .= ' WHERE user_id = ?';
            $params[] = $userId;
        }
        $sql .= ' GROUP BY status';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        foreach ($stmt->fetchAll() as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }
        return $counts;
    }

    /** Update a record only if it belongs to $userId AND is still Pending. */
    public function updatePendingOwnedBy(int $id, int $userId, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE Calibration_Records
                SET equipment_name = ?, equipment_id = ?, calibration_date = ?, calibration_result = ?
              WHERE calibration_id = ? AND user_id = ? AND status = 'Pending'"
        );
        $stmt->execute([
            $data['equipment_name'],
            $data['equipment_id'],
            $data['calibration_date'],
            $data['calibration_result'],
            $id,
            $userId,
        ]);

        // rowCount() is 0 when nothing changed even if the row matched,
        // so confirm the row still qualifies.
        if ($stmt->rowCount() > 0) {
            return true;
        }
        return $this->isPendingOwnedBy($id, $userId);
    }

    /** Delete a record only if it belongs to $userId AND is still Pending. */
    public function deletePendingOwnedBy(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM Calibration_Records
              WHERE calibration_id = ? AND user_id = ? AND status = 'Pending'"
        );
        $stmt->execute([$id, $userId]);
        return $stmt->rowCount() === 1;
    }

    /** Move a Pending record to Approved/Rejected. Fails if it is no longer Pending. */
    public function processPending(int $id, string $newStatus): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE Calibration_Records
                SET status = ?
              WHERE calibration_id = ? AND status = 'Pending'"
        );
        $stmt->execute([$newStatus, $id]);
        return $stmt->rowCount() === 1;
    }

    private function isPendingOwnedBy(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM Calibration_Records
              WHERE calibration_id = ? AND user_id = ? AND status = 'Pending'"
        );
        $stmt->execute([$id, $userId]);
        return (bool) $stmt->fetchColumn();
    }
}
