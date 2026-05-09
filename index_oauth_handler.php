<?php
/**
 * Handler OAuth 2.0 pour Google Sheets API (au niveau racine index)
 * Ce fichier traite le callback OAuth et redirige
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/includes/config.php';

$config = require __DIR__ . '/config/google_sheets.php';

if (isset($_GET['code'])) {
    // Échange du code d'autorisation contre un token d'accès
    $token_url = 'https://oauth2.googleapis.com/token';

    $data = [
        'code' => $_GET['code'],
        'client_id' => $config['client_id'],
        'client_secret' => $config['client_secret'],
        'redirect_uri' => $config['redirect_uri'],
        'grant_type' => 'authorization_code',
    ];

    $ch = curl_init($token_url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);

    $token_data = json_decode($response, true);

    if (isset($token_data['access_token'])) {
        // Mettre à jour le fichier de configuration avec le token
        $config['access_token'] = $token_data['access_token'];
        $config['refresh_token'] = $token_data['refresh_token'] ?? '';
        $config['token_expiry'] = time() + $token_data['expires_in'];

        $config_content = "<?php\nreturn " . var_export($config, true) . ";";
        file_put_contents(__DIR__ . '/config/google_sheets.php', $config_content);

        // Rediriger vers la page de succès
        header('Location: config/google_sheets_auth.php?success=1');
        exit;
    } else {
        echo "<!DOCTYPE html><html><head><title>Erreur</title></head><body>";
        echo "<h3>❌ Erreur d'authentification</h3>";
        echo "<p>Réponse : " . htmlspecialchars($response) . "</p>";
        echo "</body></html>";
        exit;
    }
} elseif (isset($_GET['error'])) {
    echo "<!DOCTYPE html><html><head><title>Erreur</title></head><body>";
    echo "<h3>❌ Erreur d'authentification</h3>";
    echo "<p>Erreur : " . htmlspecialchars($_GET['error']) . "</p>";
    echo "<p>Description : " . htmlspecialchars($_GET['error_description'] ?? '') . "</p>";
    echo "</body></html>";
    exit;
}

// Si pas de code, rediriger vers l'index normal
require_once __DIR__ . '/index.php';
