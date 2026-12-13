<?php

namespace App\Controllers;

use App\Models\DsModel;
use App\Models\RattrapageModel;
use App\Models\RessourceModel;
use App\Models\SemestersModel;
use App\Models\StudentsModel;
use App\Models\TeachersModel;

/**
 * Gestion des rattrapages.
 *
 * Connexion et rôle sont contrôlés par les filtres des routes ; les méthodes
 * vérifient en plus que l'enseignant agit bien sur son propre DS/rattrapage.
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

        $convoques = $this->postedConvoques($this->studentModel->getCandidatsRattrapage($idDs));

        if ($convoques === []) {
            return redirect()->back()->withInput()
                ->with('error', 'Sélectionnez au moins un étudiant à convoquer.');
        }

        // L'enseignant vient du DS, jamais d'un champ du formulaire
        $rattrapageId = $this->rattrapageModel->createWithStudents(
            ['id_ds' => $idDs, 'code' => $ds['enseignant_code'], 'mail_envoye' => 0] + $this->postedData(),
            array_column($convoques, 'id')
        );

        if (!$rattrapageId) {
            return redirect()->back()->withInput()->with('error', 'Erreur lors de la création du rattrapage');
        }

        // Les convocations ne partent qu'une fois le rattrapage enregistré
        $rattrapage = $this->rattrapageModel->getRattrapageWithDetails($rattrapageId);
        $allSent = $this->notifyStudents(
            $convoques,
            'Rattrapage le ' . date('d/m/Y', strtotime($rattrapage['date_rattrapage'])),
            'rattrapage_cree',
            $rattrapage
        );
        $this->rattrapageModel->markMailSent($rattrapageId, $allSent);

        return redirect()->to(site_url('rattrapage/detail/' . $rattrapageId))
            ->with('success', 'Rattrapage ajouté avec succès');
    }

    /**
     * Détail d'un rattrapage
     */
    public function detail(int $id)
    {
        $rattrapage = $this->chargerAJour($id);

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
        $rattrapage = $this->chargerAJour($id);

        if (! $rattrapage) {
            return redirect()->to(site_url('rattrapage'))->with('error', 'Rattrapage non trouvé');
        }

        if ($rattrapage['etat'] === 'REFUSE') {
            return redirect()->to(site_url('rattrapage/detail/' . $id))->with('error', 'Ce rattrapage est annulé : pas de feuille d\'émargement.');
        }

        return view('rattrapage/emargement', [
            'rattrapage' => $rattrapage,
            'students'   => $this->studentModel->getRattrapants($id, (int) $rattrapage['id_ds']),
            'heureFin'   => date('H:i', strtotime($rattrapage['heure_debut'] . ' +' . (int) $rattrapage['duree_minutes'] . ' minutes')),
        ]);
    }

    /**
     * Rattrapage avec ses détails, après mise à jour des états de son DS :
     * une page ouverte directement (lien d'un mail) affiche ainsi l'état réel.
     */
    private function chargerAJour(int $id): ?array
    {
        $rattrapage = $this->rattrapageModel->find($id);

        if ($rattrapage === null) {
            return null;
        }

        $this->dsModel->recalculerEtats((int) $rattrapage['id_ds']);

        return $this->rattrapageModel->getRattrapageWithDetails($id);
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

        $idDs = (int) $rattrapage['id_ds'];
        $convoques = $this->postedConvoques($this->studentModel->getCandidatsRattrapage($idDs, $id));

        if ($convoques === []) {
            return redirect()->back()->withInput()
                ->with('error', 'Sélectionnez au moins un étudiant, ou annulez le rattrapage.');
        }

        $anciens = $this->studentModel->getRattrapants($id, $idDs);

        if (!$this->rattrapageModel->updateWithStudents($id, $idDs, $this->postedData(), array_column($convoques, 'id'))) {
            return redirect()->back()->withInput()->with('error', 'Erreur lors de la modification du rattrapage');
        }

        $rattrapage = $this->rattrapageModel->getRattrapageWithDetails($id);
        $date = date('d/m/Y', strtotime($rattrapage['date_rattrapage']));

        // Seuls les étudiants concernés sont prévenus : les convoqués reçoivent
        // les nouvelles modalités, ceux retirés de la liste une annulation.
        $allSent = $this->notifyStudents($convoques, 'Modification du rattrapage du ' . $date, 'rattrapage_modifie', $rattrapage);
        $this->rattrapageModel->markMailSent($id, $allSent);

        $codesConvoques = array_column($convoques, 'id');
        $retires = array_filter($anciens, static fn (array $s): bool => !in_array($s['id'], $codesConvoques, true));
        $this->notifyStudents($retires, 'Rattrapage annulé pour le DS du ' . date('d/m/Y', strtotime($rattrapage['date_ds'])), 'rattrapage_annule', $rattrapage);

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

        $idDs = (int) $rattrapage['id_ds'];
        $students = $this->studentModel->getRattrapants($id, $idDs);

        if (!$this->rattrapageModel->annuler($id, $idDs)) {
            return redirect()->to(site_url('rattrapage/detail/' . $id))->with('error', 'Erreur lors de l\'annulation du rattrapage');
        }

        $this->notifyStudents(
            $students,
            'Rattrapage annulé pour le DS du ' . date('d/m/Y', strtotime($rattrapage['date_ds'])),
            'rattrapage_annule',
            $rattrapage
        );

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
     * Étudiants cochés dans le formulaire, limités aux candidats autorisés
     *
     * @param array $candidats lignes de StudentsModel::getCandidatsRattrapage()
     */
    private function postedConvoques(array $candidats): array
    {
        $coches = (array) ($this->request->getPost('convoque') ?? []);

        return array_values(array_filter($candidats, static fn (array $s): bool => isset($coches[$s['id']])));
    }

    /**
     * Envoie le même mail à une liste d'étudiants
     *
     * @return bool true si tous les envois ont réussi
     */
    private function notifyStudents(array $students, string $subject, string $view, array $rattrapage): bool
    {
        $allSent = true;

        foreach ($students as $student) {
            $sent = service('notifier')->send($student['email'], $subject, $view, [
                'student'    => $student,
                'rattrapage' => $rattrapage,
            ]);
            $allSent = $allSent && $sent;
        }

        return $allSent;
    }

    /**
     * L'utilisateur connecté est-il l'enseignant de ce DS / rattrapage ?
     */
    private function estResponsable(array $row): bool
    {
        return session()->get('fonction') === 'ENS' && $row['enseignant_code'] === $this->userCode();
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
