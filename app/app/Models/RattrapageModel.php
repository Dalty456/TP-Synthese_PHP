<?php

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

class RattrapageModel extends Model
{
    protected $table = 'rattrapage';
    protected $primaryKey = 'id_rattrapage';

    protected $returnType = 'array';
    protected $useSoftDeletes = false;

    protected $allowedFields = [
        'id_ds',
        'code',
        'date_rattrapage',
        'duree_minutes',
        'heure_debut',
        'etat',
        'mail_envoye',
        'date_creation',
        'salle',
        'type_exam'
    ];

    protected $useTimestamps = false;

    /**
     * Récupère la liste des rattrapages avec pagination et filtres
     *
     * Filtres reconnus : keyword, resource, semester, teacher (code),
     * etat, student (code, nom ou prénom d'un convoqué), date_debut, date_fin,
     * owner (code d'un enseignant : ses rattrapages, ceux de ses DS et de ses ressources).
     */
    public function getPaginatedRattrapages(int $perPage, array $filters = [])
    {
        $this->select('
            rattrapage.id_rattrapage,
            rattrapage.date_rattrapage,
            rattrapage.duree_minutes,
            rattrapage.heure_debut,
            rattrapage.salle,
            rattrapage.etat,
            rattrapage.type_exam,
            ressource.coderessource,
            ressource.nomressource,
            enseignant.nom as enseignant_nom,
            enseignant.prenom as enseignant_prenom,
            semestre.code as semestre_code,
            ds.date_ds
        ');

        $this->join('ds', 'ds.id_ds = rattrapage.id_ds');
        $this->join('ressource', 'ressource.coderessource = ds.coderessource');
        $this->join('enseignant', 'enseignant.code = rattrapage.code');
        $this->join('semestre', 'semestre.id_semestre = ds.id_semestre');

        if (!empty($filters['keyword'])) {
            $this->groupStart()
                 ->like('ressource.nomressource', $filters['keyword'], 'both', null, true)
                 ->orLike('enseignant.nom', $filters['keyword'], 'both', null, true)
                 ->orLike('ressource.coderessource', $filters['keyword'], 'both', null, true)
                 ->groupEnd();
        }

        if (!empty($filters['resource'])) {
            $this->where('ds.coderessource', $filters['resource']);
        }

        if (!empty($filters['semester'])) {
            $this->where('semestre.code', $filters['semester']);
        }

        if (!empty($filters['teacher'])) {
            $this->where('rattrapage.code', $filters['teacher']);
        }

        if (!empty($filters['etat'])) {
            $this->where('rattrapage.etat', $filters['etat']);
        }

        if (!empty($filters['owner'])) {
            $owner = $filters['owner'];
            $this->groupStart()
                 ->where('rattrapage.code', $owner)
                 ->orWhere('ds.codeenseignant', $owner)
                 ->orWhereIn('ds.coderessource', static fn (BaseBuilder $builder) => $builder
                     ->select('er.coderessource')
                     ->from('enseignant_ressource er')
                     ->where('er.codeenseignant', $owner))
                 ->groupEnd();
        }

        if (!empty($filters['student'])) {
            $student = $filters['student'];
            $this->whereIn('rattrapage.id_rattrapage', static fn (BaseBuilder $builder) => $builder
                ->select('rt.id_rattrapage')
                ->from('rattrapants rt')
                ->join('etudiant e', 'e.code = rt.codeetudiant')
                ->groupStart()
                    ->like('e.code', $student, 'both', null, true)
                    ->orLike('e.nom', $student, 'both', null, true)
                    ->orLike('e.prenom', $student, 'both', null, true)
                ->groupEnd());
        }

        if (!empty($filters['date_debut'])) {
            $this->where('rattrapage.date_rattrapage >=', $filters['date_debut']);
        }

        if (!empty($filters['date_fin'])) {
            $this->where('rattrapage.date_rattrapage <=', $filters['date_fin']);
        }

        $this->orderBy('rattrapage.date_rattrapage', 'DESC');

        $results = $this->paginate($perPage, 'default');

        foreach ($results as &$row) {
            $row['duree_formatee'] = $this->formatDuree($row['duree_minutes']);
        }

        return $results;
    }

    /**
     * Récupère un rattrapage avec tous ses détails
     */
    public function getRattrapageWithDetails(int $id)
    {
        $this->select('
            rattrapage.*,
            ds.date_ds,
            ds.type_exam as ds_type_exam,
            ressource.coderessource,
            ressource.nomressource,
            enseignant.code as enseignant_code,
            enseignant.nom as enseignant_nom,
            enseignant.prenom as enseignant_prenom,
            semestre.id_semestre,
            semestre.code as semestre_code
        ');

        $this->join('ds', 'ds.id_ds = rattrapage.id_ds');
        $this->join('ressource', 'ressource.coderessource = ds.coderessource');
        $this->join('enseignant', 'enseignant.code = rattrapage.code');
        $this->join('semestre', 'semestre.id_semestre = ds.id_semestre');

        $result = $this->where('rattrapage.id_rattrapage', $id)->first();

        if ($result) {
            $result['duree_formatee'] = $this->formatDuree($result['duree_minutes']);
            $result['enseignant_complet'] = $result['enseignant_prenom'] . ' ' . $result['enseignant_nom'];
        }

        return $result;
    }

    /**
     * Récupère les rattrapages d'un DS (du plus récent au plus ancien)
     */
    public function getByDs(int $idDs): array
    {
        return $this->where('id_ds', $idDs)
                    ->orderBy('date_rattrapage', 'DESC')
                    ->orderBy('heure_debut', 'DESC')
                    ->findAll();
    }

    /**
     * Indique si un DS a un rattrapage encore prévu
     */
    public function hasPrevuForDs(int $idDs): bool
    {
        return $this->where('id_ds', $idDs)->where('etat', 'PREVU')->countAllResults() > 0;
    }

    /**
     * Rattrapages prévus un jour donné, avec les étudiants convoqués
     * (pour détecter les chevauchements de créneaux).
     *
     * @return list<array<string, mixed>> chaque ligne porte une clé « etudiants » : [code => « Prénom Nom »]
     */
    public function getPrevusLeJour(string $date, ?int $excluId = null): array
    {
        $builder = $this->where('date_rattrapage', $date)->where('etat', 'PREVU');

        if ($excluId !== null) {
            $builder->where('id_rattrapage !=', $excluId);
        }

        $rattrapages = $builder->findAll();

        foreach ($rattrapages as &$r) {
            $rows = $this->db->table('rattrapants rt')
                             ->select('e.code, e.prenom, e.nom')
                             ->join('etudiant e', 'e.code = rt.codeetudiant')
                             ->where('rt.id_rattrapage', $r['id_rattrapage'])
                             ->get()
                             ->getResultArray();

            $r['etudiants'] = [];
            foreach ($rows as $row) {
                $r['etudiants'][$row['code']] = trim($row['prenom'] . ' ' . $row['nom']);
            }
        }
        unset($r);

        return $rattrapages;
    }

    /**
     * Récupère les codes des étudiants convoqués à un rattrapage
     *
     * @return list<string>
     */
    public function getRattrapantCodes(int $idRattrapage): array
    {
        $rows = $this->db->table('rattrapants')
                         ->select('codeetudiant')
                         ->where('id_rattrapage', $idRattrapage)
                         ->get()
                         ->getResultArray();

        return array_column($rows, 'codeetudiant');
    }

    /**
     * Crée un rattrapage, convoque ses étudiants et passe le DS à PREVU,
     * le tout dans une transaction.
     *
     * @param list<string> $codesEtudiants étudiants convoqués
     *
     * @return int|false identifiant du rattrapage, false en cas d'échec
     */
    public function createWithStudents(array $data, array $codesEtudiants)
    {
        $this->db->transStart();

        $data['etat'] = 'PREVU';
        $id = $this->insert($data, true);

        if ($id) {
            $this->replaceRattrapants((int) $id, $codesEtudiants);

            // Un refus antérieur est levé puisqu'un rattrapage est finalement organisé
            $this->db->table('ds')
                     ->where('id_ds', $data['id_ds'])
                     ->update(['etat' => 'PREVU', 'commentaire' => null]);

            model(DsModel::class)->recalculerEtats((int) $data['id_ds']);
        }

        $this->db->transComplete();

        return $this->db->transStatus() && $id ? (int) $id : false;
    }

    /**
     * Met à jour un rattrapage et la liste de ses convoqués (transaction).
     *
     * @param list<string> $codesEtudiants
     */
    public function updateWithStudents(int $id, int $idDs, array $data, array $codesEtudiants): bool
    {
        $this->db->transStart();

        $data['etat'] = 'PREVU';
        $this->update($id, $data);
        $this->replaceRattrapants($id, $codesEtudiants);
        model(DsModel::class)->recalculerEtats($idDs);

        $this->db->transComplete();

        return $this->db->transStatus();
    }

    /**
     * Annule un rattrapage. Ses convoqués redeviennent disponibles pour un
     * autre rattrapage et l'état du DS est recalculé.
     */
    public function annuler(int $id, int $idDs): bool
    {
        $this->db->transStart();

        $this->update($id, ['etat' => 'REFUSE']);
        model(DsModel::class)->recalculerEtats($idDs);

        $this->db->transComplete();

        return $this->db->transStatus();
    }

    /**
     * Note que les convocations d'un rattrapage ont bien été envoyées
     */
    public function markMailSent(int $id, bool $sent = true): bool
    {
        return $this->update($id, ['mail_envoye' => $sent ? 1 : 0]);
    }

    /**
     * Remplace la liste des étudiants convoqués à un rattrapage
     *
     * @param list<string> $codesEtudiants
     */
    private function replaceRattrapants(int $idRattrapage, array $codesEtudiants): void
    {
        $table = $this->db->table('rattrapants');

        $table->where('id_rattrapage', $idRattrapage)->delete();

        foreach (array_unique($codesEtudiants) as $code) {
            $table->insert([
                'id_rattrapage' => $idRattrapage,
                'codeetudiant'  => $code,
            ]);
        }
    }

    /**
     * Formate la durée sous la forme 1h30
     */
    private function formatDuree(int $minutes): string
    {
        return intdiv($minutes, 60) . 'h' . sprintf('%02d', $minutes % 60);
    }
}
