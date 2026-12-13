<?= $this->extend('layouts/default') ?>
<?= $this->section('pageType'); ?>rattrapage<?= $this->endSection(); ?>

<?= $this->section('title') ?>
Détail Rattrapage
<?= $this->endSection() ?>

<?= $this->section('backUrl') ?><?= site_url('rattrapage') ?><?= $this->endSection() ?>

<?= $this->section('navbarTitle') ?>
MySGRDS | Visionner Rattrapage
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link href="<?= base_url('assets/css/ds-detail.css') ?>" rel="stylesheet" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="ds-detail-container">
    <div class="ds-detail-layout">
        <!-- Colonne gauche: Évaluation -->
        <div class="evaluation-section">
            <h2 class="section-title">Évaluation</h2>
            
            <div class="info-group">
                <label>Semestre</label>
                <div class="info-value"><?= esc($rattrapage['semestre_code']) ?></div>
            </div>

            <div class="info-group">
                <label>Ressource</label>
                <div class="info-value info-value-long"><?= esc($rattrapage['coderessource']) ?> <?= esc($rattrapage['nomressource']) ?></div>
            </div>

            <div class="info-group">
                <label>Professeur</label>
                <div class="info-value"><?= esc($rattrapage['enseignant_complet']) ?></div>
            </div>

            <div class="info-group">
                <label>Date du DS initial</label>
                <div class="info-value">
                    <a href="<?= site_url('ds/detail/' . $rattrapage['id_ds']) ?>"><?= esc(date('d/m/Y', strtotime($rattrapage['date_ds']))) ?></a>
                </div>
            </div>

            <div class="info-group-row">
                <div class="info-group half">
                    <label>Date</label>
                    <div class="info-value"><?= esc(date('d/m/y', strtotime($rattrapage['date_rattrapage']))) ?></div>
                </div>

                <div class="info-group half">
                    <label>Heure</label>
                    <div class="info-value"><?= esc(substr($rattrapage['heure_debut'], 0, 5)) ?></div>
                </div>
            </div>

            <div class="info-group-row">
                <div class="info-group half">
                    <label>Type</label>
                    <div class="info-value"><?= esc(ucfirst(strtolower($rattrapage['type_exam']))) ?></div>
                </div>

                <div class="info-group half">
                    <label>Salle</label>
                    <div class="info-value"><?= esc($rattrapage['salle']) ?></div>
                </div>
            </div>

            <div class="info-group">
                <label>Durée de l'évaluation</label>
                <div class="info-value"><?= esc($rattrapage['duree_formatee']) ?></div>
            </div>

            <div class="info-group">
                <label>État</label>
                <div><?= etat_badge($rattrapage['etat'], etats_rattrapage()) ?></div>
            </div>
        </div>

        <!-- Colonne droite: Étudiants -->
        <div class="students-section">
            <h2 class="section-title">Étudiants</h2>
            
            <div class="search-input-group">
                <?php echo form_open('rattrapage/detail/' . $rattrapage['id_rattrapage'], ['method' => 'get']); ?>
                <input type="text" name="keyword" placeholder="Rechercher" value="<?= esc($keyword) ?>" onchange="this.form.submit()">
                <?php echo form_close(); ?>
            </div>

            <div class="students-table-container">
                <table class="students-table">
                    <thead>
                        <tr>
                            <th class="photo-colonne">Photo</th>
                            <th>Identifiant</th>
                            <th>Nom</th>
                            <th>Prénom</th>
                            <th>Classe</th>
                            <th>Absence</th>
                            <th>Rattrapage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($students)): ?>
                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td><img src="<?= esc(photo_etudiant_url($student), 'attr') ?>" alt="" class="photo-liste" loading="lazy"></td>
                                    <td><?= esc($student['id']) ?></td>
                                    <td><?= esc(strtoupper($student['nom'])) ?></td>
                                    <td><?= esc(ucfirst($student['prenom'])) ?></td>
                                    <td><?= esc($student['classe']) ?></td>
                                    <td><?= $student['justifie'] ? 'Justifié' : 'Non justifié' ?></td>
                                    <td>
                                        <input type="checkbox" checked disabled>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php for ($i = count($students ?? []); $i < 10; $i++): ?>
                                <tr class="empty-row">
                                    <?php for ($j = 0; $j < 7; $j++): ?>
                                        <td></td>
                                    <?php endfor; ?>
                                </tr>
                            <?php endfor; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="no-data">Aucun élève trouvé</td>
                            </tr>
                        <?php endif; ?>
                            
                    </tbody>
                </table>

                <div class="pagination-container">
                    <?= $pager->links('default', 'sgrds_full') ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Boutons d'action -->
    <div class="action-buttons">
        <?php if ($rattrapage['etat'] !== 'REFUSE'): ?>
        <a href="<?= site_url('rattrapage/emargement/' . $rattrapage['id_rattrapage']) ?>" class="btn-action btn-imprimer" target="_blank" rel="noopener">
            Feuille d'émargement
        </a>
        <?php endif; ?>
        <?php if ($peutModifier): ?>
        <a href="<?= site_url('rattrapage/modifier/' . $rattrapage['id_rattrapage']) ?>" class="btn-action btn-validate">
            <span class="btn-icon">✎</span> Modifier le rattrapage
        </a>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?= $this->endSection() ?>

