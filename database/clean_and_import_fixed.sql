-- =====================================================
-- NETTOYAGE + IMPORT CORRECT DES DONNÉES GABON (FIXÉ)
-- =====================================================

SET FOREIGN_KEY_CHECKS = 0;

-- =====================================================
-- ÉTAPE 1 : VIDER ET RECRÉER LES PROVINCES
-- =====================================================
TRUNCATE TABLE provinces;
ALTER TABLE provinces AUTO_INCREMENT = 1;

INSERT INTO provinces (nom, code) VALUES
('Estuaire', 'A'),
('Haut-Ogooué', 'B'),
('Moyen-Ogooué', 'C'),
('Ngounié', 'D'),
('Nyanga', 'E'),
('Ogooué-Ivindo', 'F'),
('Ogooué-Lolo', 'G'),
('Ogooué-Maritime', 'I'),
('Woleu-Ntem', 'J');

-- =====================================================
-- ÉTAPE 2 : VIDER ET RECRÉER LES VILLES (avec IDs fixes)
-- =====================================================
TRUNCATE TABLE villes;
ALTER TABLE villes AUTO_INCREMENT = 1;

-- ESTUAIRE (province_id = 1) - IDs 1-6
INSERT INTO villes (id, nom, province_id) VALUES
(1, 'Libreville', 1),
(2, 'Owendo', 1),
(3, 'Akanda', 1),
(4, 'Ntoum', 1),
(5, 'Kango', 1),
(6, 'Cocobeach', 1);

-- HAUT-OGOOUÉ (province_id = 2) - IDs 7-14
INSERT INTO villes (id, nom, province_id) VALUES
(7, 'Franceville', 2),
(8, 'Moanda', 2),
(9, 'Akiéni', 2),
(10, 'Bakoumba', 2),
(11, 'Bongoville', 2),
(12, 'Léconi', 2),
(13, 'Ngouoni', 2),
(14, 'Okondja', 2);

-- MOYEN-OGOOUÉ (province_id = 3) - IDs 15-16
INSERT INTO villes (id, nom, province_id) VALUES
(15, 'Lambaréné', 3),
(16, 'Ndjolé', 3);

-- NGOUNIÉ (province_id = 4) - IDs 17-20
INSERT INTO villes (id, nom, province_id) VALUES
(17, 'Mouila', 4),
(18, 'Lébamba', 4),
(19, 'Fougamou', 4),
(20, 'Ndéndé', 4);

-- NYANGA (province_id = 5) - IDs 21-22
INSERT INTO villes (id, nom, province_id) VALUES
(21, 'Tchibanga', 5),
(22, 'Mayumba', 5);

-- OGOOUÉ-IVINDO (province_id = 6) - IDs 23-24
INSERT INTO villes (id, nom, province_id) VALUES
(23, 'Makokou', 6),
(24, 'Ovan', 6);

-- OGOOUÉ-LOLO (province_id = 7) - IDs 25-26
INSERT INTO villes (id, nom, province_id) VALUES
(25, 'Koulamoutou', 7),
(26, 'Lastourville', 7);

-- OGOOUÉ-MARITIME (province_id = 8) - ID 27
INSERT INTO villes (id, nom, province_id) VALUES
(27, 'Port-Gentil', 8);

-- WOULEU-NTEM (province_id = 9) - IDs 28-30
INSERT INTO villes (id, nom, province_id) VALUES
(28, 'Oyem', 9),
(29, 'Bitam', 9),
(30, 'Mitzic', 9);

ALTER TABLE villes AUTO_INCREMENT = 31;

-- =====================================================
-- ÉTAPE 3 : VIDER ET IMPORTER LES ÉTABLISSEMENTS
-- Structure: code, nom, type_etablissement, province_id, ville_id, effectif_total
-- Types: 'lycee', 'college', 'technique', 'prive'
-- =====================================================
TRUNCATE TABLE etablissements;

