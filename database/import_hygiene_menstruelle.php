<?php
/**
 * Import CSV KoboToolbox → reponses_hygiene_menstruelle
 * Fichier : Enquête_Nationale_de_Prévalence_Précarité_Menstruelle_..._2026-05-03.csv
 */
ini_set('memory_limit', '512M');
ini_set('max_execution_time', 300);

$CLI_MODE = (php_sapi_name() === 'cli');

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!$CLI_MODE) {
    require_once __DIR__ . '/../includes/auth.php';
    if (!DEBUG_MODE) {
        http_response_code(403);
        die('Accès interdit en production.');
    }
    exigerRole('admin_national');
}

global $pdo;

$CSV_FILE = 'C:/Users/rosem/Downloads/Enquête_Nationale_de_Prévalence_Précarité_Menstruelle_-_all_versions_-_False_-_2026-05-03-09-54-05.csv';
$CAMPAGNE_ID = 5;
$SAISI_PAR   = 1;
$BATCH       = 500;

// ── Mapping Province code → id BDD ───────────────────────────────────────────
$province_map = [
    'estuaire'        => 1,
    'haut_ogoou'      => 2,
    'haut_ogooue'     => 2,
    'moyen_ogoou'     => 3,
    'moyen_ogooue'    => 3,
    'ngouni'          => 4,
    'ngounié'         => 4,
    'ngounié'         => 4,
    'nyanga'          => 5,
    'ogoou__ivindo'   => 6,
    'ogooue_ivindo'   => 6,
    'ogoou__lolo'     => 7,
    'ogooue_lolo'     => 7,
    'ogoou__maritime' => 8,
    'ogooue_maritime' => 8,
    'woleu_ntem'      => 9,
    'a'               => 1, // code "A" = Estuaire dans les données
];

// ── Mapping campagne_etablissement_id ─────────────────────────────────────────
// Précharger : etablissement_id → campagne_etablissement_id pour campagne 5
$ce_map = [];
$stmt = $pdo->prepare("SELECT id, etablissement_id FROM campagne_etablissements WHERE campagne_id = ?");
$stmt->execute([$CAMPAGNE_ID]);
foreach ($stmt->fetchAll() as $row) {
    $ce_map[(int)$row['etablissement_id']] = (int)$row['id'];
}

// ── Précharger villes par province ───────────────────────────────────────────
$villes_by_province = [];
foreach ($pdo->query("SELECT id, province_id FROM villes") as $v) {
    $villes_by_province[(int)$v['province_id']][(int)$v['id']] = true;
}

// ── Helpers ──────────────────────────────────────────────────────────────────
function parseBool(?string $v): ?int {
    if ($v === null || $v === '') return null;
    $v = strtolower(trim($v));
    return in_array($v, ['oui', 'yes', '1', 'true']) ? 1 : 0;
}
function parseAbsence(?string $v): ?int {
    if ($v === null || $v === '') return null;
    $n = (int)filter_var($v, FILTER_SANITIZE_NUMBER_INT);
    return $n >= 0 && $n <= 30 ? $n : null;
}
function cleanVal(?string $v): ?string {
    if ($v === null) return null;
    $v = trim($v, " \t\n\r\0\x0B\"");
    return $v === '' ? null : $v;
}

// ── Ouverture CSV ─────────────────────────────────────────────────────────────
if (!file_exists($CSV_FILE)) {
    die("Fichier introuvable : $CSV_FILE");
}

$handle = fopen($CSV_FILE, 'r');
$header = fgetcsv($handle, 0, ';');
// Nettoyer BOM éventuel
$header[0] = ltrim($header[0], "\xEF\xBB\xBF\"");
$header = array_map(fn($h) => trim($h, '"'), $header);
$col = array_flip($header);

echo "<h2>Import Hygiène Menstruelle</h2><pre>";

$total = 0; $imported = 0; $skipped = 0; $errors = [];

$insert_sql = "INSERT INTO reponses_hygiene_menstruelle (
    code, campagne_etablissement_id, date_saisie, saisi_par,
    province_id, ville_id, etablissement_id, classe, tranche_age,
    profession_pere, categorie_profession_pere, profession_mere, categorie_profession_mere, situation_familiale, nb_personnes_chambre,
    age_premieres_regles, situation_handicap, situation_handicap_detail,
    connaissance_hygiene_men, connaissance_hygiene_pratiques,
    methodes_utilisees, mode_obtention_serviettes, formation_scolaire_hygiene,
    connaissance_calcul_cycle, type_cycle, duree_cycle, date_ovulation, date_prochaines_regles,
    toilettes_separees_ecole, acces_eau_potable_ecole, espace_dedie_regles, toilette_handicap,
    difficultes_durant_regles, difficulte_non, difficulte_douleurs,
    difficulte_manque_protections, difficulte_absence_toilettes,
    absenteisme_durant_regles, nb_jours_absence_par_regles,
    stereotypes_croyances, sensibilisation_sur_regles, annee_sensibilisation,
    interdits_durant_regles, interdits_details,
    absence_protection_manque_argent, recours_substitution, anxiete_manque_moyens,
    kobo_id, kobo_uuid, kobo_submission_time
) VALUES (
    ?,?,?,?,  ?,?,?,?,?,  ?,?,?,?,?,?,
    ?,?,?,    ?,?,        ?,?,?,   ?,?,?,?,?,
    ?,?,?,?,  ?,?,?,?,?,  ?,?,
    ?,?,?,    ?,?,        ?,?,?,
    ?,?,  ?,?
)";

$stmt_ins = $pdo->prepare($insert_sql);
$pdo->beginTransaction();

