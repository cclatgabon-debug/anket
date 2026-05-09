<?php
/**
 * Gestion des utilisateurs (Admin)
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerRole('admin_national');

global $pdo;
$erreurs = [];
$success = '';

// Action: Créer utilisateur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'creer') {
    $email = trim($_POST['email'] ?? '');
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $role_id = (int)($_POST['role_id'] ?? 0);
    $province_id = !empty($_POST['province_id']) ? (int)$_POST['province_id'] : null;
    $etablissement_id = !empty($_POST['etablissement_id']) ? (int)$_POST['etablissement_id'] : null;
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';
    
    // Validation
    if (empty($email)) $erreurs[] = "L'email est obligatoire";
    if (empty($nom)) $erreurs[] = "Le nom est obligatoire";
    if (empty($prenom)) $erreurs[] = "Le prenom est obligatoire";
    if ($role_id === 0) $erreurs[] = "Le role est obligatoire";
    if (strlen($mot_de_passe) < 6) $erreurs[] = "Le mot de passe doit faire au moins 6 caracteres";
    
    // Vérifier email unique
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetchColumn() > 0) $erreurs[] = "Cet email est deja utilise";
    
    if (empty($erreurs)) {
        $hash = password_hash($mot_de_passe, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT INTO utilisateurs (email, mot_de_passe, nom, prenom, role_id, province_id, etablissement_id) 
                              VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$email, $hash, $nom, $prenom, $role_id, $province_id, $etablissement_id])) {
            $success = "Utilisateur cree avec succes";
            logAction('utilisateur_cree', $pdo->lastInsertId(), 'utilisateur');
        }
    }
}

// Action: Changer statut (activer/desactiver)
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    if (!verifierCsrfToken($_GET['csrf'] ?? '')) {
        setFlashMessage('Token de sécurité invalide', 'danger');
        rediriger('pages/admin/utilisateurs.php');
    }
    $id = (int)$_GET['toggle'];
    $stmt = $pdo->prepare("UPDATE utilisateurs SET actif = NOT actif WHERE id = ?");
    $stmt->execute([$id]);
    logAction('utilisateur_toggle', $id, 'utilisateur');
    rediriger('pages/admin/utilisateurs.php', 'Statut modifie', 'success');
}

// Action: Reset mot de passe
if (isset($_GET['reset']) && is_numeric($_GET['reset'])) {
    if (!verifierCsrfToken($_GET['csrf'] ?? '')) {
        setFlashMessage('Token de sécurité invalide', 'danger');
        rediriger('pages/admin/utilisateurs.php');
    }
    $id = (int)$_GET['reset'];
    $nouveau_mdp = bin2hex(random_bytes(4)); // 8 caracteres
    $hash = password_hash($nouveau_mdp, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?");
    $stmt->execute([$hash, $id]);
    logAction('utilisateur_reset_mdp', $id, 'utilisateur');
    $success = "Mot de passe reinitialise. Nouveau: <strong>$nouveau_mdp</strong> (a communiquer a l'utilisateur)";
}

// Liste des utilisateurs
$page = (int)($_GET['page'] ?? 1);
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

$count = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE id != 1")->fetchColumn();

$stmt = $pdo->query("SELECT u.*, r.nom as role_nom, p.nom as province_nom 
                     FROM utilisateurs u 
                     JOIN roles r ON u.role_id = r.id 
                     LEFT JOIN provinces p ON u.province_id = p.id
                     WHERE u.id != 1
                     ORDER BY u.created_at DESC
                     LIMIT $limit OFFSET $offset");
$utilisateurs = $stmt->fetchAll();

$pagination = paginer($page, $count);

// Données pour formulaire
$roles = $pdo->query("SELECT * FROM roles ORDER BY id")->fetchAll();
$provinces = $pdo->query("SELECT * FROM provinces ORDER BY nom")->fetchAll();

$flash = getFlashMessage();
$csrf_token = genererCsrfToken();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilisateurs - <?= APP_NAME ?></title>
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
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-4 border-bottom">
                    <h1 class="h2"><i class="bi bi-people"></i> Gestion des utilisateurs</h1>
                </div>
                
                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
                    <?= $flash['text'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                <div class="alert alert-success"><?= $success ?></div>
                <?php endif; ?>
                
                <?php if (!empty($erreurs)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($erreurs as $e): ?>
                        <li><?= $e ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <div class="row">
                    <!-- Formulaire création -->
                    <div class="col-12 col-lg-4">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="bi bi-person-plus"></i> Nouvel utilisateur</h5>
                            </div>
                            <div class="card-body">
                                <div class="alert alert-info border-0 small py-2 mb-3">
                                    <i class="bi bi-info-circle me-1"></i>
                                    <strong>Agent recenseur</strong> : accède uniquement à l'espace de saisie simplifié (<code>/pages/agent/</code>), sans tableau de bord. Idéal pour le personnel de terrain.
                                </div>
                                <form method="POST">
                                    <input type="hidden" name="action" value="creer">
                                    <input type="hidden" name="csrf_token" value="<?= genererCsrfToken() ?>">
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Email *</label>
                                        <input type="email" name="email" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Nom *</label>
                                        <input type="text" name="nom" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Prenom *</label>
                                        <input type="text" name="prenom" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Role *</label>
                                        <select name="role_id" id="role_select" class="form-select" required>
                                            <option value="">Choisir...</option>
                                            <?php foreach ($roles as $r): ?>
                                            <option value="<?= $r['id'] ?>" data-nom="<?= $r['nom'] ?>">
                                                <?= ucfirst(str_replace('_', ' ', $r['nom'])) ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3" id="province_field" style="display:none;">
                                        <label class="form-label">Province</label>
                                        <select name="province_id" class="form-select">
                                            <option value="">Choisir...</option>
                                            <?php foreach ($provinces as $p): ?>
                                            <option value="<?= $p['id'] ?>"><?= nettoyer($p['nom']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3" id="etablissement_field" style="display:none;">
                                        <label class="form-label">Etablissement (ID temporaire)</label>
                                        <input type="number" name="etablissement_id" class="form-control">
                                        <small class="text-muted">Selectionnera etablissement apres creation</small>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Mot de passe temporaire *</label>
                                        <input type="text" name="mot_de_passe" class="form-control" 
                                               value="<?= bin2hex(random_bytes(4)) ?>" required>
                                        <small class="text-muted">Min 6 caracteres. A communiquer a l'utilisateur.</small>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="bi bi-check-lg"></i> Creer l'utilisateur
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Liste utilisateurs -->
                    <div class="col-12 col-lg-8">
                        <div class="card shadow-sm">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Utilisateur</th>
                                            <th>Rôle</th>
                                            <th>Province</th>
                                            <th>Statut</th>
                                            <th>Dernière connexion</th>
                                            <th>Saisies</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($utilisateurs as $u): ?>
                                        <tr class="<?= $u['actif'] ? '' : 'table-secondary' ?>">
                                            <td>
                                                <strong><?= nettoyer($u['prenom'] . ' ' . $u['nom']) ?></strong><br>
                                                <small class="text-muted"><?= nettoyer($u['email']) ?></small>
                                            </td>
                                            <td>
                                                <?php
                                                $role_colors = ['admin_national'=>'danger','directeur_national'=>'danger','point_focal_national'=>'info','analyste'=>'info','coordinateur_provincial'=>'warning','point_focal'=>'primary','agent_recenseur'=>'success'];
                                                $rc = $role_colors[$u['role_nom']] ?? 'secondary';
                                                ?>
                                                <span class="badge bg-<?= $rc ?>"><?= ucfirst(str_replace('_', ' ', $u['role_nom'])) ?></span>
                                                <?php if ($u['role_nom'] === 'agent_recenseur'): ?>
                                                <a href="<?= APP_URL ?>/pages/agent/accueil.php" target="_blank" class="ms-1" title="Voir l'espace agent"><i class="bi bi-box-arrow-up-right small"></i></a>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= $u['province_nom'] ? nettoyer($u['province_nom']) : '-' ?></td>
                                            <td>
                                                <span class="badge bg-<?= $u['actif'] ? 'success' : 'secondary' ?>">
                                                    <?= $u['actif'] ? 'Actif' : 'Inactif' ?>
                                                </span>
                                            </td>
                                            <td class="small text-muted">
                                                <?= $u['derniere_connexion'] ? formatDateTime($u['derniere_connexion']) : '<span class="text-muted">Jamais</span>' ?>
                                            </td>
                                            <td class="text-center">
                                                <?php
                                                $nb_saisies = $pdo->prepare('SELECT COUNT(*) FROM reponses_eleves WHERE saisi_par = ?');
                                                $nb_saisies->execute([$u['id']]);
                                                $ns = (int)$nb_saisies->fetchColumn();
                                                ?>
                                                <?= $ns > 0 ? '<span class="badge bg-light text-dark">'.$ns.'</span>' : '<span class="text-muted">—</span>' ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="<?= url('pages/admin/modifier.php') ?>?id=<?= $u['id'] ?>" class="btn btn-outline-primary" title="Modifier">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="?toggle=<?= $u['id'] ?>&csrf=<?= $csrf_token ?>" class="btn btn-outline-<?= $u['actif'] ? 'warning' : 'success' ?>" 
                                                       title="<?= $u['actif'] ? 'Desactiver' : 'Activer' ?>"
                                                       onclick="return confirm('Confirmer ?')">
                                                        <i class="bi bi-power"></i>
                                                    </a>
                                                    <a href="?reset=<?= $u['id'] ?>&csrf=<?= $csrf_token ?>" class="btn btn-outline-info" title="Reset mdp"
                                                       onclick="return confirm('Reinitialiser le mot de passe ?')">
                                                        <i class="bi bi-key"></i>
                                                    </a>
                                                    <button type="button" class="btn btn-outline-danger" 
                                                            data-bs-toggle="modal" data-bs-target="#deleteModal<?= $u['id'] ?>" title="Supprimer">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <?php if ($pagination['total_pages'] > 1): ?>
                            <div class="card-footer">
                                <nav>
                                    <ul class="pagination justify-content-center mb-0">
                                        <?php if ($pagination['has_prev']): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?= $page - 1 ?>">Precedent</a>
                                        </li>
                                        <?php endif; ?>
                                        <li class="page-item active">
                                            <span class="page-link"><?= $page ?> / <?= $pagination['total_pages'] ?></span>
                                        </li>
                                        <?php if ($pagination['has_next']): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?= $page + 1 ?>">Suivant</a>
                                        </li>
                                        <?php endif; ?>
                                    </ul>
                                </nav>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script>
    document.getElementById('role_select').addEventListener('change', function() {
        const option = this.options[this.selectedIndex];
        const role = option.dataset.nom;
        
        document.getElementById('province_field').style.display = 
            (role === 'coordinateur_provincial' || role === 'point_focal') ? 'block' : 'none';
        document.getElementById('etablissement_field').style.display = 
            (role === 'point_focal') ? 'block' : 'none';
        // Info agent_recenseur
        const agentInfo = document.getElementById('agentInfo');
        if (agentInfo) agentInfo.style.display = (role === 'agent_recenseur') ? 'block' : 'none';
    });
    </script>
    
    <!-- Modals Suppression Utilisateurs (hors tableau) -->
    <?php foreach ($utilisateurs as $u): ?>
    <div class="modal fade" id="deleteModal<?= $u['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-sm modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmer la suppression</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    Supprimer l'utilisateur <strong><?= nettoyer($u['prenom'] . ' ' . $u['nom']) ?></strong> ?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <a href="<?= url('pages/admin/supprimer.php') ?>?id=<?= $u['id'] ?>&csrf=<?= $csrf_token ?>" class="btn btn-sm btn-danger">Supprimer</a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= APP_URL ?>/assets/js/main.js"></script>
</body>
</html>
