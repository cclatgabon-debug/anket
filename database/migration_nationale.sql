-- =====================================================
-- Migration: Support campagnes nationales
-- A exécuter sur une base existante
-- =====================================================

-- 1. Modifier la contrainte province_id pour permettre NULL
ALTER TABLE campagnes MODIFY province_id INT NULL;
ALTER TABLE campagnes DROP FOREIGN KEY campagnes_ibfk_1;
ALTER TABLE campagnes ADD FOREIGN KEY (province_id) REFERENCES provinces(id) ON DELETE SET NULL;

-- 2. Créer la table de liaison pour campagnes multi-provinces
CREATE TABLE IF NOT EXISTS campagne_provinces (
    id INT PRIMARY KEY AUTO_INCREMENT,
    campagne_id INT NOT NULL,
    province_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (campagne_id) REFERENCES campagnes(id) ON DELETE CASCADE,
    FOREIGN KEY (province_id) REFERENCES provinces(id) ON DELETE CASCADE,
    UNIQUE KEY unique_campagne_province (campagne_id, province_id)
);

-- 3. Index pour les campagnes sans province (nationales)
CREATE INDEX idx_nationale ON campagnes(province_id);
