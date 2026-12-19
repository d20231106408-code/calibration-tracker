<?php
/**
 * Admin — Pending Records and All Records (same template).
 * Variables: $listType ('pending'|'all'), $records, $counts, $search, $status
 */
$isPendingList = ($listType === 'pending');
$route = $isPendingList ? 'pending-records' : 'all-records';
$total = array_sum($counts);
$filtered = ($search !== '' || (!$isPendingList && $status !== null));
?>
<div class="page-head">
    <div>
        <h1 class="page-title"><?= $isPendingList ? 'Pending Calibration Records' : 'All Calibration Records' ?></h1>
        <p class="page-subtitle">
            <?= $isPendingList
                ? 'Records waiting for your decision. Approved or rejected records leave this list.'
                : 'Every calibration record submitted by staff, across all statuses.' ?>
        </p>
    </div>
</div>

<div class="stats">
    <a class="stat<?= !$isPendingList && $status === null ? ' is-active' : '' ?>" href="<?= e(url('all-records')) ?>">
        <span class="stat__label">All</span><span class="stat__value"><?= $total ?></span>
    </a>
    <a class="stat stat--pending<?= $isPendingList ? ' is-active' : '' ?>" href="<?= e(url('pending-records')) ?>">
        <span class="stat__label">Pending</span><span class="stat__value"><?= (int) $counts['Pending'] ?></span>
    </a>
    <a class="stat stat--approved<?= !$isPendingList && $status === 'Approved' ? ' is-active' : '' ?>" href="<?= e(url('all-records', ['status' => 'Approved'])) ?>">
        <span class="stat__label">Approved</span><span class="stat__value"><?= (int) $counts['Approved'] ?></span>
    </a>
    <a class="stat stat--rejected<?= !$isPendingList && $status === 'Rejected' ? ' is-active' : '' ?>" href="<?= e(url('all-records', ['status' => 'Rejected'])) ?>">
        <span class="stat__label">Rejected</span><span class="stat__value"><?= (int) $counts['Rejected'] ?></span>
    </a>
</div>

<form method="get" action="<?= e(url($route)) ?>" class="toolbar" role="search">
    <div class="toolbar__search">
        <label for="q" class="sr-only">Search</label>
        <svg class="toolbar__icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2"/><path d="M20 20l-4-4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        <input type="search" id="q" name="q" class="input" value="<?= e($search) ?>" placeholder="Search by equipment name, ID or staff name">
    </div>
    <?php if (!$isPendingList): ?>
        <div class="toolbar__filter">
            <label for="status" class="sr-only">Status</label>
            <select id="status" name="status" class="input select" data-autosubmit>
                <option value="">All statuses</option>
                <?php foreach (['Pending', 'Approved', 'Rejected'] as $s): ?>
                    <option value="<?= $s ?>"<?= $status === $s ? ' selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>
    <button type="submit" class="btn btn--secondary">Search</button>
    <?php if ($filtered): ?>
        <a href="<?= e(url($route)) ?>" class="btn btn--ghost">Clear</a>
    <?php endif; ?>
</form>

<div class="card card--flush">
    <?php if (!$records): ?>
        <div class="empty">
            <?php if ($filtered): ?>
                <p class="empty__title">No records match your search.</p>
                <a href="<?= e(url($route)) ?>" class="btn btn--secondary">Clear filters</a>
            <?php elseif ($isPendingList): ?>
                <p class="empty__title">All caught up.</p>
                <p class="empty__text">There are no calibration records waiting for review.</p>
                <a href="<?= e(url('all-records')) ?>" class="btn btn--secondary">View all records</a>
            <?php else: ?>
                <p class="empty__title">No calibration records have been submitted yet.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <table class="table table--stack">
            <thead>
            <tr>
                <th>Submitted By</th>
                <th>Equipment Name</th>
                <th>Equipment ID</th>
                <th>Cal. Date</th>
                <th>Result</th>
                <th>Status</th>
                <th class="table__actions-head">Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($records as $r): $id = (int) $r['calibration_id']; $label = $r['equipment_name'] . ' (' . $r['equipment_id'] . ')'; ?>
                <tr>
                    <td data-label="Submitted By"><?= e($r['submitted_by']) ?></td>
                    <td data-label="Equipment Name" class="cell-strong"><?= e($r['equipment_name']) ?></td>
                    <td data-label="Equipment ID"><code class="eq-id"><?= e($r['equipment_id']) ?></code></td>
                    <td data-label="Cal. Date" class="cell-num"><?= e(fmt_date($r['calibration_date'])) ?></td>
                    <td data-label="Result"><?= result_badge($r['calibration_result']) ?></td>
                    <td data-label="Status"><?= status_badge($r['status']) ?></td>
                    <td data-label="Actions" class="table__actions">
                        <a href="<?= e(url('review/' . $id, ['from' => $isPendingList ? null : 'all'])) ?>" class="btn btn--ghost btn--sm">View</a>
                        <?php if ($r['status'] === 'Pending'): ?>
                            <form method="post" action="<?= e(url('review/' . $id . '/approve')) ?>" class="inline-form"
                                  data-confirm="Approve <?= e($label) ?>? This decision is final." data-confirm-label="Approve">
                                <?= csrf_field() ?>
                                <input type="hidden" name="return" value="<?= $isPendingList ? 'pending' : 'all' ?>">
                                <button type="submit" class="btn btn--success btn--sm">Approve</button>
                            </form>
                            <form method="post" action="<?= e(url('review/' . $id . '/reject')) ?>" class="inline-form"
                                  data-confirm="Reject <?= e($label) ?>? This decision is final." data-confirm-label="Reject" data-confirm-tone="danger">
                                <?= csrf_field() ?>
                                <input type="hidden" name="return" value="<?= $isPendingList ? 'pending' : 'all' ?>">
                                <button type="submit" class="btn btn--danger btn--sm">Reject</button>
                            </form>
                        <?php else: ?>
                            <span class="readonly-label">Processed</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php if ($records): ?>
    <p class="table-meta">Showing <?= count($records) ?> record<?= count($records) === 1 ? '' : 's' ?>.</p>
<?php endif; ?>
