<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Migration;
use LogicException;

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
        if (! $this->colonneExiste('photo', 'etudiant')) {
            $this->forge->addColumn('etudiant', [
                'photo' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            ]);
        }
    }

    /**
     * $this->db est déclaré ConnectionInterface, qui ne contient pas fieldExists() :
     * la méthode est fournie par BaseConnection, dont héritent tous les pilotes.
     */
    private function colonneExiste(string $colonne, string $table): bool
    {
        if (! $this->db instanceof BaseConnection) {
            throw new LogicException('Connexion à la base inattendue.');
        }

        return $this->db->fieldExists($colonne, $table);
    }

    public function down(): void
    {
        if ($this->colonneExiste('photo', 'etudiant')) {
            $this->forge->dropColumn('etudiant', 'photo');
        }
    }
}
