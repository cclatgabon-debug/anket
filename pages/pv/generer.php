<?php
/**
 * Génération d'un procès-verbal PDF
 */

define('ANKET_ACCESS', true);
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

exigerConnexion();

global $pdo;

$enquete_id = (int)($_GET['enquete_id'] ?? 0);

if ($enquete_id === 0) {
    rediriger('pages/enquetes/liste.php', 'Enquête non spécifiée', 'danger');
}

// Récupérer l'enquête avec toutes les infos
$stmt = $pdo->prepare("SELECT e.*, ce.campagne_id, ce.etablissement_id,
                       c.titre as campagne_titre, c.annee, c.periode_debut, c.periode_fin,
                       et.nom as etablissement_nom, et.code as etablissement_code,
                       et.adresse, et.type_etablissement, et.cycle,
                       p.nom as province_nom, v.nom as ville_nom,
                       u.nom as saisi_par_nom, u.prenom as saisi_par_prenom
                       FROM enquetes e
                       JOIN campagne_etablissements ce ON e.campagne_etablissement_id = ce.id
                       JOIN campagnes c ON ce.campagne_id = c.id
                       JOIN etablissements et ON ce.etablissement_id = et.id
                       JOIN provinces p ON et.province_id = p.id
                       JOIN villes v ON et.ville_id = v.id
                       JOIN utilisateurs u ON e.saisi_par = u.id
                       WHERE e.id = ?");
$stmt->execute([$enquete_id]);
$enquete = $stmt->fetch();

if (!$enquete) {
    rediriger('pages/enquetes/liste.php', 'Enquête non trouvée', 'danger');
}

// Calculer les statistiques
$stats = calculerStatistiquesEnquete($enquete);

// Générer numéro PV
$numero_pv = genererNumeroPV($enquete_id, $enquete['province_nom']);

// Créer le PDF avec mPDF (si disponible) ou sortie HTML
// Pour cette version, on génère un HTML formaté pour impression/PDF

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PV <?= $numero_pv ?> - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            .page-break { page-break-after: always; }
            body { font-size: 11pt; }
        }
        
        .pv-header {
            border-bottom: 3px double #333;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        
        .pv-logo {
            height: 80px;
        }
        
        .pv-title {
            font-size: 18pt;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            margin: 20px 0;
        }
        
        .pv-section {
            margin-bottom: 20px;
        }
        
        .pv-section-title {
            font-weight: bold;
            text-transform: uppercase;
            border-bottom: 1px solid #333;
            padding-bottom: 5px;
            margin-bottom: 10px;
            font-size: 12pt;
        }
        
        .pv-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        
        .pv-table th, .pv-table td {
            border: 1px solid #333;
            padding: 8px;
            text-align: left;
        }
        
        .pv-table th {
            background-color: #f5f5f5;
            font-weight: bold;
        }
        
        .highlight-box {
            border: 2px solid #333;
            padding: 15px;
            margin: 15px 0;
            background-color: #fafafa;
        }
        
        .signature-box {
            margin-top: 50px;
            page-break-inside: avoid;
        }
        
        .signature-line {
            border-top: 1px solid #333;
            width: 250px;
            margin-top: 50px;
            padding-top: 5px;
        }
    </style>
</head>
<body class="p-4">
    <div class="container">
        <!-- Boutons d'action -->
        <div class="no-print mb-4 d-flex gap-2">
            <button onclick="window.print()" class="btn btn-primary">
                <i class="bi bi-printer"></i> Imprimer / PDF
            </button>
            <a href="<?= url('pages/enquetes/detail.php') ?>?id=<?= $enquete_id ?>" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Retour à l'enquête
            </a>
        </div>
        
        <!-- En-tête du PV -->
        <div class="pv-header">
            <div class="row">
                <div class="col-4 text-center">
                    <div style="border: 2px solid #333; padding: 10px; height: 100px; display: flex; align-items: center; justify-content: center;">
                        <span class="text-muted">LOGO<br>MINISTÈRE</span>
                    </div>
                </div>
                <div class="col-4 text-center">
                    <h5 class="mb-1">RÉPUBLIQUE GABONAISE</h5>
                    <p class="mb-0 small">Ministère de la Santé</p>
                    <p class="mb-0 small">Direction de la Santé Publique</p>
                </div>
                <div class="col-4 text-center">
                    <div style="border: 2px solid #333; padding: 10px; height: 100px; display: flex; align-items: center; justify-content: center;">
                        <span class="text-muted">LOGO<br>PROGRAMME</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Titre -->
        <div class="pv-title">
            Procès-Verbal d'Établissement N° <?= $numero_pv ?>
        </div>
        
        <!-- Section 1: Identification -->
        <div class="pv-section">
            <div class="pv-section-title">1. Identification de l'établissement</div>
            <div class="table-responsive"><table class="pv-table">
                <tr>
                    <th width="30%">Province</th>
                    <td><?= nettoyer($enquete['province_nom']) ?></td>
                </tr>
                <tr>
                    <th>Ville</th>
                    <td><?= nettoyer($enquete['ville_nom']) ?></td>
                </tr>
                <tr>
                    <th>Nom de l'établissement</th>
                    <td><strong><?= nettoyer($enquete['etablissement_nom']) ?></strong></td>
                </tr>
                <tr>
                    <th>Code établissement</th>
                    <td><?= nettoyer($enquete['etablissement_code']) ?></td>
                </tr>
                <tr>
                    <th>Type</th>
                    <td><?= ucfirst($enquete['type_etablissement']) ?> - <?= ucfirst($enquete['cycle']) ?></td>
                </tr>
                <tr>
                    <th>Adresse</th>
                    <td><?= nettoyer($enquete['adresse'] ?? 'Non renseignée') ?></td>
                </tr>
            </table></div>
        </div>
        
        <!-- Section 2: Contexte et méthodologie -->
        <div class="pv-section">
            <div class="pv-section-title">2. Contexte et méthodologie</div>
            <div class="table-responsive"><table class="pv-table">
                <tr>
                    <th width="30%">Campagne</th>
                    <td><?= nettoyer($enquete['campagne_titre']) ?> (<?= $enquete['annee'] ?>)</td>
                </tr>
                <tr>
                    <th>Date de l'enquête</th>
                    <td><?= formatDate($enquete['date_enquete']) ?></td>
                </tr>
                <tr>
                    <th>Type d'échantillonnage</th>
                    <td><?= ucfirst(str_replace('_', ' ', $enquete['type_echantillonnage'])) ?></td>
                </tr>
                <tr>
                    <th>Population totale</th>
                    <td><?= formatNombre($enquete['effectif_total_population']) ?> élèves</td>
                </tr>
                <tr>
                    <th>Effectif interrogé</th>
                    <td><strong><?= formatNombre($enquete['effectif_enquete']) ?> élèves</strong></td>
                </tr>
                <tr>
                    <th>Taux de réponse</th>
                    <td><?= formatPourcentage($stats['taux_participation'] ?? 0) ?></td>
                </tr>
                <tr>
                    <th>Type de questionnaire</th>
                    <td><?= ucfirst($enquete['questionnaire_type']) ?></td>
                </tr>
            </table></div>
        </div>
        
        <!-- Section 3: Profil des élèves -->
        <div class="pv-section">
            <div class="pv-section-title">3. Profil des élèves interrogés</div>
            
            <h6 class="fw-bold mt-3">Répartition par sexe</h6>
            <div class="table-responsive"><table class="pv-table">
                <thead>
                    <tr>
                        <th>Catégorie</th>
                        <th>Effectif</th>
                        <th>Pourcentage</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Garçons</td>
                        <td><?= formatNombre($enquete['nb_garcons']) ?></td>
                        <td><?= formatPourcentage($stats['garcons_pct'] ?? 0) ?></td>
                    </tr>
                    <tr>
                        <td>Filles</td>
                        <td><?= formatNombre($enquete['nb_filles']) ?></td>
                        <td><?= formatPourcentage($stats['filles_pct'] ?? 0) ?></td>
                    </tr>
                    <tr class="fw-bold">
                        <td>Total</td>
                        <td><?= formatNombre($enquete['nb_garcons'] + $enquete['nb_filles']) ?></td>
                        <td>100 %</td>
                    </tr>
                </tbody>
            </table></div>
            
            <h6 class="fw-bold mt-3">Répartition par niveau d'étude</h6>
            <div class="table-responsive"><table class="pv-table">
                <thead>
                    <tr>
                        <th>Niveau</th>
                        <th>Effectif</th>
                        <th>Pourcentage</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Seconde</td>
                        <td><?= formatNombre($enquete['nb_seconde']) ?></td>
                        <td><?= formatPourcentage(calculerPourcentage($enquete['nb_seconde'], $enquete['effectif_enquete'])) ?></td>
                    </tr>
                    <tr>
                        <td>Première</td>
                        <td><?= formatNombre($enquete['nb_premiere']) ?></td>
                        <td><?= formatPourcentage(calculerPourcentage($enquete['nb_premiere'], $enquete['effectif_enquete'])) ?></td>
                    </tr>
                    <tr>
                        <td>Terminale</td>
                        <td><?= formatNombre($enquete['nb_terminale']) ?></td>
                        <td><?= formatPourcentage(calculerPourcentage($enquete['nb_terminale'], $enquete['effectif_enquete'])) ?></td>
                    </tr>
                    <tr>
                        <td>Autre</td>
                        <td><?= formatNombre($enquete['nb_autre_niveau']) ?></td>
                        <td><?= formatPourcentage(calculerPourcentage($enquete['nb_autre_niveau'], $enquete['effectif_enquete'])) ?></td>
                    </tr>
                </tbody>
            </table></div>
        </div>
        
        <!-- Section 4: Résultats clés -->
        <div class="pv-section">
            <div class="pv-section-title">4. Principaux résultats</div>
            
            <div class="highlight-box">
                <h6 class="fw-bold">🚬 TABAC</h6>
                <div class="table-responsive"><table class="table table-sm">
                    <tr>
                        <td>Ayant expérimenté</td>
                        <td class="text-end fw-bold"><?= formatPourcentage($stats['tabac_experimente_pct'] ?? 0) ?></td>
                    </tr>
                    <tr>
                        <td>Fumeurs actifs</td>
                        <td class="text-end fw-bold text-danger"><?= formatPourcentage($stats['tabac_fumeur_actif_pct'] ?? 0) ?></td>
                    </tr>
                    <tr>
                        <td>Fumeurs réguliers</td>
                        <td class="text-end"><?= formatPourcentage($stats['tabac_fumeur_regulier_pct'] ?? 0) ?></td>
                    </tr>
                </table></div>
            </div>
            
            <div class="highlight-box">
                <h6 class="fw-bold">💨 NOUVEAUX PRODUITS (Chicha, Puff, Vape)</h6>
                <div class="table-responsive"><table class="table table-sm">
                    <tr>
                        <td>Chicha (fumeurs actifs)</td>
                        <td class="text-end fw-bold"><?= formatPourcentage($stats['chicha_fumeur_actif_pct'] ?? 0) ?></td>
                    </tr>
                    <tr>
                        <td>Puff (utilisateurs actifs)</td>
                        <td class="text-end fw-bold"><?= formatPourcentage($stats['puff_fumeur_actif_pct'] ?? 0) ?></td>
                    </tr>
                    <tr>
                        <td>VAPE (utilisateurs actifs)</td>
                        <td class="text-end fw-bold"><?= formatPourcentage($stats['vape_fumeur_actif_pct'] ?? 0) ?></td>
                    </tr>
                </table></div>
            </div>
            
            <div class="highlight-box" style="border-color: var(--danger-color);">
                <h6 class="fw-bold text-danger">⚠️ SUBSTANCES PSYCHOACTIVES</h6>
                <div class="table-responsive"><table class="table table-sm">
                    <tr>
                        <td>Kobolo / Tramadol (consommateurs actifs)</td>
                        <td class="text-end fw-bold text-danger"><?= formatPourcentage($stats['kobolo_consommateur_actif_pct'] ?? 0) ?></td>
                    </tr>
                    <tr>
                        <td>Cannabis (consommateurs actifs)</td>
                        <td class="text-end fw-bold text-danger"><?= formatPourcentage($stats['cannabis_consommateur_actif_pct'] ?? 0) ?></td>
                    </tr>
                </table></div>
            </div>
            
            <div class="highlight-box">
                <h6 class="fw-bold">📊 AUTRES INDICATEURS</h6>
                <div class="table-responsive"><table class="table table-sm">
                    <tr>
                        <td>Exposition au tabagisme passif</td>
                        <td class="text-end"><?= formatPourcentage($stats['tabagisme_passif_pct'] ?? 0) ?></td>
                    </tr>
                    <tr>
                        <td>Ayant tenté d'arrêter</td>
                        <td class="text-end"><?= formatPourcentage($stats['sevrage_tente_pct'] ?? 0) ?></td>
                    </tr>
                    <tr>
                        <td>Souhaitent de l'aide pour arrêter</td>
                        <td class="text-end"><?= formatPourcentage($stats['sevrage_souhaite_aide_pct'] ?? 0) ?></td>
                    </tr>
                </table></div>
            </div>
        </div>
        
        <!-- Section 5: Observations -->
        <div class="pv-section">
            <div class="pv-section-title">5. Observations</div>
            
            <?php if ($enquete['observations_methodologie']): ?>
            <p><strong>Méthodologie :</strong></p>
            <p><?= nl2br(nettoyer($enquete['observations_methodologie'])) ?></p>
            <?php endif; ?>
            
            <?php if ($enquete['observations_resultats']): ?>
            <p><strong>Résultats :</strong></p>
            <p><?= nl2br(nettoyer($enquete['observations_resultats'])) ?></p>
            <?php endif; ?>
            
            <?php if ($enquete['recommandations']): ?>
            <p><strong>Recommandations :</strong></p>
            <p><?= nl2br(nettoyer($enquete['recommandations'])) ?></p>
            <?php endif; ?>
        </div>
        
        <!-- Section 6: Signatures -->
        <div class="pv-section signature-box">
            <div class="pv-section-title">6. Signatures</div>
            
            <div class="row mt-4">
                <div class="col-6">
                    <p>Le Point Focal / Enquêteur</p>
                    <div class="signature-line">
                        <?= nettoyer($enquete['saisi_par_prenom'] . ' ' . $enquete['saisi_par_nom']) ?>
                    </div>
                    <small class="text-muted">Date : <?= date('d/m/Y') ?></small>
                </div>
                <div class="col-6 text-end">
                    <p>Le Chef d'Établissement</p>
                    <div class="signature-line ms-auto">
                        
                    </div>
                    <small class="text-muted">Date : ____/____/________</small>
                </div>
            </div>
        </div>
        
        <!-- Pied de page -->
        <div class="text-center text-muted small mt-5 pt-3 border-top">
            <p>ANKET - Application de gestion des enquêtes tabagisme et substances psychoactives en milieu scolaire</p>
            <p>Document généré le <?= date('d/m/Y à H:i') ?> | <?= APP_NAME ?> v<?= APP_VERSION ?></p>
        </div>
    </div>
</body>
</html>
