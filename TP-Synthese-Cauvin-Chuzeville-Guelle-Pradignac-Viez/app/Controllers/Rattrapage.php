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
 * Gestion des rattrapages.
 *
 * Connexion et rôle sont contrôlés par les filtres des routes. Le contrôleur
 * lit et valide la requête, vérifie que l'enseignant agit sur son propre DS
 * ou rattrapage, puis délègue les règles métier au service « rattrapages »
 * (App\Libraries\RattrapageService).
 */
class Rattrapage extends BaseController
{
    protected RattrapageModel $rattrapageModel;
    protected DsModel $dsModel;
    protected TeachersModel $teacherModel;
    protected StudentsModel $studentModel;
    protected SemestersModel $semesterModel;
    protected RessourceModel $resourceModel;

    public function __construct()
    {
        $this->rattrapageModel = model(RattrapageModel::class);
        $this->dsModel = model(DsModel::class);
        $this->teacherModel = model(TeachersModel::class);
        $this->studentModel = model(StudentsModel::class);
        $this->semesterModel = model(SemestersModel::class);
        $this->resourceModel = model(RessourceModel::class);
    }

    /**
     * Liste des rattrapages avec filtres
     */
    public function index()
    {
        $this->dsModel->recalculerEtats();

        $filters = $this->listFilters(etats_rattrapage());

        $data['rattrapagesList'] = $this->rattrapageModel->getPaginatedRattrapages($this->perPage(), $filters);
        $data['pager'] = $this->rattrapageModel->pager;
        $data['filters'] = $filters;

        $data['semesters'] = $this->semesterModel->getAllSemestersForDropdown();
        $data['resources'] = $this->resourceModel->getAllResourcesForDropdown();
        $data['teachers'] = $this->teacherModel->getAllTeachersForDropdown();
        $data['etats'] = etats_rattrapage();
        $data['perimetres'] = $this->perimetres();

        return view('rattrapage/index', $data);
    }

    /**
     * Formulaire d'ajout d'un rattrapage depuis un DS (ENS)
     */
    public function ajout(int $idDs)
    {
        $ds = $this->dsModel->getDsWithDetails($idDs);

        if ($redirect = $this->refuseSiPasResponsable($ds)) {
            return $redirect;
        }

        $students = $this->studentModel->getCandidatsRattrapage($idDs);

        if ($students === []) {
            return redirect()->to(site_url('ds/detail/' . $idDs))
                ->with('error', 'Tous les absents de ce DS sont déjà convoqués à un rattrapage.');
        }

        return view('rattrapage/ajout', [
            'ds'       => $ds,
            'students' => $students,
            'types'    => types_examen(),
        ]);
    }

    /**
     * Enregistrement d'un rattrapage (ENS)
     */
    public function save(int $idDs)
    {
        $ds = $this->dsModel->getDsWithDetails($idDs);

        if ($redirect = $this->refuseSiPasResponsable($ds)) {
            return $redirect;
        }

        if (!$this->validate($this->rules())) {
            return redirect()->back()->withInput();
        }

        try {
            $id = service('rattrapages')->creer($ds, $this->postedData(), $this->postedCoches());
        } catch (RegleMetierException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('rattrapage/detail/' . $id))
            ->with('success', 'Rattrapage ajouté avec succès');
    }

    /**
     * Détail d'un rattrapage
     */
    public function detail(int $id)
    {
        $rattrapage = service('rattrapages')->chargerAJour($id);

        if (!$rattrapage) {
            return redirect()->to(site_url('rattrapage'))->with('error', 'Rattrapage non trouvé');
        }

        $keyword = (string) ($this->request->getGet('keyword') ?? '');

        $data['students'] = $this->studentModel->getRattrapantsPaginated($id, (int) $rattrapage['id_ds'], $this->perPage(), $keyword);
        $data['pager'] = $this->studentModel->pager;
        $data['keyword'] = $keyword;
        $data['rattrapage'] = $rattrapage;
        $data['peutModifier'] = $this->estResponsable($rattrapage) && $rattrapage['etat'] !== 'REFUSE';

        return view('rattrapage/detail', $data);
    }

    /**
     * Feuille d'émargement imprimable : convoqués avec photo et case de signature
     */
    public function emargement(int $id)
    {
        $service = service('rattrapages');
        $rattrapage = $service->chargerAJour($id);

        if (! $rattrapage) {
            return redirect()->to(site_url('rattrapage'))->with('error', 'Rattrapage non trouvé');
        }

        if ($rattrapage['etat'] === 'REFUSE') {
            return redirect()->to(site_url('rattrapage/detail/' . $id))->with('error', 'Ce rattrapage est annulé : pas de feuille d\'émargement.');
        }

        return view('rattrapage/emargement', [
            'rattrapage' => $rattrapage,
            'students'   => $this->studentModel->getRattrapants($id, (int) $rattrapage['id_ds']),
            'heureFin'   => $service->heureFin($rattrapage),
        ]);
    }

