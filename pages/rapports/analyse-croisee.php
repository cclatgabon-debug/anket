<?php
/**
 * Analyse croisée — Tableau de croisement statistique complet
 * Source : reponses_eleves (données individuelles réelles)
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
$f_sexe          = $_GET['sexe']          ?? '';
$f_niveau        = $_GET['niveau']        ?? '';

$where  = ['1=1'];
$params = [];

if (aRole('coordinateur_provincial')) {
    $where[] = 'et.province_id = ?'; $params[] = $utilisateur['province_id'];
} elseif (aRole('point_focal')) {
    $where[] = 'ce.etablissement_id = ?'; $params[] = $utilisateur['etablissement_id'];
}

if ($f_province)      { $where[] = 'et.province_id = ?';    $params[] = $f_province; }
if ($f_ville)         { $where[] = 'et.ville_id = ?';       $params[] = $f_ville; }
if ($f_etablissement) { $where[] = 'et.id = ?';             $params[] = $f_etablissement; }
if ($f_campagne)      { $where[] = 'ce.campagne_id = ?';    $params[] = $f_campagne; }
if ($f_sexe)          { $where[] = 're.sexe = ?';           $params[] = $f_sexe; }
if ($f_niveau)        { $where[] = 're.classe = ?';         $params[] = $f_niveau; }

$wc = implode(' AND ', $where);

$sql_base = "FROM reponses_eleves re
    JOIN campagne_etablissements ce ON re.campagne_etablissement_id = ce.id
    JOIN campagnes c  ON ce.campagne_id = c.id
    JOIN etablissements et ON ce.etablissement_id = et.id
    JOIN provinces prov ON et.province_id = prov.id
    LEFT JOIN villes v ON et.ville_id = v.id
    WHERE $wc";

// =====================================================
// 1. EFFECTIF GLOBAL
// =====================================================
$total = (int)$pdo->prepare("SELECT COUNT(*) $sql_base")->execute($params) ? 0 : 0;
$s = $pdo->prepare("SELECT COUNT(*) $sql_base"); $s->execute($params);
$total = max((int)$s->fetchColumn(), 1);

$pct = fn($v, $n = null) => round((float)($v ?? 0) / ($n ?? $total) * 100, 1);

// =====================================================
// 2. TABLEAU DE CROISEMENT PRINCIPAL : sexe × substance
// =====================================================
$s = $pdo->prepare("SELECT
    re.sexe,
    COUNT(*) as n,
    SUM(re.tabac_experimente)           as tabac_exp,
    SUM(re.tabac_fumeur_actif)          as tabac_actif,
    SUM(re.tabac_sans_fumee)            as tabac_sf,
    SUM(re.tabac_tentative_arret)       as tabac_arret,
    SUM(re.chicha_experimente)          as chicha_exp,
    SUM(re.chicha_fumeur_actif)         as chicha_actif,
    SUM(re.puff_experimente)            as puff_exp,
    SUM(re.puff_fumeur_actif)           as puff_actif,
    SUM(re.vape_experimente)            as vape_exp,
    SUM(re.vape_fumeur_actif)           as vape_actif,
    SUM(re.kobolo_experimente)          as kobolo_exp,
    SUM(re.kobolo_consommateur_actif)   as kobolo_actif,
    SUM(re.cannabis_experimente)        as cannabis_exp,
    SUM(re.cannabis_consommateur_actif) as cannabis_actif,
    SUM(re.substance_hallucinogene)     as hallucino,
    SUM(re.tabagisme_passif_expose)     as passif_exp,
    SUM(re.tabagisme_ecole)             as tabac_ecole,
    SUM(re.messages_anti_tabac)         as msg_anti,
    SUM(re.enseignement_tabac)          as ens_tabac,
    SUM(re.offre_gratuite_tabac)        as offre_tabac,
    SUM(re.cig_electronique_entendu)    as cig_entendu
    $sql_base GROUP BY re.sexe ORDER BY re.sexe
");
$s->execute($params);
$par_sexe = $s->fetchAll(PDO::FETCH_ASSOC);

// =====================================================
// 3. CROISEMENT : classe × substance
// =====================================================
$s = $pdo->prepare("SELECT
    re.classe,
    COUNT(*) as n,
    SUM(re.tabac_experimente)           as tabac_exp,
    SUM(re.tabac_fumeur_actif)          as tabac_actif,
    SUM(re.chicha_experimente)          as chicha_exp,
    SUM(re.puff_fumeur_actif)           as puff_actif,
    SUM(re.vape_fumeur_actif)           as vape_actif,
    SUM(re.kobolo_consommateur_actif)   as kobolo_actif,
    SUM(re.cannabis_consommateur_actif) as cannabis_actif,
    SUM(re.substance_hallucinogene)     as hallucino,
    SUM(re.tabagisme_passif_expose)     as passif_exp
    $sql_base AND re.classe IS NOT NULL
    GROUP BY re.classe
    ORDER BY FIELD(re.classe,'6eme','5eme','4eme','3eme','2nde','1ere','Tle')
");
$s->execute($params);
$par_classe = $s->fetchAll(PDO::FETCH_ASSOC);

// =====================================================
// 4. CROISEMENT : tranche d'âge × substance
// =====================================================
$s = $pdo->prepare("SELECT
    re.tranche_age,
    COUNT(*) as n,
    SUM(re.tabac_experimente)           as tabac_exp,
    SUM(re.tabac_fumeur_actif)          as tabac_actif,
    SUM(re.chicha_fumeur_actif)         as chicha_actif,
    SUM(re.puff_fumeur_actif)           as puff_actif,
    SUM(re.kobolo_consommateur_actif)   as kobolo_actif,
    SUM(re.cannabis_consommateur_actif) as cannabis_actif,
    SUM(re.substance_hallucinogene)     as hallucino,
    SUM(re.tabagisme_passif_expose)     as passif_exp
    $sql_base AND re.tranche_age IS NOT NULL
    GROUP BY re.tranche_age ORDER BY re.tranche_age
");
$s->execute($params);
$par_age = $s->fetchAll(PDO::FETCH_ASSOC);

// =====================================================
// 5. CROISEMENT : province × substance (si pas de filtre province)
// =====================================================
$s = $pdo->prepare("SELECT
    prov.nom as province,
    COUNT(*) as n,
    SUM(re.tabac_fumeur_actif)          as tabac_actif,
    SUM(re.tabac_experimente)           as tabac_exp,
    SUM(re.chicha_fumeur_actif)         as chicha_actif,
    SUM(re.puff_fumeur_actif)           as puff_actif,
    SUM(re.vape_fumeur_actif)           as vape_actif,
    SUM(re.kobolo_consommateur_actif)   as kobolo_actif,
    SUM(re.cannabis_consommateur_actif) as cannabis_actif,
    SUM(re.substance_hallucinogene)     as hallucino,
    SUM(re.tabagisme_passif_expose)     as passif_exp,
    SUM(re.enseignement_tabac)          as ens_tabac,
    SUM(re.messages_anti_tabac)         as msg_anti
    $sql_base GROUP BY prov.id ORDER BY n DESC
");
$s->execute($params);
$par_province = $s->fetchAll(PDO::FETCH_ASSOC);

// =====================================================
// 6. CROISEMENT : type d'établissement × substance
// =====================================================
$s = $pdo->prepare("SELECT
    et.type_etablissement as type_etab,
    COUNT(*) as n,
    SUM(re.tabac_fumeur_actif)          as tabac_actif,
    SUM(re.chicha_fumeur_actif)         as chicha_actif,
    SUM(re.kobolo_consommateur_actif)   as kobolo_actif,
    SUM(re.cannabis_consommateur_actif) as cannabis_actif,
    SUM(re.substance_hallucinogene)     as hallucino
    $sql_base GROUP BY et.type_etablissement ORDER BY n DESC
");
$s->execute($params);
$par_type_etab = $s->fetchAll(PDO::FETCH_ASSOC);

// =====================================================
// 7. CROISEMENT : raison de fumer × sexe
// =====================================================
$s = $pdo->prepare("SELECT
    re.tabac_raison,
    COUNT(*) as n,
    SUM(IF(re.sexe='M',1,0)) as garcons,
    SUM(IF(re.sexe='F',1,0)) as filles
    $sql_base AND re.tabac_raison IS NOT NULL AND re.tabac_raison != ''
    GROUP BY re.tabac_raison ORDER BY n DESC LIMIT 10
");
$s->execute($params);
$par_raison = $s->fetchAll(PDO::FETCH_ASSOC);

// =====================================================
// 8. INDICATEURS CLÉS DE PRÉVENTION
// =====================================================
$s = $pdo->prepare("SELECT
    SUM(re.messages_anti_tabac)         as msg_anti,
    SUM(re.enseignement_tabac)          as ens_tabac,
    SUM(re.offre_gratuite_tabac)        as offre_tabac,
    SUM(re.pub_tabac_point_vente)       as pub_tabac,
    SUM(re.tabac_tentative_arret)       as tentative_arret,
    SUM(re.tabagisme_ecole)             as tabac_ecole,
    SUM(re.cig_electronique_entendu)    as cig_entendu,
    COUNT(*) as n
    $sql_base
");
$s->execute($params);
$prevention = $s->fetch(PDO::FETCH_ASSOC);

// =====================================================
// 9. ÂGE D'INITIATION  (tabac_age_initiation = tinyint)
// =====================================================
$s = $pdo->prepare("SELECT
    re.tabac_age_initiation                          AS age_init,
    COUNT(*)                                         AS n,
    SUM(IF(re.sexe='M',1,0))                         AS garcons,
    SUM(IF(re.sexe='F',1,0))                         AS filles,
    ROUND(AVG(NULLIF(re.tabac_age_initiation,0)),1)  AS age_moy
    $sql_base
    AND re.tabac_age_initiation IS NOT NULL
    AND re.tabac_age_initiation > 0
    GROUP BY re.tabac_age_initiation
    ORDER BY re.tabac_age_initiation ASC
");
$s->execute($params);
$par_age_init = $s->fetchAll(PDO::FETCH_ASSOC);

// Âge moyen global d'initiation et répartition sexe
$s2 = $pdo->prepare("SELECT
    ROUND(AVG(NULLIF(re.tabac_age_initiation,0)),1)  AS age_moy_global,
    SUM(IF(re.sexe='M',1,0))                         AS init_garcons,
    SUM(IF(re.sexe='F',1,0))                         AS init_filles,
    COUNT(*)                                         AS init_total
    $sql_base
    AND re.tabac_age_initiation IS NOT NULL
    AND re.tabac_age_initiation > 0
");
$s2->execute($params);
$init_global = $s2->fetch(PDO::FETCH_ASSOC);

// DONNÉES FILTRES
$all_provinces = $pdo->query("SELECT id, nom FROM provinces ORDER BY nom")->fetchAll();
$all_campagnes = $pdo->query("SELECT id, titre, annee FROM campagnes ORDER BY annee DESC")->fetchAll();
$villes_filtre = [];
if ($f_province) {
    $sv = $pdo->prepare("SELECT id, nom FROM villes WHERE province_id = ? ORDER BY nom");
    $sv->execute([$f_province]); $villes_filtre = $sv->fetchAll();
}
$etabs_filtre = [];
if ($f_ville) {
    $se = $pdo->prepare("SELECT id, nom FROM etablissements WHERE ville_id = ? ORDER BY nom");
    $se->execute([$f_ville]); $etabs_filtre = $se->fetchAll();
}

$has_filters = $f_province || $f_ville || $f_etablissement || $f_campagne || $f_sexe || $f_niveau;
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analyse Croisée — <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        .table-cross th { font-size: .72rem; text-transform: uppercase; white-space: nowrap; }
        .table-cross td { font-size: .82rem; }
        .pct-cell { font-weight: 700; }
        .pct-high  { color: #dc3545; }
        .pct-med   { color: #fd7e14; }
        .pct-low   { color: #198754; }
        .section-title { font-size: .9rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: var(--tb-dark); border-left: 4px solid var(--tb-primary); padding-left: .6rem; }
        .kpi-mini { font-size: 1.5rem; font-weight: 800; line-height: 1.1; }
        .nav-tabs-analysis .nav-link { font-size: .85rem; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    <div class="container-fluid">
        <div class="row">
            <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
            <main class="col-12 col-md px-md-4 py-4">

                <!-- ENTÊTE -->
                <div class="tb-page-header mb-4 no-print">
                    <div>
                        <h1><i class="bi bi-table me-2"></i>Analyse Croisée — Tabac &amp; Drogues</h1>
                        <div class="text-muted small"><?= number_format($total) ?> réponses individuelles</div>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="<?= url('pages/rapports/analyse-croisee-hygiene.php') ?>" class="btn btn-outline-light btn-sm"><i class="bi bi-heart-pulse"></i> Hygiène Menstruelle</a>
                        <a href="<?= url('pages/rapports/tableau-bord.php') ?>?<?= http_build_query($_GET) ?>" class="btn btn-outline-light btn-sm">
                            <i class="bi bi-bar-chart"></i> Tableau de bord
                        </a>
                        <button onclick="window.print()" class="btn btn-outline-light btn-sm">
                            <i class="bi bi-printer"></i> Imprimer
                        </button>
                    </div>
                </div>

                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($flash['message'] ?? $flash['text'] ?? '') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- FILTRES -->
                <div class="card mb-4 tb-filter-card no-print">
                    <div class="card-body py-3">
                        <form method="GET" class="row g-2 align-items-end">
                            <div class="col-12 col-md-2">
                                <label class="form-label small fw-semibold mb-1">Province</label>
                                <select name="province" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="">Toutes</option>
                                    <?php foreach ($all_provinces as $p): ?>
                                    <option value="<?= $p['id'] ?>" <?= $f_province == $p['id'] ? 'selected' : '' ?>><?= nettoyer($p['nom']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-2">
                                <label class="form-label small fw-semibold mb-1">Ville</label>
                                <select name="ville" class="form-select form-select-sm" onchange="this.form.submit()" <?= !$f_province ? 'disabled' : '' ?>>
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
                                <label class="form-label small fw-semibold mb-1">Sexe</label>
                                <select name="sexe" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="">Tous</option>
                                    <option value="M" <?= $f_sexe === 'M' ? 'selected' : '' ?>>Garçons</option>
                                    <option value="F" <?= $f_sexe === 'F' ? 'selected' : '' ?>>Filles</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-1">
                                <label class="form-label small fw-semibold mb-1">Niveau</label>
                                <select name="niveau" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="">Tous</option>
                                    <?php foreach (['6eme','5eme','4eme','3eme','2nde','1ere','Tle'] as $niv): ?>
                                    <option value="<?= $niv ?>" <?= $f_niveau === $niv ? 'selected' : '' ?>><?= $niv ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php if ($has_filters): ?>
                            <div class="col-auto">
                                <a href="<?= url('pages/rapports/analyse-croisee.php') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x-circle"></i> Réinitialiser</a>
                            </div>
                            <?php endif; ?>
                        </form>
                        <?php if ($has_filters): ?>
                        <div class="mt-2">
                            <small class="text-muted"><i class="bi bi-funnel-fill text-primary"></i> Analyse restreinte au périmètre filtré — <?= number_format($total) ?> réponses</small>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- ===================================================
                     ONGLETS DE NAVIGATION
                     =================================================== -->
                <ul class="nav nav-tabs nav-tabs-analysis mb-4 no-print" id="analyseTab">
                    <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-sexe"><i class="bi bi-gender-ambiguous"></i> Par sexe</a></li>
                    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-classe"><i class="bi bi-mortarboard"></i> Par classe</a></li>
                    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-age"><i class="bi bi-calendar3"></i> Par âge</a></li>
                    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-province"><i class="bi bi-map"></i> Par province</a></li>
                    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-prevention"><i class="bi bi-shield-check"></i> Prévention</a></li>
                    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-initiation"><i class="bi bi-clock-history"></i> Initiation</a></li>
                </ul>

                <div class="tab-content">

                    <!-- ==================== ONGLET 1 : SEXE ==================== -->
                    <div class="tab-pane fade show active" id="tab-sexe">
                        <div class="section-title mb-3">Croisement : Sexe × Substances</div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover table-sm table-cross">
                                <thead class="thead-tb">
                                    <tr>
                                        <th>Sexe</th>
                                        <th class="text-center">N</th>
                                        <th class="text-center">Tabac exp. %</th>
                                        <th class="text-center">Tabac actif %</th>
                                        <th class="text-center">Tabac sans fumée %</th>
                                        <th class="text-center">Chicha exp. %</th>
                                        <th class="text-center">Chicha actif %</th>
                                        <th class="text-center">Puff exp. %</th>
                                        <th class="text-center">VAPE exp. %</th>
                                        <th class="text-center">Kobolo actif %</th>
                                        <th class="text-center">Cannabis actif %</th>
                                        <th class="text-center">Hallucinogènes %</th>
                                        <th class="text-center">Tabag. passif %</th>
                                        <th class="text-center">Tent. arrêt %</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($par_sexe as $row):
                                        $n = max((int)$row['n'], 1);
                                        $p = fn($v) => round((float)($v ?? 0) / $n * 100, 1);
                                        $cls = fn($v) => $v >= 20 ? 'pct-high' : ($v >= 10 ? 'pct-med' : 'pct-low');
                                    ?>
                                    <tr>
                                        <td class="fw-bold"><?= $row['sexe'] === 'M' ? '♂ Garçons' : '♀ Filles' ?></td>
                                        <td class="text-center"><?= number_format($row['n']) ?></td>
                                        <?php foreach ([
                                            'tabac_exp','tabac_actif','tabac_sf',
                                            'chicha_exp','chicha_actif',
                                            'puff_exp','vape_exp',
                                            'kobolo_actif','cannabis_actif',
                                            'hallucino','passif_exp','tabac_arret'
                                        ] as $k):
                                            $v = $p($row[$k] ?? 0);
                                        ?>
                                        <td class="text-center pct-cell <?= $cls($v) ?>"><?= $v ?>%</td>
                                        <?php endforeach; ?>
                                    </tr>
                                    <?php endforeach; ?>
                                    <!-- TOTAL -->
                                    <?php
                                    $keys_init = ['n'=>0,'tabac_exp'=>0,'tabac_actif'=>0,'tabac_sf'=>0,'tabac_arret'=>0,
                                        'chicha_exp'=>0,'chicha_actif'=>0,'puff_exp'=>0,'puff_actif'=>0,
                                        'vape_exp'=>0,'vape_actif'=>0,'kobolo_exp'=>0,'kobolo_actif'=>0,
                                        'cannabis_exp'=>0,'cannabis_actif'=>0,'hallucino'=>0,'passif_exp'=>0,
                                        'tabac_ecole'=>0,'msg_anti'=>0,'ens_tabac'=>0,'offre_tabac'=>0,'cig_entendu'=>0];
                                    $tot_row = $keys_init;
                                    foreach ($par_sexe as $row) {
                                        foreach ($keys_init as $k => $_) {
                                            $tot_row[$k] += (int)($row[$k] ?? 0);
                                        }
                                    }
                                    $tot_row['sexe'] = 'TOTAL';
                                    $n = max($tot_row['n'], 1);
                                    $p = fn($v) => round((float)($v ?? 0) / $n * 100, 1);
                                    ?>
                                    <tr class="table-secondary fw-bold">
                                        <td>TOTAL</td>
                                        <td class="text-center"><?= number_format($tot_row['n']) ?></td>
                                        <?php foreach ([
                                            'tabac_exp','tabac_actif','tabac_sf',
                                            'chicha_exp','chicha_actif',
                                            'puff_exp','vape_exp',
                                            'kobolo_actif','cannabis_actif',
                                            'hallucino','passif_exp','tabac_arret'
                                        ] as $k): ?>
                                        <td class="text-center"><?= $p($tot_row[$k]) ?>%</td>
                                        <?php endforeach; ?>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Graphique radar sexe -->
                        <div class="row g-3 mt-2">
                            <div class="col-12 col-md-6">
                                <div class="card shadow-sm">
                                    <div class="card-header tb-card-header"><small class="fw-bold">Comparaison Garçons vs Filles (fumeurs actifs)</small></div>
                                    <div class="card-body"><canvas id="chartSexeRadar" style="max-height:280px"></canvas></div>
                                </div>
                            </div>
                            <div class="col-12 col-md-6">
                                <div class="card shadow-sm">
                                    <div class="card-header tb-card-header"><small class="fw-bold">Répartition par sexe</small></div>
                                    <div class="card-body"><canvas id="chartSexePie" style="max-height:280px"></canvas></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ==================== ONGLET 2 : CLASSE ==================== -->
                    <div class="tab-pane fade" id="tab-classe">
                        <div class="section-title mb-3">Croisement : Niveau scolaire × Substances</div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover table-sm table-cross">
                                <thead class="thead-tb">
                                    <tr>
                                        <th>Classe</th>
                                        <th class="text-center">N</th>
                                        <th class="text-center">%pop.</th>
                                        <th class="text-center">Tabac exp %</th>
                                        <th class="text-center">Tabac actif %</th>
                                        <th class="text-center">Chicha exp %</th>
                                        <th class="text-center">Puff actif %</th>
                                        <th class="text-center">VAPE actif %</th>
                                        <th class="text-center">Kobolo actif %</th>
                                        <th class="text-center">Cannabis actif %</th>
                                        <th class="text-center">Halluci. %</th>
                                        <th class="text-center">Passif %</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($par_classe as $row):
                                        $n = max((int)$row['n'], 1);
                                        $p = fn($v) => round((float)($v ?? 0) / $n * 100, 1);
                                        $cls = fn($v) => $v >= 20 ? 'pct-high' : ($v >= 10 ? 'pct-med' : 'pct-low');
                                    ?>
                                    <tr>
                                        <td class="fw-bold"><?= nettoyer($row['classe']) ?></td>
                                        <td class="text-center"><?= number_format($row['n']) ?></td>
                                        <td class="text-center text-muted"><?= $pct($row['n']) ?>%</td>
                                        <?php foreach (['tabac_exp','tabac_actif','chicha_exp','puff_actif','vape_actif','kobolo_actif','cannabis_actif','hallucino','passif_exp'] as $k):
                                            $v = $p($row[$k]);
                                        ?>
                                        <td class="text-center pct-cell <?= $cls($v) ?>"><?= $v ?>%</td>
                                        <?php endforeach; ?>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">
                            <div class="card shadow-sm">
                                <div class="card-header tb-card-header"><small class="fw-bold">Prévalence tabac actif par classe</small></div>
                                <div class="card-body"><canvas id="chartClasseBar" style="max-height:180px"></canvas></div>
                            </div>
                        </div>
                    </div>

                    <!-- ==================== ONGLET 3 : ÂGE ==================== -->
                    <div class="tab-pane fade" id="tab-age">
                        <div class="section-title mb-3">Croisement : Tranche d'âge × Substances</div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover table-sm table-cross">
                                <thead class="thead-tb">
                                    <tr>
                                        <th>Tranche d'âge</th>
                                        <th class="text-center">N</th>
                                        <th class="text-center">%pop.</th>
                                        <th class="text-center">Tabac exp %</th>
                                        <th class="text-center">Tabac actif %</th>
                                        <th class="text-center">Chicha actif %</th>
                                        <th class="text-center">Puff actif %</th>
                                        <th class="text-center">Kobolo actif %</th>
                                        <th class="text-center">Cannabis actif %</th>
                                        <th class="text-center">Halluci. %</th>
                                        <th class="text-center">Passif %</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($par_age as $row):
                                        $n = max((int)$row['n'], 1);
                                        $p = fn($v) => round((float)($v ?? 0) / $n * 100, 1);
                                        $cls = fn($v) => $v >= 20 ? 'pct-high' : ($v >= 10 ? 'pct-med' : 'pct-low');
                                    ?>
                                    <tr>
                                        <td class="fw-bold"><?= nettoyer($row['tranche_age']) ?></td>
                                        <td class="text-center"><?= number_format($row['n']) ?></td>
                                        <td class="text-center text-muted"><?= $pct($row['n']) ?>%</td>
                                        <?php foreach (['tabac_exp','tabac_actif','chicha_actif','puff_actif','kobolo_actif','cannabis_actif','hallucino','passif_exp'] as $k):
                                            $v = $p($row[$k]);
                                        ?>
                                        <td class="text-center pct-cell <?= $cls($v) ?>"><?= $v ?>%</td>
                                        <?php endforeach; ?>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">
                            <div class="card shadow-sm">
                                <div class="card-header tb-card-header"><small class="fw-bold">Évolution tabac actif par tranche d'âge</small></div>
                                <div class="card-body"><canvas id="chartAgeLine" style="max-height:180px"></canvas></div>
                            </div>
                        </div>
                    </div>

                    <!-- ==================== ONGLET 4 : PROVINCE ==================== -->
                    <div class="tab-pane fade" id="tab-province">
                        <div class="section-title mb-3">Croisement : Province × Substances</div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover table-sm table-cross">
                                <thead class="thead-tb">
                                    <tr>
                                        <th>Province</th>
                                        <th class="text-center">N</th>
                                        <th class="text-center">%pop.</th>
                                        <th class="text-center">Tabac exp %</th>
                                        <th class="text-center">Tabac actif %</th>
                                        <th class="text-center">Chicha actif %</th>
                                        <th class="text-center">Puff actif %</th>
                                        <th class="text-center">VAPE actif %</th>
                                        <th class="text-center">Kobolo actif %</th>
                                        <th class="text-center">Cannabis actif %</th>
                                        <th class="text-center">Halluci. %</th>
                                        <th class="text-center">Passif %</th>
                                        <th class="text-center">Ens. tabac %</th>
                                        <th class="text-center">Msg anti %</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($par_province as $row):
                                        $n = max((int)$row['n'], 1);
                                        $p = fn($v) => round((float)($v ?? 0) / $n * 100, 1);
                                        $cls = fn($v) => $v >= 20 ? 'pct-high' : ($v >= 10 ? 'pct-med' : 'pct-low');
                                    ?>
                                    <tr>
                                        <td class="fw-bold"><?= nettoyer($row['province']) ?></td>
                                        <td class="text-center"><?= number_format($row['n']) ?></td>
                                        <td class="text-center text-muted"><?= $pct($row['n']) ?>%</td>
                                        <?php foreach (['tabac_exp','tabac_actif','chicha_actif','puff_actif','vape_actif','kobolo_actif','cannabis_actif','hallucino','passif_exp','ens_tabac','msg_anti'] as $k):
                                            $v = $p($row[$k]);
                                        ?>
                                        <td class="text-center pct-cell <?= $cls($v) ?>"><?= $v ?>%</td>
                                        <?php endforeach; ?>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">
                            <div class="card shadow-sm">
                                <div class="card-header tb-card-header"><small class="fw-bold">Prévalence tabac actif par province</small></div>
                                <div class="card-body"><canvas id="chartProvinceBar" style="max-height:200px"></canvas></div>
                            </div>
                        </div>
                    </div>

                    <!-- ==================== ONGLET 5 : PRÉVENTION ==================== -->
                    <div class="tab-pane fade" id="tab-prevention">
                        <div class="section-title mb-3">Indicateurs de prévention et d'environnement</div>
                        <?php $pn = max((int)$prevention['n'], 1); ?>
                        <div class="row g-3 mb-4">
                            <?php
                            $indics = [
                                ['label' => 'Ont reçu un enseignement tabac', 'key' => 'ens_tabac', 'icon' => 'bi-book', 'color' => 'primary'],
                                ['label' => 'Ont vu des messages anti-tabac', 'key' => 'msg_anti', 'icon' => 'bi-megaphone', 'color' => 'info'],
                                ['label' => 'Ont vu de la pub tabac (point vente)', 'key' => 'pub_tabac', 'icon' => 'bi-bag', 'color' => 'warning'],
                                ['label' => 'Se sont vu offrir du tabac gratuit', 'key' => 'offre_tabac', 'icon' => 'bi-gift', 'color' => 'danger'],
                                ['label' => 'Ont vu fumer à l\'école', 'key' => 'tabac_ecole', 'icon' => 'bi-building-x', 'color' => 'dark'],
                                ['label' => 'Ont entendu parler de cig. électronique', 'key' => 'cig_entendu', 'icon' => 'bi-lightning', 'color' => 'secondary'],
                                ['label' => 'Tentatives d\'arrêt du tabac', 'key' => 'tentative_arret', 'icon' => 'bi-heart-pulse', 'color' => 'success'],
                            ];
                            foreach ($indics as $ind):
                                $v = round((float)($prevention[$ind['key']] ?? 0) / $pn * 100, 1);
                            ?>
                            <div class="col-md-3 col-6">
                                <div class="card shadow-sm h-100 border-start border-4 border-<?= $ind['color'] ?>">
                                    <div class="card-body py-3">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <div class="small text-muted mb-1"><?= $ind['label'] ?></div>
                                                <div class="kpi-mini text-<?= $ind['color'] ?>"><?= $v ?>%</div>
                                                <div class="small text-muted"><?= number_format($prevention[$ind['key']] ?? 0) ?> / <?= number_format($pn) ?></div>
                                            </div>
                                            <i class="bi <?= $ind['icon'] ?> text-<?= $ind['color'] ?> fs-2 opacity-50"></i>
                                        </div>
                                        <div class="progress mt-2" style="height:4px">
                                            <div class="progress-bar bg-<?= $ind['color'] ?>" style="width:<?= min($v*2,100) ?>%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Croisement type établissement × substances -->
                        <div class="section-title mb-3">Croisement : Type d'établissement × Substances</div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm table-cross">
                                <thead class="thead-tb">
                                    <tr>
                                        <th>Type établissement</th>
                                        <th class="text-center">N</th>
                                        <th class="text-center">Tabac actif %</th>
                                        <th class="text-center">Chicha actif %</th>
                                        <th class="text-center">Kobolo actif %</th>
                                        <th class="text-center">Cannabis actif %</th>
                                        <th class="text-center">Halluci. %</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($par_type_etab as $row):
                                        $n = max((int)$row['n'], 1);
                                        $p = fn($v) => round((float)($v ?? 0) / $n * 100, 1);
                                    ?>
                                    <tr>
                                        <td class="fw-bold"><?= ucfirst(str_replace('_', ' ', $row['type_etab'] ?? 'N/A')) ?></td>
                                        <td class="text-center"><?= number_format($row['n']) ?></td>
                                        <td class="text-center pct-cell"><?= $p($row['tabac_actif']) ?>%</td>
                                        <td class="text-center pct-cell"><?= $p($row['chicha_actif']) ?>%</td>
                                        <td class="text-center pct-cell"><?= $p($row['kobolo_actif']) ?>%</td>
                                        <td class="text-center pct-cell"><?= $p($row['cannabis_actif']) ?>%</td>
                                        <td class="text-center pct-cell"><?= $p($row['hallucino']) ?>%</td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Raisons de fumer -->
                        <?php if (!empty($par_raison)): ?>
                        <div class="section-title mb-3 mt-4">Raisons évoquées pour fumer</div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm table-cross">
                                <thead class="thead-tb">
                                    <tr>
                                        <th>Raison</th>
                                        <th class="text-center">Total</th>
                                        <th class="text-center">%</th>
                                        <th class="text-center">Garçons</th>
                                        <th class="text-center">Filles</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($par_raison as $row): ?>
                                    <tr>
                                        <td><?= nettoyer($row['tabac_raison']) ?></td>
                                        <td class="text-center"><?= number_format($row['n']) ?></td>
                                        <td class="text-center"><?= $pct($row['n']) ?>%</td>
                                        <td class="text-center"><?= number_format($row['garcons']) ?></td>
                                        <td class="text-center"><?= number_format($row['filles']) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- ==================== ONGLET 6 : INITIATION ==================== -->
                    <div class="tab-pane fade" id="tab-initiation">
                        <div class="section-title mb-3">Âge d'initiation au tabac × Sexe</div>
                        <?php if (!empty($par_age_init)):
                            $nb_init    = (int)($init_global['init_total'] ?? 0);
                            $age_moy_g  = $init_global['age_moy_global'] ?? '—';
                            $init_g     = (int)($init_global['init_garcons'] ?? 0);
                            $init_f     = (int)($init_global['init_filles']  ?? 0);
                        ?>

                        <!-- KPI Initiation -->
                        <div class="row g-3 mb-4">
                            <div class="col-6 col-md-3">
                                <div class="card border-0 shadow-sm text-center h-100">
                                    <div class="card-body py-3">
                                        <div class="fs-2 fw-bold text-danger"><?= $age_moy_g ?></div>
                                        <div class="small text-muted">Âge moyen d'initiation</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="card border-0 shadow-sm text-center h-100">
                                    <div class="card-body py-3">
                                        <div class="fs-2 fw-bold text-primary"><?= number_format($nb_init) ?></div>
                                        <div class="small text-muted">Élèves avec âge renseigné</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="card border-0 shadow-sm text-center h-100">
                                    <div class="card-body py-3">
                                        <div class="fs-2 fw-bold" style="color:#0d6efd"><?= number_format($init_g) ?></div>
                                        <div class="small text-muted">Garçons initiés</div>
                                        <div class="small text-muted"><?= $nb_init > 0 ? round($init_g/$nb_init*100,1) : 0 ?>%</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="card border-0 shadow-sm text-center h-100">
                                    <div class="card-body py-3">
                                        <div class="fs-2 fw-bold" style="color:#dc3545"><?= number_format($init_f) ?></div>
                                        <div class="small text-muted">Filles initiées</div>
                                        <div class="small text-muted"><?= $nb_init > 0 ? round($init_f/$nb_init*100,1) : 0 ?>%</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-sm table-cross align-middle">
                                        <thead class="thead-tb">
                                            <tr>
                                                <th>Âge initiation</th>
                                                <th class="text-center">Total</th>
                                                <th class="text-center">% total</th>
                                                <th class="text-center" style="color:#7eb9ff">Garçons</th>
                                                <th class="text-center" style="color:#ff8fa3">Filles</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($par_age_init as $row): ?>
                                            <tr>
                                                <td class="fw-bold"><?= (int)$row['age_init'] ?> ans</td>
                                                <td class="text-center"><?= number_format($row['n']) ?></td>
                                                <td class="text-center">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="progress flex-grow-1" style="height:6px">
                                                            <div class="progress-bar bg-danger" style="width:<?= $nb_init > 0 ? round($row['n']/$nb_init*100) : 0 ?>%"></div>
                                                        </div>
                                                        <span><?= $nb_init > 0 ? round($row['n']/$nb_init*100,1) : 0 ?>%</span>
                                                    </div>
                                                </td>
                                                <td class="text-center text-primary fw-semibold"><?= number_format($row['garcons']) ?></td>
                                                <td class="text-center text-danger fw-semibold"><?= number_format($row['filles']) ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot class="table-light fw-bold">
                                            <tr>
                                                <td>Total</td>
                                                <td class="text-center"><?= number_format($nb_init) ?></td>
                                                <td class="text-center">100%</td>
                                                <td class="text-center text-primary"><?= number_format($init_g) ?></td>
                                                <td class="text-center text-danger"><?= number_format($init_f) ?></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                            <div class="col-12 col-md-6">
                                <div class="card shadow-sm h-100">
                                    <div class="card-header tb-card-header fw-semibold small">Distribution par âge d'initiation (Garçons vs Filles)</div>
                                    <div class="card-body">
                                        <canvas id="chartInitiation" style="max-height:300px"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php else: ?>
                        <div class="alert alert-warning d-flex align-items-center gap-2">
                            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                            <span>Aucune donnée d'âge d'initiation disponible pour ce périmètre.<br>
                            <small class="text-muted">Les élèves n'ayant jamais fumé ne renseignent pas cet âge.</small></span>
                        </div>
                        <?php endif; ?>
                    </div>

                </div><!-- /tab-content -->

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= APP_URL ?>/assets/js/main.js"></script>
    <script>
    // ===== Données PHP → JS =====
    const parSexe   = <?= json_encode($par_sexe) ?>;
    const parClasse = <?= json_encode($par_classe) ?>;
    const parAge    = <?= json_encode($par_age) ?>;
    const parProv   = <?= json_encode($par_province) ?>;
    const parInit   = <?= json_encode($par_age_init) ?>;

    const pct = (v, n) => n > 0 ? Math.round((v||0)/n*1000)/10 : 0;

    // ---- Radar sexe ----
    const sexeLabels = ['Tabac actif','Chicha actif','Puff actif','VAPE actif','Kobolo actif','Cannabis actif'];
    const sexeData = parSexe.map(r => [
        pct(r.tabac_actif, r.n), pct(r.chicha_actif, r.n),
        pct(r.puff_actif, r.n), pct(r.vape_actif, r.n),
        pct(r.kobolo_actif, r.n), pct(r.cannabis_actif, r.n)
    ]);
    const radarEl = document.getElementById('chartSexeRadar');
    if (radarEl) new Chart(radarEl, {
        type: 'radar',
        data: {
            labels: sexeLabels,
            datasets: parSexe.map((r, i) => ({
                label: r.sexe === 'M' ? 'Garçons' : 'Filles',
                data: sexeData[i],
                borderColor: i === 0 ? '#0d6efd' : '#dc3545',
                backgroundColor: i === 0 ? 'rgba(13,110,253,.15)' : 'rgba(220,53,69,.15)',
                pointRadius: 4
            }))
        },
        options: { scales: { r: { beginAtZero: true, ticks: { callback: v => v+'%' } } } }
    });

    // ---- Pie sexe ----
    const pieEl = document.getElementById('chartSexePie');
    if (pieEl) new Chart(pieEl, {
        type: 'doughnut',
        data: {
            labels: parSexe.map(r => r.sexe === 'M' ? 'Garçons' : 'Filles'),
            datasets: [{ data: parSexe.map(r => r.n), backgroundColor: ['#0d6efd','#dc3545'] }]
        },
        options: { plugins: { legend: { position: 'bottom' } }, cutout: '60%' }
    });

    // ---- Bar classe ----
    const classeEl = document.getElementById('chartClasseBar');
    if (classeEl) new Chart(classeEl, {
        type: 'bar',
        data: {
            labels: parClasse.map(r => r.classe),
            datasets: [{
                label: 'Tabac actif %',
                data: parClasse.map(r => pct(r.tabac_actif, r.n)),
                backgroundColor: '#ef4444', borderRadius: 5
            }, {
                label: 'Cannabis actif %',
                data: parClasse.map(r => pct(r.cannabis_actif, r.n)),
                backgroundColor: '#22c55e', borderRadius: 5
            }]
        },
        options: { scales: { y: { beginAtZero: true, ticks: { callback: v => v+'%' } } } }
    });

    // ---- Line âge ----
    const ageEl = document.getElementById('chartAgeLine');
    if (ageEl) new Chart(ageEl, {
        type: 'line',
        data: {
            labels: parAge.map(r => r.tranche_age),
            datasets: [{
                label: 'Tabac actif %', data: parAge.map(r => pct(r.tabac_actif, r.n)),
                borderColor: '#ef4444', tension: .4, fill: false, pointRadius: 5
            },{
                label: 'Cannabis actif %', data: parAge.map(r => pct(r.cannabis_actif, r.n)),
                borderColor: '#22c55e', tension: .4, fill: false, pointRadius: 5
            }]
        },
        options: { scales: { y: { beginAtZero: true, ticks: { callback: v => v+'%' } } } }
    });

    // ---- Bar province ----
    const provEl = document.getElementById('chartProvinceBar');
    if (provEl) new Chart(provEl, {
        type: 'bar',
        data: {
            labels: parProv.map(r => r.province),
            datasets: [{
                label: 'Tabac actif %', data: parProv.map(r => pct(r.tabac_actif, r.n)),
                backgroundColor: '#ef4444', borderRadius: 5
            },{
                label: 'Chicha actif %', data: parProv.map(r => pct(r.chicha_actif, r.n)),
                backgroundColor: '#f59e0b', borderRadius: 5
            },{
                label: 'Cannabis actif %', data: parProv.map(r => pct(r.cannabis_actif, r.n)),
                backgroundColor: '#22c55e', borderRadius: 5
            }]
        },
        options: { scales: { y: { beginAtZero: true, ticks: { callback: v => v+'%' } } } }
    });

    // ---- Bar initiation (groupé) ----
    const initEl = document.getElementById('chartInitiation');
    if (initEl && parInit.length) {
        const initTotal = parInit.reduce((s,r) => s + (+r.n), 0);
        new Chart(initEl, {
            type: 'bar',
            data: {
                labels: parInit.map(r => r.age_init + ' ans'),
                datasets: [{
                    label: 'Garçons',
                    data: parInit.map(r => +r.garcons),
                    backgroundColor: 'rgba(13,110,253,0.75)',
                    borderColor: '#0d6efd',
                    borderWidth: 1,
                    borderRadius: 4
                },{
                    label: 'Filles',
                    data: parInit.map(r => +r.filles),
                    backgroundColor: 'rgba(220,53,69,0.75)',
                    borderColor: '#dc3545',
                    borderWidth: 1,
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            afterBody: (items) => {
                                const row = parInit[items[0].dataIndex];
                                const pct = initTotal > 0 ? Math.round(row.n/initTotal*1000)/10 : 0;
                                return `Total: ${row.n} (${pct}% des initiés)`;
                            }
                        }
                    }
                },
                scales: {
                    x: { grid: { display: false } },
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 50 },
                        title: { display: true, text: 'Nombre d\'élèves' }
                    }
                }
            }
        });
    }
    </script>
</body>
</html>
