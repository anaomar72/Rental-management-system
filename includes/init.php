<?php
// Every page starts by loading this one file.

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/navigation.php';
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/rentals.php';

finishEndedRentals();
