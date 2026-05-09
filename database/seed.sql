-- =====================================================
-- DONNÉES INITIALES ANKET
-- =====================================================

USE anket;

-- =====================================================
-- 1. PROVINCES (Gabon)
-- =====================================================

INSERT INTO provinces (code, nom, region) VALUES
('EST', 'Estuaire', 'Libreville'),
('HOG', 'Haut-Ogooue', 'Franceville'),
('MOG', 'Moyen-Ogooue', 'Lambaréné'),
('NGO', 'Ngounie', 'Mouila'),
('NYA', 'Nyanga', 'Tchibanga'),
('OGO', 'Ogooue-Ivindo', 'Makokou'),
('OGL', 'Ogooue-Lolo', 'Koulamoutou'),
('OGM', 'Ogooue-Maritime', 'Port-Gentil'),
('WOL', 'Woleu-Ntem', 'Oyem');

-- =====================================================
-- 2. VILLES (principales)
-- =====================================================

INSERT INTO villes (province_id, nom, type) VALUES
-- Estuaire (province 1)
(1, 'Libreville', 'urbain'),
(1, 'Akanda', 'urbain'),
(1, 'Owendo', 'urbain'),
(1, 'Ntoum', 'urbain'),
(1, 'Kango', 'rural'),

-- Haut-Ogooue (province 2)
(2, 'Franceville', 'urbain'),
(2, 'Moanda', 'urbain'),
(2, 'Mounana', 'urbain'),
(2, 'Bakoumba', 'rural'),

-- Moyen-Ogooue (province 3)
(3, 'Lambaréné', 'urbain'),
(3, 'Ndjolé', 'rural'),

-- Ngounie (province 4)
(4, 'Mouila', 'urbain'),
(4, 'Lébamba', 'rural'),
(4, 'Malinga', 'rural'),

-- Nyanga (province 5)
(5, 'Tchibanga', 'urbain'),
(5, 'Mougoutsi', 'rural'),

-- Ogooue-Ivindo (province 6)
(6, 'Makokou', 'urbain'),
(6, 'Booue', 'rural'),
(6, 'Koulamoutou', 'rural'),

-- Ogooue-Lolo (province 7)
(7, 'Koulamoutou', 'urbain'),
(7, 'Lastoursville', 'rural'),

-- Ogooue-Maritime (province 8)
(8, 'Port-Gentil', 'urbain'),
(8, 'Omboue', 'rural'),
(8, 'Gamba', 'rural'),

-- Woleu-Ntem (province 9)
(9, 'Oyem', 'urbain'),
(9, 'Bitam', 'urbain'),
(9, 'Minvoul', 'rural'),
(9, 'Mitzic', 'rural');

-- =====================================================
-- 3. UTILISATEURS (mots de passe : 'password')
-- =====================================================

