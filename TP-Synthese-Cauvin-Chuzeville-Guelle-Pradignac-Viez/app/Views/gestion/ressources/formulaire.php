<?php
/**
 * Formulaire de création / modification d'une ressource.
 *
 * @var array|null $ressource ligne existante (null en création)
 */
$edition = $ressource !== null;
?>
<?= $this->extend('layouts/default') ?>

<?= $this->section('title') ?><?= $edition ? 'Modifier une ressource' : 'Ajouter une ressource' ?><?= $this->endSection() ?>

<?= $this->section('backUrl') ?><?= site_url('gestion/ressources') ?><?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link href="<?= base_url('assets/css/gestion.css') ?>" rel="stylesheet" />
<?= $this->endSection() ?>

<?= $this->section('navbarTitle') ?>MySGRDS | Gestion<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="gestion-formulaire">
    <h1 class="h4 mb-3"><?= $edition ? 'Modifier ' . esc($ressource['coderessource']) : 'Ajouter une ressource' ?></h1>

    <?php if (validation_errors() !== []): ?>
        <div class="alert alert-danger"><?= validation_list_errors() ?></div>
    <?php endif; ?>

    <?= form_open($edition ? 'gestion/ressources/modifier/' . $ressource['coderessource'] : 'gestion/ressources/sauvegarder') ?>
        <div class="mb-3">
            <label for="code" class="form-label">Code</label>
            <input type="text" id="code" name="code" class="form-control" required maxlength="5" placeholder="R1.01"
                   value="<?= esc(old('code', $ressource['coderessource'] ?? ''), 'attr') ?>" <?= $edition ? 'readonly' : '' ?>>
            <div class="form-text">Le code détermine le semestre (R1.xx pour S1) et ne peut plus être modifié ensuite.</div>
        </div>
        <div class="mb-3">
            <label for="nom" class="form-label">Nom</label>
            <input type="text" id="nom" name="nom" class="form-control" required maxlength="100" value="<?= esc(old('nom', $ressource['nomressource'] ?? ''), 'attr') ?>">
        </div>
        <button type="submit" class="btn btn-success"><?= $edition ? 'Enregistrer' : 'Ajouter la ressource' ?></button>
        <a href="<?= site_url('gestion/ressources') ?>" class="btn btn-outline-secondary">Annuler</a>
    <?= form_close() ?>
</div>
<?= $this->endSection() ?>
