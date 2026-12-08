-- Jeu de données de charge (tests de pagination, de troncature, de filtres).
-- Ne crée AUCUNE ressource : utilise celles déjà présentes (initData.sql).
-- Crée : 40 enseignants, 420 étudiants, leurs ressources enseignées, ~90 DS,
-- leurs absences, des rattrapages (dont plusieurs par DS) et les convoqués.
-- Toutes les lignes créées sont repérables par l'e-mail « @test.sgrds.local » :
-- le script commence par supprimer une éventuelle exécution précédente
-- (les DS, absences et rattrapages liés partent en cascade), il est donc rejouable.
-- Mot de passe de tous les enseignants de test : Test1234!   (codes et1xxxxx)
-- Exécution : psql -f BD/initCharge.sql
BEGIN;

DELETE FROM enseignant WHERE email LIKE '%@test.sgrds.local';
DELETE FROM etudiant   WHERE email LIKE '%@test.sgrds.local';


DO $$
DECLARE
    noms    TEXT[] := ARRAY['Martin','Bernard','Dubois','Thomas','Robert','Richard','Petit','Durand','Leroy','Moreau','Simon','Laurent','Lefebvre','Michel','Garcia','David','Bertrand','Roux','Vincent','Fournier','Morel','Girard','Andre','Mercier','Dupont','Lambert','Bonnet','Francois','Martinez','Legrand','Garnier','Faure','Rousseau','Blanc','Guerin','Muller','Henry','Roussel','Nicolas','Perrin','Morin','Mathieu','Clement','Gauthier','Dumont','Lopez','Fontaine','Chevalier','Robin','Masson'];
    prenoms TEXT[] := ARRAY['Louis','Emma','Jules','Lea','Hugo','Chloe','Lucas','Manon','Adam','Ines','Nathan','Camille','Enzo','Sarah','Leo','Zoe','Tom','Clara','Noah','Lola','Theo','Julie','Maxime','Alice','Paul','Anais','Arthur','Marie','Raphael','Laura','Quentin','Pauline','Antoine','Eva','Victor','Lucie','Axel','Elise','Baptiste','Jade'];
    classes TEXT[] := ARRAY['A1','A2','B1','B2','C1','C2'];
    long_nom TEXT := 'Dupont-Delacroix-De-La-Tour-Montmorency';
    i INT; n INT; s INT; k INT;
    r RECORD; d RECORD;
    ens_code TEXT; id_d INT; id_r INT; nb_abs INT; date_d DATE; date_r DATE;
    mdp TEXT := '$2y$12$iZFEnRgrwryktZLGInxPNOyk1qlhxZEy5Jxj1wG9RfyGfot.Zt8r.';
    nb_rat INT;
