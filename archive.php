<?php
require __DIR__ . '/includes/functions.php';

$q     = trim((string)($_GET['q'] ?? ''));
$tasks = Task::search(['q' => $q], 'created', 'desc', true);

$pageTitle = 'Archive';
$active    = 'archive';
require __DIR__ . '/includes/header.php';
?>
<form class="filter-controls no-print" method="get" action="archive.php" aria-label="Search archive">
    <div class="filter-group">
        <label class="filter-label" for="a-q">Search archive</label>
        <input class="filter-select" type="search" id="a-q" name="q" value="<?= e($q) ?>" placeholder="Title, description or tag">
    </div>
    <div class="filter-actions">
        <button type="submit" class="btn-filter active">Search</button>
        <a class="btn-filter" href="archive.php" style="text-decoration:none">Reset</a>
        <a class="btn-filter" href="export.php?archived=1" style="text-decoration:none">
            <i class="fas fa-file-csv" aria-hidden="true"></i> Export CSV
        </a>
    </div>
</form>

<section class="task-table-container" aria-labelledby="arch-title">
    <h2 id="arch-title">Archived tasks (<?= count($tasks) ?>)</h2>

    <?php if (!$tasks): ?>
        <div class="empty-state">
            <i class="fas fa-archive" aria-hidden="true"></i>
            <h3>No archived tasks</h3>
            <p>Archived tasks will appear here.</p>
        </div>
    <?php else: ?>
    <table class="task-table">
        <caption class="sr-only">List of archived tasks</caption>
        <thead>
            <tr>
                <th scope="col">Task</th>
                <th scope="col">Category</th>
                <th scope="col">Priority</th>
                <th scope="col">Status</th>
                <th scope="col">Due date</th>
                <th scope="col">Tags</th>
                <th scope="col">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($tasks as $t): ?>
            <tr class="task-archived">
                <td><strong><?= e($t->title) ?></strong>
                    <?php if ($t->description): ?><br><small><?= e($t->description) ?></small><?php endif; ?></td>
                <td><?= e($t->categoryLabel) ?></td>
                <td><span class="priority-badge priority-<?= e($t->priorityClass()) ?>"><?= e($t->priorityLabel) ?></span></td>
                <td><?= e($t->statusLabel) ?> (<?= $t->completion ?>%)</td>
                <td><?= $t->dueDate ? e(fmt_date($t->dueDate)) : '&mdash;' ?></td>
                <td><div class="tags-cell"><?php foreach ($t->tags as $tag): ?>
                    <span class="tag"><?= e($tag) ?></span>
                <?php endforeach; ?></div></td>
                <td><div class="row-actions">
                    <form method="post" action="actions/archive_task.php" style="display:inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $t->id ?>">
                        <input type="hidden" name="archive" value="0">
                        <button type="submit" class="btn-submit" style="font-size:.9rem;padding:.5rem 1rem"
                                aria-label="Restore <?= e($t->title) ?>">Restore</button>
                    </form>
                    <form method="post" action="actions/delete_task.php" style="display:inline"
                          data-confirm="Delete this task permanently?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $t->id ?>">
                        <input type="hidden" name="back" value="archive">
                        <button type="submit" class="btn-delete" aria-label="Delete <?= e($t->title) ?>">Delete</button>
                    </form>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
