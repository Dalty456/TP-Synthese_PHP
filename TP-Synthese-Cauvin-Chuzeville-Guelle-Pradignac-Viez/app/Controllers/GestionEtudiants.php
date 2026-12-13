<?php

namespace App\Controllers;

use App\Libraries\StudentCsvImporter;
use App\Libraries\StudentPhotoStorage;
use App\Models\SemestersModel;
use App\Models\StudentsModel;
use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Gestion des étudiants par le directeur des études.
 *
 * Le rôle DE est contrôlé par le filtre des routes.
 */
class GestionEtudiants extends BaseController
{
    protected StudentsModel $studentModel;
    protected SemestersModel $semesterModel;
    protected StudentPhotoStorage $photos;

    public function __construct()
    {
        $this->studentModel = model(StudentsModel::class);
        $this->semesterModel = model(SemestersModel::class);
        $this->photos = service('studentPhotos');
    }

    /**
     * Liste paginée avec recherche et filtre par semestre
     */
    public function index()
    {
        $keyword   = trim((string) ($this->request->getGet('keyword') ?? ''));
        $semestres = $this->semesterModel->getAllSemestersForDropdown();
        $semester  = (string) ($this->request->getGet('semester') ?? '');

        if (! isset($semestres[$semester])) {
            $semester = '';
        }

        return view('gestion/etudiants/index', [
            'etudiants' => $this->studentModel->getPaginatedList($this->perPage(), $keyword, $semester),
            'pager'     => $this->studentModel->pager,
            'keyword'   => $keyword,
            'semester'  => $semester,
            'semesters' => $semestres,
        ]);
    }

    /**
     * Formulaire de création
     */
    public function ajout()
    {
        return view('gestion/etudiants/formulaire', [
            'etudiant'  => null,
            'semesters' => $this->semesterModel->getAllSemestersForDropdown(),
        ]);
    }

    /**
     * Création d'un étudiant
     */
    public function save()
    {
        $photo = $this->photoEnvoyee();

        if ($photo !== null && ! $this->validate(['photo' => ['label' => 'Photo', 'rules' => StudentPhotoStorage::RULES]])) {
            return $this->retourFormulaire($this->validator->getErrors());
        }

        $code = (string) $this->request->getPost('code');

        // Validation faite par StudentsModel::$validationRules
        if ($this->studentModel->insert($this->postedData() + ['code' => $code]) === false) {
            return $this->retourFormulaire();
        }

        if ($photo !== null) {
            $this->studentModel->setPhoto($code, $this->photos->store($photo, $code));
        }

        return $this->retourListe('success', 'Étudiant ajouté.');
    }

    /**
     * Formulaire de modification
     */
    public function modifier(string $code)
    {
        $student = $this->studentModel->findWithSemester($code);

        if (! $student) {
            return $this->retourListe('error', 'Étudiant non trouvé.');
        }

        return view('gestion/etudiants/formulaire', [
            'etudiant'  => $student,
            'semesters' => $this->semesterModel->getAllSemestersForDropdown(),
        ]);
    }

    /**
     * Mise à jour d'un étudiant (y compris son changement de semestre)
     */
    public function update(string $code)
    {
        $student = $this->studentModel->find($code);

        if (! $student) {
            return $this->retourListe('error', 'Étudiant non trouvé.');
        }

        $photo = $this->photoEnvoyee();

        if ($photo !== null && ! $this->validate(['photo' => ['label' => 'Photo', 'rules' => StudentPhotoStorage::RULES]])) {
            return $this->retourFormulaire($this->validator->getErrors());
        }

        if ($this->studentModel->update($code, $this->postedData() + ['code_actuel' => $code]) === false) {
            return $this->retourFormulaire();
        }

        if ($photo !== null) {
            $this->studentModel->setPhoto($code, $this->photos->store($photo, $code, $student['photo']));
        } elseif ($this->request->getPost('supprimer_photo')) {
            $this->photos->delete($student['photo']);
            $this->studentModel->setPhoto($code, null);
        }

        return $this->retourListe('success', 'Étudiant modifié.');
    }

    /**
     * Suppression (POST), refusée si l'étudiant a des absences : elles
     * seraient supprimées avec lui et fausseraient l'historique des DS.
     */
    public function supprimer(string $code)
    {
        $student = $this->studentModel->find($code);

        if (! $student) {
            return $this->retourListe('error', 'Étudiant non trouvé.');
        }

        if ($this->studentModel->hasAbsences($code)) {
            return $this->retourListe('error', 'Cet étudiant a des absences enregistrées : il ne peut pas être supprimé.');
        }

        $this->studentModel->delete($code);
        $this->photos->delete($student['photo']);

        return $this->retourListe('success', 'Étudiant supprimé.');
    }

    /**
     * Formulaire d'import CSV
     */
    public function importForm()
    {
        return view('gestion/etudiants/import', [
            'colonnes' => StudentCsvImporter::COLONNES_OBLIGATOIRES,
            'maxLignes' => StudentCsvImporter::MAX_LIGNES,
        ]);
    }

    /**
     * Import en masse (tout ou rien) depuis le fichier CSV envoyé
     */
    public function import()
    {
        if (! $this->validate(['fichier' => [
            'label' => 'Fichier CSV',
            'rules' => 'uploaded[fichier]|max_size[fichier,1024]|ext_in[fichier,csv,txt]',
        ]])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $importer = new StudentCsvImporter($this->studentModel, $this->semesterModel);
        $lecture  = $importer->lire((string) file_get_contents($this->request->getFile('fichier')->getTempName()));

        $resultat = $lecture['erreurs'] === [] ? $importer->importer($lecture['lignes']) : ['erreurs' => $lecture['erreurs']];

        if ($resultat['erreurs'] !== []) {
            return redirect()->back()
                ->with('error', 'Aucun étudiant n\'a été importé : corrigez le fichier puis renvoyez-le.')
                ->with('errors', $resultat['erreurs']);
        }

        return $this->retourListe('success', "Import terminé : {$resultat['ajoutes']} étudiant(s) ajouté(s), {$resultat['modifies']} mis à jour.");
    }

    /**
     * Fichier modèle à remplir
     */
    public function modeleCsv()
    {
        return $this->response->download('modele_etudiants.csv', StudentCsvImporter::modele());
    }

    /**
     * Champs de l'étudiant issus du formulaire validé
     */
    private function postedData(): array
    {
        return [
            'nom'         => $this->request->getPost('nom'),
            'prenom'      => $this->request->getPost('prenom'),
            'email'       => $this->request->getPost('email'),
            'classe'      => $this->request->getPost('classe') ?: null,
            'id_semestre' => $this->semesterModel->getIdByCode((string) $this->request->getPost('semestre')),
        ];
    }

    /**
     * Photo jointe au formulaire, ou null si aucun fichier n'a été choisi.
     *
     * Un fichier refusé par PHP (trop gros...) est renvoyé quand même : la
     * validation le signalera au lieu de l'ignorer en silence.
     */
    private function photoEnvoyee(): ?UploadedFile
    {
        $file = $this->request->getFile('photo');

        return $file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE ? $file : null;
    }

    /**
     * Retour au formulaire avec la saisie et les erreurs de validation
     * (celles du modèle par défaut).
     *
     * @param array<string, string>|null $errors
     */
    private function retourFormulaire(?array $errors = null)
    {
        return redirect()->back()->withInput()->with('errors', $errors ?? $this->studentModel->errors());
    }

    private function retourListe(string $type, string $message)
    {
        return redirect()->to(site_url('gestion/etudiants'))->with($type, $message);
    }
}
