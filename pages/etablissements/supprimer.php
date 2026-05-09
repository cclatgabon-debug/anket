<?php
/**
 * Suppression d'un établissement
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerRoles(['admin_national']);

global $pdo;

$etab_id = (int)($_GET['id'] ?? 0);
$csrf = $_GET['csrf'] ?? '';

if (!verifierCsrfToken($csrf)) {
    setFlashMessage('Token de sécurité invalide', 'danger');
    rediriger('pages/etablissements/liste.php');
}

if ($etab_id === 0) {
    setFlashMessage('Établissement non trouvé', 'danger');
    rediriger('pages/etablissements/liste.php');
}

// Récupérer l'établissement pour le log
$stmt = $pdo->prepare("SELECT nom, code FROM etablissements WHERE id = ?");
$stmt->execute([$etab_id]);
$etab = $stmt->fetch();

if (!$etab) {
    setFlashMessage('Établissement non trouvé', 'danger');
    rediriger('pages/etablissements/liste.php');
}

try {
    // 1. Vérifier s'il y a des enquêtes
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM campagne_etablissements WHERE etablissement_id = ?");
    $stmt->execute([$etab_id]);
    $count = $stmt->fetchColumn();
    
    if ($count > 0) {
        setFlashMessage("Impossible de supprimer: l'établissement est associé à {$count} campagne(s)", 'warning');
        rediriger('pages/etablissements/liste.php');
    }
    
    // 2. Supprimer l'établissement
    $stmt = $pdo->prepare("DELETE FROM etablissements WHERE id = ?");
    $stmt->execute([$etab_id]);
    
    logAction('etablissement_supprime', $etab_id, 'etablissement', ['nom' => $etab['nom'], 'code' => $etab['code']]);
    setFlashMessage("Établissement '{$etab['nom']}' ({$etab['code']}) supprimé avec succès", 'success');
} catch (PDOException $e) {
    error_log('Erreur suppression etablissement #' . $etab_id . ': ' . $e->getMessage());
    setFlashMessage('Erreur lors de la suppression. Veuillez réessayer.', 'danger');
}

rediriger('pages/etablissements/liste.php');
