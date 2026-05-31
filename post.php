<?php

require 'includes/db.php';
require_once 'includes/permissions.php';
require_once 'includes/functions.php';
require_once 'includes/csrf.php';
require_once 'includes/comments.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$slug = trim($_GET['slug'] ?? '');
$id = (int) ($_GET['id'] ?? 0);

if ($slug !== '') {
    $stmt = $pdo->prepare(
        "SELECT posts.*, users.username, users.profile_image, users.bio
        FROM posts
        JOIN users
        ON posts.author_id = users.id
        WHERE posts.slug = ?"
    );
    $stmt->execute([$slug]);
} else {
    $stmt = $pdo->prepare(
        "SELECT posts.*, users.username, users.profile_image, users.bio
        FROM posts
        JOIN users
        ON posts.author_id = users.id
        WHERE posts.id = ?"
    );
    $stmt->execute([$id]);
}

$post = $stmt->fetch();

if (!$post) {
    header('Location: index.php');
    exit();
}

$id = (int) $post['id'];

if (($post['status'] ?? 'published') === 'draft' && !canManagePost($post['author_id'])) {
    header('Location: index.php');
    exit();
}

recordPostView($pdo, $post['id']);

$postLink = !empty($post['slug'])
    ? BASE_URL . '/post.php?slug=' . urlencode($post['slug'])
    : BASE_URL . '/post.php?id=' . (int) $post['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_SESSION['user_id']) && csrf_validate($_POST['csrf_token'] ?? '')) {
        $action = $_POST['action'] ?? '';
        $userId = (int) $_SESSION['user_id'];
        $postId = (int) ($_POST['post_id'] ?? $id);

        if ($postId <= 0) {
            header('Location: index.php');
            exit();
        }

        if ($action === 'add_comment' || $action === 'reply_comment') {
            $content = sanitize($_POST['content'] ?? '');
            $parentId = $action === 'reply_comment' ? (int) ($_POST['parent_id'] ?? 0) : null;

            if ($content !== '') {
                $insert = $pdo->prepare(
                    "INSERT INTO comments (post_id, user_id, parent_id, content)
                    VALUES (?, ?, ?, ?)"
                );
                $insert->execute([$postId, $userId, $parentId ?: null, $content]);
            }
        }

        if ($action === 'toggle_like') {
            $check = $pdo->prepare("SELECT id FROM post_likes WHERE post_id = ? AND user_id = ?");
            $check->execute([$postId, $userId]);
            $like = $check->fetch();

            if ($like) {
                $delete = $pdo->prepare("DELETE FROM post_likes WHERE post_id = ? AND user_id = ?");
                $delete->execute([$postId, $userId]);
            } else {
                $insert = $pdo->prepare("INSERT INTO post_likes (post_id, user_id) VALUES (?, ?)");
                $insert->execute([$postId, $userId]);
            }
        }

        if ($action === 'toggle_bookmark') {
            $check = $pdo->prepare("SELECT id FROM bookmarks WHERE post_id = ? AND user_id = ?");
            $check->execute([$postId, $userId]);
            $bookmark = $check->fetch();

            if ($bookmark) {
                $delete = $pdo->prepare("DELETE FROM bookmarks WHERE post_id = ? AND user_id = ?");
                $delete->execute([$postId, $userId]);
            } else {
                $insert = $pdo->prepare("INSERT INTO bookmarks (post_id, user_id) VALUES (?, ?)");
                $insert->execute([$postId, $userId]);
            }
        }

        header('Location: ' . (!empty($post['slug']) ? 'post.php?slug=' . urlencode($post['slug']) : 'post.php?id=' . $id));
        exit();
    }
}

$likesStmt = $pdo->prepare("SELECT COUNT(*) FROM post_likes WHERE post_id = ?");
$likesStmt->execute([$id]);
$likeCount = (int) $likesStmt->fetchColumn();

$bookmarksStmt = $pdo->prepare("SELECT COUNT(*) FROM bookmarks WHERE post_id = ?");
$bookmarksStmt->execute([$id]);
$bookmarkCount = (int) $bookmarksStmt->fetchColumn();

$authorPostsStmt = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE author_id = ?");
$authorPostsStmt->execute([(int) $post['author_id']]);
$authorPostCount = (int) $authorPostsStmt->fetchColumn();

$userLiked = false;
$userBookmarked = false;

if (!empty($_SESSION['user_id'])) {
    $stateStmt = $pdo->prepare("SELECT 1 FROM post_likes WHERE post_id = ? AND user_id = ?");
    $stateStmt->execute([$id, (int) $_SESSION['user_id']]);
    $userLiked = (bool) $stateStmt->fetchColumn();

    $stateStmt = $pdo->prepare("SELECT 1 FROM bookmarks WHERE post_id = ? AND user_id = ?");
    $stateStmt->execute([$id, (int) $_SESSION['user_id']]);
    $userBookmarked = (bool) $stateStmt->fetchColumn();
}

$commentStmt = $pdo->prepare(
    "SELECT comments.*, users.username
    FROM comments
    JOIN users ON comments.user_id = users.id
    WHERE comments.post_id = ? AND comments.status IN ('visible', 'pinned')
    ORDER BY CASE WHEN comments.status = 'pinned' THEN 0 ELSE 1 END, comments.created_at ASC"
);
$commentStmt->execute([$id]);
$comments = $commentStmt->fetchAll();
$commentTree = buildCommentTree($comments);

include 'includes/header.php';

