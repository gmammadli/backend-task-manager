<?php
require __DIR__ . '/../includes/functions.php';
require_post_csrf();

$id = (isset($_POST['id']) && ctype_digit((string)$_POST['id'])) ? (int)$_POST['id'] : 0;

$existing = null;
if ($id > 0) {
    $existing = Task::find($id);
    if ($existing === null) {
        flash('error', 'Task not found.');
        redirect('../index.php');
    }
}

// Дата создания нужна для проверки "срок не раньше создания"
$createdDate = $existing ? substr($existing->createdAt, 0, 10) : date('Y-m-d');

[$errors, $clean] = Task::validate($_POST, $createdDate);

if ($errors) {
    $_SESSION['errors'] = $errors;
    $_SESSION['old']    = $_POST;
    flash('error', 'Please fix the errors below.');
    redirect('../task_form.php' . ($id ? '?id=' . $id : ''));
}

try {
    if ($existing) {
        Task::update($id, $clean);
        flash('success', 'Task updated.');
    } else {
        Task::create($clean);
        flash('success', 'Task created.');
    }
} catch (Throwable $e) {
    error_log('save_task failed: ' . $e->getMessage());
    flash('error', 'Could not save the task. Please try again.');
    $_SESSION['old'] = $_POST;
    redirect('../task_form.php' . ($id ? '?id=' . $id : ''));
}

redirect('../index.php');
