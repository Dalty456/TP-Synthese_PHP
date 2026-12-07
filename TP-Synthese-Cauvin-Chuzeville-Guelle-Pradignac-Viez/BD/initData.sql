-- Insertion des semestres
INSERT INTO semestre (id_semestre, code, annee) VALUES
(1, 'S1', '2025-2026'),
(2, 'S2', '2025-2026'),
(3, 'S3', '2025-2026'),
(4, 'S4', '2025-2026'),
(5, 'S5', '2025-2026'),
(6, 'S6', '2025-2026');

-- Insertion des ressources
INSERT INTO ressource (codeRessource, nomRessource) VALUES
('R1.01', 'Initiation au developpement'),
('R1.02', 'Developpement interfaces Web'),
('R1.03', 'Introduction Architecture'),
('R1.04', 'Introduction Systeme'),
('R1.05', 'Introduction Base de donnees'),
('R1.06', 'Mathematiques discretes'),
('R1.07', 'Outils mathematiques fondamentaux'),
('R1.08', 'Gestion de projet et des organisations'),
('R1.09', 'Economie durable et numerique'),
('R1.10', 'Anglais Technique'),
('R1.11', 'Bases de la communication'),
('R1.12', 'Projet Professionnel et Personnel'),
('R2.01', 'Developpement oriente objets'),
('R2.02', 'Developpement d applications avec IHM'),
('R2.03', 'Qualite de developpement'),
('R2.04', 'Communication et fonctionnement bas niveau'),
('R2.05', 'Introduction aux services reseaux'),
('R2.06', 'Exploitation d une base de donnees'),
('R2.07', 'Graphes'),
('R2.08', 'Outils numeriques pour les statistiques'),
('R2.09', 'Methodes Numeriques'),
('R2.10', 'Gestion de projet et des organisations'),
('R2.11', 'Droit'),
('R2.12', 'Anglais dentreprise'),
('R2.13', 'Communication Technique'),
('R2.14', 'Projet Professionnel et Personnel'),
('R3.01', 'Developpement WEB'),
('R3.02', 'Developpement Efficace'),
('R3.03', 'Analyse'),
('R3.04', 'Qualite de developpement 3'),
('R3.05', 'Programmation Systeme'),
('R3.06', 'Architecture des reseaux'),
('R3.07', 'SQL dans un langage de programmation'),
('R3.08', 'Probabilites'),
('R3.09', 'Cryptographie et securite'),
('R3.10', 'Management des systemes dinformation'),
('R3.11', 'Droits des contrats et du numerique'),
('R3.12', 'Anglais 3'),
('R3.13', 'Communication professionnelle'),
('R3.14', 'PPP 3'),
('R4.01', 'Architecture logicielle'),
('R4.02', 'Qualite de developpement 4'),
('R4.03', 'Qualite et au dela du relationnel'),
('R4.04', 'Methodes d optimisation'),
('R4.05', 'Anglais 4'),
('R4.06', 'Communication interne'),
('R4.07', 'PPP 4'),
('R4.08', 'Virtualisation'),
('R4.09', 'Management avance des Systemes dinformation'),
('R4.10', 'Complement web'),
('R4.11', 'Developpement mobile'),
('R4.12', 'Automates'),
('R5.01', 'Initiation au management dune equipe de projet informatique'),
('R5.02', 'Projet Personnel et Professionnel'),
('R5.03', 'Politique de communication'),
('R5.04', 'Qualite algorithmique'),
('R5.05', 'Programmation avancee'),
('R5.06', 'Programmation multimedia'),
('R5.07', 'Automatisation de la chaine de production'),
('R5.08', 'Qualite de developpement'),
('R5.09', 'Virtualisation avancee'),
('R5.10', 'Nouveaux paradigmes de base de donnees'),
('R5.11', 'Methodes d optimisation pour laide a la decision'),
('R5.12', 'Modelisations mathematiques'),
('R5.13', 'Economie durable et numerique'),
('R5.14', 'Anglais'),
('R6.01', 'Initiation a lentrepreneuriat'),
('R6.02', 'Droit du numerique et de la propriete intellectuelle'),
('R6.03', 'Communication organisation et diffusion de linformation'),
('R6.04', 'Projet Personnel et Professionnel'),
('R6.05', 'Developpement avance'),
('R6.06', 'Maintenance applicative');

