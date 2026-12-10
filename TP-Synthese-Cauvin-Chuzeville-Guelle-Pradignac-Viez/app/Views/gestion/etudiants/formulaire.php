<?php
/**
 * Formulaire de création / modification d'un étudiant.
 *
 * @var array|null $etudiant  ligne existante (null en création)
 * @var array      $semesters semestres (code => libellé)
 */
$edition = $etudiant !== null;
$semestre = old('semestre', $etudiant['semestre'] ?? '');
?>
<?= $this->extend('layouts/default') ?>

<?= $this->section('title') ?><?= $edition ? 'Modifier un étudiant' : 'Ajouter un étudiant' ?><?= $this->endSection() ?>

<?= $this->section('backUrl') ?><?= site_url('gestion/etudiants') ?><?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link href="<?= base_url('assets/css/gestion.css') ?>" rel="stylesheet" />
<?= $this->endSection() ?>

<?= $this->section('navbarTitle') ?>MySGRDS | Gestion<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="gestion-formulaire">
    <h1 class="h4 mb-3"><?= $edition ? 'Modifier ' . esc($etudiant['prenom'] . ' ' . $etudiant['nom']) : 'Ajouter un étudiant' ?></h1>

    <?= form_open_multipart($edition ? 'gestion/etudiants/modifier/' . $etudiant['code'] : 'gestion/etudiants/sauvegarder') ?>
        <div class="mb-3">
            <label for="code" class="form-label">Identifiant</label>
            <input type="text" id="code" name="code" class="form-control" required maxlength="10" placeholder="Ex : ab123456"
                   value="<?= esc(old('code', $etudiant['code'] ?? ''), 'attr') ?>" <?= $edition ? 'readonly' : '' ?>>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="nom" class="form-label">Nom</label>
                <input type="text" id="nom" name="nom" class="form-control" required maxlength="50" value="<?= esc(old('nom', $etudiant['nom'] ?? ''), 'attr') ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label for="prenom" class="form-label">Prénom</label>
                <input type="text" id="prenom" name="prenom" class="form-control" required maxlength="50" value="<?= esc(old('prenom', $etudiant['prenom'] ?? ''), 'attr') ?>">
            </div>
        </div>
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" class="form-control" required maxlength="100" value="<?= esc(old('email', $etudiant['email'] ?? ''), 'attr') ?>">
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="semestre" class="form-label">Semestre</label>
                <select id="semestre" name="semestre" class="form-select" required>
                    <option value="">Choisir…</option>
                    <?php foreach ($semesters as $code => $label): ?>
                        <option value="<?= esc($code, 'attr') ?>" <?= $semestre === $code ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label for="classe" class="form-label">Classe</label>
                <input type="text" id="classe" name="classe" class="form-control" maxlength="5" placeholder="Ex : A1" value="<?= esc(old('classe', $etudiant['classe'] ?? ''), 'attr') ?>">
            </div>
        </div>
        <div class="mb-3 gestion-photo-champ">
            <img src="<?= esc(photo_etudiant_url($etudiant ?? []), 'attr') ?>" alt="" class="gestion-photo gestion-photo-grande">
            <div>
                <label for="photo" class="form-label">Photo</label>
                <input type="file" id="photo" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp">
                <div class="form-text">Facultative. JPG, PNG ou WebP, 2 Mo au plus.</div>
                <?php if (! empty($etudiant['photo'])): ?>
                    <div class="form-check mt-2">
                        <input type="checkbox" id="supprimer_photo" name="supprimer_photo" value="1" class="form-check-input">
                        <label for="supprimer_photo" class="form-check-label">Supprimer la photo actuelle</label>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <button type="submit" class="btn btn-success"><?= $edition ? 'Enregistrer' : 'Ajouter l\'étudiant' ?></button>
        <a href="<?= site_url('gestion/etudiants') ?>" class="btn btn-outline-secondary">Annuler</a>
    <?= form_close() ?>
</div>
<?= $this->endSection() ?>
