<?php
$adminSidebarActive = $adminSidebarActive ?? 'dashboard';
$isAdminUser = isAdmin();
?>

<aside class="admin-sidebar">
    <div class="admin-sidebar__brand">NAM Blog</div>
    <p class="admin-sidebar__role"><?= $isAdminUser ? 'Administrator' : 'Author' ?></p>

    <nav class="admin-nav-links">
        <a href="<?= BASE_URL ?>/admin/dashboard.php" class="<?= $adminSidebarActive === 'dashboard' ? 'is-active' : '' ?>"><span class="nav-icon">⌂</span><span>Dashboard</span></a>
        <?php if ($isAdminUser): ?>
            <a href="<?= BASE_URL ?>/admin/analytics.php" class="<?= $adminSidebarActive === 'analytics' ? 'is-active' : '' ?>"><span class="nav-icon">◫</span><span>Analytics</span></a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/admin/manage-posts.php" class="<?= $adminSidebarActive === 'manage-posts' ? 'is-active' : '' ?>"><span class="nav-icon">✎</span><span>Manage Posts</span></a>
        <a href="<?= BASE_URL ?>/admin/manage-comments.php" class="<?= $adminSidebarActive === 'manage-comments' ? 'is-active' : '' ?>"><span class="nav-icon">💬</span><span>Manage Comments</span></a>
        <?php if ($isAdminUser): ?>
            <a href="<?= BASE_URL ?>/admin/author-requests.php" class="<?= $adminSidebarActive === 'author-requests' ? 'is-active' : '' ?>"><span class="nav-icon">✓</span><span>Author Requests</span></a>
            <a href="<?= BASE_URL ?>/admin/manage-users.php" class="<?= $adminSidebarActive === 'manage-users' ? 'is-active' : '' ?>"><span class="nav-icon">👥</span><span>Manage Users</span></a>
            <a href="<?= BASE_URL ?>/admin/settings.php" class="<?= $adminSidebarActive === 'settings' ? 'is-active' : '' ?>"><span class="nav-icon">⚙</span><span>Settings</span></a>
        <?php endif; ?>
        <?php if (isAuthor()): ?>
            <a href="<?= BASE_URL ?>/admin/create-post.php" class="<?= $adminSidebarActive === 'create-post' ? 'is-active' : '' ?>"><span class="nav-icon">＋</span><span>Create Post</span></a>
        <?php endif; ?>
    </nav>

    <div class="admin-sidebar__card">
        <span>Signed in as</span>
        <strong><?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></strong>
    </div>
</aside>