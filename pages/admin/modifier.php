<?php
/**
 * Modification d'un utilisateur
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerRoles(['admin_national']);

global $pdo;

$csrf_token = genererCsrfToken();
$erreurs = [];
$flash = getFlashMessage();

$user_id = (int)($_GET['id'] ?? 0);
if ($user_id === 0) {
    setFlashMessage('Utilisateur non trouvé', 'danger');
    rediriger('pages/admin/utilisateurs.php');
}

// Récupérer l'utilisateur
$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    setFlashMessage('Utilisateur non trouvé', 'danger');
    rediriger('pages/admin/utilisateurs.php');
}

// Données de référence
$roles = $pdo->query("SELECT * FROM roles ORDER BY nom")->fetchAll();
$provinces = $pdo->query("SELECT * FROM provinces ORDER BY nom")->fetchAll();
$etablissements = $pdo->query("SELECT e.*, v.nom as ville_nom 
                               FROM etablissements e 
                               JOIN villes v ON e.ville_id = v.id 
                               ORDER BY e.nom")->fetchAll();

// Traitement POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifierCsrfToken($_POST['csrf_token'] ?? '')) {
        $erreurs[] = "Token de sécurité invalide";
    } else {
        $prenom = trim($_POST['prenom'] ?? '');
        $nom = trim($_POST['nom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $role_id = (int)($_POST['role_id'] ?? 0);
        $province_id = !empty($_POST['province_id']) ? (int)$_POST['province_id'] : null;
        $etablissement_id = !empty($_POST['etablissement_id']) ? (int)$_POST['etablissement_id'] : null;
        $actif = isset($_POST['actif']) ? 1 : 0;
        
        // Validation
        if (empty($prenom)) $erreurs[] = "Prénom obligatoire";
        if (empty($nom)) $erreurs[] = "Nom obligatoire";
        if (empty($email)) $erreurs[] = "Email obligatoire";
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erreurs[] = "Email invalide";
        if ($role_id === 0) $erreurs[] = "Rôle obligatoire";
        
        // Vérifier email unique
        if ($email !== $user['email']) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user_id]);
            if ($stmt->fetchColumn() > 0) $erreurs[] = "Cet email est déjà utilisé";
        }
        
        if (empty($erreurs)) {
            try {
                $stmt = $pdo->prepare("UPDATE utilisateurs 
                                      SET prenom = ?, nom = ?, email = ?, telephone = ?, 
                                          role_id = ?, province_id = ?, etablissement_id = ?, actif = ?
                                      WHERE id = ?");
                $stmt->execute([$prenom, $nom, $email, $telephone, $role_id, $province_id, $etablissement_id, $actif, $user_id]);
                
                logAction('utilisateur_modifie', $user_id, 'utilisateur', ['email' => $email]);
                setFlashMessage("Utilisateur '{$prenom} {$nom}' modifié avec succès", 'success');
                rediriger('pages/admin/utilisateurs.php');
            } catch (PDOException $e) {
                $erreurs[] = "Erreur: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier utilisateur - <?= APP_NAME ?></title>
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4><i class="bi bi-pencil"></i> Modifier l'utilisateur</h4>
                    <a href="<?= url('pages/admin/utilisateurs.php') ?>" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left"></i> Retour
                    </a>
                </div>
                
                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show"><?= $flash['text'] ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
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
                
                <div class="card shadow-sm">
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                            
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label class="form-label">Prénom *</label>
                                    <input type="text" name="prenom" class="form-control" value="<?= nettoyer($user['prenom']) ?>" required>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label">Nom *</label>
                                    <input type="text" name="nom" class="form-control" value="<?= nettoyer($user['nom']) ?>" required>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label">Email *</label>
                                    <input type="email" name="email" class="form-control" value="<?= nettoyer($user['email']) ?>" required>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label">Téléphone</label>
                                    <input type="tel" name="telephone" class="form-control" value="<?= nettoyer($user['telephone'] ?? '') ?>">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label">Rôle *</label>
                                    <select name="role_id" id="role_id" class="form-select" required>
                                        <option value="">Choisir...</option>
                                        <?php foreach ($roles as $r): ?>
                                        <option value="<?= $r['id'] ?>" data-nom="<?= $r['nom'] ?>" 
                                            <?= $user['role_id'] == $r['id'] ? 'selected' : '' ?>>
                                            <?= nettoyer($r['libelle']) ?> (<?= nettoyer($r['nom']) ?>)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-md-6" id="province_field" style="display: <?= in_array($user['role_id'], [2, 3]) ? 'block' : 'none' ?>">
                                    <label class="form-label">Province</label>
                                    <select name="province_id" id="province_id" class="form-select">
                                        <option value="">Toutes</option>
                                        <?php foreach ($provinces as $p): ?>
                                        <option value="<?= $p['id'] ?>" <?= $user['province_id'] == $p['id'] ? 'selected' : '' ?>>
                                            <?= nettoyer($p['nom']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-md-6" id="etablissement_field" style="display: <?= $user['role_id'] == 3 ? 'block' : 'none' ?>">
                                    <label class="form-label">Établissement</label>
                                    <select name="etablissement_id" class="form-select">
                                        <option value="">Choisir...</option>
                                        <?php foreach ($etablissements as $e): ?>
                                        <option value="<?= $e['id'] ?>" <?= $user['etablissement_id'] == $e['id'] ? 'selected' : '' ?>>
                                            <?= nettoyer($e['nom']) ?> (<?= nettoyer($e['ville_nom']) ?>)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="form-check mt-4">
                                        <input class="form-check-input" type="checkbox" name="actif" id="actif" value="1" <?= $user['actif'] ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="actif">Compte actif</label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mt-4 d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-lg"></i> Enregistrer
                                </button>
                                <a href="<?= url('pages/admin/utilisateurs.php') ?>" class="btn btn-outline-secondary">Annuler</a>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script>
    document.getElementById('role_id').addEventListener('change', function() {
        const option = this.options[this.selectedIndex];
        const role = option.dataset.nom;
        
        document.getElementById('province_field').style.display = 
            (role === 'coordinateur_provincial' || role === 'point_focal') ? 'block' : 'none';
        document.getElementById('etablissement_field').style.display = 
            (role === 'point_focal') ? 'block' : 'none';
    });
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
