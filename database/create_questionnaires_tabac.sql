-- =====================================================
-- Création de la table questionnaires_tabac
-- =====================================================

CREATE TABLE IF NOT EXISTS questionnaires_tabac (
    id INT AUTO_INCREMENT PRIMARY KEY,
    
    -- Métadonnées
    code VARCHAR(20) NOT NULL UNIQUE COMMENT 'Code unique QTAB-YYYY-NNNN',
    date_enquete DATE NOT NULL,
    saisi_par INT NOT NULL,
    statut ENUM('soumis', 'valide', 'rejete') DEFAULT 'soumis',
    
    -- Association campagne-établissement
    campagne_etablissement_id INT NOT NULL,
    
    -- Métadonnées de l'individu
    meta_niveau VARCHAR(50) DEFAULT NULL,
    meta_age INT DEFAULT NULL,
    meta_sexe CHAR(1) DEFAULT NULL COMMENT 'M ou F',
    meta_foyer ENUM('pere', 'mere', 'tuteur', 'autre') DEFAULT NULL,
    meta_quartier VARCHAR(100) DEFAULT NULL,
    
    -- SECTION 1: Prévalence et attitudes (Q1-Q3)
    q1 TINYINT(1) DEFAULT NULL COMMENT 'A déjà essayé de fumer',
    q2_age INT DEFAULT NULL COMMENT 'Âge première cigarette',
    q3 VARCHAR(10) DEFAULT NULL COMMENT 'Fréquence actuelle (q3_0 à q3_6)',
    
    -- SECTION 2: Consommation actuelle (Q4-Q6)
    q4 INT DEFAULT NULL COMMENT 'Cigarettes par jour',
    q5 TINYINT(1) DEFAULT NULL COMMENT 'A essayé d arrêter',
    q6 VARCHAR(50) DEFAULT NULL COMMENT 'Produit utilisé pour arrêter',
    
    -- SECTION 3: Tabagisme passif (Q7-Q9)
    q7 TINYINT(1) DEFAULT NULL COMMENT 'Exposition domicile',
    q8 TINYINT(1) DEFAULT NULL COMMENT 'Exposition lieux publics',
    q9 TINYINT(1) DEFAULT NULL COMMENT 'Exposition école',
    
    -- SECTION 4: Déterminants (Q10-Q12)
    q10_curiosite TINYINT(1) DEFAULT 0,
    q10_ami TINYINT(1) DEFAULT 0,
    q10_famille TINYINT(1) DEFAULT 0,
    q10_stress TINYINT(1) DEFAULT 0,
    q11 TINYINT(1) DEFAULT NULL COMMENT 'Acheter seul cigarettes',
    q12 TINYINT(1) DEFAULT NULL COMMENT 'Refusé vente cigarettes',
    
    -- SECTION 5: Accessibilité (Q13-Q14)
    q13 TINYINT(1) DEFAULT NULL COMMENT 'Vu publicité tabac média',
    q14 TINYINT(1) DEFAULT NULL COMMENT 'Vu publicité internet',
    
    -- SECTION 6: Cessation (Q15-Q16)
    q15 TINYINT(1) DEFAULT NULL COMMENT 'Cours dangers tabac',
    q16 TINYINT(1) DEFAULT NULL COMMENT 'Discussion tabac école',
    
    -- SECTION 7: Connaissances et croyances (Q17-Q18)
    q17 TINYINT(1) DEFAULT NULL COMMENT 'Tabac dangereux pour santé',
    q18 TINYINT(1) DEFAULT NULL COMMENT 'Publicité tabac influence',
    
    -- SECTION 8: Alternative (Q19-Q20)
    q19 TINYINT(1) DEFAULT NULL COMMENT 'A essayé cigarette électronique',
    q20 TINYINT(1) DEFAULT NULL COMMENT 'Utilise e-cigarette actuellement',
    
    -- SECTION 9: Substances (Q21-Q22)
    q21 VARCHAR(255) DEFAULT NULL COMMENT 'Autres substances (JSON)',
    q22 TEXT DEFAULT NULL COMMENT 'Suggestions commentaires',
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Index pour performance
    INDEX idx_code (code),
    INDEX idx_date (date_enquete),
    INDEX idx_statut (statut),
    INDEX idx_campagne_etab (campagne_etablissement_id),
    INDEX idx_saisi_par (saisi_par),
    INDEX idx_age (meta_age),
    INDEX idx_sexe (meta_sexe),
    
    -- Clés étrangères
    FOREIGN KEY (saisi_par) REFERENCES utilisateurs(id) ON DELETE RESTRICT,
    FOREIGN KEY (campagne_etablissement_id) REFERENCES campagne_etablissements(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Questionnaires tabagisme GYTS';

-- Message de confirmation
SELECT 'Table questionnaires_tabac créée avec succès' AS message;
