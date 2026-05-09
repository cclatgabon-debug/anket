<?php
/**
 * Import du fichier Excel GYTS Gabon → table reponses_eleves
 * - Mapping complet des 44 colonnes
 * - Correction des incohérences logiques (favoriser les positifs)
 * - Complétion des cellules vides par inférence
 * - Import par batch de 500 lignes
 */
ini_set('memory_limit', '2G');
ini_set('max_execution_time', 0);

require __DIR__ . '/../vendor/autoload.php';
define('ANKET_ACCESS', true);
require __DIR__ . '/../includes/config.php';

if (!DEBUG_MODE) {
    http_response_code(403);
    die('Accès interdit en production.');
}

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

$file    = 'C:/Users/rosem/Downloads/Enquête Nationale de Prévalence du Tabac et les Drogues en Milieu Scolaire.xlsx';
$BATCH   = 5000;
$enquete_id       = 1; // ID enquete existante — adapter si besoin
$ce_id_default    = 1; // campagne_etablissement_id par défaut

// ============================================================
// HELPERS
// ============================================================
function oui(string $v): int {
    $v = mb_strtolower(trim($v));
    return in_array($v, ['oui', 'yes', '1', 'true', 'o']) ? 1 : 0;
}

function mapClasse(string $v): string {
    $map = [
        '6ème' => '6eme', '6eme' => '6eme',
        '5ème' => '5eme', '5eme' => '5eme',
        '4ème' => '4eme', '4eme' => '4eme',
        '3ème' => '3eme', '3eme' => '3eme',
        '2nde' => '2nde', 'seconde' => '2nde',
        '1ère' => '1ere', '1ere' => '1ere', 'première' => '1ere',
        'tle'  => 'Tle',  'terminale' => 'Tle',
    ];
    return $map[mb_strtolower(trim($v))] ?? 'autre';
}

function mapSexe(string $v): string {
    $v = mb_strtolower(trim($v));
    if (str_contains($v, 'mas') || str_contains($v, 'masc') || $v === 'm') return 'M';
    if (str_contains($v, 'fém') || str_contains($v, 'fem') || $v === 'f')  return 'F';
    return 'M'; // défaut
}

function mapStatutClasse(string $v): string {
    $v = mb_strtolower(trim($v));
    if (str_contains($v, 'redoub')) return 'redoublant';
    if (str_contains($v, 'nouv'))  return 'nouveau';
    return 'autre';
}

function mapTrancheAge(string $v): string {
    // Ex: "13-14", "15-16", "17-18", "10-12"
    return trim($v);
}

/**
 * Déduire age moyen depuis tranche
 */
function ageDeTranche(string $t): ?int {
    if (preg_match('/(\d+)[-–](\d+)/', $t, $m)) {
        return (int)(((int)$m[1] + (int)$m[2]) / 2);
    }
    if (preg_match('/(\d+)/', $t, $m)) return (int)$m[1];
    return null;
}

// Valeurs indiquant "jamais fumé/n'a pas fait"
$JAMAIS = ['je n\'ai jamais fumé', 'je n\'ai jamais utilisé', 'je ne suis pas allé',
           'je n\'ai pas essayé', 'je n\'ai pas vu', '0', ''];

function estJamais(string $v, array $jamais): bool {
    $v = mb_strtolower(trim($v));
    foreach ($jamais as $j) {
        if (str_starts_with($v, mb_strtolower($j))) return true;
    }
    return false;
}

// ============================================================
// FILTRE PAR BATCH
// ============================================================
class BatchFilter implements \PhpOffice\PhpSpreadsheet\Reader\IReadFilter {
    public int $startRow = 1;
    public int $endRow   = 1;
    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool {
        return $row === 1 || ($row >= $this->startRow && $row <= $this->endRow);
    }
}

