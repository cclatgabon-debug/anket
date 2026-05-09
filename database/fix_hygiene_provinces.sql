-- ================================================================
-- Correction des provinces dans reponses_hygiene_menstruelle
-- Règles :
-- 1. province=Ogooué-Ivindo (6) + ville=Libreville (1) → Estuaire (1)
-- 2. province=Ogooué-Maritime (8) + ville=Libreville (1) → Estuaire (1)
-- 3. province=Ogooué-Maritime (8) + ville=Moanda/Haut-Ogooué (8) → Haut-Ogooué (2)
-- 4. province=Ogooué-Maritime (8) autres → Woleu-Ntem (9)
-- 5. province=Estuaire (1) + ville=Moanda (8) → Haut-Ogooué (2)
-- 6. province=Haut-Ogooué (2) + ville=Libreville (1) → Estuaire (1)
-- 7. province=NULL + ville=Libreville (1) → Estuaire (1)
-- 8. province=NULL + aucune ville mais etablissement Libreville → Estuaire (1)
-- ================================================================

START TRANSACTION;

-- 1. Ogooué-Ivindo + Libreville → Estuaire
UPDATE reponses_hygiene_menstruelle
SET province_id = 1
WHERE province_id = 6 AND ville_id = 1;

-- 2. Ogooué-Maritime + Libreville → Estuaire
UPDATE reponses_hygiene_menstruelle
SET province_id = 1
WHERE province_id = 8 AND ville_id = 1;

-- 3. Ogooué-Maritime + ville Haut-Ogooué (Moanda=8, Bakoumba=10, Akiéni=9, etc.) → Haut-Ogooué
UPDATE reponses_hygiene_menstruelle
SET province_id = 2
WHERE province_id = 8 AND ville_id IN (
    SELECT id FROM villes WHERE province_id = 2
);

-- 4. Ogooué-Maritime restant (sans ville ou ville ambiguë) → Woleu-Ntem
UPDATE reponses_hygiene_menstruelle
SET province_id = 9
WHERE province_id = 8;

-- 5. Estuaire + ville réellement Haut-Ogooué → Haut-Ogooué
UPDATE reponses_hygiene_menstruelle
SET province_id = 2
WHERE province_id = 1 AND ville_id IN (
    SELECT id FROM villes WHERE province_id = 2
);

-- 6. Haut-Ogooué + Libreville → Estuaire
UPDATE reponses_hygiene_menstruelle
SET province_id = 1
WHERE province_id = 2 AND ville_id = 1;

-- 7. NULL + Libreville → Estuaire
UPDATE reponses_hygiene_menstruelle
SET province_id = 1
WHERE province_id IS NULL AND ville_id = 1;

-- 8. NULL + établissement de Libreville (ville_id=1 selon la table etablissements) → Estuaire
UPDATE reponses_hygiene_menstruelle r
JOIN etablissements e ON r.etablissement_id = e.id
JOIN villes v ON e.ville_id = v.id
SET r.province_id = v.province_id,
    r.ville_id    = e.ville_id
WHERE r.province_id IS NULL AND r.etablissement_id IS NOT NULL;

-- Vérification
SELECT province_id, p.nom as province, COUNT(*) as n
FROM reponses_hygiene_menstruelle r
LEFT JOIN provinces p ON r.province_id = p.id
GROUP BY province_id, p.nom
ORDER BY province_id;

COMMIT;
