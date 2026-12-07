<?php

use TaskTrack\Models\Assignment;
use TaskTrack\Support\View;

$listRoute = $dashboard ? 'dashboard' : 'assignments';
$hasFilters = $filters['subject'] !== '' || $filters['status'] !== '';
$pageFilters = array_filter($filters, static fn (string $value): bool => $value !== '');
if ($filters['subject'] !== '' && !in_array($filters['subject'], $subjects, true)) {
    $subjects[] = $filters['subject'];
}
?>
<?php if ($dashboard): ?>
    <section class="dashboard-hero" aria-labelledby="dashboard-title">
        <div class="hero-copy">
            <p class="hero-date"><i class="bi bi-calendar3" aria-hidden="true"></i> <time datetime="<?= View::escape($today) ?>"><?= View::escape(View::date($today, 'l, F j')) ?></time></p>
            <h1 id="dashboard-title">Dashboard</h1>
            <p>Keep your assignments and deadlines in view.</p>
        </div>
        <a class="btn hero-action" href="<?= View::escape(View::url('add')) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add assignment</a>
    </section>
    <?php require __DIR__ . '/summary.php'; ?>
<?php else: ?>
    <div class="page-heading">
        <div>
            <h1>Assignments</h1>
            <p>Review your work in deadline order.</p>
        </div>
        <a class="btn btn-primary" href="<?= View::escape(View::url('add')) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add assignment</a>
    </div>
<?php endif; ?>

<section class="surface list-panel" aria-label="Assignment list">
    <div class="list-top">
        <?php if ($dashboard): ?><h2>Assignments</h2><?php endif; ?>
        <form method="get" action="<?= View::escape(View::basePath()) ?>/index.php" class="filter-form" aria-label="Filter assignments">
            <input type="hidden" name="page" value="<?= View::escape($listRoute) ?>">
            <div class="filter-field">
                <label class="form-label" for="filter-subject">Subject</label>
                <select class="form-select" id="filter-subject" name="subject">
                    <option value="">All subjects</option>
                    <?php foreach ($subjects as $subject): ?>
                        <option value="<?= View::escape($subject) ?>"<?= $filters['subject'] === $subject ? ' selected' : '' ?>><?= View::escape($subject) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-field">
                <label class="form-label" for="filter-status">Status</label>
                <select class="form-select" id="filter-status" name="status">
                    <option value="">All statuses</option>
                    <?php foreach (Assignment::STATUSES as $option): ?>
                        <option value="<?= View::escape($option) ?>"<?= $filters['status'] === $option ? ' selected' : '' ?>><?= View::escape($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-actions">
                <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Apply filters</button>
                <?php if ($hasFilters): ?><a class="btn btn-link" href="<?= View::escape(View::url($listRoute)) ?>">Clear filters</a><?php endif; ?>
            </div>
        </form>
    </div>
    <?php if ($assignments === []): ?>
        <div class="empty-state">
            <span class="empty-icon"><i class="bi <?= $hasFilters ? 'bi-funnel' : 'bi-clipboard2-check' ?>" aria-hidden="true"></i></span>
            <h2><?= $hasFilters ? 'No matching assignments' : 'No assignments yet' ?></h2>
            <p><?= $hasFilters ? 'Try a different subject or status to see more results.' : 'Add your first assignment to start tracking deadlines.' ?></p>
            <?php if ($hasFilters): ?>
                <a class="btn btn-outline-secondary" href="<?= View::escape(View::url($listRoute)) ?>">Clear filters</a>
            <?php else: ?>
                <a class="btn btn-primary" href="<?= View::escape(View::url('add')) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add your first assignment</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <?php require __DIR__ . '/table.php'; ?>
        <div class="list-footer">
            <p class="result-count">Showing <?= number_format($offset + 1) ?>–<?= number_format($offset + count($assignments)) ?> of <?= number_format($total) ?></p>
            <?php if ($lastPage > 1): ?>
                <nav class="pager" aria-label="Assignment pages">
                    <?php if ($page > 1): ?>
                        <a class="btn btn-outline-secondary" aria-label="Previous page" href="<?= View::escape(View::url($listRoute, $pageFilters + ['p' => $page - 1])) ?>"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>
                    <?php endif; ?>
                    <span>Page <?= number_format($page) ?> of <?= number_format($lastPage) ?></span>
                    <?php if ($page < $lastPage): ?>
                        <a class="btn btn-outline-secondary" aria-label="Next page" href="<?= View::escape(View::url($listRoute, $pageFilters + ['p' => $page + 1])) ?>"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
