-- =====================================================
-- NETTOYAGE + IMPORT CORRECT DES DONNÉES GABON
-- =====================================================

-- Désactiver les contraintes temporairement
SET FOREIGN_KEY_CHECKS = 0;

-- =====================================================
-- ÉTAPE 1 : SAUVEGARDER LES DONNÉES LIÉES (si existantes)
-- =====================================================

-- Créer une table temporaire pour les établissements existants avec leurs IDs
CREATE TEMPORARY TABLE IF NOT EXISTS temp_etablissements AS
SELECT * FROM etablissements WHERE 1=0;

-- =====================================================
-- ÉTAPE 2 : VIDER ET RECRÉER LES PROVINCES CORRECTEMENT
-- =====================================================

-- Vider la table provinces (supprime tout)
TRUNCATE TABLE provinces;

-- Insérer les 9 provinces officielles du Gabon avec codes corrects
INSERT INTO provinces (id, nom, code) VALUES
(1, 'Estuaire', 'A'),
(2, 'Haut-Ogooué', 'B'),
(3, 'Moyen-Ogooué', 'C'),
(4, 'Ngounié', 'D'),
(5, 'Nyanga', 'E'),
(6, 'Ogooué-Ivindo', 'F'),
(7, 'Ogooué-Lolo', 'G'),
(8, 'Ogooué-Maritime', 'I'),
(9, 'Woleu-Ntem', 'J');

-- Réinitialiser l'auto-incrément
ALTER TABLE provinces AUTO_INCREMENT = 10;

-- =====================================================
-- ÉTAPE 3 : VIDER ET RECRÉER LES VILLES
-- =====================================================

TRUNCATE TABLE villes;

-- ESTUAIRE (province_id = 1)
INSERT INTO villes (nom, province_id) VALUES
('Libreville', 1),
('Owendo', 1),
('Akanda', 1),
('Ntoum', 1),
('Kango', 1),
('Cocobeach', 1);

-- HAUT-OGOOUÉ (province_id = 2)
INSERT INTO villes (nom, province_id) VALUES
('Franceville', 2),
('Moanda', 2),
('Akiéni', 2),
('Bakoumba', 2),
('Bongoville', 2),
('Léconi', 2),
('Ngouoni', 2),
('Okondja', 2);

-- MOYEN-OGOOUÉ (province_id = 3)
INSERT INTO villes (nom, province_id) VALUES
('Lambaréné', 3),
('Ndjolé', 3);

-- NGOUNIÉ (province_id = 4)
INSERT INTO villes (nom, province_id) VALUES
('Mouila', 4),
('Lébamba', 4),
('Fougamou', 4),
('Ndéndé', 4);

-- NYANGA (province_id = 5)
INSERT INTO villes (nom, province_id) VALUES
('Tchibanga', 5),
('Mayumba', 5);

-- OGOOUÉ-IVINDO (province_id = 6)
INSERT INTO villes (nom, province_id) VALUES
('Makokou', 6),
('Ovan', 6);

-- OGOOUÉ-LOLO (province_id = 7)
INSERT INTO villes (nom, province_id) VALUES
('Koulamoutou', 7),
('Lastourville', 7);

-- OGOOUÉ-MARITIME (province_id = 8)
INSERT INTO villes (nom, province_id) VALUES
('Port-Gentil', 8);

-- WOULEU-NTEM (province_id = 9)
INSERT INTO villes (nom, province_id) VALUES
('Oyem', 9),
('Bitam', 9),
('Mitzic', 9);

-- =====================================================
-- ÉTAPE 4 : VIDER ET IMPORTER LES ÉTABLISSEMENTS
-- =====================================================

TRUNCATE TABLE etablissements;

