<?php

namespace App\Models;

use CodeIgniter\I18n\Time;
use CodeIgniter\Model;

class TeachersModel extends Model
{
    protected $table = 'enseignant';
    protected $primaryKey = 'code';
    protected $allowedFields = [
        'code', 'nom', 'prenom', 'email', 'password', 'fonction',
        'reset_token', 'reset_expires', 'remember_token', 'remember_expires', 'photo',
    ];
    protected $useAutoIncrement = false;

    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps = false;

    /**
     * Règles de validation (appliquées par insert() et update() sur les seuls
     * champs fournis). À la modification, les données contiennent « code_actuel »
     * (champ non enregistré) : l'unicité de l'email ignore alors l'enseignant lui-même.
     * CI4 exige qu'un champ utilisé comme {placeholder} ait ses propres règles.
     */
    protected $validationRules = [
        'code'     => ['label' => 'Identifiant', 'rules' => 'required|alpha_numeric|min_length[3]|max_length[10]|is_unique[enseignant.code]'],
        'nom'      => ['label' => 'Nom', 'rules' => 'required|min_length[2]|max_length[50]'],
        'prenom'   => ['label' => 'Prénom', 'rules' => 'required|min_length[2]|max_length[50]'],
        'email'    => ['label' => 'Email', 'rules' => 'required|valid_email|max_length[100]|is_unique[enseignant.email,code,{code_actuel}]'],
        'fonction' => ['label' => 'Fonction', 'rules' => 'required|in_list[ENS,DE]'],
        'code_actuel' => ['label' => 'Identifiant', 'rules' => 'permit_empty|alpha_numeric|max_length[10]'],
    ];

    /**
     * Recherche un enseignant par son identifiant universitaire ou son email.
     */
    public function findByLogin(string $login): ?array
    {
        return $this->groupStart()
                        ->where('code', $login)
                        ->orWhere('email', $login)
                    ->groupEnd()
                    ->first();
    }

    /**
     * Recherche un enseignant par l'empreinte d'un jeton de réinitialisation
     * encore valide.
     */
    public function findByResetToken(string $tokenHash): ?array
    {
        return $this->where('reset_token', $tokenHash)
                    ->where('reset_expires >=', Time::now()->toDateTimeString())
                    ->first();
    }

    /**
     * Recherche un enseignant par l'empreinte d'un jeton « se souvenir de moi »
     * encore valide.
     */
    public function findByRememberToken(string $tokenHash): ?array
    {
        return $this->where('remember_token', $tokenHash)
                    ->where('remember_expires >=', Time::now()->toDateTimeString())
                    ->first();
    }

    /**
     * Crée un jeton de réinitialisation du mot de passe et renvoie sa valeur
     * en clair (à transmettre par mail). Seule l'empreinte est enregistrée.
     */
    public function createResetToken(string $code, int $validityHours = 1): string
    {
        $token = bin2hex(random_bytes(32));

        $this->update($code, [
            'reset_token'   => hash('sha256', $token),
            'reset_expires' => Time::now()->addHours($validityHours)->toDateTimeString(),
        ]);

        return $token;
    }

    /**
     * Enregistre un nouveau mot de passe et invalide les jetons existants.
     */
    public function changePassword(string $code, string $newPassword): bool
    {
        return $this->update($code, [
            'password'         => password_hash($newPassword, PASSWORD_DEFAULT),
            'reset_token'      => null,
            'reset_expires'    => null,
            'remember_token'   => null,
            'remember_expires' => null,
        ]);
    }

    /**
     * Récupère tous les professeurs pour un dropdown (code => Prénom Nom)
     */
    public function getAllTeachersForDropdown(): array
    {
        $teachers = $this->select('code, nom, prenom')->orderBy('nom', 'ASC')->orderBy('prenom', 'ASC')->findAll();
        $dropdown = [];
        foreach ($teachers as $teacher) {
            $dropdown[$teacher['code']] = $teacher['prenom'] . ' ' . $teacher['nom'];
        }
        return $dropdown;
    }

    /**
     * Récupère les professeurs par ressource pour un dropdown
     */
    public function getTeachersByResourceForDropdown(string $resourceCode): array
    {
        $teachers = $this->getTeachersByResourceCode($resourceCode);

        if (empty($teachers)) {
            return $this->getAllTeachersForDropdown();
        }

        $dropdown = [];
        foreach ($teachers as $teacher) {
            $dropdown[$teacher['code']] = $teacher['prenom'] . ' ' . $teacher['nom'];
        }
        return $dropdown;
    }

    /**
     * Récupère les professeurs associés à une ressource
     */
    public function getTeachersByResourceCode(string $resourceCode): array
    {
        return $this->select('enseignant.code, enseignant.nom, enseignant.prenom')
                    ->join('enseignant_ressource er', 'er.codeenseignant = enseignant.code')
                    ->where('er.coderessource', $resourceCode)
                    ->orderBy('enseignant.nom', 'ASC')
                    ->findAll();
    }

