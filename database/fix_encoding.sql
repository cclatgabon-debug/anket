SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
UPDATE etablissements SET nom = 'Lycée de AWENDJÉ' WHERE id = 39;
UPDATE etablissements SET nom = 'Collège MINDZIÉ Marie-Daniel' WHERE id = 125;
SELECT id, nom, HEX(nom) FROM etablissements WHERE id IN (39, 125);
