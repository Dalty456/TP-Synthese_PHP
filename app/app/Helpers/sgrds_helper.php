<?php

/**
 * Fonctions utilitaires propres à MySGRDS (durées, types d'examen, états).
 * Elles étaient auparavant recopiées dans les contrôleurs et les vues.
 */

if (! function_exists('types_examen')) {
    /**
     * Types d'examen autorisés (valeur en base => libellé).
     *
     * @return array<string, string>
     */
    function types_examen(): array
    {
        return ['MACHINE' => 'Machine', 'PAPIER' => 'Papier', 'ORAL' => 'Oral'];
    }
}

if (! function_exists('duree_en_minutes')) {
    /**
     * Convertit une durée saisie au format HH:MM en minutes.
     */
    function duree_en_minutes(string $duree): int
    {
        [$heures, $minutes] = array_pad(explode(':', $duree), 2, 0);

        return ((int) $heures * 60) + (int) $minutes;
    }
}

if (! function_exists('minutes_en_duree')) {
    /**
     * Convertit un nombre de minutes au format HH:MM (champ de formulaire).
     */
    function minutes_en_duree(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}

if (! function_exists('etats_ds')) {
    /**
     * États possibles d'un DS (valeur en base => libellé affiché).
     *
     * @return array<string, string>
     */
    function etats_ds(): array
    {
        return [
            'EN ATTENTE' => 'En attente',
            'PREVU'      => 'Rattrapage organisé',
            'TERMINE'    => 'Rattrapé',
            'REFUSE'     => 'Non-rattrapé',
        ];
    }
}

if (! function_exists('etats_rattrapage')) {
    /**
     * États possibles d'un rattrapage (valeur en base => libellé affiché).
     *
     * @return array<string, string>
     */
    function etats_rattrapage(): array
    {
        return [
            'PREVU'   => 'Prévu',
            'TERMINE' => 'Terminé',
            'REFUSE'  => 'Annulé',
        ];
    }
}

if (! function_exists('etat_badge')) {
    /**
     * Renvoie le badge HTML d'un état.
     *
     * @param array<string, string> $libelles etats_ds() ou etats_rattrapage()
     */
    function etat_badge(?string $etat, array $libelles): string
    {
        $classes = [
            'PREVU'      => 'etat-prevu',
            'REFUSE'     => 'etat-refuse',
            'TERMINE'    => 'etat-termine',
            'EN ATTENTE' => 'etat-en-attente',
        ];

        $texte  = $libelles[$etat] ?? 'En attente';
        $classe = $classes[$etat] ?? 'etat-en-attente';

        return '<span class="etat-badge ' . $classe . '">' . esc($texte) . '</span>';
    }
}

if (! function_exists('photo_etudiant_url')) {
    /**
     * Adresse de la photo d'un étudiant, ou de l'avatar par défaut s'il n'en a pas.
     *
     * Les listes du modèle renvoient le code sous la clé « id » : les deux sont acceptées.
     *
     * @param array{code?: string, id?: string, photo?: string|null} $etudiant
     */
    function photo_etudiant_url(array $etudiant): string
    {
        return photo_url('etudiants', $etudiant);
    }
}

if (! function_exists('photo_enseignant_url')) {
    /**
     * Adresse de la photo de profil d'un enseignant, ou de l'avatar par défaut.
     *
     * @param array{code?: string, photo?: string|null} $enseignant
     */
    function photo_enseignant_url(array $enseignant): string
    {
        return photo_url('enseignants', $enseignant);
    }
}

if (! function_exists('photo_url')) {
    /**
     * Adresse d'une photo servie par le contrôleur Photo (routes du groupe auth).
     *
     * @param 'etudiants'|'enseignants' $type
     * @param array<string, mixed>      $personne
     */
    function photo_url(string $type, array $personne): string
    {
        $code = $personne['code'] ?? $personne['id'] ?? null;

        if (empty($personne['photo']) || empty($code)) {
            return base_url('assets/images/avatar-defaut.svg');
        }

        // Le nom du fichier en paramètre change à chaque nouvelle extension :
        // il évite au navigateur de réafficher une ancienne photo.
        return site_url($type . '/photo/' . $code) . '?v=' . rawurlencode(basename((string) $personne['photo']));
    }
}
