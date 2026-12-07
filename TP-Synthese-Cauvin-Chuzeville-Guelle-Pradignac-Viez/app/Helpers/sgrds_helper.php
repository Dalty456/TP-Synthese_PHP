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
