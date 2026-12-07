<?= $this->extend('emails/_layout') ?>
<?= $this->section('content') ?>
<p>Bonjour <?= esc($ds['enseignant_prenom']) ?>,</p>
<p>Un DS vous concernant a été modifié. Voici ses informations à jour.</p>
<?= $this->include('emails/_ds') ?>
<?= $this->endSection() ?>
