<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true) ?: $_POST;

$username = sanitize($data['username'] ?? '');
$email = sanitize($data['email'] ?? '');
$password = $data['password'] ?? '';
$requestAuthorAccess = !empty($data['request_author_access']);
$requestMessage = sanitize($data['author_request_message'] ?? '');

if ($username === '' || $email === '' || $password === '') {
    http_response_code(422);
    echo json_encode(['error' => 'username, email and password are required']);
    exit();
}

try {
    $pdo->beginTransaction();

    $hashed = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare(
        "INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$username, $email, $hashed, 'reader']);

    $userId = (int) $pdo->lastInsertId();

    if ($requestAuthorAccess) {
        $requestStmt = $pdo->prepare(
            "INSERT INTO author_requests (user_id, message, status) VALUES (?, ?, 'pending')"
        );
        $requestStmt->execute([$userId, $requestMessage !== '' ? $requestMessage : null]);
    }

    $pdo->commit();

    http_response_code(201);
    echo json_encode([
        'success' => true,
        'id' => $userId,
        'author_request_status' => $requestAuthorAccess ? 'pending' : null
    ]);
    exit();

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if (strpos($e->getMessage(), 'Duplicate') !== false || strpos($e->getMessage(), 'duplicate') !== false) {
        http_response_code(409);
        echo json_encode(['error' => 'User with that email or username already exists']);
        exit();
    }

    http_response_code(500);
    echo json_encode(['error' => 'Database error']);
    exit();
}
