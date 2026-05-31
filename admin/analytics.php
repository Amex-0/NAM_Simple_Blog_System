<?php

require '../includes/permissions.php';
require '../includes/db.php';

requireAuthorOrAdmin();

$totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalPosts = (int) $pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn();
$totalComments = (int) $pdo->query('SELECT COUNT(*) FROM comments')->fetchColumn();
$totalLikes = (int) $pdo->query('SELECT COUNT(*) FROM post_likes')->fetchColumn();

$mostViewedStmt = $pdo->query(
    "SELECT posts.title, COUNT(post_views.id) AS views
    FROM posts
    JOIN post_views ON post_views.post_id = posts.id
    GROUP BY posts.id
    ORDER BY views DESC
    LIMIT 1"
);
$mostViewedPost = $mostViewedStmt->fetch() ?: ['title' => 'No views yet', 'views' => 0];

$mostActiveAuthorStmt = $pdo->query(
    "SELECT users.username, COUNT(posts.id) AS post_count
    FROM users
    JOIN posts ON posts.author_id = users.id
    GROUP BY users.id
    ORDER BY post_count DESC
    LIMIT 1"
);
$mostActiveAuthor = $mostActiveAuthorStmt->fetch() ?: ['username' => 'No authors yet', 'post_count' => 0];

$todayVisitorsStmt = $pdo->query(
    "SELECT COUNT(DISTINCT visitor_hash)
    FROM post_views
    WHERE DATE(viewed_at) = CURDATE()"
);
$dailyVisitors = (int) $todayVisitorsStmt->fetchColumn();

$dailyViewsStmt = $pdo->query(
    "SELECT DATE(viewed_at) AS day, COUNT(*) AS views
    FROM post_views
    WHERE viewed_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(viewed_at)
    ORDER BY day ASC"
);
$dailyViews = $dailyViewsStmt->fetchAll();

$categoryBreakdownStmt = $pdo->query(
    "SELECT CASE
        WHEN category IS NULL OR TRIM(category) = '' THEN 'Uncategorized'
        ELSE category
    END AS category_name,
    COUNT(*) AS total
    FROM posts
    GROUP BY CASE
        WHEN category IS NULL OR TRIM(category) = '' THEN 'Uncategorized'
        ELSE category
    END
    ORDER BY total DESC
    LIMIT 5"
);
$categoryBreakdown = $categoryBreakdownStmt->fetchAll();

$postsPerDayStmt = $pdo->query(
    "SELECT DATE(created_at) AS day, COUNT(*) AS total
    FROM posts
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at)
    ORDER BY day ASC"
);
$postsPerDay = $postsPerDayStmt->fetchAll();

$viewLabels = [];
$viewCounts = [];
foreach ($dailyViews as $row) {
    $viewLabels[] = date('M j', strtotime($row['day']));
    $viewCounts[] = (int) $row['views'];
}

$categoryLabels = [];
$categoryCounts = [];
foreach ($categoryBreakdown as $row) {
    $categoryLabels[] = $row['category_name'];
    $categoryCounts[] = (int) $row['total'];
}

$postDayLabels = [];
$postDayCounts = [];
foreach ($postsPerDay as $row) {
    $postDayLabels[] = date('M j', strtotime($row['day']));
    $postDayCounts[] = (int) $row['total'];
}

include '../includes/header.php';
?>

<section class="admin-shell">
<?php $adminSidebarActive = 'analytics'; include '../includes/admin-sidebar.php'; ?>

    <main class="admin-main">
        <section class="page-hero">
            <div>
                <p class="eyebrow">Insights</p>
                <h1>Analytics</h1>
                <p class="hero-copy">Track readers, content performance, and author activity at a glance.</p>
            </div>
            <div class="hero-panel">
                <strong><?= $dailyVisitors ?></strong>
                <span>Today's visitors</span>
            </div>
        </section>

        <div class="stats-grid admin-stats-grid">
            <div class="stat-card"><span class="kpi-label">Users</span><strong><?= $totalUsers ?></strong><span>Total Users</span></div>
            <div class="stat-card"><span class="kpi-label">Posts</span><strong><?= $totalPosts ?></strong><span>Total Posts</span></div>
            <div class="stat-card"><span class="kpi-label">Views</span><strong><?= array_sum($viewCounts) ?></strong><span>7-Day Views</span></div>
            <div class="stat-card"><span class="kpi-label">Active</span><strong><?= $dailyVisitors ?></strong><span>Active Users</span></div>
        </div>

        <section class="analytics-matrix">
            <div class="post-card analytics-chart-card">
                <div class="analytics-card-header">
                    <div>
                        <p class="eyebrow">Daily Visitors</p>
                        <h2>Traffic trend</h2>
                    </div>
                </div>
                <canvas id="trafficChart" height="130"></canvas>
            </div>

            <div class="post-card analytics-chart-card">
                <div class="analytics-card-header">
                    <div>
                        <p class="eyebrow">Post Volume</p>
                        <h2>Posts over time</h2>
                    </div>
                </div>
                <canvas id="postsChart" height="130"></canvas>
            </div>

            <div class="post-card analytics-chart-card">
                <div class="analytics-card-header">
                    <div>
                        <p class="eyebrow">Category Split</p>
                        <h2>Popular categories</h2>
                    </div>
                </div>
                <canvas id="categoryChart" height="130"></canvas>
            </div>

            <div class="analytics-side">
                <div class="post-card analytics-insight">
                    <p class="eyebrow">Top post</p>
                    <h2><?= htmlspecialchars($mostViewedPost['title']) ?></h2>
                    <p class="analytics-number"><strong><?= (int) $mostViewedPost['views'] ?></strong> views</p>
                </div>

                <div class="post-card analytics-insight">
                    <p class="eyebrow">Top author</p>
                    <h2><?= htmlspecialchars($mostActiveAuthor['username']) ?></h2>
                    <p class="analytics-number"><strong><?= (int) $mostActiveAuthor['post_count'] ?></strong> posts</p>
                </div>
            </div>
        </section>
    </main>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const trafficChart = document.getElementById('trafficChart');
if (trafficChart) {
    new Chart(trafficChart, {
        type: 'line',
        data: {
            labels: <?= json_encode($viewLabels) ?>,
            datasets: [{
                label: 'Post Views',
                data: <?= json_encode($viewCounts) ?>,
                borderColor: '#1f4b99',
                backgroundColor: 'rgba(31, 75, 153, 0.18)',
                fill: true,
                tension: 0.35
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(31, 35, 40, 0.08)' },
                    ticks: { color: '#66707a' }
                },
                x: {
                    grid: { display: false },
                    ticks: { color: '#66707a' }
                }
            }
        }
    });
}

const postsChart = document.getElementById('postsChart');
if (postsChart) {
    new Chart(postsChart, {
        type: 'bar',
        data: {
            labels: <?= json_encode($postDayLabels) ?>,
            datasets: [{
                label: 'Posts',
                data: <?= json_encode($postDayCounts) ?>,
                backgroundColor: '#7ca0ca'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } }
        }
    });
}

const categoryChart = document.getElementById('categoryChart');
if (categoryChart) {
    new Chart(categoryChart, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($categoryLabels) ?>,
            datasets: [{
                data: <?= json_encode($categoryCounts) ?>,
                backgroundColor: ['#35639a', '#4f7eb2', '#7ca0ca', '#a1bbd8', '#c8d7e8']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });
}
</script>

<?php include '../includes/footer.php'; ?>
