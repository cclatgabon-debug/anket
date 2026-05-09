<?php
/**
 * Script de test pour traiter manuellement un code OAuth
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../includes/config.php';

$config = require __DIR__ . '/../config/google_sheets.php';

echo "=== Traitement du code OAuth ===\n\n";

$code = '4/0AeoWuM9SAIbUScg5EXdb4YTmJpK327dKH7Tbj_a4mw4GVlkB8OSFrPB8WvJtVSmavqi5yw';

echo "Code : " . $code . "\n";
echo "Client ID : " . $config['client_id'] . "\n";
echo "Redirect URI : " . $config['redirect_uri'] . "\n\n";

$token_url = 'https://oauth2.googleapis.com/token';

$data = [
    'code' => $code,
    'client_id' => $config['client_id'],
    'client_secret' => $config['client_secret'],
    'redirect_uri' => $config['redirect_uri'],
    'grant_type' => 'authorization_code',
];

echo "Envoi de la requête à Google...\n";

$ch = curl_init($token_url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "Code HTTP : " . $http_code . "\n";
echo "Réponse brute : " . $response . "\n\n";

$token_data = json_decode($response, true);

if (isset($token_data['access_token'])) {
    echo "✅ Succès !\n";
    echo "Access Token : " . substr($token_data['access_token'], 0, 30) . "...\n";
    echo "Refresh Token : " . (isset($token_data['refresh_token']) ? substr($token_data['refresh_token'], 0, 30) . "..." : "Non fourni") . "\n";
    echo "Expires in : " . $token_data['expires_in'] . " secondes\n\n";
    
    // Sauvegarder dans la configuration
    $config['access_token'] = $token_data['access_token'];
    $config['refresh_token'] = $token_data['refresh_token'] ?? '';
    $config['token_expiry'] = time() + $token_data['expires_in'];
    
    $config_content = "<?php\nreturn " . var_export($config, true) . ";";
    file_put_contents(__DIR__ . '/../config/google_sheets.php', $config_content);
    
    echo "✅ Tokens sauvegardés dans config/google_sheets.php\n";
} else {
    echo "❌ Erreur lors de l'échange du code\n";
    echo "Détails : " . print_r($token_data, true) . "\n";
}
