<?php use TaskTrack\Support\View; ?>
<section class="surface error-page" aria-labelledby="error-title">
    <span class="confirmation-icon tone-pending"><i class="bi bi-exclamation-circle" aria-hidden="true"></i></span>
    <h1 id="error-title"><?= View::escape($heading) ?></h1>
    <p><?= View::escape($message) ?></p>
    <a class="btn btn-primary" href="<?= View::escape(View::url($user === null ? 'login' : 'assignments')) ?>">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> <?= $user === null ? 'Back to login' : 'Back to assignments' ?>
    </a>
</section>
