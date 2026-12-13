<?= $this->extend('emails/_layout') ?>
<?= $this->section('content') ?>
<p>Bonjour <?= esc($user['prenom'] . ' ' . $user['nom']) ?>,</p>
<p>Vous avez demandé la réinitialisation de votre mot de passe.<br>
Cliquez sur le lien ci-dessous (valable 1 heure) :</p>
<p><a href="<?= esc($lien, 'attr') ?>">Réinitialiser mon mot de passe</a></p>
<p>Si vous n'êtes pas à l'origine de cette demande, ignorez ce message.</p>
<?= $this->endSection() ?>
