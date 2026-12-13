<?php

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

class DsModel extends Model
{
    protected $table = 'ds';
    protected $primaryKey = 'id_ds';
    protected $allowedFields = ['id_semestre', 'date_ds', 'duree_minutes', 'type_exam', 'coderessource', 'codeenseignant', 'etat', 'commentaire'];

    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps = false;

    /**
     * Récupère la liste des DS avec pagination et filtres
     *
     * Filtres reconnus : keyword, resource, semester, teacher (code),
     * etat, student (code, nom ou prénom d'un absent), date_debut, date_fin,
     * owner (code d'un enseignant : ses DS et ceux de ses ressources).
     */
    public function getPaginatedDS(int $perPage, array $filters = [])
    {
        $this->select('
            ds.id_ds,
            ressource.coderessource,
            ressource.nomressource,
            enseignant.nom as enseignant_nom,
            enseignant.prenom as enseignant_prenom,
            ds.date_ds,
            ds.duree_minutes,
            ds.type_exam,
            semestre.code as semestre_code,
            ds.etat,
            (SELECT COUNT(*) FROM absence WHERE absence.id_ds = ds.id_ds) as nb_absences
        ');

        $this->join('ressource', 'ressource.coderessource = ds.coderessource');
        $this->join('enseignant', 'enseignant.code = ds.codeenseignant');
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
            $this->where('ds.codeenseignant', $filters['teacher']);
        }

        if (!empty($filters['etat'])) {
            $this->where('ds.etat', $filters['etat']);
        }

        if (!empty($filters['owner'])) {
            $owner = $filters['owner'];
            $this->groupStart()
                 ->where('ds.codeenseignant', $owner)
                 ->orWhereIn('ds.coderessource', static fn (BaseBuilder $builder) => $builder
                     ->select('er.coderessource')
                     ->from('enseignant_ressource er')
                     ->where('er.codeenseignant', $owner))
                 ->groupEnd();
        }

        if (!empty($filters['student'])) {
            $student = $filters['student'];
            $this->whereIn('ds.id_ds', static fn (BaseBuilder $builder) => $builder
                ->select('a.id_ds')
                ->from('absence a')
                ->join('etudiant e', 'e.code = a.code')
                ->groupStart()
                    ->like('e.code', $student, 'both', null, true)
                    ->orLike('e.nom', $student, 'both', null, true)
                    ->orLike('e.prenom', $student, 'both', null, true)
                ->groupEnd());
        }

        if (!empty($filters['date_debut'])) {
            $this->where('ds.date_ds >=', $filters['date_debut']);
        }

        if (!empty($filters['date_fin'])) {
            $this->where('ds.date_ds <=', $filters['date_fin']);
        }

        $this->orderBy('ds.date_ds', 'DESC');

        $results = $this->paginate($perPage, 'default');

        foreach ($results as &$row) {
            $row['duree_formatee'] = $this->formatDuree($row['duree_minutes']);
        }

        return $results;
    }

