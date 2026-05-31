<?php

require '../includes/permissions.php';
require '../includes/db.php';

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT author_id
    FROM posts
    WHERE id = ?"
);

$stmt->execute([$id]);

$post = $stmt->fetch();

if (!$post || !canManagePost($post['author_id'])) {
    header('Location: dashboard.php');
    exit();
}

$delete = $pdo->prepare(
    "DELETE FROM posts
    WHERE id = ?"
);

$delete->execute([$id]);

header("Location: dashboard.php");
exit();