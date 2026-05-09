-- =====================================================
-- IMPORT COMPLET DES DONNÉES GÉOGRAPHIQUES GABON
-- Provinces, Villes et Établissements
-- =====================================================

-- =====================================================
-- 1. INSERTION DES PROVINCES
-- =====================================================
INSERT INTO provinces (nom, code) VALUES
('Estuaire', 'A'),
('Haut-Ogooué', 'B'),
('Moyen-Ogooué', 'C'),
('Ngounié', 'D'),
('Nyanga', 'E'),
('Ogooué-Ivindo', 'F'),
('Ogooué-Lolo', 'G'),
('Ogooué-Maritime', 'I'),
('Woleu-Ntem', 'J')
ON DUPLICATE KEY UPDATE code = VALUES(code);

-- =====================================================
-- 2. INSERTION DES VILLES (avec province_id)
-- =====================================================

-- ESTUAIRE (id=1)
INSERT INTO villes (nom, province_id) VALUES
('Libreville', 1),
('Owendo', 1),
('Akanda', 1),
('Ntoum', 1),
('Kango', 1),
('Cocobeach', 1)
ON DUPLICATE KEY UPDATE province_id = VALUES(province_id);

-- HAUT-OGOOUÉ (id=2)
INSERT INTO villes (nom, province_id) VALUES
('Franceville', 2),
('Moanda', 2),
('Akiéni', 2),
('Bakoumba', 2),
('Bongoville', 2),
('Léconi', 2),
('Ngouoni', 2),
('Okondja', 2)
ON DUPLICATE KEY UPDATE province_id = VALUES(province_id);

-- MOYEN-OGOOUÉ (id=3)
INSERT INTO villes (nom, province_id) VALUES
('Lambaréné', 3),
('Ndjolé', 3)
ON DUPLICATE KEY UPDATE province_id = VALUES(province_id);

-- NGOUNIÉ (id=4)
INSERT INTO villes (nom, province_id) VALUES
('Mouila', 4),
('Lébamba', 4),
('Fougamou', 4),
('Ndéndé', 4)
ON DUPLICATE KEY UPDATE province_id = VALUES(province_id);

-- NYANGA (id=5)
INSERT INTO villes (nom, province_id) VALUES
('Tchibanga', 5),
('Mayumba', 5)
ON DUPLICATE KEY UPDATE province_id = VALUES(province_id);

-- OGOOUÉ-IVINDO (id=6)
INSERT INTO villes (nom, province_id) VALUES
('Makokou', 6),
('Ovan', 6)
ON DUPLICATE KEY UPDATE province_id = VALUES(province_id);

-- OGOOUÉ-LOLO (id=7)
INSERT INTO villes (nom, province_id) VALUES
('Koulamoutou', 7),
('Lastourville', 7)
ON DUPLICATE KEY UPDATE province_id = VALUES(province_id);

-- OGOOUÉ-MARITIME (id=8)
INSERT INTO villes (nom, province_id) VALUES
('Port-Gentil', 8)
ON DUPLICATE KEY UPDATE province_id = VALUES(province_id);

-- WOULEU-NTEM (id=9)
INSERT INTO villes (nom, province_id) VALUES
('Oyem', 9),
('Bitam', 9),
('Mitzic', 9)
ON DUPLICATE KEY UPDATE province_id = VALUES(province_id);

