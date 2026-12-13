-- Mise a niveau d'une base MySGRDS existante (version 2025) vers la version corrigee.
-- A executer UNE fois sur une base deja installee :  psql -d <base> -f BD/maj_v2.sql
-- Inutile sur une installation neuve : BD/BD.sql contient deja ces changements.
-- Le script peut etre rejoue sans danger (IF NOT EXISTS / ON CONFLICT).

BEGIN;

-- Photo de profil : la colonne etait utilisee par l'application mais absente du schema
ALTER TABLE enseignant ADD COLUMN IF NOT EXISTS photo VARCHAR(255);

-- Photo des etudiants (nom du fichier, range dans writable/uploads/etudiants)
ALTER TABLE etudiant ADD COLUMN IF NOT EXISTS photo VARCHAR(255);

-- Connexion persistante ("se souvenir de moi") par jeton aleatoire, stocke hache
ALTER TABLE enseignant ADD COLUMN IF NOT EXISTS remember_token VARCHAR(64);
ALTER TABLE enseignant ADD COLUMN IF NOT EXISTS remember_expires TIMESTAMP;

-- Les jetons de reinitialisation sont desormais stockes haches :
-- les anciens jetons (en clair) sont invalides
UPDATE enseignant SET reset_token = NULL, reset_expires = NULL;

-- Commentaire de l'enseignant quand il n'organise pas de rattrapage
ALTER TABLE ds ADD COLUMN IF NOT EXISTS commentaire TEXT;

-- Les contraintes UNIQUE de "personne" ne sont pas heritees par les tables filles
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'enseignant_email_unique') THEN
        ALTER TABLE enseignant ADD CONSTRAINT enseignant_email_unique UNIQUE (email);
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'etudiant_email_unique') THEN
        ALTER TABLE etudiant ADD CONSTRAINT etudiant_email_unique UNIQUE (email);
    END IF;
END $$;

-- Les convocations sont maintenant rattachees a un rattrapage (table rattrapants)
-- et non plus au DS (colonne absence.rattrape). On reprend les convocations
-- existantes en les rattachant au rattrapage non annule le plus recent du DS.
-- La colonne absence.rattrape n'est plus lue par l'application ; elle est
-- conservee ici par prudence et peut etre supprimee une fois la reprise verifiee.
DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM information_schema.columns
                WHERE table_name = 'absence' AND column_name = 'rattrape') THEN
        INSERT INTO rattrapants (id_rattrapage, codeEtudiant)
        SELECT r.id_rattrapage, a.code
          FROM absence a
          JOIN LATERAL (SELECT id_rattrapage
                          FROM rattrapage
                         WHERE rattrapage.id_ds = a.id_ds AND rattrapage.etat <> 'REFUSE'
                         ORDER BY date_creation DESC
                         LIMIT 1) r ON TRUE
         WHERE a.rattrape = 1
        ON CONFLICT DO NOTHING;
    END IF;
END $$;

COMMIT;
