<?php

function handleUpload($file, $targetDirectory)
{
    if (
        empty($file['name']) ||
        !isset($file['tmp_name']) ||
        ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
    ) {
        return null;
    }

    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if ($extension === '' && function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            $mimeMap = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/gif' => 'gif',
                'image/webp' => 'webp',
            ];

            if (isset($mimeMap[$mimeType])) {
                $extension = $mimeMap[$mimeType];
            }
        }
    }

    if (!in_array($extension, $allowedExtensions, true)) {
        return null;
    }

    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        return null;
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        return null;
    }

    if (!is_dir($targetDirectory) && !mkdir($targetDirectory, 0777, true) && !is_dir($targetDirectory)) {
        return null;
    }

    if (!is_writable($targetDirectory)) {
        @chmod($targetDirectory, 0777);
    }

    $fileName = uniqid('upload_', true) . '.' . $extension;
    $destination = rtrim($targetDirectory, '/') . '/' . $fileName;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return $fileName;
    }

    if (is_file($file['tmp_name']) && copy($file['tmp_name'], $destination)) {
        return $fileName;
    }

    return null;
}

?>