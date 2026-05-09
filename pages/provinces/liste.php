<?php
/**
 * Gestion des Provinces et Villes
 */
define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerRole('admin_national');

global $pdo;
$erreurs = [];
$success = '';

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Ajouter une province
    if ($action === 'ajouter_province' && verifierCsrfToken($_POST['csrf_token'] ?? '')) {
        $nom = trim($_POST['nom'] ?? '');
        $code = trim($_POST['code'] ?? '');
        
        if (empty($nom) || empty($code)) {
            $erreurs[] = "Le nom et le code de la province sont obligatoires";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO provinces (nom, code) VALUES (?, ?)");
                $stmt->execute([$nom, $code]);
                $success = "Province '$nom' ajoutée avec succès";
                logAction('province_creee', $pdo->lastInsertId(), 'province');
            } catch (PDOException $e) {
                $erreurs[] = "Erreur : " . $e->getMessage();
            }
        }
    }
    
    // Ajouter une ville
    if ($action === 'ajouter_ville' && verifierCsrfToken($_POST['csrf_token'] ?? '')) {
        $nom = trim($_POST['nom'] ?? '');
        $province_id = (int)($_POST['province_id'] ?? 0);
        
        if (empty($nom) || $province_id === 0) {
            $erreurs[] = "Le nom de la ville et la province sont obligatoires";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO villes (nom, province_id) VALUES (?, ?)");
                $stmt->execute([$nom, $province_id]);
                $success = "Ville '$nom' ajoutée avec succès";
                logAction('ville_creee', $pdo->lastInsertId(), 'ville');
            } catch (PDOException $e) {
                $erreurs[] = "Erreur : " . $e->getMessage();
            }
        }
    }
    
    // Supprimer une province
    if ($action === 'supprimer_province' && verifierCsrfToken($_POST['csrf_token'] ?? '')) {
        $id = (int)($_POST['id'] ?? 0);
        
        // Vérifier si la province a des établissements
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM etablissements WHERE province_id = ?");
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) {
            $erreurs[] = "Impossible de supprimer : des établissements sont associés à cette province";
        } else {
            $pdo->prepare("DELETE FROM provinces WHERE id = ?")->execute([$id]);
            $success = "Province supprimée";
        }
    }
    
    // Supprimer une ville
    if ($action === 'supprimer_ville' && verifierCsrfToken($_POST['csrf_token'] ?? '')) {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM villes WHERE id = ?")->execute([$id]);
        $success = "Ville supprimée";
    }
    
    // Modifier une province
    if ($action === 'modifier_province' && verifierCsrfToken($_POST['csrf_token'] ?? '')) {
        $id = (int)($_POST['id'] ?? 0);
        $nom = trim($_POST['nom'] ?? '');
        $code = trim($_POST['code'] ?? '');
        
        if (empty($nom) || empty($code)) {
            $erreurs[] = "Le nom et le code sont obligatoires";
        } else {
            $stmt = $pdo->prepare("UPDATE provinces SET nom = ?, code = ? WHERE id = ?");
            $stmt->execute([$nom, $code, $id]);
            $success = "Province modifiée avec succès";
            logAction('province_modifiee', $id, 'province');
        }
    }
    
    // Modifier une ville
    if ($action === 'modifier_ville' && verifierCsrfToken($_POST['csrf_token'] ?? '')) {
        $id = (int)($_POST['id'] ?? 0);
        $nom = trim($_POST['nom'] ?? '');
        $province_id = (int)($_POST['province_id'] ?? 0);
        
        if (empty($nom) || $province_id === 0) {
            $erreurs[] = "Le nom et la province sont obligatoires";
        } else {
            $stmt = $pdo->prepare("UPDATE villes SET nom = ?, province_id = ? WHERE id = ?");
            $stmt->execute([$nom, $province_id, $id]);
            $success = "Ville modifiée avec succès";
            logAction('ville_modifiee', $id, 'ville');
        }
    }
}

// Filtre par province
$province_filter = $_GET['province'] ?? '';

