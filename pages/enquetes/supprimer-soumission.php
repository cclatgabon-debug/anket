<?php
/**
 * Supprimer une soumission - Action de suppression
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';

// Vérifier connexion
if (!estConnecte()) {
    rediriger('index.php');
}

$agentId = getUtilisateurId();
$agentRole = $_SESSION['role'] ?? '';

$soumissionId = (int)($_GET['id'] ?? 0);
$formulaireCode = $_GET['form'] ?? 'tabac';

if ($soumissionId <= 0) {
    setFlashMessage("Questionnaire non trouvé.", 'danger');
    rediriger('pages/enquetes/mes-soumissions.php?form=' . $formulaireCode);
}

// Charger le formulaire
$stmt = $pdo->prepare("SELECT id FROM formulaires WHERE code = ?");
$stmt->execute([$formulaireCode]);
$formulaire = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$formulaire) {
    setFlashMessage("Formulaire non trouvé.", 'danger');
    rediriger('dashboard.php');
}

// Vérifier que la soumission existe et appartient à l'agent (si agent_recenseur)
$query = "SELECT id, numero_questionnaire, agent_id FROM formulaire_reponses WHERE id = ? AND formulaire_id = ?";
$params = [$soumissionId, $formulaire['id']];

if ($agentRole === 'agent_recenseur') {
    $query .= " AND agent_id = ?";
    $params[] = $agentId;
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$soumission = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$soumission) {
    setFlashMessage("Questionnaire introuvable ou vous n'avez pas l'autorisation de le supprimer.", 'danger');
    rediriger('pages/enquetes/mes-soumissions.php?form=' . $formulaireCode);
}

// Procéder à la suppression
try {
    $stmt = $pdo->prepare("DELETE FROM formulaire_reponses WHERE id = ?");
    $stmt->execute([$soumissionId]);
    
    setFlashMessage("Questionnaire " . $soumission['numero_questionnaire'] . " supprimé avec succès.", 'success');
} catch (PDOException $e) {
    setFlashMessage("Erreur lors de la suppression: " . $e->getMessage(), 'danger');
}

rediriger('pages/enquetes/mes-soumissions.php?form=' . $formulaireCode);
