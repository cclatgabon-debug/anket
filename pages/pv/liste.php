<?php
/**
 * Liste des Procès-verbaux
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();

global $pdo;
$utilisateur = getUtilisateurConnecte();

$page = (int)($_GET['page'] ?? 1);
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

$where = ["e.statut = 'valide'"];
$params = [];

if (aRole('coordinateur_provincial')) {
    $where[] = "et.province_id = ?";
    $params[] = $utilisateur['province_id'];
} elseif (aRole('point_focal')) {
    $where[] = "e.saisi_par = ?";
    $params[] = $utilisateur['id'];
}

$where_clause = implode(' AND ', $where);

$count_sql = "SELECT COUNT(*) FROM enquetes e 
              JOIN campagne_etablissements ce ON e.campagne_etablissement_id = ce.id
              JOIN etablissements et ON ce.etablissement_id = et.id
              WHERE $where_clause";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total = $stmt->fetchColumn();

$sql = "SELECT e.*, c.titre as campagne_titre, c.annee,
        et.nom as etablissement_nom, et.code as etablissement_code,
        p.nom as province_nom,
        pv.id as pv_id, pv.numero as pv_numero, pv.date_generation as pv_date
        FROM enquetes e 
        JOIN campagne_etablissements ce ON e.campagne_etablissement_id = ce.id
        JOIN campagnes c ON ce.campagne_id = c.id
        JOIN etablissements et ON ce.etablissement_id = et.id
        JOIN provinces p ON et.province_id = p.id
        LEFT JOIN proces_verbaux pv ON e.id = pv.enquete_id
        WHERE $where_clause
        ORDER BY e.date_enquete DESC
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
    <title>Proces-verbaux - <?= APP_NAME ?></title>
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
                    <h1 class="h2"><i class="bi bi-file-earmark-text"></i> Proces-verbaux</h1>
                </div>

                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?>"><?= $flash['text'] ?></div>
                <?php endif; ?>

                <!-- Génération par ville / province -->
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="card border-primary border-opacity-25">
                            <div class="card-body">
                                <h6 class="fw-bold mb-2"><i class="bi bi-buildings me-1 text-primary"></i> Générer PV par Ville</h6>
                                <form method="GET" action="<?= url('pages/pv/generer-ville.php') ?>" class="row g-2" target="_blank">
                                    <div class="col-5">
                                        <select name="ville_id" class="form-select form-select-sm" required>
                                            <option value="">Choisir une ville...</option>
                                            <?php
                                            $villes = $pdo->query("SELECT v.id, v.nom, p.nom as province FROM villes v JOIN provinces p ON v.province_id=p.id ORDER BY p.nom, v.nom")->fetchAll();
                                            foreach ($villes as $v): ?>
                                            <option value="<?= $v['id'] ?>"><?= htmlspecialchars($v['nom']) ?> (<?= htmlspecialchars($v['province']) ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-5">
                                        <select name="campagne_id" class="form-select form-select-sm" required>
                                            <option value="">Choisir une campagne...</option>
                                            <?php
                                            $campagnes_pv = $pdo->query("SELECT id, titre, annee, type_enquete FROM campagnes ORDER BY created_at DESC")->fetchAll();
                                            foreach ($campagnes_pv as $c): ?>
                                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['titre']) ?> (<?= $c['annee'] ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-2 d-grid">
                                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-file-earmark-text me-1"></i> PV</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card border-success border-opacity-25">
                            <div class="card-body">
                                <h6 class="fw-bold mb-2"><i class="bi bi-geo-alt me-1 text-success"></i> Générer PV par Province</h6>
                                <form method="GET" action="<?= url('pages/pv/generer-province.php') ?>" class="row g-2" target="_blank">
                                    <div class="col-5">
                                        <select name="province_id" class="form-select form-select-sm" required>
                                            <option value="">Choisir une province...</option>
                                            <?php
                                            $provinces_pv = $pdo->query("SELECT id, nom FROM provinces ORDER BY nom")->fetchAll();
                                            foreach ($provinces_pv as $p): ?>
                                            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nom']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-5">
                                        <select name="campagne_id" class="form-select form-select-sm" required>
                                            <option value="">Choisir une campagne...</option>
                                            <?php foreach ($campagnes_pv as $c): ?>
                                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['titre']) ?> (<?= $c['annee'] ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-2 d-grid">
                                        <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-text me-1"></i> PV</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>N° PV</th>
                                    <th>Etablissement</th>
                                    <th>Campagne</th>
                                    <th>Date enquete</th>
                                    <th>Effectif</th>
                                    <th>PV genere</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($enquetes as $e): ?>
                                <tr>
                                    <td>
                                        <?php if ($e['pv_numero']): ?>
                                        <code><?= nettoyer($e['pv_numero']) ?></code>
                                        <?php else: ?>
                                        <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?= nettoyer($e['etablissement_nom']) ?></strong><br>
                                        <small class="text-muted"><?= nettoyer($e['province_nom']) ?></small>
                                    </td>
                                    <td><?= nettoyer($e['campagne_titre']) ?></td>
                                    <td><?= formatDate($e['date_enquete']) ?></td>
                                    <td><?= formatNombre($e['effectif_enquete']) ?></td>
                                    <td>
                                        <?php if ($e['pv_date']): ?>
                                        <span class="badge bg-success">
                                            <i class="bi bi-check"></i> <?= formatDate($e['pv_date']) ?>
                                        </span>
                                        <?php else: ?>
                                        <span class="badge bg-warning">Non genere</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="<?= url('pages/pv/generer.php') ?>?enquete_id=<?= $e['id'] ?>" class="btn btn-sm btn-outline-primary" target="_blank">
                                            <i class="bi bi-eye"></i> Voir
                                        </a>
                                        <a href="<?= url('pages/pv/generer.php') ?>?enquete_id=<?= $e['id'] ?>&download=1" class="btn btn-sm btn-outline-success">
                                            <i class="bi bi-download"></i> PDF
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if (empty($enquetes)): ?>
                    <div class="card-body text-center py-5 text-muted">
                        <i class="bi bi-inbox fs-1"></i>
                        <p class="mt-3">Aucune enquete validee disponible pour PV</p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($pagination['total_pages'] > 1): ?>
                    <div class="card-footer">
                        <nav>
                            <ul class="pagination justify-content-center mb-0">
                                <?php if ($pagination['has_prev']): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?= $page - 1 ?>">Precedent</a>
                                </li>
                                <?php endif; ?>
                                <li class="page-item active">
                                    <span class="page-link"><?= $page ?> / <?= $pagination['total_pages'] ?></span>
                                </li>
                                <?php if ($pagination['has_next']): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?= $page + 1 ?>">Suivant</a>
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
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
