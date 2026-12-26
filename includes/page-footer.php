<?php
// Closes what page-header.php opened.
if ($currentUser) {
    require __DIR__ . '/app-footer.php';
} else {
    echo '</div>';
    require __DIR__ . '/public-footer.php';
}