-- ESTUAIRE / LIBREVILLE - ville_id = 1
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville_id, effectif_total) VALUES
('EST-LBV-001', 'Lycée National Léon MBA', 'lycee', 1, 1, 2500),
('EST-LBV-002', 'Lycée Paul IDJENDJE GONDJOUT', 'lycee', 1, 1, 1800),
('EST-LBV-003', 'Lycée MIKOLONGO', 'lycee', 1, 1, 1500),
('EST-LBV-004', 'Lycée DIBA DIBA', 'lycee', 1, 1, 1200),
('EST-LBV-005', 'Lycée d\'Application Nelson Mandela', 'lycee', 1, 1, 2000),
('EST-LBV-006', 'Collège et Lycée Notre Dame de QUABEN', 'lycee', 1, 1, 800),
('EST-LBV-007', 'Collège et Lycée CALASANZ', 'lycee', 1, 1, 950),
('EST-LBV-008', 'Collège Capitaine Charles NTCHORERE', 'college', 1, 1, 600),
('EST-LBV-009', 'C.E.S Anges MBA', 'college', 1, 1, 450),
('EST-LBV-010', 'C.E.S BÂ OUMAR', 'college', 1, 1, 500),
('EST-LBV-011', 'C.E.S Léon MBA 1', 'college', 1, 1, 700),
('EST-LBV-012', 'C.E.S Léon MBA 2', 'college', 1, 1, 650),
('EST-LBV-013', 'Collège et Lycée Sainte Marie', 'lycee', 1, 1, 1100),
('EST-LBV-014', 'Lycée Mgr. BESSIEUX', 'lycee', 1, 1, 1300),
('EST-LBV-015', 'Collège Saint Jean Marie Vianney', 'college', 1, 1, 550),
('EST-LBV-016', 'Lycée d\'Akébé ville', 'lycee', 1, 1, 1400),
('EST-LBV-017', 'Lycée Georges MABIGNATH', 'lycee', 1, 1, 1600),
('EST-LBV-018', 'Collège Georges MABIGNATH', 'college', 1, 1, 720),
('EST-LBV-019', 'Lycée Evangélique de Baraka', 'lycee', 1, 1, 900),
('EST-LBV-020', 'C.E.S Public Olivier AMBAYE', 'college', 1, 1, 480),
('EST-LBV-021', 'Lycée Raymond BOUKAT', 'lycee', 1, 1, 1150),
('EST-LBV-022', 'Lycée evangélique BEKALE SALA Luc', 'lycee', 1, 1, 850),
('EST-LBV-023', 'Lycée Paul EMANE EYEGUE', 'lycee', 1, 1, 1000),
('EST-LBV-024', 'Lycée Jean Hilaire AUBAM EYEGHE', 'lycee', 1, 1, 920),
('EST-LBV-025', 'Lycée de MONTALIER', 'lycee', 1, 1, 780),
('EST-LBV-026', 'Lycée DJOUE DABANY', 'lycee', 1, 1, 890),
('EST-LBV-027', 'Lycée Jean Hilaire OBIANG ETOUGHE', 'lycee', 1, 1, 830),
('EST-LBV-028', 'Lycée Mohamed ARISSANI', 'lycee', 1, 1, 760),
('EST-LBV-029', 'Lycée Privée de Nzeng-Ayong (MBELE)', 'prive', 1, 1, 420),
('EST-LBV-030', 'Lycée Privé Vincent de Paul NYONDA', 'prive', 1, 1, 380),
('EST-LBV-031', 'C.E.S AWENDJÉ', 'college', 1, 1, 520),
('EST-LBV-032', 'Lycée Evangélique N\'NANG ESSONO Samuel', 'lycee', 1, 1, 670),
('EST-LBV-033', 'Collège Mgr BESSIEUX', 'college', 1, 1, 590),
('EST-LBV-034', 'C.E.S DAMAS', 'college', 1, 1, 440),
('EST-LBV-035', 'C.E.S Raymond BOUKA', 'college', 1, 1, 470),
('EST-LBV-036', 'Lycée MIKOLONGO (2ème)', 'lycee', 1, 1, 560),
('EST-LBV-037', 'Lycée Immaculée Conception', 'lycee', 1, 1, 1050),
('EST-LBV-038', 'C.E.S Nelson Mandela', 'college', 1, 1, 630),
('EST-LBV-039', 'Lycée de AWENDJÉ', 'lycee', 1, 1, 710),
('EST-LBV-040', 'CES Public du Centre', 'college', 1, 1, 540),
('EST-LBV-041', 'Lycée ENSET', 'lycee', 1, 1, 980),
('EST-LBV-042', 'Lycée Alliance Chrétienne Jérémie BAKOUKOU BA MOUDY', 'lycee', 1, 1, 880);

