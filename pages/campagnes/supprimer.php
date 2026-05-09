<?php
/**
 * Suppression d'une campagne
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerRoles(['admin_national']);

global $pdo;

$campagne_id = (int)($_GET['id'] ?? 0);
$csrf = $_GET['csrf'] ?? '';

if (!verifierCsrfToken($csrf)) {
    rediriger('pages/campagnes/liste.php', 'Token de sécurité invalide', 'danger');
}

if ($campagne_id === 0) {
    rediriger('pages/campagnes/liste.php', 'Campagne non spécifiée', 'danger');
}

// Récupérer la campagne pour le message
$stmt = $pdo->prepare("SELECT titre, code FROM campagnes WHERE id = ?");
$stmt->execute([$campagne_id]);
$campagne = $stmt->fetch();

if (!$campagne) {
    rediriger('pages/campagnes/liste.php', 'Campagne non trouvée', 'danger');
}

try {
    $pdo->beginTransaction();
    
    // 1. Supprimer les enquêtes liées
    $stmt = $pdo->prepare("DELETE FROM enquetes 
                          WHERE campagne_etablissement_id IN 
                          (SELECT id FROM campagne_etablissements WHERE campagne_id = ?)");
    $stmt->execute([$campagne_id]);
    
    // 2. Supprimer les PV liés
    $stmt = $pdo->prepare("DELETE FROM proces_verbaux 
                          WHERE enquete_id NOT IN (SELECT id FROM enquetes)");
    $stmt->execute();
    
    // 3. Supprimer les associations campagne-établissements
    $stmt = $pdo->prepare("DELETE FROM campagne_etablissements WHERE campagne_id = ?");
    $stmt->execute([$campagne_id]);
    
    // 4. Supprimer les associations campagne-provinces (si nationale)
    $stmt = $pdo->prepare("DELETE FROM campagne_provinces WHERE campagne_id = ?");
    $stmt->execute([$campagne_id]);
    
    // 5. Supprimer la campagne
    $stmt = $pdo->prepare("DELETE FROM campagnes WHERE id = ?");
    $stmt->execute([$campagne_id]);
    
    $pdo->commit();
    
    logAction('campagne_supprimee', $campagne_id, 'campagne', ['titre' => $campagne['titre'], 'code' => $campagne['code']]);
    $_SESSION['flash_message'] = "Campagne '{$campagne['titre']}' ({$campagne['code']}) supprimée avec succès";
    $_SESSION['flash_type'] = 'success';
    
} catch (PDOException $e) {
    $pdo->rollBack();
    $_SESSION['flash_message'] = 'Erreur lors de la suppression: ' . $e->getMessage();
    $_SESSION['flash_type'] = 'danger';
}

rediriger('pages/campagnes/liste.php');
