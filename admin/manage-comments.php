<?php

require '../includes/permissions.php';
requireAuthorOrAdmin();
require '../includes/db.php';
require_once '../includes/csrf.php';
require_once __DIR__ . '/../includes/comments.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_validate($_POST['csrf_token'] ?? '')) {
	$commentId = (int) ($_POST['comment_id'] ?? 0);
	$action = $_POST['comment_action'] ?? '';

	if ($commentId > 0) {
		// verify ownership for non-admins
		$ownerStmt = $pdo->prepare('SELECT user_id FROM comments WHERE id = ? LIMIT 1');
		$ownerStmt->execute([$commentId]);
		$ownerId = (int) $ownerStmt->fetchColumn();
		$canManage = isAdmin() || (isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] === $ownerId);

		if (!$canManage) {
			// not allowed to manage this comment
			header('Location: ' . BASE_URL . '/admin/manage-comments.php');
			exit();
		}

		if ($action === 'delete') {
			$stmt = $pdo->prepare('DELETE FROM comments WHERE id = ?');
			$stmt->execute([$commentId]);
		}

		if ($action === 'hide') {
			$stmt = $pdo->prepare("UPDATE comments SET status = 'hidden' WHERE id = ?");
			$stmt->execute([$commentId]);
		}

		if ($action === 'pin') {
			$stmt = $pdo->prepare("UPDATE comments SET status = 'pinned' WHERE id = ?");
			$stmt->execute([$commentId]);
		}

		if ($action === 'show') {
			$stmt = $pdo->prepare("UPDATE comments SET status = 'visible' WHERE id = ?");
			$stmt->execute([$commentId]);
		}
	}
}

$commentsStmt = $pdo->query(
	"SELECT comments.*, users.username, posts.title AS post_title
	FROM comments
	JOIN users ON comments.user_id = users.id
	JOIN posts ON comments.post_id = posts.id
	ORDER BY comments.created_at DESC"
);

$comments = $commentsStmt->fetchAll();

// build a tree so replies are shown nested under their parents
$commentTree = buildCommentTree($comments);

// helper to render admin comment tree with action buttons only for owners/admin
function renderAdminCommentTree(array $comments, $depth = 0)
{
	foreach ($comments as $comment) {
		$commentClass = $depth > 0 ? 'comment comment-reply' : 'comment';
		?>
		<div class="<?= $commentClass ?>">
			<div class="comment__content">
				<p><strong><?= htmlspecialchars($comment['username']) ?></strong> on <?= htmlspecialchars($comment['post_title']) ?></p>
				<p>Status: <?= htmlspecialchars($comment['status']) ?></p>
				<p><?= htmlspecialchars($comment['content']) ?></p>
			</div>

			<?php $isOwner = isAdmin() || (isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] === (int) $comment['user_id']); ?>

			<?php if ($isOwner): ?>
				<div class="admin-comment-actions">
					<form method="POST" class="comment-action-form">
						<?= csrf_field() ?>
						<input type="hidden" name="comment_id" value="<?= (int) $comment['id'] ?>">
						<input type="hidden" name="comment_action" value="hide">
						<button type="submit">Hide</button>
					</form>

					<form method="POST" class="comment-action-form">
						<?= csrf_field() ?>
						<input type="hidden" name="comment_id" value="<?= (int) $comment['id'] ?>">
						<input type="hidden" name="comment_action" value="show">
						<button type="submit">Show</button>
					</form>

					<form method="POST" class="comment-action-form">
						<?= csrf_field() ?>
						<input type="hidden" name="comment_id" value="<?= (int) $comment['id'] ?>">
						<input type="hidden" name="comment_action" value="pin">
						<button type="submit">Pin</button>
					</form>

					<form method="POST" class="comment-action-form">
						<?= csrf_field() ?>
						<input type="hidden" name="comment_id" value="<?= (int) $comment['id'] ?>">
						<input type="hidden" name="comment_action" value="delete">
						<button type="submit">Delete</button>
					</form>
				</div>
			<?php endif; ?>

			<?php if (!empty($comment['replies'])): ?>
				<div class="comment-children">
					<?php renderAdminCommentTree($comment['replies'], $depth + 1); ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}

include '../includes/header.php';
?>

<section class="admin-shell">
<?php $adminSidebarActive = 'manage-comments'; include '../includes/admin-sidebar.php'; ?>

	<main class="admin-main">

<h1>Manage Comments</h1>
<?php renderAdminCommentTree($commentTree); ?>

	</main>
</section>

<?php include '../includes/footer.php'; ?>