<?php

use TaskTrack\Models\Assignment;
use TaskTrack\Support\View;

$formRoute = $id === null ? View::url('add') : View::url('edit', ['id' => $id]);
?>
<div class="narrow-page">
    <?php require __DIR__ . '/back-link.php'; ?>
    <section class="surface form-panel" aria-labelledby="form-title">
        <h1 id="form-title"><?= View::escape($title) ?></h1>
        <p class="form-intro">Fields marked with an asterisk are required.</p>
        <?php if ($errors !== []): ?>
            <div class="notice notice-error" role="alert" tabindex="-1" data-focus-alert><i class="bi bi-exclamation-circle" aria-hidden="true"></i><span>Check the highlighted fields and try again.</span></div>
        <?php endif; ?>
        <form class="form-stack" method="post" action="<?= View::escape($formRoute) ?>">
            <?php require dirname(__DIR__) . '/partials/csrf.php'; ?>
            <div>
                <label class="form-label" for="title">Title <span class="required-mark" aria-hidden="true">*</span></label>
                <input class="form-control" id="title" name="title" value="<?= View::escape($values['title']) ?>" required<?= View::fieldAttributes('title', $errors) ?>>
                <?php $field = 'title'; require dirname(__DIR__) . '/partials/field-error.php'; ?>
            </div>
            <div>
                <label class="form-label" for="subject">Subject <span class="required-mark" aria-hidden="true">*</span></label>
                <input class="form-control" id="subject" name="subject" value="<?= View::escape($values['subject']) ?>" required<?= View::fieldAttributes('subject', $errors) ?>>
                <?php $field = 'subject'; require dirname(__DIR__) . '/partials/field-error.php'; ?>
            </div>
            <div class="form-pair">
                <div>
                    <label class="form-label" for="due_date">Due date <span class="required-mark" aria-hidden="true">*</span></label>
                    <input class="form-control" id="due_date" name="due_date" type="date" min="1000-01-01" max="9999-12-31" value="<?= View::escape($values['due_date']) ?>" required<?= View::fieldAttributes('due_date', $errors) ?>>
                    <?php $field = 'due_date'; require dirname(__DIR__) . '/partials/field-error.php'; ?>
                </div>
                <div>
                    <label class="form-label" for="status">Status <span class="required-mark" aria-hidden="true">*</span></label>
                    <select class="form-select" id="status" name="status" required<?= View::fieldAttributes('status', $errors) ?>>
                        <option value=""<?= in_array($values['status'], Assignment::STATUSES, true) ? '' : ' selected' ?>>Choose a status</option>
                        <?php foreach (Assignment::STATUSES as $option): ?>
                            <option value="<?= View::escape($option) ?>"<?= $option === $values['status'] ? ' selected' : '' ?>><?= View::escape($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php $field = 'status'; require dirname(__DIR__) . '/partials/field-error.php'; ?>
                </div>
            </div>
            <div>
                <label class="form-label" for="description">Description <span class="optional-label">(optional)</span></label>
                <textarea class="form-control" id="description" name="description" rows="5"<?= View::fieldAttributes('description', $errors, 'description-hint') ?>><?= View::escape($values['description']) ?></textarea>
                <p class="field-hint" id="description-hint">Up to 2,000 characters.</p>
                <?php $field = 'description'; require dirname(__DIR__) . '/partials/field-error.php'; ?>
            </div>
            <div class="form-actions">
                <a class="btn btn-outline-secondary" href="<?= View::escape(View::url('assignments')) ?>">Cancel</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check2" aria-hidden="true"></i> <?= $id === null ? 'Save assignment' : 'Save changes' ?></button>
            </div>
        </form>
    </section>
</div>