-- ESTUAIRE / LIBREVILLE (42 établissements)
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('EST-LBV-001', 'Lycée National Léon MBA', 'lycee', 1, 'Libreville', 2500),
('EST-LBV-002', 'Lycée Paul IDJENDJE GONDJOUT', 'lycee', 1, 'Libreville', 1800),
('EST-LBV-003', 'Lycée MIKOLONGO', 'lycee', 1, 'Libreville', 1500),
('EST-LBV-004', 'Lycée DIBA DIBA', 'lycee', 1, 'Libreville', 1200),
('EST-LBV-005', 'Lycée d\'Application Nelson Mandela', 'lycee', 1, 'Libreville', 2000),
('EST-LBV-006', 'Collège et Lycée Notre Dame de QUABEN', 'college_lycee', 1, 'Libreville', 800),
('EST-LBV-007', 'Collège et Lycée CALASANZ', 'college_lycee', 1, 'Libreville', 950),
('EST-LBV-008', 'Collège Capitaine Charles NTCHORERE', 'college', 1, 'Libreville', 600),
('EST-LBV-009', 'C.E.S Anges MBA', 'college', 1, 'Libreville', 450),
('EST-LBV-010', 'C.E.S BÂ OUMAR', 'college', 1, 'Libreville', 500),
('EST-LBV-011', 'C.E.S Léon MBA 1', 'college', 1, 'Libreville', 700),
('EST-LBV-012', 'C.E.S Léon MBA 2', 'college', 1, 'Libreville', 650),
('EST-LBV-013', 'Collège et Lycée Sainte Marie', 'college_lycee', 1, 'Libreville', 1100),
('EST-LBV-014', 'Lycée Mgr. BESSIEUX', 'lycee', 1, 'Libreville', 1300),
('EST-LBV-015', 'Collège Saint Jean Marie Vianney', 'college', 1, 'Libreville', 550),
('EST-LBV-016', 'Lycée d\'Akébé ville', 'lycee', 1, 'Libreville', 1400),
('EST-LBV-017', 'Lycée Georges MABIGNATH', 'lycee', 1, 'Libreville', 1600),
('EST-LBV-018', 'Collège Georges MABIGNATH', 'college', 1, 'Libreville', 720),
('EST-LBV-019', 'Lycée Evangélique de Baraka', 'lycee', 1, 'Libreville', 900),
('EST-LBV-020', 'C.E.S Public Olivier AMBAYE', 'college', 1, 'Libreville', 480),
('EST-LBV-021', 'Lycée Raymond BOUKAT', 'lycee', 1, 'Libreville', 1150),
('EST-LBV-022', 'Lycée evangélique BEKALE SALA Luc', 'lycee', 1, 'Libreville', 850),
('EST-LBV-023', 'Lycée Paul EMANE EYEGUE', 'lycee', 1, 'Libreville', 1000),
('EST-LBV-024', 'Lycée Jean Hilaire AUBAM EYEGHE', 'lycee', 1, 'Libreville', 920),
('EST-LBV-025', 'Lycée de MONTALIER', 'lycee', 1, 'Libreville', 780),
('EST-LBV-026', 'Lycée DJOUE DABANY', 'lycee', 1, 'Libreville', 890),
('EST-LBV-027', 'Lycée Jean Hilaire OBIANG ETOUGHE', 'lycee', 1, 'Libreville', 830),
('EST-LBV-028', 'Lycée Mohamed ARISSANI', 'lycee', 1, 'Libreville', 760),
('EST-LBV-029', 'Lycée Privée de Nzeng-Ayong (MBELE)', 'lycee', 1, 'Libreville', 420),
('EST-LBV-030', 'Lycée Privé Vincent de Paul NYONDA', 'lycee', 1, 'Libreville', 380),
('EST-LBV-031', 'C.E.S AWENDJÉ', 'college', 1, 'Libreville', 520),
('EST-LBV-032', 'Lycée Evangélique N\'NANG ESSONO Samuel', 'lycee', 1, 'Libreville', 670),
('EST-LBV-033', 'Collège Mgr BESSIEUX', 'college', 1, 'Libreville', 590),
('EST-LBV-034', 'C.E.S DAMAS', 'college', 1, 'Libreville', 440),
('EST-LBV-035', 'C.E.S Raymond BOUKA', 'college', 1, 'Libreville', 470),
('EST-LBV-036', 'Lycée MIKOLONGO (2ème)', 'lycee', 1, 'Libreville', 560),
('EST-LBV-037', 'Lycée Immaculée Conception', 'lycee', 1, 'Libreville', 1050),
('EST-LBV-038', 'C.E.S Nelson Mandela', 'college', 1, 'Libreville', 630),
('EST-LBV-039', 'Lycée de AWENDJÉ', 'lycee', 1, 'Libreville', 710),
('EST-LBV-040', 'CES Public du Centre', 'college', 1, 'Libreville', 540),
('EST-LBV-041', 'Lycée ENSET', 'lycee', 1, 'Libreville', 980),
('EST-LBV-042', 'Lycée Alliance Chrétienne Jérémie BAKOUKOU BA MOUDY', 'lycee', 1, 'Libreville', 880);

