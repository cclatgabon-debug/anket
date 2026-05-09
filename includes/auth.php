<?php
/**
 * Gestion de l'authentification et des droits d'accès
 */

if (!defined('ANKET_ACCESS')) {
    die('Accès interdit');
}

require_once __DIR__ . '/functions.php';

/**
 * Exige une connexion, redirige sinon
 */
function exigerConnexion(): void {
    if (!estConnecte()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        rediriger('index.php', 'Veuillez vous connecter', 'warning');
    }
}

/**
 * Exige un rôle spécifique
 */
function exigerRole(string $role): void {
    exigerConnexion();
    if (!aRole($role)) {
        rediriger('dashboard.php', 'Accès non autorisé', 'danger');
    }
}

/**
 * Exige l'un des rôles spécifiés
 */
function exigerRoles(array $roles): void {
    exigerConnexion();
    if (!aRoleParmi($roles)) {
        rediriger('dashboard.php', 'Accès non autorisé', 'danger');
    }
}

/**
 * Connexion utilisateur
 */
function connexion(string $email, string $mot_de_passe): bool {
    global $pdo;
    
    // Vérifier les tentatives de connexion
    if (estVerrouille($email)) {
        return false;
    }
    
    $stmt = $pdo->prepare("SELECT u.*, r.nom as role_nom 
                          FROM utilisateurs u 
                          JOIN roles r ON u.role_id = r.id 
                          WHERE u.email = ? AND u.actif = 1");
    $stmt->execute([$email]);
    $utilisateur = $stmt->fetch();
    
    if ($utilisateur && password_verify($mot_de_passe, $utilisateur['mot_de_passe'])) {
        // Régénérer l'ID de session pour prévenir la fixation de session
        session_regenerate_id(true);
        // Succès - créer la session
        $_SESSION['utilisateur_id'] = $utilisateur['id'];
        $_SESSION['email'] = $utilisateur['email'];
        $_SESSION['nom'] = $utilisateur['nom'];
        $_SESSION['prenom'] = $utilisateur['prenom'];
        $_SESSION['role'] = $utilisateur['role_nom'];
        $_SESSION['province_id'] = $utilisateur['province_id'];
        $_SESSION['etablissement_id'] = $utilisateur['etablissement_id'];
        
        // Mettre à jour la dernière connexion
        $pdo->prepare("UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id = ?")
            ->execute([$utilisateur['id']]);
        
        // Réinitialiser les tentatives échouées
        reinitialiserTentatives($email);
        
        logAction('connexion', $utilisateur['id'], 'utilisateur');
        return true;
    }
    
    // Échec - incrémenter les tentatives
    incrementerTentatives($email);
    return false;
}

/**
 * Déconnexion
 */
function deconnexion(): void {
    session_destroy();
    
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
}
