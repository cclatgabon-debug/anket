-- =====================================================
-- Migration: Ajouter la colonne code aux enquêtes
-- Générer des codes pour les enquêtes existantes
-- =====================================================

-- Ajouter la colonne code (nullable temporairement)
ALTER TABLE enquetes ADD COLUMN code VARCHAR(20) NULL;

-- Créer un index unique
CREATE UNIQUE INDEX idx_enquete_code ON enquetes(code);

-- Générer des codes pour les enquêtes existantes
-- Format: ENQ-YYYY-NNNN basé sur la date de l'enquête
SET @annee := 0;
SET @compteur := 0;

UPDATE enquetes e
JOIN (
    SELECT 
        id,
        YEAR(date_enquete) as annee,
        ROW_NUMBER() OVER (PARTITION BY YEAR(date_enquete) ORDER BY id) as rang
    FROM enquetes
) ranked ON e.id = ranked.id
SET e.code = CONCAT('ENQ-', ranked.annee, '-', LPAD(ranked.rang, 4, '0'));

-- Rendre la colonne NOT NULL
ALTER TABLE enquetes MODIFY COLUMN code VARCHAR(20) NOT NULL;

-- Vérification
SELECT id, code, date_enquete FROM enquetes ORDER BY id DESC LIMIT 10;
