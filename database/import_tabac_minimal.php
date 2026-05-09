<?php
/**
 * Import Tabac depuis Google Sheets - Test minimal avec 10 colonnes
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/google_sheets_api.php';

$config = require __DIR__ . '/../config/google_sheets.php';

global $pdo;

echo "=== Import Tabac Minimal (Test) ===\n\n";

try {
    $result = readGoogleSheet($config['spreadsheet_id'], $config['range'], $config['sheet_name']);
    if (!$result['success']) die("❌ Erreur : " . $result['error'] . "\n");

    $rows = $result['data'];
    echo "✅ " . count($rows) . " lignes lues\n\n";

    if ($config['skip_first_row']) {
        $header = array_shift($rows);
        echo "En-têtes : " . implode(', ', array_slice($header, 0, 10)) . "...\n\n";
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

    // INSERT minimal avec 10 colonnes
    $insert_sql = "INSERT INTO reponses_eleves (
        horodateur, sexe, age, classe, zone, localite, etablissement_code,
        code_recenseur, saisi_par, saisi_le
    ) VALUES (?,?,?,?,?,?,?,?,?,?)";

    $stmt_ins = $pdo->prepare($insert_sql);
    $pdo->beginTransaction();

    $total = 0; $imported = 0; $skipped = 0;

    foreach ($rows as $row) {
        $total++;

        try {
            $stmt_ins->execute([
                $cleanVal($row[0] ?? null),
                $cleanVal($row[5] ?? null),
                is_numeric($row[6] ?? '') ? (int)$row[6] : null,
                $cleanVal($row[7] ?? null),
                $cleanVal($row[2] ?? null),
                $cleanVal($row[3] ?? null),
                $cleanVal($row[4] ?? null),
                'GoogleSheets',
                $config['saisi_par'],
                date('Y-m-d H:i:s'),
            ]);
            $imported++;
        } catch (PDOException $e) {
            $skipped++;
            echo "Erreur ligne $total : " . $e->getMessage() . "\n";
        }

        if ($total >= 10) break; // Test avec 10 lignes seulement
    }

    $pdo->commit();

    echo "✅ Import test terminé !\n";
    echo "   Total lignes      : $total\n";
    echo "   Importées         : $imported\n";
    echo "   Ignorées (erreur) : $skipped\n";

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "❌ Erreur : " . $e->getMessage() . "\n";
    exit(1);
}