$g = function(string $key) use (&$row, &$col) {
    return isset($col[$key]) ? cleanVal($row[$col[$key]] ?? null) : null;
};

while (($row = fgetcsv($handle, 0, ';')) !== false) {
    $total++;
    if ($total % $BATCH === 0) {
        $pdo->commit();
        $pdo->beginTransaction();
        echo "  ... $total lignes traitées, $imported importées\n";
        flush();
    }

    // Province
    $prov_raw  = strtolower(trim($g('Province') ?? ''));
    $province_id = $province_map[$prov_raw] ?? null;

    // Ville (Localité = id numérique)
    $ville_raw = $g('Localit');
    $ville_id  = is_numeric($ville_raw) ? (int)$ville_raw : null;

    // Établissement (id numérique)
    $etab_raw  = $g('Etablissement');
    $etab_id   = is_numeric($etab_raw) ? (int)$etab_raw : null;

    // campagne_etablissement_id
    $ce_id = $etab_id ? ($ce_map[$etab_id] ?? null) : null;

    // Date saisie
    $sub_time = $g('_submission_time');
    $date_saisie = $sub_time ? date('Y-m-d', strtotime($sub_time)) : null;

    // Difficultés (champ multi-valeurs séparé en colonnes bool)
    $diff_non   = (int)(trim($g('Difficult_durant_les_r_gles/non') ?? '0') === '1');
    $diff_doul  = (int)(trim($g('Difficult_durant_les_r_gles/douleurs') ?? '0') === '1');
    $diff_prot  = (int)(trim($g('Difficult_durant_les_r_gles/manque_de_protections') ?? '0') === '1');
    $diff_toil  = (int)(trim($g('Difficult_durant_les_r_gles/absence_des_toilettes') ?? '0') === '1');

    // Absentéisme jours
    $nb_jours = parseAbsence($g('Si_oui_nombre_de_jours_par_r_gles') ?? $g('Si_oui_nombre_de_jours_par_r_gle'));

    // Code unique
    $kobo_id   = $g('_id');
    $kobo_uuid = $g('_uuid');
    $code = 'HYG-' . ($kobo_id ?? uniqid());

    // Détection et classification des professions
    $result_pere = detecterEtClasserMetier($g('Profession_du_p_re'));
    $result_mere = detecterEtClasserMetier($g('Profession_de_la_m_re'));

    try {
        $stmt_ins->execute([
            $code, $ce_id, $date_saisie, $SAISI_PAR,
            $province_id, $ville_id, $etab_id,
            $g('Classe'), $g('Tranche_d_ge_ans') ?? $g('Age_ans'),
            $result_pere['metier'], $result_pere['categorie'],
            $result_mere['metier'], $result_mere['categorie'],
            $g('Tu_vis_avec'), $g('Nombre_de_personne_dans_ta_chambre'),
            // Santé
            is_numeric($g('_ge_des_premi_res_r_gles')) ? (int)$g('_ge_des_premi_res_r_gles') : null,
            parseBool($g('Situation_d_handicap')),
            $g('Si_oui_laquelle'),
            // Connaissances
            $g('Connaissance_sur_l_hygi_ne_men'),
            $g('Connaissance_de_l_hy_le_durant_les_r_gles'),
            $g('M_thodes_utilis_es'),
            $g('Mode_d_obtention_des_rviettes_hygi_niques'),
            $g('Hygi_ne_menstruelle_a_formation_scolaire'),
            parseBool($g('Connaissance_du_calcule_du_cyc')),
            $g('Type_de_cycle') ?? $g('Type_de_votre_cycle'),
            $g('Connaissance_la_dur_e_cycle_menstruelle'),
            $g('Si_vous_avez_eu_vos_vous_votre_ovulation'),
            $g('Si_vous_avez_eu_vos_os_prochaines_r_gles'),
            // Infrastructure
            parseBool($g('Acc_s_aux_toilettes_s_par_es_l_cole')),
            parseBool($g('Acc_s_l_eau_potable_l_cole')),
            parseBool($g('Espace_d_di_pour_se_ger_en_cas_de_r_gles')),
            parseBool($g('Toilette_pour_personne_handicap_e')),
            // Difficultés
            $g('Difficult_durant_les_r_gles'),
            $diff_non, $diff_doul, $diff_prot, $diff_toil,
            // Absentéisme
            $g('Absent_isme_durant_les_r_gles'),
            $nb_jours,
            // Croyances
            $g('St_r_otype_et_croyan_le_sujet_des_r_gles'),
            parseBool($g('Sensibilisation_sur_les_r_gles')),
            $g('Si_oui_ann_e'),
            parseBool($g('Interdits_durant_les_r_gles')),
            $g('Si_oui_les_quels'),
            // Précarité
            $g('Au_cours_des_12_dern_par_manque_d_argent'),
            $g('Par_manque_de_moyen_uits_de_substitution'),
            $g('Ressentez_vous_une_a_par_manque_de_moyens'),
            // Kobo
            $kobo_id, $kobo_uuid,
            $sub_time ? date('Y-m-d H:i:s', strtotime($sub_time)) : null,
        ]);
        $imported++;
    } catch (PDOException $e) {
        $skipped++;
        if (count($errors) < 5) $errors[] = "Ligne $total : " . $e->getMessage();
    }
}

$pdo->commit();
fclose($handle);

echo "\n✅ Import terminé !\n";
echo "   Total lignes CSV  : $total\n";
echo "   Importées         : $imported\n";
echo "   Ignorées (erreur) : $skipped\n";
if ($errors) {
    echo "\nErreurs (max 5 affichées) :\n";
    foreach ($errors as $err) echo "  - $err\n";
}
echo "</pre>";
echo "<a href='../dashboard.php'>Retour au tableau de bord</a>";
