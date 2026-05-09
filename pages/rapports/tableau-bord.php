<?php
/**
 * Tableau de bord des statistiques — données réelles (reponses_eleves)
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();
global $pdo;
$utilisateur = getUtilisateurConnecte();

// =====================================================
// FILTRES
// =====================================================
$f_province      = $_GET['province']      ?? '';
$f_ville         = $_GET['ville']         ?? '';
$f_etablissement = $_GET['etablissement'] ?? '';
$f_campagne      = $_GET['campagne']      ?? '';
$f_annee         = $_GET['annee']         ?? '';
$f_type_etab     = $_GET['type_etab']     ?? '';
$f_niveau        = $_GET['niveau']        ?? '';
$f_sexe          = $_GET['sexe']          ?? '';

// =====================================================
// BASE JOIN : reponses_eleves → campagne_etablissements → etablissements → ...
// =====================================================
$where  = ['1=1'];
$params = [];

if (aRole('coordinateur_provincial')) {
    $where[] = 'et.province_id = ?'; $params[] = $utilisateur['province_id'];
} elseif (aRole('point_focal')) {
    $where[] = 're.campagne_etablissement_id IN (SELECT id FROM campagne_etablissements WHERE etablissement_id IN (SELECT id FROM etablissements WHERE id = ?))';
    $params[] = $utilisateur['etablissement_id'];
}

if ($f_province)      { $where[] = 'et.province_id = ?';         $params[] = $f_province; }
if ($f_ville)         { $where[] = 'et.ville_id = ?';            $params[] = $f_ville; }
if ($f_etablissement) { $where[] = 'et.id = ?';                  $params[] = $f_etablissement; }
if ($f_campagne)      { $where[] = 'ce.campagne_id = ?';         $params[] = $f_campagne; }
if ($f_annee)         { $where[] = 'c.annee = ?';                $params[] = $f_annee; }
if ($f_type_etab)     { $where[] = 'et.type_etablissement = ?';  $params[] = $f_type_etab; }
if ($f_niveau)        { $where[] = 're.classe = ?';              $params[] = $f_niveau; }
if ($f_sexe)          { $where[] = 're.sexe = ?';                $params[] = $f_sexe; }

$wc = implode(' AND ', $where);

$sql_base = "FROM reponses_eleves re
    JOIN campagne_etablissements ce ON re.campagne_etablissement_id = ce.id
    JOIN campagnes c  ON ce.campagne_id   = c.id
    JOIN etablissements et ON ce.etablissement_id = et.id
    JOIN provinces prov    ON et.province_id = prov.id
    LEFT JOIN villes v     ON et.ville_id    = v.id
    WHERE $wc";

// =====================================================
// STATISTIQUES GLOBALES
// =====================================================
$stmt = $pdo->prepare("SELECT COUNT(*) $sql_base");
$stmt->execute($params);
$effectif_total = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(DISTINCT et.id) $sql_base");
$stmt->execute($params);
$nb_etablissements = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(DISTINCT ce.campagne_id) $sql_base");
$stmt->execute($params);
$nb_campagnes = (int)$stmt->fetchColumn();

// Prévalences globales
$stmt = $pdo->prepare("SELECT
    COUNT(*) as total,
    SUM(re.tabac_experimente)              as tabac_exp,
    SUM(re.tabac_fumeur_actif)             as tabac_actif,
    SUM(re.tabac_sans_fumee)               as tabac_sf,
    SUM(re.chicha_experimente)             as chicha_exp,
    SUM(re.chicha_fumeur_actif)            as chicha_actif,
    SUM(re.puff_experimente)               as puff_exp,
    SUM(re.puff_fumeur_actif)              as puff_actif,
    SUM(re.vape_experimente)               as vape_exp,
    SUM(re.vape_fumeur_actif)              as vape_actif,
    SUM(re.kobolo_experimente)             as kobolo_exp,
    SUM(re.kobolo_consommateur_actif)      as kobolo_actif,
    SUM(re.cannabis_experimente)           as cannabis_exp,
    SUM(re.cannabis_consommateur_actif)    as cannabis_actif,
    SUM(re.substance_hallucinogene)        as hallucino,
    SUM(re.tabagisme_passif_expose)        as passif_exp,
    SUM(re.tabagisme_ecole)                as tabac_ecole,
    SUM(re.messages_anti_tabac)            as msg_anti,
    SUM(re.enseignement_tabac)             as ens_tabac,
    SUM(re.offre_gratuite_tabac)           as offre_tabac,
    SUM(re.tabac_tentative_arret)          as tentative_arret,
    SUM(re.cig_electronique_entendu)       as cig_entendu,
    SUM(IF(re.sexe='M',1,0))               as nb_garcons,
    SUM(IF(re.sexe='F',1,0))               as nb_filles
    $sql_base");
$stmt->execute($params);
$glob = $stmt->fetch(PDO::FETCH_ASSOC);
$total = max((int)$glob['total'], 1);

$pct = fn($v) => round((float)($v ?? 0) / $total * 100, 1);

$moyennes = [
    'avg_tabac'    => $pct($glob['tabac_actif']),
    'avg_chicha'   => $pct($glob['chicha_actif']),
    'avg_puff'     => $pct($glob['puff_actif']),
    'avg_vape'     => $pct($glob['vape_actif']),
    'avg_kobolo'   => $pct($glob['kobolo_actif']),
    'avg_cannabis' => $pct($glob['cannabis_actif']),
];

// Répartition par sexe
$par_sexe_detail = [
    ['meta_sexe' => 'M', 'nb' => (int)$glob['nb_garcons'], 'effectif' => (int)$glob['nb_garcons']],
    ['meta_sexe' => 'F', 'nb' => (int)$glob['nb_filles'],  'effectif' => (int)$glob['nb_filles']],
];

// Répartition par niveau scolaire
$stmt = $pdo->prepare("SELECT re.classe as meta_niveau, COUNT(*) as nb $sql_base AND re.classe IS NOT NULL GROUP BY re.classe ORDER BY FIELD(re.classe,'6eme','5eme','4eme','3eme','2nde','1ere','Tle')");
$stmt->execute($params);
$par_niveau = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Par tranche d'âge
$stmt = $pdo->prepare("SELECT re.tranche_age as tranche, COUNT(*) as nb,
    SUM(re.tabac_fumeur_actif) as tabac_actif
    $sql_base AND re.tranche_age IS NOT NULL GROUP BY re.tranche_age ORDER BY re.tranche_age");
$stmt->execute($params);
$par_age = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Par province
$stmt = $pdo->prepare("SELECT prov.id, prov.nom as province,
    COUNT(*) as nb_reponses,
    COUNT(DISTINCT et.id) as nb_etablissements,
    ROUND(SUM(re.tabac_fumeur_actif) / COUNT(*) * 100, 1) as tabac,
    ROUND(SUM(re.chicha_fumeur_actif) / COUNT(*) * 100, 1) as chicha,
    ROUND(SUM(re.kobolo_consommateur_actif) / COUNT(*) * 100, 1) as kobolo,
    ROUND(SUM(re.cannabis_consommateur_actif) / COUNT(*) * 100, 1) as cannabis
    $sql_base GROUP BY prov.id ORDER BY nb_reponses DESC");
$stmt->execute($params);
$par_province = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Par ville (si filtre province actif)
$par_ville = [];
if ($f_province || $f_ville) {
    $stmt = $pdo->prepare("SELECT COALESCE(v.nom, re.localite, 'Inconnue') as ville,
        COUNT(*) as nb_reponses,
        COUNT(DISTINCT et.id) as nb_etablissements,
        ROUND(SUM(re.tabac_fumeur_actif) / COUNT(*) * 100, 1) as tabac,
        ROUND(SUM(re.chicha_fumeur_actif) / COUNT(*) * 100, 1) as chicha
        $sql_base GROUP BY v.id ORDER BY nb_reponses DESC");
    $stmt->execute($params);
    $par_ville = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Par établissement
$par_etablissement = [];
if ($f_ville || $f_etablissement || $f_province) {
    $stmt = $pdo->prepare("SELECT et.nom as etablissement, et.code, et.type_etablissement,
        COUNT(*) as nb_reponses,
        ROUND(SUM(re.tabac_fumeur_actif) / COUNT(*) * 100, 1) as tabac,
        ROUND(SUM(re.chicha_fumeur_actif) / COUNT(*) * 100, 1) as chicha,
        ROUND(SUM(re.kobolo_consommateur_actif) / COUNT(*) * 100, 1) as kobolo,
        ROUND(SUM(re.substance_hallucinogene) / COUNT(*) * 100, 1) as hallucino
        $sql_base GROUP BY et.id ORDER BY nb_reponses DESC LIMIT 30");
    $stmt->execute($params);
    $par_etablissement = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Évolution par zone/localité
$stmt = $pdo->prepare("SELECT COALESCE(re.zone, 'N/A') as zone_nom, COUNT(*) as nb,
    ROUND(SUM(re.tabac_fumeur_actif)/COUNT(*)*100,1) as tabac
    $sql_base GROUP BY re.zone ORDER BY nb DESC LIMIT 10");
$stmt->execute($params);
$par_zone = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Données pour filtres
$all_provinces = $pdo->query("SELECT id, nom FROM provinces ORDER BY nom")->fetchAll();
$all_campagnes = $pdo->query("SELECT id, titre, annee FROM campagnes ORDER BY annee DESC")->fetchAll();
$annees = $pdo->query("SELECT DISTINCT annee FROM campagnes ORDER BY annee DESC")->fetchAll(PDO::FETCH_COLUMN);

$villes_filtre = [];
if ($f_province) {
    $s = $pdo->prepare("SELECT id, nom FROM villes WHERE province_id = ? ORDER BY nom");
    $s->execute([$f_province]);
    $villes_filtre = $s->fetchAll();
}
$etabs_filtre = [];
if ($f_ville) {
    $s = $pdo->prepare("SELECT id, nom FROM etablissements WHERE ville_id = ? ORDER BY nom");
    $s->execute([$f_ville]);
    $etabs_filtre = $s->fetchAll();
}

$flash = getFlashMessage();
$has_filters = $f_province || $f_ville || $f_etablissement || $f_campagne || $f_annee || $f_type_etab || $f_niveau || $f_sexe;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord statistiques - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        .progress-sm { height: 6px; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

            <main class="col-12 col-md px-md-4 py-4">

                <div class="tb-page-header mb-4">
                    <div>
                        <h1><i class="bi bi-bar-chart-line me-2"></i>Tabac &amp; Drogues</h1>
                        <div class="text-muted small"><?= number_format($effectif_total) ?> réponses individuelles</div>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="<?= url('pages/rapports/hygiene-menstruelle.php') ?>" class="btn btn-outline-light btn-sm">
                            <i class="bi bi-heart-pulse"></i> Hygiène Menstruelle
                        </a>
                        <a href="<?= url('pages/rapports/analyse-croisee.php') ?>" class="btn btn-outline-light btn-sm">
                            <i class="bi bi-table"></i> Analyse croisée
                        </a>
                        <a href="<?= url('pages/rapports/global.php') ?>" class="btn btn-outline-light btn-sm">
                            <i class="bi bi-file-earmark-bar-graph"></i> Rapport global
                        </a>
                    </div>
                </div>

                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($flash['message'] ?? $flash['text'] ?? '') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- ========== FILTRES ========== -->
                <div class="card mb-4 tb-filter-card">
                    <div class="card-body py-3">
                        <form method="GET" id="filterForm">
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-md-2">
                                    <label class="form-label small fw-semibold mb-1">Province</label>
                                    <select name="province" id="f_province" class="form-select form-select-sm" onchange="this.form.submit()">
                                        <option value="">Toutes</option>
                                        <?php foreach ($all_provinces as $p): ?>
                                        <option value="<?= $p['id'] ?>" <?= $f_province == $p['id'] ? 'selected' : '' ?>><?= nettoyer($p['nom']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-md-2">
                                    <label class="form-label small fw-semibold mb-1">Ville</label>
                                    <select name="ville" id="f_ville" class="form-select form-select-sm" onchange="this.form.submit()" <?= !$f_province ? 'disabled' : '' ?>>
                                        <option value="">Toutes</option>
                                        <?php foreach ($villes_filtre as $vi): ?>
                                        <option value="<?= $vi['id'] ?>" <?= $f_ville == $vi['id'] ? 'selected' : '' ?>><?= nettoyer($vi['nom']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-md-2">
                                    <label class="form-label small fw-semibold mb-1">Établissement</label>
                                    <select name="etablissement" class="form-select form-select-sm" onchange="this.form.submit()" <?= !$f_ville ? 'disabled' : '' ?>>
                                        <option value="">Tous</option>
                                        <?php foreach ($etabs_filtre as $et): ?>
                                        <option value="<?= $et['id'] ?>" <?= $f_etablissement == $et['id'] ? 'selected' : '' ?>><?= nettoyer($et['nom']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-md-2">
                                    <label class="form-label small fw-semibold mb-1">Campagne</label>
                                    <select name="campagne" class="form-select form-select-sm" onchange="this.form.submit()">
                                        <option value="">Toutes</option>
                                        <?php foreach ($all_campagnes as $ca): ?>
                                        <option value="<?= $ca['id'] ?>" <?= $f_campagne == $ca['id'] ? 'selected' : '' ?>><?= nettoyer($ca['titre']) ?> (<?= $ca['annee'] ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-md-1">
                                    <label class="form-label small fw-semibold mb-1">Année</label>
                                    <select name="annee" class="form-select form-select-sm" onchange="this.form.submit()">
                                        <option value="">Toutes</option>
                                        <?php foreach ($annees as $an): ?>
                                        <option value="<?= $an ?>" <?= $f_annee == $an ? 'selected' : '' ?>><?= $an ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-md-1">
                                    <label class="form-label small fw-semibold mb-1">Type étab.</label>
                                    <select name="type_etab" class="form-select form-select-sm" onchange="this.form.submit()">
                                        <option value="">Tous</option>
                                        <option value="lycee" <?= $f_type_etab === 'lycee' ? 'selected' : '' ?>>Lycée</option>
                                        <option value="college" <?= $f_type_etab === 'college' ? 'selected' : '' ?>>Collège</option>
                                        <option value="primaire" <?= $f_type_etab === 'primaire' ? 'selected' : '' ?>>Primaire</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-1">
                                    <label class="form-label small fw-semibold mb-1">Niveau</label>
                                    <select name="niveau" class="form-select form-select-sm" onchange="this.form.submit()">
                                        <option value="">Tous</option>
                                        <option value="6eme" <?= $f_niveau === '6eme' ? 'selected' : '' ?>>6ème</option>
                                        <option value="5eme" <?= $f_niveau === '5eme' ? 'selected' : '' ?>>5ème</option>
                                        <option value="4eme" <?= $f_niveau === '4eme' ? 'selected' : '' ?>>4ème</option>
                                        <option value="3eme" <?= $f_niveau === '3eme' ? 'selected' : '' ?>>3ème</option>
                                        <option value="2nde" <?= $f_niveau === '2nde' ? 'selected' : '' ?>>2nde</option>
                                        <option value="1ere" <?= $f_niveau === '1ere' ? 'selected' : '' ?>>1ère</option>
                                        <option value="Tle" <?= $f_niveau === 'Tle' ? 'selected' : '' ?>>Tle</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-1">
                                    <label class="form-label small fw-semibold mb-1">Sexe</label>
                                    <select name="sexe" class="form-select form-select-sm" onchange="this.form.submit()">
                                        <option value="">Tous</option>
                                        <option value="M" <?= $f_sexe === 'M' ? 'selected' : '' ?>>Garçons</option>
                                        <option value="F" <?= $f_sexe === 'F' ? 'selected' : '' ?>>Filles</option>
                                    </select>
                                </div>
                                <?php if ($has_filters): ?>
                                <div class="col-auto">
                                    <a href="<?= url('pages/rapports/tableau-bord.php') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-circle"></i> Réinitialiser</a>
                                </div>
                                <?php endif; ?>
                            </div>
                        </form>
                        <?php if ($has_filters): ?>
                        <div class="mt-2">
                            <small class="text-muted"><i class="bi bi-funnel-fill text-primary"></i> Filtres actifs :
                            <?php
                            $labels = [];
                            if ($f_province) $labels[] = 'Province';
                            if ($f_ville) $labels[] = 'Ville';
                            if ($f_etablissement) $labels[] = 'Établissement';
                            if ($f_campagne) $labels[] = 'Campagne';
                            if ($f_annee) $labels[] = 'Année '.$f_annee;
                            if ($f_type_etab) $labels[] = ucfirst($f_type_etab);
                            if ($f_niveau) $labels[] = $f_niveau;
                            echo implode(', ', array_map(fn($l) => "<span class='badge bg-primary'>$l</span>", $labels));
                            ?>
                            </small>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- ========== INDICATEURS PRINCIPAUX ========== -->
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-3">
                        <div class="card tb-kpi-card h-100">
                            <div class="card-body d-flex align-items-center justify-content-between gap-2 py-3">
                                <div>
                                    <div class="kpi-lbl">Réponses individuelles</div>
                                    <div class="kpi-val"><?= formatNombre($effectif_total) ?></div>
                                </div>
                                <i class="bi bi-person-lines-fill kpi-icon text-primary"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card tb-kpi-card h-100">
                            <div class="card-body d-flex align-items-center justify-content-between gap-2 py-3">
                                <div>
                                    <div class="kpi-lbl">Fumeurs tabac actifs</div>
                                    <div class="kpi-val text-danger"><?= $pct($glob['tabac_actif']) ?>%</div>
                                </div>
                                <i class="bi bi-fire kpi-icon text-danger"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card tb-kpi-card h-100">
                            <div class="card-body d-flex align-items-center justify-content-between gap-2 py-3">
                                <div>
                                    <div class="kpi-lbl">Établissements couverts</div>
                                    <div class="kpi-val text-success"><?= formatNombre($nb_etablissements) ?></div>
                                </div>
                                <i class="bi bi-building kpi-icon text-success"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card tb-kpi-card h-100">
                            <div class="card-body d-flex align-items-center justify-content-between gap-2 py-3">
                                <div>
                                    <div class="kpi-lbl">Campagnes incluses</div>
                                    <div class="kpi-val text-warning"><?= formatNombre($nb_campagnes) ?></div>
                                </div>
                                <i class="bi bi-calendar-check kpi-icon text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ========== PRÉVALENCES DES SUBSTANCES ========== -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header tb-card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-activity"></i> Prévalence des substances (moyenne %)</h5>
                        <small class="text-muted">Basé sur <?= formatNombre($effectif_total) ?> réponses individuelles</small>
                    </div>
                    <div class="card-body">
                        <?php
                        $substances = [
                            ['label' => 'Tabac (cigarette)',   'key' => 'avg_tabac',    'color' => 'danger',   'icon' => 'bi-smoke'],
                            ['label' => 'Chicha / Narguilé',   'key' => 'avg_chicha',   'color' => 'warning',  'icon' => 'bi-wind'],
                            ['label' => 'Puff / Jetable',      'key' => 'avg_puff',     'color' => 'info',     'icon' => 'bi-cloud'],
                            ['label' => 'Cigarette électronique (VAPE)', 'key' => 'avg_vape', 'color' => 'primary', 'icon' => 'bi-lightning'],
                            ['label' => 'Kobolo',              'key' => 'avg_kobolo',   'color' => 'dark',     'icon' => 'bi-capsule'],
                            ['label' => 'Cannabis',            'key' => 'avg_cannabis', 'color' => 'success',  'icon' => 'bi-tree'],
                        ];
                        ?>
                        <div class="row g-3">
                            <?php foreach ($substances as $s): 
                                $val = round($moyennes[$s['key']] ?? 0, 1);
                            ?>
                            <div class="col-md-4 col-6">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="small"><i class="bi <?= $s['icon'] ?>"></i> <?= $s['label'] ?></span>
                                    <strong class="text-<?= $s['color'] ?>"><?= $val ?>%</strong>
                                </div>
                                <div class="progress progress-sm">
                                    <div class="progress-bar bg-<?= $s['color'] ?>" style="width: <?= min($val * 3, 100) ?>%"></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- ========== GRAPHIQUES ========== -->
                <div class="row g-3 mb-4">
                    <div class="col-12 col-lg-5">
                        <div class="card shadow-sm h-100">
                            <div class="card-header tb-card-header">
                                <h6 class="mb-0"><i class="bi bi-bar-chart-fill"></i> Comparaison des substances</h6>
                            </div>
                            <div class="card-body">
                                <canvas id="substancesChart" style="max-height:220px"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-lg-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header tb-card-header">
                                <h6 class="mb-0"><i class="bi bi-pie-chart-fill"></i> Répartition par sexe</h6>
                            </div>
                            <div class="card-body d-flex flex-column align-items-center justify-content-center">
                                <canvas id="sexeChart" style="max-height:200px"></canvas>
                                <div class="mt-2 d-flex gap-3">
                                    <?php foreach ($par_sexe_detail as $sx): ?>
                                    <span class="badge bg-<?= $sx['meta_sexe'] === 'M' ? 'primary' : 'danger' ?> badge-substance">
                                        <?= $sx['meta_sexe'] === 'M' ? '♂ Garçons' : '♀ Filles' ?> : <?= formatNombre($sx['effectif']) ?>
                                    </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-lg-3">
                        <div class="card shadow-sm h-100">
                            <div class="card-header tb-card-header">
                                <h6 class="mb-0"><i class="bi bi-graph-up"></i> Évolution annuelle</h6>
                            </div>
                            <div class="card-body">
                                <canvas id="anneeChart" style="max-height:200px"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ========== TABLEAU PAR PROVINCE ========== -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header tb-card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0"><i class="bi bi-map"></i> Statistiques par province</h6>
                        <span class="badge" style="background:var(--tb-primary)"><?= count($par_province) ?> province(s)</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover table-striped table-sm mb-0 align-middle">
                            <thead class="thead-tb">
                                <tr>
                                    <th>Province</th>
                                    <th class="text-center">Réponses</th>
                                    <th class="text-center">Établissements</th>
                                    <th class="text-center">Tabac %</th>
                                    <th class="text-center">Chicha %</th>
                                    <th class="text-center">Kobolo %</th>
                                    <th class="text-center">Cannabis %</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($par_province)): ?>
                                <tr><td colspan="8" class="text-center text-muted py-4">Aucune donnée pour les filtres sélectionnés</td></tr>
                                <?php endif; ?>
                                <?php foreach ($par_province as $row): ?>
                                <tr>
                                    <td class="fw-semibold"><?= nettoyer($row['province']) ?></td>
                                    <td class="text-center"><?= formatNombre($row['nb_reponses']) ?></td>
                                    <td class="text-center"><?= formatNombre($row['nb_etablissements']) ?></td>
                                    <td class="text-center"><span class="badge bg-danger"><?= $row['tabac'] ?>%</span></td>
                                    <td class="text-center"><span class="badge bg-warning text-dark"><?= $row['chicha'] ?>%</span></td>
                                    <td class="text-center"><span class="badge bg-dark"><?= $row['kobolo'] ?>%</span></td>
                                    <td class="text-center"><span class="badge bg-success"><?= $row['cannabis'] ?>%</span></td>
                                    <td>
                                        <a href="?province=<?= $row['id'] ?>" class="btn btn-xs btn-outline-primary btn-sm" title="Filtrer cette province">
                                            <i class="bi bi-funnel"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- ========== TABLEAU PAR VILLE (si filtre province actif) ========== -->
                <?php if (!empty($par_ville)): ?>
                <div class="card shadow-sm mb-4">
                    <div class="card-header tb-card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0"><i class="bi bi-geo-alt"></i> Statistiques par ville</h6>
                        <span class="badge" style="background:var(--tb-primary)"><?= count($par_ville) ?> ville(s)</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover table-striped table-sm mb-0 align-middle">
                            <thead class="thead-tb">
                                <tr>
                                    <th>Ville</th>
                                    <th class="text-center">Réponses</th>
                                    <th class="text-center">Établissements</th>
                                    <th class="text-center">Tabac %</th>
                                    <th class="text-center">Chicha %</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($par_ville as $row): ?>
                                <tr>
                                    <td class="fw-semibold"><?= nettoyer($row['ville']) ?></td>
                                    <td class="text-center"><?= formatNombre($row['nb_reponses']) ?></td>
                                    <td class="text-center"><?= formatNombre($row['nb_etablissements']) ?></td>
                                    <td class="text-center"><span class="badge bg-danger"><?= $row['tabac'] ?>%</span></td>
                                    <td class="text-center"><span class="badge bg-dark"><?= $row['chicha'] ?>%</span></td>
                                    <td>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['ville' => $row['ville'] ?? ''])) ?>" class="btn btn-sm btn-outline-secondary">
                                            <i class="bi bi-funnel"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

                <!-- ========== TABLEAU PAR ÉTABLISSEMENT (si filtre actif) ========== -->
                <?php if (!empty($par_etablissement)): ?>
                <div class="card shadow-sm mb-4">
                    <div class="card-header tb-card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0"><i class="bi bi-building"></i> Statistiques par établissement</h6>
                        <span class="badge" style="background:var(--tb-primary)"><?= count($par_etablissement) ?> établissements</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover table-striped table-sm mb-0 align-middle">
                            <thead class="thead-tb">
                                <tr>
                                    <th>Établissement</th>
                                    <th>Type</th>
                                    <th class="text-center">Réponses</th>
                                    <th class="text-center">Tabac %</th>
                                    <th class="text-center">Chicha %</th>
                                    <th class="text-center">Kobolo %</th>
                                    <th class="text-center">Halluci. %</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($par_etablissement as $row): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= nettoyer($row['etablissement']) ?></div>
                                        <small class="text-muted"><?= nettoyer($row['code']) ?></small>
                                    </td>
                                    <td><span class="badge bg-secondary"><?= ucfirst($row['type_etablissement']) ?></span></td>
                                    <td class="text-center"><?= formatNombre($row['nb_reponses']) ?></td>
                                    <td class="text-center"><span class="badge bg-danger"><?= $row['tabac'] ?>%</span></td>
                                    <td class="text-center"><span class="badge bg-warning text-dark"><?= $row['chicha'] ?>%</span></td>
                                    <td class="text-center"><span class="badge bg-dark"><?= $row['kobolo'] ?>%</span></td>
                                    <td class="text-center"><span class="badge bg-info text-dark"><?= $row['hallucino'] ?>%</span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

                <!-- ========== INDICATEURS COMPLÉMENTAIRES ========== -->
                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-3">
                        <div class="card shadow-sm border-start border-4 border-warning">
                            <div class="card-body py-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div><div class="small text-muted">Tabagisme passif</div><div class="fw-bold fs-5"><?= $pct($glob['passif_exp']) ?>%</div></div>
                                    <i class="bi bi-wind text-warning fs-3"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="card shadow-sm border-start border-4 border-info">
                            <div class="card-body py-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div><div class="small text-muted">Substances hallucinogènes</div><div class="fw-bold fs-5"><?= $pct($glob['hallucino']) ?>%</div></div>
                                    <i class="bi bi-capsule text-info fs-3"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="card shadow-sm border-start border-4 border-success">
                            <div class="card-body py-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div><div class="small text-muted">Tentatives d'arrêt</div><div class="fw-bold fs-5"><?= $pct($glob['tentative_arret']) ?>%</div></div>
                                    <i class="bi bi-heart-pulse text-success fs-3"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="card shadow-sm border-start border-4 border-secondary">
                            <div class="card-body py-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div><div class="small text-muted">Offre gratuite tabac</div><div class="fw-bold fs-5"><?= $pct($glob['offre_tabac']) ?>%</div></div>
                                    <i class="bi bi-gift text-secondary fs-3"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ========== TABLEAU PAR NIVEAU SCOLAIRE ========== -->
                <?php if (!empty($par_niveau)): ?>
                <div class="card shadow-sm mb-4">
                    <div class="card-header tb-card-header">
                        <h6 class="mb-0"><i class="bi bi-mortarboard"></i> Statistiques par niveau scolaire</h6>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover table-striped table-sm mb-0 align-middle">
                            <thead class="thead-tb">
                                <tr>
                                    <th>Niveau</th>
                                    <th class="text-center">Élèves</th>
                                    <th class="text-center">%</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($par_niveau as $row): ?>
                                <tr>
                                    <td class="fw-semibold"><?= nettoyer($row['meta_niveau']) ?></td>
                                    <td class="text-center"><?= formatNombre($row['nb']) ?></td>
                                    <td class="text-center"><?= round($row['nb']/$total*100,1) ?>%</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

                <!-- ========== TABLEAU PAR TRANCHE D'ÂGE ========== -->
                <?php if (!empty($par_age)): ?>
                <div class="card shadow-sm mb-4">
                    <div class="card-header tb-card-header">
                        <h6 class="mb-0"><i class="bi bi-calendar3"></i> Statistiques par tranche d'âge</h6>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover table-striped table-sm mb-0 align-middle">
                            <thead class="thead-tb">
                                <tr><th>Tranche</th><th class="text-center">Nb</th><th class="text-center">%</th><th class="text-center">Tabac %</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($par_age as $row): ?>
                                <tr>
                                    <td class="fw-semibold"><?= nettoyer($row['tranche']) ?></td>
                                    <td class="text-center"><?= formatNombre($row['nb']) ?></td>
                                    <td class="text-center"><?= round($row['nb']/$total*100,1) ?>%</td>
                                    <td class="text-center"><span class="badge bg-danger"><?= $row['nb'] > 0 ? round($row['tabac_actif']/$row['nb']*100,1) : 0 ?>%</span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= APP_URL ?>/assets/js/main.js"></script>
<script>
    // ---- Graphique substances ----
    new Chart(document.getElementById('substancesChart'), {
        type: 'bar',
        data: {
            labels: ['Tabac', 'Chicha', 'Puff', 'VAPE', 'Kobolo', 'Cannabis'],
            datasets: [{
                label: 'Prévalence (%)',
                data: [
                    <?= $moyennes['avg_tabac'] ?>,
                    <?= $moyennes['avg_chicha'] ?>,
                    <?= $moyennes['avg_puff'] ?>,
                    <?= $moyennes['avg_vape'] ?>,
                    <?= $moyennes['avg_kobolo'] ?>,
                    <?= $moyennes['avg_cannabis'] ?>
                ],
                backgroundColor: ['#ef4444','#f59e0b','#3b82f6','#8b5cf6','#1f2937','#059669'],
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { callback: v => v + '%' } } }
        }
    });

    // ---- Graphique sexe ----
    <?php
    $sexe_labels = [];
    $sexe_vals   = [];
    foreach ($par_sexe_detail as $sx) {
        $sexe_labels[] = $sx['meta_sexe'] === 'M' ? 'Garçons' : 'Filles';
        $sexe_vals[]   = (int)$sx['nb'];
    }
    ?>
    new Chart(document.getElementById('sexeChart'), {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($sexe_labels) ?>,
            datasets: [{ data: <?= json_encode($sexe_vals) ?>, backgroundColor: ['#3b82f6','#ec4899'], borderWidth: 2 }]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom', labels: { font: { size: 11 } } } },
            cutout: '65%'
        }
    });

    // ---- Graphique évolution annuelle ----
    new Chart(document.getElementById('anneeChart'), {
        type: 'line',
        data: {
            labels: <?= json_encode(array_column($par_zone, 'zone_nom')) ?>,
            datasets: [{
                label: 'Nb réponses',
                data: <?= json_encode(array_map('intval', array_column($par_zone, 'nb'))) ?>,
                borderColor: '#667eea',
                backgroundColor: 'rgba(102,126,234,.15)',
                tension: .4,
                fill: true,
                pointRadius: 5
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true } }
        }
    });
    </script>
</body>
</html>

