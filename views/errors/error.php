<?php
/** Generic error page. Variables: $code, $heading, $message */
use App\BusinessLogic\Auth;

$homeRoute = Auth::check() ? Auth::homeRoute() : 'login';
$homeLabel = Auth::check() ? 'Go to my dashboard' : 'Go to login';
?>
<div class="error-page">
    <p class="error-page__code"><?= (int) $code ?></p>
    <h1 class="error-page__title"><?= e($heading) ?></h1>
    <p class="error-page__text"><?= e($message) ?></p>
    <a href="<?= e(url($homeRoute)) ?>" class="btn btn--primary"><?= $homeLabel ?></a>
</div>
