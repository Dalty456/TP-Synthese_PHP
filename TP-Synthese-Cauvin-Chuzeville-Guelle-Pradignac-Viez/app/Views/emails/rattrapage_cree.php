<?= $this->extend('emails/_layout') ?>
<?= $this->section('content') ?>
<p>Bonjour <?= esc($student['prenom'] . ' ' . $student['nom']) ?>,</p>
<p>Un rattrapage a été programmé pour le DS du <?= esc(date('d/m/Y', strtotime($rattrapage['date_ds']))) ?>.</p>
<?= $this->include('emails/_rattrapage') ?>
<?= $this->endSection() ?>
