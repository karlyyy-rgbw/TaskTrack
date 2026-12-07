<?php

use TaskTrack\Support\View;

$statusTone = match ($statusLabel) {
    'In Progress' => 'progressing',
    'Completed' => 'complete',
    default => 'pending',
};
?>
<span class="status-pill tone-<?= View::escape($statusTone) ?>"><span class="status-dot" aria-hidden="true"></span><?= View::escape($statusLabel) ?></span>
