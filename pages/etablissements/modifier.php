<?php
/**
 * Modification d'un établissement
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

$etab_id = (int)($_GET['id'] ?? 0);
if ($etab_id === 0) {
    setFlashMessage('Établissement non trouvé', 'danger');
    rediriger('pages/etablissements/liste.php');
}

// Récupérer l'établissement
$stmt = $pdo->prepare("SELECT e.*, p.id as province_id, p.nom as province_nom
                      FROM etablissements e
                      JOIN villes v ON e.ville_id = v.id
                      JOIN provinces p ON v.province_id = p.id
                      WHERE e.id = ?");
$stmt->execute([$etab_id]);
$etab = $stmt->fetch();

if (!$etab) {
    setFlashMessage('Établissement non trouvé', 'danger');
    rediriger('pages/etablissements/liste.php');
}

// Données de référence
$provinces = $pdo->query("SELECT * FROM provinces ORDER BY nom")->fetchAll();
$villes = $pdo->query("SELECT v.*, p.nom as province_nom FROM villes v JOIN provinces p ON v.province_id = p.id ORDER BY p.nom, v.nom")->fetchAll(PDO::FETCH_ASSOC);
$types = ['college', 'lycee', 'universite'];

// Traitement POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifierCsrfToken($_POST['csrf_token'] ?? '')) {
        $erreurs[] = "Token de sécurité invalide";
    } else {
        $nom = trim($_POST['nom'] ?? '');
        $type = $_POST['type_etablissement'] ?? '';
        $ville_id = (int)($_POST['ville_id'] ?? 0);
        $effectif_total = (int)($_POST['effectif_total'] ?? 0);
        $cycle = $_POST['cycle'] ?? 'secondaire';
        $milieu = $_POST['milieu'] ?? 'urbain';
        $telephone = trim($_POST['telephone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $responsable_nom = trim($_POST['responsable_nom'] ?? '');
        $responsable_fonction = trim($_POST['responsable_fonction'] ?? '');
        $responsable_telephone = trim($_POST['responsable_telephone'] ?? '');
        
        // Validation
        if (empty($nom)) $erreurs[] = "Nom obligatoire";
        if (empty($type)) $erreurs[] = "Type obligatoire";
        if ($ville_id === 0) $erreurs[] = "Ville obligatoire";
        
        if (empty($erreurs)) {
            try {
                $stmt = $pdo->prepare("UPDATE etablissements 
                                      SET nom = ?, type_etablissement = ?, cycle = ?, milieu = ?,
                                          ville_id = ?, effectif_total = ?, telephone = ?, email = ?,
                                          responsable_nom = ?, responsable_fonction = ?, responsable_telephone = ?
                                      WHERE id = ?");
                $stmt->execute([$nom, $type, $cycle, $milieu, $ville_id, $effectif_total,
                                $telephone, $email,
                                $responsable_nom, $responsable_fonction, $responsable_telephone,
                                $etab_id]);
                
                logAction('etablissement_modifie', $etab_id, 'etablissement', ['nom' => $nom]);
                setFlashMessage("Établissement '{$nom}' modifié avec succès", 'success');
                rediriger('pages/etablissements/liste.php');
            } catch (PDOException $e) {
                error_log('Erreur modification etablissement #' . $etab_id . ': ' . $e->getMessage());
                $erreurs[] = "Erreur lors de la modification. Veuillez réessayer.";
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
    <title>Modifier établissement - <?= APP_NAME ?></title>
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
                    <h4><i class="bi bi-pencil"></i> Modifier l'établissement</h4>
                    <a href="<?= url('pages/etablissements/liste.php') ?>" class="btn btn-outline-secondary btn-sm">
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
                        <div class="mb-3">
                            <span class="badge bg-secondary">Code: <?= $etab['code'] ?></span>
                            <span class="badge bg-info ms-2">Province: <?= nettoyer($etab['province_nom']) ?></span>
                        </div>
                        
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                            
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label class="form-label">Nom *</label>
                                    <input type="text" name="nom" class="form-control" value="<?= nettoyer($etab['nom']) ?>" required>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Type *</label>
                                    <select name="type_etablissement" class="form-select" required>
                                        <option value="">Choisir...</option>
                                        <?php foreach ($types as $t): ?>
                                        <option value="<?= $t ?>" <?= $etab['type_etablissement'] == $t ? 'selected' : '' ?>>
                                            <?= ucfirst($t) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Province</label>
                                    <select id="filtre_province" class="form-select">
                                        <option value="">Toutes</option>
                                        <?php foreach ($provinces as $p): ?>
                                        <option value="<?= $p['id'] ?>" <?= $etab['province_id'] == $p['id'] ? 'selected' : '' ?>>
                                            <?= nettoyer($p['nom']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Ville *</label>
                                    <select name="ville_id" id="select_ville" class="form-select" required>
                                        <option value="">Choisir...</option>
                                        <?php foreach ($villes as $v): ?>
                                        <option value="<?= $v['id'] ?>" data-province="<?= $v['province_id'] ?>" <?= $etab['ville_id'] == $v['id'] ? 'selected' : '' ?>>
                                            <?= nettoyer($v['nom']) ?> (<?= nettoyer($v['province_nom']) ?>)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Cycle</label>
                                    <select name="cycle" class="form-select">
                                        <option value="secondaire" <?= ($etab['cycle'] ?? 'secondaire') === 'secondaire' ? 'selected' : '' ?>>Secondaire</option>
                                        <option value="superieur" <?= ($etab['cycle'] ?? '') === 'superieur' ? 'selected' : '' ?>>Supérieur</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Milieu</label>
                                    <select name="milieu" class="form-select">
                                        <option value="urbain" <?= ($etab['milieu'] ?? 'urbain') === 'urbain' ? 'selected' : '' ?>>Urbain</option>
                                        <option value="rural" <?= ($etab['milieu'] ?? '') === 'rural' ? 'selected' : '' ?>>Rural</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Effectif total</label>
                                    <input type="number" name="effectif_total" class="form-control" min="0" value="<?= $etab['effectif_total'] ?? 0 ?>">
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Téléphone</label>
                                    <input type="tel" name="telephone" class="form-control" value="<?= nettoyer($etab['telephone'] ?? '') ?>">
                                </div>
                                <div class="col-12 col-md-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-control" value="<?= nettoyer($etab['email'] ?? '') ?>">
                                </div>

                                <hr class="my-2">
                                <h6 class="text-muted"><i class="bi bi-person-badge"></i> Responsable</h6>

                                <div class="col-12 col-md-4">
                                    <label class="form-label">Nom du responsable</label>
                                    <input type="text" name="responsable_nom" class="form-control" value="<?= nettoyer($etab['responsable_nom'] ?? '') ?>">
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label">Fonction</label>
                                    <input type="text" name="responsable_fonction" class="form-control"
                                           placeholder="Ex: Proviseur, Directeur..."
                                           value="<?= nettoyer($etab['responsable_fonction'] ?? '') ?>">
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label">Téléphone responsable</label>
                                    <input type="tel" name="responsable_telephone" class="form-control" value="<?= nettoyer($etab['responsable_telephone'] ?? '') ?>">
                                </div>
                            </div>
                            
                            <div class="mt-4 d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-lg"></i> Enregistrer
                                </button>
                                <a href="<?= url('pages/etablissements/liste.php') ?>" class="btn btn-outline-secondary">Annuler</a>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    (function () {
        const filtreProvince = document.getElementById('filtre_province');
        const selectVille = document.getElementById('select_ville');
        const allOptions = Array.from(selectVille.options).slice(1); // sans le "Choisir..."

        function filtrer() {
            const pid = filtreProvince.value;
            const selectedVal = selectVille.value;
            // Reconstruire la liste
            while (selectVille.options.length > 1) selectVille.remove(1);
            allOptions.forEach(opt => {
                if (!pid || opt.dataset.province === pid) {
                    selectVille.appendChild(opt.cloneNode(true));
                }
            });
            // Rétablir la sélection si toujours disponible
            selectVille.value = selectedVal;
        }

        filtreProvince.addEventListener('change', filtrer);
        // Filtrer immédiatement au chargement
        filtrer();
    })();
    </script>
</body>
</html>