-- ESTUAIRE / OWENDO - ville_id = 2
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville_id, effectif_total) VALUES
('EST-OWE-001', 'Complexe Lycée Technique National Omar BONGO', 'technique', 1, 2, 3000),
('EST-OWE-002', 'Lycée André Gustave ANGUILET', 'lycee', 1, 2, 1600),
('EST-OWE-003', 'Collège Evangélique d\'Owendo', 'college', 1, 2, 650),
('EST-OWE-004', 'Lycée d\'Alénakiri', 'lycee', 1, 2, 1200),
('EST-OWE-005', 'C.E.S d\'Alénakiri', 'college', 1, 2, 580);

-- ESTUAIRE / AKANDA - ville_id = 3
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville_id, effectif_total) VALUES
('EST-AKA-001', 'Lycée Public d\'Avormbam', 'lycee', 1, 3, 1400),
('EST-AKA-002', 'C.E.S Public d\'Avormbam', 'college', 1, 3, 620),
('EST-AKA-003', 'Lycée Public Louis BIGMAN', 'lycee', 1, 3, 980),
('EST-AKA-004', 'C.E.S du Cap Estérias', 'college', 1, 3, 450);

-- ESTUAIRE / NTOUM - ville_id = 4
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville_id, effectif_total) VALUES
('EST-NTO-001', 'Lycée Technique de Bikélé', 'technique', 1, 4, 1100),
('EST-NTO-002', 'Lycée Technique de Ntoum', 'technique', 1, 4, 950),
('EST-NTO-003', 'Lycée Lubin Martial NTOUTOUM', 'lycee', 1, 4, 880),
('EST-NTO-004', 'C.E.S CIM Gabon', 'college', 1, 4, 420),
('EST-NTO-005', 'Lycée Public de Bikélé', 'lycee', 1, 4, 760),
('EST-NTO-006', 'Lycée Privé International Berthe et Jean', 'prive', 1, 4, 340),
('EST-NTO-007', 'C.E.S Public de BIKELE', 'college', 1, 4, 480),
('EST-NTO-008', 'C.E.S Public de MEYANG', 'college', 1, 4, 390);

-- ESTUAIRE / KANGO - ville_id = 5
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville_id, effectif_total) VALUES
('EST-KAN-001', 'Lycée Marcelin NDONG BYE', 'lycee', 1, 5, 850);

-- ESTUAIRE / COCOBEACH - ville_id = 6
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville_id, effectif_total) VALUES
('EST-COC-001', 'Lycée Public Pascale NZE', 'lycee', 1, 6, 720);

-- HAUT-OGOOUÉ / FRANCEVILLE - ville_id = 7
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville_id, effectif_total) VALUES
('HOG-FRA-001', 'Lycée Public Eugène Marcel AMOGHO', 'lycee', 2, 7, 2000),
('HOG-FRA-002', 'Lycée Evangélique de Franceville', 'lycee', 2, 7, 1200),
('HOG-FRA-003', 'Lycée de Hamed Khadim OYABI', 'lycee', 2, 7, 950),
('HOG-FRA-004', 'Lycée Catholique Mgr. Jean Jérôme ADAM', 'lycee', 2, 7, 1100),
('HOG-FRA-005', 'Lycée de l\'Excellence de Franceville', 'lycee', 2, 7, 800),
('HOG-FRA-006', 'C.E.S Mamadou LEWO', 'college', 2, 7, 500);

-- HAUT-OGOOUÉ / MOANDA - ville_id = 8
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville_id, effectif_total) VALUES
('HOG-MOA-001', 'Lycée Public Rigobert LANDJI', 'lycee', 2, 8, 1300),
('HOG-MOA-002', 'Lycée Public Henry SYLVOZ', 'lycee', 2, 8, 1100),
('HOG-MOA-003', 'Lycée Alliance Chrétienne Rose MASSAMBO', 'lycee', 2, 8, 850),
('HOG-MOA-004', 'Collège et Lycée Saint Dominique', 'lycee', 2, 8, 700),
('HOG-MOA-005', 'C.E.S OUELE (SUCAF)', 'college', 2, 8, 450);

-- HAUT-OGOOUÉ / AUTRES VILLES
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville_id, effectif_total) VALUES
('HOG-AKI-001', 'Lycée Public Toussaint PITTY', 'lycee', 2, 9, 650),
('HOG-BAK-001', 'C.E.S Pierre OUTOU BOUKOUYA', 'college', 2, 10, 380),
('HOG-BON-001', 'C.E.S Lucien KOUNA', 'college', 2, 11, 420),
('HOG-LEC-001', 'C.E.S KAKOGHO de Léconie', 'college', 2, 12, 350),
('HOG-NGO-001', 'C.E.S Eugène MICKOTO', 'college', 2, 13, 400),
('HOG-OKO-001', 'Lycée Public Luc OKENKALI', 'lycee', 2, 14, 780);

