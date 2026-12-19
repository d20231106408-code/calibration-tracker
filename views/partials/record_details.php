<?php /** Read-only details grid. Variables: $record */ ?>
<dl class="details">
    <div class="details__item">
        <dt>Submitted By</dt>
        <dd><?= e($record['submitted_by']) ?> <span class="cell-muted">(<?= e($record['submitter_email']) ?>)</span></dd>
    </div>
    <div class="details__item">
        <dt>Equipment Name</dt>
        <dd><?= e($record['equipment_name']) ?></dd>
    </div>
    <div class="details__item">
        <dt>Equipment ID</dt>
        <dd><code class="eq-id"><?= e($record['equipment_id']) ?></code></dd>
    </div>
    <div class="details__item">
        <dt>Calibration Date</dt>
        <dd><?= e(fmt_date($record['calibration_date'])) ?></dd>
    </div>
    <div class="details__item">
        <dt>Calibration Result</dt>
        <dd><?= result_badge($record['calibration_result']) ?></dd>
    </div>
    <div class="details__item">
        <dt>Submitted On</dt>
        <dd><?= e(fmt_datetime($record['created_at'])) ?></dd>
    </div>
    <div class="details__item">
        <dt>Current Status</dt>
        <dd><?= status_badge($record['status']) ?></dd>
    </div>
</dl>
