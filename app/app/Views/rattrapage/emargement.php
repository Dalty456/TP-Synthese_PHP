<?php
/**
 * Feuille d'émargement d'un rattrapage, mise en page pour l'impression A4.
 * Page autonome (sans barre de navigation) : elle s'ouvre dans un nouvel onglet.
 *
 * @var array  $rattrapage rattrapage avec ses détails (RattrapageModel::getRattrapageWithDetails)
 * @var array  $students   étudiants convoqués, par ordre alphabétique
 * @var string $heureFin   heure de fin (début + durée)
 */
$titre = 'Émargement ' . $rattrapage['coderessource'] . ' du ' . date('d/m/Y', strtotime($rattrapage['date_rattrapage']));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($titre) ?></title>
    <link href="<?= base_url('assets/css/emargement.css') ?>" rel="stylesheet" />
</head>
<body>
<main class="feuille">
    <div class="barre-outils">
        <button type="button" data-imprimer>Imprimer</button>
        <a href="<?= site_url('rattrapage/detail/' . $rattrapage['id_rattrapage']) ?>">Retour au rattrapage</a>
    </div>

    <header class="entete">
        <div>
            <div class="etablissement">IUT du Havre · Département informatique</div>
            <h1>Feuille d'émargement · Rattrapage</h1>
        </div>
        <div class="semestre"><?= esc($rattrapage['semestre_code']) ?></div>
    </header>

    <dl class="infos">
        <div class="infos-large"><dt>Ressource</dt><dd><?= esc($rattrapage['coderessource']) ?> · <?= esc($rattrapage['nomressource']) ?></dd></div>
        <div><dt>Date</dt><dd><?= esc(date('d/m/Y', strtotime($rattrapage['date_rattrapage']))) ?></dd></div>
        <div><dt>Horaire</dt><dd><?= esc(substr($rattrapage['heure_debut'], 0, 5)) ?> – <?= esc($heureFin) ?></dd></div>
        <div><dt>Salle</dt><dd><?= esc($rattrapage['salle']) ?></dd></div>
        <div><dt>Type</dt><dd><?= esc(ucfirst(strtolower($rattrapage['type_exam']))) ?> · <?= esc($rattrapage['duree_formatee']) ?></dd></div>
        <div><dt>Enseignant</dt><dd><?= esc($rattrapage['enseignant_complet']) ?></dd></div>
        <div><dt>DS initial</dt><dd><?= esc(date('d/m/Y', strtotime($rattrapage['date_ds']))) ?></dd></div>
    </dl>

    <table class="liste">
        <thead>
            <tr>
                <th class="col-num">N°</th>
                <th class="col-photo">Photo</th>
                <th>Nom</th>
                <th>Prénom</th>
                <th>Identifiant</th>
                <th>Classe</th>
                <th class="col-signature">Signature</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($students as $i => $student): ?>
                <tr>
                    <td class="col-num"><?= $i + 1 ?></td>
                    <td class="col-photo">
                        <img src="<?= esc(photo_etudiant_url(['code' => $student['id'], 'photo' => $student['photo']]), 'attr') ?>" alt="">
                    </td>
                    <td class="nom"><?= esc(strtoupper($student['nom'])) ?></td>
                    <td><?= esc(ucfirst($student['prenom'])) ?></td>
                    <td><?= esc($student['id']) ?></td>
                    <td><?= esc($student['classe'] ?? '') ?></td>
                    <td class="col-signature"></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($students === []): ?>
                <tr><td colspan="7" class="vide">Aucun étudiant convoqué.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <footer class="bilan">
        <div>Convoqués : <strong><?= count($students) ?></strong></div>
        <div>Présents : ________</div>
        <div class="signature-enseignant">Signature de l'enseignant :</div>
    </footer>
</main>
<script src="<?= base_url('assets/js/emargement.js') ?>"></script>
</body>
</html>
