<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Schéma initial de MySGRDS (équivalent de BD/BD.sql, sans les DROP).
 *
 * Le schéma utilise des fonctionnalités propres à PostgreSQL que le Forge de
 * CodeIgniter ne sait pas exprimer : types ENUM et héritage de tables
 * (« INHERITS (personne) »). Les instructions sont donc écrites en SQL.
 *
 * À exécuter sur un schéma vide : `php spark migrate`. Une base installée avec
 * BD.sql ne doit pas être migrée (les types existent déjà).
 */
class CreateSgrdsSchema extends Migration
{
    public function up(): void
    {
        $this->db->query("CREATE TYPE fonction AS ENUM ('ENS', 'DE')");
        $this->db->query("CREATE TYPE type_exam AS ENUM ('MACHINE', 'ORAL', 'PAPIER')");
        $this->db->query("CREATE TYPE etat AS ENUM ('PREVU', 'REFUSE', 'TERMINE', 'EN ATTENTE')");

        $this->db->query(<<<'SQL'
            CREATE TABLE personne (
                code VARCHAR(10) PRIMARY KEY,
                nom VARCHAR(50) NOT NULL,
                prenom VARCHAR(50) NOT NULL,
                email VARCHAR(100) UNIQUE
            )
            SQL);

        // Empreintes SHA-256 des jetons : le jeton en clair n'est jamais stocké.
        // Les contraintes UNIQUE de personne ne sont pas héritées (INHERITS).
        $this->db->query(<<<'SQL'
            CREATE TABLE enseignant (
                password VARCHAR(100) NOT NULL,
                fonction fonction NOT NULL DEFAULT 'ENS',
                reset_token VARCHAR(100),
                reset_expires TIMESTAMP,
                remember_token VARCHAR(64),
                remember_expires TIMESTAMP,
                photo VARCHAR(255),
                PRIMARY KEY (code),
                CONSTRAINT enseignant_email_unique UNIQUE (email)
            ) INHERITS (personne)
            SQL);

        $this->forge->addField([
            'id_semestre' => ['type' => 'SERIAL'],
            'code'        => ['type' => 'VARCHAR', 'constraint' => 2],
            'annee'       => ['type' => 'VARCHAR', 'constraint' => 15],
        ]);
        $this->forge->addPrimaryKey('id_semestre');
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('semestre');

        $this->db->query(<<<'SQL'
            CREATE TABLE etudiant (
                code VARCHAR(10) PRIMARY KEY,
                classe VARCHAR(5),
                id_semestre INT NOT NULL,
                FOREIGN KEY (id_semestre) REFERENCES semestre(id_semestre) ON DELETE CASCADE,
                CONSTRAINT etudiant_email_unique UNIQUE (email)
            ) INHERITS (personne)
            SQL);

        $this->forge->addField([
            'coderessource' => ['type' => 'VARCHAR', 'constraint' => 10],
            'nomressource'  => ['type' => 'VARCHAR', 'constraint' => 100],
        ]);
        $this->forge->addPrimaryKey('coderessource');
        $this->forge->createTable('ressource');

        // Motif saisi par l'enseignant quand il n'organise pas de rattrapage : ds.commentaire
        $this->db->query(<<<'SQL'
            CREATE TABLE ds (
                id_ds SERIAL PRIMARY KEY,
                id_semestre INT NOT NULL,
                date_ds DATE NOT NULL,
                duree_minutes INT NOT NULL,
                type_exam type_exam NOT NULL,
                codeRessource VARCHAR(10) NOT NULL,
                codeEnseignant VARCHAR(10) NOT NULL,
                etat etat NOT NULL DEFAULT 'EN ATTENTE',
                commentaire TEXT,
                FOREIGN KEY (codeRessource) REFERENCES ressource(codeRessource) ON DELETE CASCADE,
                FOREIGN KEY (id_semestre) REFERENCES semestre(id_semestre) ON DELETE CASCADE,
                FOREIGN KEY (codeEnseignant) REFERENCES enseignant(code) ON DELETE CASCADE
            )
            SQL);

        $this->db->query(<<<'SQL'
            CREATE TABLE absence (
                id_ds INT,
                code VARCHAR(10),
                absenceJustifie SMALLINT NOT NULL DEFAULT 0,
                PRIMARY KEY (id_ds, code),
                FOREIGN KEY (id_ds) REFERENCES ds(id_ds) ON DELETE CASCADE,
                FOREIGN KEY (code) REFERENCES etudiant(code) ON DELETE CASCADE
            )
            SQL);

        $this->db->query(<<<'SQL'
            CREATE TABLE rattrapage (
                id_rattrapage SERIAL PRIMARY KEY,
                id_ds INT NOT NULL,
                code VARCHAR(10) NOT NULL,
                date_rattrapage DATE NOT NULL,
                duree_minutes INT NOT NULL,
                heure_debut TIME,
                etat etat NOT NULL DEFAULT 'EN ATTENTE',
                mail_envoye SMALLINT DEFAULT 0,
                date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                salle VARCHAR(10),
                type_exam type_exam NOT NULL,
                FOREIGN KEY (id_ds) REFERENCES ds(id_ds) ON DELETE CASCADE,
                FOREIGN KEY (code) REFERENCES enseignant(code) ON DELETE CASCADE
            )
            SQL);

        // Étudiants convoqués à un rattrapage donné (un DS peut en avoir plusieurs)
        $this->db->query(<<<'SQL'
            CREATE TABLE rattrapants (
                id_rattrapage INT NOT NULL,
                codeEtudiant VARCHAR(10) NOT NULL,
                PRIMARY KEY (id_rattrapage, codeEtudiant),
                FOREIGN KEY (id_rattrapage) REFERENCES rattrapage(id_rattrapage) ON DELETE CASCADE,
                FOREIGN KEY (codeEtudiant) REFERENCES etudiant(code) ON DELETE CASCADE
            )
            SQL);

        $this->db->query(<<<'SQL'
            CREATE TABLE enseignant_ressource (
                codeEnseignant VARCHAR(10) NOT NULL,
                codeRessource VARCHAR(10) NOT NULL,
                PRIMARY KEY (codeEnseignant, codeRessource),
                FOREIGN KEY (codeEnseignant) REFERENCES enseignant(code) ON DELETE CASCADE,
                FOREIGN KEY (codeRessource) REFERENCES ressource(codeRessource) ON DELETE CASCADE
            )
            SQL);
    }

    public function down(): void
    {
        foreach ([
            'enseignant_ressource', 'rattrapants', 'rattrapage', 'absence', 'ds',
            'ressource', 'etudiant', 'semestre', 'enseignant', 'personne',
        ] as $table) {
            $this->db->query("DROP TABLE IF EXISTS {$table} CASCADE");
        }

        foreach (['etat', 'type_exam', 'fonction'] as $type) {
            $this->db->query("DROP TYPE IF EXISTS {$type} CASCADE");
        }
    }
}