    /**
     * Récupère les codes des ressources associées à un enseignant
     *
     * @return list<string>
     */
    public function getResourceCodesByTeacher(string $teacherCode): array
    {
        $rows = $this->db->table('enseignant_ressource')
                         ->select('coderessource')
                         ->where('codeenseignant', $teacherCode)
                         ->get()
                         ->getResultArray();

        return array_column($rows, 'coderessource');
    }

    /**
     * Remplace les ressources associées à un enseignant.
     * Suppression et réinsertion sont faites dans une même transaction.
     *
     * @param list<string> $resourceCodes
     */
    public function setResources(string $teacherCode, array $resourceCodes): bool
    {
        $this->db->transStart();

        $this->db->table('enseignant_ressource')->where('codeenseignant', $teacherCode)->delete();

        foreach (array_unique($resourceCodes) as $resourceCode) {
            $this->db->table('enseignant_ressource')->insert([
                'codeenseignant' => $teacherCode,
                'coderessource'  => $resourceCode,
            ]);
        }

        $this->db->transComplete();

        return $this->db->transStatus();
    }

    /**
     * Liste paginée des enseignants pour la gestion par le DE
     * (recherche sur le code, le nom, le prénom et l'email).
     */
    public function getPaginatedList(int $perPage, string $keyword = ''): array
    {
        $this->select(
            'enseignant.code, enseignant.nom, enseignant.prenom, enseignant.email, enseignant.fonction, '
            . '(SELECT COUNT(*) FROM enseignant_ressource er WHERE er.codeenseignant = enseignant.code) AS nb_ressources',
            false
        );

        if ($keyword !== '') {
            $this->groupStart()
                    ->like('enseignant.code', $keyword, 'both', null, true)
                    ->orLike('enseignant.nom', $keyword, 'both', null, true)
                    ->orLike('enseignant.prenom', $keyword, 'both', null, true)
                    ->orLike('enseignant.email', $keyword, 'both', null, true)
                ->groupEnd();
        }

        return $this->orderBy('enseignant.nom', 'ASC')
                    ->orderBy('enseignant.prenom', 'ASC')
                    ->paginate($perPage, 'default');
    }

    /**
     * L'enseignant a-t-il des DS ou des rattrapages ?
     *
     * La suppression d'un enseignant supprime en cascade ses DS et ses
     * rattrapages : elle doit donc être refusée dans ce cas.
     */
    public function hasHistory(string $code): bool
    {
        return $this->db->table('ds')->where('codeenseignant', $code)->countAllResults() > 0
            || $this->db->table('rattrapage')->where('code', $code)->countAllResults() > 0;
    }

    /**
     * Crée un enseignant et ses ressources dans une même transaction.
     *
     * @param list<string> $resourceCodes
     */
    public function createWithResources(array $data, array $resourceCodes): bool
    {
        $this->db->transStart();

        // insert() renvoie false si la validation échoue : erreurs dans errors()
        if ($this->insert($data) === false) {
            $this->db->transRollback();

            return false;
        }

        $this->setResources($data['code'], $resourceCodes);

        $this->db->transComplete();

        return $this->db->transStatus();
    }

    /**
     * Modifie un enseignant et ses ressources dans une même transaction.
     *
     * @param list<string> $resourceCodes
     */
    public function updateWithResources(string $code, array $data, array $resourceCodes): bool
    {
        $this->db->transStart();

        if ($this->update($code, $data + ['code_actuel' => $code]) === false) {
            $this->db->transRollback();

            return false;
        }

        $this->setResources($code, $resourceCodes);

        $this->db->transComplete();

        return $this->db->transStatus();
    }

    /**
     * Génère l'identifiant d'un nouvel enseignant : initiale du nom, initiale
     * du prénom, puis numéro d'ordre sur 6 chiffres (ex. « lp000009 »),
     * comme les identifiants existants.
     */
    public function generateCode(string $nom, string $prenom): string
    {
        $row = $this->db->query(
            "SELECT COALESCE(MAX(CAST(SUBSTR(code, 3) AS INTEGER)), -1) AS dernier FROM enseignant WHERE code ~ '^[a-z]{2}[0-9]{6}$'"
        )->getRowArray();

        return $this->initiale($nom) . $this->initiale($prenom) . sprintf('%06d', (int) $row['dernier'] + 1);
    }

    /**
     * Première lettre (a-z, sans accent) d'un nom ou d'un prénom ; « x » à défaut
     */
    private function initiale(string $texte): string
    {
        $ascii = function_exists('transliterator_transliterate')
            ? (string) transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $texte)
            : strtolower($texte);

        return preg_match('/[a-z]/', $ascii, $m) === 1 ? $m[0] : 'x';
    }

    /**
     * Récupère tous les codes enseignants pour la validation
     */
    public function getAllTeacherCodes(): array
    {
        $teachers = $this->select('code')->findAll();
        return array_column($teachers, 'code');
    }
}
