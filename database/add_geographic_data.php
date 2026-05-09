<?php
/**
 * Vérification et ajout des données géographiques (provinces, villes, établissements)
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../includes/config.php';

global $pdo;

echo "=== Vérification et Ajout des Données Géographiques ===\n\n";

// Données fournies par l'utilisateur
$provinces_data = [
    'Estuaire' => ['code' => 'A', 'region' => 'Estuaire', 'villes' => [
        1 => 'Libreville',
        2 => 'Owendo',
        3 => 'Akanda',
        4 => 'Ntoum',
        5 => 'Kango',
        6 => 'Cocobeach'
    ]],
    'Haut-Ogooué' => ['code' => 'B', 'region' => 'Haut-Ogooué', 'villes' => [
        1 => 'Franceville',
        2 => 'Moanda',
        3 => 'Akieni',
        4 => 'Bakoumba',
        5 => 'Bongoville',
        6 => 'Leconi',
        7 => 'Ngouoni',
        8 => 'Okondja'
    ]],
    'Moyen-Ogooué' => ['code' => 'C', 'region' => 'Moyen-Ogooué', 'villes' => [
        1 => 'Lambaréné',
        2 => 'Ndjolé'
    ]],
    'Ngounié' => ['code' => 'D', 'region' => 'Ngounié', 'villes' => [
        1 => 'Mouila',
        2 => 'Lebamba',
        3 => 'Fougamou',
        5 => 'Ndéndé'
    ]],
    'Nyanga' => ['code' => 'E', 'region' => 'Nyanga', 'villes' => [
        1 => 'Tchibanga',
        2 => 'Mayumba'
    ]],
    'Ogooué-Ivindo' => ['code' => 'F', 'region' => 'Ogooué-Ivindo', 'villes' => [
        1 => 'Makokou',
        2 => 'Ovan'
    ]],
    'Ogooué-Lolo' => ['code' => 'G', 'region' => 'Ogooué-Lolo', 'villes' => [
        1 => 'Koulamoutou',
        2 => 'Lastourville'
    ]],
    'Ogooué-Maritime' => ['code' => 'I', 'region' => 'Ogooué-Maritime', 'villes' => [
        1 => 'Port-Gentil'
    ]],
    'Woleu-Ntem' => ['code' => 'J', 'region' => 'Woleu-Ntem', 'villes' => [
        1 => 'Oyem',
        2 => 'Bitam',
        3 => 'Mitzic'
    ]]
];

// Établissements par province et ville
$etablissements_data = [
    'Estuaire' => [
        'Libreville' => [
            'Lycée National Léon MBA',
            'Lycée Paul IDJENDJE GONDJOUT',
            'Lycée MIKOLONGO',
            'Lycée DIBA DIBA',
            "Lycée d'Application Nelson Mandela",
            'Collège et Lycée Notre Dame de QUABEN',
            'Collège et Lycée CALASANZ',
            'Collège Capitaine Charles NTCHORERE',
            'C.E.S Anges MBA',
            'C.E.S BÂ OUMAR',
            'C.E.S Léon MBA 1',
            'C.E.S Léon MBA 2',
            'Collège et Lycée Sainte Marie',
            'Lycée Mgr. BESSIEUX',
            'Collège Saint Jean Marie Vianney',
            "Lycée d'Akébé ville",
            'Lycée Georges MABIGNATH',
            'Collège Georges MABIGNATH',
            'Lycée Evangélique de Baraka',
            'C.E.S Public Olivier AMBAYE',
            'Lycée Raymond BOUKAT',
            "Lycée evangélique BEKALE SALA Luc",
            'Lycée Paul EMANE EYEGUE',
            'Lycée Jean Hilaire AUBAM EYEGHE',
            'Lycée de MONTALIER',
            'Lycée DJOUE DABANY',
            'Lycée Jean Hilaire OBIANG ETOUGHE',
            'Lycée Mohamed ARISSANI',
            "Lycée Privée de Nzeng-Ayong (MBELE)",
            'Lycée Privé Vincent de Paul NYONDA',
            'C.E.S AWENDJÉ',
            "Lycée Evangélique N'NANG ESSONO Samuel",
            'Collège Mgr BESSIEUX',
            'C.E.S DAMAS',
            'C.E.S Raymond BOUKA',
            'Lycée MIKOLONGO',
            'Lycée Immaculée Conception',
            'C.E.S Nelson Mandela',
            'Lycée de AWENDJÉ',
            'CES Public du Centre',
            'Lycée ENSET',
            "Lycée Alliance Chrétienne Jérémie BAKOUKOU BA MOUDY"
        ],
        'Owendo' => [
            'Complexe Lycée Technique National Omar BONGO',
            "Lycée André Gustave ANGUILET",
            "Collège Evangélique d'Owendo",
            "Lycée d'Alénakiri",
            "C.E.S d'Alénakiri"
        ],
        'Akanda' => [
            "Lycée Public d'Avormbam",
            "C.E.S Public d'Avormbam",
            "Lycée Public Louis BIGMAN",
            "C.E.S du Cap Estérias"
        ],
        'Ntoum' => [
            'Lycée Technique de Bikélé',
            'Lycée Technique de Ntoum',
            'Lycée Lubin Martial NTOUTOUM',
            'C.E.S CIM Gabon',
            'Lycée Public de Bikélé',
            "Lycée Privé International Berthe et Jean",
            'C.E.S Public de BIKELE',
            'C.E.S Public de MEYANG'
        ],
        'Kango' => [
            'Lycée Marcelin NDONG BYE'
        ],
        'Cocobeach' => [
            "Lycée Public Pascale NZE"
        ]
    ],
    'Haut-Ogooué' => [
        'Franceville' => [
            'Lycée Public Eugène Marcel AMOGHO',
            'Lycée Evangélique de Franceville',
            "Lycée de Hamed Khadim OYABI",
            'Lycée Catholique Mgr. Jean Jérôme ADAM',
            "Lycée de l'Excellence de Franceville",
            'C.E.S Mamadou LEWO'
        ],
        'Moanda' => [
            'Lycée Public Rigobert LANDJI',
            'Lycée Public Henry SYLVOZ',
            "Lycée Alliance Chrétienne Rose MASSAMBO",
            'Collège et Lycée Saint Dominique',
            'C.E.S OUELE (SUCAF)'
        ],
        'Akieni' => [
            'Lycée Public Toussaint PITTY'
        ],
        'Bakoumba' => [
            'C.E.S Pierre OUTOU BOUKOUYA'
        ],
        'Bongoville' => [
            'C.E.S Lucien KOUNA'
        ],
        'Leconi' => [
            'C.E.S KAKOGHO de Léconie'
        ],
        'Ngouoni' => [
            'C.E.S Eugène MICKOTO'
        ],
        'Okondja' => [
            'Lycée Public Luc OKENKALI'
        ]
    ],
    'Moyen-Ogooué' => [
        'Lambaréné' => [
            'Lycée Public Charles MEFANE',
            'Lycée Evangélique Michel FANGUINOVENY',
            'Lycée Public Aubin Georges MOUDJECKOU',
            'Lycée Catholique Mgr. Jean Baptiste ADIWA',
            'Lycée NGUEMA MBOUMBA'
        ],
        'Ndjolé' => [
            'Lycée Public François MEYE'
        ]
    ],
    'Ngounié' => [
        'Mouila' => [
            'Lycée Public Jean Jacques BOUCAVEL',
            "Lycée de l'Excellence",
            'Lycée et Collège Val Marie',
            'Lycée et Collège Saint Gabriel',
            'Collège Alliance Chrétienne Sylvain KIVI BOUDIONGO',
            'C.E.S Albert Martin SAMBAT'
        ],
        'Lebamba' => [
            'Lycée Daniel Didier ROGUET',
            "Lycée de l'Alliance Chrétienne Marc DIVINGOU"
        ],
        'Fougamou' => [
            'Lycée Public Léon MBOUMBA',
            'Lycée Technique'
        ],
        'Ndéndé' => [
            'Lycée Public Paul Mari YEMBI'
        ]
    ],
    'Nyanga' => [
        'Tchibanga' => [
            'Lycée Public Général Nazaire BOULINGUI',
            'Lycée Public Etienne KOUMBA NZIENGUI',
            "Lycée de l'Alliance Chrétienne Jean Paul MBADINGA-BOUCKAT",
            'Lycée et Collège Horizon'
        ],
        'Mayumba' => [
            'Lycée Public Jean Baptiste MOANDAT'
        ]
    ],
    'Ogooué-Ivindo' => [
        'Makokou' => [
            'Lycée Public Alexandre SAMBA',
            'C.E.S de Makokou',
            'Lycée Evangélique Marc ESSIA NSOMORE',
            'Lycée Catholique Notre Dame des Victoires'
        ],
        'Ovan' => [
            "C.E.S Daniel Hubert N'NA EKAMKAM"
        ]
    ],
    'Ogooué-Lolo' => [
        'Koulamoutou' => [
            'Lycée Public Jean Stanislas MIGOLET',
            'Lycée Catholique Notre Dame de la Salette',
            "Lycée de l'Alliance Chrétienne David MICKOMBO",
            'Lycée Privé MOUTOU MAMBOU'
        ],
        'Lastourville' => [
            'Lycée Public Jean Arsène BOUNGUENDZA',
            'Collège et Lycée Saint Pierre Claver de MAMBORO'
        ]
    ],
    'Ogooué-Maritime' => [
        'Port-Gentil' => [
            'Lycée Thuriaf BANTSANTSA',
            'Lycée Evangélique OGOULA MBEYE',
            'Collège et Lycée Mgr RAPONDA Walker',
            'Collège Delta',
            'C.E.S du Parc',
            'C.E.S Bac Aviation',
            'Lycée technique Jean Fidèle OTANDO'
        ]
    ],
    'Woleu-Ntem' => [
        'Oyem' => [
            "Lycée d'Etat Richard Nguema Bekale",
            'Lycée Evangélique Marie NKONE',
            "Lycée de l'Alliance Chrétienne Martin EFFA NDONG",
            'Lycée Catholique Mgr. François Xavier NDONG',
            'Collège Public Edouard EKOGHA MENGUE',
            'Collège ONDO et Fls',
            'Collège MINDZIÉ Marie-Daniel',
            'Lycée Technique Bernard OBIANG',
            "Lycée de l'Excellence",
            'Lycée et Collège Dominique Savio'
        ],
        'Bitam' => [
            "Lycée d'Etat Simon Oyono Aba'a",
            "Lycée de l'Excellence",
            'Lycée Evangélique Edzang Nkulu',
            'Collège et Lycée Jésus Marie'
        ],
        'Mitzic' => [
            'Lycée Public Moïse NKOGHE MVE',
            'Collège Saint Joseph'
        ]
    ]
];

try {
    $pdo->beginTransaction();

    // 1. Ajouter les provinces
    echo "1. Vérification des provinces...\n";
    $provinces_added = 0;
    $province_ids = [];

    foreach ($provinces_data as $province_name => $data) {
        $stmt = $pdo->prepare("SELECT id FROM provinces WHERE nom = ?");
        $stmt->execute([$province_name]);
        $existing = $stmt->fetchColumn();

        if (!$existing) {
            $stmt = $pdo->prepare("INSERT INTO provinces (code, nom, region) VALUES (?, ?, ?)");
            $stmt->execute([$data['code'], $province_name, $data['region']]);
            $province_id = $pdo->lastInsertId();
            $provinces_added++;
            echo "   ✅ Province ajoutée : $province_name\n";
        } else {
            $province_id = $existing;
            echo "   ℹ️ Province existe déjà : $province_name\n";
        }
        $province_ids[$province_name] = $province_id;
    }

    echo "\n   Total provinces ajoutées : $provinces_added\n\n";

    // 2. Ajouter les villes
    echo "2. Vérification des villes...\n";
    $villes_added = 0;
    $ville_ids = [];

    foreach ($provinces_data as $province_name => $data) {
        $province_id = $province_ids[$province_name];
        
        foreach ($data['villes'] as $ville_code => $ville_name) {
            $stmt = $pdo->prepare("SELECT id FROM villes WHERE nom = ? AND province_id = ?");
            $stmt->execute([$ville_name, $province_id]);
            $existing = $stmt->fetchColumn();

            if (!$existing) {
                $stmt = $pdo->prepare("INSERT INTO villes (province_id, nom, type) VALUES (?, ?, 'urbain')");
                $stmt->execute([$province_id, $ville_name]);
                $ville_id = $pdo->lastInsertId();
                $villes_added++;
                echo "   ✅ Ville ajoutée : $ville_name ($province_name)\n";
            } else {
                $ville_id = $existing;
            }
            $ville_ids[$province_name][$ville_name] = $ville_id;
        }
    }

    echo "\n   Total villes ajoutées : $villes_added\n\n";

    // 3. Ajouter les établissements
    echo "3. Vérification des établissements...\n";
    $etablissements_added = 0;
    $etablissement_count = 0;

    foreach ($etablissements_data as $province_name => $villes) {
        $province_id = $province_ids[$province_name];
        
        foreach ($villes as $ville_name => $etabs) {
            $ville_id = $ville_ids[$province_name][$ville_name];
            
            foreach ($etabs as $etab_nom) {
                $etablissement_count++;
                
                // Générer un code unique pour l'établissement
                $etab_code = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $etab_nom), 0, 15)) . rand(100, 999);
                
                $stmt = $pdo->prepare("SELECT id FROM etablissements WHERE nom = ? AND ville_id = ?");
                $stmt->execute([$etab_nom, $ville_id]);
                $existing = $stmt->fetchColumn();

                if (!$existing) {
                    $stmt = $pdo->prepare("INSERT INTO etablissements (code, nom, province_id, ville_id, type_etablissement, cycle, milieu) VALUES (?, ?, ?, ?, 'lycee', 'secondaire', 'urbain')");
                    $stmt->execute([$etab_code, $etab_nom, $province_id, $ville_id]);
                    $etablissements_added++;
                    echo "   ✅ Établissement ajouté : $etab_nom\n";
                }
            }
        }
    }

    echo "\n   Total établissements ajoutés : $etablissements_added / $etablissement_count\n\n";

    $pdo->commit();

    echo "✅ Opération terminée avec succès !\n";
    echo "   Provinces ajoutées : $provinces_added\n";
    echo "   Villes ajoutées : $villes_added\n";
    echo "   Établissements ajoutés : $etablissements_added\n";

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "❌ Erreur : " . $e->getMessage() . "\n";
    exit(1);
}
