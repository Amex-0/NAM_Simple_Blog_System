<?php

require '../includes/permissions.php';
require '../includes/db.php';

requireAuthorOrAdmin();

$role = currentUserRole();

if ($role === 'admin') {
    $stmt = $pdo->query(
        "SELECT posts.*, users.username
        FROM posts
        JOIN users ON posts.author_id = users.id
        WHERE posts.status = 'draft'
        ORDER BY posts.updated_at DESC, posts.created_at DESC"
    );
} else {
    $stmt = $pdo->prepare(
        "SELECT posts.*, users.username
        FROM posts
        JOIN users ON posts.author_id = users.id
        WHERE posts.status = 'draft' AND posts.author_id = ?
        ORDER BY posts.updated_at DESC, posts.created_at DESC"
    );
    $stmt->execute([$_SESSION['user_id']]);
}

$drafts = $stmt->fetchAll();

include '../includes/header.php';
?>

<h1>Drafts</h1>

<?php foreach ($drafts as $draft): ?>

<div class="post-card">
    <h2><?= htmlspecialchars($draft['title']) ?></h2>
    <p>By <?= htmlspecialchars($draft['username']) ?></p>
    <a href="edit-post.php?id=<?= $draft['id'] ?>">Continue Editing</a>
</div>

<?php endforeach; ?>

<?php include '../includes/footer.php'; ?>