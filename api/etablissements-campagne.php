<?php
/**
 * API : Récupérer les établissements d'une campagne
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
    // Vérifier que la campagne est dans la province du coordinateur OU campagne nationale incluant sa province
    $stmt = $pdo->prepare("SELECT province_id FROM campagnes WHERE id = ?");
    $stmt->execute([$campagne_id]);
    $campagne = $stmt->fetch();

    if (!$campagne) {
        http_response_code(403);
        echo json_encode(['error' => 'Campagne non trouvee']);
        exit;
    }

    $acces_autorise = false;
    if ($campagne['province_id'] === null) {
        // Campagne nationale - vérifier si province du coordo est incluse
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
} elseif (aRole('point_focal')) {
    // Vérifier que le point focal est bien assigné
    $stmt = $pdo->prepare("SELECT ce.id
                         FROM campagne_etablissements ce
                         WHERE ce.campagne_id = ? AND ce.point_focal_id = ?");
    $stmt->execute([$campagne_id, $utilisateur['id']]);
    if (!$stmt->fetch()) {
        http_response_code(403);
        echo json_encode(['error' => 'Accès interdit']);
        exit;
    }
} elseif (aRole('agent_recenseur')) {
    // Les agents recenseur peuvent accéder à toutes les campagnes actives
    // Pas de restriction supplémentaire pour l'instant
}

// Récupérer les établissements (filtrer par ville si spécifié)
$ville_id = (int)($_GET['ville_id'] ?? 0);

$sql = "SELECT ce.id as campagne_etablissement_id,
        e.nom, e.code, v.nom as ville_nom, ce.statut
        FROM campagne_etablissements ce
        JOIN etablissements e ON ce.etablissement_id = e.id
        JOIN villes v ON e.ville_id = v.id
        WHERE ce.campagne_id = ?";

$params = [$campagne_id];

if ($ville_id > 0) {
    $sql .= " AND e.ville_id = ?";
    $params[] = $ville_id;
}

$sql .= " ORDER BY e.nom";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$etablissements = $stmt->fetchAll();

// Formater pour le frontend
$result = array_map(function($e) {
    return [
        'campagne_etablissement_id' => $e['campagne_etablissement_id'],
        'etablissement_nom' => $e['nom'],
        'etablissement_code' => $e['code'],
        'etablissement_ville' => $e['ville_nom']
    ];
}, $etablissements);

echo json_encode($result);
