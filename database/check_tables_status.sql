-- =====================================================
-- VÉRIFICATION DU STATUT DES TABLES AVANT IMPORT
-- =====================================================

-- 1. Compter les enregistrements existants
SELECT 'PROVINCES' as table_name, COUNT(*) as nb_records FROM provinces
UNION ALL
SELECT 'VILLES', COUNT(*) FROM villes
UNION ALL
SELECT 'ETABLISSEMENTS', COUNT(*) FROM etablissements
UNION ALL
SELECT 'CAMPAGNES', COUNT(*) FROM campagnes
UNION ALL
SELECT 'ENQUETES', COUNT(*) FROM enquetes;

-- 2. Vérifier la structure des tables clés
DESCRIBE provinces;
DESCRIBE villes;
DESCRIBE etablissements;

-- 3. Afficher quelques exemples de données existantes (si présentes)
SELECT '--- PROVINCES EXISTANTES ---' as info;
SELECT * FROM provinces LIMIT 5;

SELECT '--- VILLES EXISTANTES ---' as info;
SELECT v.*, p.nom as province_nom 
FROM villes v 
JOIN provinces p ON v.province_id = p.id 
LIMIT 5;

SELECT '--- ÉTABLISSEMENTS EXISTANTS ---' as info;
SELECT * FROM etablissements LIMIT 5;
