<?php
/**
 * API: Compter les notifications non lues (pour polling AJAX)
 */
header('Content-Type: application/json');

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notifications.php';

if (!estConnecte()) {
    echo json_encode(['count' => 0]);
    exit;
}

$count = countNotificationsNonLues(getUtilisateurId());
echo json_encode(['count' => $count]);
