<?php
// Les informations de l'utilisateur viennent de la session (remplie à la
// connexion) : le layout n'interroge plus la base de données.
$session = session();
$role = $session->get('fonction');
$photo = $session->get('photo');
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>MySGRDS | <?= $this->renderSection('title') ?></title>
    <meta name="description" content="Application MySGRDS" />
    <link rel="icon" href="<?= base_url('Logo.ico') ?>" />
    <link href="<?= base_url('assets/lib/bootstrap/css/bootstrap.min.css') ?>" rel="stylesheet" />
    <link href="<?= base_url('assets/css/default.css') ?>" rel="stylesheet" />
    <link href="<?= base_url('assets/css/header.css') ?>" rel="stylesheet" />
    <link href="<?= base_url('assets/css/footer.css') ?>" rel="stylesheet" />
    <link href="<?= base_url('assets/css/pagination.css') ?>" rel="stylesheet" />
    <?= $this->renderSection('styles') ?>
</head>

<body class="d-flex flex-column min-vh-100" data-base-url="<?= esc(rtrim(site_url(), '/') . '/', 'attr') ?>">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg my-navbar">
        <div class="container-fluid d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <?php $backUrl = $this->renderSection('backUrl'); ?>
                <?php if (!empty(trim($backUrl))): ?>
                    <a class="btn btn-square me-2" href="<?= esc($backUrl, 'attr') ?>"><span class="arrow-left">←</span></a>
                <?php endif; ?>
                <?php $segment1 = uri_string() === '' ? '' : explode('/', uri_string())[0]; ?>
                <a class="btn btn-custom me-2 <?= ($segment1 == 'rattrapage') ? 'active' : '' ?>" href="<?= site_url('rattrapage') ?>">Rattrapage</a>
                <a class="btn btn-custom me-2 <?= ($segment1 == 'ds') ? 'active' : '' ?>" href="<?= site_url('ds') ?>">DS</a>
                <?php if ($role === 'DE'): ?>
                    <a class="btn btn-custom me-2 <?= ($segment1 == 'gestion') ? 'active' : '' ?>" href="<?= site_url('gestion/enseignants') ?>">Gestion</a>
                <?php endif; ?>
            </div>
            <div class="navbar-title">
                <?= $this->renderSection('navbarTitle') ?>
            </div>
            <?php $pageType = $this->renderSection('pageType'); ?>
            <div class="d-flex align-items-center navbar-user">
                <?php if ($pageType === 'ds' && $role === 'DE'): ?>
                    <a class="btn btn-custom me-2" href="<?= site_url('ds/ajouter') ?>">+ Ajouter un DS</a>
                <?php endif; ?>

                <?php if ($session->get('connected')): ?>
                    <div class="navbar-profile-name">
                        <div><?= esc($session->get('prenom')) ?></div>
                        <div><?= esc($session->get('nom')) ?></div>
                    </div>
                <?php endif; ?>

                <a class="btn btn-custom-profile" href="<?= site_url('profil') ?>">
                    <img class="navbar-profile-img" src="<?= esc(!empty($photo) ? base_url($photo) : base_url('assets/images/avatar-defaut.svg'), 'attr') ?>" alt="Profil" />
                </a>
            </div>
        </div>
    </nav>
    <!-- Contenu principal -->
    <main class="container my-4 flex-grow-1">
        <?= $this->include('layouts/_flash') ?>
        <?= $this->renderSection('content') ?>
    </main>
    <!-- Footer -->
    <footer class="footer-iae">
        <div class="container">
            <p class="mb-0">&copy; <?= date('Y') ?> MySGRDS</p>
        </div>
    </footer>
    <script src="<?= base_url('assets/lib/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
    <?= $this->renderSection('scripts') ?>
</body>

</html>
