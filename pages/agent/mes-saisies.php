<?php
/**
 * Espace Agent Recenseur — Liste complète de mes saisies
 */
define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();
global $pdo;
$uid  = getUtilisateurId();
$user = getUtilisateurConnecte();

// Filtres
$f_date_debut = $_GET['date_debut'] ?? '';
$f_date_fin   = $_GET['date_fin']   ?? '';
$f_etab       = (int)($_GET['etab'] ?? 0);
$page         = max(1, (int)($_GET['page'] ?? 1));
$per_page     = 30;

$where  = ['re.saisi_par = ?'];
$params = [$uid];
if ($f_date_debut) { $where[] = 'DATE(re.date_saisie) >= ?'; $params[] = $f_date_debut; }
if ($f_date_fin)   { $where[] = 'DATE(re.date_saisie) <= ?'; $params[] = $f_date_fin; }
if ($f_etab)       { $where[] = 'ce.etablissement_id = ?';   $params[] = $f_etab; }

$wc = implode(' AND ', $where);

$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM reponses_eleves re
    JOIN campagne_etablissements ce ON re.campagne_etablissement_id = ce.id
    WHERE $wc");
$count_stmt->execute($params);
$total = (int)$count_stmt->fetchColumn();
$total_pages = max(1, ceil($total / $per_page));
$page = min($page, $total_pages);
$offset = ($page - 1) * $per_page;

$stmt = $pdo->prepare("SELECT re.id, re.numero_questionnaire, re.sexe, re.age, re.classe,
    re.tabac_experimente, re.tabac_fumeur_actif, re.substance_hallucinogene,
    re.date_saisie, et.nom as etab_nom, et.code as etab_code
    FROM reponses_eleves re
    JOIN campagne_etablissements ce ON re.campagne_etablissement_id = ce.id
    JOIN etablissements et ON ce.etablissement_id = et.id
    WHERE $wc ORDER BY re.date_saisie DESC LIMIT $per_page OFFSET $offset");
$stmt->execute($params);
$saisies = $stmt->fetchAll();

// Établissements pour filtre
$etabs_agent = $pdo->prepare("SELECT DISTINCT et.id, et.nom FROM reponses_eleves re
    JOIN campagne_etablissements ce ON re.campagne_etablissement_id = ce.id
    JOIN etablissements et ON ce.etablissement_id = et.id
    WHERE re.saisi_par = ? ORDER BY et.nom");
$etabs_agent->execute([$uid]);
$mes_etabs = $etabs_agent->fetchAll();

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes saisies — <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
    <style>
        body { background:#f0f2f5; }
        .navbar-agent { background:#1e2a3a !important; }
    </style>
</head>
<body>
<nav class="navbar navbar-dark navbar-agent fixed-top py-2">
    <div class="container-fluid">
        <a href="<?= url('pages/agent/accueil.php') ?>" class="navbar-brand fw-bold text-decoration-none">
            <i class="bi bi-arrow-left me-2"></i><?= APP_NAME ?> — Mes saisies
        </a>
        <div class="d-flex gap-2">
            <a href="<?= url('pages/agent/saisir.php') ?>" class="btn btn-sm btn-primary">
                <i class="bi bi-plus me-1"></i> Nouveau
            </a>
            <a href="<?= APP_URL ?>/logout.php" class="btn btn-sm btn-outline-light">
                <i class="bi bi-box-arrow-right"></i>
            </a>
        </div>
    </div>
</nav>

<div style="padding-top:56px">
    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?> m-3 mb-0 alert-dismissible fade show">
        <?= $flash['text'] ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="container-fluid p-3 p-md-4">
        <!-- Filtres -->
        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-body py-3">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="form-label small fw-semibold">Du</label>
                        <input type="date" name="date_debut" class="form-control form-control-sm" value="<?= htmlspecialchars($f_date_debut) ?>">
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="form-label small fw-semibold">Au</label>
                        <input type="date" name="date_fin" class="form-control form-control-sm" value="<?= htmlspecialchars($f_date_fin) ?>">
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-semibold">Établissement</label>
                        <select name="etab" class="form-select form-select-sm">
                            <option value="">Tous</option>
                            <?php foreach ($mes_etabs as $e): ?>
                            <option value="<?= $e['id'] ?>" <?= $f_etab == $e['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($e['nom']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            <i class="bi bi-funnel me-1"></i>Filtrer
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Résultats -->
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white d-flex align-items-center justify-content-between border-0">
                <span class="fw-semibold"><?= number_format($total) ?> saisie(s) trouvée(s)</span>
                <span class="text-muted small">Page <?= $page ?> / <?= $total_pages ?></span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>N° Questionnaire</th>
                            <th>Établissement</th>
                            <th class="text-center">Sexe</th>
                            <th class="text-center">Âge</th>
                            <th class="text-center">Classe</th>
                            <th class="text-center">Tabac</th>
                            <th class="text-center">Subst.</th>
                            <th class="text-end pe-3">Date saisie</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($saisies)): ?>
                        <tr><td colspan="9" class="text-center text-muted py-5">
                            <i class="bi bi-inbox fs-2 d-block mb-2 opacity-25"></i>
                            Aucune saisie pour ces critères.
                        </td></tr>
                        <?php else: ?>
                        <?php foreach ($saisies as $i => $r): ?>
                        <tr>
                            <td class="ps-3 text-muted small"><?= $offset + $i + 1 ?></td>
                            <td class="font-monospace small"><?= htmlspecialchars($r['numero_questionnaire'] ?? '—') ?></td>
                            <td class="small"><?= htmlspecialchars($r['etab_nom']) ?></td>
                            <td class="text-center">
                                <?= $r['sexe']==='M' ? '<span class="badge" style="background:#dbeafe;color:#1e40af">G</span>'
                                    : ($r['sexe']==='F' ? '<span class="badge" style="background:#fce7f3;color:#9d174d">F</span>' : '—') ?>
                            </td>
                            <td class="text-center small"><?= $r['age'] ? $r['age'].' ans' : '—' ?></td>
                            <td class="text-center"><span class="badge bg-light text-dark"><?= htmlspecialchars($r['classe'] ?? '—') ?></span></td>
                            <td class="text-center"><?= $r['tabac_fumeur_actif'] ? '<i class="bi bi-check-circle-fill text-danger"></i>' : '<i class="bi bi-dash-circle text-muted"></i>' ?></td>
                            <td class="text-center"><?= $r['substance_hallucinogene'] ? '<i class="bi bi-exclamation-triangle-fill text-warning"></i>' : '<i class="bi bi-dash-circle text-muted"></i>' ?></td>
                            <td class="text-end pe-3 text-muted small"><?= date('d/m/Y H:i', strtotime($r['date_saisie'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($total_pages > 1): ?>
            <div class="card-footer bg-white border-0">
                <nav>
                    <ul class="pagination pagination-sm mb-0 justify-content-center flex-wrap">
                        <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $p ?>&date_debut=<?= urlencode($f_date_debut) ?>&date_fin=<?= urlencode($f_date_fin) ?>&etab=<?= $f_etab ?>">
                                <?= $p ?>
                            </a>
                        </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
