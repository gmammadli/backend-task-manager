<?php
require __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Invalid request.']);
    exit;
}

$id       = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$idStatus = filter_var($_POST['status'] ?? null, FILTER_VALIDATE_INT);

if (!$id || !$idStatus || !Task::setStatus($id, $idStatus)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Could not update the status.']);
    exit;
}

$t = Task::find($id);
echo json_encode([
    'ok'         => true,
    'message'    => 'Status updated to "' . $t->statusLabel . '".',
    'completion' => $t->completion,
]);
