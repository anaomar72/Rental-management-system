<?php
require __DIR__ . '/includes/init.php';

// Only our own Logout button can log a user out, not a link on another website.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (csrfIsValid() || sentFromOurSite()) {
        logOut();
        setFlash('success', 'You are signed out.');
    } else {
        setFlash('error', 'You are not signed out yet. Please press Logout again.');
    }
}

redirect('login.php');
