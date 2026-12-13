<p><b>Détails du rattrapage :</b><br>
Ressource : <?= esc($rattrapage['coderessource']) ?> <?= esc($rattrapage['nomressource']) ?><br>
Date : <?= esc(date('d/m/Y', strtotime($rattrapage['date_rattrapage']))) ?><br>
Heure : <?= esc(substr((string) $rattrapage['heure_debut'], 0, 5)) ?><br>
Durée : <?= esc($rattrapage['duree_formatee']) ?><br>
Salle : <?= esc($rattrapage['salle']) ?><br>
Type : <?= esc(ucfirst(strtolower($rattrapage['type_exam']))) ?></p>
<p>Veuillez vous présenter à l'heure indiquée.</p>
