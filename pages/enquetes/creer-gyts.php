<?php
/**
 * Création d'une enquête GYTS - Questionnaire standardisé
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();

global $pdo;
$utilisateur = getUtilisateurConnecte();

$erreurs = [];

// Récupérer les campagnes accessibles
if (aRoleParmi(['admin_national', 'agent_recenseur'])) {
    // Admin et agents recenseurs voient toutes les campagnes actives
    $campagnes = $pdo->query("SELECT c.*, COALESCE(p.nom,'Nationale') as province_nom 
                              FROM campagnes c 
                              LEFT JOIN provinces p ON c.province_id = p.id
                              WHERE c.statut IN ('active', 'preparation') 
                              ORDER BY c.periode_debut DESC")->fetchAll();
} else {
    $sql = "SELECT c.*, COALESCE(p.nom,'Nationale') as province_nom 
            FROM campagnes c 
            LEFT JOIN provinces p ON c.province_id = p.id
            WHERE c.statut IN ('active', 'preparation')
            AND (c.province_id = ? OR (c.province_id IS NULL AND EXISTS (
                SELECT 1 FROM campagne_provinces cp WHERE cp.campagne_id = c.id AND cp.province_id = ?
            )))
            ORDER BY c.periode_debut DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$utilisateur['province_id'], $utilisateur['province_id']]);
    $campagnes = $stmt->fetchAll();
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Traitement du formulaire
    $campagne_etablissement_id = (int)($_POST['campagne_etablissement_id'] ?? 0);
    $date_enquete = $_POST['date_enquete'] ?? date('Y-m-d');
    $annee = (int)date('Y', strtotime($date_enquete));
    
    // Validation
    if ($campagne_etablissement_id === 0) $erreurs[] = "L'établissement est obligatoire";
    if (empty($date_enquete)) $erreurs[] = "La date est obligatoire";
    
    // Vérifier droits sur l'établissement
    if ($campagne_etablissement_id > 0) {
        $stmt = $pdo->prepare("SELECT ce.*, et.province_id, et.nom as etablissement_nom
                               FROM campagne_etablissements ce
                               JOIN etablissements et ON ce.etablissement_id = et.id
                               WHERE ce.id = ?");
        $stmt->execute([$campagne_etablissement_id]);
        $ce = $stmt->fetch();
        
        if (!$ce) {
            $erreurs[] = "Établissement non trouvé";
        } elseif (aRole('coordinateur_provincial') && $ce['province_id'] != $utilisateur['province_id']) {
            $erreurs[] = "Accès non autorisé à cet établissement";
        } elseif (aRole('point_focal') && $ce['point_focal_id'] != $utilisateur['id']) {
            $erreurs[] = "Vous n'êtes pas assigné à cet établissement";
        }
    }
    
    if (empty($erreurs)) {
        // Générer le code automatique
        $code = genererCodeEnquete($pdo, $annee);
        
        // Construction dynamique de la requête INSERT
        $champs = [
            'code', 'campagne_etablissement_id', 'date_enquete', 'zone', 'localite', 'etablissement_nom', 'classe',
            'effectif_total_population', 'effectif_enquete', 'nb_garcons', 'nb_filles',
            'nb_moins_13', 'nb_13_15', 'nb_16_18', 'nb_plus_18',
            'nb_seconde', 'nb_premiere', 'nb_terminale',
            'type_echantillonnage', 'questionnaire_type', 'nb_questionnaires_distribues', 'nb_questionnaires_recuperes',
            'observations_methodologie', 'saisi_par'
        ];
        
        // Tous les champs du questionnaire GYTS
        $champs_gyts = [
            'tabac_deja_essaye_oui', 'tabac_deja_essaye_non',
            'tabac_age_initiation_7_9', 'tabac_age_initiation_10_11', 'tabac_age_initiation_12_13', 'tabac_age_initiation_14_plus', 'tabac_age_initiation_ns',
            'tabac_jours_30_0', 'tabac_jours_30_1_2', 'tabac_jours_30_3_5', 'tabac_jours_30_6_9', 'tabac_jours_30_10_19', 'tabac_jours_30_20_29', 'tabac_jours_30_30',
            'tabac_cigarettes_jour_0', 'tabac_cigarettes_jour_1', 'tabac_cigarettes_jour_2_5', 'tabac_cigarettes_jour_6_10', 'tabac_cigarettes_jour_plus_10',
            'tabac_sans_fumee_oui', 'tabac_sans_fumee_non',
            'sevrage_essaye_oui', 'sevrage_essaye_non',
            'sevrage_aide_recue_oui', 'sevrage_aide_recue_non',
            'passif_maison_0', 'passif_maison_1_2', 'passif_maison_3_6', 'passif_maison_7',
            'passif_public_0', 'passif_public_1_2', 'passif_public_3_6', 'passif_public_7',
            'ecole_vu_fumer_oui', 'ecole_vu_fumer_non',
            'motivation_curiosite', 'motivation_ami', 'motivation_famille', 'motifation_stress', 'motivation_mode', 'motivation_pub',
            'achat_refuse_age_oui', 'achat_refuse_age_non', 'achat_refuse_age_tente_pas',
            'achat_unite_oui', 'achat_paquet_oui', 'achat_autre_oui',
            'message_antitabac_oui', 'message_antitabac_non',
            'mise_garde_incitation_oui', 'mise_garde_incitation_non', 'mise_garde_incitation_ns',
            'enseignement_danger_oui', 'enseignement_danger_non',
            'pub_point_vente_oui', 'pub_point_vente_non',
            'offre_gratuite_oui', 'offre_gratuite_non',
            'vape_connaissance_oui', 'vape_connaissance_non',
            'vape_type_cigarette', 'vape_type_shisha', 'vape_type_autre',
            'chicha_deja_utilise_oui', 'chicha_deja_utilise_non',
            'vape_frequence_jamais', 'vape_frequence_rarement', 'vape_frequence_mois', 'vape_frequence_semaine', 'vape_frequence_quotidien',
            'hallucinogene_oui', 'hallucinogene_non',
            'hallucinogene_type_cannabis', 'hallucinogene_type_lsd', 'hallucinogene_type_autre',
            'kobolo_tramadol_oui', 'kobolo_tramadol_non'
        ];
        
        $champs = array_merge($champs, $champs_gyts);
        
        $colonnes = implode(', ', $champs);
        $placeholders = implode(', ', array_fill(0, count($champs), '?'));
        
        $valeurs = [];
        foreach ($champs as $champ) {
            if ($champ === 'code') {
                $valeurs[] = $code;
            } elseif ($champ === 'saisi_par') {
                $valeurs[] = getUtilisateurId();
            } elseif ($champ === 'campagne_etablissement_id' || $champ === 'effectif_total_population' || $champ === 'effectif_enquete') {
                $valeurs[] = (int)($_POST[$champ] ?? 0);
            } else {
                $valeurs[] = is_numeric($_POST[$champ] ?? '') ? (int)$_POST[$champ] : ($_POST[$champ] ?? '');
            }
        }
        
        // Calcul taux de réponse
        if ($_POST['nb_questionnaires_distribues'] > 0) {
            $taux = round(($_POST['nb_questionnaires_recuperes'] / $_POST['nb_questionnaires_distribues']) * 100, 2);
            $colonnes .= ', taux_reponse';
            $placeholders .= ', ?';
            $valeurs[] = $taux;
        }
        
        $sql = "INSERT INTO enquetes ($colonnes) VALUES ($placeholders)";
        $stmt = $pdo->prepare($sql);
        
        if ($stmt->execute($valeurs)) {
            $enquete_id = $pdo->lastInsertId();
            
            // Mettre à jour le statut de campagne_etablissement
            $pdo->prepare("UPDATE campagne_etablissements SET statut = 'complete' WHERE id = ?")
                ->execute([$campagne_etablissement_id]);
            
            logAction('enquete_creee', $enquete_id, 'enquete', ['code' => $code, 'campagne_etablissement_id' => $campagne_etablissement_id]);
            rediriger('pages/enquetes/detail-gyts.php?id=' . $enquete_id, "Enquête $code créée avec succès", 'success');
        } else {
            $erreurs[] = "Erreur lors de la création de l'enquête";
        }
    }
}

$csrf_token = genererCsrfToken();
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle enquête GYTS - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
    <style>
        .question-card { border-left: 4px solid #0d6efd; }
        .section-title { background: #f8f9fa; padding: 10px 15px; margin: 20px -15px 15px; border-radius: 5px; }
        .q-number { color: #0d6efd; font-weight: bold; margin-right: 8px; }
        .table-sm td, .table-sm th { padding: 0.25rem 0.5rem; font-size: 0.875rem; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
            
            <main class="col-12 col-md px-md-4 py-4">
                <div class="d-flex justify-content-between align-items-center pb-2 mb-4 border-bottom">
                    <h1 class="h2"><i class="bi bi-clipboard-data"></i> Nouvelle enquête GYTS</h1>
                    <a href="<?= url('pages/enquetes/liste.php') ?>" class="btn btn-outline-secondary">Retour</a>
                </div>
                
                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
                    <?= $flash['text'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($erreurs)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($erreurs as $erreur): ?>
                        <li><?= $erreur ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <form method="POST" id="enqueteForm">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    
                    <!-- CODE AUTO-GÉNÉRÉ -->
                    <div class="alert alert-info d-flex align-items-center mb-3">
                        <i class="bi bi-upc-scan fs-4 me-3"></i>
                        <div>
                            <strong>Code d'enquête (auto-généré):</strong><br>
                            <span class="fs-5 font-monospace">ENQ-<?= date('Y') ?>-XXXX</span>
                            <small class="text-muted d-block">Format: ENQ-Année-Numéro séquentiel (ex: ENQ-2026-0001)</small>
                        </div>
                    </div>
                    
                    <!-- SECTION A: CONTEXTE -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="bi bi-geo-alt"></i> A. CONTEXTE ET PROFIL</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-12 col-md-4">
                                    <label class="form-label">Campagne <span class="text-danger">*</span></label>
                                    <select name="campagne_id" id="campagne_id" class="form-select" required>
                                        <option value="">Sélectionner...</option>
                                        <?php foreach ($campagnes as $c): ?>
                                        <option value="<?= $c['id'] ?>"><?= nettoyer($c['titre']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="col-12 col-md-4">
                                    <label class="form-label">Établissement <span class="text-danger">*</span></label>
                                    <select name="campagne_etablissement_id" id="etablissement_id" class="form-select" required disabled>
                                        <option value="">Choisir d'abord une campagne</option>
                                    </select>
                                </div>
                                
                                <div class="col-12 col-md-4">
                                    <label class="form-label">Date de l'enquête <span class="text-danger">*</span></label>
                                    <input type="date" name="date_enquete" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                </div>
                                
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Zone</label>
                                    <select name="zone" class="form-select">
                                        <option value="urbaine">Urbaine</option>
                                        <option value="rurale">Rurale</option>
                                    </select>
                                </div>
                                
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Localité</label>
                                    <input type="text" name="localite" class="form-control">
                                </div>
                                
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Classe concernée</label>
                                    <input type="text" name="classe" class="form-control" placeholder="Ex: 2nde, 1ère...">
                                </div>
                                
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Type échantillon</label>
                                    <select name="type_echantillonnage" class="form-select">
                                        <option value="aleatoire_simple">Aléatoire simple</option>
                                        <option value="stratifie">Stratifié</option>
                                        <option value="systematique">Systématique</option>
                                        <option value="censure">Censuré (tous)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Effectifs -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="bi bi-people"></i> Effectifs et répartition</h6>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Effectif total population</label>
                                    <input type="number" name="effectif_total_population" id="effectif_total" class="form-control" min="0">
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Effectif enquêté <span class="text-danger">*</span></label>
                                    <input type="number" name="effectif_enquete" id="effectif_enquete" class="form-control" min="1" required>
                                </div>
                                <div class="col-12 col-md-2">
                                    <label class="form-label">Garçons</label>
                                    <input type="number" name="nb_garcons" id="nb_garcons" class="form-control demographic-input" min="0">
                                </div>
                                <div class="col-12 col-md-2">
                                    <label class="form-label">Filles</label>
                                    <input type="number" name="nb_filles" id="nb_filles" class="form-control demographic-input" min="0">
                                </div>
                                <div class="col-12 col-md-2">
                                    <label class="form-label text-muted">Total check</label>
                                    <input type="text" id="total_genre" class="form-control" readonly>
                                </div>
                            </div>
                            
                            <div class="row g-3 mt-2">
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Moins de 13 ans</label>
                                    <input type="number" name="nb_moins_13" class="form-control age-input" min="0">
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label">13-15 ans</label>
                                    <input type="number" name="nb_13_15" class="form-control age-input" min="0">
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label">16-18 ans</label>
                                    <input type="number" name="nb_16_18" class="form-control age-input" min="0">
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Plus de 18 ans</label>
                                    <input type="number" name="nb_plus_18" class="form-control age-input" min="0">
                                </div>
                            </div>
                            
                            <div class="row g-3 mt-2">
                                <div class="col-12 col-md-4">
                                    <label class="form-label">Seconde</label>
                                    <input type="number" name="nb_seconde" class="form-control niveau-input" min="0">
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label">Première</label>
                                    <input type="number" name="nb_premiere" class="form-control niveau-input" min="0">
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label">Terminale</label>
                                    <input type="number" name="nb_terminale" class="form-control niveau-input" min="0">
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- SECTION B: TABAC -->
                    <div class="card shadow-sm mb-4 question-card">
                        <div class="card-header bg-danger text-white">
                            <h5 class="mb-0"><i class="bi bi-cigarette"></i> B. CONSOMMATION DE TABAC</h5>
                        </div>
                        <div class="card-body">
                            <!-- Q11 -->
                            <div class="mb-4">
                                <p><span class="q-number">Q11.</span> As-tu déjà fumé ou essayé de fumer des cigarettes, même une ou deux bouffées ?</p>
                                <div class="row">
                                    <div class="col-12 col-md-4">
                                        <label>Oui</label>
                                        <input type="number" name="tabac_deja_essaye_oui" class="form-control form-control-sm" min="0">
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label>Non</label>
                                        <input type="number" name="tabac_deja_essaye_non" class="form-control form-control-sm" min="0">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Q12 -->
                            <div class="mb-4">
                                <p><span class="q-number">Q12.</span> Quel âge avais-tu quand tu as essayé de fumer la cigarette pour la première fois ?</p>
                                <div class="row g-2">
                                    <div class="col-12 col-md-2"><label>7-9 ans</label><input type="number" name="tabac_age_initiation_7_9" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 col-md-2"><label>10-11 ans</label><input type="number" name="tabac_age_initiation_10_11" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 col-md-2"><label>12-13 ans</label><input type="number" name="tabac_age_initiation_12_13" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 col-md-2"><label>14+ ans</label><input type="number" name="tabac_age_initiation_14_plus" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 col-md-2"><label>Ne sait pas</label><input type="number" name="tabac_age_initiation_ns" class="form-control form-control-sm" min="0"></div>
                                </div>
                            </div>
                            
                            <!-- Q13 -->
                            <div class="mb-4">
                                <p><span class="q-number">Q13.</span> Au cours des 30 derniers jours, combien de jours as-tu fumé ?</p>
                                <div class="row g-2">
                                    <div class="col-md-2 col-4"><label>0 jour</label><input type="number" name="tabac_jours_30_0" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-2 col-4"><label>1-2 jours</label><input type="number" name="tabac_jours_30_1_2" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-2 col-4"><label>3-5 jours</label><input type="number" name="tabac_jours_30_3_5" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-2 col-4"><label>6-9 jours</label><input type="number" name="tabac_jours_30_6_9" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-2 col-4"><label>10-19 jours</label><input type="number" name="tabac_jours_30_10_19" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-2 col-4"><label>20-29 jours</label><input type="number" name="tabac_jours_30_20_29" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-2 col-4"><label>Tous les jours</label><input type="number" name="tabac_jours_30_30" class="form-control form-control-sm" min="0"></div>
                                </div>
                            </div>
                            
                            <!-- Q14 -->
                            <div class="mb-4">
                                <p><span class="q-number">Q14.</span> Combien de cigarettes consommes-tu par jour ?</p>
                                <div class="row g-2">
                                    <div class="col-md-2 col-4"><label>0</label><input type="number" name="tabac_cigarettes_jour_0" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-2 col-4"><label>1</label><input type="number" name="tabac_cigarettes_jour_1" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-2 col-4"><label>2-5</label><input type="number" name="tabac_cigarettes_jour_2_5" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-2 col-4"><label>6-10</label><input type="number" name="tabac_cigarettes_jour_6_10" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-2 col-4"><label>10+</label><input type="number" name="tabac_cigarettes_jour_plus_10" class="form-control form-control-sm" min="0"></div>
                                </div>
                            </div>
                            
                            <!-- Q15 -->
                            <div class="mb-4">
                                <p><span class="q-number">Q15.</span> Au cours des 30 derniers jours, as-tu utilisé des produits de tabac sans fumée ?</p>
                                <div class="row">
                                    <div class="col-12 col-md-4">
                                        <label>Oui (snus, chique, etc.)</label>
                                        <input type="number" name="tabac_sans_fumee_oui" class="form-control form-control-sm" min="0">
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label>Non</label>
                                        <input type="number" name="tabac_sans_fumee_non" class="form-control form-control-sm" min="0">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Q16 -->
                            <div class="mb-4">
                                <p><span class="q-number">Q16.</span> Au cours des 12 derniers mois, as-tu essayé d'arrêter de fumer ?</p>
                                <div class="row">
                                    <div class="col-12 col-md-4"><label>Oui</label><input type="number" name="sevrage_essaye_oui" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 col-md-4"><label>Non</label><input type="number" name="sevrage_essaye_non" class="form-control form-control-sm" min="0"></div>
                                </div>
                            </div>
                            
                            <!-- Q17 -->
                            <div class="mb-4">
                                <p><span class="q-number">Q17.</span> As-tu déjà reçu de l'aide ou des conseils pour t'aider à arrêter de fumer ?</p>
                                <div class="row">
                                    <div class="col-12 col-md-4"><label>Oui</label><input type="number" name="sevrage_aide_recue_oui" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 col-md-4"><label>Non</label><input type="number" name="sevrage_aide_recue_non" class="form-control form-control-sm" min="0"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- SECTION C: TABAGISME PASSIF -->
                    <div class="card shadow-sm mb-4" style="border-left-color: #6c757d !important;">
                        <div class="card-header bg-secondary text-white">
                            <h5 class="mb-0"><i class="bi bi-wind"></i> C. TABAGISME PASSIF</h5>
                        </div>
                        <div class="card-body">
                            <!-- Q18 -->
                            <div class="mb-4">
                                <p><span class="q-number">Q18.</span> Au cours des 7 derniers jours, combien de jours quelqu'un a-t-il fumé à l'intérieur de ta maison, en ta présence ?</p>
                                <div class="row g-2">
                                    <div class="col-md-2 col-3"><label>0 jour</label><input type="number" name="passif_maison_0" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-2 col-3"><label>1-2 jours</label><input type="number" name="passif_maison_1_2" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-2 col-3"><label>3-6 jours</label><input type="number" name="passif_maison_3_6" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-2 col-3"><label>7 jours</label><input type="number" name="passif_maison_7" class="form-control form-control-sm" min="0"></div>
                                </div>
                            </div>
                            
                            <!-- Q19 -->
                            <div class="mb-4">
                                <p><span class="q-number">Q19.</span> Au cours des 7 derniers jours, combien de jours quelqu'un a-t-il fumé en ta présence, dans un endroit public fermé ?</p>
                                <div class="row g-2">
                                    <div class="col-md-2 col-3"><label>0 jour</label><input type="number" name="passif_public_0" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-2 col-3"><label>1-2 jours</label><input type="number" name="passif_public_1_2" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-2 col-3"><label>3-6 jours</label><input type="number" name="passif_public_3_6" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-2 col-3"><label>7 jours</label><input type="number" name="passif_public_7" class="form-control form-control-sm" min="0"></div>
                                </div>
                            </div>
                            
                            <!-- Q20 -->
                            <div class="mb-4">
                                <p><span class="q-number">Q20.</span> Au cours des 30 derniers jours, as-tu vu quelqu'un fumer dans l'enceinte de l'école ?</p>
                                <div class="row">
                                    <div class="col-12 col-md-4"><label>Oui</label><input type="number" name="ecole_vu_fumer_oui" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 col-md-4"><label>Non</label><input type="number" name="ecole_vu_fumer_non" class="form-control form-control-sm" min="0"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- SECTION D: FACTEURS D'EXPOSITION -->
                    <div class="card shadow-sm mb-4" style="border-left-color: #fd7e14 !important;">
                        <div class="card-header bg-warning text-dark">
                            <h5 class="mb-0"><i class="bi bi-lightbulb"></i> D. MOTIVATIONS</h5>
                        </div>
                        <div class="card-body">
                            <!-- Q21 -->
                            <div class="mb-4">
                                <p><span class="q-number">Q21.</span> Qu'est-ce qui t'a emmené à fumer ? (plusieurs réponses possibles)</p>
                                <div class="row g-2">
                                    <div class="col-md-4 col-6"><label>Curiosité</label><input type="number" name="motivation_curiosite" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-4 col-6"><label>Ami(e)s</label><input type="number" name="motivation_ami" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-4 col-6"><label>Famille</label><input type="number" name="motivation_famille" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-4 col-6"><label>Stress</label><input type="number" name="motifation_stress" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-4 col-6"><label>Mode / Image</label><input type="number" name="motivation_mode" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-4 col-6"><label>Publicité</label><input type="number" name="motivation_pub" class="form-control form-control-sm" min="0"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- SECTION E: ACCÈS AUX PRODUITS -->
                    <div class="card shadow-sm mb-4" style="border-left-color: #20c997 !important;">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="bi bi-shop"></i> E. ACCÈS AUX PRODUITS</h5>
                        </div>
                        <div class="card-body">
                            <!-- Q22 -->
                            <div class="mb-4">
                                <p><span class="q-number">Q22.</span> Au cours des 30 derniers jours, quelqu'un a-t-il refusé de te vendre des cigarettes à cause de ton âge ?</p>
                                <div class="row g-2">
                                    <div class="col-md-3 col-4"><label>Oui</label><input type="number" name="achat_refuse_age_oui" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-3 col-4"><label>Non</label><input type="number" name="achat_refuse_age_non" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-3 col-4"><label>N'a pas tenté</label><input type="number" name="achat_refuse_age_tente_pas" class="form-control form-control-sm" min="0"></div>
                                </div>
                            </div>
                            
                            <!-- Q23 -->
                            <div class="mb-4">
                                <p><span class="q-number">Q23.</span> La dernière fois que tu as acheté des cigarettes, sous quelle forme les as-tu achetées ?</p>
                                <div class="row g-2">
                                    <div class="col-12 col-md-4"><label>À l'unité</label><input type="number" name="achat_unite_oui" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 col-md-4"><label>En paquet</label><input type="number" name="achat_paquet_oui" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 col-md-4"><label>Autre</label><input type="number" name="achat_autre_oui" class="form-control form-control-sm" min="0"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- SECTION F: MESSAGES ET PRÉVENTION -->
                    <div class="card shadow-sm mb-4" style="border-left-color: #6f42c1 !important;">
                        <div class="card-header" style="background-color: #6f42c1; color: white;">
                            <h5 class="mb-0"><i class="bi bi-megaphone"></i> F. MESSAGES ET PRÉVENTION</h5>
                        </div>
                        <div class="card-body">
                            <!-- Q24 -->
                            <div class="mb-3">
                                <p><span class="q-number">Q24.</span> Au cours des 30 derniers jours, as-tu vu ou entendu des messages anti-tabac ?</p>
                                <div class="row">
                                    <div class="col-12 col-md-4"><label>Oui</label><input type="number" name="message_antitabac_oui" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 col-md-4"><label>Non</label><input type="number" name="message_antitabac_non" class="form-control form-control-sm" min="0"></div>
                                </div>
                            </div>
                            
                            <!-- Q25 -->
                            <div class="mb-3">
                                <p><span class="q-number">Q25.</span> Au cours des 30 derniers jours, les mises en garde sur les paquets t'ont-elles incité à ne pas fumer ?</p>
                                <div class="row">
                                    <div class="col-12 col-md-3"><label>Oui</label><input type="number" name="mise_garde_incitation_oui" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 col-md-3"><label>Non</label><input type="number" name="mise_garde_incitation_non" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 col-md-3"><label>Ne sait pas</label><input type="number" name="mise_garde_incitation_ns" class="form-control form-control-sm" min="0"></div>
                                </div>
                            </div>
                            
                            <!-- Q26 -->
                            <div class="mb-3">
                                <p><span class="q-number">Q26.</span> Au cours des 12 derniers mois, as-tu reçu un enseignement sur le danger du tabagisme ?</p>
                                <div class="row">
                                    <div class="col-12 col-md-4"><label>Oui</label><input type="number" name="enseignement_danger_oui" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 col-md-4"><label>Non</label><input type="number" name="enseignement_danger_non" class="form-control form-control-sm" min="0"></div>
                                </div>
                            </div>
                            
                            <!-- Q27 -->
                            <div class="mb-3">
                                <p><span class="q-number">Q27.</span> Au cours des 30 derniers jours, as-tu vu de la publicité pour le tabac dans les points de vente ?</p>
                                <div class="row">
                                    <div class="col-12 col-md-4"><label>Oui</label><input type="number" name="pub_point_vente_oui" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 col-md-4"><label>Non</label><input type="number" name="pub_point_vente_non" class="form-control form-control-sm" min="0"></div>
                                </div>
                            </div>
                            
                            <!-- Q28 -->
                            <div class="mb-3">
                                <p><span class="q-number">Q28.</span> Un représentant d'une société de tabac t'a-t-il offert gratuitement un produit du tabac ?</p>
                                <div class="row">
                                    <div class="col-12 col-md-4"><label>Oui</label><input type="number" name="offre_gratuite_oui" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 col-md-4"><label>Non</label><input type="number" name="offre_gratuite_non" class="form-control form-control-sm" min="0"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- SECTION G: CIGARETTE ÉLECTRONIQUE -->
                    <div class="card shadow-sm mb-4" style="border-left-color: #0dcaf0 !important;">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="bi bi-plug"></i> G. CIGARETTE ÉLECTRONIQUE ET CHICHA</h5>
                        </div>
                        <div class="card-body">
                            <!-- Q29 -->
                            <div class="mb-3">
                                <p><span class="q-number">Q29.</span> As-tu déjà entendu parler de cigarette électronique ?</p>
                                <div class="row">
                                    <div class="col-12 col-md-4"><label>Oui</label><input type="number" name="vape_connaissance_oui" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 col-md-4"><label>Non</label><input type="number" name="vape_connaissance_non" class="form-control form-control-sm" min="0"></div>
                                </div>
                            </div>
                            
                            <!-- Q30 -->
                            <div class="mb-3">
                                <p><span class="q-number">Q30.</span> Si oui, laquelle as-tu déjà utilisée ?</p>
                                <div class="row g-2">
                                    <div class="col-12 col-md-4"><label>Cigarette électronique</label><input type="number" name="vape_type_cigarette" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 col-md-4"><label>Chicha électronique</label><input type="number" name="vape_type_shisha" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 col-md-4"><label>Autre</label><input type="number" name="vape_type_autre" class="form-control form-control-sm" min="0"></div>
                                </div>
                            </div>
                            
                            <!-- Q31 -->
                            <div class="mb-3">
                                <p><span class="q-number">Q31.</span> As-tu déjà utilisé la chicha (narghilé) ?</p>
                                <div class="row">
                                    <div class="col-12 col-md-4"><label>Oui</label><input type="number" name="chicha_deja_utilise_oui" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 col-md-4"><label>Non</label><input type="number" name="chicha_deja_utilise_non" class="form-control form-control-sm" min="0"></div>
                                </div>
                            </div>
                            
                            <!-- Q32 -->
                            <div class="mb-3">
                                <p><span class="q-number">Q32.</span> Laquelle des affirmations décrit le mieux ton utilisation de la cigarette électronique ?</p>
                                <div class="row g-2">
                                    <div class="col-md-4 col-6"><label>Jamais</label><input type="number" name="vape_frequence_jamais" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-4 col-6"><label>Rarement</label><input type="number" name="vape_frequence_rarement" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-4 col-6"><label>1x/mois</label><input type="number" name="vape_frequence_mois" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-4 col-6"><label>1x/semaine</label><input type="number" name="vape_frequence_semaine" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-md-4 col-6"><label>Quotidien</label><input type="number" name="vape_frequence_quotidien" class="form-control form-control-sm" min="0"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- SECTION H: AUTRES SUBSTANCES -->
                    <div class="card shadow-sm mb-4" style="border-left-color: #dc3545 !important;">
                        <div class="card-header bg-danger text-white">
                            <h5 class="mb-0"><i class="bi bi-exclamation-triangle"></i> H. AUTRES SUBSTANCES</h5>
                        </div>
                        <div class="card-body">
                            <!-- Q33 -->
                            <div class="mb-3">
                                <p><span class="q-number">Q33.</span> Avez-vous déjà consommé une substance hallucinogène ?</p>
                                <div class="row">
                                    <div class="col-12 col-md-3"><label>Oui</label><input type="number" name="hallucinogene_oui" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 col-md-3"><label>Non</label><input type="number" name="hallucinogene_non" class="form-control form-control-sm" min="0"></div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <p class="text-muted">Si oui, laquelle ?</p>
                                <div class="row g-2">
                                    <div class="col-12 col-md-4"><label>Cannabis</label><input type="number" name="hallucinogene_type_cannabis" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 col-md-4"><label>LSD/autre</label><input type="number" name="hallucinogene_type_lsd" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 col-md-4"><label>Autre</label><input type="number" name="hallucinogene_type_autre" class="form-control form-control-sm" min="0"></div>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <!-- Kobolo / Tramadol -->
                            <div class="mb-3">
                                <p><strong>Kobolo / Tramadol (substances spécifiques au contexte)</strong></p>
                                <div class="row">
                                    <div class="col-12 col-md-4"><label>Oui</label><input type="number" name="kobolo_tramadol_oui" class="form-control form-control-sm" min="0"></div>
                                    <div class="col-12 col-md-4"><label>Non</label><input type="number" name="kobolo_tramadol_non" class="form-control form-control-sm" min="0"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- MÉTHODOLOGIE -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="bi bi-clipboard-check"></i> MÉTHODOLOGIE</h6>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-12 col-md-3">
                                    <label>Type questionnaire</label>
                                    <select name="questionnaire_type" class="form-select">
                                        <option value="papier">Papier</option>
                                        <option value="electronique">Électronique</option>
                                        <option value="mixte">Mixte</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label>Questionnaires distribués</label>
                                    <input type="number" name="nb_questionnaires_distribues" id="q_distrib" class="form-control" min="0">
                                </div>
                                <div class="col-12 col-md-3">
                                    <label>Questionnaires récupérés</label>
                                    <input type="number" name="nb_questionnaires_recuperes" id="q_recup" class="form-control" min="0">
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="text-muted">Taux réponse (%)</label>
                                    <input type="text" id="taux_reponse_calc" class="form-control" readonly>
                                </div>
                            </div>
                            <div class="mt-3">
                                <label>Observations méthodologiques</label>
                                <textarea name="observations_methodologie" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end mb-5">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-check-lg"></i> Enregistrer l'enquête
                        </button>
                        <a href="<?= url('pages/enquetes/liste.php') ?>" class="btn btn-outline-secondary btn-lg">Annuler</a>
                    </div>
                    
                </form>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Chargement dynamique des établissements
    document.getElementById('campagne_id').addEventListener('change', function() {
        const campagneId = this.value;
        const etabSelect = document.getElementById('etablissement_id');
        
        if (!campagneId) {
            etabSelect.innerHTML = '<option value="">Choisir d\'abord une campagne</option>';
            etabSelect.disabled = true;
            return;
        }
        
        fetch('<?= APP_URL ?>/api/etablissements-campagne.php?campagne_id=' + campagneId)
            .then(r => r.json())
            .then(data => {
                etabSelect.innerHTML = '<option value="">Sélectionner...</option>';
                data.forEach(e => {
                    const opt = document.createElement('option');
                    opt.value = e.campagne_etablissement_id;
                    opt.textContent = e.nom + ' (' + e.code + ')';
                    etabSelect.appendChild(opt);
                });
                etabSelect.disabled = false;
            });
    });
    
    // Calcul auto des totaux
    function calculerTotaux() {
        const garcons = parseInt(document.getElementById('nb_garcons').value) || 0;
        const filles = parseInt(document.getElementById('nb_filles').value) || 0;
        document.getElementById('total_genre').value = (garcons + filles) + ' / ' + (document.getElementById('effectif_enquete').value || 0);
        
        // Taux de réponse
        const distrib = parseInt(document.getElementById('q_distrib').value) || 0;
        const recup = parseInt(document.getElementById('q_recup').value) || 0;
        if (distrib > 0) {
            document.getElementById('taux_reponse_calc').value = ((recup / distrib) * 100).toFixed(1) + '%';
        }
    }
    
    document.querySelectorAll('.demographic-input, #effectif_enquete, #q_distrib, #q_recup').forEach(input => {
        input.addEventListener('input', calculerTotaux);
    });
    </script>
</body>
</html>
