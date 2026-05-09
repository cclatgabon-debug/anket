<?php
/**
 * Sauvegarde d'un formulaire dynamique (AJAX endpoint)
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';

// Vérifier les droits
if (!aRoleParmi(['admin_national', 'coordinateur_provincial'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès interdit']);
    exit;
}

// Récupérer les données JSON
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données invalides']);
    exit;
}

$formulaire = $input['formulaire'] ?? [];
$sections = $input['sections'] ?? [];

try {
    $pdo->beginTransaction();
    
    // Créer ou mettre à jour le formulaire
    if (!empty($formulaire['id']) && strpos($formulaire['id'], 'new_') !== 0) {
        // Mise à jour
        $stmt = $pdo->prepare("UPDATE formulaires SET 
            nom = ?, description = ?, type = ?, categorie = ?, est_actif = ?, version = version + 1
            WHERE id = ?");
        $stmt->execute([
            $formulaire['nom'],
            $formulaire['description'] ?? '',
            $formulaire['type'] ?? 'enquete',
            $formulaire['categorie'] ?? '',
            ($formulaire['est_actif'] ?? false) ? 1 : 0,
            $formulaire['id']
        ]);
        $formulaireId = $formulaire['id'];
    } else {
        // Création
        $stmt = $pdo->prepare("INSERT INTO formulaires 
            (code, nom, description, type, categorie, est_actif, created_by, version) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
        $stmt->execute([
            $formulaire['code'],
            $formulaire['nom'],
            $formulaire['description'] ?? '',
            $formulaire['type'] ?? 'enquete',
            $formulaire['categorie'] ?? '',
            ($formulaire['est_actif'] ?? true) ? 1 : 0,
            $_SESSION['utilisateur']['id']
        ]);
        $formulaireId = $pdo->lastInsertId();
    }
    
    // Sauvegarder les sections et champs
    $ordreSection = 0;
    foreach ($sections as $section) {
        // Insérer ou mettre à jour la section
        if (strpos($section['id'], 'new_') === 0) {
            $stmt = $pdo->prepare("INSERT INTO formulaire_sections 
                (formulaire_id, ordre, code, titre, description, couleur, est_actif) 
                VALUES (?, ?, ?, ?, ?, ?, 1)");
            $sectionCode = 'sec_' . substr($section['id'], 4);
            $stmt->execute([
                $formulaireId,
                $ordreSection++,
                $sectionCode,
                $section['titre'] ?? 'Nouvelle Section',
                '',
                'primary'
            ]);
            $sectionId = $pdo->lastInsertId();
        } else {
            $sectionId = $section['id'];
            $stmt = $pdo->prepare("UPDATE formulaire_sections SET ordre = ?, titre = ? WHERE id = ?");
            $stmt->execute([$ordreSection++, $section['titre'], $sectionId]);
        }
        
        // Sauvegarder les champs de la section
        if (!empty($section['champs'])) {
            $ordreChamp = 0;
            foreach ($section['champs'] as $champ) {
                // TODO: Récupérer les détails complets du champ
                $ordreChamp++;
            }
        }
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'id' => $formulaireId,
        'message' => 'Formulaire sauvegardé avec succès'
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur: ' . $e->getMessage()
    ]);
}
