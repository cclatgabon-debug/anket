<?php
/**
 * Mes Soumissions - Interface pour l'Agent Recenseur
 * Affiche uniquement les questionnaires soumis par l'agent connecté
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';

// Vérifier que l'utilisateur est connecté (tous les rôles peuvent voir leurs soumissions)
if (!estConnecte()) {
    rediriger('index.php');
}

$agentId = getUtilisateurId();
$agentRole = $_SESSION['role'] ?? '';

// Récupérer le code du formulaire
$formulaireCode = $_GET['form'] ?? 'tabac';

// Charger le formulaire
$stmt = $pdo->prepare("SELECT * FROM formulaires WHERE code = ?");
$stmt->execute([$formulaireCode]);
$formulaire = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$formulaire) {
    setFlashMessage("Formulaire non trouvé.", 'danger');
    rediriger('dashboard.php');
}

// Pagination
$page = (int)($_GET['page'] ?? 1);
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Filtres
$dateDebut = $_GET['date_debut'] ?? '';
$dateFin = $_GET['date_fin'] ?? '';
$search = $_GET['search'] ?? '';

// Construire la requête
$params = [$formulaire['id'], $agentId];
$whereClause = "WHERE r.formulaire_id = ? AND r.agent_id = ?";

if ($dateDebut) {
    $whereClause .= " AND DATE(r.date_saisie) >= ?";
    $params[] = $dateDebut;
}
if ($dateFin) {
    $whereClause .= " AND DATE(r.date_saisie) <= ?";
    $params[] = $dateFin;
}
if ($search) {
    $whereClause .= " AND r.numero_questionnaire LIKE ?";
    $params[] = "%$search%";
}

// Compter le total
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM formulaire_reponses r $whereClause");
$countStmt->execute($params);
$total = $countStmt->fetchColumn();
$totalPages = ceil($total / $perPage);

// Récupérer les soumissions
$query = "SELECT r.*, 
          c.titre as campagne_nom,
          v.nom as ville_nom,
          e.nom as etablissement_nom,
          u.prenom as agent_prenom,
          u.nom as agent_nom
          FROM formulaire_reponses r
          LEFT JOIN campagnes c ON r.campagne_id = c.id
          LEFT JOIN villes v ON r.ville_id = v.id
          LEFT JOIN campagne_etablissements ce ON r.etablissement_id = ce.id
          LEFT JOIN etablissements e ON ce.etablissement_id = e.id
          LEFT JOIN utilisateurs u ON r.agent_id = u.id
          $whereClause
          ORDER BY r.date_saisie DESC
          LIMIT $perPage OFFSET $offset";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$soumissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques pour cet agent
$statsStmt = $pdo->prepare("SELECT 
    COUNT(*) as total,
    COUNT(DISTINCT DATE(date_saisie)) as jours_actifs,
    DATE(MAX(date_saisie)) as derniere_soumission
    FROM formulaire_reponses 
    WHERE formulaire_id = ? AND agent_id = ?");
$statsStmt->execute([$formulaire['id'], $agentId]);
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Soumissions - <?= nettoyer($formulaire['nom']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
    <style>
        .stat-card { border-left: 4px solid var(--bs-primary); }
        .soumission-row:hover { background-color: #f8f9fa; }
        .badge-statut-complet { background: #28a745; }
        .badge-statut-brouillon { background: #ffc107; color: #000; }
    </style>
</head>
<body>
    <?php 
    // Sidebar conditionnelle - pas de sidebar pour agent_recenseur
    if (!aRole('agent_recenseur')) {
        include __DIR__ . '/../../includes/sidebar.php';
    }
    ?>

    <div class="main-content <?= aRole('agent_recenseur') ? 'w-100' : '' ?>">
        <div class="container-fluid py-4">
            <!-- En-tête -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2>
                        <i class="bi bi-clipboard-data text-primary"></i> 
                        Mes Soumissions
                    </h2>
                    <p class="text-muted mb-0"><?= nettoyer($formulaire['nom']) ?></p>
                </div>
                <div class="d-flex gap-2">
                    <a href="nouveau.php?form=<?= $formulaireCode ?>" class="btn btn-success">
                        <i class="bi bi-plus-lg"></i> Nouveau Questionnaire
                    </a>
                    <?php if (!aRole('agent_recenseur')): ?>
                    <a href="../admin/formulaires.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Retour
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
                <?= $flash['text'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- Statistiques personnelles -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card stat-card shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="text-muted mb-1">Total soumis</h6>
                                    <h3 class="mb-0"><?= $stats['total'] ?? 0 ?></h3>
                                </div>
                                <div class="bg-primary bg-opacity-10 p-3 rounded">
                                    <i class="bi bi-clipboard-check fs-4 text-primary"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card stat-card shadow-sm" style="border-left-color: var(--bs-success);">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="text-muted mb-1">Jours actifs</h6>
                                    <h3 class="mb-0"><?= $stats['jours_actifs'] ?? 0 ?></h3>
                                </div>
                                <div class="bg-success bg-opacity-10 p-3 rounded">
                                    <i class="bi bi-calendar-check fs-4 text-success"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card stat-card shadow-sm" style="border-left-color: var(--bs-info);">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="text-muted mb-1">Dernière soumission</h6>
                                    <h5 class="mb-0">
                                        <?= $stats['derniere_soumission'] ? date('d/m/Y', strtotime($stats['derniere_soumission'])) : 'Aucune' ?>
                                    </h5>
                                </div>
                                <div class="bg-info bg-opacity-10 p-3 rounded">
                                    <i class="bi bi-clock-history fs-4 text-info"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filtres -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3 align-items-end">
                        <input type="hidden" name="form" value="<?= $formulaireCode ?>">
                        
                        <div class="col-md-3">
                            <label class="form-label small">Rechercher</label>
                            <input type="text" name="search" class="form-control form-control-sm" 
                                   placeholder="N° questionnaire..." value="<?= nettoyer($search) ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Du</label>
                            <input type="date" name="date_debut" class="form-control form-control-sm" 
                                   value="<?= $dateDebut ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Au</label>
                            <input type="date" name="date_fin" class="form-control form-control-sm" 
                                   value="<?= $dateFin ?>">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary btn-sm w-100">
                                <i class="bi bi-funnel"></i> Filtrer
                            </button>
                        </div>
                        <div class="col-md-3 text-end">
                            <a href="mes-soumissions.php?form=<?= $formulaireCode ?>" class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-x-lg"></i> Réinitialiser
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Liste des soumissions -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-list-ul"></i> Mes questionnaires (<?= $total ?>)</h5>
                        <?php if ($totalPages > 1): ?>
                        <nav aria-label="Pagination">
                            <ul class="pagination pagination-sm mb-0">
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                    <a class="page-link" href="?form=<?= $formulaireCode ?>&page=<?= $i ?>&search=<?= urlencode($search) ?>&date_debut=<?= $dateDebut ?>&date_fin=<?= $dateFin ?>">
                                        <?= $i ?>
                                    </a>
                                </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($soumissions)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-clipboard-x display-4 text-muted"></i>
                        <p class="mt-3 text-muted">Aucune soumission trouvée.</p>
                        <a href="nouveau.php?form=<?= $formulaireCode ?>" class="btn btn-primary">
                            <i class="bi bi-plus-lg"></i> Créer mon premier questionnaire
                        </a>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>N° Questionnaire</th>
                                    <th>Campagne</th>
                                    <th>Lieu</th>
                                    <th>Date</th>
                                    <th>Statut</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($soumissions as $s): 
                                    $metadata = json_decode($s['metadata'] ?? '{}', true);
                                    $reponses = json_decode($s['reponses'] ?? '{}', true);
                                    $progression = count(array_filter($reponses, fn($v) => $v !== null && $v !== ''));
                                ?>
                                <tr class="soumission-row">
                                    <td>
                                        <strong><?= nettoyer($s['numero_questionnaire']) ?></strong>
                                        <?php if ($metadata['sexe'] ?? false): ?>
                                        <span class="badge bg-light text-dark ms-1">
                                            <?= $metadata['sexe'] === 'M' ? '♂' : '♀' ?> 
                                            <?= $metadata['age'] ?? '' ?> ans
                                        </span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= nettoyer($s['campagne_nom'] ?? 'N/A') ?></td>
                                    <td>
                                        <small>
                                            <?= nettoyer($s['ville_nom'] ?? 'N/A') ?><br>
                                            <span class="text-muted"><?= nettoyer($s['etablissement_nom'] ?? 'N/A') ?></span>
                                        </small>
                                    </td>
                                    <td><?= date('d/m/Y H:i', strtotime($s['date_saisie'])) ?></td>
                                    <td>
                                        <?php if ($s['statut'] === 'complet'): ?>
                                        <span class="badge badge-statut-complet">Complet</span>
                                        <?php else: ?>
                                        <span class="badge badge-statut-brouillon">Brouillon</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            <a href="voir-soumission.php?id=<?= $s['id'] ?>&form=<?= $formulaireCode ?>" 
                                               class="btn btn-outline-primary" title="Voir">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="nouveau.php?form=<?= $formulaireCode ?>&action=edit&id=<?= $s['id'] ?>" 
                                               class="btn btn-outline-secondary" title="Modifier">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <button type="button" class="btn btn-outline-danger" 
                                                    onclick="confirmerSuppression(<?= $s['id'] ?>, '<?= $s['numero_questionnaire'] ?>')"
                                                    title="Supprimer">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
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
                    <p>Êtes-vous sûr de vouloir supprimer le questionnaire <strong id="numQuestionnaire"></strong> ?</p>
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i> Cette action est irréversible.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <a href="#" id="btnConfirmerSuppr" class="btn btn-danger">Supprimer</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function confirmerSuppression(id, numero) {
        document.getElementById('numQuestionnaire').textContent = numero;
        document.getElementById('btnConfirmerSuppr').href = 'supprimer-soumission.php?id=' + id + '&form=<?= $formulaireCode ?>';
        new bootstrap.Modal(document.getElementById('modalSupprimer')).show();
    }
    </script>
</body>
</html>
