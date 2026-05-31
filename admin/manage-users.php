<?php

require '../includes/permissions.php';
require '../includes/db.php';
requireAdmin();

$search = trim($_GET['search'] ?? '');
$roleFilter = trim($_GET['role'] ?? '');

$where = [];
$params = [];

if ($search !== '') {
	$where[] = '(users.username LIKE ? OR users.email LIKE ?)';
	$params[] = '%' . $search . '%';
	$params[] = '%' . $search . '%';
}

if (in_array($roleFilter, ['reader', 'author', 'admin'], true)) {
	$where[] = 'users.role = ?';
	$params[] = $roleFilter;
}

$sql = "SELECT users.id, users.username, users.email, users.role, users.created_at,
		COUNT(DISTINCT posts.id) AS posts_count,
		COUNT(DISTINCT comments.id) AS comments_count
	FROM users
	LEFT JOIN posts ON posts.author_id = users.id
	LEFT JOIN comments ON comments.user_id = users.id";

if (!empty($where)) {
	$sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' GROUP BY users.id ORDER BY users.created_at DESC LIMIT 150';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

include '../includes/header.php';
?>

<section class="admin-shell">
<?php $adminSidebarActive = 'manage-users'; include '../includes/admin-sidebar.php'; ?>

	<main class="admin-main">
		<section class="page-hero">
			<div>
				<p class="eyebrow">Manage Users</p>
				<h1>Users Table</h1>
				<p class="hero-copy">Review accounts, filter by role, and inspect publishing activity.</p>
			</div>
			<div class="hero-panel">
				<strong><?= count($users) ?></strong>
				<span>Users shown</span>
			</div>
		</section>

		<form method="GET" class="users-filter-bar">
			<div class="users-filter-row">
				<input type="text" name="search" placeholder="Search username or email" value="<?= htmlspecialchars($search) ?>">
				<select name="role">
					<option value="">All roles</option>
					<option value="reader" <?= $roleFilter === 'reader' ? 'selected' : '' ?>>Reader</option>
					<option value="author" <?= $roleFilter === 'author' ? 'selected' : '' ?>>Author</option>
					<option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
				</select>
				<button type="submit">Filter</button>
			</div>
		</form>

		<section class="post-card admin-panel">
			<div class="admin-table-wrap">
				<table>
					<thead>
						<tr>
							<th>Username</th>
							<th>Email</th>
							<th>Role</th>
							<th>Posts</th>
							<th>Comments</th>
							<th>Joined</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($users as $user): ?>
							<tr>
								<td><?= htmlspecialchars($user['username']) ?></td>
								<td><?= htmlspecialchars($user['email']) ?></td>
								<td><?= htmlspecialchars(ucfirst($user['role'])) ?></td>
								<td><?= (int) $user['posts_count'] ?></td>
								<td><?= (int) $user['comments_count'] ?></td>
								<td><?= date('M j, Y', strtotime($user['created_at'])) ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</section>
	</main>
</section>

<?php include '../includes/footer.php'; ?>