BEGIN
    PERFORM setseed(0.42);
    -- Enseignants (le dernier a un nom très long, pour tester la troncature)
    FOR i IN 1..40 LOOP
        INSERT INTO enseignant (code, nom, prenom, email, password, fonction)
        VALUES ('et' || (100000 + i),
                CASE WHEN i = 40 THEN long_nom ELSE noms[1 + floor(random()*50)::int] END,
                prenoms[1 + floor(random()*40)::int],
                'et' || (100000 + i) || '@test.sgrds.local', mdp, 'ENS');
    END LOOP;

    -- Étudiants répartis sur les 6 semestres
    FOR i IN 1..420 LOOP
        s := 1 + (i % 6);
        INSERT INTO etudiant (code, nom, prenom, email, classe, id_semestre)
        VALUES ('tu' || (200000 + i),
                noms[1 + floor(random()*50)::int],
                prenoms[1 + floor(random()*40)::int],
                'tu' || (200000 + i) || '@test.sgrds.local',
                classes[1 + floor(random()*6)::int], s);
    END LOOP;

    -- Chaque enseignant de test enseigne 3 ressources
    FOR i IN 1..40 LOOP
        INSERT INTO enseignant_ressource (codeEnseignant, codeRessource)
        SELECT 'et' || (100000 + i), coderessource
        FROM ressource ORDER BY random() LIMIT 3
        ON CONFLICT DO NOTHING;
    END LOOP;

    -- DS : une ressource enseignée par un enseignant de test, dans son semestre
    FOR i IN 1..90 LOOP
        SELECT er.codeEnseignant AS ens, er.codeRessource AS res,
               substring(er.codeRessource from 2 for 1)::int AS sem
          INTO d
          FROM enseignant_ressource er
         WHERE er.codeEnseignant LIKE 'et1%'
         ORDER BY random() LIMIT 1;

        date_d := DATE '2026-10-01' + floor(random()*67)::int;
        INSERT INTO ds (id_semestre, date_ds, duree_minutes, type_exam, codeRessource, codeEnseignant, etat)
        VALUES (d.sem, date_d, (ARRAY[60,90,120,150,180])[1 + floor(random()*5)::int],
                (ARRAY['MACHINE','ORAL','PAPIER'])[1 + floor(random()*3)::int]::type_exam,
                d.res, d.ens, 'EN ATTENTE')
        RETURNING id_ds INTO id_d;

        -- Absents : 3 à 12 étudiants du semestre, un tiers justifiés
        nb_abs := 3 + floor(random()*10)::int;
        INSERT INTO absence (id_ds, code, absenceJustifie)
        SELECT id_d, e.code, CASE WHEN random() < 0.33 THEN 1 ELSE 0 END
          FROM (SELECT code FROM etudiant
                 WHERE id_semestre = d.sem AND email LIKE '%@test.sgrds.local'
                 ORDER BY random() LIMIT nb_abs) e;

        k := floor(random()*10)::int;
        IF k < 2 THEN
            -- Refusé, avec un commentaire (le dernier est long, pour tester l'affichage)
            UPDATE ds SET etat = 'REFUSE',
                   commentaire = CASE WHEN i % 2 = 0
                        THEN 'Pas de rattrapage : la note de contrôle continu suffit pour valider la ressource.'
                        ELSE 'Les étudiants absents ont fourni des justificatifs et seront évalués lors du prochain contrôle ; ' || repeat('motif détaillé ', 12) END
             WHERE id_ds = id_d;
        ELSIF k < 8 THEN
            -- 1 ou 2 rattrapages (le 2e pour les absents restants)
            nb_rat := CASE WHEN k >= 6 AND nb_abs >= 4 THEN 2 ELSE 1 END;
            FOR n IN 1..nb_rat LOOP
                date_r := date_d + 7 + floor(random()*28)::int + (n-1)*7;
                INSERT INTO rattrapage (id_ds, code, date_rattrapage, duree_minutes, heure_debut, etat, mail_envoye, salle, type_exam)
                VALUES (id_d, d.ens, date_r,
                        (SELECT duree_minutes FROM ds WHERE id_ds = id_d),
                        make_time(8 + floor(random()*9)::int, (ARRAY[0,15,30,45])[1 + floor(random()*4)::int], 0),
                        CASE WHEN date_r < CURRENT_DATE THEN 'TERMINE' ELSE 'PREVU' END::etat,
                        1,
                        CASE WHEN i % 15 = 0 THEN 'Amphi-Sud' ELSE (ARRAY['S101','S102','S203','S204','I-12','I-14'])[1 + floor(random()*6)::int] END,
                        (SELECT type_exam FROM ds WHERE id_ds = id_d))
                RETURNING id_rattrapage INTO id_r;

                -- Convoqués : moitié des absents pour le 1er (tous s'il est seul), le reste pour le 2e
                INSERT INTO rattrapants (id_rattrapage, codeEtudiant)
                SELECT id_r, a.code
                  FROM (SELECT code, row_number() OVER (ORDER BY code) AS rn FROM absence WHERE id_ds = id_d) a
                 WHERE nb_rat = 1 OR (n = 1 AND a.rn % 2 = 0) OR (n = 2 AND a.rn % 2 = 1);
            END LOOP;
            UPDATE ds SET etat = CASE WHEN EXISTS (SELECT 1 FROM rattrapage WHERE id_ds = id_d AND etat = 'PREVU')
                                      THEN 'PREVU' ELSE 'TERMINE' END::etat
             WHERE id_ds = id_d;
        END IF;
        -- sinon : reste « EN ATTENTE » (l'enseignant n'a pas encore décidé)
    END LOOP;
END
$$;

COMMIT;
