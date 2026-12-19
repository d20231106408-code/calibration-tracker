<?php
/**
 * Main layout. Variables: $pageTitle, $__template, plus template data.
 */
use App\BusinessLogic\Auth;

$authUser = Auth::user();
$isAuthPage = ($__template === 'auth/login');
$flashes = pull_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($pageTitle ?? '') . ' · ' . config('app.name')) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="<?= $isAuthPage ? 'page-auth' : 'page-app' ?>">

<?php if ($authUser && !$isAuthPage): ?>
    <?php partial('partials/navbar', ['authUser' => $authUser]); ?>
<?php endif; ?>

<main class="<?= $isAuthPage ? '' : 'container' ?>" id="main">
    <?php if ($flashes && !$isAuthPage): ?>
        <div class="flashes">
            <?php foreach ($flashes as $f): ?>
                <div class="alert alert--<?= e($f['type']) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>">
                    <span><?= e($f['message']) ?></span>
                    <button type="button" class="alert__close" aria-label="Dismiss">&times;</button>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php
    if ($isAuthPage) {
        $loginFlashes = $flashes;
    }
    require BASE_PATH . '/views/' . $__template . '.php';
    ?>
</main>

<?php if (!$isAuthPage): ?>
<footer class="footer">
    <div class="container footer__inner">
        <span><?= e(config('app.subtitle')) ?></span>
    </div>
</footer>
<?php endif; ?>

<!-- Shared confirmation dialog (used by Delete / Approve / Reject) -->
<dialog class="modal" id="confirm-dialog" aria-labelledby="confirm-title">
    <form method="dialog" class="modal__body">
        <h2 class="modal__title" id="confirm-title">Please confirm</h2>
        <p class="modal__text" id="confirm-text"></p>
        <div class="modal__actions">
            <button type="submit" value="cancel" class="btn btn--ghost">Cancel</button>
            <button type="submit" value="ok" class="btn btn--primary" id="confirm-ok">Confirm</button>
        </div>
    </form>
</dialog>

<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
