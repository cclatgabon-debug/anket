<?php
/**
 * Analyse croisée — Hygiène Menstruelle
 */
define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();
global $pdo;
$utilisateur = getUtilisateurConnecte();

// ── Filtres ──────────────────────────────────────────────────────────────────
$f_province      = $_GET['province']      ?? '';
$f_ville         = $_GET['ville']         ?? '';
$f_etablissement = $_GET['etablissement'] ?? '';
$f_campagne      = $_GET['campagne']      ?? '';
$f_classe        = $_GET['classe']        ?? '';
$f_tranche_age   = $_GET['tranche_age']   ?? '';
$f_axe           = $_GET['axe']          ?? 'province'; // axe de croisement

$where  = ['1=1'];
$params = [];

if (aRole('coordinateur_provincial')) {
    $where[] = 'r.province_id = ?'; $params[] = $utilisateur['province_id'];
}

if ($f_province)      { $where[] = 'r.province_id = ?';      $params[] = $f_province; }
if ($f_ville)         { $where[] = 'r.ville_id = ?';         $params[] = $f_ville; }
if ($f_etablissement) { $where[] = 'r.etablissement_id = ?'; $params[] = $f_etablissement; }
if ($f_campagne)      { $where[] = 'ce.campagne_id = ?'; $params[] = $f_campagne; }
if ($f_classe)        { $where[] = 'r.classe = ?';           $params[] = $f_classe; }
if ($f_tranche_age)   { $where[] = 'r.tranche_age = ?';      $params[] = $f_tranche_age; }

$wc = implode(' AND ', $where);

$sql_base = "FROM reponses_hygiene_menstruelle r
    LEFT JOIN campagne_etablissements ce ON r.campagne_etablissement_id = ce.id
    LEFT JOIN etablissements et ON ce.etablissement_id = et.id
    LEFT JOIN provinces prov ON r.province_id = prov.id
    LEFT JOIN villes v ON r.ville_id = v.id
    WHERE $wc";

// Total
$s = $pdo->prepare("SELECT COUNT(*) $sql_base"); $s->execute($params);
$total = max(1, (int)$s->fetchColumn());
$pct = fn($v) => round((float)($v ?? 0) / $total * 100, 1);

