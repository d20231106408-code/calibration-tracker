<?php
/** Login page. Variables: $email, $errors, $loginFlashes */
$hasError = !empty($errors);
?>
<div class="auth">
    <section class="auth__panel" aria-hidden="true">
        <div class="auth__panel-inner">
            <div class="auth__brand">
                <span class="brand__mark brand__mark--lg">
                    <svg viewBox="0 0 24 24" width="30" height="30"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 12 L17 7" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><circle cx="12" cy="12" r="1.6" fill="currentColor"/><path d="M5.5 15.5h2M16.5 15.5h2M12 4.5v2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                </span>
                <span><?= e(config('app.name')) ?></span>
            </div>
            <h1 class="auth__headline">Every instrument, traceable.</h1>
            <p class="auth__lede">Submit calibration results, track their review status, and keep a clean audit trail for every piece of lab equipment.</p>
            <ul class="auth__points">
                <li><span class="badge badge--pending"><span class="badge__dot"></span>Pending</span> Staff submit results</li>
                <li><span class="badge badge--approved"><span class="badge__dot"></span>Approved</span> Admin verifies</li>
                <li><span class="badge badge--rejected"><span class="badge__dot"></span>Rejected</span> Sent back for recalibration</li>
            </ul>
        </div>
    </section>

    <section class="auth__form-wrap">
        <div class="auth__card">
            <h2 class="auth__title">Sign in</h2>
            <p class="auth__subtitle"><?= e(config('app.subtitle')) ?></p>

            <?php foreach ($loginFlashes ?? [] as $f): ?>
                <div class="alert alert--<?= e($f['type']) ?>" role="status"><span><?= e($f['message']) ?></span></div>
            <?php endforeach; ?>

            <?php if ($hasError): ?>
                <div class="alert alert--error" role="alert">
                    <span>Login failed. Please check the highlighted field.</span>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(url('login')) ?>" class="form" id="login-form" novalidate>
                <?= csrf_field() ?>

                <div class="field<?= isset($errors['email']) ? ' has-error' : '' ?>">
                    <label for="email" class="field__label">Email <span class="req" aria-hidden="true">*</span></label>
                    <input type="email" id="email" name="email" class="input" value="<?= e($email) ?>"
                           autocomplete="username" placeholder="name@university.edu" autofocus
                           aria-describedby="email-error" <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>>
                    <p class="field__error" id="email-error"><?= e($errors['email'] ?? '') ?></p>
                </div>

                <div class="field<?= isset($errors['password']) ? ' has-error' : '' ?>">
                    <label for="password" class="field__label">Password <span class="req" aria-hidden="true">*</span></label>
                    <div class="input-group">
                        <input type="password" id="password" name="password" class="input"
                               autocomplete="current-password" placeholder="Enter your password"
                               aria-describedby="password-error" <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>>
                        <button type="button" class="input-group__btn" data-toggle-password="password" aria-label="Show password">Show</button>
                    </div>
                    <p class="field__error" id="password-error"><?= e($errors['password'] ?? '') ?></p>
                </div>

                <button type="submit" class="btn btn--primary btn--block btn--lg">Login</button>
            </form>


        </div>
    </section>
</div>
