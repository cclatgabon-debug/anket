-- =====================================================
-- Import des enquêtes tabac pour l'Estuaire (données 2026)
-- =====================================================

-- Récupérer les IDs nécessaires
SET @province_estuaire = (SELECT id FROM provinces WHERE nom LIKE '%Estuaire%' LIMIT 1);

-- Créer une campagne si elle n'existe pas
INSERT IGNORE INTO campagnes (code, titre, annee, province_id, type_enquete, statut, periode_debut, periode_fin, description)
VALUES ('CAMP-EST-2026-001', 'Campagne Tabagisme Estuaire 2026', 2026, @province_estuaire, 'tabagisme', 'active', '2026-01-01', '2026-12-31', 'Enquête GYTS province Estuaire');

SET @campagne_id = (SELECT id FROM campagnes WHERE code = 'CAMP-EST-2026-001');

-- Associer les établissements à la campagne (créer les campagne_etablissements)
INSERT IGNORE INTO campagne_etablissements (campagne_id, etablissement_id, statut)
SELECT @campagne_id, e.id, 'non_commence'
FROM etablissements e
WHERE e.code LIKE 'EST-%' AND e.province_id = @province_estuaire;

-- Créer les enquêtes avec les effectifs tabac
-- Note: Remplacez les valeurs 0 par les données réelles quand disponibles
INSERT INTO enquetes (code, campagne_etablissement_id, date_enquete, effectif_enquete, zone, saisi_par, statut, created_at) 
SELECT 
    CONCAT('ENQ-EST-', LPAD(ROW_NUMBER() OVER (ORDER BY ce.id), 4, '0')),
    ce.id,
    '2026-04-15',
    CASE e.code
        WHEN 'EST-001' THEN 2139
        WHEN 'EST-002' THEN 957
        WHEN 'EST-003' THEN 534
        WHEN 'EST-004' THEN 2305
        WHEN 'EST-005' THEN 2583
        WHEN 'EST-006' THEN 807
        WHEN 'EST-007' THEN 2605
        WHEN 'EST-008' THEN 2554
        WHEN 'EST-009' THEN 1901
        WHEN 'EST-010' THEN 1157
        WHEN 'EST-011' THEN 3061
        WHEN 'EST-012' THEN 826
        WHEN 'EST-013' THEN 2086
        WHEN 'EST-014' THEN 2514
        WHEN 'EST-015' THEN 1896
        WHEN 'EST-016' THEN 2255
        WHEN 'EST-017' THEN 1581
        WHEN 'EST-018' THEN 511
        WHEN 'EST-019' THEN 1242
        WHEN 'EST-020' THEN 806
        WHEN 'EST-021' THEN 2109
        WHEN 'EST-022' THEN 913
        WHEN 'EST-023' THEN 629
        WHEN 'EST-024' THEN 88
        WHEN 'EST-025' THEN 1027
        WHEN 'EST-026' THEN 576
        WHEN 'EST-027' THEN 220
        WHEN 'EST-028' THEN 928
        WHEN 'EST-029' THEN 1102
        WHEN 'EST-030' THEN 1342
        WHEN 'EST-031' THEN 815
        WHEN 'EST-032' THEN 242
        WHEN 'EST-033' THEN 1798
        WHEN 'EST-034' THEN 793
        WHEN 'EST-035' THEN 3045
        WHEN 'EST-036' THEN 138
        WHEN 'EST-037' THEN 467
        WHEN 'EST-038' THEN 775
        WHEN 'EST-039' THEN 775
        WHEN 'EST-040' THEN 649
        WHEN 'EST-041' THEN 1202
        WHEN 'EST-042' THEN 1202
        WHEN 'EST-043' THEN 713
        WHEN 'EST-044' THEN 1027
        WHEN 'EST-045' THEN 529
        WHEN 'EST-046' THEN 893
        WHEN 'EST-047' THEN 893
        WHEN 'EST-048' THEN 1047
        WHEN 'EST-049' THEN 421
        WHEN 'EST-050' THEN 525
        WHEN 'EST-051' THEN 421
        WHEN 'EST-052' THEN 3240
        WHEN 'EST-053' THEN 1021
        WHEN 'EST-054' THEN 1354
        WHEN 'EST-055' THEN 391
    END,
    'urbaine',
    1, -- admin par défaut
    'soumis',
    NOW()
FROM campagne_etablissements ce
JOIN etablissements e ON ce.etablissement_id = e.id
WHERE ce.campagne_id = @campagne_id
ON DUPLICATE KEY UPDATE effectif_enquete = VALUES(effectif_enquete), updated_at = NOW();

-- Mettre à jour le statut des campagne_etablissements
UPDATE campagne_etablissements ce
JOIN enquetes e ON e.campagne_etablissement_id = ce.id
SET ce.statut = 'complete'
WHERE ce.campagne_id = @campagne_id;

-- Résumé
SELECT 
    'Import terminé' as status,
    COUNT(*) as nb_enquetes_crees,
    SUM(effectif_enquete) as total_enquetes
FROM enquetes e
JOIN campagne_etablissements ce ON e.campagne_etablissement_id = ce.id
WHERE ce.campagne_id = @campagne_id;
