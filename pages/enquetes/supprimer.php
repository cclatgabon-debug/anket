<?php
/**
 * Suppression d'une enquête
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();

$id = (int)($_GET['id'] ?? 0);
$csrf = $_GET['csrf'] ?? '';

if (!verifierCsrfToken($csrf)) {
    setFlashMessage('Token de sécurité invalide', 'danger');
    rediriger('pages/enquetes/liste.php');
    exit;
}

if ($id === 0) {
    setFlashMessage('Enquête non trouvée', 'danger');
    rediriger('pages/enquetes/liste.php');
    exit;
}

global $pdo;
$utilisateur = getUtilisateurConnecte();

// Vérifier l'existence et les permissions
$stmt = $pdo->prepare("SELECT e.*, ce.etablissement_id, et.province_id 
                       FROM enquetes e 
                       JOIN campagne_etablissements ce ON e.campagne_etablissement_id = ce.id
                       JOIN etablissements et ON ce.etablissement_id = et.id
                       WHERE e.id = ?");
$stmt->execute([$id]);
$enquete = $stmt->fetch();

if (!$enquete) {
    setFlashMessage('Enquête non trouvée', 'danger');
    rediriger('pages/enquetes/liste.php');
    exit;
}

// Vérifier les droits de suppression
$peut_supprimer = false;

if (aRole('admin_national')) {
    $peut_supprimer = true;
} elseif (aRole('coordinateur_provincial') && $enquete['province_id'] == $utilisateur['province_id']) {
    $peut_supprimer = true;
} elseif ($enquete['saisi_par'] == $utilisateur['id'] && $enquete['statut'] === 'brouillon') {
    // L'utilisateur peut supprimer ses propres brouillons
    $peut_supprimer = true;
}

if (!$peut_supprimer) {
    setFlashMessage('Vous n\'avez pas le droit de supprimer cette enquête', 'danger');
    rediriger('pages/enquetes/liste.php');
    exit;
}

// Supprimer l'enquête (les données liées en CASCADE dans la BDD si configuré)
try {
    $pdo->beginTransaction();
    
    // Supprimer l'enquête
    $stmt = $pdo->prepare("DELETE FROM enquetes WHERE id = ?");
    $stmt->execute([$id]);
    
    $pdo->commit();
    
    logAction('enquete_supprimee', $id, 'enquete');
    setFlashMessage('Enquête supprimée avec succès', 'success');
    
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('Erreur suppression enquete #' . $id . ': ' . $e->getMessage());
    setFlashMessage('Erreur lors de la suppression. Veuillez réessayer.', 'danger');
}

rediriger('pages/enquetes/liste.php');
exit;
