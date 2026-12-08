<?= $this->extend('layouts/default') ?>

<?= $this->section('title') ?>Gestion des enseignants<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link href="<?= base_url('assets/css/gestion.css') ?>" rel="stylesheet" />
<?= $this->endSection() ?>

<?= $this->section('navbarTitle') ?>MySGRDS | Gestion<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $this->setVar('onglet', 'enseignants') ?>
<?= $this->include('gestion/_onglets') ?>

<div class="gestion-barre">
    <?= form_open('gestion/enseignants', ['method' => 'get', 'class' => 'gestion-recherche']) ?>
        <input type="text" name="keyword" class="form-control" placeholder="Rechercher (code, nom, email)" value="<?= esc($keyword, 'attr') ?>">
        <button type="submit" class="btn btn-warning">Rechercher</button>
        <a href="<?= site_url('gestion/enseignants') ?>" class="btn btn-outline-secondary">Réinitialiser</a>
    <?= form_close() ?>
    <a href="<?= site_url('gestion/enseignants/ajouter') ?>" class="btn btn-success">+ Ajouter un enseignant</a>
</div>

<div class="table-responsive">
    <table class="table table-striped align-middle gestion-table">
        <thead>
            <tr>
                <th>Identifiant</th>
                <th>Nom</th>
                <th>Prénom</th>
                <th>Email</th>
                <th>Rôle</th>
                <th>Ressources</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($enseignants)): ?>
                <tr><td colspan="7" class="text-center text-muted">Aucun enseignant trouvé</td></tr>
            <?php endif; ?>
            <?php foreach ($enseignants as $enseignant): ?>
                <tr>
                    <td><?= esc($enseignant['code']) ?></td>
                    <td><?= esc(strtoupper($enseignant['nom'])) ?></td>
                    <td><?= esc($enseignant['prenom']) ?></td>
                    <td class="cellule-longue" title="<?= esc($enseignant['email'], 'attr') ?>"><?= esc($enseignant['email']) ?></td>
                    <td><?= $enseignant['fonction'] === 'DE' ? 'Directeur des études' : 'Enseignant' ?></td>
                    <td><?= esc($enseignant['nb_ressources']) ?></td>
                    <td class="text-end gestion-actions">
                        <a href="<?= site_url('gestion/enseignants/modifier/' . $enseignant['code']) ?>" class="btn btn-sm btn-outline-primary">Modifier</a>
                        <?php if ($enseignant['code'] !== session()->get('code')): ?>
                            <?= form_open('gestion/enseignants/supprimer/' . $enseignant['code'], ['class' => 'd-inline', 'data-confirm' => 'Supprimer cet enseignant ?']) ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                            <?= form_close() ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="pagination-container"><?= $pager->links('default', 'default_full') ?></div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/gestion.js') ?>"></script>
<?= $this->endSection() ?>
