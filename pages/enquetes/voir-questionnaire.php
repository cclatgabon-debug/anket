<?php
/**
 * Visualisation d'un questionnaire tabagisme (lecture seule)
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();

global $pdo;
$utilisateur = getUtilisateurConnecte();

$id = (int)($_GET['id'] ?? 0);
if ($id === 0) {
    setFlashMessage('Questionnaire non trouvé', 'danger');
    rediriger('pages/enquetes/liste-questionnaires.php');
}

// Récupérer le questionnaire avec les infos liées
$stmt = $pdo->prepare("SELECT qt.*, c.titre as campagne_titre, c.annee, e.nom as etablissement_nom, 
                        v.nom as ville_nom, e.type_etablissement, p.nom as province_nom
                       FROM reponses_eleves qt
                       JOIN campagne_etablissements ce ON qt.campagne_etablissement_id = ce.id
                       JOIN campagnes c ON ce.campagne_id = c.id
                       JOIN etablissements e ON ce.etablissement_id = e.id
                       JOIN villes v ON e.ville_id = v.id
                       LEFT JOIN provinces p ON e.province_id = p.id
                       WHERE qt.id = ?");
$stmt->execute([$id]);
$q = $stmt->fetch();

if (!$q) {
    setFlashMessage('Questionnaire non trouvé', 'danger');
    rediriger('pages/enquetes/liste-questionnaires.php');
}

// Vérifier l'accès
if (!aRole('admin_national')) {
    $stmt = $pdo->prepare("SELECT province_id FROM etablissements WHERE id = 
                          (SELECT etablissement_id FROM campagne_etablissements WHERE id = ?)");
    $stmt->execute([$q['campagne_etablissement_id']]);
    $province_id = $stmt->fetchColumn();
    
    if ($province_id != $utilisateur['province_id'] && $q['saisi_par'] != getUtilisateurId()) {
        setFlashMessage('Accès non autorisé', 'danger');
        rediriger('pages/enquetes/liste-questionnaires.php');
    }
}

// Helper pour afficher Oui/Non
function ouiNon($val) {
    if ($val === 1 || $val === 'oui') return '<span class="badge bg-success">OUI</span>';
    if ($val === 0 || $val === 'non') return '<span class="badge bg-secondary">NON</span>';
    return '<span class="badge bg-light text-dark">-</span>';
}

function checkboxOui($val) {
    return $val == 1 ? '<i class="bi bi-check-square-fill text-success"></i>' : '<i class="bi bi-square text-muted"></i>';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Questionnaire <?= $q['code'] ?> - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
    <style>
        .section-card { margin-bottom: 1.5rem; }
        .section-header { background: #f8f9fa; padding: 0.75rem 1rem; border-left: 4px solid var(--bs-danger); }
        .question-row { padding: 0.5rem 1rem; border-bottom: 1px solid #eee; }
        .question-row:last-child { border-bottom: none; }
        .q-label { color: #666; font-size: 0.9rem; }
        .q-value { font-weight: 500; }
        .metadata-box { background: #f8f9fa; border-radius: 8px; padding: 1rem; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
            
            <main class="col-12 col-md px-md-4 py-4">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-start mb-4">
                    <div>
                        <h4 class="mb-1"><i class="bi bi-clipboard2-pulse text-danger"></i> Questionnaire <?= $q['code'] ?></h4>
                        <div class="text-muted">
                            <i class="bi bi-building"></i> <?= nettoyer($q['etablissement_nom']) ?> - <?= nettoyer($q['ville'] ?? 'Ville N/A') ?>
                            <span class="mx-2">|</span>
                            <i class="bi bi-calendar"></i> <?= date('d/m/Y', strtotime($q['date_enquete'])) ?>
                            <span class="mx-2">|</span>
                            <i class="bi bi-person"></i> Saisi par <?= nettoyer($q['saisi_prenom'] . ' ' . $q['saisi_nom']) ?>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="<?= url('pages/enquetes/liste-questionnaires.php') ?>" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-arrow-left"></i> Retour
                        </a>
                        <a href="<?= url('pages/enquetes/questionnaire-tabac.php') ?>?action=edit&id=<?= $q['id'] ?>" class="btn btn-primary btn-sm">
                            <i class="bi bi-pencil"></i> Modifier
                        </a>
                        <button onclick="window.print()" class="btn btn-outline-dark btn-sm">
                            <i class="bi bi-printer"></i> Imprimer
                        </button>
                    </div>
                </div>
                
                <!-- Metadata -->
                <div class="metadata-box mb-4">
                    <h6 class="mb-3"><i class="bi bi-person-vcard"></i> Identification du répondant</h6>
                    <div class="row g-3">
                        <div class="col-12 col-md-2"><strong>Niveau:</strong> <?= nettoyer($q['meta_niveau']) ?></div>
                        <div class="col-12 col-md-2"><strong>Âge:</strong> <?= $q['meta_age'] ?> ans</div>
                        <div class="col-12 col-md-2"><strong>Sexe:</strong> <?= $q['meta_sexe'] ?></div>
                        <div class="col-12 col-md-3"><strong>Statut:</strong> <?= $q['meta_statut'] === 'nouveau' ? 'Nouveau' : 'Redoublant' ?></div>
                        <div class="col-12 col-md-3"><strong>Foyer:</strong> <?= str_replace('_', ' ', $q['meta_foyer']) ?></div>
                        <div class="col-12 col-md-4"><strong>Profession père:</strong> <?= nettoyer($q['meta_prof_pere'] ?: '-') ?></div>
                        <div class="col-12 col-md-4"><strong>Profession mère:</strong> <?= nettoyer($q['meta_prof_mere'] ?: '-') ?></div>
                        <div class="col-12 col-md-4"><strong>Quartier:</strong> <?= nettoyer($q['meta_quartier']) ?></div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-12 col-lg-6">
                        <!-- I. Prévalence -->
                        <div class="section-card card">
                            <div class="section-header card-header">
                                <strong>I. Prévalence du tabagisme</strong>
                            </div>
                            <div class="card-body p-0">
                                <div class="question-row">
                                    <div class="q-label">Q1. A déjà essayé une cigarette</div>
                                    <div class="q-value"><?= ouiNon($q['q1']) ?></div>
                                </div>
                                <?php if ($q['q1'] == 1): ?>
                                <div class="question-row">
                                    <div class="q-label">Q2. Âge première bouffée</div>
                                    <div class="q-value"><?= $q['q2_age'] ? $q['q2_age'] . ' ans' : '-' ?></div>
                                </div>
                                <?php endif; ?>
                                <div class="question-row">
                                    <div class="q-label">Q3. Jours fumés (30 derniers jours)</div>
                                    <div class="q-value"><?= $q['q3'] ? str_replace(['q3_', '_'], ['', '-'], $q['q3']) . ' jours' : '-' ?></div>
                                </div>
                                <?php if ($q['q3'] && $q['q3'] !== 'q3_0'): ?>
                                <div class="question-row">
                                    <div class="q-label">Q4. Cigarettes par jour</div>
                                    <div class="q-value"><?= $q['q4'] ? str_replace(['q4_', '_', 'plus'], ['', ' ', '>'], $q['q4']) : '-' ?></div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- II. Sevrage -->
                        <div class="section-card card">
                            <div class="section-header card-header">
                                <strong>II. Sevrage</strong>
                            </div>
                            <div class="card-body p-0">
                                <div class="question-row">
                                    <div class="q-label">Q5. A déjà tenté d'arrêter</div>
                                    <div class="q-value"><?= ouiNon($q['q5']) ?></div>
                                </div>
                                <div class="question-row">
                                    <div class="q-label">Q6. Sources d'aide demandées</div>
                                    <div class="q-value">
                                        <?= checkboxOui($q['q6_ami']) ?> Ami(e)
                                        <?= checkboxOui($q['q6_famille']) ?> Famille
                                        <?= checkboxOui($q['q6_prof']) ?> Prof
                                        <?= checkboxOui($q['q6_medecin']) ?> Médecin
                                        <?= checkboxOui($q['q6_aucun']) ?> Aucun
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- III. Tabagisme passif -->
                        <div class="section-card card">
                            <div class="section-header card-header">
                                <strong>III. Tabagisme passif</strong>
                            </div>
                            <div class="card-body p-0">
                                <div class="question-row">
                                    <div class="q-label">Q7. Exposition à domicile</div>
                                    <div class="q-value"><?= ouiNon($q['q7']) ?></div>
                                </div>
                                <div class="question-row">
                                    <div class="q-label">Q8. Exposition lieux publics</div>
                                    <div class="q-value"><?= ouiNon($q['q8']) ?></div>
                                </div>
                                <div class="question-row">
                                    <div class="q-label">Q9. Exposition à l'école</div>
                                    <div class="q-value"><?= ouiNon($q['q9']) ?></div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- IV. Causes -->
                        <div class="section-card card">
                            <div class="section-header card-header">
                                <strong>IV. Causes et facteurs déclencheurs</strong>
                            </div>
                            <div class="card-body p-0">
                                <div class="question-row">
                                    <div class="q-label">Q10. Raisons de fumer</div>
                                    <div class="q-value">
                                        <?= $q['q10_curiosite'] ? '<span class="badge bg-info me-1">Curiosité</span>' : '' ?>
                                        <?= $q['q10_ami'] ? '<span class="badge bg-info me-1">Ami(e)</span>' : '' ?>
                                        <?= $q['q10_famille'] ? '<span class="badge bg-info me-1">Famille</span>' : '' ?>
                                        <?= $q['q10_stress'] ? '<span class="badge bg-info me-1">Stress</span>' : '' ?>
                                        <?= $q['q10_influence'] ? '<span class="badge bg-info me-1">Influence/Internet</span>' : '' ?>
                                        <?= $q['q10_publicite'] ? '<span class="badge bg-info me-1">Publicité</span>' : '' ?>
                                        <?= $q['q10_confiance'] ? '<span class="badge bg-info me-1">Confiance</span>' : '' ?>
                                        <?= $q['q10_autre'] ? '<span class="badge bg-info me-1">Autre</span>' : '' ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- V. Accès -->
                        <div class="section-card card">
                            <div class="section-header card-header">
                                <strong>V. Accès au tabac</strong>
                            </div>
                            <div class="card-body p-0">
                                <div class="question-row">
                                    <div class="q-label">Q11. Peut acheter à cet âge</div>
                                    <div class="q-value"><?= ouiNon($q['q11']) ?> <?= $q['q11_facile'] ? '<span class="badge bg-warning">Facilement</span>' : '' ?></div>
                                </div>
                                <div class="question-row">
                                    <div class="q-label">Q12. Mode d'achat</div>
                                    <div class="q-value">
                                        <?= $q['q12_unite'] ? '<span class="badge bg-secondary me-1">Unité</span>' : '' ?>
                                        <?= $q['q12_paquet'] ? '<span class="badge bg-secondary me-1">Paquet</span>' : '' ?>
                                        <?= $q['q12_cartouche'] ? '<span class="badge bg-secondary me-1">Cartouche</span>' : '' ?>
                                        <?= $q['q12_scheffer'] ? '<span class="badge bg-secondary me-1">Scheffer</span>' : '' ?>
                                        <?= $q['q12_autre'] ? '<span class="badge bg-secondary me-1">Autre</span>' : '' ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-12 col-lg-6">
                        <!-- VI. Information -->
                        <div class="section-card card">
                            <div class="section-header card-header">
                                <strong>VI. Information et perception des risques</strong>
                            </div>
                            <div class="card-body p-0">
                                <div class="question-row">
                                    <div class="q-label">Q13. Messages dangers vus</div>
                                    <div class="q-value"><?= ouiNon($q['q13']) ?></div>
                                </div>
                                <div class="question-row">
                                    <div class="q-label">Q14. Messages incitatifs</div>
                                    <div class="q-value"><?= ouiNon($q['q14']) ?></div>
                                </div>
                                <div class="question-row">
                                    <div class="q-label">Q15. Cours sur le tabac</div>
                                    <div class="q-value"><?= ouiNon($q['q15']) ?></div>
                                </div>
                                <div class="question-row">
                                    <div class="q-label">Q16. Cours aidants</div>
                                    <div class="q-value"><?= ouiNon($q['q16']) ?></div>
                                </div>
                                <div class="question-row">
                                    <div class="q-label">Q17. Pense que fumer est dangereux</div>
                                    <div class="q-value"><?= ouiNon($q['q17']) ?></div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- VII. Publicité -->
                        <div class="section-card card">
                            <div class="section-header card-header">
                                <strong>VII. Publicité et promotion</strong>
                            </div>
                            <div class="card-body p-0">
                                <div class="question-row">
                                    <div class="q-label">Q18. Publicités vues</div>
                                    <div class="q-value"><?= ouiNon($q['q18']) ?></div>
                                </div>
                                <div class="question-row">
                                    <div class="q-label">Q18b. Offert gratuitement</div>
                                    <div class="q-value"><?= ouiNon($q['q18b']) ?></div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- VIII. Nouveaux produits -->
                        <div class="section-card card">
                            <div class="section-header card-header">
                                <strong>VIII. Nouveaux produits (Cigarette électronique)</strong>
                            </div>
                            <div class="card-body p-0">
                                <div class="question-row">
                                    <div class="q-label">Q19. Entendu parler</div>
                                    <div class="q-value"><?= ouiNon($q['q19']) ?></div>
                                </div>
                                <?php if ($q['q19'] == 1): ?>
                                <div class="question-row">
                                    <div class="q-label">Q20. Déjà utilisée</div>
                                    <div class="q-value"><?= ouiNon($q['q20']) ?></div>
                                </div>
                                <?php if ($q['q20'] == 1): ?>
                                <div class="question-row">
                                    <div class="q-label">Q20b. Type utilisé</div>
                                    <div class="q-value">
                                        <?= $q['q20_vape'] ? '<span class="badge bg-info me-1">VAPE</span>' : '' ?>
                                        <?= $q['q20_puff'] ? '<span class="badge bg-info me-1">Puff</span>' : '' ?>
                                        <?= $q['q20_chicha'] ? '<span class="badge bg-info me-1">Chicha</span>' : '' ?>
                                        <?= $q['q20_autre'] ? '<span class="badge bg-info me-1">Autre</span>' : '' ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- IX. Substances -->
                        <div class="section-card card border-danger">
                            <div class="section-header card-header border-danger">
                                <strong>IX. Consommation d'autres substances</strong>
                            </div>
                            <div class="card-body p-0">
                                <div class="question-row">
                                    <div class="q-label">Q21. Produits hallucinogènes</div>
                                    <div class="q-value"><?= ouiNon($q['q21']) ?></div>
                                </div>
                                <?php if ($q['q21'] == 1): ?>
                                <div class="question-row">
                                    <div class="q-label">Q21b. Substances consommées</div>
                                    <div class="q-value">
                                        <?= $q['q21_kobolo'] ? '<span class="badge bg-danger me-1">Kobolo (Tramadol)</span>' : '' ?>
                                        <?= $q['q21_cannabis'] ? '<span class="badge bg-danger me-1">Cannabis</span>' : '' ?>
                                        <?= $q['q21_sirop'] ? '<span class="badge bg-danger me-1">Sirop codéiné</span>' : '' ?>
                                        <?= $q['q21_mdma'] ? '<span class="badge bg-danger me-1">MDMA/Ecstasy</span>' : '' ?>
                                        <?= $q['q21_cocaine'] ? '<span class="badge bg-danger me-1">Cocaïne</span>' : '' ?>
                                        <?= $q['q21_alcool'] ? '<span class="badge bg-danger me-1">Alcool fort</span>' : '' ?>
                                        <?= $q['q21_solvant'] ? '<span class="badge bg-danger me-1">Colle/Solvants</span>' : '' ?>
                                        <?= $q['q21_autre'] ? '<span class="badge bg-danger me-1">Autre</span>' : '' ?>
                                    </div>
                                </div>
                                <?php endif; ?>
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
