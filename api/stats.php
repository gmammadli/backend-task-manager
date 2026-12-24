<?php
require __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json; charset=utf-8');

$f = array_intersect_key($_GET, array_flip(['date_from', 'date_to', 'category', 'priority', 'status']));

try {
    echo json_encode([
        'kpis'     => Report::kpis($f),
        'status'   => Report::distribution('status', $f),
        'priority' => Report::distribution('priority', $f),
        'category' => Report::distribution('category', $f),
        'monthly'  => Report::monthly($f),
    ]);
} catch (Throwable $e) {
    error_log('stats api: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Could not load statistics.']);
}
