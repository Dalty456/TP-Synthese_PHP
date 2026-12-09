<?php

namespace App\Controllers;

use App\Models\SemestersModel;
use App\Models\StudentsModel;

/**
 * Gestion des étudiants par le directeur des études.
 *
 * Le rôle DE est contrôlé par le filtre des routes.
 */
class GestionEtudiants extends BaseController
{
    protected StudentsModel $studentModel;
    protected SemestersModel $semesterModel;

    public function __construct()
    {
        $this->studentModel = model(StudentsModel::class);
        $this->semesterModel = model(SemestersModel::class);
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
        // Validation faite par StudentsModel::$validationRules
        if ($this->studentModel->insert($this->postedData() + ['code' => $this->request->getPost('code')]) === false) {
            return $this->retourFormulaire();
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
        if (! $this->studentModel->find($code)) {
            return $this->retourListe('error', 'Étudiant non trouvé.');
        }

        if ($this->studentModel->update($code, $this->postedData() + ['code_actuel' => $code]) === false) {
            return $this->retourFormulaire();
        }

        return $this->retourListe('success', 'Étudiant modifié.');
    }

    /**
     * Suppression (POST), refusée si l'étudiant a des absences : elles
     * seraient supprimées avec lui et fausseraient l'historique des DS.
     */
    public function supprimer(string $code)
    {
        if (! $this->studentModel->find($code)) {
            return $this->retourListe('error', 'Étudiant non trouvé.');
        }

        if ($this->studentModel->hasAbsences($code)) {
            return $this->retourListe('error', 'Cet étudiant a des absences enregistrées : il ne peut pas être supprimé.');
        }

        $this->studentModel->delete($code);

        return $this->retourListe('success', 'Étudiant supprimé.');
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
     * Retour au formulaire avec la saisie et les erreurs de validation du modèle
     */
    private function retourFormulaire()
    {
        return redirect()->back()->withInput()->with('errors', $this->studentModel->errors());
    }

    private function retourListe(string $type, string $message)
    {
        return redirect()->to(site_url('gestion/etudiants'))->with($type, $message);
    }
}
