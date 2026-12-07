<?php

use TaskTrack\Models\Assignment;
use TaskTrack\Support\View;
?>
<div class="narrow-page">
    <?php require __DIR__ . '/back-link.php'; ?>
    <article class="surface form-panel assignment-detail">
        <h1><?= View::escape($assignment['title']) ?></h1>
        <dl class="detail-fields">
            <div><dt>Subject</dt><dd><?= View::escape($assignment['subject']) ?></dd></div>
            <div>
                <dt>Due date</dt>
                <dd><time datetime="<?= View::escape($assignment['due_date']) ?>"><?= View::escape(View::date($assignment['due_date'])) ?></time>
                    <?php if (Assignment::isOverdue($assignment['due_date'], $assignment['status'], $today)): ?>
                        <span class="overdue-indicator"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> Overdue</span>
                    <?php endif; ?>
                </dd>
            </div>
            <div><dt>Status</dt><dd><?php $statusLabel = $assignment['status']; require dirname(__DIR__) . '/partials/status.php'; ?></dd></div>
        </dl>
        <?php if ($assignment['description'] !== null): ?>
            <h2 class="description-title">Description</h2>
            <p class="description-text"><?= View::escape($assignment['description']) ?></p>
        <?php endif; ?>
        <div class="form-actions">
            <a class="btn btn-outline-danger" href="<?= View::escape(View::url('delete', ['id' => $assignment['id']])) ?>"><i class="bi bi-trash3" aria-hidden="true"></i> Delete</a>
            <a class="btn btn-primary" href="<?= View::escape(View::url('edit', ['id' => $assignment['id']])) ?>"><i class="bi bi-pencil" aria-hidden="true"></i> Edit assignment</a>
        </div>
    </article>
</div>
