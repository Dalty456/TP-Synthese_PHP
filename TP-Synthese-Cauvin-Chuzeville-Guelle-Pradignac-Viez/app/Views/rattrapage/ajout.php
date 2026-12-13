<?= $this->extend('layouts/default') ?>
<?= $this->section('pageType'); ?>rattrapage<?= $this->endSection(); ?>

<?= $this->section('title') ?>
Ajouter Rattrapage
<?= $this->endSection() ?>

<?= $this->section('backUrl') ?><?= site_url('ds/detail/' . $ds['id_ds']) ?><?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link href="<?= base_url('assets/css/ds-ajout.css') ?>" rel="stylesheet" />
<link href="<?= base_url('assets/css/ds-detail.css') ?>" rel="stylesheet" />
<?= $this->endSection() ?>

<?= $this->section('navbarTitle') ?>
MySGRDS | Ajouter Rattrapage
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="ds-ajout-container">
    <?php echo form_open('rattrapage/sauvegarder/' . $ds['id_ds']); ?>
    
    <div class="ds-ajout-layout">
        <!-- Colonne gauche: Évaluation -->
        <div class="evaluation-section">
            <h2 class="section-title">Évaluation</h2>
            
            <div class="form-group">
                <label>Semestre</label>
                <div class="info-value"><?= esc($ds['semestre_code']) ?></div>
            </div>

            <div class="form-group">
                <label>Ressource</label>
                <div class="info-value info-value-long"><?= esc($ds['coderessource']) ?> <?= esc($ds['nomressource']) ?></div>
            </div>

            <div class="form-group">
                <label>Professeur</label>
                <div class="info-value"><?= esc($ds['enseignant_complet']) ?></div>
            </div>

            <div class="form-group">
                <label>Date du DS initial</label>
                <div class="info-value"><?= esc(date('d/m/Y', strtotime($ds['date_ds']))) ?></div>
            </div>

            <div class="form-group-row">
                <div class="form-group half">
                    <label for="date">Date</label>
                    <?php echo form_input([
                        'name' => 'date',
                        'id' => 'date',
                        'type' => 'date',
                        'class' => 'form-input',
                        'value' => set_value('date'),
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
                        'value' => set_value('hour'),
                        'required' => true,
                        'placeholder' => '13:45'
                    ]); ?>
                    <?= validation_show_error('hour') ?>
                </div>
            </div>

            <div class="form-group-row">
                <div class="form-group half">
                    <label for="type">Type</label>
                    <?php echo form_dropdown('type', $types, set_value('type', $ds['type_exam']), 'class="form-select" id="type"'); ?>
                    <?= validation_show_error('type') ?>
                </div>

                <div class="form-group half">
                    <label for="room">Salle</label>
                    <?php echo form_input([
                        'name' => 'room',
                        'id' => 'room',
                        'type' => 'text',
                        'class' => 'form-input',
                        'value' => set_value('room'),
                        'required' => true,
                        'placeholder' => '707',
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
                    'value' => set_value('duration', minutes_en_duree((int) $ds['duree_minutes'])),
                    'required' => true,
                    'placeholder' => '01:30'
                ]); ?>
                <?= validation_show_error('duration') ?>
            </div>
        </div>

        <!-- Colonne droite: Étudiants -->
        <div class="students-section">
            <h2 class="section-title">Étudiants</h2>
            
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
                            <th>Absence</th>
                            <th>Rattrapage</th>
                        </tr>
                    </thead>
                    <tbody id="students-tbody">
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td><img src="<?= esc(photo_etudiant_url($student), 'attr') ?>" alt="" class="photo-liste" loading="lazy"></td>
                                <td><?= esc($student['id']) ?></td>
                                <td><?= esc(strtoupper($student['nom'])) ?></td>
                                <td><?= esc(ucfirst($student['prenom'])) ?></td>
                                <td><?= esc($student['classe']) ?></td>
                                <td><?= $student['justifie'] ? 'Justifié' : 'Non justifié' ?></td>
                                <td>
                                    <?php echo form_checkbox(
                                        'convoque[' . $student['id'] . ']',
                                        '1',
                                        (bool) set_checkbox('convoque[' . $student['id'] . ']', '1', $student['justifie']),
                                        ['id' => 'convoque_' . $student['id']]
                                    ); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Bouton Submit -->
    <div class="submit-container">
        <?php echo form_submit('submit', '+ Ajouter le Rattrapage', 'class="btn-submit"'); ?>
    </div>
    
    <?php echo form_close(); ?>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/rattrapage-ajout.js') ?>"></script>
<?= $this->endSection() ?>
