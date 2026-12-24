<?php
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? 'To-Do List Manager';
$active    = $active ?? '';
$navItems  = [
    'dashboard'  => ['index.php',      'fa-table',       'Dashboard'],
    'new'        => ['task_form.php',  'fa-plus-circle', 'Add Task'],
    'statistics' => ['statistics.php', 'fa-chart-pie',   'Statistics'],
    'archive'    => ['archive.php',    'fa-archive',     'Archive'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle) ?> | To-Do List Manager</title>
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= (int)@filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <a class="skip-link" href="#main">Skip to content</a>
    <header>
        <div class="container">
            <h1>To-Do List Manager</h1>
            <p>Organize your tasks efficiently</p>
        </div>
    </header>

    <main id="main" class="container">
        <nav class="nav-buttons" aria-label="Main navigation">
            <?php foreach ($navItems as $key => [$href, $icon, $label]): ?>
                <a class="nav-btn<?= $active === $key ? ' active' : '' ?>" href="<?= e($href) ?>"
                   <?= $active === $key ? 'aria-current="page"' : '' ?>>
                    <i class="fas <?= e($icon) ?>" aria-hidden="true"></i> <?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php foreach (flash_pull() as $m): ?>
            <div class="flash flash-<?= e($m['type']) ?>" role="<?= $m['type'] === 'error' ? 'alert' : 'status' ?>">
                <?= e($m['message']) ?>
            </div>
        <?php endforeach; ?>