-- =====================================================
-- CRÉATION D'UNE CAMPAGNE TABAGISME DE DÉMONSTRATION
-- =====================================================

-- 1. Insérer une campagne de type 'tabagisme'
INSERT INTO campagnes (titre, description, type_enquete, annee, periode_debut, periode_fin, statut, province_id)
VALUES (
    'Enquête Tabagisme 2024 - Estuaire',
    'Campagne de collecte de données sur le tabagisme chez les jeunes scolarisés',
    'tabagisme',
    2024,
    '2024-01-01',
    '2024-12-31',
    'active',
    1  -- Province Estuaire
);

SET @campagne_id = LAST_INSERT_ID();

-- 2. Associer des établissements de l'Estuaire à cette campagne
-- Récupérons quelques établissements de Libreville
INSERT INTO campagne_etablissements (campagne_id, etablissement_id, statut, cible_enquetes)
SELECT @campagne_id, e.id, 'non_commence', 50
FROM etablissements e
WHERE e.province_id = 1 AND e.ville_id = 1  -- Estuaire, Libreville
LIMIT 10;

-- 3. Vérification
SELECT 
    'Campagne créée' as status,
    @campagne_id as campagne_id,
    (SELECT COUNT(*) FROM campagne_etablissements WHERE campagne_id = @campagne_id) as nb_etablissements;

-- 4. Voir le détail
SELECT c.*, p.nom as province_nom
FROM campagnes c
JOIN provinces p ON c.province_id = p.id
WHERE c.id = @campagne_id;

-- 5. Voir les établissements associés
SELECT ce.id as campagne_etab_id, e.nom, e.code, v.nom as ville, ce.statut
FROM campagne_etablissements ce
JOIN etablissements e ON ce.etablissement_id = e.id
JOIN villes v ON e.ville_id = v.id
WHERE ce.campagne_id = @campagne_id;
