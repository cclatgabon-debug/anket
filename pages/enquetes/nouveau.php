<?php
/**
 * Formulaire Dynamique - Moteur de rendu
 * Affiche n'importe quel formulaire créé dans l'admin
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';

// Récupérer le code du formulaire demandé
$formulaireCode = $_GET['form'] ?? 'tabac';
$action = $_GET['action'] ?? 'create';
$edit_id = (int)($_GET['id'] ?? 0);

// Charger le formulaire
$stmt = $pdo->prepare("SELECT * FROM formulaires WHERE code = ? AND est_actif = 1");
$stmt->execute([$formulaireCode]);
$formulaire = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$formulaire) {
    setFlashMessage("Formulaire introuvable ou inactif.", 'danger');
    rediriger('dashboard.php');
}

// Charger les sections et champs
$stmt = $pdo->prepare("SELECT * FROM formulaire_sections WHERE formulaire_id = ? AND est_actif = 1 ORDER BY ordre");
$stmt->execute([$formulaire['id']]);
$sections = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($sections as &$section) {
    $stmt = $pdo->prepare("SELECT * FROM formulaire_champs WHERE section_id = ? AND est_actif = 1 ORDER BY ordre");
    $stmt->execute([$section['id']]);
    $section['champs'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
unset($section);

// Si édition, charger les réponses existantes
$reponses = [];
$metadata = [];
if ($action === 'edit' && $edit_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM formulaire_reponses WHERE id = ? AND formulaire_id = ?");
    $stmt->execute([$edit_id, $formulaire['id']]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        $reponses = json_decode($existing['reponses'] ?? '{}', true);
        $metadata = json_decode($existing['metadata'] ?? '{}', true);
    }
}

// Traitement du formulaire soumis
$erreurs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérifier CSRF
    if (!verifierCsrfToken($_POST['csrf_token'] ?? '')) {
        $erreurs[] = "Session expirée. Veuillez réessayer.";
    } else {
        // Collecter les réponses
        $nouvellesReponses = [];
        $nouveauMetadata = [];
        
        foreach ($sections as $section) {
            foreach ($section['champs'] as $champ) {
                $code = $champ['code'];
                $valeur = $_POST[$code] ?? null;
                
                // Traitement selon le type
                switch ($champ['type']) {
                    case 'checkbox':
                        // Plusieurs valeurs possibles
                        $valeurs = is_array($_POST[$code] ?? []) ? $_POST[$code] : [];
                        $nouvellesReponses[$code] = $valeurs;
                        break;
                        
                    case 'nombre':
                        $nouvellesReponses[$code] = $valeur !== null && $valeur !== '' ? (int)$valeur : null;
                        break;
                        
                    case 'binaire':
                        // Convertir en boolean
                        $nouvellesReponses[$code] = $valeur === 'oui' ? 1 : ($valeur === 'non' ? 0 : null);
                        break;
                        
                    default:
                        $nouvellesReponses[$code] = $valeur;
                }
                
                // Validation des champs obligatoires
                if ($champ['est_obligatoire'] && ($valeur === null || $valeur === '' || (is_array($valeur) && empty($valeur)))) {
                    $erreurs[] = "Le champ \"" . $champ['libelle'] . "\" est obligatoire.";
                }
            }
        }
        
        // Métadonnées
        $nouveauMetadata = [
            'sexe' => $_POST['meta_sexe'] ?? null,
            'age' => (int)($_POST['meta_age'] ?? 0),
            'niveau' => $_POST['meta_niveau'] ?? null,
            'statut' => $_POST['meta_statut'] ?? null,
            'foyer' => $_POST['meta_foyer'] ?? null,
            'quartier' => $_POST['meta_quartier'] ?? null,
            'prof_pere' => $_POST['meta_prof_pere'] ?? null,
            'prof_mere' => $_POST['meta_prof_mere'] ?? null
        ];
        
        if (empty($erreurs)) {
            try {
                if ($action === 'edit' && $edit_id > 0) {
                    // Mise à jour
                    $stmt = $pdo->prepare("UPDATE formulaire_reponses SET reponses = ?, metadata = ?, date_modification = NOW() WHERE id = ?");
                    $stmt->execute([json_encode($nouvellesReponses), json_encode($nouveauMetadata), $edit_id]);
                    
                    $soumissionId = $edit_id;
                    $numero = $_POST['numero_questionnaire'] ?? '';
                    
                    // Rediriger vers page de succès
                    rediriger("pages/enquetes/succes.php?form=$formulaireCode&action=edit&id=$soumissionId&numero=" . urlencode($numero));
                } else {
                    // Création avec numéro auto
                    $annee = date('Y');
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM formulaire_reponses WHERE formulaire_id = ? AND YEAR(date_saisie) = ?");
                    $stmt->execute([$formulaire['id'], $annee]);
                    $count = (int)$stmt->fetchColumn() + 1;
                    $numero = sprintf('%s%07d', substr(strtoupper($formulaire['code']), 0, 3), $count);
                    
                    $stmt = $pdo->prepare("INSERT INTO formulaire_reponses 
                        (formulaire_id, numero_questionnaire, campagne_id, etablissement_id, ville_id, agent_id, reponses, metadata, date_saisie) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                    
                    $stmt->execute([
                        $formulaire['id'],
                        $numero,
                        $_POST['campagne_id'] ?? null,
                        $_POST['campagne_etablissement_id'] ?? null,
                        $_POST['ville_id'] ?? null,
                        getUtilisateurId(),
                        json_encode($nouvellesReponses),
                        json_encode($nouveauMetadata)
                    ]);
                    
                    $soumissionId = $pdo->lastInsertId();
                    
                    // Rediriger vers page de succès
                    rediriger("pages/enquetes/succes.php?form=$formulaireCode&action=create&id=$soumissionId&numero=" . urlencode($numero));
                }
                
            } catch (PDOException $e) {
                $erreurs[] = "Erreur lors de l'enregistrement: " . $e->getMessage();
            }
        }
    }
}

// Chargement des campagnes
$userProvinceId = $_SESSION['province_id'] ?? null;
$role = $_SESSION['role'] ?? '';

if ($role === 'admin_national') {
    $stmt = $pdo->prepare("SELECT c.*, p.nom as province_nom 
                          FROM campagnes c 
                          LEFT JOIN provinces p ON c.province_id = p.id 
                          WHERE c.type = 'tabagisme' AND c.statut = 'active' 
                          ORDER BY c.date_debut DESC");
    $stmt->execute();
} else {
    $stmt = $pdo->prepare("SELECT c.*, p.nom as province_nom 
                          FROM campagnes c 
                          LEFT JOIN provinces p ON c.province_id = p.id 
                          WHERE c.type = 'tabagisme' AND c.statut = 'active' 
                          AND (c.province_id = ? OR c.province_id IS NULL)
                          ORDER BY c.date_debut DESC");
    $stmt->execute([$userProvinceId]);
}
$campagnes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fonction helper pour rendre un champ
function renderChamp($champ, $valeur = null) {
    $code = htmlspecialchars($champ['code']);
    $libelle = htmlspecialchars($champ['libelle']);
    $obligatoire = $champ['est_obligatoire'] ? 'required' : '';
    $aide = $champ['aide_texte'] ? '<div class="form-text">' . htmlspecialchars($champ['aide_texte']) . '</div>' : '';
    
    $html = '<div class="mb-3">';
    $html .= '<label class="form-label">' . $libelle;
    if ($champ['est_obligatoire']) {
        $html .= ' <span class="text-danger">*</span>';
    }
    $html .= '</label>';
    
    // Préparer les options si nécessaire
    $options = [];
    if (!empty($champ['options'])) {
        $opts = is_string($champ['options']) ? json_decode($champ['options'], true) : $champ['options'];
        if (is_array($opts)) {
            foreach ($opts as $opt) {
                if (is_array($opt)) {
                    $options[$opt['value'] ?? $opt['valeur'] ?? ''] = $opt['label'] ?? $opt['libelle'] ?? '';
                }
            }
        }
    }
    
    switch ($champ['type']) {
        case 'binaire':
            $ouiChecked = ($valeur === 'oui' || $valeur === 1 || $valeur === '1') ? 'checked' : '';
            $nonChecked = ($valeur === 'non' || $valeur === 0 || $valeur === '0') ? 'checked' : '';
            
            $html .= '<div class="d-flex gap-3">';
            $html .= '<div class="form-check">';
            $html .= '<input class="form-check-input" type="radio" name="' . $code . '" id="' . $code . '_oui" value="oui" ' . $obligatoire . ' ' . $ouiChecked . '>';
            $html .= '<label class="form-check-label" for="' . $code . '_oui"><strong>OUI</strong></label>';
            $html .= '</div>';
            $html .= '<div class="form-check">';
            $html .= '<input class="form-check-input" type="radio" name="' . $code . '" id="' . $code . '_non" value="non" ' . $obligatoire . ' ' . $nonChecked . '>';
            $html .= '<label class="form-check-label" for="' . $code . '_non"><strong>NON</strong></label>';
            $html .= '</div>';
            $html .= '</div>';
            break;
            
        case 'choix':
            $html .= '<select name="' . $code . '" class="form-select" ' . $obligatoire . '>';
            $html .= '<option value="">-- Choisir --</option>';
            foreach ($options as $val => $label) {
                $selected = ($valeur == $val) ? 'selected' : '';
                $html .= '<option value="' . htmlspecialchars($val) . '" ' . $selected . '>' . htmlspecialchars($label) . '</option>';
            }
            $html .= '</select>';
            break;
            
        case 'checkbox':
            $valeurs = is_array($valeur) ? $valeur : [];
            $html .= '<div class="row g-2">';
            foreach ($options as $val => $label) {
                $checked = in_array($val, $valeurs) ? 'checked' : '';
                $html .= '<div class="col-md-4 col-6">';
                $html .= '<div class="form-check">';
                $html .= '<input class="form-check-input" type="checkbox" name="' . $code . '[]" id="' . $code . '_' . $val . '" value="' . htmlspecialchars($val) . '" ' . $checked . '>';
                $html .= '<label class="form-check-label" for="' . $code . '_' . $val . '">' . htmlspecialchars($label) . '</label>';
                $html .= '</div>';
                $html .= '</div>';
            }
            $html .= '</div>';
            break;
            
        case 'nombre':
            $placeholder = $champ['placeholder'] ? 'placeholder="' . htmlspecialchars($champ['placeholder']) . '"' : '';
            $html .= '<input type="number" name="' . $code . '" class="form-control" ' . $placeholder . ' value="' . htmlspecialchars($valeur ?? '') . '" ' . $obligatoire . '>';
            break;
            
        case 'date':
            $html .= '<input type="date" name="' . $code . '" class="form-control" value="' . htmlspecialchars($valeur ?? '') . '" ' . $obligatoire . '>';
            break;
            
        case 'email':
            $placeholder = $champ['placeholder'] ? 'placeholder="' . htmlspecialchars($champ['placeholder']) . '"' : '';
            $html .= '<input type="email" name="' . $code . '" class="form-control" ' . $placeholder . ' value="' . htmlspecialchars($valeur ?? '') . '" ' . $obligatoire . '>';
            break;
            
        default: // texte et autres
            $placeholder = $champ['placeholder'] ? 'placeholder="' . htmlspecialchars($champ['placeholder']) . '"' : '';
            $html .= '<input type="text" name="' . $code . '" class="form-control" ' . $placeholder . ' value="' . htmlspecialchars($valeur ?? '') . '" ' . $obligatoire . '>';
    }
    
    $html .= $aide;
    $html .= '</div>';
    
    return $html;
}

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $formulaire['nom'] ?> - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
    <style>
        .questionnaire-container { max-width: 900px; margin: 0 auto; }
        .section-card { border-left: 4px solid var(--bs-primary); }
        .sticky-progress { position: fixed; top: 70px; right: 20px; background: white; padding: 1rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.15); z-index: 1000; width: 200px; }
        @media (max-width: 768px) {
            .sticky-progress { position: relative; top: 0; right: 0; width: 100%; margin-bottom: 1rem; }
        }
    </style>
</head>
<body>
    <?php 
    // Sidebar conditionnelle selon le rôle
    if (!aRole('agent_recenseur')) {
        include __DIR__ . '/../../includes/sidebar.php';
    }
    ?>

    <div class="main-content <?= aRole('agent_recenseur') ? 'w-100' : '' ?>">
        <div class="container-fluid py-4 questionnaire-container">
            <!-- En-tête -->
            <div class="d-flex justify-content-between align-items-start mb-4">
                <div>
                    <h2><i class="bi bi-clipboard-check text-primary"></i> <?= nettoyer($formulaire['nom']) ?></h2>
                    <p class="text-muted"><?= nettoyer($formulaire['description'] ?? 'Veuillez répondre à toutes les questions') ?></p>
                </div>
                <div class="sticky-progress">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-bold">Progression</span>
                        <span class="small" id="answeredCount">0/<?= array_sum(array_map(fn($s) => count($s['champs']), $sections)) ?></span>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar bg-success" id="progressBar" style="width: 0%"></div>
                    </div>
                </div>
            </div>

            <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
                <?= $flash['text'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if (!empty($erreurs)): ?>
            <div class="alert alert-danger">
                <h6><i class="bi bi-exclamation-triangle"></i> Erreurs de validation</h6>
                <ul class="mb-0">
                    <?php foreach ($erreurs as $err): ?>
                    <li><?= $err ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <!-- Formulaire -->
            <form method="POST" id="dynamicForm" class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                <!-- Campagne / Établissement -->
                <div class="card mb-4 border-warning">
                    <div class="card-header bg-warning text-dark">
                        <strong><i class="bi bi-building"></i> Campagne et Établissement</strong>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small">Campagne *</label>
                                <select name="campagne_id" id="campagne_id" class="form-select" required>
                                    <option value="">Choisir...</option>
                                    <?php foreach ($campagnes as $c): ?>
                                    <option value="<?= $c['id'] ?>" <?= ($metadata['campagne_id'] ?? '') == $c['id'] ? 'selected' : '' ?>>
                                        <?= nettoyer($c['titre']) ?> (<?= nettoyer($c['province_nom'] ?? 'National') ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small">Ville *</label>
                                <select name="ville_id" id="ville_id" class="form-select" required disabled>
                                    <option value="">Choisir d'abord une campagne</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small">Établissement *</label>
                                <select name="campagne_etablissement_id" id="etablissement_id" class="form-select" required disabled>
                                    <option value="">Choisir d'abord une ville</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section: Identification -->
                <div class="card mb-4 border-dark">
                    <div class="card-header bg-dark text-white">
                        <strong><i class="bi bi-person-vcard"></i> Identification</strong>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label small">Niveau scolaire *</label>
                                <select name="meta_niveau" class="form-select" required>
                                    <option value="">--</option>
                                    <?php foreach (['6eme'=>'6ème','5eme'=>'5ème','4eme'=>'4ème','3eme'=>'3ème','2nde'=>'2nde','1ere'=>'1ère','Tle'=>'Terminale'] as $v=>$l): ?>
                                    <option value="<?= $v ?>" <?= ($metadata['niveau'] ?? '') === $v ? 'selected' : '' ?>><?= $l ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small">Âge *</label>
                                <input type="number" name="meta_age" class="form-control" min="10" max="25" required 
                                       value="<?= $metadata['age'] ?? '' ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small">Sexe *</label>
                                <div class="d-flex gap-2">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="meta_sexe" id="meta_sexe_M" value="M" required 
                                               <?= ($metadata['sexe'] ?? '') === 'M' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="meta_sexe_M">M</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="meta_sexe" id="meta_sexe_F" value="F" required
                                               <?= ($metadata['sexe'] ?? '') === 'F' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="meta_sexe_F">F</label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small">Statut *</label>
                                <select name="meta_statut" class="form-select" required>
                                    <option value="">...</option>
                                    <option value="nouveau" <?= ($metadata['statut'] ?? '') === 'nouveau' ? 'selected' : '' ?>>Nouveau</option>
                                    <option value="redoublant" <?= ($metadata['statut'] ?? '') === 'redoublant' ? 'selected' : '' ?>>Redoublant</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small">Foyer *</label>
                                <select name="meta_foyer" class="form-select" required>
                                    <option value="">...</option>
                                    <option value="papa_maman" <?= ($metadata['foyer'] ?? '') === 'papa_maman' ? 'selected' : '' ?>>Papa + Maman</option>
                                    <option value="papa" <?= ($metadata['foyer'] ?? '') === 'papa' ? 'selected' : '' ?>>Papa seul</option>
                                    <option value="maman" <?= ($metadata['foyer'] ?? '') === 'maman' ? 'selected' : '' ?>>Maman seule</option>
                                    <option value="tuteur" <?= ($metadata['foyer'] ?? '') === 'tuteur' ? 'selected' : '' ?>>Tuteur</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small">Profession du père</label>
                                <input type="text" name="meta_prof_pere" class="form-control" placeholder="Ex: Fonctionnaire"
                                       value="<?= $metadata['prof_pere'] ?? '' ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small">Profession de la mère</label>
                                <input type="text" name="meta_prof_mere" class="form-control" placeholder="Ex: Commerçante"
                                       value="<?= $metadata['prof_mere'] ?? '' ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small">Quartier</label>
                                <input type="text" name="meta_quartier" class="form-control" placeholder="Ex: Centre-ville"
                                       value="<?= $metadata['quartier'] ?? '' ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sections dynamiques -->
                <?php foreach ($sections as $index => $section): ?>
                <div class="card mb-4 section-card border-<?= $section['couleur'] ?? 'primary' ?>">
                    <div class="card-header bg-<?= $section['couleur'] ?? 'primary' ?> text-white d-flex justify-content-between align-items-center" 
                         data-bs-toggle="collapse" data-bs-target="#collapse<?= $index ?>" style="cursor: pointer;">
                        <strong><?= nettoyer($section['titre']) ?></strong>
                        <i class="bi bi-chevron-down"></i>
                    </div>
                    <div class="collapse show" id="collapse<?= $index ?>">
                        <div class="card-body">
                            <?php if ($section['description']): ?>
                            <p class="text-muted small"><?= nettoyer($section['description']) ?></p>
                            <?php endif; ?>
                            
                            <?php foreach ($section['champs'] as $champ): ?>
                                <?= renderChamp($champ, $reponses[$champ['code']] ?? null) ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>

                <!-- Boutons -->
                <div class="d-flex gap-2 justify-content-between mb-4">
                    <a href="mes-soumissions.php?form=<?= $formulaireCode ?>" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Mes soumissions
                    </a>
                    <div class="d-flex gap-2">
                        <button type="submit" name="action" value="save" class="btn btn-success">
                            <i class="bi bi-check-lg"></i> <?= $action === 'edit' ? 'Modifier' : 'Enregistrer' ?>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= APP_URL ?>/assets/js/formulaire-loader.js"></script>
    <script>
    // ID utilisateur pour la persistance localStorage
    window.currentUserId = <?= getUtilisateurId() ?? 'null' ?>;
    
    // Mise à jour de la barre de progression
    function updateProgress() {
        const radioGroups = new Set();
        document.querySelectorAll('input[type="radio"][required], select[required], input[type="number"][required]').forEach(el => {
            if (el.name) radioGroups.add(el.name);
        });
        
        const total = radioGroups.size;
        
        let answered = 0;
        radioGroups.forEach(name => {
            const els = document.querySelectorAll('[name="' + name + '"]');
            let isAnswered = false;
            els.forEach(el => {
                if ((el.type === 'radio' && el.checked) || 
                    (el.tagName === 'SELECT' && el.value) ||
                    (el.type === 'number' && el.value)) {
                    isAnswered = true;
                }
            });
            if (isAnswered) answered++;
        });
        
        const pct = total > 0 ? (answered / total) * 100 : 0;
        document.getElementById('progressBar').style.width = pct + '%';
        document.getElementById('answeredCount').textContent = answered + '/' + total;
    }

    // Écouter tous les changements
    document.querySelectorAll('input, select').forEach(el => {
        el.addEventListener('change', updateProgress);
        el.addEventListener('input', updateProgress);
    });

    // Initialisation
    document.addEventListener('DOMContentLoaded', function() {
        updateProgress();
        
        // Chargement dynamique des villes/établissements
        initDynamicLoading();
    });
    </script>
</body>
</html>
