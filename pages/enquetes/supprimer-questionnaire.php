<?php
/**
 * Suppression d'un questionnaire tabagisme
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerRoles(array_merge(['coordinateur_provincial'], ROLES_NATIONAUX));

global $pdo;
$utilisateur = getUtilisateurConnecte();

$id = (int)($_GET['id'] ?? 0);
$csrf = $_GET['csrf'] ?? '';

if (!verifierCsrfToken($csrf)) {
    setFlashMessage('Token de sécurité invalide', 'danger');
    rediriger('pages/enquetes/liste-questionnaires.php');
}

if ($id === 0) {
    setFlashMessage('Questionnaire non trouvé', 'danger');
    rediriger('pages/enquetes/liste-questionnaires.php');
}

// Vérifier l'existence et les droits
$stmt = $pdo->prepare("SELECT qt.*, c.province_id, e.province_id as etab_province_id 
                      FROM reponses_eleves qt
                      JOIN campagne_etablissements ce ON qt.campagne_etablissement_id = ce.id
                      JOIN campagnes c ON ce.campagne_id = c.id
                      JOIN etablissements e ON ce.etablissement_id = e.id
                      WHERE qt.id = ?");
$stmt->execute([$id]);
$q = $stmt->fetch();

if (!$q) {
    setFlashMessage('Questionnaire non trouvé', 'danger');
    rediriger('pages/enquetes/liste-questionnaires.php');
}

// Coordinateur provincial : vérifier province
if (aRole('coordinateur_provincial')) {
    $province_id = $q['province_id'] ?? $q['etab_province_id'];
    if ($province_id != $utilisateur['province_id']) {
        setFlashMessage('Vous ne pouvez pas supprimer ce questionnaire (autre province)', 'danger');
        rediriger('pages/enquetes/liste-questionnaires.php');
    }
}

// Suppression
try {
    $stmt = $pdo->prepare("DELETE FROM reponses_eleves WHERE id = ?");
    if ($stmt->execute([$id])) {
        logAction('questionnaire_supprime', $id, 'questionnaire', ['id' => $id]);
        setFlashMessage('Questionnaire supprimé avec succès', 'success');
    } else {
        setFlashMessage('Erreur lors de la suppression', 'danger');
    }
} catch (PDOException $e) {
    setFlashMessage('Erreur: ' . $e->getMessage(), 'danger');
}

rediriger('pages/enquetes/liste-questionnaires.php');
