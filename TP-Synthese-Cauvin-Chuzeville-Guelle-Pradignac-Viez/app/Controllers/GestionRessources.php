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
        // Validation faite par RessourceModel::$validationRules
        $created = $this->resourceModel->insert([
            'coderessource' => $this->request->getPost('code'),
            'nomressource'  => $this->request->getPost('nom'),
        ]);

        if ($created === false) {
            return $this->retourFormulaire();
        }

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

        if ($this->resourceModel->update($code, ['nomressource' => $this->request->getPost('nom')]) === false) {
            return $this->retourFormulaire();
        }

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

    /**
     * Retour au formulaire avec la saisie et les erreurs de validation du modèle
     */
    private function retourFormulaire()
    {
        return redirect()->back()->withInput()->with('errors', $this->resourceModel->errors());
    }

    private function retourListe(string $type, string $message)
    {
        return redirect()->to(site_url('gestion/ressources'))->with($type, $message);
    }
}
