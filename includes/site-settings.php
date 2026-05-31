<?php

require_once __DIR__ . '/db.php';

function defaultSiteSettings()
{
	return [
		'site_title' => 'NAM Blog',
		'site_tagline' => 'Simple blog',
		'theme_color' => '#35639a',
	];
}

function getSiteSettings(PDO $pdo, bool $refresh = false)
{
	static $cachedSettings = null;

	if (!$refresh && $cachedSettings !== null) {
		return $cachedSettings;
	}

	try {
		$stmt = $pdo->query(
			'SELECT site_title, site_tagline, theme_color
			FROM site_settings
			WHERE id = 1
			LIMIT 1'
		);
		$settings = $stmt->fetch() ?: [];
	} catch (PDOException $e) {
		$settings = [];
	}

	$cachedSettings = array_merge(defaultSiteSettings(), $settings);
	return $cachedSettings;
}
