<?php
/**
 * Liste des établissements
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

// Filtres
$where = [];
$params = [];

if (aRole('coordinateur_provincial')) {
    $where[] = "e.province_id = ?";
    $params[] = $utilisateur['province_id'];
}

if (!empty($_GET['province'])) {
    $where[] = "e.province_id = ?";
    $params[] = (int)$_GET['province'];
}

if (!empty($_GET['ville'])) {
    $where[] = "e.ville_id = ?";
    $params[] = (int)$_GET['ville'];
}

if (!empty($_GET['type'])) {
    $where[] = "e.type_etablissement = ?";
    $params[] = $_GET['type'];
}

if (!empty($_GET['recherche'])) {
    $where[] = "e.nom LIKE ?";
    $params[] = '%' . $_GET['recherche'] . '%';
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Compte total
$count_sql = "SELECT COUNT(*) FROM etablissements e $where_clause";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total = $stmt->fetchColumn();

// Données
$sql = "SELECT e.*, p.nom as province_nom, v.nom as ville_nom
        FROM etablissements e 
        JOIN provinces p ON e.province_id = p.id 
        JOIN villes v ON e.ville_id = v.id
        $where_clause
        ORDER BY e.nom
        LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$etablissements = $stmt->fetchAll();

$pagination = paginer($page, $total);

// Provinces et villes pour filtres
$provinces = $pdo->query("SELECT id, nom FROM provinces ORDER BY nom")->fetchAll();
$f_province_sel = (int)($_GET['province'] ?? 0);
$villes_filtre = [];
if ($f_province_sel) {
    $sv = $pdo->prepare("SELECT id, nom FROM villes WHERE province_id = ? ORDER BY nom");
    $sv->execute([$f_province_sel]);
    $villes_filtre = $sv->fetchAll();
} else {
    $villes_filtre = $pdo->query("SELECT v.id, v.nom, p.nom as province_nom FROM villes v JOIN provinces p ON v.province_id = p.id ORDER BY p.nom, v.nom")->fetchAll();
}

$flash = getFlashMessage();
$csrf_token = genererCsrfToken();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Etablissements - <?= APP_NAME ?></title>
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
                    <h1 class="h2"><i class="bi bi-building"></i> Etablissements scolaires</h1>
                    <?php if (aRole('admin_national')): ?>
                    <a href="<?= url('pages/etablissements/creer.php') ?>" class="btn btn-primary">
                        <i class="bi bi-plus-lg"></i> Ajouter un etablissement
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
                                <input type="text" name="recherche" class="form-control" placeholder="Rechercher un établissement..." value="<?= htmlspecialchars($_GET['recherche'] ?? '') ?>">
                            </div>
                            <?php if (aRole('admin_national')): ?>
                            <div class="col-12 col-md-2">
                                <select name="province" id="f_province" class="form-select" onchange="filtrerVilles(); this.form.submit()">
                                    <option value="">Toutes les provinces</option>
                                    <?php foreach ($provinces as $p): ?>
                                    <option value="<?= $p['id'] ?>" <?= ($_GET['province'] ?? '') == $p['id'] ? 'selected' : '' ?>>
                                        <?= nettoyer($p['nom']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-2">
                                <select name="ville" id="f_ville" class="form-select">
                                    <option value="">Toutes les villes</option>
                                    <?php foreach ($villes_filtre as $vi): ?>
                                    <option value="<?= $vi['id'] ?>" <?= ($_GET['ville'] ?? '') == $vi['id'] ? 'selected' : '' ?>>
                                        <?= nettoyer($vi['nom']) ?><?= isset($vi['province_nom']) ? ' (' . nettoyer($vi['province_nom']) . ')' : '' ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                            <div class="col-12 col-md-2">
                                <select name="type" class="form-select">
                                    <option value="">Tous les types</option>
                                    <option value="lycee" <?= ($_GET['type'] ?? '') === 'lycee' ? 'selected' : '' ?>>Lycée</option>
                                    <option value="college" <?= ($_GET['type'] ?? '') === 'college' ? 'selected' : '' ?>>Collège</option>
                                    <option value="technique" <?= ($_GET['type'] ?? '') === 'technique' ? 'selected' : '' ?>>Technique</option>
                                    <option value="prive" <?= ($_GET['type'] ?? '') === 'prive' ? 'selected' : '' ?>>Privé</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-1">
                                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel"></i></button>
                            </div>
                            <div class="col-12 col-md-1">
                                <a href="<?= url('pages/etablissements/liste.php') ?>" class="btn btn-outline-secondary w-100"><i class="bi bi-x-lg"></i></a>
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
                                    <th>Nom</th>
                                    <th>Province</th>
                                    <th>Ville</th>
                                    <th>Type</th>
                                    <th>Effectif</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($etablissements as $e): ?>
                                <tr>
                                    <td><code><?= nettoyer($e['code']) ?></code></td>
                                    <td><strong><?= nettoyer($e['nom']) ?></strong></td>
                                    <td><?= nettoyer($e['province_nom']) ?></td>
                                    <td><?= nettoyer($e['ville_nom']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= 
                                            $e['type_etablissement'] === 'lycee' ? 'primary' : 
                                            ($e['type_etablissement'] === 'college' ? 'info' : 'secondary') 
                                        ?>">
                                            <?= ucfirst($e['type_etablissement']) ?>
                                        </span>
                                    </td>
                                    <td><?= formatNombre($e['effectif_total']) ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="<?= url('pages/etablissements/detail.php') ?>?id=<?= $e['id'] ?>" class="btn btn-outline-primary" title="Detail">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <?php if (aRole('admin_national')): ?>
                                            <a href="<?= url('pages/etablissements/modifier.php') ?>?id=<?= $e['id'] ?>" class="btn btn-outline-primary" title="Modifier">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <button type="button" class="btn btn-outline-danger" 
                                                    data-bs-toggle="modal" data-bs-target="#deleteModal<?= $e['id'] ?>" title="Supprimer">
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
                    
                    <?php if (empty($etablissements)): ?>
                    <div class="card-body text-center py-5 text-muted">
                        <i class="bi bi-building-slash fs-1"></i>
                        <p class="mt-3">Aucun etablissement trouve</p>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Pagination -->
                    <?php if ($pagination['total_pages'] > 1): ?>
                    <div class="card-footer">
                        <nav>
                            <ul class="pagination justify-content-center mb-0">
                                <?php if ($pagination['has_prev']): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?= $page - 1 ?><?= buildQueryString(['province', 'type']) ?>">Precedent</a>
                                </li>
                                <?php endif; ?>
                                
                                <li class="page-item active">
                                    <span class="page-link">Page <?= $page ?> / <?= $pagination['total_pages'] ?></span>
                                </li>
                                
                                <?php if ($pagination['has_next']): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?= $page + 1 ?><?= buildQueryString(['province', 'type']) ?>">Suivant</a>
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
    
    <!-- Modals Suppression Etablissements (hors tableau) -->
    <?php foreach ($etablissements as $e): ?>
    <div class="modal fade" id="deleteModal<?= $e['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmer la suppression</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    Supprimer l'établissement <strong><?= nettoyer($e['nom']) ?></strong> ?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <a href="<?= url('pages/etablissements/supprimer.php') ?>?id=<?= $e['id'] ?>&csrf=<?= $csrf_token ?>" class="btn btn-sm btn-danger">Supprimer</a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= APP_URL ?>/assets/js/main.js"></script>
</body>
</html>
