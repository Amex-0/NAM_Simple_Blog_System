<?php

require_once __DIR__ . '/auth.php';

function currentUserRole()
{
    if (empty($_SESSION['user_id'])) {
        return 'reader';
    }

    static $loadedUserId = null;
    static $loadedRole = null;

    if ($loadedUserId !== (int) $_SESSION['user_id']) {
        if (isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
            $stmt = $GLOBALS['pdo']->prepare('SELECT role FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([(int) $_SESSION['user_id']]);
            $loadedRole = $stmt->fetchColumn() ?: ($_SESSION['role'] ?? 'reader');
            $_SESSION['role'] = $loadedRole;
        } else {
            $loadedRole = $_SESSION['role'] ?? 'reader';
        }

        $loadedUserId = (int) $_SESSION['user_id'];
    }

    return $loadedRole ?? ($_SESSION['role'] ?? 'reader');
}

function isAdmin()
{
    return currentUserRole() === 'admin';
}

function isAuthor()
{
    return in_array(currentUserRole(), ['author', 'admin'], true);
}

function ownsPost($authorId)
{
    return isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] === (int) $authorId;
}

function canManagePost($authorId)
{
    return isAdmin() || ownsPost($authorId);
}

function requireAuthorOrAdmin()
{
    if (!isAuthor()) {
        header('Location: ' . BASE_URL . '/index.php');
        exit();
    }
}

function requireAdmin()
{
    if (!isAdmin()) {
        header('Location: ' . BASE_URL . '/index.php');
        exit();
    }
}

?>