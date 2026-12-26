<?php
// For pages that everyone can open. Signed-in users keep their sidebar, visitors get the public header.
// Set $currentUser = currentUser() first, plus the same values as for app-header.php.
if ($currentUser) {
    require __DIR__ . '/app-header.php';
} else {
    require __DIR__ . '/public-header.php';
    echo '<div class="pd" style="max-width:1240px;margin:0 auto;width:100%;padding:36px 32px 80px;display:flex;flex-direction:column;gap:24px">';
}
