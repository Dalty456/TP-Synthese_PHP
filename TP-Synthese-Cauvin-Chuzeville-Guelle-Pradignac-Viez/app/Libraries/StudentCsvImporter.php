<?php

namespace App\Libraries;

use App\Models\SemestersModel;
use App\Models\StudentsModel;
use CodeIgniter\Database\Exceptions\DatabaseException;

/**
 * Import en masse des étudiants depuis un fichier CSV (gestion DE).
 *
 * Format : une ligne d'en-tête puis un étudiant par ligne, séparateur « ; » ou « , ».
 * Colonnes obligatoires : code, nom, prenom, email, semestre (S1 à S6). Colonne facultative : classe.
 *
 * Un étudiant dont le code existe déjà est mis à jour (changement de semestre à la
 * rentrée), sinon il est créé. L'import est « tout ou rien » : à la moindre erreur,
 * aucune ligne n'est enregistrée et toutes les erreurs sont renvoyées avec leur numéro de ligne.
 */
class StudentCsvImporter
{
    public const COLONNES_OBLIGATOIRES = ['code', 'nom', 'prenom', 'email', 'semestre'];
    public const COLONNE_FACULTATIVE   = 'classe';
    public const MAX_LIGNES            = 2000;

    /** Erreurs affichées au plus (un fichier entièrement faux en produirait des centaines). */
    private const MAX_ERREURS = 20;

    public function __construct(
        private readonly StudentsModel $students,
        private readonly SemestersModel $semesters,
    ) {
    }

    /**
     * Contenu d'un fichier modèle à remplir.
     */
    public static function modele(): string
    {
        return "code;nom;prenom;email;semestre;classe\r\n"
            . "ab123456;Dupont;Jeanne;ab123456@etu.univ-lehavre.fr;S1;A1\r\n";
    }

    /**
     * Découpe le contenu du fichier en lignes associatives.
     *
     * @return array{lignes: array<int, array<string, string>>, erreurs: list<string>}
     *               lignes indexées par leur numéro dans le fichier (l'en-tête est la ligne 1)
     */
    public function lire(string $contenu): array
    {
        $contenu = $this->enUtf8($contenu);
        $textes  = preg_split('/\r\n|\r|\n/', $contenu) ?: [];

        $entete = array_shift($textes);
        if ($entete === null || trim($entete) === '') {
            return ['lignes' => [], 'erreurs' => ['Le fichier est vide.']];
        }

        $separateur = substr_count($entete, ';') >= substr_count($entete, ',') ? ';' : ',';
        $colonnes   = array_map($this->normaliserColonne(...), str_getcsv($entete, $separateur, '"', ''));

        $manquantes = array_diff(self::COLONNES_OBLIGATOIRES, $colonnes);
        if ($manquantes !== []) {
            return ['lignes' => [], 'erreurs' => [
                'Colonne(s) manquante(s) dans l\'en-tête : ' . implode(', ', $manquantes)
                . '. Attendu : ' . implode(';', self::COLONNES_OBLIGATOIRES) . ';' . self::COLONNE_FACULTATIVE . '.',
            ]];
        }

        $lignes  = [];
        $erreurs = [];

        foreach ($textes as $i => $texte) {
            if (trim($texte) === '') {
                continue;
            }

            $numero  = $i + 2;
            $valeurs = array_map('trim', str_getcsv($texte, $separateur, '"', ''));

            if (count($valeurs) !== count($colonnes)) {
                $erreurs[] = "Ligne {$numero} : " . count($valeurs) . ' valeur(s) au lieu de ' . count($colonnes) . '.';

                continue;
            }

            $lignes[$numero] = array_combine($colonnes, $valeurs);
        }

        if ($lignes === [] && $erreurs === []) {
            $erreurs[] = 'Le fichier ne contient aucun étudiant.';
        }

        if (count($lignes) > self::MAX_LIGNES) {
            $erreurs[] = 'Le fichier dépasse ' . self::MAX_LIGNES . ' étudiants : découpez-le en plusieurs fichiers.';
        }

        return ['lignes' => $lignes, 'erreurs' => $erreurs];
    }

