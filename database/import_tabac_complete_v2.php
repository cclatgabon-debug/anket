<?php
/**
 * Import Tabac depuis Google Sheets - Version complète (60 colonnes)
 * Approche méthodique
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/google_sheets_api.php';

$config = require __DIR__ . '/../config/google_sheets.php';

global $pdo;

echo "=== Import Tabac Complet - Approche Méthodique ===\n\n";

try {
    // 1. Obtenir default campagne_etablissement_id
    echo "1. Recherche default campagne_etablissement...\n";
    $stmt = $pdo->prepare("SELECT id FROM campagne_etablissements WHERE campagne_id = ? LIMIT 1");
    $stmt->execute([$config['campagne_id']]);
    $default_ce_id = $stmt->fetchColumn();
    
    if (!$default_ce_id) {
        die("❌ Aucun campagne_etablissement trouvé pour campagne ID {$config['campagne_id']}\n");
    }
    echo "   ✅ Default CE ID : $default_ce_id\n\n";

    // 2. Mapping établissements
    echo "2. Mapping établissements...\n";
    $ce_map = [];
    $stmt = $pdo->prepare("SELECT ce.id, e.code FROM campagne_etablissements ce JOIN etablissements e ON ce.etablissement_id = e.id WHERE ce.campagne_id = ?");
    $stmt->execute([$config['campagne_id']]);
    foreach ($stmt->fetchAll() as $row) {
        if ($row['code']) {
            $ce_map[trim($row['code'])] = (int)$row['id'];
        }
    }
    echo "   ✅ " . count($ce_map) . " établissements mappés\n\n";

    // 3. Lecture Google Sheets
    echo "3. Lecture Google Sheets...\n";
    $result = readGoogleSheet($config['spreadsheet_id'], $config['range'], $config['sheet_name']);
    if (!$result['success']) die("❌ Erreur : " . $result['error'] . "\n");
    
    $rows = $result['data'];
    echo "   ✅ " . count($rows) . " lignes lues\n\n";

    if ($config['skip_first_row']) {
        $header = array_shift($rows);
        echo "   En-têtes : " . implode(', ', array_slice($header, 0, 5)) . "...\n\n";
    }

    // 4. Fonctions utilitaires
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

    // 5. INSERT avec 60 colonnes et 60 placeholders
    echo "4. Préparation INSERT (60 colonnes)\n";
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
    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?????)";
    
    // Vérification placeholders
    $placeholder_count = substr_count($insert_sql, '?');
    echo "   Colonnes : 60\n";
    echo "   Placeholders : $placeholder_count\n\n";

    if ($placeholder_count !== 60) {
        die("❌ Erreur : Nombre de placeholders incorrect ($placeholder_count au lieu de 60)\n");
    }

    $stmt_ins = $pdo->prepare($insert_sql);
    $pdo->beginTransaction();

    $total = 0; $imported = 0; $skipped = 0; $errors = [];
    $mapped = 0; $default_used = 0;

    // 6. Test avec 10 lignes d'abord
    echo "5. Test avec 10 lignes...\n";
    foreach ($rows as $row) {
        $total++;

        // Mapping établissement
        $etab_code = trim($row[4] ?? '');
        $ce_id = isset($ce_map[$etab_code]) ? $ce_map[$etab_code] : $default_ce_id;
        if (!isset($ce_map[$etab_code])) $default_used++; else $mapped++;

        try {
            $stmt_ins->execute([
                $cleanVal($row[0] ?? null), null, $ce_id, null,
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
            echo "   Ligne $total : ✅\n";
        } catch (PDOException $e) {
            $skipped++;
            echo "   Ligne $total : ❌ " . $e->getMessage() . "\n";
            if (count($errors) < 5) $errors[] = "Ligne $total : " . $e->getMessage();
        }

        if ($total >= 10) break;
    }

    $pdo->commit();

    echo "\n✅ Test terminé !\n";
    echo "   Total lignes      : $total\n";
    echo "   Importées         : $imported\n";
    echo "   Ignorées (erreur) : $skipped\n";
    echo "   Établissements mappés : $mapped\n";
    echo "   Default utilisé   : $default_used\n";

    if ($imported > 0) {
        echo "\n✅ SUCCÈS - L'import fonctionne avec 60 colonnes !\n";
        echo "   Pour importer toutes les lignes, supprimez la limite 'if ($total >= 10) break;' dans le script.\n";
    } else {
        echo "\n❌ ÉCHEC - Aucune ligne importée.\n";
        if ($errors) {
            echo "\nErreurs :\n";
            foreach ($errors as $err) echo "  - $err\n";
        }
    }

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "❌ Erreur : " . $e->getMessage() . "\n";
    exit(1);
}
