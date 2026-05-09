-- =====================================================
-- Structure de la table pour le questionnaire tabagisme
-- 9 sections thématiques avec logique conditionnelle
-- =====================================================

CREATE TABLE IF NOT EXISTS questionnaires_tabac (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    
    -- Lien vers campagne et établissement
    campagne_etablissement_id INT NOT NULL,
    
    -- MÉTADONNÉES (Identification)
    meta_niveau VARCHAR(20) NOT NULL,
    meta_age INT NOT NULL,
    meta_sexe ENUM('M', 'F') NOT NULL,
    meta_statut ENUM('nouveau', 'redoublant') NOT NULL,
    meta_foyer ENUM('papa_maman', 'papa', 'maman', 'tuteur') NOT NULL,
    meta_prof_pere VARCHAR(100),
    meta_prof_mere VARCHAR(100),
    meta_quartier VARCHAR(100) NOT NULL,
    
    -- I. PRÉVALENCE DU TABAGISME
    q1 TINYINT(1) DEFAULT NULL COMMENT 'Expérimenté cigarette (1=oui, 0=non)',
    q2_age INT DEFAULT NULL COMMENT 'Âge première bouffée',
    q3 VARCHAR(20) DEFAULT NULL COMMENT 'Jours fumés 30 derniers jours',
    q4 VARCHAR(20) DEFAULT NULL COMMENT 'Cigarettes par jour',
    
    -- II. SEVRAGE
    q5 TINYINT(1) DEFAULT NULL COMMENT 'Tentative arrêt',
    q6_ami TINYINT(1) DEFAULT 0,
    q6_famille TINYINT(1) DEFAULT 0,
    q6_prof TINYINT(1) DEFAULT 0,
    q6_medecin TINYINT(1) DEFAULT 0,
    q6_aucun TINYINT(1) DEFAULT 0,
    
    -- III. TABAGISME PASSIF
    q7 TINYINT(1) DEFAULT NULL COMMENT 'Exposition domicile',
    q8 TINYINT(1) DEFAULT NULL COMMENT 'Exposition lieux publics',
    q9 TINYINT(1) DEFAULT NULL COMMENT 'Exposition école',
    
    -- IV. CAUSES ET FACTEURS DÉCLENCHEURS
    q10_curiosite TINYINT(1) DEFAULT 0,
    q10_ami TINYINT(1) DEFAULT 0,
    q10_famille TINYINT(1) DEFAULT 0,
    q10_stress TINYINT(1) DEFAULT 0,
    q10_influence TINYINT(1) DEFAULT 0,
    q10_publicite TINYINT(1) DEFAULT 0,
    q10_confiance TINYINT(1) DEFAULT 0,
    q10_autre TINYINT(1) DEFAULT 0,
    
    -- V. ACCÈS AU TABAC
    q11 TINYINT(1) DEFAULT NULL COMMENT 'Peut acheter à cet âge',
    q11_facile TINYINT(1) DEFAULT 0 COMMENT 'Facilement',
    q12_unite TINYINT(1) DEFAULT 0,
    q12_paquet TINYINT(1) DEFAULT 0,
    q12_cartouche TINYINT(1) DEFAULT 0,
    q12_scheffer TINYINT(1) DEFAULT 0,
    q12_autre TINYINT(1) DEFAULT 0,
    
    -- VI. INFORMATION ET PERCEPTION DES RISQUES
    q13 TINYINT(1) DEFAULT NULL COMMENT 'Messages médias',
    q14 TINYINT(1) DEFAULT NULL COMMENT 'Messages incitatifs',
    q15 TINYINT(1) DEFAULT NULL COMMENT 'Cours école',
    q16 TINYINT(1) DEFAULT NULL COMMENT 'Cours aidants',
    q17 TINYINT(1) DEFAULT NULL COMMENT 'Fumer dangereux',
    
    -- VII. PUBLICITÉ ET PROMOTION
    q18 TINYINT(1) DEFAULT NULL COMMENT 'Publicités vues',
    q18b TINYINT(1) DEFAULT NULL COMMENT 'Offert gratuitement',
    
    -- VIII. NOUVEAUX PRODUITS (Cigarette électronique)
    q19 TINYINT(1) DEFAULT NULL COMMENT 'Entendu parler',
    q20 TINYINT(1) DEFAULT NULL COMMENT 'Déjà utilisé',
    q20_vape TINYINT(1) DEFAULT 0,
    q20_puff TINYINT(1) DEFAULT 0,
    q20_chicha TINYINT(1) DEFAULT 0,
    q20_autre TINYINT(1) DEFAULT 0,
    
    -- IX. CONSOMMATION D'AUTRES SUBSTANCES
    q21 TINYINT(1) DEFAULT NULL COMMENT 'Produits hallucinogènes',
    q21_kobolo TINYINT(1) DEFAULT 0 COMMENT 'Kobolo (Tramadol)',
    q21_cannabis TINYINT(1) DEFAULT 0 COMMENT 'Cannabis/Champa',
    q21_sirop TINYINT(1) DEFAULT 0 COMMENT 'Sirop codéiné',
    q21_mdma TINYINT(1) DEFAULT 0 COMMENT 'Ecstasy/MDMA',
    q21_cocaine TINYINT(1) DEFAULT 0 COMMENT 'Cocaïne',
    q21_alcool TINYINT(1) DEFAULT 0 COMMENT 'Alcool fort',
    q21_solvant TINYINT(1) DEFAULT 0 COMMENT 'Colle/Solvants',
    q21_autre TINYINT(1) DEFAULT 0,
    
    -- Suivi
    saisi_par INT NOT NULL,
    date_enquete DATE NOT NULL,
    statut ENUM('brouillon', 'soumis', 'valide') DEFAULT 'soumis',
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (campagne_etablissement_id) REFERENCES campagne_etablissements(id) ON DELETE CASCADE,
    FOREIGN KEY (saisi_par) REFERENCES utilisateurs(id),
    INDEX idx_campagne_etablissement (campagne_etablissement_id),
    INDEX idx_code (code),
    INDEX idx_date (date_enquete),
    INDEX idx_sexe (meta_sexe),
    INDEX idx_age (meta_age)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table pour les réponses détaillées si besoin d'extension
CREATE TABLE IF NOT EXISTS questionnaire_tabac_reponses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    questionnaire_id INT NOT NULL,
    question_id VARCHAR(10) NOT NULL,
    reponse_texte TEXT,
    reponse_valeur INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (questionnaire_id) REFERENCES questionnaires_tabac(id) ON DELETE CASCADE,
    INDEX idx_questionnaire (questionnaire_id),
    INDEX idx_question (question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Log de création
SELECT 'Table questionnaires_tabac creee avec succes' as status;
