<?php
require __DIR__ . '/includes/functions.php';

$filters = current_filters();
$sort    = (string)($filters['sort'] ?? 'due');
$dir     = (string)($filters['dir'] ?? 'asc');
if (!isset(Task::SORTABLE[$sort])) $sort = 'due';
$dir = $dir === 'desc' ? 'desc' : 'asc';

$tasks      = Task::search($filters, $sort, $dir, false);
$summary    = Stats::summary();
$byStatus   = Stats::byStatus();
$statuses   = Status::all();
$priorities = Priority::all();
$categories = Category::all();

/** Ссылка для сортировки по колонке. */
function sort_link(string $key, string $label, array $filters, string $sort, string $dir): string
{
    $newDir = ($sort === $key && $dir === 'asc') ? 'desc' : 'asc';
    $query  = http_build_query(array_merge($filters, ['sort' => $key, 'dir' => $newDir]));
    $arrow  = $sort === $key ? ($dir === 'asc' ? ' ▲' : ' ▼') : '';
    return '<a class="btn-link" href="index.php?' . e($query) . '">' . e($label) . $arrow . '</a>';
}

function options(array $items, $selected): string
{
    $html = '';
    foreach ($items as $it) {
        $sel = ((string)$it->getId() === (string)$selected) ? ' selected' : '';
        $html .= '<option value="' . (int)$it->getId() . '"' . $sel . '>' . e($it->getLabel()) . '</option>';
    }
    return $html;
}

$pageTitle = 'Dashboard';
$active    = 'dashboard';
require __DIR__ . '/includes/header.php';
?>
<section aria-labelledby="summary-title">
    <h2 id="summary-title" class="sr-only">Summary</h2>
    <div class="summary-cards">
        <div class="summary-card"><h3>Active tasks</h3><div class="count"><?= $summary['active'] ?></div></div>
        <div class="summary-card"><h3>High priority</h3><div class="count high"><?= $summary['high'] ?></div></div>
        <div class="summary-card"><h3>Overdue</h3><div class="count high"><?= $summary['overdue'] ?></div></div>
        <div class="summary-card"><h3>Due in 7 days</h3><div class="count medium"><?= $summary['upcoming'] ?></div></div>
        <div class="summary-card"><h3>Completed today</h3><div class="count low"><?= $summary['completed_today'] ?></div></div>
        <div class="summary-card">
            <h3>Completion rate</h3>
            <div class="count"><?= $summary['rate'] ?>%</div>
            <div class="progress" role="progressbar" aria-valuenow="<?= $summary['rate'] ?>" aria-valuemin="0" aria-valuemax="100">
                <span style="width: <?= $summary['rate'] ?>%"></span>
            </div>
        </div>
    </div>

    <p class="status-line"><strong>Tasks per status:</strong>
        <?php foreach ($byStatus as $s): ?>
            <a class="tag" href="index.php?status=<?= (int)$s['id'] ?>"><?= e($s['label']) ?>: <?= (int)$s['n'] ?></a>
        <?php endforeach; ?>
    </p>
</section>

<form class="filter-controls" method="get" action="index.php" aria-label="Filter tasks">
    <div class="filter-group">
        <label class="filter-label" for="f-q">Search</label>
        <input class="filter-select" type="search" id="f-q" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="Title, description or tag">
    </div>
    <div class="filter-group">
        <label class="filter-label" for="f-priority">Priority</label>
        <select class="filter-select" id="f-priority" name="priority">
            <option value="">All</option><?= options($priorities, $filters['priority'] ?? '') ?>
        </select>
    </div>
    <div class="filter-group">
        <label class="filter-label" for="f-category">Category</label>
        <select class="filter-select" id="f-category" name="category">
            <option value="">All</option><?= options($categories, $filters['category'] ?? '') ?>
        </select>
    </div>
    <div class="filter-group">
        <label class="filter-label" for="f-status">Status</label>
        <select class="filter-select" id="f-status" name="status">
            <option value="">All</option><?= options($statuses, $filters['status'] ?? '') ?>
        </select>
    </div>
    <div class="filter-group">
        <label class="filter-label" for="f-from">Due from</label>
        <input class="filter-select" type="date" id="f-from" name="date_from" value="<?= e($filters['date_from'] ?? '') ?>">
    </div>
    <div class="filter-group">
        <label class="filter-label" for="f-to">Due to</label>
        <input class="filter-select" type="date" id="f-to" name="date_to" value="<?= e($filters['date_to'] ?? '') ?>">
    </div>
    <div class="filter-group">
        <label class="filter-label" for="f-overdue">
            <input type="checkbox" id="f-overdue" name="overdue" value="1" <?= !empty($filters['overdue']) ? 'checked' : '' ?>> Overdue only
        </label>
    </div>
    <input type="hidden" name="sort" value="<?= e($sort) ?>">
    <input type="hidden" name="dir" value="<?= e($dir) ?>">
    <div class="filter-actions">
        <button type="submit" class="btn-filter active"><i class="fas fa-filter" aria-hidden="true"></i> Apply</button>
        <a class="btn-filter" href="index.php?reset=1" style="text-decoration:none">Reset</a>
    </div>
