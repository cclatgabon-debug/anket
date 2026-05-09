-- =====================================================
-- ANKET - Application d'enquêtes tabagisme scolaire
-- Base de données MySQL
-- =====================================================

CREATE DATABASE IF NOT EXISTS anket CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE anket;

-- =====================================================
-- 1. UTILISATEURS ET RÔLES
-- =====================================================

CREATE TABLE roles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(50) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO roles (nom, description) VALUES
('admin_national', 'Administrateur national - configuration complète'),
('coordinateur_provincial', 'Coordinateur provincial - validation données'),
('point_focal', 'Point focal établissement - saisie données');

CREATE TABLE utilisateurs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    telephone VARCHAR(20),
    role_id INT NOT NULL,
    province_id INT NULL,
    etablissement_id INT NULL,
    actif BOOLEAN DEFAULT TRUE,
    derniere_connexion DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id),
    INDEX idx_email (email),
    INDEX idx_role (role_id)
);

-- =====================================================
-- 2. ZONES GÉOGRAPHIQUES
-- =====================================================

CREATE TABLE provinces (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(10) NOT NULL UNIQUE,
    nom VARCHAR(100) NOT NULL,
    region VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE villes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    province_id INT NOT NULL,
    nom VARCHAR(100) NOT NULL,
    type ENUM('urbain', 'rural') DEFAULT 'urbain',
    FOREIGN KEY (province_id) REFERENCES provinces(id),
    INDEX idx_province (province_id)
);

-- =====================================================
-- 3. CAMPAGNES D'ENQUÊTE
-- =====================================================

CREATE TABLE campagnes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(20) NOT NULL UNIQUE,
    annee INT NOT NULL,
    province_id INT NULL,
    periode_debut DATE NOT NULL,
    periode_fin DATE NOT NULL,
    type_enquete ENUM('tabagisme', 'substances', 'complete') DEFAULT 'complete',
    titre VARCHAR(255) NOT NULL,
    description TEXT,
    statut ENUM('preparation', 'active', 'terminee', 'archivee') DEFAULT 'preparation',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (province_id) REFERENCES provinces(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES utilisateurs(id),
    INDEX idx_nationale (province_id),
    INDEX idx_annee (annee),
    INDEX idx_province (province_id),
    INDEX idx_statut (statut)
);

-- Table de liaison pour campagnes multi-provinces (campagnes nationales)
CREATE TABLE campagne_provinces (
    id INT PRIMARY KEY AUTO_INCREMENT,
    campagne_id INT NOT NULL,
    province_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (campagne_id) REFERENCES campagnes(id) ON DELETE CASCADE,
    FOREIGN KEY (province_id) REFERENCES provinces(id) ON DELETE CASCADE,
    UNIQUE KEY unique_campagne_province (campagne_id, province_id)
);

-- =====================================================
-- 4. ÉTABLISSEMENTS SCOLAIRES
-- =====================================================

CREATE TABLE etablissements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(20) NOT NULL UNIQUE,
    nom VARCHAR(255) NOT NULL,
    province_id INT NOT NULL,
    ville_id INT NOT NULL,
    adresse TEXT,
    telephone VARCHAR(20),
    email VARCHAR(255),
    type_etablissement ENUM('lycee', 'college', 'technique', 'prive') DEFAULT 'lycee',
    cycle ENUM('secondaire', 'superieur') DEFAULT 'secondaire',
    effectif_total INT DEFAULT 0,
    milieu ENUM('urbain', 'rural') DEFAULT 'urbain',
    responsable_nom VARCHAR(150),
    responsable_fonction VARCHAR(100),
    responsable_telephone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (province_id) REFERENCES provinces(id),
    FOREIGN KEY (ville_id) REFERENCES villes(id),
    INDEX idx_province (province_id),
    INDEX idx_ville (ville_id),
    INDEX idx_type (type_etablissement)
);

-- =====================================================
-- 5. ASSOCIATION CAMPAGNES-ÉTABLISSEMENTS
-- =====================================================

CREATE TABLE campagne_etablissements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    campagne_id INT NOT NULL,
    etablissement_id INT NOT NULL,
    statut ENUM('non_commence', 'en_cours', 'complete', 'valide') DEFAULT 'non_commence',
    point_focal_id INT,
    date_debut DATE,
    date_fin DATE,
    observations TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (campagne_id) REFERENCES campagnes(id) ON DELETE CASCADE,
    FOREIGN KEY (etablissement_id) REFERENCES etablissements(id) ON DELETE CASCADE,
    FOREIGN KEY (point_focal_id) REFERENCES utilisateurs(id),
    UNIQUE KEY unique_campagne_etab (campagne_id, etablissement_id),
    INDEX idx_statut (statut)
);

