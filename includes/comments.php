<?php

function buildCommentTree(array $comments, $parentId = null)
{
    $branch = [];

    foreach ($comments as $comment) {
        if ((string) ($comment['parent_id'] ?? '') === (string) $parentId) {
            $comment['replies'] = buildCommentTree($comments, $comment['id']);
            $branch[] = $comment;
        }
    }

    return $branch;
}

function renderCommentTree(array $comments, $postId, $depth = 0)
{
    foreach ($comments as $comment) {
        $commentClass = $depth > 0 ? 'comment comment-reply' : 'comment';
        ?>
        <div class="<?= $commentClass ?>">
            <div class="comment__content">
                <?php $commentData = $comment; include __DIR__ . '/../templates/comment.php'; ?>
            </div>
            <?php if (!empty($_SESSION['user_id'])): ?>
                <div class="comment__reply">
                    <button type="button" class="comment__reply-toggle" aria-expanded="false">Reply</button>
                    <form method="POST" class="comment__reply-form" hidden>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="reply_comment">
                        <input type="hidden" name="parent_id" value="<?= (int) $comment['id'] ?>">
                        <input type="hidden" name="post_id" value="<?= (int) $postId ?>">
                        <textarea name="content" placeholder="Reply to this comment"></textarea>
                        <div class="comment__reply-actions">
                            <button type="button" class="comment__reply-cancel">Cancel</button>
                            <button type="submit">Reply</button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
            <?php if (!empty($comment['replies'])): ?>
                <div class="comment-children">
                    <?php renderCommentTree($comment['replies'], $postId, $depth + 1); ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }
}

?>

<script>
document.addEventListener('click', function (event) {
    const cancel = event.target.closest('.comment__reply-cancel');
    if (cancel) {
        const replyArea = cancel.closest('.comment__reply');
        const replyForm = replyArea ? replyArea.querySelector('.comment__reply-form') : null;
        const toggle = replyArea ? replyArea.querySelector('.comment__reply-toggle') : null;

        if (replyForm) {
            replyForm.hidden = true;
        }

        if (toggle) {
            toggle.setAttribute('aria-expanded', 'false');
        }

        if (replyForm) {
            const textarea = replyForm.querySelector('textarea');
            if (textarea) {
                textarea.value = '';
            }
        }

        return;
    }

    const toggle = event.target.closest('.comment__reply-toggle');
    if (!toggle) {
        return;
    }

    const replyArea = toggle.closest('.comment__reply');
    const replyForm = replyArea ? replyArea.querySelector('.comment__reply-form') : null;

    if (!replyForm) {
        return;
    }

    const isOpen = !replyForm.hasAttribute('hidden');
    replyForm.hidden = isOpen;
    toggle.setAttribute('aria-expanded', String(!isOpen));

    if (!isOpen) {
        const textarea = replyForm.querySelector('textarea');
        if (textarea) {
            textarea.focus();
        }
    }
});
</script>