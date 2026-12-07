<?php

use TaskTrack\Support\View;

$dashboardActive = $user !== null && in_array($route, ['', 'dashboard'], true);
$assignmentsActive = $user !== null && in_array($route, ['assignments', 'assignment', 'add', 'edit', 'delete'], true);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title><?= View::escape($title) ?> · TaskTrack</title>
    <link rel="stylesheet" href="<?= View::escape(View::asset('vendor/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= View::escape(View::asset('vendor/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= View::escape(View::asset('styles.css')) ?>">
    <script src="<?= View::escape(View::asset('app.js')) ?>" defer></script>
</head>
<body>
<a class="skip-link" href="#main-content">Skip to content</a>
<header class="site-header">
    <div class="shell header-inner">
        <a class="brand" href="<?= View::escape(View::url($user === null ? 'login' : 'dashboard')) ?>">
            <span class="brand-mark" aria-hidden="true"><i class="bi bi-check2-square"></i></span>
            <span>Task<span class="brand-accent">Track</span></span>
        </a>
        <?php if ($user !== null): ?>
            <button type="button" class="btn nav-toggle" aria-expanded="false" aria-controls="site-navigation">
                <i class="bi bi-list" aria-hidden="true"></i> Menu
            </button>
            <nav class="site-nav" id="site-navigation" aria-label="Main navigation">
                <div class="nav-sections">
                    <a class="nav-item-link<?= $dashboardActive ? ' active' : '' ?>" href="<?= View::escape(View::url('dashboard')) ?>"<?= $dashboardActive ? ' aria-current="page"' : '' ?>>
                        <i class="bi bi-grid-1x2" aria-hidden="true"></i> Dashboard
                    </a>
                    <a class="nav-item-link<?= $assignmentsActive ? ' active' : '' ?>" href="<?= View::escape(View::url('assignments')) ?>"<?= $route === 'assignments' ? ' aria-current="page"' : '' ?>>
                        <i class="bi bi-list-task" aria-hidden="true"></i> Assignments
                    </a>
                </div>
                <div class="nav-account">
                    <span class="account-name">
                        <span class="account-avatar" aria-hidden="true"><i class="bi bi-person"></i></span>
                        <span><?= View::escape($user['name']) ?></span>
                    </span>
                    <form method="post" action="<?= View::escape(View::url('logout')) ?>">
                        <?php require __DIR__ . '/partials/csrf.php'; ?>
                        <button type="submit" class="btn logout-button"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Log out</button>
                    </form>
                </div>
            </nav>
        <?php endif; ?>
    </div>
</header>
<main id="main-content" class="shell app-main<?= $user === null ? ' app-main-guest' : '' ?>" tabindex="-1">
    <?php if ($flash !== null && $user !== null): ?>
        <?php require __DIR__ . '/partials/flash.php'; ?>
    <?php endif; ?>
    <?php require $bodyView; ?>
</main>
</body>
</html>
