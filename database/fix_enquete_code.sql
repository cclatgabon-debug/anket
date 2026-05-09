-- =====================================================
-- Fix: Ajouter la colonne code à la table enquetes existante
-- =====================================================

-- Vérifier si la colonne existe déjà
SET @exist_col := (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
    AND table_name = 'enquetes'
    AND column_name = 'code'
);

-- Ajouter la colonne si elle n'existe pas
SET @sql = IF(@exist_col = 0, 
    'ALTER TABLE enquetes ADD COLUMN code VARCHAR(20) NULL',
    'SELECT "Colonne code existe déjà" as message'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Générer des codes pour les enquêtes existantes (si la colonne est NULL)
UPDATE enquetes 
SET code = CONCAT('ENQ-', YEAR(date_enquete), '-', LPAD(id, 4, '0'))
WHERE code IS NULL OR code = '';

-- Rendre la colonne NOT NULL et unique (après avoir rempli les valeurs)
SET @sql2 = IF(@exist_col = 0,
    'ALTER TABLE enquetes MODIFY COLUMN code VARCHAR(20) NOT NULL, ADD UNIQUE INDEX idx_enquete_code (code)',
    'SELECT "Index existe déjà" as message'
);
PREPARE stmt2 FROM @sql2;
EXECUTE stmt2;
DEALLOCATE PREPARE stmt2;

-- Vérification
SELECT 'Migration terminée' as status;
SELECT id, code, date_enquete FROM enquetes ORDER BY id DESC LIMIT 5;