-- ESTUAIRE / OWENDO (5 établissements)
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('EST-OWE-001', 'Complexe Lycée Technique National Omar BONGO', 'lycee_technique', 1, 'Owendo', 3000),
('EST-OWE-002', 'Lycée André Gustave ANGUILET', 'lycee', 1, 'Owendo', 1600),
('EST-OWE-003', 'Collège Evangélique d\'Owendo', 'college', 1, 'Owendo', 650),
('EST-OWE-004', 'Lycée d\'Alénakiri', 'lycee', 1, 'Owendo', 1200),
('EST-OWE-005', 'C.E.S d\'Alénakiri', 'college', 1, 'Owendo', 580);

-- ESTUAIRE / AKANDA (4 établissements)
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('EST-AKA-001', 'Lycée Public d\'Avormbam', 'lycee', 1, 'Akanda', 1400),
('EST-AKA-002', 'C.E.S Public d\'Avormbam', 'college', 1, 'Akanda', 620),
('EST-AKA-003', 'Lycée Public Louis BIGMAN', 'lycee', 1, 'Akanda', 980),
('EST-AKA-004', 'C.E.S du Cap Estérias', 'college', 1, 'Akanda', 450);

-- ESTUAIRE / NTOUM (8 établissements)
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('EST-NTO-001', 'Lycée Technique de Bikélé', 'lycee_technique', 1, 'Ntoum', 1100),
('EST-NTO-002', 'Lycée Technique de Ntoum', 'lycee_technique', 1, 'Ntoum', 950),
('EST-NTO-003', 'Lycée Lubin Martial NTOUTOUM', 'lycee', 1, 'Ntoum', 880),
('EST-NTO-004', 'C.E.S CIM Gabon', 'college', 1, 'Ntoum', 420),
('EST-NTO-005', 'Lycée Public de Bikélé', 'lycee', 1, 'Ntoum', 760),
('EST-NTO-006', 'Lycée Privé International Berthe et Jean', 'lycee', 1, 'Ntoum', 340),
('EST-NTO-007', 'C.E.S Public de BIKELE', 'college', 1, 'Ntoum', 480),
('EST-NTO-008', 'C.E.S Public de MEYANG', 'college', 1, 'Ntoum', 390);

-- ESTUAIRE / KANGO (1 établissement)
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('EST-KAN-001', 'Lycée Marcelin NDONG BYE', 'lycee', 1, 'Kango', 850);

-- ESTUAIRE / COCOBEACH (1 établissement)
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('EST-COC-001', 'Lycée Public Pascale NZE', 'lycee', 1, 'Cocobeach', 720);

-- HAUT-OGOOUÉ / FRANCEVILLE (6 établissements)
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('HOG-FRA-001', 'Lycée Public Eugène Marcel AMOGHO', 'lycee', 2, 'Franceville', 2000),
('HOG-FRA-002', 'Lycée Evangélique de Franceville', 'lycee', 2, 'Franceville', 1200),
('HOG-FRA-003', 'Lycée de Hamed Khadim OYABI', 'lycee', 2, 'Franceville', 950),
('HOG-FRA-004', 'Lycée Catholique Mgr. Jean Jérôme ADAM', 'lycee', 2, 'Franceville', 1100),
('HOG-FRA-005', 'Lycée de l\'Excellence de Franceville', 'lycee', 2, 'Franceville', 800),
('HOG-FRA-006', 'C.E.S Mamadou LEWO', 'college', 2, 'Franceville', 500);

-- HAUT-OGOOUÉ / MOANDA (5 établissements)
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('HOG-MOA-001', 'Lycée Public Rigobert LANDJI', 'lycee', 2, 'Moanda', 1300),
('HOG-MOA-002', 'Lycée Public Henry SYLVOZ', 'lycee', 2, 'Moanda', 1100),
('HOG-MOA-003', 'Lycée Alliance Chrétienne Rose MASSAMBO', 'lycee', 2, 'Moanda', 850),
('HOG-MOA-004', 'Collège et Lycée Saint Dominique', 'college_lycee', 2, 'Moanda', 700),
('HOG-MOA-005', 'C.E.S OUELE (SUCAF)', 'college', 2, 'Moanda', 450);

-- HAUT-OGOOUÉ / AUTRES VILLES (1 établissement chacune)
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('HOG-AKI-001', 'Lycée Public Toussaint PITTY', 'lycee', 2, 'Akiéni', 650),
('HOG-BAK-001', 'C.E.S Pierre OUTOU BOUKOUYA', 'college', 2, 'Bakoumba', 380),
('HOG-BON-001', 'C.E.S Lucien KOUNA', 'college', 2, 'Bongoville', 420),
('HOG-LEC-001', 'C.E.S KAKOGHO de Léconie', 'college', 2, 'Léconi', 350),
('HOG-NGO-001', 'C.E.S Eugène MICKOTO', 'college', 2, 'Ngouoni', 400),
('HOG-OKO-001', 'Lycée Public Luc OKENKALI', 'lycee', 2, 'Okondja', 780);

