<?php
/**
 * Questionnaire individuel — Hygiène Menstruelle
 * Saisie fiche par fiche depuis le formulaire KoboToolbox adapté
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();
global $pdo;
$utilisateur = getUtilisateurConnecte();

$erreurs = [];
$succes  = false;
$csrf_token = genererCsrfToken();
$flash = getFlashMessage();

// ── Campagnes hygiène menstruelle actives ─────────────────────────────────────
if (aRoleParmi(array_merge(ROLES_NATIONAUX, ['agent_recenseur']))) {
    $campagnes = $pdo->query("SELECT c.*, COALESCE(p.nom,'Nationale') as province_nom
                              FROM campagnes c
                              LEFT JOIN provinces p ON c.province_id = p.id
                              WHERE c.type_enquete = 'hygiene_menstruelle'
                              AND c.statut IN ('active','preparation')
                              ORDER BY c.periode_debut DESC")->fetchAll();
} else {
    $stmt = $pdo->prepare("SELECT c.*, COALESCE(p.nom,'Nationale') as province_nom
                          FROM campagnes c LEFT JOIN provinces p ON c.province_id = p.id
                          WHERE c.type_enquete = 'hygiene_menstruelle'
                          AND c.statut IN ('active','preparation')
                          AND (c.province_id = ? OR (c.province_id IS NULL AND EXISTS (
                              SELECT 1 FROM campagne_provinces cp WHERE cp.campagne_id=c.id AND cp.province_id=?
                          ))) ORDER BY c.periode_debut DESC");
    $stmt->execute([$utilisateur['province_id'], $utilisateur['province_id']]);
    $campagnes = $stmt->fetchAll();
}

// ── Traitement POST ───────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifierCsrfToken($_POST['csrf_token'] ?? '')) {
        $erreurs[] = 'Jeton de sécurité invalide.';
    } else {
        $ce_id   = (int)($_POST['campagne_etablissement_id'] ?? 0);
        $classe  = trim($_POST['classe'] ?? '');
        $t_age   = trim($_POST['tranche_age'] ?? '');

        if (!$ce_id) $erreurs[] = "L'établissement est obligatoire.";

        if (empty($erreurs)) {
            // Infos établissement
            $stmt = $pdo->prepare("SELECT e.id, e.ville_id, e.province_id
                                   FROM campagne_etablissements ce
                                   JOIN etablissements e ON ce.etablissement_id = e.id
                                   WHERE ce.id = ?");
            $stmt->execute([$ce_id]);
            $ei = $stmt->fetch();

            // Générer code unique
            $annee = (int)date('Y');
            $count = (int)$pdo->query("SELECT COUNT(*) FROM reponses_hygiene_menstruelle WHERE YEAR(date_saisie)=$annee")->fetchColumn() + 1;
            $code  = 'HMQ-' . $annee . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

            $b = function($key) { return isset($_POST[$key]) && $_POST[$key] === 'oui' ? 1 : (isset($_POST[$key]) && $_POST[$key] === 'non' ? 0 : null); };
            $v = function($key) {
                $val = $_POST[$key] ?? '';
                if (is_array($val)) {
                    $val = implode(', ', $val);
                } else {
                    $val = trim($val);
                }
                return $val === '' ? null : $val;
            };

            // Logique dépendante : si l'élève ne sait pas calculer son cycle menstruel
            $cycle_non_connu = isset($_POST['connaissance_calcul_cycle']) && $_POST['connaissance_calcul_cycle'] === 'non';
            $avertissement_cycle = '';

            if ($cycle_non_connu) {
                // Forcer les réponses dépendantes à "non" ou "ne_sait_pas"
                $_POST['connaissance_hygiene_men'] = 'non';
                $_POST['connaissance_hygiene_pratiques'] = 'non';
                $_POST['type_cycle'] = 'ne_sait_pas';
                $_POST['duree_cycle'] = 'ne_sait_pas';
                $_POST['date_ovulation'] = 'ne_sait_pas';
                $_POST['date_prochaines_regles'] = 'ne_sait_pas';
                $avertissement_cycle = 'Note : Comme l\'élève ne sait pas calculer son cycle menstruel, les réponses sur la connaissance de l\'hygiène menstruelle, le type de cycle, la durée du cycle et les calculs de dates ont été ajustées automatiquement.';
            }

            // Détection et classification des métiers avec correction orthographique
            $result_pere = detecterEtClasserMetier($_POST['profession_pere'] ?? null);
            $result_mere = detecterEtClasserMetier($_POST['profession_mere'] ?? null);
            $profession_pere = $result_pere['metier'];
            $profession_mere = $result_mere['metier'];
            $categorie_pere = $result_pere['categorie'];
            $categorie_mere = $result_mere['categorie'];

            $pdo->prepare("INSERT INTO reponses_hygiene_menstruelle (
                code, campagne_etablissement_id, date_saisie, saisi_par,
                province_id, ville_id, etablissement_id, classe, tranche_age,
                profession_pere, categorie_profession_pere, profession_mere, categorie_profession_mere, situation_familiale, nb_personnes_chambre,
                age_premieres_regles, situation_handicap, situation_handicap_detail,
                connaissance_hygiene_men, connaissance_hygiene_pratiques,
                methodes_utilisees, mode_obtention_serviettes, formation_scolaire_hygiene,
                connaissance_calcul_cycle, type_cycle, duree_cycle, date_ovulation, date_prochaines_regles,
                toilettes_separees_ecole, acces_eau_potable_ecole, espace_dedie_regles, toilette_handicap,
                difficultes_durant_regles, difficulte_douleurs, difficulte_manque_protections, difficulte_absence_toilettes,
                absenteisme_durant_regles, nb_jours_absence_par_regles,
                stereotypes_croyances, sensibilisation_sur_regles, annee_sensibilisation,
                interdits_durant_regles, interdits_details,
                absence_protection_manque_argent, recours_substitution, anxiete_manque_moyens
            ) VALUES (
                ?,?,CURDATE(),?,  ?,?,?,?,?,  ?,?,?,?,?,?,
                ?,?,?,  ?,?,  ?,?,?,  ?,?,?,?,?,
                ?,?,?,?,  ?,?,?,?,  ?,?,  ?,?,  ?,?,  ?,?,  ?,?
            )")->execute([
                $code, $ce_id, getUtilisateurId(),
                $ei['province_id'] ?? null, $ei['ville_id'] ?? null, $ei['id'] ?? null,
                $classe ?: null, $t_age ?: null,
                $profession_pere, $categorie_pere, $profession_mere, $categorie_mere, $v('situation_familiale'),
                is_numeric($_POST['nb_personnes_chambre'] ?? '') ? (int)$_POST['nb_personnes_chambre'] : null,
                is_numeric($_POST['age_premieres_regles'] ?? '') ? (int)$_POST['age_premieres_regles'] : null,
                $b('situation_handicap'), $v('situation_handicap_detail'),
                $v('connaissance_hygiene_men'), $v('connaissance_hygiene_pratiques'),
                $v('methodes_utilisees'), $v('mode_obtention_serviettes'), $v('formation_scolaire_hygiene'),
                $b('connaissance_calcul_cycle'), $v('type_cycle'), $v('duree_cycle'), $v('date_ovulation'), $v('date_prochaines_regles'),
                $b('toilettes_separees_ecole'), $b('acces_eau_potable_ecole'), $b('espace_dedie_regles'), $b('toilette_handicap'),
                $v('difficultes_durant_regles'),
                isset($_POST['difficulte_douleurs'])           ? 1 : 0,
                isset($_POST['difficulte_manque_protections']) ? 1 : 0,
                isset($_POST['difficulte_absence_toilettes'])  ? 1 : 0,
                $v('absenteisme_durant_regles'),
                is_numeric($_POST['nb_jours_absence'] ?? '') ? (int)$_POST['nb_jours_absence'] : null,
                $v('stereotypes_croyances'), $b('sensibilisation_sur_regles'),
                is_numeric($_POST['annee_sensibilisation'] ?? '') ? (int)$_POST['annee_sensibilisation'] : null,
                $b('interdits_durant_regles'), $v('interdits_details'),
                $v('absence_protection_manque_argent'), $v('recours_substitution'), $v('anxiete_manque_moyens'),
            ]);

            logAction('hygiene_questionnaire', (int)$pdo->lastInsertId(), 'hygiene_menstruelle');
            $succes = true;
            $csrf_token = genererCsrfToken();
            
            // Ajouter l'avertissement au flash message si la logique du cycle a été appliquée
            if ($avertissement_cycle) {
                setFlashMessage($avertissement_cycle, 'warning');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Questionnaire Hygiène Menstruelle — ANKET</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .section-card { border-left: 4px solid; margin-bottom: 1.25rem; }
        .section-card.s-menarche   { border-color: #dc3545; }
        .section-card.s-connais    { border-color: #0dcaf0; }
        .section-card.s-access     { border-color: #198754; }
        .section-card.s-ecole      { border-color: #ffc107; }
        .section-card.s-difficulte { border-color: #6c757d; }
        .section-card.s-tabou      { border-color: #212529; }
        .section-card.s-precarite  { border-color: #fd7e14; }
        .q-label { font-weight: 500; margin-bottom: .4rem; }
    </style>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const cycleNonRadio = document.getElementById('cyc_non');
        const cycleOuiRadio = document.getElementById('cyc_oui');
        
        const dependentFields = [
            { name: 'connaissance_hygiene_men', value: 'non' },
            { name: 'connaissance_hygiene_pratiques', value: 'non' },
            { name: 'type_cycle', value: 'ne_sait_pas' },
            { name: 'duree_cycle', value: 'ne_sait_pas' },
            { name: 'date_ovulation', value: 'ne_sait_pas' },
            { name: 'date_prochaines_regles', value: 'ne_sait_pas' }
        ];
        
        function applyDependentLogic(isCycleNon) {
            dependentFields.forEach(field => {
                const radios = document.querySelectorAll(`input[name="${field.name}"]`);
                radios.forEach(radio => {
                    if (radio.value === field.value) {
                        if (isCycleNon) {
                            radio.checked = true;
                            radio.disabled = true;
                        } else {
                            radio.disabled = false;
                        }
                    }
                });
            });
        }
        
        function triggerDependentLogic() {
            if (cycleNonRadio) {
                cycleNonRadio.checked = true;
                applyDependentLogic(true);
                alert('Note : Comme l\'élève ne sait pas calculer son cycle menstruel, les réponses sur la connaissance de l\'hygiène menstruelle, le type de cycle, la durée du cycle et les calculs de dates ont été ajustées automatiquement.');
            }
        }
        
        if (cycleNonRadio && cycleOuiRadio) {
            cycleNonRadio.addEventListener('change', function() {
                if (this.checked) {
                    applyDependentLogic(true);
                    alert('Note : Comme l\'élève ne sait pas calculer son cycle menstruel, les réponses sur la connaissance de l\'hygiène menstruelle, le type de cycle, la durée du cycle et les calculs de dates ont été ajustées automatiquement.');
                }
            });
            
            cycleOuiRadio.addEventListener('change', function() {
                if (this.checked) {
                    applyDependentLogic(false);
                }
            });
        }
        
        // Écouteurs pour date_ovulation et date_prochaines_regles
        const ovulationRadios = document.querySelectorAll('input[name="date_ovulation"]');
        ovulationRadios.forEach(radio => {
            radio.addEventListener('change', function() {
                if (this.value === 'mauvaise') {
                    triggerDependentLogic();
                }
            });
        });
        
        const prochainesReglesRadios = document.querySelectorAll('input[name="date_prochaines_regles"]');
        prochainesReglesRadios.forEach(radio => {
            radio.addEventListener('change', function() {
                if (this.value === 'mauvaise') {
                    triggerDependentLogic();
                }
            });
        });
    });
    </script>
</head>
<body>
<?php include __DIR__ . '/../../includes/navbar.php'; ?>
<div class="container-fluid">
<div class="row">
<?php if (!aRole('agent_recenseur')): ?>
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<?php endif; ?>
<main class="col-12 <?= aRole('agent_recenseur') ? '' : 'col-md' ?> px-md-4 py-4">

<div class="d-flex justify-content-between align-items-center pb-2 mb-4 border-bottom flex-wrap gap-2">
    <h1 class="h3 mb-0"><i class="bi bi-heart-pulse text-danger"></i> Questionnaire — Hygiène Menstruelle</h1>
    <div class="d-flex gap-2">
        <a href="<?= url('pages/rapports/hygiene-menstruelle.php') ?>" class="btn btn-outline-danger btn-sm">
            <i class="bi bi-bar-chart-line"></i> Rapport
        </a>
        <a href="<?= url('pages/enquetes/index.php') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Retour
        </a>
    </div>
</div>

<?php if ($succes): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="bi bi-check-circle-fill"></i> Questionnaire enregistré avec succès.
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>
<?php if ($flash): ?>
<div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
    <?= htmlspecialchars($flash['message']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>
<?php if (!empty($erreurs)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($erreurs as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="POST" autocomplete="off">
<input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

<!-- ── IDENTIFICATION ─────────────────────────────────────────────────── -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-danger text-white fw-semibold">
        <i class="bi bi-person-badge"></i> Identification
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-12 col-md-4">
                <label class="form-label">Campagne *</label>
                <select name="campagne_id" id="campagne_id" class="form-select" required>
                    <option value="">Choisir une campagne...</option>
                    <?php foreach ($campagnes as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['titre']) ?> — <?= htmlspecialchars($c['province_nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label">Établissement *</label>
                <select name="campagne_etablissement_id" id="ce_id" class="form-select" required disabled>
                    <option value="">Choisir d'abord une campagne</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Classe</label>
                <select name="classe" class="form-select">
                    <option value="">—</option>
                    <?php foreach (['6ème','5ème','4ème','3ème','2nde','1ère','Tle'] as $cl): ?>
                    <option value="<?= $cl ?>"><?= $cl ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Tranche d'âge</label>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach (['10-12','13-14','15-16','17-18','19-20','21+'] as $t): ?>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="tranche_age" value="<?= $t ?>" id="age_<?= str_replace('-', '_', $t) ?>">
                        <label class="form-check-label" for="age_<?= str_replace('-', '_', $t) ?>"><?= $t ?></label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label">Profession du père</label>
                <input type="text" name="profession_pere" class="form-control" placeholder="Fonctionnaire, Sans emploi…">
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label">Profession de la mère</label>
                <input type="text" name="profession_mere" class="form-control" placeholder="Commerçante, Sans emploi…">
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label">Tu vis avec</label>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach (['Les deux parents','Mère seule','Père seul','Tuteur/tutrice','Autre'] as $s): ?>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="situation_familiale" value="<?= $s ?>" id="sf_<?= md5($s) ?>">
                        <label class="form-check-label" for="sf_<?= md5($s) ?>"><?= $s ?></label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label">Nombre de personnes dans ta chambre</label>
                <input type="number" name="nb_personnes_chambre" class="form-control" min="1" max="10" placeholder="1-10">
            </div>
        </div>
    </div>
</div>

<!-- ── A. MÉNARCHE ───────────────────────────────────────────────────────── -->
<div class="card shadow-sm section-card s-menarche mb-4">
    <div class="card-header bg-danger bg-opacity-10 fw-semibold text-danger">
        A. MÉNARCHE — Premières règles
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-12 col-md-4">
                <div class="q-label">Âge lors des premières règles</div>
                <input type="number" name="age_premieres_regles" class="form-control" min="8" max="20" placeholder="Ex : 13">
            </div>
            <div class="col-12 col-md-4">
                <div class="q-label">Situation de handicap ?</div>
                <div class="d-flex gap-3">
                    <div class="form-check"><input class="form-check-input" type="radio" name="situation_handicap" value="oui" id="hand_oui"><label class="form-check-label" for="hand_oui">Oui</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="situation_handicap" value="non" id="hand_non"><label class="form-check-label" for="hand_non">Non</label></div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="q-label">Si oui, préciser</div>
                <input type="text" name="situation_handicap_detail" class="form-control" placeholder="Nature du handicap">
            </div>
        </div>
    </div>
</div>

<!-- ── B. CONNAISSANCES ──────────────────────────────────────────────────── -->
<div class="card shadow-sm section-card s-connais mb-4">
    <div class="card-header bg-info bg-opacity-10 fw-semibold text-info">
        B. CONNAISSANCES SUR L'HYGIÈNE MENSTRUELLE
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-12 col-md-4">
                <div class="q-label">Connaissance sur l'hygiène menstruelle</div>
                <div class="d-flex gap-3">
                    <div class="form-check"><input class="form-check-input" type="radio" name="connaissance_hygiene_men" value="oui" id="chm_oui"><label class="form-check-label" for="chm_oui">Oui</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="connaissance_hygiene_men" value="un_peu" id="chm_peu"><label class="form-check-label" for="chm_peu">Un peu</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="connaissance_hygiene_men" value="non" id="chm_non"><label class="form-check-label" for="chm_non">Non</label></div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="q-label">Connaissance des pratiques hygiéniques durant les règles</div>
                <div class="d-flex gap-3">
                    <div class="form-check"><input class="form-check-input" type="radio" name="connaissance_hygiene_pratiques" value="oui" id="chp_oui"><label class="form-check-label" for="chp_oui">Oui</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="connaissance_hygiene_pratiques" value="un_peu" id="chp_peu"><label class="form-check-label" for="chp_peu">Un peu</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="connaissance_hygiene_pratiques" value="non" id="chp_non"><label class="form-check-label" for="chp_non">Non</label></div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="q-label">Formation scolaire sur l'hygiène menstruelle</div>
                <div class="d-flex gap-3">
                    <div class="form-check"><input class="form-check-input" type="radio" name="formation_scolaire_hygiene" value="oui" id="fsh_oui"><label class="form-check-label" for="fsh_oui">Oui</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="formation_scolaire_hygiene" value="parfois" id="fsh_parfois"><label class="form-check-label" for="fsh_parfois">Parfois</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="formation_scolaire_hygiene" value="non" id="fsh_non"><label class="form-check-label" for="fsh_non">Non</label></div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="q-label">Connaissance du calcul du cycle menstruel ?</div>
                <div class="d-flex gap-3">
                    <div class="form-check"><input class="form-check-input" type="radio" name="connaissance_calcul_cycle" value="oui" id="cyc_oui"><label class="form-check-label" for="cyc_oui">Oui</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="connaissance_calcul_cycle" value="non" id="cyc_non"><label class="form-check-label" for="cyc_non">Non</label></div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="q-label">Type de cycle</div>
                <div class="d-flex gap-3">
                    <div class="form-check"><input class="form-check-input" type="radio" name="type_cycle" value="regulier" id="tc_reg"><label class="form-check-label" for="tc_reg">Régulier</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="type_cycle" value="irregulier" id="tc_irr"><label class="form-check-label" for="tc_irr">Irrégulier</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="type_cycle" value="ne_sait_pas" id="tc_ns"><label class="form-check-label" for="tc_ns">Ne sais pas</label></div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="q-label">Connaissance de la durée de votre cycle menstruel</div>
                <div class="d-flex gap-3">
                    <div class="form-check"><input class="form-check-input" type="radio" name="duree_cycle" value="ne_sait_pas" id="dc_ns"><label class="form-check-label" for="dc_ns">Je ne sais pas</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="duree_cycle" value="21-25" id="dc_21"><label class="form-check-label" for="dc_21">21-25</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="duree_cycle" value="26-29" id="dc_26"><label class="form-check-label" for="dc_26">26-29</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="duree_cycle" value="30-35" id="dc_30"><label class="form-check-label" for="dc_30">30-35</label></div>
                </div>
            </div>
            <div class="col-12 col-md-6">
                <div class="q-label">Si vous avez eu vos règles le 01 janvier 2026, à quelle date aurez-vous votre ovulation ?</div>
                <div class="d-flex gap-3">
                    <div class="form-check"><input class="form-check-input" type="radio" name="date_ovulation" value="bonne" id="ov_bonne"><label class="form-check-label" for="ov_bonne">Bonne réponse</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="date_ovulation" value="mauvaise" id="ov_mauvaise"><label class="form-check-label" for="ov_mauvaise">Mauvaise réponse</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="date_ovulation" value="ne_sait_pas" id="ov_ns"><label class="form-check-label" for="ov_ns">Je ne sais pas</label></div>
                </div>
            </div>
            <div class="col-12 col-md-6">
                <div class="q-label">Si vous avez eu vos règles le 01 janvier 2026, à quelle date aurez-vous vos prochaines règles ?</div>
                <div class="d-flex gap-3">
                    <div class="form-check"><input class="form-check-input" type="radio" name="date_prochaines_regles" value="bonne" id="pr_bonne"><label class="form-check-label" for="pr_bonne">Bonne réponse</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="date_prochaines_regles" value="mauvaise" id="pr_mauvaise"><label class="form-check-label" for="pr_mauvaise">Mauvaise réponse</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="date_prochaines_regles" value="ne_sait_pas" id="pr_ns"><label class="form-check-label" for="pr_ns">Je ne sais pas</label></div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="q-label">Méthodes de protection utilisées (plusieurs choix)</div>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach (['Serviettes hygiéniques','Protège-slip','Serviettes lavables','Tampon','Cup menstruelle','Chiffon / improvisation','Rien'] as $m): ?>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="methodes_utilisees[]" value="<?= htmlspecialchars($m) ?>" id="mu_<?= md5($m) ?>">
                        <label class="form-check-label" for="mu_<?= md5($m) ?>"><?= $m ?></label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="q-label">Mode d'obtention des protections</div>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach (['Parent','Donateur (à risque)','Achat personnel','École','Autre'] as $m): ?>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="mode_obtention_serviettes" value="<?= htmlspecialchars($m) ?>" id="mos_<?= md5($m) ?>">
                        <label class="form-check-label" for="mos_<?= md5($m) ?>"><?= $m ?></label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── C. INFRASTRUCTURE SCOLAIRE ───────────────────────────────────────── -->
<div class="card shadow-sm section-card s-ecole mb-4">
    <div class="card-header bg-warning bg-opacity-10 fw-semibold text-warning">
        C. INFRASTRUCTURE SCOLAIRE
    </div>
    <div class="card-body">
        <div class="row g-3">
            <?php
            $infra = [
                'toilettes_separees_ecole' => 'Toilettes séparées filles/garçons',
                'acces_eau_potable_ecole'  => 'Accès à l\'eau potable',
                'espace_dedie_regles'      => 'Espace dédié pour se changer',
                'toilette_handicap'        => 'Toilette pour personne handicapée',
            ];
            foreach ($infra as $name => $label): ?>
            <div class="col-6 col-md-4">
                <div class="q-label"><?= $label ?></div>
                <div class="d-flex gap-3">
                    <div class="form-check"><input class="form-check-input" type="radio" name="<?= $name ?>" value="oui" id="<?= $name ?>_oui"><label class="form-check-label" for="<?= $name ?>_oui">Oui</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="<?= $name ?>" value="non" id="<?= $name ?>_non"><label class="form-check-label" for="<?= $name ?>_non">Non</label></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- ── D. DIFFICULTÉS & ABSENTÉISME ─────────────────────────────────────── -->
<div class="card shadow-sm section-card s-difficulte mb-4">
    <div class="card-header bg-secondary bg-opacity-10 fw-semibold">
        D. DIFFICULTÉS DURANT LES RÈGLES ET ABSENTÉISME
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-12 col-md-4">
                <div class="q-label">Difficultés durant les règles</div>
                <div class="d-flex gap-3">
                    <div class="form-check"><input class="form-check-input" type="radio" name="difficultes_durant_regles" value="oui" id="ddr_oui"><label class="form-check-label" for="ddr_oui">Oui</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="difficultes_durant_regles" value="parfois" id="ddr_parfois"><label class="form-check-label" for="ddr_parfois">Parfois</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="difficultes_durant_regles" value="non" id="ddr_non"><label class="form-check-label" for="ddr_non">Non</label></div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="q-label">Types de difficultés (cocher)</div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="difficulte_douleurs" value="1" id="diff_doul"><label class="form-check-label" for="diff_doul">Douleurs</label></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="difficulte_manque_protections" value="1" id="diff_prot"><label class="form-check-label" for="diff_prot">Manque de protections</label></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="difficulte_absence_toilettes" value="1" id="diff_toil"><label class="form-check-label" for="diff_toil">Absence de toilettes adaptées</label></div>
            </div>
            <div class="col-12 col-md-4">
                <div class="q-label">Absentéisme durant les règles</div>
                <div class="d-flex gap-3">
                    <div class="form-check"><input class="form-check-input" type="radio" name="absenteisme_durant_regles" value="oui" id="adr_oui"><label class="form-check-label" for="adr_oui">Oui</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="absenteisme_durant_regles" value="parfois" id="adr_parfois"><label class="form-check-label" for="adr_parfois">Parfois</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="absenteisme_durant_regles" value="non" id="adr_non"><label class="form-check-label" for="adr_non">Non</label></div>
                </div>
                <div class="mt-2">
                    <label class="form-label small">Nombre de jours / cycle</label>
                    <input type="number" name="nb_jours_absence" class="form-control form-control-sm" min="0" max="30" placeholder="0">
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── E. TABOUS & CROYANCES ────────────────────────────────────────────── -->
<div class="card shadow-sm section-card s-tabou mb-4">
    <div class="card-header bg-dark bg-opacity-10 fw-semibold">
        E. TABOUS, CROYANCES ET SENSIBILISATION
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-12 col-md-4">
                <div class="q-label">Stéréotype et croyance sur le sujet des règles</div>
                <select name="stereotypes_croyances" class="form-select">
                    <option value="">—</option>
                    <option value="normal">Normal</option>
                    <option value="accepte">Accepté</option>
                    <option value="tabou">Tabou</option>
                </select>
            </div>
            <div class="col-12 col-md-4">
                <div class="q-label">A reçu une sensibilisation sur les règles ?</div>
                <div class="d-flex gap-3">
                    <div class="form-check"><input class="form-check-input" type="radio" name="sensibilisation_sur_regles" value="oui" id="sens_oui"><label class="form-check-label" for="sens_oui">Oui</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="sensibilisation_sur_regles" value="non" id="sens_non"><label class="form-check-label" for="sens_non">Non</label></div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="q-label">Année de la sensibilisation</div>
                <select name="annee_sensibilisation" class="form-select">
                    <option value="">—</option>
                    <?php for ($y = 2015; $y <= 2026; $y++): ?>
                    <option value="<?= $y ?>"><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-12 col-md-4">
                <div class="q-label">Interdits durant les règles ?</div>
                <div class="d-flex gap-3">
                    <div class="form-check"><input class="form-check-input" type="radio" name="interdits_durant_regles" value="oui" id="int_oui"><label class="form-check-label" for="int_oui">Oui</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="interdits_durant_regles" value="non" id="int_non"><label class="form-check-label" for="int_non">Non</label></div>
                </div>
                <input type="text" name="interdits_details" class="form-control form-control-sm mt-2" placeholder="Lesquels ?">
            </div>
        </div>
    </div>
</div>

<!-- ── F. PRÉCARITÉ MENSTRUELLE ──────────────────────────────────────────── -->
<div class="card shadow-sm section-card s-precarite mb-4">
    <div class="card-header bg-warning bg-opacity-25 fw-semibold" style="border-color:#fd7e14">
        F. PRÉCARITÉ MENSTRUELLE
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-12 col-md-4">
                <div class="q-label">Au cours des 12 derniers mois, vous est-il arrivé de ne pas pouvoir acheter de protection hygiénique par manque d'argent ?</div>
                <select name="absence_protection_manque_argent" class="form-select">
                    <option value="">—</option>
                    <option value="jamais">Jamais</option>
                    <option value="rarement">Rarement</option>
                    <option value="regulierement">Régulièrement</option>
                    <option value="chaque_cycle">À chaque cycle</option>
                </select>
            </div>
            <div class="col-12 col-md-4">
                <div class="q-label">Recours à des substituts par manque de moyens</div>
                <select name="recours_substitution" class="form-select">
                    <option value="">—</option>
                    <option value="oui">Oui</option>
                    <option value="non">Non</option>
                </select>
            </div>
            <div class="col-12 col-md-4">
                <div class="q-label">Anxiété liée au manque de protection</div>
                <select name="anxiete_manque_moyens" class="form-select">
                    <option value="">—</option>
                    <option value="jamais">Jamais</option>
                    <option value="parfois">Parfois</option>
                    <option value="souvent">Souvent</option>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- ── SOUMETTRE ─────────────────────────────────────────────────────────── -->
<div class="d-flex gap-3 mb-5">
    <button type="submit" class="btn btn-danger btn-lg px-5">
        <i class="bi bi-check-lg"></i> Enregistrer le questionnaire
    </button>
    <a href="<?= url('pages/enquetes/index.php') ?>" class="btn btn-outline-secondary btn-lg">Annuler</a>
</div>

</form>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('campagne_id')?.addEventListener('change', function() {
    const campId = this.value;
    const sel = document.getElementById('ce_id');
    if (!campId) { sel.innerHTML = '<option value="">Choisir d\'abord une campagne</option>'; sel.disabled = true; return; }
    fetch('<?= APP_URL ?>/api/etablissements-campagne.php?campagne_id=' + campId)
        .then(r => r.json())
        .then(data => {
            sel.innerHTML = '<option value="">Choisir un établissement...</option>';
            data.forEach(e => {
                sel.innerHTML += `<option value="${e.campagne_etablissement_id}">${e.etablissement_nom} — ${e.etablissement_ville}</option>`;
            });
            sel.disabled = false;
        });
});
</script>
</main>
</div><!-- row -->
</div><!-- container-fluid -->
</body>
</html>
