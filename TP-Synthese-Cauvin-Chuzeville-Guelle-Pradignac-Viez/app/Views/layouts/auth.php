<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MySGRDS | <?= $this->renderSection('title') ?></title>
    <link rel="icon" href="<?= base_url('Logo.ico') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/fonts.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
</head>
<body>

<div class="auth-container">
    <?= $this->renderSection('content') ?>
</div>

</body>
</html>
