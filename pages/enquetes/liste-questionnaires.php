<?php
/**
 * Liste des questionnaires tabagisme - Gestion CRUD
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();

global $pdo;
$utilisateur = getUtilisateurConnecte();

// Récupération avec filtres
$where = [];
$params = [];

if (!aRole('admin_national')) {
    $where[] = "(c.province_id = ? OR ce.etablissement_id IN (
        SELECT e.id FROM etablissements e WHERE e.province_id = ?
    ))";
    $params[] = $utilisateur['province_id'];
    $params[] = $utilisateur['province_id'];
}

// Filtres
$campagne_filter = $_GET['campagne'] ?? '';
$etablissement_filter = $_GET['etablissement'] ?? '';
$statut_filter = $_GET['statut'] ?? '';

if ($campagne_filter) {
    $where[] = "c.id = ?";
    $params[] = $campagne_filter;
}

if ($etablissement_filter) {
    $where[] = "e.id = ?";
    $params[] = $etablissement_filter;
}

if ($statut_filter) {
    $where[] = "qt.statut = ?";
    $params[] = $statut_filter;
}

$sqlWhere = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Comptage
$countSql = "SELECT COUNT(*) FROM enquetes qt
             JOIN campagne_etablissements ce ON qt.campagne_etablissement_id = ce.id
             JOIN campagnes c ON ce.campagne_id = c.id
             JOIN etablissements e ON ce.etablissement_id = e.id
             $sqlWhere";
$stmt = $pdo->prepare($countSql);
$stmt->execute($params);
$total = $stmt->fetchColumn();

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Liste
$sql = "SELECT qt.id, qt.code, qt.statut, qt.date_enquete, qt.date_saisie,
        qt.effectif_enquete, qt.effectif_total_population, qt.saisi_par,
        c.titre as campagne_titre, c.annee,
        e.nom as etablissement_nom, v.nom as ville_nom, p.nom as province_nom,
        u.prenom as saisi_prenom, u.nom as saisi_nom
        FROM enquetes qt
        JOIN campagne_etablissements ce ON qt.campagne_etablissement_id = ce.id
        JOIN campagnes c ON ce.campagne_id = c.id
        JOIN etablissements e ON ce.etablissement_id = e.id
        JOIN villes v ON e.ville_id = v.id
        LEFT JOIN provinces p ON e.province_id = p.id
        JOIN utilisateurs u ON qt.saisi_par = u.id
        $sqlWhere
        ORDER BY qt.date_saisie DESC
        LIMIT $perPage OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$questionnaires = $stmt->fetchAll();

// Campagnes pour filtre
if (aRole('admin_national')) {
    $campagnes = $pdo->query("SELECT id, titre FROM campagnes ORDER BY periode_debut DESC")->fetchAll();
} else {
    $stmt = $pdo->prepare("SELECT id, titre FROM campagnes 
                          WHERE province_id = ? OR EXISTS (
                              SELECT 1 FROM campagne_provinces cp WHERE cp.campagne_id = campagnes.id AND cp.province_id = ?
                          )
                          ORDER BY periode_debut DESC");
    $stmt->execute([$utilisateur['province_id'], $utilisateur['province_id']]);
    $campagnes = $stmt->fetchAll();
}

// Établissements pour filtre
if (aRole('admin_national')) {
    $etablissements = $pdo->query(
        "SELECT e.id, e.nom, v.nom as ville_nom, p.nom as province_nom
         FROM etablissements e
         JOIN villes v ON e.ville_id = v.id
         JOIN provinces p ON e.province_id = p.id
         ORDER BY p.nom, e.nom"
    )->fetchAll();
} else {
    $stmt = $pdo->prepare(
        "SELECT e.id, e.nom, v.nom as ville_nom
         FROM etablissements e
         JOIN villes v ON e.ville_id = v.id
         WHERE e.province_id = ? ORDER BY e.nom"
    );
    $stmt->execute([$utilisateur['province_id']]);
    $etablissements = $stmt->fetchAll();
}

$flash = getFlashMessage();
$totalPages = ceil($total / $perPage);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des questionnaires - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
    <style>
        .table-actions { white-space: nowrap; }
        .statut-badge { font-size: 0.75rem; }
        .search-filters { background: #f8f9fa; border-radius: 8px; padding: 1rem; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
            
            <main class="col-12 col-md px-md-4 py-4">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h4 class="mb-1"><i class="bi bi-clipboard2-data text-danger"></i> Gestion des questionnaires</h4>
                        <small class="text-muted"><?= $total ?> questionnaire(s) enregistré(s)</small>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="<?= url('pages/enquetes/questionnaire-tabac.php') ?>" class="btn btn-danger">
                            <i class="bi bi-plus-lg"></i> Nouveau questionnaire
                        </a>
                    </div>
                </div>
                
                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show"><?= $flash['text'] ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
                <?php endif; ?>
                
                <!-- Filtres -->
                <div class="search-filters mb-4">
                    <form method="GET" class="row g-3">
                        <div class="col-12 col-md-3">
                            <label class="form-label small">Campagne</label>
                            <select name="campagne" class="form-select form-select-sm">
                                <option value="">Toutes</option>
                                <?php foreach ($campagnes as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= $campagne_filter == $c['id'] ? 'selected' : '' ?>><?= nettoyer($c['titre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-3">
                            <label class="form-label small">Établissement</label>
                            <select name="etablissement" class="form-select form-select-sm">
                                <option value="">Tous</option>
                                <?php foreach ($etablissements as $e): ?>
                                <option value="<?= $e['id'] ?>" <?= $etablissement_filter == $e['id'] ? 'selected' : '' ?>>
                                    <?= nettoyer($e['nom']) ?> — <?= nettoyer($e['ville_nom']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-2">
                            <label class="form-label small">Statut</label>
                            <select name="statut" class="form-select form-select-sm">
                                <option value="">Tous</option>
                                <option value="soumis" <?= $statut_filter == 'soumis' ? 'selected' : '' ?>>Soumis</option>
                                <option value="valide" <?= $statut_filter == 'valide' ? 'selected' : '' ?>>Validé</option>
                                <option value="brouillon" <?= $statut_filter == 'brouillon' ? 'selected' : '' ?>>Brouillon</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-funnel"></i> Filtrer</button>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <a href="<?= url('pages/enquetes/liste-questionnaires.php') ?>" class="btn btn-sm btn-outline-secondary w-100"><i class="bi bi-x-lg"></i> Réinitialiser</a>
                        </div>
                    </form>
                </div>
                
                <!-- Table -->
                <div class="card shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Code</th>
                                    <th>Date</th>
                                    <th>Campagne</th>
                                    <th>Établissement</th>
                                    <th>Ville / Province</th>
                                    <th>Effectif</th>
                                    <th>Saisi par</th>
                                    <th>Statut</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($questionnaires)): ?>
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">
                                        <i class="bi bi-clipboard-x fs-1"></i>
                                        <p class="mt-2">Aucun questionnaire trouvé</p>
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($questionnaires as $q): ?>
                                <tr>
                                    <td><code><?= $q['code'] ?></code></td>
                                    <td><?= date('d/m/Y', strtotime($q['date_enquete'])) ?></td>
                                    <td><?= nettoyer($q['campagne_titre']) ?></td>
                                    <td><?= nettoyer($q['etablissement_nom']) ?></td>
                                    <td>
                                        <small><?= nettoyer($q['ville_nom'] ?? '-') ?></small><br>
                                        <small class="text-muted"><?= nettoyer($q['province_nom'] ?? '-') ?></small>
                                    </td>
                                    <td>
                                        <small><?= number_format($q['effectif_enquete'] ?? 0) ?> / <?= number_format($q['effectif_total_population'] ?? 0) ?></small>
                                    </td>
                                    <td><?= nettoyer($q['saisi_prenom'] . ' ' . $q['saisi_nom']) ?></td>
                                    <td>
                                        <?php
                                        $statutColors = ['soumis' => 'warning', 'valide' => 'success', 'brouillon' => 'secondary', 'rejete' => 'danger'];
                                        $statutLabels = ['soumis' => 'Soumis', 'valide' => 'Validé', 'brouillon' => 'Brouillon', 'rejete' => 'Rejeté'];
                                        ?>
                                        <span class="badge bg-<?= $statutColors[$q['statut']] ?> statut-badge"><?= $statutLabels[$q['statut']] ?></span>
                                    </td>
                                    <td class="table-actions text-end">
                                        <a href="<?= url('pages/enquetes/detail.php') ?>?id=<?= $q['id'] ?>" class="btn btn-sm btn-outline-info" title="Voir">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        
                                        <?php if ($q['saisi_par'] == getUtilisateurId() || aRole('admin_national') || aRole('coordinateur_provincial')): ?>
                                        <a href="<?= url('pages/enquetes/creer.php') ?>?id=<?= $q['id'] ?>" class="btn btn-sm btn-outline-primary" title="Modifier">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        
                                        <?php if (aRole('admin_national') || aRole('coordinateur_provincial')): ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger" 
                                                data-bs-toggle="modal" data-bs-target="#deleteModal<?= $q['id'] ?>" title="Supprimer">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if ($totalPages > 1): ?>
                    <div class="card-footer">
                        <nav>
                            <ul class="pagination pagination-sm justify-content-center mb-0">
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                    <a class="page-link" href="?page=<?= $i ?>&campagne=<?= $campagne_filter ?>&etablissement=<?= $etablissement_filter ?>&statut=<?= $statut_filter ?>"><?= $i ?></a>
                                </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Modals Suppression Questionnaires (hors tableau) -->
    <?php foreach ($questionnaires as $q): ?>
    <?php if (aRole('admin_national') || aRole('coordinateur_provincial')): ?>
    <div class="modal fade" id="deleteModal<?= $q['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmer la suppression</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    Supprimer le questionnaire <strong><?= nettoyer($q['code']) ?></strong> ?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <a href="<?= url('pages/enquetes/supprimer-questionnaire.php') ?>?id=<?= $q['id'] ?>&csrf=<?= $csrf_token ?>" class="btn btn-sm btn-danger">Supprimer</a>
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
