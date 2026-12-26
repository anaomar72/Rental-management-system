<?php // The top of every HTML page. Needs $pageTitle. Form pages also set $usesForms = true. ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="<?= asset('css/fonts.css') ?>">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<script src="<?= asset('js/jquery.min.js') ?>" defer></script>
<script src="<?= asset('js/app.js') ?>" defer></script>
<script src="<?= asset('js/api.js') ?>" defer></script>
<?php if (!empty($usesForms)): ?>
<script src="<?= asset('js/forms.js') ?>" defer></script>
<?php endif; ?>
</head>
<body data-api="<?= url('api/properties.php') ?>" data-login="<?= url('login.php') ?>" data-csrf="<?= csrfToken() ?>">
