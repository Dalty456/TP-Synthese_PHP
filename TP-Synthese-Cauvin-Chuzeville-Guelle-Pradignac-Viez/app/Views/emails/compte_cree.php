<?= $this->extend('emails/_layout') ?>
<?= $this->section('content') ?>
<p>Bonjour <?= esc($user['prenom'] . ' ' . $user['nom']) ?>,</p>
<p>Un compte enseignant vient d'être créé pour vous sur MySGRDS.<br>
Votre identifiant est : <b><?= esc($user['code']) ?></b></p>
<p>Choisissez votre mot de passe grâce au lien ci-dessous (valable 72 heures) :</p>
<p><a href="<?= esc($lien, 'attr') ?>">Choisir mon mot de passe</a></p>
<p>Passé ce délai, utilisez « Mot de passe oublié » sur la page de connexion.</p>
<?= $this->endSection() ?>
