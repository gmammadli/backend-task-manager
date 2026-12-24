<?php
require __DIR__ . '/../includes/functions.php';
require_post_csrf();

$id      = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$archive = ($_POST['archive'] ?? '1') === '1';

if ($id && Task::setArchived($id, $archive)) {
    flash('success', $archive ? 'Task archived.' : 'Task restored.');
} else {
    flash('error', 'Task not found.');
}
redirect($archive ? '../index.php' : '../archive.php');
