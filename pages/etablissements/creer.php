<?php
/**
 * Création d'un établissement
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();
exigerRoles(['admin_national', 'coordinateur_provincial']);

global $pdo;
$utilisateur = getUtilisateurConnecte();

$erreurs = [];

// Récupérer les provinces et villes
$provinces = $pdo->query("SELECT * FROM provinces ORDER BY nom")->fetchAll();
$villes = $pdo->query("SELECT v.*, p.nom as province_nom FROM villes v JOIN provinces p ON v.province_id = p.id ORDER BY p.nom, v.nom")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');
    $nom = trim($_POST['nom'] ?? '');
    $type_etablissement = $_POST['type_etablissement'] ?? '';
    $province_id = (int)($_POST['province_id'] ?? 0);
    $ville_id = (int)($_POST['ville_id'] ?? 0);
    $adresse = trim($_POST['adresse'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $responsable_nom = trim($_POST['responsable_nom'] ?? '');
    $responsable_fonction = trim($_POST['responsable_fonction'] ?? '');
    $responsable_telephone = trim($_POST['responsable_telephone'] ?? '');
    $effectif_total = (int)($_POST['effectif_total'] ?? 0);
    $milieu = $_POST['milieu'] ?? 'urbain';
    $cycle = $_POST['cycle'] ?? 'secondaire';
    
    // Validation
    if (empty($code)) $erreurs[] = "Le code est obligatoire";
    if (empty($nom)) $erreurs[] = "Le nom est obligatoire";
    if (empty($type_etablissement)) $erreurs[] = "Le type est obligatoire";
    if ($province_id === 0) $erreurs[] = "La province est obligatoire";
    
    // Vérifier unicité du code
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM etablissements WHERE code = ?");
    $stmt->execute([$code]);
    if ($stmt->fetchColumn() > 0) {
        $erreurs[] = "Ce code établissement existe déjà";
    }
    
    // Coordinateur provincial : vérifier qu'il crée dans sa province
    if (aRole('coordinateur_provincial') && $province_id != $utilisateur['province_id']) {
        $erreurs[] = "Vous ne pouvez créer un établissement que dans votre province";
    }
    
    if (empty($erreurs)) {
        $stmt = $pdo->prepare("INSERT INTO etablissements 
            (code, nom, type_etablissement, cycle, milieu, province_id, ville_id, adresse, telephone, email,
             responsable_nom, responsable_fonction, responsable_telephone, effectif_total)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt->execute([
            $code, $nom, $type_etablissement, $cycle, $milieu, $province_id, $ville_id, $adresse, $telephone, $email,
            $responsable_nom, $responsable_fonction, $responsable_telephone, $effectif_total
        ])) {
            $etablissement_id = $pdo->lastInsertId();
            logAction('etablissement_cree', $etablissement_id, 'etablissement', ['code' => $code, 'nom' => $nom]);
            setFlashMessage("Établissement '$nom' créé avec succès !", 'success');
            rediriger('pages/etablissements/liste.php');
        } else {
            $erreurs[] = "Erreur lors de la création";
        }
    }
}

$csrf_token = genererCsrfToken();
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvel établissement - <?= APP_NAME ?></title>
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
                    <h1 class="h2"><i class="bi bi-building-add"></i> Nouvel établissement</h1>
                    <a href="<?= url('pages/etablissements/liste.php') ?>" class="btn btn-outline-secondary">Retour à la liste</a>
                </div>
                
                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
                    <?= $flash['text'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($erreurs)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0"><?php foreach ($erreurs as $e): ?><li><?= $e ?></li><?php endforeach; ?></ul>
                </div>
                <?php endif; ?>

                <!-- Aide contextuelle -->
                <div class="alert alert-info border-0 shadow-sm mb-3 d-flex gap-2 align-items-start">
                    <i class="bi bi-info-circle-fill fs-5 flex-shrink-0 mt-1"></i>
                    <div class="small">
                        <strong>Enregistrer un établissement scolaire</strong> — L'établissement sera associable à une campagne d'enquête après sa création.
                        Seuls les champs <span class="text-danger fw-bold">*</span> sont obligatoires.
                        Le <strong>code</strong> doit être unique dans le système (ex. <code>LYC-LBV-001</code>).
                    </div>
                </div>
                
                <form method="POST" class="card shadow-sm">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label">Code <span class="text-danger">*</span></label>
                                <input type="text" name="code" class="form-control" required 
                                       placeholder="Ex: ETAB-001" value="<?= $_POST['code'] ?? '' ?>">
                                <small class="text-muted">Code unique de l'établissement</small>
                            </div>
                            
                            <div class="col-12 col-md-8">
                                <label class="form-label">Nom <span class="text-danger">*</span></label>
                                <input type="text" name="nom" class="form-control" required 
                                       placeholder="Nom complet de l'établissement" value="<?= $_POST['nom'] ?? '' ?>">
                            </div>
                            
                            <div class="col-12 col-md-4">
                                <label class="form-label">Type <span class="text-danger">*</span></label>
                                <select name="type_etablissement" class="form-select" required>
                                    <option value="">Choisir...</option>
                                    <option value="lycee" <?= ($_POST['type_etablissement'] ?? '') === 'lycee' ? 'selected' : '' ?>>Lycée</option>
                                    <option value="college" <?= ($_POST['type_etablissement'] ?? '') === 'college' ? 'selected' : '' ?>>Collège</option>
                                    <option value="ecole_secondaire" <?= ($_POST['type_etablissement'] ?? '') === 'ecole_secondaire' ? 'selected' : '' ?>>École secondaire</option>
                                    <option value="institut" <?= ($_POST['type_etablissement'] ?? '') === 'institut' ? 'selected' : '' ?>>Institut</option>
                                    <option value="universite" <?= ($_POST['type_etablissement'] ?? '') === 'universite' ? 'selected' : '' ?>>Université</option>
                                    <option value="autre" <?= ($_POST['type_etablissement'] ?? '') === 'autre' ? 'selected' : '' ?>>Autre</option>
                                </select>
                            </div>
                            
                            <div class="col-12 col-md-4">
                                <label class="form-label">Province <span class="text-danger">*</span></label>
                                <select name="province_id" class="form-select" required 
                                        <?= aRole('coordinateur_provincial') ? 'disabled' : '' ?>>
                                    <option value="">Choisir...</option>
                                    <?php foreach ($provinces as $p): 
                                        $selected = ($_POST['province_id'] ?? ($utilisateur['province_id'] ?? '')) == $p['id'] ? 'selected' : '';
                                        if (aRole('coordinateur_provincial') && $p['id'] != $utilisateur['province_id']) continue;
                                    ?>
                                    <option value="<?= $p['id'] ?>" <?= $selected ?>><?= nettoyer($p['nom']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (aRole('coordinateur_provincial')): ?>
                                <input type="hidden" name="province_id" value="<?= $utilisateur['province_id'] ?>">
                                <?php endif; ?>
                            </div>
                            
                            <div class="col-12 col-md-2">
                                <label class="form-label">Filtrer province</label>
                                <select id="filtre_province" class="form-select">
                                    <option value="">Toutes</option>
                                    <?php foreach ($provinces as $p): ?>
                                    <option value="<?= $p['id'] ?>" <?= ($_POST['province_id'] ?? '') == $p['id'] ? 'selected' : '' ?>>
                                        <?= nettoyer($p['nom']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-2">
                                <label class="form-label">Ville</label>
                                <select name="ville_id" id="select_ville" class="form-select">
                                    <option value="">Choisir...</option>
                                    <?php foreach ($villes as $v): ?>
                                    <option value="<?= $v['id'] ?>" data-province="<?= $v['province_id'] ?>" <?= ($_POST['ville_id'] ?? '') == $v['id'] ? 'selected' : '' ?>>
                                        <?= nettoyer($v['nom']) ?> (<?= nettoyer($v['province_nom']) ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-12">
                                <label class="form-label">Adresse</label>
                                <textarea name="adresse" class="form-control" rows="2"><?= $_POST['adresse'] ?? '' ?></textarea>
                            </div>
                            
                            <div class="col-12 col-md-6">
                                <label class="form-label">Téléphone</label>
                                <input type="tel" name="telephone" class="form-control" 
                                       value="<?= $_POST['telephone'] ?? '' ?>">
                            </div>
                            
                            <div class="col-12 col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" 
                                       value="<?= $_POST['email'] ?? '' ?>">
                            </div>
                            
                            <div class="col-12 col-md-3">
                                <label class="form-label">Cycle</label>
                                <select name="cycle" class="form-select">
                                    <option value="secondaire" <?= ($_POST['cycle'] ?? 'secondaire') === 'secondaire' ? 'selected' : '' ?>>Secondaire</option>
                                    <option value="superieur" <?= ($_POST['cycle'] ?? '') === 'superieur' ? 'selected' : '' ?>>Supérieur</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Milieu</label>
                                <select name="milieu" class="form-select">
                                    <option value="urbain" <?= ($_POST['milieu'] ?? 'urbain') === 'urbain' ? 'selected' : '' ?>>Urbain</option>
                                    <option value="rural" <?= ($_POST['milieu'] ?? '') === 'rural' ? 'selected' : '' ?>>Rural</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label">Effectif total</label>
                                <input type="number" name="effectif_total" class="form-control" min="0"
                                       value="<?= $_POST['effectif_total'] ?? '' ?>">
                            </div>

                            <hr class="my-3">
                            <h6 class="text-muted"><i class="bi bi-person-badge"></i> Responsable</h6>

                            <div class="col-12 col-md-4">
                                <label class="form-label">Nom du responsable</label>
                                <input type="text" name="responsable_nom" class="form-control"
                                       value="<?= $_POST['responsable_nom'] ?? '' ?>">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label">Fonction</label>
                                <input type="text" name="responsable_fonction" class="form-control"
                                       placeholder="Ex: Proviseur, Directeur..."
                                       value="<?= $_POST['responsable_fonction'] ?? '' ?>">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label">Téléphone responsable</label>
                                <input type="tel" name="responsable_telephone" class="form-control"
                                       value="<?= $_POST['responsable_telephone'] ?? '' ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="card-footer bg-light">
                        <div class="d-flex justify-content-between">
                            <a href="<?= url('pages/etablissements/liste.php') ?>" class="btn btn-outline-secondary">Annuler</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg"></i> Créer l'établissement
                            </button>
                        </div>
                    </div>
                </form>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    (function () {
        const filtreProvince = document.getElementById('filtre_province');
        const selectVille    = document.getElementById('select_ville');
        const provinceSelect = document.querySelector('select[name="province_id"]');
        const allOptions = Array.from(selectVille.options).slice(1);

        function filtrer(pid) {
            const selectedVal = selectVille.value;
            while (selectVille.options.length > 1) selectVille.remove(1);
            allOptions.forEach(opt => {
                if (!pid || opt.dataset.province === pid) {
                    selectVille.appendChild(opt.cloneNode(true));
                }
            });
            selectVille.value = selectedVal;
        }

        filtreProvince.addEventListener('change', () => filtrer(filtreProvince.value));

        // Synchroniser : quand on choisit une province dans le champ province, filtrer aussi
        if (provinceSelect) {
            provinceSelect.addEventListener('change', () => {
                filtreProvince.value = provinceSelect.value;
                filtrer(provinceSelect.value);
            });
        }

        // Init
        filtrer(filtreProvince.value);
    })();
    </script>
</body>
</html>
