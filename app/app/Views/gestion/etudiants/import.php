<?php
/**
 * Import en masse des étudiants depuis un fichier CSV.
 *
 * @var list<string> $colonnes  colonnes obligatoires
 * @var int          $maxLignes nombre maximal d'étudiants par fichier
 */
?>
<?= $this->extend('layouts/default') ?>

<?= $this->section('title') ?>Importer des étudiants<?= $this->endSection() ?>

<?= $this->section('backUrl') ?><?= site_url('gestion/etudiants') ?><?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link href="<?= base_url('assets/css/gestion.css') ?>" rel="stylesheet" />
<?= $this->endSection() ?>

<?= $this->section('navbarTitle') ?>MySGRDS | Gestion<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="gestion-formulaire">
    <h1 class="h4 mb-3">Importer des étudiants (CSV)</h1>

    <p>
        Une ligne d'en-tête puis un étudiant par ligne, séparateur <code>;</code> ou <code>,</code>.
        Colonnes obligatoires : <code><?= esc(implode(';', $colonnes)) ?></code>, colonne facultative : <code>classe</code>.
        Le semestre s'écrit <code>S1</code> à <code>S6</code>.
    </p>
    <ul>
        <li>Un étudiant dont l'identifiant existe déjà est <strong>mis à jour</strong> (changement de semestre à la rentrée) ; sinon il est créé.</li>
        <li>Si une ligne est en erreur, <strong>aucun étudiant n'est importé</strong> : les erreurs sont listées avec leur numéro de ligne.</li>
        <li><?= esc((string) $maxLignes) ?> étudiants et 1 Mo au plus par fichier. Les photos s'ajoutent ensuite fiche par fiche.</li>
    </ul>
    <p><a href="<?= site_url('gestion/etudiants/modele-csv') ?>">Télécharger un fichier modèle</a></p>

    <?= form_open_multipart('gestion/etudiants/importer') ?>
        <div class="mb-3">
            <label for="fichier" class="form-label">Fichier CSV</label>
            <input type="file" id="fichier" name="fichier" class="form-control" accept=".csv,.txt,text/csv" required>
        </div>

        <button type="submit" class="btn btn-success">Importer</button>
        <a href="<?= site_url('gestion/etudiants') ?>" class="btn btn-outline-secondary">Annuler</a>
    <?= form_close() ?>
</div>
<?= $this->endSection() ?>
