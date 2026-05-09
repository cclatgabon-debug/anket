<?php
/**
 * Import Tabac depuis Google Sheets via API
 * Script planifié pour import automatique des données GYTS
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/google_sheets_api.php';

$config = require __DIR__ . '/../config/google_sheets.php';

global $pdo;

echo "=== Import Tabac depuis Google Sheets ===\n\n";

try {
    // 1. Lire les données depuis Google Sheets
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

    // 2. Sauter la première ligne si configuré
    if ($config['skip_first_row']) {
        $header = array_shift($rows);
        echo "   En-têtes : " . implode(', ', array_slice($header, 0, 5)) . "...\n\n";
    }

    // 3. Mapping des colonnes
    $col_map = [];
    if (!empty($header)) {
        foreach ($header as $index => $col_name) {
            $col_map[trim($col_name)] = $index;
        }
        echo "   Mapping colonnes : " . count($col_map) . " colonnes détectées\n\n";
    }

    // 4. Préparer le mapping campagne_etablissement
    $ce_map = [];
    $stmt = $pdo->prepare("SELECT id, etablissement_id FROM campagne_etablissements WHERE campagne_id = ?");
    $stmt->execute([$config['campagne_id']]);
    foreach ($stmt->fetchAll() as $row) {
        $ce_map[(int)$row['etablissement_id']] = (int)$row['id'];
    }

    // 5. Helpers
    $province_map = [
        'estuaire' => 1, 'haut_ogoou' => 2, 'moyen_ogoou' => 3,
        'ngounié' => 4, 'nyanga' => 5, 'ogooué_ivindo' => 6,
        'ogooué_lolo' => 7, 'ogooué_maritime' => 8, 'woleu_ntem' => 9,
    ];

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

    // 6. Préparer l'INSERT selon la structure de la table reponses_eleves (62 colonnes)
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
        ?,?,?,?,  ?,?,?,?,  ?,?,
        ?,?,?,  ?,?,
        ?,?,?,  ?,?,
        ?,?,?,?,  ?,
        ?,?,?,  ?,?,
        ?,
        ?,?,?,  ?,?,
        ?,?,?,  ?,?,
        ?,
        ?,?,?,  ?,
        ?,?,  ?,?,  ?,?,
        ?,?,?,  ?,?,
        ?,?,  ?,?,  ?,?
    )";

    $stmt_ins = $pdo->prepare($insert_sql);
    $pdo->beginTransaction();

    $total = 0; $imported = 0; $skipped = 0; $errors = [];

    // 7. Traiter chaque ligne
    // NOTE: Les indices des colonnes doivent être adaptés selon la structure exacte du Google Sheet
    foreach ($rows as $row) {
        $total++;

        try {
            $stmt_ins->execute([
                $cleanVal($row[0] ?? null), null, null, null, // horodateur, enquete_id, campagne_etablissement_id, numero_questionnaire
                $cleanVal($row[5] ?? null), is_numeric($row[6] ?? '') ? (int)$row[6] : null, $cleanVal($row[7] ?? null), // sexe, age, classe
                $parseBool($row[13] ?? null), $parseBool($row[16] ?? null), is_numeric($row[14] ?? '') ? (int)$row[14] : null, // tabac_experimente, tabac_fumeur_actif, tabac_age_initiation
                null, null, null, null, // chicha_experimente, chicha_fumeur_actif, puff_experimente, puff_fumeur_actif
                null, null, null, null, // vape_experimente, vape_fumeur_actif, kobolo_experimente, kobolo_consommateur_actif
                null, null, null, null, // cannabis_experimente, cannabis_consommateur_actif, sirop_codeine, marijuana
                null, null, null, null, // cocaine, heroine, mdma_ecstasy, solvants_colle
                $parseBool($row[25] ?? null), // tabagisme_passif_expose
                $cleanVal($row[2] ?? null), $cleanVal($row[3] ?? null), $cleanVal($row[4] ?? null), // zone, localite, etablissement_code
                $cleanVal($row[9] ?? null), $cleanVal($row[8] ?? null), $cleanVal($row[10] ?? null), $cleanVal($row[11] ?? null), $cleanVal($row[12] ?? null), // statut_classe, tranche_age, profession_pere, profession_mere, situation_familiale
                is_numeric($row[15] ?? '') ? (int)$row[15] : null, $cleanVal($row[18] ?? null), $cleanVal($row[17] ?? null), $parseBool($row[19] ?? null), // tabac_age_premiere_cig, tabac_jours_30, tabac_nb_par_jour, tabac_sans_fumee
                $parseBool($row[20] ?? null), $cleanVal($row[21] ?? null), $cleanVal($row[22] ?? null), $cleanVal($row[23] ?? null), // tabac_tentative_arret, tabac_aide_arret, tabac_raison, tabac_achat_forme
                is_numeric($row[24] ?? '') ? (int)$row[24] : null, $cleanVal($row[26] ?? null), $cleanVal($row[27] ?? null), // tabac_achat_refuse_age, tabagisme_passif_maison_jours, tabagisme_passif_public_jours
                $parseBool($row[28] ?? null), // tabagisme_ecole
                $parseBool($row[29] ?? null), $cleanVal($row[30] ?? null), $parseBool($row[31] ?? null), // messages_anti_tabac, mises_en_garde_paquets, enseignement_tabac
                $parseBool($row[32] ?? null), $parseBool($row[33] ?? null), // pub_tabac_point_vente, offre_gratuite_tabac
                $parseBool($row[34] ?? null), $cleanVal($row[35] ?? null), $cleanVal($row[36] ?? null), // cig_electronique_entendu, cig_electronique_type, cig_electronique_usage
                $parseBool($row[37] ?? null), null, null, // substance_hallucinogene, substance_hallucinogene_type
                'GoogleSheets', $config['saisi_par'], date('Y-m-d H:i:s'), // code_recenseur, saisi_par, saisi_le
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

    echo "\n⚠️  NOTE : Le mapping des colonnes doit être adapté selon la structure exacte de votre Google Sheet.\n";
    echo "   Modifiez les indices \$row[index] dans le script pour correspondre à vos colonnes.\n";

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "❌ Erreur : " . $e->getMessage() . "\n";
    exit(1);
}
