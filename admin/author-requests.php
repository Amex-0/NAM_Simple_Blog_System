<?php

require '../includes/permissions.php';
require '../includes/db.php';
require '../includes/functions.php';
require_once '../includes/csrf.php';

requireAdmin();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!csrf_validate($_POST['csrf_token'] ?? '')) {
		$message = 'Invalid security token.';
	} else {
		$requestId = (int) ($_POST['request_id'] ?? 0);
		$action = $_POST['request_action'] ?? '';

		if ($requestId > 0 && in_array($action, ['approve', 'reject'], true)) {
			try {
				$pdo->beginTransaction();

				$requestStmt = $pdo->prepare(
					"SELECT id, user_id, status
					FROM author_requests
					WHERE id = ?
					LIMIT 1"
				);
				$requestStmt->execute([$requestId]);
				$request = $requestStmt->fetch();

				if (!$request || $request['status'] !== 'pending') {
					$pdo->rollBack();
					$message = 'That request has already been reviewed.';
				} else {
					$newStatus = $action === 'approve' ? 'approved' : 'rejected';
					$userRole = $action === 'approve' ? 'author' : 'reader';

					$updateRequestStmt = $pdo->prepare(
						"UPDATE author_requests
						SET status = ?, reviewed_at = NOW()
						WHERE id = ?"
					);
					$updateRequestStmt->execute([$newStatus, $requestId]);

					$updateUserStmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
					$updateUserStmt->execute([$userRole, (int) $request['user_id']]);

					$pdo->commit();
					$message = $action === 'approve' ? 'Author request approved.' : 'Author request rejected.';
				}
			} catch (PDOException $e) {
				if ($pdo->inTransaction()) {
					$pdo->rollBack();
				}
				$message = 'Unable to update the request right now.';
			}
		}
	}
}

$requestsStmt = $pdo->query(
	"SELECT author_requests.id, author_requests.message, author_requests.status, author_requests.created_at, author_requests.reviewed_at,
		users.username, users.email
	FROM author_requests
	JOIN users ON author_requests.user_id = users.id
	ORDER BY author_requests.created_at DESC"
);
$requests = $requestsStmt->fetchAll();

include '../includes/header.php';
?>

<section class="admin-shell">
<?php $adminSidebarActive = 'author-requests'; include '../includes/admin-sidebar.php'; ?>

	<main class="admin-main">
		<section class="page-hero">
			<div>
				<p class="eyebrow">Admin Review</p>
				<h1>Author Requests</h1>
				<p class="hero-copy">Review user requests for author access and approve or reject them from one place.</p>
			</div>
			<div class="hero-panel">
				<strong><?= count(array_filter($requests, static function ($request) { return $request['status'] === 'pending'; })) ?></strong>
				<span>Pending requests</span>
			</div>
		</section>

		<?php if (!empty($message)): ?>
			<p class="message message--success"><?= htmlspecialchars($message) ?></p>
		<?php endif; ?>

		<section class="post-card admin-panel">
			<div class="admin-table-wrap">
				<table>
					<thead>
						<tr>
							<th>Username</th>
							<th>Email</th>
							<th>Request Date</th>
							<th>Message</th>
							<th>Status</th>
							<th>Action</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($requests as $request): ?>
							<tr>
								<td><?= htmlspecialchars($request['username']) ?></td>
								<td><?= htmlspecialchars($request['email']) ?></td>
								<td><?= date('M j, Y', strtotime($request['created_at'])) ?></td>
								<td><?= htmlspecialchars($request['message'] ?: '—') ?></td>
								<td><?= htmlspecialchars($request['status']) ?></td>
								<td>
									<?php if ($request['status'] === 'pending'): ?>
										<div class="approval-actions">
											<form method="POST" class="approval-action-form">
												<?= csrf_field() ?>
												<input type="hidden" name="request_id" value="<?= (int) $request['id'] ?>">
												<input type="hidden" name="request_action" value="reject">
												<button type="submit">Reject</button>
											</form>
											<form method="POST" class="approval-action-form">
												<?= csrf_field() ?>
												<input type="hidden" name="request_id" value="<?= (int) $request['id'] ?>">
												<input type="hidden" name="request_action" value="approve">
												<button type="submit">Approve</button>
											</form>
										</div>
									<?php else: ?>
										<span><?= htmlspecialchars($request['status']) ?></span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</section>
	</main>
</section>

<?php include '../includes/footer.php'; ?>
