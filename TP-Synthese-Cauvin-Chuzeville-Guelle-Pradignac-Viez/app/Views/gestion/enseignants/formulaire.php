<?php
/**
 * Formulaire de création / modification d'un enseignant.
 *
 * @var array|null $enseignant ligne existante (null en création)
 * @var array      $ressources ressources par semestre
 * @var array      $selection  codes des ressources associées
 */
$edition = $enseignant !== null;
$cochees = (array) (old('ressources') ?? $selection);
$estSoiMeme = $edition && $enseignant['code'] === session()->get('code');
?>
<?= $this->extend('layouts/default') ?>

<?= $this->section('title') ?><?= $edition ? 'Modifier un enseignant' : 'Ajouter un enseignant' ?><?= $this->endSection() ?>

<?= $this->section('backUrl') ?><?= site_url('gestion/enseignants') ?><?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link href="<?= base_url('assets/css/gestion.css') ?>" rel="stylesheet" />
<?= $this->endSection() ?>

<?= $this->section('navbarTitle') ?>MySGRDS | Gestion<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="gestion-formulaire">
    <h1 class="h4 mb-3"><?= $edition ? 'Modifier ' . esc($enseignant['prenom'] . ' ' . $enseignant['nom']) : 'Ajouter un enseignant' ?></h1>

    <?php if (! $edition): ?>
        <p class="text-muted">L'enseignant recevra un mail pour choisir son mot de passe.</p>
    <?php endif; ?>

    <?php if (validation_errors() !== []): ?>
        <div class="alert alert-danger"><?= validation_list_errors() ?></div>
    <?php endif; ?>

    <?= form_open($edition ? 'gestion/enseignants/modifier/' . $enseignant['code'] : 'gestion/enseignants/sauvegarder') ?>
        <div class="mb-3">
            <label for="code" class="form-label">Identifiant</label>
            <input type="text" id="code" name="code" class="form-control" maxlength="10"
                   placeholder="<?= $edition ? '' : 'Généré automatiquement si laissé vide' ?>"
                   value="<?= esc(old('code', $enseignant['code'] ?? ''), 'attr') ?>" <?= $edition ? 'readonly' : '' ?>>
            <?php if (! $edition): ?>
                <div class="form-text">Laissez vide pour générer l'identifiant (initiales + numéro, ex. lp000009).</div>
            <?php endif; ?>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="nom" class="form-label">Nom</label>
                <input type="text" id="nom" name="nom" class="form-control" required maxlength="50" value="<?= esc(old('nom', $enseignant['nom'] ?? ''), 'attr') ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label for="prenom" class="form-label">Prénom</label>
                <input type="text" id="prenom" name="prenom" class="form-control" required maxlength="50" value="<?= esc(old('prenom', $enseignant['prenom'] ?? ''), 'attr') ?>">
            </div>
        </div>
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" class="form-control" required maxlength="100" value="<?= esc(old('email', $enseignant['email'] ?? ''), 'attr') ?>">
        </div>
        <div class="mb-3">
            <label for="fonction" class="form-label">Rôle</label>
            <?php $fonction = old('fonction', $enseignant['fonction'] ?? 'ENS'); ?>
            <select id="fonction" name="fonction" class="form-select" <?= $estSoiMeme ? 'disabled' : '' ?>>
                <option value="ENS" <?= $fonction === 'ENS' ? 'selected' : '' ?>>Enseignant</option>
                <option value="DE" <?= $fonction === 'DE' ? 'selected' : '' ?>>Directeur des études</option>
            </select>
            <?php if ($estSoiMeme): ?>
                <div class="form-text">Vous ne pouvez pas modifier votre propre rôle.</div>
            <?php endif; ?>
        </div>

        <fieldset class="mb-3">
            <legend class="form-label fs-6">Ressources enseignées</legend>
            <?php foreach ($ressources as $semestre => $liste): ?>
                <details class="gestion-semestre" <?= array_intersect(array_keys($liste), $cochees) !== [] ? 'open' : '' ?>>
                    <summary><?= esc($semestre) ?></summary>
                    <?php foreach ($liste as $codeRessource => $nomRessource): ?>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="ressources[]" id="res-<?= esc($codeRessource, 'attr') ?>"
                                   value="<?= esc($codeRessource, 'attr') ?>" <?= in_array($codeRessource, $cochees, true) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="res-<?= esc($codeRessource, 'attr') ?>"><?= esc($codeRessource . ' ' . $nomRessource) ?></label>
                        </div>
                    <?php endforeach; ?>
                </details>
            <?php endforeach; ?>
        </fieldset>

        <button type="submit" class="btn btn-success"><?= $edition ? 'Enregistrer' : 'Créer l\'enseignant' ?></button>
        <a href="<?= site_url('gestion/enseignants') ?>" class="btn btn-outline-secondary">Annuler</a>
    <?= form_close() ?>
</div>
<?= $this->endSection() ?>