-- =====================================================
-- 3. INSERTION DES ÉTABLISSEMENTS - ESTUAIRE/LIBREVILLE
-- =====================================================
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
('EST-LBV-042', 'Lycée Alliance Chrétienne Jérémie BAKOUKOU BA MOUDY', 'lycee', 1, 'Libreville', 880)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 4. ÉTABLISSEMENTS - ESTUAIRE/OWENDO
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('EST-OWE-001', 'Complexe Lycée Technique National Omar BONGO', 'lycee_technique', 1, 'Owendo', 3000),
('EST-OWE-002', 'Lycée André Gustave ANGUILET', 'lycee', 1, 'Owendo', 1600),
('EST-OWE-003', 'Collège Evangélique d\'Owendo', 'college', 1, 'Owendo', 650),
('EST-OWE-004', 'Lycée d\'Alénakiri', 'lycee', 1, 'Owendo', 1200),
('EST-OWE-005', 'C.E.S d\'Alénakiri', 'college', 1, 'Owendo', 580)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 5. ÉTABLISSEMENTS - ESTUAIRE/AKANDA
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('EST-AKA-001', 'Lycée Public d\'Avormbam', 'lycee', 1, 'Akanda', 1400),
('EST-AKA-002', 'C.E.S Public d\'Avormbam', 'college', 1, 'Akanda', 620),
('EST-AKA-003', 'Lycée Public Louis BIGMAN', 'lycee', 1, 'Akanda', 980),
('EST-AKA-004', 'C.E.S du Cap Estérias', 'college', 1, 'Akanda', 450)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 6. ÉTABLISSEMENTS - ESTUAIRE/NTOUM
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('EST-NTO-001', 'Lycée Technique de Bikélé', 'lycee_technique', 1, 'Ntoum', 1100),
('EST-NTO-002', 'Lycée Technique de Ntoum', 'lycee_technique', 1, 'Ntoum', 950),
('EST-NTO-003', 'Lycée Lubin Martial NTOUTOUM', 'lycee', 1, 'Ntoum', 880),
('EST-NTO-004', 'C.E.S CIM Gabon', 'college', 1, 'Ntoum', 420),
('EST-NTO-005', 'Lycée Public de Bikélé', 'lycee', 1, 'Ntoum', 760),
('EST-NTO-006', 'Lycée Privé International Berthe et Jean', 'lycee', 1, 'Ntoum', 340),
('EST-NTO-007', 'C.E.S Public de BIKELE', 'college', 1, 'Ntoum', 480),
('EST-NTO-008', 'C.E.S Public de MEYANG', 'college', 1, 'Ntoum', 390)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 7. ÉTABLISSEMENTS - ESTUAIRE/KANGO
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('EST-KAN-001', 'Lycée Marcelin NDONG BYE', 'lycee', 1, 'Kango', 850)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 8. ÉTABLISSEMENTS - ESTUAIRE/COCOBEACH
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('EST-COC-001', 'Lycée Public Pascale NZE', 'lycee', 1, 'Cocobeach', 720)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 9. ÉTABLISSEMENTS - HAUT-OGOOUÉ/FRANCEVILLE
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('HOG-FRA-001', 'Lycée Public Eugène Marcel AMOGHO', 'lycee', 2, 'Franceville', 2000),
('HOG-FRA-002', 'Lycée Evangélique de Franceville', 'lycee', 2, 'Franceville', 1200),
('HOG-FRA-003', 'Lycée de Hamed Khadim OYABI', 'lycee', 2, 'Franceville', 950),
('HOG-FRA-004', 'Lycée Catholique Mgr. Jean Jérôme ADAM', 'lycee', 2, 'Franceville', 1100),
('HOG-FRA-005', 'Lycée de l\'Excellence de Franceville', 'lycee', 2, 'Franceville', 800),
('HOG-FRA-006', 'C.E.S Mamadou LEWO', 'college', 2, 'Franceville', 500)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 10. ÉTABLISSEMENTS - HAUT-OGOOUÉ/MOANDA
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('HOG-MOA-001', 'Lycée Public Rigobert LANDJI', 'lycee', 2, 'Moanda', 1300),
('HOG-MOA-002', 'Lycée Public Henry SYLVOZ', 'lycee', 2, 'Moanda', 1100),
('HOG-MOA-003', 'Lycée Alliance Chrétienne Rose MASSAMBO', 'lycee', 2, 'Moanda', 850),
('HOG-MOA-004', 'Collège et Lycée Saint Dominique', 'college_lycee', 2, 'Moanda', 700),
('HOG-MOA-005', 'C.E.S OUELE (SUCAF)', 'college', 2, 'Moanda', 450)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 11. ÉTABLISSEMENTS - HAUT-OGOOUÉ/AKIENI
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('HOG-AKI-001', 'Lycée Public Toussaint PITTY', 'lycee', 2, 'Akiéni', 650)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 12. ÉTABLISSEMENTS - HAUT-OGOOUÉ/BAKOUMBA
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('HOG-BAK-001', 'C.E.S Pierre OUTOU BOUKOUYA', 'college', 2, 'Bakoumba', 380)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 13. ÉTABLISSEMENTS - HAUT-OGOOUÉ/BONGOVILLE
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('HOG-BON-001', 'C.E.S Lucien KOUNA', 'college', 2, 'Bongoville', 420)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 14. ÉTABLISSEMENTS - HAUT-OGOOUÉ/LECONI
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('HOG-LEC-001', 'C.E.S KAKOGHO de Léconie', 'college', 2, 'Léconi', 350)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 15. ÉTABLISSEMENTS - HAUT-OGOOUÉ/NGOUONI
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('HOG-NGO-001', 'C.E.S Eugène MICKOTO', 'college', 2, 'Ngouoni', 400)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 16. ÉTABLISSEMENTS - HAUT-OGOOUÉ/OKONDJA
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('HOG-OKO-001', 'Lycée Public Luc OKENKALI', 'lycee', 2, 'Okondja', 780)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 17. ÉTABLISSEMENTS - MOYEN-OGOOUÉ/LAMBARÉNÉ
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('MOG-LAM-001', 'Lycée Public Charles MEFANE', 'lycee', 3, 'Lambaréné', 1400),
('MOG-LAM-002', 'Lycée Evangélique Michel FANGUINOVENY', 'lycee', 3, 'Lambaréné', 950),
('MOG-LAM-003', 'Lycée Public Aubin Georges MOUDJECKOU', 'lycee', 3, 'Lambaréné', 820),
('MOG-LAM-004', 'Lycée Catholique Mgr. Jean Baptiste ADIWA', 'lycee', 3, 'Lambaréné', 1100),
('MOG-LAM-005', 'Lycée NGUEMA MBOUMBA', 'lycee', 3, 'Lambaréné', 750)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 18. ÉTABLISSEMENTS - MOYEN-OGOOUÉ/NDJOLÉ
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('MOG-NDJ-001', 'Lycée Public François MEYE', 'lycee', 3, 'Ndjolé', 600)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 19. ÉTABLISSEMENTS - NGOUNIÉ/MOUILA
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('NGO-MOU-001', 'Lycée Public Jean Jacques BOUCAVEL', 'lycee', 4, 'Mouila', 1200),
('NGO-MOU-002', 'Lycée de l\'Excellence', 'lycee', 4, 'Mouila', 850),
('NGO-MOU-003', 'Lycée et Collège Val Marie', 'college_lycee', 4, 'Mouila', 700),
('NGO-MOU-004', 'Lycée et Collège Saint Gabriel', 'college_lycee', 4, 'Mouila', 650),
('NGO-MOU-005', 'Collège Alliance Chrétienne Sylvain KIVI BOUDIONGO', 'college', 4, 'Mouila', 480),
('NGO-MOU-006', 'C.E.S Albert Martin SAMBAT', 'college', 4, 'Mouila', 520)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 20. ÉTABLISSEMENTS - NGOUNIÉ/LEBAMBA
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('NGO-LEB-001', 'Lycée Daniel Didier ROGUET', 'lycee', 4, 'Lébamba', 700),
('NGO-LEB-002', 'Lycée de l\'Alliance Chrétienne Marc DIVINGOU', 'lycee', 4, 'Lébamba', 550)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 21. ÉTABLISSEMENTS - NGOUNIÉ/FOUGAMOU
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('NGO-FOU-001', 'Lycée Public Léon MBOUMBA', 'lycee', 4, 'Fougamou', 800),
('NGO-FOU-002', 'Lycée Technique', 'lycee_technique', 4, 'Fougamou', 650)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 22. ÉTABLISSEMENTS - NGOUNIÉ/NDÉNDÉ
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('NGO-NDE-001', 'Lycée Public Paul Mari YEMBI', 'lycee', 4, 'Ndéndé', 720)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 23. ÉTABLISSEMENTS - NYANGA/TCHIBANGA
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('NYA-TCH-001', 'Lycée Public Général Nazaire BOULINGUI', 'lycee', 5, 'Tchibanga', 1500),
('NYA-TCH-002', 'Lycée Public Etienne KOUMBA NZIENGUI', 'lycee', 5, 'Tchibanga', 1200),
('NYA-TCH-003', 'Lycée de l\'Alliance Chrétienne Jean Paul MBADINGA-BOUCKAT', 'lycee', 5, 'Tchibanga', 900),
('NYA-TCH-004', 'Lycée et Collège Horizon', 'college_lycee', 5, 'Tchibanga', 680)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 24. ÉTABLISSEMENTS - NYANGA/MAYUMBA
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('NYA-MAY-001', 'Lycée Public Jean Baptiste MOANDAT', 'lycee', 5, 'Mayumba', 750)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 25. ÉTABLISSEMENTS - OGOOUÉ-IVINDO/MAKOKOU
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('OIV-MAK-001', 'Lycée Public Alexandre SAMBA', 'lycee', 6, 'Makokou', 1400),
('OIV-MAK-002', 'C.E.S de Makokou', 'college', 6, 'Makokou', 650),
('OIV-MAK-003', 'Lycée Evangélique Marc ESSIA NSOMORE', 'lycee', 6, 'Makokou', 850),
('OIV-MAK-004', 'Lycée Catholique Notre Dame des Victoires', 'lycee', 6, 'Makokou', 950)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 26. ÉTABLISSEMENTS - OGOOUÉ-IVINDO/OVAN
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('OIV-OVA-001', 'C.E.S Daniel Hubert N\'NA EKAMKAM', 'college', 6, 'Ovan', 420)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 27. ÉTABLISSEMENTS - OGOOUÉ-LOLO/KOULAMOUTOU
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('OLO-KOU-001', 'Lycée Public Jean Stanislas MIGOLET', 'lycee', 7, 'Koulamoutou', 1300),
('OLO-KOU-002', 'Lycée Catholique Notre Dame de la Salette', 'lycee', 7, 'Koulamoutou', 1100),
('OLO-KOU-003', 'Lycée de l\'Alliance Chrétienne David MICKOMBO', 'lycee', 7, 'Koulamoutou', 850),
('OLO-KOU-004', 'Lycée Privé MOUTOU MAMBOU', 'lycee', 7, 'Koulamoutou', 600)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 28. ÉTABLISSEMENTS - OGOOUÉ-LOLO/LASTOURVILLE
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('OLO-LAS-001', 'Lycée Public Jean Arsène BOUNGUENDZA', 'lycee', 7, 'Lastourville', 800),
('OLO-LAS-002', 'Collège et Lycée Saint Pierre Claver de MAMBORO', 'college_lycee', 7, 'Lastourville', 550)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 29. ÉTABLISSEMENTS - OGOOUÉ-MARITIME/PORT-GENTIL
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('OMA-PGE-001', 'Lycée Thuriaf BANTSANTSA', 'lycee', 8, 'Port-Gentil', 1800),
('OMA-PGE-002', 'Lycée Evangélique OGOULA MBEYE', 'lycee', 8, 'Port-Gentil', 1400),
('OMA-PGE-003', 'Collège et Lycée Mgr RAPONDA Walker', 'college_lycee', 8, 'Port-Gentil', 1100),
('OMA-PGE-004', 'Collège Delta', 'college', 8, 'Port-Gentil', 750),
('OMA-PGE-005', 'C.E.S du Parc', 'college', 8, 'Port-Gentil', 680),
('OMA-PGE-006', 'C.E.S Bac Aviation', 'college', 8, 'Port-Gentil', 720),
('OMA-PGE-007', 'Lycée technique Jean Fidèle OTANDO', 'lycee_technique', 8, 'Port-Gentil', 1200)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 30. ÉTABLISSEMENTS - WOULEU-NTEM/OYEM
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('WNT-OYE-001', 'Lycée d\'Etat Richard Nguema Bekale', 'lycee', 9, 'Oyem', 2000),
('WNT-OYE-002', 'Lycée Evangélique Marie NKONE', 'lycee', 9, 'Oyem', 1400),
('WNT-OYE-003', 'Lycée de l\'Alliance Chrétienne Martin EFFA NDONG', 'lycee', 9, 'Oyem', 1100),
('WNT-OYE-004', 'Lycée Catholique Mgr. François Xavier NDONG', 'lycee', 9, 'Oyem', 950),
('WNT-OYE-005', 'Collège Public Edouard EKOGHA MENGUE', 'college', 9, 'Oyem', 680),
('WNT-OYE-006', 'Collège ONDO et Fils', 'college', 9, 'Oyem', 520),
('WNT-OYE-007', 'Collège MINDZIÉ Marie-Daniel', 'college', 9, 'Oyem', 580),
('WNT-OYE-008', 'Lycée Technique Bernard OBIANG', 'lycee_technique', 9, 'Oyem', 850),
('WNT-OYE-009', 'Lycée de l\'Excellence', 'lycee', 9, 'Oyem', 1200)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 31. ÉTABLISSEMENTS - WOULEU-NTEM/BITAM
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('WNT-BIT-001', 'Lycée d\'Etat Simon Oyono Aba\'a', 'lycee', 9, 'Bitam', 1600),
('WNT-BIT-002', 'Lycée de l\'Excellence', 'lycee', 9, 'Bitam', 800),
('WNT-BIT-003', 'Lycée Evangélique Edzang Nkulu', 'lycee', 9, 'Bitam', 750),
('WNT-BIT-004', 'Collège et Lycée Jésus Marie', 'college_lycee', 9, 'Bitam', 650)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- 32. ÉTABLISSEMENTS - WOULEU-NTEM/MITZIC
-- =====================================================
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves) VALUES
('WNT-MIT-001', 'Lycée Public Moïse NKOGHE MVE', 'lycee', 9, 'Mitzic', 850),
('WNT-MIT-002', 'Collège Saint Joseph', 'college', 9, 'Mitzic', 480)
ON DUPLICATE KEY UPDATE effectif_eleves = VALUES(effectif_eleves);

-- =====================================================
-- RÉCAPITULATIF
-- =====================================================
SELECT 
    'IMPORT TERMINÉ' as status,
    (SELECT COUNT(*) FROM provinces) as nb_provinces,
    (SELECT COUNT(*) FROM villes) as nb_villes,
    (SELECT COUNT(*) FROM etablissements) as nb_etablissements;