</form>

<section class="task-table-container" aria-labelledby="tasks-title">
    <h2 id="tasks-title">Tasks (<span id="taskCount"><?= count($tasks) ?></span>)</h2>
    <p class="no-print toolbar">
        <a class="btn-filter" href="export.php" style="text-decoration:none">
            <i class="fas fa-file-csv" aria-hidden="true"></i> Export CSV
        </a>
        <button type="button" class="btn-filter" id="btnPrint">
            <i class="fas fa-print" aria-hidden="true"></i> Print
        </button>
    </p>

    <?php if (!$tasks): ?>
        <div class="empty-state">
            <i class="fas fa-clipboard-list" aria-hidden="true"></i>
            <h3>No tasks found</h3>
            <p>Try changing the filters or <a class="btn-link" href="task_form.php">add a new task</a>.</p>
        </div>
    <?php else: ?>
    <table class="task-table" id="taskTable">
        <caption class="sr-only">List of active tasks</caption>
        <thead>
            <tr>
                <th scope="col"><?= sort_link('title', 'Task', $filters, $sort, $dir) ?></th>
                <th scope="col"><?= sort_link('category', 'Category', $filters, $sort, $dir) ?></th>
                <th scope="col"><?= sort_link('priority', 'Priority', $filters, $sort, $dir) ?></th>
                <th scope="col"><?= sort_link('status', 'Status', $filters, $sort, $dir) ?></th>
                <th scope="col"><?= sort_link('due', 'Due date', $filters, $sort, $dir) ?></th>
                <th scope="col"><?= sort_link('completion', 'Progress', $filters, $sort, $dir) ?></th>
                <th scope="col">Tags</th>
                <th scope="col">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($tasks as $t): ?>
            <tr class="<?= $t->idStatus === Status::COMPLETED ? 'task-completed' : '' ?>">
                <td>
                    <strong><?= e($t->title) ?></strong>
                    <?php if ($t->isOverdue()): ?><span class="badge-overdue">Overdue</span><?php endif; ?>
                    <?php if ($t->description): ?><br><small><?= e($t->description) ?></small><?php endif; ?>
                </td>
                <td><?= e($t->categoryLabel) ?></td>
                <td><span class="priority-badge priority-<?= e($t->priorityClass()) ?>"><?= e($t->priorityLabel) ?></span></td>
                <td>
                    <label class="sr-only" for="st-<?= $t->id ?>">Status of <?= e($t->title) ?></label>
                    <select class="status-select" id="st-<?= $t->id ?>" data-id="<?= $t->id ?>">
                        <?php foreach ($statuses as $s): ?>
                            <option value="<?= $s->getId() ?>" <?= $s->getId() === $t->idStatus ? 'selected' : '' ?>><?= e($s->getLabel()) ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td><?= $t->dueDate ? e(fmt_date($t->dueDate)) : '&mdash;' ?></td>
                <td>
                    <div class="progress" role="progressbar" aria-valuenow="<?= $t->completion ?>" aria-valuemin="0" aria-valuemax="100">
                        <span style="width: <?= $t->completion ?>%"></span>
                    </div>
                    <span class="progress-label"><?= $t->completion ?>%</span>
                </td>
                <td><div class="tags-cell"><?php foreach ($t->tags as $tag): ?>
                    <a class="tag" href="index.php?tag=<?= e(urlencode($tag)) ?>"><?= e($tag) ?></a>
                <?php endforeach; ?></div></td>
                <td class="actions-cell"><div class="row-actions">
                    <a class="btn-edit" href="task_form.php?id=<?= $t->id ?>" aria-label="Edit <?= e($t->title) ?>"><i class="fas fa-edit" aria-hidden="true"></i> Edit</a>
                    <form method="post" action="actions/archive_task.php" style="display:inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $t->id ?>">
                        <input type="hidden" name="archive" value="1">
                        <button type="submit" class="btn-archive" aria-label="Archive <?= e($t->title) ?>">Archive</button>
                    </form>
                    <form method="post" action="actions/delete_task.php" style="display:inline" data-confirm="Delete this task permanently?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $t->id ?>">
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