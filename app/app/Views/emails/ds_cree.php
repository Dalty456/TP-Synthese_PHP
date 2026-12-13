<?= $this->extend('emails/_layout') ?>
<?= $this->section('content') ?>
<p>Bonjour <?= esc($ds['enseignant_prenom']) ?>,</p>
<p>Un nouveau DS vous concernant a été enregistré.</p>
<?= $this->include('emails/_ds') ?>
<?= $this->endSection() ?>
