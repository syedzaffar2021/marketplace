<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? ($tenant['name'] ?? 'Store')) ?></title>
    <?php if (! empty($prefs['noindex'])): ?>
    <meta name="robots" content="noindex,nofollow">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= asset('admin/volt/css/volt.css') ?>">
    <link rel="stylesheet" href="<?= asset('app/css/app.css') ?>">
</head>
<body class="bg-soft">
<main class="min-vh-100">
    <?= $this->renderSection('shop_content') ?>
</main>
</body>
</html>
