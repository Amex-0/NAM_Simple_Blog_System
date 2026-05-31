<?php

function validateRequired($value)
{
    return trim((string) $value) !== '';
}

function validateEmail($value)
{
    return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
}

function validatePassword($value)
{
    return is_string($value) && strlen($value) >= 8;
}

function validateImage($file)
{
    if (empty($file['name'])) {
        return false;
    }

    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    return in_array($extension, $allowed, true) && ($file['size'] ?? 0) <= 2 * 1024 * 1024;
}

?>