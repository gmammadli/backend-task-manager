<?php
require __DIR__ . '/includes/functions.php';

$f = array_intersect_key($_GET, array_flip(['date_from', 'date_to', 'category', 'priority', 'status']));

function opts(array $items, $selected): string
{
    $html = '';
    foreach ($items as $it) {
        $sel = ((string)$it->getId() === (string)$selected) ? ' selected' : '';
        $html .= '<option value="' . (int)$it->getId() . '"' . $sel . '>' . e($it->getLabel()) . '</option>';
    }
    return $html;
}

$pageTitle    = 'Statistics';
$active       = 'statistics';
$extraScripts = ['https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js', 'assets/js/stats.js'];
require __DIR__ . '/includes/header.php';
?>
<form class="filter-controls no-print" method="get" action="statistics.php" id="statsFilters" aria-label="Statistics filters">
    <div class="filter-group">
        <label class="filter-label" for="s-from">Created from</label>
        <input class="filter-select" type="date" id="s-from" name="date_from" value="<?= e($f['date_from'] ?? '') ?>">
    </div>
    <div class="filter-group">
        <label class="filter-label" for="s-to">Created to</label>
        <input class="filter-select" type="date" id="s-to" name="date_to" value="<?= e($f['date_to'] ?? '') ?>">
    </div>
    <div class="filter-group">
        <label class="filter-label" for="s-category">Category</label>
        <select class="filter-select" id="s-category" name="category">
            <option value="">All</option><?= opts(Category::all(), $f['category'] ?? '') ?>
        </select>
    </div>
    <div class="filter-group">
        <label class="filter-label" for="s-priority">Priority</label>
        <select class="filter-select" id="s-priority" name="priority">
            <option value="">All</option><?= opts(Priority::all(), $f['priority'] ?? '') ?>
        </select>
    </div>
    <div class="filter-group">
        <label class="filter-label" for="s-status">Status</label>
        <select class="filter-select" id="s-status" name="status">
            <option value="">All</option><?= opts(Status::all(), $f['status'] ?? '') ?>
        </select>
    </div>
    <div class="filter-actions">
        <button type="submit" class="btn-filter active"><i class="fas fa-filter" aria-hidden="true"></i> Apply</button>
        <a class="btn-filter" href="statistics.php" style="text-decoration:none">Reset</a>
        <button type="button" class="btn-filter" id="btnPrint"><i class="fas fa-print" aria-hidden="true"></i> Print</button>
    </div>
</form>

<p id="statsError" class="flash flash-error" role="alert" hidden></p>

<section aria-labelledby="kpi-title">
    <h2 id="kpi-title" class="sr-only">Key indicators</h2>
    <div class="summary-cards">
        <div class="summary-card"><h3>Tasks</h3><div class="count" id="kpi-total">0</div></div>
        <div class="summary-card"><h3>Completed</h3><div class="count low" id="kpi-completed">0</div></div>
        <div class="summary-card"><h3>Overdue</h3><div class="count high" id="kpi-overdue">0</div></div>
        <div class="summary-card"><h3>Average progress</h3><div class="count" id="kpi-avg">0%</div></div>
        <div class="summary-card">
            <h3>Completion rate</h3>
            <div class="count" id="kpi-rate">0%</div>
            <div class="progress" role="progressbar" id="kpi-bar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
                <span style="width: 0%"></span>
            </div>
        </div>
    </div>
</section>

<section class="chart-grid" aria-labelledby="charts-title">
    <h2 id="charts-title" class="sr-only">Charts</h2>
    <figure class="chart-card">
        <figcaption>Tasks by status</figcaption>
        <div class="chart-box"><canvas id="chartStatus" role="img" aria-label="Tasks by status"></canvas></div>
        <p class="sr-only" id="txtStatus"></p>
    </figure>
    <figure class="chart-card">
        <figcaption>Tasks by priority</figcaption>
        <div class="chart-box"><canvas id="chartPriority" role="img" aria-label="Tasks by priority"></canvas></div>
        <p class="sr-only" id="txtPriority"></p>
    </figure>
    <figure class="chart-card">
        <figcaption>Tasks by category</figcaption>
        <div class="chart-box"><canvas id="chartCategory" role="img" aria-label="Tasks by category"></canvas></div>
        <p class="sr-only" id="txtCategory"></p>
    </figure>
    <figure class="chart-card">
        <figcaption>Monthly productivity (created vs completed)</figcaption>
        <div class="chart-box"><canvas id="chartMonthly" role="img" aria-label="Monthly productivity"></canvas></div>
        <p class="sr-only" id="txtMonthly"></p>
    </figure>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
