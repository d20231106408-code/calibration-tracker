<?php
/** Admin — Review Calibration Record. Variables: $record, $from ('pending'|'all') */
$id = (int) $record['calibration_id'];
$pending = $record['status'] === 'Pending';
$backRoute = $from === 'all' ? 'all-records' : 'pending-records';
$label = $record['equipment_name'] . ' (' . $record['equipment_id'] . ')';
?>
<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="<?= e(url($backRoute)) ?>"><?= $from === 'all' ? 'All Records' : 'Pending Records' ?></a>
    <span aria-hidden="true">/</span>
    <span>Review #<?= $id ?></span>
</nav>

<div class="page-head">
    <div>
        <h1 class="page-title">Review Calibration Record</h1>
        <p class="page-subtitle"><?= e($label) ?></p>
    </div>
    <?= status_badge($record['status']) ?>
</div>

<div class="card detail-card">
    <?php partial('partials/record_details', ['record' => $record]); ?>

    <?php if (!$pending): ?>
        <div class="notice">
            <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3" fill="none" stroke="currentColor" stroke-width="2"/></svg>
            This record has already been <?= e(strtolower($record['status'])) ?>. Decisions are final, so Approve and Reject are disabled.
        </div>
    <?php endif; ?>

    <div class="form-actions form-actions--split">
        <a href="<?= e(url($backRoute)) ?>" class="btn btn--ghost">&larr; Back</a>
        <div class="btn-row">
            <form method="post" action="<?= e(url('review/' . $id . '/reject')) ?>" class="inline-form"
                  data-confirm="Reject <?= e($label) ?>? This decision is final." data-confirm-label="Reject" data-confirm-tone="danger">
                <?= csrf_field() ?>
                <input type="hidden" name="return" value="review">
                <input type="hidden" name="from" value="<?= e($from) ?>">
                <button type="submit" class="btn btn--danger"<?= $pending ? '' : ' disabled aria-disabled="true"' ?>>Reject</button>
            </form>
            <form method="post" action="<?= e(url('review/' . $id . '/approve')) ?>" class="inline-form"
                  data-confirm="Approve <?= e($label) ?>? This decision is final." data-confirm-label="Approve">
                <?= csrf_field() ?>
                <input type="hidden" name="return" value="review">
                <input type="hidden" name="from" value="<?= e($from) ?>">
                <button type="submit" class="btn btn--success"<?= $pending ? '' : ' disabled aria-disabled="true"' ?>>Approve</button>
            </form>
        </div>
    </div>
</div>
