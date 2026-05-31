<?php

require 'includes/db.php';
require 'includes/functions.php';
require_once 'includes/site-settings.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$siteSettings = getSiteSettings($pdo);

$isLoggedIn = !empty($_SESSION['user_id']);
$userRole = $_SESSION['role'] ?? 'reader';
$isAuthorOrAdmin = $isLoggedIn && in_array($userRole, ['author', 'admin'], true);

$flashNotice = $_SESSION['flash_notice'] ?? '';
unset($_SESSION['flash_notice']);

$pendingAuthorRequest = null;
if ($isLoggedIn && $userRole === 'reader') {
    $pendingAuthorRequestStmt = $pdo->prepare(
        "SELECT status
        FROM author_requests
        WHERE user_id = ?
        ORDER BY created_at DESC
        LIMIT 1"
    );
    $pendingAuthorRequestStmt->execute([(int) $_SESSION['user_id']]);
    $pendingAuthorRequest = $pendingAuthorRequestStmt->fetch() ?: null;
}

if ($isLoggedIn && $userRole === 'reader' && $pendingAuthorRequest && $pendingAuthorRequest['status'] === 'approved') {
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
    exit();
}

if (!$isLoggedIn) {
    include 'includes/header.php';
    ?>

    <section class="home-hero">
        <div>
            <p class="eyebrow">NAM Blog</p>
            <h1>Welcome to NAM Blog</h1>
            <p class="hero-copy">Sign in to read stories, bookmark posts, and request author access.</p>

            <?php if (!empty($flashNotice)): ?>
                <p class="message message--error" style="margin-top: 16px;"><?= htmlspecialchars($flashNotice) ?></p>
            <?php endif; ?>

            <div class="dashboard-links dashboard-links--primary" style="margin-top: 20px;">
                <a href="<?= BASE_URL ?>/login.php">Login</a>
                <a href="<?= BASE_URL ?>/register.php">Register</a>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php';
    exit();
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = 6;
$offset = ($page - 1) * $limit;

$countStmt = $pdo->query(
    "SELECT COUNT(*)
    FROM posts
    WHERE status = 'published' OR status IS NULL"
);

$totalPosts = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalPosts / $limit));

$stmt = $pdo->prepare(
    "SELECT posts.*, users.username
    FROM posts
    JOIN users
    ON posts.author_id = users.id
    WHERE posts.status = 'published' OR posts.status IS NULL
    ORDER BY posts.created_at DESC
    LIMIT :limit OFFSET :offset"
);

$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();

$posts = $stmt->fetchAll();

$featuredPost = $posts[0] ?? null;
$recentPosts = $featuredPost ? array_slice($posts, 1, 5) : array_slice($posts, 0, 5);

$popularStmt = $pdo->query(
    "SELECT posts.id, posts.title, posts.slug, posts.featured_image, posts.category, users.username, COUNT(post_views.id) AS views
    FROM posts
    JOIN users ON posts.author_id = users.id
    LEFT JOIN post_views ON post_views.post_id = posts.id
    WHERE posts.status = 'published' OR posts.status IS NULL
    GROUP BY posts.id, posts.title, posts.slug, posts.featured_image, posts.category, users.username
    ORDER BY views DESC, posts.created_at DESC
    LIMIT 3"
);
$popularPosts = $popularStmt->fetchAll();

$categoryStmt = $pdo->query(
    "SELECT CASE
        WHEN category IS NULL OR TRIM(category) = '' THEN 'Uncategorized'
        ELSE category
    END AS category_name, COUNT(*) AS post_count
    FROM posts
    WHERE status = 'published' OR status IS NULL
    GROUP BY CASE
        WHEN category IS NULL OR TRIM(category) = '' THEN 'Uncategorized'
        ELSE category
    END
    HAVING category_name <> 'Uncategorized'
    ORDER BY post_count DESC, category_name ASC
    LIMIT 6"
);
$categories = $categoryStmt->fetchAll();

include 'includes/header.php';
?>

