<?php
/**
 * Import avancé - Lier une base de données à une campagne et une enquête
 * Permet l'import de données brutes et leur liaison automatique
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
$mode = 'etape1'; // etape1: choix campagne, etape2: config import, etape3: preview, etape4: import

// Étape 1: Récupérer les campagnes
if (aRole('admin_national')) {
    $sql = "SELECT c.id, c.titre, c.annee, c.code,
            CASE WHEN c.province_id IS NULL THEN 'Nationale' ELSE p.nom END as province_nom
            FROM campagnes c
            LEFT JOIN provinces p ON c.province_id = p.id
            WHERE c.statut IN ('active', 'preparation')
            ORDER BY c.annee DESC, c.created_at DESC";
    $campagnes = $pdo->query($sql)->fetchAll();
} else {
    $sql = "SELECT c.id, c.titre, c.annee, c.code, p.nom as province_nom
            FROM campagnes c
            LEFT JOIN provinces p ON c.province_id = p.id
            WHERE c.statut IN ('active', 'preparation')
            AND (c.province_id = ? OR EXISTS (
                SELECT 1 FROM campagne_provinces cp WHERE cp.campagne_id = c.id AND cp.province_id = ?
            ))
            ORDER BY c.annee DESC, c.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$utilisateur['province_id'], $utilisateur['province_id']]);
    $campagnes = $stmt->fetchAll();
}

// Récupérer les provinces pour création rapide
$provinces = $pdo->query("SELECT * FROM provinces ORDER BY nom" )->fetchAll();

// Traitement des étapes
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $etape = $_POST['etape'] ?? '1';
    
    if ($etape === '1') {
        // Choisir ou créer campagne
        $action = $_POST['action_campagne'] ?? 'existante';
        
        if ($action === 'existante') {
            $campagne_id = (int)($_POST['campagne_id'] ?? 0);
            if ($campagne_id === 0) {
                $erreurs[] = "Veuillez sélectionner une campagne";
            } else {
                $_SESSION['import_config'] = [
                    'campagne_id' => $campagne_id,
                    'action' => 'existante'
                ];
                $mode = 'etape2';
            }
        } elseif ($action === 'nouvelle') {
            // Créer nouvelle campagne rapide
            $titre = trim($_POST['nouvelle_campagne_titre'] ?? '');
            $annee = (int)($_POST['nouvelle_campagne_annee'] ?? date('Y'));
            $type = $_POST['nouvelle_campagne_type'] ?? 'province';
            $province_id = ($type === 'province') ? (int)($_POST['nouvelle_campagne_province'] ?? 0) : null;
            $provinces_nationales = $_POST['nouvelle_campagne_provinces'] ?? [];
            $periode_debut = $_POST['periode_debut'] ?? date('Y-m-d');
            $periode_fin = $_POST['periode_fin'] ?? date('Y-m-d', strtotime('+1 month'));
            
            if (empty($titre)) $erreurs[] = "Le titre est obligatoire";
            if ($type === 'province' && $province_id === 0) $erreurs[] = "La province est obligatoire";
            if ($type === 'nationale' && empty($provinces_nationales)) $erreurs[] = "Sélectionnez au moins une province";
            
            if (empty($erreurs)) {
                // Générer code auto
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM campagnes WHERE annee = ?");
                $stmt->execute([$annee]);
                $count = (int)$stmt->fetchColumn() + 1;
                $code = sprintf('CAMP-%d-%04d', $annee, $count);
                
                // Créer campagne
                $stmt = $pdo->prepare("INSERT INTO campagnes 
                    (code, annee, province_id, periode_debut, periode_fin, type_enquete, titre, statut, created_by) 
                    VALUES (?, ?, ?, ?, ?, 'complete', ?, 'active', ?)");
                $stmt->execute([$code, $annee, $province_id, $periode_debut, $periode_fin, $titre, getUtilisateurId()]);
                $campagne_id = $pdo->lastInsertId();
                
                // Si nationale, ajouter les provinces
                if ($type === 'nationale' && !empty($provinces_nationales)) {
                    $stmt_cp = $pdo->prepare("INSERT INTO campagne_provinces (campagne_id, province_id) VALUES (?, ?)");
                    foreach ($provinces_nationales as $pid) {
                        $stmt_cp->execute([$campagne_id, (int)$pid]);
                    }
                }
                
                $_SESSION['import_config'] = [
                    'campagne_id' => $campagne_id,
                    'action' => 'nouvelle',
                    'campagne_titre' => $titre,
                    'campagne_code' => $code
                ];
                $succes[] = "Nouvelle campagne créée: $code - $titre";
                $mode = 'etape2';
            }
        }
        
    } elseif ($etape === '2' && isset($_SESSION['import_config'])) {
        // Étape 2: Upload du fichier
        if (isset($_FILES['fichier']) && $_FILES['fichier']['error'] === UPLOAD_ERR_OK) {
            $fichier = $_FILES['fichier'];
            $separateur = $_POST['separateur'] ?? 'auto';
            $date_enquete = $_POST['date_enquete'] ?? date('Y-m-d');
            $has_headers = isset($_POST['has_headers']);
            
            $extension = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));
            if (!in_array($extension, ['csv', 'txt'])) {
                $erreurs[] = "Format non supporté. Utilisez CSV ou TXT.";
            } else {
                $temp_file = sys_get_temp_dir() . '/import_' . uniqid() . '.csv';
                move_uploaded_file($fichier['tmp_name'], $temp_file);
                
                // Détecter séparateur si auto
                $handle = fopen($temp_file, 'r');
                $first_line = fgets($handle);
                rewind($handle);
                
                if ($separateur === 'auto') {
                    $separateur = (strpos($first_line, ';') !== false) ? ';' : ',';
                }
                
                // Lire headers
                $headers = $has_headers ? fgetcsv($handle, 0, $separateur) : [];
                if (!$has_headers) {
                    // Générer headers automatiques
                    $first_data = fgetcsv($handle, 0, $separateur);
                    rewind($handle);
                    for ($i = 0; $i < count($first_data); $i++) {
                        $headers[] = "Colonne_" . ($i + 1);
                    }
                }
                
                $_SESSION['import_config']['fichier'] = $temp_file;
                $_SESSION['import_config']['separateur'] = $separateur;
                $_SESSION['import_config']['headers'] = $headers;
                $_SESSION['import_config']['date_enquete'] = $date_enquete;
                $_SESSION['import_config']['has_headers'] = $has_headers;
                
                // Lire un aperçu
                $preview = [];
                $line = 0;
                while (($data = fgetcsv($handle, 0, $separateur)) !== false && $line < 10) {
                    $preview[] = $data;
                    $line++;
                }
                fclose($handle);
                
                $_SESSION['import_preview'] = $preview;
                $mode = 'etape3';
            }
        } else {
            $erreurs[] = "Erreur lors de l'upload du fichier";
        }
        
    } elseif ($etape === '3' && isset($_SESSION['import_config'])) {
        // Étape 3: Mapping et import
        $mapping = $_POST['mapping'] ?? [];
        $fichier = $_SESSION['import_config']['fichier'];
        $separateur = $_SESSION['import_config']['separateur'];
        $campagne_id = $_SESSION['import_config']['campagne_id'];
        $date_enquete = $_SESSION['import_config']['date_enquete'];
        
        // Récupérer établissements de la campagne
        $stmt = $pdo->prepare("
            SELECT ce.id as campagne_etablissement_id, et.code, et.nom as etablissement_nom, et.id as etablissement_id
            FROM campagne_etablissements ce
            JOIN etablissements et ON ce.etablissement_id = et.id
            WHERE ce.campagne_id = ?
        ");
        $stmt->execute([$campagne_id]);
        $etablissements = [];
        while ($row = $stmt->fetch()) {
            $etablissements[strtolower($row['code'])] = $row;
        }
        
        // Lire tout le fichier
        $handle = fopen($fichier, 'r');
        if ($_SESSION['import_config']['has_headers']) {
            fgetcsv($handle, 0, $separateur);
        }
        
        $importes = 0;
        $erreurs_import = [];
        $ligne = $_SESSION['import_config']['has_headers'] ? 2 : 1;
        
        // Préparer les colonnes GYTS
        $colonnes_gyts = [
            'effectif_enquete', 'nb_garcons', 'nb_filles',
            'tabac_deja_essaye_oui', 'tabac_deja_essaye_non',
            'tabac_jours_30_0', 'tabac_jours_30_1_2', 'tabac_jours_30_3_5', 'tabac_jours_30_6_9', 
            'tabac_jours_30_10_19', 'tabac_jours_30_20_29', 'tabac_jours_30_30',
            'passif_maison_0', 'passif_maison_1_2', 'passif_maison_3_6', 'passif_maison_7',
            'ecole_vu_fumer_oui', 'vape_connaissance_oui', 'hallucinogene_oui'
        ];
        
        // Compteur pour générer les codes
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM enquetes WHERE YEAR(date_enquete) = ?");
        $stmt->execute([date('Y', strtotime($date_enquete))]);
        $compteur_code = (int)$stmt->fetchColumn();
        
        $pdo->beginTransaction();
        
        while (($data = fgetcsv($handle, 0, $separateur)) !== false) {
            $code_etab = strtolower(trim($data[$mapping['code_etablissement']] ?? ''));
            
            if (empty($code_etab)) {
                $erreurs_import[] = "Ligne $ligne: Code établissement vide";
                $ligne++;
                continue;
            }
            
            // Si établissement n'existe pas, le créer automatiquement
            if (!isset($etablissements[$code_etab])) {
                // Créer établissement
                $nom_etab = trim($data[$mapping['nom_etablissement'] ?? $mapping['code_etablissement']] ?? $code_etab);
                $province_etab = (int)($data[$mapping['province_id'] ?? 0] ?? 1);
                $type_etab = trim($data[$mapping['type_etablissement'] ?? ''] ?? 'college');
                
                try {
                    $stmt_etab = $pdo->prepare("INSERT INTO etablissements 
                        (code, nom, province_id, ville_id, type_etablissement) 
                        VALUES (?, ?, ?, 1, ?)");
                    $stmt_etab->execute([strtoupper($code_etab), $nom_etab, $province_etab, $type_etab]);
                    $etablissement_id = $pdo->lastInsertId();
                    
                    // Lier à la campagne
                    $stmt_ce = $pdo->prepare("INSERT INTO campagne_etablissements 
                        (campagne_id, etablissement_id, statut) VALUES (?, ?, 'non_commence')");
                    $stmt_ce->execute([$campagne_id, $etablissement_id]);
                    $ce_id = $pdo->lastInsertId();
                    
                    $etablissements[$code_etab] = [
                        'campagne_etablissement_id' => $ce_id,
                        'etablissement_id' => $etablissement_id,
                        'code' => strtoupper($code_etab),
                        'nom' => $nom_etab
                    ];
                    
                } catch (PDOException $e) {
                    $erreurs_import[] = "Ligne $ligne: Erreur création établissement '$code_etab' - " . $e->getMessage();
                    $ligne++;
                    continue;
                }
            }
            
            $ce_id = $etablissements[$code_etab]['campagne_etablissement_id'];
            
            // Générer le code unique
            $compteur_code++;
            $annee_import = date('Y', strtotime($date_enquete));
            $code_enquete = sprintf('ENQ-%d-%04d', $annee_import, $compteur_code);
            
            // Vérifier unicité
            $stmt_code = $pdo->prepare("SELECT id FROM enquetes WHERE code = ?");
            $stmt_code->execute([$code_enquete]);
            while ($stmt_code->fetch()) {
                $compteur_code++;
                $code_enquete = sprintf('ENQ-%d-%04d', $annee_import, $compteur_code);
                $stmt_code->execute([$code_enquete]);
            }
            
            // Construire les données
            $valeurs = [
                'code' => $code_enquete,
                'campagne_etablissement_id' => $ce_id,
                'date_enquete' => $date_enquete,
                'saisi_par' => getUtilisateurId(),
                'statut' => 'brouillon',
                'zone' => 'urbaine',
                'questionnaire_type' => 'papier'
            ];
            
            // Mapper les données GYTS
            foreach ($colonnes_gyts as $col) {
                if (isset($mapping[$col]) && isset($data[$mapping[$col]])) {
                    $val = trim($data[$mapping[$col]]);
                    $valeurs[$col] = is_numeric($val) ? (int)$val : 0;
                } else {
                    $valeurs[$col] = 0;
                }
            }
            
            // Valeurs spéciales
            if (isset($mapping['zone']) && isset($data[$mapping['zone']])) {
                $valeurs['zone'] = in_array(strtolower($data[$mapping['zone']]), ['rurale', 'rural']) ? 'rurale' : 'urbaine';
            }
            if (isset($mapping['localite']) && isset($data[$mapping['localite']])) {
                $valeurs['localite'] = trim($data[$mapping['localite']]);
            }
            
            // Vérifier doublon
            $stmt_check = $pdo->prepare("SELECT id FROM enquetes WHERE campagne_etablissement_id = ? AND date_enquete = ?");
            $stmt_check->execute([$ce_id, $date_enquete]);
            if ($stmt_check->fetch()) {
                $erreurs_import[] = "Ligne $ligne: Enquête déjà existante pour $code_etab le $date_enquete";
                $ligne++;
                continue;
            }
            
            // Insertion
            $colonnes_sql = implode(', ', array_keys($valeurs));
            $placeholders = implode(', ', array_fill(0, count($valeurs), '?'));
            $stmt_insert = $pdo->prepare("INSERT INTO enquetes ($colonnes_sql) VALUES ($placeholders)");
            
            try {
                $stmt_insert->execute(array_values($valeurs));
                $importes++;
            } catch (PDOException $e) {
                $erreurs_import[] = "Ligne $ligne: " . $e->getMessage();
            }
            
            $ligne++;
        }
        
        fclose($handle);
        unlink($fichier);
        
        if (empty($erreurs_import)) {
            $pdo->commit();
            $succes[] = "$importes enquêtes importées et liées avec succès à la campagne !";
            unset($_SESSION['import_config']);
            unset($_SESSION['import_preview']);
            $mode = 'termine';
        } else {
            $pdo->rollBack();
            $erreurs = array_merge($erreurs, array_slice($erreurs_import, 0, 10));
            if (count($erreurs_import) > 10) {
                $erreurs[] = "... et " . (count($erreurs_import) - 10) . " autres erreurs";
            }
            $mode = 'etape3';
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
    <title>Import avancé - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
    <style>
        .step-active { background: #0d6efd; color: white; }
        .step-done { background: #198754; color: white; }
        .step-pending { background: #e9ecef; color: #6c757d; }
        .mapping-select { font-size: 0.85rem; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
            
            <main class="col-12 col-md px-md-4 py-4">
                <div class="d-flex justify-content-between align-items-center pb-2 mb-4 border-bottom">
                    <h1 class="h2"><i class="bi bi-database-add"></i> Import avancé - Lier données à une campagne</h1>
                    <a href="<?= url('pages/enquetes/liste.php') ?>" class="btn btn-outline-secondary">Retour</a>
                </div>
                
                <!-- Indicateur d'étapes -->
                <div class="row mb-4">
                    <div class="col-3">
                        <div class="p-3 text-center rounded <?= in_array($mode, ['etape1', 'etape2', 'etape3', 'termine']) ? 'step-active' : 'step-pending' ?>">
                            <i class="bi bi-1-circle fs-4"></i><br>1. Campagne
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-3 text-center rounded <?= in_array($mode, ['etape2', 'etape3', 'termine']) ? 'step-active' : 'step-pending' ?>">
                            <i class="bi bi-2-circle fs-4"></i><br>2. Fichier
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-3 text-center rounded <?= in_array($mode, ['etape3', 'termine']) ? 'step-active' : 'step-pending' ?>">
                            <i class="bi bi-3-circle fs-4"></i><br>3. Mapping
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-3 text-center rounded <?= $mode === 'termine' ? 'step-done' : 'step-pending' ?>">
                            <i class="bi bi-check-circle fs-4"></i><br>4. Terminé
                        </div>
                    </div>
                </div>
                
                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show"><?= $flash['text'] ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
                <?php endif; ?>
                
                <?php foreach ($succes as $s): ?>
                <div class="alert alert-success"><?= $s ?></div>
                <?php endforeach; ?>
                
                <?php foreach ($erreurs as $e): ?>
                <div class="alert alert-danger"><?= $e ?></div>
                <?php endforeach; ?>
                
                <?php if ($mode === 'etape1'): ?>
                <!-- ÉTAPE 1: CHOIX CAMPAGNE -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-1-circle"></i> Étape 1: Choisir ou créer une campagne</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= genererCsrfToken() ?>">
                            <input type="hidden" name="etape" value="1">
                            
                            <div class="mb-4">
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="action_campagne" id="action_existante" value="existante" checked onchange="toggleCampagne()">
                                    <label class="form-check-label" for="action_existante">Utiliser une campagne existante</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="action_campagne" id="action_nouvelle" value="nouvelle" onchange="toggleCampagne()">
                                    <label class="form-check-label" for="action_nouvelle">Créer une nouvelle campagne</label>
                                </div>
                            </div>
                            
                            <!-- Campagne existante -->
                            <div id="section_existante" class="mb-4">
                                <label class="form-label">Campagne existante</label>
                                <select name="campagne_id" class="form-select">
                                    <option value="">-- Sélectionner --</option>
                                    <?php foreach ($campagnes as $c): ?>
                                    <option value="<?= $c['id'] ?>">
                                        [<?= $c['code'] ?>] <?= $c['titre'] ?> (<?= $c['annee'] ?>) - <?= $c['province_nom'] ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- Nouvelle campagne -->
                            <div id="section_nouvelle" style="display:none;" class="border rounded p-3 bg-light">
                                <h6 class="mb-3">Créer une nouvelle campagne</h6>
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label">Titre</label>
                                        <input type="text" name="nouvelle_campagne_titre" class="form-control" placeholder="Ex: Enquête GYTS 2026">
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <label class="form-label">Année</label>
                                        <select name="nouvelle_campagne_annee" class="form-select">
                                            <?php for ($a = date('Y') - 1; $a <= date('Y') + 2; $a++): ?>
                                            <option value="<?= $a ?>" <?= $a == date('Y') ? 'selected' : '' ?>><?= $a ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <label class="form-label">Type</label>
                                        <select name="nouvelle_campagne_type" id="type_campagne" class="form-select" onchange="toggleProvinces()">
                                            <option value="province">Provinciale</option>
                                            <?php if (aRole('admin_national')): ?>
                                            <option value="nationale">Nationale</option>
                                            <?php endif; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="col-12 col-md-6" id="select_province_unique">
                                        <label class="form-label">Province</label>
                                        <select name="nouvelle_campagne_province" class="form-select">
                                            <option value="">-- Choisir --</option>
                                            <?php foreach ($provinces as $p): ?>
                                            <option value="<?= $p['id'] ?>" <?= (aRole('coordinateur_provincial') && $p['id'] == $utilisateur['province_id']) ? 'selected' : '' ?>>
                                                <?= $p['nom'] ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="col-12 col-md-6" id="select_provinces_nationales" style="display:none;">
                                        <label class="form-label">Provinces concernées (plusieurs)</label>
                                        <select name="nouvelle_campagne_provinces[]" class="form-select" multiple size="4">
                                            <?php foreach ($provinces as $p): ?>
                                            <option value="<?= $p['id'] ?>"><?= $p['nom'] ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="col-12 col-md-6">
                                        <label class="form-label">Période début</label>
                                        <input type="date" name="periode_debut" class="form-control" value="<?= date('Y-m-d') ?>">
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label">Période fin</label>
                                        <input type="date" name="periode_fin" class="form-control" value="<?= date('Y-m-d', strtotime('+2 months')) ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-arrow-right"></i> Continuer
                            </button>
                        </form>
                    </div>
                </div>
                
                <?php elseif ($mode === 'etape2'): ?>
                <!-- ÉTAPE 2: UPLOAD FICHIER -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-2-circle"></i> Étape 2: Importer le fichier de données</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <strong>Campagne sélectionnée:</strong> 
                            <?php if ($_SESSION['import_config']['action'] === 'nouvelle'): ?>
                                <?= $_SESSION['import_config']['campagne_code'] ?> - <?= $_SESSION['import_config']['campagne_titre'] ?>
                            <?php else: ?>
                                Campagne existante #<?= $_SESSION['import_config']['campagne_id'] ?>
                            <?php endif; ?>
                        </div>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?= genererCsrfToken() ?>">
                            <input type="hidden" name="etape" value="2">
                            
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label class="form-label">Date de l'enquête (pour toutes les lignes)</label>
                                    <input type="date" name="date_enquete" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                </div>
                                
                                <div class="col-12 col-md-6">
                                    <label class="form-label">Fichier CSV</label>
                                    <input type="file" name="fichier" class="form-control" accept=".csv,.txt" required>
                                </div>
                                
                                <div class="col-12 col-md-4">
                                    <label class="form-label">Séparateur</label>
                                    <select name="separateur" class="form-select">
                                        <option value="auto">Auto-détection</option>
                                        <option value=";">Point-virgule (;)</option>
                                        <option value=",">Virgule (,)</option>
                                    </select>
                                </div>
                                
                                <div class="col-12 col-md-4">
                                    <div class="form-check mt-4">
                                        <input class="form-check-input" type="checkbox" name="has_headers" id="has_headers" checked>
                                        <label class="form-check-label" for="has_headers">La première ligne contient les en-têtes</label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mt-4">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-upload"></i> Charger et continuer
                                </button>
                                <a href="<?= url('pages/enquetes/import-avance.php') ?>" class="btn btn-outline-secondary">Retour</a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <?php elseif ($mode === 'etape3' && isset($_SESSION['import_preview'])): ?>
                <!-- ÉTAPE 3: MAPPING -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white d-flex justify-content-between">
                        <h5 class="mb-0"><i class="bi bi-3-circle"></i> Étape 3: Mapper les colonnes</h3>
                        <span class="badge bg-light text-dark"><?= count($_SESSION['import_preview']) ?> lignes aperçu</span>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Associez les colonnes de votre fichier aux champs de l'enquête GYTS</p>
                        
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= genererCsrfToken() ?>">
                            <input type="hidden" name="etape" value="3">
                            
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Colonne fichier</th>
                                            <th>Champ GYTS</th>
                                            <th>Exemple de données</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $headers = $_SESSION['import_config']['headers']; ?>
                                        <?php foreach ($headers as $i => $header): ?>
                                        <tr>
                                            <td><code><?= htmlspecialchars($header) ?></code></td>
                                            <td>
                                                <select name="mapping[<?= $i ?>]" class="form-select form-select-sm mapping-select">
                                                    <option value="">-- Ignorer --</option>
                                                    <optgroup label="Identification">
                                                        <option value="code_etablissement">Code établissement (obligatoire)</option>
                                                        <option value="nom_etablissement">Nom établissement</option>
                                                        <option value="province_id">ID Province</option>
                                                        <option value="type_etablissement">Type établissement</option>
                                                    </optgroup>
                                                    <optgroup label="Démographie">
                                                        <option value="effectif_enquete">Effectif total</option>
                                                        <option value="nb_garcons">Garçons</option>
                                                        <option value="nb_filles">Filles</option>
                                                        <option value="zone">Zone (urbaine/rurale)</option>
                                                        <option value="localite">Localité</option>
                                                    </optgroup>
                                                    <optgroup label="Tabac (Q11-Q17)">
                                                        <option value="tabac_deja_essaye_oui">Q11 - Déjà essayé (oui)</option>
                                                        <option value="tabac_deja_essaye_non">Q11 - Déjà essayé (non)</option>
                                                        <option value="tabac_jours_30_30">Q13 - Fume tous les jours</option>
                                                    </optgroup>
                                                    <optgroup label="Passif (Q18-Q20)">
                                                        <option value="passif_maison_7">Q18 - Fumé maison 7j/7</option>
                                                        <option value="ecole_vu_fumer_oui">Q20 - Vu fumer à l'école</option>
                                                    </optgroup>
                                                    <optgroup label="Vape/Chicha">
                                                        <option value="vape_connaissance_oui">Q29 - Connait vape</option>
                                                        <option value="chicha_deja_utilise_oui">Q31 - Déjà utilisé chicha</option>
                                                    </optgroup>
                                                    <optgroup label="Drogues">
                                                        <option value="hallucinogene_oui">Q33 - Hallucinogènes</option>
                                                    </optgroup>
                                                </select>
                                                
                                                <!-- Auto-sélection si nom correspond -->
                                                <?php 
                                                $header_lower = strtolower($header);
                                                $auto_map = [
                                                    'code_etablissement' => ['code', 'etablissement', 'etab', 'code_etab'],
                                                    'effectif_enquete' => ['effectif', 'total', 'n', 'nb_eleves'],
                                                    'nb_garcons' => ['garcons', 'hommes', 'gars'],
                                                    'nb_filles' => ['filles', 'femmes'],
                                                    'tabac_deja_essaye_oui' => ['tabac', 'fume', 'q11'],
                                                ];
                                                foreach ($auto_map as $field => $patterns) {
                                                    foreach ($patterns as $pattern) {
                                                        if (strpos($header_lower, $pattern) !== false) {
                                                            echo "<script>document.querySelector('select[name=\"mapping[$i]\"]').value = '$field';</script>";
                                                            break 2;
                                                        }
                                                    }
                                                }
                                                ?>
                                            </td>
                                            <td class="text-muted small">
                                                <?php 
                                                $examples = array_column($_SESSION['import_preview'], $i);
                                                echo htmlspecialchars(implode(', ', array_slice($examples, 0, 3)));
                                                ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="mt-3">
                                <button type="submit" class="btn btn-success">
                                    <i class="bi bi-check-lg"></i> Importer et lier à la campagne
                                </button>
                                <a href="<?= url('pages/enquetes/import-avance.php') ?>" class="btn btn-outline-secondary">Annuler</a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <?php elseif ($mode === 'termine'): ?>
                <!-- TERMINÉ -->
                <div class="text-center py-5">
                    <i class="bi bi-check-circle-fill text-success fs-1"></i>
                    <h4 class="mt-3">Import terminé avec succès !</h4>
                    <p class="text-muted">Les données ont été importées et liées à la campagne.</p>
                    <div class="mt-4">
                        <a href="<?= url('pages/enquetes/liste.php') ?>" class="btn btn-primary">Voir les enquêtes</a>
                        <a href="<?= url('pages/enquetes/import-avance.php') ?>" class="btn btn-outline-secondary">Nouvel import</a>
                    </div>
                </div>
                <?php endif; ?>
                
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function toggleCampagne() {
        const actionExistante = document.getElementById('action_existante').checked;
        document.getElementById('section_existante').style.display = actionExistante ? 'block' : 'none';
        document.getElementById('section_nouvelle').style.display = actionExistante ? 'none' : 'block';
    }
    
    function toggleProvinces() {
        const type = document.getElementById('type_campagne').value;
        document.getElementById('select_province_unique').style.display = type === 'province' ? 'block' : 'none';
        document.getElementById('select_provinces_nationales').style.display = type === 'nationale' ? 'block' : 'none';
    }
    </script>
</body>
</html>
