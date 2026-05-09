-- Application de la logique dépendante aux données existantes d'hygiène menstruelle
-- Date: 2026-05-05
-- Description: Met à jour les enregistrements existants pour appliquer la logique dépendante

-- 1. Mettre à jour les enregistrements où connaissance_calcul_cycle = 0 (non)
UPDATE reponses_hygiene_menstruelle
SET 
    connaissance_hygiene_men = 0,
    connaissance_hygiene_pratiques = 0,
    type_cycle = 'ne_sait_pas',
    duree_cycle = 'ne_sait_pas',
    date_ovulation = 'ne_sait_pas',
    date_prochaines_regles = 'ne_sait_pas'
WHERE connaissance_calcul_cycle = 0
  AND (
    connaissance_hygiene_men IS NULL 
    OR connaissance_hygiene_men != 0
    OR connaissance_hygiene_pratiques IS NULL 
    OR connaissance_hygiene_pratiques != 0
    OR type_cycle IS NULL 
    OR type_cycle != 'ne_sait_pas'
    OR duree_cycle IS NULL 
    OR duree_cycle != 'ne_sait_pas'
    OR date_ovulation IS NULL 
    OR date_ovulation != 'ne_sait_pas'
    OR date_prochaines_regles IS NULL 
    OR date_prochaines_regles != 'ne_sait_pas'
  );

-- 2. Mettre à jour les enregistrements où date_ovulation = 'mauvaise'
UPDATE reponses_hygiene_menstruelle
SET 
    connaissance_calcul_cycle = 0,
    connaissance_hygiene_men = 0,
    connaissance_hygiene_pratiques = 0,
    type_cycle = 'ne_sait_pas',
    duree_cycle = 'ne_sait_pas',
    date_ovulation = 'ne_sait_pas',
    date_prochaines_regles = 'ne_sait_pas'
WHERE date_ovulation = 'mauvaise'
  AND (
    connaissance_calcul_cycle IS NULL 
    OR connaissance_calcul_cycle != 0
    OR connaissance_hygiene_men IS NULL 
    OR connaissance_hygiene_men != 0
    OR connaissance_hygiene_pratiques IS NULL 
    OR connaissance_hygiene_pratiques != 0
    OR type_cycle IS NULL 
    OR type_cycle != 'ne_sait_pas'
    OR duree_cycle IS NULL 
    OR duree_cycle != 'ne_sait_pas'
    OR date_prochaines_regles IS NULL 
    OR date_prochaines_regles != 'ne_sait_pas'
  );

-- 3. Mettre à jour les enregistrements où date_prochaines_regles = 'mauvaise'
UPDATE reponses_hygiene_menstruelle
SET 
    connaissance_calcul_cycle = 0,
    connaissance_hygiene_men = 0,
    connaissance_hygiene_pratiques = 0,
    type_cycle = 'ne_sait_pas',
    duree_cycle = 'ne_sait_pas',
    date_ovulation = 'ne_sait_pas',
    date_prochaines_regles = 'ne_sait_pas'
WHERE date_prochaines_regles = 'mauvaise'
  AND (
    connaissance_calcul_cycle IS NULL 
    OR connaissance_calcul_cycle != 0
    OR connaissance_hygiene_men IS NULL 
    OR connaissance_hygiene_men != 0
    OR connaissance_hygiene_pratiques IS NULL 
    OR connaissance_hygiene_pratiques != 0
    OR type_cycle IS NULL 
    OR type_cycle != 'ne_sait_pas'
    OR duree_cycle IS NULL 
    OR duree_cycle != 'ne_sait_pas'
    OR date_ovulation IS NULL 
    OR date_ovulation != 'ne_sait_pas'
  );

-- Rapport des modifications
SELECT 
    'Mise à jour terminée' AS statut,
    COUNT(*) AS total_enregistrements
FROM reponses_hygiene_menstruelle;

SELECT 
    'Enregistrements avec connaissance_calcul_cycle = 0' AS categorie,
    COUNT(*) AS nombre
FROM reponses_hygiene_menstruelle
WHERE connaissance_calcul_cycle = 0;

SELECT 
    'Enregistrements avec date_ovulation = mauvaise' AS categorie,
    COUNT(*) AS nombre
FROM reponses_hygiene_menstruelle
WHERE date_ovulation = 'mauvaise';

SELECT 
    'Enregistrements avec date_prochaines_regles = mauvaise' AS categorie,
    COUNT(*) AS nombre
FROM reponses_hygiene_menstruelle
WHERE date_prochaines_regles = 'mauvaise';
