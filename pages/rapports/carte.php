<?php
/**
 * Carte interactive du Gabon — Résultats par province / ville / établissement
 */
define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();
global $pdo;
$utilisateur = getUtilisateurConnecte();

// ── Déterminer la campagne active ─────────────────────────────────────────────
$campagne_active_id = null;
$campagne_active = $pdo->query("SELECT id FROM campagnes WHERE statut='active' LIMIT 1")->fetchColumn();
if ($campagne_active) {
    $campagne_active_id = (int)$campagne_active;
}

// ── Filtre par rôle ───────────────────────────────────────────────────────────
$where_cond = "1=1";
$where_params = [];

if ($campagne_active_id) {
    $where_cond .= " AND ce.campagne_id = ?";
    $where_params[] = $campagne_active_id;
}

if (aRole('coordinateur_provincial')) {
    $where_cond .= " AND et.province_id = ?";
    $where_params[] = $utilisateur['province_id'] ?? 0;
} elseif (aRole('point_focal')) {
    $where_cond .= " AND ce.etablissement_id = ?";
    $where_params[] = $utilisateur['etablissement_id'] ?? 0;
}

// ── Données par province ──────────────────────────────────────────────────
$provinces_data = $pdo->prepare("
    SELECT p.id, p.nom,
        COUNT(DISTINCT et.id)                                        AS nb_etab,
        COUNT(re.id)                                                 AS nb_reponses,
        SUM(re.tabac_experimente)                                    AS nb_tabac,
        SUM(re.tabac_fumeur_actif)                                   AS nb_fumeur_actif,
        SUM(re.substance_hallucinogene)                              AS nb_substances,
        SUM(re.cannabis_consommateur_actif)                         AS nb_cannabis,
        SUM(re.sexe='M')                                             AS nb_garcons,
        SUM(re.sexe='F')                                             AS nb_filles,
        ROUND(SUM(re.tabac_experimente)*100/NULLIF(COUNT(re.id),0),1)   AS pct_tabac,
        ROUND(SUM(re.tabac_fumeur_actif)*100/NULLIF(COUNT(re.id),0),1)  AS pct_fumeur,
        ROUND(SUM(re.substance_hallucinogene)*100/NULLIF(COUNT(re.id),0),1) AS pct_subst,
        ROUND(SUM(re.cannabis_consommateur_actif)*100/NULLIF(COUNT(re.id),0),1) AS pct_cannabis
    FROM provinces p
    LEFT JOIN etablissements et ON et.province_id = p.id
    LEFT JOIN campagne_etablissements ce ON ce.etablissement_id = et.id
    LEFT JOIN reponses_eleves re ON re.campagne_etablissement_id = ce.id
    WHERE $where_cond
    GROUP BY p.id, p.nom
    ORDER BY p.id
");
$provinces_data->execute($where_params);
$provinces_data = $provinces_data->fetchAll(PDO::FETCH_ASSOC);

// Indexer par id
$prov_by_id = [];
foreach ($provinces_data as $p) $prov_by_id[$p['id']] = $p;

// ── Top établissements par province ──────────────────────────────────────
$top_etabs = $pdo->prepare("
    SELECT et.id, et.nom AS etab_nom, p.id AS province_id, p.nom AS province_nom,
        v.nom AS ville_nom,
        COUNT(re.id) AS nb,
        ROUND(SUM(re.tabac_experimente)*100/NULLIF(COUNT(re.id),0),1)    AS pct_tabac,
        ROUND(SUM(re.tabac_fumeur_actif)*100/NULLIF(COUNT(re.id),0),1) AS pct_fumeur
    FROM etablissements et
    JOIN provinces p ON et.province_id = p.id
    JOIN villes v ON et.ville_id = v.id
    LEFT JOIN campagne_etablissements ce ON ce.etablissement_id = et.id
    LEFT JOIN reponses_eleves re ON re.campagne_etablissement_id = ce.id
    WHERE $where_cond
    GROUP BY et.id, et.nom, p.id, p.nom, v.nom
    HAVING nb > 0
    ORDER BY p.id, nb DESC
");
$top_etabs->execute($where_params);
$top_etabs = $top_etabs->fetchAll(PDO::FETCH_ASSOC);

// Grouper par province
$etabs_by_province = [];
foreach ($top_etabs as $e) {
    $etabs_by_province[$e['province_id']][] = $e;
}

// ── Données HM par province ──────────────────────────────────────────────
$hm_by_province = [];
try {
    $hm_rows = $pdo->query("
        SELECT p.id, COUNT(rh.id) AS nb_hm,
            SUM(rh.absenteisme_durant_regles='oui') AS nb_absenteisme,
            ROUND(SUM(rh.absenteisme_durant_regles='oui')*100/NULLIF(COUNT(rh.id),0),1) AS pct_absenteisme
        FROM provinces p
        LEFT JOIN reponses_hygiene_menstruelle rh ON rh.province_id = p.id
        GROUP BY p.id
    ")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($hm_rows as $h) $hm_by_province[$h['id']] = $h;
} catch (Exception $e) { $hm_by_province = []; }

// ── Totaux globaux ──────────────────────────────────────────────────────────────
$where_cond_re = $where_cond; // Copier le filtre pour reponses_eleves
$where_cond_hm = "1=1";
$where_params_hm = [];

if ($campagne_active_id) {
    $where_cond_hm .= " AND ce.campagne_id = ?";
    $where_params_hm[] = $campagne_active_id;
}

if (aRole('coordinateur_provincial')) {
    $where_cond_hm .= " AND rh.province_id = ?";
    $where_params_hm[] = $utilisateur['province_id'] ?? 0;
} elseif (aRole('point_focal')) {
    // Pour HM, pas de filtre par établissement car c'est par province
}

$glob_hm_query = "SELECT COUNT(*) AS total_hm, SUM(absenteisme_durant_regles='oui') AS nb_absenteisme
    FROM reponses_hygiene_menstruelle rh
    LEFT JOIN campagne_etablissements ce ON rh.campagne_etablissement_id = ce.id
    WHERE $where_cond_hm";
$glob_hm_stmt = $pdo->prepare($glob_hm_query);
$glob_hm_stmt->execute($where_params_hm);
$glob_hm = $glob_hm_stmt->fetch(PDO::FETCH_ASSOC);

$glob_query = "SELECT COUNT(*) AS total,
        SUM(tabac_experimente) AS tabac,
        SUM(tabac_fumeur_actif) AS fumeur_actif,
        SUM(substance_hallucinogene) AS substances,
        SUM(cannabis_consommateur_actif) AS cannabis,
        SUM(sexe='M') AS garcons, SUM(sexe='F') AS filles,
        ROUND(SUM(tabac_experimente)*100/COUNT(*),1) AS pct_tabac,
        ROUND(SUM(tabac_fumeur_actif)*100/COUNT(*),1) AS pct_fumeur,
        ROUND(SUM(substance_hallucinogene)*100/COUNT(*),1) AS pct_subst,
        ROUND(SUM(cannabis_consommateur_actif)*100/COUNT(*),1) AS pct_cannabis,
        COUNT(DISTINCT campagne_etablissement_id) AS nb_etab_actifs
    FROM reponses_eleves re
    JOIN campagne_etablissements ce ON re.campagne_etablissement_id = ce.id
    WHERE $where_cond_re";
$glob_stmt = $pdo->prepare($glob_query);
$glob_stmt->execute($where_params);
$glob = $glob_stmt->fetch(PDO::FETCH_ASSOC);

$flash = getFlashMessage();

// Calcul max pour choroplèthe
$max_rep = max(array_column($provinces_data, 'nb_reponses') ?: [1]);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carte du Gabon — <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        #map-leaflet { height: 480px; border-radius: 10px; z-index: 1; }
        .kpi-mini { background:#f8fafc; border-radius:10px; padding:.6rem 1rem; text-align:center; }
        .kpi-mini .val { font-size:1.5rem; font-weight:700; line-height:1; }
        .kpi-mini .lbl { font-size:.65rem; color:#64748b; text-transform:uppercase; letter-spacing:.05em; }
        .heat-bar { height:6px; border-radius:3px; background:#e2e8f0; overflow:hidden; margin-top:4px; }
        .heat-fill { height:100%; border-radius:3px; }
        #detail-panel { min-height: 300px; }
        .leaflet-popup-content { min-width: 200px; font-size:.85rem; }
        .leaflet-popup-content strong { font-size:1rem; }
        .stat-pill { display:inline-block; background:#f1f5f9; border-radius:20px; padding:2px 8px; margin:2px 0; font-size:.75rem; }
        .legend-choropleth { background:white; padding:8px 12px; border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,.15); font-size:.78rem; line-height:1.6; }
        .legend-choropleth i { width:14px; height:14px; display:inline-block; border-radius:3px; margin-right:5px; vertical-align:middle; }
    </style>
</head>
<body>
<?php include __DIR__ . '/../../includes/navbar.php'; ?>
<div class="container-fluid">
<div class="row">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <main class="col-12 col-md px-md-4 py-4">

        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom flex-wrap gap-2">
            <div>
                <h1 class="h3 mb-0"><i class="bi bi-map me-2 text-primary"></i>Carte interactive — Gabon</h1>
                <small class="text-muted">Résultats de l'enquête tabagisme par province et établissement</small>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= url('pages/rapports/index.php') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-bar-chart me-1"></i>Rapports</a>
                <a href="<?= url('pages/rapports/analyse-croisee.php') ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-intersect me-1"></i>Analyse croisée</a>
            </div>
        </div>

        <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
            <?= $flash['text'] ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- KPI globaux -->
        <div class="row g-2 mb-4">
            <?php
            $kpis_glob = [
                ['val'=>number_format((int)$glob['total']),       'lbl'=>'Questionnaires', 'color'=>'#3b82f6'],
                ['val'=>number_format((int)$glob['garcons']),     'lbl'=>'Garçons',        'color'=>'#6366f1'],
                ['val'=>number_format((int)$glob['filles']),      'lbl'=>'Filles',         'color'=>'#ec4899'],
                ['val'=>$glob['pct_tabac'].'%',                   'lbl'=>'Tabac expér.',   'color'=>'#ef4444'],
                ['val'=>$glob['pct_fumeur'].'%',                  'lbl'=>'Fumeurs actifs', 'color'=>'#f97316'],
                ['val'=>$glob['pct_subst'].'%',                   'lbl'=>'Substances',     'color'=>'#8b5cf6'],
                ['val'=>$glob['pct_cannabis'].'%',                'lbl'=>'Cannabis',       'color'=>'#14b8a6'],
                ['val'=>number_format((int)$glob['nb_etab_actifs']),'lbl'=>'Étab. actifs', 'color'=>'#10b981'],
            ];
            if ((int)($glob_hm['total_hm'] ?? 0) > 0) {
                $kpis_glob[] = ['val'=>number_format((int)$glob_hm['total_hm']),'lbl'=>'Réponses HM','color'=>'#db2777'];
                $kpis_glob[] = ['val'=>$glob_hm['nb_absenteisme'] ?? 0,'lbl'=>'Abs. menstruel','color'=>'#f43f5e'];
            }
            foreach ($kpis_glob as $kg):
            ?>
            <div class="col-6 col-md-3 col-xl-auto flex-xl-fill">
                <div class="kpi-mini border shadow-sm h-100">
                    <div class="val" style="color:<?= $kg['color'] ?>"><?= $kg['val'] ?></div>
                    <div class="lbl"><?= $kg['lbl'] ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="row g-3">
            <!-- ── Colonne carte Leaflet ──────────────────────────────────── -->
            <div class="col-12 col-lg-5">

                <!-- Sélecteur d'indicateur -->
                <div class="card border-0 shadow-sm mb-2">
                    <div class="card-body py-2 d-flex gap-2 align-items-center flex-wrap">
                        <span class="fw-semibold small me-1">Taille des points :</span>
                        <?php foreach ([
                            'reponses'   => ['Questionnaires','#3b82f6'],
                            'pct_tabac'  => ['% Tabac','#ef4444'],
                            'pct_fumeur' => ['% Fumeurs','#f97316'],
                            'pct_subst'  => ['% Substances','#8b5cf6'],
                            'pct_abs_mens' => ['% Abs. mens.','#db2777'],
                        ] as $key => [$lbl, $col]): ?>
                        <button class="btn btn-sm btn-indicator <?= $key==='reponses'?'active':'' ?>"
                                data-indicator="<?= $key ?>" data-color="<?= $col ?>"
                                style="background:<?= $key==='reponses'?$col:'#f1f5f9' ?>;color:<?= $key==='reponses'?'#fff':'#374151' ?>;border:none;border-radius:20px;padding:3px 12px;font-size:.78rem">
                            <?= $lbl ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Carte Leaflet -->
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0 overflow-hidden" style="border-radius:10px">
                        <div id="map-leaflet"></div>
                    </div>
                </div>
            </div>

            <!-- ── Colonne détails ───────────────────────────────────────── -->
            <div class="col-12 col-lg-7">
                <!-- Panel détail sélection -->
                <div id="detail-panel">
                    <!-- Résumé global par défaut -->
                    <div id="panel-global">
                        <div class="card border-0 shadow-sm mb-3">
                            <div class="card-header bg-white border-0 fw-semibold">
                                <i class="bi bi-globe2 me-2 text-primary"></i>Vue nationale — toutes provinces
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover mb-0 align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="ps-3">Province</th>
                                                <th class="text-end">Réponses</th>
                                                <th class="text-end">Étab.</th>
                                                <th class="text-end">Tabac</th>
                                                <th class="text-end">Fumeurs</th>
                                                <th class="text-end pe-3">Substances</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($provinces_data as $pd): ?>
                                        <tr class="prov-row" data-province-id="<?= $pd['id'] ?>" style="cursor:pointer">
                                            <td class="ps-3 fw-semibold small">
                                                <?php
                                                $nb = (int)$pd['nb_reponses'];
                                                $pct_fill = $max_rep > 0 ? round($nb*100/$max_rep) : 0;
                                                ?>
                                                <?= htmlspecialchars($pd['nom']) ?>
                                                <div class="heat-bar"><div class="heat-fill bg-primary" style="width:<?= $pct_fill ?>%"></div></div>
                                            </td>
                                            <td class="text-end">
                                                <?= $nb > 0 ? '<span class="badge bg-primary">'.number_format($nb).'</span>' : '<span class="text-muted small">—</span>' ?>
                                            </td>
                                            <td class="text-end small text-muted"><?= (int)$pd['nb_etab'] ?></td>
                                            <td class="text-end small <?= ($pd['pct_tabac']??0)>10?'text-danger fw-bold':'' ?>"><?= $nb>0?($pd['pct_tabac']??0).'%':'—' ?></td>
                                            <td class="text-end small <?= ($pd['pct_fumeur']??0)>5?'text-warning fw-bold':'' ?>"><?= $nb>0?($pd['pct_fumeur']??0).'%':'—' ?></td>
                                            <td class="text-end small pe-3 <?= ($pd['pct_subst']??0)>15?'text-purple fw-bold':'' ?>"><?= $nb>0?($pd['pct_subst']??0).'%':'—' ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Graphique national par classe -->
                        <?php
                        $par_classe_nat = $pdo->query("
                            SELECT classe, COUNT(*) n,
                                ROUND(SUM(tabac_fumeur_actif)*100/COUNT(*),1) pct_tabac
                            FROM reponses_eleves WHERE classe IS NOT NULL
                            GROUP BY classe
                            ORDER BY FIELD(classe,'6eme','5eme','4eme','3eme','2nde','1ere','Tle')
                        ")->fetchAll(PDO::FETCH_ASSOC);
                        ?>
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white border-0 fw-semibold">
                                <i class="bi bi-mortarboard me-2 text-warning"></i>Répartition nationale par niveau scolaire
                            </div>
                            <div class="card-body pt-0">
                                <canvas id="chartNatClasse" style="max-height:180px"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Panel province (caché par défaut) -->
                    <div id="panel-province" style="display:none">
                        <div class="card border-0 shadow-sm mb-3">
                            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                                <span class="fw-semibold" id="prov-title"></span>
                                <button class="btn btn-sm btn-outline-secondary" id="btn-back-global">
                                    <i class="bi bi-arrow-left me-1"></i>Vue nationale
                                </button>
                            </div>
                            <div class="card-body">
                                <!-- KPI province -->
                                <div class="row g-2 mb-3" id="prov-kpis"></div>
                                <!-- Graphique province -->
                                <canvas id="chartProvClasse" style="max-height:160px"></canvas>
                            </div>
                        </div>

                        <!-- Top établissements de la province -->
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white border-0 fw-semibold">
                                <i class="bi bi-building me-2 text-success"></i>Établissements
                                <span class="badge bg-success ms-1" id="prov-etab-count"></span>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0 align-middle" id="prov-etab-table">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-3">#</th>
                                            <th>Établissement</th>
                                            <th class="text-end">Réponses</th>
                                            <th class="text-end pe-3">% Tabac</th>
                                        </tr>
                                    </thead>
                                    <tbody id="prov-etab-body"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </main>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= APP_URL ?>/assets/js/main.js"></script>
<script>
// ── Données PHP → JS ──────────────────────────────────────────────────────
const PROVINCES  = <?= json_encode($prov_by_id, JSON_UNESCAPED_UNICODE) ?>;
const ETABS      = <?= json_encode($etabs_by_province, JSON_UNESCAPED_UNICODE) ?>;
const NAT_CLASSE = <?= json_encode($par_classe_nat, JSON_UNESCAPED_UNICODE) ?>;
const HM_DATA    = <?= json_encode($hm_by_province, JSON_UNESCAPED_UNICODE) ?>;

// ── Coordonnées des chefs-lieux de province (WGS84 lat, lon) ────────────
// DB id : 1=Estuaire, 2=Haut-Ogooué, 3=Moyen-Ogooué, 4=Ngounié,
//         5=Nyanga,   6=Ogooué-Ivindo, 7=Ogooué-Lolo, 8=Ogooué-Maritime, 9=Woleu-Ntem
const PROVINCE_COORDS = {
    1: { lat:  0.3901, lng:  9.4544, chef: 'Libreville'    },
    2: { lat: -1.6333, lng: 13.5833, chef: 'Franceville'   },
    3: { lat: -0.6890, lng: 10.2171, chef: 'Lambaréné'     },
    4: { lat: -1.0000, lng: 11.8500, chef: 'Mouila'        },
    5: { lat: -2.8000, lng: 11.0500, chef: 'Tchibanga'     },
    6: { lat:  0.8671, lng: 13.1711, chef: 'Makokou'       },
    7: { lat: -0.7992, lng: 12.6207, chef: 'Koulamoutou'   },
    8: { lat: -1.8639, lng:  9.7671, chef: 'Port-Gentil'   },
    9: { lat:  1.6236, lng: 11.5932, chef: 'Oyem'          },
};

// ── Carte Leaflet ─────────────────────────────────────────────────────────
const map = L.map('map-leaflet', {
    center: [-0.8, 12.0],
    zoom: 6,
    zoomControl: true,
    scrollWheelZoom: true
});

// Fond sans labels (CartoDB Positron No Labels) — aucune ville affichée
L.tileLayer('https://{s}.basemaps.cartocdn.com/light_nolabels/{z}/{x}/{y}{r}.png', {
    attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> © <a href="https://carto.com/">CARTO</a>',
    subdomains: 'abcd',
    maxZoom: 19
}).addTo(map);

// ── Paramètres indicateurs ────────────────────────────────────────────────
let currentIndicator = 'reponses';
const INDICATOR_COLORS = {
    reponses:       [37,99,235],
    pct_tabac:      [185,28,28],
    pct_fumeur:     [194,65,12],
    pct_subst:      [109,40,217],
    pct_abs_mens:   [219,39,119],
};

function getIndicatorValue(pd, indicator) {
    if (!pd) return 0;
    if (indicator === 'reponses') return +pd.nb_reponses || 0;
    if (indicator === 'pct_abs_mens') {
        const hm = HM_DATA[pd.id] || {};
        return +hm.pct_absenteisme || 0;
    }
    return +pd[indicator] || 0;
}

function getMarkerStyle(pid) {
    const pd  = PROVINCES[pid] || {};
    const val = getIndicatorValue(pd, currentIndicator);
    const nb  = +pd.nb_reponses || 0;
    const vals = Object.values(PROVINCES).map(p => getIndicatorValue(p, currentIndicator));
    const maxV = Math.max(...vals, 1);
    const t = val / maxV;
    // Rayon entre 10 et 36px
    const radius = nb === 0 ? 10 : Math.round(10 + t * 26);
    const [r,g,b] = INDICATOR_COLORS[currentIndicator] || INDICATOR_COLORS.reponses;
    const alpha = nb === 0 ? 0.25 : 0.45 + t * 0.5;
    const color = nb === 0 ? '#94a3b8' : `rgb(${r},${g},${b})`;
    return { radius, color, fillColor: color, fillOpacity: alpha, weight: 2, opacity: 0.9 };
}

// ── Marqueurs circulaires ─────────────────────────────────────────────────
const markersByPid = {};
let selectedPid = null;

function buildTooltipHTML(pid) {
    const pd  = PROVINCES[pid] || {};
    const nb  = +pd.nb_reponses || 0;
    const nom = pd.nom || `Province ${pid}`;
    const chef = (PROVINCE_COORDS[pid] || {}).chef || '';
    const hm = HM_DATA[pd.id] || {};
    const hasHm = (+hm.nb_hm||0) > 0;
    if (nb === 0 && !hasHm) return `<strong>${nom}</strong><br><small>${chef}</small><br><span style="opacity:.6">Aucune donnée</span>`;
    let html = `<strong>${nom}</strong> <small style="opacity:.6">(${chef})</small><br>`;
    if (nb > 0) {
        html += `<span class="stat-pill">📋 ${nb.toLocaleString('fr')} questionnaires</span><br>
        <span class="stat-pill">🚬 ${pd.pct_tabac||0}% tabac</span>
        <span class="stat-pill">🔥 ${pd.pct_fumeur||0}% fumeurs</span><br>
        <span class="stat-pill">💊 ${pd.pct_subst||0}% substances</span>
        <span class="stat-pill">🏫 ${pd.nb_etab||0} étab.</span>`;
    }
    if (hasHm) {
        if (nb > 0) html += '<br>';
        html += `<span class="stat-pill" style="background:#fce7f3;color:#be185d">🩸 ${hm.nb_hm} HM — ${hm.pct_absenteisme||0}% abs.</span>`;
    }
    html += '<br><small style="opacity:.5">Cliquez pour les tendances détaillées</small>';
    return html;
}

function initMarkers() {
    Object.keys(markersByPid).forEach(pid => map.removeLayer(markersByPid[pid]));

    Object.entries(PROVINCE_COORDS).forEach(([pid, coord]) => {
        pid = +pid;
        const style = getMarkerStyle(pid);
        const marker = L.circleMarker([coord.lat, coord.lng], style);
        marker.bindTooltip(buildTooltipHTML(pid), { sticky: true });
        marker.on('click', () => selectProvince(pid));

        // Label nom de province
        const pd = PROVINCES[pid] || {};
        const label = L.divIcon({
            className: '',
            html: `<div style="font-size:11px;font-weight:700;color:#1e293b;white-space:nowrap;
                        text-shadow:0 0 3px #fff,0 0 3px #fff;margin-top:${style.radius+4}px;
                        text-align:center;transform:translateX(-50%)">${pd.nom||''}</div>`,
            iconAnchor: [0, 0]
        });
        L.marker([coord.lat, coord.lng], { icon: label, interactive: false }).addTo(map);

        marker.addTo(map);
        markersByPid[pid] = marker;
    });
}

function refreshMarkers() {
    Object.entries(markersByPid).forEach(([pid, marker]) => {
        pid = +pid;
        const style = getMarkerStyle(pid);
        marker.setStyle(style);
        marker.setRadius(style.radius);
        marker.setTooltipContent(buildTooltipHTML(pid));
    });
}

initMarkers();

// ── Légende taille ────────────────────────────────────────────────────────
const legend = L.control({ position: 'bottomleft' });
legend.onAdd = function() {
    const div = L.DomUtil.create('div', 'legend-choropleth');
    div.id = 'map-legend';
    return div;
};
legend.addTo(map);

function updateLegend() {
    const labels = { reponses:'Questionnaires', pct_tabac:'% Tabac', pct_fumeur:'% Fumeurs', pct_subst:'% Substances', pct_abs_mens:'% Abs. menstruel' };
    const [r,g,b] = INDICATOR_COLORS[currentIndicator];
    const col = `rgb(${r},${g},${b})`;
    const div = document.getElementById('map-legend');
    if (!div) return;
    div.innerHTML = `<b>${labels[currentIndicator]}</b><br>
        <svg width="70" height="18" style="vertical-align:middle">
          <circle cx="9"  cy="9" r="5"  fill="${col}" opacity=".5"/>
          <circle cx="28" cy="9" r="9"  fill="${col}" opacity=".7"/>
          <circle cx="52" cy="9" r="13" fill="${col}" opacity=".9"/>
        </svg> Faible → Élevé<br>
        <i style="background:#94a3b8"></i> Sans données`;
}
updateLegend();

// ── Boutons indicateurs ───────────────────────────────────────────────────
document.querySelectorAll('.btn-indicator').forEach(btn => {
    btn.addEventListener('click', function() {
        currentIndicator = this.dataset.indicator;
        const col = this.dataset.color;
        document.querySelectorAll('.btn-indicator').forEach(b => {
            b.style.background = '#f1f5f9'; b.style.color = '#374151';
        });
        this.style.background = col; this.style.color = '#fff';
        refreshMarkers();
        updateLegend();
    });
});

// ── Lignes table → sélection province ────────────────────────────────────
document.querySelectorAll('.prov-row').forEach(row => {
    row.addEventListener('click', () => selectProvince(+row.dataset.provinceId));
});

// ── Graphique national par classe ─────────────────────────────────────────
const ctxNat = document.getElementById('chartNatClasse');
let chartNat = new Chart(ctxNat, {
    type: 'bar',
    data: {
        labels: NAT_CLASSE.map(r => r.classe),
        datasets: [
            { label: 'Élèves', data: NAT_CLASSE.map(r => +r.n), backgroundColor: '#3b82f6', borderRadius: 5, yAxisID: 'y' },
            { label: '% Tabac', data: NAT_CLASSE.map(r => +r.pct_tabac), type: 'line', borderColor: '#ef4444', backgroundColor: 'transparent', pointRadius: 4, yAxisID: 'y2' }
        ]
    },
    options: {
        responsive: true, maintainAspectRatio: true,
        plugins: { legend: { position: 'bottom', labels: { font: { size: 11 } } } },
        scales: {
            y:  { beginAtZero: true, title: { display: true, text: 'Nb élèves', font:{size:10} } },
            y2: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: '% Tabac', font:{size:10} } }
        }
    }
});

const ctxProv = document.getElementById('chartProvClasse');
let chartProv = null;

// ── Sélection province ────────────────────────────────────────────────────
function selectProvince(pid) {
    const pd = PROVINCES[pid];
    if (!pd) return;

    // Centrer la carte sur le marqueur de la province
    const coord = PROVINCE_COORDS[pid];
    if (coord) map.setView([coord.lat, coord.lng], 8, { animate: true });

    // Mettre en évidence le marqueur sélectionné
    if (selectedPid && markersByPid[selectedPid]) {
        markersByPid[selectedPid].setStyle(getMarkerStyle(selectedPid));
    }
    selectedPid = pid;
    if (markersByPid[pid]) {
        markersByPid[pid].setStyle({ ...getMarkerStyle(pid), color: '#1e293b', weight: 4 });
    }

    document.getElementById('panel-global').style.display = 'none';
    document.getElementById('panel-province').style.display = 'block';

    document.getElementById('prov-title').innerHTML =
        `<i class="bi bi-geo-alt-fill text-primary me-2"></i>${pd.nom}`;

    const nb = +pd.nb_reponses || 0;
    const hm = HM_DATA[pid] || {};
    const hasHm = (+hm.nb_hm||0) > 0;
    const kpis = [
        { val: nb > 0 ? nb.toLocaleString('fr') : '—', lbl: 'Questionnaires', color: '#3b82f6' },
        { val: nb > 0 ? (pd.pct_tabac||0)+'%' : '—',  lbl: 'Tabac exp.',      color: '#ef4444' },
        { val: nb > 0 ? (pd.pct_fumeur||0)+'%' : '—', lbl: 'Fumeurs actifs',  color: '#f97316' },
        { val: nb > 0 ? (pd.pct_subst||0)+'%' : '—',  lbl: 'Substances',      color: '#8b5cf6' },
        { val: nb > 0 ? (pd.pct_cannabis||0)+'%' : '—', lbl: 'Cannabis',      color: '#14b8a6' },
        { val: (+pd.nb_etab||0), lbl: 'Établissements', color: '#10b981' },
    ];
    if (hasHm) {
        kpis.push({ val: (+hm.nb_hm).toLocaleString('fr'), lbl: 'Réponses HM', color: '#db2777' });
        kpis.push({ val: (hm.pct_absenteisme||0)+'%', lbl: 'Absentéisme', color: '#f43f5e' });
    }
    document.getElementById('prov-kpis').innerHTML = kpis.map(k =>
        `<div class="col-6 col-md-4"><div class="kpi-mini border">
            <div class="val" style="font-size:1.3rem;color:${k.color}">${k.val}</div>
            <div class="lbl">${k.lbl}</div>
        </div></div>`
    ).join('');

    const etabs = ETABS[pid] || [];
    if (chartProv) chartProv.destroy();

    if (nb === 0) {
        ctxProv.parentElement.innerHTML = '<div class="text-center text-muted py-3"><i class="bi bi-inbox fs-2 d-block mb-2"></i>Aucune donnée pour cette province</div>';
    } else {
        const top8 = etabs.slice(0, 8);
        chartProv = new Chart(ctxProv, {
            type: 'bar',
            data: {
                labels: top8.map(e => e.etab_nom.length > 22 ? e.etab_nom.substring(0,22)+'…' : e.etab_nom),
                datasets: [{ label: 'Réponses', data: top8.map(e => +e.nb), backgroundColor: '#3b82f6', borderRadius: 5 }]
            },
            options: {
                indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true } }
            }
        });
        ctxProv.style.maxHeight = Math.min(30 + top8.length * 28, 280) + 'px';
    }

    document.getElementById('prov-etab-count').textContent = etabs.length;
    const tbody = document.getElementById('prov-etab-body');
    tbody.innerHTML = etabs.length === 0
        ? '<tr><td colspan="4" class="text-center text-muted py-3">Aucun établissement avec données</td></tr>'
        : etabs.map((e, i) => `
            <tr>
                <td class="ps-3 text-muted small">${i+1}</td>
                <td>
                    <div class="small fw-semibold">${e.etab_nom}</div>
                    <div class="text-muted" style="font-size:.7rem">${e.ville_nom}</div>
                </td>
                <td class="text-end"><span class="badge bg-primary">${parseInt(e.nb).toLocaleString('fr')}</span></td>
                <td class="text-end pe-3 small ${+e.pct_tabac > 10 ? 'text-danger fw-bold' : 'text-muted'}">${e.pct_tabac||0}%</td>
            </tr>`).join('');
}

// Retour vue globale
document.getElementById('btn-back-global').addEventListener('click', () => {
    map.setView([-0.8, 12.0], 6);
    // Réinitialiser style marqueurs
    if (selectedPid && markersByPid[selectedPid]) {
        markersByPid[selectedPid].setStyle(getMarkerStyle(selectedPid));
    }
    selectedPid = null;
    document.getElementById('panel-global').style.display = 'block';
    document.getElementById('panel-province').style.display = 'none';
    if (chartProv) { chartProv.destroy(); chartProv = null; }
});
</script>
</body>
</html>
