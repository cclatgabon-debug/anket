<?php
/**
 * Script d'application de la logique dépendante aux données existantes d'hygiène menstruelle
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

global $pdo;

echo "=== Application de la logique dépendante aux données existantes ===\n\n";

try {
    // Lecture du fichier SQL
    $sql = file_get_contents(__DIR__ . '/apply_hygiene_logic.sql');
    
    if ($sql === false) {
        die("Erreur: Impossible de lire le fichier SQL.\n");
    }
    
    // Exécuter les requêtes SQL une par une
    $statements = explode('-- Rapport des modifications', $sql);
    
    // Exécuter les UPDATE
    $updateSql = $statements[0];
    $pdo->exec($updateSql);
    
    echo "✅ Mises à jour appliquées avec succès !\n\n";
    
    // Exécuter les rapports
    $reportSql = '-- Rapport des modifications' . $statements[1];
    $reportStatements = explode(';', $reportSql);

    foreach ($reportStatements as $stmt) {
        $stmt = trim($stmt);
        if (!empty($stmt)) {
            $result = $pdo->query($stmt);
            if ($result) {
                $row = $result->fetch();
                if ($row) {
                    $label = isset($row['statut']) ? $row['statut'] : (isset($row['categorie']) ? $row['categorie'] : '');
                    $value = isset($row['total_enregistrements']) ? $row['total_enregistrements'] : (isset($row['nombre']) ? $row['nombre'] : '');
                    echo "{$label}: {$value}\n";
                }
            }
        }
    }
    
    echo "\nLogique appliquée :\n";
    echo "  - Si connaissance_calcul_cycle = non, alors :\n";
    echo "    * connaissance_hygiene_men → non\n";
    echo "    * connaissance_hygiene_pratiques → non\n";
    echo "    * type_cycle → ne_sait_pas\n";
    echo "    * duree_cycle → ne_sait_pas\n";
    echo "    * date_ovulation → ne_sait_pas\n";
    echo "    * date_prochaines_regles → ne_sait_pas\n";
    echo "  - Si date_ovulation = mauvaise OU date_prochaines_regles = mauvaise, alors :\n";
    echo "    * connaissance_calcul_cycle → non\n";
    echo "    * Et tous les champs dépendants ajustés comme ci-dessus\n";
    
} catch (PDOException $e) {
    echo "❌ Erreur lors de l'exécution : " . $e->getMessage() . "\n";
    exit(1);
}
