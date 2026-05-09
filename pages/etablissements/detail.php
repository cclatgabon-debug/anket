<?php
/**
 * Détail d'un établissement
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();

global $pdo;
$utilisateur = getUtilisateurConnecte();

$id = (int)($_GET['id'] ?? 0);

if ($id === 0) {
    setFlashMessage('Établissement non trouvé', 'danger');
    rediriger('pages/etablissements/liste.php');
    exit;
}

// Récupérer l'établissement
$stmt = $pdo->prepare("SELECT e.*, p.nom as province_nom, p.code as province_code, v.nom as ville_nom
                       FROM etablissements e 
                       LEFT JOIN provinces p ON e.province_id = p.id
                       LEFT JOIN villes v ON e.ville_id = v.id
                       WHERE e.id = ?");
$stmt->execute([$id]);
$etablissement = $stmt->fetch();

if (!$etablissement) {
    setFlashMessage('Établissement non trouvé', 'danger');
    rediriger('pages/etablissements/liste.php');
    exit;
}

// Vérifier les permissions pour coordinateur provincial
if (aRole('coordinateur_provincial') && $etablissement['province_id'] != $utilisateur['province_id']) {
    setFlashMessage('Vous n\'avez pas accès à cet établissement', 'danger');
    rediriger('pages/etablissements/liste.php');
    exit;
}

// Récupérer les campagnes associées
$stmt = $pdo->prepare("SELECT ce.*, c.titre as campagne_titre, c.annee, c.statut,
                       (SELECT COUNT(*) FROM enquetes WHERE campagne_etablissement_id = ce.id) as nb_enquetes
                       FROM campagne_etablissements ce
                       JOIN campagnes c ON ce.campagne_id = c.id
                       WHERE ce.etablissement_id = ?
                       ORDER BY c.annee DESC");
$stmt->execute([$id]);
$campagnes = $stmt->fetchAll();

// Récupérer les enquêtes récentes
$stmt = $pdo->prepare("SELECT en.*, c.titre as campagne_titre, c.annee
                       FROM enquetes en
                       JOIN campagne_etablissements ce ON en.campagne_etablissement_id = ce.id
                       JOIN campagnes c ON ce.campagne_id = c.id
                       WHERE ce.etablissement_id = ?
                       ORDER BY en.date_saisie DESC
                       LIMIT 10");
$stmt->execute([$id]);
$enquetes = $stmt->fetchAll();

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détail - <?= htmlspecialchars($etablissement['nom']) ?> - <?= APP_NAME ?></title>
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
                <!-- Breadcrumb -->
                <nav aria-label="breadcrumb" class="mb-3">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="<?= url('dashboard.php') ?>">Tableau de bord</a></li>
                        <li class="breadcrumb-item"><a href="<?= url('pages/etablissements/liste.php') ?>">Établissements</a></li>
                        <li class="breadcrumb-item active"><?= htmlspecialchars($etablissement['nom']) ?></li>
                    </ol>
                </nav>
                
                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
                    <?= $flash['text'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-start mb-4">
                    <div>
                        <h3><i class="bi bi-building"></i> <?= htmlspecialchars($etablissement['nom']) ?></h3>
                        <p class="text-muted mb-0">
                            <span class="badge bg-secondary"><?= htmlspecialchars($etablissement['code']) ?></span>
                            <span class="badge bg-info"><?= htmlspecialchars($etablissement['province_nom']) ?></span>
                            <span class="badge bg-light text-dark"><?= htmlspecialchars($etablissement['ville_nom']) ?></span>
                        </p>
                    </div>
                    <div class="btn-group">
                        <a href="<?= url('pages/etablissements/modifier.php') ?>?id=<?= $id ?>" class="btn btn-outline-primary">
                            <i class="bi bi-pencil"></i> Modifier
                        </a>
                        <a href="<?= url('pages/etablissements/liste.php') ?>" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Retour
                        </a>
                    </div>
                </div>
                
                <div class="row">
                    <!-- Informations générales -->
                    <div class="col-12 col-lg-4">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Informations</h5>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm table-borderless">
                                    <tr>
                                        <td class="text-muted">Type</td>
                                        <td><span class="badge bg-<?= getTypeBadgeColor($etablissement['type_etablissement']) ?>"><?= formatTypeEtablissement($etablissement['type_etablissement']) ?></span></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted">Cycle</td>
                                        <td><?= ucfirst($etablissement['cycle'] ?? 'Non spécifié') ?></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted">Effectif</td>
                                        <td><strong><?= number_format($etablissement['effectif_total'] ?? 0) ?></strong> élèves</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted">Milieu</td>
                                        <td><?= ucfirst($etablissement['milieu'] ?? 'Non spécifié') ?></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted">Adresse</td>
                                        <td><?= nl2br(htmlspecialchars($etablissement['adresse'] ?? 'Non renseignée')) ?></td>
                                    </tr>
                                    <?php if ($etablissement['telephone']): ?>
                                    <tr>
                                        <td class="text-muted">Téléphone</td>
                                        <td><?= htmlspecialchars($etablissement['telephone']) ?></td>
                                    </tr>
                                    <?php endif; ?>
                                    <?php if ($etablissement['email']): ?>
                                    <tr>
                                        <td class="text-muted">Email</td>
                                        <td><?= htmlspecialchars($etablissement['email']) ?></td>
                                    </tr>
                                    <?php endif; ?>
                                </table>
                            </div>
                        </div>
                        
                        <!-- Responsable -->
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="bi bi-person-badge"></i> Responsable</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($etablissement['responsable_nom']): ?>
                                <p class="mb-1"><strong><?= htmlspecialchars($etablissement['responsable_nom']) ?></strong></p>
                                <p class="text-muted mb-1"><?= htmlspecialchars($etablissement['responsable_fonction'] ?? '') ?></p>
                                <?php if ($etablissement['responsable_telephone']): ?>
                                <p class="mb-0"><i class="bi bi-telephone"></i> <?= htmlspecialchars($etablissement['responsable_telephone']) ?></p>
                                <?php endif; ?>
                                <?php else: ?>
                                <p class="text-muted mb-0">Aucun responsable renseigné</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Campagnes et Enquêtes -->
                    <div class="col-12 col-lg-8">
                        <!-- Campagnes -->
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="bi bi-calendar-event"></i> Campagnes (<?= count($campagnes) ?>)</h5>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Campagne</th>
                                            <th>Année</th>
                                            <th>Statut</th>
                                            <th class="text-center">Enquêtes</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($campagnes as $c): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($c['campagne_titre']) ?></td>
                                            <td><?= $c['annee'] ?></td>
                                            <td><span class="badge bg-<?= $c['statut'] === 'active' ? 'success' : ($c['statut'] === 'terminee' ? 'secondary' : 'warning') ?>"><?= ucfirst($c['statut']) ?></span></td>
                                            <td class="text-center"><?= $c['nb_enquetes'] ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                        <?php if (empty($campagnes)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-3">Aucune campagne associée</td>
                                        </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <!-- Enquêtes récentes -->
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="bi bi-clipboard-data"></i> Enquêtes récentes</h5>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover table-sm mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Code</th>
                                            <th>Campagne</th>
                                            <th>Date</th>
                                            <th>Statut</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($enquetes as $e): ?>
                                        <tr>
                                            <td><code><?= htmlspecialchars($e['code'] ?? 'ENQ-' . $e['id']) ?></code></td>
                                            <td><?= htmlspecialchars($e['campagne_titre']) ?> (<?= $e['annee'] ?>)</td>
                                            <td><?= formatDate($e['date_enquete']) ?></td>
                                            <td><span class="badge bg-<?= $e['statut'] === 'validee' ? 'success' : 'warning' ?>"><?= ucfirst($e['statut']) ?></span></td>
                                        </tr>
                                        <?php endforeach; ?>
                                        <?php if (empty($enquetes)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-3">Aucune enquête enregistrée</td>
                                        </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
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
<?php
// Fonctions helper
function getTypeBadgeColor($type) {
    return match($type) {
        'lycee' => 'primary',
        'college' => 'info',
        'technique' => 'warning',
        'prive' => 'success',
        default => 'secondary'
    };
}

function formatTypeEtablissement($type) {
    return match($type) {
        'lycee' => 'Lycée',
        'college' => 'Collège',
        'technique' => 'Technique',
        'prive' => 'Privé',
        default => ucfirst($type)
    };
}
?>
