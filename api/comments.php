<?php

require '../includes/db.php';
require '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $postId = (int) ($_GET['post_id'] ?? 0);

    if ($postId <= 0) {
        echo json_encode(['error' => 'post_id is required']);
        exit();
    }

    $stmt = $pdo->prepare(
        "SELECT comments.id, comments.post_id, comments.parent_id, comments.content, comments.status, comments.created_at, users.username
        FROM comments
        JOIN users ON comments.user_id = users.id
        WHERE comments.post_id = ? AND comments.status IN ('visible', 'pinned')
        ORDER BY CASE WHEN comments.status = 'pinned' THEN 0 ELSE 1 END, comments.created_at ASC"
    );
    $stmt->execute([$postId]);

    echo json_encode($stmt->fetchAll());
    exit();
}

if ($method === 'POST') {
    if (empty($_SESSION['user_id'])) {
        echo json_encode(['error' => 'Authentication required']);
        exit();
    }

    $payload = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $postId = (int) ($payload['post_id'] ?? 0);
    $content = sanitize($payload['content'] ?? '');
    $parentId = (int) ($payload['parent_id'] ?? 0);

    if ($postId <= 0 || $content === '') {
        echo json_encode(['error' => 'post_id and content are required']);
        exit();
    }

    $stmt = $pdo->prepare(
        "INSERT INTO comments (post_id, user_id, parent_id, content)
        VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$postId, (int) $_SESSION['user_id'], $parentId ?: null, $content]);

    echo json_encode(['success' => true]);
    exit();
}

echo json_encode([
    'error' => 'Method not allowed'
]);