<?php
/**
 * Liste des campagnes d'enquête
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerRoles(['admin_national', 'coordinateur_provincial']);

global $pdo;
$utilisateur = getUtilisateurConnecte();

// Filtres
$where = [];
$params = [];

if (aRole('admin_national')) {
    // Admin voit tout (campagnes provinciales ET nationales)
    $where[] = "1=1";
} elseif (aRole('coordinateur_provincial')) {
    // Coordinateur voit campagnes de sa province + campagnes nationales incluant sa province
    $where[] = "(c.province_id = ? OR (c.province_id IS NULL AND EXISTS (
        SELECT 1 FROM campagne_provinces cp2 WHERE cp2.campagne_id = c.id AND cp2.province_id = ?
    )))";
    $params[] = $utilisateur['province_id'];
    $params[] = $utilisateur['province_id'];
}

if (!empty($_GET['statut'])) {
    $where[] = "c.statut = ?";
    $params[] = $_GET['statut'];
}

if (!empty($_GET['annee'])) {
    $where[] = "c.annee = ?";
    $params[] = (int)$_GET['annee'];
}

$sql = "SELECT c.*, p.nom as province_nom,
        (SELECT COUNT(*) FROM campagne_etablissements WHERE campagne_id = c.id) as total_etablissements,
        (SELECT COUNT(*) FROM campagne_etablissements WHERE campagne_id = c.id AND statut = 'valide') as etablissements_valides,
        (SELECT GROUP_CONCAT(p2.nom SEPARATOR ', ') 
         FROM campagne_provinces cp2 
         JOIN provinces p2 ON cp2.province_id = p2.id 
         WHERE cp2.campagne_id = c.id) as provinces_nationales
        FROM campagnes c 
        LEFT JOIN provinces p ON c.province_id = p.id";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY c.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$campagnes = $stmt->fetchAll();

// Années pour filtre
$annees = $pdo->query("SELECT DISTINCT annee FROM campagnes ORDER BY annee DESC")->fetchAll(PDO::FETCH_COLUMN);

$csrf_token = genererCsrfToken();
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campagnes - <?= APP_NAME ?></title>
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
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-4 border-bottom">
                    <h1 class="h2"><i class="bi bi-calendar-event"></i> Campagnes d'enquête</h1>
                    <a href="<?= url('pages/campagnes/creer.php') ?>" class="btn btn-primary">
                        <i class="bi bi-plus-lg"></i> Nouvelle campagne
                    </a>
                </div>
                
                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
                    <?= $flash['text'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <!-- Filtres -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-12 col-md-3">
                                <label class="form-label">Année</label>
                                <select name="annee" class="form-select" onchange="this.form.submit()">
                                    <option value="">Toutes</option>
                                    <?php foreach ($annees as $annee): ?>
                                    <option value="<?= $annee ?>" <?= ($_GET['annee'] ?? '') == $annee ? 'selected' : '' ?>>
                                        <?= $annee ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Statut</label>
                                <select name="statut" class="form-select" onchange="this.form.submit()">
                                    <option value="">Tous</option>
                                    <option value="preparation" <?= ($_GET['statut'] ?? '') === 'preparation' ? 'selected' : '' ?>>En préparation</option>
                                    <option value="active" <?= ($_GET['statut'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="terminee" <?= ($_GET['statut'] ?? '') === 'terminee' ? 'selected' : '' ?>>Terminée</option>
                                    <option value="archivee" <?= ($_GET['statut'] ?? '') === 'archivee' ? 'selected' : '' ?>>Archivée</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-2">
                                <label class="form-label">&nbsp;</label>
                                <a href="<?= url('pages/campagnes/liste.php') ?>" class="btn btn-outline-secondary w-100">Réinitialiser</a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Liste -->
                <div class="card shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Titre</th>
                                    <th>Province</th>
                                    <th>Année</th>
                                    <th>Période</th>
                                    <th>Établissements</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($campagnes as $c): ?>
                                <tr>
                                    <td><code><?= nettoyer($c['code']) ?></code></td>
                                    <td>
                                        <a href="<?= url('pages/campagnes/detail.php') ?>?id=<?= $c['id'] ?>" class="text-decoration-none">
                                            <strong><?= nettoyer($c['titre']) ?></strong>
                                        </a>
                                        <br>
                                        <small class="text-muted"><?= $c['annee'] ?></small>
                                    </td>
                                    <td>
                                        <?php if ($c['province_id'] === null || $c['province_id'] === ''): ?>
                                            <span class="badge bg-info">Nationale</span><br>
                                            <small class="text-muted" title="<?= nettoyer($c['provinces_nationales'] ?? '') ?>">
                                                <?= nettoyer(substr($c['provinces_nationales'] ?? 'Aucune province', 0, 30)) ?><?= strlen($c['provinces_nationales'] ?? '') > 30 ? '...' : '' ?>
                                            </small>
                                        <?php else: ?>
                                            <?= nettoyer($c['province_nom']) ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $c['annee'] ?></td>
                                    <td><?= formatDate($c['periode_debut']) ?> - <?= formatDate($c['periode_fin']) ?></td>
                                    <td>
                                        <span class="badge bg-info"><?= $c['total_etablissements'] ?></span>
                                        <?php if ($c['etablissements_valides'] > 0): ?>
                                        <small class="text-success">(<?= $c['etablissements_valides'] ?> validés)</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= 
                                            $c['statut'] === 'active' ? 'success' : 
                                            ($c['statut'] === 'terminee' ? 'secondary' : 
                                            ($c['statut'] === 'archivee' ? 'dark' : 'warning')) 
                                        ?>">
                                            <?= ucfirst($c['statut']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="<?= url('pages/campagnes/detail.php') ?>?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary" title="Détails">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="<?= url('pages/campagnes/etablissements.php') ?>?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-info" title="Établissements">
                                                <i class="bi bi-building"></i>
                                            </a>
                                            <a href="<?= url('pages/campagnes/modifier.php') ?>?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Modifier">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm btn-outline-danger" 
                                                    data-bs-toggle="modal" data-bs-target="#deleteModal<?= $c['id'] ?>" title="Supprimer">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if (empty($campagnes)): ?>
                    <div class="card-body text-center py-5 text-muted">
                        <i class="bi bi-inbox fs-1"></i>
                        <p class="mt-3">Aucune campagne trouvée</p>
                    </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Modals Suppression Campagnes (hors tableau pour stabilité) -->
    <?php foreach ($campagnes as $c): ?>
    <div class="modal fade" id="deleteModal<?= $c['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmer la suppression</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    Supprimer la campagne <strong><?= nettoyer($c['titre']) ?></strong> ?<br>
                    <small class="text-danger">Cela supprimera aussi toutes les enquêtes associées.</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <a href="<?= url('pages/campagnes/supprimer.php') ?>?id=<?= $c['id'] ?>&csrf=<?= $csrf_token ?>" class="btn btn-sm btn-danger">Supprimer</a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= APP_URL ?>/assets/js/main.js"></script>
</body>
</html>