-- Admin national (password hashé)
INSERT INTO utilisateurs (email, mot_de_passe, nom, prenom, role_id) VALUES
('admin@anket.gouv', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrateur', 'National', 1);

-- Coordinateur provincial Estuaire
INSERT INTO utilisateurs (email, mot_de_passe, nom, prenom, role_id, province_id) VALUES
('coord.estuaire@anket.gouv', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Coordinateur', 'Estuaire', 2, 1);

-- Point focal exemple (établissement à créer)
-- INSERT INTO utilisateurs (email, mot_de_passe, nom, prenom, role_id, province_id, etablissement_id) VALUES
-- ('focal.lycee1@anket.gouv', '$2y$10$...', 'Point', 'Focal', 3, 1, 1);

-- =====================================================
-- 4. TEXTES DE RECOMMANDATIONS
-- =====================================================

INSERT INTO textes_recommandations (code, categorie, niveau_risque, contenu, ordre_affichage) VALUES

-- TABAC
('TABAC_FAIBLE', 'tabac', 'faible', 
'La prévalence du tabac dans votre établissement est relativement faible. Maintenez les actions de prévention en place et continuez à sensibiliser les élèves sur les dangers du tabagisme.', 1),

('TABAC_MODERE', 'tabac', 'modere', 
'La prévalence du tabac dans votre établissement est modérée. Il est recommandé de renforcer les actions de sensibilisation, d''interdire strictement le tabac dans l''enceinte scolaire et d''organiser des sessions d''information régulières.', 2),

('TABAC_ELEVE', 'tabac', 'eleve', 
'La prévalence du tabac dans votre établissement est élevée. Une action urgente est nécessaire : renforcement du règlement intérieur, sessions de sensibilisation intensives, mise en place d''un dispositif d''écoute et d''accompagnement pour les élèves fumeurs.', 3),

-- CHICHA
('CHICHA_FAIBLE', 'chicha', 'faible', 
'La consommation de chicha reste marginale dans votre établissement. Surveillance à maintenir.', 1),

('CHICHA_ELEVE', 'chicha', 'eleve', 
'La consommation de chicha est préoccupante. Informer les élèves sur les risques spécifiques de la chicha (fausse perception d''innocuité) et impliquer les parents.', 2),

-- PUFF/VAPE
('PUFF_FAIBLE', 'puff', 'faible', 
'L''usage des cigarettes électroniques jetables (puff) est encore limité. Anticiper par une sensibilisation sur les risques de ces nouveaux produits.', 1),

('PUFF_ELEVE', 'puff', 'eleve', 
'L''usage des puff est en hausse. Ces produits ciblent particulièrement les jeunes. Sensibiliser sur les risques nicotine et l''effet porte d''entrée vers le tabac.', 2),

-- KOBODO
('KOBODO_FAIBLE', 'kobolo', 'faible', 
'La consommation de Kobolo (Tramadol) est heureusement rare. Maintenir la vigilance.', 1),

('KOBODO_ELEVE', 'kobolo', 'eleve', 
'ALERTE : La consommation de Kobolo est élevée. Ce médicament opioïde est très dangereux et addictif. Intervention urgente nécessaire impliqant médecins scolaires, parents et autorités.', 2),

-- CANNABIS
('CANNABIS_FAIBLE', 'cannabis', 'faible', 
'La consommation de cannabis est peu répandue dans votre établissement.', 1),

('CANNABIS_ELEVE', 'cannabis', 'eleve', 
'La consommation de cannabis nécessite une intervention ciblée : partenariat avec les services de santé, implication des parents, information sur les risques psychologiques et cognitifs.', 2),

-- GENERAL
('GEN_PREVENTION', 'general', 'faible', 
'Poursuivre les actions de prévention et maintenir la surveillance.', 1),

('GEN_RENFORCEMENT', 'general', 'modere', 
'Renforcer le dispositif de lutte anti-tabac et anti-drogues : formation des personnels, implication des élèves ambassadeurs de santé, partenariat avec les structures locales.', 2),

('GEN_URGENT', 'general', 'eleve', 
'Situation nécessitant une mobilisation rapide de tous les acteurs : direction, CPE, personnels de santé, parents d''élèves, autorités locales. Plan d''action urgent à élaborer.', 3);

-- =====================================================
-- 5. ÉTABLISSEMENTS DE TEST (Estuaire)
-- =====================================================

INSERT INTO etablissements (code, nom, province_id, ville_id, type_etablissement, cycle, effectif_total, milieu, responsable_nom, responsable_fonction) VALUES
('ETAB001', 'Lycée National Léon Mba', 1, 1, 'lycee', 'secondaire', 2500, 'urbain', 'M. Martin EDOU', 'Principal'),
('ETAB002', 'Lycée Technique et Industriel', 1, 1, 'lycee', 'secondaire', 1800, 'urbain', 'Mme Rose OYANE', 'Proviseur'),
('ETAB003', 'Collège d''Enseignement Secondaire Akanda', 1, 2, 'college', 'secondaire', 1200, 'urbain', 'M. Jean ELLA', 'Principal'),
('ETAB004', 'Lycée de Ntoum', 1, 4, 'lycee', 'secondaire', 950, 'urbain', 'M. Paul NTOUTOUME', 'Principal'),
('ETAB005', 'CES Kango', 1, 5, 'college', 'secondaire', 450, 'rural', 'Mme Marie KANGO', 'Principal');

-- =====================================================
-- 6. CAMPAGNE DE TEST
-- =====================================================

INSERT INTO campagnes (code, annee, province_id, periode_debut, periode_fin, type_enquete, titre, description, statut, created_by) VALUES
('CAMP-2024-001', 2024, 1, '2024-03-01', '2024-06-30', 'complete', 
 'Campagne nationale tabagisme 2024 - Phase pilote Estuaire',
 'Première phase pilote de l''enquête nationale sur le tabagisme et les substances psychoactives en milieu scolaire, province de l''Estuaire.',
 'active', 1);

-- Association établissements à la campagne
INSERT INTO campagne_etablissements (campagne_id, etablissement_id, statut, point_focal_id) VALUES
(1, 1, 'non_commence', NULL),
(1, 2, 'non_commence', NULL),
(1, 3, 'non_commence', NULL),
(1, 4, 'non_commence', NULL),
(1, 5, 'non_commence', NULL);
