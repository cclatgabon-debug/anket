<?php
/**
 * Script d'installation du système de formulaires dynamiques
 * 
 * Usage: http://localhost/anket/install_formulaires.php
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

// Vérifier que l'utilisateur est admin
if (!aRoleParmi(['admin_national', 'coordinateur_provincial'])) {
    die('Accès interdit. Seuls les administrateurs peuvent exécuter ce script.');
}

$step = $_GET['step'] ?? 'check';
$success = [];
$errors = [];

// Étape 1: Vérifier les tables
if ($step === 'check') {
    $tables = ['formulaires', 'formulaire_sections', 'formulaire_champs', 'formulaire_reponses', 'champ_modeles'];
    $missing = [];
    
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() === 0) {
            $missing[] = $table;
        }
    }
    
    if (empty($missing)) {
        header('Location: install_formulaires.php?step=migrate');
        exit;
    }
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <title>Installation - Formulaires Dynamiques</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="bg-light">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card shadow">
                        <div class="card-header bg-primary text-white">
                            <h4 class="mb-0"><i class="bi bi-ui-checks-grid"></i> Installation des Formulaires Dynamiques</h4>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-warning">
                                <h5><i class="bi bi-exclamation-triangle"></i> Tables manquantes détectées</h5>
                                <p>Les tables suivantes n'existent pas dans la base de données:</p>
                                <ul>
                                    <?php foreach ($missing as $table): ?>
                                    <li><code><?= $table ?></code></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            
                            <h5>Étapes d'installation:</h5>
                            <ol class="list-group list-group-numbered mb-4">
                                <li class="list-group-item">Ouvrir phpMyAdmin ou un client MySQL</li>
                                <li class="list-group-item">Sélectionner la base de données <code>anket</code></li>
                                <li class="list-group-item">Importer le fichier SQL: <code>database/migrations/create_dynamic_forms.sql</code></li>
                                <li class="list-group-item">Revenir ici et cliquer sur "Continuer"</li>
                            </ol>
                            
                            <div class="d-flex gap-2">
                                <a href="install_formulaires.php?step=migrate" class="btn btn-primary">
                                    <i class="bi bi-check-lg"></i> Vérifier à nouveau
                                </a>
                                <a href="dashboard.php" class="btn btn-outline-secondary">
                                    Retour au tableau de bord
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Étape 2: Créer le formulaire Tabac par défaut
if ($step === 'migrate') {
    // Vérifier si le formulaire tabac existe
    $stmt = $pdo->prepare("SELECT id FROM formulaires WHERE code = 'tabac'");
    $stmt->execute();
    $existing = $stmt->fetch();
    
    if ($existing) {
        $success[] = "Le formulaire 'tabac' existe déjà (ID: {$existing['id']})";
    } else {
        // Exécuter le script de seeding
        ob_start();
        try {
            include __DIR__ . '/database/migrations/seed_formulaire_tabac.php';
            ob_end_clean();
            $success[] = "Formulaire 'tabac' créé avec succès";
        } catch (Exception $e) {
            ob_end_clean();
            $errors[] = "Erreur lors de la création du formulaire: " . $e->getMessage();
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <title>Installation - Résultat</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="bg-light">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card shadow">
                        <div class="card-header bg-success text-white">
                            <h4 class="mb-0"><i class="bi bi-check-circle"></i> Installation Terminée</h4>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($success)): ?>
                            <div class="alert alert-success">
                                <h5><i class="bi bi-check-lg"></i> Succès</h5>
                                <ul class="mb-0">
                                    <?php foreach ($success as $msg): ?>
                                    <li><?= htmlspecialchars($msg) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <h5><i class="bi bi-x-lg"></i> Erreurs</h5>
                                <ul class="mb-0">
                                    <?php foreach ($errors as $msg): ?>
                                    <li><?= htmlspecialchars($msg) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <?php endif; ?>
                            
                            <div class="alert alert-info">
                                <h5><i class="bi bi-info-circle"></i> Prochaines étapes</h5>
                                <ol class="mb-0">
                                    <li>Accédez à la <strong>Gestion des Formulaires</strong>:
                                        <br><a href="pages/admin/formulaires.php" class="btn btn-sm btn-primary mt-2">
                                            <i class="bi bi-ui-checks-grid"></i> Voir les formulaires
                                        </a>
                                    </li>
                                    <li class="mt-3">Testez le nouveau formulaire:
                                        <br><a href="pages/enquetes/nouveau.php?form=tabac" class="btn btn-sm btn-success mt-2" target="_blank">
                                            <i class="bi bi-clipboard-check"></i> Tester le formulaire Tabac
                                        </a>
                                    </li>
                                    <li class="mt-3">Consultez la documentation:
                                        <br><a href="NOUVEAU_SYSTEME_FORMULAIRES.md" class="btn btn-sm btn-outline-info mt-2" target="_blank">
                                            <i class="bi bi-file-text"></i> Documentation
                                        </a>
                                    </li>
                                </ol>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <a href="dashboard.php" class="btn btn-primary">
                                    Retour au tableau de bord
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}
