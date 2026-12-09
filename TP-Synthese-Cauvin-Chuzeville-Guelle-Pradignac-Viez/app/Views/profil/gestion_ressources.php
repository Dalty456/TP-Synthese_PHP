<?= $this->extend('layouts/default') ?>

<?= $this->section('title') ?>Gestion des ressources associées<?= $this->endSection() ?>

<?= $this->section('backUrl') ?><?= site_url('profil') ?><?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link href="<?= base_url('assets/css/gestion-ressources.css') ?>" rel="stylesheet" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<h2>Gérer vos ressources associées</h2>

<?= form_open('profil/mettre-a-jour-ressources', ['id' => 'resources-form', 'data-teacher-resources' => json_encode($teacherResources)]) ?>
    <div class="form-group">
        <label for="semester-select">Sélectionnez un semestre</label>
        <?= form_dropdown('semester', $semesters, old('semester') ?? '', ['id' => 'semester-select', 'class' => 'form-select']) ?>
    </div>

    <ul id="resources-list">
        <!-- Ressources chargées dynamiquement par JS -->
    </ul>
    <button type="submit" class="btn btn-primary">Enregistrer</button>
<?= form_close() ?>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/gestion-ressources.js') ?>"></script>
<?= $this->endSection() ?>
