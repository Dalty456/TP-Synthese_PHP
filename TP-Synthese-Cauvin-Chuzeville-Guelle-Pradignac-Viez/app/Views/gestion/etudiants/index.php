<?= $this->extend('layouts/default') ?>

<?= $this->section('title') ?>Gestion des étudiants<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link href="<?= base_url('assets/css/gestion.css') ?>" rel="stylesheet" />
<?= $this->endSection() ?>

<?= $this->section('navbarTitle') ?>MySGRDS | Gestion<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $this->setVar('onglet', 'etudiants') ?>
<?= $this->include('gestion/_onglets') ?>

<div class="gestion-barre">
    <?= form_open('gestion/etudiants', ['method' => 'get', 'class' => 'gestion-recherche']) ?>
        <input type="text" name="keyword" class="form-control" placeholder="Rechercher (code, nom, email)" value="<?= esc($keyword, 'attr') ?>">
        <select name="semester" class="form-select">
            <option value="">Tous les semestres</option>
            <?php foreach ($semesters as $code => $label): ?>
                <option value="<?= esc($code, 'attr') ?>" <?= $semester === $code ? 'selected' : '' ?>><?= esc($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-warning">Rechercher</button>
        <a href="<?= site_url('gestion/etudiants') ?>" class="btn btn-outline-secondary">Réinitialiser</a>
    <?= form_close() ?>
    <div class="d-flex gap-2">
        <a href="<?= site_url('gestion/etudiants/importer') ?>" class="btn btn-outline-dark">Importer (CSV)</a>
        <a href="<?= site_url('gestion/etudiants/ajouter') ?>" class="btn btn-success">+ Ajouter un étudiant</a>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-striped align-middle gestion-table">
        <thead>
            <tr>
                <th class="gestion-photo-colonne">Photo</th>
                <th>Identifiant</th>
                <th>Nom</th>
                <th>Prénom</th>
                <th>Email</th>
                <th>Semestre</th>
                <th>Classe</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($etudiants)): ?>
                <tr><td colspan="8" class="text-center text-muted">Aucun étudiant trouvé</td></tr>
            <?php endif; ?>
            <?php foreach ($etudiants as $etudiant): ?>
                <tr>
                    <td><img src="<?= esc(photo_etudiant_url($etudiant), 'attr') ?>" alt="" class="gestion-photo" loading="lazy"></td>
                    <td><?= esc($etudiant['code']) ?></td>
                    <td><?= esc(strtoupper($etudiant['nom'])) ?></td>
                    <td><?= esc($etudiant['prenom']) ?></td>
                    <td class="cellule-longue" title="<?= esc($etudiant['email'], 'attr') ?>"><?= esc($etudiant['email']) ?></td>
                    <td><?= esc($etudiant['semestre']) ?></td>
                    <td><?= esc($etudiant['classe']) ?></td>
                    <td class="text-end gestion-actions">
                        <a href="<?= site_url('gestion/etudiants/modifier/' . $etudiant['code']) ?>" class="btn btn-sm btn-outline-primary">Modifier</a>
                        <?= form_open('gestion/etudiants/supprimer/' . $etudiant['code'], ['class' => 'd-inline', 'data-confirm' => 'Supprimer cet étudiant ?']) ?>
                            <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                        <?= form_close() ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="pagination-container"><?= $pager->links('default', 'sgrds_full') ?></div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/gestion.js') ?>"></script>
<?= $this->endSection() ?>
