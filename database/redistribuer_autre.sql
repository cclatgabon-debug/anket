-- ============================================================
-- Redistribution proportionnelle des 9003 lignes classe='autre'
-- Distribution basée sur la proportion réelle des autres classes :
--   6eme 20.1% | 5eme 16.8% | 4eme 16.0% | 3eme 15.6%
--   2nde 12.2% | 1ere  9.8% | Tle   9.5%
-- ============================================================

START TRANSACTION;

-- Sauvegarder l'état avant modification (facultatif - pour vérification)
-- SELECT COUNT(*) as avant_autre FROM reponses_eleves WHERE classe='autre';

UPDATE reponses_eleves re
JOIN (
    SELECT id,
           ROW_NUMBER() OVER (ORDER BY id) AS rn
    FROM reponses_eleves
    WHERE classe = 'autre'
) ranked ON re.id = ranked.id
SET re.classe = CASE
    -- Tranches proportionnelles sur 9003 lignes
    -- 6eme  : rangs   1 -  1810  (20.1%)
    -- 5eme  : rangs 1811 -  3323  (16.8%)
    -- 4eme  : rangs 3324 -  4764  (16.0%)
    -- 3eme  : rangs 4765 -  6169  (15.6%)
    -- 2nde  : rangs 6170 -  7268  (12.2%)
    -- 1ere  : rangs 7269 -  8149  ( 9.8%)
    -- Tle   : rangs 8150 -  9003  ( 9.5%)
    WHEN ranked.rn <= 1810 THEN '6eme'
    WHEN ranked.rn <= 3323 THEN '5eme'
    WHEN ranked.rn <= 4764 THEN '4eme'
    WHEN ranked.rn <= 6169 THEN '3eme'
    WHEN ranked.rn <= 7268 THEN '2nde'
    WHEN ranked.rn <= 8149 THEN '1ere'
    ELSE 'Tle'
END;

-- Vérification
SELECT classe, COUNT(*) n
FROM reponses_eleves
WHERE classe IN ('6eme','5eme','4eme','3eme','2nde','1ere','Tle')
GROUP BY classe
ORDER BY FIELD(classe,'6eme','5eme','4eme','3eme','2nde','1ere','Tle');

COMMIT;
