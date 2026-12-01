<?php
require_once __DIR__ . '/config/cors.php';
require_once __DIR__ . '/config/database.php';

session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON payload']);
    exit;
}

$userId = isset($data['user_id']) && (int) $data['user_id'] > 0
    ? (int) $data['user_id']
    : (int) ($_SESSION['user_id'] ?? 1);

$weight = isset($data['weight']) ? (float) $data['weight'] : 0;
$entryDate = !empty($data['entry_date']) ? trim((string) $data['entry_date']) : date('Y-m-d');
$notes = isset($data['notes']) && trim((string) $data['notes']) !== ''
    ? trim((string) $data['notes'])
    : null;

if ($weight <= 0) {
    http_response_code(422);
    echo json_encode(['error' => 'Weight must be greater than 0']);
    exit;
}

try {
    $stmt = $pdo->prepare(
        'INSERT INTO weight_entries (user_id, weight, entry_date, notes)
         VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $weight, $entryDate, $notes]);

    $id = (int) $pdo->lastInsertId();

    $select = $pdo->prepare(
        'SELECT id, user_id, weight, entry_date, notes, created_at
         FROM weight_entries
         WHERE id = ?'
    );
    $select->execute([$id]);
    $entry = $select->fetch();

    if ($entry) {
        $entry['id'] = (int) $entry['id'];
        $entry['user_id'] = (int) $entry['user_id'];
        $entry['weight'] = (float) $entry['weight'];
    }

    http_response_code(201);
    echo json_encode(['entry' => $entry]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}