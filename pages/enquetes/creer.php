<?php
/**
 * Saisie d'une nouvelle enquête
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();

global $pdo;
$utilisateur = getUtilisateurConnecte();
$erreurs = [];

// Récupérer les campagnes disponibles selon le rôle
if (aRoleParmi(['admin_national', 'agent_recenseur'])) {
    // Admin et agents recenseurs voient toutes les campagnes actives
    $campagnes = $pdo->query("SELECT c.*, COALESCE(p.nom,'Nationale') as province_nom 
                              FROM campagnes c 
                              LEFT JOIN provinces p ON c.province_id = p.id 
                              WHERE c.statut IN ('active', 'preparation')
                              ORDER BY c.periode_debut DESC")->fetchAll();
} elseif (aRole('coordinateur_provincial')) {
    $stmt = $pdo->prepare("SELECT c.*, p.nom as province_nom 
                          FROM campagnes c 
                          JOIN provinces p ON c.province_id = p.id 
                          WHERE c.province_id = ? AND c.statut IN ('active', 'preparation')
                          ORDER BY c.periode_debut DESC");
    $stmt->execute([$utilisateur['province_id']]);
    $campagnes = $stmt->fetchAll();
} else {
    // Point focal - voir les campagnes de son établissement
    $stmt = $pdo->prepare("SELECT c.*, p.nom as province_nom 
                          FROM campagnes c 
                          JOIN provinces p ON c.province_id = p.id 
                          JOIN campagne_etablissements ce ON c.id = ce.campagne_id 
                          WHERE ce.etablissement_id = ? AND ce.point_focal_id = ?
                          AND c.statut IN ('active', 'preparation')
                          ORDER BY c.periode_debut DESC");
    $stmt->execute([$utilisateur['etablissement_id'], $utilisateur['id']]);
    $campagnes = $stmt->fetchAll();
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validation
    $campagne_etablissement_id = (int)($_POST['campagne_etablissement_id'] ?? 0);
    $date_enquete = $_POST['date_enquete'] ?? '';
    
    if ($campagne_etablissement_id === 0) {
        $erreurs[] = "Veuillez sélectionner une campagne et un établissement";
    }
    if (empty($date_enquete)) {
        $erreurs[] = "La date de l'enquête est obligatoire";
    }
    
    // Vérifier que l'utilisateur a le droit sur ce couple campagne/établissement
    if ($campagne_etablissement_id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM campagne_etablissements WHERE id = ?");
        $stmt->execute([$campagne_etablissement_id]);
        $ce = $stmt->fetch();
        
        if (!$ce) {
            $erreurs[] = "Campagne/établissement invalide";
        } elseif (aRole('point_focal') && $ce['point_focal_id'] != $utilisateur['id']) {
            $erreurs[] = "Vous n'êtes pas point focal de cet établissement";
        }
    }
    
    if (empty($erreurs)) {
        // Préparer les données
        $data = [
            'campagne_etablissement_id' => $campagne_etablissement_id,
            'date_enquete' => $date_enquete,
            'type_echantillonnage' => $_POST['type_echantillonnage'] ?? 'aleatoire_simple',
            'effectif_total_population' => (int)($_POST['effectif_total_population'] ?? 0),
            'effectif_enquete' => (int)($_POST['effectif_enquete'] ?? 0),
            'taux_reponse' => (float)($_POST['taux_reponse'] ?? 0),
            
            // Sexe
            'nb_garcons' => (int)($_POST['nb_garcons'] ?? 0),
            'nb_filles' => (int)($_POST['nb_filles'] ?? 0),
            
            // Âge
            'nb_moins_13' => (int)($_POST['nb_moins_13'] ?? 0),
            'nb_13_15' => (int)($_POST['nb_13_15'] ?? 0),
            'nb_16_18' => (int)($_POST['nb_16_18'] ?? 0),
            'nb_plus_18' => (int)($_POST['nb_plus_18'] ?? 0),
            
            // Niveau
            'nb_seconde' => (int)($_POST['nb_seconde'] ?? 0),
            'nb_premiere' => (int)($_POST['nb_premiere'] ?? 0),
            'nb_terminale' => (int)($_POST['nb_terminale'] ?? 0),
            'nb_autre_niveau' => (int)($_POST['nb_autre_niveau'] ?? 0),
            
            // Tabac
            'tabac_experimente_nb' => (int)($_POST['tabac_experimente_nb'] ?? 0),
            'tabac_fumeur_actif_nb' => (int)($_POST['tabac_fumeur_actif_nb'] ?? 0),
            'tabac_fumeur_occasionnel_nb' => (int)($_POST['tabac_fumeur_occasionnel_nb'] ?? 0),
            'tabac_fumeur_regulier_nb' => (int)($_POST['tabac_fumeur_regulier_nb'] ?? 0),
            'tabac_age_initiation' => (float)($_POST['tabac_age_initiation'] ?? 0),
            
            // Chicha
            'chicha_experimente_nb' => (int)($_POST['chicha_experimente_nb'] ?? 0),
            'chicha_fumeur_actif_nb' => (int)($_POST['chicha_fumeur_actif_nb'] ?? 0),
            'chicha_fumeur_occasionnel_nb' => (int)($_POST['chicha_fumeur_occasionnel_nb'] ?? 0),
            'chicha_fumeur_regulier_nb' => (int)($_POST['chicha_fumeur_regulier_nb'] ?? 0),
            
            // Puff
            'puff_experimente_nb' => (int)($_POST['puff_experimente_nb'] ?? 0),
            'puff_fumeur_actif_nb' => (int)($_POST['puff_fumeur_actif_nb'] ?? 0),
            'puff_fumeur_occasionnel_nb' => (int)($_POST['puff_fumeur_occasionnel_nb'] ?? 0),
            'puff_fumeur_regulier_nb' => (int)($_POST['puff_fumeur_regulier_nb'] ?? 0),
            
            // Vape
            'vape_experimente_nb' => (int)($_POST['vape_experimente_nb'] ?? 0),
            'vape_fumeur_actif_nb' => (int)($_POST['vape_fumeur_actif_nb'] ?? 0),
            'vape_fumeur_occasionnel_nb' => (int)($_POST['vape_fumeur_occasionnel_nb'] ?? 0),
            'vape_fumeur_regulier_nb' => (int)($_POST['vape_fumeur_regulier_nb'] ?? 0),
            
            // Kobolo
            'kobolo_experimente_nb' => (int)($_POST['kobolo_experimente_nb'] ?? 0),
            'kobolo_consommateur_actif_nb' => (int)($_POST['kobolo_consommateur_actif_nb'] ?? 0),
            'kobolo_consommateur_occasionnel_nb' => (int)($_POST['kobolo_consommateur_occasionnel_nb'] ?? 0),
            'kobolo_consommateur_regulier_nb' => (int)($_POST['kobolo_consommateur_regulier_nb'] ?? 0),
            
            // Cannabis
            'cannabis_experimente_nb' => (int)($_POST['cannabis_experimente_nb'] ?? 0),
            'cannabis_consommateur_actif_nb' => (int)($_POST['cannabis_consommateur_actif_nb'] ?? 0),
            'cannabis_consommateur_occasionnel_nb' => (int)($_POST['cannabis_consommateur_occasionnel_nb'] ?? 0),
            'cannabis_consommateur_regulier_nb' => (int)($_POST['cannabis_consommateur_regulier_nb'] ?? 0),
            
            // Autres
            'autres_substances' => $_POST['autres_substances'] ?? '',
            
            // Tabagisme passif
            'tabagisme_passif_expose_nb' => (int)($_POST['tabagisme_passif_expose_nb'] ?? 0),
            'tabagisme_passif_lieu_interieur_nb' => (int)($_POST['tabagisme_passif_lieu_interieur_nb'] ?? 0),
            'tabagisme_passif_lieu_exterieur_nb' => (int)($_POST['tabagisme_passif_lieu_exterieur_nb'] ?? 0),
            
            // Accessibilité
            'acces_facile_tabac_nb' => (int)($_POST['acces_facile_tabac_nb'] ?? 0),
            'acces_facile_chicha_nb' => (int)($_POST['acces_facile_chicha_nb'] ?? 0),
            'acces_facile_puff_nb' => (int)($_POST['acces_facile_puff_nb'] ?? 0),
            'acces_facile_kobolo_nb' => (int)($_POST['acces_facile_kobolo_nb'] ?? 0),
            
            // Sevrage
            'sevrage_tente_nb' => (int)($_POST['sevrage_tente_nb'] ?? 0),
            'sevrage_souhaite_aide_nb' => (int)($_POST['sevrage_souhaite_aide_nb'] ?? 0),
            
            // Méthodologie
            'questionnaire_type' => $_POST['questionnaire_type'] ?? 'papier',
            'nb_questionnaires_distribues' => (int)($_POST['nb_questionnaires_distribues'] ?? 0),
            'nb_questionnaires_recuperes' => (int)($_POST['nb_questionnaires_recuperes'] ?? 0),
            'nb_questionnaires_exploitable' => (int)($_POST['nb_questionnaires_exploitable'] ?? 0),
            
            // Observations
            'observations_methodologie' => $_POST['observations_methodologie'] ?? '',
            'observations_resultats' => $_POST['observations_resultats'] ?? '',
            'recommandations' => $_POST['recommandations'] ?? '',
            
            'saisi_par' => $utilisateur['id']
        ];
        
        // Construire la requête INSERT
        $fields = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $values = array_values($data);
        
        $stmt = $pdo->prepare("INSERT INTO enquetes ($fields) VALUES ($placeholders)");
        
        if ($stmt->execute($values)) {
            $enquete_id = $pdo->lastInsertId();
            
            // Mettre à jour le statut de l'établissement dans la campagne
            $pdo->prepare("UPDATE campagne_etablissements SET statut = 'complete' WHERE id = ?")
                ->execute([$campagne_etablissement_id]);
            
            logAction('enquete_creee', $enquete_id, 'enquete', ['campagne_etablissement_id' => $campagne_etablissement_id]);
            rediriger('pages/enquetes/detail.php?id=' . $enquete_id, 'Enquête créée avec succès', 'success');
        } else {
            $erreurs[] = "Erreur lors de la création de l'enquête";
        }
    }
}

$csrf_token = genererCsrfToken();

// Charger les établissements d'une campagne via AJAX (sera utilisé en JS)
$etablissements_data = [];
if (aRole('admin_national')) {
    $stmt = $pdo->query("SELECT ce.id, ce.campagne_id, e.nom as etablissement_nom, p.nom as province_nom 
                         FROM campagne_etablissements ce 
                         JOIN etablissements e ON ce.etablissement_id = e.id 
                         JOIN provinces p ON e.province_id = p.id 
                         WHERE ce.statut IN ('non_commence', 'en_cours')");
    $etablissements_data = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle enquête - <?= APP_NAME ?></title>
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
                <div class="d-flex justify-content-between align-items-center pb-2 mb-4 border-bottom">
                    <h1 class="h2"><i class="bi bi-clipboard-plus"></i> Saisie d'une nouvelle enquête</h1>
                    <a href="<?= url('pages/enquetes/liste.php') ?>" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Retour
                    </a>
                </div>
                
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
                    
                    <!-- Section 1: Informations générales -->
                    <div class="form-section">
                        <h3 class="form-section-title"><i class="bi bi-info-circle"></i> 1. Informations générales</h3>
                        
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label">Campagne <span class="text-danger">*</span></label>
                                <select name="campagne_etablissement_id" id="campagne_select" class="form-select" required>
                                    <option value="">Choisir une campagne...</option>
                                    <?php foreach ($campagnes as $campagne): ?>
                                    <option value="<?= $campagne['id'] ?>" data-ce-id="<?= $campagne['id'] ?>">
                                        <?= nettoyer($campagne['titre']) ?> (<?= nettoyer($campagne['province_nom']) ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-12 col-md-6">
                                <label class="form-label">Date de l'enquête <span class="text-danger">*</span></label>
                                <input type="date" name="date_enquete" class="form-control" required>
                            </div>
                            
                            <div class="col-12 col-md-6">
                                <label class="form-label">Type d'échantillonnage</label>
                                <select name="type_echantillonnage" class="form-select">
                                    <option value="aleatoire_simple">Aléatoire simple</option>
                                    <option value="stratifie">Stratifié</option>
                                    <option value="systematique">Systématique</option>
                                    <option value="autre">Autre</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Section 2: Effectifs -->
                    <div class="form-section">
                        <h3 class="form-section-title"><i class="bi bi-people"></i> 2. Effectifs et population</h3>
                        
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label">Effectif total de la population</label>
                                <input type="number" name="effectif_total_population" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label">Effectif interrogé</label>
                                <input type="number" name="effectif_enquete" class="form-control" min="0" id="effectif_enquete">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label">Taux de réponse (%)</label>
                                <input type="number" name="taux_reponse" class="form-control" step="0.01" min="0" max="100">
                            </div>
                        </div>
                        
                        <hr class="my-4">
                        
                        <!-- Répartition par sexe -->
                        <div class="form-subsection">
                            <h5 class="form-subsection-title"><i class="bi bi-gender-ambiguous"></i> Répartition par sexe</h5>
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label class="form-label">Nombre de garçons</label>
                                    <input type="number" name="nb_garcons" class="form-control sexe-input" min="0" data-sexe="garcons">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label">Nombre de filles</label>
                                    <input type="number" name="nb_filles" class="form-control sexe-input" min="0" data-sexe="filles">
                                </div>
                            </div>
                            <div class="mt-2">
                                <small class="text-muted">Total sexe: <span id="total_sexe">0</span></small>
                                <span id="alerte_sexe" class="text-danger d-none">⚠️ Différent de l'effectif interrogé</span>
                            </div>
                        </div>
                        
                        <!-- Répartition par âge -->
                        <div class="form-subsection">
                            <h5 class="form-subsection-title"><i class="bi bi-calendar3"></i> Répartition par âge</h5>
                            <div class="row g-3">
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
                            <div class="mt-2">
                                <small class="text-muted">Total âge: <span id="total_age">0</span></small>
                            </div>
                        </div>
                        
                        <!-- Répartition par niveau -->
                        <div class="form-subsection">
                            <h5 class="form-subsection-title"><i class="bi bi-mortarboard"></i> Répartition par niveau d'étude</h5>
                            <div class="row g-3">
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Seconde</label>
                                    <input type="number" name="nb_seconde" class="form-control niveau-input" min="0">
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Première</label>
                                    <input type="number" name="nb_premiere" class="form-control niveau-input" min="0">
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Terminale</label>
                                    <input type="number" name="nb_terminale" class="form-control niveau-input" min="0">
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Autre niveau</label>
                                    <input type="number" name="nb_autre_niveau" class="form-control niveau-input" min="0">
                                </div>
                            </div>
                            <div class="mt-2">
                                <small class="text-muted">Total niveau: <span id="total_niveau">0</span></small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Section 3: Tabac -->
                    <div class="form-section">
                        <h3 class="form-section-title"><i class="bi bi-emoji-smoke"></i> 3. Consommation de tabac</h3>
                        
                        <div class="row g-3">
                            <div class="col-12 col-md-3">
                                <label class="form-label">Ayant expérimenté</label>
                                <input type="number" name="tabac_experimente_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Fumeurs actifs</label>
                                <input type="number" name="tabac_fumeur_actif_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Fumeurs occasionnels</label>
                                <input type="number" name="tabac_fumeur_occasionnel_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Fumeurs réguliers</label>
                                <input type="number" name="tabac_fumeur_regulier_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label">Âge moyen initiation</label>
                                <input type="number" name="tabac_age_initiation" class="form-control" step="0.1" min="0" max="25">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Section 4: Chicha -->
                    <div class="form-section">
                        <h3 class="form-section-title"><i class="bi bi-wind"></i> 4. Consommation de chicha (narguilé)</h3>
                        
                        <div class="row g-3">
                            <div class="col-12 col-md-3">
                                <label class="form-label">Ayant expérimenté</label>
                                <input type="number" name="chicha_experimente_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Fumeurs actifs</label>
                                <input type="number" name="chicha_fumeur_actif_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Occasionnels</label>
                                <input type="number" name="chicha_fumeur_occasionnel_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Réguliers</label>
                                <input type="number" name="chicha_fumeur_regulier_nb" class="form-control" min="0">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Section 5: Puff -->
                    <div class="form-section">
                        <h3 class="form-section-title"><i class="bi bi-phone"></i> 5. Consommation de cigarette électronique (Puff)</h3>
                        
                        <div class="row g-3">
                            <div class="col-12 col-md-3">
                                <label class="form-label">Ayant expérimenté</label>
                                <input type="number" name="puff_experimente_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Utilisateurs actifs</label>
                                <input type="number" name="puff_fumeur_actif_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Occasionnels</label>
                                <input type="number" name="puff_fumeur_occasionnel_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Réguliers</label>
                                <input type="number" name="puff_fumeur_regulier_nb" class="form-control" min="0">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Section 6: Vape -->
                    <div class="form-section">
                        <h3 class="form-section-title"><i class="bi bi-battery-charging"></i> 6. Consommation de VAPE</h3>
                        
                        <div class="row g-3">
                            <div class="col-12 col-md-3">
                                <label class="form-label">Ayant expérimenté</label>
                                <input type="number" name="vape_experimente_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Utilisateurs actifs</label>
                                <input type="number" name="vape_fumeur_actif_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Occasionnels</label>
                                <input type="number" name="vape_fumeur_occasionnel_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Réguliers</label>
                                <input type="number" name="vape_fumeur_regulier_nb" class="form-control" min="0">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Section 7: Kobolo -->
                    <div class="form-section">
                        <h3 class="form-section-title" style="border-color: var(--danger-color);"><i class="bi bi-capsule-pill"></i> 7. Consommation de Kobolo (Tramadol)</h3>
                        
                        <div class="row g-3">
                            <div class="col-12 col-md-3">
                                <label class="form-label">Ayant expérimenté</label>
                                <input type="number" name="kobolo_experimente_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Consommateurs actifs</label>
                                <input type="number" name="kobolo_consommateur_actif_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Occasionnels</label>
                                <input type="number" name="kobolo_consommateur_occasionnel_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Réguliers</label>
                                <input type="number" name="kobolo_consommateur_regulier_nb" class="form-control" min="0">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Section 8: Cannabis -->
                    <div class="form-section">
                        <h3 class="form-section-title" style="border-color: var(--danger-color);"><i class="bi bi-tree"></i> 8. Consommation de cannabis</h3>
                        
                        <div class="row g-3">
                            <div class="col-12 col-md-3">
                                <label class="form-label">Ayant expérimenté</label>
                                <input type="number" name="cannabis_experimente_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Consommateurs actifs</label>
                                <input type="number" name="cannabis_consommateur_actif_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Occasionnels</label>
                                <input type="number" name="cannabis_consommateur_occasionnel_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Réguliers</label>
                                <input type="number" name="cannabis_consommateur_regulier_nb" class="form-control" min="0">
                            </div>
                        </div>
                        
                        <div class="mt-3">
                            <label class="form-label">Autres substances signalées</label>
                            <textarea name="autres_substances" class="form-control" rows="2" placeholder="Préciser si d'autres substances ont été signalées..."></textarea>
                        </div>
                    </div>
                    
                    <!-- Section 9: Tabagisme passif -->
                    <div class="form-section">
                        <h3 class="form-section-title"><i class="bi bi-cloud-haze"></i> 9. Tabagisme passif</h3>
                        
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label">Élèves exposés</label>
                                <input type="number" name="tabagisme_passif_expose_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label">Exposition à l'intérieur</label>
                                <input type="number" name="tabagisme_passif_lieu_interieur_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label">Exposition à l'extérieur</label>
                                <input type="number" name="tabagisme_passif_lieu_exterieur_nb" class="form-control" min="0">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Section 10: Accessibilité -->
                    <div class="form-section">
                        <h3 class="form-section-title"><i class="bi bi-shop"></i> 10. Accessibilité des produits</h3>
                        <p class="text-muted">Nombre d'élèves déclarant un accès facile aux produits :</p>
                        
                        <div class="row g-3">
                            <div class="col-12 col-md-3">
                                <label class="form-label">Tabac</label>
                                <input type="number" name="acces_facile_tabac_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Chicha</label>
                                <input type="number" name="acces_facile_chicha_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Puff</label>
                                <input type="number" name="acces_facile_puff_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Kobolo</label>
                                <input type="number" name="acces_facile_kobolo_nb" class="form-control" min="0">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Section 11: Sevrage -->
                    <div class="form-section">
                        <h3 class="form-section-title"><i class="bi bi-heart-pulse"></i> 11. Volonté de sevrage</h3>
                        
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label">Élèves ayant tenté d'arrêter</label>
                                <input type="number" name="sevrage_tente_nb" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label">Élèves souhaitant de l'aide</label>
                                <input type="number" name="sevrage_souhaite_aide_nb" class="form-control" min="0">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Section 12: Méthodologie -->
                    <div class="form-section">
                        <h3 class="form-section-title"><i class="bi bi-clipboard-check"></i> 12. Méthodologie</h3>
                        
                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label">Type de questionnaire</label>
                                <select name="questionnaire_type" class="form-select">
                                    <option value="papier">Papier</option>
                                    <option value="electronique">Électronique</option>
                                    <option value="mixte">Mixte</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label">Questionnaires distribués</label>
                                <input type="number" name="nb_questionnaires_distribues" class="form-control" min="0">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label">Questionnaires récupérés</label>
                                <input type="number" name="nb_questionnaires_recuperes" class="form-control" min="0">
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label">Questionnaires exploitables</label>
                                <input type="number" name="nb_questionnaires_exploitable" class="form-control" min="0">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Section 13: Observations -->
                    <div class="form-section">
                        <h3 class="form-section-title"><i class="bi bi-chat-left-text"></i> 13. Observations et recommandations</h3>
                        
                        <div class="mb-3">
                            <label class="form-label">Observations sur la méthodologie</label>
                            <textarea name="observations_methodologie" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Observations sur les résultats</label>
                            <textarea name="observations_resultats" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Recommandations</label>
                            <textarea name="recommandations" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                    
                    <!-- Boutons -->
                    <div class="d-flex gap-2 mb-5">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-check-lg"></i> Enregistrer l'enquête
                        </button>
                        <button type="submit" name="statut" value="brouillon" class="btn btn-outline-secondary btn-lg">
                            <i class="bi bi-save"></i> Enregistrer comme brouillon
                        </button>
                        <a href="<?= url('pages/enquetes/liste.php') ?>" class="btn btn-outline-dark btn-lg">Annuler</a>
                    </div>
                </form>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= APP_URL ?>/assets/js/enquete.js"></script>
</body>
</html>
