<?php
/**
 * Page d'accueil des formulaires d'enquête
 * Accessible par tous les utilisateurs autorisés (enquêteurs, équipe saisie, etc.)
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();

global $pdo;
$utilisateur = getUtilisateurConnecte();

// Récupérer les campagnes actives accessibles
if (aRole('admin_national')) {
    $campagnes = $pdo->query("
        SELECT c.id, c.code, c.titre, c.annee, c.periode_debut, c.periode_fin,
               c.type_enquete, c.statut as campagne_statut, c.province_id,
               CASE WHEN c.province_id IS NULL THEN 'Nationale' ELSE p.nom END as province_nom,
               (SELECT COUNT(*) FROM campagne_etablissements WHERE campagne_id = c.id) as nb_etablissements,
               (SELECT COUNT(*) FROM campagne_etablissements ce 
                JOIN enquetes e ON ce.id = e.campagne_etablissement_id 
                WHERE ce.campagne_id = c.id) as nb_enquetes
        FROM campagnes c
        LEFT JOIN provinces p ON c.province_id = p.id
        WHERE c.statut IN ('active', 'preparation')
        ORDER BY c.periode_debut DESC
    ")->fetchAll();
} else {
    $sql = "
        SELECT c.id, c.code, c.titre, c.annee, c.periode_debut, c.periode_fin,
               c.type_enquete, c.statut as campagne_statut, c.province_id, p.nom as province_nom,
               (SELECT COUNT(*) FROM campagne_etablissements WHERE campagne_id = c.id) as nb_etablissements,
               (SELECT COUNT(*) FROM campagne_etablissements ce 
                JOIN enquetes e ON ce.id = e.campagne_etablissement_id 
                WHERE ce.campagne_id = c.id) as nb_enquetes
        FROM campagnes c
        LEFT JOIN provinces p ON c.province_id = p.id
        WHERE c.statut IN ('active', 'preparation')
        AND (c.province_id = ? OR EXISTS (
            SELECT 1 FROM campagne_provinces cp WHERE cp.campagne_id = c.id AND cp.province_id = ?
        ))
        ORDER BY c.periode_debut DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$utilisateur['province_id'], $utilisateur['province_id']]);
    $campagnes = $stmt->fetchAll();
}

// Récupérer les enquêtes récentes de l'utilisateur
$mes_enquetes = $pdo->prepare("
    SELECT e.id, e.date_enquete, e.statut, e.effectif_enquete,
           c.titre as campagne_titre, et.nom as etablissement_nom, et.code as etablissement_code
    FROM enquetes e
    JOIN campagne_etablissements ce ON e.campagne_etablissement_id = ce.id
    JOIN campagnes c ON ce.campagne_id = c.id
    JOIN etablissements et ON ce.etablissement_id = et.id
    WHERE e.saisi_par = ?
    ORDER BY e.date_saisie DESC
    LIMIT 10
");
$mes_enquetes->execute([$utilisateur['id']]);
$mes_enquetes = $mes_enquetes->fetchAll();

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulaires d'enquête - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
    <style>
        .campagne-card {
            transition: transform 0.2s, box-shadow 0.2s;
            border-left: 4px solid #0d6efd;
        }
        .campagne-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15);
        }
        .campagne-card.nationale {
            border-left-color: #6f42c1;
        }
        .stat-box {
            text-align: center;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 0.5rem;
        }
        .stat-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: #0d6efd;
        }
        .quick-action {
            transition: all 0.2s;
        }
        .quick-action:hover {
            background: #e9ecef;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
            
            <main class="col-12 col-md px-md-4 py-4">
                <div class="d-flex justify-content-between align-items-center pb-2 mb-4 border-bottom">
                    <div>
                        <h1 class="h2"><i class="bi bi-clipboard-check"></i> Formulaires d'enquête</h1>
                        <p class="text-muted mb-0">Accès rapide aux formulaires GYTS et gestion des enquêtes</p>
                    </div>
                </div>
                
                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
                    <?= $flash['text'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <!-- Statistiques rapides -->
                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-3">
                        <div class="stat-box">
                            <div class="stat-number"><?= count($campagnes) ?></div>
                            <small class="text-muted">Campagnes actives</small>
                        </div>
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="stat-box">
                            <div class="stat-number"><?= count($mes_enquetes) ?></div>
                            <small class="text-muted">Mes enquêtes récentes</small>
                        </div>
                    </div>
                    <div class="col-12 col-md-3">
                        <a href="<?= url('pages/enquetes/questionnaire-tabac.php') ?>" class="btn btn-primary w-100 h-100 d-flex flex-column justify-content-center align-items-center">
                            <i class="bi bi-plus-circle fs-3 mb-2"></i>
                            <span>Nouveau questionnaire</span>
                        </a>
                    </div>
                    <div class="col-12 col-md-3">
                        <?php if (aRoleParmi(['point_focal','coordinateur_provincial','admin_national'])): ?>
                        <a href="<?= url('pages/enquetes/import-google-forms.php') ?>" class="btn btn-outline-success w-100 h-100 d-flex flex-column justify-content-center align-items-center">
                            <i class="bi bi-cloud-upload fs-3 mb-2"></i>
                            <span>Import Google Forms</span>
                        </a>
                        <?php else: ?>
                        <a href="<?= url('pages/enquetes/liste-questionnaires.php') ?>" class="btn btn-outline-primary w-100 h-100 d-flex flex-column justify-content-center align-items-center">
                            <i class="bi bi-list-check fs-3 mb-2"></i>
                            <span>Mes questionnaires</span>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="row">
                    <!-- Campagnes actives -->
                    <div class="col-12 col-lg-8">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="bi bi-bullseye"></i> Campagnes actives</h5>
                                <span class="badge bg-primary"><?= count($campagnes) ?> campagne(s)</span>
                            </div>
                            <div class="card-body p-0">
                                <?php if (empty($campagnes)): ?>
                                <div class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1"></i>
                                    <p class="mt-3">Aucune campagne active disponible</p>
                                </div>
                                <?php else: ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($campagnes as $c): ?>
                                    <div class="list-group-item p-3">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <div class="d-flex align-items-center gap-2 mb-1">
                                                    <code class="bg-light px-2 py-1 rounded"><?= nettoyer($c['code']) ?></code>
                                                    <?php if ($c['province_id'] === null): ?>
                                                    <span class="badge bg-info">Nationale</span>
                                                    <?php else: ?>
                                                    <span class="badge bg-secondary"><?= nettoyer($c['province_nom']) ?></span>
                                                    <?php endif; ?>
                                                    <span class="badge bg-<?= $c['campagne_statut'] === 'active' ? 'success' : 'warning' ?>">
                                                        <?= $c['campagne_statut'] ?>
                                                    </span>
                                                </div>
                                                <h6 class="mb-1"><?= nettoyer($c['titre']) ?></h6>
                                                <small class="text-muted">
                                                    <i class="bi bi-calendar"></i> 
                                                    <?= formatDate($c['periode_debut']) ?> - <?= formatDate($c['periode_fin']) ?>
                                                    | <i class="bi bi-building"></i> <?= $c['nb_etablissements'] ?> établissements
                                                    | <i class="bi bi-clipboard-data"></i> <?= $c['nb_enquetes'] ?> enquêtes
                                                </small>
                                            </div>
                                            <a href="<?= url('pages/enquetes/questionnaire-tabac.php') ?>?campagne_id=<?= $c['id'] ?>" class="btn btn-sm btn-primary">
                                                <i class="bi bi-plus-lg"></i> Enquête
                                            </a>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Actions rapides -->
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="bi bi-lightning-charge"></i> Actions rapides</h5>
                            </div>
                            <div class="card-body">
                                <!-- Questionnaire Tabac (Nouveau) -->
                                <h6 class="text-danger mb-2"><i class="bi bi-clipboard2-pulse"></i> <strong>Questionnaire Tabagisme (Nouveau)</strong></h6>
                                <div class="row g-3 mb-3">
                                    <div class="col-md-4 col-6">
                                        <a href="<?= url('pages/enquetes/questionnaire-tabac.php') ?>" class="quick-action d-block p-3 border border-danger rounded text-center text-decoration-none text-dark">
                                            <i class="bi bi-clipboard2-pulse fs-2 text-danger mb-2"></i>
                                            <div class="fw-bold">Nouveau questionnaire</div>
                                            <small class="text-muted">9 sections - Skip logic</small>
                                        </a>
                                    </div>
                                    <div class="col-md-4 col-6">
                                        <a href="<?= url('pages/enquetes/liste-questionnaires.php') ?>" class="quick-action d-block p-3 border border-primary rounded text-center text-decoration-none text-dark">
                                            <i class="bi bi-list-check fs-2 text-primary mb-2"></i>
                                            <div class="fw-bold">Liste questionnaires</div>
                                            <small class="text-muted"><?= number_format($pdo->query('SELECT COUNT(*) FROM reponses_eleves')->fetchColumn()) ?> réponses</small>
                                        </a>
                                    </div>
                                </div>
                                
                                <!-- GYTS -->
                                <h6 class="text-muted mb-2"><i class="bi bi-clipboard-check"></i> GYTS (Global Youth Tobacco Survey)</h6>
                                <div class="row g-3 mb-3">
                                    <div class="col-md-3 col-6">
                                        <a href="<?= url('pages/enquetes/saisie-rapide.php') ?>" class="quick-action d-block p-3 border rounded text-center text-decoration-none text-dark">
                                            <i class="bi bi-lightning-charge fs-2 text-warning mb-2"></i>
                                            <div class="fw-bold">Saisie rapide</div>
                                            <small class="text-muted">Totaux agrégés</small>
                                        </a>
                                    </div>
                                    <?php if (aRoleParmi(['point_focal','coordinateur_provincial','admin_national'])): ?>
                                    <div class="col-md-3 col-6">
                                        <a href="<?= url('pages/enquetes/import-google-forms.php') ?>" class="quick-action d-block p-3 border rounded text-center text-decoration-none text-dark">
                                            <i class="bi bi-cloud-upload fs-2 text-success mb-2"></i>
                                            <div class="fw-bold">Import CSV</div>
                                            <small class="text-muted">Google Forms</small>
                                        </a>
                                    </div>
                                    <?php endif; ?>
                                    <div class="col-md-3 col-6">
                                        <a href="<?= url('pages/enquetes/import-avance.php') ?>" class="quick-action d-block p-3 border rounded text-center text-decoration-none text-dark">
                                            <i class="bi bi-database-add fs-2 text-info mb-2"></i>
                                            <div class="fw-bold">Import avancé</div>
                                            <small class="text-muted">Campagne + données</small>
                                        </a>
                                    </div>
                                </div>
                                
                                <!-- Hygiène Menstruelle -->
                                <h6 class="text-muted mb-2"><i class="bi bi-heart-pulse text-danger"></i> Hygiène Menstruelle</h6>
                                <div class="row g-3">
                                    <div class="col-md-4 col-6">
                                        <a href="<?= url('pages/enquetes/saisie-hygiene.php') ?>" class="quick-action d-block p-3 border rounded text-center text-decoration-none text-dark border-danger">
                                            <i class="bi bi-heart-pulse fs-2 text-danger mb-2"></i>
                                            <div class="fw-bold">Saisie rapide</div>
                                            <small class="text-muted">Enquête filles</small>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Mes enquêtes récentes -->
                    <div class="col-12 col-lg-4">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Mes enquêtes récentes</h5>
                                <a href="<?= url('pages/enquetes/liste.php') ?>" class="btn btn-sm btn-outline-primary">Voir tout</a>
                            </div>
                            <div class="card-body p-0">
                                <?php if (empty($mes_enquetes)): ?>
                                <div class="text-center py-4 text-muted">
                                    <i class="bi bi-clipboard-x fs-2"></i>
                                    <p class="mt-2 small">Aucune enquête saisie</p>
                                </div>
                                <?php else: ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($mes_enquetes as $e): ?>
                                    <a href="<?= url('pages/enquetes/detail-gyts.php') ?>?id=<?= $e['id'] ?>" class="list-group-item list-group-item-action p-3">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <code class="small"><?= nettoyer($e['etablissement_code']) ?></code>
                                                <div class="small fw-bold"><?= nettoyer($e['etablissement_nom']) ?></div>
                                                <small class="text-muted"><?= nettoyer($e['campagne_titre']) ?></small>
                                            </div>
                                            <div class="text-end">
                                                <span class="badge bg-<?= 
                                                    $e['statut'] === 'valide' ? 'success' : 
                                                    ($e['statut'] === 'soumis' ? 'info' : 'warning') 
                                                ?>">
                                                    <?= $e['statut'] ?>
                                                </span>
                                                <div class="small text-muted mt-1"><?= formatDate($e['date_enquete']) ?></div>
                                            </div>
                                        </div>
                                    </a>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Guide rapide -->
                        <div class="card shadow-sm mt-4">
                            <div class="card-header bg-white">
                                <h6 class="mb-0"><i class="bi bi-question-circle"></i> Guide rapide</h6>
                            </div>
                            <div class="card-body">
                                <div class="accordion accordion-flush" id="guideAccordion">
                                    <div class="accordion-item">
                                        <h6 class="accordion-header">
                                            <button class="accordion-button collapsed py-2" type="button" data-bs-toggle="collapse" data-bs-target="#guide1">
                                                Comment créer une enquête ?
                                            </button>
                                        </h6>
                                        <div id="guide1" class="accordion-collapse collapse" data-bs-parent="#guideAccordion">
                                            <div class="accordion-body small">
                                                Cliquez sur <strong>"Nouvelle enquête"</strong>, sélectionnez une campagne et un établissement, puis remplissez le formulaire GYTS.
                                            </div>
                                        </div>
                                    </div>
                                    <div class="accordion-item">
                                        <h6 class="accordion-header">
                                            <button class="accordion-button collapsed py-2" type="button" data-bs-toggle="collapse" data-bs-target="#guide2">
                                                Comment importer des données ?
                                            </button>
                                        </h6>
                                        <div id="guide2" class="accordion-collapse collapse" data-bs-parent="#guideAccordion">
                                            <div class="accordion-body small">
                                                Utilisez <strong>"Import CSV"</strong> pour charger un fichier Excel/CSV avec vos données.
                                            </div>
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
