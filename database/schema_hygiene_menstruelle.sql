-- =====================================================
-- Table pour les enquêtes Hygiène Menstruelle
-- =====================================================

CREATE TABLE IF NOT EXISTS enquetes_hygiene (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    
    -- Lien vers campagne et établissement
    campagne_etablissement_id INT NOT NULL,
    
    -- Informations générales
    date_enquete DATE NOT NULL,
    saisi_par INT NOT NULL,
    zone ENUM('urbaine', 'rurale') DEFAULT 'urbaine',
    localite VARCHAR(100),
    classe VARCHAR(50),
    
    -- Effectifs
    effectif_enquete INT NOT NULL DEFAULT 0,
    effectif_total_population INT DEFAULT 0,
    nb_garcons INT DEFAULT 0,
    nb_filles INT DEFAULT 0,
    nb_moins_13 INT DEFAULT 0,
    nb_13_15 INT DEFAULT 0,
    nb_16_18 INT DEFAULT 0,
    nb_plus_18 INT DEFAULT 0,
    
    -- SECTION A: MENARCHE (Premières règles)
    hm_menarche_oui INT DEFAULT 0,
    hm_menarche_non INT DEFAULT 0,
    hm_age_menarche_moins_10 INT DEFAULT 0,
    hm_age_menarche_10_11 INT DEFAULT 0,
    hm_age_menarche_12_13 INT DEFAULT 0,
    hm_age_menarche_14_15 INT DEFAULT 0,
    hm_age_menarche_plus_15 INT DEFAULT 0,
    hm_age_menarche_ns INT DEFAULT 0,
    
    -- SECTION B: CONNAISSANCES
    hm_connait_protege_slip INT DEFAULT 0,
    hm_connait_serviette_jettable INT DEFAULT 0,
    hm_connait_serviette_lavable INT DEFAULT 0,
    hm_connait_cup INT DEFAULT 0,
    hm_connait_tampon INT DEFAULT 0,
    hm_connait_autre INT DEFAULT 0,
    
    -- SECTION C: UTILISATION ACTUELLE
    hm_utilise_oui INT DEFAULT 0,
    hm_utilise_non INT DEFAULT 0,
    hm_protege_slip INT DEFAULT 0,
    hm_serviette_jettable INT DEFAULT 0,
    hm_serviette_lavable INT DEFAULT 0,
    hm_cup INT DEFAULT 0,
    hm_tampon INT DEFAULT 0,
    hm_chiffon INT DEFAULT 0,
    hm_coton INT DEFAULT 0,
    hm_autre_materiel INT DEFAULT 0,
    
    -- SECTION D: ACCÈS ET DISponibilitÉ
    hm_acces_facile INT DEFAULT 0,
    hm_acces_difficile INT DEFAULT 0,
    hm_acces_trop_cher INT DEFAULT 0,
    hm_acces_manque_info INT DEFAULT 0,
    hm_acces_pas_besoin INT DEFAULT 0,
    hm_achat_pharmacie INT DEFAULT 0,
    hm_achat_supermarche INT DEFAULT 0,
    hm_achat_boutique INT DEFAULT 0,
    hm_achat_ecole INT DEFAULT 0,
    hm_achat_autre INT DEFAULT 0,
    
    -- SECTION E: GESTION À L'ÉCOLE
    hm_toilettes_adaptees_oui INT DEFAULT 0,
    hm_toilettes_adaptees_non INT DEFAULT 0,
    hm_eau_disponible_oui INT DEFAULT 0,
    hm_eau_disponible_non INT DEFAULT 0,
    hm_poubelles_oui INT DEFAULT 0,
    hm_poubelles_non INT DEFAULT 0,
    hm_savons_oui INT DEFAULT 0,
    hm_savons_non INT DEFAULT 0,
    hm_serviettes_stock_oui INT DEFAULT 0,
    hm_serviettes_stock_non INT DEFAULT 0,
    hm_absence_regles_oui INT DEFAULT 0,
    hm_absence_regles_non INT DEFAULT 0,
    
    -- SECTION F: IMPACT SUR LA SCOLARITÉ
    hm_manque_cours_oui INT DEFAULT 0,
    hm_manque_cours_non INT DEFAULT 0,
    hm_concentration_mal INT DEFAULT 0,
    hm_concentration_bien INT DEFAULT 0,
    hm_participation_mal INT DEFAULT 0,
    hm_participation_bien INT DEFAULT 0,
    hm_sport_abstention_oui INT DEFAULT 0,
    hm_sport_abstention_non INT DEFAULT 0,
    
    -- SECTION G: SOUTIEN ET INFORMATION
    hm_info_parents_oui INT DEFAULT 0,
    hm_info_parents_non INT DEFAULT 0,
    hm_info_medecin_oui INT DEFAULT 0,
    hm_info_medecin_non INT DEFAULT 0,
    hm_info_prof_oui INT DEFAULT 0,
    hm_info_prof_non INT DEFAULT 0,
    hm_info_amis_oui INT DEFAULT 0,
    hm_info_amis_non INT DEFAULT 0,
    hm_info_internet_oui INT DEFAULT 0,
    hm_info_internet_non INT DEFAULT 0,
    hm_verification_medical_oui INT DEFAULT 0,
    hm_verification_medical_non INT DEFAULT 0,
    
    -- SECTION H: PROBLÈMES DE SANTÉ
    hm_douleurs_oui INT DEFAULT 0,
    hm_douleurs_non INT DEFAULT 0,
    hm_douleurs_impact_oui INT DEFAULT 0,
    hm_douleurs_impact_non INT DEFAULT 0,
    hm_medicaments_oui INT DEFAULT 0,
    hm_medicaments_non INT DEFAULT 0,
    hm_infections_oui INT DEFAULT 0,
    hm_infections_non INT DEFAULT 0,
    hm_consultation_oui INT DEFAULT 0,
    hm_consultation_non INT DEFAULT 0,
    
    -- SECTION I: TABOU ET DISCRIMINATION
    hm_tabou_parler_oui INT DEFAULT 0,
    hm_tabou_parler_non INT DEFAULT 0,
    hm_embarras_oui INT DEFAULT 0,
    hm_embarras_non INT DEFAULT 0,
    hm_moqueries_oui INT DEFAULT 0,
    hm_moqueries_non INT DEFAULT 0,
    hm_exclusion_oui INT DEFAULT 0,
    hm_exclusion_non INT DEFAULT 0,
    hm_besoin_education_oui INT DEFAULT 0,
    hm_besoin_education_non INT DEFAULT 0,
    
    -- Méthodologie
    type_echantillonnage VARCHAR(50) DEFAULT 'aleatoire_simple',
    observations_methodologie TEXT,
    
    -- Statut et timestamps
    statut ENUM('brouillon', 'soumis', 'valide', 'rejete') DEFAULT 'soumis',
    valide_par INT,
    date_validation DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (campagne_etablissement_id) REFERENCES campagne_etablissements(id) ON DELETE CASCADE,
    FOREIGN KEY (saisi_par) REFERENCES utilisateurs(id),
    FOREIGN KEY (valide_par) REFERENCES utilisateurs(id),
    INDEX idx_campagne_etablissement (campagne_etablissement_id),
    INDEX idx_code (code),
    INDEX idx_date (date_enquete)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Log de création
SELECT 'Table enquetes_hygiene creee avec succes' as status;
