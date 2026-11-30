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
$name = trim($data['name'] ?? '');
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';
$targetWeight = isset($data['target_weight']) && $data['target_weight'] !== ''
    ? (float) $data['target_weight']
    : null;

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['error' => 'Please provide a valid name, email, and a password of at least 6 characters.']);
    exit;
}

try {
    $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $check->execute([$email]);
    if ($check->fetch()) {
        http_response_code(409);
        echo json_encode(['error' => 'An account with this email already exists.']);
        exit;
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, target_weight) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$name, $email, $passwordHash, $targetWeight]);

    $userId = (int) $pdo->lastInsertId();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;

    http_response_code(201);
    echo json_encode([
        'user' => [
            'id' => $userId,
            'name' => $name,
            'email' => $email,
            'target_weight' => $targetWeight,
        ],
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}