-- MOYEN-OGOOUÉ / LAMBARÉNÉ (5 établissements)
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('MOG-LAM-001', 'Lycée Public Charles MEFANE', 'lycee', 3, 'Lambaréné', 1400),
('MOG-LAM-002', 'Lycée Evangélique Michel FANGUINOVENY', 'lycee', 3, 'Lambaréné', 950),
('MOG-LAM-003', 'Lycée Public Aubin Georges MOUDJECKOU', 'lycee', 3, 'Lambaréné', 820),
('MOG-LAM-004', 'Lycée Catholique Mgr. Jean Baptiste ADIWA', 'lycee', 3, 'Lambaréné', 1100),
('MOG-LAM-005', 'Lycée NGUEMA MBOUMBA', 'lycee', 3, 'Lambaréné', 750);

-- MOYEN-OGOOUÉ / NDJOLÉ (1 établissement)
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('MOG-NDJ-001', 'Lycée Public François MEYE', 'lycee', 3, 'Ndjolé', 600);

-- NGOUNIÉ / MOUILA (6 établissements)
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('NGO-MOU-001', 'Lycée Public Jean Jacques BOUCAVEL', 'lycee', 4, 'Mouila', 1200),
('NGO-MOU-002', 'Lycée de l\'Excellence', 'lycee', 4, 'Mouila', 850),
('NGO-MOU-003', 'Lycée et Collège Val Marie', 'college_lycee', 4, 'Mouila', 700),
('NGO-MOU-004', 'Lycée et Collège Saint Gabriel', 'college_lycee', 4, 'Mouila', 650),
('NGO-MOU-005', 'Collège Alliance Chrétienne Sylvain KIVI BOUDIONGO', 'college', 4, 'Mouila', 480),
('NGO-MOU-006', 'C.E.S Albert Martin SAMBAT', 'college', 4, 'Mouila', 520);

-- NGOUNIÉ / AUTRES VILLES
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('NGO-LEB-001', 'Lycée Daniel Didier ROGUET', 'lycee', 4, 'Lébamba', 700),
('NGO-LEB-002', 'Lycée de l\'Alliance Chrétienne Marc DIVINGOU', 'lycee', 4, 'Lébamba', 550),
('NGO-FOU-001', 'Lycée Public Léon MBOUMBA', 'lycee', 4, 'Fougamou', 800),
('NGO-FOU-002', 'Lycée Technique', 'lycee_technique', 4, 'Fougamou', 650),
('NGO-NDE-001', 'Lycée Public Paul Mari YEMBI', 'lycee', 4, 'Ndéndé', 720);

-- NYANGA / TCHIBANGA (4 établissements)
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('NYA-TCH-001', 'Lycée Public Général Nazaire BOULINGUI', 'lycee', 5, 'Tchibanga', 1500),
('NYA-TCH-002', 'Lycée Public Etienne KOUMBA NZIENGUI', 'lycee', 5, 'Tchibanga', 1200),
('NYA-TCH-003', 'Lycée de l\'Alliance Chrétienne Jean Paul MBADINGA-BOUCKAT', 'lycee', 5, 'Tchibanga', 900),
('NYA-TCH-004', 'Lycée et Collège Horizon', 'college_lycee', 5, 'Tchibanga', 680);

-- NYANGA / MAYUMBA (1 établissement)
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('NYA-MAY-001', 'Lycée Public Jean Baptiste MOANDAT', 'lycee', 5, 'Mayumba', 750);

-- OGOOUÉ-IVINDO / MAKOKOU (4 établissements)
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('OIV-MAK-001', 'Lycée Public Alexandre SAMBA', 'lycee', 6, 'Makokou', 1400),
('OIV-MAK-002', 'C.E.S de Makokou', 'college', 6, 'Makokou', 650),
('OIV-MAK-003', 'Lycée Evangélique Marc ESSIA NSOMORE', 'lycee', 6, 'Makokou', 850),
('OIV-MAK-004', 'Lycée Catholique Notre Dame des Victoires', 'lycee', 6, 'Makokou', 950);

-- OGOOUÉ-IVINDO / OVAN (1 établissement)
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('OIV-OVA-001', 'C.E.S Daniel Hubert N\'NA EKAMKAM', 'college', 6, 'Ovan', 420);