    /**
     * Enregistre les lignes lues, dans une transaction.
     *
     * @param array<int, array<string, string>> $lignes
     *
     * @return array{ajoutes: int, modifies: int, erreurs: list<string>}
     */
    public function importer(array $lignes): array
    {
        $resultat = ['ajoutes' => 0, 'modifies' => 0, 'erreurs' => []];
        $codesVus = [];
        $emailsVus = [];

        $db = $this->students->db;
        $db->transBegin();

        try {
            foreach ($lignes as $numero => $ligne) {
                $erreur = $this->enregistrerLigne($ligne, $codesVus, $emailsVus, $resultat);

                if ($erreur !== null) {
                    $resultat['erreurs'][] = "Ligne {$numero} : {$erreur}";

                    if (count($resultat['erreurs']) >= self::MAX_ERREURS) {
                        $resultat['erreurs'][] = 'Import interrompu après ' . self::MAX_ERREURS . ' erreurs.';
                        break;
                    }
                }
            }
        } catch (DatabaseException $e) {
            log_message('error', 'Import CSV des étudiants : ' . $e->getMessage());
            $resultat['erreurs'][] = 'Erreur de la base de données pendant l\'import.';
        }

        if ($resultat['erreurs'] !== []) {
            $db->transRollback();
            $resultat['ajoutes'] = $resultat['modifies'] = 0;

            return $resultat;
        }

        $db->transCommit();

        return $resultat;
    }

    /**
     * Crée ou met à jour un étudiant ; renvoie le message d'erreur, ou null si tout va bien.
     *
     * @param array<string, string>                              $ligne
     * @param array<string, true>                                $codesVus
     * @param array<string, true>                                $emailsVus
     * @param array{ajoutes: int, modifies: int, erreurs: list<string>} $resultat
     */
    private function enregistrerLigne(array $ligne, array &$codesVus, array &$emailsVus, array &$resultat): ?string
    {
        $code  = $ligne['code'];
        $email = strtolower($ligne['email']);

        if (isset($codesVus[strtolower($code)])) {
            return "l'identifiant « {$code} » apparaît plusieurs fois dans le fichier.";
        }
        if (isset($emailsVus[$email])) {
            return "l'email « {$ligne['email']} » apparaît plusieurs fois dans le fichier.";
        }
        $codesVus[strtolower($code)] = true;
        $emailsVus[$email]           = true;

        $idSemestre = $this->semesters->getIdByCode(strtoupper($ligne['semestre']));
        if ($idSemestre === null) {
            return "semestre « {$ligne['semestre']} » inconnu (attendu : S1 à S6).";
        }

        $donnees = [
            'nom'         => $ligne['nom'],
            'prenom'      => $ligne['prenom'],
            'email'       => $ligne['email'],
            'id_semestre' => $idSemestre,
        ];

        // Sans colonne « classe », la classe des étudiants existants n'est pas effacée
        if (array_key_exists(self::COLONNE_FACULTATIVE, $ligne)) {
            $donnees['classe'] = $ligne[self::COLONNE_FACULTATIVE] !== '' ? $ligne[self::COLONNE_FACULTATIVE] : null;
        }

        // Validation faite par StudentsModel::$validationRules
        if ($this->students->find($code) !== null) {
            $ok = $this->students->update($code, $donnees + ['code_actuel' => $code]);
            $resultat['modifies'] += $ok ? 1 : 0;
        } else {
            $ok = $this->students->insert($donnees + ['code' => $code]) !== false;
            $resultat['ajoutes'] += $ok ? 1 : 0;
        }

        return $ok ? null : implode(' ', $this->students->errors());
    }

    /**
     * Excel enregistre souvent ses CSV en Windows-1252 et parfois avec un BOM UTF-8.
     */
    private function enUtf8(string $contenu): string
    {
        if (str_starts_with($contenu, "\xEF\xBB\xBF")) {
            $contenu = substr($contenu, 3);
        }

        return mb_check_encoding($contenu, 'UTF-8') ? $contenu : mb_convert_encoding($contenu, 'UTF-8', 'Windows-1252');
    }

    /**
     * « Prénom », « PRENOM » et «  prenom » désignent la même colonne.
     */
    private function normaliserColonne(string $nom): string
    {
        return strtr(mb_strtolower(trim($nom)), ['é' => 'e', 'è' => 'e', 'ê' => 'e']);
    }
}