<section class="home-hero">
    <div>
        <p class="eyebrow"><?= htmlspecialchars($siteSettings['site_title']) ?></p>
        <h1>Welcome to <?= htmlspecialchars($siteSettings['site_title']) ?></h1>
        <p class="hero-copy"><?= htmlspecialchars($siteSettings['site_tagline']) ?></p>
        <?php if ($isAuthorOrAdmin): ?>
            <a class="button button--create-post" href="<?= BASE_URL ?>/admin/create-post.php">Create Post</a>
        <?php endif; ?>
        <?php if (!empty($flashNotice)): ?>
            <p class="message message--error" style="margin-top: 16px;"><?= htmlspecialchars($flashNotice) ?></p>
        <?php endif; ?>
        <?php if ($pendingAuthorRequest && $pendingAuthorRequest['status'] === 'pending'): ?>
            <p class="message message--balanced" style="margin-top: 16px;">Your author request is waiting for admin approval.</p>
        <?php endif; ?>
    </div>
</section>

<section class="home-layout">
    <div class="home-main">
        <?php if ($featuredPost): ?>
            <?php $featuredUrl = BASE_URL . '/post.php' . (!empty($featuredPost['slug']) ? '?slug=' . urlencode($featuredPost['slug']) : '?id=' . (int) $featuredPost['id']); ?>
            <article class="featured-story">
                <a class="featured-story__media" href="<?= $featuredUrl ?>">
                    <?php if (!empty($featuredPost['featured_image'])): ?>
                        <img src="<?= BASE_URL ?>/uploads/posts/<?= htmlspecialchars($featuredPost['featured_image']) ?>" alt="<?= htmlspecialchars($featuredPost['title']) ?>">
                    <?php else: ?>
                        <div class="featured-story__placeholder"></div>
                    <?php endif; ?>
                    <div class="featured-story__overlay">
                        <p class="eyebrow">Featured Story</p>
                        <h2><?= htmlspecialchars($featuredPost['title']) ?></h2>
                    </div>
                </a>
                <div class="featured-story__body">
                    <div class="post-card__meta">
                        <span>By <?= htmlspecialchars($featuredPost['username']) ?></span>
                        <?php if (!empty($featuredPost['category'])): ?>
                            <span><?= htmlspecialchars($featuredPost['category']) ?></span>
                        <?php endif; ?>
                    </div>
                    <p><?= htmlspecialchars(excerpt($featuredPost['content'] ?? '', 180)) ?>...</p>
                    <a class="button" href="<?= $featuredUrl ?>">Read Story</a>
                </div>
            </article>
        <?php endif; ?>

        <div class="grid-two">
            <?php foreach ($recentPosts as $post): ?>
                <?php $postCardClass = 'post-card--compact'; ?>
                <?php include 'templates/post-card.php'; ?>
            <?php endforeach; ?>
        </div>

        <div class="home-more-link">
            <a class="button button--ghost" href="<?= BASE_URL ?>/search.php">View more on Blogs Page</a>
        </div>
    </div>

    <aside class="home-sidebar">
        <section class="sidebar-card">
            <p class="eyebrow">Popular Posts</p>
            <div class="sidebar-list">
                <?php foreach ($popularPosts as $popularPost): ?>
                    <?php $popularUrl = BASE_URL . '/post.php' . (!empty($popularPost['slug']) ? '?slug=' . urlencode($popularPost['slug']) : '?id=' . (int) $popularPost['id']); ?>
                    <a class="sidebar-list__item" href="<?= $popularUrl ?>">
                        <?php if (!empty($popularPost['featured_image'])): ?>
                            <img src="<?= BASE_URL ?>/uploads/posts/<?= htmlspecialchars($popularPost['featured_image']) ?>" alt="<?= htmlspecialchars($popularPost['title']) ?>">
                        <?php endif; ?>
                        <div>
                            <strong><?= htmlspecialchars($popularPost['title']) ?></strong>
                            <span><?= htmlspecialchars($popularPost['username']) ?> · <?= (int) $popularPost['views'] ?> views</span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="sidebar-card">
            <p class="eyebrow">Categories</p>
            <div class="category-list">
                <?php foreach ($categories as $category): ?>
                    <a href="<?= BASE_URL ?>/category.php?name=<?= urlencode($category['category_name']) ?>">
                        <span><?= htmlspecialchars($category['category_name']) ?></span>
                        <small><?= (int) $category['post_count'] ?></small>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    </aside>
</section>

<?php include 'includes/footer.php'; ?>