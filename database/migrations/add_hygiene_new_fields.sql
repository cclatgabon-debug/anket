-- Migration: Ajout des nouveaux champs au formulaire d'hygiène menstruelle
-- Date: 2026-05-05
-- Description: Ajout des champs pour l'Enquête Nationale de Prévalence Précarité Menstruelle

-- Ajouter les nouveaux champs à la table reponses_hygiene_menstruelle
ALTER TABLE reponses_hygiene_menstruelle
ADD COLUMN nb_personnes_chambre INT NULL COMMENT 'Nombre de personnes dans la chambre (1-10)' AFTER situation_familiale,
ADD COLUMN duree_cycle VARCHAR(20) NULL COMMENT 'Durée du cycle (ne_sait_pas, 21-25, 26-29, 30-35)' AFTER type_cycle,
ADD COLUMN date_ovulation VARCHAR(20) NULL COMMENT 'Date d''ovulation calculée (bonne, mauvaise, ne_sait_pas)' AFTER duree_cycle,
ADD COLUMN date_prochaines_regles VARCHAR(20) NULL COMMENT 'Date prochaines règles calculée (bonne, mauvaise, ne_sait_pas)' AFTER date_ovulation,
ADD COLUMN toilette_handicap TINYINT(1) NULL DEFAULT 0 COMMENT 'Toilette pour personne handicapée (0=non, 1=oui)' AFTER espace_dedie_regles,
ADD COLUMN annee_sensibilisation INT NULL COMMENT 'Année de la sensibilisation sur les règles' AFTER sensibilisation_sur_regles;

-- Mettre à jour la valeur par défaut de toilette_handicap pour les enregistrements existants
UPDATE reponses_hygiene_menstruelle SET toilette_handicap = 0 WHERE toilette_handicap IS NULL;
