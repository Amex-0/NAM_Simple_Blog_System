<?php

require '../includes/permissions.php';
require '../includes/db.php';
require_once '../includes/site-settings.php';
require_once '../includes/csrf.php';
requireAuthorOrAdmin();

$message = '';

$siteSettings = getSiteSettings($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!csrf_validate($_POST['csrf_token'] ?? '')) {
		$message = 'Invalid security token.';
	} else {
		$siteTitle = trim($_POST['site_title'] ?? 'NAM Blog');
		$siteTagline = trim($_POST['site_tagline'] ?? 'Simple blog');
		$themeColor = trim($_POST['theme_color'] ?? '#35639a');

		$siteTitle = $siteTitle !== '' ? $siteTitle : 'NAM Blog';
		$siteTagline = $siteTagline !== '' ? $siteTagline : 'Simple blog';
		$themeColor = $themeColor !== '' ? $themeColor : '#35639a';

		$stmt = $pdo->prepare(
			"INSERT INTO site_settings (id, site_title, site_tagline, theme_color)
			VALUES (1, ?, ?, ?)
			ON DUPLICATE KEY UPDATE
			site_title = VALUES(site_title),
			site_tagline = VALUES(site_tagline),
			theme_color = VALUES(theme_color)"
		);
		$stmt->execute([$siteTitle, $siteTagline, $themeColor]);

		$siteSettings = getSiteSettings($pdo, true);
		$message = 'Settings saved.';
	}
}

$siteTitle = $siteSettings['site_title'];
$siteTagline = $siteSettings['site_tagline'];
$themeColor = $siteSettings['theme_color'];

include '../includes/header.php';
?>

<section class="admin-shell">
<?php $adminSidebarActive = 'settings'; include '../includes/admin-sidebar.php'; ?>

	<main class="admin-main">
		<section class="page-hero">
			<div>
				<p class="eyebrow">Settings</p>
				<h1>Site Settings</h1>
				<p class="hero-copy">Customize title, tagline, and brand color from one panel.</p>
			</div>
			<div class="hero-panel">
				<strong>Live</strong>
				<span>Preview mode</span>
			</div>
		</section>

		<?php if (!empty($message)): ?>
			<p class="message message--success"><?= htmlspecialchars($message) ?></p>
		<?php endif; ?>

		<form method="POST" class="settings-layout">
			<?= csrf_field() ?>

			<div class="settings-main">
				<label>Site Title</label>
				<input type="text" name="site_title" value="<?= htmlspecialchars($siteTitle) ?>">

				<label>Site Tagline</label>
				<input type="text" name="site_tagline" value="<?= htmlspecialchars($siteTagline) ?>">

				<label>Theme Color</label>
				<input type="text" name="theme_color" value="<?= htmlspecialchars($themeColor) ?>">
			</div>

			<aside class="settings-preview">
				<p class="eyebrow">Theme Color Preview</p>
				<div class="settings-swatches">
					<span style="background: <?= htmlspecialchars($themeColor) ?>"></span>
					<span style="background: #244669"></span>
					<span style="background: #f3f7fc"></span>
				</div>
				<button type="submit">Save Settings</button>
			</aside>
		</form>
	</main>
</section>

<?php include '../includes/footer.php'; ?>