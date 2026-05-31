<?php

require 'includes/db.php';
require 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$tag = trim($_GET['name'] ?? '');

$stmt = $pdo->prepare(
    "SELECT posts.*, users.username
    FROM posts
    JOIN users ON posts.author_id = users.id
    WHERE (posts.status = 'published' OR posts.status IS NULL)
    AND FIND_IN_SET(?, REPLACE(posts.tags, ' ', ''))
    ORDER BY posts.created_at DESC"
);
$stmt->execute([$tag]);
$posts = $stmt->fetchAll();

$tagCount = count($posts);

$popularTagsStmt = $pdo->query(
    "SELECT tags
    FROM posts
    WHERE (status = 'published' OR status IS NULL)
      AND tags IS NOT NULL
      AND TRIM(tags) != ''
    ORDER BY created_at DESC
    LIMIT 80"
);
$popularTagRows = $popularTagsStmt->fetchAll();
$tagCounter = [];
foreach ($popularTagRows as $row) {
    foreach (preg_split('/\s*,\s*/', trim($row['tags'])) as $item) {
        if ($item === '') {
            continue;
        }
        $key = strtolower($item);
        $tagCounter[$key] = ($tagCounter[$key] ?? 0) + 1;
    }
}
arsort($tagCounter);
$popularTags = array_slice($tagCounter, 0, 8, true);

include 'includes/header.php';
?>

<section class="listing-shell">
    <section class="listing-hero">
        <div>
            <p class="eyebrow">Tag Page</p>
            <h1>Posts tagged with #<?= htmlspecialchars($tag ?: 'tag') ?></h1>
            <p class="hero-copy">Discover every post connected to this tag.</p>
        </div>
        <div class="hero-panel">
            <strong><?= $tagCount ?></strong>
            <span>Tagged posts</span>
        </div>
    </section>

    <div class="listing-grid-wrap">
        <div class="listing-grid">
            <?php if (empty($posts)): ?>
                <article class="post-card"><p class="muted">No posts found for this tag.</p></article>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                    <?php $postCardClass = 'post-card--compact'; ?>
                    <?php include 'templates/post-card.php'; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <aside class="listing-aside">
            <section class="sidebar-card">
                <p class="eyebrow">Popular Tags</p>
                <div class="category-list">
                    <?php foreach ($popularTags as $name => $count): ?>
                        <a href="<?= BASE_URL ?>/tag.php?name=<?= urlencode($name) ?>">
                            <span>#<?= htmlspecialchars($name) ?></span>
                            <small><?= (int) $count ?></small>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        </aside>
    </div>
</section>

<?php include 'includes/footer.php'; ?>