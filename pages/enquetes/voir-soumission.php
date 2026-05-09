<?php
/**
 * Voir une soumission - Détail d'un questionnaire pour l'agent
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';

// Vérifier connexion
if (!estConnecte()) {
    rediriger('index.php');
}

$agentId = getUtilisateurId();
$agentRole = $_SESSION['role'] ?? '';

$soumissionId = (int)($_GET['id'] ?? 0);
$formulaireCode = $_GET['form'] ?? 'tabac';

if ($soumissionId <= 0) {
    setFlashMessage("Questionnaire non trouvé.", 'danger');
    rediriger('pages/enquetes/mes-soumissions.php?form=' . $formulaireCode);
}

// Charger le formulaire
$stmt = $pdo->prepare("SELECT * FROM formulaires WHERE code = ?");
$stmt->execute([$formulaireCode]);
$formulaire = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$formulaire) {
    setFlashMessage("Formulaire non trouvé.", 'danger');
    rediriger('dashboard.php');
}

// Charger la soumission avec vérification des droits
$query = "SELECT r.*, 
          c.titre as campagne_nom,
          v.nom as ville_nom,
          e.nom as etablissement_nom,
          e.type as etablissement_type,
          u.prenom as agent_prenom,
          u.nom as agent_nom
          FROM formulaire_reponses r
          LEFT JOIN campagnes c ON r.campagne_id = c.id
          LEFT JOIN villes v ON r.ville_id = v.id
          LEFT JOIN campagne_etablissements ce ON r.etablissement_id = ce.id
          LEFT JOIN etablissements e ON ce.etablissement_id = e.id
          LEFT JOIN utilisateurs u ON r.agent_id = u.id
          WHERE r.id = ? AND r.formulaire_id = ?";

$params = [$soumissionId, $formulaire['id']];

// Si agent_recenseur, ne voir que ses propres soumissions
if ($agentRole === 'agent_recenseur') {
    $query .= " AND r.agent_id = ?";
    $params[] = $agentId;
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$soumission = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$soumission) {
    setFlashMessage("Questionnaire introuvable ou vous n'avez pas l'accès.", 'danger');
    rediriger('pages/enquetes/mes-soumissions.php?form=' . $formulaireCode);
}

// Charger les sections et champs pour affichage
$stmt = $pdo->prepare("SELECT * FROM formulaire_sections WHERE formulaire_id = ? AND est_actif = 1 ORDER BY ordre");
$stmt->execute([$formulaire['id']]);
$sections = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($sections as &$section) {
    $stmt = $pdo->prepare("SELECT * FROM formulaire_champs WHERE section_id = ? AND est_actif = 1 ORDER BY ordre");
    $stmt->execute([$section['id']]);
    $section['champs'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
unset($section);

// Décoder les réponses et métadonnées
$reponses = json_decode($soumission['reponses'] ?? '{}', true);
$metadata = json_decode($soumission['metadata'] ?? '{}', true);

// Fonction pour afficher la valeur d'un champ
function displayValue($champ, $valeur) {
    if ($valeur === null || $valeur === '' || (is_array($valeur) && empty($valeur))) {
        return '<span class="text-muted fst-italic">Non répondu</span>';
    }
    
    $options = [];
    if (!empty($champ['options'])) {
        $opts = is_string($champ['options']) ? json_decode($champ['options'], true) : $champ['options'];
        if (is_array($opts)) {
            foreach ($opts as $opt) {
                if (is_array($opt)) {
                    $options[$opt['value'] ?? $opt['valeur'] ?? ''] = $opt['label'] ?? $opt['libelle'] ?? '';
                }
            }
        }
    }
    
    switch ($champ['type']) {
        case 'binaire':
            $val = is_string($valeur) ? strtolower($valeur) : ($valeur ? 'oui' : 'non');
            $badgeClass = $val === 'oui' ? 'bg-success' : 'bg-secondary';
            $label = $options[$val] ?? ($val === 'oui' ? 'OUI' : 'NON');
            return "<span class=\"badge {$badgeClass}\">{$label}</span>";
            
        case 'checkbox':
            if (!is_array($valeur)) $valeur = [$valeur];
            $labels = [];
            foreach ($valeur as $v) {
                $labels[] = $options[$v] ?? $v;
            }
            return '<ul class="list-unstyled mb-0"><li>' . implode('</li><li>', array_map('htmlspecialchars', $labels)) . '</li></ul>';
            
        case 'choix':
            return htmlspecialchars($options[$valeur] ?? $valeur);
            
        case 'nombre':
            return htmlspecialchars($valeur);
            
        default:
            return htmlspecialchars($valeur);
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détail Questionnaire <?= nettoyer($soumission['numero_questionnaire']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
    <style>
        .questionnaire-detail { max-width: 900px; margin: 0 auto; }
        .info-card { background: #f8f9fa; border-left: 4px solid var(--bs-primary); }
        .section-header { background: linear-gradient(135deg, var(--bs-primary), var(--bs-info)); color: white; }
        .reponse-box { background: white; border: 1px solid #dee2e6; border-radius: 8px; padding: 15px; }
    </style>
</head>
<body>
    <?php 
    if (!aRole('agent_recenseur')) {
        include __DIR__ . '/../../includes/sidebar.php';
    }
    ?>

    <div class="main-content <?= aRole('agent_recenseur') ? 'w-100' : '' ?>">
        <div class="container py-4 questionnaire-detail">
            <!-- En-tête -->
            <div class="d-flex justify-content-between align-items-start mb-4">
                <div>
                    <h2><i class="bi bi-clipboard-check text-primary"></i> Questionnaire</h2>
                    <p class="text-muted mb-0"><?= nettoyer($formulaire['nom']) ?></p>
                </div>
                <div class="d-flex gap-2">
                    <a href="mes-soumissions.php?form=<?= $formulaireCode ?>" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Retour
                    </a>
                    <a href="nouveau.php?form=<?= $formulaireCode ?>&action=edit&id=<?= $soumissionId ?>" class="btn btn-warning">
                        <i class="bi bi-pencil"></i> Modifier
                    </a>
                </div>
            </div>

            <!-- Informations générales -->
            <div class="card info-card mb-4">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <h5 class="text-primary mb-3">
                                <i class="bi bi-qr-code"></i> <?= nettoyer($soumission['numero_questionnaire']) ?>
                            </h5>
                            <table class="table table-sm table-borderless mb-0">
                                <tr>
                                    <td class="text-muted">Date:</td>
                                    <td><?= date('d/m/Y H:i', strtotime($soumission['date_saisie'])) ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Statut:</td>
                                    <td>
                                        <?php if ($soumission['statut'] === 'complet'): ?>
                                            <span class="badge bg-success">Complet</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Brouillon</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-4">
                            <h6 class="text-muted">Campagne</h6>
                            <p class="mb-1"><?= nettoyer($soumission['campagne_nom'] ?? 'N/A') ?></p>
                            <h6 class="text-muted mt-2">Lieu</h6>
                            <p class="mb-0">
                                <strong><?= nettoyer($soumission['etablissement_nom'] ?? 'N/A') ?></strong><br>
                                <small class="text-muted"><?= nettoyer($soumission['ville_nom'] ?? 'N/A') ?> - <?= nettoyer($soumission['etablissement_type'] ?? '') ?></small>
                            </p>
                        </div>
                        <div class="col-md-4">
                            <h6 class="text-muted">Identification</h6>
                            <table class="table table-sm table-borderless mb-0">
                                <tr>
                                    <td class="text-muted">Sexe:</td>
                                    <td><?= ($metadata['sexe'] ?? '') === 'M' ? '♂ Masculin' : (($metadata['sexe'] ?? '') === 'F' ? '♀ Féminin' : 'N/A') ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Âge:</td>
                                    <td><?= $metadata['age'] ?? 'N/A' ?> ans</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Niveau:</td>
                                    <td><?= nettoyer($metadata['niveau'] ?? 'N/A') ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Statut:</td>
                                    <td><?= $metadata['statut'] === 'nouveau' ? 'Nouveau' : ($metadata['statut'] === 'redoublant' ? 'Redoublant' : 'N/A') ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sections et réponses -->
            <?php foreach ($sections as $section): 
                $hasReponses = false;
                foreach ($section['champs'] as $champ) {
                    $val = $reponses[$champ['code']] ?? null;
                    if ($val !== null && $val !== '' && !(is_array($val) && empty($val))) {
                        $hasReponses = true;
                        break;
                    }
                }
            ?>
            <div class="card mb-4">
                <div class="card-header section-header">
                    <strong><?= nettoyer($section['titre']) ?></strong>
                </div>
                <div class="card-body">
                    <?php if (!$hasReponses): ?>
                    <p class="text-muted fst-italic mb-0">Aucune réponse dans cette section</p>
                    <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($section['champs'] as $champ): 
                            $valeur = $reponses[$champ['code']] ?? null;
                        ?>
                        <div class="col-md-6">
                            <div class="reponse-box h-100">
                                <label class="text-muted small d-block mb-2"><?= nettoyer($champ['libelle']) ?></label>
                                <div class="fw-bold"><?= displayValue($champ, $valeur) ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>

            <!-- Actions -->
            <div class="d-flex justify-content-between mb-4">
                <a href="mes-soumissions.php?form=<?= $formulaireCode ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Retour à mes soumissions
                </a>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-danger" onclick="confirmerSuppression()">
                        <i class="bi bi-trash"></i> Supprimer
                    </button>
                    <a href="nouveau.php?form=<?= $formulaireCode ?>&action=edit&id=<?= $soumissionId ?>" class="btn btn-primary">
                        <i class="bi bi-pencil"></i> Modifier
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de confirmation -->
    <div class="modal fade" id="modalSupprimer" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmer la suppression</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Êtes-vous sûr de vouloir supprimer le questionnaire <strong><?= nettoyer($soumission['numero_questionnaire']) ?></strong> ?</p>
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i> Cette action est irréversible.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <a href="supprimer-soumission.php?id=<?= $soumissionId ?>&form=<?= $formulaireCode ?>" class="btn btn-danger">Supprimer</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function confirmerSuppression() {
        new bootstrap.Modal(document.getElementById('modalSupprimer')).show();
    }
    </script>
</body>
</html>
