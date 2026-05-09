<?php
/**
 * Export Excel des données
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerRoles(ROLES_NATIONAUX);

global $pdo;

$type = $_GET['type'] ?? 'enquetes';
$format = $_GET['format'] ?? 'csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="anket_export_' . $type . '_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');
fputs($output, "\xEF\xBB\xBF"); // BOM UTF-8

if ($type === 'enquetes') {
    // Headers
    fputcsv($output, [
        'ID', 'Date enquete', 'Campagne', 'Province', 'Etablissement', 'Effectif',
        'Tabac exp (%)', 'Tabac actif (%)', 'Chicha actif (%)', 'Puff actif (%)',
        'Kobolo actif (%)', 'Cannabis actif (%)', 'Statut'
    ], ';');
    
    $stmt = $pdo->query("SELECT e.*, c.titre as campagne, et.nom as etablissement, p.nom as province
                         FROM enquetes e
                         JOIN campagne_etablissements ce ON e.campagne_etablissement_id = ce.id
                         JOIN campagnes c ON ce.campagne_id = c.id
                         JOIN etablissements et ON ce.etablissement_id = et.id
                         JOIN provinces p ON et.province_id = p.id
                         WHERE e.statut = 'valide'
                         ORDER BY e.date_enquete DESC");
    
    while ($row = $stmt->fetch()) {
        $effectif = $row['effectif_enquete'];
        fputcsv($output, [
            $row['id'],
            $row['date_enquete'],
            $row['campagne'],
            $row['province'],
            $row['etablissement'],
            $effectif,
            round(($row['tabac_experimente_nb'] / $effectif) * 100, 1),
            round(($row['tabac_fumeur_actif_nb'] / $effectif) * 100, 1),
            round(($row['chicha_fumeur_actif_nb'] / $effectif) * 100, 1),
            round(($row['puff_fumeur_actif_nb'] / $effectif) * 100, 1),
            round(($row['kobolo_consommateur_actif_nb'] / $effectif) * 100, 1),
            round(($row['cannabis_consommateur_actif_nb'] / $effectif) * 100, 1),
            $row['statut']
        ], ';');
    }
    
} elseif ($type === 'etablissements') {
    fputcsv($output, ['ID', 'Code', 'Nom', 'Province', 'Ville', 'Type', 'Cycle', 'Effectif', 'Milieu'], ';');
    
    $stmt = $pdo->query("SELECT e.*, p.nom as province, v.nom as ville
                         FROM etablissements e
                         JOIN provinces p ON e.province_id = p.id
                         JOIN villes v ON e.ville_id = v.id
                         ORDER BY e.nom");
    
    while ($row = $stmt->fetch()) {
        fputcsv($output, [
            $row['id'], $row['code'], $row['nom'], $row['province'], 
            $row['ville'], $row['type_etablissement'], $row['cycle'],
            $row['effectif_total'], $row['milieu']
        ], ';');
    }

} elseif ($type === 'questionnaires_tabac') {
    fputcsv($output, [
        'N°Questionnaire', 'Date saisie', 'Campagne', 'Etablissement', 'Province',
        'Classe', 'Age', 'Sexe', 'Situation familiale', 'Localite',
        'Tabac expérimenté', 'Tabac fumeur actif', 'Age initiation tabac',
        'Chicha expérimentée', 'Chicha actif',
        'Puff expérimenté', 'Puff actif',
        'Vape expérimenté', 'Vape actif',
        'Kobolo expérimenté', 'Kobolo actif',
        'Cannabis expérimenté', 'Cannabis actif',
        'Tabagisme passif exposé'
    ], ';');
    
    $stmt = $pdo->query("SELECT qt.*, c.titre as campagne, e.nom as etablissement, p.nom as province
                         FROM reponses_eleves qt
                         JOIN campagne_etablissements ce ON qt.campagne_etablissement_id = ce.id
                         JOIN campagnes c ON ce.campagne_id = c.id
                         JOIN etablissements e ON ce.etablissement_id = e.id
                         LEFT JOIN provinces p ON e.province_id = p.id
                         ORDER BY qt.date_saisie DESC");
    
    while ($row = $stmt->fetch()) {
        fputcsv($output, [
            $row['numero_questionnaire'], $row['date_saisie'], $row['campagne'], $row['etablissement'], $row['province'],
            $row['classe'], $row['age'], $row['sexe'], $row['situation_familiale'], $row['localite'],
            $row['tabac_experimente'], $row['tabac_fumeur_actif'], $row['tabac_age_initiation'],
            $row['chicha_experimente'], $row['chicha_fumeur_actif'],
            $row['puff_experimente'], $row['puff_fumeur_actif'],
            $row['vape_experimente'], $row['vape_fumeur_actif'],
            $row['kobolo_experimente'], $row['kobolo_consommateur_actif'],
            $row['cannabis_experimente'], $row['cannabis_consommateur_actif'],
            $row['tabagisme_passif_expose']
        ], ';');
    }
}

fclose($output);
exit;