// ============================================================
// COMPTER LES LIGNES TOTALES
// ============================================================
$zip = new ZipArchive();
$zip->open($file);
$sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
$zip->close();
$totalRows = substr_count($sheetXml, '<row ');
unset($sheetXml);
echo "Total lignes (header inclus) : $totalRows\n";
echo "Réponses à importer : " . ($totalRows - 1) . "\n\n";

// ============================================================
// PRÉPARATION PDO
// ============================================================
$pdo->exec("SET FOREIGN_KEY_CHECKS=0; SET autocommit=0;");

$sql = "INSERT INTO reponses_eleves (
    enquete_id, campagne_etablissement_id,
    horodateur, zone, localite, etablissement_code,
    sexe, age, tranche_age, classe, statut_classe,
    profession_pere, profession_mere, situation_familiale,
    tabac_experimente, tabac_age_initiation, tabac_age_premiere_cig,
    tabac_fumeur_actif, tabac_jours_30, tabac_nb_par_jour,
    tabac_sans_fumee, tabac_tentative_arret, tabac_aide_arret,
    tabac_raison, tabac_achat_forme, tabac_achat_refuse_age,
    tabagisme_passif_expose, tabagisme_passif_maison_jours, tabagisme_passif_public_jours,
    tabagisme_ecole,
    messages_anti_tabac, mises_en_garde_paquets, enseignement_tabac,
    pub_tabac_point_vente, offre_gratuite_tabac,
    cig_electronique_entendu, cig_electronique_type, cig_electronique_usage,
    chicha_experimente, chicha_fumeur_actif,
    substance_hallucinogene, substance_hallucinogene_type,
    code_recenseur
) VALUES (
    :enquete_id, :ce_id,
    :horodateur, :zone, :localite, :etab_code,
    :sexe, :age, :tranche_age, :classe, :statut_classe,
    :prof_pere, :prof_mere, :situation,
    :tabac_exp, :tabac_age_init, :tabac_age_cig,
    :tabac_actif, :tabac_jours, :tabac_nb_jour,
    :tabac_sf, :tabac_arret, :tabac_aide,
    :tabac_raison, :tabac_achat_forme, :tabac_refuse_age,
    :passif_exp, :passif_maison, :passif_public,
    :tabac_ecole,
    :msg_anti, :mises_garde, :ens_tabac,
    :pub_tabac, :offre_tabac,
    :cig_entendu, :cig_type, :cig_usage,
    :chicha_exp, :chicha_actif,
    :hallucino, :hallucino_type,
    :recenseur
)";
$stmt = $pdo->prepare($sql);

// ============================================================
// IMPORT PAR BATCH
// ============================================================
$filter     = new BatchFilter();
$imported   = 0;
$skipped    = 0;
$batchStart = 2;

