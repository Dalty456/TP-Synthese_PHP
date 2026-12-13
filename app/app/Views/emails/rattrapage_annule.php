<?= $this->extend('emails/_layout') ?>
<?= $this->section('content') ?>
<p>Bonjour <?= esc($student['prenom'] . ' ' . $student['nom']) ?>,</p>
<p>Vous n'êtes plus convoqué(e) au rattrapage du DS du <?= esc(date('d/m/Y', strtotime($rattrapage['date_ds']))) ?>
(<?= esc($rattrapage['coderessource']) ?> <?= esc($rattrapage['nomressource']) ?>),
initialement prévu le <?= esc(date('d/m/Y', strtotime($rattrapage['date_rattrapage']))) ?>.</p>
<?= $this->endSection() ?>