    /**
     * Formulaire de modification d'un rattrapage (ENS)
     */
    public function modifier(int $id)
    {
        $rattrapage = $this->rattrapageModel->getRattrapageWithDetails($id);

        if ($redirect = $this->refuseSiPasModifiable($rattrapage)) {
            return $redirect;
        }

        return view('rattrapage/modifier', [
            'rattrapage' => $rattrapage,
            'students'   => $this->studentModel->getCandidatsRattrapage((int) $rattrapage['id_ds'], $id),
            'types'      => types_examen(),
        ]);
    }

    /**
     * Mise à jour d'un rattrapage (ENS)
     */
    public function update(int $id)
    {
        $rattrapage = $this->rattrapageModel->getRattrapageWithDetails($id);

        if ($redirect = $this->refuseSiPasModifiable($rattrapage)) {
            return $redirect;
        }

        if (!$this->validate($this->rules())) {
            return redirect()->back()->withInput();
        }

        try {
            service('rattrapages')->modifier($rattrapage, $this->postedData(), $this->postedCoches());
        } catch (RegleMetierException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('rattrapage/detail/' . $id))->with('success', 'Rattrapage modifié avec succès');
    }

    /**
     * Annulation d'un rattrapage (ENS, POST)
     */
    public function refuser(int $id)
    {
        $rattrapage = $this->rattrapageModel->getRattrapageWithDetails($id);

        if ($redirect = $this->refuseSiPasModifiable($rattrapage)) {
            return $redirect;
        }

        try {
            service('rattrapages')->annuler($rattrapage);
        } catch (RegleMetierException $e) {
            return redirect()->to(site_url('rattrapage/detail/' . $id))->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('rattrapage'))->with('success', 'Rattrapage annulé avec succès.');
    }

    /**
     * Règles de validation du formulaire de rattrapage
     */
    private function rules(): array
    {
        return [
            'date'     => 'required|valid_date[Y-m-d]',
            'hour'     => 'required|regex_match[/^(?:[01]\d|2[0-3]):[0-5]\d$/]',
            'type'     => 'required|in_list[' . implode(',', array_keys(types_examen())) . ']',
            'duration' => 'required|regex_match[/^(?:[01]\d|2[0-3]):[0-5]\d$/]',
            'room'     => 'required|alpha_numeric|exact_length[3]',
        ];
    }

    /**
     * Données du rattrapage issues du formulaire validé
     */
    private function postedData(): array
    {
        return [
            'date_rattrapage' => $this->request->getPost('date'),
            'heure_debut'     => $this->request->getPost('hour'),
            'duree_minutes'   => duree_en_minutes((string) $this->request->getPost('duration')),
            'type_exam'       => $this->request->getPost('type'),
            'salle'           => $this->request->getPost('room'),
        ];
    }

    /**
     * Cases « convoqué » cochées dans le formulaire, indexées par code étudiant
     */
    private function postedCoches(): array
    {
        return (array) ($this->request->getPost('convoque') ?? []);
    }

    /**
     * Redirection si le DS n'existe pas ou n'appartient pas à l'enseignant
     */
    private function refuseSiPasResponsable($ds)
    {
        if (!$ds) {
            return redirect()->to(site_url('ds'))->with('error', 'DS non trouvé');
        }

        if (!$this->estResponsable($ds)) {
            return redirect()->to(site_url('ds/detail/' . $ds['id_ds']))
                ->with('error', 'Seul l\'enseignant du DS peut organiser son rattrapage.');
        }

        return null;
    }

    /**
     * Redirection si le rattrapage n'existe pas, n'appartient pas à
     * l'enseignant ou a déjà été annulé
     */
    private function refuseSiPasModifiable($rattrapage)
    {
        if (!$rattrapage) {
            return redirect()->to(site_url('rattrapage'))->with('error', 'Rattrapage non trouvé');
        }

        $detail = site_url('rattrapage/detail/' . $rattrapage['id_rattrapage']);

        if (!$this->estResponsable($rattrapage)) {
            return redirect()->to($detail)->with('error', 'Seul l\'enseignant du rattrapage peut le modifier.');
        }

        if ($rattrapage['etat'] === 'REFUSE') {
            return redirect()->to($detail)->with('error', 'Ce rattrapage a été annulé et ne peut plus être modifié.');
        }

        return null;
    }
}
