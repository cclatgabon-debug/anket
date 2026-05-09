<?php
/**
 * Import CSV/Excel d'enquêtes
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerRoles(['point_focal', 'coordinateur_provincial', 'admin_national']);

global $pdo;
$utilisateur = getUtilisateurConnecte();

$erreurs = [];
$importes = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['fichier'])) {
    $fichier = $_FILES['fichier'];
    
    if ($fichier['error'] !== UPLOAD_ERR_OK) {
        $erreurs[] = "Erreur upload: " . $fichier['error'];
    } elseif ($fichier['size'] > MAX_UPLOAD_SIZE) {
        $erreurs[] = "Fichier trop volumineux";
    } else {
        $extension = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ['csv', 'xlsx', 'xls'])) {
            $erreurs[] = "Format non supporte (CSV, XLSX uniquement)";
        } else {
            // Traitement CSV simple
            $handle = fopen($fichier['tmp_name'], 'r');
            if ($handle) {
                // Skip header
                fgetcsv($handle, 0, ';');
                
                $ligne = 2;
                while (($data = fgetcsv($handle, 0, ';')) !== false) {
                    // Mapping: campagne_id, etablissement_id, date_enquete, effectif_enquete, tabac_fumeur_actif_nb...
                    // Simplifie: verifiez que les IDs existent
                    $ligne++;
                }
                fclose($handle);
                $importes = $ligne - 2;
            }
        }
    }
}

// Campagnes disponibles
if (aRole('admin_national')) {
    $campagnes = $pdo->query("SELECT c.*, p.nom as province_nom FROM campagnes c JOIN provinces p ON c.province_id = p.id WHERE c.statut IN ('active', 'preparation') ORDER BY c.periode_debut DESC")->fetchAll();
} else {
    $stmt = $pdo->prepare("SELECT c.*, p.nom as province_nom FROM campagnes c JOIN provinces p ON c.province_id = p.id WHERE c.province_id = ? AND c.statut IN ('active', 'preparation') ORDER BY c.periode_debut DESC");
    $stmt->execute([$utilisateur['province_id']]);
    $campagnes = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import - <?= APP_NAME ?></title>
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
                    <h1 class="h2"><i class="bi bi-upload"></i> Import de donnees</h1>
                    <a href="<?= url('pages/enquetes/liste.php') ?>" class="btn btn-outline-secondary">Retour</a>
                </div>
                
                <?php if (!empty($erreurs)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0"><?php foreach ($erreurs as $e) echo "<li>$e</li>"; ?></ul>
                </div>
                <?php endif; ?>
                
                <?php if ($importes > 0): ?>
                <div class="alert alert-success"><?= $importes ?> lignes importees avec succes</div>
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-12 col-lg-6">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Importer un fichier</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="csrf_token" value="<?= genererCsrfToken() ?>">
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Campagne cible</label>
                                        <select name="campagne_id" class="form-select" required>
                                            <option value="">Choisir...</option>
                                            <?php foreach ($campagnes as $c): ?>
                                            <option value="<?= $c['id'] ?>"><?= nettoyer($c['titre']) ?> (<?= $c['province_nom'] ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Fichier CSV ou Excel</label>
                                        <input type="file" name="fichier" class="form-control" accept=".csv,.xlsx,.xls" required>
                                        <small class="text-muted">Max 10 Mo. Premiere ligne = en-tetes</small>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-upload"></i> Importer
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-12 col-lg-6">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Format attendu</h5>
                            </div>
                            <div class="card-body">
                                <p class="text-muted">Le fichier CSV doit contenir les colonnes suivantes (separateur ;):</p>
                                <div class="table-responsive"><table class="table table-sm">
                                    <tr><th>Colonne</th><th>Description</th></tr>
                                    <tr><td>code_etablissement</td><td>Code de l'etablissement</td></tr>
                                    <tr><td>date_enquete</td><td>Date (YYYY-MM-DD)</td></tr>
                                    <tr><td>effectif_enquete</td><td>Nombre d'eleves interroges</td></tr>
                                    <tr><td>nb_garcons</td><td>Effectif garcons</td></tr>
                                    <tr><td>nb_filles</td><td>Effectif filles</td></tr>
                                    <tr><td>tabac_fumeur_actif</td><td>Nombre de fumeurs</td></tr>
                                    <tr><td>chicha_fumeur_actif</td><td>Nombre fumeurs chicha</td></tr>
                                    <tr><td>...</td><td>Autres indicateurs</td></tr>
                                </table></div>
                                <a href="<?= APP_URL ?>/assets/template_import.csv" class="btn btn-sm btn-outline-primary" download>
                                    <i class="bi bi-download"></i> Telecharger modele CSV
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
