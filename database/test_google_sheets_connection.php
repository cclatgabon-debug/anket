<?php
/**
 * Script de test de connexion Google Sheets API
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/google_sheets_api.php';

$config = require __DIR__ . '/../config/google_sheets.php';

echo "=== Test de connexion Google Sheets API ===\n\n";

// 1. Vérifier les tokens
echo "1. Vérification des tokens OAuth...\n";
if (empty($config['access_token'])) {
    echo "   ❌ Token d'accès non trouvé.\n";
    echo "   ⚠️  Vous devez d'abord compléter l'authentification OAuth.\n";
    echo "   Visitez : http://localhost/anket/config/google_sheets_auth.php\n";
    echo "   Cliquez sur 'Ouvrir l'authentification Google' et autorisez l'application.\n";
    exit(1);
}

echo "   ✅ Token d'accès trouvé\n";
echo "   Expiration : " . ($config['token_expiry'] ? date('Y-m-d H:i:s', $config['token_expiry']) : 'Non définie') . "\n";
echo "   Actuel : " . date('Y-m-d H:i:s') . "\n";

if ($config['token_expiry'] && time() >= $config['token_expiry']) {
    echo "   ⚠️  Token expiré, tentative de rafraîchissement...\n";
}

// 2. Tester la lecture depuis Google Sheets
echo "\n2. Test de lecture depuis Google Sheets...\n";
echo "   Spreadsheet ID : " . $config['spreadsheet_id'] . "\n";
echo "   Sheet Name : " . $config['sheet_name'] . "\n";

$result = readGoogleSheet(
    $config['spreadsheet_id'],
    $config['range'],
    $config['sheet_name']
);

if (!$result['success']) {
    echo "   ❌ Erreur de lecture : " . $result['error'] . "\n";
    exit(1);
}

echo "   ✅ Lecture réussie !\n";
echo "   Nombre de lignes lues : " . count($result['data']) . "\n";

// 3. Afficher un aperçu des données
if (!empty($result['data'])) {
    echo "\n3. Aperçu des données (5 premières lignes) :\n";
    $preview = array_slice($result['data'], 0, 5);
    foreach ($preview as $index => $row) {
        $row_preview = array_slice($row, 0, 5);
        echo "   Ligne " . ($index + 1) . " : " . implode(' | ', $row_preview) . "...\n";
    }
}

echo "\n✅ Connexion Google Sheets API fonctionnelle !\n";
echo "   Vous pouvez maintenant procéder à l'import des données.\n";