// ── Indicateurs principaux ────────────────────────────────────────────────────
$s = $pdo->prepare("SELECT
    COUNT(*) as total,
    -- Difficultés
    SUM(r.difficulte_douleurs=1)                                           as n_douleurs,
    SUM(r.difficulte_manque_protections=1)                                 as n_manque_prot,
    SUM(r.difficulte_absence_toilettes=1)                                  as n_abs_toilettes,
    -- Absentéisme
    SUM(r.absenteisme_durant_regles IN ('oui','parfois'))                  as n_absenteisme,
    SUM(r.absenteisme_durant_regles = 'oui')                               as n_absenteisme_oui,
    AVG(r.nb_jours_absence_par_regles)                                     as moy_jours_abs,
    -- Infrastructure
    SUM(r.toilettes_separees_ecole=1)                                      as n_toilettes_sep,
    SUM(r.acces_eau_potable_ecole=1)                                       as n_eau_potable,
    SUM(r.espace_dedie_regles=1)                                           as n_espace,
    -- Connaissances
    SUM(r.connaissance_hygiene_men='oui')                                  as n_connaissance,
    SUM(r.formation_scolaire_hygiene='oui')                                as n_formation,
    SUM(r.connaissance_calcul_cycle=1)                                     as n_cycle,
    -- Précarité
    SUM(r.absence_protection_manque_argent IN ('r_guli_rement','a_chaque_cycle')) as n_precaire_reg,
    SUM(r.absence_protection_manque_argent IN ('rarement','r_guli_rement','a_chaque_cycle')) as n_precaire,
    SUM(r.recours_substitution='oui')                                      as n_substitution,
    SUM(r.anxiete_manque_moyens = 'oui')                                   as n_anxiete,
    -- Croyances
    SUM(r.sensibilisation_sur_regles=1)                                    as n_sensibilisees,
    SUM(r.interdits_durant_regles=1)                                       as n_interdits,
    -- Âge
    AVG(r.age_premieres_regles)                                            as moy_age_regles
    $sql_base");
$s->execute($params);
$stats = $s->fetch();

// ── Croisement par axe sélectionné ────────────────────────────────────────────
$axes = [
    'province'    => ['label'=>'Province',          'col'=>'prov.nom',    'join'=>''],
    'ville'       => ['label'=>'Ville',              'col'=>'v.nom',       'join'=>''],
    'classe'      => ['label'=>'Niveau scolaire',    'col'=>'r.classe',    'join'=>''],
    'tranche_age' => ['label'=>"Tranche d'âge",      'col'=>'r.tranche_age','join'=>''],
    'type_cycle'  => ['label'=>'Type de cycle',      'col'=>'r.type_cycle','join'=>''],
    'absenteisme' => ['label'=>'Absentéisme',        'col'=>'r.absenteisme_durant_regles','join'=>''],
    'methodes'    => ['label'=>'Méthodes protection','col'=>'r.methodes_utilisees','join'=>''],
    'mode_obtention'=>['label'=>"Mode d'obtention",  'col'=>'r.mode_obtention_serviettes','join'=>''],
];
$axe_col = $axes[$f_axe]['col'] ?? 'prov.nom';

$s = $pdo->prepare("SELECT
    $axe_col as axe_val,
    COUNT(*) as n,
    ROUND(SUM(r.difficulte_manque_protections=1)/COUNT(*)*100,1) as pct_manque_prot,
    ROUND(SUM(r.difficulte_douleurs=1)/COUNT(*)*100,1)           as pct_douleurs,
    ROUND(SUM(r.absenteisme_durant_regles IN ('oui','parfois'))/COUNT(*)*100,1) as pct_absenteisme,
    ROUND(SUM(r.toilettes_separees_ecole=1)/COUNT(*)*100,1)      as pct_toilettes,
    ROUND(SUM(r.connaissance_hygiene_men='oui')/COUNT(*)*100,1)  as pct_connaissance,
    ROUND(SUM(r.absence_protection_manque_argent IN ('r_guli_rement','a_chaque_cycle'))/COUNT(*)*100,1) as pct_precaire,
    ROUND(SUM(r.sensibilisation_sur_regles=1)/COUNT(*)*100,1)    as pct_sensibilisation,
    ROUND(AVG(r.age_premieres_regles),1)                         as moy_age
    $sql_base AND $axe_col IS NOT NULL
    GROUP BY $axe_col ORDER BY n DESC LIMIT 25");
$s->execute($params);
$croisement = $s->fetchAll();

// ── Croisement province × établissement ──────────────────────────────────────
$s = $pdo->prepare("SELECT
    prov.nom as province, et.nom as etablissement, COUNT(*) as n,
    ROUND(SUM(r.difficulte_manque_protections=1)/COUNT(*)*100,1) as pct_manque_prot,
    ROUND(SUM(r.difficulte_douleurs=1)/COUNT(*)*100,1)           as pct_douleurs,
    ROUND(SUM(r.absenteisme_durant_regles IN ('oui','parfois'))/COUNT(*)*100,1) as pct_absenteisme,
    ROUND(SUM(r.absence_protection_manque_argent IN ('r_guli_rement','a_chaque_cycle'))/COUNT(*)*100,1) as pct_precaire
    $sql_base AND prov.nom IS NOT NULL AND et.nom IS NOT NULL
    GROUP BY prov.id, et.id ORDER BY prov.nom, n DESC");
$s->execute($params);
$par_etab = $s->fetchAll();

// ── Listes filtres ────────────────────────────────────────────────────────────
$provinces_list = $pdo->query("SELECT DISTINCT p.id, p.nom FROM provinces p JOIN reponses_hygiene_menstruelle r ON p.id=r.province_id ORDER BY p.nom")->fetchAll();
$classes_list   = $pdo->query("SELECT DISTINCT classe FROM reponses_hygiene_menstruelle WHERE classe IS NOT NULL ORDER BY classe")->fetchAll(PDO::FETCH_COLUMN);
$tranches_list  = $pdo->query("SELECT DISTINCT tranche_age FROM reponses_hygiene_menstruelle WHERE tranche_age IS NOT NULL ORDER BY tranche_age")->fetchAll(PDO::FETCH_COLUMN);
$campagnes_list = $pdo->query("SELECT id, titre FROM campagnes WHERE type_enquete='hygiene_menstruelle' ORDER BY annee DESC")->fetchAll();

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analyse Croisée — Hygiène Menstruelle — <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<?php include __DIR__ . '/../../includes/navbar.php'; ?>
<div class="container-fluid">
<div class="row">
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<main class="col-12 col-md px-md-4 py-4">

<!-- En-tête hygiene -->
<div class="hm-page-header">
    <div>
        <h1><i class="bi bi-intersect me-2"></i>Analyse Croisée — Hygiène Menstruelle</h1>
        <div class="text-muted small"><?= number_format($total) ?> répondantes</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= url('pages/rapports/hygiene-menstruelle.php') ?>" class="btn btn-outline-light btn-sm">
            <i class="bi bi-speedometer2"></i> Tableau de bord
        </a>
        <a href="<?= url('pages/rapports/global-hygiene.php') ?>" class="btn btn-outline-light btn-sm">
            <i class="bi bi-file-earmark-bar-graph"></i> Rapport global
        </a>
        <a href="<?= url('pages/rapports/analyse-croisee.php') ?>" class="btn btn-outline-light btn-sm">
            <i class="bi bi-bar-chart-line"></i> Tabac
        </a>
        <button onclick="window.print()" class="btn btn-light btn-sm">
            <i class="bi bi-printer"></i>
        </button>
    </div>
</div>

<?php if ($flash): ?>
<div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'info') ?> alert-dismissible fade show">
    <?= htmlspecialchars($flash['message'] ?? $flash['text'] ?? '') ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Filtres -->
<form method="GET" class="card mb-4 hm-filter-card">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-2">
                <label class="form-label small fw-semibold mb-1">Axe de croisement</label>
                <select name="axe" class="form-select form-select-sm" onchange="this.form.submit()">
                    <?php foreach ($axes as $key => $ax): ?>
                    <option value="<?= $key ?>" <?= $f_axe===$key?'selected':'' ?>><?= $ax['label'] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-2">
                <label class="form-label small fw-semibold mb-1">Province</label>
                <select name="province" class="form-select form-select-sm">
                    <option value="">Toutes</option>
                    <?php foreach ($provinces_list as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= $f_province==$p['id']?'selected':'' ?>><?= htmlspecialchars($p['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Classe</label>
                <select name="classe" class="form-select form-select-sm">
                    <option value="">Toutes</option>
                    <?php foreach ($classes_list as $c): ?>
                    <option value="<?= htmlspecialchars($c) ?>" <?= $f_classe===$c?'selected':'' ?>><?= htmlspecialchars($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Tranche d'âge</label>
                <select name="tranche_age" class="form-select form-select-sm">
                    <option value="">Toutes</option>
                    <?php foreach ($tranches_list as $t): ?>
                    <option value="<?= htmlspecialchars($t) ?>" <?= $f_tranche_age===$t?'selected':'' ?>><?= htmlspecialchars($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-2">
                <label class="form-label small fw-semibold mb-1">Campagne</label>
                <select name="campagne" class="form-select form-select-sm">
                    <option value="">Toutes</option>
                    <?php foreach ($campagnes_list as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $f_campagne==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['titre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-1 align-items-end">
                <button type="submit" class="btn btn-sm flex-grow-1 text-white fw-semibold" style="background:var(--hm-primary)" title="Analyser"><i class="bi bi-search"></i> Analyser</button>
                <a href="?" class="btn btn-outline-secondary btn-sm" title="Réinitialiser"><i class="bi bi-x"></i></a>
            </div>
        </div>
    </div>
</form>

<!-- KPIs résumé -->
<div class="row g-2 mb-4">
<?php
$kpis2 = [
    ['v'=>number_format($total),                           'l'=>'Répondantes',            'c'=>'primary',   'i'=>'bi-people'],
    ['v'=>$pct($stats['n_manque_prot']).'%',               'l'=>'Manque protections',     'c'=>'danger',    'i'=>'bi-exclamation-triangle'],
    ['v'=>$pct($stats['n_douleurs']).'%',                  'l'=>'Douleurs',               'c'=>'danger',    'i'=>'bi-heartbreak'],
    ['v'=>$pct($stats['n_absenteisme']).'%',               'l'=>'Absentéisme',            'c'=>'warning',   'i'=>'bi-calendar-x'],
    ['v'=>$pct($stats['n_toilettes_sep']).'%',             'l'=>'Toilettes séparées',     'c'=>'success',   'i'=>'bi-door-open'],
    ['v'=>$pct($stats['n_precaire_reg']).'%',              'l'=>'Précarité régulière',    'c'=>'danger',    'i'=>'bi-wallet2'],
    ['v'=>$pct($stats['n_connaissance']).'%',              'l'=>'Connaissances hygiène',  'c'=>'info',      'i'=>'bi-book'],
    ['v'=>number_format((float)($stats['moy_age_regles']??0),1), 'l'=>'Âge moy. 1ères règles', 'c'=>'secondary','i'=>'bi-calendar3'],
];
foreach ($kpis2 as $k): ?>
<div class="col-6 col-md-3 col-xl-3">
    <div class="hm-kpi-card h-100">
        <div class="card-body py-2 px-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="kpi-lbl mb-1"><?= $k['l'] ?></div>
                    <div class="kpi-val text-<?= $k['c'] ?>"><?= $k['v'] ?></div>
                </div>
                <i class="bi <?= $k['i'] ?> text-<?= $k['c'] ?> kpi-icon"></i>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>
</div>

<!-- Graphique croisement -->
<?php if ($croisement): ?>
<div class="card shadow-sm mb-4">
    <div class="card-header hm-card-header">
        <i class="bi bi-bar-chart-steps text-danger"></i>
        Croisement par : <strong><?= $axes[$f_axe]['label'] ?? $f_axe ?></strong>
        <span class="badge bg-secondary ms-2"><?= count($croisement) ?> valeurs</span>
    </div>
    <div class="card-body"><canvas id="chartCroisement" height="<?= count($croisement)>10?'300':'200' ?>"></canvas></div>
</div>

<!-- Tableau croisement -->
<div class="card shadow-sm mb-4">
    <div class="card-header hm-card-header"><i class="bi bi-table"></i> Tableau de croisement détaillé</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped table-sm mb-0">
                <thead class="thead-hm">
                    <tr>
                        <th><?= $axes[$f_axe]['label'] ?? 'Valeur' ?></th>
                        <th class="text-center">n</th>
                        <th class="text-center">% total</th>
                        <th class="text-center">Manque prot.</th>
                        <th class="text-center">Douleurs</th>
                        <th class="text-center">Absentéisme</th>
                        <th class="text-center">Toilettes sep.</th>
                        <th class="text-center">Connaissance</th>
                        <th class="text-center">Précarité rég.</th>
                        <th class="text-center">Âge moy.</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($croisement as $row): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($row['axe_val'] ?? 'N/R') ?></td>
                    <td class="text-center"><?= number_format($row['n']) ?></td>
                    <td class="text-center text-muted"><?= round($row['n']/$total*100,1) ?>%</td>
                    <td class="text-center"><span class="badge bg-danger"><?= $row['pct_manque_prot'] ?>%</span></td>
                    <td class="text-center"><span class="badge bg-warning text-dark"><?= $row['pct_douleurs'] ?>%</span></td>
                    <td class="text-center"><span class="badge bg-secondary"><?= $row['pct_absenteisme'] ?>%</span></td>
                    <td class="text-center"><span class="badge bg-success"><?= $row['pct_toilettes'] ?>%</span></td>
                    <td class="text-center"><span class="badge bg-info text-dark"><?= $row['pct_connaissance'] ?>%</span></td>
                    <td class="text-center"><span class="badge bg-danger"><?= $row['pct_precaire'] ?>%</span></td>
                    <td class="text-center text-muted small"><?= $row['moy_age'] ?? '—' ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Tableau par établissement -->
<?php if ($par_etab): ?>
<div class="card shadow-sm mb-4">
    <div class="card-header hm-card-header d-flex justify-content-between">
        <span><i class="bi bi-building text-success"></i> Par établissement</span>
        <span class="badge bg-secondary"><?= count($par_etab) ?> établissements</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0 align-middle">
                <thead class="thead-hm">
                    <tr>
                        <th>Province</th>
                        <th>Établissement</th>
                        <th class="text-center">n</th>
                        <th class="text-center">Manque prot.</th>
                        <th class="text-center">Douleurs</th>
                        <th class="text-center">Absentéisme</th>
                        <th class="text-center">Précarité</th>
                    </tr>
                </thead>
                <tbody>
                <?php $last_prov = ''; foreach ($par_etab as $e): ?>
                <?php if ($e['province'] !== $last_prov): $last_prov = $e['province']; ?>
                <tr style="background:var(--hm-bg)">
                    <td colspan="7" class="fw-bold small" style="color:var(--hm-primary)">
                        <i class="bi bi-geo-alt"></i> <?= htmlspecialchars($e['province']) ?>
                    </td>
                </tr>
                <?php endif; ?>
                <tr>
                    <td class="text-muted small">—</td>
                    <td><?= htmlspecialchars($e['etablissement'] ?? 'N/R') ?></td>
                    <td class="text-center"><?= number_format($e['n']) ?></td>
                    <td class="text-center"><span class="badge bg-danger"><?= $e['pct_manque_prot'] ?>%</span></td>
                    <td class="text-center"><span class="badge bg-warning text-dark"><?= $e['pct_douleurs'] ?>%</span></td>
                    <td class="text-center"><span class="badge bg-secondary"><?= $e['pct_absenteisme'] ?>%</span></td>
                    <td class="text-center"><span class="badge bg-danger"><?= $e['pct_precaire'] ?>%</span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

</main>
</div><!-- row -->
</div><!-- container-fluid -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Palette charte HM
const HM_RED    = '#e11d48';
const HM_PINK   = '#fb7185';
const HM_DARK   = '#9f1239';
const HM_ORANGE = '#f97316';
const HM_YELLOW = '#eab308';
const HM_PURPLE = '#a855f7';

<?php if ($croisement): ?>
new Chart(document.getElementById('chartCroisement'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_map(fn($r)=>str_replace('_',' ',$r['axe_val']??'N/R'),$croisement)) ?>,
        datasets: [
            { label: 'Manque protections (%)', data: <?= json_encode(array_column($croisement,'pct_manque_prot')) ?>, backgroundColor: HM_RED,    borderRadius: 4 },
            { label: 'Douleurs (%)',            data: <?= json_encode(array_column($croisement,'pct_douleurs')) ?>,    backgroundColor: HM_ORANGE, borderRadius: 4 },
            { label: 'Absentéisme (%)',         data: <?= json_encode(array_column($croisement,'pct_absenteisme')) ?>, backgroundColor: HM_YELLOW, borderRadius: 4 },
            { label: 'Précarité (%)',           data: <?= json_encode(array_column($croisement,'pct_precaire')) ?>,    backgroundColor: HM_PURPLE, borderRadius: 4 },
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: { legend: { position: 'bottom', labels: { font: { size: 11 }, padding: 12 } } },
        scales: { y: { max: 100, grid: { color: '#f1f5f9' } } }
    }
});
<?php endif; ?>
</script>
</body>
</html>
