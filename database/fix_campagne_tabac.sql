-- =====================================================
-- CORRECTION CAMPAGNE TABAGISME + ASSOCIATION ÉTABLISSEMENTS
-- =====================================================

-- 1. Mettre à jour le type des campagnes existantes
UPDATE campagnes 
SET type_enquete = 'tabagisme' 
WHERE titre LIKE '%tabagisme%' 
   OR titre LIKE '%Tabagisme%'
   OR titre LIKE '%TABAGISME%';

-- Vérifier les campagnes mises à jour
SELECT id, titre, type_enquete, statut, province_id 
FROM campagnes 
WHERE type_enquete = 'tabagisme';

-- =====================================================
-- 2. ASSOCIER DES ÉTABLISSEMENTS AUX CAMPAGNES
-- =====================================================

-- Pour chaque campagne tabagisme, associer des établissements de sa province
-- Campagne nationale (province_id IS NULL) -> associer tous les établissements
-- Campagne provinciale -> associer établissements de cette province

-- Associer établissements aux campagnes provinciales Estuaire
INSERT INTO campagne_etablissements (campagne_id, etablissement_id, statut, cible_enquetes)
SELECT c.id, e.id, 'non_commence', 50
FROM campagnes c
CROSS JOIN etablissements e
WHERE c.type_enquete = 'tabagisme'
  AND c.province_id = 1  -- Estuaire
  AND e.province_id = 1
  AND NOT EXISTS (
    SELECT 1 FROM campagne_etablissements ce 
    WHERE ce.campagne_id = c.id AND ce.etablissement_id = e.id
  )
LIMIT 50;

-- Associer établissements aux campagnes nationales (toutes provinces)
INSERT INTO campagne_etablissements (campagne_id, etablissement_id, statut, cible_enquetes)
SELECT c.id, e.id, 'non_commence', 50
FROM campagnes c
CROSS JOIN etablissements e
WHERE c.type_enquete = 'tabagisme'
  AND c.province_id IS NULL  -- Campagnes nationales
  AND NOT EXISTS (
    SELECT 1 FROM campagne_etablissements ce 
    WHERE ce.campagne_id = c.id AND ce.etablissement_id = e.id
  )
LIMIT 100;

-- Vérifier les associations créées
SELECT c.titre, COUNT(ce.id) as nb_etablissements
FROM campagnes c
LEFT JOIN campagne_etablissements ce ON c.id = ce.campagne_id
WHERE c.type_enquete = 'tabagisme'
GROUP BY c.id;
