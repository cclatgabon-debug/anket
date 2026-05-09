-- ============================================================
-- Table : reponses_hygiene_menstruelle
-- Enquête Nationale de Prévalence de la Précarité Menstruelle
-- ============================================================

CREATE TABLE IF NOT EXISTS `reponses_hygiene_menstruelle` (
  `id`                              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `code`                            VARCHAR(30)  DEFAULT NULL,
  `campagne_etablissement_id`       INT UNSIGNED DEFAULT NULL,
  `date_saisie`                     DATE         DEFAULT NULL,
  `saisi_par`                       INT UNSIGNED DEFAULT NULL,

  -- Identification
  `province_id`                     INT UNSIGNED DEFAULT NULL,
  `ville_id`                        INT UNSIGNED DEFAULT NULL,
  `etablissement_id`                INT UNSIGNED DEFAULT NULL,
  `classe`                          VARCHAR(20)  DEFAULT NULL,
  `tranche_age`                     VARCHAR(20)  DEFAULT NULL,
  `profession_pere`                 VARCHAR(100) DEFAULT NULL,
  `profession_mere`                 VARCHAR(100) DEFAULT NULL,
  `situation_familiale`             VARCHAR(100) DEFAULT NULL,
  `nb_personnes_chambre`            VARCHAR(20)  DEFAULT NULL,

  -- Santé menstruelle — données de base
  `age_premieres_regles`            TINYINT UNSIGNED DEFAULT NULL,
  `situation_handicap`              TINYINT(1)   DEFAULT NULL,
  `situation_handicap_detail`       VARCHAR(200) DEFAULT NULL,

  -- Connaissances
  `connaissance_hygiene_men`        VARCHAR(20)  DEFAULT NULL,  -- oui/non/un_peu
  `connaissance_hygiene_pratiques`  VARCHAR(20)  DEFAULT NULL,  -- oui/non/un_peu
  `methodes_utilisees`              VARCHAR(200) DEFAULT NULL,
  `mode_obtention_serviettes`       VARCHAR(200) DEFAULT NULL,
  `formation_scolaire_hygiene`      VARCHAR(20)  DEFAULT NULL,
  `connaissance_calcul_cycle`       TINYINT(1)   DEFAULT NULL,
  `connaissance_duree_cycle`        VARCHAR(50)  DEFAULT NULL,
  `type_cycle`                      VARCHAR(30)  DEFAULT NULL,
  `connaissance_ovulation`          VARCHAR(100) DEFAULT NULL,
  `connaissance_prochaines_regles`  VARCHAR(100) DEFAULT NULL,

  -- Infrastructure scolaire
  `toilettes_separees_ecole`        TINYINT(1)   DEFAULT NULL,
  `acces_eau_potable_ecole`         TINYINT(1)   DEFAULT NULL,
  `espace_dedie_regles`             TINYINT(1)   DEFAULT NULL,
  `toilette_handicapee`             TINYINT(1)   DEFAULT NULL,

  -- Difficultés
  `difficultes_durant_regles`       VARCHAR(20)  DEFAULT NULL,  -- oui/non/parfois
  `difficulte_non`                  TINYINT(1)   DEFAULT NULL,
  `difficulte_douleurs`             TINYINT(1)   DEFAULT NULL,
  `difficulte_manque_protections`   TINYINT(1)   DEFAULT NULL,
  `difficulte_absence_toilettes`    TINYINT(1)   DEFAULT NULL,

  -- Absentéisme
  `absenteisme_durant_regles`       VARCHAR(20)  DEFAULT NULL,
  `nb_jours_absence_par_regles`     TINYINT UNSIGNED DEFAULT NULL,

  -- Croyances / tabous
  `stereotypes_croyances`           VARCHAR(100) DEFAULT NULL,
  `sensibilisation_sur_regles`      TINYINT(1)   DEFAULT NULL,
  `annee_sensibilisation`           VARCHAR(10)  DEFAULT NULL,
  `interdits_durant_regles`         TINYINT(1)   DEFAULT NULL,
  `interdits_details`               VARCHAR(300) DEFAULT NULL,

  -- Précarité menstruelle
  `absence_protection_manque_argent`  VARCHAR(30) DEFAULT NULL,  -- jamais/parfois/regulierement
  `recours_substitution`              VARCHAR(30) DEFAULT NULL,
  `anxiete_manque_moyens`             VARCHAR(30) DEFAULT NULL,

  -- Métadonnées KoboToolbox
  `kobo_id`                         VARCHAR(30)  DEFAULT NULL,
  `kobo_uuid`                       VARCHAR(100) DEFAULT NULL,
  `kobo_submission_time`            DATETIME     DEFAULT NULL,

  `created_at`                      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

  INDEX `idx_province`  (`province_id`),
  INDEX `idx_ville`     (`ville_id`),
  INDEX `idx_etab`      (`etablissement_id`),
  INDEX `idx_campagne`  (`campagne_etablissement_id`),
  INDEX `idx_date`      (`date_saisie`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
