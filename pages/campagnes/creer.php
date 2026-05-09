<?php
/**
 * Création d'une campagne
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerRoles(['admin_national', 'coordinateur_provincial']);

global $pdo;
$utilisateur = getUtilisateurConnecte();
$erreurs = [];

// Récupérer les provinces
if (aRole('admin_national')) {
    $provinces = $pdo->query("SELECT * FROM provinces ORDER BY nom")->fetchAll();
} else {
    $stmt = $pdo->prepare("SELECT * FROM provinces WHERE id = ?");
    $stmt->execute([$utilisateur['province_id']]);
    $provinces = $stmt->fetchAll();
}

/**
 * Génère un code de campagne automatique
 * Format: CAMP-YYYY-NNNN (ex: CAMP-2026-0001)
 */
function genererCodeCampagne($pdo, $annee) {
    // Compter les campagnes de l'année
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM campagnes WHERE annee = ?");
    $stmt->execute([$annee]);
    $count = (int)$stmt->fetchColumn() + 1;
    
    // Générer le code avec incrément
    do {
        $code = sprintf('CAMP-%d-%04d', $annee, $count);
        // Vérifier si ce code existe déjà (au cas où)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM campagnes WHERE code = ?");
        $stmt->execute([$code]);
        $existe = $stmt->fetchColumn() > 0;
        if ($existe) $count++;
    } while ($existe);
    
    return $code;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération des données
    $annee = (int)($_POST['annee'] ?? date('Y'));
    $titre = trim($_POST['titre'] ?? '');
    $type_campagne = $_POST['type_campagne'] ?? 'province';
    $province_id = !empty($_POST['province_id']) ? (int)$_POST['province_id'] : null;
    $provinces_nationales = $_POST['provinces_nationales'] ?? [];
    $periode_debut = $_POST['periode_debut'] ?? '';
    $periode_fin = $_POST['periode_fin'] ?? '';
    $type_enquete = $_POST['type_enquete'] ?? 'complete';
    $description = trim($_POST['description'] ?? '');
    
    // Générer le code automatiquement
    $code = genererCodeCampagne($pdo, $annee);
    
    if (empty($titre)) $erreurs[] = "Le titre est obligatoire";
    if (empty($periode_debut)) $erreurs[] = "La date de début est obligatoire";
    if (empty($periode_fin)) $erreurs[] = "La date de fin est obligatoire";
    if ($periode_debut > $periode_fin) $erreurs[] = "La date de début doit être avant la date de fin";
    
    // Validation selon le type de campagne
    if ($type_campagne === 'province') {
        if ($province_id === null || $province_id === 0) {
            $erreurs[] = "La province est obligatoire pour une campagne provinciale";
        }
        // Vérifier droits province
        if (aRole('coordinateur_provincial') && $province_id != $utilisateur['province_id']) {
            $erreurs[] = "Vous ne pouvez créer une campagne que dans votre province";
        }
    } else {
        // Campagne nationale - seul admin national peut créer
        if (!aRole('admin_national')) {
            $erreurs[] = "Seul l'administrateur national peut créer une campagne nationale";
        }
        if (empty($provinces_nationales)) {
            $erreurs[] = "Veuillez sélectionner au moins une province pour la campagne nationale";
        }
    }
    
    
    if (empty($erreurs)) {
        // Insertion - province_id est NULL pour campagnes nationales
        $final_province_id = ($type_campagne === 'nationale') ? null : $province_id;
        
        $stmt = $pdo->prepare("INSERT INTO campagnes 
            (code, annee, province_id, periode_debut, periode_fin, type_enquete, titre, description, statut, created_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'preparation', ?)");
        
        if ($stmt->execute([$code, $annee, $final_province_id, $periode_debut, $periode_fin, $type_enquete, $titre, $description, getUtilisateurId()])) {
            $campagne_id = $pdo->lastInsertId();
            
            // Si campagne nationale, insérer les provinces associées
            if ($type_campagne === 'nationale' && !empty($provinces_nationales)) {
                $stmt_cp = $pdo->prepare("INSERT INTO campagne_provinces (campagne_id, province_id) VALUES (?, ?)");
                foreach ($provinces_nationales as $prov_id) {
                    $stmt_cp->execute([$campagne_id, (int)$prov_id]);
                }
            }
            
            logAction('campagne_creee', $campagne_id, 'campagne', ['code' => $code, 'type' => $type_campagne]);
            rediriger('pages/campagnes/detail.php?id=' . $campagne_id, 'Campagne créée avec succès', 'success');
        } else {
            $erreurs[] = "Erreur lors de la création";
        }
    }
}

$csrf_token = genererCsrfToken();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle campagne - <?= APP_NAME ?></title>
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
                    <h1 class="h2"><i class="bi bi-plus-circle"></i> Nouvelle campagne</h1>
                    <a href="<?= url('pages/campagnes/liste.php') ?>" class="btn btn-outline-secondary">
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

                <!-- Aide contextuelle -->
                <div class="alert alert-info border-0 shadow-sm mb-3 d-flex gap-2 align-items-start">
                    <i class="bi bi-info-circle-fill fs-5 flex-shrink-0 mt-1"></i>
                    <div class="small">
                        <strong>Créer une campagne d'enquête</strong> — Une campagne regroupe plusieurs établissements sur une période donnée.
                        Après sa création, vous pourrez y <strong>associer des établissements</strong>, puis lancer la saisie des questionnaires.
                        <br><span class="text-muted">Les champs marqués <span class="text-danger fw-bold">*</span> sont obligatoires.</span>
                    </div>
                </div>
                
                <div class="card shadow-sm">
                    <div class="card-body">
                        <form method="POST" class="row g-3">
                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                            
                            <div class="col-12 col-md-4">
                                <label class="form-label">Code (auto-généré)</label>
                                <input type="text" id="code_preview" class="form-control bg-light" value="CAMP-<?= date('Y') ?>-XXXX" readonly>
                                <div class="form-text">Format: CAMP-<?= date('Y') ?>-NNNN</div>
                            </div>
                            
                            <div class="col-12 col-md-4">
                                <label class="form-label">Année <span class="text-danger">*</span></label>
                                <select name="annee" class="form-select" required>
                                    <?php for ($a = date('Y') - 1; $a <= date('Y') + 2; $a++): ?>
                                    <option value="<?= $a ?>" <?= $a == date('Y') ? 'selected' : '' ?>><?= $a ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            
                            <div class="col-12 col-md-4">
                                <label class="form-label">Type de campagne <span class="text-danger">*</span></label>
                                <select name="type_campagne" id="type_campagne" class="form-select" required <?= !aRole('admin_national') ? 'disabled' : '' ?>>
                                    <option value="province" <?= (!aRole('admin_national') || ($_POST['type_campagne'] ?? '') === 'province') ? 'selected' : '' ?>>
                                        Provinciale (une province)
                                    </option>
                                    <?php if (aRole('admin_national')): ?>
                                    <option value="nationale" <?= ($_POST['type_campagne'] ?? '') === 'nationale' ? 'selected' : '' ?>>
                                        Nationale (plusieurs provinces)
                                    </option>
                                    <?php endif; ?>
                                </select>
                                <?php if (!aRole('admin_national')): ?>
                                <input type="hidden" name="type_campagne" value="province">
                                <?php endif; ?>
                            </div>
                            
                            <!-- Sélection province unique (provinciale) -->
                            <div class="col-12 col-md-4" id="province_single_field">
                                <label class="form-label">Province <span class="text-danger">*</span></label>
                                <select name="province_id" class="form-select" required>
                                    <option value="">Sélectionner...</option>
                                    <?php foreach ($provinces as $province): ?>
                                    <option value="<?= $province['id'] ?>" 
                                        <?= ($_POST['province_id'] ?? '') == $province['id'] ? 'selected' : '' ?>>
                                        <?= nettoyer($province['nom']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- Sélection multi-provinces (nationale) - visible seulement pour admin -->
                            <?php if (aRole('admin_national')): ?>
                            <div class="col-12" id="provinces_multi_field" style="display:none;">
                                <label class="form-label">Provinces concernées <span class="text-danger">*</span></label>
                                <div class="card">
                                    <div class="card-body" style="max-height: 200px; overflow-y: auto;">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="select_all_provinces">
                                            <label class="form-check-label fw-bold" for="select_all_provinces">
                                                <i class="bi bi-check-all"></i> Toutes les provinces
                                            </label>
                                        </div>
                                        <hr class="my-2">
                                        <?php foreach ($provinces as $province): ?>
                                        <div class="form-check">
                                            <input class="form-check-input province-checkbox" type="checkbox" 
                                                   name="provinces_nationales[]" value="<?= $province['id'] ?>"
                                                   id="prov_<?= $province['id'] ?>">
                                            <label class="form-check-label" for="prov_<?= $province['id'] ?>">
                                                <?= nettoyer($province['nom']) ?>
                                            </label>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <small class="text-muted">Cochez les provinces participant à cette campagne nationale</small>
                            </div>
                            <?php endif; ?>
                            
                            <div class="col-12">
                                <label class="form-label">Titre <span class="text-danger">*</span></label>
                                <input type="text" name="titre" class="form-control" 
                                       placeholder="Ex: Enquête Nationale Tabagisme 2025" 
                                       value="<?= $_POST['titre'] ?? '' ?>" required>
                            </div>
                            
                            <div class="col-12 col-md-6">
                                <label class="form-label">Date de début <span class="text-danger">*</span></label>
                                <input type="date" name="periode_debut" class="form-control" 
                                       value="<?= $_POST['periode_debut'] ?? '' ?>" required>
                            </div>
                            
                            <div class="col-12 col-md-6">
                                <label class="form-label">Date de fin <span class="text-danger">*</span></label>
                                <input type="date" name="periode_fin" class="form-control" 
                                       value="<?= $_POST['periode_fin'] ?? '' ?>" required>
                            </div>
                            
                            <div class="col-12 col-md-6">
                                <label class="form-label">Type d'enquête</label>
                                <select name="type_enquete" class="form-select">
                                    <option value="complete">Complète (tabac + substances)</option>
                                    <option value="tabagisme">Tabagisme uniquement</option>
                                    <option value="substances">Substances uniquement</option>
                                </select>
                            </div>
                            
                            <div class="col-12">
                                <label class="form-label">Description
                                    <i class="bi bi-question-circle text-muted ms-1" data-bs-toggle="tooltip"
                                       title="Décrivez brièvement les objectifs et le périmètre de la campagne. Cette information apparaît dans les rapports."></i>
                                </label>
                                <textarea name="description" class="form-control" rows="3" 
                                          placeholder="Décrivez les objectifs et le périmètre de cette campagne..."><?= $_POST['description'] ?? '' ?></textarea>
                            </div>
                            
                            <div class="col-12">
                                <hr>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-lg"></i> Créer la campagne
                                </button>
                                <a href="<?= url('pages/campagnes/liste.php') ?>" class="btn btn-outline-secondary">Annuler</a>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialiser les tooltips Bootstrap
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));

        const typeCampagne = document.getElementById('type_campagne');
        const provinceSingle = document.getElementById('province_single_field');
        const provincesMulti = document.getElementById('provinces_multi_field');
        const selectAll = document.getElementById('select_all_provinces');
        const provinceCheckboxes = document.querySelectorAll('.province-checkbox');
        
        function toggleFields() {
            if (typeCampagne.value === 'nationale') {
                provinceSingle.style.display = 'none';
                provinceSingle.querySelector('select').removeAttribute('required');
                if (provincesMulti) {
                    provincesMulti.style.display = 'block';
                }
            } else {
                provinceSingle.style.display = 'block';
                provinceSingle.querySelector('select').setAttribute('required', 'required');
                if (provincesMulti) {
                    provincesMulti.style.display = 'none';
                }
            }
        }
        
        typeCampagne.addEventListener('change', toggleFields);
        toggleFields(); // Initial state
        
        // Select all provinces
        if (selectAll) {
            selectAll.addEventListener('change', function() {
                provinceCheckboxes.forEach(cb => cb.checked = this.checked);
            });
        }
    });
    </script>
</body>
</html>
