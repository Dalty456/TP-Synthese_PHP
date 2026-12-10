<?= $this->extend('layouts/default') ?>
<?= $this->section('pageType'); ?>rattrapage<?= $this->endSection(); ?>

<?= $this->section('title') ?>
Liste des Rattrapages
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link href="<?= base_url('assets/css/ds-index.css') ?>" rel="stylesheet" />
<?= $this->endSection() ?>

<?= $this->section('navbarTitle') ?>
MySGRDS | Rattrapage
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="ds-index-container">
    <!-- Section Filtres -->
    <div class="filters-section">
        <?php echo form_open('rattrapage', ['method' => 'get', 'class' => 'filters-form']); ?>
        
        <div class="filters-row">
            <div class="search-box">
                <input type="text" name="keyword" placeholder="Rechercher" value="<?= esc($filters['keyword'] ?? '') ?>">
            </div>
            
            <div class="date-filters">
                <label>Debut :</label>
                <input type="date" name="date_debut" value="<?= esc($filters['date_debut'] ?? '') ?>">
            </div>
        </div>
        
        <div class="filters-row">
            <div class="dropdown-filters">
                <select name="resource" class="filter-select">
                    <option value="">Ressource</option>
                    <?php foreach ($resources as $code => $nom): ?>
                        <option value="<?= esc($code) ?>" <?= ($filters['resource'] ?? '') === $code ? 'selected' : '' ?>><?= esc($nom) ?></option>
                    <?php endforeach; ?>
                </select>
                
                <select name="semester" class="filter-select">
                    <option value="">Semestre</option>
                    <?php foreach ($semesters as $code => $label): ?>
                        <option value="<?= esc($code) ?>" <?= ($filters['semester'] ?? '') === $code ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach; ?>
                </select>
                
                <select name="teacher" class="filter-select">
                    <option value="">Enseignant</option>
                    <?php foreach ($teachers as $code => $fullname): ?>
                        <option value="<?= esc($code) ?>" <?= ($filters['teacher'] ?? '') === (string) $code ? 'selected' : '' ?>><?= esc($fullname) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="etat" class="filter-select">
                    <option value="">État</option>
                    <?php foreach ($etats as $code => $label): ?>
                        <option value="<?= esc($code) ?>" <?= ($filters['etat'] ?? '') === $code ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="student" class="filter-select" placeholder="Étudiant" value="<?= esc($filters['student'] ?? '') ?>">
                <?php if (! empty($perimetres)): ?>
                    <select name="perimetre" class="filter-select" title="Périmètre de la liste">
                        <?php foreach ($perimetres as $code => $label): ?>
                            <option value="<?= esc($code) ?>" <?= ($filters['perimetre'] ?? '') === $code ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>
            
            <div class="date-filters">
                <label>Fin :</label>
                <input type="date" name="date_fin" value="<?= esc($filters['date_fin'] ?? '') ?>">
            </div>
            
            <div class="filter-buttons">
                <a href="<?= site_url('rattrapage') ?>" class="btn-filter btn-reset">Retirer les filtres</a>
                <button type="submit" class="btn-filter btn-search">Rechercher</button>
            </div>
        </div>
        
        <?php echo form_close(); ?>
    </div>

    <!-- Section Tableau -->
    <div class="table-section">
        <table class="ds-table">
            <thead>
                <tr>
                    <th>Ressource</th>
                    <th>Enseignant</th>
                    <th>Date DS</th>
                    <th>Date rattrapage</th>
                    <th>Horaire</th>
                    <th>Durée</th>
                    <th>Salle</th>
                    <th>Type</th>
                    <th>Etat</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($rattrapagesList)): ?>
                    <?php foreach ($rattrapagesList as $rattrapage): ?>
                        <tr class="clickable-row" data-href="<?= site_url('rattrapage/detail/' . $rattrapage['id_rattrapage']) ?>">
                            <td class="cell-long" title="<?= esc($rattrapage['coderessource'], 'attr') ?>"><?= esc($rattrapage['coderessource']) ?></td>
                            <td class="cell-long" title="<?= esc(strtoupper($rattrapage['enseignant_nom']) . ' ' . ucfirst($rattrapage['enseignant_prenom']), 'attr') ?>"><?= esc(strtoupper($rattrapage['enseignant_nom']) . ' ' . ucfirst($rattrapage['enseignant_prenom'])) ?></td>
                            <td><?= esc(date('d/m/Y', strtotime($rattrapage['date_ds']))) ?></td>
                            <td><?= esc(date('d/m/Y', strtotime($rattrapage['date_rattrapage']))) ?></td>
                            <td><?= esc(substr($rattrapage['heure_debut'], 0, 5)) ?></td>
                            <td><?= esc($rattrapage['duree_formatee']) ?></td>
                            <td class="cell-long" title="<?= esc($rattrapage['salle'], 'attr') ?>"><?= esc($rattrapage['salle']) ?></td>
                            <td><?= esc(ucfirst(strtolower($rattrapage['type_exam']))) ?></td>
                            <td><?= etat_badge($rattrapage['etat'], $etats) ?></td>
                        </tr>
                    <?php endforeach; ?>

                    <?php for ($i = count($rattrapagesList ?? []); $i < 10; $i++): ?>
                        <tr class="empty-row">
                            <?php for ($j = 0; $j < 8; $j++): ?>
                                <td></td>
                            <?php endfor; ?>
                        </tr>
                    <?php endfor; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="no-data">Aucun rattrapage trouvé</td>
                    </tr>
                <?php endif; ?>
                

            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="pagination-container">
        <?= $pager->links('default', 'sgrds_full') ?>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/rattrapage-index.js') ?>"></script>
<?= $this->endSection() ?>

