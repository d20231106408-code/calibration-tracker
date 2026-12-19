<?php
/**
 * PRESENTATION LAYER
 * Admin pages: Pending Records, All Records, Review, Approve / Reject (FR5).
 * Every route here is registered as Admin-only in index.php.
 */

declare(strict_types=1);

namespace App\Presentation\Controllers;

use App\BusinessLogic\CalibrationService;
use App\BusinessLogic\RuleViolation;

final class AdminController
{
    /** @var CalibrationService */
    private $service;

    public function __construct()
    {
        $this->service = new CalibrationService();
    }

    /** GET /pending-records */
    public function pending(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));

        view('admin/records', [
            'pageTitle' => 'Pending Calibration Records',
            'listType'  => 'pending',
            'records'   => $this->service->listAll($search, CalibrationService::STATUS_PENDING),
            'counts'    => $this->service->counts(),
            'search'    => $search,
            'status'    => CalibrationService::STATUS_PENDING,
        ]);
    }

    /** GET /all-records */
    public function all(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $status = CalibrationService::normaliseStatus($_GET['status'] ?? null);

        view('admin/records', [
            'pageTitle' => 'All Calibration Records',
            'listType'  => 'all',
            'records'   => $this->service->listAll($search, $status),
            'counts'    => $this->service->counts(),
            'search'    => $search,
            'status'    => $status,
        ]);
    }

    /** GET /review/{id} */
    public function review(int $id): void
    {
        $from = ($_GET['from'] ?? '') === 'all' ? 'all' : 'pending';

        view('admin/review', [
            'pageTitle' => 'Review Calibration Record',
            'record'    => $this->service->get($id),
            'from'      => $from,
        ]);
    }

    /** POST /review/{id}/approve */
    public function approve(int $id): void
    {
        $this->process($id, 'approve');
    }

    /** POST /review/{id}/reject */
    public function reject(int $id): void
    {
        $this->process($id, 'reject');
    }

    private function process(int $id, string $decision): void
    {
        $back = $this->returnRoute($id);

        try {
            $record = $this->service->get($id);
            $newStatus = $this->service->process($id, $decision);
            flash(
                'success',
                sprintf('%s (%s) was %s.', $record['equipment_name'], $record['equipment_id'], strtolower($newStatus))
            );
        } catch (RuleViolation $ex) {
            if ($ex->httpStatus() === 404) {
                throw $ex;
            }
            flash('error', $ex->getMessage());
        }

        redirect($back[0], $back[1]);
    }

    /**
     * Where to go after Approve/Reject. Only whitelisted targets are allowed,
     * so the "return" field cannot be abused as an open redirect.
     *
     * @return array{0: string, 1: array}
     */
    private function returnRoute(int $id): array
    {
        switch ($_POST['return'] ?? '') {
            case 'all':
                return ['all-records', []];
            case 'review':
                return ['review/' . $id, ['from' => ($_POST['from'] ?? '') === 'all' ? 'all' : null]];
            default:
                return ['pending-records', []];
        }
    }
}
