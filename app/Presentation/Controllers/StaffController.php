<?php
/**
 * PRESENTATION LAYER
 * Staff pages: My Records (list), Add, View, Edit, Delete (FR2–FR4).
 * Every route here is registered as Staff-only in index.php.
 */

declare(strict_types=1);

namespace App\Presentation\Controllers;

use App\BusinessLogic\Auth;
use App\BusinessLogic\CalibrationService;
use App\BusinessLogic\RuleViolation;

final class StaffController
{
    /** @var CalibrationService */
    private $service;

    public function __construct()
    {
        $this->service = new CalibrationService();
    }

    /** GET /my-records */
    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $status = CalibrationService::normaliseStatus($_GET['status'] ?? null);

        view('staff/records', [
            'pageTitle' => 'My Calibration Records',
            'records'   => $this->service->listForStaff(Auth::id(), $search, $status),
            'counts'    => $this->service->counts(Auth::id()),
            'search'    => $search,
            'status'    => $status,
        ]);
    }

    /** GET /records/add */
    public function create(): void
    {
        view('staff/form', [
            'pageTitle' => 'Add Calibration Record',
            'mode'      => 'add',
            'record'    => null,
            'data'      => ['equipment_name' => '', 'equipment_id' => '', 'calibration_date' => '', 'calibration_result' => ''],
            'errors'    => [],
        ]);
    }

    /** POST /records/add */
    public function store(): void
    {
        $result = $this->service->create(Auth::id(), $_POST);

        if ($result['errors']) {
            view('staff/form', [
                'pageTitle' => 'Add Calibration Record',
                'mode'      => 'add',
                'record'    => null,
                'data'      => $result['data'],
                'errors'    => $result['errors'],
            ], 422);
        }

        flash('success', 'Calibration record for "' . $result['data']['equipment_name'] . '" was submitted and is now Pending review.');
        redirect('my-records');
    }

    /** GET /records/{id} */
    public function show(int $id): void
    {
        $record = $this->service->getOwned($id, Auth::id());
        view('staff/view', [
            'pageTitle' => 'Calibration Record',
            'record'    => $record,
        ]);
    }

    /** GET /records/{id}/edit */
    public function edit(int $id): void
    {
        try {
            $record = $this->service->getEditable($id, Auth::id());
        } catch (RuleViolation $ex) {
            if ($ex->httpStatus() === 409) {
                flash('error', $ex->getMessage());
                redirect('records/' . $id);
            }
            throw $ex;
        }

        view('staff/form', [
            'pageTitle' => 'Edit Calibration Record',
            'mode'      => 'edit',
            'record'    => $record,
            'data'      => $record,
            'errors'    => [],
        ]);
    }

    /** POST /records/{id}/edit */
    public function update(int $id): void
    {
        try {
            $result = $this->service->update($id, Auth::id(), $_POST);
        } catch (RuleViolation $ex) {
            if ($ex->httpStatus() === 409) {
                flash('error', $ex->getMessage());
                redirect('records/' . $id);
            }
            throw $ex;
        }

        if ($result['errors']) {
            view('staff/form', [
                'pageTitle' => 'Edit Calibration Record',
                'mode'      => 'edit',
                'record'    => $this->service->getOwned($id, Auth::id()),
                'data'      => $result['data'],
                'errors'    => $result['errors'],
            ], 422);
        }

        flash('success', 'Calibration record updated.');
        redirect('my-records');
    }

    /** POST /records/{id}/delete */
    public function destroy(int $id): void
    {
        try {
            $this->service->delete($id, Auth::id());
        } catch (RuleViolation $ex) {
            if ($ex->httpStatus() === 409) {
                flash('error', $ex->getMessage());
                redirect('my-records');
            }
            throw $ex;
        }

        flash('success', 'Calibration record deleted.');
        redirect('my-records');
    }
}
