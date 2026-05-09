<?php
// Comptage précis des placeholders
$values = "?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";

$placeholders = preg_match_all('/\?/', $values, $matches);
echo "Nombre de placeholders : " . $placeholders . "\n";
echo "Attendu : 60\n";

// Compter les colonnes dans l'INSERT
$columns = "horodateur, enquete_id, campagne_etablissement_id, numero_questionnaire,
        sexe, age, classe, tabac_experimente, tabac_fumeur_actif, tabac_age_initiation,
        chicha_experimente, chicha_fumeur_actif, puff_experimente, puff_fumeur_actif,
        vape_experimente, vape_fumeur_actif, kobolo_experimente, kobolo_consommateur_actif,
        cannabis_experimente, cannabis_consommateur_actif, sirop_codeine, marijuana,
        cocaine, heroine, mdma_ecstasy, solvants_colle,
        tabagisme_passif_expose, zone, localite, etablissement_code,
        statut_classe, tranche_age, profession_pere, profession_mere, situation_familiale,
        tabac_age_premiere_cig, tabac_jours_30, tabac_nb_par_jour, tabac_sans_fumee,
        tabac_tentative_arret, tabac_aide_arret, tabac_raison, tabac_achat_forme,
        tabac_achat_refuse_age, tabagisme_passif_maison_jours, tabagisme_passif_public_jours,
        tabagisme_ecole, messages_anti_tabac, mises_en_garde_paquets, enseignement_tabac,
        pub_tabac_point_vente, offre_gratuite_tabac, cig_electronique_entendu,
        cig_electronique_type, cig_electronique_usage, substance_hallucinogene,
        substance_hallucinogene_type, code_recenseur, saisi_par, saisi_le";

$col_array = array_map('trim', explode(',', $columns));
echo "Nombre de colonnes : " . count($col_array) . "\n";
