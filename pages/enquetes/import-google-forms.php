<?php
/**
 * Import CSV Google Forms → reponses_eleves
 * Mapping exact du formulaire "Enquête Nationale de Prévalence du Tabac..."
 */
define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerRoles(['point_focal', 'coordinateur_provincial', 'admin_national']);
global $pdo;
$utilisateur = getUtilisateurConnecte();

$erreurs  = [];
$succes   = [];
$preview  = [];
$stats_preview = [];
$mode     = 'form';

// Campagnes disponibles
if (aRole('admin_national')) {
    $campagnes = $pdo->query("SELECT c.id, c.titre, c.annee,
        CASE WHEN c.province_id IS NULL THEN 'Nationale' ELSE p.nom END as province_nom
        FROM campagnes c LEFT JOIN provinces p ON c.province_id = p.id
        WHERE c.statut IN ('active','preparation') ORDER BY c.annee DESC")->fetchAll();
} else {
    $stmt = $pdo->prepare("SELECT c.id, c.titre, c.annee, p.nom as province_nom
        FROM campagnes c LEFT JOIN provinces p ON c.province_id = p.id
        WHERE c.statut IN ('active','preparation')
        AND (c.province_id = ? OR EXISTS (SELECT 1 FROM campagne_provinces cp WHERE cp.campagne_id=c.id AND cp.province_id=?))
        ORDER BY c.annee DESC");
    $stmt->execute([$utilisateur['province_id'], $utilisateur['province_id']]);
    $campagnes = $stmt->fetchAll();
}

// Enquêtes disponibles pour la campagne sélectionnée
$enquetes = [];
$campagne_id = (int)($_POST['campagne_id'] ?? $_GET['campagne_id'] ?? 0);
if ($campagne_id > 0) {
    $stmt = $pdo->prepare("SELECT e.id, e.code, et.nom as etab_nom, e.statut
        FROM enquetes e
        JOIN campagne_etablissements ce ON e.campagne_etablissement_id = ce.id
        JOIN etablissements et ON ce.etablissement_id = et.id
        WHERE ce.campagne_id = ? ORDER BY et.nom");
    $stmt->execute([$campagne_id]);
    $enquetes = $stmt->fetchAll();
}

// ============================================================
// MAPPING colonnes CSV Google Forms → colonnes reponses_eleves
// Index 0-based des colonnes dans le CSV
// ============================================================
// Col 0:  Horodateur
// Col 1:  Adresse e-mail
// Col 2:  Zone (A/B/C...)
// Col 3:  Localité
// Col 4:  Etablissement
// Col 5:  Classe
// Col 6:  Tranche d'âge
// Col 7+8: Dans ta classe, tu es? (split par virgule)
// Col 9:  Sexe
// Col 10: Profession du Père
// Col 11: Profession de la Mère
// Col 12+13: Dans ta maison, il y'a
// Col 14+15: As-tu déjà fumé ou essayé de fumer des cigarettes?
// Col 16: Quel âge avais-tu quand tu as essayé de fumer?
// Col 17+18: Au cours des 30 derniers jours, combien de jours as-tu fumé?
// Col 19: Combien de cigarettes consommes-tu par jour?
// Col 20+21: tabac sans fumée
// Col 22+23: tentative arrêt
// Col 24: aide arrêt
// Col 25+26+27: passif maison
// Col 28+29+30+31: passif public
// Col 32+33: vu fumer à l'école
// Col 34: raison fumer
// Col 35+36: refus achat (âge)
// Col 37+38: forme achat
// Col 39+40: messages anti-tabac
// Col 41+42: mises en garde paquets
// Col 43+44: enseignement tabac
// Col 45+46: pub tabac
// Col 47: offre gratuite tabac
// Col 48: entendu parler e-cig
// Col 49+50: type e-cig utilisée
// Col 51: chicha
// Col 52: usage e-cig (fréquence)
// Col 53: substance hallucinogène
// Col 54+55: laquelle
// Col 56: Score
// Col 57: Code recenseur
// Col 58: Autres

/**
 * Normalise une valeur Oui/Non/vide → 0 ou 1
 */
function csvBool(string $v): int {
    $v = strtolower(trim($v));
    if (in_array($v, ['oui','yes','1','true','j\'ai essayé une seule fois','quotidien','plusieurs fois par semaine'])) return 1;
    return 0;
}

/**
 * Extrait les valeurs réelles d'une colonne qui peut être "fusionnée" dans le CSV
 * (quand une question contient des virgules, le CSV splitte sur plusieurs colonnes)
 * On cherche la valeur dans $data à partir de $start_col jusqu'à $end_col
 */
function csvGetMerged(array $data, int $start, int $end = -1): string {
    if ($end < 0) return trim($data[$start] ?? '');
    $parts = [];
    for ($i = $start; $i <= $end; $i++) {
        $v = trim($data[$i] ?? '');
        if ($v !== '') $parts[] = $v;
    }
    return implode(' ', $parts);
}

/**
 * Mappe la classe texte → enum reponses_eleves
 */
function csvClasse(string $v): ?string {
    $map = [
        '6ème' => '6eme','6eme' => '6eme',
        '5ème' => '5eme','5eme' => '5eme',
        '4ème' => '4eme','4eme' => '4eme',
        '3ème' => '3eme','3eme' => '3eme',
        '2nde' => '2nde','seconde' => '2nde',
        '1ère' => '1ere','1ere' => '1ere','première' => '1ere',
        'tle'  => 'Tle','terminale' => 'Tle','term' => 'Tle',
    ];
    $key = strtolower(trim($v));
    foreach ($map as $k => $val) {
        if (strpos($key, strtolower($k)) !== false) return $val;
    }
    return strlen($v) > 0 ? 'autre' : null;
}

/**
 * Mappe le sexe texte → enum M/F
 */
function csvSexe(string $v): ?string {
    $v = strtolower(trim($v));
    if (in_array($v, ['masculin','m','garçon','garcon','homme','male'])) return 'M';
    if (in_array($v, ['féminin','feminin','f','fille','femme','female'])) return 'F';
    return null;
}

/**
 * Extrait l'âge depuis une tranche "13-14" → prend la borne inférieure
 */
function csvAge(string $v): ?int {
    if (preg_match('/(\d+)/', $v, $m)) return (int)$m[1];
    return null;
}

/**
 * Extrait l'âge d'initiation (valeur numérique directe ou "je n'ai jamais…" → null)
 */
function csvAgeInit(string $v): ?int {
    $v = trim($v);
    if (is_numeric($v) && (int)$v > 0 && (int)$v < 25) return (int)$v;
    if (preg_match('/^(\d+)/', $v, $m) && (int)$m[1] > 0) return (int)$m[1];
    return null;
}

/**
 * Détecte si fumeur actif (jours 30 > 0)
 */
function csvFumeurActif(string $jours30): bool {
    $v = trim($jours30);
    if ($v === '0' || $v === '' || stripos($v, 'jamais') !== false || stripos($v, 'n\'ai pas') !== false) return false;
    return true;
}

/**
 * Convertit la valeur "Au cours des 7 jours… combien de jours" en nombre
 */
function csvJours(string $v): string {
    $v = trim($v);
    if ($v === '0' || $v === '') return '0';
    return $v;
}

// ============================================================
// TRAITEMENT POST
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'upload';

    // --- ÉTAPE 1 : Upload + Preview ---
    if ($action === 'upload') {
        $campagne_id  = (int)($_POST['campagne_id'] ?? 0);
        $enquete_id   = (int)($_POST['enquete_id'] ?? 0);
        $doublons_mode = $_POST['doublons'] ?? 'ignorer'; // ignorer | ecraser

        if ($campagne_id === 0) $erreurs[] = "Sélectionnez une campagne.";
        if ($enquete_id === 0)  $erreurs[] = "Sélectionnez une enquête.";
        if (!isset($_FILES['fichier']) || $_FILES['fichier']['error'] !== UPLOAD_ERR_OK)
            $erreurs[] = "Fichier CSV requis.";

        if (empty($erreurs)) {
            $tmp = $_FILES['fichier']['tmp_name'];
            $dest = sys_get_temp_dir() . '/gf_import_' . uniqid() . '.csv';
            move_uploaded_file($tmp, $dest);

            $handle = fopen($dest, 'r');
            // Détecter encodage / BOM
            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") rewind($handle);

            // Lire headers
            $first = fgets($handle);
            rewind($handle);
            if ($bom === "\xEF\xBB\xBF") fread($handle, 3);
            $sep = (substr_count($first, ';') > substr_count($first, ',')) ? ';' : ',';
            $headers_raw = fgetcsv($handle, 0, $sep);
            $headers = array_map(fn($h) => mb_strtolower(trim($h), 'UTF-8'), $headers_raw);

            // Compter total lignes
            $total_lignes = 0;
            while (fgetcsv($handle, 0, $sep) !== false) $total_lignes++;
            rewind($handle);
            if ($bom === "\xEF\xBB\xBF") fread($handle, 3);
            fgetcsv($handle, 0, $sep); // skip header

            // Preview 10 lignes
            $preview = [];
            $n = 0;
            while (($row = fgetcsv($handle, 0, $sep)) !== false && $n < 10) {
                $preview[] = array_map('trim', $row);
                $n++;
            }
            fclose($handle);

            $_SESSION['gf_import'] = [
                'fichier'      => $dest,
                'sep'          => $sep,
                'headers'      => $headers,
                'campagne_id'  => $campagne_id,
                'enquete_id'   => $enquete_id,
                'doublons'     => $doublons_mode,
                'total'        => $total_lignes,
                'bom'          => ($bom === "\xEF\xBB\xBF"),
            ];
            $stats_preview = ['total' => $total_lignes, 'headers' => $headers_raw];
            $mode = 'preview';
        }

    // --- ÉTAPE 2 : Import final ---
    } elseif ($action === 'import' && isset($_SESSION['gf_import'])) {
        $cfg        = $_SESSION['gf_import'];
        $fichier    = $cfg['fichier'];
        $sep        = $cfg['sep'];
        $has_bom    = $cfg['bom'];
        $campagne_id = $cfg['campagne_id'];
        $enquete_id  = $cfg['enquete_id'];
        $doublons   = $cfg['doublons'];

        // Récupérer l'enquête de base (pour fallback)
        $stmt = $pdo->prepare("SELECT e.campagne_etablissement_id, ce.etablissement_id
            FROM enquetes e JOIN campagne_etablissements ce ON e.campagne_etablissement_id = ce.id
            WHERE e.id = ?");
        $stmt->execute([$enquete_id]);
        $enq_row = $stmt->fetch();
        if (!$enq_row) {
            $erreurs[] = "Enquête introuvable.";
        } else {
            $ce_id_defaut = $enq_row['campagne_etablissement_id'];

            // Charger tous les campagne_etablissements de la campagne : code -> ce_id + enquete_id
            $stmt_map = $pdo->prepare("
                SELECT REGEXP_REPLACE(et.code,'EST-LBV-0*','') as num,
                       et.code, ce.id as ce_id,
                       e.id as enquete_id_etab
                FROM campagne_etablissements ce
                JOIN etablissements et ON ce.etablissement_id = et.id
                LEFT JOIN enquetes e ON e.campagne_etablissement_id = ce.id
                WHERE ce.campagne_id = ?");
            $stmt_map->execute([$campagne_id]);
            $ce_map = []; // num_etab -> ['ce_id'=>..., 'enquete_id'=>...]
            foreach ($stmt_map->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $ce_map[$row['num']] = ['ce_id' => $row['ce_id'], 'enquete_id' => $row['enquete_id_etab'] ?? $enquete_id];
            }

            $handle = fopen($fichier, 'r');
            if ($has_bom) fread($handle, 3);
            fgetcsv($handle, 0, $sep); // skip header

            $importes = 0;
            $ignores  = 0;
            $sans_etab = 0;
            $erreurs_import = [];
            $ligne = 2;

            $pdo->beginTransaction();

            $stmt_ins = $pdo->prepare("INSERT INTO reponses_eleves
                (enquete_id, campagne_etablissement_id, horodateur,
                 zone, localite, etablissement_code,
                 classe, tranche_age, statut_classe,
                 sexe, age,
                 profession_pere, profession_mere, situation_familiale,
                 tabac_experimente, tabac_age_initiation, tabac_jours_30, tabac_nb_par_jour,
                 tabac_fumeur_actif,
                 tabac_sans_fumee, tabac_tentative_arret, tabac_aide_arret,
                 tabac_raison, tabac_achat_forme, tabac_achat_refuse_age,
                 tabagisme_passif_maison_jours, tabagisme_passif_public_jours,
                 tabagisme_passif_expose, tabagisme_ecole,
                 messages_anti_tabac, mises_en_garde_paquets,
                 enseignement_tabac, pub_tabac_point_vente, offre_gratuite_tabac,
                 cig_electronique_entendu, cig_electronique_type, cig_electronique_usage,
                 chicha_experimente, chicha_fumeur_actif,
                 puff_experimente, puff_fumeur_actif,
                 vape_experimente, vape_fumeur_actif,
                 kobolo_experimente, kobolo_consommateur_actif,
                 cannabis_experimente, cannabis_consommateur_actif,
                 sirop_codeine, marijuana, cocaine, heroine, mdma_ecstasy, solvants_colle,
                 substance_hallucinogene, substance_hallucinogene_type,
                 code_recenseur)
                VALUES
                (?,?,?,  ?,?,?,  ?,?,?,  ?,?,  ?,?,?,
                 ?,?,?,?,  ?,  ?,?,?,  ?,?,?,  ?,?,  ?,?,
                 ?,?,  ?,?,?,  ?,?,?,  ?,?,  ?,?,  ?,?,  ?,?,  ?,?,  ?,?,?,?,?,?,  ?,?,  ?)");

            while (($d = fgetcsv($handle, 0, $sep)) !== false) {
                // Uniformiser la taille
                while (count($d) < 59) $d[] = '';
                $d = array_map('trim', $d);

                // --- Résoudre ce_id et enquete_id par code établissement (col 4) ---
                $code_etab_csv = trim($d[4]);
                if ($code_etab_csv !== '' && isset($ce_map[$code_etab_csv])) {
                    $ce_id      = $ce_map[$code_etab_csv]['ce_id'];
                    $enquete_id = $ce_map[$code_etab_csv]['enquete_id'];
                } elseif ($code_etab_csv === '') {
                    $sans_etab++; $ligne++; continue; // ignorer les lignes sans établissement
                } else {
                    $ce_id      = $ce_id_defaut; // fallback
                    $enquete_id = $cfg['enquete_id'];
                }

                // --- Colonnes avec potentiel split par virgule dans le CSV ---
                // Col 7+8 : "Dans ta classe, tu es?"
                $statut_classe_raw = $d[7] . ' ' . $d[8];
                // Col 12+13 : "Dans ta maison, il y'a"
                $situation_raw = $d[12] . ' ' . $d[13];
                // Col 14+15 : "As-tu déjà fumé..."
                $tabac_exp_raw = $d[14] . ' ' . $d[15];
                // Col 17+18 : jours fumé 30j
                $jours30_raw = $d[17] . ' ' . $d[18];
                // Col 20+21 : tabac sans fumée
                $sf_raw = $d[20] . ' ' . $d[21];
                // Col 22+23 : tentative arrêt
                $arret_raw = $d[22] . ' ' . $d[23];
                // Col 25+26+27 : passif maison
                $passif_maison_raw = $d[25] . ' ' . $d[26] . ' ' . $d[27];
                // Col 28+29+30+31 : passif public
                $passif_pub_raw = $d[28] . ' ' . $d[29] . ' ' . $d[30] . ' ' . $d[31];
                // Col 32+33 : vu fumer école
                $ecole_raw = $d[32] . ' ' . $d[33];
                // Col 35+36 : refus achat
                $refus_raw = $d[35] . ' ' . $d[36];
                // Col 37+38 : forme achat
                $forme_raw = $d[37] . ' ' . $d[38];
                // Col 39+40 : messages anti-tabac
                $msg_raw = $d[39] . ' ' . $d[40];
                // Col 41+42 : mises en garde
                $guard_raw = $d[41] . ' ' . $d[42];
                // Col 43+44 : enseignement
                $ens_raw = $d[43] . ' ' . $d[44];
                // Col 45+46 : pub tabac
                $pub_raw = $d[45] . ' ' . $d[46];
                // Col 49+50 : type e-cig
                $ecig_type_raw = $d[49] . ' ' . $d[50];

                // --- Parsing ---
                $horodateur = null;
                if (!empty($d[0])) {
                    $ts = strtotime(str_replace('/', '-', $d[0]));
                    if ($ts) $horodateur = date('Y-m-d H:i:s', $ts);
                }

                $sexe    = csvSexe($d[9]);
                $age     = csvAge($d[6]);
                $classe  = csvClasse($d[5]);

                $statut_classe = null;
                $sc = strtolower($statut_classe_raw);
                if (strpos($sc, 'nouveau') !== false) $statut_classe = 'nouveau';
                elseif (strpos($sc, 'redoublant') !== false) $statut_classe = 'redoublant';
                elseif (strlen(trim($statut_classe_raw)) > 0) $statut_classe = 'autre';

                $tabac_exp   = csvBool($tabac_exp_raw) ? 1 : 0;
                // "Je n'ai jamais essayé…" = 0
                if (stripos($tabac_exp_raw, 'jamais') !== false) $tabac_exp = 0;
                elseif (!empty(trim($tabac_exp_raw))) $tabac_exp = 1;

                $age_init    = csvAgeInit($d[16]);
                $jours30     = trim($jours30_raw);
                $nb_par_jour = trim($d[19]);
                $fumeur_actif = 0;
                if (!empty($jours30) && $jours30 !== '0' && stripos($jours30, 'jamais') === false && stripos($jours30, 'n\'ai pas') === false && $jours30 !== '' ) {
                    $fumeur_actif = 1;
                }

                $sans_fumee   = 0;
                if (stripos($sf_raw, 'jamais') === false && !empty(trim($sf_raw)) && csvBool($sf_raw)) $sans_fumee = 1;
                if (stripos($sf_raw, 'oui') !== false) $sans_fumee = 1;

                $tentative    = 0;
                if (stripos($arret_raw, 'jamais') === false && stripos($arret_raw, 'oui') !== false) $tentative = 1;
                if (stripos($arret_raw, 'oui') !== false) $tentative = 1;

                $aide_arret   = trim($d[24]);

                $raison_fumer = trim($d[34]);

                $refus_age = 0;
                if (stripos($refus_raw, 'oui') !== false || stripos($refus_raw, 'n\'a pas') !== false) {
                    $refus_age = (stripos($refus_raw, "n'a pas emp") !== false) ? 0 : 1;
                }
                // "Non, mon âge ne m'a pas empêché" = 0, "Oui" = 1
                if (stripos($refus_raw, 'non') !== false && stripos($refus_raw, 'emp') !== false) $refus_age = 0;
                if (stripos($refus_raw, 'oui') !== false && stripos($refus_raw, 'refus') !== false) $refus_age = 1;

                $forme_achat  = trim($forme_raw);
                // Nettoyer "Je n'ai pas essayé d'acheter..."
                if (stripos($forme_achat, "n'ai pas") !== false || stripos($forme_achat, 'pas essay') !== false) $forme_achat = '';

                $passif_maison = trim($passif_maison_raw);
                $passif_pub    = trim($passif_pub_raw);

                $passif_expose = 0;
                // Exposé si maison > 0 ou public > 0
                if (!empty($passif_maison) && $passif_maison !== '0') $passif_expose = 1;

                $ecole = 0;
                if (stripos($ecole_raw, 'oui') !== false) $ecole = 1;

                $msg_antitabac = 0;
                if (stripos($msg_raw, 'oui') !== false) $msg_antitabac = 1;

                $mises_garde = trim($guard_raw);

                $ens = 0;
                if (stripos($ens_raw, 'oui') !== false) $ens = 1;

                $pub = null;
                if (stripos($pub_raw, 'oui') !== false) $pub = 1;
                elseif (stripos($pub_raw, 'non') !== false) $pub = 0;

                $offre = 0;
                if (stripos($d[47], 'oui') !== false) $offre = 1;

                $ecig_entendu = 0;
                if (stripos($d[48], 'oui') !== false) $ecig_entendu = 1;

                $ecig_type  = trim($ecig_type_raw);
                $ecig_usage = trim($d[52]);
                if ($ecig_usage === 'Je n\'ai jamais utilisé' || stripos($ecig_usage, 'jamais') !== false) $ecig_usage = '';

                $chicha_exp = 0;
                if (stripos($d[51], 'oui') !== false) $chicha_exp = 1;
                $chicha_actif = 0;
                if (stripos($d[52], 'quotidien') !== false || stripos($d[52], 'semaine') !== false || stripos($d[52], 'essayé') !== false) $chicha_actif = 1;

                $hallucino = 0;
                if (stripos($d[53], 'oui') !== false) $hallucino = 1;
                $hallucino_type = trim(($d[54] ?? '') . ' ' . ($d[55] ?? ''));

                // Dériver Puff/VAPE depuis cig_electronique_type (col 49+50)
                $ecig_type_lower = strtolower($ecig_type);
                $hallucino_lower = strtolower($hallucino_type);
                $ecig_actif_now  = (stripos($ecig_usage, 'utilise actuellement') !== false);

                $puff_exp   = (strpos($ecig_type_lower,'puff') !== false || strpos($hallucino_lower,'puff') !== false) ? 1 : 0;
                $puff_actif = ($ecig_actif_now && $puff_exp) ? 1 : 0;

                $vape_exp   = (strpos($ecig_type_lower,'vape') !== false || strpos($hallucino_lower,'vape') !== false) ? 1 : 0;
                $vape_actif = ($ecig_actif_now && $vape_exp) ? 1 : 0;

                // Dériver Kobolo/Cannabis et autres depuis substance_hallucinogene_type (col 54+55)
                $kobolo_exp   = (strpos($hallucino_lower,'kobolo') !== false || strpos($hallucino_lower,'tramadol') !== false) ? 1 : 0;
                $kobolo_actif = ($hallucino && $kobolo_exp) ? 1 : 0;

                $cannabis_exp   = (strpos($hallucino_lower,'cannabis') !== false || strpos($hallucino_lower,'chanvre') !== false || strpos($hallucino_lower,'canabis') !== false || strpos($hallucino_lower,'weed') !== false || strpos($hallucino_lower,'marijuana') !== false) ? 1 : 0;
                $cannabis_actif = ($hallucino && $cannabis_exp) ? 1 : 0;

                $sirop    = ($hallucino && strpos($hallucino_lower,'sirop') !== false) ? 1 : 0;
                $marijuana= ($hallucino && strpos($hallucino_lower,'marijuana') !== false) ? 1 : 0;
                $cocaine  = ($hallucino && (strpos($hallucino_lower,'coca') !== false)) ? 1 : 0;
                $heroine  = ($hallucino && (strpos($hallucino_lower,'hero') !== false || strpos($hallucino_lower,'héro') !== false)) ? 1 : 0;
                $mdma     = ($hallucino && (strpos($hallucino_lower,'mdma') !== false || strpos($hallucino_lower,'ecstasy') !== false)) ? 1 : 0;
                $solvants = ($hallucino && (strpos($hallucino_lower,'colle') !== false || strpos($hallucino_lower,'solvant') !== false)) ? 1 : 0;

                $code_recenseur = trim($d[57] ?? '');

                // Vérification doublon
                if ($doublons === 'ignorer' && !empty($horodateur)) {
                    // Doublon = même horodateur dans TOUTE la campagne (pas seulement l'enquête)
                    $chk = $pdo->prepare("
                        SELECT re.id FROM reponses_eleves re
                        JOIN campagne_etablissements ce ON re.campagne_etablissement_id = ce.id
                        WHERE ce.campagne_id = ? AND re.horodateur = ? LIMIT 1");
                    $chk->execute([$campagne_id, $horodateur]);
                    if ($chk->fetch()) { $ignores++; $ligne++; continue; }
                }
                // Mode 'tout_inserer' : aucune vérification, on passe directement à l'INSERT

                try {
                    $stmt_ins->execute([
                        $enquete_id, $ce_id, $horodateur,
                        trim($d[2]), trim($d[3]), trim($d[4]),
                        $classe, trim($d[6]), $statut_classe,
                        $sexe, $age,
                        trim($d[10]), trim($d[11]), trim($situation_raw),
                        $tabac_exp, $age_init, $jours30, $nb_par_jour,
                        $fumeur_actif,
                        $sans_fumee, $tentative, $aide_arret,
                        $raison_fumer, $forme_achat, $refus_age,
                        $passif_maison, $passif_pub,
                        $passif_expose, $ecole,
                        $msg_antitabac, $mises_garde,
                        $ens, $pub, $offre,
                        $ecig_entendu, $ecig_type, $ecig_usage,
                        $chicha_exp, $chicha_actif,
                        $puff_exp, $puff_actif,
                        $vape_exp, $vape_actif,
                        $kobolo_exp, $kobolo_actif,
                        $cannabis_exp, $cannabis_actif,
                        $sirop, $marijuana, $cocaine, $heroine, $mdma, $solvants,
                        $hallucino, $hallucino_type,
                        $code_recenseur,
                    ]);
                    $importes++;
                } catch (PDOException $e) {
                    $erreurs_import[] = "Ligne $ligne: " . $e->getMessage();
                    if (count($erreurs_import) >= 20) break;
                }
                $ligne++;
            }
            fclose($handle);

            if (count($erreurs_import) === 0) {
                $pdo->commit();
                unlink($fichier);
                unset($_SESSION['gf_import']);
                $msg_succes = "$importes réponses importées avec succès.";
                if ($ignores > 0)   $msg_succes .= " | $ignores doublons ignorés.";
                if ($sans_etab > 0) $msg_succes .= " | $sans_etab lignes ignorées (établissement vide dans le CSV).";
                $succes[] = $msg_succes;

                // Mettre à jour statut enquête
                $pdo->prepare("UPDATE enquetes SET statut='soumis' WHERE id=?")->execute([$enquete_id]);
                $mode = 'termine';
            } else {
                $pdo->rollBack();
                $erreurs = array_merge(["Import annulé — erreurs détectées :"], array_slice($erreurs_import, 0, 15));
                if (count($erreurs_import) > 15) $erreurs[] = '... et ' . (count($erreurs_import)-15) . ' autres.';
                $mode = 'form';
            }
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
    <title>Import Google Forms — <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
</head>
<body>
<?php include __DIR__ . '/../../includes/navbar.php'; ?>
<div class="container-fluid">
<div class="row">
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<main class="col-12 col-md px-md-4 py-4">

<div class="d-flex justify-content-between align-items-center pb-2 mb-4 border-bottom">
    <h1 class="h2"><i class="bi bi-file-earmark-spreadsheet text-success"></i> Import Google Forms → Réponses élèves</h1>
    <a href="<?= url('pages/enquetes/liste.php') ?>" class="btn btn-outline-secondary btn-sm">Retour</a>
</div>

<?php if ($flash): ?>
<div class="alert alert-<?= $flash['type'] ?>"><?= $flash['text'] ?></div>
<?php endif; ?>
<?php foreach ($erreurs as $e): ?>
<div class="alert alert-danger py-2"><i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($e) ?></div>
<?php endforeach; ?>
<?php foreach ($succes as $s): ?>
<div class="alert alert-success py-2"><i class="bi bi-check-circle"></i> <?= htmlspecialchars($s) ?></div>
<?php endforeach; ?>

<?php if ($mode === 'termine'): ?>
<!-- SUCCÈS -->
<div class="card shadow-sm border-success">
    <div class="card-body text-center py-5">
        <i class="bi bi-check-circle-fill text-success" style="font-size:3rem"></i>
        <h3 class="mt-3">Import terminé avec succès</h3>
        <div class="mt-3">
            <a href="<?= url('pages/enquetes/liste-questionnaires.php') ?>" class="btn btn-primary me-2"><i class="bi bi-list"></i> Voir les réponses</a>
            <a href="<?= url('pages/rapports/global.php') ?>" class="btn btn-success"><i class="bi bi-bar-chart"></i> Rapport global</a>
        </div>
    </div>
</div>

<?php elseif ($mode === 'preview'): ?>
<!-- PREVIEW -->
<?php $cfg = $_SESSION['gf_import']; ?>
<div class="alert alert-info">
    <i class="bi bi-info-circle"></i>
    <strong><?= $cfg['total'] ?> lignes</strong> détectées dans le fichier.
    Vérifiez l'aperçu ci-dessous puis confirmez l'import.
</div>
<div class="card shadow-sm mb-3">
    <div class="card-header bg-white"><small class="fw-bold">Aperçu — 10 premières lignes</small></div>
    <div class="table-responsive">
        <table class="table table-sm table-bordered mb-0" style="font-size:.75rem">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Date</th><th>Zone</th><th>Localité</th><th>Établissement</th>
                    <th>Classe</th><th>Sexe</th><th>Prof. Père</th><th>Prof. Mère</th>
                    <th>Tabac exp.</th><th>Fumeur actif</th><th>Chicha</th>
                    <th>Passif exposé</th><th>Halluci.</th><th>Raison fumer</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($preview as $i => $d): ?>
            <?php while (count($d) < 59) $d[] = ''; ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><?= htmlspecialchars($d[0]) ?></td>
                <td><?= htmlspecialchars($d[2]) ?></td>
                <td><?= htmlspecialchars($d[3]) ?></td>
                <td><?= htmlspecialchars($d[4]) ?></td>
                <td><?= htmlspecialchars($d[5]) ?></td>
                <td><?= htmlspecialchars($d[9]) ?></td>
                <td><?= htmlspecialchars($d[10]) ?></td>
                <td><?= htmlspecialchars($d[11]) ?></td>
                <td><?= htmlspecialchars($d[14].$d[15]) ?></td>
                <td><?= htmlspecialchars($d[17].$d[18]) ?></td>
                <td><?= htmlspecialchars($d[51]) ?></td>
                <td><?= htmlspecialchars($d[25]) ?></td>
                <td><?= htmlspecialchars($d[53]) ?></td>
                <td><?= htmlspecialchars(mb_substr($d[34], 0, 40)) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<form method="POST">
    <input type="hidden" name="action" value="import">
    <?= csrf_field() ?? '' ?>
    <div class="d-flex gap-2">
        <button class="btn btn-success btn-lg"><i class="bi bi-cloud-upload"></i> Confirmer l'import (<?= $cfg['total'] ?> lignes)</button>
        <a href="<?= url('pages/enquetes/import-google-forms.php') ?>" class="btn btn-outline-secondary">Annuler</a>
    </div>
</form>

<?php else: ?>
<!-- Aide contextuelle import -->
<div class="alert alert-light border shadow-sm mb-3 py-2">
    <div class="d-flex align-items-start gap-2">
        <i class="bi bi-lightbulb-fill text-warning fs-5 flex-shrink-0 mt-1"></i>
        <div class="small">
            <strong>Comment importer depuis Google Forms ?</strong>
            <ol class="mb-0 mt-1 ps-3">
                <li>Ouvrez votre Google Forms → Onglet <strong>Réponses</strong> → icône Google Sheets</li>
                <li>Dans Google Sheets : <strong>Fichier → Télécharger → CSV</strong></li>
                <li>Sélectionnez la campagne et l'enquête ci-dessous, puis uploadez le fichier CSV</li>
                <li>Vérifiez l'aperçu des 10 premières lignes avant de confirmer</li>
            </ol>
        </div>
        <button type="button" class="btn-close btn-sm ms-auto flex-shrink-0" data-bs-dismiss="alert"></button>
    </div>
    <div class="mt-2 small text-muted">
        <i class="bi bi-exclamation-triangle me-1 text-warning"></i>
        Le fichier doit être exporté <strong>sans modification</strong> depuis Google Forms.
        Tout changement dans les intitulés des colonnes peut empêcher le mapping automatique.
    </div>
</div>

<!-- FORMULAIRE -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white">
        <small class="fw-bold"><i class="bi bi-info-circle text-primary"></i>
        Ce formulaire importe les réponses individuelles issues du formulaire Google
        <em>"Enquête Nationale de Prévalence du Tabac et les Drogues en Milieu Scolaire"</em>.
        </small>
    </div>
    <div class="card-body">
        <div class="alert alert-warning py-2 small">
            <strong>Colonnes gérées :</strong> Horodateur · Zone · Localité · Établissement · Classe · Tranche d'âge · Sexe ·
            Profession Père/Mère · Situation familiale · Tabac (expérimentation, âge init., jours/30, cig./jour, fumeur actif) ·
            Tabac sans fumée · Tentative arrêt · Aide arrêt · <strong>Raison de fumer</strong> ·
            <strong>Forme d'achat (unité/paquet…)</strong> · Refus achat (âge) · Passif maison/public ·
            <strong>Vu fumer dans l'école</strong> · Messages anti-tabac · Mises en garde · Enseignement ·
            Pub tabac · Offre gratuite · E-cigarette (connu/type/usage) · Chicha · Hallucinogènes · Code recenseur.
            <br><strong class="text-success">Note :</strong> Puff et VAPE sont dérivés de la colonne <em>"type d&apos;e-cigarette utilisée"</em>. Kobolo et Cannabis sont dérivés de <em>"laquelle (substance hallucinogène)"</em>.
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="upload">
            <div class="row g-3">
                <div class="col-12 col-md-5">
                    <label class="form-label fw-bold">Campagne <span class="text-danger">*</span></label>
                    <select name="campagne_id" id="selCampagne" class="form-select" required onchange="this.form.submit()">
                        <option value="">— Sélectionner —</option>
                        <?php foreach ($campagnes as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $campagne_id==$c['id']?'selected':'' ?>>
                            <?= nettoyer($c['titre']) ?> (<?= $c['annee'] ?>) — <?= $c['province_nom'] ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-5">
                    <label class="form-label fw-bold">Enquête liée <span class="text-danger">*</span></label>
                    <select name="enquete_id" class="form-select" required <?= empty($enquetes)?'disabled':'' ?>>
                        <option value="">— Sélectionner une campagne d'abord —</option>
                        <?php foreach ($enquetes as $e): ?>
                        <option value="<?= $e['id'] ?>"><?= nettoyer($e['code']) ?> — <?= nettoyer($e['etab_nom']) ?> (<?= $e['statut'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($campagne_id && empty($enquetes)): ?>
                    <div class="form-text text-danger">Aucune enquête pour cette campagne.
                        <a href="<?= url('pages/enquetes/creer.php') ?>?campagne_id=<?= $campagne_id ?>">En créer une</a>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label fw-bold">Doublons</label>
                    <select name="doublons" class="form-select">
                        <option value="ignorer">Ignorer les doublons</option>
                        <option value="ecraser">Écraser les doublons</option>
                        <option value="tout_inserer">Tout insérer (sans vérif.)</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label fw-bold">Fichier CSV Google Forms <span class="text-danger">*</span></label>
                    <input type="file" name="fichier" class="form-control" accept=".csv" required>
                    <div class="form-text">Exportez directement depuis Google Sheets → Fichier → Télécharger → CSV. Encodage UTF-8.</div>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary" <?= empty($enquetes)?'disabled':'' ?>>
                        <i class="bi bi-upload"></i> Charger et prévisualiser
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Guide colonnes -->
<div class="card shadow-sm">
    <div class="card-header bg-white"><small class="fw-bold"><i class="bi bi-question-circle"></i> Correspondance des colonnes</small></div>
    <div class="table-responsive">
        <table class="table table-sm table-bordered mb-0" style="font-size:.8rem">
            <thead class="table-dark"><tr><th>Col. CSV</th><th>Question Google Forms</th><th>Colonne BDD</th></tr></thead>
            <tbody>
            <?php
            $guide = [
                ['0', 'Horodateur', 'horodateur'],
                ['2', 'Zone', 'zone'],
                ['3', 'Localité', 'localite'],
                ['4', 'Etablissement', 'etablissement_code'],
                ['5', 'Classe', 'classe'],
                ['6', "Tranche d'âge", 'tranche_age / age'],
                ['7-8', 'Dans ta classe, tu es?', 'statut_classe'],
                ['9', 'Sexe', 'sexe'],
                ['10', 'Profession du Père', 'profession_pere'],
                ['11', 'Profession de la Mère', 'profession_mere'],
                ['12-13', "Dans ta maison, il y'a", 'situation_familiale'],
                ['14-15', "As-tu déjà fumé ou essayé de fumer des cigarettes?", 'tabac_experimente'],
                ['16', "Âge à la première cigarette", 'tabac_age_initiation'],
                ['17-18', "Jours fumé (30 derniers jours)", 'tabac_jours_30 / tabac_fumeur_actif'],
                ['19', "Cigarettes par jour", 'tabac_nb_par_jour'],
                ['20-21', "Tabac sans fumée", 'tabac_sans_fumee'],
                ['22-23', "Tentative d'arrêt", 'tabac_tentative_arret'],
                ['24', "Aide à l'arrêt", 'tabac_aide_arret'],
                ['25-27', "Jours fumée dans la maison", 'tabagisme_passif_maison_jours / tabagisme_passif_expose'],
                ['28-31', "Jours fumée en public", 'tabagisme_passif_public_jours'],
                ['32-33', "Vu fumer dans l'enceinte de l'école", 'tabagisme_ecole'],
                ['34', "Qu'est ce qui t'a emmené à fumer?", 'tabac_raison'],
                ['35-36', "Refus de vente (âge)", 'tabac_achat_refuse_age'],
                ['37-38', "Forme d'achat des cigarettes", 'tabac_achat_forme'],
                ['39-40', "Messages anti-tabac vus", 'messages_anti_tabac'],
                ['41-42', "Mises en garde sur paquets", 'mises_en_garde_paquets'],
                ['43-44', "Enseignement tabac à l'école", 'enseignement_tabac'],
                ['45-46', "Publicité tabac points de vente", 'pub_tabac_point_vente'],
                ['47', "Offre gratuite de tabac", 'offre_gratuite_tabac'],
                ['48', "Entendu parler de cigarette électronique", 'cig_electronique_entendu'],
                ['49-50', "Type d'e-cigarette utilisée", 'cig_electronique_type'],
                ['51', "Déjà utilisé la chicha", 'chicha_experimente / chicha_fumeur_actif'],
                ['52', "Usage de la cigarette électronique", 'cig_electronique_usage'],
                ['53', "Substance hallucinogène", 'substance_hallucinogene'],
                ['54-55', "Laquelle?", 'substance_hallucinogene_type'],
                ['57', "Code du recenseur", 'code_recenseur'],
                ['49-50', 'Puff / VAPE (dérivé de type e-cig)', 'puff_experimente / puff_fumeur_actif / vape_experimente / vape_fumeur_actif'],
                ['54-55', 'Kobolo / Cannabis (dérivé de substance hallucinogène)', 'kobolo_experimente / kobolo_consommateur_actif / cannabis_experimente / cannabis_consommateur_actif'],
            ];
            foreach ($guide as [$col, $q, $bdd]): ?>
            <tr>
                <td class="text-center fw-bold"><?= $col ?></td>
                <td><?= htmlspecialchars($q) ?></td>
                <td><code><?= htmlspecialchars($bdd) ?></code></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

</main>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= APP_URL ?>/assets/js/main.js"></script>
</body>
</html>
