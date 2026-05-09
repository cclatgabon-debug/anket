<?php
/**
 * Dashboard des rapports et statistiques
 */
define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();
global $pdo;
$utilisateur = getUtilisateurConnecte();

// Restriction par rôle
$where_base_join = "JOIN campagne_etablissements ce ON re.campagne_etablissement_id = ce.id
    JOIN etablissements et ON ce.etablissement_id = et.id
    JOIN provinces prov ON et.province_id = prov.id";

$where_cond = '1=1';
$where_params = [];
if (aRole('coordinateur_provincial')) {
    $where_cond = 'et.province_id = ' . (int)($utilisateur['province_id'] ?? 0);
} elseif (aRole('point_focal')) {
    $where_cond = 'ce.etablissement_id = ' . (int)($utilisateur['etablissement_id'] ?? 0);
}

$sql_from = "FROM reponses_eleves re $where_base_join WHERE $where_cond";

// KPI globaux
$stats = $pdo->query("
    SELECT
        COUNT(re.id)                            as total,
        COUNT(DISTINCT ce.campagne_id)          as total_campagnes,
        COUNT(DISTINCT et.id)                   as total_etablissements,
        SUM(re.tabac_experimente)               as tabac_exp,
        SUM(re.tabac_fumeur_actif)              as tabac_actif,
        SUM(re.chicha_fumeur_actif)             as chicha_actif,
        SUM(re.puff_fumeur_actif)               as puff_actif,
        SUM(re.vape_fumeur_actif)               as vape_actif,
        SUM(re.kobolo_consommateur_actif)       as kobolo_actif,
        SUM(re.cannabis_consommateur_actif)     as cannabis_actif,
        SUM(re.substance_hallucinogene)         as hallucino,
        SUM(re.tabagisme_passif_expose)         as passif,
        SUM(re.tabac_tentative_arret)           as arret,
        SUM(re.offre_gratuite_tabac)            as offre_tabac,
        SUM(re.enseignement_tabac)              as ens_tabac,
        SUM(IF(re.sexe='M',1,0))               as garcons,
        SUM(IF(re.sexe='F',1,0))               as filles,
        SUM(IF(re.tabac_experimente=0,1,0))     as non_fumeurs
    $sql_from
")->fetch(PDO::FETCH_ASSOC);

$stats = $stats ?: [];
$n = max((int)($stats['total'] ?? 0), 1);
$pct = fn($v) => round((float)($v ?? 0) / $n * 100, 1);

// Par sexe
$par_sexe = $pdo->query("
    SELECT re.sexe as meta_sexe, COUNT(*) as total,
        SUM(re.tabac_fumeur_actif) as fumeurs,
        SUM(re.chicha_fumeur_actif) as chicha,
        SUM(re.kobolo_consommateur_actif) as kobolo,
        SUM(re.cannabis_consommateur_actif) as cannabis
    $sql_from GROUP BY re.sexe ORDER BY re.sexe
")->fetchAll(PDO::FETCH_ASSOC);

// Par tranche d'âge
$par_age = $pdo->query("
    SELECT COALESCE(re.tranche_age,'N/A') as tranche,
        COUNT(*) as total,
        SUM(re.tabac_experimente) as tabac_exp,
        SUM(re.tabac_fumeur_actif) as tabac_actif
    $sql_from
    GROUP BY re.tranche_age ORDER BY re.tranche_age
")->fetchAll(PDO::FETCH_ASSOC);

// Par province
$par_province = $pdo->query("
    SELECT prov.nom as province, COUNT(*) as total,
        ROUND(SUM(re.tabac_fumeur_actif)/COUNT(*)*100,1)           as tabac,
        ROUND(SUM(re.chicha_fumeur_actif)/COUNT(*)*100,1)          as chicha,
        ROUND(SUM(re.kobolo_consommateur_actif)/COUNT(*)*100,1)    as kobolo,
        ROUND(SUM(re.cannabis_consommateur_actif)/COUNT(*)*100,1)  as cannabis
    $sql_from GROUP BY prov.id ORDER BY total DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Par classe
$par_classe = $pdo->query("
    SELECT re.classe, COUNT(*) as total,
        ROUND(SUM(re.tabac_fumeur_actif)/COUNT(*)*100,1) as tabac
    $sql_from AND re.classe IS NOT NULL
    GROUP BY re.classe
    ORDER BY FIELD(re.classe,'6eme','5eme','4eme','3eme','2nde','1ere','Tle')
")->fetchAll(PDO::FETCH_ASSOC);

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapports — <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        .kpi-val { font-size: 1.9rem; font-weight: 800; line-height: 1.1; }
        .kpi-sub { font-size: .78rem; color: #6c757d; }
        .section-lbl { font-size: .78rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: #6c757d; }
        .substance-row:hover { background: #f8f9fa; }
    </style>
</head>
<body>
<?php include __DIR__ . '/../../includes/navbar.php'; ?>
<div class="container-fluid">
  <div class="row">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <main class="col-12 col-md px-md-4 py-4">

      <!-- EN-TÊTE -->
      <div class="d-flex justify-content-between flex-wrap align-items-center pb-2 mb-4 border-bottom">
        <h1 class="h2"><i class="bi bi-graph-up-arrow text-primary"></i> Rapports &amp; Statistiques
          <small class="fs-6 text-muted ms-2">— <?= number_format($n) ?> réponses</small>
        </h1>
        <div class="d-flex gap-2">
          <a href="<?= url('pages/rapports/carte.php') ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-map"></i> Carte</a>
          <a href="<?= url('pages/rapports/tableau-bord.php') ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-bar-chart"></i> Tableau de bord</a>
          <a href="<?= url('pages/rapports/analyse-croisee.php') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-table"></i> Analyse croisée</a>
          <a href="<?= url('pages/rapports/export.php') ?>?type=reponses" class="btn btn-sm btn-success"><i class="bi bi-download"></i> Export</a>
        </div>
      </div>

      <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show"><?= $flash['text'] ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
      <?php endif; ?>

      <!-- KPI PRINCIPAUX -->
      <div class="row g-3 mb-4">
        <?php
        $kpis = [
          ['label'=>'Réponses collectées', 'val'=>formatNombre($n),                'pct'=>'',                     'icon'=>'bi-person-lines-fill','color'=>'primary'],
          ['label'=>'Tabac (expérimenté)',  'val'=>formatNombre($stats['tabac_exp']??0),'pct'=>$pct($stats['tabac_exp']??0).'%', 'icon'=>'bi-exclamation-triangle','color'=>'warning'],
          ['label'=>'Fumeurs actifs (tabac)','val'=>formatNombre($stats['tabac_actif']??0),'pct'=>$pct($stats['tabac_actif']??0).'%','icon'=>'bi-fire',            'color'=>'danger'],
          ['label'=>'Non-fumeurs',           'val'=>formatNombre($stats['non_fumeurs']??0),'pct'=>$pct($stats['non_fumeurs']??0).'%','icon'=>'bi-heart',           'color'=>'success'],
          ['label'=>'Établissements', 'val'=>formatNombre($stats['total_etablissements']??0),'pct'=>'','icon'=>'bi-building','color'=>'info'],
          ['label'=>'Campagnes',             'val'=>formatNombre($stats['total_campagnes']??0), 'pct'=>'',             'icon'=>'bi-calendar-check',  'color'=>'secondary'],
        ];
        foreach ($kpis as $k): ?>
        <div class="col-6 col-md-2">
          <div class="card shadow-sm h-100 border-start border-4 border-<?= $k['color'] ?>">
            <div class="card-body py-3 px-3">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <div class="section-lbl mb-1"><?= $k['label'] ?></div>
                  <div class="kpi-val text-<?= $k['color'] ?>"><?= $k['val'] ?></div>
                  <?php if ($k['pct']): ?><div class="kpi-sub"><?= $k['pct'] ?></div><?php endif; ?>
                </div>
                <i class="bi <?= $k['icon'] ?> text-<?= $k['color'] ?> fs-2 opacity-40"></i>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- PRÉVALENCES SUBSTANCES -->
      <div class="card shadow-sm mb-4">
        <div class="card-header bg-white"><h6 class="mb-0"><i class="bi bi-activity text-danger"></i> Prévalence de chaque substance (fumeurs actifs)</h6></div>
        <div class="card-body">
          <?php
          $subst = [
            ['Tabac','tabac_actif','danger'],['Chicha','chicha_actif','warning'],
            ['Puff','puff_actif','info'],['VAPE','vape_actif','primary'],
            ['Kobolo','kobolo_actif','dark'],['Cannabis','cannabis_actif','success'],
            ['Hallucinogènes','hallucino','purple'],
          ];
          foreach ($subst as [$lbl,$key,$col]):
            $v = $pct($stats[$key] ?? 0);
          ?>
          <div class="d-flex align-items-center mb-2 substance-row py-1">
            <div style="width:160px" class="small fw-semibold"><?= $lbl ?></div>
            <div class="flex-grow-1 mx-2">
              <div class="progress" style="height:14px;border-radius:7px">
                <div class="progress-bar bg-<?= $col === 'purple' ? 'secondary' : $col ?>" style="width:<?= min($v*3,100) ?>%;border-radius:7px"></div>
              </div>
            </div>
            <div style="width:55px" class="text-end fw-bold small"><?= $v ?>%</div>
            <div style="width:70px" class="text-end text-muted small"><?= formatNombre($stats[$key] ?? 0) ?></div>
          </div>
          <?php endforeach; ?>
          <!-- Indicateurs complémentaires -->
          <hr class="my-2">
          <?php
          $extra = [
            ['Tabagisme passif exposé','passif','secondary'],
            ['Tentatives d’arrêt','arret','success'],
            ['Offre gratuite de tabac','offre_tabac','danger'],
            ['Enseignement anti-tabac reçu','ens_tabac','primary'],
          ];
          foreach ($extra as [$lbl,$key,$col]):
            $v = $pct($stats[$key] ?? 0);
          ?>
          <div class="d-flex align-items-center mb-1 substance-row py-1">
            <div style="width:160px" class="small text-muted"><?= $lbl ?></div>
            <div class="flex-grow-1 mx-2">
              <div class="progress" style="height:8px;border-radius:4px">
                <div class="progress-bar bg-<?= $col ?>" style="width:<?= min($v*3,100) ?>%;border-radius:4px"></div>
              </div>
            </div>
            <div style="width:55px" class="text-end small text-muted"><?= $v ?>%</div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- GRAPHIQUES -->
      <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
          <div class="card shadow-sm h-100">
            <div class="card-header bg-white"><small class="fw-bold"><i class="bi bi-gender-ambiguous"></i> Répartition par sexe</small></div>
            <div class="card-body"><canvas id="chartSexe" style="max-height:220px"></canvas></div>
          </div>
        </div>
        <div class="col-12 col-md-4">
          <div class="card shadow-sm h-100">
            <div class="card-header bg-white"><small class="fw-bold"><i class="bi bi-mortarboard"></i> Par niveau scolaire</small></div>
            <div class="card-body"><canvas id="chartClasse" style="max-height:220px"></canvas></div>
          </div>
        </div>
        <div class="col-12 col-md-4">
          <div class="card shadow-sm h-100">
            <div class="card-header bg-white"><small class="fw-bold"><i class="bi bi-calendar3"></i> Par tranche d&rsquo;âge</small></div>
            <div class="card-body"><canvas id="chartAge" style="max-height:220px"></canvas></div>
          </div>
        </div>
      </div>

      <!-- TABLEAUX DÉTAILLÉS -->
      <div class="row g-3 mb-4">
        <!-- Par sexe -->
        <div class="col-12 col-md-6">
          <div class="card shadow-sm">
            <div class="card-header bg-white"><small class="fw-bold"><i class="bi bi-table"></i> Détail par sexe</small></div>
            <div class="table-responsive">
              <table class="table table-sm table-hover mb-0">
                <thead class="table-light"><tr><th>Sexe</th><th class="text-center">Total</th><th class="text-center">Tabac actif</th><th class="text-center">Chicha</th><th class="text-center">Kobolo</th><th class="text-center">Cannabis</th></tr></thead>
                <tbody>
                  <?php foreach ($par_sexe as $s):
                    $sn = max((int)$s['total'],1);
                  ?>
                  <tr>
                    <td><?= ($s['meta_sexe']??'') === 'M' ? '<i class="bi bi-gender-male text-primary"></i> Garçons' : '<i class="bi bi-gender-female text-danger"></i> Filles' ?></td>
                    <td class="text-center"><?= formatNombre($s['total']) ?></td>
                    <td class="text-center"><span class="badge bg-danger"><?= round($s['fumeurs']/$sn*100,1) ?>%</span></td>
                    <td class="text-center"><?= round($s['chicha']/$sn*100,1) ?>%</td>
                    <td class="text-center"><?= round($s['kobolo']/$sn*100,1) ?>%</td>
                    <td class="text-center"><?= round($s['cannabis']/$sn*100,1) ?>%</td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Par province -->
        <div class="col-12 col-md-6">
          <div class="card shadow-sm">
            <div class="card-header bg-white"><small class="fw-bold"><i class="bi bi-map"></i> Par province</small></div>
            <div class="table-responsive">
              <table class="table table-sm table-hover mb-0">
                <thead class="table-light"><tr><th>Province</th><th class="text-center">Réponses</th><th class="text-center">Tabac %</th><th class="text-center">Chicha %</th><th class="text-center">Kobolo %</th><th class="text-center">Cannabis %</th></tr></thead>
                <tbody>
                  <?php foreach ($par_province as $p): ?>
                  <tr>
                    <td class="fw-semibold"><?= nettoyer($p['province']) ?></td>
                    <td class="text-center"><?= formatNombre($p['total']) ?></td>
                    <td class="text-center"><span class="badge bg-danger"><?= $p['tabac'] ?>%</span></td>
                    <td class="text-center"><?= $p['chicha'] ?>%</td>
                    <td class="text-center"><?= $p['kobolo'] ?>%</td>
                    <td class="text-center"><?= $p['cannabis'] ?>%</td>
                  </tr>
                  <?php endforeach; ?>
                  <?php if (empty($par_province)): ?>
                  <tr><td colspan="6" class="text-center text-muted py-3">Aucune donnée</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- PAR ÂGE -->
      <div class="card shadow-sm mb-4">
        <div class="card-header bg-white"><small class="fw-bold"><i class="bi bi-calendar3"></i> Détail par tranche d’âge</small></div>
        <div class="table-responsive">
          <table class="table table-sm table-hover mb-0">
            <thead class="table-light"><tr><th>Tranche</th><th class="text-center">Total</th><th class="text-center">%pop.</th><th class="text-center">Tabac expérim.</th><th class="text-center">Tabac actif</th></tr></thead>
            <tbody>
              <?php foreach ($par_age as $a):
                $an = max((int)$a['total'],1);
              ?>
              <tr>
                <td class="fw-semibold"><?= nettoyer($a['tranche']) ?></td>
                <td class="text-center"><?= formatNombre($a['total']) ?></td>
                <td class="text-center"><?= round($a['total']/$n*100,1) ?>%</td>
                <td class="text-center"><?= round($a['tabac_exp']/$an*100,1) ?>%</td>
                <td class="text-center"><span class="badge bg-danger"><?= round($a['tabac_actif']/$an*100,1) ?>%</span></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    </main>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= APP_URL ?>/assets/js/main.js"></script>
<script>
const parSexe   = <?= json_encode($par_sexe) ?>;
const parClasse = <?= json_encode($par_classe) ?>;
const parAge    = <?= json_encode($par_age) ?>;
const pct = (v,n) => n>0 ? Math.round((v||0)/n*1000)/10 : 0;

new Chart(document.getElementById('chartSexe'), {
  type: 'doughnut',
  data: {
    labels: parSexe.map(s => s.meta_sexe==='M' ? 'Garçons' : 'Filles'),
    datasets: [{ data: parSexe.map(s=>s.total), backgroundColor:['#0d6efd','#dc3545'] }]
  },
  options: { plugins:{ legend:{ position:'bottom' } }, cutout:'60%' }
});

new Chart(document.getElementById('chartClasse'), {
  type: 'bar',
  data: {
    labels: parClasse.map(r=>r.classe),
    datasets: [{
      label: 'Tabac actif %',
      data: parClasse.map(r=>r.tabac),
      backgroundColor: '#ef4444', borderRadius:5
    },{
      label: '% population',
      data: parClasse.map(r=>pct(r.total, <?= $n ?>)),
      backgroundColor: '#3b82f6', borderRadius:5
    }]
  },
  options: { scales:{ y:{ beginAtZero:true, ticks:{ callback:v=>v+'%' } } } }
});

new Chart(document.getElementById('chartAge'), {
  type: 'bar',
  data: {
    labels: parAge.map(r=>r.tranche),
    datasets: [{
      label: 'Total', data: parAge.map(r=>r.total),
      backgroundColor: '#3b82f6', borderRadius:4
    },{
      label: 'Tabac expérim.', data: parAge.map(r=>r.tabac_exp),
      backgroundColor: '#fbbf24', borderRadius:4
    },{
      label: 'Tabac actif', data: parAge.map(r=>r.tabac_actif),
      backgroundColor: '#ef4444', borderRadius:4
    }]
  },
  options: { scales:{ y:{ beginAtZero:true } } }
});
</script>
</body>
</html>
