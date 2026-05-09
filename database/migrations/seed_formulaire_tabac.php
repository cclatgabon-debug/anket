<?php
/**
 * Script de migration: Crée le formulaire Tabac par défaut
 */

require_once __DIR__ . '/../../includes/config.php';

echo "Migration: Création du formulaire Tabac par défaut\n";

try {
    // Vérifier si le formulaire existe déjà
    $stmt = $pdo->prepare("SELECT id FROM formulaires WHERE code = 'tabac'");
    $stmt->execute();
    $existing = $stmt->fetch();
    
    if ($existing) {
        echo "Le formulaire 'tabac' existe déjà (ID: {$existing['id']})\n";
        exit(0);
    }
    
    $pdo->beginTransaction();
    
    // 1. Créer le formulaire
    $stmt = $pdo->prepare("INSERT INTO formulaires 
        (code, nom, description, type, categorie, est_actif, version) 
        VALUES ('tabac', 'Enquête Tabagisme (GYTS)', 'Questionnaire standard GYTS sur le tabagisme chez les jeunes', 'enquete', 'sante', 1, 1)");
    $stmt->execute();
    $formulaireId = $pdo->lastInsertId();
    echo "✓ Formulaire créé (ID: $formulaireId)\n";
    
    // 2. Créer les sections
    $sections = [
        ['ordre' => 0, 'code' => 'I', 'titre' => 'I. Prévalence du tabagisme', 'couleur' => 'danger'],
        ['ordre' => 1, 'code' => 'II', 'titre' => 'II. Sevrage', 'couleur' => 'warning'],
        ['ordre' => 2, 'code' => 'III', 'titre' => 'III. Tabagisme passif', 'couleur' => 'secondary'],
        ['ordre' => 3, 'code' => 'IV', 'titre' => 'IV. Causes et facteurs', 'couleur' => 'info'],
        ['ordre' => 4, 'code' => 'V', 'titre' => 'V. Accès au tabac', 'couleur' => 'success'],
        ['ordre' => 5, 'code' => 'VI', 'titre' => 'VI. Information et risques', 'couleur' => 'primary'],
        ['ordre' => 6, 'code' => 'VII', 'titre' => 'VII. Publicité', 'couleur' => 'warning'],
        ['ordre' => 7, 'code' => 'VIII', 'titre' => 'VIII. Cigarette électronique', 'couleur' => 'info'],
        ['ordre' => 8, 'code' => 'IX', 'titre' => 'IX. Autres substances', 'couleur' => 'danger'],
    ];
    
    $sectionIds = [];
    foreach ($sections as $sec) {
        $stmt = $pdo->prepare("INSERT INTO formulaire_sections 
            (formulaire_id, ordre, code, titre, couleur, est_actif) 
            VALUES (?, ?, ?, ?, ?, 1)");
        $stmt->execute([$formulaireId, $sec['ordre'], $sec['code'], $sec['titre'], $sec['couleur']]);
        $sectionIds[$sec['code']] = $pdo->lastInsertId();
        echo "✓ Section {$sec['code']} créée\n";
    }
    
    // 3. Créer les champs
    $champs = [
        // Section I - Prévalence
        ['section' => 'I', 'ordre' => 0, 'code' => 'q1', 'libelle' => 'Avez-vous déjà essayé ou expérimenté une cigarette, même une seule bouffée ?', 'type' => 'binaire', 'obligatoire' => 1, 'options' => '[{"value":"oui","label":"OUI"},{"value":"non","label":"NON"}]'],
        ['section' => 'I', 'ordre' => 1, 'code' => 'q2_age', 'libelle' => 'Si OUI, quel âge aviez-vous lors de votre première bouffée ?', 'type' => 'nombre', 'obligatoire' => 0],
        ['section' => 'I', 'ordre' => 2, 'code' => 'q3_frequence', 'libelle' => 'Combien de jours avez-vous fumé au cours des 30 derniers jours ?', 'type' => 'choix', 'obligatoire' => 1, 'options' => '[{"value":"0","label":"0 jour"},{"value":"1_2","label":"1-2 jours"},{"value":"3_5","label":"3-5 jours"},{"value":"6_9","label":"6-9 jours"},{"value":"10_19","label":"10-19 jours"},{"value":"20_29","label":"20-29 jours"},{"value":"30","label":"30 jours"}]'],
        ['section' => 'I', 'ordre' => 3, 'code' => 'q4_cigarettes', 'libelle' => 'Combien de cigarettes fumez-vous par jour actuellement ?', 'type' => 'choix', 'obligatoire' => 1, 'options' => '[{"value":"0","label":"0"},{"value":"moins_1","label":"< 1"},{"value":"1","label":"1"},{"value":"2_5","label":"2-5"},{"value":"6_10","label":"6-10"},{"value":"plus_10","label":"> 10"}]'],
        
        // Section II - Sevrage
        ['section' => 'II', 'ordre' => 0, 'code' => 'q5_sevrage', 'libelle' => 'Avez-vous déjà tenté d\'arrêter de fumer ?', 'type' => 'binaire', 'obligatoire' => 1, 'options' => '[{"value":"oui","label":"OUI"},{"value":"non","label":"NON"}]'],
        ['section' => 'II', 'ordre' => 1, 'code' => 'q6_aide', 'libelle' => 'À qui avez-vous demandé de l\'aide pour arrêter ?', 'type' => 'checkbox', 'obligatoire' => 0, 'options' => '[{"value":"ami","label":"Ami(e)"},{"value":"famille","label":"Famille"},{"value":"prof","label":"Professeur"},{"value":"medecin","label":"Médecin"},{"value":"aucun","label":"Aucun"}]'],
        
        // Section III - Tabagisme passif
        ['section' => 'III', 'ordre' => 0, 'code' => 'q7_exposition_maison', 'libelle' => 'Êtes-vous exposé(e) à la fumée de cigarette chez vous ?', 'type' => 'binaire', 'obligatoire' => 1, 'options' => '[{"value":"oui","label":"OUI"},{"value":"non","label":"NON"}]'],
        ['section' => 'III', 'ordre' => 1, 'code' => 'q8_exposition_public', 'libelle' => 'Êtes-vous exposé(e) à la fumée dans les lieux publics ?', 'type' => 'binaire', 'obligatoire' => 1, 'options' => '[{"value":"oui","label":"OUI"},{"value":"non","label":"NON"}]'],
        ['section' => 'III', 'ordre' => 2, 'code' => 'q9_exposition_ecole', 'libelle' => 'Êtes-vous exposé(e) à la fumée à l\'école ?', 'type' => 'binaire', 'obligatoire' => 1, 'options' => '[{"value":"oui","label":"OUI"},{"value":"non","label":"NON"}]'],
        
        // Section IV - Causes
        ['section' => 'IV', 'ordre' => 0, 'code' => 'q10_raisons', 'libelle' => 'Quelles sont les raisons qui vous ont poussé à fumer ?', 'type' => 'checkbox', 'obligatoire' => 0, 'options' => '[{"value":"curiosite","label":"Curiosité"},{"value":"ami","label":"Ami(e) fumeur"},{"value":"famille","label":"Famille fumeur"},{"value":"stress","label":"Stress"},{"value":"influence","label":"Influence"},{"value":"publicite","label":"Publicité"},{"value":"confiance","label":"Manque confiance"},{"value":"autre","label":"Autre"}]'],
        
        // Section V - Accès
        ['section' => 'V', 'ordre' => 0, 'code' => 'q11_achat_age', 'libelle' => 'Peut-on acheter des cigarettes à ton âge ?', 'type' => 'choix', 'obligatoire' => 1, 'options' => '[{"value":"oui","label":"OUI"},{"value":"non","label":"NON"},{"value":"facile","label":"Facilement"}]'],
        ['section' => 'V', 'ordre' => 1, 'code' => 'q12_mode_achat', 'libelle' => 'Comment achètes-tu tes cigarettes ?', 'type' => 'checkbox', 'obligatoire' => 0, 'options' => '[{"value":"unite","label":"À l\'unité"},{"value":"paquet","label":"Par paquet"},{"value":"cartouche","label":"Par cartouche"},{"value":"scheffer","label":"Scheffer"},{"value":"autre","label":"Autre"}]'],
        
        // Section VI - Information
        ['section' => 'VI', 'ordre' => 0, 'code' => 'q13_messages_dangers', 'libelle' => 'As-tu vu des messages sur les dangers du tabac ?', 'type' => 'binaire', 'obligatoire' => 1, 'options' => '[{"value":"oui","label":"OUI"},{"value":"non","label":"NON"}]'],
        ['section' => 'VI', 'ordre' => 1, 'code' => 'q14_incitation', 'libelle' => 'Les messages t\'ont-ils incité à ne pas fumer ?', 'type' => 'binaire', 'obligatoire' => 1, 'options' => '[{"value":"oui","label":"OUI"},{"value":"non","label":"NON"}]'],
        ['section' => 'VI', 'ordre' => 2, 'code' => 'q15_cours_tabac', 'libelle' => 'Avez-vous eu des cours sur le tabac à l\'école ?', 'type' => 'binaire', 'obligatoire' => 1, 'options' => '[{"value":"oui","label":"OUI"},{"value":"non","label":"NON"}]'],
        ['section' => 'VI', 'ordre' => 3, 'code' => 'q16_aide_cours', 'libelle' => 'Cela vous a-t-il aidé à ne pas fumer ?', 'type' => 'binaire', 'obligatoire' => 1, 'options' => '[{"value":"oui","label":"OUI"},{"value":"non","label":"NON"}]'],
        ['section' => 'VI', 'ordre' => 4, 'code' => 'q17_danger', 'libelle' => 'Pensez-vous que fumer est dangereux pour la santé ?', 'type' => 'binaire', 'obligatoire' => 1, 'options' => '[{"value":"oui","label":"OUI"},{"value":"non","label":"NON"}]'],
        
        // Section VII - Publicité
        ['section' => 'VII', 'ordre' => 0, 'code' => 'q18_publicite_vu', 'libelle' => 'Avez-vous vu des publicités pour le tabac ?', 'type' => 'binaire', 'obligatoire' => 1, 'options' => '[{"value":"oui","label":"OUI"},{"value":"non","label":"NON"}]'],
        ['section' => 'VII', 'ordre' => 1, 'code' => 'q18b_offert', 'libelle' => 'On vous a-t-il offert des cigarettes gratuitement ?', 'type' => 'binaire', 'obligatoire' => 1, 'options' => '[{"value":"oui","label":"OUI"},{"value":"non","label":"NON"}]'],
        
        // Section VIII - Cigarette électronique
        ['section' => 'VIII', 'ordre' => 0, 'code' => 'q19_vape_connu', 'libelle' => 'Avez-vous entendu parler de la cigarette électronique (VAPE, Puff) ?', 'type' => 'binaire', 'obligatoire' => 1, 'options' => '[{"value":"oui","label":"OUI"},{"value":"non","label":"NON"}]'],
        ['section' => 'VIII', 'ordre' => 1, 'code' => 'q20_vape_utilise', 'libelle' => 'L\'avez-vous déjà utilisée ?', 'type' => 'binaire', 'obligatoire' => 1, 'options' => '[{"value":"oui","label":"OUI"},{"value":"non","label":"NON"}]'],
        ['section' => 'VIII', 'ordre' => 2, 'code' => 'q20_vape_type', 'libelle' => 'Si OUI, laquelle ?', 'type' => 'checkbox', 'obligatoire' => 0, 'options' => '[{"value":"vape","label":"VAPE"},{"value":"puff","label":"Puff"},{"value":"chicha","label":"Chicha"},{"value":"autre","label":"Autre"}]'],
        
        // Section IX - Autres substances
        ['section' => 'IX', 'ordre' => 0, 'code' => 'q21_substances', 'libelle' => 'Avez-vous déjà consommé des produits hallucinogènes ou médicaments détournés ?', 'type' => 'binaire', 'obligatoire' => 1, 'options' => '[{"value":"oui","label":"OUI"},{"value":"non","label":"NON"}]'],
        ['section' => 'IX', 'ordre' => 1, 'code' => 'q21_substances_type', 'libelle' => 'Si OUI, lesquels ?', 'type' => 'checkbox', 'obligatoire' => 0, 'options' => '[{"value":"kobolo","label":"Kobolo (Tramadol)"},{"value":"cannabis","label":"Cannabis"},{"value":"sirop","label":"Sirop codéiné"},{"value":"mdma","label":"Ecstasy/MDMA"},{"value":"cocaine","label":"Cocaïne"},{"value":"alcool","label":"Alcool fort"},{"value":"solvant","label":"Colle/Solvants"},{"value":"autre","label":"Autre"}]'],
    ];
    
    $totalChamps = 0;
    foreach ($champs as $champ) {
        $sectionId = $sectionIds[$champ['section']];
        $stmt = $pdo->prepare("INSERT INTO formulaire_champs 
            (section_id, ordre, code, libelle, type, est_obligatoire, options, est_actif) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
        $stmt->execute([
            $sectionId,
            $champ['ordre'],
            $champ['code'],
            $champ['libelle'],
            $champ['type'],
            $champ['obligatoire'],
            $champ['options'] ?? null
        ]);
        $totalChamps++;
    }
    echo "✓ $totalChamps champs créés\n";
    
    $pdo->commit();
    
    echo "\n✅ Migration réussie!\n";
    echo "Le formulaire Tabac est maintenant disponible.\n";
    echo "Accès: pages/admin/formulaires.php\n";
    echo "Formulaire: pages/enquetes/nouveau.php?form=tabac\n";
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo "\n❌ Erreur: " . $e->getMessage() . "\n";
    exit(1);
}
