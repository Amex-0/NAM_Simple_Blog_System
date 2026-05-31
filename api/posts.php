<?php

require '../includes/db.php';
require '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $postId = (int) ($_GET['id'] ?? 0);
    $slug = trim($_GET['slug'] ?? '');
    $query = trim($_GET['q'] ?? '');
    $category = trim($_GET['category'] ?? '');
    $tag = trim($_GET['tag'] ?? '');

    if ($postId > 0 || $slug !== '') {
        $sql = "SELECT posts.id, posts.slug, posts.title, posts.content, posts.category, posts.tags, posts.featured_image, posts.status, users.username
        FROM posts
        JOIN users ON posts.author_id = users.id
        WHERE (posts.status = 'published' OR posts.status IS NULL)";

        $params = [];

        if ($postId > 0) {
            $sql .= " AND posts.id = ?";
            $params[] = $postId;
        } else {
            $sql .= " AND posts.slug = ?";
            $params[] = $slug;
        }

        $stmt = $pdo->prepare($sql . " LIMIT 1");
        $stmt->execute($params);

        echo json_encode($stmt->fetch() ?: new stdClass());
        exit();
    }

    $sql = "SELECT posts.id, posts.slug, posts.title, posts.content, posts.category, posts.tags, posts.featured_image, users.username
    FROM posts
    JOIN users ON posts.author_id = users.id
    WHERE (posts.status = 'published' OR posts.status IS NULL)";

    $params = [];

    if ($query !== '') {
        $sql .= " AND (posts.title LIKE ? OR posts.content LIKE ? OR users.username LIKE ? OR posts.category LIKE ? OR posts.tags LIKE ?)";
        $like = '%' . $query . '%';
        $params = array_merge($params, [$like, $like, $like, $like, $like]);
    }

    if ($category !== '') {
        $sql .= " AND posts.category = ?";
        $params[] = $category;
    }

    if ($tag !== '') {
        $sql .= " AND FIND_IN_SET(?, REPLACE(posts.tags, ' ', ''))";
        $params[] = $tag;
    }

    $sql .= " ORDER BY posts.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    echo json_encode($stmt->fetchAll());
    exit();
}

if ($method === 'POST') {
    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Authentication required']);
        exit();
    }

    if (!in_array($_SESSION['role'] ?? 'reader', ['author', 'admin'], true)) {
        http_response_code(403);
        echo json_encode(['error' => 'Insufficient permissions']);
        exit();
    }

    $payload = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $title = sanitize($payload['title'] ?? '');
    $content = sanitize($payload['content'] ?? '');
    $category = sanitize($payload['category'] ?? '');
    $tags = sanitize($payload['tags'] ?? '');
    $status = ($payload['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
    $slug = slugify($title);
    $slug = ensureUniqueSlug($pdo, $slug);

    if ($title === '' || $content === '') {
        http_response_code(422);
        echo json_encode(['error' => 'title and content are required']);
        exit();
    }

    $stmt = $pdo->prepare(
        "INSERT INTO posts (title, content, author_id, status, category, tags, slug)
        VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $title,
        $content,
        (int) $_SESSION['user_id'],
        $status,
        $category ?: null,
        $tags ?: null,
        $slug
    ]);

    echo json_encode([
        'success' => true,
        'id' => (int) $pdo->lastInsertId(),
        'slug' => $slug
    ]);
    exit();
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
