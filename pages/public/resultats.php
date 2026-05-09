<?php
define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';

$campagne_id = (int)($_GET['campagne'] ?? 0);

// Liste des campagnes avec stats
$campagnes = $pdo->query("SELECT c.id, c.titre, c.annee, c.type_enquete, c.statut, c.periode_debut, c.periode_fin, COALESCE(p.nom,'Nationale') as province_nom FROM campagnes c LEFT JOIN provinces p ON c.province_id=p.id WHERE c.statut IN ('active','preparation','terminee') ORDER BY c.created_at DESC LIMIT 20")->fetchAll();

$c = null;
$etabs = [];
$classes = [];
if ($campagne_id) {
    $c = $pdo->prepare("SELECT c.*, COALESCE(p.nom,'Nationale') as province_nom FROM campagnes c LEFT JOIN provinces p ON c.province_id=p.id WHERE c.id=?");
    $c->execute([$campagne_id]);
    $c = $c->fetch();

    if ($c && $c['type_enquete'] === 'hygiene_menstruelle') {
        $etabs = $pdo->prepare("SELECT et.nom, et.type_etablissement, v.nom as ville_nom, COUNT(rh.id) as nb, SUM(rh.absenteisme_durant_regles='oui') as abs, SUM(rh.toilettes_separees_ecole=1) as tw, SUM(rh.difficulte_manque_protections=1) as mp FROM campagne_etablissements ce JOIN etablissements et ON ce.etablissement_id=et.id LEFT JOIN villes v ON et.ville_id=v.id LEFT JOIN reponses_hygiene_menstruelle rh ON rh.campagne_etablissement_id=ce.id WHERE ce.campagne_id=? GROUP BY et.id, et.nom, et.type_etablissement, v.nom ORDER BY nb DESC");
        $etabs->execute([$campagne_id]);
        $etabs = $etabs->fetchAll();
    } elseif ($c) {
        $etabs = $pdo->prepare("SELECT et.nom, et.type_etablissement, v.nom as ville_nom, COUNT(re.id) as nb, SUM(re.tabac_experimente) as tabac, SUM(re.tabac_fumeur_actif) as fumeur, SUM(re.cannabis_experimente) as cannabis FROM campagne_etablissements ce JOIN etablissements et ON ce.etablissement_id=et.id LEFT JOIN villes v ON et.ville_id=v.id LEFT JOIN reponses_eleves re ON re.campagne_etablissement_id=ce.id WHERE ce.campagne_id=? GROUP BY et.id, et.nom, et.type_etablissement, v.nom ORDER BY nb DESC");
        $etabs->execute([$campagne_id]);
        $etabs = $etabs->fetchAll();
    }
}
?><!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Résultats publics — <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<style>body{background:#f8fafc}.hero{background:linear-gradient(135deg,#1e2a3a,#667eea);color:#fff;padding:3rem 0}.cc{border:none;border-radius:12px;background:#fff;box-shadow:0 2px 12px rgba(0,0,0,.05);transition:transform .15s;overflow:hidden}.cc:hover{transform:translateY(-3px)}.ct{border-left:4px solid #3b82f6}.ch{border-left:4px solid #db2777}footer{background:#1e2a3a;color:rgba(255,255,255,.6);padding:2rem 0}</style></head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark" style="background:#1e2a3a;"><div class="container"><a class="navbar-brand fw-bold" href="<?= APP_URL ?>/"><i class="bi bi-clipboard-data me-2" style="color:#667eea"></i><?= APP_NAME ?></a><button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#np"><span class="navbar-toggler-icon"></span></button><div class="collapse navbar-collapse" id="np"><ul class="navbar-nav ms-auto"><li class="nav-item"><a class="nav-link" href="<?= url('pages/public/accueil.php') ?>">Accueil</a></li><li class="nav-item"><a class="nav-link" href="<?= url('pages/enquetes/inscription.php') ?>"><i class="bi bi-person-plus me-1"></i>Devenir recenseur</a></li><li class="nav-item ms-lg-2"><a href="<?= url('index.php') ?>" class="btn btn-sm btn-outline-light"><i class="bi bi-box-arrow-in-right me-1"></i>Connexion</a></li></ul></div></div></nav>

<section class="hero"><div class="container"><h1 class="fw-bold"><i class="bi bi-bar-chart-line me-2"></i>Résultats des campagnes</h1><p class="opacity-75 mb-0">Consultez les données publiques des enquêtes nationales en milieu scolaire.</p></div></section>

<section class="py-5"><div class="container">
<div class="row g-4">
<div class="col-lg-4">
<h5 class="fw-bold mb-3">Choisir une campagne</h5>
<div class="vstack gap-2">
<?php foreach ($campagnes as $ca): ?>
<a href="?campagne=<?= $ca['id'] ?>" class="text-decoration-none"><div class="cc p-3 <?= $ca['type_enquete']==='hygiene_menstruelle'?'ch':'ct' ?>"><div class="d-flex justify-content-between"><div><div class="fw-semibold small"><?= htmlspecialchars($ca['titre']) ?></div><small class="text-muted"><?= htmlspecialchars($ca['province_nom']) ?> · <?= $ca['annee'] ?></small></div><span class="badge bg-<?= $ca['statut']==='active'?'success':($ca['statut']==='terminee'?'secondary':'warning') ?> bg-opacity-10 text-<?= $ca['statut']==='active'?'success':($ca['statut']==='terminee'?'secondary':'warning') ?>"><?= $ca['statut'] ?></span></div></div></a>
<?php endforeach; ?>
</div>
</div>
<div class="col-lg-8">
<?php if (!$campagne_id || !$c): ?>
<div class="card border-0 shadow-sm p-5 text-center"><i class="bi bi-arrow-left-circle fs-1 text-muted mb-3"></i><h5 class="text-muted">Sélectionnez une campagne pour voir ses résultats</h5></div>
<?php else: ?>
<div class="card border-0 shadow-sm mb-4"><div class="card-body"><div class="d-flex justify-content-between align-items-start flex-wrap"><div><h4 class="fw-bold"><?= htmlspecialchars($c['titre']) ?></h4><p class="text-muted mb-0"><?= htmlspecialchars($c['province_nom']) ?> · <?= $c['annee'] ?> · <?= ucfirst(str_replace('_',' ',$c['type_enquete'])) ?></p></div><span class="badge bg-<?= $c['statut']==='active'?'success':($c['statut']==='terminee'?'secondary':'warning') ?>"><?= $c['statut'] ?></span></div></div></div>
<div class="card border-0 shadow-sm"><div class="card-header bg-white fw-semibold"><i class="bi bi-building me-2"></i>Réponses par établissement</div><div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead class="bg-light"><tr><th>Établissement</th><th>Ville</th><th class="text-end">Réponses</th><th class="text-end">Indicateurs clés</th></tr></thead><tbody><?php if (empty($etabs)): ?><tr><td colspan="4" class="text-center text-muted py-4">Aucune réponse pour cette campagne</td></tr><?php else: ?><?php foreach ($etabs as $e): ?><tr><td><strong class="small"><?= htmlspecialchars($e['nom']) ?></strong><br><small class="text-muted"><?= ucfirst($e['type_etablissement'] ?? '') ?></small></td><td class="small text-muted"><?= htmlspecialchars($e['ville_nom'] ?? '') ?></td><td class="text-end fw-bold"><?= number_format((int)$e['nb']) ?></td><td class="text-end small"><?php if ($c['type_enquete']==='hygiene_menstruelle'): ?><span class="badge bg-danger bg-opacity-10 text-danger"><?= (int)$e['abs'] ?> abs.</span> <span class="badge bg-warning bg-opacity-10 text-warning"><?= (int)$e['mp'] ?> manque prot.</span><?php else: ?><span class="badge bg-danger bg-opacity-10 text-danger"><?= (int)$e['tabac'] ?> tabac</span> <span class="badge bg-warning bg-opacity-10 text-warning"><?= (int)$e['fumeur'] ?> fumeurs</span><?php endif; ?></td></tr><?php endforeach; ?><?php endif; ?></tbody></table></div></div>
<?php endif; ?>
</div>
</div>
</div></section>

<footer><div class="container text-center small"><p class="mb-0">&copy; <?= date('Y') ?> <?= APP_NAME ?>. <a href="<?= APP_URL ?>/" class="text-white-50 text-decoration-none">Retour à l'accueil</a></p></div></footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script></body></html>
