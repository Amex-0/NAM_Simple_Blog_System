<?php

require '../includes/permissions.php';
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/upload.php';
require_once '../includes/csrf.php';

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT * FROM posts
    WHERE id = ?"
);

$stmt->execute([$id]);

$post = $stmt->fetch();

if (!$post || !canManagePost($post['author_id'])) {
    header('Location: dashboard.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $message = 'Invalid security token.';
    } else {

        $title = sanitize($_POST['title'] ?? '');
        $content = sanitize($_POST['content'] ?? '');
        $category = sanitize($_POST['category'] ?? '');
        $tags = sanitize($_POST['tags'] ?? '');
        $status = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
        $slug = slugify($title);
        $featuredImage = handleUpload($_FILES['featured_image'] ?? [], __DIR__ . '/../uploads/posts');

        if ($featuredImage === null) {
            $featuredImage = $post['featured_image'] ?? null;
        }

        $update = $pdo->prepare(
            "UPDATE posts
            SET title = ?, content = ?, status = ?, category = ?, tags = ?, featured_image = ?, slug = ?
            WHERE id = ?"
        );

        $update->execute([
            $title,
            $content,
            $status,
            $category ?: null,
            $tags ?: null,
            $featuredImage,
            $slug,
            $id
        ]);

        header("Location: dashboard.php");
        exit();
    }
}
?>

<?php include '../includes/header.php'; ?>

<form method="POST" enctype="multipart/form-data">

    <?= csrf_field() ?>

    <input type="text"
    name="title"
    value="<?= htmlspecialchars($post['title']) ?>">

        <textarea name="content">
<?= htmlspecialchars($post['content']) ?>
    </textarea>

        <input type="text" name="category" value="<?= htmlspecialchars($post['category'] ?? '') ?>" placeholder="Category">

        <input type="text" name="tags" value="<?= htmlspecialchars($post['tags'] ?? '') ?>" placeholder="Tags, comma separated">

        <input type="file" name="featured_image" accept="image/*">

        <?php if (!empty($post['featured_image'])): ?>

            <p>Current image: <?= htmlspecialchars($post['featured_image']) ?></p>

        <?php endif; ?>

        <select name="status">
            <option value="published" <?= (($post['status'] ?? 'published') === 'published') ? 'selected' : '' ?>>Publish</option>
            <option value="draft" <?= (($post['status'] ?? '') === 'draft') ? 'selected' : '' ?>>Save Draft</option>
        </select>

    <button type="submit">
        Update
    </button>

</form>

<?php include '../includes/footer.php'; ?>