-- =====================================================
-- 6. DONNÉES D'ENQUÊTE - Questionnaire standardisé GYTS
-- =====================================================

CREATE TABLE enquetes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(20) NOT NULL UNIQUE,
    campagne_etablissement_id INT NOT NULL,
    date_enquete DATE NOT NULL,
    
    -- ========================
    -- A. CONTEXTE / PROFIL
    -- ========================
    zone ENUM('urbaine', 'rurale') DEFAULT 'urbaine',
    localite VARCHAR(100),
    etablissement_nom VARCHAR(255),
    classe VARCHAR(50),
    
    -- Effectifs
    effectif_total_population INT NOT NULL,
    effectif_enquete INT NOT NULL,
    
    -- Profil démographique (compteurs)
    nb_garcons INT DEFAULT 0,
    nb_filles INT DEFAULT 0,
    
    -- Tranche d'âge
    nb_moins_13 INT DEFAULT 0,
    nb_13_15 INT DEFAULT 0,
    nb_16_18 INT DEFAULT 0,
    nb_plus_18 INT DEFAULT 0,
    
    -- Niveau d'étude
    nb_seconde INT DEFAULT 0,
    nb_premiere INT DEFAULT 0,
    nb_terminale INT DEFAULT 0,
    
    -- ========================
    -- B. TABAC
    -- ========================
    
    -- Q11: As-tu déjà fumé ou essayé?
    tabac_deja_essaye_oui INT DEFAULT 0,
    tabac_deja_essaye_non INT DEFAULT 0,
    
    -- Q12: Quel âge première fois? (distribution des âges)
    tabac_age_initiation_7_9 INT DEFAULT 0,
    tabac_age_initiation_10_11 INT DEFAULT 0,
    tabac_age_initiation_12_13 INT DEFAULT 0,
    tabac_age_initiation_14_plus INT DEFAULT 0,
    tabac_age_initiation_ns INT DEFAULT 0, -- ne se souvient pas
    
    -- Q13: Au cours des 30 derniers jours, combien de jours fumé?
    tabac_jours_30_0 INT DEFAULT 0,    -- 0 jour
    tabac_jours_30_1_2 INT DEFAULT 0, -- 1-2 jours
    tabac_jours_30_3_5 INT DEFAULT 0, -- 3-5 jours
    tabac_jours_30_6_9 INT DEFAULT 0, -- 6-9 jours
    tabac_jours_30_10_19 INT DEFAULT 0, -- 10-19 jours
    tabac_jours_30_20_29 INT DEFAULT 0, -- 20-29 jours
    tabac_jours_30_30 INT DEFAULT 0,   -- tous les jours
    
    -- Q14: Combien de cigarettes par jour?
    tabac_cigarettes_jour_0 INT DEFAULT 0,
    tabac_cigarettes_jour_1 INT DEFAULT 0,
    tabac_cigarettes_jour_2_5 INT DEFAULT 0,
    tabac_cigarettes_jour_6_10 INT DEFAULT 0,
    tabac_cigarettes_jour_plus_10 INT DEFAULT 0,
    
    -- Q15: Produits de tabac sans fumée (snus, chique, etc.)
    tabac_sans_fumee_oui INT DEFAULT 0,
    tabac_sans_fumee_non INT DEFAULT 0,
    
    -- Q16: Essayé d'arrêter (12 derniers mois)
    sevrage_essaye_oui INT DEFAULT 0,
    sevrage_essaye_non INT DEFAULT 0,
    
    -- Q17: Reçu aide/conseils pour arrêter
    sevrage_aide_recue_oui INT DEFAULT 0,
    sevrage_aide_recue_non INT DEFAULT 0,
    
    -- ========================
    -- C. TABAGISME PASSIF
    -- ========================
    
    -- Q18: Quelqu'un fumé dans maison (7 derniers jours)
    passif_maison_0 INT DEFAULT 0,
    passif_maison_1_2 INT DEFAULT 0,
    passif_maison_3_6 INT DEFAULT 0,
    passif_maison_7 INT DEFAULT 0,
    
    -- Q19: Quelqu'un fumé endroit public fermé
    passif_public_0 INT DEFAULT 0,
    passif_public_1_2 INT DEFAULT 0,
    passif_public_3_6 INT DEFAULT 0,
    passif_public_7 INT DEFAULT 0,
    
    -- Q20: Vu quelqu'un fumer dans l'enceinte de l'école
    ecole_vu_fumer_oui INT DEFAULT 0,
    ecole_vu_fumer_non INT DEFAULT 0,
    
    -- ========================
    -- D. FACTEURS D'EXPOSITION
    -- ========================
    
    -- Q21: Qu'est-ce qui t'a emmené à fumer? (plusieurs réponses possibles)
    motivation_curiosite INT DEFAULT 0,
    motivation_ami INT DEFAULT 0,
    motivation_famille INT DEFAULT 0,
    motifation_stress INT DEFAULT 0,
    motivation_mode INT DEFAULT 0,
    motivation_pub INT DEFAULT 0,
    
    -- ========================
    -- E. ACCÈS AUX PRODUITS
    -- ========================
    
    -- Q22: Refus de vente à cause de l'âge
    achat_refuse_age_oui INT DEFAULT 0,
    achat_refuse_age_non INT DEFAULT 0,
    achat_refuse_age_tente_pas INT DEFAULT 0,
    
    -- Q23: Forme d'achat
    achat_unite_oui INT DEFAULT 0,
    achat_paquet_oui INT DEFAULT 0,
    achat_autre_oui INT DEFAULT 0,
    
    -- ========================
    -- F. MESSAGES ET PRÉVENTION
    -- ========================
    
    -- Q24: Messages anti-tabac vus/entendus
    message_antitabac_oui INT DEFAULT 0,
    message_antitabac_non INT DEFAULT 0,
    
    -- Q25: Mises en garde paquets ont incité à ne pas fumer
    mise_garde_incitation_oui INT DEFAULT 0,
    mise_garde_incitation_non INT DEFAULT 0,
    mise_garde_incitation_ns INT DEFAULT 0,
    
    -- Q26: Enseignement en classe sur danger du tabagisme
    enseignement_danger_oui INT DEFAULT 0,
    enseignement_danger_non INT DEFAULT 0,
    
    -- Q27: Publicité tabac dans points de vente
    pub_point_vente_oui INT DEFAULT 0,
    pub_point_vente_non INT DEFAULT 0,
    
    -- Q28: Représentant tabac offert produit gratuitement
    offre_gratuite_oui INT DEFAULT 0,
    offre_gratuite_non INT DEFAULT 0,
    
    -- ========================
    -- G. CIGARETTE ÉLECTRONIQUE (VAPE)
    -- ========================
    
    -- Q29: Déjà entendu parler
    vape_connaissance_oui INT DEFAULT 0,
    vape_connaissance_non INT DEFAULT 0,
    
    -- Q30: Laquelle utilisée
    vape_type_cigarette INT DEFAULT 0,
    vape_type_shisha INT DEFAULT 0,
    vape_type_autre INT DEFAULT 0,
    
    -- Q31: Déjà utilisé chicha (narghilé)
    chicha_deja_utilise_oui INT DEFAULT 0,
    chicha_deja_utilise_non INT DEFAULT 0,
    
    -- Q32: Fréquence utilisation cigarette électronique
    vape_frequence_jamais INT DEFAULT 0,
    vape_frequence_rarement INT DEFAULT 0,
    vape_frequence_mois INT DEFAULT 0,
    vape_frequence_semaine INT DEFAULT 0,
    vape_frequence_quotidien INT DEFAULT 0,
    
    -- ========================
    -- H. AUTRES SUBSTANCES
    -- ========================
    
    -- Q33: Substance hallucinogène (cannabis, LSD, etc.)
    hallucinogene_oui INT DEFAULT 0,
    hallucinogene_non INT DEFAULT 0,
    hallucinogene_type_cannabis INT DEFAULT 0,
    hallucinogene_type_lsd INT DEFAULT 0,
    hallucinogene_type_autre INT DEFAULT 0,
    
    -- Autres substances spécifiques au contexte
    kobolo_tramadol_oui INT DEFAULT 0,
    kobolo_tramadol_non INT DEFAULT 0,
    
    -- ========================
    -- MÉTHODOLOGIE & VALIDATION
    -- ========================
    type_echantillonnage ENUM('aleatoire_simple', 'stratifie', 'systematique', 'censure') DEFAULT 'aleatoire_simple',
    questionnaire_type ENUM('papier', 'electronique', 'mixte') DEFAULT 'papier',
    nb_questionnaires_distribues INT DEFAULT 0,
    nb_questionnaires_recuperes INT DEFAULT 0,
    taux_reponse DECIMAL(5,2),
    
    -- VALIDATION
    saisi_par INT NOT NULL,
    valide_par INT,
    date_saisie TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_validation DATETIME,
    observations_methodologie TEXT,
    observations_resultats TEXT,
    recommandations TEXT,
    statut ENUM('brouillon', 'soumis', 'valide', 'rejete') DEFAULT 'brouillon',
    
    FOREIGN KEY (campagne_etablissement_id) REFERENCES campagne_etablissements(id) ON DELETE CASCADE,
    FOREIGN KEY (saisi_par) REFERENCES utilisateurs(id),
    FOREIGN KEY (valide_par) REFERENCES utilisateurs(id),
    INDEX idx_statut (statut),
    INDEX idx_date (date_enquete)
);

