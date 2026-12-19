<?php
/** Staff — view one of their own records. Variables: $record */
$id = (int) $record['calibration_id'];
$pending = $record['status'] === 'Pending';
?>
<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="<?= e(url('my-records')) ?>">My Records</a>
    <span aria-hidden="true">/</span>
    <span><?= e($record['equipment_id']) ?></span>
</nav>

<div class="page-head">
    <div>
        <h1 class="page-title"><?= e($record['equipment_name']) ?></h1>
        <p class="page-subtitle">Calibration record #<?= $id ?></p>
    </div>
    <?= status_badge($record['status']) ?>
</div>

<div class="card detail-card">
    <?php partial('partials/record_details', ['record' => $record]); ?>

    <?php if (!$pending): ?>
        <div class="notice">
            <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3" fill="none" stroke="currentColor" stroke-width="2"/></svg>
            This record has been <?= e(strtolower($record['status'])) ?> by an administrator and is now read-only.
        </div>
    <?php endif; ?>

    <div class="form-actions form-actions--split">
        <a href="<?= e(url('my-records')) ?>" class="btn btn--ghost">&larr; Back</a>
        <?php if ($pending): ?>
            <div class="btn-row">
                <form method="post" action="<?= e(url('records/' . $id . '/delete')) ?>" class="inline-form"
                      data-confirm="Delete the record for &quot;<?= e($record['equipment_name']) ?> (<?= e($record['equipment_id']) ?>)&quot;? This cannot be undone."
                      data-confirm-label="Delete" data-confirm-tone="danger">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn--danger-ghost">Delete</button>
                </form>
                <a href="<?= e(url('records/' . $id . '/edit')) ?>" class="btn btn--primary">Edit</a>
            </div>
        <?php endif; ?>
    </div>
</div>
