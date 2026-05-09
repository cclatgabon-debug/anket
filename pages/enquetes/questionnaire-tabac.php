<?php
/**
 * Questionnaire d'enquête sur le tabagisme - Ministère de la Santé
 * Structure: 9 sections thématiques avec logique conditionnelle
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();

global $pdo;
$utilisateur = getUtilisateurConnecte();

// Récupérer campagnes tabagisme actives
if (aRoleParmi(['admin_national', 'agent_recenseur'])) {
    $campagnes = $pdo->query("SELECT c.*, COALESCE(p.nom,'Nationale') as province_nom 
                              FROM campagnes c 
                              LEFT JOIN provinces p ON c.province_id = p.id
                              WHERE c.statut IN ('active', 'preparation')
                              ORDER BY c.periode_debut DESC")->fetchAll();
} else {
    $stmt = $pdo->prepare("SELECT c.*, COALESCE(p.nom,'Nationale') as province_nom 
                          FROM campagnes c 
                          LEFT JOIN provinces p ON c.province_id = p.id
                          WHERE c.statut IN ('active', 'preparation')
                          AND (c.province_id = ? OR EXISTS (
                              SELECT 1 FROM campagne_provinces cp WHERE cp.campagne_id = c.id AND cp.province_id = ?
                          ))
                          ORDER BY c.periode_debut DESC");
    $stmt->execute([$utilisateur['province_id'], $utilisateur['province_id']]);
    $campagnes = $stmt->fetchAll();
}

$erreurs = [];
$csrf_token = genererCsrfToken();
$flash = getFlashMessage();

// Mode édition ?
$action = $_GET['action'] ?? 'create';
$edit_id = (int)($_GET['id'] ?? 0);
$questionnaire = null;

if ($action === 'edit' && $edit_id > 0) {
    // Charger le questionnaire existant
    $stmt = $pdo->prepare("SELECT qt.*, ce.campagne_id 
                          FROM reponses_eleves qt
                          JOIN campagne_etablissements ce ON qt.campagne_etablissement_id = ce.id
                          WHERE qt.id = ?");
    $stmt->execute([$edit_id]);
    $questionnaire = $stmt->fetch();
    
    if (!$questionnaire) {
        setFlashMessage('Questionnaire non trouvé', 'danger');
        rediriger('pages/enquetes/liste-questionnaires.php');
    }
    
    // Vérifier les droits d'édition
    if (!aRole('admin_national') && $questionnaire['saisi_par'] != getUtilisateurId()) {
        setFlashMessage('Vous ne pouvez pas modifier ce questionnaire', 'danger');
        rediriger('pages/enquetes/liste-questionnaires.php');
    }
}

// Traitement POST (Création ou Modification)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validation base
    $campagne_etablissement_id = (int)($_POST['campagne_etablissement_id'] ?? 0);
    if ($campagne_etablissement_id === 0) $erreurs[] = "Établissement obligatoire";
    if (empty($_POST['classe'])) $erreurs[] = "Niveau scolaire obligatoire";
    if (empty($_POST['age'])) $erreurs[] = "Âge obligatoire";
    if (empty($_POST['sexe'])) $erreurs[] = "Sexe obligatoire";
    
    if (empty($erreurs)) {
        // Correspondance champs formulaire → colonnes reponses_eleves
        $mapping = [
            // Métadonnées
            'meta_niveau'       => 'classe',
            'meta_age'          => 'age',
            'meta_sexe'         => 'sexe',
            'meta_statut'       => 'statut_classe',
            'meta_foyer'        => 'situation_familiale',
            'meta_prof_pere'    => 'profession_pere',
            'meta_prof_mere'    => 'profession_mere',
            'meta_quartier'     => 'localite',
            // Section I — Tabac
            'q1_oui'            => 'tabac_experimente',
            'q2_age'            => 'tabac_age_initiation',
            // q3 : jours fumé → tabac_fumeur_actif (si > 0) + tabac_jours_30
            // q4 : nb cigarettes → tabac_nb_par_jour
            // Section II — Sevrage
            'q5_oui'            => 'tabac_tentative_arret',
            // Section III — Passif
            'q7_oui'            => 'tabagisme_passif_expose',
            'q9_oui'            => 'tabagisme_ecole',
            // Section IV — Raisons
            // (gérées séparément ci-dessous → tabac_raison)
            // Section V — Accès
            'q11_non'           => 'tabac_achat_refuse_age',
            // (q12 → tabac_achat_forme géré séparément)
            // Section VI — Information
            'q13_oui'           => 'messages_anti_tabac',
            'q15_oui'           => 'enseignement_tabac',
            // Section VII — Pub
            'q18_oui'           => 'pub_tabac_point_vente',
            'q18b_oui'          => 'offre_gratuite_tabac',
            // Section VIII — E-cig
            'q19_oui'           => 'cig_electronique_entendu',
            'q20_vape'          => 'vape_experimente',
            'q20_puff'          => 'puff_experimente',
            'q20_chicha'        => 'chicha_experimente',
            // Section IX — Substances
            'q21_oui'           => 'substance_hallucinogene',
            'q21_kobolo'        => 'kobolo_experimente',
            'q21_cannabis'      => 'cannabis_experimente',
            'q21_sirop'         => 'sirop_codeine',
            'q21_mdma'          => 'mdma_ecstasy',
            'q21_cocaine'       => 'cocaine',
            'q21_alcool'        => 'solvants_colle',
            'q21_solvant'       => 'solvants_colle',
        ];

        // Colonnes de base avec mapping
        $colonnesBase = ['campagne_etablissement_id', 'enquete_id', 'classe', 'age', 'sexe',
                         'statut_classe', 'situation_familiale', 'profession_pere',
                         'profession_mere', 'localite'];

        // --- Calculs dérivés depuis les champs bruts POST ---

        // tabac_fumeur_actif : q3 contient une valeur > 0
        $tabac_jours_post = null;
        foreach (['q3_1_2','q3_3_5','q3_6_9','q3_10_19','q3_20_29','q3_30'] as $k) {
            if (!empty($_POST[$k])) { $tabac_jours_post = $k; break; }
        }
        $_POST['tabac_fumeur_actif'] = $tabac_jours_post ? 1 : 0;
        $_POST['tabac_jours_30']     = $tabac_jours_post ?? ($_POST['q3_0'] ?? null ? '0' : null);

        // tabac_nb_par_jour : première valeur q4 cochée
        foreach (['q4_0','q4_moins_1','q4_1','q4_2_5','q4_6_10','q4_plus_10'] as $k) {
            if (!empty($_POST[$k])) { $_POST['tabac_nb_par_jour'] = str_replace(['q4_','_'],['','/',""],$k); break; }
        }

        // tabac_raison : concaténer les raisons cochées
        $raisons = [];
        $raisonMap = ['q10_curiosite'=>'Curiosité','q10_ami'=>'Ami(e) fumeur','q10_famille'=>'Famille fumeur',
                      'q10_stress'=>'Stress','q10_influence'=>'Influence/internet','q10_publicite'=>'Publicité',
                      'q10_confiance'=>'Manque de confiance','q10_autre'=>'Autre'];
        foreach ($raisonMap as $k => $v) { if (!empty($_POST[$k])) $raisons[] = $v; }
        $_POST['tabac_raison'] = implode(', ', $raisons) ?: null;

        // tabac_achat_forme : concaténer les formes d'achat cochées
        $formes = [];
        $formeMap = ['q12_unite'=>'À l\'unité','q12_paquet'=>'En paquet','q12_cartouche'=>'En cartouche',
                     'q12_scheffer'=>'Tabac à rouler','q12_autre'=>'Autre'];
        foreach ($formeMap as $k => $v) { if (!empty($_POST[$k])) $formes[] = $v; }
        $_POST['tabac_achat_forme'] = implode(', ', $formes) ?: null;

        // vape_fumeur_actif / puff_fumeur_actif : si q20_oui ET utilisé
        $_POST['vape_fumeur_actif']  = (!empty($_POST['q20_oui']) && !empty($_POST['q20_vape']))  ? 1 : 0;
        $_POST['puff_fumeur_actif']  = (!empty($_POST['q20_oui']) && !empty($_POST['q20_puff']))  ? 1 : 0;
        $_POST['chicha_fumeur_actif']= (!empty($_POST['q20_oui']) && !empty($_POST['q20_chicha']))? 1 : 0;

        // kobolo / cannabis / sirop / marijuana / cocaine / heroine / mdma / solvants : si q21_oui
        $_POST['kobolo_consommateur_actif']   = (!empty($_POST['q21_oui']) && !empty($_POST['q21_kobolo']))  ? 1 : 0;
        $_POST['cannabis_consommateur_actif'] = (!empty($_POST['q21_oui']) && !empty($_POST['q21_cannabis']))? 1 : 0;
        $_POST['sirop_codeine']    = (!empty($_POST['q21_oui']) && !empty($_POST['q21_sirop']))   ? 1 : 0;
        $_POST['mdma_ecstasy']     = (!empty($_POST['q21_oui']) && !empty($_POST['q21_mdma']))    ? 1 : 0;
        $_POST['cocaine']          = (!empty($_POST['q21_oui']) && !empty($_POST['q21_cocaine'])) ? 1 : 0;
        $_POST['heroine']          = (!empty($_POST['q21_oui']) && !empty($_POST['q21_autre']))   ? 0 : 0;
        $_POST['solvants_colle']   = (!empty($_POST['q21_oui']) && !empty($_POST['q21_solvant'])) ? 1 : 0;
        $_POST['marijuana']        = 0;

        // substance_hallucinogene_type : concaténer les substances
        $substTypes = [];
        $substMap = ['q21_kobolo'=>'Kobolo','q21_cannabis'=>'Cannabis','q21_sirop'=>'Sirop codéiné',
                     'q21_mdma'=>'Ecstasy/MDMA','q21_cocaine'=>'Cocaïne','q21_alcool'=>'Alcool fort',
                     'q21_solvant'=>'Colle/Solvants','q21_autre'=>'Autre'];
        foreach ($substMap as $k => $v) { if (!empty($_POST[$k])) $substTypes[] = $v; }
        $_POST['substance_hallucinogene_type'] = implode(', ', $substTypes) ?: null;

        // cig_electronique_type : concaténer les types e-cig
        $ecigTypes = [];
        if (!empty($_POST['q20_vape']))   $ecigTypes[] = 'VAPE';
        if (!empty($_POST['q20_puff']))   $ecigTypes[] = 'Puff';
        if (!empty($_POST['q20_chicha'])) $ecigTypes[] = 'Chicha';
        if (!empty($_POST['q20_autre']))  $ecigTypes[] = 'Autre';
        $_POST['cig_electronique_type'] = implode(', ', $ecigTypes) ?: null;

        // Ajouter les champs dérivés dans le mapping
        $mapping = array_merge($mapping, [
            'tabac_fumeur_actif'           => 'tabac_fumeur_actif',
            'tabac_jours_30'               => 'tabac_jours_30',
            'tabac_nb_par_jour'            => 'tabac_nb_par_jour',
            'tabac_raison'                 => 'tabac_raison',
            'tabac_achat_forme'            => 'tabac_achat_forme',
            'vape_fumeur_actif'            => 'vape_fumeur_actif',
            'puff_fumeur_actif'            => 'puff_fumeur_actif',
            'chicha_fumeur_actif'          => 'chicha_fumeur_actif',
            'kobolo_consommateur_actif'    => 'kobolo_consommateur_actif',
            'cannabis_consommateur_actif'  => 'cannabis_consommateur_actif',
            'sirop_codeine'               => 'sirop_codeine',
            'mdma_ecstasy'                => 'mdma_ecstasy',
            'cocaine'                     => 'cocaine',
            'heroine'                     => 'heroine',
            'solvants_colle'              => 'solvants_colle',
            'marijuana'                   => 'marijuana',
            'substance_hallucinogene_type' => 'substance_hallucinogene_type',
            'cig_electronique_type'        => 'cig_electronique_type',
        ]);

        // Colonnes dynamiques : champs $_POST dont le nom = colonne BDD
        $colonnesDyn = [];
        $colonnesAutorisees = array_keys((array)$pdo->query("SELECT * FROM reponses_eleves LIMIT 0")->fetch(PDO::FETCH_ASSOC) ?: []);
        // Ajouter toutes les cibles du mapping
        foreach ($mapping as $postKey => $dbCol) {
            if (!in_array($dbCol, $colonnesBase) && !in_array($dbCol, $colonnesDyn)) {
                $colonnesDyn[] = $dbCol;
            }
        }
        // Puis les champs $_POST qui correspondent directement à une colonne BDD
        foreach ($_POST as $key => $val) {
            if (!is_array($val) && in_array($key, $colonnesAutorisees ?? [])) {
                if (!in_array($key, $colonnesBase) && !in_array($key, $colonnesDyn)) {
                    $colonnesDyn[] = $key;
                }
            }
        }

        $tousChamps = array_unique(array_merge($colonnesBase, $colonnesDyn));

        // Mapping inversé dbCol → postKey (pour résolution sans ambiguïté)
        $mappingInverse = [];
        foreach ($mapping as $postKey => $dbCol) {
            if (!isset($mappingInverse[$dbCol])) $mappingInverse[$dbCol] = $postKey;
        }
        // Fonction de résolution : cherche d'abord dans le mapping inversé, puis $_POST direct
        $resolveVal = function(string $champ) use ($mappingInverse): mixed {
            $postKey = $mappingInverse[$champ] ?? $champ;
            $val = $_POST[$postKey] ?? $_POST[$champ] ?? null;
            if ($val === null || $val === '') return null;
            return is_numeric($val) ? (int)$val : $val;
        };

        try {
            if ($action === 'edit' && $edit_id > 0) {
                // MISE À JOUR
                $setClauses = [];
                $valeurs = [];
                foreach ($tousChamps as $champ) {
                    $setClauses[] = "$champ = ?";
                    $valeurs[] = $resolveVal($champ);
                }
                $valeurs[] = $edit_id;

                $sql = "UPDATE reponses_eleves SET " . implode(', ', $setClauses) . " WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                if ($stmt->execute($valeurs)) {
                    setFlashMessage("Questionnaire modifié avec succès !", 'success');
                    rediriger('pages/enquetes/liste-questionnaires.php');
                }
            } else {
                // CRÉATION
                $annee = date('Y');
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM reponses_eleves WHERE YEAR(date_saisie) = ?");
                $stmt->execute([$annee]);
                $count = (int)$stmt->fetchColumn() + 1;
                $numero = sprintf('Q%07d', $count);

                $colInsert = array_merge(['numero_questionnaire'], $tousChamps);
                $placeholders = implode(', ', array_fill(0, count($colInsert), '?'));
                $colonnes = implode(', ', $colInsert);

                $valeurs = [$numero];
                foreach ($tousChamps as $champ) {
                    $valeurs[] = $resolveVal($champ);
                }

                $sql = "INSERT INTO reponses_eleves ($colonnes) VALUES ($placeholders)";
                $stmt = $pdo->prepare($sql);
                if ($stmt->execute($valeurs)) {
                    // Notification aux admins
                    require_once __DIR__ . '/../../includes/notifications.php';
                    $etab_stmt = $pdo->prepare("SELECT e.nom FROM etablissements e 
                                                JOIN campagne_etablissements ce ON e.id = ce.etablissement_id 
                                                WHERE ce.id = ?");
                    $etab_stmt->execute([$campagne_etablissement_id]);
                    $etab_nom = $etab_stmt->fetchColumn();
                    
                    notifierNouvelleEnquete(
                        $_POST['campagne_id'] ?? 0,
                        $etab_nom,
                        $utilisateur['prenom'] . ' ' . $utilisateur['nom']
                    );
                    
                    setFlashMessage("Questionnaire $code créé avec succès !", 'success');
                    rediriger('pages/enquetes/liste-questionnaires.php');
                }
            }
        } catch (PDOException $e) {
            $erreurs[] = "Erreur: " . $e->getMessage();
        }
    }
}

// Données des sections pour le rendu
$sections = [
    'metadata' => [
        'titre' => 'Identification',
        'numero' => '',
        'color' => 'dark',
        'questions' => []
    ],
    'I' => [
        'titre' => 'I. Prévalence du tabagisme',
        'numero' => 'I',
        'color' => 'danger',
        'questions' => [
            ['id' => 'q1', 'num' => 'Q1', 'texte' => 'Avez-vous déjà essayé ou expérimenté une cigarette, même une seule bouffée ?', 'type' => 'binaire', 'champs' => ['q1_oui', 'q1_non'], 'suivant' => 'q2'],
            ['id' => 'q2', 'num' => 'Q2', 'texte' => 'Si OUI, quel âge aviez-vous lors de votre première bouffée ?', 'type' => 'nombre', 'champ' => 'q2_age'],
            ['id' => 'q3', 'num' => 'Q3', 'texte' => 'Combien de jours avez-vous fumé au cours des 30 derniers jours ?', 'type' => 'frequence', 'champs' => [
                'q3_0' => '0 jour',
                'q3_1_2' => '1-2 jours',
                'q3_3_5' => '3-5 jours',
                'q3_6_9' => '6-9 jours',
                'q3_10_19' => '10-19 jours',
                'q3_20_29' => '20-29 jours',
                'q3_30' => '30 jours'
            ]],
            ['id' => 'q4', 'num' => 'Q4', 'texte' => 'Combien de cigarettes fumez-vous par jour actuellement ?', 'type' => 'frequence_detail', 'champs' => [
                'q4_0' => '0',
                'q4_moins_1' => '< 1/jour',
                'q4_1' => '1/jour',
                'q4_2_5' => '2-5/jour',
                'q4_6_10' => '6-10/jour',
                'q4_plus_10' => '> 10/jour'
            ]]
        ]
    ],
    'II' => [
        'titre' => 'II. Sevrage',
        'numero' => 'II',
        'color' => 'warning',
        'questions' => [
            ['id' => 'q5', 'num' => 'Q5', 'texte' => 'Avez-vous déjà tenté d\'arrêter de fumer ?', 'type' => 'binaire', 'champs' => ['q5_oui', 'q5_non']],
            ['id' => 'q6', 'num' => 'Q6', 'texte' => 'À qui avez-vous demandé de l\'aide pour arrêter ? (plusieurs choix)', 'type' => 'checkbox', 'champs' => [
                'q6_ami' => 'Ami(e)',
                'q6_famille' => 'Famille',
                'q6_prof' => 'Professeur',
                'q6_medecin' => 'Médecin/Infirmier',
                'q6_aucun' => 'Aucun'
            ]]
        ]
    ],
    'III' => [
        'titre' => 'III. Tabagisme passif',
        'numero' => 'III',
        'color' => 'secondary',
        'questions' => [
            ['id' => 'q7', 'num' => 'Q7', 'texte' => 'Êtes-vous exposé(e) à la fumée de cigarette chez vous ?', 'type' => 'binaire', 'champs' => ['q7_oui', 'q7_non']],
            ['id' => 'q8', 'num' => 'Q8', 'texte' => 'Êtes-vous exposé(e) à la fumée dans les lieux publics ?', 'type' => 'binaire', 'champs' => ['q8_oui', 'q8_non']],
            ['id' => 'q9', 'num' => 'Q9', 'texte' => 'Êtes-vous exposé(e) à la fumée à l\'école ?', 'type' => 'binaire', 'champs' => ['q9_oui', 'q9_non']]
        ]
    ],
    'IV' => [
        'titre' => 'IV. Causes et facteurs déclencheurs',
        'numero' => 'IV',
        'color' => 'info',
        'questions' => [
            ['id' => 'q10', 'num' => 'Q10', 'texte' => 'Quelles sont les raisons qui vous ont poussé à fumer ? (plusieurs choix)', 'type' => 'checkbox', 'champs' => [
                'q10_curiosite' => 'Curiosité',
                'q10_ami' => 'Ami(e) fumeur',
                'q10_famille' => 'Famille fumeur',
                'q10_stress' => 'Stress',
                'q10_influence' => 'Influence/internet',
                'q10_publicite' => 'Publicité',
                'q10_confiance' => 'Manque de confiance en soi',
                'q10_autre' => 'Autre'
            ]]
        ]
    ],
    'V' => [
        'titre' => 'V. Accès au tabac',
        'numero' => 'V',
        'color' => 'success',
        'questions' => [
            ['id' => 'q11', 'num' => 'Q11', 'texte' => 'Peut-on acheter des cigarettes à ton âge ?', 'type' => 'binaire', 'champs' => ['q11_oui', 'q11_non', 'q11_facile' => 'Facilement']],
            ['id' => 'q12', 'num' => 'Q12', 'texte' => 'Comment achètes-tu tes cigarettes ?', 'type' => 'checkbox', 'champs' => [
                'q12_unite' => 'À l\'unité',
                'q12_paquet' => 'Par paquet',
                'q12_cartouche' => 'Par cartouche',
                'q12_scheffer' => 'Scheffer/Scaferlati',
                'q12_autre' => 'Autre'
            ]]
        ]
    ],
    'VI' => [
        'titre' => 'VI. Information et perception des risques',
        'numero' => 'VI',
        'color' => 'primary',
        'questions' => [
            ['id' => 'q13', 'num' => 'Q13', 'texte' => 'As-tu vu des messages sur les dangers du tabac (télé, radio, affiches) ?', 'type' => 'binaire', 'champs' => ['q13_oui', 'q13_non']],
            ['id' => 'q14', 'num' => 'Q14', 'texte' => 'Les messages t\'ont-ils incité à ne pas fumer ou à arrêter ?', 'type' => 'binaire', 'champs' => ['q14_oui', 'q14_non']],
            ['id' => 'q15', 'num' => 'Q15', 'texte' => 'Avez-vous eu des cours sur le tabac à l\'école ?', 'type' => 'binaire', 'champs' => ['q15_oui', 'q15_non']],
            ['id' => 'q16', 'num' => 'Q16', 'texte' => 'Cela vous a-t-il aidé à ne pas fumer ou à arrêter ?', 'type' => 'binaire', 'champs' => ['q16_oui', 'q16_non']],
            ['id' => 'q17', 'num' => 'Q17', 'texte' => 'Pensez-vous que fumer est dangereux pour la santé ?', 'type' => 'binaire', 'champs' => ['q17_oui', 'q17_non']]
        ]
    ],
    'VII' => [
        'titre' => 'VII. Publicité et promotion',
        'numero' => 'VII',
        'color' => 'warning',
        'questions' => [
            ['id' => 'q18', 'num' => 'Q18', 'texte' => 'Avez-vous vu des publicités pour le tabac (points de vente, événements) ?', 'type' => 'binaire', 'champs' => ['q18_oui', 'q18_non']],
            ['id' => 'q18b', 'num' => 'Q18b', 'texte' => 'On vous a-t-il offert des cigarettes gratuitement ?', 'type' => 'binaire', 'champs' => ['q18b_oui', 'q18b_non']]
        ]
    ],
    'VIII' => [
        'titre' => 'VIII. Nouveaux produits (Cigarette électronique)',
        'numero' => 'VIII',
        'color' => 'info',
        'questions' => [
            ['id' => 'q19', 'num' => 'Q19', 'texte' => 'Avez-vous entendu parler de la cigarette électronique (VAPE, Puff) ?', 'type' => 'binaire', 'champs' => ['q19_oui', 'q19_non'], 'suivant' => 'q20'],
            ['id' => 'q20', 'num' => 'Q20', 'texte' => 'L\'avez-vous déjà utilisée ?', 'type' => 'binaire', 'champs' => ['q20_oui', 'q20_non'], 'suivant' => 'q20_detail'],
            ['id' => 'q20_detail', 'num' => 'Q20b', 'texte' => 'Si OUI, laquelle ?', 'type' => 'checkbox', 'champs' => [
                'q20_vape' => 'VAPE',
                'q20_puff' => 'Puff',
                'q20_chicha' => 'Chicha/Narguilé',
                'q20_autre' => 'Autre'
            ]]
        ]
    ],
    'IX' => [
        'titre' => 'IX. Consommation d\'autres substances',
        'numero' => 'IX',
        'color' => 'danger',
        'questions' => [
            ['id' => 'q21', 'num' => 'Q21', 'texte' => 'Avez-vous déjà consommé des produits hallucinogènes ou des médicaments détournés ?', 'type' => 'binaire', 'champs' => ['q21_oui', 'q21_non'], 'suivant' => 'q21_detail'],
            ['id' => 'q21_detail', 'num' => 'Q21b', 'texte' => 'Si OUI, lesquels ? (plusieurs choix)', 'type' => 'checkbox', 'champs' => [
                'q21_kobolo' => 'Kobolo (Tramadol)',
                'q21_cannabis' => 'Cannabis/Champa',
                'q21_sirop' => 'Sirop codéiné',
                'q21_mdma' => 'Ecstasy/MDMA',
                'q21_cocaine' => 'Cocaïne',
                'q21_alcool' => 'Alcool fort',
                'q21_solvant' => 'Colle/Solvants',
                'q21_autre' => 'Autre'
            ]]
        ]
    ]
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Questionnaire Tabagisme - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
    <style>
        .questionnaire-container { max-width: 900px; margin: 0 auto; }
        .q-card { background: #fff; border-radius: 8px; padding: 1.25rem; margin-bottom: 1rem; border: 1px solid #dee2e6; }
        .q-num { background: var(--bs-danger); color: white; padding: 0.25rem 0.6rem; border-radius: 4px; font-size: 0.85rem; font-weight: bold; }
        .section-header { cursor: pointer; user-select: none; }
        .section-header:hover { opacity: 0.9; }
        .counter-btn { width: 36px; height: 36px; border-radius: 50%; border: none; background: #e9ecef; font-weight: bold; transition: all 0.2s; }
        .counter-btn:hover { background: #dee2e6; }
        .counter-input { width: 60px; text-align: center; border: 2px solid #e9ecef; border-radius: 6px; font-weight: bold; padding: 0.375rem; }
        .option-card { border: 2px solid #e9ecef; border-radius: 8px; padding: 0.75rem; cursor: pointer; transition: all 0.2s; text-align: center; }
        .option-card:hover { border-color: #adb5bd; background: #f8f9fa; }
        .option-card.selected { border-color: var(--bs-danger); background: #fff5f5; }
        .option-card input { display: none; }
        .hidden-section { display: none !important; }
        .sticky-progress { position: fixed; top: 70px; right: 20px; background: white; padding: 1rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.15); z-index: 1000; width: 200px; }
        .nav-section { position: sticky; top: 70px; z-index: 100; background: #f8f9fa; padding: 0.5rem; border-radius: 8px; }
        .nav-pills .nav-link { font-size: 0.8rem; padding: 0.5rem 0.75rem; }
        .nav-pills .nav-link.active { background: var(--bs-danger); }
        .metadata-row { background: #f8f9fa; border-radius: 8px; padding: 1rem; }
        .frequence-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(100px, 1fr)); gap: 0.5rem; }
        @media (max-width: 768px) {
            .sticky-progress { position: relative; top: 0; right: 0; width: 100%; margin-bottom: 1rem; }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <?php if (!aRole('agent_recenseur')): ?>
            <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
            <?php endif; ?>

            <main class="col-12 <?= aRole('agent_recenseur') ? '' : 'col-md' ?> px-md-4 py-4">
                <div class="questionnaire-container">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h4 class="mb-1">
                                <i class="bi bi-clipboard2-pulse text-danger"></i> 
                                <?= $action === 'edit' ? 'Modifier le questionnaire ' . $questionnaire['code'] : 'Questionnaire Tabagisme' ?>
                            </h4>
                            <small class="text-muted">Ministère de la Santé - 9 sections</small>
                            <?php if ($action === 'edit'): ?>
                            <span class="badge bg-warning ms-2">Mode édition</span>
                            <?php endif; ?>
                        </div>
                        <a href="<?= url('pages/enquetes/liste-questionnaires.php') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Retour liste</a>
                    </div>
                    
                    <!-- Aide contextuelle -->
                    <div class="alert alert-light border shadow-sm mb-3 py-2" id="aideGlobale">
                        <div class="d-flex align-items-start gap-2">
                            <i class="bi bi-lightbulb-fill text-warning fs-5 flex-shrink-0 mt-1"></i>
                            <div class="small">
                                <strong>Guide de saisie :</strong>
                                Ce formulaire couvre <strong>9 sections thématiques</strong>. Les sections conditionnelles s'activent automatiquement selon les réponses.
                                Seuls les champs <span class="text-danger fw-bold">*</span> <em>Établissement, Sexe, Âge, Classe</em> sont obligatoires.
                                <a href="#" data-bs-toggle="collapse" data-bs-target="#aideDetail" class="ms-2 text-primary text-decoration-none">En savoir plus ▾</a>
                            </div>
                            <button type="button" class="btn-close btn-sm ms-auto flex-shrink-0" data-bs-dismiss="alert"></button>
                        </div>
                        <div class="collapse mt-2" id="aideDetail">
                            <ul class="small mb-0 ps-4">
                                <li><strong>Section I</strong> — Tabac : questions sur l'expérimentation et la fréquence de consommation</li>
                                <li><strong>Section II</strong> — Sevrage : tentative d'arrêt (ne s'affiche que si Q1 = Oui)</li>
                                <li><strong>Section III</strong> — Tabagisme passif : exposition à la fumée à la maison, lieux publics, école</li>
                                <li><strong>Sections IV–VI</strong> — Raisons, accès au tabac, messages de prévention</li>
                                <li><strong>Sections VII–VIII</strong> — Publicité, cigarettes électroniques (VAPE, Puff, Chicha)</li>
                                <li><strong>Section IX</strong> — Substances psychoactives (kobolo, cannabis, etc.)</li>
                                <li>Utilisez <kbd>Tab</kbd> pour naviguer entre les champs rapidement.</li>
                            </ul>
                        </div>
                    </div>

                    <?php if ($flash): ?>
                    <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show"><?= $flash['text'] ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
                    <?php endif; ?>
                    
                    <!-- Navigation rapide -->
                    <div class="nav-section mb-3">
                        <div class="d-flex flex-wrap gap-1 justify-content-center">
                            <button class="btn btn-sm btn-outline-dark" onclick="scrollToSection('metadata')">ID</button>
                            <?php foreach ($sections as $key => $sec): if ($key === 'metadata') continue; ?>
                            <button class="btn btn-sm btn-outline-danger" onclick="scrollToSection('sec<?= $key ?>')"><?= $key ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <form method="POST" id="tabacForm">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        
                        <!-- Sélection Campagne / Établissement -->
                        <div class="card mb-3 border-warning">
                            <div class="card-header bg-warning text-dark">
                                <strong><i class="bi bi-building"></i> Campagne et Établissement</strong>
                            </div>
                            <div class="card-body">
                                <?php if (empty($campagnes)): ?>
                                <!-- Aucune campagne disponible -->
                                <div class="alert alert-danger">
                                    <h6><i class="bi bi-exclamation-triangle"></i> Aucune campagne disponible</h6>
                                    <p class="mb-0">Il n'y a pas de campagne de type <strong>"tabagisme"</strong> active pour votre province.</p>
                                    <hr>
                                    <p class="mb-0 small">Vérifiez que :</p>
                                    <ul class="mb-0 small">
                                        <li>Une campagne de type "tabagisme" existe et est active</li>
                                        <li>Votre province est associée à cette campagne</li>
                                        <li>Des établissements sont assignés à la campagne</li>
                                    </ul>
                                </div>
                                <?php else: ?>
                                <div class="row g-3">
                                    <!-- Campagne -->
                                    <div class="col-12 col-md-4">
                                        <label class="form-label small">Campagne *</label>
                                        <select name="campagne_id" id="campagne_id" class="form-select" required>
                                            <option value="">Choisir une campagne...</option>
                                            <?php foreach ($campagnes as $c):
                                                $selected = ($action === 'edit' && $questionnaire && $questionnaire['campagne_id'] == $c['id']) ? 'selected' : '';
                                            ?>
                                            <option value="<?= $c['id'] ?>" <?= $selected ?>><?= nettoyer($c['titre']) ?> (<?= nettoyer($c['province_nom'] ?? 'National') ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="form-text text-muted"><?= count($campagnes) ?> campagne(s)</div>
                                    </div>
                                    <!-- Ville -->
                                    <div class="col-12 col-md-4">
                                        <label class="form-label small">Ville *</label>
                                        <select name="ville_id" id="ville_id" class="form-select" required disabled>
                                            <option value="">Choisir d'abord une campagne</option>
                                        </select>
                                        <div id="ville-help" class="form-text text-muted">Sélectionnez une campagne</div>
                                    </div>
                                    <!-- Établissement -->
                                    <div class="col-12 col-md-4">
                                        <label class="form-label small">Établissement *</label>
                                        <select name="campagne_etablissement_id" id="etablissement_id" class="form-select" required disabled>
                                            <option value="">Choisir d'abord une ville</option>
                                        </select>
                                        <div id="etablissement-help" class="form-text text-muted">Sélectionnez une ville</div>
                                    </div>
                                </div>
                                <!-- Info persistence -->
                                <div class="mt-2 p-2 bg-light rounded">
                                    <small class="text-muted">
                                        <i class="bi bi-info-circle"></i>
                                        La ville et l'établissement resteront sélectionnés pendant vos saisies multiples.
                                        Changez de ville uniquement si vous devez saisir dans un autre établissement.
                                    </small>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- SECTION: Metadata -->
                        <div id="secmetadata" class="card mb-4 border-dark">
                            <div class="card-header bg-dark text-white section-header" data-bs-toggle="collapse" data-bs-target="#collapsemetadata">
                                <strong><i class="bi bi-person-vcard"></i> Identification</strong>
                            </div>
                            <div class="collapse show" id="collapsemetadata">
                                <div class="card-body">
                                    <div class="row g-3">
                                        <div class="col-12 col-md-3">
                                            <label class="form-label small">Niveau scolaire *</label>
                                            <select name="meta_niveau" class="form-select" required>
                                                <option value="">—</option>
                                                <?php foreach (['6eme'=>'6ème','5eme'=>'5ème','4eme'=>'4ème','3eme'=>'3ème','2nde'=>'2nde','1ere'=>'1ère','Tle'=>'Terminale'] as $v=>$l): ?>
                                                <option value="<?= $v ?>" <?= ($questionnaire['meta_niveau'] ?? '') === $v ? 'selected' : '' ?>><?= $l ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-12 col-md-2">
                                            <label class="form-label small">Âge *</label>
                                            <input type="number" name="meta_age" class="form-control" min="10" max="25" required
                                                   value="<?= $questionnaire['meta_age'] ?? '' ?>">
                                        </div>
                                        <div class="col-12 col-md-2">
                                            <label class="form-label small">Sexe *</label>
                                            <div class="d-flex gap-3">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="meta_sexe" id="meta_sexe_M" value="M" required
                                                           <?= ($questionnaire['meta_sexe'] ?? '') === 'M' ? 'checked' : '' ?>>
                                                    <label class="form-check-label" for="meta_sexe_M"><i class="bi bi-gender-male"></i> M</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="meta_sexe" id="meta_sexe_F" value="F" required
                                                           <?= ($questionnaire['meta_sexe'] ?? '') === 'F' ? 'checked' : '' ?>>
                                                    <label class="form-check-label" for="meta_sexe_F"><i class="bi bi-gender-female"></i> F</label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-2">
                                            <label class="form-label small">Statut *</label>
                                            <select name="meta_statut" class="form-select" required>
                                                <option value="">...</option>
                                                <option value="nouveau" <?= ($questionnaire['meta_statut'] ?? '') === 'nouveau' ? 'selected' : '' ?>>Nouveau</option>
                                                <option value="redoublant" <?= ($questionnaire['meta_statut'] ?? '') === 'redoublant' ? 'selected' : '' ?>>Redoublant</option>
                                            </select>
                                        </div>
                                        <div class="col-12 col-md-3">
                                            <label class="form-label small">Composition foyer *</label>
                                            <select name="meta_foyer" class="form-select" required>
                                                <option value="">...</option>
                                                <option value="papa_maman" <?= ($questionnaire['meta_foyer'] ?? '') === 'papa_maman' ? 'selected' : '' ?>>Papa + Maman</option>
                                                <option value="papa" <?= ($questionnaire['meta_foyer'] ?? '') === 'papa' ? 'selected' : '' ?>>Papa seul</option>
                                                <option value="maman" <?= ($questionnaire['meta_foyer'] ?? '') === 'maman' ? 'selected' : '' ?>>Maman seule</option>
                                                <option value="tuteur" <?= ($questionnaire['meta_foyer'] ?? '') === 'tuteur' ? 'selected' : '' ?>>Tuteur</option>
                                            </select>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label class="form-label small">Profession du père</label>
                                            <input type="text" name="meta_prof_pere" class="form-control" placeholder="Ex: Fonctionnaire"
                                                   value="<?= $questionnaire['meta_prof_pere'] ?? '' ?>">
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label class="form-label small">Profession de la mère</label>
                                            <input type="text" name="meta_prof_mere" class="form-control" placeholder="Ex: Commerçante"
                                                   value="<?= $questionnaire['meta_prof_mere'] ?? '' ?>">
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label class="form-label small">Quartier</label>
                                            <input type="text" name="meta_quartier" class="form-control" placeholder="Ex: Centre-ville"
                                                   value="<?= $questionnaire['meta_quartier'] ?? '' ?>">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- SECTIONS I-IX -->
                        <?php foreach ($sections as $key => $section): if ($key === 'metadata') continue; ?>
                        <div id="sec<?= $key ?>" class="card mb-4 border-<?= $section['color'] ?>">
                            <div class="card-header bg-<?= $section['color'] ?> text-white section-header" data-bs-toggle="collapse" data-bs-target="#collapse<?= $key ?>">
                                <strong><?= $section['titre'] ?></strong>
                            </div>
                            <div class="collapse show" id="collapse<?= $key ?>">
                                <div class="card-body">
                                    <?php foreach ($section['questions'] as $q): ?>
                                    <div class="q-card" id="card_<?= $q['id'] ?>">
                                        
                                        <div class="mb-3">
                                            <span class="q-num"><?= $q['num'] ?></span>
                                            <span class="ms-2"><?= $q['texte'] ?></span>
                                        </div>
                                        
                                        <?php if ($q['type'] === 'binaire'):
                                            $currentVal = $questionnaire[$q['id']] ?? null;
                                        ?>
                                        <div class="d-flex gap-3">
                                            <?php foreach ($q['champs'] as $k => $champ):
                                                $label = is_string($k) ? $champ : ($champ === 'q1_oui' || strpos($champ, '_oui') !== false ? 'OUI' : 'NON');
                                                $val = is_string($k) ? $k : str_replace(['_oui', '_non'], '', $champ);
                                                // Logique corrigée : ne cocher que si la valeur correspond exactement
                                                $checked = '';
                                                if ($currentVal !== null) {
                                                    if ($val === 'oui' && ($currentVal === 1 || $currentVal === '1' || $currentVal === 'oui' || $currentVal === true)) {
                                                        $checked = 'checked';
                                                    } elseif ($val === 'non' && ($currentVal === 0 || $currentVal === '0' || $currentVal === 'non' || $currentVal === false)) {
                                                        $checked = 'checked';
                                                    }
                                                }
                                            ?>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="<?= $q['id'] ?>" id="<?= $q['id'] ?>_<?= $val ?>" value="<?= $val ?>" required <?= $checked ?>>
                                                <label class="form-check-label" for="<?= $q['id'] ?>_<?= $val ?>"><strong><?= $label ?></strong></label>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                        
                                        <?php elseif ($q['type'] === 'frequence' || $q['type'] === 'frequence_detail'):
                                            $currentVal = $questionnaire[$q['id']] ?? null;
                                        ?>
                                        <div class="d-flex flex-wrap gap-3">
                                            <?php foreach ($q['champs'] as $champ => $label):
                                                $checked = ($currentVal && strpos($champ, $currentVal) !== false) ? 'checked' : '';
                                            ?>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="<?= $q['id'] ?>" id="<?= $champ ?>" value="1" <?= $checked ?>>
                                                <label class="form-check-label" for="<?= $champ ?>"><?= $label ?></label>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php if ($q['type'] === 'frequence' && $q['id'] === 'q3' && $currentVal === 'q3_0'): ?>
                                        <div id="msg_non_fumeur" class="alert alert-success mt-2">
                                            <i class="bi bi-check-circle"></i> Section Prévalence terminée pour ce répondant.
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php elseif ($q['type'] === 'nombre'): 
                                            $currentVal = $questionnaire[$q['champ']] ?? '';
                                        ?>
                                        <div class="d-flex align-items-center gap-2">
                                            <input type="number" name="<?= $q['champ'] ?>" class="form-control" style="width:100px" min="5" max="25" placeholder="Âge" value="<?= $currentVal ?>">
                                            <span class="text-muted">ans</span>
                                        </div>
                                        
                                        <?php elseif ($q['type'] === 'checkbox'): ?>
                                        <div class="row g-2">
                                            <?php foreach ($q['champs'] as $champ => $label): 
                                                $checked = ($questionnaire[$champ] ?? 0) == 1 ? 'checked' : '';
                                            ?>
                                            <div class="col-md-3 col-6">
                                                <div class="form-check border rounded p-2">
                                                    <input class="form-check-input" type="checkbox" name="<?= $champ ?>" id="<?= $champ ?>" value="1" <?= $checked ?>>
                                                    <label class="form-check-label" for="<?= $champ ?>"><?= $label ?></label>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <!-- Submit -->
                        <div class="d-grid gap-2 mb-5">
                            <button type="submit" class="btn btn-danger btn-lg">
                                <i class="bi bi-check-lg"></i> 
                                <?= $action === 'edit' ? 'Mettre à jour le questionnaire' : 'Enregistrer le questionnaire' ?>
                            </button>
                            <a href="<?= url('pages/enquetes/liste-questionnaires.php') ?>" class="btn btn-outline-secondary">Annuler</a>
                        </div>
                    </form>
                </div>
                
                <!-- Sticky Progress -->
                <div class="sticky-progress d-none d-lg-block">
                    <small class="text-muted">Progression</small>
                    <div class="progress mb-2" style="height: 8px;">
                        <div class="progress-bar bg-danger" id="progressBar" style="width: 0%"></div>
                    </div>
                    <div class="small">
                        <span id="answeredCount">0</span> / <span id="totalCount">25</span> questions
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Navigation
    function scrollToSection(id) {
        document.getElementById('sec' + id).scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    
    // Sélection radio visuelle
    function selectRadio(id, evt) {
        // Empêcher la propagation
        if (evt) evt.stopPropagation();

        const radio = document.getElementById(id);
        if (!radio) return;

        // Ne désélectionner que les option-cards du même groupe (même name)
        const name = radio.name;
        document.querySelectorAll('input[name="' + name + '"]').forEach(input => {
            input.closest('.option-card')?.classList.remove('selected');
        });

        radio.checked = true;
        radio.dispatchEvent(new Event('change', { bubbles: true }));
        radio.closest('.option-card')?.classList.add('selected');
    }
    
    // Questions binaires avec logique conditionnelle
    function selectBinary(qid, val, suivant, evt) {
        // Empêcher la propagation pour éviter les doubles déclenchements
        if (evt) evt.stopPropagation();

        // Sélection visuelle - cibler précisément les options de cette question
        document.querySelectorAll('[id^="opt_' + qid + '_"]').forEach(el => el.classList.remove('selected'));
        document.getElementById('opt_' + qid + '_' + val)?.classList.add('selected');

        // Cocher le radio button
        const radio = document.getElementById(qid + '_' + val);
        if (radio) {
            radio.checked = true;
            // Déclencher un événement change pour les listeners
            radio.dispatchEvent(new Event('change', { bubbles: true }));
        }

        // Logique conditionnelle Q1 - Message non-fumeur seulement
        if (qid === 'q1') {
            const msgNonFumeur = document.getElementById('msg_non_fumeur');
            if (val === 'non') {
                msgNonFumeur?.classList.remove('d-none');
            } else {
                msgNonFumeur?.classList.add('d-none');
            }
        }

        // Logique conditionnelle désactivée - toutes les questions restent visibles

        updateProgress();
    }
    
    // Sélection unique (fréquence)
    function selectSingle(champ, qid, evt) {
        // Empêcher la propagation
        if (evt) evt.stopPropagation();

        // Désélectionner les autres option-cards du même groupe (même name)
        const input = document.getElementById(champ);
        if (input) {
            const name = input.name;
            document.querySelectorAll('input[name="' + name + '"]').forEach(radio => {
                radio.closest('.option-card')?.classList.remove('selected');
            });
            input.checked = true;
            // Déclencher l'événement change
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
        document.getElementById('card_' + champ)?.classList.add('selected');

        // Logique Q3 - Message non-fumeur seulement
        if (qid === 'q3') {
            const msgNonFumeur = document.getElementById('msg_non_fumeur');
            if (champ === 'q3_0') {
                msgNonFumeur?.classList.remove('d-none');
            } else {
                msgNonFumeur?.classList.add('d-none');
            }
        }

        updateProgress();
    }
    
    // Mise à jour progression
    function updateProgress() {
        // Compter les groupes de radio buttons (chaque question a un name unique)
        const radioGroups = new Set();
        document.querySelectorAll('input[type="radio"][required]').forEach(radio => {
            radioGroups.add(radio.name);
        });
        const total = radioGroups.size;

        // Compter les réponses (radio cochés par groupe)
        const answeredGroups = new Set();
        document.querySelectorAll('input[type="radio"]:checked').forEach(radio => {
            answeredGroups.add(radio.name);
        });
        const answered = answeredGroups.size;

        const pct = total > 0 ? Math.min((answered / total) * 100, 100) : 0;
        document.getElementById('progressBar').style.width = pct + '%';
        document.getElementById('answeredCount').textContent = answered + '/' + total;
    }
    
    // Variables pour persistance
    let selectedVilleId = localStorage.getItem('anket_selected_ville') || '';
    let selectedEtablissementId = localStorage.getItem('anket_selected_etablissement') || '';
    
    // Chargement dynamique des villes quand on change de campagne
    document.getElementById('campagne_id')?.addEventListener('change', function() {
        const campId = this.value;
        const villeSel = document.getElementById('ville_id');
        const etabSel = document.getElementById('etablissement_id');
        const villeHelp = document.getElementById('ville-help');
        const etabHelp = document.getElementById('etablissement-help');
        
        // Réinitialiser ville et établissement
        villeSel.innerHTML = '<option value="">Choisir d\'abord une campagne</option>';
        villeSel.disabled = true;
        etabSel.innerHTML = '<option value="">Choisir d\'abord une ville</option>';
        etabSel.disabled = true;
        
        if (!campId) {
            if (villeHelp) villeHelp.textContent = 'Sélectionnez une campagne';
            if (etabHelp) etabHelp.textContent = 'Sélectionnez une ville';
            return;
        }
        
        // Charger les villes
        villeSel.innerHTML = '<option value="">Chargement...</option>';

        fetch('<?= APP_URL ?>/api/villes-campagne.php?campagne_id=' + campId)
            .then(r => r.json())
            .then(data => {
                if (data.error) {
                    villeSel.innerHTML = '<option value="">Erreur</option>';
                    if (villeHelp) villeHelp.innerHTML = '<span class="text-danger">' + data.error + '</span>';
                    return;
                }
                
                if (data.length === 0) {
                    villeSel.innerHTML = '<option value="">Aucune ville disponible</option>';
                    villeSel.disabled = true;
                    if (villeHelp) villeHelp.innerHTML = '<span class="text-warning">Aucune ville trouvée</span>';
                    return;
                }
                
                villeSel.innerHTML = '<option value="">Choisir une ville...</option>';
                data.forEach(v => {
                    const selected = (selectedVilleId == v.id) ? 'selected' : '';
                    villeSel.innerHTML += `<option value="${v.id}" ${selected}>${v.nom}</option>`;
                });
                villeSel.disabled = false;
                if (villeHelp) villeHelp.innerHTML = '<span class="text-success">' + data.length + ' ville(s)</span>';
                
                // Si une ville était mémorisée, la re-sélectionner et charger les établissements
                if (selectedVilleId) {
                    const villeOption = villeSel.querySelector(`option[value="${selectedVilleId}"]`);
                    if (villeOption) {
                        villeSel.value = selectedVilleId;
                        chargerEtablissements(campId, selectedVilleId);
                    }
                }
            })
            .catch(err => {
                console.error('Erreur chargement villes:', err);
                villeSel.innerHTML = '<option value="">Erreur</option>';
                if (villeHelp) villeHelp.innerHTML = '<span class="text-danger">Erreur de connexion</span>';
            });
    });
    
    // Chargement des établissements quand on change de ville
    document.getElementById('ville_id')?.addEventListener('change', function() {
        const campId = document.getElementById('campagne_id').value;
        const villeId = this.value;
        
        // Mémoriser la sélection
        if (villeId) {
            localStorage.setItem('anket_selected_ville', villeId);
            selectedVilleId = villeId;
        } else {
            localStorage.removeItem('anket_selected_ville');
            selectedVilleId = '';
        }
        
        chargerEtablissements(campId, villeId);
    });
    
    // Fonction pour charger les établissements
    function chargerEtablissements(campId, villeId) {
        const etabSel = document.getElementById('etablissement_id');
        const etabHelp = document.getElementById('etablissement-help');
        
        if (!campId || !villeId) {
            etabSel.innerHTML = '<option value="">Choisir d\'abord une ville</option>';
            etabSel.disabled = true;
            if (etabHelp) etabHelp.textContent = 'Sélectionnez une ville';
            return;
        }
        
        etabSel.innerHTML = '<option value="">Chargement...</option>';
        etabSel.disabled = true;

        fetch('<?= APP_URL ?>/api/etablissements-campagne.php?campagne_id=' + campId + '&ville_id=' + villeId)
            .then(r => r.json())
            .then(data => {
                if (data.error) {
                    etabSel.innerHTML = '<option value="">Erreur</option>';
                    if (etabHelp) etabHelp.innerHTML = '<span class="text-danger">' + data.error + '</span>';
                    return;
                }
                
                if (data.length === 0) {
                    etabSel.innerHTML = '<option value="">Aucun établissement</option>';
                    etabSel.disabled = true;
                    if (etabHelp) etabHelp.innerHTML = '<span class="text-warning">Aucun établissement dans cette ville</span>';
                    return;
                }
                
                etabSel.innerHTML = '<option value="">Choisir un établissement...</option>';
                data.forEach(e => {
                    const selected = (selectedEtablissementId == e.campagne_etablissement_id) ? 'selected' : '';
                    etabSel.innerHTML += `<option value="${e.campagne_etablissement_id}" ${selected}>${e.etablissement_nom}</option>`;
                });
                etabSel.disabled = false;
                if (etabHelp) etabHelp.innerHTML = '<span class="text-success"><i class="bi bi-check-circle"></i> ' + data.length + ' établissement(s)</span>';
                
                // Ré-sélectionner l'établissement mémorisé si présent
                if (selectedEtablissementId) {
                    const etabOption = etabSel.querySelector(`option[value="${selectedEtablissementId}"]`);
                    if (etabOption) {
                        etabSel.value = selectedEtablissementId;
                    }
                }
            })
            .catch(err => {
                console.error('Erreur chargement établissements:', err);
                etabSel.innerHTML = '<option value="">Erreur</option>';
                if (etabHelp) etabHelp.innerHTML = '<span class="text-danger">Erreur de connexion</span>';
            });
    }
    
    // Mémoriser l'établissement sélectionné
    document.getElementById('etablissement_id')?.addEventListener('change', function() {
        if (this.value) {
            localStorage.setItem('anket_selected_etablissement', this.value);
            selectedEtablissementId = this.value;
        } else {
            localStorage.removeItem('anket_selected_etablissement');
            selectedEtablissementId = '';
        }
    });
    
    // Si on est en mode édition, nettoyer le localStorage pour éviter les conflits
    <?php if ($action === 'edit'): ?>
    localStorage.removeItem('anket_selected_ville');
    localStorage.removeItem('anket_selected_etablissement');
    selectedVilleId = '';
    selectedEtablissementId = '';
    <?php endif; ?>;
    
    // Si campagne déjà sélectionnée (reload), charger les villes
    const campagneSelect = document.getElementById('campagne_id');
    if (campagneSelect && campagneSelect.value && <?= $action === 'edit' ? 'false' : 'true' ?>) {
        campagneSelect.dispatchEvent(new Event('change'));
    }
    
    // Listeners
    document.querySelectorAll('input, select').forEach(el => {
        el.addEventListener('change', updateProgress);
    });
    
    // Validation formulaire
    document.getElementById('tabacForm').addEventListener('submit', function(e) {
        const metaSexe = document.querySelector('input[name="meta_sexe"]:checked');
        if (!metaSexe) {
            e.preventDefault();
            alert('Veuillez sélectionner le sexe (M ou F)');
            scrollToSection('metadata');
            return false;
        }
        return true;
    });
    </script>
</body>
</html>
