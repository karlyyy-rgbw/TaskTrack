<?php

use TaskTrack\Models\Assignment;
use TaskTrack\Support\View;
?>
<table class="assignment-table" role="table">
    <caption class="visually-hidden">Assignments sorted by due date</caption>
    <thead role="rowgroup">
        <tr role="row">
            <th scope="col" role="columnheader">Assignment</th>
            <th scope="col" role="columnheader">Subject</th>
            <th scope="col" role="columnheader">Due date <i class="bi bi-arrow-up" aria-hidden="true"></i></th>
            <th scope="col" role="columnheader">Status</th>
            <th scope="col" role="columnheader">Actions</th>
        </tr>
    </thead>
    <tbody role="rowgroup">
        <?php foreach ($assignments as $assignment): ?>
            <?php $identity = ['id' => $assignment['id']]; ?>
            <tr role="row">
                <th class="assignment-title" scope="row" role="rowheader">
                    <a href="<?= View::escape(View::url('assignment', $identity)) ?>"><?= View::escape($assignment['title']) ?></a>
                    <?php if ($assignment['description'] !== null): ?>
                        <span class="assignment-preview"><?= View::escape($assignment['description']) ?></span>
                    <?php endif; ?>
                </th>
                <td class="assignment-subject" role="cell"><span class="card-label" aria-hidden="true">Subject</span><?= View::escape($assignment['subject']) ?></td>
                <td class="assignment-due" role="cell">
                    <span class="card-label" aria-hidden="true">Due date</span>
                    <time datetime="<?= View::escape($assignment['due_date']) ?>"><?= View::escape(View::date($assignment['due_date'])) ?></time>
                    <?php if (Assignment::isOverdue($assignment['due_date'], $assignment['status'], $today)): ?>
                        <span class="overdue-indicator"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> Overdue</span>
                    <?php endif; ?>
                </td>
                <td class="assignment-status" role="cell">
                    <span class="card-label" aria-hidden="true">Status</span>
                    <?php $statusLabel = $assignment['status']; require dirname(__DIR__) . '/partials/status.php'; ?>
                </td>
                <td class="assignment-actions" role="cell">
                    <div class="row-actions">
                        <a class="btn row-action" href="<?= View::escape(View::url('edit', $identity)) ?>" aria-label="Edit <?= View::escape($assignment['title']) ?>"><i class="bi bi-pencil" aria-hidden="true"></i> Edit</a>
                        <a class="btn row-action row-delete" href="<?= View::escape(View::url('delete', $identity)) ?>" aria-label="Delete <?= View::escape($assignment['title']) ?>"><i class="bi bi-trash3" aria-hidden="true"></i> Delete</a>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
