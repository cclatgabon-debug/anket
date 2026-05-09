<?php
/**
 * Recherche globale
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

exigerConnexion();

global $pdo;
$utilisateur = getUtilisateurConnecte();

$query = trim($_GET['q'] ?? '');
$resultats = [];

if (strlen($query) >= 2) {
    $search = "%$query%";
    
    // Recherche établissements
    $sql = aRole('admin_national') 
        ? "SELECT e.*, p.nom as province_nom, 'etablissement' as type FROM etablissements e JOIN provinces p ON e.province_id = p.id WHERE e.nom LIKE ? OR e.code LIKE ? LIMIT 10"
        : "SELECT e.*, p.nom as province_nom, 'etablissement' as type FROM etablissements e JOIN provinces p ON e.province_id = p.id WHERE e.province_id = ? AND (e.nom LIKE ? OR e.code LIKE ?) LIMIT 10";
    
    $stmt = $pdo->prepare($sql);
    if (aRole('admin_national')) {
        $stmt->execute([$search, $search]);
    } else {
        $stmt->execute([$utilisateur['province_id'], $search, $search]);
    }
    $resultats = array_merge($resultats, $stmt->fetchAll());
    
    // Recherche enquêtes
    $sql = aRole('admin_national')
        ? "SELECT e.id, et.nom as etablissement_nom, e.date_enquete, 'enquete' as type FROM enquetes e JOIN campagne_etablissements ce ON e.campagne_etablissement_id = ce.id JOIN etablissements et ON ce.etablissement_id = et.id WHERE et.nom LIKE ? LIMIT 10"
        : "SELECT e.id, et.nom as etablissement_nom, e.date_enquete, 'enquete' as type FROM enquetes e JOIN campagne_etablissements ce ON e.campagne_etablissement_id = ce.id JOIN etablissements et ON ce.etablissement_id = et.id WHERE et.province_id = ? AND et.nom LIKE ? LIMIT 10";
    
    $stmt = $pdo->prepare($sql);
    if (aRole('admin_national')) {
        $stmt->execute([$search]);
    } else {
        $stmt->execute([$utilisateur['province_id'], $search]);
    }
    $resultats = array_merge($resultats, $stmt->fetchAll());
}

header('Content-Type: application/json');
echo json_encode($resultats);
