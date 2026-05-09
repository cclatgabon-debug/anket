<?php
/**
 * Page de confirmation après soumission réussie
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';

// Vérifier que l'utilisateur est connecté
if (!estConnecte()) {
    rediriger('index.php');
}

// Récupérer les paramètres
$numero = $_GET['numero'] ?? '';
$formulaireCode = $_GET['form'] ?? 'tabac';
$action = $_GET['action'] ?? 'create'; // create ou edit
$soumissionId = (int)($_GET['id'] ?? 0);

// Charger le formulaire
$stmt = $pdo->prepare("SELECT * FROM formulaires WHERE code = ?");
$stmt->execute([$formulaireCode]);
$formulaire = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$formulaire) {
    setFlashMessage("Formulaire non trouvé.", 'danger');
    rediriger('dashboard.php');
}

// Si c'est une modification, charger les détails
$soumission = null;
if ($soumissionId > 0) {
    $stmt = $pdo->prepare("SELECT r.*, v.nom as ville_nom, e.nom as etablissement_nom, c.titre as campagne_nom
                          FROM formulaire_reponses r
                          LEFT JOIN villes v ON r.ville_id = v.id
                          LEFT JOIN campagne_etablissements ce ON r.etablissement_id = ce.id
                          LEFT JOIN etablissements e ON ce.etablissement_id = e.id
                          LEFT JOIN campagnes c ON r.campagne_id = c.id
                          WHERE r.id = ? AND r.formulaire_id = ? AND r.agent_id = ?");
    $stmt->execute([$soumissionId, $formulaire['id'], getUtilisateurId()]);
    $soumission = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $action === 'edit' ? 'Modification' : 'Soumission' ?> Réussie - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
    <style>
        .success-container {
            max-width: 600px;
            margin: 0 auto;
        }
        .success-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #28a745, #20c997);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            animation: scaleIn 0.5s ease;
        }
        @keyframes scaleIn {
            0% { transform: scale(0); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }
        .numero-badge {
            background: #f8f9fa;
            border: 2px dashed #28a745;
            padding: 15px 25px;
            border-radius: 10px;
            font-size: 1.5rem;
            font-weight: bold;
            color: #28a745;
            display: inline-block;
        }
        .action-card {
            transition: all 0.3s;
            cursor: pointer;
        }
        .action-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body class="bg-light">
    <?php 
    // Pas de sidebar pour agent_recenseur sur cette page de confirmation
    if (!aRole('agent_recenseur')) {
        include __DIR__ . '/../../includes/sidebar.php';
    }
    ?>

    <div class="main-content <?= aRole('agent_recenseur') ? 'w-100' : '' ?>">
        <div class="container py-5 success-container">
            <!-- Animation de succès -->
            <div class="card shadow-lg border-0">
                <div class="card-body text-center p-5">
                    <div class="success-icon">
                        <i class="bi bi-check-lg text-white fs-1"></i>
                    </div>
                    
                    <h2 class="text-success mb-3">
                        <?= $action === 'edit' ? 'Modification réussie !' : 'Questionnaire enregistré !' ?>
                    </h2>
                    
                    <p class="text-muted mb-4">
                        <?= $action === 'edit' 
                            ? 'Vos modifications ont été sauvegardées avec succès.' 
                            : 'Votre questionnaire a été soumis et enregistré dans le système.' ?>
                    </p>
                    
                    <?php if ($numero): ?>
                    <div class="mb-4">
                        <p class="text-muted mb-2">Numéro de questionnaire</p>
                        <div class="numero-badge">
                            <i class="bi bi-qr-code me-2"></i>
                            <?= nettoyer($numero) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($soumission): ?>
                    <div class="alert alert-info text-start">
                        <h6><i class="bi bi-info-circle"></i> Résumé</h6>
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td class="text-muted">Campagne:</td>
                                <td><?= nettoyer($soumission['campagne_nom'] ?? 'N/A') ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Ville:</td>
                                <td><?= nettoyer($soumission['ville_nom'] ?? 'N/A') ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Établissement:</td>
                                <td><?= nettoyer($soumission['etablissement_nom'] ?? 'N/A') ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted">Date:</td>
                                <td><?= date('d/m/Y à H:i', strtotime($soumission['date_saisie'])) ?></td>
                            </tr>
                        </table>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Actions rapides -->
                    <div class="row g-3 mt-2">
                        <div class="col-md-3">
                            <a href="nouveau.php?form=<?= $formulaireCode ?>" class="card action-card h-100 text-decoration-none text-dark">
                                <div class="card-body text-center">
                                    <i class="bi bi-plus-circle text-success fs-2 mb-2"></i>
                                    <h6 class="mb-1">Nouveau</h6>
                                    <small class="text-muted">Même lieu</small>
                                </div>
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="nouveau.php?form=<?= $formulaireCode ?>" onclick="resetSelections(event)" class="card action-card h-100 text-decoration-none text-dark">
                                <div class="card-body text-center">
                                    <i class="bi bi-plus-square-dotted text-info fs-2 mb-2"></i>
                                    <h6 class="mb-1">Nouveau</h6>
                                    <small class="text-muted">Nouveau lieu</small>
                                </div>
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="mes-soumissions.php?form=<?= $formulaireCode ?>" class="card action-card h-100 text-decoration-none text-dark">
                                <div class="card-body text-center">
                                    <i class="bi bi-list-ul text-primary fs-2 mb-2"></i>
                                    <h6 class="mb-1">Mes soumissions</h6>
                                    <small class="text-muted">Voir tous mes questionnaires</small>
                                </div>
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="nouveau.php?form=<?= $formulaireCode ?>&action=edit&id=<?= $soumissionId ?>" 
                               class="card action-card h-100 text-decoration-none text-dark">
                                <div class="card-body text-center">
                                    <i class="bi bi-pencil text-warning fs-2 mb-2"></i>
                                    <h6 class="mb-1">Modifier</h6>
                                    <small class="text-muted">Corriger ce questionnaire</small>
                                </div>
                            </a>
                        </div>
                    </div>
                    
                    <script>
                    function resetSelections(e) {
                        if (window.resetFormSelections) {
                            window.resetFormSelections();
                        }
                    }
                    </script>
                    
                    <div class="mt-4">
                        <a href="../dashboard.php" class="btn btn-outline-secondary">
                            <i class="bi bi-house"></i> Retour au tableau de bord
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Info de persistance -->
            <div class="alert alert-light border mt-3 text-center">
                <small class="text-muted">
                    <i class="bi bi-info-circle"></i>
                    La campagne, la ville et l'établissement sélectionnés sont conservés pour votre prochain questionnaire.
                </small>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
