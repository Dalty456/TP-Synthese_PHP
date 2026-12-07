-- Insertion des DS
INSERT INTO ds (id_semestre, date_ds, duree_minutes, type_exam, codeRessource, codeEnseignant, etat) VALUES
(1, '2025-10-15 09:00:00', 120, 'PAPIER', 'R1.01', 'lp000001', 'EN ATTENTE'),
(1, '2025-10-20 14:00:00', 90, 'ORAL', 'R1.02', 'bh000002', 'EN ATTENTE'),
(1, '2026-01-10 10:00:00', 180, 'PAPIER', 'R1.03', 'za000003', 'EN ATTENTE'),
(1, '2026-01-15 13:30:00', 60, 'ORAL', 'R1.04', 'bj000004', 'EN ATTENTE'),
(1, '2026-05-05 09:00:00', 150, 'PAPIER', 'R1.05', 'lb000005', 'EN ATTENTE'),
(1, '2026-05-10 11:00:00', 120, 'ORAL', 'R1.06', 'gq000006', 'EN ATTENTE');

-- Insertion des absences
INSERT INTO absence (code, id_ds, absenceJustifie) VALUES
('ma000001', 1, 0),
('db000002', 1, 1),
('cc000003', 2, 0),
('rs000004', 2, 0),
('ee000005', 3, 1),
('tg000006', 3, 0),
('ms000007', 4, 0),
('ph000008', 4, 1),
('li000009', 5, 0),
('cj000010',6, 0);

-- Insertion de rattapages
INSERT INTO rattrapage (id_ds, code, date_rattrapage, duree_minutes, heure_debut, etat, mail_envoye, salle, type_exam) VALUES
(1, 'lp000001', '2025-11-01', 120, '09:00:00', 'PREVU', 0, 'S101', 'PAPIER'),
(2, 'bh000002', '2025-11-05', 90, '14:00:00', 'PREVU', 0, 'S102', 'ORAL'),
(3, 'za000003', '2026-01-25', 180, '10:00:00', 'PREVU', 0, 'S103', 'PAPIER'),
(4, 'bj000004', '2026-01-30', 60, '13:30:00', 'PREVU', 0, 'S104', 'ORAL'),
(5, 'lb000005', '2026-05-20', 150, '09:00:00', 'PREVU', 0, 'S105', 'PAPIER'),
(6, 'gq000006', '2026-05-25', 120, '11:00:00', 'PREVU', 0, 'S106', 'ORAL');

-- Etudiants convoques a chaque rattrapage (les absents du DS correspondant)
INSERT INTO rattrapants (id_rattrapage, codeEtudiant) VALUES
(1, 'ma000001'), (1, 'db000002'),
(2, 'cc000003'), (2, 'rs000004'),
(3, 'ee000005'), (3, 'tg000006'),
(4, 'ms000007'), (4, 'ph000008'),
(5, 'li000009'),
(6, 'cj000010');
