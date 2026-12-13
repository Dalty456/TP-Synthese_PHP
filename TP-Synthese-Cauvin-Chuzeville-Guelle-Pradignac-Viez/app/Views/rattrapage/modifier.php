<?= $this->extend('layouts/default') ?>
<?= $this->section('pageType'); ?>rattrapage<?= $this->endSection(); ?>

<?= $this->section('title') ?>
Modifier Rattrapage
<?= $this->endSection() ?>

<?= $this->section('backUrl') ?><?= site_url('rattrapage/detail/' . $rattrapage['id_rattrapage']) ?><?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link href="<?= base_url('assets/css/ds-ajout.css') ?>" rel="stylesheet" />
<link href="<?= base_url('assets/css/ds-detail.css') ?>" rel="stylesheet" />
<?= $this->endSection() ?>

<?= $this->section('navbarTitle') ?>
MySGRDS | Modifier Rattrapage
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="ds-ajout-container">
    <?php echo form_open('rattrapage/modifier/' . $rattrapage['id_rattrapage']); ?>
    
    <div class="ds-ajout-layout">
        <!-- Colonne gauche: Évaluation -->
        <div class="evaluation-section">
            <h2 class="section-title">Modifier le rattrapage</h2>
            
            <div class="form-group">
                <label>Semestre</label>
                <div class="info-value"><?= esc($rattrapage['semestre_code']) ?></div>
            </div>

            <div class="form-group">
                <label>Ressource</label>
                <div class="info-value info-value-long"><?= esc($rattrapage['coderessource']) ?> <?= esc($rattrapage['nomressource']) ?></div>
            </div>

            <div class="form-group">
                <label>Professeur</label>
                <div class="info-value"><?= esc($rattrapage['enseignant_complet']) ?></div>
            </div>

            <div class="form-group">
                <label>Date du DS initial</label>
                <div class="info-value"><?= esc(date('d/m/Y', strtotime($rattrapage['date_ds']))) ?></div>
            </div>

            <div class="form-group-row">
                <div class="form-group half">
                    <label for="date">Date</label>
                    <?php echo form_input([
                        'name' => 'date',
                        'id' => 'date',
                        'type' => 'date',
                        'class' => 'form-input',
                        'value' => set_value('date', $rattrapage['date_rattrapage']),
                        'required' => true
                    ]); ?>
                    <?= validation_show_error('date') ?>
                </div>

                <div class="form-group half">
                    <label for="hour">Heure</label>
                    <?php echo form_input([
                        'name' => 'hour',
                        'id' => 'hour',
                        'type' => 'time',
                        'class' => 'form-input',
                        'value' => set_value('hour', substr($rattrapage['heure_debut'], 0, 5)),
                        'required' => true
                    ]); ?>
                    <?= validation_show_error('hour') ?>
                </div>
            </div>

            <div class="form-group-row">
                <div class="form-group half">
                    <label for="type">Type</label>
                    <?php echo form_dropdown('type', $types, set_value('type', $rattrapage['type_exam']), 'class="form-select" id="type"'); ?>
                    <?= validation_show_error('type') ?>
                </div>

                <div class="form-group half">
                    <label for="room">Salle</label>
                    <?php echo form_input([
                        'name' => 'room',
                        'id' => 'room',
                        'type' => 'text',
                        'class' => 'form-input',
                        'value' => set_value('room', $rattrapage['salle']),
                        'required' => true,
                        'maxlength' => 3
                    ]); ?>
                    <?= validation_show_error('room') ?>
                </div>
            </div>

            <div class="form-group">
                <label for="duration">Durée de l'évaluation</label>
                <?php echo form_input([
                    'name' => 'duration',
                    'id' => 'duration',
                    'type' => 'time',
                    'class' => 'form-input',
                    'value' => set_value('duration', minutes_en_duree((int) $rattrapage['duree_minutes'])),
                    'required' => true
                ]); ?>
                <?= validation_show_error('duration') ?>
            </div>
        </div>

        <!-- Colonne droite: Étudiants -->
        <div class="students-section">
            <h2 class="section-title">Étudiants absents</h2>
            
            <div class="search-input-group">
                <input 
                    type="text" 
                    placeholder="Rechercher un étudiant..." 
                    id="student-search"
                    onkeyup="filterStudents()"
                >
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
                            <th>Justifié</th>
                            <th>Rattrapage</th>
                        </tr>
                    </thead>
                    <tbody id="students-tbody">
                        <?php if (!empty($students)): ?>
                            <?php foreach ($students as $student): ?>
                            <tr>
                                <td><img src="<?= esc(photo_etudiant_url($student), 'attr') ?>" alt="" class="photo-liste" loading="lazy"></td>
                                <td><?= esc($student['id']) ?></td>
                                <td><?= esc(strtoupper($student['nom'])) ?></td>
                                <td><?= esc(ucfirst($student['prenom'])) ?></td>
                                <td><?= esc($student['classe']) ?></td>
                                <td><?= $student['justifie'] ? 'Oui' : 'Non' ?></td>
                                <td>
                                    <?php echo form_checkbox(
                                        'convoque[' . $student['id'] . ']',
                                        '1',
                                        (bool) set_checkbox('convoque[' . $student['id'] . ']', '1', $student['convoque']),
                                        ['id' => 'convoque_' . $student['id']]
                                    ); ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr class="empty-row">
                                <td colspan="7" style="text-align: center;">Aucun étudiant absent</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>

            </div>
        </div>
    </div>

    <!-- Boutons -->
    <div class="action-buttons action-buttons-spread">
        <div class="action-buttons-group">
            <a href="<?= site_url('rattrapage/detail/' . $rattrapage['id_rattrapage']) ?>" class="btn-action btn-refuse btn-neutral">
                <span class="btn-icon">←</span> Retour
            </a>
            <!-- Bouton rattaché au formulaire d'annulation (POST) placé plus bas -->
            <button type="submit" form="annuler-rattrapage" class="btn-action btn-refuse btn-danger-action">
                <span class="btn-icon">x</span> Annuler le rattrapage
            </button>
        </div>
        <?php echo form_submit('submit', '✓ Enregistrer les modifications', 'class="btn-action btn-validate"'); ?>
    </div>

    <?php echo form_close(); ?>

    <?php echo form_open('rattrapage/refuser/' . $rattrapage['id_rattrapage'], ['id' => 'annuler-rattrapage', 'class' => 'inline-form', 'data-confirm' => 'Êtes-vous sûr de vouloir annuler ce rattrapage ?']); ?>
    <?php echo form_close(); ?>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/ds-detail.js') ?>"></script>
<?= $this->endSection() ?>
