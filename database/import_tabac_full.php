<?php
/**
 * Import Tabac depuis Google Sheets - Version complète avec 39 colonnes
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/google_sheets_api.php';

$config = require __DIR__ . '/../config/google_sheets.php';

global $pdo;

echo "=== Import Tabac Complet (39 colonnes) ===\n\n";

try {
    // 1. Obtenir default CE
    echo "1. Default CE...\n";
    $stmt = $pdo->prepare("SELECT id FROM campagne_etablissements WHERE campagne_id = ? LIMIT 1");
    $stmt->execute([$config['campagne_id']]);
    $default_ce_id = $stmt->fetchColumn();
    if (!$default_ce_id) die("❌ Aucun CE trouvé\n");
    echo "   ✅ CE ID : $default_ce_id\n\n";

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
        echo "   Colonnes disponibles : " . count($header) . "\n";
        echo "   En-têtes : " . implode(', ', array_slice($header, 0, 10)) . "...\n\n";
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

    // INSERT avec 41 colonnes (toutes les colonnes disponibles dans le Google Sheet)
    echo "4. INSERT avec 41 colonnes\n";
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
    
    $placeholder_count = substr_count($insert_sql, '?');
    echo "   Placeholders : $placeholder_count\n\n";

    if ($placeholder_count !== 41) {
        die("❌ Erreur : placeholders incorrects ($placeholder_count au lieu de 41)\n");
    }

    $stmt_ins = $pdo->prepare($insert_sql);
    $pdo->beginTransaction();

    $total = 0; $imported = 0; $skipped = 0; $errors = [];
    $mapped = 0; $default_used = 0;

    // Test avec 10 lignes
    echo "5. Test avec 10 lignes...\n";
    foreach ($rows as $row) {
        $total++;

        // Mapping établissement
        $etab_code = trim($row[4] ?? '');
        $ce_id = isset($ce_map[$etab_code]) ? $ce_map[$etab_code] : $default_ce_id;
        if (!isset($ce_map[$etab_code])) $default_used++; else $mapped++;

        try {
            $stmt_ins->execute([
                $cleanVal($row[0] ?? null), // horodateur
                $ce_id, // campagne_etablissement_id
                $cleanVal($row[2] ?? null), // zone
                $cleanVal($row[3] ?? null), // localite
                $cleanVal($row[4] ?? null), // etablissement_code
                $cleanVal($row[5] ?? null), // sexe
                is_numeric($row[6] ?? '') ? (int)$row[6] : null, // age
                $cleanVal($row[7] ?? null), // classe
                $cleanVal($row[8] ?? null), // statut_classe
                $cleanVal($row[9] ?? null), // tranche_age
                $cleanVal($row[10] ?? null), // profession_pere
                $cleanVal($row[11] ?? null), // profession_mere
                $cleanVal($row[12] ?? null), // situation_familiale
                $parseBool($row[13] ?? null), // tabac_experimente
                $parseBool($row[16] ?? null), // tabac_fumeur_actif
                is_numeric($row[14] ?? '') ? (int)$row[14] : null, // tabac_age_initiation
                is_numeric($row[15] ?? '') ? (int)$row[15] : null, // tabac_age_premiere_cig
                $cleanVal($row[18] ?? null), // tabac_jours_30
                $cleanVal($row[17] ?? null), // tabac_nb_par_jour
                $parseBool($row[19] ?? null), // tabac_sans_fumee
                $parseBool($row[20] ?? null), // tabac_tentative_arret
                $cleanVal($row[21] ?? null), // tabac_aide_arret
                $cleanVal($row[22] ?? null), // tabac_raison
                $cleanVal($row[23] ?? null), // tabac_achat_forme
                is_numeric($row[24] ?? '') ? (int)$row[24] : null, // tabac_achat_refuse_age
                $parseBool($row[25] ?? null), // tabagisme_passif_expose
                $cleanVal($row[26] ?? null), // tabagisme_passif_maison_jours
                $cleanVal($row[27] ?? null), // tabagisme_passif_public_jours
                $parseBool($row[28] ?? null), // tabagisme_ecole
                $parseBool($row[29] ?? null), // messages_anti_tabac
                $parseBool($row[31] ?? null), // enseignement_tabac
                $parseBool($row[32] ?? null), // pub_tabac_point_vente
                $parseBool($row[33] ?? null), // offre_gratuite_tabac
                $cleanVal($row[35] ?? null), // cig_electronique_entendu
                $cleanVal($row[36] ?? null), // cig_electronique_type
                $cleanVal($row[37] ?? null), // cig_electronique_usage
                $parseBool($row[38] ?? null), // chicha_experimente
                $parseBool($row[38] ?? null), // chicha_fumeur_actif
                'GoogleSheets', // code_recenseur
                $config['saisi_par'], // saisi_par
                date('Y-m-d H:i:s')  // saisi_le
            ]);
            $imported++;
            echo "   Ligne $total : ✅\n";
        } catch (PDOException $e) {
            $skipped++;
            echo "   Ligne $total : ❌ " . $e->getMessage() . "\n";
            if (count($errors) < 5) $errors[] = "Ligne $total : " . $e->getMessage();
        }
    }

    $pdo->commit();

    echo "\n✅ Test terminé !\n";
    echo "   Total lignes      : $total\n";
    echo "   Importées         : $imported\n";
    echo "   Ignorées (erreur) : $skipped\n";
    echo "   Établissements mappés : $mapped\n";
    echo "   Default utilisé   : $default_used\n";

    if ($imported > 0) {
        echo "\n✅ SUCCÈS !\n";
        echo "   L'import fonctionne avec 39 colonnes.\n";
        echo "   Pour importer TOUTES les lignes, supprimez 'if ($total >= 10) break;' dans le script.\n";
    } else {
        echo "\n❌ ÉCHEC\n";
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
