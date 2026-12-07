<?php use TaskTrack\Support\View; ?>
<div class="narrow-page narrow-small">
    <?php require __DIR__ . '/back-link.php'; ?>
    <section class="surface form-panel" aria-labelledby="delete-title">
        <span class="confirmation-icon tone-overdue"><i class="bi bi-trash3" aria-hidden="true"></i></span>
        <h1 id="delete-title">Delete assignment?</h1>
        <p class="confirmation-copy">This will permanently delete <strong><?= View::escape($assignment['title']) ?></strong>.</p>
        <form class="form-actions" method="post" action="<?= View::escape(View::url('delete', ['id' => $assignment['id']])) ?>">
            <?php require dirname(__DIR__) . '/partials/csrf.php'; ?>
            <a class="btn btn-outline-secondary" href="<?= View::escape(View::url('assignments')) ?>">Cancel</a>
            <button class="btn btn-danger" type="submit">Delete assignment</button>
        </form>
    </section>
</div>