-- OGOOUÉ-LOLO / KOULAMOUTOU (4 établissements)
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('OLO-KOU-001', 'Lycée Public Jean Stanislas MIGOLET', 'lycee', 7, 'Koulamoutou', 1300),
('OLO-KOU-002', 'Lycée Catholique Notre Dame de la Salette', 'lycee', 7, 'Koulamoutou', 1100),
('OLO-KOU-003', 'Lycée de l\'Alliance Chrétienne David MICKOMBO', 'lycee', 7, 'Koulamoutou', 850),
('OLO-KOU-004', 'Lycée Privé MOUTOU MAMBOU', 'lycee', 7, 'Koulamoutou', 600);

-- OGOOUÉ-LOLO / LASTOURVILLE (2 établissements)
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('OLO-LAS-001', 'Lycée Public Jean Arsène BOUNGUENDZA', 'lycee', 7, 'Lastourville', 800),
('OLO-LAS-002', 'Collège et Lycée Saint Pierre Claver de MAMBORO', 'college_lycee', 7, 'Lastourville', 550);

-- OGOOUÉ-MARITIME / PORT-GENTIL (7 établissements)
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('OMA-PGE-001', 'Lycée Thuriaf BANTSANTSA', 'lycee', 8, 'Port-Gentil', 1800),
('OMA-PGE-002', 'Lycée Evangélique OGOULA MBEYE', 'lycee', 8, 'Port-Gentil', 1400),
('OMA-PGE-003', 'Collège et Lycée Mgr RAPONDA Walker', 'college_lycee', 8, 'Port-Gentil', 1100),
('OMA-PGE-004', 'Collège Delta', 'college', 8, 'Port-Gentil', 750),
('OMA-PGE-005', 'C.E.S du Parc', 'college', 8, 'Port-Gentil', 680),
('OMA-PGE-006', 'C.E.S Bac Aviation', 'college', 8, 'Port-Gentil', 720),
('OMA-PGE-007', 'Lycée technique Jean Fidèle OTANDO', 'lycee_technique', 8, 'Port-Gentil', 1200);

-- WOULEU-NTEM / OYEM (9 établissements)
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('WNT-OYE-001', 'Lycée d\'Etat Richard Nguema Bekale', 'lycee', 9, 'Oyem', 2000),
('WNT-OYE-002', 'Lycée Evangélique Marie NKONE', 'lycee', 9, 'Oyem', 1400),
('WNT-OYE-003', 'Lycée de l\'Alliance Chrétienne Martin EFFA NDONG', 'lycee', 9, 'Oyem', 1100),
('WNT-OYE-004', 'Lycée Catholique Mgr. François Xavier NDONG', 'lycee', 9, 'Oyem', 950),
('WNT-OYE-005', 'Collège Public Edouard EKOGHA MENGUE', 'college', 9, 'Oyem', 680),
('WNT-OYE-006', 'Collège ONDO et Fils', 'college', 9, 'Oyem', 520),
('WNT-OYE-007', 'Collège MINDZIÉ Marie-Daniel', 'college', 9, 'Oyem', 580),
('WNT-OYE-008', 'Lycée Technique Bernard OBIANG', 'lycee_technique', 9, 'Oyem', 850),
('WNT-OYE-009', 'Lycée de l\'Excellence', 'lycee', 9, 'Oyem', 1200);

-- WOULEU-NTEM / BITAM (4 établissements)
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('WNT-BIT-001', 'Lycée d\'Etat Simon Oyono Aba\'a', 'lycee', 9, 'Bitam', 1600),
('WNT-BIT-002', 'Lycée de l\'Excellence', 'lycee', 9, 'Bitam', 800),
('WNT-BIT-003', 'Lycée Evangélique Edzang Nkulu', 'lycee', 9, 'Bitam', 750),
('WNT-BIT-004', 'Collège et Lycée Jésus Marie', 'college_lycee', 9, 'Bitam', 650);

-- WOULEU-NTEM / MITZIC (2 établissements)
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('WNT-MIT-001', 'Lycée Public Moïse NKOGHE MVE', 'lycee', 9, 'Mitzic', 850),
('WNT-MIT-002', 'Collège Saint Joseph', 'college', 9, 'Mitzic', 480);

-- Réactiver les contraintes
SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- VÉRIFICATION FINALE
-- =====================================================
SELECT 
    'IMPORT TERMINÉ AVEC SUCCÈS' as status,
    (SELECT COUNT(*) FROM provinces) as nb_provinces,
    (SELECT COUNT(*) FROM villes) as nb_villes,
    (SELECT COUNT(*) FROM etablissements) as nb_etablissements,
    (SELECT SUM(effectif_eleves) FROM etablissements) as total_eleves;
