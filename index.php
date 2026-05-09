<?php
/**
 * Page de connexion ANKET
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// --- Handler OAuth 2.0 Google Sheets ---
if (isset($_GET['code']) && isset($_GET['iss']) && $_GET['iss'] === 'https://accounts.google.com') {
    $config = require __DIR__ . '/config/google_sheets.php';
    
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
        $config['access_token'] = $token_data['access_token'];
        $config['refresh_token'] = $token_data['refresh_token'] ?? '';
        $config['token_expiry'] = time() + $token_data['expires_in'];
        
        $config_content = "<?php\nreturn " . var_export($config, true) . ";";
        file_put_contents(__DIR__ . '/config/google_sheets.php', $config_content);
        
        header('Location: config/google_sheets_auth.php?success=1');
        exit;
    } else {
        die("<h3>Erreur OAuth</h3><p>" . htmlspecialchars($response) . "</p>");
    }
}

// Si déjà connecté, rediriger selon le rôle
if (estConnecte()) {
    if (aRole('agent_recenseur')) {
        rediriger('pages/enquetes/mes-soumissions.php?form=tabac');
    }
    rediriger('dashboard.php');
}

$erreur = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    // Vérifier CSRF
    if (!verifierCsrfToken($csrf_token)) {
        $erreur = 'Erreur de sécurité. Veuillez réessayer.';
    } elseif (estVerrouille($email)) {
        $minutes = ceil(tempsVerrouillage($email) / 60);
        $erreur = "Compte temporairement verrouillé. Réessayez dans {$minutes} minute(s).";
    } elseif (connexion($email, $mot_de_passe)) {
        // Redirection selon le rôle
        if (aRole('agent_recenseur')) {
            $redirect = $_SESSION['redirect_after_login'] ?? 'pages/enquetes/mes-soumissions.php?form=tabac';
        } else {
            $redirect = $_SESSION['redirect_after_login'] ?? 'dashboard.php';
        }
        unset($_SESSION['redirect_after_login']);
        
        // Éviter la duplication du chemin si l'URL contient déjà le chemin de base
        if (strpos($redirect, '/anket/') === 0) {
            $redirect = ltrim($redirect, '/anket/');
        }
        
        rediriger($redirect);
    } else {
        $tentatives_restantes = MAX_LOGIN_ATTEMPTS - ($_SESSION['login_attempts_' . md5($email)] ?? 0);
        $erreur = "Email ou mot de passe incorrect. Tentatives restantes: {$tentatives_restantes}";
    }
}

$csrf_token = genererCsrfToken();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=2">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 40px;
            width: 100%;
            max-width: 450px;
        }
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        .logo h1 {
            color: #667eea;
            font-weight: 700;
            font-size: 2.5rem;
        }
        .logo p {
            color: #666;
            font-size: 0.9rem;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px;
            font-weight: 600;
        }
        .btn-primary:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="logo">
            <h1>📊 ANKET</h1>
            <p>Enquêtes Tabagisme & Substances<br>en Milieu Scolaire</p>
        </div>
        
        <?php if ($erreur): ?>
        <div class="alert alert-danger"><?= $erreur ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            
            <div class="mb-3">
                <label for="email" class="form-label">Adresse email</label>
                <input type="email" class="form-control form-control-lg" id="email" name="email" 
                       value="<?= nettoyer($email) ?>" required autofocus>
            </div>
            
            <div class="mb-3">
                <label for="mot_de_passe" class="form-label">Mot de passe</label>
                <input type="password" class="form-control form-control-lg" id="mot_de_passe" 
                       name="mot_de_passe" required>
            </div>
            
            <div class="mb-3 form-check">
                <input type="checkbox" class="form-check-input" id="remember" name="remember">
                <label class="form-check-label" for="remember">Se souvenir de moi</label>
            </div>
            
            <button type="submit" class="btn btn-primary w-100">
                Se connecter
            </button>
        </form>
        
        <div class="mt-4 text-center">
            <small class="text-muted">
                <a href="#" class="text-decoration-none">Mot de passe oublié ?</a>
            </small>
        </div>

        <hr class="my-4">
        <div class="text-center d-grid gap-2">
            <a href="<?= url('pages/public/accueil.php') ?>" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-house me-1"></i> Page d'accueil publique
            </a>
            <a href="<?= url('pages/enquetes/inscription.php') ?>" class="btn btn-outline-success btn-sm">
                <i class="bi bi-person-plus me-1"></i> Devenir recenseur
            </a>
        </div>

        <hr class="my-4">
        
        <div class="text-center">
            <small class="text-muted">
                © <?= date('Y') ?> Ministère de la Santé<br>
                <strong>Version <?= APP_VERSION ?></strong>
            </small>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
