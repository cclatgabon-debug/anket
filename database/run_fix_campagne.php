<?php
/**
 * Script pour associer automatiquement les établissements aux campagnes tabagisme
 * Exécuter via : http://localhost/anket/database/run_fix_campagne.php
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (!DEBUG_MODE) {
    http_response_code(403);
    die('Accès interdit en production.');
}
exigerRole('admin_national');

global $pdo;

echo "<h2>Association des établissements aux campagnes tabagisme</h2>";
echo "<pre>";

try {
    // 1. Associer établissements aux campagnes provinciales Estuaire
    $sql1 = "INSERT INTO campagne_etablissements (campagne_id, etablissement_id, statut)
             SELECT c.id, e.id, 'non_commence'
             FROM campagnes c
             CROSS JOIN etablissements e
             WHERE c.type_enquete = 'tabagisme'
               AND c.province_id = 1
               AND e.province_id = 1
               AND NOT EXISTS (
                 SELECT 1 FROM campagne_etablissements ce
                 WHERE ce.campagne_id = c.id AND ce.etablissement_id = e.id
               )
             LIMIT 50";

    $stmt = $pdo->exec($sql1);
    echo "✅ Établissements associés aux campagnes de l'Estuaire : $stmt lignes\n";

    // 2. Associer établissements aux campagnes nationales
    $sql2 = "INSERT INTO campagne_etablissements (campagne_id, etablissement_id, statut)
             SELECT c.id, e.id, 'non_commence'
             FROM campagnes c
             CROSS JOIN etablissements e
             WHERE c.type_enquete = 'tabagisme'
               AND c.province_id IS NULL
               AND NOT EXISTS (
                 SELECT 1 FROM campagne_etablissements ce
                 WHERE ce.campagne_id = c.id AND ce.etablissement_id = e.id
               )
             LIMIT 100";
    
    $stmt2 = $pdo->exec($sql2);
    echo "✅ Établissements associés aux campagnes nationales : $stmt2 lignes\n";
    
    // 3. Vérification
    $check = $pdo->query("SELECT c.titre, COUNT(ce.id) as nb 
                          FROM campagnes c
                          LEFT JOIN campagne_etablissements ce ON c.id = ce.campagne_id
                          WHERE c.type_enquete = 'tabagisme'
                          GROUP BY c.id")->fetchAll();
    
    echo "\n📊 Résumé des campagnes :\n";
    foreach ($check as $row) {
        echo "   - {$row['titre']} : {$row['nb']} établissements\n";
    }
    
    echo "\n✅ Terminé ! Vous pouvez maintenant utiliser le questionnaire tabac.\n";
    echo "<a href='../pages/enquetes/questionnaire-tabac.php'>Aller au questionnaire</a>";
    
} catch (PDOException $e) {
    echo "❌ Erreur : " . $e->getMessage();
}

echo "</pre>";
