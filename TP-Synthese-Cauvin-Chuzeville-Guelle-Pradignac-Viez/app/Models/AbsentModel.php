<?php

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

class AbsentModel extends Model
{
    protected $table = 'absence';
    // La clé réelle est composite (id_ds, code), ce que le Model CI4 ne gère
    // pas : les méthodes ci-dessous filtrent donc toujours sur les deux colonnes.
    protected $primaryKey = 'id_ds';
    protected $useAutoIncrement = false;
    protected $allowedFields = ['id_ds', 'code', 'absencejustifie'];

    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps = false;

    /**
     * Récupère les codes des étudiants absents à un DS
     *
     * @return list<string>
     */
    public function getCodesByDs(int $idDs): array
    {
        $rows = $this->builder()->select('code')->where('id_ds', $idDs)->get()->getResultArray();

        return array_column($rows, 'code');
    }

    /**
     * Compte les absences pour un DS
     */
    public function countAbsencesByDs(int $idDs): int
    {
        return $this->builder()->where('id_ds', $idDs)->countAllResults();
    }

    /**
     * Synchronise les absences d'un DS avec la liste fournie, sans tout
     * supprimer puis recréer : les absences conservées gardent leurs
     * convocations aux rattrapages, celles retirées les perdent.
     *
     * À appeler dans une transaction (voir DsModel::saveWithAbsences).
     *
     * @param array<string, bool> $absences code étudiant => absence justifiée ?
     */
    public function syncForDs(int $idDs, array $absences): void
    {
        $existants = $this->getCodesByDs($idDs);
        $nouveaux  = array_map('strval', array_keys($absences));

        $aRetirer = array_diff($existants, $nouveaux);
        if ($aRetirer !== []) {
            $this->db->table('rattrapants')
                     ->whereIn('codeetudiant', $aRetirer)
                     ->whereIn('id_rattrapage', static fn (BaseBuilder $builder) => $builder
                         ->select('id_rattrapage')
                         ->from('rattrapage')
                         ->where('id_ds', $idDs))
                     ->delete();

            $this->builder()->where('id_ds', $idDs)->whereIn('code', $aRetirer)->delete();
        }

        foreach ($absences as $code => $justifie) {
            $code = (string) $code;

            if (in_array($code, $existants, true)) {
                $this->builder()
                     ->where('id_ds', $idDs)
                     ->where('code', $code)
                     ->update(['absencejustifie' => $justifie ? 1 : 0]);
            } else {
                $this->builder()->insert([
                    'id_ds'           => $idDs,
                    'code'            => $code,
                    'absencejustifie' => $justifie ? 1 : 0,
                ]);
            }
        }
    }
}
