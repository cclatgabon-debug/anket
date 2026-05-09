<?php
/**
 * Import Tabac depuis Google Sheets - Approche méthodique
 * Étape 1: Import minimal avec colonnes obligatoires uniquement
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/google_sheets_api.php';

$config = require __DIR__ . '/../config/google_sheets.php';

global $pdo;

echo "=== Import Tabac - Approche Méthodique ===\n\n";

try {
    // 1. Obtenir un default campagne_etablissement_id
    echo "1. Recherche default campagne_etablissement...\n";
    $stmt = $pdo->prepare("SELECT id FROM campagne_etablissements WHERE campagne_id = ? LIMIT 1");
    $stmt->execute([$config['campagne_id']]);
    $default_ce_id = $stmt->fetchColumn();
    
    if (!$default_ce_id) {
        die("❌ Aucun campagne_etablissement trouvé pour campagne ID {$config['campagne_id']}\n");
    }
    echo "   ✅ Default CE ID : $default_ce_id\n\n";

    // 2. Lecture Google Sheets
    echo "2. Lecture Google Sheets...\n";
    $result = readGoogleSheet($config['spreadsheet_id'], $config['range'], $config['sheet_name']);
    if (!$result['success']) die("❌ Erreur : " . $result['error'] . "\n");
    
    $rows = $result['data'];
    echo "   ✅ " . count($rows) . " lignes lues\n\n";

    if ($config['skip_first_row']) {
        $header = array_shift($rows);
        echo "   En-têtes : " . implode(', ', array_slice($header, 0, 5)) . "...\n\n";
    }

    // 3. Fonctions utilitaires
    $cleanVal = function($v) {
        if ($v === null) return null;
        $v = trim($v, " \t\n\r\0\x0B\"");
        return $v === '' ? null : $v;
    };

    // 4. INSERT minimal - seulement 10 colonnes
    echo "3. INSERT minimal (10 colonnes)\n";
    $insert_sql = "INSERT INTO reponses_eleves (
        horodateur, campagne_etablissement_id, sexe, age, classe,
        zone, localite, etablissement_code, code_recenseur, saisi_par
    ) VALUES (?,?,?,?,?,?,?,?,?,?)";
    
    echo "   Colonnes : 10\n";
    echo "   Placeholders : 10\n\n";

    $stmt_ins = $pdo->prepare($insert_sql);
    $pdo->beginTransaction();

    $total = 0; $imported = 0; $skipped = 0; $errors = [];

    // 5. Test avec seulement 10 lignes
    echo "4. Test avec 10 lignes...\n";
    foreach ($rows as $row) {
        $total++;

        try {
            $stmt_ins->execute([
                $cleanVal($row[0] ?? null), // horodateur
                $default_ce_id, // campagne_etablissement_id
                $cleanVal($row[5] ?? null), // sexe
                is_numeric($row[6] ?? '') ? (int)$row[6] : null, // age
                $cleanVal($row[7] ?? null), // classe
                $cleanVal($row[2] ?? null), // zone
                $cleanVal($row[3] ?? null), // localite
                $cleanVal($row[4] ?? null), // etablissement_code
                'GoogleSheets', // code_recenseur
                $config['saisi_par'], // saisi_par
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

    if ($imported > 0) {
        echo "\n✅ SUCCÈS - L'import fonctionne !\n";
        echo "   Vous pouvez maintenant étendre à toutes les lignes.\n";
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
