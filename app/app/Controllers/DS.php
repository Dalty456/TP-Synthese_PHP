<?php

namespace App\Controllers;

use App\Libraries\RegleMetierException;
use App\Models\DsModel;
use App\Models\RattrapageModel;
use App\Models\RessourceModel;
use App\Models\SemestersModel;
use App\Models\StudentsModel;
use App\Models\TeachersModel;

/**
 * Gestion des devoirs surveillés.
 *
 * L'accès (connexion, rôle DE ou ENS) est contrôlé par les filtres déclarés
 * dans app/Config/Routes.php. Le contrôleur lit et valide la requête, vérifie
 * que le DS appartient à l'enseignant, puis délègue les règles métier au
 * service « devoirs » (App\Libraries\DsService).
 */
class DS extends BaseController
{
    protected DsModel $dsModel;
    protected SemestersModel $semesterModel;
    protected RessourceModel $resourceModel;
    protected TeachersModel $teacherModel;
    protected StudentsModel $studentModel;
    protected RattrapageModel $rattrapageModel;

    public function __construct()
    {
        $this->dsModel = model(DsModel::class);
        $this->semesterModel = model(SemestersModel::class);
        $this->resourceModel = model(RessourceModel::class);
        $this->teacherModel = model(TeachersModel::class);
        $this->studentModel = model(StudentsModel::class);
        $this->rattrapageModel = model(RattrapageModel::class);
    }

    /**
     * Liste des DS avec filtres
     */
    public function index()
    {
        $this->dsModel->recalculerEtats();

        $filters = $this->listFilters(etats_ds());

        $data['dsList'] = $this->dsModel->getPaginatedDS($this->perPage(), $filters);
        $data['pager'] = $this->dsModel->pager;
        $data['filters'] = $filters;

        $data['semesters'] = $this->semesterModel->getAllSemestersForDropdown();
        $data['resources'] = $this->resourceModel->getAllResourcesForDropdown();
        $data['teachers'] = $this->teacherModel->getAllTeachersForDropdown();
        $data['etats'] = etats_ds();
        $data['perimetres'] = $this->perimetres();

        return view('ds/index', $data);
    }

    /**
     * Détail d'un DS
     */
    public function detail(int $id)
    {
        $this->dsModel->recalculerEtats($id);

        $ds = $this->dsModel->getDsWithDetails($id);

        if (!$ds) {
            return redirect()->to(site_url('ds'))->with('error', 'DS non trouvé');
        }

        $keyword = (string) ($this->request->getGet('keyword') ?? '');

        $data['students'] = $this->studentModel->getAbsentStudentsForDs($id, $this->perPage(), $keyword);
        $data['pager'] = $this->studentModel->pager;
        $data['keyword'] = $keyword;
        $data['ds'] = $ds;
        $data['rattrapages'] = $this->rattrapageModel->getByDs($id);

        // Seul l'enseignant du DS décide du rattrapage
        $data['estResponsable'] = $this->estResponsable($ds);
        $data['peutOrganiser'] = $data['estResponsable']
            && $this->studentModel->getCandidatsRattrapage($id) !== [];
        $data['peutRefuser'] = $data['estResponsable']
            && $ds['etat'] === 'EN ATTENTE';

        return view('ds/detail', $data);
    }

    /**
     * Formulaire d'ajout d'un DS (DE)
     */
    public function ajout()
    {
        $data['semesters'] = $this->semesterModel->getAllSemestersForDropdown();
        $selectedSemester = old('semester') ?? array_key_first($data['semesters']) ?? '';

        $data['resources'] = $this->resourcesDropdown((string) $selectedSemester);
        $selectedResource = old('resource') ?? array_key_first($data['resources']) ?? '';

        $data['teachers'] = $this->teacherModel->getTeachersByResourceForDropdown((string) $selectedResource);
        $data['types'] = types_examen();
        $data['students'] = $this->studentModel->getBySemester((string) $selectedSemester);

        return view('ds/ajout', $data);
    }

    /**
     * Sauvegarde d'un nouveau DS (DE)
     */
    public function save()
    {
        $rules = [
            'semester' => 'required|in_list[' . implode(',', $this->semesterModel->getAllSemesterCodes()) . ']',
            'resource' => 'required|in_list[' . implode(',', $this->resourceModel->getAllResourceCodes()) . ']',
            'teacher'  => 'required|in_list[' . implode(',', $this->teacherModel->getAllTeacherCodes()) . ']',
        ] + $this->examRules();

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput();
        }

