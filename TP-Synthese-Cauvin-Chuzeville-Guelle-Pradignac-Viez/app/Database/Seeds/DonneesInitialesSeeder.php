<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Données de départ (semestres, ressources, comptes, jeu d'essai) :
 * rejoue BD/initData.sql, qui reste l'unique source de ces données.
 *
 * Usage : `php spark db:seed DonneesInitialesSeeder` après `php spark migrate`.
 */
class DonneesInitialesSeeder extends Seeder
{
    public function run(): void
    {
        $this->db->query(file_get_contents(ROOTPATH . 'BD/initData.sql'));
    }
}
