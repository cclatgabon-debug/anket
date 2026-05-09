<?php
/**
 * Création de la table sync_logs pour le suivi des synchronisations
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../includes/config.php';

global $pdo;

echo "=== Création table sync_logs ===\n\n";

try {
    $sql = "CREATE TABLE IF NOT EXISTS sync_logs (
        id INT PRIMARY KEY AUTO_INCREMENT,
        source VARCHAR(50) NOT NULL COMMENT 'Source de synchronisation (GoogleSheets, etc.)',
        total_lignes INT DEFAULT 0 COMMENT 'Nombre total de lignes traitées',
        importees INT DEFAULT 0 COMMENT 'Nombre de lignes importées avec succès',
        ignorees INT DEFAULT 0 COMMENT 'Nombre de lignes ignorées (erreurs/doublons)',
        date_sync DATETIME NOT NULL COMMENT 'Date et heure de la synchronisation',
        duree_seconds INT DEFAULT NULL COMMENT 'Durée de la synchronisation en secondes',
        statut ENUM('success', 'error', 'partial') DEFAULT 'success' COMMENT 'Statut de la synchronisation',
        message TEXT COMMENT 'Message d\'erreur ou détails',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_source (source),
        INDEX idx_date_sync (date_sync)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $pdo->exec($sql);
    echo "✅ Table sync_logs créée avec succès\n\n";

} catch (PDOException $e) {
    echo "❌ Erreur : " . $e->getMessage() . "\n";
    exit(1);
}
