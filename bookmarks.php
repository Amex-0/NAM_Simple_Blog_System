<?php

require 'includes/db.php';
require 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit();
}

$stmt = $pdo->prepare(
    "SELECT posts.*, users.username
    FROM bookmarks
    JOIN posts ON bookmarks.post_id = posts.id
    JOIN users ON posts.author_id = users.id
    WHERE bookmarks.user_id = ?
    ORDER BY bookmarks.created_at DESC"
);
$stmt->execute([(int) $_SESSION['user_id']]);
$posts = $stmt->fetchAll();

include 'includes/header.php';
?>

<section class="listing-shell">
    <section class="listing-hero">
        <div>
            <p class="eyebrow">Bookmarks</p>
            <h1>Saved Posts</h1>
            <p class="hero-copy">Posts you bookmarked are collected here for quick access.</p>
        </div>
        <div class="hero-panel">
            <strong><?= count($posts) ?></strong>
            <span>Bookmarked posts</span>
        </div>
    </section>

    <?php if (empty($posts)): ?>
        <div class="post-card">
            <p class="eyebrow">No bookmarks yet</p>
            <h2>You have not bookmarked any posts.</h2>
            <p class="hero-copy">Use the bookmark button on any post to save it here.</p>
            <a class="button" href="<?= BASE_URL ?>/index.php">Browse Posts</a>
        </div>
    <?php else: ?>
        <div class="grid-two profile-post-grid">
            <?php foreach ($posts as $post): ?>
                <?php $postCardClass = 'post-card--compact'; ?>
                <?php include 'templates/post-card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php include 'includes/footer.php'; ?>