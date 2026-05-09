<?php
/**
 * Détail d'une enquête GYTS
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();

global $pdo;
$utilisateur = getUtilisateurConnecte();

$enquete_id = (int)($_GET['id'] ?? 0);
if ($enquete_id === 0) {
    rediriger('pages/enquetes/liste.php', 'Enquête non spécifiée', 'danger');
}

// Récupérer l'enquête avec toutes les données GYTS
$stmt = $pdo->prepare("SELECT e.*, e.code as enquete_code, c.titre as campagne_titre, c.annee, c.type_enquete,
                       et.nom as etablissement_nom, et.code as etablissement_code,
                       et.type_etablissement, p.nom as province_nom,
                       u.prenom as saisi_prenom, u.nom as saisi_nom,
                       v.prenom as valide_prenom, v.nom as valide_nom
                       FROM enquetes e
                       JOIN campagne_etablissements ce ON e.campagne_etablissement_id = ce.id
                       JOIN campagnes c ON ce.campagne_id = c.id
                       JOIN etablissements et ON ce.etablissement_id = et.id
                       JOIN provinces p ON et.province_id = p.id
                       JOIN utilisateurs u ON e.saisi_par = u.id
                       LEFT JOIN utilisateurs v ON e.valide_par = v.id
                       WHERE e.id = ?");
$stmt->execute([$enquete_id]);
$enquete = $stmt->fetch();

if (!$enquete) {
    rediriger('pages/enquetes/liste.php', 'Enquête non trouvée', 'danger');
}

// Vérifier droits
if (aRole('coordinateur_provincial') && $enquete['province_id'] != $utilisateur['province_id']) {
    rediriger('pages/enquetes/liste.php', 'Accès non autorisé', 'danger');
}
if (aRole('point_focal') && $enquete['saisi_par'] != $utilisateur['id'] && $enquete['valide_par'] != $utilisateur['id']) {
    // Point focal peut voir ses propres enquêtes
}

// Fonctions de calcul GYTS
function calculerPrevalencesGYTS($e) {
    $n = $e['effectif_enquete'];
    if ($n == 0) return [];
    
    return [
        'tabac_ever' => round((($e['tabac_deja_essaye_oui'] ?? 0) / $n) * 100, 1),
        'tabac_current' => round(((($e['tabac_jours_30_1_2'] ?? 0) + ($e['tabac_jours_30_3_5'] ?? 0) + 
                                  ($e['tabac_jours_30_6_9'] ?? 0) + ($e['tabac_jours_30_10_19'] ?? 0) +
                                  ($e['tabac_jours_30_20_29'] ?? 0) + ($e['tabac_jours_30_30'] ?? 0)) / $n) * 100, 1),
        'tabac_daily' => round((($e['tabac_jours_30_30'] ?? 0) / $n) * 100, 1),
        'passif_maison' => round(((($e['passif_maison_1_2'] ?? 0) + ($e['passif_maison_3_6'] ?? 0) + 
                                   ($e['passif_maison_7'] ?? 0)) / $n) * 100, 1),
        'vape_ever' => round((($e['vape_connaissance_oui'] ?? 0) / $n) * 100, 1),
        'chicha_ever' => round((($e['chicha_deja_utilise_oui'] ?? 0) / $n) * 100, 1),
        'drugs_ever' => round((($e['hallucinogene_oui'] ?? 0) / $n) * 100, 1),
    ];
}

$prev = calculerPrevalencesGYTS($enquete);
$flash = getFlashMessage();

// Déterminer si on peut valider
$peut_valider = aRole('coordinateur_provincial') && $enquete['statut'] !== 'valide';
$peut_modifier = in_array($enquete['statut'], ['brouillon', 'rejete']) && 
                 ($enquete['saisi_par'] == $utilisateur['id'] || aRole('coordinateur_provincial'));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enquête GYTS #<?= $enquete_id ?> - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
    <style>
        .gyts-section { border-left: 4px solid #0d6efd; padding-left: 15px; margin-bottom: 20px; }
        .gyts-section.tabac { border-color: #dc3545; }
        .gyts-section.passif { border-color: #6c757d; }
        .gyts-section.vape { border-color: #0dcaf0; }
        .gyts-section.drogues { border-color: #fd7e14; }
        .stat-box { background: #f8f9fa; border-radius: 8px; padding: 15px; text-align: center; }
        .stat-value { font-size: 1.8rem; font-weight: bold; color: #dc3545; }
        .table-sm td, .table-sm th { padding: 0.4rem; font-size: 0.875rem; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
            
            <main class="col-12 col-md px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-4 border-bottom">
                    <div>
                        <h1 class="h2">Enquête GYTS #<?= $enquete_id ?></h1>
                        <p class="text-muted mb-0">
                            <?= nettoyer($enquete['etablissement_nom']) ?> | 
                            <?= nettoyer($enquete['campagne_titre']) ?> | 
                            <?= formatDate($enquete['date_enquete']) ?>
                        </p>
                    </div>
                    <div class="btn-group">
                        <?php if ($peut_modifier): ?>
                        <a href="<?= url('pages/enquetes/modifier-gyts.php') ?>?id=<?= $enquete_id ?>" class="btn btn-outline-primary">
                            <i class="bi bi-pencil"></i> Modifier
                        </a>
                        <?php endif; ?>
                        <?php if ($peut_valider): ?>
                        <a href="<?= url('pages/enquetes/valider.php') ?>?id=<?= $enquete_id ?>" class="btn btn-success">
                            <i class="bi bi-check-lg"></i> Valider
                        </a>
                        <?php endif; ?>
                        <?php if ($enquete['statut'] === 'valide'): ?>
                        <a href="<?= url('pages/pv/generer.php') ?>?enquete_id=<?= $enquete_id ?>" class="btn btn-outline-info" target="_blank">
                            <i class="bi bi-file-earmark-text"></i> PV
                        </a>
                        <?php endif; ?>
                        <a href="<?= url('pages/enquetes/liste.php') ?>" class="btn btn-outline-secondary">Retour</a>
                    </div>
                </div>
                
                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
                    <?= $flash['text'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <!-- Statut et infos générales -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-3 text-center border-end">
                                <div class="mb-2">
                                    <code class="fs-5 text-primary"><?= nettoyer($enquete['enquete_code']) ?></code>
                                </div>
                                <span class="badge bg-<?= 
                                    $enquete['statut'] === 'valide' ? 'success' : 
                                    ($enquete['statut'] === 'soumis' ? 'info' : 
                                    ($enquete['statut'] === 'rejete' ? 'danger' : 'warning')) 
                                ?> fs-6">
                                    <?= strtoupper($enquete['statut']) ?>
                                </span>
                            </div>
                            <div class="col-md-4 border-end">
                                <strong>Saisi par:</strong> <?= nettoyer($enquete['saisi_prenom'] . ' ' . $enquete['saisi_nom']) ?><br>
                                <small class="text-muted"><?= formatDateTime($enquete['date_saisie']) ?></small>
                            </div>
                            <div class="col-12 col-md-5">
                                <?php if ($enquete['valide_par']): ?>
                                <strong>Validé par:</strong> <?= nettoyer($enquete['valide_prenom'] . ' ' . $enquete['valide_nom']) ?><br>
                                <small class="text-muted"><?= formatDateTime($enquete['date_validation']) ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Indicateurs clés -->
                <h5 class="mb-3"><i class="bi bi-graph-up"></i> Prévalences clés (sur <?= formatNombre($enquete['effectif_enquete']) ?> élèves)</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-2 col-4">
                        <div class="stat-box">
                            <div class="stat-value"><?= $prev['tabac_ever'] ?? 0 ?>%</div>
                            <small class="text-muted">Tabac "ever"</small>
                        </div>
                    </div>
                    <div class="col-md-2 col-4">
                        <div class="stat-box">
                            <div class="stat-value"><?= $prev['tabac_current'] ?? 0 ?>%</div>
                            <small class="text-muted">Tabac actuel</small>
                        </div>
                    </div>
                    <div class="col-md-2 col-4">
                        <div class="stat-box">
                            <div class="stat-value"><?= $prev['tabac_daily'] ?? 0 ?>%</div>
                            <small class="text-muted">Tabac quotidien</small>
                        </div>
                    </div>
                    <div class="col-md-2 col-4">
                        <div class="stat-box">
                            <div class="stat-value text-secondary"><?= $prev['passif_maison'] ?? 0 ?>%</div>
                            <small class="text-muted">Tabagisme passif</small>
                        </div>
                    </div>
                    <div class="col-md-2 col-4">
                        <div class="stat-box">
                            <div class="stat-value text-info"><?= $prev['vape_ever'] ?? 0 ?>%</div>
                            <small class="text-muted">Connaissance vape</small>
                        </div>
                    </div>
                    <div class="col-md-2 col-4">
                        <div class="stat-box">
                            <div class="stat-value text-warning"><?= $prev['chicha_ever'] ?? 0 ?>%</div>
                            <small class="text-muted">Chicha "ever"</small>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-12 col-lg-6">
                        <!-- SECTION A: PROFIL -->
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-primary text-white">
                                <h6 class="mb-0"><i class="bi bi-geo-alt"></i> A. CONTEXTE ET PROFIL</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive"><table class="table table-sm">
                                    <tr><td>Zone</td><td><?= ucfirst($enquete['zone']) ?></td></tr>
                                    <tr><td>Localité</td><td><?= nettoyer($enquete['localite']) ?></td></tr>
                                    <tr><td>Classe</td><td><?= nettoyer($enquete['classe']) ?></td></tr>
                                    <tr><td>Échantillonnage</td><td><?= str_replace('_', ' ', $enquete['type_echantillonnage']) ?></td></tr>
                                    <tr><td>Questionnaire</td><td><?= $enquete['questionnaire_type'] ?></td></tr>
                                </table></div>
                                
                                <hr>
                                <h6>Répartition démographique</h6>
                                <div class="table-responsive"><table class="table table-sm">
                                    <tr><td>Garçons</td><td><?= formatNombre($enquete['nb_garcons']) ?></td><td><?= formatPourcentage(($enquete['nb_garcons']/$enquete['effectif_enquete'])*100) ?></td></tr>
                                    <tr><td>Filles</td><td><?= formatNombre($enquete['nb_filles']) ?></td><td><?= formatPourcentage(($enquete['nb_filles']/$enquete['effectif_enquete'])*100) ?></td></tr>
                                </table></div>
                                <div class="table-responsive"><table class="table table-sm">
                                    <tr><td>< 13 ans</td><td>13-15 ans</td><td>16-18 ans</td><td>> 18 ans</td></tr>
                                    <tr>
                                        <td><?= formatNombre($enquete['nb_moins_13']) ?></td>
                                        <td><?= formatNombre($enquete['nb_13_15']) ?></td>
                                        <td><?= formatNombre($enquete['nb_16_18']) ?></td>
                                        <td><?= formatNombre($enquete['nb_plus_18']) ?></td>
                                    </tr>
                                </table></div>
                            </div>
                        </div>
                        
                        <!-- SECTION B: TABAC -->
                        <div class="card shadow-sm mb-4 border-danger">
                            <div class="card-header bg-danger text-white">
                                <h6 class="mb-0"><i class="bi bi-cigarette"></i> B. CONSOMMATION DE TABAC</h6>
                            </div>
                            <div class="card-body">
                                <p class="mb-2"><strong>Q11. Déjà essayé de fumer</strong></p>
                                <div class="table-responsive"><table class="table table-sm">
                                    <tr><td>Oui</td><td><?= formatNombre($enquete['tabac_deja_essaye_oui']) ?></td><td><?= formatPourcentage(($enquete['tabac_deja_essaye_oui']/$enquete['effectif_enquete'])*100) ?></td></tr>
                                    <tr><td>Non</td><td><?= formatNombre($enquete['tabac_deja_essaye_non']) ?></td><td><?= formatPourcentage(($enquete['tabac_deja_essaye_non']/$enquete['effectif_enquete'])*100) ?></td></tr>
                                </table></div>
                                
                                <p class="mb-2"><strong>Q12. Âge première cigarette</strong></p>
                                <div class="table-responsive"><table class="table table-sm">
                                    <tr>
                                        <td>7-9 ans: <?= formatNombre($enquete['tabac_age_initiation_7_9']) ?></td>
                                        <td>10-11 ans: <?= formatNombre($enquete['tabac_age_initiation_10_11']) ?></td>
                                        <td>12-13 ans: <?= formatNombre($enquete['tabac_age_initiation_12_13']) ?></td>
                                    </tr>
                                </table></div>
                                
                                <p class="mb-2"><strong>Q13. Jours fumés (30 derniers jours)</strong></p>
                                <div class="table-responsive"><table class="table table-sm">
                                    <tr><td>0 jour</td><td>1-2 jours</td><td>3-5 jours</td><td>6-9 j</td><td>10-19 j</td><td>20-29 j</td><td>30 j</td></tr>
                                    <tr>
                                        <td><?= $enquete['tabac_jours_30_0'] ?></td>
                                        <td><?= $enquete['tabac_jours_30_1_2'] ?></td>
                                        <td><?= $enquete['tabac_jours_30_3_5'] ?></td>
                                        <td><?= $enquete['tabac_jours_30_6_9'] ?></td>
                                        <td><?= $enquete['tabac_jours_30_10_19'] ?></td>
                                        <td><?= $enquete['tabac_jours_30_20_29'] ?></td>
                                        <td><?= $enquete['tabac_jours_30_30'] ?></td>
                                    </tr>
                                </table></div>
                                
                                <p class="mb-2"><strong>Q14. Cigarettes par jour</strong></p>
                                <div class="table-responsive"><table class="table table-sm">
                                    <tr><td>0</td><td>1</td><td>2-5</td><td>6-10</td><td>10+</td></tr>
                                    <tr>
                                        <td><?= $enquete['tabac_cigarettes_jour_0'] ?></td>
                                        <td><?= $enquete['tabac_cigarettes_jour_1'] ?></td>
                                        <td><?= $enquete['tabac_cigarettes_jour_2_5'] ?></td>
                                        <td><?= $enquete['tabac_cigarettes_jour_6_10'] ?></td>
                                        <td><?= $enquete['tabac_cigarettes_jour_plus_10'] ?></td>
                                    </tr>
                                </table></div>
                                
                                <p class="mb-2"><strong>Q15-Q17. Autres indicateurs</strong></p>
                                <div class="table-responsive"><table class="table table-sm">
                                    <tr><td>Tabac sans fumée (oui):</td><td><?= formatNombre($enquete['tabac_sans_fumee_oui']) ?></td></tr>
                                    <tr><td>Essayé d'arrêter (oui):</td><td><?= formatNombre($enquete['sevrage_essaye_oui']) ?></td></tr>
                                    <tr><td>Aide reçue pour sevrage:</td><td><?= formatNombre($enquete['sevrage_aide_recue_oui']) ?></td></tr>
                                </table></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-12 col-lg-6">
                        <!-- SECTION C: TABAGISME PASSIF -->
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-secondary text-white">
                                <h6 class="mb-0"><i class="bi bi-wind"></i> C. TABAGISME PASSIF</h6>
                            </div>
                            <div class="card-body">
                                <p class="mb-2"><strong>Q18. Quelqu'un fumé dans la maison (7 jours)</strong></p>
                                <div class="table-responsive"><table class="table table-sm">
                                    <tr><td>0 j</td><td>1-2 j</td><td>3-6 j</td><td>7 j</td></tr>
                                    <tr>
                                        <td><?= $enquete['passif_maison_0'] ?></td>
                                        <td><?= $enquete['passif_maison_1_2'] ?></td>
                                        <td><?= $enquete['passif_maison_3_6'] ?></td>
                                        <td><?= $enquete['passif_maison_7'] ?></td>
                                    </tr>
                                </table></div>
                                
                                <p class="mb-2"><strong>Q19. Fumé en public fermé</strong></p>
                                <div class="table-responsive"><table class="table table-sm">
                                    <tr><td>0 j</td><td>1-2 j</td><td>3-6 j</td><td>7 j</td></tr>
                                    <tr>
                                        <td><?= $enquete['passif_public_0'] ?></td>
                                        <td><?= $enquete['passif_public_1_2'] ?></td>
                                        <td><?= $enquete['passif_public_3_6'] ?></td>
                                        <td><?= $enquete['passif_public_7'] ?></td>
                                    </tr>
                                </table></div>
                                
                                <p class="mb-2"><strong>Q20. Vu fumer à l'école</strong></p>
                                <div class="table-responsive"><table class="table table-sm">
                                    <tr><td>Oui: <?= formatNombre($enquete['ecole_vu_fumer_oui']) ?></td><td>Non: <?= formatNombre($enquete['ecole_vu_fumer_non']) ?></td></tr>
                                </table></div>
                            </div>
                        </div>
                        
                        <!-- SECTION D & E -->
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-warning text-dark">
                                <h6 class="mb-0"><i class="bi bi-lightbulb"></i> D. MOTIVATIONS ET E. ACCÈS</h6>
                            </div>
                            <div class="card-body">
                                <p class="mb-1"><strong>Q21. Motivations à fumer</strong></p>
                                <div class="table-responsive"><table class="table table-sm">
                                    <tr><td>Curiosité:</td><td><?= formatNombre($enquete['motivation_curiosite']) ?></td></tr>
                                    <tr><td>Ami(e)s:</td><td><?= formatNombre($enquete['motivation_ami']) ?></td></tr>
                                    <tr><td>Famille:</td><td><?= formatNombre($enquete['motivation_famille']) ?></td></tr>
                                    <tr><td>Stress:</td><td><?= formatNombre($enquete['motifation_stress']) ?></td></tr>
                                    <tr><td>Mode:</td><td><?= formatNombre($enquete['motivation_mode']) ?></td></tr>
                                    <tr><td>Publicité:</td><td><?= formatNombre($enquete['motivation_pub']) ?></td></tr>
                                </table></div>
                                
                                <hr>
                                <p class="mb-1"><strong>Q22-Q23. Accès aux produits</strong></p>
                                <div class="table-responsive"><table class="table table-sm">
                                    <tr><td>Achat refusé (âge):</td><td><?= formatNombre($enquete['achat_refuse_age_oui']) ?></td></tr>
                                    <tr><td>Achete à l'unité:</td><td><?= formatNombre($enquete['achat_unite_oui']) ?></td></tr>
                                    <tr><td>Achete en paquet:</td><td><?= formatNombre($enquete['achat_paquet_oui']) ?></td></tr>
                                </table></div>
                            </div>
                        </div>
                        
                        <!-- SECTION F: MESSAGES -->
                        <div class="card shadow-sm mb-4">
                            <div class="card-header" style="background: #6f42c1; color: white;">
                                <h6 class="mb-0"><i class="bi bi-megaphone"></i> F. MESSAGES ET PRÉVENTION</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive"><table class="table table-sm">
                                    <tr><td>Messages anti-tabac vus (Q24)</td><td><?= formatNombre($enquete['message_antitabac_oui']) ?></td></tr>
                                    <tr><td>Mise en garde incitante (Q25)</td><td><?= formatNombre($enquete['mise_garde_incitation_oui']) ?></td></tr>
                                    <tr><td>Enseignement reçu (Q26)</td><td><?= formatNombre($enquete['enseignement_danger_oui']) ?></td></tr>
                                    <tr><td>Pub dans points de vente (Q27)</td><td><?= formatNombre($enquete['pub_point_vente_oui']) ?></td></tr>
                                    <tr><td>Offre gratuite reçue (Q28)</td><td><?= formatNombre($enquete['offre_gratuite_oui']) ?></td></tr>
                                </table></div>
                            </div>
                        </div>
                        
                        <!-- SECTION G: VAPE -->
                        <div class="card shadow-sm mb-4 border-info">
                            <div class="card-header bg-info text-white">
                                <h6 class="mb-0"><i class="bi bi-plug"></i> G. CIGARETTE ÉLECTRONIQUE</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive"><table class="table table-sm">
                                    <tr><td>Connaissance vape (Q29)</td><td><?= formatNombre($enquete['vape_connaissance_oui']) ?></td></tr>
                                    <tr><td>Chicha utilisée (Q31)</td><td><?= formatNombre($enquete['chicha_deja_utilise_oui']) ?></td></tr>
                                </table></div>
                                
                                <p class="mb-1"><strong>Q32. Fréquence utilisation vape</strong></p>
                                <div class="table-responsive"><table class="table table-sm">
                                    <tr><td>Jamais</td><td>Rarement</td><td>1x/mois</td><td>1x/sem</td><td>Quotidien</td></tr>
                                    <tr>
                                        <td><?= $enquete['vape_frequence_jamais'] ?></td>
                                        <td><?= $enquete['vape_frequence_rarement'] ?></td>
                                        <td><?= $enquete['vape_frequence_mois'] ?></td>
                                        <td><?= $enquete['vape_frequence_semaine'] ?></td>
                                        <td><?= $enquete['vape_frequence_quotidien'] ?></td>
                                    </tr>
                                </table></div>
                            </div>
                        </div>
                        
                        <!-- SECTION H: SUBSTANCES -->
                        <div class="card shadow-sm mb-4 border-danger">
                            <div class="card-header bg-danger text-white">
                                <h6 class="mb-0"><i class="bi bi-exclamation-triangle"></i> H. AUTRES SUBSTANCES</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive"><table class="table table-sm">
                                    <tr><td>Hallucinogènes (Q33)</td><td><?= formatNombre($enquete['hallucinogene_oui']) ?> (<?= formatPourcentage(($enquete['hallucinogene_oui']/$enquete['effectif_enquete'])*100) ?>)</td></tr>
                                    <tr><td>Cannabis</td><td><?= formatNombre($enquete['hallucinogene_type_cannabis']) ?></td></tr>
                                    <tr><td>LSD/Autre</td><td><?= formatNombre($enquete['hallucinogene_type_lsd'] + $enquete['hallucinogene_type_autre']) ?></td></tr>
                                    <tr><td>Kobolo/Tramadol</td><td><?= formatNombre($enquete['kobolo_tramadol_oui']) ?></td></tr>
                                </table></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Observations -->
                <?php if ($enquete['observations_methodologie'] || $enquete['observations_resultats']): ?>
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-light">
                        <h6 class="mb-0"><i class="bi bi-journal-text"></i> Observations</h6>
                    </div>
                    <div class="card-body">
                        <?php if ($enquete['observations_methodologie']): ?>
                        <h6>Méthodologie</h6>
                        <p><?= nl2br(nettoyer($enquete['observations_methodologie'])) ?></p>
                        <?php endif; ?>
                        <?php if ($enquete['observations_resultats']): ?>
                        <h6>Résultats</h6>
                        <p><?= nl2br(nettoyer($enquete['observations_resultats'])) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
                
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
