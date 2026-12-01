<?php
require_once __DIR__ . '/config/cors.php';
require_once __DIR__ . '/config/database.php';

session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$userId = isset($_GET['user_id']) && (int) $_GET['user_id'] > 0
    ? (int) $_GET['user_id']
    : (int) ($_SESSION['user_id'] ?? 1);

try {
    $stmt = $pdo->prepare(
        'SELECT id, user_id, weight, entry_date, notes, created_at
         FROM weight_entries
         WHERE user_id = ?
         ORDER BY entry_date DESC, id DESC'
    );
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll();

    foreach ($rows as &$row) {
        $row['id'] = (int) $row['id'];
        $row['user_id'] = (int) $row['user_id'];
        $row['weight'] = (float) $row['weight'];
    }

    echo json_encode($rows);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}