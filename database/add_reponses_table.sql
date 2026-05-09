-- ============================================================
-- Table des réponses individuelles d'élèves par questionnaire
-- Supporte 300 000+ réponses par campagne
-- ============================================================

CREATE TABLE IF NOT EXISTS `reponses_eleves` (
    `id`                        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `enquete_id`                INT(11) NOT NULL,
    `campagne_etablissement_id` INT(11) NOT NULL,
    `numero_questionnaire`      VARCHAR(20) DEFAULT NULL,
    -- Données démographiques
    `sexe`                      ENUM('M','F') DEFAULT NULL,
    `age`                       TINYINT UNSIGNED DEFAULT NULL,
    `classe`                    ENUM('6eme','5eme','4eme','3eme','2nde','1ere','Tle','autre') DEFAULT NULL,
    -- Tabac
    `tabac_experimente`         TINYINT(1) DEFAULT 0,
    `tabac_fumeur_actif`        TINYINT(1) DEFAULT 0,
    `tabac_age_initiation`      TINYINT UNSIGNED DEFAULT NULL,
    -- Chicha
    `chicha_experimente`        TINYINT(1) DEFAULT 0,
    `chicha_fumeur_actif`       TINYINT(1) DEFAULT 0,
    -- Puff / vape
    `puff_experimente`          TINYINT(1) DEFAULT 0,
    `puff_fumeur_actif`         TINYINT(1) DEFAULT 0,
    `vape_experimente`          TINYINT(1) DEFAULT 0,
    `vape_fumeur_actif`         TINYINT(1) DEFAULT 0,
    -- Kobolo / cannabis
    `kobolo_experimente`        TINYINT(1) DEFAULT 0,
    `kobolo_consommateur_actif` TINYINT(1) DEFAULT 0,
    `cannabis_experimente`      TINYINT(1) DEFAULT 0,
    `cannabis_consommateur_actif` TINYINT(1) DEFAULT 0,
    -- Tabagisme passif
    `tabagisme_passif_expose`   TINYINT(1) DEFAULT 0,
    -- Métadonnées
    `date_saisie`               TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_enquete_id`        (`enquete_id`),
    KEY `idx_campagne_etab`     (`campagne_etablissement_id`),
    KEY `idx_sexe_classe`       (`sexe`, `classe`),
    CONSTRAINT `fk_reponse_enquete`
        FOREIGN KEY (`enquete_id`) REFERENCES `enquetes` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_reponse_ce`
        FOREIGN KEY (`campagne_etablissement_id`) REFERENCES `campagne_etablissements` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  ROW_FORMAT=COMPRESSED;

-- Passage de enquetes.id en BIGINT si nécessaire à l'avenir (optionnel maintenant)
-- ALTER TABLE enquetes MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT;
