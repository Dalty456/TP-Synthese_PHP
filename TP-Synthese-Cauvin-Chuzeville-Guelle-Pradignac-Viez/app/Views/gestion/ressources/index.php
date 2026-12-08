<?= $this->extend('layouts/default') ?>

<?= $this->section('title') ?>Gestion des ressources<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link href="<?= base_url('assets/css/gestion.css') ?>" rel="stylesheet" />
<?= $this->endSection() ?>

<?= $this->section('navbarTitle') ?>MySGRDS | Gestion<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $this->setVar('onglet', 'ressources') ?>
<?= $this->include('gestion/_onglets') ?>

<div class="gestion-barre">
    <?= form_open('gestion/ressources', ['method' => 'get', 'class' => 'gestion-recherche']) ?>
        <input type="text" name="keyword" class="form-control" placeholder="Rechercher (code, nom)" value="<?= esc($keyword, 'attr') ?>">
        <select name="semester" class="form-select">
            <option value="">Tous les semestres</option>
            <?php foreach ($semesters as $code => $label): ?>
                <option value="<?= esc($code, 'attr') ?>" <?= $semester === $code ? 'selected' : '' ?>><?= esc($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-warning">Rechercher</button>
        <a href="<?= site_url('gestion/ressources') ?>" class="btn btn-outline-secondary">Réinitialiser</a>
    <?= form_close() ?>
    <a href="<?= site_url('gestion/ressources/ajouter') ?>" class="btn btn-success">+ Ajouter une ressource</a>
</div>

<div class="table-responsive">
    <table class="table table-striped align-middle gestion-table">
        <thead>
            <tr>
                <th>Code</th>
                <th>Nom</th>
                <th>DS</th>
                <th>Enseignants</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($ressources)): ?>
                <tr><td colspan="5" class="text-center text-muted">Aucune ressource trouvée</td></tr>
            <?php endif; ?>
            <?php foreach ($ressources as $ressource): ?>
                <tr>
                    <td><?= esc($ressource['coderessource']) ?></td>
                    <td class="cellule-longue" title="<?= esc($ressource['nomressource'], 'attr') ?>"><?= esc($ressource['nomressource']) ?></td>
                    <td><?= esc($ressource['nb_ds']) ?></td>
                    <td><?= esc($ressource['nb_enseignants']) ?></td>
                    <td class="text-end gestion-actions">
                        <a href="<?= site_url('gestion/ressources/modifier/' . $ressource['coderessource']) ?>" class="btn btn-sm btn-outline-primary">Modifier</a>
                        <?= form_open('gestion/ressources/supprimer/' . $ressource['coderessource'], ['class' => 'd-inline', 'data-confirm' => 'Supprimer cette ressource ?']) ?>
                            <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                        <?= form_close() ?>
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
