<?php
/**
 * Script d'exécution de la migration des nouveaux champs d'hygiène menstruelle
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

global $pdo;

echo "=== Migration des nouveaux champs d'hygiène menstruelle ===\n\n";

try {
    // Liste des colonnes à ajouter
    $columns = [
        'nb_personnes_chambre' => 'ADD COLUMN nb_personnes_chambre INT NULL COMMENT \'Nombre de personnes dans la chambre (1-10)\' AFTER situation_familiale',
        'duree_cycle' => 'ADD COLUMN duree_cycle VARCHAR(20) NULL COMMENT \'Durée du cycle (ne_sait_pas, 21-25, 26-29, 30-35)\' AFTER type_cycle',
        'date_ovulation' => 'ADD COLUMN date_ovulation VARCHAR(20) NULL COMMENT \'Date d\'\'ovulation calculée (bonne, mauvaise, ne_sait_pas)\' AFTER duree_cycle',
        'date_prochaines_regles' => 'ADD COLUMN date_prochaines_regles VARCHAR(20) NULL COMMENT \'Date prochaines règles calculée (bonne, mauvaise, ne_sait_pas)\' AFTER date_ovulation',
        'toilette_handicap' => 'ADD COLUMN toilette_handicap TINYINT(1) NULL DEFAULT 0 COMMENT \'Toilette pour personne handicapée (0=non, 1=oui)\' AFTER espace_dedie_regles',
        'annee_sensibilisation' => 'ADD COLUMN annee_sensibilisation INT NULL COMMENT \'Année de la sensibilisation sur les règles\' AFTER sensibilisation_sur_regles',
        'categorie_profession_pere' => 'ADD COLUMN categorie_profession_pere VARCHAR(20) NULL COMMENT \'Catégorie profession père (rien, liberal, salarie_public, salarie_prive)\' AFTER profession_pere',
        'categorie_profession_mere' => 'ADD COLUMN categorie_profession_mere VARCHAR(20) NULL COMMENT \'Catégorie profession mère (rien, liberal, salarie_public, salarie_prive)\' AFTER profession_mere',
    ];
    
    $added = 0;
    $skipped = 0;
    
    foreach ($columns as $column => $sql) {
        try {
            $pdo->exec("ALTER TABLE reponses_hygiene_menstruelle $sql");
            echo "✅ Ajouté : $column\n";
            $added++;
        } catch (PDOException $e) {
            if ($e->getCode() == '42S21') {
                echo "⏭️  Déjà présent : $column\n";
                $skipped++;
            } else {
                throw $e;
            }
        }
    }
    
    echo "\n=== Résumé ===\n";
    echo "Ajoutés : $added\n";
    echo "Déjà présents : $skipped\n";
    echo "\nLogique dépendante appliquée :\n";
    echo "  - Si connaissance_calcul_cycle = non, alors :\n";
    echo "    * connaissance_hygiene_men → non\n";
    echo "    * connaissance_hygiene_pratiques → non\n";
    echo "    * type_cycle → ne_sait_pas\n";
    echo "    * duree_cycle → ne_sait_pas\n";
    echo "    * date_ovulation → ne_sait_pas\n";
    echo "    * date_prochaines_regles → ne_sait_pas\n";
    
} catch (PDOException $e) {
    echo "❌ Erreur lors de la migration : " . $e->getMessage() . "\n";
    exit(1);
}
