<?php

use TaskTrack\Support\View;

$metrics = [
    'pending' => ['Pending', 'pending', 'bi-clock'],
    'in_progress' => ['In Progress', 'progressing', 'bi-circle-half'],
    'completed' => ['Completed', 'complete', 'bi-check2-circle'],
    'overdue' => ['Overdue', 'overdue', 'bi-exclamation-circle'],
];
?>
<section class="summary-section" aria-label="Assignment status totals">
    <dl class="summary-grid">
        <?php foreach ($metrics as $key => [$label, $tone, $icon]): ?>
            <div class="summary-card surface" data-metric="<?= View::escape($key) ?>">
                <dt><span class="summary-icon tone-<?= View::escape($tone) ?>"><i class="bi <?= View::escape($icon) ?>" aria-hidden="true"></i></span><?= View::escape($label) ?></dt>
                <dd><?= number_format($summary[$key]) ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>
    <p class="summary-note"><i class="bi bi-info-circle" aria-hidden="true"></i> Overdue assignments also count toward Pending or In Progress.</p>
</section>
