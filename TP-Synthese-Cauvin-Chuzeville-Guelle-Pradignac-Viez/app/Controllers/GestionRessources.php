<?php

namespace App\Controllers;

use App\Models\RessourceModel;
use App\Models\SemestersModel;

/**
 * Gestion des ressources (matières) par le directeur des études.
 *
 * Le rôle DE est contrôlé par le filtre des routes. Le code d'une ressource
 * (« R1.01 ») sert de clé et détermine son semestre : il n'est pas modifiable.
 */
class GestionRessources extends BaseController
{
    protected RessourceModel $resourceModel;

    public function __construct()
    {
        $this->resourceModel = model(RessourceModel::class);
    }

    /**
     * Liste paginée avec recherche et filtre par semestre
     */
    public function index()
    {
        $keyword  = trim((string) ($this->request->getGet('keyword') ?? ''));
        $semestres = model(SemestersModel::class)->getAllSemestersForDropdown();
        $semester = (string) ($this->request->getGet('semester') ?? '');

        if (! isset($semestres[$semester])) {
            $semester = '';
        }

        return view('gestion/ressources/index', [
            'ressources' => $this->resourceModel->getPaginatedList($this->perPage(), $keyword, $semester),
            'pager'      => $this->resourceModel->pager,
            'keyword'    => $keyword,
            'semester'   => $semester,
            'semesters'  => $semestres,
        ]);
    }

    /**
     * Formulaire de création
     */
    public function ajout()
    {
        return view('gestion/ressources/formulaire', ['ressource' => null]);
    }

    /**
     * Création d'une ressource
     */
    public function save()
    {
        $rules = $this->rules() + [
            'code' => 'required|regex_match[/^R[1-6]\.[0-9]{2}$/]|is_unique[ressource.coderessource]',
        ];

        $messages = [
            'code' => ['regex_match' => 'Le code doit suivre le format R1.01 (R, semestre de 1 à 6, point, deux chiffres).'],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput();
        }

        $this->resourceModel->insert([
            'coderessource' => $this->request->getPost('code'),
            'nomressource'  => $this->request->getPost('nom'),
        ]);

        return $this->retourListe('success', 'Ressource ajoutée.');
    }

    /**
     * Formulaire de modification
     */
    public function modifier(string $code)
    {
        $ressource = $this->resourceModel->find($code);

        if (! $ressource) {
            return $this->retourListe('error', 'Ressource non trouvée.');
        }

        return view('gestion/ressources/formulaire', ['ressource' => $ressource]);
    }

    /**
     * Mise à jour du nom d'une ressource
     */
    public function update(string $code)
    {
        if (! $this->resourceModel->find($code)) {
            return $this->retourListe('error', 'Ressource non trouvée.');
        }

        if (! $this->validate($this->rules())) {
            return redirect()->back()->withInput();
        }

        $this->resourceModel->update($code, ['nomressource' => $this->request->getPost('nom')]);

        return $this->retourListe('success', 'Ressource modifiée.');
    }

    /**
     * Suppression (POST), refusée si des DS utilisent la ressource
     */
    public function supprimer(string $code)
    {
        if (! $this->resourceModel->find($code)) {
            return $this->retourListe('error', 'Ressource non trouvée.');
        }

        if ($this->resourceModel->isUsed($code)) {
            return $this->retourListe('error', 'Des DS utilisent cette ressource : elle ne peut pas être supprimée.');
        }

        $this->resourceModel->delete($code);

        return $this->retourListe('success', 'Ressource supprimée.');
    }

    private function rules(): array
    {
        return ['nom' => 'required|min_length[2]|max_length[100]'];
    }

    private function retourListe(string $type, string $message)
    {
        return redirect()->to(site_url('gestion/ressources'))->with($type, $message);
    }
}
