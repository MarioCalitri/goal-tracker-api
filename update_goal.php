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

$targetWeight = isset($data['target_weight']) ? (float) $data['target_weight'] : 0;

if ($targetWeight <= 0) {
    http_response_code(422);
    echo json_encode(['error' => 'Target weight must be greater than 0']);
    exit;
}

try {
    $stmt = $pdo->prepare('UPDATE users SET target_weight = ? WHERE id = ?');
    $stmt->execute([$targetWeight, $userId]);

    echo json_encode([
        'user_id' => $userId,
        'target_weight' => $targetWeight,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}