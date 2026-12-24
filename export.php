<?php
require __DIR__ . '/includes/functions.php';

$archived = isset($_GET['archived']);
$filters  = $archived ? [] : ($_SESSION['filters'] ?? []);
$sort     = (string)($filters['sort'] ?? 'due');
$dir      = (string)($filters['dir'] ?? 'asc');

$tasks = Task::search($filters, $sort, $dir, $archived);

/** Защита от CSV-инъекции: формулы Excel не должны выполняться. */
function csv_safe(?string $v): string
{
    $v = (string)$v;
    return ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false) ? "'" . $v : $v;
}

$filename = 'tasks_' . ($archived ? 'archived_' : '') . date('Y-m-d') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM, чтобы Excel правильно показал UTF-8
fputcsv($out, ['ID', 'Title', 'Description', 'Category', 'Priority', 'Status',
               'Completion %', 'Due date', 'Created', 'Updated', 'Tags'], ';');

foreach ($tasks as $t) {
    fputcsv($out, [
        $t->id,
        csv_safe($t->title),
        csv_safe($t->description),
        $t->categoryLabel,
        $t->priorityLabel,
        $t->statusLabel,
        $t->completion,
        $t->dueDate,
        $t->createdAt,
        $t->updatedAt,
        csv_safe(implode(', ', $t->tags)),
    ], ';');
}
fclose($out);
