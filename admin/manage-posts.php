<?php

require '../includes/permissions.php';
require '../includes/db.php';
require '../includes/functions.php';
require_once '../includes/site-settings.php';

if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

if (empty($_SESSION['user_id'])) {
	header('Location: ' . BASE_URL . '/login.php');
	exit();
}

$stmt = $pdo->prepare(
	"SELECT posts.*, users.username
	FROM posts
	JOIN users ON posts.author_id = users.id
	WHERE posts.author_id = ?
	ORDER BY posts.created_at DESC"
);
$stmt->execute([(int) $_SESSION['user_id']]);
$posts = $stmt->fetchAll();

include '../includes/header.php';
?>

<section class="admin-shell">
<?php $adminSidebarActive = 'manage-posts'; include '../includes/admin-sidebar.php'; ?>

	<main class="admin-main">
		<section class="listing-shell">
			<section class="listing-hero">
				<div>
					<p class="eyebrow">Manage Posts</p>
					<h1>Your Posts</h1>
					<p class="hero-copy">Review and edit the posts you created from one place.</p>
				</div>
				<div class="hero-panel hero-panel--stacked">
					<a class="button button--create-post" href="<?= BASE_URL ?>/admin/create-post.php">Create Post</a>
				</div>
			</section>

			<?php if (empty($posts)): ?>
				<div class="post-card">
					<p class="eyebrow">No posts yet</p>
					<h2>You have not created any posts.</h2>
					<p class="hero-copy">Use Create Post to publish your first article.</p>
					<a class="button button--create-post" href="<?= BASE_URL ?>/admin/create-post.php">Create Post</a>
				</div>
			<?php else: ?>
				<div class="grid-two profile-post-grid">
					<?php foreach ($posts as $post): ?>
						<div class="manage-post-card">
							<div class="manage-post-card__actions">
								<a class="manage-post-card__edit" href="<?= BASE_URL ?>/admin/edit-post.php?id=<?= (int) $post['id'] ?>">Edit Post</a>
								<a class="manage-post-card__delete" href="<?= BASE_URL ?>/admin/delete-post.php?id=<?= (int) $post['id'] ?>" onclick="return confirm('Delete this post?');">Delete</a>
							</div>
							<?php $postCardClass = 'post-card--compact'; ?>
							<?php include '../templates/post-card.php'; ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</section>
	</main>
</section>

<?php include '../includes/footer.php'; ?>