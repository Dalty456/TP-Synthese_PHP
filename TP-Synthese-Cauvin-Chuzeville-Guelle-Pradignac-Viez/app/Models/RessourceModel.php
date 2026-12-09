<?php

namespace App\Models;

use CodeIgniter\Model;

class RessourceModel extends Model
{
    protected $table = 'ressource';
    protected $primaryKey = 'coderessource';
    protected $allowedFields = ['coderessource', 'nomressource'];
    protected $useAutoIncrement = false;

    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps = false;

    /**
     * Règles de validation (appliquées par insert() et update()).
     * Le code (« R1.01 ») n'est contrôlé qu'à la création : il n'est pas modifiable.
     */
    protected $validationRules = [
        'coderessource' => ['label' => 'Code', 'rules' => 'required|regex_match[/^R[1-6]\.[0-9]{2}$/]|is_unique[ressource.coderessource]'],
        'nomressource'  => ['label' => 'Nom', 'rules' => 'required|min_length[2]|max_length[100]'],
    ];

    protected $validationMessages = [
        'coderessource' => [
            'regex_match' => 'Le code doit suivre le format R1.01 (R, semestre de 1 à 6, point, deux chiffres).',
        ],
    ];

    /**
     * Liste paginée des ressources pour la gestion par le DE
     * (recherche sur le code et le nom, filtre par semestre).
     */
    public function getPaginatedList(int $perPage, string $keyword = '', string $semesterCode = ''): array
    {
        $this->select(
            'ressource.coderessource, ressource.nomressource, '
            . '(SELECT COUNT(*) FROM ds WHERE ds.coderessource = ressource.coderessource) AS nb_ds, '
            . '(SELECT COUNT(*) FROM enseignant_ressource er WHERE er.coderessource = ressource.coderessource) AS nb_enseignants',
            false
        );

        if ($keyword !== '') {
            $this->groupStart()
                    ->like('ressource.coderessource', $keyword, 'both', null, true)
                    ->orLike('ressource.nomressource', $keyword, 'both', null, true)
                ->groupEnd();
        }

        if ($semesterCode !== '') {
            $this->like('ressource.coderessource', 'R' . substr($semesterCode, 1) . '.', 'after');
        }

        return $this->orderBy('ressource.coderessource', 'ASC')->paginate($perPage, 'default');
    }

    /**
     * Toutes les ressources regroupées par semestre (« S1 » => [code => nom]),
     * pour les cases à cocher du formulaire enseignant.
     *
     * @return array<string, array<string, string>>
     */
    public function getAllGroupedBySemester(): array
    {
        $grouped = [];

        foreach ($this->orderBy('coderessource', 'ASC')->findAll() as $resource) {
            $grouped['S' . substr($resource['coderessource'], 1, 1)][$resource['coderessource']] = $resource['nomressource'];
        }

        return $grouped;
    }

    /**
     * La ressource est-elle utilisée par un DS ?
     *
     * La suppression d'une ressource supprime en cascade ses DS : elle doit
     * donc être refusée dans ce cas.
     */
    public function isUsed(string $code): bool
    {
        return $this->db->table('ds')->where('coderessource', $code)->countAllResults() > 0;
    }

    public function getAllResourcesBySemesters(string $semesterCode)
    {
        // Extraire numéro semestre S1 → 1, S2 → 2, etc
        $numSemestre = substr($semesterCode, 1);

        return $this->select('ressource.coderessource, ressource.nomressource')
                    ->like('ressource.coderessource', 'R' . $numSemestre . '.', 'after') // filtre par préfixe R1., R2., etc
                    ->findAll();
    }


    /**
     * Récupère toutes les ressources pour un dropdown
     */
    public function getAllResourcesForDropdown(): array
    {
        $resources = $this->select('coderessource, nomressource')->orderBy('coderessource', 'ASC')->findAll();
        $dropdown = [];
        foreach ($resources as $resource) {
            $dropdown[$resource['coderessource']] = $resource['nomressource'];
        }
        return $dropdown;
    }

    /**
     * Récupère tous les codes de ressources pour la validation
     */
    public function getAllResourceCodes(): array
    {
        $resources = $this->select('coderessource')->findAll();
        return array_column($resources, 'coderessource');
    }

    /**
     * Récupère les ressources par semestre pour un dropdown
     */
    public function getResourcesBySemesterForDropdown(string $semesterCode): array
    {
        $resources = $this->getAllResourcesBySemesters($semesterCode);
        
        if (empty($resources)) {
            return $this->getAllResourcesForDropdown();
        }
        
        $dropdown = [];
        foreach ($resources as $resource) {
            // NE PAS concaténer ici, juste nom de ressource brut
            $dropdown[$resource['coderessource']] = $resource['nomressource'];
        }
        return $dropdown;
    }


    /**
     * Récupère les ressources par semestre pour AJAX
     */
    public function getResourcesBySemesterForAjax(string $semesterCode): array
    {
        $resources = $this->getAllResourcesBySemesters($semesterCode);
        
        if (empty($resources)) {
            $resources = $this->findAll();
        }
        
        $result = [];
        foreach ($resources as $resource) {
            $result[] = [
                'code' => $resource['coderessource'],
                'nom' => $resource['nomressource'], // Pas de concaténation ici non plus
            ];
        }
        return $result;
    
    }
    public function getNameByCode(string $code): ?string
    {
        $resource = $this->where('coderessource', $code)->first();
        return $resource ? $resource['nomressource'] : null;
    }
}
