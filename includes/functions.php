<?php
/**
 * Fonctions utilitaires de l'application ANKET
 */

if (!defined('ANKET_ACCESS')) {
    die('Accès interdit');
}

require_once __DIR__ . '/config.php';

// Rôles à portée nationale (accès à toutes les données sans filtre province)
define('ROLES_NATIONAUX', ['admin_national', 'directeur_national', 'point_focal_national', 'analyste']);

// =====================================================
// FONCTIONS D'AUTHENTIFICATION
// =====================================================

/**
 * Vérifie si l'utilisateur est connecté
 */
function estConnecte(): bool {
    return isset($_SESSION['utilisateur_id']) && !empty($_SESSION['utilisateur_id']);
}

/**
 * Vérifie si l'utilisateur a un rôle spécifique
 */
function aRole(string $role): bool {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

/**
 * Vérifie si l'utilisateur a au moins un des rôles
 */
function aRoleParmi(array $roles): bool {
    return isset($_SESSION['role']) && in_array($_SESSION['role'], $roles);
}

/**
 * Récupère l'ID de l'utilisateur connecté
 */
function getUtilisateurId(): ?int {
    return $_SESSION['utilisateur_id'] ?? null;
}

/**
 * Récupère les infos de l'utilisateur connecté
 */
function getUtilisateurConnecte(): ?array {
    global $pdo;
    if (!estConnecte()) return null;
    
    $stmt = $pdo->prepare("SELECT u.*, r.nom as role_nom FROM utilisateurs u 
                           JOIN roles r ON u.role_id = r.id 
                           WHERE u.id = ?");
    $stmt->execute([getUtilisateurId()]);
    return $stmt->fetch();
}

/**
 * Mappe un chemin PHP interne vers son URL propre
 */
function url(string $page): string {
    static $map = [
        'index.php'                                  => 'connexion',
        'logout.php'                                 => 'deconnexion',
        'dashboard.php'                              => 'tableau-de-bord',
        'search.php'                                 => 'recherche',
        // Rapports
        'pages/rapports/index.php'                   => 'rapports',
        'pages/rapports/tableau-bord.php'            => 'rapports/tableau-de-bord',
        'pages/rapports/global.php'                  => 'rapports/global',
        'pages/rapports/analyse-croisee.php'         => 'rapports/analyse-croisee',
        'pages/rapports/carte.php'                   => 'rapports/carte',
        'pages/rapports/export.php'                  => 'rapports/export',
        'pages/rapports/hygiene-menstruelle.php'        => 'rapports/hygiene-menstruelle',
        'pages/rapports/global-hygiene.php'             => 'rapports/global-hygiene',
        'pages/rapports/analyse-croisee-hygiene.php'    => 'rapports/analyse-croisee-hygiene',
        'pages/rapports/export-hygiene.php'             => 'rapports/export-hygiene',
        'pages/enquetes/questionnaire-hygiene.php'      => 'enquetes/questionnaire-hygiene',
        'pages/enquetes/saisie-hygiene.php'             => 'enquetes/saisie-hygiene',
        // Enquêtes
        'pages/enquetes/index.php'                   => 'enquetes',
        'pages/enquetes/liste.php'                   => 'enquetes/liste',
        'pages/enquetes/creer.php'                   => 'enquetes/creer',
        'pages/enquetes/detail.php'                  => 'enquetes/detail',
        'pages/enquetes/valider.php'                 => 'enquetes/valider',
        'pages/enquetes/supprimer.php'               => 'enquetes/supprimer',
        'pages/enquetes/import.php'                  => 'enquetes/import',
        'pages/enquetes/import-google-forms.php'     => 'enquetes/import-google-forms',
        'pages/enquetes/import-avance.php'           => 'enquetes/import-avance',
        'pages/enquetes/liste-questionnaires.php'    => 'enquetes/questionnaires',
        'pages/enquetes/questionnaire-tabac.php'     => 'enquetes/nouveau-gyts',
        'pages/enquetes/saisie-rapide.php'           => 'enquetes/saisie-rapide',
        // Campagnes
        'pages/campagnes/liste.php'                  => 'campagnes',
        'pages/campagnes/creer.php'                  => 'campagnes/creer',
        'pages/campagnes/detail.php'                 => 'campagnes/detail',
        'pages/campagnes/modifier.php'               => 'campagnes/modifier',
        'pages/campagnes/supprimer.php'              => 'campagnes/supprimer',
        'pages/campagnes/etablissements.php'         => 'campagnes/etablissements',
        // Établissements
        'pages/etablissements/liste.php'             => 'etablissements',
        'pages/etablissements/creer.php'             => 'etablissements/creer',
        'pages/etablissements/detail.php'            => 'etablissements/detail',
        'pages/etablissements/modifier.php'          => 'etablissements/modifier',
        'pages/etablissements/supprimer.php'         => 'etablissements/supprimer',
        // Admin
        'pages/admin/utilisateurs.php'               => 'admin/utilisateurs',
        'pages/admin/modifier.php'                   => 'admin/modifier',
        'pages/admin/supprimer.php'                  => 'admin/supprimer',
        'pages/admin/logs.php'                       => 'admin/logs',
        'pages/admin/templates-pv.php'               => 'admin/templates-pv',
        'pages/admin/provinces.php'                  => 'admin/provinces',
        // Agent
        'pages/agent/accueil.php'                    => 'agent',
        'pages/agent/saisir.php'                     => 'agent/saisir',
        'pages/agent/mes-saisies.php'                => 'agent/mes-saisies',
        // Divers
        'pages/notifications/index.php'              => 'notifications',
        'pages/pv/liste.php'                         => 'pv',
        'pages/pv/generer.php'                       => 'pv/generer',
        'pages/provinces/liste.php'                  => 'provinces',
        // Pages publiques
        'pages/public/accueil.php'                   => '',
        'pages/public/resultats.php'                   => 'resultats',
        'pages/enquetes/inscription.php'             => 'inscription',
        // PV multiples
        'pages/pv/generer-ville.php'                 => 'pv/generer-ville',
        'pages/pv/generer-province.php'            => 'pv/generer-province',
    ];
    $mapped = $map[$page] ?? $page;
    // Éviter le double slash si APP_URL se termine par /
    $baseUrl = rtrim(APP_URL, '/');
    return $baseUrl . '/' . ltrim($mapped, '/');
}

/**
 * Redirige vers une page avec un message
 */
function rediriger(string $page, string $message = '', string $type = 'info'): void {
    if (!empty($message)) {
        $_SESSION['flash_message'] = $message;
        $_SESSION['flash_type'] = $type;
    }
    header("Location: " . url($page));
    exit();
}

/**
 * Définit un message flash en session
 */
function setFlashMessage(string $message, string $type = 'info'): void {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
}

/**
 * Affiche et efface le message flash
 */
function getFlashMessage(): ?array {
    if (isset($_SESSION['flash_message'])) {
        $message = [
            'text' => $_SESSION['flash_message'],
            'type' => $_SESSION['flash_type'] ?? 'info'
        ];
        unset($_SESSION['flash_message'], $_SESSION['flash_type']);
        return $message;
    }
    return null;
}

/**
 * Générer le script JS pour le polling des notifications
 */
function scriptNotificationsPolling() {
    return "
    <script>
    (function() {
        function updateNotificationBadge() {
            fetch('" . APP_URL . "/api/notifications-count.php')
                .then(r => r.json())
                .then(data => {
                    const badges = document.querySelectorAll('.notification-badge');
                    badges.forEach(badge => {
                        if (data.count > 0) {
                            badge.textContent = data.count > 99 ? '99+' : data.count;
                            badge.style.display = 'inline';
                        } else {
                            badge.style.display = 'none';
                        }
                    });
                })
                .catch(err => console.error('Erreur polling notifs:', err));
        }
        
        // Poll toutes les 30 secondes
        setInterval(updateNotificationBadge, 30000);
        
        // Premier appel au chargement
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', updateNotificationBadge);
        } else {
            updateNotificationBadge();
        }
    })();
    </script>
    ";
}

// =====================================================
// FONCTIONS DE SÉCURITÉ
// =====================================================

/**
 * Génère un token CSRF
 */
function genererCsrfToken(): string {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * Vérifie un token CSRF
 */
function verifierCsrfToken(?string $token): bool {
    if (empty($token) || empty($_SESSION[CSRF_TOKEN_NAME])) {
        return false;
    }
    return hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

/**
 * Nettoie une entrée utilisateur
 */
function nettoyer(string $data): string {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Vérifie si la requête est AJAX
 */
function estAjax(): bool {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

// =====================================================
// FONCTIONS DE FORMATAGE
// =====================================================

/**
 * Formate un nombre avec séparateur de milliers
 */
function formatNombre(int|float $nombre, int $decimals = 0): string {
    return number_format($nombre, $decimals, ',', ' ');
}

/**
 * Formate un pourcentage
 */
function formatPourcentage(float $valeur, int $decimals = 1): string {
    return number_format($valeur, $decimals, ',', ' ') . ' %';
}

/**
 * Formate une date
 */
function formatDate(string $date, string $format = 'd/m/Y'): string {
    return date($format, strtotime($date));
}

/**
 * Formate une date avec heure
 */
function formatDateTime(string $datetime): string {
    return date('d/m/Y à H:i', strtotime($datetime));
}

// =====================================================
// FONCTIONS DE CALCUL STATISTIQUE
// =====================================================

/**
 * Calcule un pourcentage avec gestion de division par zéro
 */
function calculerPourcentage(int $partie, int $total, int $decimals = 1): float {
    if ($total === 0) return 0.0;
    return round(($partie / $total) * 100, $decimals);
}

/**
 * Calcule les statistiques d'une enquête
 */
function calculerStatistiquesEnquete(array $enquete): array {
    $effectif = $enquete['effectif_enquete'];
    if ($effectif === 0) return [];
    
    return [
        // Tabac
        'tabac_experimente_pct' => calculerPourcentage($enquete['tabac_experimente_nb'], $effectif),
        'tabac_fumeur_actif_pct' => calculerPourcentage($enquete['tabac_fumeur_actif_nb'], $effectif),
        'tabac_fumeur_occasionnel_pct' => calculerPourcentage($enquete['tabac_fumeur_occasionnel_nb'], $effectif),
        'tabac_fumeur_regulier_pct' => calculerPourcentage($enquete['tabac_fumeur_regulier_nb'], $effectif),
        
        // Chicha
        'chicha_experimente_pct' => calculerPourcentage($enquete['chicha_experimente_nb'], $effectif),
        'chicha_fumeur_actif_pct' => calculerPourcentage($enquete['chicha_fumeur_actif_nb'], $effectif),
        
        // Puff
        'puff_experimente_pct' => calculerPourcentage($enquete['puff_experimente_nb'], $effectif),
        'puff_fumeur_actif_pct' => calculerPourcentage($enquete['puff_fumeur_actif_nb'], $effectif),
        
        // Vape
        'vape_experimente_pct' => calculerPourcentage($enquete['vape_experimente_nb'], $effectif),
        'vape_fumeur_actif_pct' => calculerPourcentage($enquete['vape_fumeur_actif_nb'], $effectif),
        
        // Kobolo
        'kobolo_experimente_pct' => calculerPourcentage($enquete['kobolo_experimente_nb'], $effectif),
        'kobolo_consommateur_actif_pct' => calculerPourcentage($enquete['kobolo_consommateur_actif_nb'], $effectif),
        
        // Cannabis
        'cannabis_experimente_pct' => calculerPourcentage($enquete['cannabis_experimente_nb'], $effectif),
        'cannabis_consommateur_actif_pct' => calculerPourcentage($enquete['cannabis_consommateur_actif_nb'], $effectif),
        
        // Tabagisme passif
        'tabagisme_passif_pct' => calculerPourcentage($enquete['tabagisme_passif_expose_nb'], $effectif),
        
        // Sevrage
        'sevrage_tente_pct' => calculerPourcentage($enquete['sevrage_tente_nb'], $effectif),
        'sevrage_souhaite_aide_pct' => calculerPourcentage($enquete['sevrage_souhaite_aide_nb'], $effectif),
        
        // Profil
        'garcons_pct' => calculerPourcentage($enquete['nb_garcons'], $effectif),
        'filles_pct' => calculerPourcentage($enquete['nb_filles'], $effectif),
        'taux_participation' => calculerPourcentage($enquete['effectif_enquete'], $enquete['effectif_total_population']),
    ];
}

// =====================================================
// FONCTIONS BASE DE DONNÉES
// =====================================================

/**
 * Récupère une campagne par ID
 */
function getCampagne(int $id): ?array {
    global $pdo;
    $stmt = $pdo->prepare("SELECT c.*, p.nom as province_nom 
                          FROM campagnes c 
                          JOIN provinces p ON c.province_id = p.id 
                          WHERE c.id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * Récupère un établissement par ID
 */
function getEtablissement(int $id): ?array {
    global $pdo;
    $stmt = $pdo->prepare("SELECT e.*, p.nom as province_nom, v.nom as ville_nom 
                          FROM etablissements e 
                          JOIN provinces p ON e.province_id = p.id 
                          JOIN villes v ON e.ville_id = v.id 
                          WHERE e.id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * Génère un numéro de PV unique
 */
function genererNumeroPV(int $enquete_id, string $province_code): string {
    global $pdo;
    $annee = date('Y');
    $stmt = $pdo->query("SELECT COUNT(*) as nb FROM proces_verbaux WHERE YEAR(date_generation) = $annee");
    $count = $stmt->fetch()['nb'] + 1;
    return sprintf("PV-%s-%s-%04d", $province_code, $annee, $count);
}

// =====================================================
// FONCTIONS DE LOGGING
// =====================================================

/**
 * Construit une chaîne de requête à partir des paramètres GET
 */
function buildQueryString(array $params): string {
    $query = [];
    foreach ($params as $param) {
        if (!empty($_GET[$param])) {
            $query[] = $param . '=' . urlencode($_GET[$param]);
        }
    }
    return !empty($query) ? '&' . implode('&', $query) : '';
}

/**
 * Enregistre une action dans les logs
 */
function logAction(string $action, ?int $entite_id = null, ?string $entite_type = null, ?array $details = null, ?int $utilisateur_id = null): void {
    global $pdo;

    $stmt = $pdo->prepare("INSERT INTO logs_actions (utilisateur_id, action, entite_type, entite_id, details, adresse_ip)
                          VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $utilisateur_id ?? getUtilisateurId(),
        $action,
        $entite_type,
        $entite_id,
        $details ? json_encode($details) : null,
        $_SERVER['REMOTE_ADDR'] ?? null
    ]);
}

// =====================================================
// FONCTIONS DE VERROUILLAGE DE COMPTE
// =====================================================

/**
 * Vérifie si un compte est verrouillé
 */
function estVerrouille(string $email): bool {
    $cle = 'lockout_' . md5($email);
    $tentatives = $_SESSION['login_attempts_' . md5($email)] ?? 0;
    
    if ($tentatives >= MAX_LOGIN_ATTEMPTS) {
        $derniere_tentative = $_SESSION['last_attempt_' . md5($email)] ?? 0;
        if (time() - $derniere_tentative < LOCKOUT_TIME) {
            return true;
        } else {
            // Réinitialiser après le temps de verrouillage
            $_SESSION['login_attempts_' . md5($email)] = 0;
        }
    }
    return false;
}

/**
 * Retourne le temps de verrouillage restant en secondes
 */
function tempsVerrouillage(string $email): int {
    $derniere_tentative = $_SESSION['last_attempt_' . md5($email)] ?? 0;
    $temps_ecoule = time() - $derniere_tentative;
    return max(0, LOCKOUT_TIME - $temps_ecoule);
}

/**
 * Incrémente le compteur de tentatives échouées
 */
function incrementerTentatives(string $email): void {
    $cle = 'login_attempts_' . md5($email);
    $_SESSION[$cle] = ($_SESSION[$cle] ?? 0) + 1;
    $_SESSION['last_attempt_' . md5($email)] = time();
}

/**
 * Réinitialise les tentatives de connexion (après succès)
 */
function reinitialiserTentatives(string $email): void {
    $_SESSION['login_attempts_' . md5($email)] = 0;
    unset($_SESSION['last_attempt_' . md5($email)]);
}

// =====================================================
// FONCTIONS DE PAGINATION
// =====================================================

/**
 * Crée une pagination
 */
/**
 * Calcule un pourcentage avec protection contre division par zéro
 */
function calculerPourcentageSimple(int|float $valeur, int|float $total, int $decimals = 1): float {
    return $total > 0 ? round($valeur / $total * 100, $decimals) : 0;
}

/**
 * Génère un code d'enquête unique
 * Format: ENQ-YYYY-NNNN (ex: ENQ-2026-0001)
 */
function genererCodeEnquete(PDO $pdo, int $annee): string {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM enquetes WHERE YEAR(date_enquete) = ?");
    $stmt->execute([$annee]);
    $count = (int)$stmt->fetchColumn() + 1;
    
    do {
        $code = sprintf('ENQ-%d-%04d', $annee, $count);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM enquetes WHERE code = ?");
        $stmt->execute([$code]);
        $exists = $stmt->fetchColumn() > 0;
        if ($exists) $count++;
    } while ($exists);
    
    return $code;
}

function paginer(int $page_actuelle, int $total_items, int $items_per_page = ITEMS_PER_PAGE): array {
    $total_pages = ceil($total_items / $items_per_page);
    $page_actuelle = max(1, min($page_actuelle, $total_pages));
    $offset = ($page_actuelle - 1) * $items_per_page;
    
    return [
        'page' => $page_actuelle,
        'total_pages' => $total_pages,
        'total_items' => $total_items,
        'items_per_page' => $items_per_page,
        'offset' => $offset,
        'has_prev' => $page_actuelle > 1,
        'has_next' => $page_actuelle < $total_pages
    ];
}

/**
 * Détecte et corrige automatiquement un métier, puis le classifie
 * Catégories: rien, libéral, salarie_public, salarie_prive
 */
function detecterEtClasserMetier(?string $metier): array {
    if (empty($metier) || in_array(strtolower(trim($metier)), ['sans emploi', 'chomeur', 'chômeur', 'sans travail', 'aucun', 'rien', 'n/a', '-'])) {
        return ['metier' => null, 'categorie' => 'rien'];
    }
    
    $metier = trim($metier);
    $metier_lower = strtolower($metier);
    
    // Corrections orthographiques courantes
    $corrections = [
        'fonctionnaire' => 'Fonctionnaire',
        'professeur' => 'Professeur',
        'enseignant' => 'Enseignant',
        'medecin' => 'Médecin',
        'infirmier' => 'Infirmier',
        'infirmiere' => 'Infirmière',
        'avocat' => 'Avocat',
        'commercant' => 'Commerçant',
        'commercante' => 'Commerçante',
        'agriculteur' => 'Agriculteur',
        'artisan' => 'Artisan',
        'entrepreneur' => 'Entrepreneur',
        'retraité' => 'Retraité',
        'retraitee' => 'Retraitée',
        'eleve' => 'Élève',
        'etudiant' => 'Étudiant',
        'etudiante' => 'Étudiante',
        'ménagère' => 'Ménagère',
        'menagere' => 'Ménagère',
        'au foyer' => 'Ménagère',
    ];
    
    // Appliquer les corrections
    $metier_corrected = $metier;
    foreach ($corrections as $wrong => $correct) {
        if ($metier_lower === $wrong || str_contains($metier_lower, $wrong)) {
            $metier_corrected = $correct;
            $metier_lower = strtolower($correct);
            break;
        }
    }
    
    // Classification en 4 catégories
    $categorie = 'salarie_prive'; // Par défaut
    
    // Libéral
    $liberal = ['médecin', 'avocat', 'pharmacien', 'dentiste', 'vétérinaire', 'notaire', 'expert-comptable', 'architecte'];
    foreach ($liberal as $prof) {
        if (str_contains($metier_lower, $prof)) {
            $categorie = 'liberal';
            break;
        }
    }
    
    // Salarié public
    $public = ['fonctionnaire', 'professeur', 'enseignant', 'infirmier', 'infirmière', 'police', 'gendarmerie', 'armée', 'militaire', 'administration', 'ministère', 'mairie', 'hôpital public', 'santé publique'];
    foreach ($public as $prof) {
        if (str_contains($metier_lower, $prof)) {
            $categorie = 'salarie_public';
            break;
        }
    }
    
    // Salarié privé (déjà par défaut, mais vérifier certains cas)
    $prive = ['entreprise', 'société', 'banque', 'assurance', 'usine', 'usin', 'industrie', 'commerçant', 'commercante', 'boutique', 'magasin', 'restaurant', 'hôtel'];
    foreach ($prive as $prof) {
        if (str_contains($metier_lower, $prof)) {
            $categorie = 'salarie_prive';
            break;
        }
    }
    
    return ['metier' => $metier_corrected, 'categorie' => $categorie];
}
