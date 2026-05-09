<?php
/**
 * Saisie rapide GYTS - Formulaire simplifié
 * Page dédiée pour saisie rapide, options avancées repliables
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();

global $pdo;
$utilisateur = getUtilisateurConnecte();

$erreurs = [];

// Récupérer les campagnes
if (aRoleParmi(['admin_national', 'agent_recenseur'])) {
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

$annee = date('Y');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $campagne_etablissement_id = (int)($_POST['campagne_etablissement_id'] ?? 0);
    $date_enquete = $_POST['date_enquete'] ?? date('Y-m-d');
    $annee = (int)date('Y', strtotime($date_enquete));
    $effectif_enquete = (int)($_POST['effectif_enquete'] ?? 0);
    
    if ($campagne_etablissement_id === 0) $erreurs[] = "L'établissement est obligatoire";
    if (empty($date_enquete)) $erreurs[] = "La date est obligatoire";
    if ($effectif_enquete === 0) $erreurs[] = "L'effectif enquêté est obligatoire";
    
    // Validation des totaux
    $total_q11 = (int)($_POST['tabac_deja_essaye_oui'] ?? 0) + (int)($_POST['tabac_deja_essaye_non'] ?? 0);
    if ($total_q11 !== $effectif_enquete && $total_q11 > 0) {
        $erreurs[] = "Le total Q11 ($total_q11) ne correspond pas à l'effectif enquêté ($effectif_enquete)";
    }
    
    if (empty($erreurs)) {
        $code = genererCodeEnquete($pdo, $annee);
        
        // Champs de base
        $champs_base = [
            'code', 'campagne_etablissement_id', 'date_enquete', 'effectif_enquete', 
            'zone', 'localite', 'classe', 'saisi_par'
        ];
        
        // Champs optionnels si remplis
        $champs_optionnels = [
            'effectif_total_population', 'nb_garcons', 'nb_filles',
            'nb_moins_13', 'nb_13_15', 'nb_16_18', 'nb_plus_18',
            'nb_seconde', 'nb_premiere', 'nb_terminale',
            'type_echantillonnage', 'nb_questionnaires_distribues', 'nb_questionnaires_recuperes'
        ];
        
        // Champs GYTS
        $champs_gyts = [
            'tabac_deja_essaye_oui', 'tabac_deja_essaye_non',
            'tabac_age_initiation_7_9', 'tabac_age_initiation_10_11', 'tabac_age_initiation_12_13', 
            'tabac_age_initiation_14_plus', 'tabac_age_initiation_ns',
            'tabac_jours_30_0', 'tabac_jours_30_1_2', 'tabac_jours_30_3_5', 'tabac_jours_30_6_9', 
            'tabac_jours_30_10_19', 'tabac_jours_30_20_29', 'tabac_jours_30_30',
            'tabac_cigarettes_jour_0', 'tabac_cigarettes_jour_1', 'tabac_cigarettes_jour_2_5', 
            'tabac_cigarettes_jour_6_10', 'tabac_cigarettes_jour_plus_10',
            'tabac_sans_fumee_oui', 'tabac_sans_fumee_non',
            'sevrage_essaye_oui', 'sevrage_essaye_non',
            'sevrage_aide_recue_oui', 'sevrage_aide_recue_non',
            'passif_maison_0', 'passif_maison_1_2', 'passif_maison_3_6', 'passif_maison_7',
            'passif_public_0', 'passif_public_1_2', 'passif_public_3_6', 'passif_public_7',
            'ecole_vu_fumer_oui', 'ecole_vu_fumer_non',
            'motivation_curiosite', 'motivation_ami', 'motivation_famille', 'motifation_stress', 
            'motivation_mode', 'motivation_pub',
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
            'vape_frequence_jamais', 'vape_frequence_rarement', 'vape_frequence_mois', 
            'vape_frequence_semaine', 'vape_frequence_quotidien',
            'hallucinogene_oui', 'hallucinogene_non',
            'hallucinogene_type_cannabis', 'hallucinogene_type_lsd', 'hallucinogene_type_autre',
            'kobolo_tramadol_oui', 'kobolo_tramadol_non'
        ];
        
        $all_champs = array_merge($champs_base, $champs_optionnels, $champs_gyts);
        $colonnes = implode(', ', $all_champs);
        $placeholders = implode(', ', array_fill(0, count($all_champs), '?'));
        
        $valeurs = [];
        foreach ($all_champs as $champ) {
            if ($champ === 'code') $valeurs[] = $code;
            elseif ($champ === 'saisi_par') $valeurs[] = getUtilisateurId();
            else $valeurs[] = is_numeric($_POST[$champ] ?? '') ? (int)$_POST[$champ] : ($_POST[$champ] ?? '');
        }
        
        $sql = "INSERT INTO enquetes ($colonnes) VALUES ($placeholders)";
        $stmt = $pdo->prepare($sql);
        
        if ($stmt->execute($valeurs)) {
            $enquete_id = $pdo->lastInsertId();
            $pdo->prepare("UPDATE campagne_etablissements SET statut = 'complete' WHERE id = ?")
                ->execute([$campagne_etablissement_id]);
            logAction('enquete_creee', $enquete_id, 'enquete', ['code' => $code]);
            setFlashMessage("Enquête $code créée avec succès !", 'success');
            rediriger('pages/enquetes/detail-gyts.php?id=' . $enquete_id);
        } else {
            $erreurs[] = "Erreur lors de la création";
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
    <title>Saisie rapide - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
    <style>
        .saisie-rapide { max-width: 900px; margin: 0 auto; }
        .q-card { 
            background: #fff; 
            border-radius: 8px; 
            padding: 1rem; 
            margin-bottom: 0.75rem;
            border: 1px solid #e9ecef;
            transition: all 0.2s;
        }
        .q-card:hover { border-color: #0d6efd; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .q-num { 
            background: #0d6efd; 
            color: white; 
            padding: 0.2rem 0.5rem; 
            border-radius: 4px; 
            font-size: 0.8rem;
            font-weight: bold;
        }
        .counter-btn {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: none;
            background: #e9ecef;
            font-weight: bold;
            transition: all 0.2s;
        }
        .counter-btn:hover { background: #dee2e6; }
        .counter-btn:active { transform: scale(0.95); }
        .counter-input {
            width: 60px;
            text-align: center;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-weight: bold;
            font-size: 1.1rem;
        }
        .counter-input:focus { border-color: #0d6efd; outline: none; }
        .option-group { display: flex; gap: 1rem; flex-wrap: wrap; }
        .option-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .section-badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
        }
        .options-avancees {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 1rem;
        }
        .sticky-total {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: white;
            padding: 1rem 1.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            z-index: 1000;
        }
        @media (max-width: 768px) {
            .sticky-total { left: 10px; right: 10px; bottom: 10px; }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
            
            <main class="col-12 col-md px-md-4 py-4">
                <div class="saisie-rapide">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h4><i class="bi bi-lightning-charge text-warning"></i> Saisie rapide GYTS</h4>
                            <small class="text-muted">Formulaire simplifié - Saisissez les totaux par réponse</small>
                        </div>
                        <a href="<?= url('pages/enquetes/index.php') ?>" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-arrow-left"></i> Retour
                        </a>
                    </div>
                    
                    <?php if ($flash): ?>
                    <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
                        <?= $flash['text'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($erreurs)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0"><?php foreach ($erreurs as $e): ?><li><?= $e ?></li><?php endforeach; ?></ul>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Aide contextuelle -->
                    <div class="alert alert-light border shadow-sm mb-3 py-2">
                        <div class="d-flex align-items-start gap-2">
                            <i class="bi bi-lightbulb-fill text-warning fs-5 flex-shrink-0 mt-1"></i>
                            <div class="small">
                                <strong>Mode saisie rapide GYTS</strong> — Ce formulaire est conçu pour saisir les <strong>totaux agrégés</strong> par classe ou groupe d'élèves (pas élève par élève).
                                Remplissez le nombre d'élèves ayant répondu « Oui » à chaque question.
                                <a href="#" data-bs-toggle="collapse" data-bs-target="#aideRapide" class="ms-1 text-primary text-decoration-none">En savoir plus ▾</a>
                            </div>
                            <button type="button" class="btn-close btn-sm ms-auto flex-shrink-0" data-bs-dismiss="alert"></button>
                        </div>
                        <div class="collapse mt-2 small" id="aideRapide">
                            <ul class="mb-0 ps-4">
                                <li>Renseignez l'<strong>effectif total</strong> de l'enquête (nombre total d'élèves enquêtés)</li>
                                <li>Pour chaque question, indiquez le <strong>nombre d'élèves</strong> ayant coché la réponse concernée</li>
                                <li>Les totaux ne peuvent pas dépasser l'effectif total — une validation automatique vous alertera</li>
                                <li>Les sections <strong>VAPE, Drogues</strong> sont facultatives si non applicable</li>
                                <li>Pour une saisie individuelle élève par élève, utilisez plutôt le <a href="<?= url('pages/enquetes/questionnaire-tabac.php') ?>">Questionnaire tabac complet</a></li>
                            </ul>
                        </div>
                    </div>

                    <form method="POST" id="saisieForm">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        
                        <!-- INFO ESSENTIELLES -->
                        <div class="card mb-3 border-primary">
                            <div class="card-header bg-primary text-white py-2">
                                <i class="bi bi-info-circle"></i> Informations essentielles
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small">Campagne <span class="text-danger">*</span></label>
                                        <select name="campagne_id" id="campagne_id" class="form-select form-select-sm" required>
                                            <option value="">Choisir...</option>
                                            <?php foreach ($campagnes as $c): ?>
                                            <option value="<?= $c['id'] ?>"><?= nettoyer($c['titre']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small">Établissement <span class="text-danger">*</span></label>
                                        <select name="campagne_etablissement_id" id="etablissement_id" class="form-select form-select-sm" required disabled>
                                            <option value="">Choisir d'abord une campagne</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label small">Date <span class="text-danger">*</span></label>
                                        <input type="date" name="date_enquete" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label small">Effectif enquêté <span class="text-danger">*</span></label>
                                        <input type="number" name="effectif_enquete" id="effectif_enquete" class="form-control form-control-sm" min="1" required placeholder="Nombre total">
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label small">Zone</label>
                                        <select name="zone" class="form-select form-select-sm">
                                            <option value="urbaine">Urbaine</option>
                                            <option value="rurale">Rurale</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- OPTIONS AVANCÉES (replié) -->
                        <div class="mb-3">
                            <button type="button" class="btn btn-outline-secondary btn-sm w-100" data-bs-toggle="collapse" data-bs-target="#optionsAvancees">
                                <i class="bi bi-gear"></i> Options avancées (effectifs détaillés, méthodologie...)
                            </button>
                            <div class="collapse mt-2" id="optionsAvancees">
                                <div class="options-avancees">
                                    <div class="row g-2">
                                        <div class="col-12 col-md-3">
                                            <label class="form-label small">Localité</label>
                                            <input type="text" name="localite" class="form-control form-control-sm" placeholder="Ville/Quartier">
                                        </div>
                                        <div class="col-12 col-md-3">
                                            <label class="form-label small">Classe</label>
                                            <select name="classe" class="form-select form-select-sm">
                                                <option value="">Toutes</option>
                                                <option value="2nde">Seconde</option>
                                                <option value="1ere">Première</option>
                                                <option value="terminale">Terminale</option>
                                            </select>
                                        </div>
                                        <div class="col-12 col-md-3">
                                            <label class="form-label small">Échantillon</label>
                                            <select name="type_echantillonnage" class="form-select form-select-sm">
                                                <option value="aleatoire_simple">Aléatoire</option>
                                                <option value="censure">Censuré</option>
                                            </select>
                                        </div>
                                        <div class="col-12 col-md-3">
                                            <label class="form-label small">Effectif population</label>
                                            <input type="number" name="effectif_total_population" class="form-control form-control-sm" min="0" placeholder="Total">
                                        </div>
                                    </div>
                                    
                                    <hr class="my-3">
                                    
                                    <div class="row g-2">
                                        <div class="col-6"><label class="small">Garçons</label><input type="number" name="nb_garcons" class="form-control form-control-sm" min="0"></div>
                                        <div class="col-6"><label class="small">Filles</label><input type="number" name="nb_filles" class="form-control form-control-sm" min="0"></div>
                                        <div class="col-3"><label class="small">< 13 ans</label><input type="number" name="nb_moins_13" class="form-control form-control-sm" min="0"></div>
                                        <div class="col-3"><label class="small">13-15</label><input type="number" name="nb_13_15" class="form-control form-control-sm" min="0"></div>
                                        <div class="col-3"><label class="small">16-18</label><input type="number" name="nb_16_18" class="form-control form-control-sm" min="0"></div>
                                        <div class="col-3"><label class="small">> 18</label><input type="number" name="nb_plus_18" class="form-control form-control-sm" min="0"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- SECTION TABAC -->
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <span class="section-badge bg-danger text-white"><i class="bi bi-cigarette"></i> TABAC</span>
                            <small class="text-muted">Questions 11-17</small>
                        </div>
                        
                        <!-- Q11 -->
                        <div class="q-card">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span><span class="q-num">Q11</span> <span class="ms-2">As-tu déjà fumé ou essayé de fumer ?</span></span>
                            </div>
                            <div class="option-group">
                                <div class="option-item">
                                    <button type="button" class="counter-btn" onclick="adjust('tabac_deja_essaye_oui', -1)">-</button>
                                    <input type="number" name="tabac_deja_essaye_oui" id="tabac_deja_essaye_oui" class="counter-input" min="0" value="0" onchange="updateTotal()">
                                    <button type="button" class="counter-btn" onclick="adjust('tabac_deja_essaye_oui', 1)">+</button>
                                    <label class="small">Oui</label>
                                </div>
                                <div class="option-item">
                                    <button type="button" class="counter-btn" onclick="adjust('tabac_deja_essaye_non', -1)">-</button>
                                    <input type="number" name="tabac_deja_essaye_non" id="tabac_deja_essaye_non" class="counter-input" min="0" value="0" onchange="updateTotal()">
                                    <button type="button" class="counter-btn" onclick="adjust('tabac_deja_essaye_non', 1)">+</button>
                                    <label class="small">Non</label>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Q12 -->
                        <div class="q-card">
                            <div class="mb-2"><span class="q-num">Q12</span> <span class="ms-2">Âge à la première cigarette</span></div>
                            <div class="row g-2">
                                <?php foreach ([
                                    'tabac_age_initiation_7_9' => '7-9 ans',
                                    'tabac_age_initiation_10_11' => '10-11',
                                    'tabac_age_initiation_12_13' => '12-13',
                                    'tabac_age_initiation_14_plus' => '14+',
                                    'tabac_age_initiation_ns' => 'NSP'
                                ] as $champ => $label): ?>
                                <div class="col">
                                    <div class="text-center">
                                        <label class="small d-block mb-1"><?= $label ?></label>
                                        <div class="d-flex align-items-center justify-content-center gap-1">
                                            <button type="button" class="counter-btn" style="width:28px;height:28px;" onclick="adjust('<?= $champ ?>', -1)">-</button>
                                            <input type="number" name="<?= $champ ?>" id="<?= $champ ?>" class="counter-input" style="width:45px;font-size:0.9rem;" min="0" value="0">
                                            <button type="button" class="counter-btn" style="width:28px;height:28px;" onclick="adjust('<?= $champ ?>', 1)">+</button>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Q13 -->
                        <div class="q-card">
                            <div class="mb-2"><span class="q-num">Q13</span> <span class="ms-2">Jours fumés (30 derniers jours)</span></div>
                            <div class="row g-2">
                                <?php foreach ([
                                    'tabac_jours_30_0' => '0 j',
                                    'tabac_jours_30_1_2' => '1-2',
                                    'tabac_jours_30_3_5' => '3-5',
                                    'tabac_jours_30_6_9' => '6-9',
                                    'tabac_jours_30_10_19' => '10-19',
                                    'tabac_jours_30_20_29' => '20-29',
                                    'tabac_jours_30_30' => '30 j'
                                ] as $champ => $label): ?>
                                <div class="col">
                                    <div class="text-center">
                                        <label class="small d-block mb-1"><?= $label ?></label>
                                        <div class="d-flex align-items-center justify-content-center gap-1">
                                            <button type="button" class="counter-btn" style="width:28px;height:28px;" onclick="adjust('<?= $champ ?>', -1)">-</button>
                                            <input type="number" name="<?= $champ ?>" id="<?= $champ ?>" class="counter-input" style="width:45px;font-size:0.9rem;" min="0" value="0">
                                            <button type="button" class="counter-btn" style="width:28px;height:28px;" onclick="adjust('<?= $champ ?>', 1)">+</button>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Q14 -->
                        <div class="q-card">
                            <div class="mb-2"><span class="q-num">Q14</span> <span class="ms-2">Cigarettes/jour</span></div>
                            <div class="row g-2">
                                <?php foreach ([
                                    'tabac_cigarettes_jour_0' => '0',
                                    'tabac_cigarettes_jour_1' => '1',
                                    'tabac_cigarettes_jour_2_5' => '2-5',
                                    'tabac_cigarettes_jour_6_10' => '6-10',
                                    'tabac_cigarettes_jour_plus_10' => '>10'
                                ] as $champ => $label): ?>
                                <div class="col">
                                    <div class="text-center">
                                        <label class="small d-block mb-1"><?= $label ?></label>
                                        <div class="d-flex align-items-center justify-content-center gap-1">
                                            <button type="button" class="counter-btn" style="width:28px;height:28px;" onclick="adjust('<?= $champ ?>', -1)">-</button>
                                            <input type="number" name="<?= $champ ?>" id="<?= $champ ?>" class="counter-input" style="width:45px;font-size:0.9rem;" min="0" value="0">
                                            <button type="button" class="counter-btn" style="width:28px;height:28px;" onclick="adjust('<?= $champ ?>', 1)">+</button>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Q15-17 binaires -->
                        <?php foreach ([
                            ['num' => 'Q15', 'text' => 'Produits sans fumée (30j)', 'oui' => 'tabac_sans_fumee_oui', 'non' => 'tabac_sans_fumee_non'],
                            ['num' => 'Q16', 'text' => 'Essayé arrêter (12 mois)', 'oui' => 'sevrage_essaye_oui', 'non' => 'sevrage_essaye_non'],
                            ['num' => 'Q17', 'text' => 'Aide reçue pour arrêter', 'oui' => 'sevrage_aide_recue_oui', 'non' => 'sevrage_aide_recue_non']
                        ] as $q): ?>
                        <div class="q-card">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><span class="q-num"><?= $q['num'] ?></span> <span class="ms-2"><?= $q['text'] ?></span></span>
                                <div class="d-flex gap-3">
                                    <div class="d-flex align-items-center gap-1">
                                        <button type="button" class="counter-btn" onclick="adjust('<?= $q['oui'] ?>', -1)">-</button>
                                        <input type="number" name="<?= $q['oui'] ?>" id="<?= $q['oui'] ?>" class="counter-input" min="0" value="0">
                                        <button type="button" class="counter-btn" onclick="adjust('<?= $q['oui'] ?>', 1)">+</button>
                                        <span class="small">Oui</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-1">
                                        <button type="button" class="counter-btn" onclick="adjust('<?= $q['non'] ?>', -1)">-</button>
                                        <input type="number" name="<?= $q['non'] ?>" id="<?= $q['non'] ?>" class="counter-input" min="0" value="0">
                                        <button type="button" class="counter-btn" onclick="adjust('<?= $q['non'] ?>', 1)">+</button>
                                        <span class="small">Non</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <!-- SECTION PASSIF -->
                        <div class="d-flex align-items-center gap-2 mb-3 mt-4">
                            <span class="section-badge bg-warning text-dark"><i class="bi bi-wind"></i> PASSIF</span>
                            <small class="text-muted">Questions 18-20</small>
                        </div>
                        
                        <?php foreach ([
                            ['num' => 'Q18', 'text' => 'Tabagisme passif à la maison (7j)', 'prefix' => 'passif_maison'],
                            ['num' => 'Q19', 'text' => 'Tabagisme passif lieux publics (7j)', 'prefix' => 'passif_public']
                        ] as $q): ?>
                        <div class="q-card">
                            <div class="mb-2"><span class="q-num"><?= $q['num'] ?></span> <span class="ms-2"><?= $q['text'] ?></span></div>
                            <div class="row g-2">
                                <?php foreach (['_0' => '0j', '_1_2' => '1-2j', '_3_6' => '3-6j', '_7' => '7j'] as $suffix => $label): ?>
                                <div class="col-3">
                                    <div class="text-center">
                                        <label class="small d-block mb-1"><?= $label ?></label>
                                        <div class="d-flex align-items-center justify-content-center gap-1">
                                            <button type="button" class="counter-btn" style="width:28px;height:28px;" onclick="adjust('<?= $q['prefix'].$suffix ?>', -1)">-</button>
                                            <input type="number" name="<?= $q['prefix'].$suffix ?>" id="<?= $q['prefix'].$suffix ?>" class="counter-input" style="width:45px;font-size:0.9rem;" min="0" value="0">
                                            <button type="button" class="counter-btn" style="width:28px;height:28px;" onclick="adjust('<?= $q['prefix'].$suffix ?>', 1)">+</button>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <!-- Q20 -->
                        <div class="q-card">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><span class="q-num">Q20</span> <span class="ms-2">Vu fumer à l'école (30j)</span></span>
                                <div class="d-flex gap-3">
                                    <div class="d-flex align-items-center gap-1">
                                        <button type="button" class="counter-btn" onclick="adjust('ecole_vu_fumer_oui', -1)">-</button>
                                        <input type="number" name="ecole_vu_fumer_oui" id="ecole_vu_fumer_oui" class="counter-input" min="0" value="0">
                                        <button type="button" class="counter-btn" onclick="adjust('ecole_vu_fumer_oui', 1)">+</button>
                                        <span class="small">Oui</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-1">
                                        <button type="button" class="counter-btn" onclick="adjust('ecole_vu_fumer_non', -1)">-</button>
                                        <input type="number" name="ecole_vu_fumer_non" id="ecole_vu_fumer_non" class="counter-input" min="0" value="0">
                                        <button type="button" class="counter-btn" onclick="adjust('ecole_vu_fumer_non', 1)">+</button>
                                        <span class="small">Non</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- SECTION MOTIVATIONS -->
                        <div class="d-flex align-items-center gap-2 mb-3 mt-4">
                            <span class="section-badge bg-info text-white"><i class="bi bi-heart"></i> MOTIVATIONS</span>
                            <small class="text-muted">Questions 21-23</small>
                        </div>
                        
                        <!-- Q21 Checkbox -->
                        <div class="q-card">
                            <div class="mb-2"><span class="q-num">Q21</span> <span class="ms-2">Motivations (plusieurs réponses possibles)</span></div>
                            <div class="row g-2">
                                <?php foreach ([
                                    'motivation_curiosite' => 'Curiosité',
                                    'motivation_ami' => 'Amis',
                                    'motivation_famille' => 'Famille',
                                    'motifation_stress' => 'Stress',
                                    'motivation_mode' => 'Mode',
                                    'motivation_pub' => 'Pub'
                                ] as $champ => $label): ?>
                                <div class="col-md-4 col-6">
                                    <div class="form-check border rounded p-2">
                                        <input class="form-check-input" type="checkbox" id="check_<?= $champ ?>" onchange="toggleOption('<?= $champ ?>')">
                                        <label class="form-check-label small" for="check_<?= $champ ?>"><?= $label ?></label>
                                        <div class="mt-1" id="input_<?= $champ ?>" style="opacity:0.5">
                                            <div class="d-flex align-items-center gap-1">
                                                <button type="button" class="counter-btn" style="width:24px;height:24px;font-size:0.7rem;" onclick="adjust('<?= $champ ?>', -1)" disabled>-</button>
                                                <input type="number" name="<?= $champ ?>" id="<?= $champ ?>" class="counter-input" style="width:40px;font-size:0.8rem;" min="0" value="0" readonly>
                                                <button type="button" class="counter-btn" style="width:24px;height:24px;font-size:0.7rem;" onclick="adjust('<?= $champ ?>', 1)" disabled>+</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Q22 -->
                        <div class="q-card">
                            <div class="mb-2"><span class="q-num">Q22</span> <span class="ms-2">Refus achat à cause de l'âge</span></div>
                            <div class="row g-2">
                                <?php foreach ([
                                    'achat_refuse_age_oui' => 'Oui',
                                    'achat_refuse_age_non' => 'Non',
                                    'achat_refuse_age_tente_pas' => 'Jamais tenté'
                                ] as $champ => $label): ?>
                                <div class="col-4">
                                    <div class="text-center">
                                        <label class="small d-block mb-1"><?= $label ?></label>
                                        <div class="d-flex align-items-center justify-content-center gap-1">
                                            <button type="button" class="counter-btn" style="width:28px;height:28px;" onclick="adjust('<?= $champ ?>', -1)">-</button>
                                            <input type="number" name="<?= $champ ?>" id="<?= $champ ?>" class="counter-input" style="width:45px;font-size:0.9rem;" min="0" value="0">
                                            <button type="button" class="counter-btn" style="width:28px;height:28px;" onclick="adjust('<?= $champ ?>', 1)">+</button>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Q23 Checkbox -->
                        <div class="q-card">
                            <div class="mb-2"><span class="q-num">Q23</span> <span class="ms-2">Mode d'achat (plusieurs réponses)</span></div>
                            <div class="row g-2">
                                <?php foreach ([
                                    'achat_unite_oui' => 'À l\'unité',
                                    'achat_paquet_oui' => 'Par paquet',
                                    'achat_autre_oui' => 'Autre'
                                ] as $champ => $label): ?>
                                <div class="col-md-4 col-6">
                                    <div class="form-check border rounded p-2">
                                        <input class="form-check-input" type="checkbox" id="check_<?= $champ ?>" onchange="toggleOption('<?= $champ ?>')">
                                        <label class="form-check-label small" for="check_<?= $champ ?>"><?= $label ?></label>
                                        <div class="mt-1" id="input_<?= $champ ?>" style="opacity:0.5">
                                            <div class="d-flex align-items-center gap-1">
                                                <button type="button" class="counter-btn" style="width:24px;height:24px;font-size:0.7rem;" onclick="adjust('<?= $champ ?>', -1)" disabled>-</button>
                                                <input type="number" name="<?= $champ ?>" id="<?= $champ ?>" class="counter-input" style="width:40px;font-size:0.8rem;" min="0" value="0" readonly>
                                                <button type="button" class="counter-btn" style="width:24px;height:24px;font-size:0.7rem;" onclick="adjust('<?= $champ ?>', 1)" disabled>+</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- SECTION VAPE -->
                        <div class="d-flex align-items-center gap-2 mb-3 mt-4">
                            <span class="section-badge bg-secondary text-white"><i class="bi bi-cloud"></i> VAPE</span>
                            <small class="text-muted">Questions 29-32</small>
                        </div>
                        
                        <!-- Q29 -->
                        <div class="q-card">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><span class="q-num">Q29</span> <span class="ms-2">Connaît la vape</span></span>
                                <div class="d-flex gap-3">
                                    <div class="d-flex align-items-center gap-1">
                                        <button type="button" class="counter-btn" onclick="adjust('vape_connaissance_oui', -1)">-</button>
                                        <input type="number" name="vape_connaissance_oui" id="vape_connaissance_oui" class="counter-input" min="0" value="0">
                                        <button type="button" class="counter-btn" onclick="adjust('vape_connaissance_oui', 1)">+</button>
                                        <span class="small">Oui</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-1">
                                        <button type="button" class="counter-btn" onclick="adjust('vape_connaissance_non', -1)">-</button>
                                        <input type="number" name="vape_connaissance_non" id="vape_connaissance_non" class="counter-input" min="0" value="0">
                                        <button type="button" class="counter-btn" onclick="adjust('vape_connaissance_non', 1)">+</button>
                                        <span class="small">Non</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Q30 Checkbox -->
                        <div class="q-card">
                            <div class="mb-2"><span class="q-num">Q30</span> <span class="ms-2">Type de vape connu</span></div>
                            <div class="row g-2">
                                <?php foreach ([
                                    'vape_type_cigarette' => 'E-cigarette',
                                    'vape_type_shisha' => 'Chicha élec.',
                                    'vape_type_autre' => 'Autre'
                                ] as $champ => $label): ?>
                                <div class="col-md-4 col-6">
                                    <div class="form-check border rounded p-2">
                                        <input class="form-check-input" type="checkbox" id="check_<?= $champ ?>" onchange="toggleOption('<?= $champ ?>')">
                                        <label class="form-check-label small" for="check_<?= $champ ?>"><?= $label ?></label>
                                        <div class="mt-1" id="input_<?= $champ ?>" style="opacity:0.5">
                                            <div class="d-flex align-items-center gap-1">
                                                <button type="button" class="counter-btn" style="width:24px;height:24px;font-size:0.7rem;" onclick="adjust('<?= $champ ?>', -1)" disabled>-</button>
                                                <input type="number" name="<?= $champ ?>" id="<?= $champ ?>" class="counter-input" style="width:40px;font-size:0.8rem;" min="0" value="0" readonly>
                                                <button type="button" class="counter-btn" style="width:24px;height:24px;font-size:0.7rem;" onclick="adjust('<?= $champ ?>', 1)" disabled>+</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Q31 -->
                        <div class="q-card">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><span class="q-num">Q31</span> <span class="ms-2">Déjà utilisé chicha</span></span>
                                <div class="d-flex gap-3">
                                    <div class="d-flex align-items-center gap-1">
                                        <button type="button" class="counter-btn" onclick="adjust('chicha_deja_utilise_oui', -1)">-</button>
                                        <input type="number" name="chicha_deja_utilise_oui" id="chicha_deja_utilise_oui" class="counter-input" min="0" value="0">
                                        <button type="button" class="counter-btn" onclick="adjust('chicha_deja_utilise_oui', 1)">+</button>
                                        <span class="small">Oui</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-1">
                                        <button type="button" class="counter-btn" onclick="adjust('chicha_deja_utilise_non', -1)">-</button>
                                        <input type="number" name="chicha_deja_utilise_non" id="chicha_deja_utilise_non" class="counter-input" min="0" value="0">
                                        <button type="button" class="counter-btn" onclick="adjust('chicha_deja_utilise_non', 1)">+</button>
                                        <span class="small">Non</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Q32 -->
                        <div class="q-card">
                            <div class="mb-2"><span class="q-num">Q32</span> <span class="ms-2">Fréquence utilisation vape</span></div>
                            <div class="row g-2">
                                <?php foreach ([
                                    'vape_frequence_jamais' => 'Jamais',
                                    'vape_frequence_rarement' => 'Rarement',
                                    'vape_frequence_mois' => '/mois',
                                    'vape_frequence_semaine' => '/semaine',
                                    'vape_frequence_quotidien' => 'Quotidien'
                                ] as $champ => $label): ?>
                                <div class="col">
                                    <div class="text-center">
                                        <label class="small d-block mb-1"><?= $label ?></label>
                                        <div class="d-flex align-items-center justify-content-center gap-1">
                                            <button type="button" class="counter-btn" style="width:28px;height:28px;" onclick="adjust('<?= $champ ?>', -1)">-</button>
                                            <input type="number" name="<?= $champ ?>" id="<?= $champ ?>" class="counter-input" style="width:45px;font-size:0.9rem;" min="0" value="0">
                                            <button type="button" class="counter-btn" style="width:28px;height:28px;" onclick="adjust('<?= $champ ?>', 1)">+</button>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- SECTION DROGUES -->
                        <div class="d-flex align-items-center gap-2 mb-3 mt-4">
                            <span class="section-badge bg-dark text-white"><i class="bi bi-exclamation-triangle"></i> SUBSTANCES</span>
                            <small class="text-muted">Questions 33-34</small>
                        </div>
                        
                        <!-- Q33 -->
                        <div class="q-card">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><span class="q-num">Q33</span> <span class="ms-2">Hallucinogènes</span></span>
                                <div class="d-flex gap-3">
                                    <div class="d-flex align-items-center gap-1">
                                        <button type="button" class="counter-btn" onclick="adjust('hallucinogene_oui', -1)">-</button>
                                        <input type="number" name="hallucinogene_oui" id="hallucinogene_oui" class="counter-input" min="0" value="0">
                                        <button type="button" class="counter-btn" onclick="adjust('hallucinogene_oui', 1)">+</button>
                                        <span class="small">Oui</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-1">
                                        <button type="button" class="counter-btn" onclick="adjust('hallucinogene_non', -1)">-</button>
                                        <input type="number" name="hallucinogene_non" id="hallucinogene_non" class="counter-input" min="0" value="0">
                                        <button type="button" class="counter-btn" onclick="adjust('hallucinogene_non', 1)">+</button>
                                        <span class="small">Non</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Q33b Checkbox -->
                        <div class="q-card">
                            <div class="mb-2"><span class="q-num">Q33b</span> <span class="ms-2">Type d'hallucinogène</span></div>
                            <div class="row g-2">
                                <?php foreach ([
                                    'hallucinogene_type_cannabis' => 'Cannabis',
                                    'hallucinogene_type_lsd' => 'LSD',
                                    'hallucinogene_type_autre' => 'Autre'
                                ] as $champ => $label): ?>
                                <div class="col-md-4 col-6">
                                    <div class="form-check border rounded p-2">
                                        <input class="form-check-input" type="checkbox" id="check_<?= $champ ?>" onchange="toggleOption('<?= $champ ?>')">
                                        <label class="form-check-label small" for="check_<?= $champ ?>"><?= $label ?></label>
                                        <div class="mt-1" id="input_<?= $champ ?>" style="opacity:0.5">
                                            <div class="d-flex align-items-center gap-1">
                                                <button type="button" class="counter-btn" style="width:24px;height:24px;font-size:0.7rem;" onclick="adjust('<?= $champ ?>', -1)" disabled>-</button>
                                                <input type="number" name="<?= $champ ?>" id="<?= $champ ?>" class="counter-input" style="width:40px;font-size:0.8rem;" min="0" value="0" readonly>
                                                <button type="button" class="counter-btn" style="width:24px;height:24px;font-size:0.7rem;" onclick="adjust('<?= $champ ?>', 1)" disabled>+</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Q34 -->
                        <div class="q-card">
                            <div class="d-flex justify-content-between align-items-center">
                                <span><span class="q-num">Q34</span> <span class="ms-2">Kobolo/Tramadol</span></span>
                                <div class="d-flex gap-3">
                                    <div class="d-flex align-items-center gap-1">
                                        <button type="button" class="counter-btn" onclick="adjust('kobolo_tramadol_oui', -1)">-</button>
                                        <input type="number" name="kobolo_tramadol_oui" id="kobolo_tramadol_oui" class="counter-input" min="0" value="0">
                                        <button type="button" class="counter-btn" onclick="adjust('kobolo_tramadol_oui', 1)">+</button>
                                        <span class="small">Oui</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-1">
                                        <button type="button" class="conter-btn" onclick="adjust('kobolo_tramadol_non', -1)">-</button>
                                        <input type="number" name="kobolo_tramadol_non" id="kobolo_tramadol_non" class="counter-input" min="0" value="0">
                                        <button type="button" class="counter-btn" onclick="adjust('kobolo_tramadol_non', 1)">+</button>
                                        <span class="small">Non</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Bouton submit -->
                        <div class="d-grid gap-2 mt-4 mb-5">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi bi-check-lg"></i> Enregistrer l'enquête
                            </button>
                            <a href="<?= url('pages/enquetes/index.php') ?>" class="btn btn-outline-secondary">
                                <i class="bi bi-x"></i> Annuler
                            </a>
                        </div>
                    </form>
                </div>
                
                <!-- Sticky total -->
                <div class="sticky-total">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted">Q11 total</small>
                            <div class="h4 mb-0" id="q11_total">0</div>
                        </div>
                        <div class="text-end">
                            <small class="text-muted">Effectif</small>
                            <div class="h4 mb-0" id="sticky_effectif">0</div>
                        </div>
                    </div>
                    <div class="mt-2">
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar" id="match_progress" style="width: 0%"></div>
                        </div>
                        <small class="text-muted" id="match_text">Vérifiez Q11</small>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function adjust(id, delta) {
        const input = document.getElementById(id);
        let val = parseInt(input.value) || 0;
        val = Math.max(0, val + delta);
        input.value = val;
        updateTotal();
    }
    
    function toggleOption(id) {
        const checkbox = document.getElementById('check_' + id);
        const input = document.getElementById(id);
        const buttons = document.querySelectorAll('#input_' + id + ' .counter-btn');
        const container = document.getElementById('input_' + id);
        
        if (checkbox.checked) {
            input.readOnly = false;
            buttons.forEach(b => b.disabled = false);
            container.style.opacity = '1';
        } else {
            input.value = 0;
            input.readOnly = true;
            buttons.forEach(b => b.disabled = true);
            container.style.opacity = '0.5';
        }
        updateTotal();
    }
    
    function updateTotal() {
        // Calcul Q11 total
        const oui = parseInt(document.getElementById('tabac_deja_essaye_oui')?.value) || 0;
        const non = parseInt(document.getElementById('tabac_deja_essaye_non')?.value) || 0;
        const total = oui + non;
        
        document.getElementById('q11_total').textContent = total;
        
        // Effectif saisi
        const effectif = parseInt(document.getElementById('effectif_enquete')?.value) || 0;
        document.getElementById('sticky_effectif').textContent = effectif;
        
        // Barre de correspondance
        const progress = document.getElementById('match_progress');
        const text = document.getElementById('match_text');
        
        if (effectif > 0) {
            const ratio = Math.min((total / effectif) * 100, 100);
            progress.style.width = ratio + '%';
            
            if (total === effectif) {
                progress.className = 'progress-bar bg-success';
                text.textContent = '✓ Q11 correspond';
                text.className = 'text-success';
            } else if (total > effectif) {
                progress.className = 'progress-bar bg-danger';
                text.textContent = '⚠ Q11 > Effectif';
                text.className = 'text-danger';
            } else {
                progress.className = 'progress-bar bg-warning';
                text.textContent = 'Q11 incomplet';
                text.className = 'text-warning';
            }
        }
    }
    
    // Chargement établissements
    document.getElementById('campagne_id')?.addEventListener('change', function() {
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
                    etabSelect.innerHTML += `<option value="${e.campagne_etablissement_id}">${e.etablissement_nom}</option>`;
                });
                etabSelect.disabled = false;
            });
    });
    
    // Listeners
    document.getElementById('effectif_enquete')?.addEventListener('change', updateTotal);
    document.getElementById('effectif_enquete')?.addEventListener('input', updateTotal);
    
    // Auto-save draft
    setInterval(() => {
        const data = {};
        document.querySelectorAll('input, select').forEach(el => {
            if (el.name) data[el.name] = el.value;
        });
        localStorage.setItem('saisie_rapide_draft', JSON.stringify(data));
    }, 30000);
    
    // Load draft
    const draft = localStorage.getItem('saisie_rapide_draft');
    if (draft) {
        const data = JSON.parse(draft);
        Object.keys(data).forEach(key => {
            const el = document.querySelector('[name="' + key + '"]');
            if (el && !el.value) el.value = data[key];
        });
        updateTotal();
    }
    </script>
</body>
</html>
