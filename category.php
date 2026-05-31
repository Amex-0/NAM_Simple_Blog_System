<?php

require 'includes/db.php';
require 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$category = trim($_GET['name'] ?? '');

$stmt = $pdo->prepare(
    "SELECT posts.*, users.username
    FROM posts
    JOIN users ON posts.author_id = users.id
    WHERE (posts.status = 'published' OR posts.status IS NULL)
    AND posts.category = ?
    ORDER BY posts.created_at DESC"
);
$stmt->execute([$category]);
$posts = $stmt->fetchAll();

$categoryCountStmt = $pdo->prepare(
    "SELECT COUNT(*)
    FROM posts
    WHERE (status = 'published' OR status IS NULL)
    AND category = ?"
);
$categoryCountStmt->execute([$category]);
$categoryCount = (int) $categoryCountStmt->fetchColumn();

$relatedCategoriesStmt = $pdo->prepare(
    "SELECT category, COUNT(*) AS post_count
    FROM posts
    WHERE (status = 'published' OR status IS NULL)
      AND category IS NOT NULL
      AND TRIM(category) != ''
      AND category != ?
    GROUP BY category
    ORDER BY post_count DESC, category ASC
    LIMIT 5"
);
$relatedCategoriesStmt->execute([$category]);
$relatedCategories = $relatedCategoriesStmt->fetchAll();

include 'includes/header.php';
?>

<section class="listing-shell category-listing-shell">
    <section class="listing-hero category-listing-hero">
        <div>
            <p class="eyebrow">Category Page</p>
            <h1><?= htmlspecialchars($category ?: 'Category') ?> Articles</h1>
            <p class="hero-copy">Browse posts filed under this topic.</p>
        </div>
        <div class="hero-panel">
            <strong><?= $categoryCount ?></strong>
            <span>Posts found</span>
        </div>
    </section>

    <div class="listing-grid-wrap category-listing-grid-wrap">
        <div class="listing-grid category-listing-grid">
            <?php if (empty($posts)): ?>
                <article class="post-card"><p class="muted">No posts found in this category.</p></article>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                    <?php $postCardClass = 'post-card--compact'; ?>
                    <?php include 'templates/post-card.php'; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <aside class="listing-aside">
            <section class="sidebar-card">
                <p class="eyebrow">Related Categories</p>
                <div class="category-list">
                    <?php foreach ($relatedCategories as $related): ?>
                        <a href="<?= BASE_URL ?>/category.php?name=<?= urlencode($related['category']) ?>">
                            <span><?= htmlspecialchars($related['category']) ?></span>
                            <small><?= (int) $related['post_count'] ?></small>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        </aside>
    </div>
</section>

<?php include 'includes/footer.php'; ?>