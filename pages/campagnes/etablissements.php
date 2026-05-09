<?php
/**
 * Gestion des établissements d'une campagne (pour admin nationales)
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
    rediriger('pages/campagnes/liste.php', 'Campagne non spécifiée', 'danger');
}

// Récupérer la campagne
$stmt = $pdo->prepare("SELECT c.*, p.nom as province_nom 
                       FROM campagnes c 
                       LEFT JOIN provinces p ON c.province_id = p.id 
                       WHERE c.id = ?");
$stmt->execute([$campagne_id]);
$campagne = $stmt->fetch();

if (!$campagne) {
    rediriger('pages/campagnes/liste.php', 'Campagne non trouvée', 'danger');
}

// Vérifier droits
if (aRole('coordinateur_provincial')) {
    if ($campagne['province_id'] === null) {
        // Campagne nationale - vérifier si sa province est incluse
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM campagne_provinces WHERE campagne_id = ? AND province_id = ?");
        $stmt->execute([$campagne_id, $utilisateur['province_id']]);
        if ($stmt->fetchColumn() == 0) {
            rediriger('pages/campagnes/liste.php', 'Accès non autorisé', 'danger');
        }
    } elseif ($campagne['province_id'] != $utilisateur['province_id']) {
        rediriger('pages/campagnes/liste.php', 'Accès non autorisé', 'danger');
    }
}

// Récupérer les provinces concernées (pour affichage et filtre)
if ($campagne['province_id'] === null) {
    $provinces_campagne = $pdo->prepare("SELECT p.* FROM provinces p 
                                         JOIN campagne_provinces cp ON p.id = cp.province_id 
                                         WHERE cp.campagne_id = ? ORDER BY p.nom");
    $provinces_campagne->execute([$campagne_id]);
    $provinces_list = $provinces_campagne->fetchAll();
} else {
    $provinces_list = [['id' => $campagne['province_id'], 'nom' => $campagne['province_nom']]];
}

// Action: Ajouter établissements
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter'])) {
    $etablissements = $_POST['etablissements'] ?? [];
    if (!empty($etablissements)) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO campagne_etablissements 
                              (campagne_id, etablissement_id, statut, point_focal_id) 
                              VALUES (?, ?, 'non_commence', NULL)");
        foreach ($etablissements as $etab_id) {
            $stmt->execute([$campagne_id, (int)$etab_id]);
        }
        logAction('etablissements_ajoutes', $campagne_id, 'campagne', ['count' => count($etablissements)]);
        rediriger("pages/campagnes/etablissements.php?id=$campagne_id", count($etablissements) . ' établissements ajoutés', 'success');
    }
}

// Action: Retirer établissement
if (isset($_GET['retirer'])) {
    $etab_id = (int)$_GET['retirer'];
    // Vérifier qu'il n'y a pas d'enquête en cours
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM enquetes e 
                          JOIN campagne_etablissements ce ON e.campagne_etablissement_id = ce.id 
                          WHERE ce.campagne_id = ? AND ce.etablissement_id = ?");
    $stmt->execute([$campagne_id, $etab_id]);
    if ($stmt->fetchColumn() > 0) {
        rediriger("pages/campagnes/etablissements.php?id=$campagne_id", 'Impossible: enquêtes existantes', 'danger');
    }
    
    $pdo->prepare("DELETE FROM campagne_etablissements WHERE campagne_id = ? AND etablissement_id = ?")
        ->execute([$campagne_id, $etab_id]);
    rediriger("pages/campagnes/etablissements.php?id=$campagne_id", 'Établissement retiré', 'success');
}

// Récupérer les établissements déjà associés
$stmt = $pdo->prepare("SELECT ce.*, e.nom as etablissement_nom, e.code, e.type_etablissement,
                       e.effectif_total, v.nom as ville_nom, p.nom as province_nom,
                       u.prenom as focal_prenom, u.nom as focal_nom
                       FROM campagne_etablissements ce
                       JOIN etablissements e ON ce.etablissement_id = e.id
                       JOIN villes v ON e.ville_id = v.id
                       JOIN provinces p ON e.province_id = p.id
                       LEFT JOIN utilisateurs u ON ce.point_focal_id = u.id
                       WHERE ce.campagne_id = ?
                       ORDER BY p.nom, e.nom");
$stmt->execute([$campagne_id]);
$etablissements_associes = $stmt->fetchAll();

// Récupérer les établissements disponibles (non encore associés)
$province_filter = $campagne['province_id'] ?? null;
if ($province_filter) {
    $sql_dispo = "SELECT e.*, v.nom as ville_nom, p.nom as province_nom
                  FROM etablissements e
                  JOIN villes v ON e.ville_id = v.id
                  JOIN provinces p ON e.province_id = p.id
                  WHERE e.province_id = ? 
                  AND e.id NOT IN (SELECT etablissement_id FROM campagne_etablissements WHERE campagne_id = ?)
                  ORDER BY e.nom";
    $stmt = $pdo->prepare($sql_dispo);
    $stmt->execute([$province_filter, $campagne_id]);
} else {
    // Campagne nationale - établissements des provinces concernées
    $sql_dispo = "SELECT e.*, v.nom as ville_nom, p.nom as province_nom
                  FROM etablissements e
                  JOIN villes v ON e.ville_id = v.id
                  JOIN provinces p ON e.province_id = p.id
                  WHERE e.province_id IN (SELECT province_id FROM campagne_provinces WHERE campagne_id = ?)
                  AND e.id NOT IN (SELECT etablissement_id FROM campagne_etablissements WHERE campagne_id = ?)
                  ORDER BY p.nom, e.nom";
    $stmt = $pdo->prepare($sql_dispo);
    $stmt->execute([$campagne_id, $campagne_id]);
}
$etablissements_disponibles = $stmt->fetchAll();

$flash = getFlashMessage();
$csrf_token = genererCsrfToken();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion établissements - <?= APP_NAME ?></title>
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
                    <div>
                        <h1 class="h2"><i class="bi bi-building"></i> Établissements</h1>
                        <p class="text-muted mb-0">
                            <?= nettoyer($campagne['titre']) ?>
                            <?php if ($campagne['province_id'] === null): ?>
                                <span class="badge bg-info">Nationale</span>
                            <?php endif; ?>
                        </p>
                    </div>
                    <a href="<?= url('pages/campagnes/detail.php') ?>?id=<?= $campagne_id ?>" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Retour
                    </a>
                </div>
                
                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?>"><?= $flash['text'] ?></div>
                <?php endif; ?>
                
                <div class="row">
                    <!-- Établissements associés -->
                    <div class="col-12 col-lg-7">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white d-flex justify-content-between">
                                <h5 class="mb-0">Établissements participants (<?= count($etablissements_associes) ?>)</h5>
                            </div>
                            <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                                <table class="table table-hover mb-0">
                                    <thead class="sticky-top bg-white">
                                        <tr>
                                            <th>Établissement</th>
                                            <th>Province</th>
                                            <th>Statut</th>
                                            <th>Point focal</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($etablissements_associes as $e): ?>
                                        <tr>
                                            <td>
                                                <strong><?= nettoyer($e['etablissement_nom']) ?></strong><br>
                                                <small class="text-muted"><?= nettoyer($e['code']) ?></small>
                                            </td>
                                            <td><?= nettoyer($e['province_nom']) ?></td>
                                            <td>
                                                <span class="badge bg-<?= 
                                                    $e['statut'] === 'valide' ? 'success' : 
                                                    ($e['statut'] === 'complete' ? 'info' : 
                                                    ($e['statut'] === 'en_cours' ? 'warning' : 'secondary')) 
                                                ?>">
                                                    <?= str_replace('_', ' ', ucfirst($e['statut'])) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?= $e['focal_prenom'] ? nettoyer($e['focal_prenom'] . ' ' . $e['focal_nom']) : '-' ?>
                                            </td>
                                            <td>
                                                <a href="?id=<?= $campagne_id ?>&retirer=<?= $e['etablissement_id'] ?>" 
                                                   class="btn btn-sm btn-outline-danger"
                                                   onclick="return confirm('Retirer cet établissement ?')"
                                                   title="Retirer">
                                                    <i class="bi bi-x-lg"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php if (empty($etablissements_associes)): ?>
                            <div class="card-body text-center text-muted py-4">
                                Aucun établissement associé
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Ajouter établissements -->
                    <div class="col-12 col-lg-5">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Ajouter des établissements</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($etablissements_disponibles)): ?>
                                <p class="text-muted text-center">Tous les établissements disponibles sont déjà associés</p>
                                <?php else: ?>
                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                                    <div class="mb-2 d-flex gap-2">
                                        <input type="text" id="recherche_etab" class="form-control form-control-sm"
                                               placeholder="Rechercher par nom..." oninput="filtrerEtabs()">
                                        <select id="filtre_ville_camp" class="form-select form-select-sm" onchange="filtrerEtabs()">
                                            <option value="">Toutes les villes</option>
                                            <?php
                                            $villes_dispo = [];
                                            foreach ($etablissements_disponibles as $e) {
                                                $villes_dispo[$e['ville_nom']] = $e['ville_nom'];
                                            }
                                            ksort($villes_dispo);
                                            foreach ($villes_dispo as $v): ?>
                                            <option value="<?= nettoyer($v) ?>"><?= nettoyer($v) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div id="liste_etabs_dispo" class="mb-3" style="max-height: 300px; overflow-y: auto;">
                                        <?php 
                                        $current_prov = '';
                                        foreach ($etablissements_disponibles as $e): 
                                            if ($current_prov !== $e['province_nom']):
                                                if ($current_prov !== '') echo '</div>';
                                                $current_prov = $e['province_nom'];
                                        ?>
                                        <div class="mb-2">
                                            <small class="fw-bold text-primary"><?= nettoyer($e['province_nom']) ?></small>
                                        <?php endif; ?>
                                        
                                        <div class="form-check ms-2 item-etab"
                                             data-nom="<?= strtolower(nettoyer($e['nom'])) ?>"
                                             data-ville="<?= nettoyer($e['ville_nom']) ?>">
                                            <input class="form-check-input" type="checkbox" 
                                                   name="etablissements[]" value="<?= $e['id'] ?>" id="etab_<?= $e['id'] ?>">
                                            <label class="form-check-label" for="etab_<?= $e['id'] ?>">
                                                <?= nettoyer($e['nom']) ?> <small class="text-muted">(<?= nettoyer($e['ville_nom']) ?>)</small>
                                            </label>
                                        </div>
                                        <?php endforeach; ?>
                                        <?php if ($current_prov !== '') echo '</div>'; ?>
                                    </div>
                                    
                                    <button type="submit" name="ajouter" class="btn btn-primary w-100">
                                        <i class="bi bi-plus-lg"></i> Ajouter la sélection
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function filtrerEtabs() {
        const q = document.getElementById('recherche_etab').value.toLowerCase();
        const v = document.getElementById('filtre_ville_camp').value.toLowerCase();
        document.querySelectorAll('#liste_etabs_dispo .item-etab').forEach(el => {
            const nom = el.dataset.nom || '';
            const ville = (el.dataset.ville || '').toLowerCase();
            el.style.display = (!q || nom.includes(q)) && (!v || ville === v) ? '' : 'none';
        });
    }
    </script>
</body>
</html>