-- =====================================================
-- 7. PROCÈS-VERBAUX (PV)
-- =====================================================

CREATE TABLE proces_verbaux (
    id INT PRIMARY KEY AUTO_INCREMENT,
    enquete_id INT NOT NULL,
    numero VARCHAR(50) NOT NULL UNIQUE,
    version INT DEFAULT 1,
    date_generation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fichier_pdf VARCHAR(255),
    fichier_word VARCHAR(255),
    statut ENUM('genere', 'telecharge', 'signe', 'archive') DEFAULT 'genere',
    telecharge_par INT,
    date_telechargement DATETIME,
    signe_par VARCHAR(150),
    date_signature DATE,
    created_by INT NOT NULL,
    FOREIGN KEY (enquete_id) REFERENCES enquetes(id) ON DELETE CASCADE,
    FOREIGN KEY (telecharge_par) REFERENCES utilisateurs(id),
    FOREIGN KEY (created_by) REFERENCES utilisateurs(id),
    INDEX idx_numero (numero),
    INDEX idx_enquete (enquete_id)
);

-- =====================================================
-- 8. MODÈLES DE RAPPORTS ET TEMPLATES
-- =====================================================

CREATE TABLE templates_pv (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    type ENUM('etablissement', 'provincial', 'national') DEFAULT 'etablissement',
    contenu_html LONGTEXT NOT NULL,
    header_html TEXT,
    footer_html TEXT,
    css_custom TEXT,
    logo_gauche VARCHAR(255),
    logo_droite VARCHAR(255),
    est_defaut BOOLEAN DEFAULT FALSE,
    actif BOOLEAN DEFAULT TRUE,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES utilisateurs(id)
);

