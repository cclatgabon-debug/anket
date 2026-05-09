<?php
/**
 * Liste des enquêtes
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();

global $pdo;
$utilisateur = getUtilisateurConnecte();

// Pagination
$page = (int)($_GET['page'] ?? 1);
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Filtres et requête
$where = [];
$params = [];

if (aRole('coordinateur_provincial')) {
    $where[] = "et.province_id = ?";
    $params[] = $utilisateur['province_id'];
} elseif (aRole('point_focal')) {
    $where[] = "ce.point_focal_id = ?";
    $params[] = $utilisateur['id'];
}

if (!empty($_GET['statut'])) {
    $where[] = "e.statut = ?";
    $params[] = $_GET['statut'];
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Compte total
$count_sql = "SELECT COUNT(*) FROM enquetes e 
              JOIN campagne_etablissements ce ON e.campagne_etablissement_id = ce.id
              JOIN etablissements et ON ce.etablissement_id = et.id
              $where_clause";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total = $stmt->fetchColumn();

// Données
$sql = "SELECT e.id, e.code as enquete_code, e.statut, e.date_enquete, e.effectif_enquete, e.date_saisie,
        c.titre as campagne_titre, c.annee,
        et.nom as etablissement_nom, et.code as etablissement_code,
        p.nom as province_nom,
        u.prenom, u.nom as utilisateur_nom
        FROM enquetes e 
        JOIN campagne_etablissements ce ON e.campagne_etablissement_id = ce.id
        JOIN campagnes c ON ce.campagne_id = c.id
        JOIN etablissements et ON ce.etablissement_id = et.id
        JOIN provinces p ON et.province_id = p.id
        JOIN utilisateurs u ON e.saisi_par = u.id
        $where_clause
        ORDER BY e.date_saisie DESC
        LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$enquetes = $stmt->fetchAll();

$pagination = paginer($page, $total);
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enquetes - <?= APP_NAME ?></title>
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
                    <h1 class="h2"><i class="bi bi-clipboard-data"></i> Enquetes</h1>
                    <?php if (aRoleParmi(['point_focal', 'coordinateur_provincial'])): ?>
                    <a href="<?= url('pages/enquetes/creer.php') ?>" class="btn btn-primary">
                        <i class="bi bi-plus-lg"></i> Nouvelle enquete
                    </a>
                    <?php endif; ?>
                </div>
                
                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?>"><?= $flash['text'] ?></div>
                <?php endif; ?>
                
                <!-- Filtres -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-12 col-md-3">
                                <select name="statut" class="form-select" onchange="this.form.submit()">
                                    <option value="">Tous les statuts</option>
                                    <option value="brouillon" <?= ($_GET['statut'] ?? '') === 'brouillon' ? 'selected' : '' ?>>Brouillon</option>
                                    <option value="soumis" <?= ($_GET['statut'] ?? '') === 'soumis' ? 'selected' : '' ?>>Soumis</option>
                                    <option value="valide" <?= ($_GET['statut'] ?? '') === 'valide' ? 'selected' : '' ?>>Valide</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-2">
                                <a href="<?= url('pages/enquetes/liste.php') ?>" class="btn btn-outline-secondary w-100">Reinitialiser</a>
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
                                    <th>Campagne</th>
                                    <th>Etablissement</th>
                                    <th>Date enquete</th>
                                    <th>Effectif</th>
                                    <th>Saisi par</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($enquetes as $e): ?>
                                <tr>
                                    <td><code><?= nettoyer($e['enquete_code']) ?></code></td>
                                    <td><?= nettoyer($e['campagne_titre']) ?> (<?= $e['annee'] ?>)</td>
                                    <td>
                                        <a href="<?= url('pages/enquetes/detail-gyts.php') ?>?id=<?= $e['id'] ?>" class="text-decoration-none">
                                            <strong><?= nettoyer($e['etablissement_nom']) ?></strong>
                                        </a><br>
                                        <small class="text-muted"><?= nettoyer($e['province_nom']) ?></small>
                                    </td>
                                    <td><?= formatDate($e['date_enquete']) ?></td>
                                    <td><?= formatNombre($e['effectif_enquete']) ?></td>
                                    <td><?= nettoyer($e['prenom'] . ' ' . $e['utilisateur_nom']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= 
                                            $e['statut'] === 'valide' ? 'success' : 
                                            ($e['statut'] === 'brouillon' ? 'warning' : 'info') 
                                        ?>">
                                            <?= $e['statut'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="<?= url('pages/enquetes/detail-gyts.php') ?>?id=<?= $e['id'] ?>" class="btn btn-outline-primary" title="Détails">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <?php if ($e['statut'] === 'valide'): ?>
                                            <a href="<?= url('pages/pv/generer.php') ?>?enquete_id=<?= $e['id'] ?>" class="btn btn-outline-success" title="PV" target="_blank">
                                                <i class="bi bi-file-earmark-text"></i>
                                            </a>
                                            <?php endif; ?>
                                            <?php if (aRole('admin_national') || aRole('coordinateur_provincial') || ($e['saisi_par'] == $utilisateur['id'] && $e['statut'] === 'brouillon')): ?>
                                            <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $e['id'] ?>" title="Supprimer">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if (empty($enquetes)): ?>
                    <div class="card-body text-center py-5 text-muted">
                        <i class="bi bi-inbox fs-1"></i>
                        <p class="mt-3">Aucune enquete trouvee</p>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Pagination -->
                    <?php if ($pagination['total_pages'] > 1): ?>
                    <div class="card-footer">
                        <nav>
                            <ul class="pagination justify-content-center mb-0">
                                <?php if ($pagination['has_prev']): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?= $page - 1 ?><?= !empty($_GET['statut']) ? '&statut=' . $_GET['statut'] : '' ?>">Precedent</a>
                                </li>
                                <?php endif; ?>
                                
                                <li class="page-item active">
                                    <span class="page-link">Page <?= $page ?> / <?= $pagination['total_pages'] ?></span>
                                </li>
                                
                                <?php if ($pagination['has_next']): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?= $page + 1 ?><?= !empty($_GET['statut']) ? '&statut=' . $_GET['statut'] : '' ?>">Suivant</a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Modals Suppression Enquetes (hors tableau) -->
    <?php foreach ($enquetes as $e): ?>
    <?php if (aRole('admin_national') || aRole('coordinateur_provincial') || ($e['saisi_par'] == $utilisateur['id'] && $e['statut'] === 'brouillon')): ?>
    <div class="modal fade" id="deleteModal<?= $e['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmer la suppression</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    Supprimer l'enquête <strong><?= nettoyer($e['enquete_code']) ?></strong> ?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <a href="<?= url('pages/enquetes/supprimer.php') ?>?id=<?= $e['id'] ?>&csrf=<?= $csrf_token ?>" class="btn btn-sm btn-danger">Supprimer</a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php endforeach; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= APP_URL ?>/assets/js/main.js"></script>
</body>
</html>
