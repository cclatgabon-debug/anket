<?php
/**
 * Tableau de bord principal
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

exigerConnexion();

$utilisateur = getUtilisateurConnecte();
$flash = getFlashMessage();

global $pdo;

// ── Déterminer la campagne active ─────────────────────────────────────────────
$campagne_active_id = null;
$campagne_active = $pdo->query("SELECT id FROM campagnes WHERE statut='active' LIMIT 1")->fetchColumn();
if ($campagne_active) {
    $campagne_active_id = (int)$campagne_active;
}

// ── Filtre par rôle ───────────────────────────────────────────────────────────
$where_base = "reponses_eleves re JOIN campagne_etablissements ce ON re.campagne_etablissement_id = ce.id";
$where_cond = "1=1";
$where_params = [];

if ($campagne_active_id) {
    $where_cond .= " AND ce.campagne_id = ?";
    $where_params[] = $campagne_active_id;
}

if (aRole('coordinateur_provincial')) {
    $where_cond .= " AND EXISTS (SELECT 1 FROM etablissements et WHERE et.id = ce.etablissement_id AND et.province_id = ?)";
    $where_params[] = $utilisateur['province_id'] ?? 0;
} elseif (aRole('point_focal')) {
    $where_cond .= " AND ce.etablissement_id = ?";
    $where_params[] = $utilisateur['etablissement_id'] ?? 0;
}

$sql_from = "FROM $where_base WHERE $where_cond";

// ── KPI tabac ─────────────────────────────────────────────────────────────
$kpi_query = "SELECT
    COUNT(*)                                                        AS total_reponses,
    SUM(DATE(re.date_saisie) = CURDATE())                          AS aujourd_hui,
    SUM(YEARWEEK(re.date_saisie,1) = YEARWEEK(NOW(),1))            AS cette_semaine,
    SUM(MONTH(re.date_saisie)=MONTH(NOW()) AND YEAR(re.date_saisie)=YEAR(NOW())) AS ce_mois,
    SUM(re.tabac_experimente)                                       AS nb_tabac,
    SUM(re.tabac_fumeur_actif)                                     AS nb_fumeur_actif,
    SUM(re.cannabis_experimente)                                   AS nb_cannabis,
    SUM(re.substance_hallucinogene)                                AS nb_substances,
    SUM(re.sexe='M')                                               AS nb_garcons,
    SUM(re.sexe='F')                                               AS nb_filles,
    ROUND(SUM(re.tabac_experimente)*100/NULLIF(COUNT(*),0),1)      AS pct_tabac,
    ROUND(SUM(re.tabac_fumeur_actif)*100/NULLIF(COUNT(*),0),1)    AS pct_fumeur,
    ROUND(SUM(re.cannabis_experimente)*100/NULLIF(COUNT(*),0),1)  AS pct_cannabis,
    ROUND(SUM(re.substance_hallucinogene)*100/NULLIF(COUNT(*),0),1) AS pct_substances
    $sql_from";

$stmt = $pdo->prepare($kpi_query);
$stmt->execute($where_params);
$kpi = $stmt->fetch();

// ── KPI hygiène menstruelle ────────────────────────────────────────────────
$where_base_hm = "reponses_hygiene_menstruelle rh JOIN campagne_etablissements ce ON rh.campagne_etablissement_id = ce.id";
$where_cond_hm = "1=1";
$where_params_hm = [];

if ($campagne_active_id) {
    $where_cond_hm .= " AND ce.campagne_id = ?";
    $where_params_hm[] = $campagne_active_id;
}

if (aRole('coordinateur_provincial')) {
    $where_cond_hm .= " AND EXISTS (SELECT 1 FROM etablissements et WHERE et.id = ce.etablissement_id AND et.province_id = ?)";
    $where_params_hm[] = $utilisateur['province_id'] ?? 0;
} elseif (aRole('point_focal')) {
    $where_cond_hm .= " AND ce.etablissement_id = ?";
    $where_params_hm[] = $utilisateur['etablissement_id'] ?? 0;
}

$sql_from_hm = "FROM $where_base_hm WHERE $where_cond_hm";

$kpi_hm_query = "SELECT
    COUNT(*)                                                          AS total_hm,
    SUM(DATE(rh.date_saisie) = CURDATE())                             AS hm_aujourd_hui,
    SUM(rh.absenteisme_durant_regles = 'oui')                          AS nb_absenteisme,
    SUM(rh.toilettes_separees_ecole = 1)                               AS nb_toilettes_ok,
    SUM(rh.difficulte_manque_protections = 1)                          AS nb_manque_prot,
    ROUND(SUM(rh.absenteisme_durant_regles='oui')*100/NULLIF(COUNT(*),0),1) AS pct_absenteisme
    $sql_from_hm";

$stmt_hm = $pdo->prepare($kpi_hm_query);
$stmt_hm->execute($where_params_hm);
$kpi_hm = $stmt_hm->fetch();
$kpi_hm = $kpi_hm ?: [];

$stats = [];
if (aRole('admin_national')) {
    $stats['campagnes_actives']    = $pdo->query("SELECT COUNT(*) FROM campagnes WHERE statut='active'")->fetchColumn();
    $stats['total_etablissements'] = $pdo->query("SELECT COUNT(*) FROM etablissements")->fetchColumn();
    $stats['agents_actifs']        = $pdo->query("SELECT COUNT(DISTINCT u.id) FROM utilisateurs u JOIN roles r ON u.role_id=r.id WHERE r.nom='agent_recenseur' AND u.actif=1")->fetchColumn();

    // Toutes les campagnes — tabac ET hygiène menstruelle
    $stmt = $pdo->query("SELECT c.id, c.titre, c.statut, c.annee, c.type_enquete,
        COALESCE(p.nom,'Nationale') as province_nom,
        (SELECT COUNT(*) FROM campagne_etablissements WHERE campagne_id=c.id) as nb_etablissements,
        (SELECT COUNT(*) FROM reponses_eleves re2
         JOIN campagne_etablissements ce2 ON re2.campagne_etablissement_id=ce2.id
         WHERE ce2.campagne_id=c.id) as nb_reponses_tabac,
        (SELECT COUNT(*) FROM reponses_hygiene_menstruelle rh
         JOIN campagne_etablissements ce3 ON rh.campagne_etablissement_id=ce3.id
         WHERE ce3.campagne_id=c.id) as nb_reponses_hm
        FROM campagnes c LEFT JOIN provinces p ON c.province_id=p.id
        ORDER BY c.created_at DESC");
    $recent_campagnes = $stmt->fetchAll();

} elseif (aRole('coordinateur_provincial')) {
    $province_id = (int)($_SESSION['province_id'] ?? 0);
    $s1 = $pdo->prepare("SELECT COUNT(*) FROM campagnes WHERE province_id=?"); $s1->execute([$province_id]);
    $stats['campagnes_province'] = (int)$s1->fetchColumn();
    $s2 = $pdo->prepare("SELECT COUNT(*) FROM etablissements WHERE province_id=?"); $s2->execute([$province_id]);
    $stats['etablissements_province'] = (int)$s2->fetchColumn();

    $stmt = $pdo->prepare("SELECT c.id, c.titre, c.statut, c.annee,
        COALESCE(p.nom,'Nationale') as province_nom,
        (SELECT COUNT(*) FROM campagne_etablissements WHERE campagne_id=c.id) as nb_etablissements,
        (SELECT COUNT(*) FROM reponses_eleves re2
         JOIN campagne_etablissements ce2 ON re2.campagne_etablissement_id=ce2.id
         WHERE ce2.campagne_id=c.id) as nb_reponses_tabac,
        (SELECT COUNT(*) FROM reponses_hygiene_menstruelle rh
         JOIN campagne_etablissements ce3 ON rh.campagne_etablissement_id=ce3.id
         WHERE ce3.campagne_id=c.id) as nb_reponses_hm
        FROM campagnes c LEFT JOIN provinces p ON c.province_id=p.id
        WHERE c.province_id=? OR EXISTS(SELECT 1 FROM campagne_provinces cp WHERE cp.campagne_id=c.id AND cp.province_id=?)
        ORDER BY c.created_at DESC");
    $stmt->execute([$province_id, $province_id]);
    $recent_campagnes = $stmt->fetchAll();

} else {
    $recent_campagnes = [];
}

// ── Évolution quotidienne — 30 derniers jours ─────────────────────────────
$evo_jours = $pdo->query("SELECT DATE(date_saisie) as jour, COUNT(*) as n
    FROM reponses_eleves WHERE date_saisie >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(date_saisie) ORDER BY jour")->fetchAll();

// ── Répartition par province ───────────────────────────────────────────────
$par_province = $pdo->query("SELECT p.nom as province, COUNT(re.id) as n
    FROM reponses_eleves re
    JOIN campagne_etablissements ce ON re.campagne_etablissement_id=ce.id
    JOIN etablissements et ON ce.etablissement_id=et.id
    JOIN provinces p ON et.province_id=p.id
    GROUP BY p.id, p.nom ORDER BY n DESC LIMIT 9")->fetchAll();

// ── Top 8 établissements ──────────────────────────────────────────────────
$top_etabs = $pdo->query("SELECT et.nom, p.nom as province, COUNT(re.id) as n,
    ROUND(SUM(re.tabac_experimente)*100/COUNT(*),1) as pct_tabac
    FROM reponses_eleves re
    JOIN campagne_etablissements ce ON re.campagne_etablissement_id=ce.id
    JOIN etablissements et ON ce.etablissement_id=et.id
    JOIN provinces p ON et.province_id=p.id
    GROUP BY et.id, et.nom, p.nom ORDER BY n DESC LIMIT 8")->fetchAll();

// ── Répartition par classe ────────────────────────────────────────────────
$par_classe = $pdo->query("SELECT classe, COUNT(*) as n
    FROM reponses_eleves WHERE classe IS NOT NULL
    GROUP BY classe ORDER BY FIELD(classe,'6eme','5eme','4eme','3eme','2nde','1ere','Tle')")->fetchAll();

// ── Répartition tranche âge (nettoyée) ───────────────────────────────────
$par_age = $pdo->query("SELECT tranche_age, COUNT(*) as n
    FROM reponses_eleves
    WHERE tranche_age REGEXP '^[0-9]' AND LENGTH(tranche_age) <= 10
    AND tranche_age NOT REGEXP '^[0-9]{5}'
    GROUP BY tranche_age
    ORDER BY CAST(SUBSTRING_INDEX(tranche_age,'-',1) AS UNSIGNED)")->fetchAll();

// ── Agents recenseurs ─────────────────────────────────────────────────────
$agents = $pdo->query("SELECT u.id, u.prenom, u.nom,
    SUM(DATE(re.date_saisie)=CURDATE()) as aujourd_hui,
    SUM(YEARWEEK(re.date_saisie,1)=YEARWEEK(NOW(),1)) as semaine,
    COUNT(re.id) as total, MAX(re.date_saisie) as derniere
    FROM utilisateurs u JOIN roles r ON u.role_id=r.id
    LEFT JOIN reponses_eleves re ON re.saisi_par=u.id
    WHERE r.nom='agent_recenseur' AND u.actif=1
    GROUP BY u.id ORDER BY total DESC LIMIT 10")->fetchAll();

// ── Saisies récentes ──────────────────────────────────────────────────────
$recents = $pdo->query("SELECT re.id, re.numero_questionnaire, re.sexe, re.age, re.classe,
    re.tabac_experimente, re.tabac_fumeur_actif, re.substance_hallucinogene,
    re.date_saisie, et.nom as etablissement_nom, p.nom as province_nom
    FROM reponses_eleves re
    JOIN campagne_etablissements ce ON re.campagne_etablissement_id=ce.id
    JOIN etablissements et ON ce.etablissement_id=et.id
    JOIN provinces p ON et.province_id=p.id
    ORDER BY re.date_saisie DESC LIMIT 10")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        .kpi-card { border-radius:12px; border:none; overflow:hidden; }
        .kpi-card .kpi-val { font-size:2rem; font-weight:700; line-height:1.1; }
        .kpi-card .kpi-sub { font-size:.75rem; opacity:.8; }
        .kpi-blue   { background:linear-gradient(135deg,#3b82f6,#2563eb); color:#fff; }
        .kpi-green  { background:linear-gradient(135deg,#10b981,#059669); color:#fff; }
        .kpi-orange { background:linear-gradient(135deg,#f59e0b,#d97706); color:#fff; }
        .kpi-purple { background:linear-gradient(135deg,#8b5cf6,#7c3aed); color:#fff; }
        .kpi-red    { background:linear-gradient(135deg,#ef4444,#dc2626); color:#fff; }
        .kpi-teal   { background:linear-gradient(135deg,#14b8a6,#0d9488); color:#fff; }
        .prev-bar { height:8px; border-radius:4px; background:#e9ecef; overflow:hidden; }
        .prev-bar-fill { height:100%; border-radius:4px; transition:width .6s; }
        .section-title { font-size:.65rem; font-weight:700; text-transform:uppercase; letter-spacing:.08em; color:#6c757d; }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    <div class="container-fluid">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>
            <main class="col-12 col-md px-md-4 py-4">

                <!-- Header -->
                <div class="d-flex justify-content-between flex-wrap align-items-center pb-2 mb-4 border-bottom">
                    <div>
                        <h1 class="h2 mb-0"><i class="bi bi-speedometer2 me-2"></i>Tableau de bord</h1>
                        <small class="text-muted">Enquête Nationale — Tabagisme &amp; Substances en milieu scolaire</small>
                    </div>
                    <div class="d-flex gap-2 align-items-center">
                        <span class="text-muted small">Bienvenue, <strong><?= htmlspecialchars($_SESSION['prenom'].' '.$_SESSION['nom']) ?></strong></span>
                        <a href="<?= url('pages/rapports/index.php') ?>" class="btn btn-sm btn-primary">
                            <i class="bi bi-file-earmark-bar-graph me-1"></i>Rapports
                        </a>
                    </div>
                </div>

                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
                    <?= $flash['text'] ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- ── KPI Tabac & Drogues ────────────────────────────────── -->
                <h6 class="text-muted text-uppercase fw-bold mb-2" style="font-size:.7rem;letter-spacing:.08em"><i class="bi bi-lungs me-1"></i>Tabac &amp; Drogues — <?= number_format((int)$kpi['total_reponses']) ?> réponses</h6>
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="card kpi-card kpi-blue h-100 shadow-sm p-3">
                            <div class="kpi-val"><?= number_format((int)$kpi['total_reponses']) ?></div>
                            <div class="kpi-sub mt-1">Questionnaires total</div>
                            <div class="mt-2 opacity-75 small"><i class="bi bi-arrow-up-short"></i><?= number_format((int)$kpi['aujourd_hui']) ?> aujourd'hui</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="card kpi-card kpi-green h-100 shadow-sm p-3">
                            <div class="kpi-val"><?= number_format((int)$kpi['cette_semaine']) ?></div>
                            <div class="kpi-sub mt-1">Cette semaine</div>
                            <div class="mt-2 opacity-75 small"><i class="bi bi-calendar-week"></i> <?= number_format((int)$kpi['ce_mois']) ?> ce mois</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="card kpi-card kpi-red h-100 shadow-sm p-3">
                            <div class="kpi-val"><?= $kpi['pct_tabac'] ?>%</div>
                            <div class="kpi-sub mt-1">Prévalence tabac</div>
                            <div class="mt-2 opacity-75 small"><?= number_format((int)$kpi['nb_tabac']) ?> élèves</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="card kpi-card kpi-orange h-100 shadow-sm p-3">
                            <div class="kpi-val"><?= $kpi['pct_fumeur'] ?>%</div>
                            <div class="kpi-sub mt-1">Fumeurs actifs</div>
                            <div class="mt-2 opacity-75 small"><?= number_format((int)$kpi['nb_fumeur_actif']) ?> élèves</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="card kpi-card kpi-purple h-100 shadow-sm p-3">
                            <div class="kpi-val"><?= $kpi['pct_substances'] ?>%</div>
                            <div class="kpi-sub mt-1">Substances psycho.</div>
                            <div class="mt-2 opacity-75 small"><?= number_format((int)$kpi['nb_substances']) ?> élèves</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="card kpi-card kpi-teal h-100 shadow-sm p-3">
                            <div class="kpi-val"><?= $kpi['pct_cannabis'] ?>%</div>
                            <div class="kpi-sub mt-1">Cannabis</div>
                            <div class="mt-2 opacity-75 small"><?= number_format((int)$kpi['nb_cannabis']) ?> élèves</div>
                        </div>
                    </div>
                </div>

                <!-- ── KPI Hygiène Menstruelle ──────────────────────────────── -->
                <?php if ((int)($kpi_hm['total_hm'] ?? 0) > 0): ?>
                <h6 class="text-muted text-uppercase fw-bold mb-2" style="font-size:.7rem;letter-spacing:.08em"><i class="bi bi-heart-pulse me-1"></i>Hygiène Menstruelle — <?= number_format((int)$kpi_hm['total_hm']) ?> réponses</h6>
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-3">
                        <div class="card kpi-card kpi-teal h-100 shadow-sm p-3">
                            <div class="kpi-val"><?= number_format((int)$kpi_hm['total_hm']) ?></div>
                            <div class="kpi-sub mt-1">Réponses HM</div>
                            <div class="mt-2 opacity-75 small"><i class="bi bi-arrow-up-short"></i><?= number_format((int)$kpi_hm['hm_aujourd_hui']) ?> aujourd'hui</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card kpi-card kpi-orange h-100 shadow-sm p-3">
                            <div class="kpi-val"><?= $kpi_hm['pct_absenteisme'] ?>%</div>
                            <div class="kpi-sub mt-1">Absentéisme menstruel</div>
                            <div class="mt-2 opacity-75 small"><?= number_format((int)$kpi_hm['nb_absenteisme']) ?> élèves</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card kpi-card kpi-red h-100 shadow-sm p-3">
                            <div class="kpi-val"><?= number_format((int)$kpi_hm['nb_manque_prot']) ?></div>
                            <div class="kpi-sub mt-1">Manque de protections</div>
                            <div class="mt-2 opacity-75 small"><?= $kpi_hm['total_hm'] > 0 ? round($kpi_hm['nb_manque_prot']*100/$kpi_hm['total_hm'],1) : 0 ?>% des répondantes</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="card kpi-card kpi-green h-100 shadow-sm p-3">
                            <div class="kpi-val"><?= number_format((int)$kpi_hm['nb_toilettes_ok']) ?></div>
                            <div class="kpi-sub mt-1">Toilettes séparées OK</div>
                            <div class="mt-2 opacity-75 small"><a href="<?= url('pages/rapports/hygiene-menstruelle.php') ?>" class="text-white opacity-75">Voir rapport →</a></div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- ── Graphique évolution + Répartitions ──────────────────── -->
                <div class="row g-3 mb-4">
                    <!-- Évolution 30 jours -->
                    <div class="col-12 col-lg-7">
                        <div class="card shadow-sm border-0 rounded-3 h-100">
                            <div class="card-header bg-white border-0 d-flex align-items-center justify-content-between">
                                <span class="fw-semibold"><i class="bi bi-graph-up me-2 text-primary"></i>Saisies — 30 derniers jours</span>
                                <span class="badge bg-primary"><?= number_format(array_sum(array_column($evo_jours,'n'))) ?> total</span>
                            </div>
                            <div class="card-body pt-0">
                                <canvas id="chartEvo" style="max-height:220px"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Répartition sexe + provinces -->
                    <div class="col-12 col-lg-5">
                        <div class="card shadow-sm border-0 rounded-3 h-100">
                            <div class="card-header bg-white border-0 fw-semibold">
                                <i class="bi bi-pie-chart me-2 text-success"></i>Répartitions
                            </div>
                            <div class="card-body py-2">
                                <!-- Sexe -->
                                <p class="section-title mb-2">Sexe</p>
                                <?php
                                $total_sexe = (int)$kpi['nb_garcons'] + (int)$kpi['nb_filles'];
                                $pct_g = $total_sexe > 0 ? round($kpi['nb_garcons']*100/$total_sexe,1) : 0;
                                $pct_f = $total_sexe > 0 ? round($kpi['nb_filles']*100/$total_sexe,1) : 0;
                                ?>
                                <div class="d-flex gap-3 mb-3">
                                    <div class="flex-fill">
                                        <div class="d-flex justify-content-between small mb-1">
                                            <span><i class="bi bi-gender-male text-primary me-1"></i>Garçons</span>
                                            <strong><?= $pct_g ?>%</strong>
                                        </div>
                                        <div class="prev-bar"><div class="prev-bar-fill bg-primary" style="width:<?= $pct_g ?>%"></div></div>
                                        <div class="text-muted small mt-1"><?= number_format((int)$kpi['nb_garcons']) ?></div>
                                    </div>
                                    <div class="flex-fill">
                                        <div class="d-flex justify-content-between small mb-1">
                                            <span><i class="bi bi-gender-female text-danger me-1"></i>Filles</span>
                                            <strong><?= $pct_f ?>%</strong>
                                        </div>
                                        <div class="prev-bar"><div class="prev-bar-fill bg-danger" style="width:<?= $pct_f ?>%"></div></div>
                                        <div class="text-muted small mt-1"><?= number_format((int)$kpi['nb_filles']) ?></div>
                                    </div>
                                </div>

                                <!-- Prévalence comparative -->
                                <p class="section-title mb-2">Indicateurs clés</p>
                                <?php
                                $prev_items = [
                                    ['label'=>'Tabac expérimenté','val'=>$kpi['pct_tabac'],'color'=>'#ef4444'],
                                    ['label'=>'Fumeur actif',     'val'=>$kpi['pct_fumeur'],'color'=>'#f97316'],
                                    ['label'=>'Substances',        'val'=>$kpi['pct_substances'],'color'=>'#8b5cf6'],
                                    ['label'=>'Cannabis',          'val'=>$kpi['pct_cannabis'],'color'=>'#14b8a6'],
                                ];
                                foreach ($prev_items as $pi):
                                ?>
                                <div class="mb-2">
                                    <div class="d-flex justify-content-between small mb-1">
                                        <span><?= $pi['label'] ?></span>
                                        <strong><?= $pi['val'] ?>%</strong>
                                    </div>
                                    <div class="prev-bar">
                                        <div class="prev-bar-fill" style="width:<?= min($pi['val'],100) ?>%;background:<?= $pi['color'] ?>"></div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ── Graphiques secondaires ────────────────────────────────── -->
                <div class="row g-3 mb-4">
                    <!-- Répartition par classe -->
                    <div class="col-12 col-md-4">
                        <div class="card shadow-sm border-0 rounded-3 h-100">
                            <div class="card-header bg-white border-0 fw-semibold">
                                <i class="bi bi-mortarboard me-2 text-warning"></i>Par niveau scolaire
                            </div>
                            <div class="card-body pt-0">
                                <canvas id="chartClasse" style="max-height:200px"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Répartition par province -->
                    <div class="col-12 col-md-4">
                        <div class="card shadow-sm border-0 rounded-3 h-100">
                            <div class="card-header bg-white border-0 fw-semibold">
                                <i class="bi bi-geo-alt me-2 text-danger"></i>Par province
                            </div>
                            <div class="card-body pt-0">
                                <canvas id="chartProv" style="max-height:200px"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Répartition par tranche d'âge -->
                    <div class="col-12 col-md-4">
                        <div class="card shadow-sm border-0 rounded-3 h-100">
                            <div class="card-header bg-white border-0 fw-semibold">
                                <i class="bi bi-bar-chart me-2 text-info"></i>Par tranche d'âge
                            </div>
                            <div class="card-body pt-0">
                                <canvas id="chartAge" style="max-height:200px"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ── Top établissements + Campagnes ───────────────────────── -->
                <div class="row g-3 mb-4">
                    <!-- Top établissements -->
                    <div class="col-12 col-lg-7">
                        <div class="card shadow-sm border-0 rounded-3">
                            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                                <span class="fw-semibold"><i class="bi bi-building me-2 text-success"></i>Top établissements</span>
                                <a href="<?= url('pages/etablissements/liste.php') ?>" class="btn btn-sm btn-outline-secondary">Voir tout</a>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0 align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-3">#</th>
                                            <th>Établissement</th>
                                            <th class="text-end">Réponses</th>
                                            <th class="text-end pe-3">Tabac</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($top_etabs as $i => $e): ?>
                                        <tr>
                                            <td class="ps-3 text-muted small"><?= $i+1 ?></td>
                                            <td>
                                                <div class="fw-semibold small"><?= htmlspecialchars($e['nom']) ?></div>
                                                <div class="text-muted" style="font-size:.7rem"><?= htmlspecialchars($e['province']) ?></div>
                                            </td>
                                            <td class="text-end">
                                                <span class="badge bg-primary"><?= number_format((int)$e['n']) ?></span>
                                            </td>
                                            <td class="text-end pe-3">
                                                <span class="<?= $e['pct_tabac'] > 10 ? 'text-danger' : 'text-muted' ?> small fw-semibold"><?= $e['pct_tabac'] ?>%</span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Campagnes actives -->
                    <div class="col-12 col-lg-5">
                        <div class="card shadow-sm border-0 rounded-3 h-100">
                            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                                <span class="fw-semibold"><i class="bi bi-calendar-event me-2 text-primary"></i>Campagnes</span>
                                <a href="<?= url('pages/campagnes/liste.php') ?>" class="btn btn-sm btn-outline-primary">Voir tout</a>
                            </div>
                            <div class="card-body p-0">
                                <?php if (empty($recent_campagnes)): ?>
                                <div class="p-4 text-center text-muted">Aucune campagne</div>
                                <?php else: ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($recent_campagnes as $c): ?>
                                    <a href="<?= url('pages/campagnes/detail.php') ?>?id=<?= $c['id'] ?>" class="list-group-item list-group-item-action py-2">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <div class="fw-semibold small"><?= htmlspecialchars($c['titre']) ?></div>
                                                <div class="text-muted" style="font-size:.75rem">
                                                    <?= htmlspecialchars($c['province_nom']) ?> · <?= $c['annee'] ?> · <?= $c['nb_etablissements'] ?> étab.
                                                </div>
                                            </div>
                                            <div class="text-end ms-2 flex-shrink-0">
                                                <span class="badge bg-<?= $c['statut']==='active' ? 'success' : ($c['statut']==='terminee' ? 'secondary' : 'warning') ?>"><?= $c['statut'] ?></span>
                                                <?php $nb_rep = (int)$c['nb_reponses_tabac'] + (int)$c['nb_reponses_hm']; ?>
                                                <div class="text-primary fw-bold small mt-1"><?= number_format($nb_rep) ?> rép.</div>
                                            </div>
                                        </div>
                                    </a>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ── Agents recenseurs ──────────────────────────────────────── -->
                <?php if (!empty($agents)): ?>
                <div class="card shadow-sm border-0 rounded-3 mb-4">
                    <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                        <span class="fw-semibold"><i class="bi bi-people-fill text-success me-2"></i>Agents recenseurs (<?= count($agents) ?>)</span>
                        <a href="<?= url('pages/admin/utilisateurs.php') ?>" class="btn btn-sm btn-outline-success">Gérer</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Agent</th>
                                    <th class="text-center">Aujourd'hui</th>
                                    <th class="text-center">Semaine</th>
                                    <th class="text-center">Total</th>
                                    <th>Dernière saisie</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($agents as $ag): ?>
                            <tr>
                                <td class="ps-3 fw-semibold small"><?= htmlspecialchars($ag['prenom'].' '.$ag['nom']) ?></td>
                                <td class="text-center"><?= (int)$ag['aujourd_hui'] > 0 ? '<span class="badge bg-success">'.(int)$ag['aujourd_hui'].'</span>' : '<span class="text-muted small">0</span>' ?></td>
                                <td class="text-center small"><?= number_format((int)$ag['semaine']) ?></td>
                                <td class="text-center"><span class="badge bg-light text-dark fw-bold"><?= number_format((int)$ag['total']) ?></span></td>
                                <td class="text-muted small"><?= $ag['derniere'] ? date('d/m/Y H:i', strtotime($ag['derniere'])) : '—' ?></td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

                <!-- ── Dernières saisies ──────────────────────────────────────── -->
                <div class="card shadow-sm border-0 rounded-3 mb-4">
                    <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                        <span class="fw-semibold"><i class="bi bi-clock-history me-2"></i>10 dernières saisies</span>
                        <a href="<?= url('pages/enquetes/liste-questionnaires.php') ?>" class="btn btn-sm btn-outline-secondary">Voir tout</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">N°</th>
                                    <th>Établissement</th>
                                    <th class="text-center">Sexe</th>
                                    <th class="text-center">Âge</th>
                                    <th class="text-center">Classe</th>
                                    <th class="text-center">Tabac</th>
                                    <th class="text-end pe-3">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($recents as $r): ?>
                            <tr>
                                <td class="ps-3 font-monospace small text-muted"><?= htmlspecialchars($r['numero_questionnaire'] ?? '—') ?></td>
                                <td>
                                    <div class="small fw-semibold"><?= htmlspecialchars($r['etablissement_nom']) ?></div>
                                    <div class="text-muted" style="font-size:.7rem"><?= htmlspecialchars($r['province_nom']) ?></div>
                                </td>
                                <td class="text-center">
                                    <?= $r['sexe']==='M' ? '<span class="badge" style="background:#dbeafe;color:#1e40af">G</span>'
                                        : ($r['sexe']==='F' ? '<span class="badge" style="background:#fce7f3;color:#9d174d">F</span>' : '—') ?>
                                </td>
                                <td class="text-center small"><?= $r['age'] ? $r['age'].' ans' : '—' ?></td>
                                <td class="text-center"><span class="badge bg-light text-dark"><?= htmlspecialchars($r['classe'] ?? '—') ?></span></td>
                                <td class="text-center"><?= $r['tabac_fumeur_actif'] ? '<span class="badge bg-danger">Actif</span>' : ($r['tabac_experimente'] ? '<span class="badge bg-warning text-dark">Essayé</span>' : '<i class="bi bi-dash text-muted"></i>') ?></td>
                                <td class="text-end pe-3 text-muted small"><?= date('d/m H:i', strtotime($r['date_saisie'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($recents)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-4">Aucune saisie</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- ── Actions rapides ────────────────────────────────────────── -->
                <div class="card shadow-sm border-0 rounded-3">
                    <div class="card-header bg-white border-0 fw-semibold">
                        <i class="bi bi-lightning me-2 text-warning"></i>Actions rapides
                    </div>
                    <div class="card-body">
                        <div class="row g-2">
                            <?php if (aRoleParmi(['admin_national','coordinateur_provincial'])): ?>
                            <div class="col-6 col-md-2">
                                <a href="<?= url('pages/campagnes/creer.php') ?>" class="btn btn-outline-primary w-100 py-3 d-flex flex-column align-items-center gap-1">
                                    <i class="bi bi-plus-circle fs-4"></i><small>Nouvelle campagne</small>
                                </a>
                            </div>
                            <div class="col-6 col-md-2">
                                <a href="<?= url('pages/etablissements/creer.php') ?>" class="btn btn-outline-success w-100 py-3 d-flex flex-column align-items-center gap-1">
                                    <i class="bi bi-building-add fs-4"></i><small>Ajouter étab.</small>
                                </a>
                            </div>
                            <?php endif; ?>
                            <?php if (aRoleParmi(['point_focal','coordinateur_provincial','admin_national'])): ?>
                            <div class="col-6 col-md-2">
                                <a href="<?= url('pages/enquetes/questionnaire-tabac.php') ?>" class="btn btn-outline-danger w-100 py-3 d-flex flex-column align-items-center gap-1">
                                    <i class="bi bi-clipboard2-pulse fs-4"></i><small>Questionnaire</small>
                                </a>
                            </div>
                            <div class="col-6 col-md-2">
                                <a href="<?= url('pages/enquetes/import-google-forms.php') ?>" class="btn btn-outline-info w-100 py-3 d-flex flex-column align-items-center gap-1">
                                    <i class="bi bi-cloud-upload fs-4"></i><small>Import CSV</small>
                                </a>
                            </div>
                            <?php if (aRole('admin_national')): ?>
                            <div class="col-6 col-md-2">
                                <button onclick="syncGoogleSheets()" id="btnSyncGoogleSheets" class="btn btn-outline-warning w-100 py-3 d-flex flex-column align-items-center gap-1">
                                    <i class="bi bi-cloud-arrow-down fs-4"></i><small>Synchro Google</small>
                                </button>
                            </div>
                            <?php endif; ?>
                            <?php endif; ?>
                            <div class="col-6 col-md-2">
                                <a href="<?= url('pages/rapports/index.php') ?>" class="btn btn-outline-dark w-100 py-3 d-flex flex-column align-items-center gap-1">
                                    <i class="bi bi-file-earmark-bar-graph fs-4"></i><small>Rapports</small>
                                </a>
                            </div>
                            <?php if (aRole('admin_national')): ?>
                            <div class="col-6 col-md-2">
                                <a href="<?= url('pages/agent/accueil.php') ?>" class="btn btn-outline-success w-100 py-3 d-flex flex-column align-items-center gap-1">
                                    <i class="bi bi-person-video3 fs-4"></i><small>Espace agent</small>
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= APP_URL ?>/assets/js/main.js"></script>
    <script>
    const COLORS = ['#3b82f6','#10b981','#f59e0b','#ef4444','#8b5cf6','#14b8a6','#f97316','#6366f1','#ec4899'];

    // ── Synchronisation Google Sheets ────────────────────────────────────────────
    async function syncGoogleSheets() {
        const btn = document.getElementById('btnSyncGoogleSheets');
        const originalContent = btn.innerHTML;
        
        btn.disabled = true;
        btn.innerHTML = '<i class="bi bi-arrow-repeat fs-4 spin"></i><small>Sync...</small>';
        btn.classList.add('disabled');
        
        try {
            const response = await fetch('<?= APP_URL ?>/api/sync_google_sheets.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' }
            });
            
            const result = await response.json();
            
            if (result.success) {
                alert('✅ Synchronisation réussie !\n\n' +
                      'Total lignes : ' + result.data.total_lignes + '\n' +
                      'Importées : ' + result.data.importees + '\n' +
                      'Ignorées : ' + result.data.ignorees + '\n' +
                      'Durée : ' + result.data.duree_seconds + 's');
            } else {
                alert('❌ Erreur : ' + result.message);
            }
        } catch (error) {
            alert('❌ Erreur de connexion : ' + error.message);
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalContent;
            btn.classList.remove('disabled');
        }
    }

    // ── Évolution 30 jours ─────────────────────────────────────────────────
    new Chart(document.getElementById('chartEvo'), {
        type: 'line',
        data: {
            labels: <?= json_encode(array_column($evo_jours,'jour')) ?>,
            datasets: [{
                label: 'Saisies',
                data: <?= json_encode(array_map('intval', array_column($evo_jours,'n'))) ?>,
                fill: true,
                backgroundColor: 'rgba(59,130,246,0.1)',
                borderColor: '#3b82f6',
                pointBackgroundColor: '#3b82f6',
                pointRadius: 3,
                tension: 0.4
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } }, x: { ticks: { maxTicksLimit: 8 } } }
        }
    });

    // ── Par classe ─────────────────────────────────────────────────────────
    new Chart(document.getElementById('chartClasse'), {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_column($par_classe,'classe')) ?>,
            datasets: [{ data: <?= json_encode(array_map('intval', array_column($par_classe,'n'))) ?>, backgroundColor: COLORS, borderWidth: 2 }]
        },
        options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'right', labels: { font: { size: 11 } } } } }
    });

    // ── Par province ───────────────────────────────────────────────────────
    new Chart(document.getElementById('chartProv'), {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($par_province,'province')) ?>,
            datasets: [{ label: 'Réponses', data: <?= json_encode(array_map('intval', array_column($par_province,'n'))) ?>, backgroundColor: COLORS, borderRadius: 6 }]
        },
        options: {
            indexAxis: 'y',
            responsive: true, maintainAspectRatio: true,
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true } }
        }
    });

    // ── Par tranche d'âge ──────────────────────────────────────────────────
    new Chart(document.getElementById('chartAge'), {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($par_age,'tranche_age')) ?>,
            datasets: [{ label: 'Élèves', data: <?= json_encode(array_map('intval', array_column($par_age,'n'))) ?>, backgroundColor: '#8b5cf6', borderRadius: 6 }]
        },
        options: {
            responsive: true, maintainAspectRatio: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true } }
        }
    });
    </script>
</body>
</html>
