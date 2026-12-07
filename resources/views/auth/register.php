<?php use TaskTrack\Support\View; ?>
<div class="auth-layout">
    <section class="auth-content" aria-labelledby="register-title">
        <div class="auth-form-wrap">
            <h1 id="register-title">Create an account</h1>
            <?php if ($errors !== []): ?>
                <div class="notice notice-error" role="alert" tabindex="-1" data-focus-alert><i class="bi bi-exclamation-circle" aria-hidden="true"></i><span>Check the highlighted fields and try again.</span></div>
            <?php endif; ?>
            <form class="form-stack auth-form" method="post" action="<?= View::escape(View::url('register')) ?>" data-registration-form>
                <?php require dirname(__DIR__) . '/partials/csrf.php'; ?>
                <div>
                    <label class="form-label" for="name">Full name</label>
                    <input class="form-control" id="name" name="name" autocomplete="name" value="<?= View::escape($values['name']) ?>" required<?= View::fieldAttributes('name', $errors) ?>>
                    <?php $field = 'name'; require dirname(__DIR__) . '/partials/field-error.php'; ?>
                </div>
                <div>
                    <label class="form-label" for="email">Email address</label>
                    <input class="form-control" id="email" name="email" type="email" autocomplete="username" value="<?= View::escape($values['email']) ?>" required<?= View::fieldAttributes('email', $errors) ?>>
                    <?php $field = 'email'; require dirname(__DIR__) . '/partials/field-error.php'; ?>
                </div>
                <div>
                    <label class="form-label" for="password">Password</label>
                    <div class="password-control">
                        <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" required<?= View::fieldAttributes('password', $errors, 'password-hint') ?>>
                        <button class="btn password-toggle" type="button" aria-label="Show password" aria-controls="password" aria-pressed="false" data-password-toggle hidden><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>
                    <p class="field-hint" id="password-hint">Use 12 to 128 characters.</p>
                    <?php $field = 'password'; require dirname(__DIR__) . '/partials/field-error.php'; ?>
                </div>
                <div>
                    <label class="form-label" for="confirmation">Confirm password</label>
                    <input class="form-control" id="confirmation" name="confirmation" type="password" autocomplete="new-password" required<?= View::fieldAttributes('confirmation', $errors) ?>>
                    <?php $field = 'confirmation'; require dirname(__DIR__) . '/partials/field-error.php'; ?>
                </div>
                <button class="btn btn-primary auth-submit" type="submit">Create account <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            </form>
            <p class="auth-switch">Already have an account? <a href="<?= View::escape(View::url('login')) ?>">Log in</a></p>
        </div>
    </section>
    <?php require __DIR__ . '/panel.php'; ?>
</div>
