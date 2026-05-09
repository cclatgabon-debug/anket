<?php
/**
 * Gestion des Formulaires Dynamiques - Interface Admin
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';

// Vérification des droits admin
if (!aRoleParmi(['admin_national', 'coordinateur_provincial'])) {
    rediriger('dashboard.php');
}

// Récupération des formulaires existants
$stmt = $pdo->query("SELECT f.*, u.nom as createur_nom FROM formulaires f LEFT JOIN utilisateurs u ON f.created_by = u.id ORDER BY f.created_at DESC");
$formulaires = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Message flash
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Formulaires - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="container-fluid py-4">
            <!-- En-tête -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2><i class="bi bi-ui-checks-grid text-primary"></i> Gestion des Formulaires</h2>
                    <p class="text-muted mb-0">Créez et personnalisez vos formulaires d'enquête</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="formulaire-editer.php" class="btn btn-primary">
                        <i class="bi bi-plus-lg"></i> Nouveau Formulaire
                    </a>
                </div>
            </div>

            <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
                <?= $flash['text'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- Liste des formulaires -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="bi bi-list-ul"></i> Formulaires disponibles</h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($formulaires)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-clipboard-data display-4 text-muted"></i>
                        <p class="mt-3 text-muted">Aucun formulaire créé pour le moment.</p>
                        <a href="formulaire-editer.php" class="btn btn-primary">
                            <i class="bi bi-plus-lg"></i> Créer un formulaire
                        </a>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Formulaire</th>
                                    <th>Type</th>
                                    <th>Statut</th>
                                    <th>Version</th>
                                    <th>Créé par</th>
                                    <th>Mise à jour</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($formulaires as $f): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="bg-<?= $f['est_actif'] ? 'success' : 'secondary' ?> bg-opacity-10 p-2 rounded me-3">
                                                <i class="bi bi-ui-checks text-<?= $f['est_actif'] ? 'success' : 'secondary' ?>"></i>
                                            </div>
                                            <div>
                                                <strong><?= nettoyer($f['nom']) ?></strong>
                                                <div class="small text-muted"><?= nettoyer($f['code']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark">
                                            <?= ucfirst($f['type']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($f['est_actif']): ?>
                                            <span class="badge bg-success">Actif</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>v<?= $f['version'] ?></td>
                                    <td><?= nettoyer($f['createur_nom'] ?? 'Système') ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($f['updated_at'])) ?></td>
                                    <td class="text-end">
                                        <div class="btn-group">
                                            <a href="formulaire-editer.php?id=<?= $f['id'] ?>" 
                                               class="btn btn-sm btn-outline-primary" 
                                               title="Modifier">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="formulaire-dupliquer.php?id=<?= $f['id'] ?>" 
                                               class="btn btn-sm btn-outline-secondary" 
                                               title="Dupliquer">
                                                <i class="bi bi-copy"></i>
                                            </a>
                                            <a href="formulaire-apercu.php?id=<?= $f['id'] ?>" 
                                               class="btn btn-sm btn-outline-info" 
                                               title="Aperçu" target="_blank">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <button type="button" 
                                                    class="btn btn-sm btn-outline-danger" 
                                                    onclick="confirmerSuppression(<?= $f['id'] ?>, '<?= addslashes($f['nom']) ?>')"
                                                    title="Supprimer">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Info cards -->
            <div class="row mt-4">
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="bg-primary bg-opacity-10 p-3 rounded me-3">
                                    <i class="bi bi-plus-circle fs-4 text-primary"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1">Créer un formulaire</h6>
                                    <p class="small text-muted mb-0">Depuis zéro ou à partir d'un modèle</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="bg-success bg-opacity-10 p-3 rounded me-3">
                                    <i class="bi bi-clipboard-check fs-4 text-success"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1">Modèles prédéfinis</h6>
                                    <p class="small text-muted mb-0">Tabac, Hygiène, etc.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="bg-info bg-opacity-10 p-3 rounded me-3">
                                    <i class="bi bi-graph-up fs-4 text-info"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1">Statistiques</h6>
                                    <p class="small text-muted mb-0">Analyses des réponses</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de confirmation suppression -->
    <div class="modal fade" id="modalSupprimer" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmer la suppression</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Êtes-vous sûr de vouloir supprimer le formulaire <strong id="nomFormulaire"></strong> ?</p>
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i> Cette action est irréversible et supprimera toutes les réponses associées.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <a href="#" id="btnConfirmerSuppr" class="btn btn-danger">Supprimer</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function confirmerSuppression(id, nom) {
        document.getElementById('nomFormulaire').textContent = nom;
        document.getElementById('btnConfirmerSuppr').href = 'formulaire-supprimer.php?id=' + id;
        new bootstrap.Modal(document.getElementById('modalSupprimer')).show();
    }
    </script>
</body>
</html>
