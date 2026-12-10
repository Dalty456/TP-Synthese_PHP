<?php

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

class StudentsModel extends Model
{
    protected $table = 'etudiant';
    protected $primaryKey = 'code';
    protected $allowedFields = ['code', 'nom', 'prenom', 'email', 'classe', 'id_semestre', 'photo'];
    protected $useAutoIncrement = false;

    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps = false;

    /**
     * Règles de validation (appliquées par insert() et update()).
     * À la modification, les données contiennent « code_actuel » (champ non
     * enregistré) : l'unicité de l'email ignore alors l'étudiant lui-même.
     * CI4 exige qu'un champ utilisé comme {placeholder} ait ses propres règles.
     */
    protected $validationRules = [
        'code'        => ['label' => 'Code', 'rules' => 'required|alpha_numeric|min_length[3]|max_length[10]|is_unique[etudiant.code]'],
        'nom'         => ['label' => 'Nom', 'rules' => 'required|min_length[2]|max_length[50]'],
        'prenom'      => ['label' => 'Prénom', 'rules' => 'required|min_length[2]|max_length[50]'],
        'email'       => ['label' => 'Email', 'rules' => 'required|valid_email|max_length[100]|is_unique[etudiant.email,code,{code_actuel}]'],
        'classe'      => ['label' => 'Classe', 'rules' => 'permit_empty|alpha_numeric|max_length[5]'],
        'id_semestre' => ['label' => 'Semestre', 'rules' => 'required|is_not_unique[semestre.id_semestre]'],
        'code_actuel' => ['label' => 'Code', 'rules' => 'permit_empty|alpha_numeric|max_length[10]'],
    ];

    /**
     * Un étudiant avec le code de son semestre (formulaire de modification).
     */
    public function findWithSemester(string $code): ?array
    {
        return $this->select('etudiant.*, s.code AS semestre')
                    ->join('semestre s', 's.id_semestre = etudiant.id_semestre')
                    ->find($code);
    }

    /**
     * Liste paginée des étudiants pour la gestion par le DE
     * (recherche sur le code, le nom, le prénom et l'email, filtre par semestre).
     */
    public function getPaginatedList(int $perPage, string $keyword = '', string $semesterCode = ''): array
    {
        $this->select('etudiant.code, etudiant.nom, etudiant.prenom, etudiant.email, etudiant.classe, etudiant.photo, s.code AS semestre')
             ->join('semestre s', 's.id_semestre = etudiant.id_semestre');

        if ($keyword !== '') {
            $this->groupStart()
                    ->like('etudiant.code', $keyword, 'both', null, true)
                    ->orLike('etudiant.nom', $keyword, 'both', null, true)
                    ->orLike('etudiant.prenom', $keyword, 'both', null, true)
                    ->orLike('etudiant.email', $keyword, 'both', null, true)
                ->groupEnd();
        }

        if ($semesterCode !== '') {
            $this->where('s.code', $semesterCode);
        }

        return $this->orderBy('s.code', 'ASC')
                    ->orderBy('etudiant.nom', 'ASC')
                    ->orderBy('etudiant.prenom', 'ASC')
                    ->paginate($perPage, 'default');
    }

    /**
     * Enregistre (ou efface avec null) le nom du fichier de la photo d'un étudiant.
     *
     * Passe par le Query Builder : seule la colonne photo est concernée, les
     * règles de validation de la fiche (email unique...) n'ont pas à être rejouées.
     */
    public function setPhoto(string $code, ?string $fichier): bool
    {
        return (bool) $this->builder()->where('code', $code)->update(['photo' => $fichier]);
    }

    /**
     * L'étudiant a-t-il des absences enregistrées ?
     *
     * La suppression d'un étudiant supprime en cascade ses absences et ses
     * convocations : elle fausserait l'historique des DS.
     */
    public function hasAbsences(string $code): bool
    {
        return $this->db->table('absence')->where('code', $code)->countAllResults() > 0;
    }

