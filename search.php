<?php

require 'includes/db.php';
require 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$query = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$tag = trim($_GET['tag'] ?? '');
$date = trim($_GET['date'] ?? '');

$categoriesStmt = $pdo->query(
    "SELECT DISTINCT category
    FROM posts
    WHERE (status = 'published' OR status IS NULL)
    AND category IS NOT NULL
    AND TRIM(category) <> ''
    ORDER BY category ASC"
);
$categories = $categoriesStmt->fetchAll();

$conditions = ["(posts.status = 'published' OR posts.status IS NULL)"];
$params = [];

if ($query !== '') {
    $conditions[] = "(
        posts.title LIKE ? OR
        posts.content LIKE ? OR
        users.username LIKE ? OR
        posts.category LIKE ? OR
        posts.tags LIKE ?
    )";
    $like = '%' . $query . '%';
    $params = array_merge($params, [$like, $like, $like, $like, $like]);
}

if ($category !== '') {
    $conditions[] = 'posts.category = ?';
    $params[] = $category;
}

if ($tag !== '') {
    $conditions[] = "FIND_IN_SET(?, REPLACE(posts.tags, ' ', ''))";
    $params[] = $tag;
}

if ($date !== '') {
    $conditions[] = 'DATE(posts.created_at) = ?';
    $params[] = $date;
}

$sql = "SELECT posts.*, users.username
FROM posts
JOIN users ON posts.author_id = users.id
WHERE " . implode(' AND ', $conditions) . "
ORDER BY posts.created_at DESC
LIMIT 24";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$posts = $stmt->fetchAll();

$filtersApplied = $query !== '' || $category !== '' || $tag !== '' || $date !== '';

include 'includes/header.php';
?>

<section class="search-shell">
    <section class="search-hero">
        <div>
            <p class="eyebrow">Blogs</p>
            <h1>Find posts by keyword or filter</h1>
            <p class="hero-copy">Search by title, body, author, category, tag, or publication date.</p>
        </div>

        <div class="hero-panel">
            <strong><?= count($posts) ?></strong>
            <span><?= $filtersApplied ? 'Matching posts' : 'Latest posts shown' ?></span>
        </div>
    </section>

    <form method="GET" class="search-filters">
        <div>
            <label for="search-query">Search</label>
            <input id="search-query" type="search" name="q" value="<?= htmlspecialchars($query) ?>" placeholder="Search posts">
        </div>

        <div>
            <label for="search-category">Category</label>
            <select id="search-category" name="category">
                <option value="">All categories</option>
                <?php foreach ($categories as $row): ?>
                    <?php $categoryName = $row['category']; ?>
                    <option value="<?= htmlspecialchars($categoryName) ?>" <?= $category === $categoryName ? 'selected' : '' ?>>
                        <?= htmlspecialchars($categoryName) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="search-tag">Tag</label>
            <input id="search-tag" type="text" name="tag" value="<?= htmlspecialchars($tag) ?>" placeholder="php, design, news">
        </div>

        <div>
            <label for="search-date">Date</label>
            <input id="search-date" type="date" name="date" value="<?= htmlspecialchars($date) ?>">
        </div>

        <div class="search-actions">
            <button type="submit">Filter</button>
            <?php if ($filtersApplied): ?>
                <a class="button button--ghost" href="<?= BASE_URL ?>/search.php">Clear</a>
            <?php endif; ?>
        </div>
    </form>

    <section class="search-results">
        <?php if (empty($posts)): ?>
            <div class="post-card search-empty">
                <p class="eyebrow">No results</p>
                <h2>No posts matched your search.</h2>
                <p class="hero-copy">Try a different keyword, category, tag, or date.</p>
            </div>
        <?php else: ?>
            <div class="search-results-grid">
                <?php foreach ($posts as $post): ?>
                    <?php $postCardClass = 'post-card--featured post-card--search'; ?>
                    <?php include 'templates/post-card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</section>

<script src="<?= BASE_URL ?>/assets/js/search.js"></script>

<?php include 'includes/footer.php'; ?><?php

require 'includes/db.php';
require 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$query = trim($_GET['q'] ?? '');

$stmt = $pdo->prepare(
    "SELECT posts.*, users.username
    FROM posts
    JOIN users ON posts.author_id = users.id
    WHERE (posts.status = 'published' OR posts.status IS NULL)
    AND (
        posts.title LIKE :query OR
        posts.content LIKE :query OR
        users.username LIKE :query OR
        posts.category LIKE :query OR
        posts.tags LIKE :query
    )
    ORDER BY posts.created_at DESC"
);

$stmt->bindValue(':query', '%' . $query . '%', PDO::PARAM_STR);
$stmt->execute();

$posts = $stmt->fetchAll();

include 'includes/header.php';
?>

<h1>Blogs</h1>

<form method="GET">
    <input type="search" name="q" value="<?= htmlspecialchars($query) ?>" placeholder="Search posts">
    <button type="submit">Blogs</button>
</form>

<?php foreach ($posts as $post): ?>
    <?php include 'templates/post-card.php'; ?>
<?php endforeach; ?>

<script src="<?= BASE_URL ?>/assets/js/search.js"></script>

<?php include 'includes/footer.php'; ?>