// Récupérer les provinces avec nombre d'établissements
$stmt = $pdo->query("SELECT p.*, 
                     (SELECT COUNT(*) FROM etablissements WHERE province_id = p.id) as nb_etablissements,
                     (SELECT COUNT(*) FROM villes WHERE province_id = p.id) as nb_villes
                     FROM provinces p 
                     ORDER BY p.nom");
$provinces = $stmt->fetchAll();

// Récupérer les villes avec filtre optionnel
if (!empty($province_filter)) {
    $stmt = $pdo->prepare("SELECT v.*, p.nom as province_nom 
                          FROM villes v 
                          JOIN provinces p ON v.province_id = p.id
                          WHERE v.province_id = ?
                          ORDER BY v.nom");
    $stmt->execute([$province_filter]);
} else {
    $stmt = $pdo->query("SELECT v.*, p.nom as province_nom 
                        FROM villes v 
                        JOIN provinces p ON v.province_id = p.id
                        ORDER BY p.nom, v.nom");
}
$villes = $stmt->fetchAll();

$csrf_token = genererCsrfToken();
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Provinces et Villes - <?= APP_NAME ?></title>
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4><i class="bi bi-geo-alt"></i> Gestion des Provinces et Villes</h4>
                </div>
                
                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
                    <?= $flash['text'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?= $success ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($erreurs)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($erreurs as $e): ?>
                        <li><?= $e ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <div class="row">
                    <!-- Provinces -->
                    <div class="col-12 col-lg-6">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="bi bi-map"></i> Provinces (<?= count($provinces) ?>)</h5>
                                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalProvince">
                                    <i class="bi bi-plus-lg"></i> Ajouter
                                </button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Nom</th>
                                            <th>Code</th>
                                            <th class="text-center">Villes</th>
                                            <th class="text-center">Établ.</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($provinces as $p): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($p['nom']) ?></strong></td>
                                            <td><code><?= htmlspecialchars($p['code']) ?></code></td>
                                            <td class="text-center"><span class="badge bg-info"><?= $p['nb_villes'] ?></span></td>
                                            <td class="text-center"><span class="badge bg-secondary"><?= $p['nb_etablissements'] ?></span></td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#modalEditProvince<?= $p['id'] ?>">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Supprimer cette province ?')">
                                                    <input type="hidden" name="action" value="supprimer_province">
                                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Villes -->
                    <div class="col-12 col-lg-6">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h5 class="mb-0"><i class="bi bi-building"></i> Villes (<?= count($villes) ?>)</h5>
                                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalVille">
                                        <i class="bi bi-plus-lg"></i> Ajouter
                                    </button>
                                </div>
                                <!-- Filtre -->
                                <form method="GET" class="d-flex gap-2">
                                    <select name="province" class="form-select form-select-sm">
                                        <option value="">Toutes les provinces</option>
                                        <?php foreach ($provinces as $p): ?>
                                        <option value="<?= $p['id'] ?>" <?= $province_filter == $p['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($p['nom']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-funnel"></i>
                                    </button>
                                    <?php if ($province_filter): ?>
                                    <a href="<?= url('pages/provinces/liste.php') ?>" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-x-lg"></i>
                                    </a>
                                    <?php endif; ?>
                                </form>
                            </div>
                            <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                                <table class="table table-hover table-sm mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Ville</th>
                                            <th>Province</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($villes as $v): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($v['nom']) ?></td>
                                            <td><span class="badge bg-light text-dark"><?= htmlspecialchars($v['province_nom']) ?></span></td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#modalEditVille<?= $v['id'] ?>">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Supprimer cette ville ?')">
                                                    <input type="hidden" name="action" value="supprimer_ville">
                                                    <input type="hidden" name="id" value="<?= $v['id'] ?>">
                                                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Modal Ajouter Province -->
    <div class="modal fade" id="modalProvince" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Nouvelle Province</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="ajouter_province">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        <div class="mb-3">
                            <label class="form-label">Nom de la province *</label>
                            <input type="text" name="nom" class="form-control" required placeholder="Ex: Estuaire">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Code *</label>
                            <input type="text" name="code" class="form-control" required placeholder="Ex: EST">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Ajouter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal Ajouter Ville -->
    <div class="modal fade" id="modalVille" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Nouvelle Ville</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="ajouter_ville">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        <div class="mb-3">
                            <label class="form-label">Province *</label>
                            <select name="province_id" class="form-select" required>
                                <option value="">Choisir...</option>
                                <?php foreach ($provinces as $p): ?>
                                <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nom de la ville *</label>
                            <input type="text" name="nom" class="form-control" required placeholder="Ex: Libreville">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Ajouter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- ========================================== -->
    <!-- MODALS DE MODIFICATION - PLACÉS À LA RACINE -->
    <!-- ========================================== -->
    
    <!-- Modals Modifier Provinces -->
    <?php foreach ($provinces as $p): ?>
    <div class="modal fade modal-province" id="modalEditProvince<?= $p['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Modifier Province</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="modifier_province">
                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        <div class="mb-3">
                            <label class="form-label">Nom *</label>
                            <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($p['nom']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Code *</label>
                            <input type="text" name="code" class="form-control" value="<?= htmlspecialchars($p['code']) ?>" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    
    <!-- Modals Modifier Villes -->
    <?php foreach ($villes as $v): ?>
    <div class="modal fade modal-ville" id="modalEditVille<?= $v['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Modifier Ville</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="modifier_ville">
                        <input type="hidden" name="id" value="<?= $v['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        <div class="mb-3">
                            <label class="form-label">Province *</label>
                            <select name="province_id" class="form-select" required>
                                <?php foreach ($provinces as $p): ?>
                                <option value="<?= $p['id'] ?>" <?= $p['id'] == $v['province_id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nom de la ville *</label>
                            <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($v['nom']) ?>" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= APP_URL ?>/assets/js/main.js"></script>
</body>
</html>