        try {
            $dsId = service('devoirs')->creer([
                'id_semestre'    => $this->semesterModel->getIdByCode((string) $this->request->getPost('semester')),
                'coderessource'  => $this->request->getPost('resource'),
                'codeenseignant' => $this->request->getPost('teacher'),
            ] + $this->postedExam(), ...$this->postedAbsences());
        } catch (RegleMetierException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('ds/detail/' . $dsId))->with('success', 'DS ajouté avec succès');
    }

    /**
     * Formulaire de modification d'un DS (DE)
     */
    public function modifier(int $id)
    {
        $ds = $this->dsModel->getDsWithDetails($id);

        if (!$ds) {
            return redirect()->to(site_url('ds'))->with('error', 'DS non trouvé');
        }

        $data['students'] = $this->studentModel->getBySemesterWithAbsence($ds['semestre_code'], $id);
        $data['ds'] = $ds;
        $data['types'] = types_examen();

        return view('ds/modifier', $data);
    }

    /**
     * Mise à jour d'un DS (DE)
     */
    public function update(int $id)
    {
        $ds = $this->dsModel->getDsWithDetails($id);

        if (!$ds) {
            return redirect()->to(site_url('ds'))->with('error', 'DS non trouvé');
        }

        if (!$this->validate($this->examRules())) {
            return redirect()->back()->withInput();
        }

        try {
            service('devoirs')->modifier($ds, $this->postedExam(), ...$this->postedAbsences());
        } catch (RegleMetierException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('ds/detail/' . $id))->with('success', 'DS modifié avec succès');
    }

    /**
     * L'enseignant indique qu'il n'organisera pas de rattrapage pour ce DS,
     * avec un commentaire facultatif (ENS, POST)
     */
    public function refuserRattrapage(int $id)
    {
        $ds = $this->dsModel->getDsWithDetails($id);

        if (!$ds) {
            return redirect()->to(site_url('ds'))->with('error', 'DS non trouvé');
        }

        $detail = site_url('ds/detail/' . $id);

        if (!$this->estResponsable($ds)) {
            return redirect()->to($detail)->with('error', 'Seul l\'enseignant du DS peut décider du rattrapage.');
        }

        if (!$this->validate(['commentaire' => 'permit_empty|max_length[500]'])) {
            return redirect()->to($detail)->withInput();
        }

        try {
            service('devoirs')->refuser($ds, $this->request->getPost('commentaire'));
        } catch (RegleMetierException $e) {
            return redirect()->to($detail)->with('error', $e->getMessage());
        }

        return redirect()->to($detail)->with('success', 'Le DS est marqué comme non rattrapé.');
    }

    /**
     * API (DE) : ressources d'un semestre
     */
    public function getResourcesBySemester()
    {
        $semester = (string) $this->request->getGet('semester');

        return $this->response->setJSON($this->resourceModel->getResourcesBySemesterForAjax($semester));
    }

    /**
     * API (DE) : professeurs associés à une ressource
     */
    public function getTeachersByResource()
    {
        $resource = (string) $this->request->getGet('resource');
        $teachers = $this->teacherModel->getTeachersByResourceForDropdown($resource);

        $result = [];
        foreach ($teachers as $code => $fullname) {
            $result[] = ['code' => $code, 'fullname' => $fullname];
        }

        return $this->response->setJSON($result);
    }

    /**
     * API (DE) : étudiants d'un semestre, avec l'adresse de leur photo
     */
    public function getStudentsBySemester()
    {
        $semester = (string) $this->request->getGet('semester');

        $students = array_map(
            static fn (array $s): array => ['photo_url' => photo_etudiant_url($s)] + $s,
            $this->studentModel->getBySemester($semester)
        );

        return $this->response->setJSON($students);
    }

    /**
     * Règles de validation communes à la création et à la modification
     */
    private function examRules(): array
    {
        return [
            'date'     => [
                'rules' => [
                    'required',
                    'valid_date[Y-m-d]',
                    static function ($value, &$error = null): bool {
                        if ($value > date('Y-m-d')) {
                            $error = 'La date du DS ne peut pas être postérieure à aujourd\'hui.';

                            return false;
                        }

                        return true;
                    },
                ],
            ],
            'type'     => 'required|in_list[' . implode(',', array_keys(types_examen())) . ']',
            'duration' => 'required|regex_match[/^(?:[01]\d|2[0-3]):[0-5]\d$/]',
        ];
    }

    /**
     * Date, durée et type du DS issus du formulaire validé
     */
    private function postedExam(): array
    {
        return [
            'date_ds'       => $this->request->getPost('date'),
            'duree_minutes' => duree_en_minutes((string) $this->request->getPost('duration')),
            'type_exam'     => $this->request->getPost('type'),
        ];
    }

    /**
     * Cases « absent » et « justifié » cochées dans le formulaire
     *
     * @return array{0: array, 1: array}
     */
    private function postedAbsences(): array
    {
        return [
            (array) ($this->request->getPost('absent') ?? []),
            (array) ($this->request->getPost('justifie') ?? []),
        ];
    }

    /**
     * Ressources d'un semestre pour le dropdown, libellées « code - nom »
     */
    private function resourcesDropdown(string $semesterCode): array
    {
        $resources = [];
        foreach ($this->resourceModel->getResourcesBySemesterForDropdown($semesterCode) as $code => $nom) {
            $resources[$code] = $code . ' - ' . $nom;
        }

        return $resources;
    }
}
