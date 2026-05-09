<?php
/**
 * Détail d'une enquête
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();

global $pdo;

$enquete_id = (int)($_GET['id'] ?? 0);
if ($enquete_id === 0) {
    rediriger('pages/enquetes/liste.php', 'Enquete non specifiee', 'danger');
}

// Récupérer l'enquête
$stmt = $pdo->prepare("SELECT e.*, ce.campagne_id, ce.etablissement_id,
                       c.titre as campagne_titre, c.annee, c.periode_debut, c.periode_fin,
                       et.nom as etablissement_nom, et.code as etablissement_code, et.type_etablissement, et.cycle,
                       p.nom as province_nom, v.nom as ville_nom,
                       u.prenom as saisi_par_prenom, u.nom as saisi_par_nom
                       FROM enquetes e
                       JOIN campagne_etablissements ce ON e.campagne_etablissement_id = ce.id
                       JOIN campagnes c ON ce.campagne_id = c.id
                       JOIN etablissements et ON ce.etablissement_id = et.id
                       JOIN provinces p ON et.province_id = p.id
                       JOIN villes v ON et.ville_id = v.id
                       JOIN utilisateurs u ON e.saisi_par = u.id
                       WHERE e.id = ?");
$stmt->execute([$enquete_id]);
$enquete = $stmt->fetch();

if (!$enquete) {
    rediriger('pages/enquetes/liste.php', 'Enquete non trouvee', 'danger');
}

// Calculer les statistiques
$stats = calculerStatistiquesEnquete($enquete);

// Verifier droits
$utilisateur = getUtilisateurConnecte();
if (aRole('point_focal') && $enquete['saisi_par'] != $utilisateur['id']) {
    rediriger('pages/enquetes/liste.php', 'Acces non autorise', 'danger');
}
if (aRole('coordinateur_provincial') && $enquete['province_id'] != $utilisateur['province_id']) {
    rediriger('pages/enquetes/liste.php', 'Acces non autorise', 'danger');
}

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enquete #<?= $enquete_id ?> - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
</head>
<body>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
            
            <main class="col-12 col-md px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-4 border-bottom">
                    <h1 class="h2"><i class="bi bi-clipboard-data"></i> Enquete #<?= $enquete_id ?></h1>
                    <div class="btn-group">
                        <?php if ($enquete['statut'] === 'valide'): ?>
                        <a href="<?= url('pages/pv/generer.php') ?>?enquete_id=<?= $enquete_id ?>" class="btn btn-success" target="_blank">
                            <i class="bi bi-file-earmark-text"></i> Voir le PV
                        </a>
                        <?php endif; ?>
                        <a href="<?= url('pages/enquetes/liste.php') ?>" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Retour
                        </a>
                    </div>
                </div>
                
                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?>"><?= $flash['text'] ?></div>
                <?php endif; ?>
                
                <!-- En-tête -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-12 col-md-6">
                                <h4><?= nettoyer($enquete['etablissement_nom']) ?></h4>
                                <p class="text-muted mb-1">
                                    <i class="bi bi-geo-alt"></i> <?= nettoyer($enquete['province_nom']) ?>, <?= nettoyer($enquete['ville_nom']) ?>
                                </p>
                                <p class="text-muted mb-1">
                                    <i class="bi bi-building"></i> <?= ucfirst($enquete['type_etablissement']) ?> - <?= ucfirst($enquete['cycle']) ?>
                                </p>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <span class="badge bg-<?= 
                                    $enquete['statut'] === 'valide' ? 'success' : 
                                    ($enquete['statut'] === 'brouillon' ? 'warning' : 'info') 
                                ?> fs-6">
                                    <?= strtoupper($enquete['statut']) ?>
                                </span>
                                <p class="text-muted mt-2 mb-0">
                                    <i class="bi bi-calendar"></i> Enquete du <?= formatDate($enquete['date_enquete']) ?>
                                </p>
                                <p class="text-muted mb-0">
                                    <i class="bi bi-person"></i> Saisi par <?= nettoyer($enquete['saisi_par_prenom'] . ' ' . $enquete['saisi_par_nom']) ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <!-- Colonne gauche: Informations générales -->
                    <div class="col-12 col-lg-4">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Informations</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive"><table class="table table-sm">
                                    <tr>
                                        <td>Campagne</td>
                                        <td><strong><?= nettoyer($enquete['campagne_titre']) ?></strong></td>
                                    </tr>
                                    <tr>
                                        <td>Annee</td>
                                        <td><?= $enquete['annee'] ?></td>
                                    </tr>
                                    <tr>
                                        <td>Effectif interroge</td>
                                        <td><strong><?= formatNombre($enquete['effectif_enquete']) ?></strong></td>
                                    </tr>
                                    <tr>
                                        <td>Population totale</td>
                                        <td><?= formatNombre($enquete['effectif_total_population']) ?></td>
                                    </tr>
                                    <tr>
                                        <td>Taux reponse</td>
                                        <td><?= formatPourcentage($stats['taux_participation'] ?? 0) ?></td>
                                    </tr>
                                    <tr>
                                        <td>Questionnaire</td>
                                        <td><?= ucfirst($enquete['questionnaire_type']) ?></td>
                                    </tr>
                                </table></div>
                            </div>
                        </div>
                        
                        <!-- Profil -->
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="bi bi-people"></i> Profil des eleves</h5>
                            </div>
                            <div class="card-body">
                                <h6 class="small text-muted">SEXE</h6>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Garcons: <?= formatNombre($enquete['nb_garcons']) ?></span>
                                    <span class="fw-bold"><?= formatPourcentage($stats['garcons_pct'] ?? 0) ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-3">
                                    <span>Filles: <?= formatNombre($enquete['nb_filles']) ?></span>
                                    <span class="fw-bold"><?= formatPourcentage($stats['filles_pct'] ?? 0) ?></span>
                                </div>
                                
                                <h6 class="small text-muted">NIVEAU</h6>
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Seconde:</span>
                                    <span><?= formatNombre($enquete['nb_seconde']) ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Premiere:</span>
                                    <span><?= formatNombre($enquete['nb_premiere']) ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Terminale:</span>
                                    <span><?= formatNombre($enquete['nb_terminale']) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Colonne droite: Résultats -->
                    <div class="col-12 col-lg-8">
                        <!-- Tabac -->
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0 text-danger"><i class="bi bi-emoji-smoke"></i> Consommation de tabac</h5>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-6 col-md-3">
                                        <h3 class="text-danger"><?= formatPourcentage($stats['tabac_experimente_pct'] ?? 0) ?></h3>
                                        <small class="text-muted">Ont experimente</small>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <h3 class="text-danger"><?= formatPourcentage($stats['tabac_fumeur_actif_pct'] ?? 0) ?></h3>
                                        <small class="text-muted">Fumeurs actifs</small>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <h3><?= formatPourcentage($stats['tabac_fumeur_occasionnel_pct'] ?? 0) ?></h3>
                                        <small class="text-muted">Occasionnels</small>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <h3><?= formatPourcentage($stats['tabac_fumeur_regulier_pct'] ?? 0) ?></h3>
                                        <small class="text-muted">Reguliers</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Nouveaux produits -->
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="bi bi-wind"></i> Nouveaux produits (Chicha, Puff, VAPE)</h5>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-12 col-md-4">
                                        <h4><?= formatPourcentage($stats['chicha_fumeur_actif_pct'] ?? 0) ?></h4>
                                        <small class="text-muted">Chicha actifs</small>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <h4><?= formatPourcentage($stats['puff_fumeur_actif_pct'] ?? 0) ?></h4>
                                        <small class="text-muted">Puff actifs</small>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <h4><?= formatPourcentage($stats['vape_fumeur_actif_pct'] ?? 0) ?></h4>
                                        <small class="text-muted">VAPE actifs</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Substances psychoactives -->
                        <div class="card shadow-sm mb-4 border-danger">
                            <div class="card-header bg-danger bg-opacity-10">
                                <h5 class="mb-0 text-danger"><i class="bi bi-capsule-pill"></i> Substances psychoactives</h5>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-12 col-md-6">
                                        <h3 class="text-danger"><?= formatPourcentage($stats['kobolo_consommateur_actif_pct'] ?? 0) ?></h3>
                                        <p class="text-muted">Kobolo (Tramadol) actifs</p>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <h3 class="text-danger"><?= formatPourcentage($stats['cannabis_consommateur_actif_pct'] ?? 0) ?></h3>
                                        <p class="text-muted">Cannabis actifs</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Autres indicateurs -->
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="bi bi-graph-up"></i> Autres indicateurs</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-12 col-md-4">
                                        <div class="d-flex justify-content-between">
                                            <span>Tabagisme passif:</span>
                                            <span class="fw-bold"><?= formatPourcentage($stats['tabagisme_passif_pct'] ?? 0) ?></span>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <div class="d-flex justify-content-between">
                                            <span>Tente sevrage:</span>
                                            <span class="fw-bold"><?= formatPourcentage($stats['sevrage_tente_pct'] ?? 0) ?></span>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <div class="d-flex justify-content-between">
                                            <span>Souhaitent aide:</span>
                                            <span class="fw-bold"><?= formatPourcentage($stats['sevrage_souhaite_aide_pct'] ?? 0) ?></span>
                                        </div>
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
</body>
</html>
