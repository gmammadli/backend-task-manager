<?php
require __DIR__ . '/../includes/functions.php';
require_post_csrf();

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if ($id && Task::delete($id)) {
    flash('success', 'Task deleted.');
} else {
    flash('error', 'Task not found.');
}
$back = ($_POST['back'] ?? '') === 'archive' ? '../archive.php' : '../index.php';
redirect($back);
