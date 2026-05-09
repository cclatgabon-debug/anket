<?php
/**
 * Callback OAuth 2.0 pour Google Sheets API
 * Ce fichier reçoit le token d'accès après authentification Google
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../includes/config.php';

$config = require __DIR__ . '/google_sheets.php';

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
        file_put_contents(__DIR__ . '/google_sheets.php', $config_content);
        
        echo "<h3>Authentification réussie !</h3>";
        echo "<p>Les tokens ont été enregistrés dans le fichier de configuration.</p>";
        echo "<p>Vous pouvez maintenant utiliser l'import Google Sheets.</p>";
        echo '<a href="../dashboard.php">Retour au tableau de bord</a>';
    } else {
        echo "<h3>Erreur d'authentification</h3>";
        echo "<p>Réponse : " . htmlspecialchars($response) . "</p>";
    }
} elseif (isset($_GET['error'])) {
    echo "<h3>Erreur d'authentification</h3>";
    echo "<p>Erreur : " . htmlspecialchars($_GET['error']) . "</p>";
    echo "<p>Description : " . htmlspecialchars($_GET['error_description'] ?? '') . "</p>";
} else {
    echo "<h3>Erreur</h3>";
    echo "<p>Aucun code d'autorisation reçu.</p>";
}
