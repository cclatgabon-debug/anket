-- =====================================================
-- SCRIPT D'INSTALLATION COMPLET - ANKET
-- Crée toutes les tables manquantes d'un seul coup
-- =====================================================

-- =====================================================
-- 1. Table questionnaires_tabac
-- =====================================================
CREATE TABLE IF NOT EXISTS questionnaires_tabac (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE COMMENT 'Code unique QTAB-YYYY-NNNN',
    date_enquete DATE NOT NULL,
    saisi_par INT NOT NULL,
    statut ENUM('soumis', 'valide', 'rejete') DEFAULT 'soumis',
    campagne_etablissement_id INT NOT NULL,
    meta_niveau VARCHAR(50) DEFAULT NULL,
    meta_age INT DEFAULT NULL,
    meta_sexe CHAR(1) DEFAULT NULL COMMENT 'M ou F',
    meta_foyer ENUM('pere', 'mere', 'tuteur', 'autre') DEFAULT NULL,
    meta_quartier VARCHAR(100) DEFAULT NULL,
    q1 TINYINT(1) DEFAULT NULL COMMENT 'A déjà essayé de fumer',
    q2_age INT DEFAULT NULL COMMENT 'Âge première cigarette',
    q3 VARCHAR(10) DEFAULT NULL COMMENT 'Fréquence actuelle (q3_0 à q3_6)',
    q4 INT DEFAULT NULL COMMENT 'Cigarettes par jour',
    q5 TINYINT(1) DEFAULT NULL COMMENT 'A essayé d arrêter',
    q6 VARCHAR(50) DEFAULT NULL COMMENT 'Produit utilisé pour arrêter',
    q7 TINYINT(1) DEFAULT NULL COMMENT 'Exposition domicile',
    q8 TINYINT(1) DEFAULT NULL COMMENT 'Exposition lieux publics',
    q9 TINYINT(1) DEFAULT NULL COMMENT 'Exposition école',
    q10_curiosite TINYINT(1) DEFAULT 0,
    q10_ami TINYINT(1) DEFAULT 0,
    q10_famille TINYINT(1) DEFAULT 0,
    q10_stress TINYINT(1) DEFAULT 0,
    q11 TINYINT(1) DEFAULT NULL COMMENT 'Acheter seul cigarettes',
    q12 TINYINT(1) DEFAULT NULL COMMENT 'Refusé vente cigarettes',
    q13 TINYINT(1) DEFAULT NULL COMMENT 'Vu publicité tabac média',
    q14 TINYINT(1) DEFAULT NULL COMMENT 'Vu publicité internet',
    q15 TINYINT(1) DEFAULT NULL COMMENT 'Cours dangers tabac',
    q16 TINYINT(1) DEFAULT NULL COMMENT 'Discussion tabac école',
    q17 TINYINT(1) DEFAULT NULL COMMENT 'Tabac dangereux pour santé',
    q18 TINYINT(1) DEFAULT NULL COMMENT 'Publicité tabac influence',
    q19 TINYINT(1) DEFAULT NULL COMMENT 'A essayé cigarette électronique',
    q20 TINYINT(1) DEFAULT NULL COMMENT 'Utilise e-cigarette actuellement',
    q21 VARCHAR(255) DEFAULT NULL COMMENT 'Autres substances (JSON)',
    q22 TEXT DEFAULT NULL COMMENT 'Suggestions commentaires',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_code (code),
    INDEX idx_date (date_enquete),
    INDEX idx_statut (statut),
    INDEX idx_campagne_etab (campagne_etablissement_id),
    INDEX idx_saisi_par (saisi_par),
    INDEX idx_age (meta_age),
    INDEX idx_sexe (meta_sexe),
    FOREIGN KEY (saisi_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
    FOREIGN KEY (campagne_etablissement_id) REFERENCES campagne_etablissements(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Questionnaires tabagisme GYTS';

-- =====================================================
-- 2. Table notifications
-- =====================================================
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL COMMENT 'Destinataire',
    type ENUM('nouvelle_enquete', 'validation', 'alerte', 'info') NOT NULL DEFAULT 'info',
    titre VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    lien VARCHAR(500) DEFAULT NULL,
    lue TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_utilisateur (utilisateur_id),
    INDEX idx_lue (lue),
    INDEX idx_created (created_at),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Notifications utilisateurs';

-- =====================================================
-- 3. Table enquetes_hygiene_menstruelle
-- =====================================================
CREATE TABLE IF NOT EXISTS enquetes_hygiene_menstruelle (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE COMMENT 'Code HYG-YYYY-NNNN',
    date_enquete DATE NOT NULL,
    saisi_par INT NOT NULL,
    statut ENUM('soumis', 'valide', 'rejete') DEFAULT 'soumis',
    campagne_etablissement_id INT NOT NULL,
    meta_niveau VARCHAR(50) DEFAULT NULL,
    meta_age INT DEFAULT NULL,
    meta_sexe CHAR(1) DEFAULT 'F',
    -- Section 1: Accès aux serviettes (Q1-Q5)
    q1_disponibilite ENUM('oui', 'non', 'parfois') DEFAULT NULL,
    q2_quantite INT DEFAULT NULL,
    q3_qualite ENUM('bonne', 'moyenne', 'mauvaise') DEFAULT NULL,
    q4_type_fourniture ENUM('ecole', 'parents', 'achat', 'ong', 'autre') DEFAULT NULL,
    q5_prix DECIMAL(10,2) DEFAULT NULL,
    -- Section 2: Toilettes (Q6-Q10)
    q6_nombre_toilettes INT DEFAULT NULL,
    q7_etat ENUM('bon', 'moyen', 'mauvais') DEFAULT NULL,
    q8_poubelles TINYINT(1) DEFAULT NULL,
    q9_eau TINYINT(1) DEFAULT NULL,
    q10_savon TINYINT(1) DEFAULT NULL,
    -- Section 3: Informations (Q11-Q15)
    q11_info_dispensees TINYINT(1) DEFAULT NULL,
    q12_frequence ENUM('mensuelle', 'trimestrielle', 'annuelle', 'jamais') DEFAULT NULL,
    q13_personne ENUM('infirmiere', 'professeur', 'agent_sante', 'referente') DEFAULT NULL,
    q14_sujets TEXT DEFAULT NULL,
    q15_documents TINYINT(1) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_code (code),
    INDEX idx_date (date_enquete),
    INDEX idx_statut (statut),
    INDEX idx_campagne_etab (campagne_etablissement_id),
    FOREIGN KEY (saisi_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
    FOREIGN KEY (campagne_etablissement_id) REFERENCES campagne_etablissements(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Enquêtes hygiène menstruelle';

-- =====================================================
-- 4. Table logs_systeme (si inexistante)
-- =====================================================
CREATE TABLE IF NOT EXISTS logs_systeme (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT DEFAULT NULL,
    action VARCHAR(50) NOT NULL,
    cible_id INT DEFAULT NULL,
    cible_type VARCHAR(50) DEFAULT NULL,
    details JSON DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_action (action),
    INDEX idx_utilisateur (utilisateur_id),
    INDEX idx_cible (cible_type, cible_id),
    INDEX idx_created (created_at),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Logs système';

-- =====================================================
-- MESSAGE DE CONFIRMATION
-- =====================================================
SELECT 
    'Installation complète terminée' AS resultat,
    'Tables créées:' AS detail,
    '- questionnaires_tabac' AS t1,
    '- notifications' AS t2,
    '- enquetes_hygiene_menstruelle' AS t3,
    '- logs_systeme' AS t4;
