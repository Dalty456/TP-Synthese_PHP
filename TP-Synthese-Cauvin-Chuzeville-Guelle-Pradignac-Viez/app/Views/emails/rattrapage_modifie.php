<?= $this->extend('emails/_layout') ?>
<?= $this->section('content') ?>
<p>Bonjour <?= esc($student['prenom'] . ' ' . $student['nom']) ?>,</p>
<p>Le rattrapage du DS du <?= esc(date('d/m/Y', strtotime($rattrapage['date_ds']))) ?> a été modifié. Voici ses modalités à jour.</p>
<?= $this->include('emails/_rattrapage') ?>
<?= $this->endSection() ?>
