<?php
/** Top navigation bar. Links depend on the logged-in user's role. */
$route = current_route();
$isAdmin = $authUser['role'] === 'Admin';

if ($isAdmin) {
    $isReview = strpos($route, 'review/') === 0;
    $fromAll = ($_GET['from'] ?? '') === 'all';
    $links = [
        ['Pending Records', 'pending-records', $route === 'pending-records' || ($isReview && !$fromAll)],
        ['All Records',     'all-records',     $route === 'all-records' || ($isReview && $fromAll)],
    ];
} else {
    $links = [
        ['My Records', 'my-records',  $route === 'my-records' || (strpos($route, 'records/') === 0 && $route !== 'records/add')],
        ['Add Record', 'records/add', $route === 'records/add'],
    ];
}
?>
<header class="navbar">
    <div class="container navbar__inner">
        <a class="brand" href="<?= e(url($isAdmin ? 'pending-records' : 'my-records')) ?>">
            <span class="brand__mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 12 L17 7" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><circle cx="12" cy="12" r="1.6" fill="currentColor"/><path d="M5.5 15.5h2M16.5 15.5h2M12 4.5v2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
            </span>
            <span class="brand__name"><?= e(config('app.name')) ?></span>
        </a>

        <nav class="navbar__links" aria-label="Main">
            <?php foreach ($links as [$label, $target, $active]): ?>
                <a href="<?= e(url($target)) ?>" class="navbar__link<?= $active ? ' is-active' : '' ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="navbar__user">
            <span class="navbar__name"><?= e($authUser['name']) ?></span>
            <span class="role-badge role-badge--<?= e(strtolower($authUser['role'])) ?>"><?= e($authUser['role']) ?></span>
            <form method="post" action="<?= e(url('logout')) ?>" class="inline-form">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--ghost btn--sm">Logout</button>
            </form>
        </div>
    </div>
</header>
