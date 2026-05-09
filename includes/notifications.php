<?php
/**
 * Gestion des notifications
 */

/**
 * Créer une notification pour un utilisateur
 */
function creerNotification($utilisateur_id, $type, $titre, $message, $lien = null) {
    global $pdo;
    
    $stmt = $pdo->prepare("INSERT INTO notifications (utilisateur_id, type, titre, message, lien) 
                          VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([$utilisateur_id, $type, $titre, $message, $lien]);
}

/**
 * Créer une notification pour plusieurs utilisateurs (ex: tous les admins)
 */
function creerNotificationGroupe($role_nom, $type, $titre, $message, $lien = null) {
    global $pdo;
    
    // Récupérer les utilisateurs avec ce rôle
    $stmt = $pdo->prepare("SELECT u.id FROM utilisateurs u 
                          JOIN roles r ON u.role_id = r.id 
                          WHERE r.nom = ? AND u.actif = 1");
    $stmt->execute([$role_nom]);
    $utilisateurs = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($utilisateurs as $uid) {
        creerNotification($uid, $type, $titre, $message, $lien);
    }
    
    return count($utilisateurs);
}

/**
 * Récupérer les notifications d'un utilisateur
 */
function getNotifications($utilisateur_id, $limit = 10, $non_lues_seulement = false) {
    global $pdo;
    
    $sql = "SELECT * FROM notifications WHERE utilisateur_id = ?";
    $params = [$utilisateur_id];
    
    if ($non_lues_seulement) {
        $sql .= " AND lue = 0";
    }
    
    $sql .= " ORDER BY created_at DESC LIMIT ?";
    $params[] = $limit;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Compter les notifications non lues
 */
function countNotificationsNonLues($utilisateur_id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE utilisateur_id = ? AND lue = 0");
        $stmt->execute([$utilisateur_id]);
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        // Table n'existe pas encore - retourner 0
        return 0;
    }
}

/**
 * Marquer une notification comme lue
 */
function marquerCommeLue($notification_id, $utilisateur_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("UPDATE notifications 
                          SET lue = 1, read_at = NOW() 
                          WHERE id = ? AND utilisateur_id = ?");
    return $stmt->execute([$notification_id, $utilisateur_id]);
}

/**
 * Marquer toutes les notifications comme lues
 */
function marquerToutesCommeLues($utilisateur_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("UPDATE notifications 
                          SET lue = 1, read_at = NOW() 
                          WHERE utilisateur_id = ? AND lue = 0");
    return $stmt->execute([$utilisateur_id]);
}

/**
 * Supprimer une notification
 */
function supprimerNotification($notification_id, $utilisateur_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ? AND utilisateur_id = ?");
    return $stmt->execute([$notification_id, $utilisateur_id]);
}

/**
 * Notifier lors d'une nouvelle enquête
 */
function notifierNouvelleEnquete($campagne_id, $etablissement_nom, $saisi_par_nom) {
    $lien = "pages/campagnes/detail.php?id=" . $campagne_id;
    
    creerNotificationGroupe(
        'admin_national',
        'nouvelle_enquete',
        'Nouvelle enquête soumise',
        "{$saisi_par_nom} a soumis une enquête pour {$etablissement_nom}",
        $lien
    );
}

/**
 * Notifier lors d'une validation
 */
function notifierValidation($utilisateur_id, $enquete_code, $statut) {
    $statut_libelle = $statut === 'valide' ? 'validée' : 'rejetée';
    
    creerNotification(
        $utilisateur_id,
        'validation',
        "Enquête {$statut_libelle}",
        "Votre enquête {$enquete_code} a été {$statut_libelle}",
        null
    );
}
