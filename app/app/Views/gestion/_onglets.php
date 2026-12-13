<?php
/**
 * Onglets de la gestion des données de référence (DE).
 *
 * @var string $onglet onglet actif : enseignants, ressources ou etudiants
 */
$onglets = ['enseignants' => 'Enseignants', 'ressources' => 'Ressources', 'etudiants' => 'Étudiants'];
?>
<ul class="nav nav-tabs gestion-onglets">
    <?php foreach ($onglets as $slug => $libelle): ?>
        <li class="nav-item">
            <a class="nav-link <?= $slug === $onglet ? 'active' : '' ?>" href="<?= site_url('gestion/' . $slug) ?>"><?= esc($libelle) ?></a>
        </li>
    <?php endforeach; ?>
</ul>
