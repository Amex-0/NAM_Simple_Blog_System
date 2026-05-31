<?php

function sanitize($data)
{
    return trim($data);
}

function excerpt($content, $length = 100)
{
    $content = trim(strip_tags($content));

    if (function_exists('mb_substr')) {
        return mb_substr($content, 0, $length);
    }

    return substr($content, 0, $length);
}

function slugify($value)
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/i', '-', $value);
    $value = trim($value, '-');

    return $value !== '' ? $value : 'post';
}

function recordPostView(PDO $pdo, $postId)
{
    $visitorHash = hash(
        'sha256',
        session_id() . '|' . ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? '')
    );

    $stmt = $pdo->prepare(
        "INSERT INTO post_views (post_id, user_id, visitor_hash)
        VALUES (?, ?, ?)"
    );

    $stmt->execute([
        (int) $postId,
        !empty($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null,
        $visitorHash
    ]);
}

function ensureUniqueSlug(PDO $pdo, $baseSlug, $postId = null)
{
    $slug = $baseSlug;
    $i = 0;

    while (true) {
        $params = [$slug];
        $sql = "SELECT id FROM posts WHERE slug = ?";

        if ($postId) {
            $sql .= " AND id != ?";
            $params[] = (int) $postId;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        if (!$stmt->fetch()) {
            return $slug;
        }

        $i++;
        $slug = $baseSlug . '-' . $i;
    }
}
?>