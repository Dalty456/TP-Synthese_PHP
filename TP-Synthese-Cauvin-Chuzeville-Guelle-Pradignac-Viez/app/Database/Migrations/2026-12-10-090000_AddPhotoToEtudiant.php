<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Ajoute la photo des étudiants (équivalent de l'ALTER TABLE de BD/maj_v2.sql).
 *
 * La colonne contient le nom du fichier, rangé dans writable/uploads/etudiants.
 */
class AddPhotoToEtudiant extends Migration
{
    public function up(): void
    {
        // Rejouable : BD/BD.sql ou BD/maj_v2.sql ont pu créer la colonne avant
        if (! $this->db->fieldExists('photo', 'etudiant')) {
            $this->forge->addColumn('etudiant', [
                'photo' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            ]);
        }
    }

    public function down(): void
    {
        if ($this->db->fieldExists('photo', 'etudiant')) {
            $this->forge->dropColumn('etudiant', 'photo');
        }
    }
}
