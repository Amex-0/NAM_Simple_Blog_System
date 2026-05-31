<?php

require '../includes/permissions.php';
require '../includes/db.php';
require '../includes/functions.php';

requireAuthorOrAdmin();

include '../includes/header.php';
$isAdminUser = isAdmin();
$adminSidebarActive = 'dashboard';

if ($isAdminUser) {
    $totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $totalPosts = (int) $pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn();
    $totalComments = (int) $pdo->query('SELECT COUNT(*) FROM comments')->fetchColumn();
    $totalLikes = (int) $pdo->query('SELECT COUNT(*) FROM post_likes')->fetchColumn();

    $recentPostsStmt = $pdo->query(
        "SELECT posts.id, posts.title, posts.status, posts.created_at, users.username
        FROM posts
        JOIN users ON posts.author_id = users.id
        ORDER BY posts.created_at DESC
        LIMIT 5"
    );
    $recentPosts = $recentPostsStmt->fetchAll();

    $recentCommentsStmt = $pdo->query(
        "SELECT comments.content, comments.created_at, users.username, posts.title
        FROM comments
        JOIN users ON comments.user_id = users.id
        JOIN posts ON comments.post_id = posts.id
        ORDER BY comments.created_at DESC
        LIMIT 5"
    );
    $recentComments = $recentCommentsStmt->fetchAll();
} else {
    $authorId = (int) $_SESSION['user_id'];

    $authorPostCountStmt = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE author_id = ?");
    $authorPostCountStmt->execute([$authorId]);
    $totalPosts = (int) $authorPostCountStmt->fetchColumn();

    $authorCommentCountStmt = $pdo->prepare(
        "SELECT COUNT(*)
        FROM comments
        JOIN posts ON comments.post_id = posts.id
        WHERE posts.author_id = ?"
    );
    $authorCommentCountStmt->execute([$authorId]);
    $totalComments = (int) $authorCommentCountStmt->fetchColumn();

    $authorViewCountStmt = $pdo->prepare(
        "SELECT COUNT(*)
        FROM post_views
        JOIN posts ON post_views.post_id = posts.id
        WHERE posts.author_id = ?"
    );
    $authorViewCountStmt->execute([$authorId]);
    $authorViewCount = (int) $authorViewCountStmt->fetchColumn();

    $authorLikeCountStmt = $pdo->prepare(
        "SELECT COUNT(*)
        FROM post_likes
        JOIN posts ON post_likes.post_id = posts.id
        WHERE posts.author_id = ?"
    );
    $authorLikeCountStmt->execute([$authorId]);
    $totalLikes = (int) $authorLikeCountStmt->fetchColumn();

    $recentPostsStmt = $pdo->prepare(
        "SELECT posts.id, posts.title, posts.status, posts.created_at, users.username
        FROM posts
        JOIN users ON posts.author_id = users.id
        WHERE posts.author_id = ?
        ORDER BY posts.created_at DESC
        LIMIT 5"
    );
    $recentPostsStmt->execute([$authorId]);
    $recentPosts = $recentPostsStmt->fetchAll();

    $recentCommentsStmt = $pdo->prepare(
        "SELECT comments.content, comments.created_at, users.username, posts.title
        FROM comments
        JOIN users ON comments.user_id = users.id
        JOIN posts ON comments.post_id = posts.id
        WHERE posts.author_id = ?
        ORDER BY comments.created_at DESC
        LIMIT 5"
    );
    $recentCommentsStmt->execute([$authorId]);
    $recentComments = $recentCommentsStmt->fetchAll();
}
?>

<section class="admin-shell">
    <?php include '../includes/admin-sidebar.php'; ?>

    <main class="admin-main">
        <section class="page-hero admin-hero">
            <div>
                <p class="eyebrow">Admin Hub</p>
                <h1>Dashboard</h1>
                <p class="hero-copy">
                    <?php if ($isAdminUser): ?>
                        Welcome back, <?= htmlspecialchars($_SESSION['username']); ?>. Manage content and settings from one place.
                    <?php else: ?>
                        Welcome back, <?= htmlspecialchars($_SESSION['username']); ?>. Track your own posts and activity from one place.
                    <?php endif; ?>
                </p>
            </div>
            <div class="hero-panel">
                <strong><?= isAdmin() ? 'Admin' : 'Author' ?></strong>
                <span>Current role</span>
            </div>
        </section>

        <div class="stats-grid admin-stats-grid">
            <?php if ($isAdminUser): ?>
                <div class="stat-card"><span class="kpi-label">Posts</span><strong><?= $totalPosts ?></strong><span>Total Posts</span></div>
                <div class="stat-card"><span class="kpi-label">Users</span><strong><?= $totalUsers ?></strong><span>Total Users</span></div>
                <div class="stat-card"><span class="kpi-label">Comments</span><strong><?= $totalComments ?></strong><span>Total Comments</span></div>
                <div class="stat-card"><span class="kpi-label">Likes</span><strong><?= $totalLikes ?></strong><span>Total Likes</span></div>
            <?php else: ?>
                <div class="stat-card"><span class="kpi-label">Posts</span><strong><?= $totalPosts ?></strong><span>Your Posts</span></div>
                <div class="stat-card"><span class="kpi-label">Comments</span><strong><?= $totalComments ?></strong><span>Comments on Your Posts</span></div>
                <div class="stat-card"><span class="kpi-label">Views</span><strong><?= $authorViewCount ?></strong><span>Views on Your Posts</span></div>
                <div class="stat-card"><span class="kpi-label">Likes</span><strong><?= $totalLikes ?></strong><span>Likes on Your Posts</span></div>
            <?php endif; ?>
        </div>

        <section class="admin-grid">
            <div class="post-card admin-panel">
                <div class="section-heading">
                    <div>
                        <p class="eyebrow">Quick Actions</p>
                        <h2>Shortcuts</h2>
                    </div>
                </div>

                <div class="dashboard-links dashboard-links--primary">
                    <a href="<?= BASE_URL ?>/admin/create-post.php">Create Post</a>
                </div>

                <div class="dashboard-links dashboard-links--compact">
                    <a href="<?= BASE_URL ?>/admin/manage-posts.php">Manage Posts</a>
                    <a href="<?= BASE_URL ?>/admin/manage-comments.php">Manage Comments</a>
                </div>
            </div>

            <div class="post-card admin-panel">
                <div class="section-heading">
                    <div>
                        <p class="eyebrow">Recent Posts</p>
                        <h2>Latest content</h2>
                    </div>
                </div>

                <div class="admin-table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Author</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentPosts as $recentPost): ?>
                                <tr>
                                    <td><?= htmlspecialchars($recentPost['title']) ?></td>
                                    <td><?= htmlspecialchars($recentPost['username']) ?></td>
                                    <td><?= htmlspecialchars($recentPost['status'] ?? 'published') ?></td>
                                    <td><?= date('M j, Y', strtotime($recentPost['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="post-card admin-panel admin-panel--tall">
                <div class="section-heading">
                    <div>
                        <p class="eyebrow">Recent Activity</p>
                        <h2>Comment feed</h2>
                    </div>
                </div>

                <div class="activity-feed">
                    <?php foreach ($recentComments as $recentComment): ?>
                        <article>
                            <strong><?= htmlspecialchars($recentComment['username']) ?></strong>
                            <p><?= htmlspecialchars(excerpt($recentComment['content'], 88)) ?></p>
                            <small><?= htmlspecialchars($recentComment['title']) ?> · <?= date('M j, H:i', strtotime($recentComment['created_at'])) ?></small>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    </main>
</section>

<?php include '../includes/footer.php'; ?>
