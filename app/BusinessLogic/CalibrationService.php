<?php
/**
 * BUSINESS LOGIC LAYER
 * FR2–FR5: validation and status rules for calibration records.
 *
 *  - New records always start as Pending (FR2).
 *  - Staff may edit / delete only their OWN records and only while Pending (FR3, FR4).
 *  - Admin may approve / reject only Pending records; once processed a record
 *    is final and cannot be processed, edited or deleted again (FR5).
 */

declare(strict_types=1);

namespace App\BusinessLogic;

use App\DataAccess\CalibrationRepository;

final class CalibrationService
{
    public const STATUS_PENDING  = 'Pending';
    public const STATUS_APPROVED = 'Approved';
    public const STATUS_REJECTED = 'Rejected';

    public const STATUSES = [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_REJECTED];
    public const RESULTS  = ['Pass', 'Fail'];

    /** @var CalibrationRepository */
    private $records;

    public function __construct(?CalibrationRepository $records = null)
    {
        $this->records = $records ?? new CalibrationRepository();
    }

    // ------------------------------------------------------------------
    // Validation
    // ------------------------------------------------------------------

    /**
     * Validate and normalise form input.
     *
     * @return array{data: array<string,string>, errors: array<string,string>}
     */
    public function validate(array $input): array
    {
        $data = [
            'equipment_name'     => trim((string) ($input['equipment_name'] ?? '')),
            'equipment_id'       => trim((string) ($input['equipment_id'] ?? '')),
            'calibration_date'   => trim((string) ($input['calibration_date'] ?? '')),
            'calibration_result' => trim((string) ($input['calibration_result'] ?? '')),
        ];
        $errors = [];

        if ($data['equipment_name'] === '') {
            $errors['equipment_name'] = 'Equipment Name is required.';
        } elseif (mb_strlen($data['equipment_name']) > 100) {
            $errors['equipment_name'] = 'Equipment Name must be 100 characters or fewer.';
        }

        if ($data['equipment_id'] === '') {
            $errors['equipment_id'] = 'Equipment ID is required.';
        } elseif (mb_strlen($data['equipment_id']) > 50) {
            $errors['equipment_id'] = 'Equipment ID must be 50 characters or fewer.';
        }

        if ($data['calibration_date'] === '') {
            $errors['calibration_date'] = 'Calibration Date is required.';
        } elseif (!self::isValidDate($data['calibration_date'])) {
            $errors['calibration_date'] = 'Calibration Date must be a valid date.';
        }

        if ($data['calibration_result'] === '') {
            $errors['calibration_result'] = 'Calibration Result is required.';
        } elseif (!in_array($data['calibration_result'], self::RESULTS, true)) {
            $errors['calibration_result'] = 'Calibration Result must be Pass or Fail.';
        }

        return ['data' => $data, 'errors' => $errors];
    }

    private static function isValidDate(string $value): bool
    {
        $d = \DateTime::createFromFormat('!Y-m-d', $value);
        return $d !== false && $d->format('Y-m-d') === $value;
    }

    /** Accept only known status values from query strings. */
    public static function normaliseStatus(?string $status): ?string
    {
        return in_array($status, self::STATUSES, true) ? $status : null;
    }

    public static function isPending(array $record): bool
    {
        return $record['status'] === self::STATUS_PENDING;
    }

    // ------------------------------------------------------------------
    // Queries
    // ------------------------------------------------------------------

    public function listForStaff(int $userId, ?string $search, ?string $status): array
    {
        return $this->records->search($userId, $search, self::normaliseStatus($status));
    }

    public function listAll(?string $search, ?string $status): array
    {
        return $this->records->search(null, $search, self::normaliseStatus($status));
    }

    public function counts(?int $userId = null): array
    {
        return $this->records->countByStatus($userId);
    }

    /** Any record (Admin). */
    public function get(int $id): array
    {
        $record = $this->records->findById($id);
        if ($record === null) {
            throw new RuleViolation('Calibration record not found.', 404);
        }
        return $record;
    }

    /** A record the given Staff user owns. */
    public function getOwned(int $id, int $userId): array
    {
        $record = $this->get($id);
        if ((int) $record['user_id'] !== $userId) {
            throw new RuleViolation('You can only access your own calibration records.', 403);
        }
        return $record;
    }

    /** Owned AND still Pending — required for edit / delete. */
    public function getEditable(int $id, int $userId): array
    {
        $record = $this->getOwned($id, $userId);
        if (!self::isPending($record)) {
            throw new RuleViolation(
                'This record has been ' . strtolower($record['status']) . ' and is now read-only.',
                409
            );
        }
        return $record;
    }

    // ------------------------------------------------------------------
    // Commands
    // ------------------------------------------------------------------

    /**
     * FR2: create a record for a Staff user (status forced to Pending).
     *
     * @return array{id: int|null, data: array, errors: array}
     */
    public function create(int $userId, array $input): array
    {
        $v = $this->validate($input);
        if ($v['errors']) {
            return ['id' => null, 'data' => $v['data'], 'errors' => $v['errors']];
        }
        $id = $this->records->create($userId, $v['data']);
        return ['id' => $id, 'data' => $v['data'], 'errors' => []];
    }

    /**
     * FR4: update an owned Pending record.
     *
     * @return array{data: array, errors: array}
     */
    public function update(int $id, int $userId, array $input): array
    {
        $this->getEditable($id, $userId);

        $v = $this->validate($input);
        if ($v['errors']) {
            return $v;
        }

        if (!$this->records->updatePendingOwnedBy($id, $userId, $v['data'])) {
            // Status changed between the check and the write (e.g. admin just processed it)
            throw new RuleViolation('This record is no longer Pending and cannot be edited.', 409);
        }
        return $v;
    }

    /** FR3: delete an owned Pending record. */
    public function delete(int $id, int $userId): void
    {
        $this->getEditable($id, $userId);

        if (!$this->records->deletePendingOwnedBy($id, $userId)) {
            throw new RuleViolation('This record is no longer Pending and cannot be deleted.', 409);
        }
    }

    /**
     * FR5: approve or reject a Pending record.
     *
     * @param string $decision "approve" | "reject"
     * @return string the new status
     */
    public function process(int $id, string $decision): string
    {
        $map = ['approve' => self::STATUS_APPROVED, 'reject' => self::STATUS_REJECTED];
        if (!isset($map[$decision])) {
            throw new RuleViolation('Unknown action.', 400);
        }

        $record = $this->get($id);
        if (!self::isPending($record)) {
            throw new RuleViolation(
                'This record was already ' . strtolower($record['status']) . ' and cannot be processed again.',
                409
            );
        }

        if (!$this->records->processPending($id, $map[$decision])) {
            throw new RuleViolation('This record has already been processed.', 409);
        }

        return $map[$decision];
    }
}
