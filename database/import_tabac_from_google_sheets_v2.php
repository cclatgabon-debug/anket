<?php
/**
 * Import Tabac depuis Google Sheets via API - Version corrigée
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/google_sheets_api.php';

$config = require __DIR__ . '/../config/google_sheets.php';

global $pdo;

echo "=== Import Tabac depuis Google Sheets ===\n\n";

try {
    echo "1. Lecture des données depuis Google Sheets...\n";
    $result = readGoogleSheet(
        $config['spreadsheet_id'],
        $config['range'],
        $config['sheet_name']
    );

    if (!$result['success']) {
        die("❌ Erreur de lecture Google Sheets : " . $result['error'] . "\n");
    }

    $rows = $result['data'];
    echo "   ✅ " . count($rows) . " lignes lues\n\n";

    if ($config['skip_first_row']) {
        $header = array_shift($rows);
        echo "   En-têtes : " . implode(', ', array_slice($header, 0, 5)) . "...\n\n";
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

    // INSERT avec 60 colonnes (excluant id et date_saisie)
    $insert_sql = "INSERT INTO reponses_eleves (
        horodateur, enquete_id, campagne_etablissement_id, numero_questionnaire,
        sexe, age, classe, tabac_experimente, tabac_fumeur_actif, tabac_age_initiation,
        chicha_experimente, chicha_fumeur_actif, puff_experimente, puff_fumeur_actif,
        vape_experimente, vape_fumeur_actif, kobolo_experimente, kobolo_consommateur_actif,
        cannabis_experimente, cannabis_consommateur_actif, sirop_codeine, marijuana,
        cocaine, heroine, mdma_ecstasy, solvants_colle,
        tabagisme_passif_expose, zone, localite, etablissement_code,
        statut_classe, tranche_age, profession_pere, profession_mere, situation_familiale,
        tabac_age_premiere_cig, tabac_jours_30, tabac_nb_par_jour, tabac_sans_fumee,
        tabac_tentative_arret, tabac_aide_arret, tabac_raison, tabac_achat_forme,
        tabac_achat_refuse_age, tabagisme_passif_maison_jours, tabagisme_passif_public_jours,
        tabagisme_ecole, messages_anti_tabac, mises_en_garde_paquets, enseignement_tabac,
        pub_tabac_point_vente, offre_gratuite_tabac, cig_electronique_entendu,
        cig_electronique_type, cig_electronique_usage, substance_hallucinogene,
        substance_hallucinogene_type, code_recenseur, saisi_par, saisi_le
    ) VALUES (
        ?,?,?,?, ?,?,?,?, ?,?,
        ?,?,?, ?,?,
        ?,?,?, ?,
        ?,?,?, ?,
        ?,
        ?,?,?, ?,
        ?,?, ?,?, ?,
        ?,?,?, ?,
        ?,?, ?,?, ?,
        ?,?,?, ?,
        ?,?, ?,?, ?,
        ?,?,?, ?,
        ?,?, ?,?, ?,
        ?,?,?, ?,?,?,?,?,?,?,?,?,?,
        ?,?, ?,?
    )";

    $stmt_ins = $pdo->prepare($insert_sql);
    $pdo->beginTransaction();

    $total = 0; $imported = 0; $skipped = 0; $errors = [];

    foreach ($rows as $row) {
        $total++;

        try {
            $stmt_ins->execute([
                $cleanVal($row[0] ?? null), null, null, null,
                $cleanVal($row[5] ?? null), is_numeric($row[6] ?? '') ? (int)$row[6] : null, $cleanVal($row[7] ?? null),
                $parseBool($row[13] ?? null), $parseBool($row[16] ?? null), is_numeric($row[14] ?? '') ? (int)$row[14] : null,
                null, null, null, null,
                null, null, null, null,
                null, null, null, null,
                $parseBool($row[25] ?? null),
                $cleanVal($row[2] ?? null), $cleanVal($row[3] ?? null), $cleanVal($row[4] ?? null),
                $cleanVal($row[9] ?? null), $cleanVal($row[8] ?? null), $cleanVal($row[10] ?? null), $cleanVal($row[11] ?? null), $cleanVal($row[12] ?? null),
                is_numeric($row[15] ?? '') ? (int)$row[15] : null, $cleanVal($row[18] ?? null), $cleanVal($row[17] ?? null), $parseBool($row[19] ?? null),
                $parseBool($row[20] ?? null), $cleanVal($row[21] ?? null), $cleanVal($row[22] ?? null), $cleanVal($row[23] ?? null),
                is_numeric($row[24] ?? '') ? (int)$row[24] : null, $cleanVal($row[26] ?? null), $cleanVal($row[27] ?? null),
                $parseBool($row[28] ?? null),
                $parseBool($row[29] ?? null), $cleanVal($row[30] ?? null), $parseBool($row[31] ?? null),
                $parseBool($row[32] ?? null), $parseBool($row[33] ?? null),
                $parseBool($row[34] ?? null), $cleanVal($row[35] ?? null), $cleanVal($row[36] ?? null),
                $parseBool($row[37] ?? null), null, null,
                'GoogleSheets', $config['saisi_par'], date('Y-m-d H:i:s'),
            ]);
            $imported++;
        } catch (PDOException $e) {
            $skipped++;
            if (count($errors) < 5) $errors[] = "Ligne $total : " . $e->getMessage();
        }
    }

    $pdo->commit();

    echo "✅ Import terminé !\n";
    echo "   Total lignes      : $total\n";
    echo "   Importées         : $imported\n";
    echo "   Ignorées (erreur) : $skipped\n";
    if ($errors) {
        echo "\nErreurs (max 5 affichées) :\n";
        foreach ($errors as $err) echo "  - $err\n";
    }

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "❌ Erreur : " . $e->getMessage() . "\n";
    exit(1);
}