-- Insertion des enseignants, mdp = pass123
INSERT INTO enseignant (code, nom, prenom, email, fonction, password) VALUES
('de000000', 'Admin', 'De', 'de000000@etu.univ-lehavre.fr', 'DE', '$2y$12$1BXA5fAgqD.xeEc5jVJm4u.TzoSSCx8Iv7Aw08LnQRgAE0qNhBID.'),
('lp000001', 'Le Pivert', 'Phillipe', 'lp000001@etu.univ-lehavre.fr', 'ENS', '$2y$12$1BXA5fAgqD.xeEc5jVJm4u.TzoSSCx8Iv7Aw08LnQRgAE0qNhBID.'),
('bh000002', 'Boukachour', 'Hadhoum', 'bh000002@etu.univ-lehavre.fr', 'ENS', '$2y$12$1BXA5fAgqD.xeEc5jVJm4u.TzoSSCx8Iv7Aw08LnQRgAE0qNhBID.'),
('za000003', 'Zahour', 'Abderrazak', 'za000003@etu.univ-lehavre.fr', 'ENS', '$2y$12$1BXA5fAgqD.xeEc5jVJm4u.TzoSSCx8Iv7Aw08LnQRgAE0qNhBID.'),
('bj000004', 'Boukachour', 'Jaouad', 'bj000004@etu.univ-lehavre.fr', 'ENS', '$2y$12$1BXA5fAgqD.xeEc5jVJm4u.TzoSSCx8Iv7Aw08LnQRgAE0qNhBID.'),
('lb000005', 'Legrix', 'Bruno', 'lb000005@etu.univ-lehavre.fr', 'ENS', '$2y$12$1BXA5fAgqD.xeEc5jVJm4u.TzoSSCx8Iv7Aw08LnQRgAE0qNhBID.'),
('gq000006', 'Griette', 'Quentin', 'gq000006@etu.univ-lehavre.fr', 'ENS', '$2y$12$1BXA5fAgqD.xeEc5jVJm4u.TzoSSCx8Iv7Aw08LnQRgAE0qNhBID.'),
('lq000007', 'Laffeach', 'Quentin', 'lq000007@etu.univ-lehavre.fr', 'ENS', '$2y$12$1BXA5fAgqD.xeEc5jVJm4u.TzoSSCx8Iv7Aw08LnQRgAE0qNhBID.'),
('nl000008', 'Nivet', 'Laurence', 'nl000008@etu.univ-lehavre.fr', 'ENS', '$2y$12$1BXA5fAgqD.xeEc5jVJm4u.TzoSSCx8Iv7Aw08LnQRgAE0qNhBID.');

-- Insertion des etudiants
INSERT INTO etudiant (code, nom, prenom, email, classe, id_semestre) VALUES
-- Semestre 1, classes A à C, groupes 1 ou 2
('ma000001', 'Martin', 'Alice', 'ma000001@etu.univ-lehavre.fr', 'A1', 1),
('db000002', 'Dufour', 'Bob', 'db000002@etu.univ-lehavre.fr', 'A1', 1),
('cc000003', 'Clement', 'Claire', 'cc000003@etu.univ-lehavre.fr', 'B1', 1),
('rs000004', 'Rousseau', 'Samuel', 'rs000004@etu.univ-lehavre.fr', 'B1', 1),
('ee000005', 'Evans', 'Eva', 'ee000005@etu.univ-lehavre.fr', 'C1', 1),
('tg000006', 'Tanguy', 'Guillaume', 'tg000006@etu.univ-lehavre.fr', 'C2', 1),
('ms000007', 'Moreau', 'Sophie', 'ms000007@etu.univ-lehavre.fr', 'B2', 1),
('ph000008', 'Petit', 'Hugo', 'ph000008@etu.univ-lehavre.fr', 'A2', 1),
('li000009', 'Leroy', 'Isabelle', 'li000009@etu.univ-lehavre.fr', 'B2', 1),
('cj000010', 'Carpentier', 'Julien', 'cj000010@etu.univ-lehavre.fr', 'A2', 1),

