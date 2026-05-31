<?php

require '../includes/permissions.php';
require '../includes/db.php';
require '../includes/functions.php';
require '../includes/upload.php';
require_once '../includes/csrf.php';

requireAuthorOrAdmin();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $message = 'Invalid security token.';
    } else {
        $title = sanitize($_POST['title'] ?? '');
        $content = sanitize($_POST['content'] ?? '');
        $category = sanitize($_POST['category'] ?? '');
        $tags = sanitize($_POST['tags'] ?? '');
        $status = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';

        if ($title === '' || $content === '') {
            $message = 'Title and content are required.';
        } else {
            $baseSlug = slugify($title);
            $slug = ensureUniqueSlug($pdo, $baseSlug);
            $featuredImage = handleUpload($_FILES['featured_image'] ?? [], __DIR__ . '/../uploads/posts');

            $stmt = $pdo->prepare(
                "INSERT INTO posts
                (title, content, author_id, status, category, tags, featured_image, slug)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $title,
                $content,
                $_SESSION['user_id'],
                $status,
                $category ?: null,
                $tags ?: null,
                $featuredImage,
                $slug
            ]);

            $message = $status === 'draft' ? 'Draft saved.' : 'Post created.';
        }
    }
}

include '../includes/header.php';
?>

<section class="admin-compose-shell">
<?php $adminSidebarActive = 'create-post'; include '../includes/admin-sidebar.php'; ?>

    <div class="admin-main">
        <section class="page-hero">
            <div>
                <p class="eyebrow">Create Post</p>
                <h1>Write New Article</h1>
                <p class="hero-copy">Write and publish from one editor screen.</p>
            </div>
            <div class="hero-panel">
                <strong><?= isAdmin() ? 'Admin' : 'Author' ?></strong>
                <span>Publishing role</span>
            </div>
        </section>

        <?php if (!empty($message)): ?>
            <p class="message message--success"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="compose-grid">
            <?= csrf_field() ?>

            <div class="compose-main">
                <label>Title</label>
                <input type="text" name="title" placeholder="Title" required>

                <label>Category</label>
                <input type="text" name="category" placeholder="Category">

                <label>Tags</label>
                <input type="text" name="tags" placeholder="tag-one, tag-two">

                <label>Body</label>
                <textarea name="content" placeholder="Write your post content..." required></textarea>
            </div>

            <aside class="compose-side">
                <label>Thumbnail Upload</label>
                <input type="file" name="featured_image" accept="image/*">

                <label>Status</label>
                <select name="status">
                    <option value="published">Publish</option>
                    <option value="draft">Save Draft</option>
                </select>

                <button type="submit">Save</button>
            </aside>
        </form>
    </div>
</section>

<?php include '../includes/footer.php'; ?>