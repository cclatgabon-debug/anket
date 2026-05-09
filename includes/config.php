<?php
/**
 * Configuration de l'application ANKET
 * Enquêtes tabagisme et substances psychoactives en milieu scolaire
 */

// Empêcher l'accès direct
if (!defined('ANKET_ACCESS')) {
    define('ANKET_ACCESS', true);
}

// Configuration de la base de données
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'anket');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// Configuration de l'application
define('APP_NAME', 'ANKET');
define('APP_VERSION', '1.0.0');
define('APP_URL', getenv('APP_URL') ?: 'http://localhost/anket');
define('APP_EMAIL', 'support@anket.gouv');

// Chemins
define('ROOT_PATH', dirname(__DIR__));
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('UPLOADS_PATH', ROOT_PATH . '/uploads');
define('ASSETS_PATH', ROOT_PATH . '/assets');
define('CACHE_PATH', ROOT_PATH . '/cache');

// Session
define('SESSION_NAME', 'ANKET_SESSION');
define('SESSION_LIFETIME', 7200); // 2 heures

// Sécurité
define('CSRF_TOKEN_NAME', 'anket_csrf_token');
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900); // 15 minutes

// Pagination
define('ITEMS_PER_PAGE', 20);

// Uploads
define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024); // 10 MB
define('ALLOWED_EXTENSIONS', ['xlsx', 'xls', 'csv', 'pdf']);

// Génération PDF
define('PDF_DPI', 96);
define('PDF_PAGE_FORMAT', 'A4');
define('PDF_MARGIN_TOP', 20);
define('PDF_MARGIN_BOTTOM', 20);
define('PDF_MARGIN_LEFT', 15);
define('PDF_MARGIN_RIGHT', 15);

// Mode debug — TOUJOURS false en production
define('DEBUG_MODE', true);

// Timezone
date_default_timezone_set('Africa/Libreville');

// Gestion des erreurs
if (DEBUG_MODE) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

// Connexion PDO à la base de données
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    error_log("Erreur de connexion BD: " . $e->getMessage());
    die("Erreur de connexion à la base de données.");
}

// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}
