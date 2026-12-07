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
     * Récupère tous les codes enseignants pour la validation
     */
    public function getAllTeacherCodes(): array
    {
        $teachers = $this->select('code')->findAll();
        return array_column($teachers, 'code');
    }
}
