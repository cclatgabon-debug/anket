<?php
/**
 * Script d'authentification Google Sheets OAuth 2.0
 * Visitez cette page pour obtenir l'URL d'authentification
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/google_sheets_api.php';

$config = require __DIR__ . '/google_sheets.php';

$auth_url = getGoogleSheetsAuthUrl();

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Authentification Google Sheets - ANKET</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Authentification Google Sheets</h4>
                    </div>
                    <div class="card-body">
                        <h5>Étape 1 : Authentifier avec Google</h5>
                        <p>Cliquez sur le bouton ci-dessous pour autoriser ANKET à accéder à vos Google Sheets.</p>
                        
                        <div class="alert alert-info">
                            <strong>Configuration actuelle :</strong>
                            <ul>
                                <li>Client ID : <?php echo htmlspecialchars(substr($config['client_id'], 0, 30)) . '...'; ?></li>
                                <li>Redirect URI : <?php echo htmlspecialchars($config['redirect_uri']); ?></li>
                                <li>Spreadsheet ID : <?php echo $config['spreadsheet_id'] ? htmlspecialchars($config['spreadsheet_id']) : '<em>Non configuré</em>'; ?></li>
                                <li>Token d'accès : <?php echo $config['access_token'] ? '<span class="text-success">✅ Configuré</span>' : '<span class="text-danger">❌ Non configuré</span>'; ?></li>
                            </ul>
                        </div>

                        <?php if (isset($_GET['success'])): ?>
                        <div class="alert alert-success">
                            <strong>✅ Authentification réussie !</strong>
                            <p>Les tokens ont été enregistrés. Vous pouvez maintenant tester la connexion.</p>
                        </div>
                        <?php endif; ?>
                        
                        <a href="<?php echo htmlspecialchars($auth_url); ?>" class="btn btn-primary btn-lg" target="_blank">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-google" viewBox="0 0 16 16" style="vertical-align: middle; margin-right: 8px;">
                                <path d="M15.545 6.558a9.42 9.42 0 0 1 .139 1.626c0 2.434-.87 4.492-2.384 5.885h.002C11.978 15.292 10.158 16 8 16A8 8 0 1 1 8 0a7.689 7.689 0 0 1 5.352 2.082l-2.284 2.284A4.347 4.347 0 0 0 8 3.166c-2.087 0-3.86 1.408-4.492 3.304a4.792 4.792 0 0 0 0 3.063h.003c.635 1.893 2.405 3.301 4.492 3.301 1.078 0 2.004-.276 2.722-.764h-.003a3.702 3.702 0 0 0 1.599-2.431H8v-3.08h7.545z"/>
                            </svg>
                            Ouvrir l'authentification Google
                        </a>
                        
                        <hr>
                        
                        <h5>Étape 2 : Configurer le Google Sheet</h5>
                        <p>Avant d'importer, configurez l'ID du Google Sheet dans le fichier <code>config/google_sheets.php</code> :</p>
                        <pre class="bg-light p-3"><code>'spreadsheet_id' => 'VOTRE_ID_ICI',
'sheet_name' => 'Nom de la feuille',
'range' => 'A1:Z',</code></pre>
                        
                        <hr>
                        
                        <h5>Étape 3 : Tester l'import</h5>
                        <p>Après authentification, testez l'import avec :</p>
                        <pre class="bg-light p-3"><code>cd C:\xampp\htdocs\anket\database
C:\xampp\php\php.exe import_hygiene_from_google_sheets.php</code></pre>
                    </div>
                    <div class="card-footer">
                        <a href="../dashboard.php" class="btn btn-secondary">Retour au tableau de bord</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
