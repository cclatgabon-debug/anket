<?php
/**
 * Export CSV/Excel — Hygiène Menstruelle
 */
define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerRoles(ROLES_NATIONAUX);
global $pdo;

$type       = $_GET['type']     ?? 'donnees';
$campagne   = (int)($_GET['campagne'] ?? 0);
$f_province = (int)($_GET['province'] ?? 0);

switch ($type) {

    // ── Export données brutes ─────────────────────────────────────────────────
    case 'donnees':
        $where  = ['1=1'];
        $params = [];
        if ($campagne)   { $where[] = 'r.campagne_etablissement_id IN (SELECT id FROM campagne_etablissements WHERE campagne_id=?)'; $params[] = $campagne; }
        if ($f_province) { $where[] = 'r.province_id = ?'; $params[] = $f_province; }
        $wc = implode(' AND ', $where);

        $stmt = $pdo->prepare("SELECT
            r.code, r.date_saisie,
            p.nom as province, v.nom as ville, e.nom as etablissement,
            r.classe, r.tranche_age,
            r.age_premieres_regles,
            r.connaissance_hygiene_men,
            r.connaissance_hygiene_pratiques,
            r.methodes_utilisees,
            r.mode_obtention_serviettes,
            r.formation_scolaire_hygiene,
            r.connaissance_calcul_cycle,
            r.type_cycle,
            r.toilettes_separees_ecole,
            r.acces_eau_potable_ecole,
            r.espace_dedie_regles,
            r.difficultes_durant_regles,
            r.difficulte_douleurs,
            r.difficulte_manque_protections,
            r.difficulte_absence_toilettes,
            r.absenteisme_durant_regles,
            r.nb_jours_absence_par_regles,
            r.stereotypes_croyances,
            r.sensibilisation_sur_regles,
            r.interdits_durant_regles,
            r.absence_protection_manque_argent,
            r.recours_substitution,
            r.anxiete_manque_moyens
            FROM reponses_hygiene_menstruelle r
            LEFT JOIN provinces p ON r.province_id = p.id
            LEFT JOIN villes v ON r.ville_id = v.id
            LEFT JOIN etablissements e ON r.etablissement_id = e.id
            WHERE $wc ORDER BY r.province_id, r.ville_id, r.etablissement_id, r.date_saisie");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $filename = 'hygiene_menstruelle_donnees_' . date('Y-m-d') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8
        if ($rows) fputcsv($out, array_keys($rows[0]), ';');
        foreach ($rows as $row) fputcsv($out, $row, ';');
        fclose($out);
        exit;

    // ── Export synthèse par province ──────────────────────────────────────────
    case 'synthese':
        $params2 = $campagne ? [$campagne] : [];
        $where2  = $campagne ? 'r.campagne_etablissement_id IN (SELECT id FROM campagne_etablissements WHERE campagne_id=?)' : '1=1';

        $stmt = $pdo->prepare("SELECT
            COALESCE(p.nom, CONVERT('Non renseigné' USING utf8mb4)) as province,
            COUNT(*) as total,
            ROUND(SUM(r.difficulte_manque_protections=1)/COUNT(*)*100,1) as pct_manque_prot,
            ROUND(SUM(r.difficulte_douleurs=1)/COUNT(*)*100,1)           as pct_douleurs,
            ROUND(SUM(r.absenteisme_durant_regles IN ('oui','parfois'))/COUNT(*)*100,1) as pct_absenteisme,
            ROUND(SUM(r.toilettes_separees_ecole=1)/COUNT(*)*100,1)      as pct_toilettes,
            ROUND(SUM(r.acces_eau_potable_ecole=1)/COUNT(*)*100,1)       as pct_eau_potable,
            ROUND(SUM(r.connaissance_hygiene_men='oui')/COUNT(*)*100,1)  as pct_connaissance,
            ROUND(SUM(r.sensibilisation_sur_regles=1)/COUNT(*)*100,1)    as pct_sensibilisation,
            ROUND(SUM(r.absence_protection_manque_argent IN ('r_guli_rement','a_chaque_cycle'))/COUNT(*)*100,1) as pct_precaire,
            ROUND(AVG(r.age_premieres_regles),1)                         as moy_age_regles,
            ROUND(AVG(r.nb_jours_absence_par_regles),1)                  as moy_jours_abs
            FROM reponses_hygiene_menstruelle r
            LEFT JOIN provinces p ON r.province_id = p.id
            WHERE $where2 GROUP BY r.province_id, p.nom ORDER BY total DESC");
        if ($params2) $stmt->execute($params2); else $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $filename = 'hygiene_menstruelle_synthese_' . date('Y-m-d') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
        if ($rows) fputcsv($out, array_keys($rows[0]), ';');
        foreach ($rows as $row) fputcsv($out, $row, ';');
        fclose($out);
        exit;

    // ── Export établissements ─────────────────────────────────────────────────
    case 'etablissements':
        $stmt = $pdo->query("SELECT
            p.nom as province, v.nom as ville, e.id, e.nom, e.code, e.type_etablissement,
            COUNT(r.id) as nb_reponses
            FROM etablissements e
            JOIN villes v ON e.ville_id = v.id
            JOIN provinces p ON v.province_id = p.id
            LEFT JOIN reponses_hygiene_menstruelle r ON r.etablissement_id = e.id
            GROUP BY e.id ORDER BY p.nom, v.nom, e.nom");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $filename = 'etablissements_hygiene_' . date('Y-m-d') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
        if ($rows) fputcsv($out, array_keys($rows[0]), ';');
        foreach ($rows as $row) fputcsv($out, $row, ';');
        fclose($out);
        exit;

    // ── Page sélection ────────────────────────────────────────────────────────
    default:
        $campagnes_list = $pdo->query("SELECT id, titre, annee FROM campagnes WHERE type_enquete='hygiene_menstruelle' ORDER BY annee DESC")->fetchAll();
        $provinces_list = $pdo->query("SELECT DISTINCT p.id, p.nom FROM provinces p JOIN reponses_hygiene_menstruelle r ON p.id=r.province_id ORDER BY p.nom")->fetchAll();
        break;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Export — Hygiène Menstruelle — <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body>
<?php include __DIR__ . '/../../includes/navbar.php'; ?>
<div class="container-fluid">
<div class="row">
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<main class="col-12 col-md px-md-4 py-4">

<div class="hm-page-header">
    <div>
        <h1><i class="bi bi-file-earmark-excel me-2"></i>Export — Hygiène Menstruelle</h1>
        <div class="text-muted small">Téléchargement des données au format CSV</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?= url('pages/rapports/hygiene-menstruelle.php') ?>" class="btn btn-outline-light btn-sm">
            <i class="bi bi-speedometer2"></i> Tableau de bord
        </a>
        <a href="<?= url('pages/rapports/global-hygiene.php') ?>" class="btn btn-outline-light btn-sm">
            <i class="bi bi-file-earmark-bar-graph"></i> Rapport global
        </a>
        <a href="<?= url('pages/rapports/export.php') ?>" class="btn btn-outline-light btn-sm">
            <i class="bi bi-bar-chart-line"></i> Export Tabac
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Export données brutes -->
    <div class="col-12 col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-header hm-card-header">
                <i class="bi bi-table"></i> Données individuelles brutes
            </div>
            <div class="card-body">
                <p class="text-muted small">Toutes les réponses individuelles avec province, ville, établissement et indicateurs.</p>
                <form method="GET" action="">
                    <input type="hidden" name="type" value="donnees">
                    <div class="mb-3">
                        <label class="form-label">Campagne</label>
                        <select name="campagne" class="form-select form-select-sm">
                            <option value="">Toutes les campagnes</option>
                            <?php foreach ($campagnes_list as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['titre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Province (optionnel)</label>
                        <select name="province" class="form-select form-select-sm">
                            <option value="">Toutes</option>
                            <?php foreach ($provinces_list as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-sm text-white fw-semibold" style="background:var(--hm-primary)">
                        <i class="bi bi-download"></i> Télécharger CSV
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Export synthèse -->
    <div class="col-12 col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-header hm-card-header">
                <i class="bi bi-file-earmark-bar-graph"></i> Synthèse par province
            </div>
            <div class="card-body">
                <p class="text-muted small">Indicateurs agrégés par province : prévalences, absentéisme, infrastructure.</p>
                <form method="GET" action="">
                    <input type="hidden" name="type" value="synthese">
                    <div class="mb-3">
                        <label class="form-label">Campagne</label>
                        <select name="campagne" class="form-select form-select-sm">
                            <option value="">Toutes les campagnes</option>
                            <?php foreach ($campagnes_list as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['titre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-sm text-white fw-semibold" style="background:var(--hm-primary)">
                        <i class="bi bi-download"></i> Télécharger CSV Synthèse
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Export établissements -->
    <div class="col-12 col-md-6">
        <div class="card shadow-sm h-100">
            <div class="card-header hm-card-header">
                <i class="bi bi-building"></i> Liste des établissements
            </div>
            <div class="card-body">
                <p class="text-muted small">Liste complète des établissements avec nombre de réponses hygiène menstruelle.</p>
                <a href="?type=etablissements" class="btn btn-sm text-white fw-semibold" style="background:var(--hm-primary)">
                    <i class="bi bi-download"></i> Télécharger CSV
                </a>
            </div>
        </div>
    </div>
</div>

</main>
</div><!-- row -->
</div><!-- container-fluid -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
