<?php $postCardClass = $postCardClass ?? 'post-card--featured'; ?>

<article class="post-card <?= htmlspecialchars($postCardClass) ?>">
    <div class="post-card__body">
        <div class="post-card__meta">
            <span>By <?= htmlspecialchars($post['username']) ?></span>
            <?php if (!empty($post['category'])): ?>
                <span><?= htmlspecialchars($post['category']) ?></span>
            <?php endif; ?>
        </div>

        <?php $titleBg = !empty($post['featured_image']) ? BASE_URL . '/uploads/posts/' . rawurlencode($post['featured_image']) : ''; ?>
        <div class="post-card__title" <?= $titleBg ? 'style="--post-card-bg: url(' . htmlspecialchars($titleBg) . ');"' : '' ?>>
            <h2><?= htmlspecialchars($post['title']) ?></h2>
        </div>

        <p><?= htmlspecialchars(excerpt($post['content'] ?? '')) ?></p>

        <div class="post-card__actions">
            <a class="button button--ghost" href="<?= BASE_URL ?>/<?= !empty($post['slug']) ? 'post.php?slug=' . urlencode($post['slug']) : 'post.php?id=' . $post['id'] ?>">Read More</a>
        </div>
    </div>
</article>