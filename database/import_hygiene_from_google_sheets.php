<?php
/**
 * Import Hygiène Menstruelle depuis Google Sheets via API
 * Script planifié pour import automatique
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/google_sheets_api.php';

$config = require __DIR__ . '/../config/google_sheets.php';

global $pdo;

echo "=== Import Hygiène Menstruelle depuis Google Sheets ===\n\n";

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
        echo "   En-têtes ignorés : " . implode(', ', array_slice($header, 0, 5)) . "...\n\n";
    }
    
    // 3. Mapping des colonnes (à adapter selon votre Google Sheet)
    $col_map = [];
    if (!empty($header)) {
        foreach ($header as $index => $col_name) {
            $col_map[trim($col_name)] = $index;
        }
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
    
    // 6. Préparer l'INSERT
    $insert_sql = "INSERT INTO reponses_hygiene_menstruelle (
        code, campagne_etablissement_id, date_saisie, saisi_par,
        province_id, ville_id, etablissement_id, classe, tranche_age,
        profession_pere, categorie_profession_pere, profession_mere, categorie_profession_mere, situation_familiale, nb_personnes_chambre,
        age_premieres_regles, situation_handicap, situation_handicap_detail,
        connaissance_hygiene_men, connaissance_hygiene_pratiques,
        methodes_utilisees, mode_obtention_serviettes, formation_scolaire_hygiene,
        connaissance_calcul_cycle, type_cycle, duree_cycle, date_ovulation, date_prochaines_regles,
        toilettes_separees_ecole, acces_eau_potable_ecole, espace_dedie_regles, toilette_handicap,
        difficultes_durant_regles, difficulte_non, difficulte_douleurs,
        difficulte_manque_protections, difficulte_absence_toilettes,
        absenteisme_durant_regles, nb_jours_absence_par_regles,
        stereotypes_croyances, sensibilisation_sur_regles, annee_sensibilisation,
        interdits_durant_regles, interdits_details,
        absence_protection_manque_argent, recours_substitution, anxiete_manque_moyens
    ) VALUES (
        ?,?,?,?,  ?,?,?,?,?,  ?,?,?,?,?,?,
        ?,?,?,    ?,?,        ?,?,?,   ?,?,?,?,?,
        ?,?,?,?,  ?,?,?,?,?,  ?,?,
        ?,?,?,    ?,?,        ?,?,?,
        ?,?
    )";
    
    $stmt_ins = $pdo->prepare($insert_sql);
    $pdo->beginTransaction();
    
    $total = 0; $imported = 0; $skipped = 0; $errors = [];
    
    // 7. Traiter chaque ligne
    foreach ($rows as $row) {
        $total++;
        
        // Adapter le mapping selon votre structure Google Sheet
        // Ici, un exemple générique - à adapter selon vos colonnes
        $code = 'GS-' . date('Y') . '-' . str_pad($total, 4, '0', STR_PAD_LEFT);
        
        // Détection et classification des professions
        $result_pere = detecterEtClasserMetier($cleanVal($row[10] ?? null));
        $result_mere = detecterEtClasserMetier($cleanVal($row[11] ?? null));
        
        try {
            $stmt_ins->execute([
                $code, null, date('Y-m-d'), $config['saisi_par'],
                null, null, null,
                $cleanVal($row[7] ?? null), $cleanVal($row[8] ?? null),
                $result_pere['metier'], $result_pere['categorie'],
                $result_mere['metier'], $result_mere['categorie'],
                $cleanVal($row[12] ?? null), is_numeric($row[13] ?? '') ? (int)$row[13] : null,
                is_numeric($row[14] ?? '') ? (int)$row[14] : null,
                $parseBool($row[15] ?? null), $cleanVal($row[16] ?? null),
                $cleanVal($row[17] ?? null), $cleanVal($row[18] ?? null),
                $cleanVal($row[19] ?? null), $cleanVal($row[20] ?? null),
                $cleanVal($row[21] ?? null),
                $parseBool($row[22] ?? null), $cleanVal($row[23] ?? null),
                $cleanVal($row[24] ?? null), $cleanVal($row[25] ?? null), $cleanVal($row[26] ?? null),
                $parseBool($row[27] ?? null), $parseBool($row[28] ?? null),
                $parseBool($row[29] ?? null), $parseBool($row[30] ?? null),
                $cleanVal($row[31] ?? null), 0, 0, 0, 0,
                $cleanVal($row[32] ?? null), is_numeric($row[33] ?? '') ? (int)$row[33] : null,
                $cleanVal($row[34] ?? null), $parseBool($row[35] ?? null),
                is_numeric($row[36] ?? '') ? (int)$row[36] : null,
                $parseBool($row[37] ?? null), $cleanVal($row[38] ?? null),
                $cleanVal($row[39] ?? null), $cleanVal($row[40] ?? null), $cleanVal($row[41] ?? null),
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
