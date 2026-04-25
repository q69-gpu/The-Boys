<?php
/**
 * API: Register a new user
 * POST { username, password }
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');
session_start();

require_once __DIR__ . '/../db/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$username = trim($input['username'] ?? '');
$password = $input['password'] ?? '';

// Validation
if (strlen($username) < 2 || strlen($username) > 30) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Username must be 2–30 characters']);
    exit;
}

if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Username can only contain letters, numbers, and underscores']);
    exit;
}

if (strlen($password) < 4) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Password must be at least 4 characters']);
    exit;
}

try {
    // Check if username already exists
    $existing = Database::query(
        'SELECT id FROM users WHERE username = ?',
        [$username]
    )->fetch();

    if ($existing) {
        http_response_code(409);
        echo json_encode(['success' => false, 'error' => 'Username already taken']);
        exit;
    }

    // Create user
    $hash = password_hash($password, PASSWORD_BCRYPT);
    Database::query(
        'INSERT INTO users (username, password_hash) VALUES (?, ?)',
        [$username, $hash]
    );

    $userId = Database::getConnection()->lastInsertId();

    // Initialize stats row
    Database::query(
        'INSERT INTO stats (user_id) VALUES (?)',
        [$userId]
    );

    // Auto-login after registration
    $_SESSION['user_id'] = (int)$userId;
    $_SESSION['username'] = $username;

    echo json_encode([
        'success' => true,
        'user' => ['id' => (int)$userId, 'username' => $username]
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error']);
}
