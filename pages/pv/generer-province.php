<?php
define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
exigerConnexion();
global $pdo;

$province_id = (int)($_GET['province_id'] ?? 0);
$campagne_id = (int)($_GET['campagne_id'] ?? 0);

if (!$province_id || !$campagne_id) {
    rediriger('pages/pv/liste.php', 'Province ou campagne non spécifiée', 'danger');
}

$province = $pdo->prepare("SELECT * FROM provinces WHERE id=?");
$province->execute([$province_id]);
$province = $province->fetch();
if (!$province) rediriger('pages/pv/liste.php', 'Province introuvable', 'danger');

$campagne = $pdo->prepare("SELECT * FROM campagnes WHERE id=?");
$campagne->execute([$campagne_id]);
$campagne = $campagne->fetch();
if (!$campagne) rediriger('pages/pv/liste.php', 'Campagne introuvable', 'danger');

$is_hm = $campagne['type_enquete'] === 'hygiene_menstruelle';

if ($is_hm) {
    $stats = $pdo->prepare("SELECT COUNT(*) as total, SUM(rh.absenteisme_durant_regles='oui') as abs, SUM(rh.toilettes_separees_ecole=1) as tw, SUM(rh.difficulte_manque_protections=1) as mp, SUM(rh.eau_potable_courante=1) as eau, SUM(rh.savon_toilettes=1) as savon FROM campagne_etablissements ce JOIN etablissements et ON ce.etablissement_id=et.id JOIN reponses_hygiene_menstruelle rh ON rh.campagne_etablissement_id=ce.id WHERE ce.campagne_id=? AND et.province_id=?");
    $stats->execute([$campagne_id, $province_id]);
    $stats = $stats->fetch();
    $villes = $pdo->prepare("SELECT v.nom, COUNT(rh.id) as nb, SUM(rh.absenteisme_durant_regles='oui') as abs, SUM(rh.toilettes_separees_ecole=1) as tw, SUM(rh.difficulte_manque_protections=1) as mp FROM campagne_etablissements ce JOIN etablissements et ON ce.etablissement_id=et.id JOIN villes v ON et.ville_id=v.id LEFT JOIN reponses_hygiene_menstruelle rh ON rh.campagne_etablissement_id=ce.id WHERE ce.campagne_id=? AND et.province_id=? GROUP BY v.id ORDER BY nb DESC");
} else {
    $stats = $pdo->prepare("SELECT COUNT(*) as total, SUM(re.tabac_experimente) as tabac, SUM(re.tabac_fumeur_actif) as fumeur, SUM(re.cannabis_experimente) as cannabis, SUM(re.substance_hallucinogene) as subst, SUM(re.sexe='M') as g, SUM(re.sexe='F') as f FROM campagne_etablissements ce JOIN etablissements et ON ce.etablissement_id=et.id JOIN reponses_eleves re ON re.campagne_etablissement_id=ce.id WHERE ce.campagne_id=? AND et.province_id=?");
    $stats->execute([$campagne_id, $province_id]);
    $stats = $stats->fetch();
    $villes = $pdo->prepare("SELECT v.nom, COUNT(re.id) as nb, SUM(re.tabac_experimente) as tabac, SUM(re.tabac_fumeur_actif) as fumeur, SUM(re.cannabis_experimente) as cannabis FROM campagne_etablissements ce JOIN etablissements et ON ce.etablissement_id=et.id JOIN villes v ON et.ville_id=v.id LEFT JOIN reponses_eleves re ON re.campagne_etablissement_id=ce.id WHERE ce.campagne_id=? AND et.province_id=? GROUP BY v.id ORDER BY nb DESC");
}
$villes->execute([$campagne_id, $province_id]);
$villes = $villes->fetchAll();

$etabs_count = $pdo->prepare("SELECT COUNT(DISTINCT et.id) FROM campagne_etablissements ce JOIN etablissements et ON ce.etablissement_id=et.id WHERE ce.campagne_id=? AND et.province_id=?");
$etabs_count->execute([$campagne_id, $province_id]);
$etabs_count = (int)$etabs_count->fetchColumn();

