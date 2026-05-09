<?php
/**
 * Tableau de bord — Hygiène Menstruelle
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
$f_classe        = $_GET['classe']        ?? '';
$f_tranche_age   = $_GET['tranche_age']   ?? '';
$f_campagne      = $_GET['campagne']      ?? '';

$where  = ['1=1'];
$params = [];

if (aRole('coordinateur_provincial')) {
    $where[] = 'r.province_id = ?'; $params[] = $utilisateur['province_id'];
}

if ($f_province)      { $where[] = 'r.province_id = ?';                  $params[] = $f_province; }
if ($f_ville)         { $where[] = 'r.ville_id = ?';                      $params[] = $f_ville; }
if ($f_etablissement) { $where[] = 'r.etablissement_id = ?';              $params[] = $f_etablissement; }
if ($f_classe)        { $where[] = 'r.classe = ?';                        $params[] = $f_classe; }
if ($f_tranche_age)   { $where[] = 'r.tranche_age = ?';                   $params[] = $f_tranche_age; }
if ($f_campagne)      { $where[] = 'r.campagne_etablissement_id IN (SELECT id FROM campagne_etablissements WHERE campagne_id = ?)'; $params[] = $f_campagne; }

$wc = implode(' AND ', $where);

// ── KPIs ─────────────────────────────────────────────────────────────────────
$kpi = $pdo->prepare("SELECT
    COUNT(*) as total,
    SUM(r.difficulte_douleurs)                          as nb_douleurs,
    SUM(r.difficulte_manque_protections)                as nb_manque_prot,
    SUM(r.difficulte_absence_toilettes)                 as nb_abs_toilettes,
    SUM(r.absenteisme_durant_regles IN ('oui','parfois')) as nb_absenteisme,
    SUM(r.toilettes_separees_ecole = 1)                 as nb_toilettes_sep,
    SUM(r.acces_eau_potable_ecole = 1)                  as nb_eau_potable,
    SUM(r.connaissance_hygiene_men = 'oui')             as nb_connaissance_oui,
    SUM(r.sensibilisation_sur_regles = 1)               as nb_sensibilisees,
    SUM(r.interdits_durant_regles = 1)                  as nb_interdits,
    SUM(r.absence_protection_manque_argent IN ('r_guli_rement','a_chaque_cycle')) as nb_precaires,
    AVG(r.age_premieres_regles)                         as moy_age_regles,
    AVG(r.nb_jours_absence_par_regles)                  as moy_jours_absence
    FROM reponses_hygiene_menstruelle r WHERE $wc");
$kpi->execute($params);
$k = $kpi->fetch();

$total = (int)($k['total'] ?? 0);

function pct($num, $den) {
    if (!$den) return 0;
    return round($num * 100 / $den, 1);
}

// ── Par province ─────────────────────────────────────────────────────────────
$by_prov = $pdo->prepare("SELECT
    p.nom as province,
    COUNT(*) as total,
    SUM(r.difficulte_manque_protections)  as manque_prot,
    SUM(r.absenteisme_durant_regles IN ('oui','parfois')) as absenteisme,
    SUM(r.difficulte_douleurs)            as douleurs
    FROM reponses_hygiene_menstruelle r
    LEFT JOIN provinces p ON r.province_id = p.id
    WHERE $wc GROUP BY r.province_id, p.nom ORDER BY total DESC");
$by_prov->execute($params);
$provinces_data = $by_prov->fetchAll();

// ── Par classe ───────────────────────────────────────────────────────────────
$by_classe = $pdo->prepare("SELECT classe, COUNT(*) as total,
    SUM(difficulte_manque_protections) as manque_prot
    FROM reponses_hygiene_menstruelle r WHERE $wc AND classe IS NOT NULL
    GROUP BY classe ORDER BY total DESC LIMIT 15");
$by_classe->execute($params);
$classe_data = $by_classe->fetchAll();

// ── Méthodes utilisées ───────────────────────────────────────────────────────
$methodes = $pdo->prepare("SELECT methodes_utilisees, COUNT(*) as n
    FROM reponses_hygiene_menstruelle r WHERE $wc AND methodes_utilisees IS NOT NULL
    GROUP BY methodes_utilisees ORDER BY n DESC LIMIT 10");
$methodes->execute($params);
$methodes_data = $methodes->fetchAll();

// ── Mode obtention protections ───────────────────────────────────────────────
$mode_obt = $pdo->prepare("SELECT mode_obtention_serviettes, COUNT(*) as n
    FROM reponses_hygiene_menstruelle r WHERE $wc AND mode_obtention_serviettes IS NOT NULL
    GROUP BY mode_obtention_serviettes ORDER BY n DESC LIMIT 10");
$mode_obt->execute($params);
$mode_data = $mode_obt->fetchAll();

// ── Absentéisme distribution ─────────────────────────────────────────────────
$absente = $pdo->prepare("SELECT absenteisme_durant_regles, COUNT(*) as n
    FROM reponses_hygiene_menstruelle r WHERE $wc AND absenteisme_durant_regles IS NOT NULL
    GROUP BY absenteisme_durant_regles ORDER BY n DESC");
$absente->execute($params);
$absente_data = $absente->fetchAll();

// ── Listes filtres ───────────────────────────────────────────────────────────
$provinces_list  = $pdo->query("SELECT DISTINCT p.id, p.nom FROM provinces p JOIN reponses_hygiene_menstruelle r ON p.id=r.province_id ORDER BY p.nom")->fetchAll();
$classes_list    = $pdo->query("SELECT DISTINCT classe FROM reponses_hygiene_menstruelle WHERE classe IS NOT NULL ORDER BY classe")->fetchAll(PDO::FETCH_COLUMN);
$tranches_list   = $pdo->query("SELECT DISTINCT tranche_age FROM reponses_hygiene_menstruelle WHERE tranche_age IS NOT NULL ORDER BY tranche_age")->fetchAll(PDO::FETCH_COLUMN);
$campagnes_list  = $pdo->query("SELECT id, titre, annee FROM campagnes WHERE type_enquete='hygiene_menstruelle' ORDER BY annee DESC")->fetchAll();
$villes_list     = $f_province ? $pdo->prepare("SELECT DISTINCT v.id,v.nom FROM villes v JOIN reponses_hygiene_menstruelle r ON v.id=r.ville_id WHERE v.province_id=? ORDER BY v.nom") : null;
if ($villes_list) { $villes_list->execute([$f_province]); $villes_list = $villes_list->fetchAll(); }
$etabs_list      = $f_ville ? $pdo->prepare("SELECT DISTINCT e.id,e.nom FROM etablissements e JOIN reponses_hygiene_menstruelle r ON e.id=r.etablissement_id WHERE e.ville_id=? ORDER BY e.nom") : null;
if ($etabs_list) { $etabs_list->execute([$f_ville]); $etabs_list = $etabs_list->fetchAll(); }

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hygiène Menstruelle — <?= APP_NAME ?></title>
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
        <h1><i class="bi bi-heart-pulse me-2"></i>Tableau de bord — Hygiène Menstruelle</h1>
        <div class="text-muted small">Enquête nationale de prévalence de la précarité menstruelle · <?= number_format($total) ?> répondantes</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= url('pages/rapports/tableau-bord.php') ?>" class="btn btn-outline-light btn-sm">
            <i class="bi bi-bar-chart-line"></i> Tabac &amp; Drogues
        </a>
        <a href="<?= url('pages/rapports/analyse-croisee-hygiene.php') ?>" class="btn btn-outline-light btn-sm">
            <i class="bi bi-intersect"></i> Analyse croisée
        </a>
        <a href="<?= url('pages/rapports/global-hygiene.php') ?>" class="btn btn-outline-light btn-sm">
            <i class="bi bi-file-earmark-bar-graph"></i> Rapport global
        </a>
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
                <label class="form-label small fw-semibold mb-1">Campagne</label>
                <select name="campagne" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Toutes les campagnes</option>
                    <?php foreach ($campagnes_list as $ca): ?>
                    <option value="<?= $ca['id'] ?>" <?= $f_campagne == $ca['id'] ? 'selected' : '' ?>><?= htmlspecialchars($ca['titre']) ?> (<?= $ca['annee'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-2">
                <label class="form-label small fw-semibold mb-1">Province</label>
                <select name="province" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Toutes les provinces</option>
                    <?php foreach ($provinces_list as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= $f_province == $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($villes_list): ?>
            <div class="col-12 col-md-2">
                <label class="form-label small fw-semibold mb-1">Ville</label>
                <select name="ville" class="form-select form-select-sm" onchange="this.form.submit()" <?= !$f_province ? 'disabled' : '' ?>>
                    <option value="">Toutes les villes</option>
                    <?php foreach ($villes_list as $v): ?>
                    <option value="<?= $v['id'] ?>" <?= $f_ville == $v['id'] ? 'selected' : '' ?>><?= htmlspecialchars($v['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <?php if ($etabs_list): ?>
            <div class="col-12 col-md-3">
                <label class="form-label small fw-semibold mb-1">Établissement</label>
                <select name="etablissement" class="form-select form-select-sm" <?= !$f_ville ? 'disabled' : '' ?>>
                    <option value="">Tous les établissements</option>
                    <?php foreach ($etabs_list as $e): ?>
                    <option value="<?= $e['id'] ?>" <?= $f_etablissement == $e['id'] ? 'selected' : '' ?>><?= htmlspecialchars($e['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Classe</label>
                <select name="classe" class="form-select form-select-sm">
                    <option value="">Toutes les classes</option>
                    <?php foreach ($classes_list as $c): ?>
                    <option value="<?= htmlspecialchars($c) ?>" <?= $f_classe == $c ? 'selected' : '' ?>><?= htmlspecialchars($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Tranche d’âge</label>
                <select name="tranche_age" class="form-select form-select-sm">
                    <option value="">Tous les âges</option>
                    <?php foreach ($tranches_list as $t): ?>
                    <option value="<?= htmlspecialchars($t) ?>" <?= $f_tranche_age == $t ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-1 d-flex gap-1 align-items-end">
                <button type="submit" class="btn btn-sm flex-grow-1 text-white fw-semibold" style="background:var(--hm-primary)" title="Appliquer les filtres"><i class="bi bi-search"></i></button>
                <a href="?" class="btn btn-outline-secondary btn-sm" title="Réinitialiser"><i class="bi bi-x"></i></a>
            </div>
        </div>
    </div>
</form>

<!-- ── Ligne 1 : KPIs Alertes (4 cols) + Résumé rapide (8 cols) ── -->
<div class="row g-3 mb-3">
    <!-- Bloc alerte : 4 KPIs critiques en colonne verticale -->
    <div class="col-12 col-lg-4">
        <div class="card shadow-sm h-100" style="border-left:4px solid var(--hm-primary)">
            <div class="card-header hm-card-header">
                <i class="bi bi-exclamation-circle-fill"></i> Indicateurs critiques
            </div>
            <div class="card-body p-0">
                <?php
                $alertes = [
                    ['val'=>pct($k['nb_manque_prot'],$total),  'lbl'=>'Manque de protections',  'icon'=>'bi-exclamation-triangle-fill'],
                    ['val'=>pct($k['nb_douleurs'],$total),      'lbl'=>'Souffrent de douleurs',  'icon'=>'bi-heartbreak-fill'],
                    ['val'=>pct($k['nb_precaires'],$total),     'lbl'=>'Précarité régulière',    'icon'=>'bi-wallet2'],
                    ['val'=>pct($k['nb_absenteisme'],$total),   'lbl'=>'Absentéisme scolaire',   'icon'=>'bi-calendar-x-fill'],
                ];
                foreach ($alertes as $a):
                    $hue = $a['val'] > 60 ? 'var(--hm-primary)' : ($a['val'] > 30 ? '#f97316' : '#eab308');
                ?>
                <div class="d-flex align-items-center px-3 py-2 border-bottom">
                    <i class="bi <?= $a['icon'] ?> me-3 fs-5" style="color:<?= $hue ?>;width:20px"></i>
                    <div class="flex-grow-1">
                        <div class="small text-muted"><?= $a['lbl'] ?></div>
                        <div class="progress mt-1" style="height:6px">
                            <div class="progress-bar" style="width:<?= min($a['val'],100) ?>%;background:<?= $hue ?>"></div>
                        </div>
                    </div>
                    <span class="ms-3 fw-bold" style="color:<?= $hue ?>;min-width:40px;text-align:right"><?= $a['val'] ?>%</span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Bloc positif : 4 KPIs positifs en colonne verticale -->
    <div class="col-12 col-lg-4">
        <div class="card shadow-sm h-100" style="border-left:4px solid #059669">
            <div class="card-header hm-card-header" style="border-color:#6ee7b7">
                <i class="bi bi-check-circle-fill" style="color:#059669"></i> Indicateurs positifs
            </div>
            <div class="card-body p-0">
                <?php
                $positifs = [
                    ['val'=>pct($k['nb_connaissance_oui'],$total), 'lbl'=>'Bonne connaissance hygiène', 'icon'=>'bi-book-fill'],
                    ['val'=>pct($k['nb_sensibilisees'],$total),    'lbl'=>'Ont été sensibilisées',       'icon'=>'bi-megaphone-fill'],
                    ['val'=>pct($k['nb_toilettes_sep'],$total),    'lbl'=>'Toilettes séparées école',    'icon'=>'bi-door-open-fill'],
                    ['val'=>pct($k['nb_eau_potable']??0,$total),   'lbl'=>'Accès eau potable école',     'icon'=>'bi-droplet-fill'],
                ];
                foreach ($positifs as $pos):
                    $hue = $pos['val'] > 60 ? '#059669' : ($pos['val'] > 30 ? '#0284c7' : '#94a3b8');
                ?>
                <div class="d-flex align-items-center px-3 py-2 border-bottom">
                    <i class="bi <?= $pos['icon'] ?> me-3 fs-5" style="color:<?= $hue ?>;width:20px"></i>
                    <div class="flex-grow-1">
                        <div class="small text-muted"><?= $pos['lbl'] ?></div>
                        <div class="progress mt-1" style="height:6px">
                            <div class="progress-bar" style="width:<?= min($pos['val'],100) ?>%;background:<?= $hue ?>"></div>
                        </div>
                    </div>
                    <span class="ms-3 fw-bold" style="color:<?= $hue ?>;min-width:40px;text-align:right"><?= $pos['val'] ?>%</span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Bloc chiffres clés (2 KPIs numériques + total) -->
    <div class="col-12 col-lg-4">
        <div class="row g-3 h-100">
            <div class="col-12">
                <div class="hm-kpi-card h-100 d-flex flex-column align-items-center justify-content-center py-4">
                    <i class="bi bi-people-fill kpi-icon mb-2" style="font-size:2.2rem;opacity:.3;color:var(--hm-primary)"></i>
                    <div class="kpi-val" style="font-size:2.5rem"><?= number_format($total) ?></div>
                    <div class="kpi-lbl mt-1">Répondantes au total</div>
                    <div class="kpi-sub mt-1"><?= count($provinces_data) ?> province(s) couverte(s)</div>
                </div>
            </div>
            <div class="col-6">
                <div class="hm-kpi-card h-100 d-flex flex-column align-items-center justify-content-center py-3">
                    <i class="bi bi-calendar3 kpi-icon mb-1" style="color:#475569;font-size:1.4rem;opacity:.4"></i>
                    <div class="kpi-val text-secondary" style="font-size:1.6rem"><?= number_format((float)($k['moy_age_regles']??0),1) ?></div>
                    <div class="kpi-lbl text-center" style="font-size:.65rem">Âge moy.<br>1ères règles</div>
                    <div class="kpi-sub">ans</div>
                </div>
            </div>
            <div class="col-6">
                <div class="hm-kpi-card h-100 d-flex flex-column align-items-center justify-content-center py-3">
                    <i class="bi bi-calendar-minus kpi-icon mb-1" style="color:#d97706;font-size:1.4rem;opacity:.4"></i>
                    <div class="kpi-val text-warning" style="font-size:1.6rem"><?= number_format((float)($k['moy_jours_absence']??0),1) ?></div>
                    <div class="kpi-lbl text-center" style="font-size:.65rem">Jours abs.<br>moy./cycle</div>
                    <div class="kpi-sub">jours</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── Ligne 2 : Graphique province (large) + Donut absentéisme (étroit) ── -->
<div class="row g-3 mb-3">
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm h-100">
            <div class="card-header hm-card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-geo-alt"></i> Indicateurs par province</span>
                <span class="badge" style="background:var(--hm-primary)"><?= count($provinces_data) ?> provinces</span>
            </div>
            <div class="card-body"><canvas id="chartProvince" height="200"></canvas></div>
        </div>
    </div>
    <div class="col-12 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header hm-card-header">
                <i class="bi bi-calendar-x"></i> Absentéisme durant les règles
            </div>
            <div class="card-body d-flex flex-column align-items-center justify-content-center gap-3">
                <div style="max-width:220px;width:100%"><canvas id="chartAbsenteisme"></canvas></div>
                <?php
                $total_abs = array_sum(array_column($absente_data,'n')) ?: 1;
                foreach ($absente_data as $ab):
                    $pct_ab = round($ab['n']/$total_abs*100,1);
                    $lbl = str_replace('_',' ',$ab['absenteisme_durant_regles']??'N/R');
                ?>
                <div class="d-flex justify-content-between align-items-center w-100 small">
                    <span class="text-muted text-capitalize"><?= htmlspecialchars($lbl) ?></span>
                    <strong><?= $pct_ab ?>%</strong>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- ── Ligne 3 : Méthodes (55%) + Mode obtention (45%) ── -->
<div class="row g-3 mb-3">
    <div class="col-12 col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-header hm-card-header">
                <i class="bi bi-box-seam"></i> Méthodes de protection utilisées
            </div>
            <div class="card-body"><canvas id="chartMethodes" height="230"></canvas></div>
        </div>
    </div>
    <div class="col-12 col-lg-5">
        <div class="card shadow-sm h-100">
            <div class="card-header hm-card-header">
                <i class="bi bi-bag"></i> Mode d'obtention des protections
            </div>
            <div class="card-body"><canvas id="chartModeObtention" height="230"></canvas></div>
        </div>
    </div>
</div>

<!-- ── Tableau par province avec barres visuelles ── -->
<div class="card shadow-sm mb-4">
    <div class="card-header hm-card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-table"></i> Détail par province</span>
        <span class="badge" style="background:var(--hm-primary)"><?= count($provinces_data) ?> province(s)</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 small align-middle">
                <thead class="thead-hm">
                    <tr>
                        <th style="width:20%">Province</th>
                        <th class="text-center" style="width:10%">Répondantes</th>
                        <th style="width:23%">Manque protections</th>
                        <th style="width:23%">Douleurs</th>
                        <th style="width:24%">Absentéisme</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($provinces_data)): ?>
                <tr><td colspan="5" class="text-center text-muted py-4"><i class="bi bi-inbox"></i> Aucune donnée pour les filtres sélectionnés</td></tr>
                <?php endif; ?>
                <?php foreach ($provinces_data as $pd):
                    $p_manque = pct($pd['manque_prot'], $pd['total']);
                    $p_douleurs = pct($pd['douleurs'], $pd['total']);
                    $p_abs = pct($pd['absenteisme'], $pd['total']);
                ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($pd['province'] ?? 'Non renseigné') ?></td>
                    <td class="text-center fw-bold"><?= number_format($pd['total']) ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress flex-grow-1" style="height:8px">
                                <div class="progress-bar" style="width:<?= $p_manque ?>%;background:var(--hm-primary)"></div>
                            </div>
                            <span style="min-width:36px;text-align:right;color:var(--hm-primary);font-weight:600"><?= $p_manque ?>%</span>
                        </div>
                    </td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress flex-grow-1" style="height:8px">
                                <div class="progress-bar bg-warning" style="width:<?= $p_douleurs ?>%"></div>
                            </div>
                            <span style="min-width:36px;text-align:right;color:#d97706;font-weight:600"><?= $p_douleurs ?>%</span>
                        </div>
                    </td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress flex-grow-1" style="height:8px">
                                <div class="progress-bar" style="width:<?= $p_abs ?>%;background:#a855f7"></div>
                            </div>
                            <span style="min-width:36px;text-align:right;color:#a855f7;font-weight:600"><?= $p_abs ?>%</span>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</main>
</div><!-- row -->
</div><!-- container-fluid -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Données PHP → JS
const provData   = <?= json_encode($provinces_data) ?>;
const absenteData = <?= json_encode($absente_data) ?>;
const methodesData = <?= json_encode($methodes_data) ?>;
const modeData   = <?= json_encode($mode_data) ?>;

// Palette charte HM
const HM_RED    = '#e11d48';
const HM_PINK   = '#fb7185';
const HM_DARK   = '#9f1239';
const HM_ORANGE = '#f97316';
const HM_YELLOW = '#eab308';
const HM_COLORS = [HM_RED,'#f43f5e',HM_ORANGE,HM_YELLOW,'#a855f7','#3b82f6','#14b8a6','#22c55e','#6366f1','#ec4899'];

const CHART_OPTS_BASE = {
    responsive: true,
    maintainAspectRatio: true,
    plugins: { legend: { position: 'bottom', labels: { font: { size: 11 } } } }
};

// Chart Province
new Chart(document.getElementById('chartProvince'), {
    type: 'bar',
    data: {
        labels: provData.map(d => d.province || 'N/R'),
        datasets: [
            { label: 'Manque protections (%)', data: provData.map(d => d.total ? Math.round(d.manque_prot*100/d.total) : 0), backgroundColor: HM_RED,    borderRadius: 4 },
            { label: 'Douleurs (%)',            data: provData.map(d => d.total ? Math.round(d.douleurs*100/d.total) : 0),    backgroundColor: HM_ORANGE, borderRadius: 4 },
            { label: 'Absentéisme (%)',         data: provData.map(d => d.total ? Math.round(d.absenteisme*100/d.total) : 0), backgroundColor: HM_YELLOW, borderRadius: 4 },
        ]
    },
    options: { ...CHART_OPTS_BASE, scales: { y: { max: 100, grid: { color: '#f1f5f9' } } } }
});

// Chart Absentéisme (donut)
new Chart(document.getElementById('chartAbsenteisme'), {
    type: 'doughnut',
    data: {
        labels: absenteData.map(d => (d.absenteisme_durant_regles||'N/R').replace(/_/g,' ')),
        datasets: [{ data: absenteData.map(d => d.n), backgroundColor: HM_COLORS, hoverOffset: 6 }]
    },
    options: { ...CHART_OPTS_BASE, cutout: '60%' }
});

// Chart Méthodes (horizontal bar)
new Chart(document.getElementById('chartMethodes'), {
    type: 'bar',
    data: {
        labels: methodesData.map(d => (d.methodes_utilisees||'N/R').replace(/_/g,' ')),
        datasets: [{ label: 'Répondantes', data: methodesData.map(d => d.n), backgroundColor: HM_PINK, borderRadius: 4 }]
    },
    options: { ...CHART_OPTS_BASE, indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { grid: { color: '#f1f5f9' } } } }
});

// Chart Mode obtention
new Chart(document.getElementById('chartModeObtention'), {
    type: 'bar',
    data: {
        labels: modeData.map(d => (d.mode_obtention_serviettes||'N/R').replace(/_/g,' ')),
        datasets: [{ label: 'Répondantes', data: modeData.map(d => d.n), backgroundColor: HM_DARK, borderRadius: 4 }]
    },
    options: { ...CHART_OPTS_BASE, indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { grid: { color: '#f1f5f9' } } } }
});
</script>
</body>
</html>
