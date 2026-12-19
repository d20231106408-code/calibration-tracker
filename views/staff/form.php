<?php
/**
 * Staff — Add / Edit Calibration Record.
 * Variables: $mode ('add'|'edit'), $record (edit only), $data, $errors
 */
$isEdit = ($mode === 'edit');
$action = $isEdit ? url('records/' . (int) $record['calibration_id'] . '/edit') : url('records/add');
$labels = [
    'equipment_name'     => 'Equipment Name',
    'equipment_id'       => 'Equipment ID',
    'calibration_date'   => 'Calibration Date',
    'calibration_result' => 'Calibration Result',
];
?>
<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="<?= e(url('my-records')) ?>">My Records</a>
    <span aria-hidden="true">/</span>
    <span><?= $isEdit ? 'Edit Record' : 'Add Record' ?></span>
</nav>

<div class="page-head">
    <div>
        <h1 class="page-title"><?= $isEdit ? 'Edit Calibration Record' : 'Add Calibration Record' ?></h1>
        <p class="page-subtitle">
            <?= $isEdit
                ? 'You can change this record while it is still Pending review.'
                : 'Fill in the calibration details. The record is sent to an administrator for review.' ?>
        </p>
    </div>
</div>

<div class="card form-card">
    <?php if ($errors): ?>
        <div class="alert alert--error" role="alert" id="form-errors">
            <div>
                <strong>Please fix the following before saving:</strong>
                <ul class="alert__list">
                    <?php foreach ($errors as $field => $msg): ?>
                        <li><a href="#<?= e($field) ?>"><?= e($msg) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e($action) ?>" class="form" id="record-form" novalidate>
        <?= csrf_field() ?>


        <div class="form-grid">
            <div class="field<?= isset($errors['equipment_name']) ? ' has-error' : '' ?>">
                <label for="equipment_name" class="field__label"><?= $labels['equipment_name'] ?> <span class="req" aria-hidden="true">*</span></label>
                <input type="text" id="equipment_name" name="equipment_name" class="input" maxlength="100"
                       value="<?= e($data['equipment_name']) ?>" placeholder="e.g. Digital Multimeter" required
                       <?= isset($errors['equipment_name']) ? 'aria-invalid="true"' : '' ?>>
                <p class="field__error"><?= e($errors['equipment_name'] ?? '') ?></p>
            </div>

            <div class="field<?= isset($errors['equipment_id']) ? ' has-error' : '' ?>">
                <label for="equipment_id" class="field__label"><?= $labels['equipment_id'] ?> <span class="req" aria-hidden="true">*</span></label>
                <input type="text" id="equipment_id" name="equipment_id" class="input input--mono" maxlength="50"
                       value="<?= e($data['equipment_id']) ?>" placeholder="e.g. EQ-0012" required
                       <?= isset($errors['equipment_id']) ? 'aria-invalid="true"' : '' ?>>
                <p class="field__error"><?= e($errors['equipment_id'] ?? '') ?></p>
            </div>

            <div class="field<?= isset($errors['calibration_date']) ? ' has-error' : '' ?>">
                <label for="calibration_date" class="field__label"><?= $labels['calibration_date'] ?> <span class="req" aria-hidden="true">*</span></label>
                <input type="date" id="calibration_date" name="calibration_date" class="input"
                       value="<?= e($data['calibration_date']) ?>" required
                       <?= isset($errors['calibration_date']) ? 'aria-invalid="true"' : '' ?>>
                <p class="field__error"><?= e($errors['calibration_date'] ?? '') ?></p>
            </div>

            <div class="field<?= isset($errors['calibration_result']) ? ' has-error' : '' ?>">
                <label for="calibration_result" class="field__label"><?= $labels['calibration_result'] ?> <span class="req" aria-hidden="true">*</span></label>
                <select id="calibration_result" name="calibration_result" class="input select" required
                        <?= isset($errors['calibration_result']) ? 'aria-invalid="true"' : '' ?>>
                    <option value="">-- Select result --</option>
                    <?php foreach (['Pass', 'Fail'] as $opt): ?>
                        <option value="<?= $opt ?>"<?= $data['calibration_result'] === $opt ? ' selected' : '' ?>><?= $opt ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="field__error"><?= e($errors['calibration_result'] ?? '') ?></p>
            </div>
        </div>

        <p class="form-note"><span class="req">*</span> Required field</p>

        <div class="form-actions">
            <a href="<?= e(url('my-records')) ?>" class="btn btn--ghost">Cancel</a>
            <button type="submit" class="btn btn--primary"><?= $isEdit ? 'Save Changes' : 'Save Record' ?></button>
        </div>
    </form>
</div>
