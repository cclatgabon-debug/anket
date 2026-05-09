<?php
// Comptage précis des colonnes dans INSERT
$insert_sql = "INSERT INTO reponses_eleves (
        horodateur, campagne_etablissement_id, zone, localite, etablissement_code,
        sexe, age, classe, statut_classe, tranche_age,
        profession_pere, profession_mere, situation_familiale,
        tabac_experimente, tabac_fumeur_actif, tabac_age_initiation, tabac_age_premiere_cig,
        tabac_jours_30, tabac_nb_par_jour, tabac_sans_fumee,
        tabac_tentative_arret, tabac_aide_arret, tabac_raison,
        tabac_achat_forme, tabac_achat_refuse_age,
        tabagisme_passif_expose, tabagisme_passif_maison_jours, tabagisme_passif_public_jours,
        tabagisme_ecole,
        messages_anti_tabac, enseignement_tabac,
        pub_tabac_point_vente, offre_gratuite_tabac,
        cig_electronique_entendu, cig_electronique_type, cig_electronique_usage,
        chicha_experimente, chicha_fumeur_actif,
        code_recenseur, saisi_par, saisi_le
    )";

$col_array = preg_split('/\s*,\s*/', trim(preg_replace('/INSERT INTO reponses_eleves \((.*?)\).*/s', '$1', $insert_sql)));
echo "Nombre de colonnes : " . count($col_array) . "\n";
echo "Liste :\n";
foreach ($col_array as $i => $col) {
    echo ($i + 1) . ". $col\n";
}
