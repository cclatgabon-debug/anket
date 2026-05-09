<?php
/**
 * Suppression d'un utilisateur
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerRoles(['admin_national']);

global $pdo;

$user_id = (int)($_GET['id'] ?? 0);
$csrf = $_GET['csrf'] ?? '';

if (!verifierCsrfToken($csrf)) {
    setFlashMessage('Token de sécurité invalide', 'danger');
    rediriger('pages/admin/utilisateurs.php');
}

if ($user_id === 0) {
    setFlashMessage('Utilisateur non trouvé', 'danger');
    rediriger('pages/admin/utilisateurs.php');
}

// Ne pas permettre de supprimer son propre compte
if ($user_id == getUtilisateurId()) {
    setFlashMessage('Vous ne pouvez pas supprimer votre propre compte', 'danger');
    rediriger('pages/admin/utilisateurs.php');
}

// Récupérer l'utilisateur pour le log
$stmt = $pdo->prepare("SELECT prenom, nom, email FROM utilisateurs WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    setFlashMessage('Utilisateur non trouvé', 'danger');
    rediriger('pages/admin/utilisateurs.php');
}

try {
    // Supprimer l'utilisateur
    $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = ?");
    $stmt->execute([$user_id]);
    
    logAction('utilisateur_supprime', $user_id, 'utilisateur', ['email' => $user['email']]);
    setFlashMessage("Utilisateur '{$user['prenom']} {$user['nom']}' supprimé avec succès", 'success');
} catch (PDOException $e) {
    error_log('Erreur suppression utilisateur #' . $user_id . ': ' . $e->getMessage());
    setFlashMessage('Erreur lors de la suppression. Veuillez réessayer.', 'danger');
}

rediriger('pages/admin/utilisateurs.php');
