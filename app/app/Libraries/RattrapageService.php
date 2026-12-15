<?php

namespace App\Libraries;

use App\Models\DsModel;
use App\Models\RattrapageModel;
use App\Models\StudentsModel;

/**
 * Règles métier des rattrapages.
 *
 * Le contrôleur Rattrapage lit et valide la requête, vérifie que l'enseignant
 * agit sur son propre DS, puis délègue ici : choix des convoqués, écriture en
 * base, mails de convocation, de modification et d'annulation.
 * Une règle non respectée lève une RegleMetierException.
 */
class RattrapageService
{
    public function __construct(
        private readonly RattrapageModel $rattrapageModel,
        private readonly DsModel $dsModel,
        private readonly StudentsModel $studentModel,
        private readonly MailService $notifier,
    ) {
    }

    /**
     * Rattrapage avec ses détails, après mise à jour des états de son DS :
     * une page ouverte directement (lien d'un mail) affiche ainsi l'état réel.
     *
     * @return array<string, mixed>|null
     */
    public function chargerAJour(int $id): ?array
    {
        $rattrapage = $this->rattrapageModel->find($id);

        if ($rattrapage === null) {
            return null;
        }

        $this->dsModel->recalculerEtats((int) $rattrapage['id_ds']);

        return $this->rattrapageModel->getRattrapageWithDetails($id);
    }

    /**
     * Organise un rattrapage pour un DS et convoque les étudiants cochés.
     *
     * @param array<string, mixed>    $ds      ligne de DsModel::getDsWithDetails()
     * @param array<string, mixed>    $donnees date_rattrapage, heure_debut, duree_minutes, type_exam, salle
     * @param array<array-key, mixed> $coches  cases « convoqué » cochées, indexées par code étudiant
     *
     * @return int identifiant du rattrapage créé
     */
    public function creer(array $ds, array $donnees, array $coches): int
    {
        $idDs      = (int) $ds['id_ds'];
        $convoques = $this->convoques($this->studentModel->getCandidatsRattrapage($idDs), $coches);

        if ($convoques === []) {
            throw new RegleMetierException('Sélectionnez au moins un étudiant à convoquer.');
        }

        $this->verifierDisponibilites($donnees, (string) $ds['enseignant_code'], $convoques);

        // L'enseignant vient du DS, jamais d'un champ du formulaire
        $id = $this->rattrapageModel->createWithStudents(
            ['id_ds' => $idDs, 'code' => $ds['enseignant_code'], 'mail_envoye' => 0] + $donnees,
            array_column($convoques, 'id')
        );

        if (! $id) {
            throw new RegleMetierException('Erreur lors de la création du rattrapage');
        }

        // Les convocations ne partent qu'une fois le rattrapage enregistré
        $rattrapage = $this->rattrapageModel->getRattrapageWithDetails($id);
        $tousEnvoyes = $this->prevenir(
            $convoques,
            'Rattrapage le ' . date('d/m/Y', strtotime($rattrapage['date_rattrapage'])),
            'rattrapage_cree',
            $rattrapage
        );
        $this->rattrapageModel->markMailSent($id, $tousEnvoyes);

        return $id;
    }

    /**
     * Modifie un rattrapage et sa liste de convoqués.
     *
     * Les convoqués reçoivent les nouvelles modalités, les étudiants retirés
     * de la liste un mail d'annulation.
     *
     * @param array<string, mixed>    $rattrapage ligne de RattrapageModel::getRattrapageWithDetails()
     * @param array<string, mixed>    $donnees
     * @param array<array-key, mixed> $coches
     */
    public function modifier(array $rattrapage, array $donnees, array $coches): void
    {
        $id        = (int) $rattrapage['id_rattrapage'];
        $idDs      = (int) $rattrapage['id_ds'];
        $convoques = $this->convoques($this->studentModel->getCandidatsRattrapage($idDs, $id), $coches);

        if ($convoques === []) {
            throw new RegleMetierException('Sélectionnez au moins un étudiant, ou annulez le rattrapage.');
        }

        $this->verifierDisponibilites($donnees, (string) $rattrapage['code'], $convoques, $id);

        $anciens = $this->studentModel->getRattrapants($id, $idDs);

        if (! $this->rattrapageModel->updateWithStudents($id, $idDs, $donnees, array_column($convoques, 'id'))) {
            throw new RegleMetierException('Erreur lors de la modification du rattrapage');
        }

        $rattrapage = $this->rattrapageModel->getRattrapageWithDetails($id);
        $date       = date('d/m/Y', strtotime($rattrapage['date_rattrapage']));

        $tousEnvoyes = $this->prevenir($convoques, 'Modification du rattrapage du ' . $date, 'rattrapage_modifie', $rattrapage);
        $this->rattrapageModel->markMailSent($id, $tousEnvoyes);

        $codesConvoques = array_column($convoques, 'id');
        $retires        = array_filter($anciens, static fn (array $s): bool => ! in_array($s['id'], $codesConvoques, true));
        $this->prevenirAnnulation($retires, $rattrapage);
    }