CREATE TABLE textes_recommandations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(50) NOT NULL UNIQUE,
    categorie ENUM('tabac', 'chicha', 'puff', 'vape', 'kobolo', 'cannabis', 'tabagisme_passif', 'general') NOT NULL,
    niveau_risque ENUM('faible', 'modere', 'eleve', 'critique') NOT NULL,
    contenu TEXT NOT NULL,
    ordre_affichage INT DEFAULT 0,
    actif BOOLEAN DEFAULT TRUE
);

-- =====================================================
-- 9. LOGS ET AUDIT
-- =====================================================

CREATE TABLE logs_actions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    utilisateur_id INT,
    action VARCHAR(100) NOT NULL,
    entite_type VARCHAR(50),
    entite_id INT,
    details JSON,
    adresse_ip VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id),
    INDEX idx_utilisateur (utilisateur_id),
    INDEX idx_action (action),
    INDEX idx_date (created_at)
);

-- =====================================================
-- DONNÉES DE TEST / INITIALISATION
-- =====================================================

-- Admin par défaut (mot de passe: admin123)
INSERT INTO provinces (code, nom, region) VALUES
('EST', 'Estuaire', 'Libreville'),
('HOG', 'Haut-Ogooué', 'Franceville'),
('MOG', 'Moyen-Ogooué', 'Lambaréné'),
('NGO', 'Ngounié', 'Mouila'),
('NYA', 'Nyanga', 'Tchibanga'),
('OGO', 'Ogooué-Ivindo', 'Makokou'),
('OGL', 'Ogooué-Lolo', 'Koulamoutou'),
('OGM', 'Ogooué-Maritime', 'Port-Gentil'),
('WOL', 'Woleu-Ntem', 'Oyem');

-- Utilisateur admin par défaut (à changer en prod)
INSERT INTO utilisateurs (email, mot_de_passe, nom, prenom, role_id) VALUES
('admin@anket.gouv', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrateur', 'National', 1);
