<?php
/**
 * Synchronisation automatique Google Sheets (pour cron job)
 * Ce script peut être exécuté automatiquement toutes les 10 minutes
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/google_sheets_api.php';

$config = require __DIR__ . '/../config/google_sheets.php';

global $pdo;

echo "=== Synchronisation Automatique Google Sheets ===\n";
echo "Date : " . date('Y-m-d H:i:s') . "\n\n";

try {
    // 1. Obtenir default CE
    $stmt = $pdo->prepare("SELECT id FROM campagne_etablissements WHERE campagne_id = ? LIMIT 1");
    $stmt->execute([$config['campagne_id']]);
    $default_ce_id = $stmt->fetchColumn();
    
    if (!$default_ce_id) {
        echo "❌ Aucun CE trouvé pour campagne ID {$config['campagne_id']}\n";
        exit(1);
    }

    // 2. Mapping établissements
    $ce_map = [];
    $stmt = $pdo->prepare("SELECT ce.id, e.code FROM campagne_etablissements ce JOIN etablissements e ON ce.etablissement_id = e.id WHERE ce.campagne_id = ?");
    $stmt->execute([$config['campagne_id']]);
    foreach ($stmt->fetchAll() as $row) {
        if ($row['code']) {
            $ce_map[trim($row['code'])] = (int)$row['id'];
        }
    }

    // 3. Lecture Google Sheets
    $result = readGoogleSheet($config['spreadsheet_id'], $config['range'], $config['sheet_name']);
    if (!$result['success']) {
        echo "❌ Erreur lecture Google Sheets : " . $result['error'] . "\n";
        exit(1);
    }
    
    $rows = $result['data'];
    echo "✅ " . count($rows) . " lignes lues depuis Google Sheets\n";

    if ($config['skip_first_row']) {
        $header = array_shift($rows);
    }

    $parseBool = function($v) {
        if ($v === null || $v === '') return null;
        $v = strtolower(trim($v));
        return in_array($v, ['oui', 'yes', '1', 'true']) ? 1 : 0;
    };

    $cleanVal = function($v) {
        if ($v === null) return null;
        $v = trim($v, " \t\n\r\0\x0B\"");
        return $v === '' ? null : $v;
    };

    // INSERT avec 41 colonnes
    $placeholders = str_repeat('?,', 40) . '?';
    $insert_sql = "INSERT INTO reponses_eleves (
        horodateur, campagne_etablissement_id, zone, localite, etablissement_code,
        sexe, age, classe, statut_classe, tranche_age,
        profession_pere, profession_mere, situation_familiale,
        tabac_experimente, tabac_fumeur_actif, tabac_age_initiation, tabac_age_premiere_cig,
        tabac_jours_30, tabac_nb_par_jour, tabac_sans_fumee,
        tabac_tentative_arret, tabac_aide_arret, tabac_raison,
        tabac_achat_forme, tabac_achat_refuse_age,
        tabagisme_passif_expose, tabagisme_passif_maison_jours, tabagisme_passif_public_jours,
        tabagisme_ecole,
        messages_anti_tabac, enseignement_tabac,
        pub_tabac_point_vente, offre_gratuite_tabac,
        cig_electronique_entendu, cig_electronique_type, cig_electronique_usage,
        chicha_experimente, chicha_fumeur_actif,
        code_recenseur, saisi_par, saisi_le
    ) VALUES ($placeholders)";

    $stmt_ins = $pdo->prepare($insert_sql);
    $pdo->beginTransaction();

    $total = 0; $imported = 0; $skipped = 0; $errors = [];
    $mapped = 0; $default_used = 0;

    foreach ($rows as $row) {
        $total++;

        $etab_code = trim($row[4] ?? '');
        $ce_id = isset($ce_map[$etab_code]) ? $ce_map[$etab_code] : $default_ce_id;
        if (!isset($ce_map[$etab_code])) $default_used++; else $mapped++;

        try {
            $stmt_ins->execute([
                $cleanVal($row[0] ?? null), $ce_id, $cleanVal($row[2] ?? null), $cleanVal($row[3] ?? null), $cleanVal($row[4] ?? null),
                $cleanVal($row[5] ?? null), is_numeric($row[6] ?? '') ? (int)$row[6] : null, $cleanVal($row[7] ?? null), $cleanVal($row[8] ?? null), $cleanVal($row[9] ?? null),
                $cleanVal($row[10] ?? null), $cleanVal($row[11] ?? null), $cleanVal($row[12] ?? null),
                $parseBool($row[13] ?? null), $parseBool($row[16] ?? null), is_numeric($row[14] ?? '') ? (int)$row[14] : null, is_numeric($row[15] ?? '') ? (int)$row[15] : null,
                $cleanVal($row[18] ?? null), $cleanVal($row[17] ?? null), $parseBool($row[19] ?? null),
                $parseBool($row[20] ?? null), $cleanVal($row[21] ?? null), $cleanVal($row[22] ?? null),
                $cleanVal($row[23] ?? null), is_numeric($row[24] ?? '') ? (int)$row[24] : null,
                $parseBool($row[25] ?? null), $cleanVal($row[26] ?? null), $cleanVal($row[27] ?? null),
                $parseBool($row[28] ?? null),
                $parseBool($row[29] ?? null), $parseBool($row[31] ?? null),
                $parseBool($row[32] ?? null), $parseBool($row[33] ?? null),
                $cleanVal($row[35] ?? null), $cleanVal($row[36] ?? null), $cleanVal($row[37] ?? null),
                $parseBool($row[38] ?? null), $parseBool($row[38] ?? null),
                'GoogleSheets', $config['saisi_par'], date('Y-m-d H:i:s'),
            ]);
            $imported++;
        } catch (PDOException $e) {
            $skipped++;
            if (count($errors) < 5) $errors[] = "Ligne $total : " . $e->getMessage();
        }
    }

    $pdo->commit();

    echo "✅ Synchronisation terminée !\n";
    echo "   Total lignes      : $total\n";
    echo "   Importées         : $imported\n";
    echo "   Ignorées (erreur) : $skipped\n";
    echo "   Établissements mappés : $mapped\n";
    echo "   Default utilisé   : $default_used\n";

    // Log de la synchronisation
    $stmt = $pdo->prepare("INSERT INTO sync_logs (source, total_lignes, importees, ignorees, date_sync) VALUES (?, ?, ?, ?, NOW())");
    $stmt->execute(['GoogleSheets', $total, $imported, $skipped]);

    echo "\n✅ Log de synchronisation enregistré\n";

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "❌ Erreur : " . $e->getMessage() . "\n";
    exit(1);
}