$postImageUrl = !empty($post['featured_image']) ? BASE_URL . '/uploads/posts/' . rawurlencode($post['featured_image']) : '';

?>

<section class="post-layout">
    <article class="post-hero">
        <div class="post-hero__content">
            <?php if (!empty($post['category'])): ?>
                <p class="eyebrow"><?= htmlspecialchars($post['category']) ?></p>
            <?php else: ?>
                <p class="eyebrow">Single Post</p>
            <?php endif; ?>

            <h1><?= htmlspecialchars($post['title']) ?></h1>
            <div class="post-meta-line">
                <span class="post-meta-line__detail">By <?= htmlspecialchars($post['username']) ?></span>
                <span class="post-meta-line__detail"><?= date('M j, Y', strtotime($post['created_at'])) ?></span>
                <span class="post-meta-line__count"><?= $likeCount ?> likes</span>
                <span class="post-meta-line__count"><?= $bookmarkCount ?> bookmarks</span>
                <?php if (!empty($_SESSION['user_id'])): ?>
                    <span class="post-meta-line__actions">
                        <form method="POST" class="post-inline-actions">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle_like">
                            <input type="hidden" name="post_id" value="<?= (int) $id ?>">
                            <button type="submit" class="post-inline-actions__button <?= $userLiked ? 'is-active' : '' ?>">
                                <img src="<?= BASE_URL ?>/assets/uploads/Icons/like.png" alt="" aria-hidden="true">
                                <span><?= $userLiked ? 'Unlike' : 'Like' ?></span>
                            </button>
                        </form>

                        <form method="POST" class="post-inline-actions">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle_bookmark">
                            <input type="hidden" name="post_id" value="<?= (int) $id ?>">
                            <button type="submit" class="post-inline-actions__button <?= $userBookmarked ? 'is-active' : '' ?>">
                                <img src="<?= BASE_URL ?>/assets/uploads/Icons/bookmark.png" alt="" aria-hidden="true">
                                <span><?= $userBookmarked ? 'Remove Bookmark' : 'Bookmark' ?></span>
                            </button>
                        </form>
                    </span>
                <?php endif; ?>
            </div>
        </div>
    </article>

    <div class="post-grid">
        <main class="post-main">
            <section class="post-card article-card">
                <?php if ($postImageUrl): ?>
                    <figure class="article-featured-image">
                        <img src="<?= htmlspecialchars($postImageUrl) ?>" alt="<?= htmlspecialchars($post['title']) ?>">
                    </figure>
                <?php endif; ?>
                <p class="hero-copy"><?= htmlspecialchars(excerpt($post['content'] ?? '', 220)) ?>...</p>
                <div class="article-body">
                    <?= nl2br(htmlspecialchars($post['content'])) ?>
                </div>
            </section>

            <section class="post-card post-actions-card">
                <?php if (!empty($post['tags'])): ?>
                    <div class="tag-list">
                        <?php foreach (preg_split('/\s*,\s*/', trim($post['tags'])) as $tag): ?>
                            <?php if ($tag !== ''): ?>
                                <a href="<?= BASE_URL ?>/search.php?tag=<?= urlencode($tag) ?>"><?= htmlspecialchars($tag) ?></a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="post-card comments-card">
                <div class="section-heading">
                    <div>
                        <p class="eyebrow">Comments Section</p>
                        <h2>Comments</h2>
                    </div>
                    <span class="muted"><?= count($comments) ?> replies</span>
                </div>

                <?php if (!empty($_SESSION['user_id'])): ?>
                    <form method="POST" class="comment-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_comment">
                        <input type="hidden" name="post_id" value="<?= (int) $id ?>">
                        <textarea name="content" placeholder="Write a comment"></textarea>
                        <button type="submit">Comment</button>
                    </form>
                <?php else: ?>
                    <p><a href="<?= BASE_URL ?>/login.php">Log in</a> to comment, like, and bookmark.</p>
                <?php endif; ?>

                <?php renderCommentTree($commentTree, $post['id']); ?>
            </section>
        </main>

        <aside class="post-sidebar">
            <section class="post-card author-box">
                <?php if (!empty($post['profile_image'])): ?>
                    <img class="author-box__avatar" src="<?= BASE_URL ?>/uploads/profiles/<?= htmlspecialchars($post['profile_image']) ?>" alt="<?= htmlspecialchars($post['username']) ?>">
                <?php else: ?>
                    <div class="author-box__avatar author-box__avatar--fallback"><?= strtoupper(substr($post['username'] ?? 'U', 0, 1)) ?></div>
                <?php endif; ?>
                <p class="eyebrow">Author Box</p>
                <h2><?= htmlspecialchars($post['username']) ?></h2>
                <p class="muted"><?= htmlspecialchars($post['bio'] ?? 'No author bio available.') ?></p>
                <div class="author-box__stats">
                    <span><?= $authorPostCount ?> posts</span>
                    <span><?= $likeCount ?> likes</span>
                </div>
            </section>

            <section class="post-card post-sidebar__panel">
                <p class="eyebrow">Post Info</p>
                <ul class="info-list">
                    <li><strong>Category</strong><span><?= htmlspecialchars($post['category'] ?? 'General') ?></span></li>
                    <li><strong>Published</strong><span><?= date('M j, Y', strtotime($post['created_at'])) ?></span></li>
                    <li><strong>Bookmarks</strong><span><?= $bookmarkCount ?></span></li>
                </ul>
            </section>
        </aside>
    </div>
</section>

<?php include 'includes/footer.php'; ?>