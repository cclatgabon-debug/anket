<?php
/**
 * Rapport global consolidé — source reponses_eleves
 */
define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerRoles(ROLES_NATIONAUX);
global $pdo;
$utilisateur = getUtilisateurConnecte();

$campagne_id = (int)($_GET['campagne'] ?? 0);

// Campagne par défaut : la plus récente ayant des données tabac
if ($campagne_id === 0) {
    $r = $pdo->query("SELECT c.id FROM campagnes c
        JOIN campagne_etablissements ce ON ce.campagne_id = c.id
        JOIN reponses_eleves re ON re.campagne_etablissement_id = ce.id
        GROUP BY c.id ORDER BY c.annee DESC, c.id DESC LIMIT 1");
    $campagne_id = (int)($r->fetchColumn() ?: 0);
    // Fallback : campagne la plus récente si aucune donnée
    if ($campagne_id === 0) {
        $r = $pdo->query("SELECT id FROM campagnes ORDER BY annee DESC, id DESC LIMIT 1");
        $campagne_id = (int)($r->fetchColumn() ?: 0);
    }
}

// Infos campagne
$campagne = null;
if ($campagne_id > 0) {
    $s = $pdo->prepare("SELECT * FROM campagnes WHERE id = ?");
    $s->execute([$campagne_id]);
    $campagne = $s->fetch(PDO::FETCH_ASSOC);
}

// Liste des campagnes pour sélecteur
$campagnes = $pdo->query("SELECT id, titre, annee FROM campagnes ORDER BY annee DESC")->fetchAll(PDO::FETCH_ASSOC);

$stats        = null;
$par_province = [];
$par_sexe     = [];
$par_classe   = [];
$par_etab     = [];
$par_raison   = [];
$par_forme    = [];
$stats_ecole  = null;
$par_prof_pere = [];
$par_prof_mere = [];
$n_avec_raison = 1;
$n_avec_forme  = 1;

if ($campagne_id > 0) {
    $sql_from = "FROM reponses_eleves re
        JOIN campagne_etablissements ce ON re.campagne_etablissement_id = ce.id
        JOIN etablissements et ON ce.etablissement_id = et.id
        JOIN provinces prov ON et.province_id = prov.id
        LEFT JOIN villes v ON et.ville_id = v.id
        WHERE ce.campagne_id = ?";

    // KPI globaux
    $s = $pdo->prepare("SELECT
        COUNT(*) as total,
        COUNT(DISTINCT et.id) as nb_etablissements,
        SUM(IF(re.sexe='M',1,0)) as garcons,
        SUM(IF(re.sexe='F',1,0)) as filles,
        -- Tabac cigarette
        SUM(re.tabac_experimente)                                          as n_tabac_exp,
        SUM(re.tabac_fumeur_actif)                                         as n_tabac_actif,
        SUM(re.tabac_sans_fumee)                                           as n_tabac_sf,
        ROUND(SUM(re.tabac_experimente)/COUNT(*)*100,2)                    as pct_tabac_exp,
        ROUND(SUM(re.tabac_fumeur_actif)/COUNT(*)*100,2)                   as pct_tabac_actif,
        ROUND(SUM(re.tabac_sans_fumee)/COUNT(*)*100,2)                     as pct_tabac_sf,
        ROUND(AVG(NULLIF(re.tabac_age_initiation,0)),1)                    as age_moy_init,
        -- Chicha
        SUM(re.chicha_experimente)                                         as n_chicha_exp,
        SUM(re.chicha_fumeur_actif)                                        as n_chicha_actif,
        ROUND(SUM(re.chicha_experimente)/COUNT(*)*100,2)                   as pct_chicha_exp,
        ROUND(SUM(re.chicha_fumeur_actif)/COUNT(*)*100,2)                  as pct_chicha,
        -- Puff
        SUM(re.puff_experimente)                                           as n_puff_exp,
        SUM(re.puff_fumeur_actif)                                          as n_puff_actif,
        ROUND(SUM(re.puff_experimente)/COUNT(*)*100,2)                     as pct_puff_exp,
        ROUND(SUM(re.puff_fumeur_actif)/COUNT(*)*100,2)                    as pct_puff,
        -- VAPE
        SUM(re.vape_experimente)                                           as n_vape_exp,
        SUM(re.vape_fumeur_actif)                                          as n_vape_actif,
        ROUND(SUM(re.vape_experimente)/COUNT(*)*100,2)                     as pct_vape_exp,
        ROUND(SUM(re.vape_fumeur_actif)/COUNT(*)*100,2)                    as pct_vape,
        -- Kobolo
        SUM(re.kobolo_experimente)                                         as n_kobolo_exp,
        SUM(re.kobolo_consommateur_actif)                                  as n_kobolo_actif,
        ROUND(SUM(re.kobolo_experimente)/COUNT(*)*100,2)                   as pct_kobolo_exp,
        ROUND(SUM(re.kobolo_consommateur_actif)/COUNT(*)*100,2)            as pct_kobolo,
        -- Cannabis
        SUM(re.cannabis_experimente)                                       as n_cannabis_exp,
        SUM(re.cannabis_consommateur_actif)                                as n_cannabis_actif,
        ROUND(SUM(re.cannabis_experimente)/COUNT(*)*100,2)                 as pct_cannabis_exp,
        ROUND(SUM(re.cannabis_consommateur_actif)/COUNT(*)*100,2)          as pct_cannabis,
        -- Hallucinogènes (global)
        SUM(re.substance_hallucinogene)                                    as n_hallucino,
        ROUND(SUM(re.substance_hallucinogene)/COUNT(*)*100,2)              as pct_hallucino,
        -- Substances détaillées
        SUM(re.sirop_codeine)                                              as n_sirop,
        SUM(re.marijuana)                                                  as n_marijuana,
        SUM(re.cocaine)                                                    as n_cocaine,
        SUM(re.heroine)                                                    as n_heroine,
        SUM(re.mdma_ecstasy)                                               as n_mdma,
        SUM(re.solvants_colle)                                             as n_solvants,
        ROUND(SUM(re.sirop_codeine)/COUNT(*)*100,2)                        as pct_sirop,
        ROUND(SUM(re.marijuana)/COUNT(*)*100,2)                            as pct_marijuana,
        ROUND(SUM(re.cocaine)/COUNT(*)*100,2)                              as pct_cocaine,
        ROUND(SUM(re.heroine)/COUNT(*)*100,2)                              as pct_heroine,
        ROUND(SUM(re.mdma_ecstasy)/COUNT(*)*100,2)                         as pct_mdma,
        ROUND(SUM(re.solvants_colle)/COUNT(*)*100,2)                       as pct_solvants,
        -- Tabagisme passif
        SUM(re.tabagisme_passif_expose)                                    as n_passif,
        ROUND(SUM(re.tabagisme_passif_expose)/COUNT(*)*100,2)              as pct_passif,
        -- E-cigarette
        SUM(re.cig_electronique_entendu)                                   as n_ecig_entendu,
        ROUND(SUM(re.cig_electronique_entendu)/COUNT(*)*100,2)             as pct_ecig_entendu,
        -- Prévention
        SUM(re.tabac_tentative_arret)                                      as n_arret,
        SUM(re.enseignement_tabac)                                         as n_ens,
        SUM(re.messages_anti_tabac)                                        as n_msg,
        SUM(re.offre_gratuite_tabac)                                       as n_offre,
        SUM(re.tabac_achat_refuse_age)                                     as n_refuse_age,
        ROUND(SUM(re.tabac_tentative_arret)/COUNT(*)*100,2)                as pct_arret,
        ROUND(SUM(re.enseignement_tabac)/COUNT(*)*100,2)                   as pct_ens,
        ROUND(SUM(re.messages_anti_tabac)/COUNT(*)*100,2)                  as pct_msg,
        ROUND(SUM(re.offre_gratuite_tabac)/COUNT(*)*100,2)                 as pct_offre,
        ROUND(SUM(re.tabac_achat_refuse_age)/COUNT(*)*100,2)               as pct_refuse_age
        $sql_from");
    $s->execute([$campagne_id]);
    $stats = $s->fetch(PDO::FETCH_ASSOC);

    // Par province
    $s = $pdo->prepare("SELECT prov.nom as province, COUNT(*) as n,
        SUM(re.tabac_experimente)                                         as n_tabac_exp,
        SUM(re.tabac_fumeur_actif)                                        as n_tabac_actif,
        SUM(re.chicha_experimente)                                        as n_chicha_exp,
        SUM(re.chicha_fumeur_actif)                                       as n_chicha_actif,
        SUM(re.puff_fumeur_actif)                                         as n_puff,
        SUM(re.vape_fumeur_actif)                                         as n_vape,
        SUM(re.kobolo_experimente)                                        as n_kobolo_exp,
        SUM(re.kobolo_consommateur_actif)                                 as n_kobolo_actif,
        SUM(re.cannabis_experimente)                                      as n_cannabis_exp,
        SUM(re.cannabis_consommateur_actif)                               as n_cannabis_actif,
        SUM(re.substance_hallucinogene)                                   as n_hallucino,
        SUM(re.tabagisme_passif_expose)                                   as n_passif,
        ROUND(SUM(re.tabac_experimente)/COUNT(*)*100,2)                   as pct_tabac_exp,
        ROUND(SUM(re.tabac_fumeur_actif)/COUNT(*)*100,2)                  as tabac,
        ROUND(SUM(re.chicha_experimente)/COUNT(*)*100,2)                  as pct_chicha_exp,
        ROUND(SUM(re.chicha_fumeur_actif)/COUNT(*)*100,2)                 as chicha,
        ROUND(SUM(re.puff_fumeur_actif)/COUNT(*)*100,2)                   as puff,
        ROUND(SUM(re.vape_fumeur_actif)/COUNT(*)*100,2)                   as vape,
        ROUND(SUM(re.kobolo_experimente)/COUNT(*)*100,2)                  as pct_kobolo_exp,
        ROUND(SUM(re.kobolo_consommateur_actif)/COUNT(*)*100,2)           as kobolo,
        ROUND(SUM(re.cannabis_experimente)/COUNT(*)*100,2)                as pct_cannabis_exp,
        ROUND(SUM(re.cannabis_consommateur_actif)/COUNT(*)*100,2)         as cannabis,
        ROUND(SUM(re.substance_hallucinogene)/COUNT(*)*100,2)             as hallucino,
        ROUND(SUM(re.tabagisme_passif_expose)/COUNT(*)*100,2)             as passif
        $sql_from GROUP BY prov.id ORDER BY tabac DESC");
    $s->execute([$campagne_id]);
    $par_province = $s->fetchAll(PDO::FETCH_ASSOC);

    // Par sexe
    $s = $pdo->prepare("SELECT re.sexe, COUNT(*) as n,
        SUM(re.tabac_fumeur_actif)           as n_tabac,
        SUM(re.chicha_fumeur_actif)          as n_chicha,
        SUM(re.puff_fumeur_actif)            as n_puff,
        SUM(re.vape_fumeur_actif)            as n_vape,
        SUM(re.kobolo_consommateur_actif)    as n_kobolo,
        SUM(re.cannabis_consommateur_actif)  as n_cannabis,
        SUM(re.substance_hallucinogene)      as n_hallucino,
        SUM(re.tabagisme_passif_expose)      as n_passif,
        ROUND(SUM(re.tabac_fumeur_actif)/COUNT(*)*100,2)          as tabac,
        ROUND(SUM(re.chicha_fumeur_actif)/COUNT(*)*100,2)         as chicha,
        ROUND(SUM(re.puff_fumeur_actif)/COUNT(*)*100,2)           as puff,
        ROUND(SUM(re.vape_fumeur_actif)/COUNT(*)*100,2)           as vape,
        ROUND(SUM(re.kobolo_consommateur_actif)/COUNT(*)*100,2)   as kobolo,
        ROUND(SUM(re.cannabis_consommateur_actif)/COUNT(*)*100,2) as cannabis,
        ROUND(SUM(re.substance_hallucinogene)/COUNT(*)*100,2)     as hallucino,
        ROUND(SUM(re.tabagisme_passif_expose)/COUNT(*)*100,2)     as passif
        $sql_from GROUP BY re.sexe");
    $s->execute([$campagne_id]);
    $par_sexe = $s->fetchAll(PDO::FETCH_ASSOC);

    // Par classe
    $s = $pdo->prepare("SELECT re.classe, COUNT(*) as n,
        SUM(re.tabac_experimente)            as n_tabac_exp,
        SUM(re.tabac_fumeur_actif)           as n_tabac,
        SUM(re.chicha_fumeur_actif)          as n_chicha,
        SUM(re.kobolo_consommateur_actif)    as n_kobolo,
        SUM(re.substance_hallucinogene)      as n_hallucino,
        ROUND(SUM(re.tabac_experimente)/COUNT(*)*100,2)           as pct_exp,
        ROUND(SUM(re.tabac_fumeur_actif)/COUNT(*)*100,2)          as tabac,
        ROUND(SUM(re.chicha_fumeur_actif)/COUNT(*)*100,2)         as chicha,
        ROUND(SUM(re.kobolo_consommateur_actif)/COUNT(*)*100,2)   as kobolo,
        ROUND(SUM(re.substance_hallucinogene)/COUNT(*)*100,2)     as hallucino
        $sql_from AND re.classe IS NOT NULL
        GROUP BY re.classe
        ORDER BY FIELD(re.classe,'6eme','5eme','4eme','3eme','2nde','1ere','Tle')");
    $s->execute([$campagne_id]);
    $par_classe = $s->fetchAll(PDO::FETCH_ASSOC);

    // Raisons de fumer (tabac_raison)
    $tmp = $pdo->prepare("SELECT COUNT(*) $sql_from AND re.tabac_raison IS NOT NULL AND re.tabac_raison != ''");
    $tmp->execute([$campagne_id]); $n_avec_raison = max(1,(int)$tmp->fetchColumn());
    $s = $pdo->prepare("SELECT re.tabac_raison as raison, COUNT(*) as n
        $sql_from
        AND re.tabac_raison IS NOT NULL AND re.tabac_raison != ''
        GROUP BY re.tabac_raison ORDER BY n DESC LIMIT 15");
    $s->execute([$campagne_id]);
    $par_raison_raw = $s->fetchAll(PDO::FETCH_ASSOC);
    $par_raison = array_map(fn($r) => array_merge($r, ['pct' => round($r['n']/$n_avec_raison*100,2)]), $par_raison_raw);

    // Formes d'achat
    $tmp2 = $pdo->prepare("SELECT COUNT(*) $sql_from AND re.tabac_achat_forme IS NOT NULL AND re.tabac_achat_forme != ''");
    $tmp2->execute([$campagne_id]); $n_avec_forme = max(1,(int)$tmp2->fetchColumn());
    $s = $pdo->prepare("SELECT re.tabac_achat_forme as forme, COUNT(*) as n
        $sql_from
        AND re.tabac_achat_forme IS NOT NULL AND re.tabac_achat_forme != ''
        GROUP BY re.tabac_achat_forme ORDER BY n DESC LIMIT 15");
    $s->execute([$campagne_id]);
    $par_forme_raw = $s->fetchAll(PDO::FETCH_ASSOC);
    $par_forme = array_map(fn($r) => array_merge($r, ['pct' => round($r['n']/$n_avec_forme*100,2)]), $par_forme_raw);

    // Tabagisme dans l'école
    $s = $pdo->prepare("SELECT
        COUNT(*) as total_repondants,
        SUM(re.tabagisme_ecole) as n_vu_ecole,
        ROUND(SUM(re.tabagisme_ecole)/COUNT(*)*100, 2) as pct_vu_ecole
        $sql_from");
    $s->execute([$campagne_id]);
    $stats_ecole = $s->fetch(PDO::FETCH_ASSOC);

    // Statut social parents — Profession du Père vs tabac actif
    $s = $pdo->prepare("SELECT
        re.profession_pere as profession,
        COUNT(*) as n,
        SUM(re.tabac_fumeur_actif) as n_tabac,
        SUM(re.chicha_fumeur_actif) as n_chicha,
        SUM(re.substance_hallucinogene) as n_hallucino,
        SUM(re.tabagisme_passif_expose) as n_passif,
        ROUND(SUM(re.tabac_fumeur_actif)/COUNT(*)*100, 2) as pct_tabac,
        ROUND(SUM(re.chicha_fumeur_actif)/COUNT(*)*100, 2) as pct_chicha,
        ROUND(SUM(re.substance_hallucinogene)/COUNT(*)*100, 2) as pct_hallucino,
        ROUND(SUM(re.tabagisme_passif_expose)/COUNT(*)*100, 2) as pct_passif
        $sql_from
        AND re.profession_pere IS NOT NULL AND re.profession_pere != ''
        AND re.profession_pere NOT IN ('Sans','sans','Non définit','Pas défini','Inconnu','non défini','ND','non définit','Non définit','Non défini')
        GROUP BY re.profession_pere
        HAVING n >= 30
        ORDER BY pct_tabac DESC LIMIT 20");
    $s->execute([$campagne_id]);
    $par_prof_pere = $s->fetchAll(PDO::FETCH_ASSOC);

    // Statut social parents — Profession de la Mère vs tabac actif
    $s = $pdo->prepare("SELECT
        re.profession_mere as profession,
        COUNT(*) as n,
        SUM(re.tabac_fumeur_actif) as n_tabac,
        SUM(re.chicha_fumeur_actif) as n_chicha,
        SUM(re.substance_hallucinogene) as n_hallucino,
        SUM(re.tabagisme_passif_expose) as n_passif,
        ROUND(SUM(re.tabac_fumeur_actif)/COUNT(*)*100, 2) as pct_tabac,
        ROUND(SUM(re.chicha_fumeur_actif)/COUNT(*)*100, 2) as pct_chicha,
        ROUND(SUM(re.substance_hallucinogene)/COUNT(*)*100, 2) as pct_hallucino,
        ROUND(SUM(re.tabagisme_passif_expose)/COUNT(*)*100, 2) as pct_passif
        $sql_from
        AND re.profession_mere IS NOT NULL AND re.profession_mere != ''
        AND re.profession_mere NOT IN ('Sans','sans','Non définit','Pas défini','Inconnu','non défini','ND','non définit','Non définit','Non défini')
        GROUP BY re.profession_mere
        HAVING n >= 30
        ORDER BY pct_tabac DESC LIMIT 20");
    $s->execute([$campagne_id]);
    $par_prof_mere = $s->fetchAll(PDO::FETCH_ASSOC);

    // Top établissements
    $s = $pdo->prepare("SELECT et.nom as etablissement, et.type_etablissement, v.nom as ville, COUNT(*) as n,
        SUM(re.tabac_fumeur_actif)           as n_tabac,
        SUM(re.chicha_fumeur_actif)          as n_chicha,
        SUM(re.kobolo_consommateur_actif)    as n_kobolo,
        SUM(re.cannabis_consommateur_actif)  as n_cannabis,
        SUM(re.substance_hallucinogene)      as n_hallucino,
        ROUND(SUM(re.tabac_fumeur_actif)/COUNT(*)*100,2)          as tabac,
        ROUND(SUM(re.chicha_fumeur_actif)/COUNT(*)*100,2)         as chicha,
        ROUND(SUM(re.kobolo_consommateur_actif)/COUNT(*)*100,2)   as kobolo,
        ROUND(SUM(re.cannabis_consommateur_actif)/COUNT(*)*100,2) as cannabis,
        ROUND(SUM(re.substance_hallucinogene)/COUNT(*)*100,2)     as hallucino
        $sql_from GROUP BY et.id ORDER BY tabac DESC LIMIT 20");
    $s->execute([$campagne_id]);
    $par_etab = $s->fetchAll(PDO::FETCH_ASSOC);
}

// Générateur de rapport texte
function genRapport($campagne, $stats, $par_province, $par_raison=[], $par_forme=[], $stats_ecole=null, $par_prof_pere=[]): string {
    if (!$stats) return '';
    $t = max((int)$stats['total'], 1);
    $txt  = "RAPPORT GLOBAL — CAMPAGNE " . ($campagne['annee'] ?? '') . "\n";
    $txt .= str_repeat('=', 64) . "\n\n";
    $txt .= "Titre : " . ($campagne['titre'] ?? '') . "\n";
    $txt .= "Période : " . ($campagne['periode_debut'] ?? '') . " à " . ($campagne['periode_fin'] ?? '') . "\n\n";
    $txt .= "POPULATION ENQUÊTÉE\n";
    $txt .= "  Total réponses    : " . number_format($t) . "\n";
    $txt .= "  Établissements    : " . $stats['nb_etablissements'] . "\n";
    $txt .= "  Garçons           : " . number_format($stats['garcons']) . " (" . round($stats['garcons']/$t*100,1) . "%)\n";
    $txt .= "  Filles            : " . number_format($stats['filles'])  . " (" . round($stats['filles']/$t*100,1)  . "%)\n\n";
    $txt .= "PRÉVALENCES DES SUBSTANCES (fumeurs / consommateurs actifs)\n";
    foreach ([
        'Tabac (cigarette)' => 'pct_tabac_actif',
        'Tabac sans fumée'  => 'pct_tabac_sf',
        'Chicha / Narguilé' => 'pct_chicha',
        'Puff / Jetable'    => 'pct_puff',
        'VAPE / Cig. élec.'  => 'pct_vape',
        'Kobolo (Tramadol)' => 'pct_kobolo',
        'Cannabis'          => 'pct_cannabis',
        'Hallucinogènes'    => 'pct_hallucino',
    ] as $lbl => $key) {
        $v = $stats[$key] ?? 0;
        $bar = str_repeat('█', (int)min($v/2, 30)) . str_repeat('░', max(0, 30 - (int)min($v/2,30)));
        $txt .= sprintf("  %-22s %s %5.1f%%\n", $lbl, $bar, $v);
    }
    $txt .= "\nINDICATEURS DE PRÉVENTION\n";
    $txt .= "  Tabagisme passif exposé  : " . $stats['pct_passif'] . "%\n";
    $txt .= "  Tentatives d'arrêt       : " . $stats['pct_arret']  . "%\n";
    $txt .= "  Enseignement reçu        : " . $stats['pct_ens']    . "%\n";
    $txt .= "  Messages anti-tabac vus  : " . $stats['pct_msg']    . "%\n";
    $txt .= "  Offre gratuite tabac     : " . $stats['pct_offre']  . "%\n\n";
    if ($stats_ecole && (int)$stats_ecole['total_repondants'] > 0) {
        $txt .= "  Tabagisme dans l'école    : " . $stats_ecole['pct_vu_ecole'] . "% (" . number_format((int)$stats_ecole['n_vu_ecole']) . " élèves)\n";
    }
    if (!empty($par_raison)) {
        $txt .= "\nRAISONS D'INITIATION AU TABAC\n";
        foreach ($par_raison as $r) {
            $txt .= sprintf("  %-40s %5d (%5.1f%%)\n", mb_substr($r['raison'],0,40,'UTF-8'), $r['n'], $r['pct']);
        }
    }
    if (!empty($par_forme)) {
        $txt .= "\nFORMES D'ACHAT DES CIGARETTES\n";
        foreach ($par_forme as $f) {
            $txt .= sprintf("  %-35s %5d (%5.1f%%)\n", mb_substr($f['forme'],0,35,'UTF-8'), $f['n'], $f['pct']);
        }
    }
    if (!empty($par_prof_pere)) {
        $txt .= "\nEXPOSITION PAR PROFESSION DU PÈRE (top 10, tabac actif)\n";
        foreach (array_slice($par_prof_pere,0,10) as $p) {
            $txt .= sprintf("  %-25s  Tabac:%5.1f%%  Chicha:%5.1f%%  Halluci:%5.1f%%\n",
                mb_substr($p['profession'],0,25,'UTF-8'), $p['pct_tabac'], $p['pct_chicha'], $p['pct_hallucino']);
        }
    }
    $txt .= "\nRÉPARTITION PAR PROVINCE (tabac actif)\n";
    foreach ($par_province as $p) {
        $bar = str_repeat('█', (int)min($p['tabac']/2, 25));
        $txt .= sprintf("  %-28s %s %5.1f%%\n", $p['province'], $bar, $p['tabac']);
    }
    $txt .= "\nRECOMMANDATIONS\n";
    if (($stats['pct_tabac_actif'] ?? 0) > 15) $txt .= "  ▶ Prévalence tabagique élevée — renforcer la prévention en milieu scolaire.\n";
    if (($stats['pct_sirop'] ?? 0) > 0)        $txt .= "  ▶ Sirop codéiné           : " . $stats['pct_sirop'] . "% (" . number_format((int)$stats['n_sirop']) . " élèves)\n";
    if (($stats['pct_marijuana'] ?? 0) > 0)    $txt .= "  ▶ Marijuana              : " . $stats['pct_marijuana'] . "% (" . number_format((int)$stats['n_marijuana']) . " élèves)\n";
    if (($stats['pct_cocaine'] ?? 0) > 0)      $txt .= "  ▶ Cocaïne                : " . $stats['pct_cocaine'] . "% (" . number_format((int)$stats['n_cocaine']) . " élèves)\n";
    if (($stats['pct_heroine'] ?? 0) > 0)      $txt .= "  ▶ Héroïne               : " . $stats['pct_heroine'] . "% (" . number_format((int)$stats['n_heroine']) . " élèves)\n";
    if (($stats['pct_mdma'] ?? 0) > 0)         $txt .= "  ▶ MDMA/Ecstasy          : " . $stats['pct_mdma'] . "% (" . number_format((int)$stats['n_mdma']) . " élèves)\n";
    if (($stats['pct_kobolo'] ?? 0) > 5)       $txt .= "  ▶ Alerte Kobolo — intervention urgente recommandée.\n";
    if (($stats['pct_cannabis'] ?? 0) > 10)    $txt .= "  ▶ Usage cannabis préoccupant — campagne de sensibilisation nécessaire.\n";
    if (($stats['pct_passif'] ?? 0) > 30)      $txt .= "  ▶ Tabagisme passif très élevé — espaces non-fumeurs à renforcer.\n";
    return $txt;
}

$rapport_texte = genRapport($campagne, $stats, $par_province, $par_raison ?? [], $par_forme ?? [], $stats_ecole ?? null, $par_prof_pere ?? []);
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapport global — <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=2">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        .alert-seuil { border-left: 4px solid #dc3545; }
        @media print { .no-print { display:none !important; } }
    </style>
</head>
<body>
<?php include __DIR__ . '/../../includes/navbar.php'; ?>
<div class="container-fluid">
  <div class="row">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <main class="col-12 col-md px-md-4 py-4">

      <!-- EN-TÊTE -->
      <div class="tb-page-header mb-4 no-print">
        <div>
          <h1><i class="bi bi-file-earmark-bar-graph me-2"></i>Rapport global — Tabac &amp; Drogues</h1>
          <div class="text-muted small">Campagne : <?= nettoyer($campagne['titre'] ?? '') ?></div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
          <a href="<?= url('pages/rapports/global-hygiene.php') ?>" class="btn btn-outline-light btn-sm"><i class="bi bi-heart-pulse"></i> Hygiène Menstruelle</a>
          <button onclick="window.print()" class="btn btn-outline-light btn-sm"><i class="bi bi-printer"></i> Imprimer</button>
          <a href="<?= url('pages/rapports/export.php') ?>?type=reponses&campagne=<?= $campagne_id ?>" class="btn btn-outline-light btn-sm"><i class="bi bi-download"></i> Export CSV</a>
        </div>
      </div>

      <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show" role="alert">
          <?= htmlspecialchars($flash['message'] ?? $flash['text'] ?? '') ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
      <?php endif; ?>

      <!-- SÉLECTEUR CAMPAGNE -->
      <div class="card shadow-sm mb-4 no-print">
        <div class="card-body py-3">
          <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
              <label class="form-label small fw-bold">Campagne</label>
              <select name="campagne" class="form-select form-select-sm" onchange="this.form.submit()">
                <?php foreach ($campagnes as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $campagne_id == $c['id'] ? 'selected' : '' ?>>
                  <?= nettoyer($c['titre']) ?> (<?= $c['annee'] ?>)
                </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-auto">
              <a href="<?= url('pages/rapports/tableau-bord.php') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-bar-chart"></i> Tableau de bord</a>
              <a href="<?= url('pages/rapports/analyse-croisee.php') ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-table"></i> Analyse croisée</a>
            </div>
          </form>
        </div>
      </div>

      <?php if (!$campagne || !$stats): ?>
      <div class="alert alert-info"><i class="bi bi-info-circle"></i> Aucune donnée disponible pour cette campagne.</div>
      <?php else:
        $total = max((int)$stats['total'], 1);
      ?>

      <!-- EN-TÊTE RAPPORT IMPRIMABLE -->
      <div class="card shadow-sm mb-4 text-center border-0">
        <div class="card-body">
          <h3 class="fw-bold">RAPPORT GLOBAL — <?= strtoupper($campagne['annee']) ?></h3>
          <p class="mb-1 fs-5"><?= nettoyer($campagne['titre']) ?></p>
          <p class="text-muted small">
            Période : <?= $campagne['periode_debut'] ?? 'N/A' ?> — <?= $campagne['periode_fin'] ?? 'N/A' ?>
            &nbsp;|&nbsp; <?= number_format($total) ?> réponses &nbsp;|&nbsp; <?= $stats['nb_etablissements'] ?> établissements
          </p>
        </div>
      </div>

      <!-- KPI POPULATION -->
      <div class="row g-3 mb-4">
        <?php
        $kpis = [
          ['Réponses',       number_format($total),                                    '',                                      'primary',   'bi-person-lines-fill'],
          ['Établissements', $stats['nb_etablissements'],                              '',                                      'info',      'bi-building'],
          ['Garçons',        number_format($stats['garcons']),                         round($stats['garcons']/$total*100,1).'%','secondary', 'bi-gender-male'],
          ['Filles',         number_format($stats['filles']),                          round($stats['filles']/$total*100,1).'%', 'secondary', 'bi-gender-female'],
        ];
        foreach ($kpis as [$lbl,$val,$sub,$col,$ico]): ?>
        <div class="col-6 col-md-3">
          <div class="card tb-kpi-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between gap-2 py-3">
              <div>
                <div class="kpi-lbl"><?= $lbl ?></div>
                <div class="kpi-val text-<?= $col ?>"><?= $val ?></div>
                <?php if ($sub): ?><div class="kpi-sub"><?= $sub ?></div><?php endif; ?>
              </div>
              <i class="bi <?= $ico ?> kpi-icon text-<?= $col ?>"></i>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- TABLEAU COMPLET SUBSTANCES -->
      <div class="card shadow-sm mb-4">
        <div class="card-header tb-card-header">
          <small class="fw-bold"><i class="bi bi-table"></i> Prévalences complètes — toutes substances (n = <?= number_format($total) ?> élèves)</small>
        </div>
        <div class="table-responsive">
          <table class="table table-hover table-sm table-bordered mb-0">
            <thead class="thead-tb text-center">
              <tr>
                <th class="text-start">Substance / Indicateur</th>
                <th>Expérimenté (n)</th>
                <th>Expérimenté (%)</th>
                <th>Actif / Exposé (n)</th>
                <th>Actif / Exposé (%)</th>
              </tr>
            </thead>
            <tbody>
            <?php
            $substances = [
              ['🚬 Tabac (cigarette)',       $stats['n_tabac_exp'],   $stats['pct_tabac_exp'],   $stats['n_tabac_actif'],  $stats['pct_tabac_actif'],  'danger'],
              ['🌿 Tabac sans fumée',        $stats['n_tabac_sf'],    $stats['pct_tabac_sf'],    null,                     null,                       'warning'],
              ['💨 Chicha / Narguilé',       $stats['n_chicha_exp'],  $stats['pct_chicha_exp'],  $stats['n_chicha_actif'], $stats['pct_chicha'],       'orange'],
              ['🌬️ Puff / Jetable',         $stats['n_puff_exp'],    $stats['pct_puff_exp'],    $stats['n_puff_actif'],   $stats['pct_puff'],         'info'],
              ['⚡ VAPE / Cig. électronique',$stats['n_vape_exp'],    $stats['pct_vape_exp'],    $stats['n_vape_actif'],   $stats['pct_vape'],         'info'],
              ['💊 Kobolo / Tramadol',       $stats['n_kobolo_exp'],  $stats['pct_kobolo_exp'],  $stats['n_kobolo_actif'], $stats['pct_kobolo'],       'dark'],
              ['🌱 Cannabis',               $stats['n_cannabis_exp'],$stats['pct_cannabis_exp'],$stats['n_cannabis_actif'],$stats['pct_cannabis'],    'success'],
              ['🔮 Substances hallucinogènes (total)',null,null,$stats['n_hallucino'],$stats['pct_hallucino'],'purple'],
              ['🏠 Tabagisme passif (exposé)',null,null,$stats['n_passif'],$stats['pct_passif'],'secondary'],
              ['📱 A entendu parler e-cig', null,null,$stats['n_ecig_entendu'],$stats['pct_ecig_entendu'],'info'],
            ];
            $substDetail = [
              ['💊 &nbsp;&nbsp;↳ Kobolo / Tramadol', $stats['n_kobolo_exp'],$stats['pct_kobolo_exp'],$stats['n_kobolo_actif'],$stats['pct_kobolo']],
              ['🌱 &nbsp;&nbsp;↳ Cannabis / Chanvre', $stats['n_cannabis_exp'],$stats['pct_cannabis_exp'],$stats['n_cannabis_actif'],$stats['pct_cannabis']],
              ['🧪 &nbsp;&nbsp;↳ Sirop codéiné',      null,null,$stats['n_sirop'],$stats['pct_sirop']],
              ['🌿 &nbsp;&nbsp;↳ Marijuana',           null,null,$stats['n_marijuana'],$stats['pct_marijuana']],
              ['❄️ &nbsp;&nbsp;↳ Cocaïne',             null,null,$stats['n_cocaine'],$stats['pct_cocaine']],
              ['💉 &nbsp;&nbsp;↳ Héroïne',             null,null,$stats['n_heroine'],$stats['pct_heroine']],
              ['💊 &nbsp;&nbsp;↳ MDMA / Ecstasy',      null,null,$stats['n_mdma'],$stats['pct_mdma']],
              ['🧴 &nbsp;&nbsp;↳ Solvants / Colle',    null,null,$stats['n_solvants'],$stats['pct_solvants']],
            ];
            foreach ($substances as [$lbl, $nExp, $pctExp, $nActif, $pctActif, $col]):
              $badge = fn($v) => '<span class="badge bg-'.($v > 10 ? 'danger' : ($v > 0 ? 'warning text-dark' : 'secondary')).'">'.number_format((float)$v, 2).'%</span>';
            ?>
            <tr>
              <td class="fw-semibold"><?= $lbl ?></td>
              <td class="text-center"><?= $nExp !== null ? number_format((int)$nExp) : '<span class="text-muted">—</span>' ?></td>
              <td class="text-center"><?= $pctExp !== null ? $badge($pctExp) : '<span class="text-muted">—</span>' ?></td>
              <td class="text-center fw-bold"><?= $nActif !== null ? number_format((int)$nActif) : '<span class="text-muted">—</span>' ?></td>
              <td class="text-center"><?= $pctActif !== null ? $badge($pctActif) : '<span class="text-muted">—</span>' ?></td>
            </tr>
            <?php endforeach; ?>
            <?php foreach ($substDetail as [$lbl, $nExp, $pctExp, $nActif, $pctActif]):
              $badge2 = fn($v) => '<span class="badge bg-'.((float)$v > 5 ? 'danger' : ((float)$v > 0 ? 'warning text-dark' : 'secondary')).'">'.number_format((float)$v, 2).'%</span>';
            ?>
            <tr class="table-light" style="font-size:.82rem">
              <td class="ps-4 text-muted"><?= $lbl ?></td>
              <td class="text-center text-muted"><?= $nExp !== null ? number_format((int)$nExp) : '—' ?></td>
              <td class="text-center"><?= $pctExp !== null ? $badge2($pctExp) : '<span class="text-muted">—</span>' ?></td>
              <td class="text-center"><?= $nActif !== null ? '<strong>'.number_format((int)$nActif).'</strong>' : '—' ?></td>
              <td class="text-center"><?= $pctActif !== null ? $badge2($pctActif) : '<span class="text-muted">—</span>' ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot class="table-light">
              <tr>
                <td class="fw-bold" colspan="5">Âge moyen d'initiation au tabac : <strong><?= $stats['age_moy_init'] ? $stats['age_moy_init'].' ans' : 'N/A' ?></strong></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      <!-- INDICATEURS DE PRÉVENTION -->
      <div class="card shadow-sm mb-4">
        <div class="card-header tb-card-header"><small class="fw-bold"><i class="bi bi-shield-check"></i> Indicateurs de prévention</small></div>
        <div class="table-responsive">
          <table class="table table-sm table-bordered mb-0">
            <thead class="thead-tb text-center"><tr><th class="text-start">Indicateur</th><th>n</th><th>%</th></tr></thead>
            <tbody>
            <?php
            $preventions = [
              ['Tentatives d\'arrêt du tabac',       $stats['n_arret'],       $stats['pct_arret']],
              ['Enseignement tabac reçu à l\'école',  $stats['n_ens'],         $stats['pct_ens']],
              ['Messages anti-tabac vus',             $stats['n_msg'],         $stats['pct_msg']],
              ['Tabac fumé dans l\'école',            null,                    $stats['pct_passif'] ?? null],
              ['Offre gratuite de tabac reçue',       $stats['n_offre'],       $stats['pct_offre']],
              ['Refus de vente (trop jeune)',         $stats['n_refuse_age'],  $stats['pct_refuse_age']],
            ];
            foreach ($preventions as [$lbl, $n, $pct]):
            ?>
            <tr>
              <td><?= $lbl ?></td>
              <td class="text-center"><?= $n !== null ? number_format((int)$n) : '—' ?></td>
              <td class="text-center"><span class="badge bg-<?= ($pct??0) > 50 ? 'success' : 'secondary' ?>"><?= $pct !== null ? number_format((float)$pct, 2).'%' : '—' ?></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- ALERTES SEUILS -->
      <?php
      $alertes = [];
      if (($stats['pct_tabac_actif'] ?? 0) > 15) $alertes[] = ['danger',  'Prévalence tabagique élevée ('.$stats['pct_tabac_actif'].'%) — renforcer la prévention en milieu scolaire.'];
      if (($stats['pct_kobolo'] ?? 0) > 5)        $alertes[] = ['danger',  'Alerte Kobolo ('.$stats['pct_kobolo'].'%) — intervention urgente recommandée.'];
      if (($stats['pct_cannabis'] ?? 0) > 10)     $alertes[] = ['warning', 'Usage du cannabis ('.$stats['pct_cannabis'].'%) préoccupant — campagne de sensibilisation nécessaire.'];
      if (($stats['pct_passif'] ?? 0) > 30)       $alertes[] = ['warning', 'Tabagisme passif très élevé ('.$stats['pct_passif'].'%) — espaces non-fumeurs à renforcer.'];
      foreach ($alertes as [$type, $msg]): ?>
      <div class="alert alert-<?= $type ?> alert-seuil py-2"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= $msg ?></div>
      <?php endforeach; ?>

      <!-- GRAPHIQUES -->
      <div class="row g-3 mb-4">
        <div class="col-12 col-md-6">
          <div class="card shadow-sm">
            <div class="card-header tb-card-header"><small class="fw-bold">Prévalences expérimentateurs vs actifs (%)</small></div>
            <div class="card-body"><canvas id="chartSubst" style="max-height:260px"></canvas></div>
          </div>
        </div>
        <div class="col-12 col-md-6">
          <div class="card shadow-sm">
            <div class="card-header tb-card-header"><small class="fw-bold">Comparaison par province — tabac actif %</small></div>
            <div class="card-body"><canvas id="chartProv" style="max-height:260px"></canvas></div>
          </div>
        </div>
      </div>

      <!-- TABLEAU PAR PROVINCE -->
      <div class="card shadow-sm mb-4">
        <div class="card-header tb-card-header d-flex justify-content-between">
          <small class="fw-bold"><i class="bi bi-map"></i> Détail par province — toutes substances</small>
          <span class="badge" style="background:var(--tb-primary)"><?= count($par_province) ?> province(s)</span>
        </div>
        <div class="table-responsive">
          <table class="table table-hover table-sm table-bordered mb-0" style="font-size:.82rem">
            <thead class="thead-tb text-center">
              <tr>
                <th class="text-start">Province</th>
                <th>N</th>
                <th>Tabac exp. %</th><th>Tabac actif %</th>
                <th>Chicha exp. %</th><th>Chicha actif %</th>
                <th>Puff %</th><th>VAPE %</th>
                <th>Kobolo exp. %</th><th>Kobolo actif %</th>
                <th>Cannabis exp. %</th><th>Cannabis actif %</th>
                <th>Halluci. %</th>
                <th>Passif %</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($par_province as $p):
                $fmt = fn($v) => number_format((float)$v, 2).'%';
                $badge = fn($v, $seuil=10) => '<span class="badge bg-'.((float)$v >= $seuil ? 'danger' : ((float)$v > 0 ? 'warning text-dark' : 'secondary')).'">'.$fmt($v).'</span>';
              ?>
              <tr>
                <td class="fw-semibold"><?= nettoyer($p['province']) ?></td>
                <td class="text-center"><?= number_format($p['n']) ?></td>
                <td class="text-center"><?= $badge($p['pct_tabac_exp'], 15) ?></td>
                <td class="text-center"><?= $badge($p['tabac'], 15) ?></td>
                <td class="text-center"><?= $badge($p['pct_chicha_exp'], 10) ?></td>
                <td class="text-center"><?= $badge($p['chicha'], 10) ?></td>
                <td class="text-center"><?= $badge($p['puff'], 5) ?></td>
                <td class="text-center"><?= $badge($p['vape'], 5) ?></td>
                <td class="text-center"><?= $badge($p['pct_kobolo_exp'], 5) ?></td>
                <td class="text-center"><?= $badge($p['kobolo'], 5) ?></td>
                <td class="text-center"><?= $badge($p['pct_cannabis_exp'], 5) ?></td>
                <td class="text-center"><?= $badge($p['cannabis'], 5) ?></td>
                <td class="text-center"><?= $badge($p['hallucino'], 10) ?></td>
                <td class="text-center"><?= $badge($p['passif'], 30) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- CROISEMENTS SECONDAIRES -->
      <div class="row g-3 mb-4">
        <!-- Par sexe -->
        <div class="col-12 col-md-6">
          <div class="card shadow-sm h-100">
            <div class="card-header tb-card-header"><small class="fw-bold"><i class="bi bi-gender-ambiguous"></i> Par sexe — toutes substances</small></div>
            <div class="table-responsive">
              <table class="table table-sm table-bordered mb-0" style="font-size:.8rem">
                <thead class="thead-tb text-center"><tr><th>Sexe</th><th>N</th><th>Tabac %</th><th>Chicha %</th><th>Puff %</th><th>VAPE %</th><th>Kobolo %</th><th>Cannabis %</th><th>Halluci. %</th><th>Passif %</th></tr></thead>
                <tbody>
                  <?php foreach ($par_sexe as $sx):
                    $b = fn($v) => '<span class="badge bg-'.((float)$v>0?'warning text-dark':'secondary').'">'.number_format((float)$v,2).'%</span>';
                  ?>
                  <tr>
                    <td class="fw-bold"><?= $sx['sexe']==='M' ? '♂ Garçons' : ($sx['sexe']==='F' ? '♀ Filles' : $sx['sexe']) ?></td>
                    <td class="text-center"><?= number_format($sx['n']) ?></td>
                    <td class="text-center"><?= $b($sx['tabac']) ?><br><small class="text-muted"><?= number_format($sx['n_tabac']) ?></small></td>
                    <td class="text-center"><?= $b($sx['chicha']) ?><br><small class="text-muted"><?= number_format($sx['n_chicha']) ?></small></td>
                    <td class="text-center"><?= $b($sx['puff']) ?><br><small class="text-muted"><?= number_format($sx['n_puff']) ?></small></td>
                    <td class="text-center"><?= $b($sx['vape']) ?><br><small class="text-muted"><?= number_format($sx['n_vape']) ?></small></td>
                    <td class="text-center"><?= $b($sx['kobolo']) ?><br><small class="text-muted"><?= number_format($sx['n_kobolo']) ?></small></td>
                    <td class="text-center"><?= $b($sx['cannabis']) ?><br><small class="text-muted"><?= number_format($sx['n_cannabis']) ?></small></td>
                    <td class="text-center"><?= $b($sx['hallucino']) ?><br><small class="text-muted"><?= number_format($sx['n_hallucino']) ?></small></td>
                    <td class="text-center"><?= $b($sx['passif']) ?><br><small class="text-muted"><?= number_format($sx['n_passif']) ?></small></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <!-- Par classe -->
        <div class="col-12 col-md-6">
          <div class="card shadow-sm h-100">
            <div class="card-header tb-card-header"><small class="fw-bold"><i class="bi bi-mortarboard"></i> Par classe — toutes substances</small></div>
            <div class="table-responsive">
              <table class="table table-sm table-bordered mb-0" style="font-size:.8rem">
                <thead class="thead-tb text-center"><tr><th>Classe</th><th>N</th><th>Tabac exp.%</th><th>Tabac actif%</th><th>Chicha%</th><th>Kobolo%</th><th>Halluci.%</th></tr></thead>
                <tbody>
                  <?php foreach ($par_classe as $cl):
                    $b = fn($v) => '<span class="badge bg-'.((float)$v>0?'warning text-dark':'secondary').'">'.number_format((float)$v,2).'%</span>';
                  ?>
                  <tr>
                    <td class="fw-semibold"><?= $cl['classe'] ?></td>
                    <td class="text-center"><?= number_format($cl['n']) ?></td>
                    <td class="text-center"><?= $b($cl['pct_exp']) ?><br><small class="text-muted"><?= number_format($cl['n_tabac_exp']) ?></small></td>
                    <td class="text-center"><?= $b($cl['tabac']) ?><br><small class="text-muted"><?= number_format($cl['n_tabac']) ?></small></td>
                    <td class="text-center"><?= $b($cl['chicha']) ?><br><small class="text-muted"><?= number_format($cl['n_chicha']) ?></small></td>
                    <td class="text-center"><?= $b($cl['kobolo']) ?><br><small class="text-muted"><?= number_format($cl['n_kobolo']) ?></small></td>
                    <td class="text-center"><?= $b($cl['hallucino']) ?><br><small class="text-muted"><?= number_format($cl['n_hallucino']) ?></small></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- TOP ÉTABLISSEMENTS -->
      <div class="card shadow-sm mb-4">
        <div class="card-header tb-card-header"><small class="fw-bold"><i class="bi bi-building"></i> Top 20 établissements — toutes substances</small></div>
        <div class="table-responsive">
          <table class="table table-sm table-hover table-bordered mb-0" style="font-size:.8rem">
            <thead class="thead-tb text-center">
              <tr><th class="text-start">Établissement</th><th>Ville</th><th>N</th><th>Tabac %</th><th>Chicha %</th><th>Kobolo %</th><th>Cannabis %</th><th>Halluci. %</th></tr>
            </thead>
            <tbody>
              <?php foreach ($par_etab as $e):
                $b = fn($v,$s=10) => '<span class="badge bg-'.((float)$v>=$s?'danger':((float)$v>0?'warning text-dark':'secondary')).'">'.number_format((float)$v,2).'%</span>';
              ?>
              <tr>
                <td class="fw-semibold small"><?= nettoyer($e['etablissement']) ?></td>
                <td class="small"><?= nettoyer($e['ville'] ?? '') ?></td>
                <td class="text-center"><?= number_format($e['n']) ?></td>
                <td class="text-center"><?= $b($e['tabac'],15) ?><br><small class="text-muted"><?= $e['n_tabac'] ?></small></td>
                <td class="text-center"><?= $b($e['chicha'],10) ?><br><small class="text-muted"><?= $e['n_chicha'] ?></small></td>
                <td class="text-center"><?= $b($e['kobolo'],5) ?><br><small class="text-muted"><?= $e['n_kobolo'] ?></small></td>
                <td class="text-center"><?= $b($e['cannabis'],5) ?><br><small class="text-muted"><?= $e['n_cannabis'] ?></small></td>
                <td class="text-center"><?= $b($e['hallucino'],10) ?><br><small class="text-muted"><?= $e['n_hallucino'] ?></small></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- RAISONS DE FUMER + FORMES D'ACHAT + TABAGISME ÉCOLE -->
      <div class="row g-3 mb-4">

        <!-- Raisons de fumer - graphique + tableau -->
        <div class="col-12 col-md-5">
          <div class="card shadow-sm h-100">
            <div class="card-header tb-card-header">
              <small class="fw-bold"><i class="bi bi-question-circle text-warning"></i> Pourquoi fumer ? (raisons citées, n=<?= $n_avec_raison ?>)</small>
            </div>
            <div class="card-body">
              <?php if (empty($par_raison)): ?>
              <p class="text-muted text-center">Aucune donnée</p>
              <?php else: ?>
              <canvas id="chartRaisons" height="<?= min(350, count($par_raison)*28) ?>"></canvas>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Formes d'achat - donut -->
        <div class="col-12 col-md-4">
          <div class="card shadow-sm h-100">
            <div class="card-header tb-card-header">
              <small class="fw-bold"><i class="bi bi-bag text-info"></i> Formes d'achat (n=<?= $n_avec_forme ?>)</small>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
              <?php if (empty($par_forme)): ?>
              <p class="text-muted">Aucune donnée</p>
              <?php else: ?>
              <canvas id="chartFormes" style="max-height:280px"></canvas>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Tabagisme dans l'école - donut -->
        <div class="col-12 col-md-3">
          <div class="card shadow-sm h-100">
            <div class="card-header tb-card-header">
              <small class="fw-bold"><i class="bi bi-building-exclamation text-danger"></i> Fumée dans l'école</small>
            </div>
            <div class="card-body text-center">
              <?php if ($stats_ecole && (int)$stats_ecole['total_repondants'] > 0): ?>
              <div style="font-size:2.5rem;font-weight:800;color:<?= (float)$stats_ecole['pct_vu_ecole'] > 20 ? '#dc2626' : '#f59e0b' ?>">
                <?= $stats_ecole['pct_vu_ecole'] ?>%
              </div>
              <p class="text-muted small mb-2"><?= number_format((int)$stats_ecole['n_vu_ecole']) ?> / <?= number_format((int)$stats_ecole['total_repondants']) ?> élèves ont vu quelqu'un fumer dans l'école</p>
              <canvas id="chartEcole" style="max-height:180px"></canvas>
              <?php if ((float)$stats_ecole['pct_vu_ecole'] > 20): ?>
              <div class="alert alert-danger py-1 mt-2 small"><i class="bi bi-exclamation-triangle-fill"></i> Taux élevé</div>
              <?php endif; ?>
              <?php else: ?>
              <p class="text-muted">Aucune donnée</p>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- GRAPHIQUE STATUT SOCIAL PÈRE -->
      <?php if (!empty($par_prof_pere)): ?>
      <div class="card shadow-sm mb-4">
        <div class="card-header tb-card-header">
          <small class="fw-bold"><i class="bi bi-bar-chart-steps text-primary"></i> Exposition aux substances par profession du père (top 10)</small>
        </div>
        <div class="card-body">
          <canvas id="chartProfPere" height="<?= min(300, count(array_slice($par_prof_pere,0,10))*28) ?>"></canvas>
        </div>
      </div>
      <?php endif; ?>

      <!-- ANALYSE STATUT SOCIAL PARENTS vs SUBSTANCES -->
      <div class="card shadow-sm mb-4">
        <div class="card-header tb-card-header d-flex justify-content-between align-items-center">
          <small class="fw-bold"><i class="bi bi-people text-primary"></i> Analyse croisée — Statut social des parents vs exposition aux substances</small>
          <span class="badge bg-primary">Professions avec ≥ 30 élèves</span>
        </div>
        <ul class="nav nav-tabs px-3 pt-2" id="tabParents" role="tablist">
          <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabPere">Profession du Père</button></li>
          <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabMere">Profession de la Mère</button></li>
        </ul>
        <div class="tab-content">

          <!-- Père -->
          <div class="tab-pane fade show active" id="tabPere">
            <div class="table-responsive">
              <table class="table table-sm table-hover table-bordered mb-0" style="font-size:.8rem">
                <thead class="thead-tb text-center">
                  <tr><th class="text-start">Profession du Père</th><th>N élèves</th><th>Tabac actif %</th><th>Chicha %</th><th>Halluci. %</th><th>Passif exposé %</th></tr>
                </thead>
                <tbody>
                <?php if (empty($par_prof_pere)): ?>
                <tr><td colspan="6" class="text-muted text-center py-3">Aucune donnée disponible</td></tr>
                <?php else:
                  $b = fn($v,$s=10) => '<span class="badge bg-'.((float)$v>=$s?'danger':((float)$v>0?'warning text-dark':'secondary')).'">'.number_format((float)$v,2).'%</span>';
                  foreach ($par_prof_pere as $p): ?>
                <tr>
                  <td class="fw-semibold"><?= htmlspecialchars($p['profession']) ?></td>
                  <td class="text-center"><?= number_format($p['n']) ?></td>
                  <td class="text-center"><?= $b($p['pct_tabac'],15) ?> <small class="text-muted"><?= $p['n_tabac'] ?></small></td>
                  <td class="text-center"><?= $b($p['pct_chicha'],10) ?> <small class="text-muted"><?= $p['n_chicha'] ?></small></td>
                  <td class="text-center"><?= $b($p['pct_hallucino'],10) ?> <small class="text-muted"><?= $p['n_hallucino'] ?></small></td>
                  <td class="text-center"><?= $b($p['pct_passif'],30) ?> <small class="text-muted"><?= $p['n_passif'] ?></small></td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Mère -->
          <div class="tab-pane fade" id="tabMere">
            <div class="table-responsive">
              <table class="table table-sm table-hover table-bordered mb-0" style="font-size:.8rem">
                <thead class="thead-tb text-center">
                  <tr><th class="text-start">Profession de la Mère</th><th>N élèves</th><th>Tabac actif %</th><th>Chicha %</th><th>Halluci. %</th><th>Passif exposé %</th></tr>
                </thead>
                <tbody>
                <?php if (empty($par_prof_mere)): ?>
                <tr><td colspan="6" class="text-muted text-center py-3">Aucune donnée disponible</td></tr>
                <?php else:
                  $b2 = fn($v,$s=10) => '<span class="badge bg-'.((float)$v>=$s?'danger':((float)$v>0?'warning text-dark':'secondary')).'">'.number_format((float)$v,2).'%</span>';
                  foreach ($par_prof_mere as $p): ?>
                <tr>
                  <td class="fw-semibold"><?= htmlspecialchars($p['profession']) ?></td>
                  <td class="text-center"><?= number_format($p['n']) ?></td>
                  <td class="text-center"><?= $b2($p['pct_tabac'],15) ?> <small class="text-muted"><?= $p['n_tabac'] ?></small></td>
                  <td class="text-center"><?= $b2($p['pct_chicha'],10) ?> <small class="text-muted"><?= $p['n_chicha'] ?></small></td>
                  <td class="text-center"><?= $b2($p['pct_hallucino'],10) ?> <small class="text-muted"><?= $p['n_hallucino'] ?></small></td>
                  <td class="text-center"><?= $b2($p['pct_passif'],30) ?> <small class="text-muted"><?= $p['n_passif'] ?></small></td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>

        </div>
      </div>

      <!-- RAPPORT TEXTE -->
      <div class="card shadow-sm mb-4">
        <div class="card-header tb-card-header d-flex justify-content-between align-items-center no-print">
          <small class="fw-bold"><i class="bi bi-file-text"></i> Rapport synthétique (copiable)</small>
          <button class="btn btn-sm btn-outline-secondary" onclick="navigator.clipboard.writeText(document.getElementById('rTxt').innerText).then(()=>alert('Copié !'))">
            <i class="bi bi-copy"></i> Copier
          </button>
        </div>
        <div class="card-body p-3">
          <pre id="rTxt" style="font-size:.78rem;white-space:pre-wrap;background:#f8f9fa;padding:1rem;border-radius:.4rem;"><?= htmlspecialchars($rapport_texte) ?></pre>
        </div>
      </div>

      <?php endif; ?>
    </main>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= APP_URL ?>/assets/js/main.js"></script>
<?php if ($stats): ?>
<script>
const labels = ['Tabac','Tabac s.fumée','Chicha','Puff','VAPE','Kobolo','Cannabis','Halluci.','Tab.passif'];
const dataExp   = <?= json_encode([
  (float)$stats['pct_tabac_exp'],  (float)$stats['pct_tabac_sf'],
  (float)$stats['pct_chicha_exp'], (float)$stats['pct_puff_exp'],
  (float)$stats['pct_vape_exp'],   (float)$stats['pct_kobolo_exp'],
  (float)$stats['pct_cannabis_exp'], 0, 0
]) ?>;
const dataActif = <?= json_encode([
  (float)$stats['pct_tabac_actif'], 0,
  (float)$stats['pct_chicha'],      (float)$stats['pct_puff'],
  (float)$stats['pct_vape'],        (float)$stats['pct_kobolo'],
  (float)$stats['pct_cannabis'],    (float)$stats['pct_hallucino'],
  (float)$stats['pct_passif']
]) ?>;
new Chart(document.getElementById('chartSubst'), {
  type: 'bar',
  data: {
    labels,
    datasets: [
      { label:'Expérimenté %', data: dataExp,   backgroundColor:'rgba(251,146,60,0.7)', borderRadius:4 },
      { label:'Actif/Exposé %',data: dataActif, backgroundColor:'rgba(239,68,68,0.85)', borderRadius:4 }
    ]
  },
  options: {
    plugins:{ legend:{display:true,position:'top'} },
    scales:{ y:{ beginAtZero:true, ticks:{ callback:v=>v+'%' } } }
  }
});
new Chart(document.getElementById('chartProv'), {
  type: 'bar',
  data: {
    labels: <?= json_encode(array_column($par_province,'province')) ?>,
    datasets: [
      { label:'Tabac actif %',  data: <?= json_encode(array_map('floatval', array_column($par_province,'tabac'))) ?>,    backgroundColor:'#ef4444', borderRadius:4 },
      { label:'Chicha actif %', data: <?= json_encode(array_map('floatval', array_column($par_province,'chicha'))) ?>,   backgroundColor:'#f59e0b', borderRadius:4 },
      { label:'Hallucinog. %',  data: <?= json_encode(array_map('floatval', array_column($par_province,'hallucino'))) ?>,backgroundColor:'#8b5cf6', borderRadius:4 },
      { label:'Passif %',       data: <?= json_encode(array_map('floatval', array_column($par_province,'passif'))) ?>,   backgroundColor:'#94a3b8', borderRadius:4 }
    ]
  },
  options: { scales:{ y:{ beginAtZero:true, ticks:{ callback:v=>v+'%' } } } }
});

// Graphique raisons de fumer
<?php if (!empty($par_raison)): ?>
new Chart(document.getElementById('chartRaisons'), {
  type: 'bar',
  data: {
    labels: <?= json_encode(array_map(fn($r) => mb_substr($r['raison'],0,35,'UTF-8'), $par_raison)) ?>,
    datasets: [{
      label: 'Nombre d\'élèves',
      data: <?= json_encode(array_column($par_raison,'n')) ?>,
      backgroundColor: 'rgba(251,146,60,0.85)',
      borderRadius: 4
    }]
  },
  options: {
    indexAxis: 'y',
    plugins: { legend: { display: false } },
    scales: { x: { beginAtZero: true } }
  }
});
<?php endif; ?>

// Graphique formes d'achat
<?php if (!empty($par_forme)): ?>
new Chart(document.getElementById('chartFormes'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode(array_map(fn($f) => mb_substr($f['forme'],0,30,'UTF-8'), $par_forme)) ?>,
    datasets: [{
      data: <?= json_encode(array_column($par_forme,'n')) ?>,
      backgroundColor: ['#3b82f6','#ef4444','#f59e0b','#10b981','#8b5cf6','#ec4899','#06b6d4','#84cc16']
    }]
  },
  options: {
    plugins: {
      legend: { position: 'right', labels: { font: { size: 11 } } }
    }
  }
});
<?php endif; ?>

// Graphique tabagisme école vs non
<?php if ($stats_ecole && (int)$stats_ecole['total_repondants'] > 0): ?>
new Chart(document.getElementById('chartEcole'), {
  type: 'doughnut',
  data: {
    labels: ['Ont vu fumer dans l\'école', 'N\'ont pas vu'],
    datasets: [{
      data: [
        <?= (int)$stats_ecole['n_vu_ecole'] ?>,
        <?= (int)$stats_ecole['total_repondants'] - (int)$stats_ecole['n_vu_ecole'] ?>
      ],
      backgroundColor: ['#ef4444','#e5e7eb']
    }]
  },
  options: {
    plugins: {
      legend: { position: 'bottom' },
      tooltip: { callbacks: { label: ctx => ctx.label + ': ' + ctx.raw.toLocaleString() + ' (' + ((ctx.raw / <?= (int)$stats_ecole['total_repondants'] ?>) * 100).toFixed(1) + '%)' } }
    }
  }
});
<?php endif; ?>

// Graphique statut social père (top 10)
<?php if (!empty($par_prof_pere)): ?>
new Chart(document.getElementById('chartProfPere'), {
  type: 'bar',
  data: {
    labels: <?= json_encode(array_map(fn($p) => mb_substr($p['profession'],0,20,'UTF-8'), array_slice($par_prof_pere,0,10))) ?>,
    datasets: [
      { label: 'Tabac %',  data: <?= json_encode(array_map('floatval', array_column(array_slice($par_prof_pere,0,10),'pct_tabac'))) ?>,  backgroundColor: '#ef4444', borderRadius: 3 },
      { label: 'Chicha %', data: <?= json_encode(array_map('floatval', array_column(array_slice($par_prof_pere,0,10),'pct_chicha'))) ?>, backgroundColor: '#f59e0b', borderRadius: 3 },
      { label: 'Halluci.%',data: <?= json_encode(array_map('floatval', array_column(array_slice($par_prof_pere,0,10),'pct_hallucino'))) ?>,backgroundColor: '#8b5cf6', borderRadius: 3 }
    ]
  },
  options: {
    indexAxis: 'y',
    scales: { x: { beginAtZero: true, ticks: { callback: v => v+'%' } } }
  }
});
<?php endif; ?>
</script>
<?php endif; ?>
</body>
</html>
