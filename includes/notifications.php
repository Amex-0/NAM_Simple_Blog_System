<?php

function queueNotification($message)
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION['notifications'][] = $message;
}

function pullNotifications()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $notifications = $_SESSION['notifications'] ?? [];
    unset($_SESSION['notifications']);

    return $notifications;
}

?>