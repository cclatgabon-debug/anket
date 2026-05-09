<?php
/**
 * API : Récupérer les villes des établissements d'une campagne
 */

header('Content-Type: application/json');

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (!estConnecte()) {
    http_response_code(401);
    echo json_encode(['error' => 'Non autorisé']);
    exit;
}

$campagne_id = (int)($_GET['campagne_id'] ?? 0);

if ($campagne_id === 0) {
    echo json_encode([]);
    exit;
}

global $pdo;
$utilisateur = getUtilisateurConnecte();

// Vérifier droits
if (aRole('coordinateur_provincial')) {
    $stmt = $pdo->prepare("SELECT province_id FROM campagnes WHERE id = ?");
    $stmt->execute([$campagne_id]);
    $campagne = $stmt->fetch();

    if (!$campagne) {
        http_response_code(403);
        echo json_encode(['error' => 'Campagne non trouvée']);
        exit;
    }

    $acces_autorise = false;
    if ($campagne['province_id'] === null) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM campagne_provinces WHERE campagne_id = ? AND province_id = ?");
        $stmt->execute([$campagne_id, $utilisateur['province_id']]);
        $acces_autorise = $stmt->fetchColumn() > 0;
    } else {
        $acces_autorise = $campagne['province_id'] == $utilisateur['province_id'];
    }

    if (!$acces_autorise) {
        http_response_code(403);
        echo json_encode(['error' => 'Accès interdit']);
        exit;
    }
} elseif (aRole('agent_recenseur')) {
    // Les agents recenseur peuvent accéder à toutes les campagnes actives
    // Pas de restriction supplémentaire pour l'instant
}

// Récupérer les villes distinctes des établissements de cette campagne
$stmt = $pdo->prepare("SELECT DISTINCT v.id, v.nom 
                       FROM campagne_etablissements ce 
                       JOIN etablissements e ON ce.etablissement_id = e.id 
                       JOIN villes v ON e.ville_id = v.id
                       WHERE ce.campagne_id = ?
                       ORDER BY v.nom");
$stmt->execute([$campagne_id]);
$villes = $stmt->fetchAll();

echo json_encode($villes);
