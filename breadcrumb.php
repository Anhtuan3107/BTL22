<?php
function generateBreadcrumb($pages = []) {
    $output = '<div class="breadcrumb">';
    $lastIndex = count($pages) - 1;
    foreach ($pages as $index => $page) {
        if ($index === $lastIndex) {
            // Phần tử cuối cùng là <span>
            $output .= '<span>' . htmlspecialchars($page['title']) . '</span>';
        } else {
            // Các phần tử trước đó là <a>
            $output .= '<a href="' . htmlspecialchars($page['url']) . '">' . htmlspecialchars($page['title']) . '</a>';
        }
    }
    $output .= '</div>';
    return $output;
}
?>