    /**
     * Récupère un DS avec tous ses détails
     */
    public function getDsWithDetails(int $id)
    {
        $this->select('
            ds.id_ds,
            ds.date_ds,
            ds.duree_minutes,
            ds.type_exam,
            ds.etat,
            ds.commentaire,
            ressource.coderessource,
            ressource.nomressource,
            enseignant.code as enseignant_code,
            enseignant.nom as enseignant_nom,
            enseignant.prenom as enseignant_prenom,
            enseignant.email as enseignant_email,
            semestre.id_semestre,
            semestre.code as semestre_code
        ');

        $this->join('ressource', 'ressource.coderessource = ds.coderessource');
        $this->join('enseignant', 'enseignant.code = ds.codeenseignant');
        $this->join('semestre', 'semestre.id_semestre = ds.id_semestre');

        $result = $this->where('ds.id_ds', $id)->first();

        if ($result) {
            $result['duree_formatee'] = $this->formatDuree($result['duree_minutes']);
            $result['enseignant_complet'] = $result['enseignant_prenom'] . ' ' . $result['enseignant_nom'];
        }

        return $result;
    }

    /**
     * Crée ou met à jour un DS et sa liste d'absents dans une seule transaction.
     *
     * L'état est déduit des absences : sans absent, il n'y a rien à rattraper
     * (REFUSE) ; un DS qui n'avait aucun absent repasse EN ATTENTE dès qu'on
     * lui en ajoute. Les états PREVU / TERMINE et un refus motivé par
     * l'enseignant ne sont pas écrasés.
     *
     * @param int|null            $id       null pour une création
     * @param array<string, bool> $absences code étudiant => absence justifiée ?
     *
     * @return int|false identifiant du DS, false en cas d'échec
     */
    public function saveWithAbsences(?int $id, array $data, array $absences)
    {
        $absentModel = model(AbsentModel::class);

        $this->db->transStart();

        if ($id === null) {
            $data['etat'] = $absences === [] ? 'REFUSE' : 'EN ATTENTE';
            $id = $this->insert($data, true);
        } else {
            $actuel = $this->find($id);

            if ($absences === []) {
                $data['etat'] = 'REFUSE';
            } elseif ($actuel['etat'] === 'REFUSE' && empty($actuel['commentaire'])) {
                $data['etat'] = 'EN ATTENTE';
            }

            $this->update($id, $data);
        }

        if ($id) {
            $absentModel->syncForDs((int) $id, $absences);
            $this->recalculerEtats((int) $id);
        }

        $this->db->transComplete();

        return $this->db->transStatus() && $id ? (int) $id : false;
    }

    /**
     * Indique qu'aucun rattrapage ne sera organisé pour ce DS,
     * avec un commentaire facultatif de l'enseignant.
     */
    public function refuser(int $idDs, ?string $commentaire): bool
    {
        return $this->update($idDs, [
            'etat'        => 'REFUSE',
            'commentaire' => ($commentaire === null || trim($commentaire) === '') ? null : trim($commentaire),
        ]);
    }

    /**
     * Formate la durée en HH:MM
     */
    private function formatDuree(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /**
     * Remet en cohérence l'état des rattrapages et des DS (tous, ou un seul).
     *
     * - un rattrapage PREVU dont la date est passée devient TERMINE ;
     * - un DS sans absent est REFUSE (rien à rattraper) ;
     * - un DS ayant un rattrapage PREVU est PREVU ;
     * - un DS PREVU dont tous les rattrapages sont passés est TERMINE ;
     * - un DS PREVU dont les rattrapages ont tous été annulés repasse EN ATTENTE.
     *
     * Un rattrapage annulé et un DS refusé par l'enseignant ne sont jamais
     * modifiés ici. Chaque règle est une seule requête UPDATE (auparavant :
     * une requête par ligne, à chaque affichage de liste).
     */
    public function recalculerEtats(?int $idDs = null): void
    {
        $today = date('Y-m-d');

        $filtreRattrapage = $idDs === null ? '' : ' AND id_ds = ?';
        $filtreDs         = $idDs === null ? '' : ' AND ds.id_ds = ?';
        $id               = $idDs === null ? [] : [$idDs];

        $aRattrapage = static fn (string $etat): string => "EXISTS (SELECT 1 FROM rattrapage r WHERE r.id_ds = ds.id_ds AND r.etat = '{$etat}')";

        $this->db->query(
            "UPDATE rattrapage SET etat = 'TERMINE' WHERE etat = 'PREVU' AND date_rattrapage < ?" . $filtreRattrapage,
            [$today, ...$id]
        );

        $this->db->query(
            "UPDATE ds SET etat = 'REFUSE'
              WHERE ds.etat <> 'REFUSE'
                AND NOT EXISTS (SELECT 1 FROM absence a WHERE a.id_ds = ds.id_ds)" . $filtreDs,
            $id
        );

        $this->db->query(
            "UPDATE ds SET etat = 'PREVU'
              WHERE ds.etat IN ('EN ATTENTE', 'TERMINE') AND " . $aRattrapage('PREVU') . $filtreDs,
            $id
        );

        $this->db->query(
            "UPDATE ds SET etat = 'TERMINE'
              WHERE ds.etat = 'PREVU' AND NOT " . $aRattrapage('PREVU') . ' AND ' . $aRattrapage('TERMINE') . $filtreDs,
            $id
        );

        $this->db->query(
            "UPDATE ds SET etat = 'EN ATTENTE'
              WHERE ds.etat = 'PREVU' AND NOT " . $aRattrapage('PREVU') . ' AND NOT ' . $aRattrapage('TERMINE') . $filtreDs,
            $id
        );
    }
}
