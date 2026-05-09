<?php
/**
 * Espace Agent Recenseur — Saisie d'un questionnaire tabac
 */
define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();
global $pdo;
$uid      = getUtilisateurId();
$user     = getUtilisateurConnecte();
$erreurs  = [];
$succes   = false;
$csrf     = genererCsrfToken();

// Campagnes actives — l'agent recenseur couvre toutes les provinces
$campagnes = $pdo->query("SELECT c.id, c.titre FROM campagnes c
    WHERE c.statut IN ('active','preparation') ORDER BY c.id DESC")->fetchAll();

// Établissements liés aux campagnes actives — toutes provinces
$etablissements = $pdo->query("SELECT ce.id as ce_id, et.nom, et.code, et.type_etablissement,
    p.nom as province_nom, v.nom as ville_nom, c.id as campagne_id, c.titre as campagne_titre
    FROM campagne_etablissements ce
    JOIN etablissements et ON ce.etablissement_id = et.id
    JOIN campagnes c ON ce.campagne_id = c.id
    JOIN provinces p ON et.province_id = p.id
    LEFT JOIN villes v ON et.ville_id = v.id
    WHERE c.statut IN ('active','preparation')
    ORDER BY p.nom, v.nom, et.nom")->fetchAll();

// Grouper par campagne pour le JS
$etabs_json = [];
foreach ($etablissements as $e) {
    $etabs_json[$e['campagne_id']][] = [
        'ce_id' => $e['ce_id'],
        'nom'   => $e['nom'],
        'code'  => $e['code'],
        'prov'  => $e['province_nom'],
        'ville' => $e['ville_nom'],
    ];
}

// ── Traitement POST ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifierCsrfToken($_POST['csrf_token'] ?? '')) {
        $erreurs[] = "Jeton de sécurité invalide. Veuillez recharger la page.";
    } else {
        $ce_id = (int)($_POST['campagne_etablissement_id'] ?? 0);
        $sexe  = $_POST['sexe'] ?? '';
        $age   = (int)($_POST['age'] ?? 0);
        $classe = $_POST['classe'] ?? '';

        if (!$ce_id)   $erreurs[] = "Veuillez sélectionner un établissement.";
        if (!$sexe)    $erreurs[] = "Le sexe est obligatoire.";
        if (!$age || $age < 10 || $age > 25) $erreurs[] = "Âge invalide (entre 10 et 25 ans).";
        if (!$classe)  $erreurs[] = "Le niveau scolaire est obligatoire.";

        if (empty($erreurs)) {
            // Calculs dérivés
            $tabac_jours_post = null;
            foreach (['q3_1_2','q3_3_5','q3_6_9','q3_10_19','q3_20_29','q3_30'] as $k) {
                if (!empty($_POST[$k])) { $tabac_jours_post = $k; break; }
            }
            $tabac_fumeur_actif = $tabac_jours_post ? 1 : 0;
            $tabac_jours_30     = $tabac_jours_post ?? ((!empty($_POST['q3_0'])) ? '0' : null);

            $raisons = [];
            foreach (['q10_curiosite'=>'Curiosité','q10_ami'=>'Ami(e) fumeur','q10_famille'=>'Famille fumeur',
                      'q10_stress'=>'Stress','q10_influence'=>'Influence/internet','q10_publicite'=>'Publicité',
                      'q10_confiance'=>'Manque de confiance','q10_autre'=>'Autre'] as $k => $v) {
                if (!empty($_POST[$k])) $raisons[] = $v;
            }

            $substTypes = [];
            foreach (['q21_kobolo'=>'Kobolo','q21_cannabis'=>'Cannabis','q21_sirop'=>'Sirop codéiné',
                      'q21_mdma'=>'Ecstasy/MDMA','q21_cocaine'=>'Cocaïne','q21_solvant'=>'Colle/Solvants',
                      'q21_autre'=>'Autre'] as $k => $v) {
                if (!empty($_POST[$k])) $substTypes[] = $v;
            }

            $tranche = match(true) {
                $age <= 12 => '10-12',
                $age <= 14 => '13-14',
                $age <= 16 => '15-16',
                $age <= 18 => '17-18',
                default    => '19+'
            };

            // Numéro questionnaire
            $count = (int)$pdo->prepare("SELECT COUNT(*) FROM reponses_eleves WHERE YEAR(date_saisie)=?")
                ->execute([date('Y')]) ? 0 : 0;
            $stmt_c = $pdo->prepare("SELECT COUNT(*) FROM reponses_eleves WHERE YEAR(date_saisie)=?");
            $stmt_c->execute([date('Y')]);
            $numero = sprintf('Q%07d', (int)$stmt_c->fetchColumn() + 1);

            try {
                $insert = $pdo->prepare("INSERT INTO reponses_eleves (
                    numero_questionnaire, campagne_etablissement_id, sexe, age, classe,
                    statut_classe, situation_familiale, profession_pere, profession_mere, localite,
                    tabac_experimente, tabac_fumeur_actif, tabac_age_initiation, tabac_jours_30,
                    tabac_sans_fumee, tabac_tentative_arret, tabac_raison, tabac_achat_refuse_age,
                    tabagisme_passif_expose, tabagisme_ecole,
                    messages_anti_tabac, enseignement_tabac, offre_gratuite_tabac,
                    cig_electronique_entendu, vape_experimente, vape_fumeur_actif,
                    puff_experimente, puff_fumeur_actif, chicha_experimente, chicha_fumeur_actif,
                    kobolo_experimente, kobolo_consommateur_actif,
                    cannabis_experimente, cannabis_consommateur_actif,
                    substance_hallucinogene, substance_hallucinogene_type,
                    sirop_codeine, mdma_ecstasy, cocaine, solvants_colle, marijuana,
                    tranche_age, code_recenseur, saisi_par, saisi_le
                ) VALUES (
                    ?,?,?,?,?,  ?,?,?,?,?,
                    ?,?,?,?,    ?,?,?,?,
                    ?,?,        ?,?,?,
                    ?,?,?,      ?,?,?,?,
                    ?,?,        ?,?,
                    ?,?,        ?,?,?,?,?,
                    ?,?,?,NOW()
                )");
                $insert->execute([
                    $numero, $ce_id, $sexe, $age, $classe,
                    $_POST['statut_classe'] ?? null,
                    $_POST['situation_familiale'] ?? null,
                    $_POST['profession_pere'] ?? null,
                    $_POST['profession_mere'] ?? null,
                    $_POST['localite'] ?? null,
                    // Tabac
                    (int)!empty($_POST['q1_oui']),
                    $tabac_fumeur_actif,
                    ($tabac_age = (int)($_POST['q2_age'] ?? 0)) > 0 ? $tabac_age : null,
                    $tabac_jours_30,
                    (int)!empty($_POST['q6_sf']),
                    (int)!empty($_POST['q5_oui']),
                    implode(', ', $raisons) ?: null,
                    !empty($_POST['q11_non']) ? 1 : null,
                    // Passif
                    (int)!empty($_POST['q7_oui']),
                    (int)!empty($_POST['q9_oui']),
                    // Info
                    (int)!empty($_POST['q13_oui']),
                    (int)!empty($_POST['q15_oui']),
                    (int)!empty($_POST['q18b_oui']),
                    // E-cig
                    (int)!empty($_POST['q19_oui']),
                    (int)!empty($_POST['q20_vape']),
                    (!empty($_POST['q20_oui']) && !empty($_POST['q20_vape'])) ? 1 : 0,
                    (int)!empty($_POST['q20_puff']),
                    (!empty($_POST['q20_oui']) && !empty($_POST['q20_puff'])) ? 1 : 0,
                    (int)!empty($_POST['q20_chicha']),
                    (!empty($_POST['q20_oui']) && !empty($_POST['q20_chicha'])) ? 1 : 0,
                    // Substances
                    (!empty($_POST['q21_oui']) && !empty($_POST['q21_kobolo'])) ? 1 : 0,
                    (!empty($_POST['q21_oui']) && !empty($_POST['q21_kobolo'])) ? 1 : 0,
                    (!empty($_POST['q21_oui']) && !empty($_POST['q21_cannabis'])) ? 1 : 0,
                    (!empty($_POST['q21_oui']) && !empty($_POST['q21_cannabis'])) ? 1 : 0,
                    !empty($_POST['q21_oui']) ? 1 : 0,
                    implode(', ', $substTypes) ?: null,
                    (!empty($_POST['q21_oui']) && !empty($_POST['q21_sirop'])) ? 1 : 0,
                    (!empty($_POST['q21_oui']) && !empty($_POST['q21_mdma'])) ? 1 : 0,
                    (!empty($_POST['q21_oui']) && !empty($_POST['q21_cocaine'])) ? 1 : 0,
                    (!empty($_POST['q21_oui']) && !empty($_POST['q21_solvant'])) ? 1 : 0,
                    0,
                    // Meta
                    $tranche,
                    $_POST['code_recenseur'] ?? null,
                    $uid,
                ]);

                logAction('saisie_questionnaire', (int)$pdo->lastInsertId(), 'reponse_eleve');
                setFlashMessage("Questionnaire $numero enregistré avec succès !", 'success');
                rediriger('pages/agent/accueil.php');
                exit();
            } catch (PDOException $e) {
                $erreurs[] = "Erreur d'enregistrement : " . $e->getMessage();
            }
        }
    }
}

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Saisir un questionnaire — <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
    <style>
        body { background:#f0f2f5; }
        .agent-header { background:linear-gradient(135deg,#1e2a3a 0%,#667eea 100%); color:#fff; padding:1rem 1.5rem; }
        .section-card { border:none; border-radius:12px; box-shadow:0 1px 4px rgba(0,0,0,.08); }
        .section-badge { width:28px;height:28px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-weight:700;font-size:.85rem; }
        .help-text { font-size:.8rem; color:#6c757d; }
        .step-bar { background:#e9ecef; border-radius:8px; height:6px; margin-bottom:1rem; }
        .step-progress { background:linear-gradient(90deg,#667eea,#764ba2); border-radius:8px; height:100%; transition:width .3s; }
        .navbar-agent { background:#1e2a3a !important; }
        .question-block { padding:.75rem 0; border-bottom:1px solid #f0f0f0; }
        .question-block:last-child { border-bottom:none; }
        .required-star { color:#ef4444; }
        .section-header { background:linear-gradient(135deg,#f8f9fa,#fff); border-left:4px solid #667eea; padding:.75rem 1rem; border-radius:0 8px 8px 0; margin-bottom:1rem; }
    </style>
</head>
<body>

<nav class="navbar navbar-dark navbar-agent fixed-top py-2">
    <div class="container-fluid">
        <a href="<?= url('pages/agent/accueil.php') ?>" class="navbar-brand fw-bold text-decoration-none">
            <i class="bi bi-arrow-left me-2"></i><?= APP_NAME ?> — Saisie questionnaire
        </a>
        <span class="text-white-50 small d-none d-sm-inline">
            <i class="bi bi-person-circle me-1"></i>
            <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?>
        </span>
    </div>
</nav>

<div style="padding-top:56px">
    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?> m-3 mb-0 alert-dismissible fade show">
        <?= $flash['text'] ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="container-fluid p-3 p-md-4" style="max-width:860px">

        <?php if (!empty($erreurs)): ?>
        <div class="alert alert-danger shadow-sm mb-3">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <strong>Erreur(s) :</strong>
            <ul class="mb-0 mt-1">
                <?php foreach ($erreurs as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <!-- Aide générale -->
        <div class="alert alert-info border-0 shadow-sm mb-3 d-flex gap-2">
            <i class="bi bi-info-circle-fill fs-5 flex-shrink-0 mt-1"></i>
            <div>
                <strong>Comment utiliser ce formulaire ?</strong><br>
                <span class="small">Remplissez chaque section pour <strong>un seul élève</strong>. Les champs marqués <span class="required-star">*</span> sont obligatoires.
                Les sections conditionnelles (chicha, substances, etc.) ne s'affichent que si l'élève a répondu positivement à la question précédente.</span>
            </div>
        </div>

        <form method="POST" id="formSaisie" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

            <!-- ── SECTION 0 : IDENTIFICATION ────────────────────────────── -->
            <div class="card section-card mb-3">
                <div class="card-body p-3 p-md-4">
                    <div class="section-header mb-3">
                        <span class="section-badge bg-dark text-white me-2">0</span>
                        <strong>Identification</strong>
                        <span class="text-muted small ms-2">— Informations de base sur l'élève</span>
                    </div>

                    <div class="row g-3">
                        <!-- Campagne -->
                        <div class="col-12">
                            <label class="form-label fw-semibold">Campagne <span class="required-star">*</span>
                                <i class="bi bi-question-circle text-muted ms-1" data-bs-toggle="tooltip"
                                   title="Sélectionnez la campagne d'enquête en cours dans votre zone."></i>
                            </label>
                            <select name="campagne_id" id="selectCampagne" class="form-select" required>
                                <option value="">— Sélectionner une campagne —</option>
                                <?php foreach ($campagnes as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['titre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="help-text mt-1"><i class="bi bi-lightbulb me-1"></i>Si aucune campagne n'est listée, contactez votre superviseur.</div>
                        </div>

                        <!-- Établissement -->
                        <div class="col-12">
                            <label class="form-label fw-semibold">Établissement <span class="required-star">*</span></label>
                            <select name="campagne_etablissement_id" id="selectEtab" class="form-select" required>
                                <option value="">— D'abord sélectionner une campagne —</option>
                            </select>
                            <div class="help-text mt-1"><i class="bi bi-building me-1"></i>L'établissement doit être enregistré dans la campagne sélectionnée.</div>
                        </div>

                        <!-- Sexe + Âge -->
                        <div class="col-6 col-md-4">
                            <label class="form-label fw-semibold">Sexe <span class="required-star">*</span></label>
                            <select name="sexe" class="form-select" required>
                                <option value="">—</option>
                                <option value="M">Masculin</option>
                                <option value="F">Féminin</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label fw-semibold">Âge <span class="required-star">*</span>
                                <i class="bi bi-question-circle text-muted ms-1" data-bs-toggle="tooltip"
                                   title="Âge de l'élève en années révolues (10–25 ans)."></i>
                            </label>
                            <input type="number" name="age" class="form-control" min="10" max="25" placeholder="Ex: 15" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold">Classe <span class="required-star">*</span></label>
                            <select name="classe" class="form-select" required>
                                <option value="">—</option>
                                <option value="6eme">6ème</option>
                                <option value="5eme">5ème</option>
                                <option value="4eme">4ème</option>
                                <option value="3eme">3ème</option>
                                <option value="2nde">2nde</option>
                                <option value="1ere">1ère</option>
                                <option value="Tle">Terminale</option>
                            </select>
                        </div>

                        <!-- Statut + Famille -->
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Statut scolaire
                                <i class="bi bi-question-circle text-muted ms-1" data-bs-toggle="tooltip"
                                   title="L'élève est-il en situation de redoublement ?"></i>
                            </label>
                            <select name="statut_classe" class="form-select">
                                <option value="">— Non précisé —</option>
                                <option value="nouveau">Nouveau / Promu</option>
                                <option value="redoublant">Redoublant</option>
                                <option value="autre">Autre</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Situation familiale</label>
                            <select name="situation_familiale" class="form-select">
                                <option value="">— Non précisé —</option>
                                <option value="parents_ensemble">Parents ensemble</option>
                                <option value="parent_seul">Parent seul (mère ou père)</option>
                                <option value="orphelin">Orphelin(e)</option>
                                <option value="tuteur">Avec tuteur/tutrice</option>
                                <option value="autre">Autre</option>
                            </select>
                        </div>

                        <!-- Code recenseur -->
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Votre code recenseur
                                <i class="bi bi-question-circle text-muted ms-1" data-bs-toggle="tooltip"
                                   title="Code alphanumérique attribué par votre superviseur pour identifier vos saisies."></i>
                            </label>
                            <input type="text" name="code_recenseur" class="form-control"
                                   placeholder="Ex: REC-001" maxlength="20">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold">Quartier / Localité</label>
                            <input type="text" name="localite" class="form-control" placeholder="Ex: Libreville Centre" maxlength="100">
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── SECTION I : TABAC ──────────────────────────────────────── -->
            <div class="card section-card mb-3">
                <div class="card-body p-3 p-md-4">
                    <div class="section-header mb-3">
                        <span class="section-badge bg-danger text-white me-2">I</span>
                        <strong>Tabac — Prévalence du tabagisme</strong>
                    </div>
                    <div class="alert alert-light border small py-2 mb-3">
                        <i class="bi bi-info-circle me-1 text-primary"></i>
                        Posez les questions suivantes sur la consommation de tabac (cigarettes, tabac à rouler, etc.)
                    </div>

                    <div class="question-block">
                        <label class="form-label fw-semibold">Q1. L'élève a-t-il/elle déjà fumé une cigarette (même une seule bouffée) ?</label>
                        <div class="d-flex gap-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="q1_oui" id="q1_oui" value="1" onchange="toggleTabacDetails(true)">
                                <label class="form-check-label" for="q1_oui">Oui</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="q1_oui" id="q1_non" value="0" onchange="toggleTabacDetails(false)" checked>
                                <label class="form-check-label" for="q1_non">Non</label>
                            </div>
                        </div>
                    </div>

                    <!-- Détails tabac (conditionnels) -->
                    <div id="tabacDetails" style="display:none">
                        <div class="question-block">
                            <label class="form-label fw-semibold">Q2. Quel âge avait-il/elle lors de la première cigarette ?</label>
                            <input type="number" name="q2_age" class="form-control" style="max-width:120px" min="5" max="25" placeholder="âge">
                            <div class="help-text mt-1">Laissez vide si inconnu</div>
                        </div>

                        <div class="question-block">
                            <label class="form-label fw-semibold">Q3. Combien de jours a-t-il/elle fumé durant les 30 derniers jours ?</label>
                            <div class="row g-2">
                                <?php $joursMap = ['q3_0'=>'0 jour (n\'a pas fumé)','q3_1_2'=>'1-2 jours','q3_3_5'=>'3-5 jours',
                                    'q3_6_9'=>'6-9 jours','q3_10_19'=>'10-19 jours','q3_20_29'=>'20-29 jours','q3_30'=>'Tous les jours']; ?>
                                <?php foreach ($joursMap as $k => $lbl): ?>
                                <div class="col-12 col-sm-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="<?= $k ?>" id="<?= $k ?>" value="1">
                                        <label class="form-check-label" for="<?= $k ?>"><?= $lbl ?></label>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="question-block">
                            <label class="form-label fw-semibold">Q5. A-t-il/elle essayé d'arrêter de fumer durant les 12 derniers mois ?</label>
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="q5_oui" value="1" id="q5">
                            <label class="form-check-label" for="q5">Oui</label></div>
                        </div>

                        <div class="question-block">
                            <label class="form-label fw-semibold">Q6. Utilise-t-il/elle du tabac sans fumée (chique, prise, etc.) ?</label>
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="q6_sf" value="1" id="q6">
                            <label class="form-check-label" for="q6">Oui</label></div>
                        </div>

                        <div class="question-block">
                            <label class="form-label fw-semibold">Q10. Raison(s) principale(s) de fumer <span class="help-text">(plusieurs choix possibles)</span></label>
                            <div class="row g-1">
                                <?php foreach (['q10_curiosite'=>'Curiosité','q10_ami'=>'Ami(e) fumeur','q10_famille'=>'Famille fumeur',
                                    'q10_stress'=>'Stress','q10_influence'=>'Influence/Internet','q10_publicite'=>'Publicité',
                                    'q10_confiance'=>'Manque confiance en soi','q10_autre'=>'Autre raison'] as $k => $lbl): ?>
                                <div class="col-12 col-sm-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="<?= $k ?>" value="1" id="<?= $k ?>">
                                        <label class="form-check-label small" for="<?= $k ?>"><?= $lbl ?></label>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="question-block">
                            <label class="form-label fw-semibold">Q11. A-t-on refusé de lui vendre des cigarettes à cause de son âge ?</label>
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="q11_non" value="1" id="q11">
                            <label class="form-check-label" for="q11">Oui, on lui a refusé la vente</label></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── SECTION II : TABAGISME PASSIF ─────────────────────────── -->
            <div class="card section-card mb-3">
                <div class="card-body p-3 p-md-4">
                    <div class="section-header mb-3">
                        <span class="section-badge bg-warning text-dark me-2">II</span>
                        <strong>Tabagisme passif</strong>
                    </div>
                    <div class="question-block">
                        <label class="form-label fw-semibold">Q7. Est-il/elle exposé(e) à la fumée d'autres personnes à la maison ou dans les lieux publics ?</label>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="q7_oui" value="1" id="q7">
                        <label class="form-check-label" for="q7">Oui, exposé à la fumée passive</label></div>
                    </div>
                    <div class="question-block">
                        <label class="form-label fw-semibold">Q9. A-t-il/elle vu quelqu'un fumer dans l'enceinte de l'école durant les 7 derniers jours ?</label>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="q9_oui" value="1" id="q9">
                        <label class="form-check-label" for="q9">Oui</label></div>
                    </div>
                </div>
            </div>

            <!-- ── SECTION III : INFORMATION & PRÉVENTION ────────────────── -->
            <div class="card section-card mb-3">
                <div class="card-body p-3 p-md-4">
                    <div class="section-header mb-3">
                        <span class="section-badge bg-info text-white me-2">III</span>
                        <strong>Information &amp; Prévention anti-tabac</strong>
                    </div>
                    <div class="question-block">
                        <label class="form-label fw-semibold">Q13. A-t-il/elle vu ou entendu des messages anti-tabac (télé, radio, affiches) durant les 30 derniers jours ?</label>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="q13_oui" value="1" id="q13">
                        <label class="form-check-label" for="q13">Oui</label></div>
                    </div>
                    <div class="question-block">
                        <label class="form-label fw-semibold">Q15. A-t-on parlé des dangers du tabac dans ses cours à l'école cette année ?</label>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="q15_oui" value="1" id="q15">
                        <label class="form-check-label" for="q15">Oui</label></div>
                    </div>
                    <div class="question-block">
                        <label class="form-label fw-semibold">Q18b. A-t-on déjà offert des cigarettes gratuites à l'élève ?</label>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="q18b_oui" value="1" id="q18b">
                        <label class="form-check-label" for="q18b">Oui</label></div>
                    </div>
                </div>
            </div>

            <!-- ── SECTION IV : CIG ÉLECTRONIQUES ────────────────────────── -->
            <div class="card section-card mb-3">
                <div class="card-body p-3 p-md-4">
                    <div class="section-header mb-3">
                        <span class="section-badge bg-secondary text-white me-2">IV</span>
                        <strong>Cigarettes électroniques (VAPE, Puff, Chicha)</strong>
                    </div>
                    <div class="question-block">
                        <label class="form-label fw-semibold">Q19. A-t-il/elle déjà entendu parler des cigarettes électroniques ?</label>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="q19_oui" value="1" id="q19">
                        <label class="form-check-label" for="q19">Oui</label></div>
                    </div>
                    <div class="question-block">
                        <label class="form-label fw-semibold">Q20. A-t-il/elle déjà utilisé des cigarettes électroniques ? <span class="help-text">(cocher tous les types utilisés)</span></label>
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" name="q20_oui" value="1" id="q20_oui" onchange="toggleEcig(this.checked)">
                            <label class="form-check-label fw-semibold" for="q20_oui">Oui, a utilisé au moins un type</label>
                        </div>
                        <div id="ecigTypes" class="ms-4 mt-2" style="display:none">
                            <div class="row g-1">
                                <div class="col-6"><div class="form-check"><input class="form-check-input" type="checkbox" name="q20_vape" value="1" id="q20v"><label class="form-check-label small" for="q20v"><i class="bi bi-wind me-1"></i>VAPE / E-cigarette</label></div></div>
                                <div class="col-6"><div class="form-check"><input class="form-check-input" type="checkbox" name="q20_puff" value="1" id="q20p"><label class="form-check-label small" for="q20p">Puff / Puff Bar</label></div></div>
                                <div class="col-6"><div class="form-check"><input class="form-check-input" type="checkbox" name="q20_chicha" value="1" id="q20c"><label class="form-check-label small" for="q20c">Chicha / Narguilé</label></div></div>
                                <div class="col-6"><div class="form-check"><input class="form-check-input" type="checkbox" name="q20_autre" value="1" id="q20a"><label class="form-check-label small" for="q20a">Autre type</label></div></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── SECTION V : SUBSTANCES ─────────────────────────────────── -->
            <div class="card section-card mb-3">
                <div class="card-body p-3 p-md-4">
                    <div class="section-header mb-3">
                        <span class="section-badge bg-dark text-white me-2">V</span>
                        <strong>Substances psychoactives</strong>
                    </div>
                    <div class="alert alert-warning border-0 small py-2 mb-3">
                        <i class="bi bi-shield-exclamation me-1"></i>
                        Ces informations sont strictement confidentielles et anonymisées dans les rapports.
                    </div>
                    <div class="question-block">
                        <label class="form-label fw-semibold">Q21. A-t-il/elle déjà consommé l'une de ces substances ?</label>
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" name="q21_oui" value="1" id="q21_oui" onchange="toggleSubst(this.checked)">
                            <label class="form-check-label fw-semibold" for="q21_oui">Oui</label>
                        </div>
                        <div id="substTypes" class="ms-4 mt-2" style="display:none">
                            <div class="row g-1">
                                <?php foreach (['q21_kobolo'=>'Kobolo (tabac local)','q21_cannabis'=>'Cannabis / Chanvre',
                                    'q21_sirop'=>'Sirop codéiné','q21_mdma'=>'Ecstasy / MDMA',
                                    'q21_cocaine'=>'Cocaïne','q21_solvant'=>'Colle / Solvants',
                                    'q21_autre'=>'Autre substance'] as $k => $lbl): ?>
                                <div class="col-12 col-sm-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="<?= $k ?>" value="1" id="<?= $k ?>">
                                        <label class="form-check-label small" for="<?= $k ?>"><?= $lbl ?></label>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Boutons -->
            <div class="d-flex flex-wrap gap-3 justify-content-between align-items-center mt-2 pb-5">
                <a href="<?= url('pages/agent/accueil.php') ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Annuler
                </a>
                <div class="d-flex gap-2">
                    <button type="reset" class="btn btn-outline-warning" onclick="resetForm()">
                        <i class="bi bi-arrow-counterclockwise me-1"></i> Réinitialiser
                    </button>
                    <button type="submit" class="btn btn-primary btn-lg px-4">
                        <i class="bi bi-save-fill me-2"></i> Enregistrer le questionnaire
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Initialiser tooltips Bootstrap
document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
    new bootstrap.Tooltip(el, { placement: 'top' });
});

// Données établissements par campagne
const etabsData = <?= json_encode($etabs_json) ?>;

document.getElementById('selectCampagne').addEventListener('change', function() {
    const cid = this.value;
    const sel = document.getElementById('selectEtab');
    sel.innerHTML = '<option value="">— Sélectionner un établissement —</option>';
    if (cid && etabsData[cid]) {
        etabsData[cid].forEach(e => {
            const opt = document.createElement('option');
            opt.value = e.ce_id;
            opt.textContent = `${e.nom} (${e.prov}${e.ville ? ' / ' + e.ville : ''})`;
            sel.appendChild(opt);
        });
    }
});

function toggleTabacDetails(show) {
    document.getElementById('tabacDetails').style.display = show ? 'block' : 'none';
}
function toggleEcig(show) {
    document.getElementById('ecigTypes').style.display = show ? 'block' : 'none';
}
function toggleSubst(show) {
    document.getElementById('substTypes').style.display = show ? 'block' : 'none';
}
function resetForm() {
    toggleTabacDetails(false);
    toggleEcig(false);
    toggleSubst(false);
}

// Validation avant envoi
document.getElementById('formSaisie').addEventListener('submit', function(e) {
    const ce = document.getElementById('selectEtab').value;
    const sexe = document.querySelector('[name="sexe"]').value;
    const age = document.querySelector('[name="age"]').value;
    const classe = document.querySelector('[name="classe"]').value;
    if (!ce || !sexe || !age || !classe) {
        e.preventDefault();
        alert('Veuillez remplir tous les champs obligatoires (Établissement, Sexe, Âge, Classe).');
        window.scrollTo(0, 0);
    }
});
</script>
</body>
</html>