-- MOYEN-OGOOUÉ / LAMBARÉNÉ - ville_id = 15
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville_id, effectif_total) VALUES
('MOG-LAM-001', 'Lycée Public Charles MEFANE', 'lycee', 3, 15, 1400),
('MOG-LAM-002', 'Lycée Evangélique Michel FANGUINOVENY', 'lycee', 3, 15, 950),
('MOG-LAM-003', 'Lycée Public Aubin Georges MOUDJECKOU', 'lycee', 3, 15, 820),
('MOG-LAM-004', 'Lycée Catholique Mgr. Jean Baptiste ADIWA', 'lycee', 3, 15, 1100),
('MOG-LAM-005', 'Lycée NGUEMA MBOUMBA', 'lycee', 3, 15, 750);

-- MOYEN-OGOOUÉ / NDJOLÉ - ville_id = 16
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville_id, effectif_total) VALUES
('MOG-NDJ-001', 'Lycée Public François MEYE', 'lycee', 3, 16, 600);

-- NGOUNIÉ / MOUILA - ville_id = 17
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville_id, effectif_total) VALUES
('NGO-MOU-001', 'Lycée Public Jean Jacques BOUCAVEL', 'lycee', 4, 17, 1200),
('NGO-MOU-002', 'Lycée de l\'Excellence', 'lycee', 4, 17, 850),
('NGO-MOU-003', 'Lycée et Collège Val Marie', 'lycee', 4, 17, 700),
('NGO-MOU-004', 'Lycée et Collège Saint Gabriel', 'lycee', 4, 17, 650),
('NGO-MOU-005', 'Collège Alliance Chrétienne Sylvain KIVI BOUDIONGO', 'college', 4, 17, 480),
('NGO-MOU-006', 'C.E.S Albert Martin SAMBAT', 'college', 4, 17, 520);

-- NGOUNIÉ / AUTRES VILLES
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville_id, effectif_total) VALUES
('NGO-LEB-001', 'Lycée Daniel Didier ROGUET', 'lycee', 4, 18, 700),
('NGO-LEB-002', 'Lycée de l\'Alliance Chrétienne Marc DIVINGOU', 'lycee', 4, 18, 550),
('NGO-FOU-001', 'Lycée Public Léon MBOUMBA', 'lycee', 4, 19, 800),
('NGO-FOU-002', 'Lycée Technique', 'technique', 4, 19, 650),
('NGO-NDE-001', 'Lycée Public Paul Mari YEMBI', 'lycee', 4, 20, 720);

-- NYANGA / TCHIBANGA - ville_id = 21
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville_id, effectif_total) VALUES
('NYA-TCH-001', 'Lycée Public Général Nazaire BOULINGUI', 'lycee', 5, 21, 1500),
('NYA-TCH-002', 'Lycée Public Etienne KOUMBA NZIENGUI', 'lycee', 5, 21, 1200),
('NYA-TCH-003', 'Lycée de l\'Alliance Chrétienne Jean Paul MBADINGA-BOUCKAT', 'lycee', 5, 21, 900),
('NYA-TCH-004', 'Lycée et Collège Horizon', 'lycee', 5, 21, 680);

-- NYANGA / MAYUMBA - ville_id = 22
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville_id, effectif_total) VALUES
('NYA-MAY-001', 'Lycée Public Jean Baptiste MOANDAT', 'lycee', 5, 22, 750);

-- OGOOUÉ-IVINDO / MAKOKOU - ville_id = 23
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville_id, effectif_total) VALUES
('OIV-MAK-001', 'Lycée Public Alexandre SAMBA', 'lycee', 6, 23, 1400),
('OIV-MAK-002', 'C.E.S de Makokou', 'college', 6, 23, 650),
('OIV-MAK-003', 'Lycée Evangélique Marc ESSIA NSOMORE', 'lycee', 6, 23, 850),
('OIV-MAK-004', 'Lycée Catholique Notre Dame des Victoires', 'lycee', 6, 23, 950);

-- OGOOUÉ-IVINDO / OVAN - ville_id = 24
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville_id, effectif_total) VALUES
('OIV-OVA-001', 'C.E.S Daniel Hubert N\'NA EKAMKAM', 'college', 6, 24, 420);

