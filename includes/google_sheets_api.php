<?php
/**
 * Google Sheets API - Script de lecture des données
 * Utilise l'API REST de Google Sheets avec cURL (sans Composer)
 */

if (!defined('ANKET_ACCESS')) {
    die('Accès interdit');
}

/**
 * Rafraîchir le token d'accès si nécessaire
 */
function refreshGoogleSheetsToken(): array {
    $config = require __DIR__ . '/../config/google_sheets.php';
    
    if (empty($config['refresh_token'])) {
        return ['success' => false, 'error' => 'Refresh token non disponible'];
    }
    
    $token_url = 'https://oauth2.googleapis.com/token';
    
    $data = [
        'client_id' => $config['client_id'],
        'client_secret' => $config['client_secret'],
        'refresh_token' => $config['refresh_token'],
        'grant_type' => 'refresh_token',
    ];
    
    $ch = curl_init($token_url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
    
    $token_data = json_decode($response, true);
    
    if (isset($token_data['access_token'])) {
        // Mettre à jour le fichier de configuration
        $config['access_token'] = $token_data['access_token'];
        $config['token_expiry'] = time() + ($token_data['expires_in'] ?? 3600);
        
        $config_content = "<?php\nreturn " . var_export($config, true) . ";";
        file_put_contents(__DIR__ . '/../config/google_sheets.php', $config_content);
        
        return ['success' => true, 'access_token' => $token_data['access_token']];
    }
    
    return ['success' => false, 'error' => 'Échec du rafraîchissement du token'];
}

/**
 * Obtenir le token d'accès valide
 */
function getGoogleSheetsAccessToken(): string {
    $config = require __DIR__ . '/../config/google_sheets.php';
    
    // Vérifier si le token est expiré
    if ($config['token_expiry'] && time() >= $config['token_expiry']) {
        $refresh = refreshGoogleSheetsToken();
        if (!$refresh['success']) {
            return '';
        }
        $config = require __DIR__ . '/../config/google_sheets.php';
    }
    
    return $config['access_token'] ?? '';
}

/**
 * Lire les données d'un Google Sheet
 */
function readGoogleSheet(string $spreadsheetId, string $range = '', string $sheetName = ''): array {
    $config = require __DIR__ . '/../config/google_sheets.php';
    $accessToken = getGoogleSheetsAccessToken();
    
    if (empty($accessToken)) {
        return ['success' => false, 'error' => 'Token d\'accès non disponible. Veuillez authentifier via OAuth.'];
    }
    
    // Construire l'URL de l'API
    $url = "https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}/values/";
    
    if (!empty($sheetName)) {
        $url .= urlencode($sheetName);
        if (!empty($range)) {
            $url .= '!' . $range;
        }
    } elseif (!empty($range)) {
        $url .= $range;
    }
    
    $url .= '?valueRenderOption=FORMATTED_VALUE&dateTimeRenderOption=FORMATTED_STRING';
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $accessToken,
        'Accept: application/json',
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 401) {
        // Token expiré, essayer de rafraîchir
        $refresh = refreshGoogleSheetsToken();
        if ($refresh['success']) {
            // Réessayer avec le nouveau token
            return readGoogleSheet($spreadsheetId, $range, $sheetName);
        }
        return ['success' => false, 'error' => 'Token expiré et impossible de rafraîchir'];
    }
    
    if ($httpCode !== 200) {
        return ['success' => false, 'error' => "Erreur HTTP {$httpCode}: " . $response];
    }
    
    $data = json_decode($response, true);
    
    if (!isset($data['values'])) {
        return ['success' => false, 'error' => 'Aucune donnée trouvée'];
    }
    
    return ['success' => true, 'data' => $data['values']];
}

/**
 * Générer l'URL d'authentification OAuth 2.0
 */
function getGoogleSheetsAuthUrl(): string {
    $config = require __DIR__ . '/../config/google_sheets.php';
    
    $params = [
        'client_id' => $config['client_id'],
        'redirect_uri' => $config['redirect_uri'],
        'scope' => implode(' ', $config['scopes']),
        'response_type' => 'code',
        'access_type' => 'offline',
        'prompt' => 'consent',
    ];
    
    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
}