while ($batchStart <= $totalRows) {
    $batchEnd = min($batchStart + $BATCH - 1, $totalRows);

    $filter->startRow = $batchStart;
    $filter->endRow   = $batchEnd;

    $reader = IOFactory::createReaderForFile($file);
    $reader->setReadFilter($filter);
    $reader->setReadDataOnly(true);
    $spreadsheet = $reader->load($file);
    $sheet = $spreadsheet->getActiveSheet();

    for ($row = $batchStart; $row <= $batchEnd; $row++) {
        $r = [];
        for ($col = 1; $col <= 44; $col++) {
            $letter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
            $r[$col] = (string)($sheet->getCell($letter . $row)->getValue() ?? '');
        }

        // Mapping colonnes Excel → variables
        // A=1 Horodateur, B=2 Email(ignoré), C=3 Zone, D=4 Localité, E=5 Etablissement
        // F=6 Classe, G=7 Tranche âge, H=8 Statut classe, I=9 Sexe
        // J=10 Prof père, K=11 Prof mère, L=12 Maison
        // M=13 Tabac expérimenté, N=14 Age 1ère cig, O=15 Jours fumé 30j
        // P=16 Nb cig/jour, Q=17 Tabac sans fumée, R=18 Tentative arrêt
        // S=19 Aide arrêt, T=20 Passif maison, U=21 Passif public fermé
        // V=22 Fumeur école, W=23 Raison fumer, X=24 Refus vente âge
        // Y=25 Forme achat, Z=26 Messages anti-tabac, AA=27 Mises en garde
        // AB=28 Enseignement, AC=29 Pub point vente, AD=30 Offre gratuite
        // AE=31 Cig élec entendu, AF=32 Cig élec type utilisé, AG=33 Chicha
        // AH=34 Cig élec usage, AI=35 Hallucinogène, AJ=36 Hallucinogène type
        // AK=37 Code recenseur

        $horodateur   = $r[1] ? date('Y-m-d H:i:s', (int)(($r[1] - 25569) * 86400)) : null;
        $zone         = trim($r[3]);
        $localite     = trim($r[4]);
        $etab_code    = trim($r[5]);
        $classe_raw   = trim($r[6]);
        $tranche_age  = mapTrancheAge($r[7]);
        $statut_cl    = mapStatutClasse($r[8]);
        $sexe         = mapSexe($r[9]);
        $prof_pere    = trim($r[10]);
        $prof_mere    = trim($r[11]);
        $situation    = trim($r[12]);
        $classe       = mapClasse($classe_raw);
        $age          = ageDeTranche($tranche_age);

        // --- TABAC ---
        $tabac_exp_raw = mb_strtolower(trim($r[13]));
        $tabac_exp     = oui($r[13]);

        // Correction logique : si a répondu aux questions suivantes → forcément a expérimenté
        $tabac_jours   = trim($r[15]);
        $tabac_nb_jour = trim($r[16]);
        if (!$tabac_exp && $tabac_jours !== '' && !estJamais($tabac_jours, ['0', 'je n'])) {
            $tabac_exp = 1; // incohérence corrigée
        }
        if (!$tabac_exp && $tabac_nb_jour !== '' && (int)$tabac_nb_jour > 0) {
            $tabac_exp = 1;
        }

        $tabac_age_cig  = trim($r[14]); // "10 ou 11", "12 ou 13", etc.
        $tabac_age_init = null;
        if ($tabac_age_cig !== '' && !estJamais($tabac_age_cig, ['jamais'])) {
            if (preg_match('/(\d+)/', $tabac_age_cig, $m)) $tabac_age_init = (int)$m[1];
        }

        // Fumeur actif = a fumé au moins 1 jour dans les 30 derniers jours
        $tabac_actif = 0;
        if ($tabac_jours !== '' && !in_array(mb_strtolower($tabac_jours), ['0', '']) && !estJamais($tabac_jours, ['je n'])) {
            $tabac_actif = 1;
        }
        // Cohérence : fumeur actif implique avoir expérimenté
        if ($tabac_actif) $tabac_exp = 1;

        $tabac_sf       = oui($r[17]);
        $tabac_arret    = 0;
        $arret_raw      = mb_strtolower(trim($r[18]));
        if (str_contains($arret_raw, 'oui') || str_contains($arret_raw, 'non') && !str_contains($arret_raw, 'jamais')) {
            $tabac_arret = str_contains($arret_raw, 'oui') ? 1 : 0;
        }
        // Cohérence : tentative d'arrêt → était fumeur
        if ($tabac_arret) $tabac_exp = 1;

        $tabac_aide     = trim($r[19]);
        if (estJamais($tabac_aide, ['je n\'ai jamais fumé'])) $tabac_aide = '';

        $passif_maison  = trim($r[20]);
        $passif_public  = trim($r[21]);
        // Exposition passive : a 0 jours → non exposé
        $passif_exp = 0;
        if ($passif_maison !== '' && $passif_maison !== '0') $passif_exp = 1;
        if ($passif_public !== '' && $passif_public !== '0') $passif_exp = 1;

        $tabac_ecole    = oui($r[22]);
        $tabac_raison   = trim($r[23]);
        if (estJamais($tabac_raison, ['je n'])) $tabac_raison = '';
        // Cohérence : a une raison de fumer → a expérimenté
        if ($tabac_raison !== '') $tabac_exp = 1;

        $tabac_refuse_age_raw = mb_strtolower(trim($r[24]));
        $tabac_refuse_age = null;
        if (str_contains($tabac_refuse_age_raw, 'non') && !str_contains($tabac_refuse_age_raw, 'jamais') && !str_contains($tabac_refuse_age_raw, 'essayé')) {
            $tabac_refuse_age = 0; // a pu acheter
        } elseif (str_contains($tabac_refuse_age_raw, 'oui') || str_contains($tabac_refuse_age_raw, 'refus')) {
            $tabac_refuse_age = 1;
        }

        $tabac_achat_forme = trim($r[25]);
        if (estJamais($tabac_achat_forme, ['je n'])) $tabac_achat_forme = '';
        // Cohérence : forme d'achat renseignée → fumeur actif
        if ($tabac_achat_forme !== '') { $tabac_exp = 1; $tabac_actif = 1; }

        $msg_anti    = oui($r[26]);
        $mises_garde = trim($r[27]);
        if (estJamais($mises_garde, ['je n\'ai pas vu'])) $mises_garde = '';
        $ens_tabac   = oui($r[28]);

        $pub_tabac_raw = mb_strtolower(trim($r[29]));
        $pub_tabac = null;
        if (str_contains($pub_tabac_raw, 'oui')) $pub_tabac = 1;
        elseif (str_contains($pub_tabac_raw, 'non')) $pub_tabac = 0;

        $offre_tabac = oui($r[30]);

        // --- CIG ELECTRONIQUE ---
        $cig_entendu = oui($r[31]);
        $cig_type    = trim($r[32]);
        if (estJamais($cig_type, ['je n\'ai jamais utilisé'])) $cig_type = '';
        // Cohérence : a utilisé un type → en a entendu parler
        if ($cig_type !== '') $cig_entendu = 1;

        $cig_usage_raw = mb_strtolower(trim($r[34]));
        $cig_usage     = trim($r[34]);
        if (estJamais($cig_usage, ['je n\'ai jamais utilisé'])) $cig_usage = '';

        // --- CHICHA ---
        $chicha_exp    = oui($r[33]);
        $chicha_actif  = 0;
        // Cohérence : si cig_type contient chicha → a utilisé chicha
        if (str_contains(mb_strtolower($cig_type . $r[32]), 'chicha')) {
            $chicha_exp = 1; $chicha_actif = 1;
        }
        if ($chicha_exp && $cig_usage !== '' && !estJamais($cig_usage, ['jamais'])) $chicha_actif = 1;

        // --- HALLUCINOGÈNE ---
        $hallucino      = oui($r[35]);
        $hallucino_type = trim($r[36]);
        if ($hallucino_type !== '') $hallucino = 1; // cohérence

        // Déduire chicha/puff/vape depuis hallucino_type
        if (str_contains(mb_strtolower($hallucino_type), 'chicha')) { $chicha_exp = 1; }
        if (str_contains(mb_strtolower($hallucino_type . $cig_type), 'puff') || 
            str_contains(mb_strtolower($hallucino_type . $cig_type), 'vape')) {
            // vape/puff → cig electronique
            $cig_entendu = 1;
        }

        $recenseur = trim($r[37]);

        // Complétion des vides obligatoires
        if ($sexe === '' || $sexe === null) $sexe = 'M';
        if ($classe === '' || $classe === null) $classe = 'autre';
        if ($age === null && $tranche_age) $age = ageDeTranche($tranche_age);
        if ($age === null) $age = 15; // défaut

        try {
            $stmt->execute([
                ':enquete_id'  => $enquete_id,
                ':ce_id'       => $ce_id_default,
                ':horodateur'  => $horodateur,
                ':zone'        => $zone ?: null,
                ':localite'    => $localite ?: null,
                ':etab_code'   => $etab_code ?: null,
                ':sexe'        => $sexe,
                ':age'         => $age,
                ':tranche_age' => $tranche_age ?: null,
                ':classe'      => $classe,
                ':statut_classe' => $statut_cl ?: null,
                ':prof_pere'   => $prof_pere ?: null,
                ':prof_mere'   => $prof_mere ?: null,
                ':situation'   => $situation ?: null,
                ':tabac_exp'   => $tabac_exp,
                ':tabac_age_init' => $tabac_age_init,
                ':tabac_age_cig'  => $tabac_age_cig ?: null,
                ':tabac_actif'    => $tabac_actif,
                ':tabac_jours'    => $tabac_jours ?: null,
                ':tabac_nb_jour'  => $tabac_nb_jour ?: null,
                ':tabac_sf'       => $tabac_sf,
                ':tabac_arret'    => $tabac_arret,
                ':tabac_aide'     => $tabac_aide ?: null,
                ':tabac_raison'   => $tabac_raison ?: null,
                ':tabac_achat_forme' => $tabac_achat_forme ?: null,
                ':tabac_refuse_age'  => $tabac_refuse_age,
                ':passif_exp'     => $passif_exp,
                ':passif_maison'  => $passif_maison ?: null,
                ':passif_public'  => $passif_public ?: null,
                ':tabac_ecole'    => $tabac_ecole,
                ':msg_anti'       => $msg_anti,
                ':mises_garde'    => $mises_garde ?: null,
                ':ens_tabac'      => $ens_tabac,
                ':pub_tabac'      => $pub_tabac,
                ':offre_tabac'    => $offre_tabac,
                ':cig_entendu'    => $cig_entendu,
                ':cig_type'       => $cig_type ?: null,
                ':cig_usage'      => $cig_usage ?: null,
                ':chicha_exp'     => $chicha_exp,
                ':chicha_actif'   => $chicha_actif,
                ':hallucino'      => $hallucino,
                ':hallucino_type' => $hallucino_type ?: null,
                ':recenseur'      => $recenseur ?: null,
            ]);
            $imported++;
        } catch (\Exception $e) {
            echo "ERREUR ligne $row : " . $e->getMessage() . "\n";
            $skipped++;
        }
    }

    $pdo->commit();
    $spreadsheet->disconnectWorksheets();
    unset($spreadsheet);
    gc_collect_cycles();

    echo "Batch " . ceil(($batchStart - 1) / $BATCH) . " → lignes $batchStart-$batchEnd importées (total : $imported)\n";
    $batchStart += $BATCH;
}

$pdo->exec("SET FOREIGN_KEY_CHECKS=1; SET autocommit=1;");

// Résumé
echo "\n=== IMPORT TERMINÉ ===\n";
echo "Importées : $imported\n";
echo "Ignorées  : $skipped\n";

$stats = $pdo->query("
    SELECT
        COUNT(*) as total,
        SUM(tabac_experimente) as tabac_exp,
        SUM(tabac_fumeur_actif) as tabac_actif,
        ROUND(AVG(tabac_fumeur_actif)*100,2) as pct_tabac,
        SUM(chicha_experimente) as chicha_exp,
        ROUND(AVG(chicha_experimente)*100,2) as pct_chicha,
        SUM(substance_hallucinogene) as hallucino,
        SUM(IF(sexe='M',1,0)) as garcons,
        SUM(IF(sexe='F',1,0)) as filles
    FROM reponses_eleves
    WHERE horodateur IS NOT NULL
")->fetch(PDO::FETCH_ASSOC);

echo "\n=== STATISTIQUES DONNÉES RÉELLES ===\n";
foreach ($stats as $k => $v) echo "  $k : $v\n";
