-- =====================================================
-- Migration vers le questionnaire GYTS standardisé
-- A exécuter sur une base existante avec ancienne structure
-- =====================================================

-- Supprimer l'ancienne table et créer la nouvelle
DROP TABLE IF EXISTS enquetes;

CREATE TABLE enquetes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(20) NOT NULL UNIQUE,
    campagne_etablissement_id INT NOT NULL,
    date_enquete DATE NOT NULL,
    
    -- A. CONTEXTE / PROFIL
    zone ENUM('urbaine', 'rurale') DEFAULT 'urbaine',
    localite VARCHAR(100),
    etablissement_nom VARCHAR(255),
    classe VARCHAR(50),
    
    effectif_total_population INT NOT NULL,
    effectif_enquete INT NOT NULL,
    
    nb_garcons INT DEFAULT 0,
    nb_filles INT DEFAULT 0,
    
    nb_moins_13 INT DEFAULT 0,
    nb_13_15 INT DEFAULT 0,
    nb_16_18 INT DEFAULT 0,
    nb_plus_18 INT DEFAULT 0,
    
    nb_seconde INT DEFAULT 0,
    nb_premiere INT DEFAULT 0,
    nb_terminale INT DEFAULT 0,
    
    -- B. TABAC (Questions 11-17)
    tabac_deja_essaye_oui INT DEFAULT 0,
    tabac_deja_essaye_non INT DEFAULT 0,
    
    tabac_age_initiation_7_9 INT DEFAULT 0,
    tabac_age_initiation_10_11 INT DEFAULT 0,
    tabac_age_initiation_12_13 INT DEFAULT 0,
    tabac_age_initiation_14_plus INT DEFAULT 0,
    tabac_age_initiation_ns INT DEFAULT 0,
    
    tabac_jours_30_0 INT DEFAULT 0,
    tabac_jours_30_1_2 INT DEFAULT 0,
    tabac_jours_30_3_5 INT DEFAULT 0,
    tabac_jours_30_6_9 INT DEFAULT 0,
    tabac_jours_30_10_19 INT DEFAULT 0,
    tabac_jours_30_20_29 INT DEFAULT 0,
    tabac_jours_30_30 INT DEFAULT 0,
    
    tabac_cigarettes_jour_0 INT DEFAULT 0,
    tabac_cigarettes_jour_1 INT DEFAULT 0,
    tabac_cigarettes_jour_2_5 INT DEFAULT 0,
    tabac_cigarettes_jour_6_10 INT DEFAULT 0,
    tabac_cigarettes_jour_plus_10 INT DEFAULT 0,
    
    tabac_sans_fumee_oui INT DEFAULT 0,
    tabac_sans_fumee_non INT DEFAULT 0,
    
    sevrage_essaye_oui INT DEFAULT 0,
    sevrage_essaye_non INT DEFAULT 0,
    
    sevrage_aide_recue_oui INT DEFAULT 0,
    sevrage_aide_recue_non INT DEFAULT 0,
    
    -- C. TABAGISME PASSIF (Q18-20)
    passif_maison_0 INT DEFAULT 0,
    passif_maison_1_2 INT DEFAULT 0,
    passif_maison_3_6 INT DEFAULT 0,
    passif_maison_7 INT DEFAULT 0,
    
    passif_public_0 INT DEFAULT 0,
    passif_public_1_2 INT DEFAULT 0,
    passif_public_3_6 INT DEFAULT 0,
    passif_public_7 INT DEFAULT 0,
    
    ecole_vu_fumer_oui INT DEFAULT 0,
    ecole_vu_fumer_non INT DEFAULT 0,
    
    -- D. MOTIVATIONS (Q21)
    motivation_curiosite INT DEFAULT 0,
    motivation_ami INT DEFAULT 0,
    motivation_famille INT DEFAULT 0,
    motifation_stress INT DEFAULT 0,
    motivation_mode INT DEFAULT 0,
    motivation_pub INT DEFAULT 0,
    
    -- E. ACCÈS PRODUITS (Q22-23)
    achat_refuse_age_oui INT DEFAULT 0,
    achat_refuse_age_non INT DEFAULT 0,
    achat_refuse_age_tente_pas INT DEFAULT 0,
    
    achat_unite_oui INT DEFAULT 0,
    achat_paquet_oui INT DEFAULT 0,
    achat_autre_oui INT DEFAULT 0,
    
    -- F. MESSAGES (Q24-28)
    message_antitabac_oui INT DEFAULT 0,
    message_antitabac_non INT DEFAULT 0,
    
    mise_garde_incitation_oui INT DEFAULT 0,
    mise_garde_incitation_non INT DEFAULT 0,
    mise_garde_incitation_ns INT DEFAULT 0,
    
    enseignement_danger_oui INT DEFAULT 0,
    enseignement_danger_non INT DEFAULT 0,
    
    pub_point_vente_oui INT DEFAULT 0,
    pub_point_vente_non INT DEFAULT 0,
    
    offre_gratuite_oui INT DEFAULT 0,
    offre_gratuite_non INT DEFAULT 0,
    
    -- G. VAPE/CHICHA (Q29-32)
    vape_connaissance_oui INT DEFAULT 0,
    vape_connaissance_non INT DEFAULT 0,
    
    vape_type_cigarette INT DEFAULT 0,
    vape_type_shisha INT DEFAULT 0,
    vape_type_autre INT DEFAULT 0,
    
    chicha_deja_utilise_oui INT DEFAULT 0,
    chicha_deja_utilise_non INT DEFAULT 0,
    
    vape_frequence_jamais INT DEFAULT 0,
    vape_frequence_rarement INT DEFAULT 0,
    vape_frequence_mois INT DEFAULT 0,
    vape_frequence_semaine INT DEFAULT 0,
    vape_frequence_quotidien INT DEFAULT 0,
    
    -- H. SUBSTANCES (Q33)
    hallucinogene_oui INT DEFAULT 0,
    hallucinogene_non INT DEFAULT 0,
    hallucinogene_type_cannabis INT DEFAULT 0,
    hallucinogene_type_lsd INT DEFAULT 0,
    hallucinogene_type_autre INT DEFAULT 0,
    
    kobolo_tramadol_oui INT DEFAULT 0,
    kobolo_tramadol_non INT DEFAULT 0,
    
    -- MÉTHODOLOGIE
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
