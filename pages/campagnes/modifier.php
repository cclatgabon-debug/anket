<?php
/**
 * Modification d'une campagne
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerRoles(['admin_national', 'coordinateur_provincial']);

global $pdo;
$utilisateur = getUtilisateurConnecte();

$campagne_id = (int)($_GET['id'] ?? 0);
if ($campagne_id === 0) {
    rediriger('pages/campagnes/liste.php', 'Campagne non specifiee', 'danger');
}

// Récupérer la campagne
$stmt = $pdo->prepare("SELECT c.*, p.nom as province_nom 
                       FROM campagnes c 
                       LEFT JOIN provinces p ON c.province_id = p.id 
                       WHERE c.id = ?");
$stmt->execute([$campagne_id]);
$campagne = $stmt->fetch();

if (!$campagne) {
    rediriger('pages/campagnes/liste.php', 'Campagne non trouvee', 'danger');
}

// Récupérer les provinces de la campagne nationale
$provinces_nationales = [];
if ($campagne['province_id'] === null) {
    $stmt = $pdo->prepare("SELECT p.id, p.nom FROM provinces p 
                          JOIN campagne_provinces cp ON p.id = cp.province_id 
                          WHERE cp.campagne_id = ? ORDER BY p.nom");
    $stmt->execute([$campagne_id]);
    $provinces_nationales = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

// Vérifier droits
if (aRole('coordinateur_provincial')) {
    $acces_autorise = false;
    if ($campagne['province_id'] === null) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM campagne_provinces WHERE campagne_id = ? AND province_id = ?");
        $stmt->execute([$campagne_id, $utilisateur['province_id']]);
        $acces_autorise = $stmt->fetchColumn() > 0;
    } else {
        $acces_autorise = $campagne['province_id'] == $utilisateur['province_id'];
    }
    if (!$acces_autorise) {
        rediriger('pages/campagnes/liste.php', 'Acces non autorise', 'danger');
    }
}

$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Campagne nationale - modification des provinces
    if (isset($_POST['modifier_provinces']) && aRole('admin_national')) {
        $nouvelles_provinces = $_POST['provinces_nationales'] ?? [];
        
        // Supprimer les anciennes associations
        $pdo->prepare("DELETE FROM campagne_provinces WHERE campagne_id = ?")
            ->execute([$campagne_id]);
        
        // Ajouter les nouvelles
        if (!empty($nouvelles_provinces)) {
            $stmt = $pdo->prepare("INSERT INTO campagne_provinces (campagne_id, province_id) VALUES (?, ?)");
            foreach ($nouvelles_provinces as $prov_id) {
                $stmt->execute([$campagne_id, (int)$prov_id]);
            }
        }
        
        logAction('campagne_provinces_modifiees', $campagne_id, 'campagne');
        rediriger('pages/campagnes/modifier.php?id=' . $campagne_id, 'Provinces modifiees', 'success');
    }
    
    // Modification des informations de base
    $titre = trim($_POST['titre'] ?? '');
    $periode_debut = $_POST['periode_debut'] ?? '';
    $periode_fin = $_POST['periode_fin'] ?? '';
    $statut = $_POST['statut'] ?? 'preparation';
    $description = trim($_POST['description'] ?? '');
    
    if (empty($titre)) $erreurs[] = "Le titre est obligatoire";
    if (empty($periode_debut)) $erreurs[] = "La date de debut est obligatoire";
    if (empty($periode_fin)) $erreurs[] = "La date de fin est obligatoire";
    
    if (empty($erreurs)) {
        $stmt = $pdo->prepare("UPDATE campagnes SET 
            titre = ?, periode_debut = ?, periode_fin = ?, statut = ?, description = ?, updated_at = NOW()
            WHERE id = ?");
        
        if ($stmt->execute([$titre, $periode_debut, $periode_fin, $statut, $description, $campagne_id])) {
            logAction('campagne_modifiee', $campagne_id, 'campagne');
            rediriger('pages/campagnes/detail.php?id=' . $campagne_id, 'Campagne modifiee', 'success');
        }
    }
}

// Données pour le formulaire
$provinces = $pdo->query("SELECT * FROM provinces ORDER BY nom")->fetchAll();
$csrf_token = genererCsrfToken();
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier campagne - <?= APP_NAME ?></title>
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
                    <h1 class="h2"><i class="bi bi-pencil"></i> Modifier la campagne</h1>
                    <a href="<?= url('pages/campagnes/detail.php') ?>?id=<?= $campagne_id ?>" class="btn btn-outline-secondary">Retour</a>
                </div>
                
                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?>"><?= $flash['text'] ?></div>
                <?php endif; ?>
                
                <?php if (!empty($erreurs)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0"><?php foreach ($erreurs as $e) echo "<li>$e</li>"; ?></ul>
                </div>
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-12 col-lg-8">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Informations générales</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" class="row g-3">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                    
                                    <div class="col-12 col-md-4">
                                        <label class="form-label">Code</label>
                                        <input type="text" class="form-control" value="<?= nettoyer($campagne['code']) ?>" disabled>
                                    </div>
                                    
                                    <div class="col-12 col-md-4">
                                        <label class="form-label">Annee</label>
                                        <input type="number" class="form-control" value="<?= $campagne['annee'] ?>" disabled>
                                    </div>
                                    
                                    <div class="col-12 col-md-4">
                                        <label class="form-label">Type</label>
                                        <input type="text" class="form-control" value="<?= $campagne['province_id'] === null ? 'Nationale' : 'Provinciale' ?>" disabled>
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Titre *</label>
                                        <input type="text" name="titre" class="form-control" 
                                               value="<?= nettoyer($campagne['titre']) ?>" required>
                                    </div>
                                    
                                    <div class="col-12 col-md-6">
                                        <label class="form-label">Date debut *</label>
                                        <input type="date" name="periode_debut" class="form-control" 
                                               value="<?= $campagne['periode_debut'] ?>" required>
                                    </div>
                                    
                                    <div class="col-12 col-md-6">
                                        <label class="form-label">Date fin *</label>
                                        <input type="date" name="periode_fin" class="form-control" 
                                               value="<?= $campagne['periode_fin'] ?>" required>
                                    </div>
                                    
                                    <div class="col-12 col-md-6">
                                        <label class="form-label">Statut</label>
                                        <select name="statut" class="form-select">
                                            <option value="preparation" <?= $campagne['statut'] === 'preparation' ? 'selected' : '' ?>>Preparation</option>
                                            <option value="active" <?= $campagne['statut'] === 'active' ? 'selected' : '' ?>>Active</option>
                                            <option value="terminee" <?= $campagne['statut'] === 'terminee' ? 'selected' : '' ?>>Terminee</option>
                                            <option value="archivee" <?= $campagne['statut'] === 'archivee' ? 'selected' : '' ?>>Archivee</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Description</label>
                                        <textarea name="description" class="form-control" rows="3"><?= nettoyer($campagne['description']) ?></textarea>
                                    </div>
                                    
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-check-lg"></i> Enregistrer
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($campagne['province_id'] === null && aRole('admin_national')): ?>
                    <div class="col-12 col-lg-4">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="bi bi-globe"></i> Provinces participantes</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                    <input type="hidden" name="modifier_provinces" value="1">
                                    
                                    <div class="mb-3" style="max-height: 300px; overflow-y: auto;">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="select_all_provinces">
                                            <label class="form-check-label fw-bold" for="select_all_provinces">
                                                Toutes les provinces
                                            </label>
                                        </div>
                                        <hr class="my-2">
                                        
                                        <?php foreach ($provinces as $province): 
                                            $checked = isset($provinces_nationales[$province['id']]) ? 'checked' : '';
                                        ?>
                                        <div class="form-check">
                                            <input class="form-check-input province-checkbox" type="checkbox" 
                                                   name="provinces_nationales[]" value="<?= $province['id'] ?>"
                                                   id="prov_<?= $province['id'] ?>" <?= $checked ?>>
                                            <label class="form-check-label" for="prov_<?= $province['id'] ?>">
                                                <?= nettoyer($province['nom']) ?>
                                            </label>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-warning w-100">
                                        <i class="bi bi-arrow-repeat"></i> Mettre a jour les provinces
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.getElementById('select_all_provinces')?.addEventListener('change', function() {
        document.querySelectorAll('.province-checkbox').forEach(cb => cb.checked = this.checked);
    });
    </script>
</body>
</html>