    /**
     * Annule un rattrapage et prévient ses convoqués, qui redeviennent
     * disponibles pour un autre rattrapage.
     *
     * @param array<string, mixed> $rattrapage ligne de RattrapageModel::getRattrapageWithDetails()
     */
    public function annuler(array $rattrapage): void
    {
        $id       = (int) $rattrapage['id_rattrapage'];
        $idDs     = (int) $rattrapage['id_ds'];
        $students = $this->studentModel->getRattrapants($id, $idDs);

        if (! $this->rattrapageModel->annuler($id, $idDs)) {
            throw new RegleMetierException('Erreur lors de l\'annulation du rattrapage');
        }

        $this->prevenirAnnulation($students, $rattrapage);
    }

    /**
     * Refuse un créneau qui chevauche un autre rattrapage prévu pour la même
     * salle, le même enseignant ou l'un des étudiants convoqués.
     *
     * @param array<string, mixed>       $donnees   date_rattrapage, heure_debut, duree_minutes, salle
     * @param list<array<string, mixed>> $convoques lignes de convoques()
     *
     * @throws RegleMetierException
     */
    private function verifierDisponibilites(array $donnees, string $codeEnseignant, array $convoques, ?int $excluId = null): void
    {
        $debut = $this->minutes((string) $donnees['heure_debut']);
        $fin   = $debut + (int) $donnees['duree_minutes'];
        $codes = array_column($convoques, 'id');
        $erreurs = [];

        foreach ($this->rattrapageModel->getPrevusLeJour((string) $donnees['date_rattrapage'], $excluId) as $autre) {
            $autreDebut = $this->minutes((string) $autre['heure_debut']);
            $autreFin   = $autreDebut + (int) $autre['duree_minutes'];

            if ($debut >= $autreFin || $autreDebut >= $fin) {
                continue;
            }

            $creneau = substr((string) $autre['heure_debut'], 0, 5) . '-' . $this->heureFin($autre);

            if (strcasecmp((string) $autre['salle'], (string) $donnees['salle']) === 0) {
                $erreurs[] = 'La salle ' . $autre['salle'] . ' est déjà occupée de ' . $creneau . '.';
            }

            if ((string) $autre['code'] === $codeEnseignant) {
                $erreurs[] = 'Vous organisez déjà un rattrapage de ' . $creneau . '.';
            }

            $communs = array_intersect_key($autre['etudiants'], array_flip($codes));

            if ($communs !== []) {
                $erreurs[] = 'Déjà convoqué(s) à un rattrapage de ' . $creneau . ' : ' . implode(', ', $communs) . '.';
            }
        }

        if ($erreurs !== []) {
            throw new RegleMetierException('Créneau en conflit. ' . implode(' ', $erreurs));
        }
    }

    private function minutes(string $heure): int
    {
        return (int) substr($heure, 0, 2) * 60 + (int) substr($heure, 3, 2);
    }

    /**
     * Étudiants cochés, limités aux candidats autorisés : un code ajouté à la
     * main dans le formulaire est ignoré.
     *
     * @param list<array<string, mixed>> $candidats lignes de StudentsModel::getCandidatsRattrapage()
     * @param array<array-key, mixed>    $coches
     *
     * @return list<array<string, mixed>>
     */
    public function convoques(array $candidats, array $coches): array
    {
        return array_values(array_filter($candidats, static fn (array $s): bool => isset($coches[$s['id']])));
    }

    /**
     * Heure de fin (HH:MM) : heure de début + durée.
     *
     * @param array<string, mixed> $rattrapage
     */
    public function heureFin(array $rattrapage): string
    {
        return date('H:i', strtotime($rattrapage['heure_debut'] . ' +' . (int) $rattrapage['duree_minutes'] . ' minutes'));
    }

    /**
     * @param array<array-key, array<string, mixed>> $students
     * @param array<string, mixed>                   $rattrapage
     */
    private function prevenirAnnulation(array $students, array $rattrapage): void
    {
        $this->prevenir(
            $students,
            'Rattrapage annulé pour le DS du ' . date('d/m/Y', strtotime($rattrapage['date_ds'])),
            'rattrapage_annule',
            $rattrapage
        );
    }

    /**
     * Envoie le même mail à une liste d'étudiants.
     *
     * @param array<array-key, array<string, mixed>> $students
     * @param array<string, mixed>                   $rattrapage
     *
     * @return bool true si tous les envois ont réussi
     */
    private function prevenir(array $students, string $sujet, string $vue, array $rattrapage): bool
    {
        $tousEnvoyes = true;

        foreach ($students as $student) {
            $envoye = $this->notifier->send($student['email'], $sujet, $vue, [
                'student'    => $student,
                'rattrapage' => $rattrapage,
            ]);
            $tousEnvoyes = $tousEnvoyes && $envoye;
        }

        return $tousEnvoyes;
    }
}
