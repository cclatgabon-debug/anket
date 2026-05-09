<?php
/**
 * Import CSV/Excel GYTS - Import de base de données dans une enquête
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerRoles(['point_focal', 'coordinateur_provincial', 'admin_national']);

global $pdo;
$utilisateur = getUtilisateurConnecte();

$erreurs = [];
$succes = [];
$donnees_preview = [];
$mode = 'upload'; // upload, preview, import

// Campagnes disponibles
if (aRole('admin_national')) {
    $sql = "SELECT c.id, c.titre, c.annee, c.type_enquete,
            CASE WHEN c.province_id IS NULL THEN 'Nationale' ELSE p.nom END as province_nom
            FROM campagnes c
            LEFT JOIN provinces p ON c.province_id = p.id
            WHERE c.statut IN ('active', 'preparation')
            ORDER BY c.periode_debut DESC";
    $campagnes = $pdo->query($sql)->fetchAll();
} else {
    $sql = "SELECT c.id, c.titre, c.annee, c.type_enquete, p.nom as province_nom
            FROM campagnes c
            JOIN provinces p ON c.province_id = p.id OR c.province_id IS NULL
            WHERE c.statut IN ('active', 'preparation')
            AND (c.province_id = ? OR EXISTS (
                SELECT 1 FROM campagne_provinces cp WHERE cp.campagne_id = c.id AND cp.province_id = ?
            ))
            ORDER BY c.periode_debut DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$utilisateur['province_id'], $utilisateur['province_id']]);
    $campagnes = $stmt->fetchAll();
}

// Mapping des colonnes GYTS attendues
$colonnes_gyts = [
    'code_etablissement' => ['code_etablissement', 'etablissement', 'code_etab', 'etab_code'],
    'date_enquete' => ['date_enquete', 'date', 'date_enquette'],
    'effectif_enquete' => ['effectif_enquete', 'n', 'total', 'effectif'],
    'nb_garcons' => ['nb_garcons', 'garcons', 'hommes', 'nb_hommes'],
    'nb_filles' => ['nb_filles', 'filles', 'femmes', 'nb_femmes'],
    'nb_moins_13' => ['nb_moins_13', 'moins_13', 'age_moins_13'],
    'nb_13_15' => ['nb_13_15', '13_15', 'age_13_15'],
    'nb_16_18' => ['nb_16_18', '16_18', 'age_16_18'],
    'nb_plus_18' => ['nb_plus_18', 'plus_18', 'age_plus_18'],
    'nb_seconde' => ['nb_seconde', 'seconde', '2nde'],
    'nb_premiere' => ['nb_premiere', 'premiere', '1ere'],
    'nb_terminale' => ['nb_terminale', 'terminale', 'term'],
    
    // Q11-Q17 Tabac
    'tabac_deja_essaye_oui' => ['tabac_deja_essaye_oui', 'q11_oui', 'tabac_essaye'],
    'tabac_deja_essaye_non' => ['tabac_deja_essaye_non', 'q11_non'],
    'tabac_age_initiation_7_9' => ['tabac_age_initiation_7_9', 'q12_7_9', 'age_7_9'],
    'tabac_age_initiation_10_11' => ['tabac_age_initiation_10_11', 'q12_10_11', 'age_10_11'],
    'tabac_age_initiation_12_13' => ['tabac_age_initiation_12_13', 'q12_12_13', 'age_12_13'],
    'tabac_age_initiation_14_plus' => ['tabac_age_initiation_14_plus', 'q12_14_plus', 'age_14_plus'],
    'tabac_age_initiation_ns' => ['tabac_age_initiation_ns', 'q12_ns', 'age_ns'],
    'tabac_jours_30_0' => ['tabac_jours_30_0', 'q13_0', 'jours_0'],
    'tabac_jours_30_1_2' => ['tabac_jours_30_1_2', 'q13_1_2', 'jours_1_2'],
    'tabac_jours_30_3_5' => ['tabac_jours_30_3_5', 'q13_3_5', 'jours_3_5'],
    'tabac_jours_30_6_9' => ['tabac_jours_30_6_9', 'q13_6_9', 'jours_6_9'],
    'tabac_jours_30_10_19' => ['tabac_jours_30_10_19', 'q13_10_19', 'jours_10_19'],
    'tabac_jours_30_20_29' => ['tabac_jours_30_20_29', 'q13_20_29', 'jours_20_29'],
    'tabac_jours_30_30' => ['tabac_jours_30_30', 'q13_30', 'jours_30'],
    'tabac_cigarettes_jour_0' => ['tabac_cigarettes_jour_0', 'q14_0'],
    'tabac_cigarettes_jour_1' => ['tabac_cigarettes_jour_1', 'q14_1'],
    'tabac_cigarettes_jour_2_5' => ['tabac_cigarettes_jour_2_5', 'q14_2_5'],
    'tabac_cigarettes_jour_6_10' => ['tabac_cigarettes_jour_6_10', 'q14_6_10'],
    'tabac_cigarettes_jour_plus_10' => ['tabac_cigarettes_jour_plus_10', 'q14_plus_10'],
    'tabac_sans_fumee_oui' => ['tabac_sans_fumee_oui', 'q15_oui'],
    'sevrage_essaye_oui' => ['sevrage_essaye_oui', 'q16_oui'],
    'sevrage_aide_recue_oui' => ['sevrage_aide_recue_oui', 'q17_oui'],
    
    // Q18-Q20 Passif
    'passif_maison_0' => ['passif_maison_0', 'q18_0'],
    'passif_maison_1_2' => ['passif_maison_1_2', 'q18_1_2'],
    'passif_maison_3_6' => ['passif_maison_3_6', 'q18_3_6'],
    'passif_maison_7' => ['passif_maison_7', 'q18_7'],
    'passif_public_0' => ['passif_public_0', 'q19_0'],
    'passif_public_1_2' => ['passif_public_1_2', 'q19_1_2'],
    'passif_public_3_6' => ['passif_public_3_6', 'q19_3_6'],
    'passif_public_7' => ['passif_public_7', 'q19_7'],
    'ecole_vu_fumer_oui' => ['ecole_vu_fumer_oui', 'q20_oui'],
    
    // Q21 Motivations
    'motivation_curiosite' => ['motivation_curiosite', 'q21_curiosite'],
    'motivation_ami' => ['motivation_ami', 'q21_ami'],
    'motivation_famille' => ['motivation_famille', 'q21_famille'],
    'motifation_stress' => ['motifation_stress', 'motivation_stress', 'q21_stress'],
    'motivation_mode' => ['motivation_mode', 'q21_mode'],
    'motivation_pub' => ['motivation_pub', 'q21_pub'],
    
    // Q22-Q23 Accès
    'achat_refuse_age_oui' => ['achat_refuse_age_oui', 'q22_oui'],
    'achat_unite_oui' => ['achat_unite_oui', 'q23_unite'],
    'achat_paquet_oui' => ['achat_paquet_oui', 'q23_paquet'],
    
    // Q24-Q28 Messages
    'message_antitabac_oui' => ['message_antitabac_oui', 'q24_oui'],
    'mise_garde_incitation_oui' => ['mise_garde_incitation_oui', 'q25_oui'],
    'enseignement_danger_oui' => ['enseignement_danger_oui', 'q26_oui'],
    'pub_point_vente_oui' => ['pub_point_vente_oui', 'q27_oui'],
    'offre_gratuite_oui' => ['offre_gratuite_oui', 'q28_oui'],
    
    // Q29-Q32 Vape/Chicha
    'vape_connaissance_oui' => ['vape_connaissance_oui', 'q29_oui'],
    'vape_type_cigarette' => ['vape_type_cigarette', 'q30_cigarette'],
    'vape_type_shisha' => ['vape_type_shisha', 'q30_shisha'],
    'chicha_deja_utilise_oui' => ['chicha_deja_utilise_oui', 'q31_oui'],
    'vape_frequence_jamais' => ['vape_frequence_jamais', 'q32_jamais'],
    'vape_frequence_quotidien' => ['vape_frequence_quotidien', 'q32_quotidien'],
    
    // Q33 Substances
    'hallucinogene_oui' => ['hallucinogene_oui', 'q33_oui', 'drogue_oui'],
    'hallucinogene_type_cannabis' => ['hallucinogene_type_cannabis', 'q33_cannabis'],
];

// Traitement du fichier uploadé
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'upload';
    
    if ($action === 'upload' && isset($_FILES['fichier'])) {
        // Étape 1: Upload et lecture du fichier
        $fichier = $_FILES['fichier'];
        $campagne_id = (int)($_POST['campagne_id'] ?? 0);
        
        if ($campagne_id === 0) {
            $erreurs[] = "Veuillez sélectionner une campagne";
        } elseif ($fichier['error'] !== UPLOAD_ERR_OK) {
            $erreurs[] = "Erreur upload: " . $fichier['error'];
        } elseif ($fichier['size'] > 10485760) { // 10 Mo
            $erreurs[] = "Fichier trop volumineux (max 10 Mo)";
        } else {
            $extension = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));
            $temp_file = $fichier['tmp_name'];
            
            // Stocker temporairement le fichier pour la prévisualisation
            $session_import = uniqid('import_');
            $dest_file = sys_get_temp_dir() . '/' . $session_import . '.csv';
            
            if ($extension === 'csv') {
                move_uploaded_file($temp_file, $dest_file);
            } elseif (in_array($extension, ['xlsx', 'xls'])) {
                // Conversion XLSX vers CSV via PhpSpreadsheet (à installer)
                $erreurs[] = "Format Excel nécessite la bibliothèque PhpSpreadsheet. Convertissez en CSV.";
            } else {
                $erreurs[] = "Format non supporté (CSV uniquement pour l'instant)";
            }
            
            if (empty($erreurs) && file_exists($dest_file)) {
                // Lire et parser le CSV
                $handle = fopen($dest_file, 'r');
                if ($handle) {
                    // Détecter le séparateur
                    $first_line = fgets($handle);
                    rewind($handle);
                    $separateur = (strpos($first_line, ';') !== false) ? ';' : ',';
                    
                    // Lire les en-têtes
                    $headers = fgetcsv($handle, 0, $separateur);
                    $headers = array_map(function($h) { return strtolower(trim($h)); }, $headers);
                    
                    // Mapper les colonnes
                    $mapping = [];
                    foreach ($colonnes_gyts as $db_col => $aliases) {
                        foreach ($aliases as $alias) {
                            $key = array_search(strtolower($alias), $headers);
                            if ($key !== false) {
                                $mapping[$db_col] = $key;
                                break;
                            }
                        }
                    }
                    
                    // Vérifier colonnes obligatoires
                    $obligatoires = ['code_etablissement', 'date_enquete', 'effectif_enquete'];
                    foreach ($obligatoires as $col) {
                        if (!isset($mapping[$col])) {
                            $erreurs[] = "Colonne obligatoire manquante: $col (attendu: " . implode(', ', $colonnes_gyts[$col]) . ")";
                        }
                    }
                    
                    if (empty($erreurs)) {
                        // Lire les données pour prévisualisation
                        $ligne = 2;
                        while (($data = fgetcsv($handle, 0, $separateur)) !== false && $ligne <= 52) { // Max 50 lignes preview
                            $row = [];
                            $row['_ligne'] = $ligne;
                            foreach ($mapping as $db_col => $csv_index) {
                                if (isset($data[$csv_index])) {
                                    $row[$db_col] = trim($data[$csv_index]);
                                } else {
                                    $row[$db_col] = '';
                                }
                            }
                            
                            // Validation de base
                            $row['_erreurs'] = [];
                            if (empty($row['code_etablissement'])) {
                                $row['_erreurs'][] = "Code établissement vide";
                            }
                            if (empty($row['date_enquete']) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $row['date_enquete'])) {
                                $row['_erreurs'][] = "Date invalide (format attendu: YYYY-MM-DD)";
                            }
                            if (empty($row['effectif_enquete']) || !is_numeric($row['effectif_enquete'])) {
                                $row['_erreurs'][] = "Effectif invalide";
                            }
                            
                            $donnees_preview[] = $row;
                            $ligne++;
                        }
                        fclose($handle);
                        
                        // Stocker en session pour l'import
                        $_SESSION['import_gyts'] = [
                            'fichier' => $dest_file,
                            'separateur' => $separateur,
                            'mapping' => $mapping,
                            'campagne_id' => $campagne_id,
                            'total_lignes' => $ligne - 2,
                            'session_id' => $session_import
                        ];
                        
                        $mode = 'preview';
                    }
                }
            }
        }
        
    } elseif ($action === 'import' && isset($_SESSION['import_gyts'])) {
        // Étape 2: Import final
        $import_data = $_SESSION['import_gyts'];
        $fichier = $import_data['fichier'];
        $separateur = $import_data['separateur'];
        $mapping = $import_data['mapping'];
        $campagne_id = $import_data['campagne_id'];
        
        // Récupérer les établissements de la campagne
        $stmt = $pdo->prepare("
            SELECT ce.id as campagne_etablissement_id, et.code, et.nom as etablissement_nom
            FROM campagne_etablissements ce
            JOIN etablissements et ON ce.etablissement_id = et.id
            WHERE ce.campagne_id = ?
        ");
        $stmt->execute([$campagne_id]);
        $etablissements = [];
        while ($row = $stmt->fetch()) {
            $etablissements[strtolower($row['code'])] = $row;
        }
        
        // Compter les enquêtes existantes pour générer les codes
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM enquetes WHERE YEAR(date_enquete) = ?");
        $stmt->execute([date('Y')]);
        $compteur_code = (int)$stmt->fetchColumn();
        
        // Lire et importer
        $handle = fopen($fichier, 'r');
        fgetcsv($handle, 0, $separateur); // Skip header
        
        $importes = 0;
        $erreurs_import = [];
        $ligne = 2;
        
        $pdo->beginTransaction();
        
        while (($data = fgetcsv($handle, 0, $separateur)) !== false) {
            $code_etab = strtolower(trim($data[$mapping['code_etablissement']] ?? ''));
            
            if (!isset($etablissements[$code_etab])) {
                $erreurs_import[] = "Ligne $ligne: Établissement '$code_etab' non trouvé dans la campagne";
                $ligne++;
                continue;
            }
            
            $ce_id = $etablissements[$code_etab]['campagne_etablissement_id'];
            
            // Générer le code unique
            $compteur_code++;
            $annee_import = isset($mapping['date_enquete']) ? 
                date('Y', strtotime(trim($data[$mapping['date_enquete']]))) : date('Y');
            $code_enquete = sprintf('ENQ-%d-%04d', $annee_import, $compteur_code);
            
            // Vérifier unicité du code
            $stmt_code = $pdo->prepare("SELECT id FROM enquetes WHERE code = ?");
            $stmt_code->execute([$code_enquete]);
            while ($stmt_code->fetch()) {
                $compteur_code++;
                $code_enquete = sprintf('ENQ-%d-%04d', $annee_import, $compteur_code);
                $stmt_code->execute([$code_enquete]);
            }
            
            // Construire les valeurs
            $valeurs = [
                'code' => $code_enquete,
                'campagne_etablissement_id' => $ce_id,
                'saisi_par' => getUtilisateurId(),
                'statut' => 'brouillon'
            ];
            
            foreach ($mapping as $db_col => $csv_index) {
                if ($db_col === 'date_enquete') {
                    $valeurs[$db_col] = trim($data[$csv_index]);
                } else {
                    $val = trim($data[$csv_index] ?? '');
                    $valeurs[$db_col] = is_numeric($val) ? (int)$val : 0;
                }
            }
            
            // Calculer taux de réponse si possible
            if (!empty($valeurs['nb_questionnaires_distribues']) && !empty($valeurs['nb_questionnaires_recuperes'])) {
                $valeurs['taux_reponse'] = round(($valeurs['nb_questionnaires_recuperes'] / $valeurs['nb_questionnaires_distribues']) * 100, 2);
            }
            
            // Vérifier si enquête existe déjà pour ce CE et cette date
            $stmt_check = $pdo->prepare("SELECT id FROM enquetes WHERE campagne_etablissement_id = ? AND date_enquete = ?");
            $stmt_check->execute([$ce_id, $valeurs['date_enquete']]);
            if ($stmt_check->fetch()) {
                $erreurs_import[] = "Ligne $ligne: Enquête déjà existante pour {$etablissements[$code_etab]['etablissement_nom']} le {$valeurs['date_enquete']}";
                $ligne++;
                continue;
            }
            
            // Insertion
            $colonnes = implode(', ', array_keys($valeurs));
            $placeholders = implode(', ', array_fill(0, count($valeurs), '?'));
            $stmt_insert = $pdo->prepare("INSERT INTO enquetes ($colonnes) VALUES ($placeholders)");
            
            try {
                $stmt_insert->execute(array_values($valeurs));
                $importes++;
            } catch (PDOException $e) {
                $erreurs_import[] = "Ligne $ligne: " . $e->getMessage();
            }
            
            $ligne++;
        }
        
        fclose($handle);
        
        if (empty($erreurs_import)) {
            $pdo->commit();
            $succes[] = "$importes enquêtes importées avec succès";
            
            // Nettoyer
            unlink($fichier);
            unset($_SESSION['import_gyts']);
            $mode = 'upload';
        } else {
            $pdo->rollBack();
            $erreurs = array_merge($erreurs, $erreurs_import);
            $mode = 'preview';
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
    <title>Import GYTS - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
    <style>
        .preview-table { font-size: 0.85rem; max-height: 500px; overflow: auto; }
        .preview-table th { position: sticky; top: 0; background: #f8f9fa; }
        .ligne-erreur { background-color: #f8d7da !important; }
        .col-mapped { color: #198754; }
        .col-non-mapped { color: #dc3545; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
            
            <main class="col-12 col-md px-md-4 py-4">
                <div class="d-flex justify-content-between align-items-center pb-2 mb-4 border-bottom">
                    <h1 class="h2"><i class="bi bi-upload"></i> Import de données GYTS</h1>
                    <div>
                        <a href="<?= APP_URL ?>/assets/template_import_gyts.csv" class="btn btn-outline-primary btn-sm" download>
                            <i class="bi bi-download"></i> Modèle CSV
                        </a>
                        <a href="<?= url('pages/enquetes/liste.php') ?>" class="btn btn-outline-secondary btn-sm">Retour</a>
                    </div>
                </div>
                
                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
                    <?= $flash['text'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($erreurs)): ?>
                <div class="alert alert-danger">
                    <h6><i class="bi bi-exclamation-triangle"></i> Erreurs détectées:</h6>
                    <ul class="mb-0 small">
                        <?php foreach (array_slice($erreurs, 0, 10) as $e): ?>
                        <li><?= htmlspecialchars($e) ?></li>
                        <?php endforeach; ?>
                        <?php if (count($erreurs) > 10): ?>
                        <li>... et <?= count($erreurs) - 10 ?> autres erreurs</li>
                        <?php endif; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($succes)): ?>
                <div class="alert alert-success">
                    <ul class="mb-0">
                        <?php foreach ($succes as $s): ?>
                        <li><?= htmlspecialchars($s) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <?php if ($mode === 'upload'): ?>
                <!-- ÉTAPE 1: UPLOAD -->
                <div class="row">
                    <div class="col-12 col-lg-6">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="bi bi-file-earmark-arrow-up"></i> 1. Sélectionner le fichier</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" enctype="multipart/form-data" class="row g-3">
                                    <input type="hidden" name="csrf_token" value="<?= genererCsrfToken() ?>">
                                    <input type="hidden" name="action" value="upload">
                                    
                                    <div class="col-12">
                                        <label class="form-label">Campagne cible <span class="text-danger">*</span></label>
                                        <select name="campagne_id" class="form-select" required>
                                            <option value="">Choisir une campagne...</option>
                                            <?php foreach ($campagnes as $c): ?>
                                            <option value="<?= $c['id'] ?>">
                                                <?= nettoyer($c['titre']) ?> (<?= $c['annee'] ?>) - <?= $c['province_nom'] ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Fichier CSV <span class="text-danger">*</span></label>
                                        <input type="file" name="fichier" class="form-control" accept=".csv" required>
                                        <div class="form-text">
                                            Format CSV avec séparateur ; ou ,<br>
                                            Première ligne = en-têtes, encodage UTF-8
                                        </div>
                                    </div>
                                    
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-arrow-right"></i> Continuer vers la prévisualisation
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-12 col-lg-6">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Format attendu</h5>
                            </div>
                            <div class="card-body">
                                <p class="text-muted">Le fichier CSV doit contenir les colonnes suivantes :</p>
                                
                                <h6 class="text-primary">Colonnes obligatoires</h6>
                                <ul class="small">
                                    <li><code>code_etablissement</code> - Code de l'établissement</li>
                                    <li><code>date_enquete</code> - Date (YYYY-MM-DD)</li>
                                    <li><code>effectif_enquete</code> - Nombre total d'élèves interrogés</li>
                                </ul>
                                
                                <h6 class="text-primary mt-3">Colonnes GYTS (optionnelles)</h6>
                                <div class="small text-muted">
                                    <span class="badge bg-secondary">q11_oui</span>
                                    <span class="badge bg-secondary">q12_7_9</span>
                                    <span class="badge bg-secondary">q13_0</span>
                                    <span class="badge bg-secondary">tabac_essaye</span>
                                    <span class="badge bg-secondary">passif_maison_0</span>
                                    <span class="badge bg-secondary">...</span>
                                </div>
                                
                                <hr>
                                
                                <h6>Exemple de fichier</h6>
                                <pre class="bg-light p-2 small">code_etablissement;date_enquete;effectif_enquete;q11_oui;q13_30
ETAB001;2026-04-15;150;45;12
ETAB002;2026-04-16;200;67;23</pre>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php elseif ($mode === 'preview' && !empty($donnees_preview)): ?>
                <!-- ÉTAPE 2: PRÉVISUALISATION -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-eye"></i> 2. Prévisualisation des données</h5>
                        <span class="badge bg-dark"><?= count($donnees_preview) ?> lignes détectées</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="preview-table">
                            <div class="table-responsive"><table class="table table-sm table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Ligne</th>
                                        <th>Code étab</th>
                                        <th>Date</th>
                                        <th>Effectif</th>
                                        <th>Garçons</th>
                                        <th>Filles</th>
                                        <th>Tabac oui (Q11)</th>
                                        <th>Tabac quotidien (Q13)</th>
                                        <th>Statut</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($donnees_preview as $row): ?>
                                    <tr class="<?= !empty($row['_erreurs']) ? 'ligne-erreur' : '' ?>">
                                        <td><?= $row['_ligne'] ?></td>
                                        <td><?= htmlspecialchars($row['code_etablissement'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($row['date_enquete'] ?? '-') ?></td>
                                        <td><?= $row['effectif_enquete'] ?? 0 ?></td>
                                        <td><?= $row['nb_garcons'] ?? 0 ?></td>
                                        <td><?= $row['nb_filles'] ?? 0 ?></td>
                                        <td><?= $row['tabac_deja_essaye_oui'] ?? 0 ?></td>
                                        <td><?= $row['tabac_jours_30_30'] ?? 0 ?></td>
                                        <td>
                                            <?php if (!empty($row['_erreurs'])): ?>
                                            <span class="badge bg-danger" title="<?= implode(', ', $row['_erreurs']) ?>">
                                                <i class="bi bi-x-circle"></i> Erreur
                                            </span>
                                            <?php else: ?>
                                            <span class="badge bg-success"><i class="bi bi-check-circle"></i> OK</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table></div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <?php if (isset($_SESSION['import_gyts']) && $_SESSION['import_gyts']['total_lignes'] > 50): ?>
                        <div class="alert alert-info mb-2">
                            Affichage des 50 premières lignes sur <?= $_SESSION['import_gyts']['total_lignes'] ?> total.
                        </div>
                        <?php endif; ?>
                        
                        <form method="POST" class="d-flex gap-2">
                            <input type="hidden" name="csrf_token" value="<?= genererCsrfToken() ?>">
                            <input type="hidden" name="action" value="import">
                            
                            <?php $nb_erreurs = count(array_filter($donnees_preview, fn($r) => !empty($r['_erreurs']))); ?>
                            
                            <?php if ($nb_erreurs === 0): ?>
                            <button type="submit" class="btn btn-success" 
                                    onclick="return confirm('Confirmer l\\'import de <?= count($donnees_preview) ?> enquêtes ?')">
                                <i class="bi bi-check-lg"></i> Confirmer l'import
                            </button>
                            <?php else: ?>
                            <button type="button" class="btn btn-secondary" disabled>
                                <i class="bi bi-x-circle"></i> Corrigez les <?= $nb_erreurs ?> erreurs avant d'importer
                            </button>
                            <?php endif; ?>
                            
                            <a href="<?= url('pages/enquetes/import-gyts.php') ?>" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left"></i> Recommencer
                            </a>
                        </form>
                    </div>
                </div>
                <?php endif; ?>
                
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
