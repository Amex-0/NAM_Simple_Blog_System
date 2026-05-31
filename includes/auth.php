<?php

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

if (empty($_SESSION['user_id'])) {
	header('Location: ' . BASE_URL . '/login.php');
	exit();
}

?>
