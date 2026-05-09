-- ============================================================
-- IMPORT MASSE : Réponses individuelles d'élèves
-- Génère 300 000 lignes via procédure stockée
-- Chaque INSERT insère 100 000 lignes → 3 exécutions
-- Pré-requis : table reponses_eleves existante,
--              campagne_etablissement_id valides dans campagne_etablissements
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET UNIQUE_CHECKS     = 0;
SET SQL_MODE          = '';
SET autocommit        = 0;

-- ============================================================
-- PROCÉDURE DE GÉNÉRATION
-- ============================================================
DROP PROCEDURE IF EXISTS generer_reponses;

DELIMITER $$

CREATE PROCEDURE generer_reponses(
    IN p_enquete_id            INT,
    IN p_campagne_etab_id      INT,
    IN p_debut                 BIGINT,
    IN p_fin                   BIGINT
)
BEGIN
    DECLARE i BIGINT DEFAULT p_debut;

    WHILE i <= p_fin DO
        INSERT INTO reponses_eleves
            (enquete_id, campagne_etablissement_id, numero_questionnaire,
             sexe, age, classe,
             tabac_experimente, tabac_fumeur_actif, tabac_age_initiation,
             chicha_experimente, chicha_fumeur_actif,
             puff_experimente,   puff_fumeur_actif,
             vape_experimente,   vape_fumeur_actif,
             kobolo_experimente, kobolo_consommateur_actif,
             cannabis_experimente, cannabis_consommateur_actif,
             tabagisme_passif_expose)
        VALUES
            (p_enquete_id,
             p_campagne_etab_id,
             CONCAT('Q', LPAD(i, 7, '0')),
             -- sexe : alternance M/F
             IF(i % 2 = 0, 'M', 'F'),
             -- age : 13-18 ans cyclique
             13 + (i % 6),
             -- classe : cycle sur 7 valeurs
             ELT(1 + (i % 7), '6eme','5eme','4eme','3eme','2nde','1ere','Tle'),
             -- tabac_experimente ~20%
             IF(i % 5  = 0, 1, 0),
             -- tabac_fumeur_actif ~10%
             IF(i % 10 = 0, 1, 0),
             -- tabac_age_initiation (si fumeur)
             IF(i % 10 = 0, 13 + (i % 4), NULL),
             -- chicha ~15%
             IF(i % 7  = 0, 1, 0),
             IF(i % 14 = 0, 1, 0),
             -- puff ~12%
             IF(i % 8  = 0, 1, 0),
             IF(i % 16 = 0, 1, 0),
             -- vape ~8%
             IF(i % 12 = 0, 1, 0),
             IF(i % 24 = 0, 1, 0),
             -- kobolo ~6%
             IF(i % 17 = 0, 1, 0),
             IF(i % 34 = 0, 1, 0),
             -- cannabis ~5%
             IF(i % 20 = 0, 1, 0),
             IF(i % 40 = 0, 1, 0),
             -- tabagisme passif ~35%
             IF(i % 3  = 0, 1, 0)
            );
        SET i = i + 1;
    END WHILE;
END$$

DELIMITER ;

-- ============================================================
-- VÉRIFIER QU'IL EXISTE AU MOINS UNE ENQUETE ET UN CE_ID
-- ============================================================
-- Avant d'exécuter, adapter les IDs ci-dessous selon votre base :
--   SELECT id FROM enquetes LIMIT 5;
--   SELECT id FROM campagne_etablissements LIMIT 5;
--
-- Exemple : enquete_id=1, campagne_etablissement_id=1
-- ============================================================

-- BLOC 1 : lignes 1 → 100 000
SELECT 'Génération bloc 1/3 (1 - 100 000)...' AS info;
CALL generer_reponses(1, 1, 1, 100000);
COMMIT;
SELECT CONCAT('Bloc 1 terminé — total : ', COUNT(*), ' lignes') AS info FROM reponses_eleves;

-- BLOC 2 : lignes 100 001 → 200 000
SELECT 'Génération bloc 2/3 (100 001 - 200 000)...' AS info;
CALL generer_reponses(1, 1, 100001, 200000);
COMMIT;
SELECT CONCAT('Bloc 2 terminé — total : ', COUNT(*), ' lignes') AS info FROM reponses_eleves;

-- BLOC 3 : lignes 200 001 → 300 000
SELECT 'Génération bloc 3/3 (200 001 - 300 000)...' AS info;
CALL generer_reponses(1, 1, 200001, 300000);
COMMIT;
SELECT CONCAT('Bloc 3 terminé — total : ', COUNT(*), ' lignes') AS info FROM reponses_eleves;

-- ============================================================
-- NETTOYAGE
-- ============================================================
DROP PROCEDURE IF EXISTS generer_reponses;

SET FOREIGN_KEY_CHECKS = 1;
SET UNIQUE_CHECKS      = 1;
SET autocommit         = 1;

-- ============================================================
-- RÉSUMÉ FINAL
-- ============================================================
SELECT
    COUNT(*)                                                        AS total_reponses,
    SUM(tabac_fumeur_actif)                                         AS fumeurs_tabac,
    ROUND(AVG(tabac_fumeur_actif) * 100, 2)                        AS pct_tabac,
    ROUND(AVG(chicha_fumeur_actif) * 100, 2)                       AS pct_chicha,
    ROUND(AVG(cannabis_consommateur_actif) * 100, 2)               AS pct_cannabis,
    SUM(IF(sexe='M',1,0))                                          AS nb_garcons,
    SUM(IF(sexe='F',1,0))                                          AS nb_filles
FROM reponses_eleves;
