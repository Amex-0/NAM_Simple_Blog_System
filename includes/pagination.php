<?php

function renderPagination($currentPage, $totalPages, $baseUrl)
{
    if ($totalPages <= 1) {
        return '';
    }

    $links = ['<nav class="pagination">'];

    for ($page = 1; $page <= $totalPages; $page++) {
        $class = $page === (int) $currentPage ? ' class="active"' : '';
        $links[] = '<a' . $class . ' href="' . htmlspecialchars($baseUrl) . '?page=' . $page . '">' . $page . '</a>';
    }

    $links[] = '</nav>';

    return implode('', $links);
}

?>