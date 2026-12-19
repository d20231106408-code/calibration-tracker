<?php
/**
 * Staff — My Calibration Records.
 * Variables: $records, $counts, $search, $status
 */
$total = array_sum($counts);
$filtered = ($search !== '' || $status !== null);
?>
<div class="page-head">
    <div>
        <h1 class="page-title">My Calibration Records</h1>
        <p class="page-subtitle">Records you have submitted. Pending records can still be edited or deleted.</p>
    </div>
    <a href="<?= e(url('records/add')) ?>" class="btn btn--primary">+ Add New Record</a>
</div>

<div class="stats">
    <a class="stat<?= $status === null ? ' is-active' : '' ?>" href="<?= e(url('my-records', ['q' => $search])) ?>">
        <span class="stat__label">All</span><span class="stat__value"><?= $total ?></span>
    </a>
    <?php foreach (['Pending', 'Approved', 'Rejected'] as $s): ?>
        <a class="stat stat--<?= strtolower($s) ?><?= $status === $s ? ' is-active' : '' ?>" href="<?= e(url('my-records', ['status' => $s, 'q' => $search])) ?>">
            <span class="stat__label"><?= $s ?></span><span class="stat__value"><?= (int) $counts[$s] ?></span>
        </a>
    <?php endforeach; ?>
</div>

<form method="get" action="<?= e(url('my-records')) ?>" class="toolbar" role="search">
    <div class="toolbar__search">
        <label for="q" class="sr-only">Search by equipment name or ID</label>
        <svg class="toolbar__icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2"/><path d="M20 20l-4-4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        <input type="search" id="q" name="q" class="input" value="<?= e($search) ?>" placeholder="Search by equipment name or ID">
    </div>
    <div class="toolbar__filter">
        <label for="status" class="sr-only">Status</label>
        <select id="status" name="status" class="input select" data-autosubmit>
            <option value="">All statuses</option>
            <?php foreach (['Pending', 'Approved', 'Rejected'] as $s): ?>
                <option value="<?= $s ?>"<?= $status === $s ? ' selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn btn--secondary">Search</button>
    <?php if ($filtered): ?>
        <a href="<?= e(url('my-records')) ?>" class="btn btn--ghost">Clear</a>
    <?php endif; ?>
</form>

<div class="card card--flush">
    <?php if (!$records): ?>
        <div class="empty">
            <?php if ($filtered): ?>
                <p class="empty__title">No records match your search.</p>
                <p class="empty__text">Try a different keyword or status.</p>
                <a href="<?= e(url('my-records')) ?>" class="btn btn--secondary">Clear filters</a>
            <?php else: ?>
                <p class="empty__title">You have not submitted any calibration records yet.</p>
                <p class="empty__text">Add your first record to send it for review.</p>
                <a href="<?= e(url('records/add')) ?>" class="btn btn--primary">+ Add New Record</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <table class="table table--stack">
            <thead>
            <tr>
                <th>Equipment Name</th>
                <th>Equipment ID</th>
                <th>Cal. Date</th>
                <th>Result</th>
                <th>Status</th>
                <th>Submitted On</th>
                <th class="table__actions-head">Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($records as $r): $id = (int) $r['calibration_id']; ?>
                <tr>
                    <td data-label="Equipment Name" class="cell-strong"><?= e($r['equipment_name']) ?></td>
                    <td data-label="Equipment ID"><code class="eq-id"><?= e($r['equipment_id']) ?></code></td>
                    <td data-label="Cal. Date" class="cell-num"><?= e(fmt_date($r['calibration_date'])) ?></td>
                    <td data-label="Result"><?= result_badge($r['calibration_result']) ?></td>
                    <td data-label="Status"><?= status_badge($r['status']) ?></td>
                    <td data-label="Submitted On" class="cell-muted cell-num"><?= e(fmt_date($r['created_at'])) ?></td>
                    <td data-label="Actions" class="table__actions">
                        <a href="<?= e(url('records/' . $id)) ?>" class="btn btn--ghost btn--sm">View</a>
                        <?php if ($r['status'] === 'Pending'): ?>
                            <a href="<?= e(url('records/' . $id . '/edit')) ?>" class="btn btn--secondary btn--sm">Edit</a>
                            <form method="post" action="<?= e(url('records/' . $id . '/delete')) ?>" class="inline-form"
                                  data-confirm="Delete the record for &quot;<?= e($r['equipment_name']) ?> (<?= e($r['equipment_id']) ?>)&quot;? This cannot be undone."
                                  data-confirm-label="Delete" data-confirm-tone="danger">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn--danger-ghost btn--sm">Delete</button>
                            </form>
                        <?php else: ?>
                            <span class="readonly-label" title="Approved or rejected records cannot be changed">
                                <svg viewBox="0 0 24 24" width="13" height="13" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3" fill="none" stroke="currentColor" stroke-width="2"/></svg>
                                Read-only (processed)
                            </span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php if ($records): ?>
    <p class="table-meta">Showing <?= count($records) ?> of <?= $total ?> record<?= $total === 1 ? '' : 's' ?>.</p>
<?php endif; ?>