-- Semestre 3, classes E à G, groupes 1 ou 2
('dl000011', 'Delacroix', 'Laura', 'dl000011@etu.univ-lehavre.fr', 'E1', 3),
('vt000012', 'Vuitton', 'Thomas', 'vt000012@etu.univ-lehavre.fr', 'E1', 3),
('mn000013', 'Morel', 'Nina', 'mn000013@etu.univ-lehavre.fr', 'F1', 3),
('cb000014', 'Carre', 'Benoit', 'cb000014@etu.univ-lehavre.fr', 'F2', 3),
('jr000015', 'Jacquet', 'Raphael', 'jr000015@etu.univ-lehavre.fr', 'G1', 3),
('sb000016', 'Sorel', 'Baptiste', 'sb000016@etu.univ-lehavre.fr', 'G2', 3),
('lc000017', 'Lemoine', 'Clara', 'lc000017@etu.univ-lehavre.fr', 'E2', 3),
('md000018', 'Martel', 'David', 'md000018@etu.univ-lehavre.fr', 'F2', 3),
('hp000019', 'Hubert', 'Paul', 'hp000019@etu.univ-lehavre.fr', 'G2', 3),
('nf000020', 'Nicolas', 'Fanny', 'nf000020@etu.univ-lehavre.fr', 'E2', 3),

-- Semestre 5, classes K et L, groupes 1 ou 2
('kr000021', 'Klein', 'Raphael', 'kr000021@etu.univ-lehavre.fr', 'K1', 5),
('ls000022', 'Leroux', 'Sophie', 'ls000022@etu.univ-lehavre.fr', 'K2', 5),
('mb000023', 'Moreau', 'Bastien', 'mb000023@etu.univ-lehavre.fr', 'L1', 5),
('cd000024', 'Charpentier', 'Delphine', 'cd000024@etu.univ-lehavre.fr', 'L2', 5),
('nf000025', 'Neymar', 'Florence', 'nf000025@etu.univ-lehavre.fr', 'K1', 5),
('gr000026', 'Gros', 'Romain', 'gr000026@etu.univ-lehavre.fr', 'L1', 5),
('vl000027', 'Valentin', 'Lise', 'vl000027@etu.univ-lehavre.fr', 'K2', 5),
('jm000028', 'Jacques', 'Maxime', 'jm000028@etu.univ-lehavre.fr', 'L2', 5),
('pa000029', 'Petit', 'Aurélie', 'pa000029@etu.univ-lehavre.fr', 'L2', 5),
('bc000030', 'Bernard', 'Claire', 'bc000030@etu.univ-lehavre.fr', 'K2', 5);


-- Insertion de la liaison enseignant <-> ressource
INSERT INTO enseignant_ressource (codeEnseignant, codeRessource) VALUES
('lp000001', 'R1.01'), -- Initiation au developpement, Philippe Le Pivert
('bh000002', 'R1.02'), -- Developpement interfaces Web, Hadhoum Boukachour
('za000003', 'R1.03'), -- Introduction Architecture, Abderrazak Zahour
('bj000004', 'R1.04'), -- Introduction Systeme, Jaouad Boukachour
('bh000002', 'R1.05'), -- Introduction Base de donnees, Hadhoum Boukachour
('lb000005', 'R1.06'), -- Mathematiques discretes, Bruno Legrix
('gq000006', 'R1.07'), -- Outils mathematiques fondamentaux, Quentin Griette
('lq000007', 'R1.08'), -- Gestion de projet et des organisations, Quentin Laffeach
('lq000007', 'R1.09'), -- Economie durable et numerique, Quentin Laffeach
('nl000008', 'R1.11'), -- Bases de la communication, Laurence Nivet

('lp000001', 'R2.01'), -- Developpement oriente objets, Philippe Le Pivert
('lp000001', 'R2.02'), -- Developpement d applications avec IHM, Philippe Le Pivert
('lp000001', 'R2.03'), -- Qualite de developpement, Philippe Le Pivert
('lb000005', 'R2.04'), -- Communication et fonctionnement bas niveau, Bruno Legrix
('lb000005', 'R2.05'), -- Introduction aux services reseaux, Bruno Legrix
('lb000005', 'R2.07'), -- Graphes, Bruno Legrix
('gq000006', 'R2.09'), -- Methodes Numeriques, Quentin Griette
('lq000007', 'R2.10'), -- Gestion de projet et des organisations, Quentin Laffeach
('lq000007', 'R2.11'); -- Droit, Quentin Laffeach
