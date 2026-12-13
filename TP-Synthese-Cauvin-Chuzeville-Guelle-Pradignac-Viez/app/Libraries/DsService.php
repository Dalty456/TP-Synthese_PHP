<?php

namespace App\Libraries;

use App\Models\DsModel;
use App\Models\RattrapageModel;
use App\Models\StudentsModel;

/**
 * Règles métier des devoirs surveillés.
 *
 * Le contrôleur DS lit et valide la requête, vérifie l'accès, puis délègue
 * ici : écriture en base, règles de refus et mail à l'enseignant.
 * Une règle non respectée lève une RegleMetierException.
 */
class DsService
{
    public function __construct(
        private readonly DsModel $dsModel,
        private readonly StudentsModel $studentModel,
        private readonly RattrapageModel $rattrapageModel,
        private readonly MailService $notifier,
    ) {
    }

    /**
     * Crée un DS avec ses absents et prévient son enseignant.
     *
     * @param array<string, mixed> $donnees colonnes du DS (id_semestre, date_ds, ...)
     * @param array<array-key, mixed> $absents   cases « absent » cochées, indexées par code étudiant
     * @param array<array-key, mixed> $justifies cases « justifié » cochées, indexées par code étudiant
     *
     * @return int identifiant du DS créé
     */
    public function creer(array $donnees, array $absents, array $justifies): int
    {
        $absences = $this->absences((int) $donnees['id_semestre'], $absents, $justifies);
        $id       = $this->dsModel->saveWithAbsences(null, $donnees, $absences);

        if (! $id) {
            throw new RegleMetierException('Erreur lors de la création du DS');
        }

        $this->prevenirEnseignant($id, 'Nouveau DS ajouté', 'ds_cree');

        return $id;
    }

    /**
     * Modifie un DS et ses absents, puis prévient son enseignant.
     *
     * @param array<string, mixed>    $ds      ligne de DsModel::getDsWithDetails()
     * @param array<string, mixed>    $donnees colonnes modifiées (date_ds, duree_minutes, type_exam)
     * @param array<array-key, mixed> $absents
     * @param array<array-key, mixed> $justifies
     */
    public function modifier(array $ds, array $donnees, array $absents, array $justifies): void
    {
        $id       = (int) $ds['id_ds'];
        $absences = $this->absences((int) $ds['id_semestre'], $absents, $justifies);

        if (! $this->dsModel->saveWithAbsences($id, $donnees, $absences)) {
            throw new RegleMetierException('Erreur lors de la modification du DS');
        }

        $this->prevenirEnseignant($id, 'DS modifié', 'ds_modifie');
    }

    /**
     * L'enseignant n'organisera pas de rattrapage pour ce DS.
     *
     * Refusé si un rattrapage est encore prévu (des étudiants resteraient
     * convoqués à un DS « non rattrapé ») ou si le DS n'attend plus de décision.
     *
     * @param array<string, mixed> $ds ligne de DsModel::getDsWithDetails()
     */
    public function refuser(array $ds, ?string $commentaire): void
    {
        $id = (int) $ds['id_ds'];

        if ($this->rattrapageModel->hasPrevuForDs($id)) {
            throw new RegleMetierException('Un rattrapage est prévu pour ce DS : annulez-le d\'abord.');
        }

        if ($ds['etat'] !== 'EN ATTENTE') {
            throw new RegleMetierException('Ce DS n\'est plus en attente de décision.');
        }

        if (! $this->dsModel->refuser($id, $commentaire)) {
            throw new RegleMetierException('Erreur lors de l\'enregistrement.');
        }
    }

    /**
     * Absences à enregistrer : les étudiants cochés absents qui appartiennent
     * bien au semestre du DS, avec leur justification.
     *
     * @param array<array-key, mixed> $absents
     * @param array<array-key, mixed> $justifies
     *
     * @return array<string, bool> code étudiant => absence justifiée ?
     */
    public function absences(int $idSemestre, array $absents, array $justifies): array
    {
        $valides  = $this->studentModel->getCodesBySemesterId($idSemestre);
        $absences = [];

        foreach (array_keys($absents) as $code) {
            if (in_array((string) $code, $valides, true)) {
                $absences[(string) $code] = isset($justifies[$code]);
            }
        }

        return $absences;
    }

    private function prevenirEnseignant(int $idDs, string $sujet, string $vue): void
    {
        $ds = $this->dsModel->getDsWithDetails($idDs);

        $this->notifier->send($ds['enseignant_email'], $sujet, $vue, [
            'ds'      => $ds,
            'absents' => $this->studentModel->getAllAbsentsForDs($idDs),
            'lien'    => site_url('ds/detail/' . $idDs),
        ]);
    }
}
