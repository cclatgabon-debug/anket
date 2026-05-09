<?php
/**
 * Validation/Rejet d'une enquête (Coordinateur/Admin)
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerRoles(array_merge(['coordinateur_provincial'], ROLES_NATIONAUX));

global $pdo;
$utilisateur = getUtilisateurConnecte();

$enquete_id = (int)($_GET['id'] ?? 0);
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($enquete_id === 0) {
    rediriger('pages/enquetes/liste.php', 'Enquete non specifiee', 'danger');
}

// Récupérer l'enquête
$stmt = $pdo->prepare("SELECT e.*, et.province_id, et.nom as etablissement_nom
                       FROM enquetes e
                       JOIN campagne_etablissements ce ON e.campagne_etablissement_id = ce.id
                       JOIN etablissements et ON ce.etablissement_id = et.id
                       WHERE e.id = ?");
$stmt->execute([$enquete_id]);
$enquete = $stmt->fetch();

if (!$enquete) {
    rediriger('pages/enquetes/liste.php', 'Enquete non trouvee', 'danger');
}

// Vérifier droits province
if (aRole('coordinateur_provincial') && $enquete['province_id'] != $utilisateur['province_id']) {
    rediriger('pages/enquetes/liste.php', 'Acces non autorise', 'danger');
}

// Traitement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifierCsrfToken($_POST['csrf_token'] ?? '')) {
    $commentaire = trim($_POST['commentaire'] ?? '');
    
    if ($action === 'valider') {
        $stmt = $pdo->prepare("UPDATE enquetes SET statut = 'valide', valide_par = ?, date_validation = NOW(), observations_resultats = CONCAT(IFNULL(observations_resultats,''), '\n[VALIDATION] ', ?) WHERE id = ?");
        $stmt->execute([$utilisateur['id'], $commentaire, $enquete_id]);
        
        // Mettre à jour statut campagne_etablissement
        $pdo->prepare("UPDATE campagne_etablissements SET statut = 'valide' WHERE id = ?")
            ->execute([$enquete['campagne_etablissement_id']]);
        
        logAction('enquete_validee', $enquete_id, 'enquete', ['par' => $utilisateur['id']]);
        rediriger('pages/enquetes/detail.php?id=' . $enquete_id, 'Enquete validee avec succes', 'success');
        
    } elseif ($action === 'rejeter') {
        $stmt = $pdo->prepare("UPDATE enquetes SET statut = 'brouillon', observations_resultats = CONCAT(IFNULL(observations_resultats,''), '\n[REJET] ', ?) WHERE id = ?");
        $stmt->execute([$commentaire, $enquete_id]);
        
        logAction('enquete_rejetee', $enquete_id, 'enquete', ['par' => $utilisateur['id'], 'raison' => $commentaire]);
        rediriger('pages/enquetes/detail.php?id=' . $enquete_id, 'Enquete rejetee - retour au point focal', 'warning');
    }
}

// Calculer stats pour affichage
$stats = calculerStatistiquesEnquete($enquete);
$csrf_token = genererCsrfToken();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validation - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
</head>
<body>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
            
            <main class="col-12 col-md px-md-4 py-4">
                <div class="d-flex justify-content-between align-items-center pb-2 mb-4 border-bottom">
                    <h1 class="h2"><i class="bi bi-check-circle"></i> Validation de l'enquete</h1>
                    <a href="<?= url('pages/enquetes/detail.php') ?>?id=<?= $enquete_id ?>" class="btn btn-outline-secondary">Retour</a>
                </div>
                
                <!-- Résumé -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h5><?= nettoyer($enquete['etablissement_nom']) ?></h5>
                        <p class="mb-1">Effectif: <?= formatNombre($enquete['effectif_enquete']) ?> eleves</p>
                        <p class="mb-1">Tabac: <?= formatPourcentage($stats['tabac_fumeur_actif_pct'] ?? 0) ?> | Kobolo: <?= formatPourcentage($stats['kobolo_consommateur_actif_pct'] ?? 0) ?></p>
                        <span class="badge bg-<?= $enquete['statut'] === 'valide' ? 'success' : 'warning' ?>">
                            Statut actuel: <?= $enquete['statut'] ?>
                        </span>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-12 col-lg-6">
                        <div class="card shadow-sm border-success">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0"><i class="bi bi-check-lg"></i> Valider l'enquete</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                    <input type="hidden" name="action" value="valider">
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Commentaire (optionnel)</label>
                                        <textarea name="commentaire" class="form-control" rows="3" placeholder="Observations de validation..."></textarea>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-success w-100" 
                                            onclick="return confirm('Confirmer la validation ? L\'enquete sera verrouillee.')">
                                        <i class="bi bi-check-lg"></i> VALIDER L'ENQUETE
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-12 col-lg-6">
                        <div class="card shadow-sm border-warning">
                            <div class="card-header bg-warning text-dark">
                                <h5 class="mb-0"><i class="bi bi-x-lg"></i> Rejeter / Demander corrections</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                    <input type="hidden" name="action" value="rejeter">
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Motif du rejet *</label>
                                        <textarea name="commentaire" class="form-control" rows="3" required
                                                  placeholder="Precisez les corrections a apporter..."></textarea>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-warning w-100"
                                            onclick="return confirm('Confirmer le rejet ? L\'enquete retournera au point focal.')">
                                        <i class="bi bi-arrow-counterclockwise"></i> REJETER (retour au point focal)
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
