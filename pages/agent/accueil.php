<?php
/**
 * Espace Agent Recenseur — Tableau de bord personnel
 */
define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();
// Tous les rôles ont accès à cet espace, mais la vue est optimisée pour agent_recenseur
global $pdo;
$uid  = getUtilisateurId();
$user = getUtilisateurConnecte();
$role = $_SESSION['role'] ?? '';

// ── Statistiques personnelles ──────────────────────────────────────────────
$stats = $pdo->prepare("SELECT
    COUNT(*)                                                   AS total,
    SUM(DATE(date_saisie) = CURDATE())                        AS aujourd_hui,
    SUM(YEARWEEK(date_saisie,1) = YEARWEEK(NOW(),1))          AS cette_semaine,
    SUM(MONTH(date_saisie) = MONTH(NOW()) AND YEAR(date_saisie)=YEAR(NOW())) AS ce_mois,
    MIN(date_saisie)                                           AS premiere_saisie,
    MAX(date_saisie)                                           AS derniere_saisie
    FROM reponses_eleves WHERE saisi_par = ?");
$stats->execute([$uid]);
$s = $stats->fetch();

// ── Saisies par jour (30 derniers jours) ──────────────────────────────────
$stmt = $pdo->prepare("SELECT DATE(date_saisie) as jour, COUNT(*) as n
    FROM reponses_eleves WHERE saisi_par = ? AND date_saisie >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(date_saisie) ORDER BY jour ASC");
$stmt->execute([$uid]);
$par_jour = $stmt->fetchAll();

// ── Saisies par semaine (12 semaines) ─────────────────────────────────────
$stmt2 = $pdo->prepare("SELECT YEARWEEK(date_saisie,1) as semaine,
    MIN(DATE(date_saisie)) as debut_sem, COUNT(*) as n
    FROM reponses_eleves WHERE saisi_par = ? AND date_saisie >= DATE_SUB(NOW(), INTERVAL 12 WEEK)
    GROUP BY YEARWEEK(date_saisie,1) ORDER BY semaine ASC");
$stmt2->execute([$uid]);
$par_semaine = $stmt2->fetchAll();

// ── Saisies par mois (6 mois) ─────────────────────────────────────────────
$stmt3 = $pdo->prepare("SELECT DATE_FORMAT(date_saisie,'%Y-%m') as mois,
    DATE_FORMAT(date_saisie,'%b %Y') as mois_label, COUNT(*) as n
    FROM reponses_eleves WHERE saisi_par = ? AND date_saisie >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(date_saisie,'%Y-%m') ORDER BY mois ASC");
$stmt3->execute([$uid]);
$par_mois = $stmt3->fetchAll();

// ── Campagne active ────────────────────────────────────────────────────────
$campagnes = $pdo->query("SELECT c.id, c.titre, c.statut FROM campagnes c
    WHERE c.statut IN ('active','preparation') ORDER BY c.id DESC LIMIT 3")->fetchAll();

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon espace saisie — <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        body { background: #f0f2f5; }
        .agent-header {
            background: linear-gradient(135deg, #1e2a3a 0%, #667eea 100%);
            color: #fff;
            padding: 1.5rem 2rem;
        }
        .kpi-card { border-radius: 12px; border: none; }
        .kpi-card .kpi-val { font-size: 2.2rem; font-weight: 700; line-height: 1.1; }
        .kpi-today  { background: linear-gradient(135deg,#10b981,#059669); color:#fff; }
        .kpi-week   { background: linear-gradient(135deg,#3b82f6,#2563eb); color:#fff; }
        .kpi-month  { background: linear-gradient(135deg,#f59e0b,#d97706); color:#fff; }
        .kpi-total  { background: linear-gradient(135deg,#8b5cf6,#7c3aed); color:#fff; }
        .btn-saisie {
            background: linear-gradient(135deg,#667eea,#764ba2);
            color:#fff; border:none; border-radius:12px;
            padding: 1rem 2rem; font-size:1.1rem; font-weight:600;
            transition: transform .15s, box-shadow .15s;
            display: flex; align-items: center; gap:.75rem;
        }
        .btn-saisie:hover { transform:translateY(-2px); box-shadow:0 8px 20px rgba(102,126,234,.4); color:#fff; }
        .navbar-agent { background: #1e2a3a !important; }
    </style>
</head>
<body>

<!-- Navbar simplifiée agent -->
<nav class="navbar navbar-dark navbar-agent fixed-top py-2">
    <div class="container-fluid">
        <span class="navbar-brand fw-bold">
            <i class="bi bi-bar-chart-fill me-2" style="color:#667eea"></i><?= APP_NAME ?>
            <small class="text-white-50 ms-2 fs-6">Espace saisie</small>
        </span>
        <div class="d-flex align-items-center gap-3">
            <span class="text-white-50 small d-none d-sm-inline">
                <i class="bi bi-person-circle me-1"></i>
                <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?>
            </span>
            <a href="<?= APP_URL ?>/logout.php" class="btn btn-sm btn-outline-light">
                <i class="bi bi-box-arrow-right"></i> Quitter
            </a>
        </div>
    </div>
</nav>

<div style="padding-top:56px">

    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?> alert-dismissible m-3 mb-0 fade show">
        <?= $flash['text'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Header agent -->
    <div class="agent-header">
        <div class="container-fluid">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <h4 class="mb-1 fw-bold">
                        <i class="bi bi-hand-wave me-2"></i>
                        Bonjour, <?= htmlspecialchars($user['prenom']) ?> !
                    </h4>
                    <p class="mb-0 opacity-75 small">
                        Vous êtes connecté(e) en tant qu'<strong><?= htmlspecialchars($role) ?></strong>.
                        <?php if (!empty($campagnes)): ?>
                        Campagne active : <strong><?= htmlspecialchars($campagnes[0]['titre']) ?></strong>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= url('pages/enquetes/questionnaire-tabac.php') ?>" class="btn btn-light btn-sm px-3">
                        <i class="bi bi-lungs me-1 text-danger"></i> Questionnaire Tabac
                    </a>
                    <a href="<?= url('pages/enquetes/questionnaire-hygiene.php') ?>" class="btn btn-light btn-sm px-3">
                        <i class="bi bi-heart-pulse me-1 text-danger"></i> Questionnaire HM
                    </a>
                    <a href="<?= url('pages/agent/saisir.php') ?>" class="btn-saisie text-decoration-none">
                        <i class="bi bi-plus-circle-fill fs-4"></i>
                        <span>Nouveau questionnaire</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid p-3 p-md-4">

        <!-- KPI row -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="card kpi-card kpi-today h-100 shadow-sm">
                    <div class="card-body text-center py-3">
                        <div class="kpi-val"><?= (int)$s['aujourd_hui'] ?></div>
                        <div class="small opacity-75 mt-1">Aujourd'hui</div>
                        <i class="bi bi-sun fs-3 opacity-25 mt-1"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card kpi-card kpi-week h-100 shadow-sm">
                    <div class="card-body text-center py-3">
                        <div class="kpi-val"><?= (int)$s['cette_semaine'] ?></div>
                        <div class="small opacity-75 mt-1">Cette semaine</div>
                        <i class="bi bi-calendar-week fs-3 opacity-25 mt-1"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card kpi-card kpi-month h-100 shadow-sm">
                    <div class="card-body text-center py-3">
                        <div class="kpi-val"><?= (int)$s['ce_mois'] ?></div>
                        <div class="small opacity-75 mt-1">Ce mois</div>
                        <i class="bi bi-calendar-month fs-3 opacity-25 mt-1"></i>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card kpi-card kpi-total h-100 shadow-sm">
                    <div class="card-body text-center py-3">
                        <div class="kpi-val"><?= number_format((int)$s['total']) ?></div>
                        <div class="small opacity-75 mt-1">Total cumulé</div>
                        <i class="bi bi-stack fs-3 opacity-25 mt-1"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Graphiques -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-lg-8">
                <div class="card shadow-sm border-0 rounded-3 h-100">
                    <div class="card-header bg-white fw-semibold border-0 pb-0">
                        <ul class="nav nav-tabs card-header-tabs" id="chartTabs">
                            <li class="nav-item"><button class="nav-link active" data-tab="jour">30 jours</button></li>
                            <li class="nav-item"><button class="nav-link" data-tab="semaine">Semaines</button></li>
                            <li class="nav-item"><button class="nav-link" data-tab="mois">Mois</button></li>
                        </ul>
                    </div>
                    <div class="card-body">
                        <canvas id="chartActivite" style="max-height:240px"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-4">
                <div class="card shadow-sm border-0 rounded-3 h-100">
                    <div class="card-header bg-white fw-semibold border-0">Informations</div>
                    <div class="card-body">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted small">Première saisie</span>
                                <strong class="small"><?= $s['premiere_saisie'] ? date('d/m/Y', strtotime($s['premiere_saisie'])) : '—' ?></strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted small">Dernière saisie</span>
                                <strong class="small"><?= $s['derniere_saisie'] ? date('d/m/Y H:i', strtotime($s['derniere_saisie'])) : '—' ?></strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span class="text-muted small">Rôle</span>
                                <span class="badge bg-primary"><?= htmlspecialchars($role) ?></span>
                            </li>
                        </ul>

                        <?php if (!empty($campagnes)): ?>
                        <div class="mt-3">
                            <p class="small fw-semibold text-muted text-uppercase mb-2">Campagnes actives</p>
                            <?php foreach ($campagnes as $c): ?>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge bg-success">Active</span>
                                <span class="small"><?= htmlspecialchars($c['titre']) ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <div class="d-grid mt-3 gap-2">
                            <a href="<?= url('pages/enquetes/questionnaire-tabac.php') ?>" class="btn btn-primary">
                                <i class="bi bi-lungs me-1"></i> Questionnaire Tabac
                            </a>
                            <a href="<?= url('pages/enquetes/questionnaire-hygiene.php') ?>" class="btn btn-danger">
                                <i class="bi bi-heart-pulse me-1"></i> Questionnaire Hygiène Mens.
                            </a>
                        </div>
                        <?php if (!aRole('agent_recenseur')): ?>
                        <div class="d-grid mt-2">
                            <a href="<?= APP_URL ?>/dashboard.php" class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-speedometer2 me-1"></i> Accéder au tableau de bord
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mes dernières saisies -->
        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-header bg-white d-flex align-items-center justify-content-between border-0">
                <span class="fw-semibold">Mes 20 dernières saisies</span>
                <a href="<?= url('pages/agent/mes-saisies.php') ?>" class="btn btn-sm btn-outline-primary">Voir tout</a>
            </div>
            <div class="table-responsive">
                <?php
                $recents = $pdo->prepare("SELECT re.id, re.numero_questionnaire, re.sexe, re.age, re.classe,
                    re.tabac_experimente, re.date_saisie, et.nom as etab_nom
                    FROM reponses_eleves re
                    JOIN campagne_etablissements ce ON re.campagne_etablissement_id = ce.id
                    JOIN etablissements et ON ce.etablissement_id = et.id
                    WHERE re.saisi_par = ? ORDER BY re.date_saisie DESC LIMIT 20");
                $recents->execute([$uid]);
                $derniers = $recents->fetchAll();
                ?>
                <table class="table table-sm table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">N° Questionnaire</th>
                            <th>Établissement</th>
                            <th class="text-center">Sexe</th>
                            <th class="text-center">Âge</th>
                            <th class="text-center">Classe</th>
                            <th class="text-center">Tabac</th>
                            <th class="text-end pe-3">Date saisie</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($derniers)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">
                            <i class="bi bi-inbox fs-3 d-block mb-2 opacity-25"></i>
                            Aucune saisie pour le moment. <a href="<?= url('pages/agent/saisir.php') ?>">Commencer maintenant →</a>
                        </td></tr>
                        <?php else: ?>
                        <?php foreach ($derniers as $r): ?>
                        <tr>
                            <td class="ps-3 font-monospace small"><?= htmlspecialchars($r['numero_questionnaire'] ?? '—') ?></td>
                            <td class="small"><?= htmlspecialchars($r['etab_nom']) ?></td>
                            <td class="text-center">
                                <?php if ($r['sexe'] === 'M'): ?>
                                    <span class="badge" style="background:#dbeafe;color:#1e40af">G</span>
                                <?php elseif ($r['sexe'] === 'F'): ?>
                                    <span class="badge" style="background:#fce7f3;color:#9d174d">F</span>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                            <td class="text-center small"><?= $r['age'] ? $r['age'].' ans' : '—' ?></td>
                            <td class="text-center"><span class="badge bg-light text-dark"><?= htmlspecialchars($r['classe'] ?? '—') ?></span></td>
                            <td class="text-center"><?= $r['tabac_experimente'] ? '<span class="badge bg-danger">Oui</span>' : '<span class="badge bg-success">Non</span>' ?></td>
                            <td class="text-end pe-3 text-muted small"><?= date('d/m/Y H:i', strtotime($r['date_saisie'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const jourData    = <?= json_encode($par_jour) ?>;
const semaineData = <?= json_encode($par_semaine) ?>;
const moisData    = <?= json_encode($par_mois) ?>;

const chartEl = document.getElementById('chartActivite');
let chart = null;

const palette = {
    bg: 'rgba(102,126,234,0.15)',
    border: '#667eea',
    point: '#667eea'
};

function buildChart(labels, data, labelStr) {
    if (chart) chart.destroy();
    chart = new Chart(chartEl, {
        type: 'line',
        data: {
            labels,
            datasets: [{
                label: labelStr,
                data,
                fill: true,
                backgroundColor: palette.bg,
                borderColor: palette.border,
                pointBackgroundColor: palette.point,
                pointRadius: 4,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1 } },
                x: { ticks: { maxTicksLimit: 10 } }
            }
        }
    });
}

buildChart(
    jourData.map(r => r.jour),
    jourData.map(r => +r.n),
    'Saisies / jour'
);

document.querySelectorAll('[data-tab]').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('[data-tab]').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        const tab = this.dataset.tab;
        if (tab === 'jour') {
            buildChart(jourData.map(r=>r.jour), jourData.map(r=>+r.n), 'Saisies / jour');
        } else if (tab === 'semaine') {
            buildChart(semaineData.map(r=>'Sem.'+r.semaine.toString().slice(4)), semaineData.map(r=>+r.n), 'Saisies / semaine');
        } else {
            buildChart(moisData.map(r=>r.mois_label), moisData.map(r=>+r.n), 'Saisies / mois');
        }
    });
});
</script>
</body>
</html>
