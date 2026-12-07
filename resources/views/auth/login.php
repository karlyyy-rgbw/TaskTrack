<?php use TaskTrack\Support\View; ?>
<div class="auth-layout">
    <section class="auth-content" aria-labelledby="login-title">
        <div class="auth-form-wrap">
            <h1 id="login-title">Log in to TaskTrack</h1>
            <?php if ($flash !== null): ?>
                <?php require dirname(__DIR__) . '/partials/flash.php'; ?>
            <?php endif; ?>
            <?php if ($loginError !== null): ?>
                <div class="notice notice-error" role="alert" tabindex="-1" data-focus-alert><i class="bi bi-exclamation-circle" aria-hidden="true"></i><span><?= View::escape($loginError) ?></span></div>
            <?php endif; ?>
            <form class="form-stack auth-form" method="post" action="<?= View::escape(View::url('login')) ?>">
                <?php require dirname(__DIR__) . '/partials/csrf.php'; ?>
                <div>
                    <label class="form-label" for="email">Email address</label>
                    <input class="form-control" id="email" name="email" type="email" autocomplete="username" value="<?= View::escape($email) ?>" required>
                </div>
                <div>
                    <label class="form-label" for="password">Password</label>
                    <div class="password-control">
                        <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
                        <button class="btn password-toggle" type="button" aria-label="Show password" aria-controls="password" aria-pressed="false" data-password-toggle hidden><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>
                </div>
                <button class="btn btn-primary auth-submit" type="submit">Log in <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            </form>
            <p class="auth-switch">New to TaskTrack? <a href="<?= View::escape(View::url('register')) ?>">Create an account</a></p>
        </div>
    </section>
    <?php require __DIR__ . '/panel.php'; ?>
</div>
