<?php
/**
 * Saisie rapide Hygiène Menstruelle
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();

global $pdo;
$utilisateur = getUtilisateurConnecte();

$erreurs = [];

// Récupérer les campagnes de type hygiene_menstruelle
if (aRole('admin_national')) {
    $campagnes = $pdo->query("SELECT c.*, p.nom as province_nom 
                              FROM campagnes c 
                              LEFT JOIN provinces p ON c.province_id = p.id
                              WHERE c.type_enquete = 'hygiene_menstruelle' AND c.statut IN ('active', 'preparation')
                              ORDER BY c.periode_debut DESC")->fetchAll();
} else {
    $stmt = $pdo->prepare("SELECT c.*, p.nom as province_nom 
                          FROM campagnes c 
                          LEFT JOIN provinces p ON c.province_id = p.id
                          WHERE c.type_enquete = 'hygiene_menstruelle' 
                          AND c.statut IN ('active', 'preparation')
                          AND (c.province_id = ? OR (c.province_id IS NULL AND EXISTS (
                              SELECT 1 FROM campagne_provinces cp WHERE cp.campagne_id = c.id AND cp.province_id = ?
                          )))
                          ORDER BY c.periode_debut DESC");
    $stmt->execute([$utilisateur['province_id'], $utilisateur['province_id']]);
    $campagnes = $stmt->fetchAll();
}

function genererCodeHygiene($pdo, $annee) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM reponses_hygiene_menstruelle WHERE YEAR(date_saisie) = ?");
    $stmt->execute([$annee]);
    $count = (int)$stmt->fetchColumn() + 1;
    do {
        $code = sprintf('HM-%d-%04d', $annee, $count);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM reponses_hygiene_menstruelle WHERE code = ?");
        $stmt->execute([$code]);
        $existe = $stmt->fetchColumn() > 0;
        if ($existe) $count++;
    } while ($existe);
    return $code;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifierCsrfToken($_POST['csrf_token'] ?? '')) {
        $erreurs[] = "Jeton de sécurité invalide. Veuillez recharger la page.";
    } else {
        $campagne_etablissement_id = (int)($_POST['campagne_etablissement_id'] ?? 0);
        $date_saisie = $_POST['date_enquete'] ?? date('Y-m-d');
        $annee = (int)date('Y', strtotime($date_saisie));
        $classe  = trim($_POST['classe'] ?? '');

        if ($campagne_etablissement_id === 0) $erreurs[] = "L'établissement est obligatoire";
        if (empty($date_saisie)) $erreurs[] = "La date est obligatoire";

        if (empty($erreurs)) {
            // Résoudre province_id / ville_id / etablissement_id depuis campagne_etablissement_id
            $stmt = $pdo->prepare("SELECT e.id as etab_id, e.ville_id, e.province_id
                                   FROM campagne_etablissements ce
                                   JOIN etablissements e ON ce.etablissement_id = e.id
                                   WHERE ce.id = ?");
            $stmt->execute([$campagne_etablissement_id]);
            $etab_info = $stmt->fetch();

            $code = genererCodeHygiene($pdo, $annee);

            // Mapping POST hm_* → colonnes table
            $col_map = [
                'hm_menarche_oui'             => 'connaissance_hygiene_men',
                'hm_age_menarche_moins_10'    => 'age_premieres_regles',
                'hm_utilise_oui'              => 'methodes_utilisees',
                'hm_acces_trop_cher'          => 'absence_protection_manque_argent',
                'hm_toilettes_adaptees_oui'   => 'toilettes_separees_ecole',
                'hm_eau_disponible_oui'       => 'acces_eau_potable_ecole',
                'hm_absence_regles_oui'       => 'absenteisme_durant_regles',
                'hm_manque_cours_oui'         => 'nb_jours_absence_par_regles',
                'hm_douleurs_oui'             => 'difficulte_douleurs',
                'hm_tabou_parler_oui'         => 'stereotypes_croyances',
                'hm_besoin_education_oui'     => 'sensibilisation_sur_regles',
            ];

            $stmt = $pdo->prepare(
                "INSERT INTO reponses_hygiene_menstruelle
                 (code, campagne_etablissement_id, date_saisie, saisi_par,
                  province_id, ville_id, etablissement_id, classe,
                  connaissance_hygiene_men, difficulte_douleurs,
                  difficulte_manque_protections, difficulte_absence_toilettes,
                  toilettes_separees_ecole, acces_eau_potable_ecole,
                  absenteisme_durant_regles, sensibilisation_sur_regles,
                  absence_protection_manque_argent)
                 VALUES (?,?,?,?, ?,?,?,?, ?,?, ?,?, ?,?, ?,?, ?)"
            );
            $stmt->execute([
                $code, $campagne_etablissement_id, $date_saisie, getUtilisateurId(),
                $etab_info['province_id'] ?? null,
                $etab_info['ville_id']    ?? null,
                $etab_info['etab_id']     ?? null,
                $classe ?: null,
                // Indicateurs binaires (1/0)
                (int)(($_POST['hm_menarche_oui'] ?? 0) > 0),
                (int)(($_POST['hm_douleurs_oui'] ?? 0) > 0),
                (int)(($_POST['hm_acces_trop_cher'] ?? 0) > 0),
                (int)(($_POST['hm_toilettes_adaptees_non'] ?? 0) > 0),
                (int)(($_POST['hm_toilettes_adaptees_oui'] ?? 0) > 0),
                (int)(($_POST['hm_eau_disponible_oui'] ?? 0) > 0),
                ($_POST['hm_absence_regles_oui'] ?? 0) > 0 ? 'oui' : 'non',
                (int)(($_POST['hm_besoin_education_oui'] ?? 0) > 0),
                ($_POST['hm_acces_trop_cher'] ?? 0) > 0 ? 'regulierement' : null,
            ]);

            $pdo->prepare("UPDATE campagne_etablissements SET statut = 'complete' WHERE id = ?")
                ->execute([$campagne_etablissement_id]);
            logAction('hygiene_saisie', (int)$pdo->lastInsertId(), 'hygiene_menstruelle');
            setFlashMessage("Saisie $code enregistrée avec succès !", 'success');
            rediriger('pages/enquetes/index.php');
        }
    }
}

$csrf_token = genererCsrfToken();
$flash = getFlashMessage();

// Sections des questions hygiène menstruelle
$sections = [
    'menarche' => ['titre' => 'A. MÉNARCHE (Premières règles)', 'color' => 'danger', 'questions' => [
        ['num' => 'Q1', 'texte' => 'Avez-vous déjà eu vos règles ?', 'type' => 'binaire', 'champs' => ['hm_menarche_oui', 'hm_menarche_non']],
        ['num' => 'Q2', 'texte' => 'Quel âge aviez-vous lors de la première règle ?', 'type' => 'options', 'champs' => [
            'hm_age_menarche_moins_10' => '< 10 ans',
            'hm_age_menarche_10_11' => '10-11',
            'hm_age_menarche_12_13' => '12-13',
            'hm_age_menarche_14_15' => '14-15',
            'hm_age_menarche_plus_15' => '> 15',
            'hm_age_menarche_ns' => 'NSP'
        ]]
    ]],
    'connaissances' => ['titre' => 'B. CONNAISSANCES', 'color' => 'info', 'questions' => [
        ['num' => 'Q3', 'texte' => 'Connaissez-vous les protections hygiéniques suivantes ? (plusieurs)', 'type' => 'checkbox', 'champs' => [
            'hm_connait_protege_slip' => 'Protège-slip',
            'hm_connait_serviette_jettable' => 'Serviette jettable',
            'hm_connait_serviette_lavable' => 'Serviette lavable',
            'hm_connait_cup' => 'Cup',
            'hm_connait_tampon' => 'Tampon',
            'hm_connait_autre' => 'Autre'
        ]]
    ]],
    'utilisation' => ['titre' => 'C. UTILISATION ACTUELLE', 'color' => 'primary', 'questions' => [
        ['num' => 'Q4', 'texte' => 'Utilisez-vous actuellement une protection ?', 'type' => 'binaire', 'champs' => ['hm_utilise_oui', 'hm_utilise_non']],
        ['num' => 'Q5', 'texte' => 'Quelle(s) protection(s) utilisez-vous ? (plusieurs)', 'type' => 'checkbox', 'champs' => [
            'hm_protege_slip' => 'Protège-slip',
            'hm_serviette_jettable' => 'Serv. jettable',
            'hm_serviette_lavable' => 'Serv. lavable',
            'hm_cup' => 'Cup',
            'hm_tampon' => 'Tampon',
            'hm_chiffon' => 'Chiffon',
            'hm_coton' => 'Coton',
            'hm_autre_materiel' => 'Autre'
        ]]
    ]],
    'acces' => ['titre' => 'D. ACCÈS ET DISPONIBILITÉ', 'color' => 'success', 'questions' => [
        ['num' => 'Q6', 'texte' => 'Quels obstacles rencontrez-vous ?', 'type' => 'checkbox', 'champs' => [
            'hm_acces_facile' => 'Pas d\'obstacle',
            'hm_acces_difficile' => 'Difficile d\'accès',
            'hm_acces_trop_cher' => 'Trop cher',
            'hm_acces_manque_info' => 'Manque d\'info',
            'hm_acces_pas_besoin' => 'Pas besoin'
        ]],
        ['num' => 'Q7', 'texte' => 'Où achetez-vous vos protections ?', 'type' => 'checkbox', 'champs' => [
            'hm_achat_pharmacie' => 'Pharmacie',
            'hm_achat_supermarche' => 'Supermarché',
            'hm_achat_boutique' => 'Boutique',
            'hm_achat_ecole' => 'À l\'école',
            'hm_achat_autre' => 'Autre'
        ]]
    ]],
    'ecole' => ['titre' => 'E. GESTION À L\'ÉCOLE', 'color' => 'warning', 'questions' => [
        ['num' => 'Q8', 'texte' => 'L\'école dispose-t-elle de toilettes adaptées ?', 'type' => 'binaire', 'champs' => ['hm_toilettes_adaptees_oui', 'hm_toilettes_adaptees_non']],
        ['num' => 'Q9', 'texte' => 'Y a-t-il de l\'eau disponible ?', 'type' => 'binaire', 'champs' => ['hm_eau_disponible_oui', 'hm_eau_disponible_non']],
        ['num' => 'Q10', 'texte' => 'Y a-t-il des poubelles ?', 'type' => 'binary', 'champs' => ['hm_poubelles_oui', 'hm_poubelles_non']],
        ['num' => 'Q11', 'texte' => 'Y a-t-il du savon ?', 'type' => 'binaire', 'champs' => ['hm_savons_oui', 'hm_savons_non']],
        ['num' => 'Q12', 'texte' => 'L\'école distribue-t-elle des serviettes ?', 'type' => 'binaire', 'champs' => ['hm_serviettes_stock_oui', 'hm_serviettes_stock_non']],
        ['num' => 'Q13', 'texte' => 'Vous êtes-vous déjà absentée pendant les règles ?', 'type' => 'binaire', 'champs' => ['hm_absence_regles_oui', 'hm_absence_regles_non']]
    ]],
    'scolarite' => ['titre' => 'F. IMPACT SUR LA SCOLARITÉ', 'color' => 'secondary', 'questions' => [
        ['num' => 'Q14', 'texte' => 'Avez-vous déjà manqué des cours ?', 'type' => 'binaire', 'champs' => ['hm_manque_cours_oui', 'hm_manque_cours_non']],
        ['num' => 'Q15', 'texte' => 'Votre concentration est-elle affectée ?', 'type' => 'binaire', 'champs' => ['hm_concentration_mal', 'hm_concentration_bien']],
        ['num' => 'Q16', 'texte' => 'Votre participation en classe ?', 'type' => 'binaire', 'champs' => ['hm_participation_mal', 'hm_participation_bien']],
        ['num' => 'Q17', 'texte' => 'Vous abstenez-vous du sport ?', 'type' => 'binaire', 'champs' => ['hm_sport_abstention_oui', 'hm_sport_abstention_non']]
    ]],
    'soutien' => ['titre' => 'G. SOUTIEN ET INFORMATION', 'color' => 'primary', 'questions' => [
        ['num' => 'Q18', 'texte' => 'Avez-vous parlé à vos parents ?', 'type' => 'binaire', 'champs' => ['hm_info_parents_oui', 'hm_info_parents_non']],
        ['num' => 'Q19', 'texte' => 'À un médecin/infirmier ?', 'type' => 'binaire', 'champs' => ['hm_info_medecin_oui', 'hm_info_medecin_non']],
        ['num' => 'Q20', 'texte' => 'À un(e) professeur ?', 'type' => 'binaire', 'champs' => ['hm_info_prof_oui', 'hm_info_prof_non']],
        ['num' => 'Q21', 'texte' => 'À vos amies ?', 'type' => 'binaire', 'champs' => ['hm_info_amis_oui', 'hm_info_amis_non']],
        ['num' => 'Q22', 'texte' => 'Via internet ?', 'type' => 'binaire', 'champs' => ['hm_info_internet_oui', 'hm_info_internet_non']],
        ['num' => 'Q23', 'texte' => 'Avez-vous fait un contrôle médical ?', 'type' => 'binaire', 'champs' => ['hm_verification_medical_oui', 'hm_verification_medical_non']]
    ]],
    'sante' => ['titre' => 'H. PROBLÈMES DE SANTÉ', 'color' => 'danger', 'questions' => [
        ['num' => 'Q24', 'texte' => 'Avez-vous des douleurs pendant les règles ?', 'type' => 'binaire', 'champs' => ['hm_douleurs_oui', 'hm_douleurs_non']],
        ['num' => 'Q25', 'texte' => 'Cela impacte-t-il vos activités ?', 'type' => 'binaire', 'champs' => ['hm_douleurs_impact_oui', 'hm_douleurs_impact_non']],
        ['num' => 'Q26', 'texte' => 'Prenez-vous des médicaments ?', 'type' => 'binaire', 'champs' => ['hm_medicaments_oui', 'hm_medicaments_non']],
        ['num' => 'Q27', 'texte' => 'Avez-vous déjà eu des infections ?', 'type' => 'binaire', 'champs' => ['hm_infections_oui', 'hm_infections_non']],
        ['num' => 'Q28', 'texte' => 'Avez-vous consulté pour cela ?', 'type' => 'binaire', 'champs' => ['hm_consultation_oui', 'hm_consultation_non']]
    ]],
    'tabou' => ['titre' => 'I. TABOU ET DISCRIMINATION', 'color' => 'dark', 'questions' => [
        ['num' => 'Q29', 'texte' => 'Est-ce tabou d\'en parler ?', 'type' => 'binaire', 'champs' => ['hm_tabou_parler_oui', 'hm_tabou_parler_non']],
        ['num' => 'Q30', 'texte' => 'Vous sentez-vous embarrassée ?', 'type' => 'binaire', 'champs' => ['hm_embarras_oui', 'hm_embarras_non']],
        ['num' => 'Q31', 'texte' => 'Avez-vous subi des moqueries ?', 'type' => 'binaire', 'champs' => ['hm_moqueries_oui', 'hm_moqueries_non']],
        ['num' => 'Q32', 'texte' => 'Une exclusion sociale ?', 'type' => 'binaire', 'champs' => ['hm_exclusion_oui', 'hm_exclusion_non']],
        ['num' => 'Q33', 'texte' => 'Souhaitez-vous plus d\'éducation ?', 'type' => 'binaire', 'champs' => ['hm_besoin_education_oui', 'hm_besoin_education_non']]
    ]]
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hygiène Menstruelle - Saisie</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
    <style>
        .saisie-container { max-width: 1000px; margin: 0 auto; }
        .q-card { background: #fff; border-radius: 8px; padding: 1rem; margin-bottom: 0.75rem; border: 1px solid #e9ecef; }
        .q-num { background: #dc3545; color: white; padding: 0.2rem 0.5rem; border-radius: 4px; font-size: 0.8rem; font-weight: bold; }
        .counter-btn { width: 32px; height: 32px; border-radius: 50%; border: none; background: #e9ecef; font-weight: bold; }
        .counter-input { width: 50px; text-align: center; border: 2px solid #e9ecef; border-radius: 6px; font-weight: bold; }
        .section-header { cursor: pointer; }
        .sticky-info { position: fixed; bottom: 20px; right: 20px; background: white; padding: 1rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.15); z-index: 1000; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    <div class="container-fluid">
        <div class="row">
            <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
            <main class="col-12 col-md px-md-4 py-4">
                <div class="saisie-container">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h4><i class="bi bi-heart-pulse text-danger"></i> Hygiène Menstruelle</h4>
                            <small class="text-muted">Enquête filles - Saisie des totaux</small>
                        </div>
                        <a href="<?= url('pages/enquetes/index.php') ?>" class="btn btn-outline-secondary btn-sm">Retour</a>
                    </div>
                    
                    <?php if ($flash): ?>
                    <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show"><?= $flash['text'] ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
                    <?php endif; ?>
                    
                    <?php if (!empty($erreurs)): ?>
                    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($erreurs as $e): ?><li><?= $e ?></li><?php endforeach; ?></ul></div>
                    <?php endif; ?>
                    
                    <form method="POST" id="hmForm">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        
                        <!-- Infos de base -->
                        <div class="card mb-3 border-danger">
                            <div class="card-header bg-danger text-white">Informations</div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-12 col-md-4">
                                        <label class="form-label small">Campagne *</label>
                                        <select name="campagne_id" id="campagne_id" class="form-select form-select-sm" required>
                                            <option value="">Choisir...</option>
                                            <?php foreach ($campagnes as $c): ?>
                                            <option value="<?= $c['id'] ?>"><?= nettoyer($c['titre']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label small">Établissement *</label>
                                        <select name="campagne_etablissement_id" id="etablissement_id" class="form-select form-select-sm" required disabled>
                                            <option value="">Choisir d'abord une campagne</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-2">
                                        <label class="form-label small">Date *</label>
                                        <input type="date" name="date_enquete" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                    <div class="col-12 col-md-2">
                                        <label class="form-label small">Effectif filles *</label>
                                        <input type="number" name="effectif_enquete" id="effectif_enquete" class="form-control form-control-sm" min="1" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Sections -->
                        <?php foreach ($sections as $key => $section): ?>
                        <div class="card mb-3">
                            <div class="card-header bg-<?= $section['color'] ?> text-white section-header" data-bs-toggle="collapse" data-bs-target="#sec<?= $key ?>">
                                <strong><?= $section['titre'] ?></strong>
                            </div>
                            <div class="collapse show" id="sec<?= $key ?>">
                                <div class="card-body">
                                    <?php foreach ($section['questions'] as $q): ?>
                                    <div class="q-card">
                                        <div class="mb-2"><span class="q-num"><?= $q['num'] ?></span> <span class="ms-2"><?= $q['texte'] ?></span></div>
                                        
                                        <?php if ($q['type'] === 'binaire'): ?>
                                        <div class="d-flex gap-4">
                                            <?php foreach ($q['champs'] as $champ): ?>
                                            <div class="d-flex align-items-center gap-2">
                                                <button type="button" class="counter-btn" onclick="adjust('<?= $champ ?>', -1)">-</button>
                                                <input type="number" name="<?= $champ ?>" id="<?= $champ ?>" class="counter-input" min="0" value="0" onchange="updateTotal()">
                                                <button type="button" class="counter-btn" onclick="adjust('<?= $champ ?>', 1)">+</button>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php elseif ($q['type'] === 'options'): ?>
                                        <div class="row g-2">
                                            <?php foreach ($q['champs'] as $champ => $label): ?>
                                            <div class="col-md-2 col-4 text-center">
                                                <label class="small"><?= $label ?></label>
                                                <div class="d-flex align-items-center justify-content-center gap-1">
                                                    <button type="button" class="counter-btn" style="width:26px;height:26px;" onclick="adjust('<?= $champ ?>', -1)">-</button>
                                                    <input type="number" name="<?= $champ ?>" id="<?= $champ ?>" class="counter-input" style="width:40px;" min="0" value="0">
                                                    <button type="button" class="counter-btn" style="width:26px;height:26px;" onclick="adjust('<?= $champ ?>', 1)">+</button>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php elseif ($q['type'] === 'checkbox'): ?>
                                        <div class="row g-2">
                                            <?php foreach ($q['champs'] as $champ => $label): ?>
                                            <div class="col-md-3 col-6">
                                                <div class="border rounded p-2">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" id="check_<?= $champ ?>" onchange="toggle('<?= $champ ?>')">
                                                        <label class="form-check-label small"><?= $label ?></label>
                                                    </div>
                                                    <div class="d-flex align-items-center gap-1 mt-1" id="wrap_<?= $champ ?>" style="opacity:0.5">
                                                        <button type="button" class="counter-btn" style="width:24px;height:24px;" onclick="adjust('<?= $champ ?>', -1)" disabled>-</button>
                                                        <input type="number" name="<?= $champ ?>" id="<?= $champ ?>" class="counter-input" style="width:40px;" min="0" value="0" readonly>
                                                        <button type="button" class="counter-btn" style="width:24px;height:24px;" onclick="adjust('<?= $champ ?>', 1)" disabled>+</button>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <div class="d-grid gap-2 mb-5">
                            <button type="submit" class="btn btn-danger btn-lg"><i class="bi bi-check-lg"></i> Enregistrer</button>
                            <a href="<?= url('pages/enquetes/index.php') ?>" class="btn btn-outline-secondary">Annuler</a>
                        </div>
                    </form>
                </div>
                
                <div class="sticky-info">
                    <small class="text-muted">Total saisi</small>
                    <div class="h4 mb-0" id="stickyTotal">0</div>
                    <small class="text-muted">/ <span id="stickyEffectif">0</span></small>
                    <div class="progress mt-2" style="height: 6px;">
                        <div class="progress-bar bg-danger" id="stickyBar" style="width: 0%"></div>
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
    function toggle(id) {
        const check = document.getElementById('check_' + id);
        const input = document.getElementById(id);
        const wrap = document.getElementById('wrap_' + id);
        const btns = wrap.querySelectorAll('.counter-btn');
        if (check.checked) {
            input.readOnly = false; btns.forEach(b => b.disabled = false); wrap.style.opacity = '1';
        } else {
            input.value = 0; input.readOnly = true; btns.forEach(b => b.disabled = true); wrap.style.opacity = '0.5';
        }
        updateTotal();
    }
    function updateTotal() {
        let total = 0;
        document.querySelectorAll('input[type="number"]').forEach(i => { if (i.id !== 'effectif_enquete') total += parseInt(i.value) || 0; });
        const effectif = parseInt(document.getElementById('effectif_enquete')?.value) || 0;
        document.getElementById('stickyTotal').textContent = total;
        document.getElementById('stickyEffectif').textContent = effectif;
        if (effectif > 0) document.getElementById('stickyBar').style.width = Math.min((total / effectif) * 100, 100) + '%';
    }
    document.getElementById('campagne_id')?.addEventListener('change', function() {
        const campId = this.value, sel = document.getElementById('etablissement_id');
        if (!campId) { sel.innerHTML = '<option value="">...</option>'; sel.disabled = true; return; }
        fetch('<?= APP_URL ?>/api/etablissements-campagne.php?campagne_id=' + campId).then(r => r.json()).then(data => {
            sel.innerHTML = '<option value="">Choisir...</option>';
            data.forEach(e => sel.innerHTML += `<option value="${e.campagne_etablissement_id}">${e.etablissement_nom}</option>`);
            sel.disabled = false;
        });
    });
    document.getElementById('effectif_enquete')?.addEventListener('input', updateTotal);
    </script>
</body>
</html>
