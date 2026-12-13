<?= $this->extend('layouts/default') ?>
<?= $this->section('pageType'); ?>ds<?= $this->endSection(); ?>

<?= $this->section('title') ?>
Visionner DS
<?= $this->endSection() ?>

<?= $this->section('navbarTitle') ?>
MySGRDS | Visionner DS
<?= $this->endSection() ?>

<?= $this->section('backUrl') ?><?= site_url('ds') ?><?= $this->endSection() ?>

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
                <div class="info-value"><?= esc($ds['semestre_code']) ?></div>
            </div>

            <div class="info-group">
                <label>Ressource</label>
                <div class="info-value info-value-long"><?= esc($ds['coderessource']) ?> <?= esc($ds['nomressource']) ?></div>
            </div>

            <div class="info-group">
                <label>Professeur</label>
                <div class="info-value"><?= esc($ds['enseignant_complet']) ?></div>
            </div>

            <div class="info-group">
                <label>Date</label>
                <div class="info-value"><?= esc(date('d/m/y', strtotime($ds['date_ds']))) ?></div>
            </div>

            <div class="info-group">
                <label>Type</label>
                <div class="info-value"><?= esc(ucfirst(strtolower($ds['type_exam']))) ?></div>
            </div>

            <div class="info-group">
                <label>Durée de l'évaluation</label>
                <div class="info-value"><?= esc($ds['duree_formatee']) ?></div>
            </div>

            <div class="info-group">
                <label>État</label>
                <div><?= etat_badge($ds['etat'], etats_ds()) ?></div>
            </div>

            <?php if (!empty($ds['commentaire'])): ?>
                <div class="info-group">
                    <label>Commentaire de l'enseignant</label>
                    <div class="info-value info-value-long"><?= nl2br(esc($ds['commentaire'])) ?></div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Colonne droite: Étudiants -->
        <div class="students-section">
            <h2 class="section-title">Etudiants</h2>

            <div class="search-input-group">
                <?php echo form_open('ds/detail/' . $ds['id_ds'], ['method' => 'get']); ?>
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
                            <th>Absent</th>
                            <th>Justifié</th>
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
                                    <td>
                                        <input type="checkbox" <?= $student['absent'] ? 'checked' : '' ?> disabled>
                                    </td>
                                    <td>
                                        <input type="checkbox" <?= $student['justifie'] ? 'checked' : '' ?> disabled>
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

    <!-- Rattrapages déjà créés pour ce DS -->
    <?php if (!empty($rattrapages)): ?>
        <div class="rattrapages-lies">
            <h2 class="section-title">Rattrapages de ce DS</h2>
            <ul>
                <?php foreach ($rattrapages as $rattrapage): ?>
                    <li>
                        <a href="<?= site_url('rattrapage/detail/' . $rattrapage['id_rattrapage']) ?>">
                            <?= esc(date('d/m/Y', strtotime($rattrapage['date_rattrapage']))) ?>
                            à <?= esc(substr((string) $rattrapage['heure_debut'], 0, 5)) ?>,
                            salle <?= esc($rattrapage['salle']) ?>
                        </a>
                        <?= etat_badge($rattrapage['etat'], etats_rattrapage()) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Actions de l'enseignant du DS -->
    <?php if ($peutOrganiser): ?>
        <div class="action-buttons">
            <a href="<?= site_url('rattrapage/ajouter/' . $ds['id_ds']) ?>" class="btn-action btn-validate">
                <span class="btn-icon">✓</span> Organiser un rattrapage
            </a>
        </div>
    <?php endif; ?>

    <?php if ($peutRefuser): ?>
        <div class="refus-form">
            <?= form_open('ds/refuser/' . $ds['id_ds']) ?>
                <label for="commentaire">Ne pas organiser de rattrapage (commentaire facultatif)</label>
                <textarea name="commentaire" id="commentaire" maxlength="500" placeholder="Motif, précision pour le directeur des études..."><?= esc(old('commentaire') ?? '') ?></textarea>
                <?= validation_show_error('commentaire') ?>
                <button type="submit" class="btn-action btn-refuse">
                    <span class="btn-icon">✕</span> Refuser le rattrapage
                </button>
            <?= form_close() ?>
        </div>
    <?php endif; ?>

    <?php if (session()->get('fonction') === 'DE'): ?>
        <div class="action-buttons">
            <a href="<?= site_url('ds/modifier/' . $ds['id_ds']) ?>" class="btn-action btn-validate">
                <span class="btn-icon">✓</span> Modifier le DS
            </a>
        </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
