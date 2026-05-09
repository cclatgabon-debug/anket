<?php
/**
 * Éditeur de Formulaire Dynamique
 * Création et modification des formulaires
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';

// Vérification des droits
if (!aRoleParmi(['admin_national', 'coordinateur_provincial'])) {
    rediriger('dashboard.php');
}

$formulaireId = $_GET['id'] ?? null;
$formulaire = null;
$sections = [];
$modeles = [];

// Chargement des modèles de champs
$stmt = $pdo->query("SELECT * FROM champ_modeles WHERE est_actif = 1 ORDER BY categorie, code");
$modeles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Grouper les modèles par catégorie
$modelesParCategorie = [];
foreach ($modeles as $m) {
    $modelesParCategorie[$m['categorie']][] = $m;
}

// Si édition d'un formulaire existant
if ($formulaireId) {
    $stmt = $pdo->prepare("SELECT * FROM formulaires WHERE id = ?");
    $stmt->execute([$formulaireId]);
    $formulaire = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($formulaire) {
        // Charger les sections
        $stmt = $pdo->prepare("SELECT * FROM formulaire_sections WHERE formulaire_id = ? ORDER BY ordre");
        $stmt->execute([$formulaireId]);
        $sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Charger les champs de chaque section
        foreach ($sections as &$section) {
            $stmt = $pdo->prepare("SELECT * FROM formulaire_champs WHERE section_id = ? AND est_actif = 1 ORDER BY ordre");
            $stmt->execute([$section['id']]);
            $section['champs'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
}

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $formulaire ? 'Modifier' : 'Créer' ?> un Formulaire - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
    <style>
        .section-card { border-left: 4px solid var(--bs-primary); }
        .champ-item { cursor: grab; transition: all 0.2s; }
        .champ-item:hover { background: #f8f9fa; }
        .champ-item.dragging { opacity: 0.5; }
        .modele-btn { cursor: pointer; transition: all 0.2s; }
        .modele-btn:hover { background: #e9ecef; transform: translateX(5px); }
        .preview-panel { max-height: calc(100vh - 200px); overflow-y: auto; }
        .type-badge { font-size: 0.7rem; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="container-fluid py-4">
            <!-- En-tête -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2>
                        <i class="bi bi-<?= $formulaire ? 'pencil-square' : 'plus-circle' ?> text-primary"></i>
                        <?= $formulaire ? 'Modifier' : 'Créer' ?> un Formulaire
                    </h2>
                    <p class="text-muted mb-0">
                        <?= $formulaire ? 'Modification de "' . nettoyer($formulaire['nom']) . '"' : 'Configurez votre nouveau formulaire' ?>
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <a href="formulaires.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Retour
                    </a>
                    <button type="button" class="btn btn-success" onclick="sauvegarderFormulaire()">
                        <i class="bi bi-check-lg"></i> Sauvegarder
                    </button>
                </div>
            </div>

            <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show">
                <?= $flash['text'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <div class="row">
                <!-- Colonne de gauche : Configuration -->
                <div class="col-lg-3">
                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-header bg-white">
                            <h6 class="mb-0"><i class="bi bi-gear"></i> Configuration</h6>
                        </div>
                        <div class="card-body">
                            <form id="configForm">
                                <div class="mb-3">
                                    <label class="form-label small">Code unique *</label>
                                    <input type="text" name="code" class="form-control form-control-sm" 
                                           value="<?= $formulaire['code'] ?? '' ?>" 
                                           placeholder="ex: tabac_2024" required
                                           <?= $formulaire ? 'readonly' : '' ?>>
                                    <div class="form-text">Identifiant unique du formulaire</div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small">Nom du formulaire *</label>
                                    <input type="text" name="nom" class="form-control form-control-sm" 
                                           value="<?= $formulaire['nom'] ?? '' ?>" 
                                           placeholder="ex: Enquête Tabagisme" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small">Description</label>
                                    <textarea name="description" class="form-control form-control-sm" rows="3" 
                                              placeholder="Description du formulaire..."><?= $formulaire['description'] ?? '' ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small">Type</label>
                                    <select name="type" class="form-select form-select-sm">
                                        <option value="enquete" <?= ($formulaire['type'] ?? '') === 'enquete' ? 'selected' : '' ?>>Enquête</option>
                                        <option value="audit" <?= ($formulaire['type'] ?? '') === 'audit' ? 'selected' : '' ?>>Audit</option>
                                        <option value="evaluation" <?= ($formulaire['type'] ?? '') === 'evaluation' ? 'selected' : '' ?>>Évaluation</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small">Catégorie</label>
                                    <select name="categorie" class="form-select form-select-sm">
                                        <option value="">-- Choisir --</option>
                                        <option value="sante" <?= ($formulaire['categorie'] ?? '') === 'sante' ? 'selected' : '' ?>>Santé</option>
                                        <option value="education" <?= ($formulaire['categorie'] ?? '') === 'education' ? 'selected' : '' ?>>Éducation</option>
                                        <option value="environnement" <?= ($formulaire['categorie'] ?? '') === 'environnement' ? 'selected' : '' ?>>Environnement</option>
                                        <option value="social" <?= ($formulaire['categorie'] ?? '') === 'social' ? 'selected' : '' ?>>Social</option>
                                    </select>
                                </div>
                                <div class="form-check form-switch">
                                    <input type="checkbox" name="est_actif" class="form-check-input" 
                                           <?= ($formulaire['est_actif'] ?? 1) ? 'checked' : '' ?>>
                                    <label class="form-check-label small">Formulaire actif</label>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Modèles de champs -->
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white">
                            <h6 class="mb-0"><i class="bi bi-grid-3x3-gap"></i> Modèles de champs</h6>
                        </div>
                        <div class="card-body p-0">
                            <div class="accordion accordion-flush" id="modelesAccordion">
                                <?php foreach ($modelesParCategorie as $categorie => $modeles): ?>
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed py-2" type="button" 
                                                data-bs-toggle="collapse" data-bs-target="#collapse<?= ucfirst($categorie) ?>">
                                            <small><strong><?= ucfirst($categorie) ?></strong></small>
                                        </button>
                                    </h2>
                                    <div id="collapse<?= ucfirst($categorie) ?>" class="accordion-collapse collapse" 
                                         data-bs-parent="#modelesAccordion">
                                        <div class="accordion-body p-0">
                                            <?php foreach ($modeles as $modele): ?>
                                            <div class="modele-btn p-2 border-bottom" 
                                                 onclick="ajouterChampDepuisModele(<?= htmlspecialchars(json_encode($modele)) ?>)">
                                                <div class="d-flex align-items-center">
                                                    <span class="badge bg-light text-dark type-badge me-2"><?= $modele['type'] ?></span>
                                                    <small class="text-truncate"><?= nettoyer($modele['libelle']) ?></small>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="p-2 border-top">
                                <button type="button" class="btn btn-sm btn-outline-primary w-100" 
                                        onclick="ajouterChampPersonnalise()">
                                    <i class="bi bi-plus-lg"></i> Champ personnalisé
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Colonne centrale : Sections et Champs -->
                <div class="col-lg-6">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5><i class="bi bi-layout-text-window"></i> Structure du formulaire</h5>
                        <button type="button" class="btn btn-sm btn-primary" onclick="ajouterSection()">
                            <i class="bi bi-plus-lg"></i> Ajouter une section
                        </button>
                    </div>

                    <div id="sectionsContainer" class="preview-panel">
                        <?php if (!empty($sections)): ?>
                            <?php foreach ($sections as $index => $section): ?>
                            <!-- Section existante -->
                            <div class="card section-card mb-3" data-section-id="<?= $section['id'] ?>">
                                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center flex-grow-1">
                                        <i class="bi bi-grip-vertical text-muted me-2" style="cursor: grab;"></i>
                                        <input type="text" class="form-control form-control-sm border-0 bg-transparent fw-bold" 
                                               value="<?= nettoyer($section['titre']) ?>" 
                                               placeholder="Titre de la section"
                                               onchange="updateSectionTitle(this)">
                                    </div>
                                    <div class="btn-group ms-2">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" 
                                                onclick="toggleSection(this)">
                                            <i class="bi bi-chevron-up"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" 
                                                onclick="supprimerSection(this)">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="card-body collapse show">
                                    <div class="champs-container" data-section-id="<?= $section['id'] ?>">
                                        <?php foreach ($section['champs'] as $champ): ?>
                                        <div class="champ-item p-2 border rounded mb-2" data-champ-id="<?= $champ['id'] ?>">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div class="d-flex align-items-center">
                                                    <i class="bi bi-grip-vertical text-muted me-2"></i>
                                                    <div>
                                                        <div class="fw-bold small"><?= nettoyer($champ['libelle']) ?></div>
                                                        <div class="text-muted" style="font-size: 0.75rem;">
                                                            <span class="badge bg-light text-dark"><?= $champ['type'] ?></span>
                                                            <?php if ($champ['est_obligatoire']): ?>
                                                                <span class="badge bg-danger">*</span>
                                                            <?php endif; ?>
                                                            <?= $champ['code'] ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="btn-group">
                                                    <button type="button" class="btn btn-sm btn-outline-secondary" 
                                                            onclick="editerChamp(<?= $champ['id'] ?>)">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-outline-danger" 
                                                            onclick="supprimerChamp(this)">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="text-center mt-2">
                                        <button type="button" class="btn btn-sm btn-outline-primary" 
                                                onclick="ajouterChampDansSection(<?= $section['id'] ?>)">
                                            <i class="bi bi-plus-lg"></i> Ajouter un champ
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center py-5 text-muted" id="emptyState">
                                <i class="bi bi-clipboard-plus display-4"></i>
                                <p class="mt-3">Aucune section. Cliquez sur "Ajouter une section" pour commencer.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Colonne de droite : Aperçu -->
                <div class="col-lg-3">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h6 class="mb-0"><i class="bi bi-eye"></i> Aperçu</h6>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="rafraichirApercu()">
                                <i class="bi bi-arrow-clockwise"></i>
                            </button>
                        </div>
                        <div class="card-body p-0">
                            <div id="apercuContainer" class="p-3" style="max-height: 400px; overflow-y: auto;">
                                <div class="text-center text-muted py-4">
                                    <small>L'aperçu apparaîtra ici</small>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer bg-light">
                            <div class="d-grid gap-2">
                                <a href="#" id="lienApercu" class="btn btn-sm btn-outline-primary" target="_blank">
                                    <i class="bi bi-box-arrow-up-right"></i> Voir le formulaire complet
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Édition Champ -->
    <div class="modal fade" id="modalChamp" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Configurer le champ</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="champForm">
                        <input type="hidden" name="champ_id" id="champId">
                        <input type="hidden" name="section_id" id="champSectionId">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Code du champ *</label>
                                <input type="text" name="code" class="form-control" required 
                                       placeholder="ex: age, q1, tabac_oui">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Type *</label>
                                <select name="type" class="form-select" required onchange="onTypeChange(this)">
                                    <option value="binaire">Binaire (Oui/Non)</option>
                                    <option value="choix">Choix unique</option>
                                    <option value="checkbox">Cases à cocher</option>
                                    <option value="texte">Texte</option>
                                    <option value="nombre">Nombre</option>
                                    <option value="date">Date</option>
                                    <option value="email">Email</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Libellé de la question *</label>
                            <textarea name="libelle" class="form-control" rows="2" required 
                                      placeholder="Texte de la question affichée..."></textarea>
                        </div>
                        
                        <div class="mb-3" id="optionsContainer" style="display: none;">
                            <label class="form-label">Options (une par ligne, format: valeur|libellé)</label>
                            <textarea name="options" class="form-control" rows="4" 
                                      placeholder="oui|OUI&#10;non|NON&#10;peut_etre|Peut-être"></textarea>
                            <div class="form-text">Format: valeur|libellé affiché</div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Texte d'aide</label>
                                <input type="text" name="aide_texte" class="form-control" 
                                       placeholder="Texte explicatif sous le champ">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Placeholder</label>
                                <input type="text" name="placeholder" class="form-control" 
                                       placeholder="Indice dans le champ">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <div class="form-check">
                                    <input type="checkbox" name="est_obligatoire" class="form-check-input" value="1">
                                    <label class="form-check-label">Champ obligatoire</label>
                                </div>
                            </div>
                            <div class="col-md-8 mb-3" id="validationContainer">
                                <label class="form-label">Validation</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">Min</span>
                                    <input type="number" name="validation_min" class="form-control" placeholder="Min">
                                    <span class="input-group-text">Max</span>
                                    <input type="number" name="validation_max" class="form-control" placeholder="Max">
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-primary" onclick="sauvegarderChamp()">Sauvegarder</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= APP_URL ?>/assets/js/formulaire-builder.js"></script>
    <script>
    // Variables globales
    let formulaireData = {
        id: <?= $formulaireId ?? 'null' ?>,
        sections: <?= json_encode($sections ?? []) ?>
    };

    // Initialisation
    document.addEventListener('DOMContentLoaded', function() {
        initDragAndDrop();
        rafraichirApercu();
    });

    // Ajouter une section
    function ajouterSection() {
        const container = document.getElementById('sectionsContainer');
        const emptyState = document.getElementById('emptyState');
        if (emptyState) emptyState.remove();

        const sectionId = 'new_' + Date.now();
        const sectionHtml = `
            <div class="card section-card mb-3" data-section-id="${sectionId}">
                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center flex-grow-1">
                        <i class="bi bi-grip-vertical text-muted me-2" style="cursor: grab;"></i>
                        <input type="text" class="form-control form-control-sm border-0 bg-transparent fw-bold" 
                               value="Nouvelle Section" placeholder="Titre de la section"
                               onchange="updateSectionTitle(this)">
                    </div>
                    <div class="btn-group ms-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="toggleSection(this)">
                            <i class="bi bi-chevron-up"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="supprimerSection(this)">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body collapse show">
                    <div class="champs-container" data-section-id="${sectionId}"></div>
                    <div class="text-center mt-2">
                        <button type="button" class="btn btn-sm btn-outline-primary" 
                                onclick="ajouterChampDansSection('${sectionId}')">
                            <i class="bi bi-plus-lg"></i> Ajouter un champ
                        </button>
                    </div>
                </div>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', sectionHtml);
        initDragAndDrop();
    }

    // Supprimer une section
    function supprimerSection(btn) {
        if (confirm('Supprimer cette section et tous ses champs ?')) {
            btn.closest('.section-card').remove();
        }
    }

    // Toggle section
    function toggleSection(btn) {
        const card = btn.closest('.section-card');
        const body = card.querySelector('.card-body');
        const icon = btn.querySelector('i');
        
        if (body.classList.contains('show')) {
            body.classList.remove('show');
            icon.classList.replace('bi-chevron-up', 'bi-chevron-down');
        } else {
            body.classList.add('show');
            icon.classList.replace('bi-chevron-down', 'bi-chevron-up');
        }
    }

    // Ajouter un champ depuis un modèle
    function ajouterChampDepuisModele(modele) {
        const sectionId = document.querySelector('.section-card:last-child')?.dataset.sectionId;
        if (!sectionId) {
            alert('Veuillez d\'abord créer une section.');
            return;
        }
        
        // Préparer les options
        let options = modele.options;
        if (typeof options === 'string') {
            try {
                options = JSON.parse(options);
            } catch(e) {
                options = [];
            }
        }
        
        // Convertir options en format texte
        let optionsText = '';
        if (Array.isArray(options)) {
            optionsText = options.map(opt => `${opt.value}|${opt.label}`).join('\n');
        }
        
        // Ouvrir le modal avec les données du modèle
        document.getElementById('champId').value = '';
        document.getElementById('champSectionId').value = sectionId;
        document.querySelector('[name="code"]').value = modele.code;
        document.querySelector('[name="type"]').value = modele.type;
        document.querySelector('[name="libelle"]').value = modele.libelle;
        document.querySelector('[name="options"]').value = optionsText;
        document.querySelector('[name="est_obligatoire"]').checked = modele.est_obligatoire == 1;
        
        onTypeChange(document.querySelector('[name="type"]'));
        new bootstrap.Modal(document.getElementById('modalChamp')).show();
    }

    // Ajouter un champ personnalisé
    function ajouterChampPersonnalise() {
        const sectionId = document.querySelector('.section-card:last-child')?.dataset.sectionId;
        if (!sectionId) {
            alert('Veuillez d\'abord créer une section.');
            return;
        }
        
        document.getElementById('champForm').reset();
        document.getElementById('champId').value = '';
        document.getElementById('champSectionId').value = sectionId;
        onTypeChange(document.querySelector('[name="type"]'));
        new bootstrap.Modal(document.getElementById('modalChamp')).show();
    }

    // Ajouter un champ dans une section spécifique
    function ajouterChampDansSection(sectionId) {
        document.getElementById('champForm').reset();
        document.getElementById('champId').value = '';
        document.getElementById('champSectionId').value = sectionId;
        onTypeChange(document.querySelector('[name="type"]'));
        new bootstrap.Modal(document.getElementById('modalChamp')).show();
    }

    // Éditer un champ
    function editerChamp(champId) {
        // TODO: Charger les données du champ depuis le serveur ou le DOM
        console.log('Éditer champ:', champId);
    }

    // Supprimer un champ
    function supprimerChamp(btn) {
        if (confirm('Supprimer ce champ ?')) {
            btn.closest('.champ-item').remove();
        }
    }

    // Changement de type
    function onTypeChange(select) {
        const optionsContainer = document.getElementById('optionsContainer');
        const typesAvecOptions = ['choix', 'checkbox', 'binaire'];
        
        if (typesAvecOptions.includes(select.value)) {
            optionsContainer.style.display = 'block';
        } else {
            optionsContainer.style.display = 'none';
        }
    }

    // Sauvegarder le champ
    function sauvegarderChamp() {
        const form = document.getElementById('champForm');
        const formData = new FormData(form);
        
        // Valider
        if (!formData.get('code') || !formData.get('libelle')) {
            alert('Code et libellé sont obligatoires');
            return;
        }
        
        // Créer l'élément HTML du champ
        const champId = formData.get('champ_id') || 'new_' + Date.now();
        const sectionId = formData.get('section_id');
        
        const champHtml = `
            <div class="champ-item p-2 border rounded mb-2" data-champ-id="${champId}">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-grip-vertical text-muted me-2"></i>
                        <div>
                            <div class="fw-bold small">${formData.get('libelle')}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">
                                <span class="badge bg-light text-dark">${formData.get('type')}</span>
                                ${formData.get('est_obligatoire') ? '<span class="badge bg-danger">*</span>' : ''}
                                ${formData.get('code')}
                            </div>
                        </div>
                    </div>
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-outline-secondary" 
                                onclick="editerChamp('${champId}')">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger" 
                                onclick="supprimerChamp(this)">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
        
        // Ajouter ou remplacer
        const container = document.querySelector(`.champs-container[data-section-id="${sectionId}"]`);
        const existing = container.querySelector(`[data-champ-id="${champId}"]`);
        
        if (existing) {
            existing.outerHTML = champHtml;
        } else {
            container.insertAdjacentHTML('beforeend', champHtml);
        }
        
        bootstrap.Modal.getInstance(document.getElementById('modalChamp')).hide();
        initDragAndDrop();
        rafraichirApercu();
    }

    // Initialiser drag and drop
    function initDragAndDrop() {
        // Simplifié pour cette version
    }

    // Rafraîchir l'aperçu
    function rafraichirApercu() {
        // TODO: Générer l'aperçu du formulaire
    }

    // Sauvegarder le formulaire complet
    function sauvegarderFormulaire() {
        // Collecter les données
        const config = new FormData(document.getElementById('configForm'));
        
        const sections = [];
        document.querySelectorAll('.section-card').forEach(section => {
            const sectionData = {
                id: section.dataset.sectionId,
                titre: section.querySelector('input').value,
                champs: []
            };
            
            section.querySelectorAll('.champ-item').forEach(champ => {
                sectionData.champs.push({
                    id: champ.dataset.champId
                    // TODO: Récupérer les détails du champ
                });
            });
            
            sections.push(sectionData);
        });
        
        const data = {
            formulaire: Object.fromEntries(config),
            sections: sections
        };
        
        // Envoyer au serveur
        fetch('formulaire-save.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': document.querySelector('input[name="csrf_token"]')?.value || ''
            },
            body: JSON.stringify(data)
        })
        .then(r => r.json())
        .then(result => {
            if (result.success) {
                alert('Formulaire sauvegardé avec succès !');
                if (result.id && !formulaireData.id) {
                    window.location.href = 'formulaire-editer.php?id=' + result.id;
                }
            } else {
                alert('Erreur: ' + result.message);
            }
        })
        .catch(err => {
            console.error(err);
            alert('Erreur lors de la sauvegarde');
        });
    }
    </script>
</body>
</html>
