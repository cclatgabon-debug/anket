<?php
/**
 * Script pour vérifier la structure de la table reponses_eleves
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../includes/config.php';

global $pdo;

echo "=== Structure de la table reponses_eleves ===\n\n";

$stmt = $pdo->query("DESCRIBE reponses_eleves");
$columns = $stmt->fetchAll();

echo "Nombre de colonnes : " . count($columns) . "\n\n";
echo "Liste des colonnes :\n";
foreach ($columns as $index => $col) {
    echo ($index + 1) . ". " . $col['Field'] . " (" . $col['Type'] . ")\n";
}
