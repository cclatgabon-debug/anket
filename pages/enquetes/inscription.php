<?php
/**
 * Inscription publique — Recenseur / Agent de saisie
 * Permet à un nouvel agent de créer un compte et d'être redirigé vers l'espace saisie
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';

$erreurs = [];
$succes = false;
$csrf_token = genererCsrfToken();

// Campagnes actives pour affichage
$stmt = $pdo->query("SELECT id, titre, type_enquete FROM campagnes WHERE statut IN ('active','preparation') ORDER BY periode_debut DESC");
$campagnes_actives = $stmt->fetchAll();

// Provinces
$provinces = $pdo->query("SELECT id, nom FROM provinces ORDER BY nom")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifierCsrfToken($_POST['csrf_token'] ?? '')) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez rafraîchir la page.';
    } else {
        $nom     = trim($_POST['nom'] ?? '');
        $prenom  = trim($_POST['prenom'] ?? '');
        $email   = trim($_POST['email'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $province_id = (int)($_POST['province_id'] ?? 0);
        $mdp     = $_POST['mot_de_passe'] ?? '';
        $mdp2    = $_POST['mot_de_passe_confirm'] ?? '';
        $type_saisie = $_POST['type_saisie'] ?? 'tabac';

        if (empty($nom))     $erreurs[] = 'Le nom est obligatoire.';
        if (empty($prenom))  $erreurs[] = 'Le prénom est obligatoire.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erreurs[] = 'Adresse email invalide.';
        if (strlen($mdp) < 6) $erreurs[] = 'Le mot de passe doit contenir au moins 6 caractères.';
        if ($mdp !== $mdp2)   $erreurs[] = 'Les mots de passe ne correspondent pas.';

        if (empty($erreurs)) {
            // Vérifier email unique
            $exists = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
            $exists->execute([$email]);
            if ($exists->fetch()) {
                $erreurs[] = 'Cette adresse email est déjà utilisée.';
            } else {
                $role_id = 4; // agent_recenseur
                $hash = password_hash($mdp, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("INSERT INTO utilisateurs (email, mot_de_passe, nom, prenom, telephone, role_id, province_id, actif)
                                      VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
                $stmt->execute([$email, $hash, $nom, $prenom, $telephone, $role_id, $province_id ?: null]);
                $uid = (int)$pdo->lastInsertId();

                // Connexion automatique
                session_regenerate_id(true);
                $_SESSION['utilisateur_id'] = $uid;
                $_SESSION['email'] = $email;
                $_SESSION['nom'] = $nom;
                $_SESSION['prenom'] = $prenom;
                $_SESSION['role'] = 'agent_recenseur';
                $_SESSION['province_id'] = $province_id ?: null;

                logAction('inscription', $uid, 'utilisateur', ['type_saisie' => $type_saisie], $uid);

                // Redirection selon le type de saisie choisi
                if ($type_saisie === 'hygiene') {
                    rediriger('pages/enquetes/questionnaire-hygiene.php', 'Bienvenue ! Vous pouvez maintenant saisir des questionnaires Hygiène Menstruelle.', 'success');
                } else {
                    rediriger('pages/agent/accueil.php', 'Bienvenue ! Vous pouvez maintenant saisir des questionnaires Tabac.', 'success');
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription Recenseur — <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .register-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 40px;
            width: 100%;
            max-width: 520px;
        }
        .logo { text-align: center; margin-bottom: 25px; }
        .logo h1 { color: #667eea; font-weight: 700; }
        .form-floating > .form-control:focus ~ label,
        .form-floating > .form-control:not(:placeholder-shown) ~ label { color: #667eea; }
        .btn-register {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none; color: #fff; font-weight: 600;
            padding: 12px; border-radius: 10px;
        }
        .btn-register:hover { opacity: .9; color:#fff; }
        .type-toggle .btn-check:checked + .btn { background: #667eea; color: #fff; border-color: #667eea; }
        .type-toggle .btn { border-color: #dee2e6; color: #6c757d; }
    </style>
</head>
<body>
    <div class="register-card">
        <div class="logo">
            <h1><i class="bi bi-clipboard-data"></i> <?= APP_NAME ?></h1>
            <p class="text-muted mb-0">Inscription recenseur</p>
        </div>

        <?php if (!empty($erreurs)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($erreurs as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

            <div class="row g-2 mb-3">
                <div class="col-md-6 form-floating">
                    <input type="text" class="form-control" id="nom" name="nom" placeholder="Nom" required>
                    <label for="nom">Nom</label>
                </div>
                <div class="col-md-6 form-floating">
                    <input type="text" class="form-control" id="prenom" name="prenom" placeholder="Prénom" required>
                    <label for="prenom">Prénom</label>
                </div>
            </div>

            <div class="form-floating mb-3">
                <input type="email" class="form-control" id="email" name="email" placeholder="email@exemple.ga" required>
                <label for="email">Adresse email</label>
            </div>

            <div class="form-floating mb-3">
                <input type="tel" class="form-control" id="telephone" name="telephone" placeholder="+241 XX XX XX XX">
                <label for="telephone">Téléphone</label>
            </div>

            <div class="form-floating mb-3">
                <select class="form-select" id="province_id" name="province_id">
                    <option value="">-- Province (facultatif) --</option>
                    <?php foreach ($provinces as $p): ?>
                    <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
                <label for="province_id">Province d'affectation</label>
            </div>

            <div class="mb-3">
                <label class="form-label small text-muted">Type de saisie principal</label>
                <div class="type-toggle btn-group w-100" role="group">
                    <input type="radio" class="btn-check" name="type_saisie" id="type_tabac" value="tabac" checked>
                    <label class="btn btn-outline-secondary" for="type_tabac"><i class="bi bi-lungs"></i> Tabac & Substances</label>
                    <input type="radio" class="btn-check" name="type_saisie" id="type_hm" value="hygiene">
                    <label class="btn btn-outline-secondary" for="type_hm"><i class="bi bi-heart-pulse"></i> Hygiène Menstruelle</label>
                </div>
            </div>

            <div class="form-floating mb-3">
                <input type="password" class="form-control" id="mot_de_passe" name="mot_de_passe" placeholder="Mot de passe" minlength="6" required>
                <label for="mot_de_passe">Mot de passe (min. 6 caractères)</label>
            </div>
            <div class="form-floating mb-4">
                <input type="password" class="form-control" id="mot_de_passe_confirm" name="mot_de_passe_confirm" placeholder="Confirmation" required>
                <label for="mot_de_passe_confirm">Confirmer le mot de passe</label>
            </div>

            <button type="submit" class="btn btn-register w-100">
                <i class="bi bi-person-plus me-2"></i>Créer mon compte
            </button>
        </form>

        <hr class="my-4">
        <div class="text-center">
            <p class="mb-2 small text-muted">Vous avez déjà un compte ?</p>
            <a href="<?= url('index.php') ?>" class="btn btn-outline-secondary w-100">
                <i class="bi bi-box-arrow-in-right me-1"></i>Se connecter
            </a>
        </div>

        <?php if (!empty($campagnes_actives)): ?>
        <div class="mt-4 pt-3 border-top">
            <p class="small text-muted mb-2"><i class="bi bi-info-circle me-1"></i>Campagnes actives :</p>
            <?php foreach ($campagnes_actives as $c): ?>
            <span class="badge bg-<?= $c['type_enquete']==='hygiene_menstruelle' ? 'danger' : 'primary' ?> bg-opacity-10 text-<?= $c['type_enquete']==='hygiene_menstruelle' ? 'danger' : 'primary' ?> me-1">
                <?= htmlspecialchars($c['titre']) ?>
            </span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