    /**
     * Récupère tous les étudiants d'un semestre (formulaire d'ajout de DS et AJAX).
     *
     * La liste n'est volontairement pas paginée : elle est affichée dans un
     * formulaire, et paginer faisait perdre les cases cochées des autres pages.
     */
    public function getBySemester(string $semesterCode, ?string $keyword = null): array
    {
        $this->select('
            etudiant.code as id,
            etudiant.nom,
            etudiant.prenom,
            etudiant.classe
        ')
        ->join('semestre s', 's.id_semestre = etudiant.id_semestre')
        ->where('s.code', $semesterCode);

        $this->applyKeyword($keyword);

        $this->orderBy('etudiant.nom', 'asc');
        $this->orderBy('etudiant.prenom', 'asc');

        $results = $this->findAll();

        foreach ($results as &$row) {
            $row['absent'] = false;
            $row['justifie'] = false;
        }

        return $results;
    }

    /**
     * Récupère les codes de tous les étudiants d'un semestre (validation)
     *
     * @return list<string>
     */
    public function getCodesBySemesterId(int $idSemestre): array
    {
        $rows = $this->select('code')->where('id_semestre', $idSemestre)->findAll();

        return array_column($rows, 'code');
    }

    /**
     * Récupère tous les étudiants d'un semestre avec leur statut d'absence
     * pour un DS (formulaire de modification de DS)
     */
    public function getBySemesterWithAbsence(string $semesterCode, int $idDs): array
    {
        $this->select('
            etudiant.code as id,
            etudiant.nom,
            etudiant.prenom,
            etudiant.classe,
            (CASE WHEN a.code IS NOT NULL THEN 1 ELSE 0 END) as absent,
            COALESCE(a.absencejustifie, 0) as justifie
        ');

        $this->join('absence a', 'etudiant.code = a.code AND a.id_ds = ' . $idDs, 'left');
        $this->join('semestre s', 's.id_semestre = etudiant.id_semestre')
             ->where('s.code', $semesterCode);

        $this->orderBy('absent', 'DESC');
        $this->orderBy('etudiant.nom', 'ASC');
        $this->orderBy('etudiant.prenom', 'ASC');

        return $this->castFlags($this->findAll(), ['absent', 'justifie']);
    }

    /**
     * Récupère les étudiants absents à un DS (paginé, page de détail)
     */
    public function getAbsentStudentsForDs(int $idDs, int $perPage, ?string $keyword = null): array
    {
        $this->selectAbsents($idDs);
        $this->applyKeyword($keyword);

        $this->orderBy('etudiant.nom', 'ASC');
        $this->orderBy('etudiant.prenom', 'ASC');

        return $this->castFlags($this->paginate($perPage, 'default'), ['absent', 'justifie']);
    }

    /**
     * Récupère tous les étudiants absents à un DS (non paginé)
     */
    public function getAllAbsentsForDs(int $idDs): array
    {
        $this->selectAbsents($idDs);

        $this->orderBy('etudiant.nom', 'ASC');
        $this->orderBy('etudiant.prenom', 'ASC');

        return $this->castFlags($this->findAll(), ['absent', 'justifie']);
    }

    /**
     * Récupère les absents d'un DS qui peuvent être convoqués à un rattrapage :
     * ceux qui ne sont pas déjà convoqués à un autre rattrapage non annulé du
     * même DS. Chaque ligne porte un indicateur « convoque » pour le
     * rattrapage en cours de modification.
     *
     * @param int|null $idRattrapage rattrapage en cours de modification, null à la création
     */
    public function getCandidatsRattrapage(int $idDs, ?int $idRattrapage = null): array
    {
        $this->selectAbsents($idDs);

        $this->whereNotIn('etudiant.code', static function (BaseBuilder $builder) use ($idDs, $idRattrapage) {
            $builder->select('rt.codeetudiant')
                    ->from('rattrapants rt')
                    ->join('rattrapage r', 'r.id_rattrapage = rt.id_rattrapage')
                    ->where('r.id_ds', $idDs)
                    ->where('r.etat <>', 'REFUSE');

            if ($idRattrapage !== null) {
                $builder->where('r.id_rattrapage <>', $idRattrapage);
            }

            return $builder;
        });

        $this->orderBy('etudiant.nom', 'ASC');
        $this->orderBy('etudiant.prenom', 'ASC');

        $results = $this->castFlags($this->findAll(), ['absent', 'justifie']);

        $convoques = $idRattrapage === null
            ? []
            : model(RattrapageModel::class)->getRattrapantCodes($idRattrapage);

        foreach ($results as &$row) {
            $row['convoque'] = in_array($row['id'], $convoques, true);
        }

        return $results;
    }

    /**
     * Récupère les étudiants convoqués à un rattrapage (paginé, page de détail)
     */
    public function getRattrapantsPaginated(int $idRattrapage, int $idDs, int $perPage, ?string $keyword = null): array
    {
        $this->selectRattrapants($idRattrapage, $idDs);
        $this->applyKeyword($keyword);

        $this->orderBy('etudiant.nom', 'ASC');
        $this->orderBy('etudiant.prenom', 'ASC');

        return $this->castFlags($this->paginate($perPage, 'default'), ['justifie']);
    }

    /**
     * Récupère tous les étudiants convoqués à un rattrapage (envoi des mails)
     */
    public function getRattrapants(int $idRattrapage, int $idDs): array
    {
        $this->selectRattrapants($idRattrapage, $idDs);

        return $this->castFlags($this->findAll(), ['justifie']);
    }

    /**
     * Récupère des étudiants à partir d'une liste de codes
     *
     * @param list<string> $codes
     */
    public function getByCodes(array $codes): array
    {
        if ($codes === []) {
            return [];
        }

        return $this->select('code as id, nom, prenom, classe, email')
                    ->whereIn('code', $codes)
                    ->orderBy('nom', 'ASC')
                    ->orderBy('prenom', 'ASC')
                    ->findAll();
    }

    /**
     * Prépare la sélection des absents d'un DS
     */
    private function selectAbsents(int $idDs): void
    {
        $this->select('
            etudiant.code as id,
            etudiant.nom,
            etudiant.prenom,
            etudiant.classe,
            etudiant.email,
            1 as absent,
            COALESCE(a.absencejustifie, 0) as justifie
        ')
        ->join('absence a', 'etudiant.code = a.code')
        ->where('a.id_ds', $idDs);
    }

    /**
     * Prépare la sélection des convoqués d'un rattrapage
     */
    private function selectRattrapants(int $idRattrapage, int $idDs): void
    {
        $this->select('
            etudiant.code as id,
            etudiant.nom,
            etudiant.prenom,
            etudiant.classe,
            etudiant.email,
            COALESCE(a.absencejustifie, 0) as justifie
        ')
        ->join('rattrapants rt', 'rt.codeetudiant = etudiant.code')
        ->join('absence a', 'etudiant.code = a.code AND a.id_ds = ' . $idDs, 'left')
        ->where('rt.id_rattrapage', $idRattrapage);
    }

    /**
     * Applique la recherche par nom, prénom ou classe
     */
    private function applyKeyword(?string $keyword): void
    {
        if ($keyword === null || $keyword === '') {
            return;
        }

        $this->groupStart()
             ->like('etudiant.nom', $keyword, 'both', null, true)
             ->orLike('etudiant.prenom', $keyword, 'both', null, true)
             ->orLike('etudiant.classe', $keyword, 'both', null, true)
             ->groupEnd();
    }

    /**
     * Convertit en booléens les indicateurs renvoyés par la base
     *
     * @param list<string> $flags
     */
    private function castFlags(array $rows, array $flags): array
    {
        foreach ($rows as &$row) {
            foreach ($flags as $flag) {
                $row[$flag] = (bool) $row[$flag];
            }
        }

        return $rows;
    }
}