-- OGOOUÉ-LOLO / KOULAMOUTOU - ville_id = 25
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville_id, effectif_total) VALUES
('OLO-KOU-001', 'Lycée Public Jean Stanislas MIGOLET', 'lycee', 7, 25, 1300),
('OLO-KOU-002', 'Lycée Catholique Notre Dame de la Salette', 'lycee', 7, 25, 1100),
('OLO-KOU-003', 'Lycée de l\'Alliance Chrétienne David MICKOMBO', 'lycee', 7, 25, 850),
('OLO-KOU-004', 'Lycée Privé MOUTOU MAMBOU', 'prive', 7, 25, 600);

-- OGOOUÉ-LOLO / LASTOURVILLE - ville_id = 26
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville_id, effectif_total) VALUES
('OLO-LAS-001', 'Lycée Public Jean Arsène BOUNGUENDZA', 'lycee', 7, 26, 800),
('OLO-LAS-002', 'Collège et Lycée Saint Pierre Claver de MAMBORO', 'lycee', 7, 26, 550);

-- OGOOUÉ-MARITIME / PORT-GENTIL - ville_id = 27
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville_id, effectif_total) VALUES
('OMA-PGE-001', 'Lycée Thuriaf BANTSANTSA', 'lycee', 8, 27, 1800),
('OMA-PGE-002', 'Lycée Evangélique OGOULA MBEYE', 'lycee', 8, 27, 1400),
('OMA-PGE-003', 'Collège et Lycée Mgr RAPONDA Walker', 'lycee', 8, 27, 1100),
('OMA-PGE-004', 'Collège Delta', 'college', 8, 27, 750),
('OMA-PGE-005', 'C.E.S du Parc', 'college', 8, 27, 680),
('OMA-PGE-006', 'C.E.S Bac Aviation', 'college', 8, 27, 720),
('OMA-PGE-007', 'Lycée technique Jean Fidèle OTANDO', 'technique', 8, 27, 1200);

-- WOULEU-NTEM / OYEM - ville_id = 28
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville_id, effectif_total) VALUES
('WNT-OYE-001', 'Lycée d\'Etat Richard Nguema Bekale', 'lycee', 9, 28, 2000),
('WNT-OYE-002', 'Lycée Evangélique Marie NKONE', 'lycee', 9, 28, 1400),
('WNT-OYE-003', 'Lycée de l\'Alliance Chrétienne Martin EFFA NDONG', 'lycee', 9, 28, 1100),
('WNT-OYE-004', 'Lycée Catholique Mgr. François Xavier NDONG', 'lycee', 9, 28, 950),
('WNT-OYE-005', 'Collège Public Edouard EKOGHA MENGUE', 'college', 9, 28, 680),
('WNT-OYE-006', 'Collège ONDO et Fils', 'college', 9, 28, 520),
('WNT-OYE-007', 'Collège MINDZIÉ Marie-Daniel', 'college', 9, 28, 580),
('WNT-OYE-008', 'Lycée Technique Bernard OBIANG', 'technique', 9, 28, 850),
('WNT-OYE-009', 'Lycée de l\'Excellence', 'lycee', 9, 28, 1200);

-- WOULEU-NTEM / BITAM - ville_id = 29
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville_id, effectif_total) VALUES
('WNT-BIT-001', 'Lycée d\'Etat Simon Oyono Aba\'a', 'lycee', 9, 29, 1600),
('WNT-BIT-002', 'Lycée de l\'Excellence', 'lycee', 9, 29, 800),
('WNT-BIT-003', 'Lycée Evangélique Edzang Nkulu', 'lycee', 9, 29, 750),
('WNT-BIT-004', 'Collège et Lycée Jésus Marie', 'lycee', 9, 29, 650);

-- WOULEU-NTEM / MITZIC - ville_id = 30
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville_id, effectif_total) VALUES
('WNT-MIT-001', 'Lycée Public Moïse NKOGHE MVE', 'lycee', 9, 30, 850),
('WNT-MIT-002', 'Collège Saint Joseph', 'college', 9, 30, 480);

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- VÉRIFICATION FINALE
-- =====================================================
SELECT 
    'IMPORT TERMINÉ' as status,
    (SELECT COUNT(*) FROM provinces) as nb_provinces,
    (SELECT COUNT(*) FROM villes) as nb_villes,
    (SELECT COUNT(*) FROM etablissements) as nb_etablissements,
    (SELECT SUM(effectif_total) FROM etablissements) as total_eleves;
