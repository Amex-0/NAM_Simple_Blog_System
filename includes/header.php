<!DOCTYPE html>
<html lang="en">
<head>

    <?php require_once __DIR__ . '/../config.php'; ?>
    <?php require_once __DIR__ . '/site-settings.php'; ?>

    <?php $siteSettings = getSiteSettings($pdo); ?>
    <?php $pageTitle = $pageTitle ?? $siteSettings['site_title']; ?>
    <?php $pageDescription = $pageDescription ?? $siteSettings['site_tagline']; ?>

    <meta charset="UTF-8">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <meta name="description" content="<?= htmlspecialchars($pageDescription) ?>">

    <link rel="stylesheet"
    href="<?= BASE_URL ?>/assets/css/style.css">

    <style>
        :root {
            --accent: <?= htmlspecialchars($siteSettings['theme_color']) ?>;
        }
    </style>

</head>
<body>

<nav>

    <div class="nav-inner">

    <a class="nav-brand" href="<?= BASE_URL ?>/index.php"><?= htmlspecialchars($siteSettings['site_title']) ?></a>

    <div class="nav-links">
        <a href="<?= BASE_URL ?>/index.php">Home</a>
        <?php if (!empty($_SESSION['user_id'])): ?>
            <?php if (in_array($_SESSION['role'] ?? 'reader', ['author', 'admin'], true)): ?>
                <a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/search.php">Blogs</a>
        <?php endif; ?>
    </div>

    <div class="nav-actions">

    <?php if(isset($_SESSION['user_id'])): ?>

        <?php if (in_array($_SESSION['role'] ?? 'reader', ['author', 'admin'], true)): ?>
            <a href="<?= BASE_URL ?>/admin/drafts.php">
                Drafts
            </a>
        <?php endif; ?>

        <a href="<?= BASE_URL ?>/bookmarks.php">
            Bookmarks
        </a>

        <a href="<?= BASE_URL ?>/logout.php">
            Logout
        </a>

        <a href="<?= BASE_URL ?>/profile.php">
            Profile
        </a>

    <?php else: ?>

        <a href="<?= BASE_URL ?>/login.php">
            Login
        </a>

        <a href="<?= BASE_URL ?>/register.php">
            Register
        </a>

    <?php endif; ?>

    </div>

    </div>

</nav>

<div class="container">