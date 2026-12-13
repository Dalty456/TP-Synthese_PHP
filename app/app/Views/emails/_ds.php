<p><b>Détails de l'examen :</b><br>
Ressource : <?= esc($ds['coderessource']) ?> <?= esc($ds['nomressource']) ?><br>
Date : <?= esc(date('d/m/Y', strtotime($ds['date_ds']))) ?><br>
Type : <?= esc(ucfirst(strtolower($ds['type_exam']))) ?><br>
Durée : <?= esc($ds['duree_formatee']) ?></p>

<p><a href="<?= esc($lien, 'attr') ?>">Voir le DS dans MySGRDS</a></p>

<?php if ($absents === []): ?>
    <p>Aucun étudiant absent n'a été déclaré.</p>
<?php else: ?>
    <p>Étudiants absents :</p>
    <ul>
        <?php foreach ($absents as $absent): ?>
            <li><?= esc(strtoupper($absent['nom']) . ' ' . $absent['prenom']) ?><?= $absent['justifie'] ? ' (absence justifiée)' : '' ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