$numero_pv = 'PV-P-' . str_pad($province_id,2,'0',STR_PAD_LEFT) . '-' . str_pad($campagne_id,4,'0',STR_PAD_LEFT) . '-' . date('Y');
?>
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>PV Province <?= $numero_pv ?> — <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>@media print{.no-print{display:none!important}body{font-size:11pt}}.pv-header{border-bottom:3px double #333;padding-bottom:15px;margin-bottom:20px}.pv-title{font-size:18pt;font-weight:bold;text-align:center;text-transform:uppercase;margin:20px 0}.pv-table{width:100%;border-collapse:collapse;margin-bottom:15px}.pv-table th,.pv-table td{border:1px solid #333;padding:8px}.pv-table th{background:#f5f5f5;font-weight:bold}.highlight-box{border:2px solid #333;padding:15px;margin:15px 0;background:#fafafa}.signature-line{border-top:1px solid #333;width:250px;margin-top:50px;padding-top:5px}</style></head>
<body class="p-4"><div class="container">
<div class="no-print mb-4 d-flex gap-2"><button onclick="window.print()" class="btn btn-primary"><i class="bi bi-printer"></i> Imprimer / PDF</button><a href="<?= url('pages/pv/liste.php') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Retour</a></div>
<div class="pv-header"><div class="row"><div class="col-4 text-center"><div style="border:2px solid #333;padding:10px;height:100px;display:flex;align-items:center;justify-content:center;"><span class="text-muted">LOGO<br>MINISTÈRE</span></div></div><div class="col-4 text-center"><h5 class="mb-1">RÉPUBLIQUE GABONAISE</h5><p class="mb-0 small">Ministère de la Santé</p><p class="mb-0 small">Direction de la Santé Publique</p></div><div class="col-4 text-center"><div style="border:2px solid #333;padding:10px;height:100px;display:flex;align-items:center;justify-content:center;"><span class="text-muted">LOGO<br>PROGRAMME</span></div></div></div></div>
<div class="pv-title">Procès-Verbal par Province N° <?= $numero_pv ?></div>
<div class="pv-section"><div class="pv-section-title">1. Identification</div><table class="pv-table"><tr><th width="30%">Province</th><td><strong><?= htmlspecialchars($province['nom']) ?></strong></td></tr><tr><th>Établissements concernés</th><td><?= $etabs_count ?></td></tr><tr><th>Campagne</th><td><?= htmlspecialchars($campagne['titre']) ?> (<?= $campagne['annee'] ?>)</td></tr><tr><th>Type d'enquête</th><td><?= ucfirst(str_replace('_',' ',$campagne['type_enquete'])) ?></td></tr></table></div>
<div class="pv-section"><div class="pv-section-title">2. Synthèse des résultats — <?= htmlspecialchars($province['nom']) ?></div><div class="highlight-box"><h6 class="fw-bold">📊 INDICATEURS <?= $is_hm ? 'HYGIÈNE MENSTRUELLE' : 'TABAC & SUBSTANCES' ?></h6><table class="table table-sm"><tbody><?php if ($is_hm): ?><tr><td>Total réponses</td><td class="text-end fw-bold"><?= (int)$stats['total'] ?></td></tr><tr><td>Absentéisme durant règles</td><td class="text-end fw-bold text-danger"><?= (int)$stats['abs'] ?> (<?= calculerPourcentageSimple($stats['abs'],$stats['total']) ?>%)</td></tr><tr><td>Toilettes séparées OK</td><td class="text-end fw-bold text-success"><?= (int)$stats['tw'] ?> (<?= calculerPourcentageSimple($stats['tw'],$stats['total']) ?>%)</td></tr><tr><td>Manque de protections</td><td class="text-end fw-bold text-warning"><?= (int)$stats['mp'] ?> (<?= calculerPourcentageSimple($stats['mp'],$stats['total']) ?>%)</td></tr><?php else: ?><tr><td>Tabac expérimenté</td><td class="text-end fw-bold text-danger"><?= (int)$stats['tabac'] ?> (<?= calculerPourcentageSimple($stats['tabac'],$stats['total']) ?>%)</td></tr><tr><td>Fumeurs actifs</td><td class="text-end fw-bold text-danger"><?= (int)$stats['fumeur'] ?> (<?= calculerPourcentageSimple($stats['fumeur'],$stats['total']) ?>%)</td></tr><tr><td>Cannabis expérimenté</td><td class="text-end fw-bold text-warning"><?= (int)$stats['cannabis'] ?> (<?= calculerPourcentageSimple($stats['cannabis'],$stats['total']) ?>%)</td></tr><tr><td>Substances hallucinogènes</td><td class="text-end fw-bold text-warning"><?= (int)$stats['subst'] ?> (<?= calculerPourcentageSimple($stats['subst'],$stats['total']) ?>%)</td></tr><tr><td>Garçons / Filles</td><td class="text-end"><?= (int)$stats['g'] ?> / <?= (int)$stats['f'] ?></td></tr><?php endif; ?></tbody></table></div></div>
<div class="pv-section"><div class="pv-section-title">3. Répartition par ville</div><table class="pv-table"><thead><tr><th>Ville</th><th class="text-end">Réponses</th><th class="text-end">Indicateurs clés</th></tr></thead><tbody><?php foreach ($villes as $v): ?><tr><td><?= htmlspecialchars($v['nom']) ?></td><td class="text-end"><?= (int)$v['nb'] ?></td><td class="text-end"><?php if ($is_hm): ?><?= (int)$v['abs'] ?> abs. · <?= (int)$v['mp'] ?> manque prot.<?php else: ?><?= (int)$v['tabac'] ?> tabac · <?= (int)$v['fumeur'] ?> fumeurs<?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div>
<div class="pv-section signature-box"><div class="pv-section-title">4. Signatures</div><div class="row mt-4"><div class="col-6"><p>Le Coordinateur Provincial</p><div class="signature-line"></div><small class="text-muted">Date : <?= date('d/m/Y') ?></small></div><div class="col-6 text-end"><p>Le Directeur National</p><div class="signature-line ms-auto"></div><small class="text-muted">Date : ____/____/________</small></div></div></div>
<div class="text-center text-muted small mt-5 pt-3 border-top"><p><?= APP_NAME ?> — Document généré le <?= date('d/m/Y à H:i') ?></p></div>
</div></body></html>
