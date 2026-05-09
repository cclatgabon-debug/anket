<?php
/**
 * Rapport global consolidé — Hygiène Menstruelle
 */
define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerRoles(ROLES_NATIONAUX);
global $pdo;
$utilisateur = getUtilisateurConnecte();

$campagne_id = (int)($_GET['campagne'] ?? 0);

if ($campagne_id === 0) {
    $r = $pdo->query("SELECT id FROM campagnes WHERE type_enquete='hygiene_menstruelle' ORDER BY annee DESC, id DESC LIMIT 1");
    $campagne_id = (int)($r->fetchColumn() ?: 0);
}

$campagne = null;
if ($campagne_id > 0) {
    $s = $pdo->prepare("SELECT * FROM campagnes WHERE id = ?");
    $s->execute([$campagne_id]);
    $campagne = $s->fetch();
}

$campagnes = $pdo->query("SELECT id, titre, annee FROM campagnes WHERE type_enquete='hygiene_menstruelle' ORDER BY annee DESC")->fetchAll();

$stats = null; $par_province = []; $par_classe = []; $par_methode = []; $par_mode_obt = [];
$par_absenteisme = []; $par_precarite = []; $par_prof_pere = []; $par_prof_mere = [];

if ($campagne_id > 0) {
    $sql_from = "FROM reponses_hygiene_menstruelle r
        LEFT JOIN campagne_etablissements ce ON r.campagne_etablissement_id = ce.id
        LEFT JOIN etablissements et ON ce.etablissement_id = et.id
        LEFT JOIN provinces prov ON r.province_id = prov.id
        LEFT JOIN villes v ON r.ville_id = v.id
        WHERE ce.campagne_id = ?";

    // KPI globaux
    $s = $pdo->prepare("SELECT
        COUNT(*) as total,
        COUNT(DISTINCT et.id) as nb_etablissements,
        -- Hygiène
        SUM(r.connaissance_hygiene_men = 'oui')               as n_connaissance,
        SUM(r.formation_scolaire_hygiene = 'oui')             as n_formation,
        SUM(r.connaissance_calcul_cycle = 1)                  as n_cycle,
        -- Difficultés
        SUM(r.difficulte_douleurs = 1)                        as n_douleurs,
        SUM(r.difficulte_manque_protections = 1)              as n_manque_prot,
        SUM(r.difficulte_absence_toilettes = 1)               as n_abs_toilettes,
        -- Infrastructure
        SUM(r.toilettes_separees_ecole = 1)                   as n_toilettes_sep,
        SUM(r.acces_eau_potable_ecole = 1)                    as n_eau_potable,
        SUM(r.espace_dedie_regles = 1)                        as n_espace_dedie,
        -- Absentéisme
        SUM(r.absenteisme_durant_regles IN ('oui','parfois')) as n_absenteisme,
        SUM(r.absenteisme_durant_regles = 'oui')              as n_absenteisme_oui,
        AVG(r.nb_jours_absence_par_regles)                    as moy_jours_abs,
        -- Précarité
        SUM(r.absence_protection_manque_argent IN ('r_guli_rement','a_chaque_cycle')) as n_precaire_reg,
        SUM(r.absence_protection_manque_argent IN ('rarement','r_guli_rement','a_chaque_cycle')) as n_precaire,
        SUM(r.recours_substitution = 'oui')                   as n_substitution,
        SUM(r.anxiete_manque_moyens = 'oui')                  as n_anxiete,
        -- Croyances
        SUM(r.sensibilisation_sur_regles = 1)                 as n_sensibilisees,
        SUM(r.interdits_durant_regles = 1)                    as n_interdits,
        SUM(r.stereotypes_croyances IN ('tabou','accept'))    as n_tabou,
        -- Âge
        AVG(r.age_premieres_regles)                           as moy_age_regles,
        MIN(r.age_premieres_regles)                           as min_age_regles,
        MAX(r.age_premieres_regles)                           as max_age_regles
        $sql_from");
    $s->execute([$campagne_id]);
    $stats = $s->fetch();

    // Par province
    $s = $pdo->prepare("SELECT prov.nom as province, COUNT(*) as n,
        SUM(r.difficulte_manque_protections=1) as n_manque_prot,
        SUM(r.difficulte_douleurs=1)           as n_douleurs,
        SUM(r.absenteisme_durant_regles IN ('oui','parfois')) as n_absenteisme,
        SUM(r.toilettes_separees_ecole=1)      as n_toilettes,
        SUM(r.absence_protection_manque_argent IN ('r_guli_rement','a_chaque_cycle')) as n_precaire,
        ROUND(SUM(r.difficulte_manque_protections=1)/COUNT(*)*100,1) as pct_manque_prot,
        ROUND(SUM(r.difficulte_douleurs=1)/COUNT(*)*100,1)           as pct_douleurs,
        ROUND(SUM(r.absenteisme_durant_regles IN ('oui','parfois'))/COUNT(*)*100,1) as pct_absenteisme,
        ROUND(SUM(r.toilettes_separees_ecole=1)/COUNT(*)*100,1)      as pct_toilettes,
        ROUND(SUM(r.absence_protection_manque_argent IN ('r_guli_rement','a_chaque_cycle'))/COUNT(*)*100,1) as pct_precaire
        $sql_from GROUP BY r.province_id, prov.nom ORDER BY n DESC");
    $s->execute([$campagne_id]);
    $par_province = $s->fetchAll();

    // Par classe
    $s = $pdo->prepare("SELECT r.classe, COUNT(*) as n,
        ROUND(SUM(r.difficulte_manque_protections=1)/COUNT(*)*100,1) as pct_manque_prot,
        ROUND(SUM(r.difficulte_douleurs=1)/COUNT(*)*100,1)           as pct_douleurs,
        ROUND(SUM(r.absenteisme_durant_regles IN ('oui','parfois'))/COUNT(*)*100,1) as pct_absenteisme
        $sql_from AND r.classe IS NOT NULL
        GROUP BY r.classe ORDER BY n DESC LIMIT 15");
    $s->execute([$campagne_id]);
    $par_classe = $s->fetchAll();

    // Méthodes utilisées
    $s = $pdo->prepare("SELECT r.methodes_utilisees as val, COUNT(*) as n
        $sql_from AND r.methodes_utilisees IS NOT NULL
        GROUP BY r.methodes_utilisees ORDER BY n DESC LIMIT 12");
    $s->execute([$campagne_id]);
    $par_methode = $s->fetchAll();

    // Mode obtention
    $s = $pdo->prepare("SELECT r.mode_obtention_serviettes as val, COUNT(*) as n
        $sql_from AND r.mode_obtention_serviettes IS NOT NULL
        GROUP BY r.mode_obtention_serviettes ORDER BY n DESC LIMIT 12");
    $s->execute([$campagne_id]);
    $par_mode_obt = $s->fetchAll();

    // Absentéisme
    $s = $pdo->prepare("SELECT r.absenteisme_durant_regles as val, COUNT(*) as n
        $sql_from AND r.absenteisme_durant_regles IS NOT NULL
        GROUP BY r.absenteisme_durant_regles ORDER BY n DESC");
    $s->execute([$campagne_id]);
    $par_absenteisme = $s->fetchAll();

    // Précarité (absence protection / argent)
    $s = $pdo->prepare("SELECT r.absence_protection_manque_argent as val, COUNT(*) as n
        $sql_from AND r.absence_protection_manque_argent IS NOT NULL
        GROUP BY r.absence_protection_manque_argent ORDER BY n DESC");
    $s->execute([$campagne_id]);
    $par_precarite = $s->fetchAll();

    // Profession père
    $s = $pdo->prepare("SELECT r.profession_pere as profession, COUNT(*) as n,
        ROUND(SUM(r.difficulte_manque_protections=1)/COUNT(*)*100,1) as pct_manque_prot,
        ROUND(SUM(r.absenteisme_durant_regles IN ('oui','parfois'))/COUNT(*)*100,1) as pct_absenteisme
        $sql_from
        AND r.profession_pere IS NOT NULL AND r.profession_pere != ''
        GROUP BY r.profession_pere HAVING n >= 20 ORDER BY n DESC LIMIT 15");
    $s->execute([$campagne_id]);
    $par_prof_pere = $s->fetchAll();

    // Profession mère
    $s = $pdo->prepare("SELECT r.profession_mere as profession, COUNT(*) as n,
        ROUND(SUM(r.difficulte_manque_protections=1)/COUNT(*)*100,1) as pct_manque_prot,
        ROUND(SUM(r.absenteisme_durant_regles IN ('oui','parfois'))/COUNT(*)*100,1) as pct_absenteisme
        $sql_from
        AND r.profession_mere IS NOT NULL AND r.profession_mere != ''
        GROUP BY r.profession_mere HAVING n >= 20 ORDER BY n DESC LIMIT 15");
    $s->execute([$campagne_id]);
    $par_prof_mere = $s->fetchAll();
}

$flash = getFlashMessage();
$total = (int)($stats['total'] ?? 1);
$pct   = fn($v) => $total ? round((float)($v ?? 0) / $total * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapport Global — Hygiène Menstruelle — <?= APP_NAME ?></title>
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
        <h1><i class="bi bi-file-earmark-bar-graph me-2"></i>Rapport Global — Hygiène Menstruelle</h1>
        <div class="text-muted small">
            <?php if ($campagne): ?><?= htmlspecialchars($campagne['titre']) ?> &middot; <?= $campagne['annee'] ?> &middot; <?php endif; ?>
            <?= number_format($total) ?> répondantes
        </div>
    </div>
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <form method="GET" class="d-inline-flex gap-1 align-items-center">
            <select name="campagne" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width:220px;background:#fff1f2;border-color:#fda4af">
                <?php foreach ($campagnes as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $c['id']==$campagne_id?'selected':'' ?>><?= htmlspecialchars($c['titre']) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <a href="<?= url('pages/rapports/tableau-bord.php') ?>" class="btn btn-outline-light btn-sm">
            <i class="bi bi-speedometer2"></i> Tableau de bord
        </a>
        <a href="<?= url('pages/rapports/global.php') ?>" class="btn btn-outline-light btn-sm">
            <i class="bi bi-bar-chart-line"></i> Tabac
        </a>
        <a href="<?= url('pages/rapports/export-hygiene.php') ?>?type=synthese&campagne=<?= $campagne_id ?>" class="btn btn-light btn-sm">
            <i class="bi bi-file-earmark-excel text-success"></i> Export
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

<?php if (!$stats): ?>
<div class="alert alert-info">Aucune campagne hygiène menstruelle trouvée.</div>
<?php else: ?>

<!-- ── Ligne résumé : 2 chiffres clés + 3 blocs thématiques ── -->
<div class="row g-3 mb-4">

    <!-- Chiffres clés verticaux -->
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="row g-3 h-100">
            <div class="col-12">
                <div class="hm-kpi-card d-flex flex-column align-items-center justify-content-center py-4 h-100">
                    <i class="bi bi-people-fill mb-2" style="font-size:2rem;opacity:.25;color:var(--hm-primary)"></i>
                    <div class="kpi-val" style="font-size:2.4rem"><?= number_format($total) ?></div>
                    <div class="kpi-lbl mt-1">Répondantes</div>
                    <div class="kpi-sub"><?= number_format($stats['nb_etablissements']) ?> établissements</div>
                </div>
            </div>
            <div class="col-6">
                <div class="hm-kpi-card d-flex flex-column align-items-center justify-content-center py-3 h-100">
                    <i class="bi bi-calendar3 mb-1" style="font-size:1.3rem;opacity:.3;color:#475569"></i>
                    <div class="kpi-val text-secondary" style="font-size:1.5rem"><?= number_format((float)($stats['moy_age_regles']??0),1) ?></div>
                    <div class="kpi-lbl" style="font-size:.62rem;text-align:center">Âge moy.<br>1ères règles</div>
                    <div class="kpi-sub">ans</div>
                </div>
            </div>
            <div class="col-6">
                <div class="hm-kpi-card d-flex flex-column align-items-center justify-content-center py-3 h-100">
                    <i class="bi bi-calendar-minus mb-1" style="font-size:1.3rem;opacity:.3;color:#d97706"></i>
                    <div class="kpi-val text-warning" style="font-size:1.5rem"><?= number_format((float)($stats['moy_jours_abs']??0),1) ?></div>
                    <div class="kpi-lbl" style="font-size:.62rem;text-align:center">Jours abs.<br>moy./cycle</div>
                    <div class="kpi-sub">jours</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Difficultés & précarité -->
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card shadow-sm h-100" style="border-left:4px solid var(--hm-primary)">
            <div class="card-header hm-card-header">
                <i class="bi bi-exclamation-circle-fill"></i> Difficultés &amp; précarité
            </div>
            <div class="card-body p-0">
                <?php
                $diff_items = [
                    ['v'=>$pct($stats['n_manque_prot']),  'l'=>'Manque de protections',  'c'=>'var(--hm-primary)'],
                    ['v'=>$pct($stats['n_douleurs']),      'l'=>'Souffrent de douleurs',  'c'=>'#f43f5e'],
                    ['v'=>$pct($stats['n_precaire_reg']),  'l'=>'Précarité régulière',    'c'=>'#be123c'],
                    ['v'=>$pct($stats['n_absenteisme']),   'l'=>'Absentéisme scolaire',   'c'=>'#f97316'],
                    ['v'=>$pct($stats['n_substitution']??0),'l'=>'Recours substitution',  'c'=>'#eab308'],
                ];
                foreach ($diff_items as $it): ?>
                <div class="d-flex align-items-center px-3 py-2 border-bottom">
                    <div class="flex-grow-1">
                        <div class="small text-muted mb-1"><?= $it['l'] ?></div>
                        <div class="progress" style="height:6px">
                            <div class="progress-bar" style="width:<?= min($it['v'],100) ?>%;background:<?= $it['c'] ?>"></div>
                        </div>
                    </div>
                    <span class="ms-3 fw-bold small" style="color:<?= $it['c'] ?>;min-width:38px;text-align:right"><?= $it['v'] ?>%</span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Infrastructure scolaire -->
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card shadow-sm h-100" style="border-left:4px solid #059669">
            <div class="card-header hm-card-header" style="border-color:#6ee7b7">
                <i class="bi bi-building-check" style="color:#059669"></i> Infrastructure scolaire
            </div>
            <div class="card-body p-0">
                <?php
                $infra_items = [
                    ['v'=>$pct($stats['n_toilettes_sep']), 'l'=>'Toilettes séparées',       'c'=>'#059669'],
                    ['v'=>$pct($stats['n_eau_potable']),   'l'=>'Accès eau potable',         'c'=>'#0284c7'],
                    ['v'=>$pct($stats['n_espace_dedie']??0),'l'=>'Espace dédié règles',      'c'=>'#0891b2'],
                    ['v'=>$pct($stats['n_sensibilisees']), 'l'=>'Sensibilisées à l\'hygiène','c'=>'#7c3aed'],
                    ['v'=>$pct($stats['n_formation']??0),  'l'=>'Formation scolaire reçue',  'c'=>'#9333ea'],
                ];
                foreach ($infra_items as $it): ?>
                <div class="d-flex align-items-center px-3 py-2 border-bottom">
                    <div class="flex-grow-1">
                        <div class="small text-muted mb-1"><?= $it['l'] ?></div>
                        <div class="progress" style="height:6px">
                            <div class="progress-bar" style="width:<?= min($it['v'],100) ?>%;background:<?= $it['c'] ?>"></div>
                        </div>
                    </div>
                    <span class="ms-3 fw-bold small" style="color:<?= $it['c'] ?>;min-width:38px;text-align:right"><?= $it['v'] ?>%</span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Connaissances & croyances -->
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card shadow-sm h-100" style="border-left:4px solid #0284c7">
            <div class="card-header hm-card-header" style="border-color:#bae6fd">
                <i class="bi bi-lightbulb-fill" style="color:#0284c7"></i> Connaissances &amp; croyances
            </div>
            <div class="card-body p-0">
                <?php
                $know_items = [
                    ['v'=>$pct($stats['n_connaissance']),  'l'=>'Bonne connaissance hygiène','c'=>'#0284c7'],
                    ['v'=>$pct($stats['n_cycle']??0),      'l'=>'Calcule son cycle',          'c'=>'#0369a1'],
                    ['v'=>$pct($stats['n_anxiete']??0),    'l'=>'Anxiété manque de moyens',   'c'=>'#e11d48'],
                    ['v'=>$pct($stats['n_interdits']??0),  'l'=>'Interdits durant les règles','c'=>'#9f1239'],
                    ['v'=>$pct($stats['n_tabou']??0),      'l'=>'Règles vécues comme tabou',  'c'=>'#be185d'],
                ];
                foreach ($know_items as $it): ?>
                <div class="d-flex align-items-center px-3 py-2 border-bottom">
                    <div class="flex-grow-1">
                        <div class="small text-muted mb-1"><?= $it['l'] ?></div>
                        <div class="progress" style="height:6px">
                            <div class="progress-bar" style="width:<?= min($it['v'],100) ?>%;background:<?= $it['c'] ?>"></div>
                        </div>
                    </div>
                    <span class="ms-3 fw-bold small" style="color:<?= $it['c'] ?>;min-width:38px;text-align:right"><?= $it['v'] ?>%</span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

</div>

<!-- ROW 1 : Province + Absentéisme -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm h-100">
            <div class="card-header hm-card-header"><i class="bi bi-geo-alt text-danger"></i> Indicateurs par province</div>
            <div class="card-body"><canvas id="chartProvince" height="200"></canvas></div>
        </div>
    </div>
    <div class="col-12 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header hm-card-header"><i class="bi bi-calendar-x text-warning"></i> Absentéisme</div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <div style="max-width:260px;width:100%"><canvas id="chartAbsenteisme"></canvas></div>
            </div>
        </div>
    </div>
</div>

<!-- ROW 2 : Méthodes + Mode obtention -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header hm-card-header"><i class="bi bi-box-seam text-primary"></i> Méthodes de protection utilisées</div>
            <div class="card-body"><canvas id="chartMethodes" height="220"></canvas></div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header hm-card-header"><i class="bi bi-bag text-success"></i> Mode d'obtention des protections</div>
            <div class="card-body"><canvas id="chartModeObt" height="220"></canvas></div>
        </div>
    </div>
</div>

<!-- ROW 3 : Précarité (donut) + Difficultés infrastructure (barres HM) -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-5">
        <div class="card shadow-sm h-100">
            <div class="card-header hm-card-header"><i class="bi bi-wallet2"></i> Précarité menstruelle</div>
            <div class="card-body d-flex flex-column align-items-center justify-content-center gap-2">
                <div style="max-width:240px;width:100%"><canvas id="chartPrecarite"></canvas></div>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-header hm-card-header"><i class="bi bi-bar-chart-steps"></i> Vue comparative des difficultés</div>
            <div class="card-body">
                <?php
                $comp_items = [
                    ['l'=>'Manque de protections',    'v'=>$pct($stats['n_manque_prot']),   'c'=>'var(--hm-primary)'],
                    ['l'=>'Douleurs physiques',        'v'=>$pct($stats['n_douleurs']),       'c'=>'#f43f5e'],
                    ['l'=>'Absence toilettes école',   'v'=>$pct($stats['n_abs_toilettes']),  'c'=>'#f97316'],
                    ['l'=>'Absentéisme scolaire',      'v'=>$pct($stats['n_absenteisme']),    'c'=>'#eab308'],
                    ['l'=>'Précarité régulière',       'v'=>$pct($stats['n_precaire_reg']),   'c'=>'#be123c'],
                    ['l'=>'Recours substitution',      'v'=>$pct($stats['n_substitution']??0),'c'=>'#a855f7'],
                    ['l'=>'Anxiété manque moyens',     'v'=>$pct($stats['n_anxiete']??0),     'c'=>'#8b5cf6'],
                ];
                usort($comp_items, fn($a,$b)=>$b['v']<=>$a['v']);
                foreach ($comp_items as $ci):
                ?>
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small text-muted"><?= $ci['l'] ?></span>
                        <strong class="small" style="color:<?= $ci['c'] ?>"><?= $ci['v'] ?>%</strong>
                    </div>
                    <div class="progress" style="height:10px;border-radius:6px">
                        <div class="progress-bar" style="width:<?= min($ci['v'],100) ?>%;background:<?= $ci['c'] ?>;border-radius:6px"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Tableau par province -->
<div class="card shadow-sm mb-4">
    <div class="card-header hm-card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-table"></i> Détail par province</span>
        <span class="badge" style="background:var(--hm-primary)"><?= count($par_province) ?> province(s)</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped table-sm mb-0 align-middle">
                <thead class="thead-hm">
                    <tr>
                        <th>Province</th>
                        <th class="text-center">Répondantes</th>
                        <th class="text-center">Manque protections</th>
                        <th class="text-center">Douleurs</th>
                        <th class="text-center">Absentéisme</th>
                        <th class="text-center">Toilettes séparées</th>
                        <th class="text-center">Précarité régulière</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($par_province as $p): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($p['province']) ?></td>
                    <td class="text-center"><?= number_format($p['n']) ?></td>
                    <td class="text-center"><span class="badge bg-danger"><?= $p['pct_manque_prot'] ?>%</span></td>
                    <td class="text-center"><span class="badge bg-warning text-dark"><?= $p['pct_douleurs'] ?>%</span></td>
                    <td class="text-center"><span class="badge bg-secondary"><?= $p['pct_absenteisme'] ?>%</span></td>
                    <td class="text-center"><span class="badge bg-success"><?= $p['pct_toilettes'] ?>%</span></td>
                    <td class="text-center"><span class="badge bg-danger"><?= $p['pct_precaire'] ?>%</span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Tableau par classe -->
<?php if ($par_classe): ?>
<div class="card shadow-sm mb-4">
    <div class="card-header hm-card-header"><i class="bi bi-mortarboard text-primary"></i> Par niveau scolaire</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0 align-middle">
                <thead class="thead-hm">
                    <tr>
                        <th>Classe</th>
                        <th class="text-center">Répondantes</th>
                        <th class="text-center">Manque protections</th>
                        <th class="text-center">Douleurs</th>
                        <th class="text-center">Absentéisme</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($par_classe as $cl): ?>
                <tr>
                    <td><?= htmlspecialchars($cl['classe'] ?? 'N/R') ?></td>
                    <td class="text-center"><?= number_format($cl['n']) ?></td>
                    <td class="text-center"><span class="badge bg-danger"><?= $cl['pct_manque_prot'] ?>%</span></td>
                    <td class="text-center"><span class="badge bg-warning text-dark"><?= $cl['pct_douleurs'] ?>%</span></td>
                    <td class="text-center"><span class="badge bg-secondary"><?= $cl['pct_absenteisme'] ?>%</span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Profession père -->
<?php if ($par_prof_pere): ?>
<div class="card shadow-sm mb-4">
    <div class="card-header hm-card-header"><i class="bi bi-person text-info"></i> Précarité selon la profession du père</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0 align-middle">
                <thead class="thead-hm">
                    <tr><th>Profession du père</th><th class="text-center">n</th><th class="text-center">Manque protections</th><th class="text-center">Absentéisme</th></tr>
                </thead>
                <tbody>
                <?php foreach ($par_prof_pere as $pf): ?>
                <tr>
                    <td><?= htmlspecialchars($pf['profession']) ?></td>
                    <td class="text-center"><?= $pf['n'] ?></td>
                    <td class="text-center"><span class="badge bg-danger"><?= $pf['pct_manque_prot'] ?>%</span></td>
                    <td class="text-center"><span class="badge bg-warning text-dark"><?= $pf['pct_absenteisme'] ?>%</span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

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
const HM_GREEN  = '#059669';
const HM_COLORS = [HM_RED,'#f43f5e',HM_ORANGE,HM_YELLOW,'#a855f7','#3b82f6','#14b8a6',HM_GREEN,'#6366f1','#ec4899','#64748b','#a78bfa'];

const CHART_BASE = {
    responsive: true,
    maintainAspectRatio: true,
    plugins: { legend: { position: 'bottom', labels: { font: { size: 11 }, padding: 12 } } }
};

<?php if ($par_province): ?>
new Chart(document.getElementById('chartProvince'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($par_province,'province')) ?>,
        datasets: [
            { label: 'Manque protections (%)', data: <?= json_encode(array_column($par_province,'pct_manque_prot')) ?>, backgroundColor: HM_RED,    borderRadius: 4 },
            { label: 'Douleurs (%)',            data: <?= json_encode(array_column($par_province,'pct_douleurs')) ?>,    backgroundColor: HM_ORANGE, borderRadius: 4 },
            { label: 'Absentéisme (%)',         data: <?= json_encode(array_column($par_province,'pct_absenteisme')) ?>, backgroundColor: HM_YELLOW, borderRadius: 4 },
            { label: 'Toilettes séparées (%)',  data: <?= json_encode(array_column($par_province,'pct_toilettes')) ?>,  backgroundColor: HM_GREEN,  borderRadius: 4 },
        ]
    },
    options: { ...CHART_BASE, scales: { y: { max: 100, grid: { color: '#f1f5f9' } } } }
});
<?php endif; ?>

<?php if ($par_absenteisme): ?>
new Chart(document.getElementById('chartAbsenteisme'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_map(fn($r)=>str_replace('_',' ',$r['val']??'N/R'),$par_absenteisme)) ?>,
        datasets: [{ data: <?= json_encode(array_column($par_absenteisme,'n')) ?>, backgroundColor: HM_COLORS, hoverOffset: 6 }]
    },
    options: { ...CHART_BASE, cutout: '60%' }
});
<?php endif; ?>

<?php if ($par_methode): ?>
new Chart(document.getElementById('chartMethodes'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_map(fn($r)=>str_replace('_',' ',$r['val']??'N/R'), $par_methode)) ?>,
        datasets: [{ label: 'Répondantes', data: <?= json_encode(array_column($par_methode,'n')) ?>, backgroundColor: HM_PINK, borderRadius: 4 }]
    },
    options: { ...CHART_BASE, indexAxis:'y', plugins:{ legend:{ display:false } }, scales:{ x:{ grid:{ color:'#f1f5f9' } } } }
});
<?php endif; ?>

<?php if ($par_mode_obt): ?>
new Chart(document.getElementById('chartModeObt'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_map(fn($r)=>str_replace('_',' ',$r['val']??'N/R'), $par_mode_obt)) ?>,
        datasets: [{ label: 'Répondantes', data: <?= json_encode(array_column($par_mode_obt,'n')) ?>, backgroundColor: HM_DARK, borderRadius: 4 }]
    },
    options: { ...CHART_BASE, indexAxis:'y', plugins:{ legend:{ display:false } }, scales:{ x:{ grid:{ color:'#f1f5f9' } } } }
});
<?php endif; ?>

<?php if ($par_precarite): ?>
new Chart(document.getElementById('chartPrecarite'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_map(fn($r)=>str_replace(['r_guli_rement','a_chaque_cycle','rarement','jamais'],['Régulièrement','À chaque cycle','Rarement','Jamais'],$r['val']??'N/R'),$par_precarite)) ?>,
        datasets: [{ data: <?= json_encode(array_column($par_precarite,'n')) ?>, backgroundColor: [HM_RED,HM_ORANGE,HM_YELLOW,'#94a3b8',HM_PINK], hoverOffset: 6 }]
    },
    options: { ...CHART_BASE, cutout: '55%' }
});
<?php endif; ?>
</script>
</body>
</html>
