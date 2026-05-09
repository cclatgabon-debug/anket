-- =====================================================
-- Import des enquêtes Hygiène Menstruelle - Province Estuaire
-- =====================================================

-- 1. Créer la table si elle n'existe pas
source schema_hygiene_menstruelle.sql;

-- 2. Récupérer IDs
SET @province_estuaire = (SELECT id FROM provinces WHERE nom LIKE '%Estuaire%' LIMIT 1);

-- 3. Créer campagne hygiène menstruelle si elle n'existe pas
INSERT IGNORE INTO campagnes (code, titre, annee, province_id, type_enquete, statut, periode_debut, periode_fin, description)
VALUES ('CAMP-HM-EST-2026-001', 'Campagne Hygiène Menstruelle Estuaire 2026', 2026, @province_estuaire, 'hygiene_menstruelle', 'active', '2026-01-01', '2026-12-31', 'Enquête hygiène menstruelle province Estuaire');

SET @campagne_hm_id = (SELECT id FROM campagnes WHERE code = 'CAMP-HM-EST-2026-001');

-- 4. Associer établissements à la campagne hygiène
INSERT IGNORE INTO campagne_etablissements (campagne_id, etablissement_id, statut)
SELECT @campagne_hm_id, e.id, 'non_commence'
FROM etablissements e
WHERE e.code LIKE 'EST-%' 
  AND e.province_id = @province_estuaire
  AND e.code IN ('EST-001','EST-002','EST-003','EST-004','EST-014','EST-015','EST-016','EST-017','EST-018',
                 'EST-019','EST-020','EST-021','EST-022','EST-023','EST-024','EST-025','EST-026','EST-028',
                 'EST-029','EST-030','EST-031','EST-032','EST-033','EST-035','EST-036','EST-037','EST-038',
                 'EST-039','EST-040','EST-041','EST-042','EST-043','EST-044','EST-045','EST-046','EST-047',
                 'EST-048','EST-049','EST-050','EST-051','EST-052','EST-053','EST-054','EST-055');

-- 5. Insérer les enquêtes hygiène menstruelle avec effectifs
INSERT INTO enquetes_hygiene (
    code, campagne_etablissement_id, date_enquete, effectif_enquete, 
    zone, saisi_par, statut, created_at
)
SELECT 
    CONCAT('HM-EST-', LPAD(ROW_NUMBER() OVER (ORDER BY ce.id), 4, '0')),
    ce.id,
    '2026-04-15',
    CASE e.code
        WHEN 'EST-001' THEN 152  -- Lycée André Gustave ANGUILET
        WHEN 'EST-002' THEN 137  -- CES d'Alenakiri
        WHEN 'EST-003' THEN 137  -- Lycée d'Alenakiri
        WHEN 'EST-004' THEN 150  -- Lycée Technique OMAR BONGO
        WHEN 'EST-014' THEN 181  -- Lycée Georges MABIGNATH
        WHEN 'EST-015' THEN 168  -- CES Georges MABIGNATH
        WHEN 'EST-016' THEN 181  -- Lycée Akebe Ville
        WHEN 'EST-017' THEN 178  -- CES d'awendje
        WHEN 'EST-018' THEN 200  -- Lycée Public d'awendje
        WHEN 'EST-019' THEN 157  -- CES Damas
        WHEN 'EST-020' THEN 160  -- Lycée Évangélique de Melen
        WHEN 'EST-021' THEN 290  -- Collège Raymond Boukat
        WHEN 'EST-022' THEN 152  -- Lycée Sainte Marie
        WHEN 'EST-023' THEN 150  -- Lycee Bessieux
        WHEN 'EST-024' THEN 33   -- Lycée Évangélique Baraka
        WHEN 'EST-025' THEN 158  -- Lycée Alliance Chrétienne
        WHEN 'EST-026' THEN 152  -- CES Public Ambaye Olivier
        WHEN 'EST-028' THEN 150  -- Lycée Immaculée Conception
        WHEN 'EST-029' THEN 192  -- Collège Bessieux
        WHEN 'EST-030' THEN 251  -- Lycée MIKOLONGO
        WHEN 'EST-031' THEN 150  -- CES Louis BIGMANN
        WHEN 'EST-032' THEN 150  -- Lycée Évangélique du B2
        WHEN 'EST-033' THEN 170  -- Lycée et CES Avorbam
        WHEN 'EST-035' THEN 251  -- Lycée Lubin Martial NTOUTOUM
        WHEN 'EST-036' THEN 51   -- CES de Meyang
        WHEN 'EST-037' THEN 151  -- Lycée Technique de NTOUM
        WHEN 'EST-038' THEN 151  -- Lycée public de Ntoum
        WHEN 'EST-039' THEN 151  -- Lycée Public Marcelin NDONG BIE
        WHEN 'EST-040' THEN 150  -- CES Akanda
        WHEN 'EST-041' THEN 141  -- Lycée Paul Indjendjet Ngondjout
        WHEN 'EST-042' THEN 141  -- Lycée Paul INDJENDJET GONDJOUT
        WHEN 'EST-043' THEN 160  -- CES Ange MBA
        WHEN 'EST-044' THEN 152  -- Lycée BA OUMAR
        WHEN 'EST-045' THEN 153  -- Lycée Nelson MANDELA
        WHEN 'EST-046' THEN 248  -- Lycée Quaben
        WHEN 'EST-047' THEN 248  -- Lycée QUABEN
        WHEN 'EST-048' THEN 160  -- Lycée Vincent de Paul NYONDA
        WHEN 'EST-049' THEN 163  -- Lycée Pascal Nze Bie
        WHEN 'EST-050' THEN 163  -- Lycée NTCHORERE
        WHEN 'EST-051' THEN 163  -- Lycée Pascal NZE BIE
        WHEN 'EST-052' THEN 164  -- Lycée Raymond Boukat
        WHEN 'EST-053' THEN 128  -- Lycée Mohamed ARISSANI
        WHEN 'EST-054' THEN 175  -- CES MBA 1
        WHEN 'EST-055' THEN 163  -- CES DU CAP
        ELSE 0
    END,
    'urbaine',
    1,
    'soumis',
    NOW()
FROM campagne_etablissements ce
JOIN etablissements e ON ce.etablissement_id = e.id
WHERE ce.campagne_id = @campagne_hm_id
ON DUPLICATE KEY UPDATE 
    effectif_enquete = VALUES(effectif_enquete),
    updated_at = NOW();

-- 6. Mettre à jour les statuts
UPDATE campagne_etablissements ce
JOIN enquetes_hygiene e ON e.campagne_etablissement_id = ce.id
SET ce.statut = 'complete'
WHERE ce.campagne_id = @campagne_hm_id;

-- 7. Résumé
SELECT 
    'Import Hygiène Menstruelle terminé' as status,
    COUNT(*) as nb_enquetes,
    SUM(effectif_enquete) as total_filles_enquetees
FROM enquetes_hygiene eh
JOIN campagne_etablissements ce ON eh.campagne_etablissement_id = ce.id
WHERE ce.campagne_id = @campagne_hm_id;
