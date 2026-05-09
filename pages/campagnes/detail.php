<?php
/**
 * Détail d'une campagne
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();

global $pdo;
$utilisateur = getUtilisateurConnecte();

$campagne_id = (int)($_GET['id'] ?? 0);
if ($campagne_id === 0) {
    rediriger('pages/campagnes/liste.php', 'Campagne non specifiee', 'danger');
}

// Récupérer la campagne
$stmt = $pdo->prepare("SELECT c.*, p.nom as province_nom, u.prenom as created_prenom, u.nom as created_nom
                       FROM campagnes c 
                       LEFT JOIN provinces p ON c.province_id = p.id 
                       JOIN utilisateurs u ON c.created_by = u.id
                       WHERE c.id = ?");
$stmt->execute([$campagne_id]);
$campagne = $stmt->fetch();

// Si campagne nationale, récupérer les provinces associées
$provinces_nationales = [];
if ($campagne && $campagne['province_id'] === null) {
    $stmt = $pdo->prepare("SELECT p.* FROM provinces p 
                          JOIN campagne_provinces cp ON p.id = cp.province_id 
                          WHERE cp.campagne_id = ? ORDER BY p.nom");
    $stmt->execute([$campagne_id]);
    $provinces_nationales = $stmt->fetchAll();
}

if (!$campagne) {
    rediriger('pages/campagnes/liste.php', 'Campagne non trouvee', 'danger');
}

// Verifier droits
if (aRole('coordinateur_provincial')) {
    $acces_autorise = false;
    if ($campagne['province_id'] === null) {
        // Campagne nationale - verifier si province du coordo est incluse
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM campagne_provinces WHERE campagne_id = ? AND province_id = ?");
        $stmt->execute([$campagne_id, $utilisateur['province_id']]);
        $acces_autorise = $stmt->fetchColumn() > 0;
    } else {
        $acces_autorise = $campagne['province_id'] == $utilisateur['province_id'];
    }
    if (!$acces_autorise) {
        rediriger('pages/campagnes/liste.php', 'Acces non autorise', 'danger');
    }
}

// Récupérer les établissements associés
$stmt = $pdo->prepare("SELECT ce.*, e.nom as etablissement_nom, e.code as etablissement_code, 
                       e.type_etablissement, e.effectif_total, v.nom as ville_nom,
                       u.prenom as focal_prenom, u.nom as focal_nom
                       FROM campagne_etablissements ce 
                       JOIN etablissements e ON ce.etablissement_id = e.id 
                       JOIN villes v ON e.ville_id = v.id
                       LEFT JOIN utilisateurs u ON ce.point_focal_id = u.id
                       WHERE ce.campagne_id = ?
                       ORDER BY e.nom");
$stmt->execute([$campagne_id]);
$etablissements = $stmt->fetchAll();

// Statistiques
$stats = [
    'total' => count($etablissements),
    'non_commence' => 0,
    'en_cours' => 0,
    'complete' => 0,
    'valide' => 0
];
foreach ($etablissements as $e) {
    $stats[$e['statut']]++;
}

// Récupérer les enquêtes liées
$stmt = $pdo->prepare("SELECT e.*, et.nom as etablissement_nom
                       FROM enquetes e
                       JOIN campagne_etablissements ce ON e.campagne_etablissement_id = ce.id
                       JOIN etablissements et ON ce.etablissement_id = et.id
                       WHERE ce.campagne_id = ?
                       ORDER BY e.date_saisie DESC");
$stmt->execute([$campagne_id]);
$enquetes = $stmt->fetchAll();

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= nettoyer($campagne['titre']) ?> - <?= APP_NAME ?></title>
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
                    <div>
                        <h1 class="h2"><?= nettoyer($campagne['titre']) ?></h1>
                        <p class="text-muted mb-0">
                            <?php if ($campagne['province_id'] === null): ?>
                                <span class="badge bg-info"><i class="bi bi-globe"></i> CAMPAGNE NATIONALE</span>
                                <?php if (!empty($provinces_nationales)): ?>
                                | <?= count($provinces_nationales) ?> provinces
                                <?php endif; ?>
                            <?php else: ?>
                                <?= nettoyer($campagne['province_nom']) ?>
                            <?php endif; ?>
                            | <?= $campagne['annee'] ?>
                        </p>
                    </div>
                    <div class="btn-group">
                        <a href="<?= url('pages/campagnes/modifier.php') ?>?id=<?= $campagne_id ?>" class="btn btn-outline-primary">
                            <i class="bi bi-pencil"></i> Modifier
                        </a>
                        <a href="<?= url('pages/campagnes/liste.php') ?>" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Retour
                        </a>
                    </div>
                </div>
                
                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
                    <?= $flash['text'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <!-- Statistiques rapides -->
                <div class="row mb-4">
                    <div class="col-12 col-md-3">
                        <div class="card stat-card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <h3><?= $stats['total'] ?></h3>
                                <p class="text-muted mb-0">Etablissements</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="card stat-card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <h3 class="text-success"><?= $stats['valide'] ?></h3>
                                <p class="text-muted mb-0">Valides</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="card stat-card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <h3 class="text-warning"><?= $stats['complete'] + $stats['en_cours'] ?></h3>
                                <p class="text-muted mb-0">En cours</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="card stat-card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <h3 class="text-secondary"><?= $stats['non_commence'] ?></h3>
                                <p class="text-muted mb-0">Non commences</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <!-- Informations -->
                    <div class="col-12 col-lg-4">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Informations</h5>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm">
                                    <tr>
                                        <td>Code</td>
                                        <td><code><?= nettoyer($campagne['code']) ?></code></td>
                                    </tr>
                                    <tr>
                                        <td>Type</td>
                                        <td><?= ucfirst($campagne['type_enquete']) ?></td>
                                    </tr>
                                    <tr>
                                        <td>Etendue</td>
                                        <td>
                                            <?php if ($campagne['province_id'] === null): ?>
                                                <span class="badge bg-info">Nationale</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Provinciale</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Periode</td>
                                        <td><?= formatDate($campagne['periode_debut']) ?> - <?= formatDate($campagne['periode_fin']) ?></td>
                                    </tr>
                                    <tr>
                                        <td>Statut</td>
                                        <td>
                                            <span class="badge bg-<?= 
                                                $campagne['statut'] === 'active' ? 'success' : 
                                                ($campagne['statut'] === 'terminee' ? 'secondary' : 'warning') 
                                            ?>">
                                                <?= ucfirst($campagne['statut']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Cree par</td>
                                        <td><?= nettoyer($campagne['created_prenom'] . ' ' . $campagne['created_nom']) ?></td>
                                    </tr>
                                    <tr>
                                        <td>Date creation</td>
                                        <td><?= formatDateTime($campagne['created_at']) ?></td>
                                    </tr>
                                </table>
                                
                                <?php if (!empty($provinces_nationales)): ?>
                                <hr>
                                <h6><i class="bi bi-geo-alt"></i> Provinces participantes :</h6>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php foreach ($provinces_nationales as $prov): ?>
                                    <span class="badge bg-secondary"><?= nettoyer($prov['nom']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($campagne['description']): ?>
                                <hr>
                                <p class="text-muted"><?= nl2br(nettoyer($campagne['description'])) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Etablissements -->
                    <div class="col-12 col-lg-8">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="bi bi-building"></i> Etablissements participants</h5>
                                <a href="<?= url('pages/campagnes/etablissements.php') ?>?id=<?= $campagne_id ?>" class="btn btn-sm btn-outline-primary">
                                    Gerer les etablissements
                                </a>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Etablissement</th>
                                            <th>Ville</th>
                                            <th>Point focal</th>
                                            <th>Statut</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($etablissements as $e): ?>
                                        <tr>
                                            <td>
                                                <strong><?= nettoyer($e['etablissement_nom']) ?></strong><br>
                                                <small class="text-muted"><?= nettoyer($e['etablissement_code']) ?></small>
                                            </td>
                                            <td><?= nettoyer($e['ville_nom']) ?></td>
                                            <td>
                                                <?php if ($e['focal_prenom']): ?>
                                                <?= nettoyer($e['focal_prenom'] . ' ' . $e['focal_nom']) ?>
                                                <?php else: ?>
                                                <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= 
                                                    $e['statut'] === 'valide' ? 'success' : 
                                                    ($e['statut'] === 'complete' ? 'info' : 
                                                    ($e['statut'] === 'en_cours' ? 'warning' : 'secondary')) 
                                                ?>">
                                                    <?= str_replace('_', ' ', ucfirst($e['statut'])) ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php if (empty($etablissements)): ?>
                            <div class="card-body text-center py-4 text-muted">
                                Aucun etablissement associe
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Enquêtes liées -->
                        <?php if (!empty($enquetes)): ?>
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="bi bi-clipboard-data"></i> Enquetes realisees</h5>
                            </div>
                            <div class="list-group list-group-flush">
                                <?php foreach (array_slice($enquetes, 0, 5) as $enq): ?>
                                <a href="<?= url('pages/enquetes/detail.php') ?>?id=<?= $enq['id'] ?>" class="list-group-item list-group-item-action">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1"><?= nettoyer($enq['etablissement_nom']) ?></h6>
                                        <span class="badge bg-<?= $enq['statut'] === 'valide' ? 'success' : 'warning' ?>">
                                            <?= $enq['statut'] ?>
                                        </span>
                                    </div>
                                    <p class="mb-1 text-muted">
                                        <?= formatDate($enq['date_enquete']) ?> | 
                                        <?= formatNombre($enq['effectif_enquete']) ?> eleves
                                    </p>
                                </a>
                                <?php endforeach; ?>
                                
                                <?php if (count($enquetes) > 5): ?>
                                <div class="list-group-item text-center">
                                    <a href="<?= url('pages/enquetes/liste.php') ?>?campagne=<?= $campagne_id ?>" class="text-decoration-none">
                                        Voir les <?= count($enquetes) ?> enquetes
                                    </a>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
