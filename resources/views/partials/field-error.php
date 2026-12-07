<?php use TaskTrack\Support\View; ?>
<?php if (isset($errors[$field])): ?>
    <p class="field-error" id="<?= View::escape($field) ?>-error"><?= View::escape($errors[$field]) ?></p>
<?php endif; ?>
