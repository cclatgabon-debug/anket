-- =====================================================
-- Import des établissements de la province de l'Estuaire
-- =====================================================

-- Récupérer l'ID de la province Estuaire
SET @province_estuaire = (SELECT id FROM provinces WHERE nom LIKE '%Estuaire%' LIMIT 1);

-- Si la province n'existe pas, l'afficher
SELECT 
    CASE 
        WHEN @province_estuaire IS NULL THEN 'PROVINCE ESTUAIRE NON TROUVEE - Vérifiez le nom dans la table provinces'
        ELSE CONCAT('Province Estuaire ID: ', @province_estuaire)
    END as status;

-- Insertion des établissements (à exécuter uniquement si @province_estuaire IS NOT NULL)
INSERT INTO etablissements (code, nom, type_etablissement, province_id, ville, effectif_eleves, created_at) VALUES
('EST-001', 'Lycée André Gustave ANGUILET', 'lycee', @province_estuaire, 'Libreville', 3958, NOW()),
('EST-002', 'CES d\'Alenakiri', 'college', @province_estuaire, 'Libreville', 1765, NOW()),
('EST-003', 'Lycée d\'Alenakiri', 'lycee', @province_estuaire, 'Libreville', 932, NOW()),
('EST-004', 'Lycée Technique OMAR BONGO et Lycée Technique de Libreville', 'lycee', @province_estuaire, 'Libreville', 4682, NOW()),
('EST-005', 'Lycée Paul EMANE EYEGHE', 'lycee', @province_estuaire, 'Libreville', 3900, NOW()),
('EST-006', 'Lycée Technique de Bikele', 'lycee', @province_estuaire, 'Libreville', 1520, NOW()),
('EST-007', 'Lycée Public de Bikele', 'lycee', @province_estuaire, 'Libreville', 4800, NOW()),
('EST-008', 'Lycée Montpellier', 'lycee', @province_estuaire, 'Libreville', 3532, NOW()),
('EST-009', 'CES Jean Hilaire AUBAM EYEGHE', 'college', @province_estuaire, 'Libreville', 5452, NOW()),
('EST-010', 'Lycée Jean Hilaire AUBAM EYEGHE', 'lycee', @province_estuaire, 'Libreville', 3331, NOW()),
('EST-011', 'Lycée Jean Baptiste OBIANG ETOUGHE de SIBANG', 'lycee', @province_estuaire, 'Sibang', 7723, NOW()),
('EST-012', 'Lycée Diba Diba', 'lycee', @province_estuaire, 'Libreville', 1523, NOW()),
('EST-013', 'CES de Bikele', 'college', @province_estuaire, 'Libreville', 3045, NOW()),
('EST-014', 'Lycée Georges MABIGNATH', 'lycee', @province_estuaire, 'Libreville', 4039, NOW()),
('EST-015', 'CES Georges MABIGNATH', 'college', @province_estuaire, 'Libreville', 2946, NOW()),
('EST-016', 'Lycée Akebe Ville', 'lycee', @province_estuaire, 'Libreville', 3223, NOW()),
('EST-017', 'CES d\'awendje', 'college', @province_estuaire, 'Awendje', 2380, NOW()),
('EST-018', 'Lycée Public d\'awendje', 'lycee', @province_estuaire, 'Awendje', 719, NOW()),
('EST-019', 'CES Damas', 'college', @province_estuaire, 'Libreville', 1635, NOW()),
('EST-020', 'Lycée Évangélique de Melen', 'lycee', @province_estuaire, 'Melen', 1129, NOW()),
('EST-021', 'Collège Raymond Boukat', 'college', @province_estuaire, 'Libreville', 4000, NOW()),
('EST-022', 'Lycée Sainte Marie', 'lycee', @province_estuaire, 'Libreville', 1172, NOW()),
('EST-023', 'Lycee Bessieux', 'lycee', @province_estuaire, 'Libreville', 877, NOW()),
('EST-024', 'Lycée Évangélique Baraka', 'lycee', @province_estuaire, 'Libreville', 108, NOW()),
('EST-025', 'Lycée Alliance Chrétienne Jean Marie BAKOKO', 'lycee', @province_estuaire, 'Libreville', 1389, NOW()),
('EST-026', 'CES Public Ambaye Olivier (PAO)', 'college', @province_estuaire, 'Libreville', 792, NOW()),
('EST-027', 'Lycée Évangélique de la SNI', 'lycee', @province_estuaire, 'Libreville', 329, NOW()),
('EST-028', 'Lycée Immaculée Conception', 'lycee', @province_estuaire, 'Libreville', 1308, NOW()),
('EST-029', 'Collège Bessieux', 'college', @province_estuaire, 'Libreville', 1258, NOW()),
('EST-030', 'Lycée MIKOLONGO', 'lycee', @province_estuaire, 'Mikolongo', 2417, NOW()),
('EST-031', 'CES Louis BIGMANN', 'college', @province_estuaire, 'Libreville', 1246, NOW()),
('EST-032', 'Lycée Évangélique du B2', 'lycee', @province_estuaire, 'Libreville', 350, NOW()),
('EST-033', 'Lycée et CES Avorbam', 'lycee', @province_estuaire, 'Avorbam', 3500, NOW()),
('EST-034', 'Lycée Cimenterie', 'lycee', @province_estuaire, 'Libreville', 1267, NOW()),
('EST-035', 'Lycée Lubin Martial NTOUTOUM', 'lycee', @province_estuaire, 'Libreville', 4472, NOW()),
('EST-036', 'CES de Meyang', 'college', @province_estuaire, 'Meyang', 212, NOW()),
('EST-037', 'Lycée Technique de NTOUM', 'lycee', @province_estuaire, 'Ntoum', 800, NOW()),
('EST-038', 'Lycée public de Ntoum', 'lycee', @province_estuaire, 'Ntoum', 1500, NOW()),
('EST-039', 'Lycée Public Marcelin NDONG BIE', 'lycee', @province_estuaire, 'Libreville', 1500, NOW()),
('EST-040', 'CES Akanda', 'college', @province_estuaire, 'Akanda', 928, NOW()),
('EST-041', 'Lycée Paul Indjendjet Ngondjout', 'lycee', @province_estuaire, 'Libreville', 3372, NOW()),
('EST-042', 'Lycée Paul INDJENDJET GONDJOUT', 'lycee', @province_estuaire, 'Libreville', 3372, NOW()),
('EST-043', 'CES Ange MBA', 'college', @province_estuaire, 'Libreville', 1091, NOW()),
('EST-044', 'Lycée BA OUMAR', 'lycee', @province_estuaire, 'Libreville', 4400, NOW()),
('EST-045', 'Lycée Nelson MANDELA', 'lycee', @province_estuaire, 'Libreville', 3882, NOW()),
('EST-046', 'Lycée Quaben', 'lycee', @province_estuaire, 'Libreville', 1241, NOW()),
('EST-047', 'Lycée QUABEN', 'lycee', @province_estuaire, 'Libreville', 1241, NOW()),
('EST-048', 'Lycée Vincent de Paul NYONDA', 'lycee', @province_estuaire, 'Libreville', 2375, NOW()),
('EST-049', 'Lycée Pascal Nze Bie (Cocobeach)', 'lycee', @province_estuaire, 'Cocobeach', 497, NOW()),
('EST-050', 'Lycée NTCHORERE', 'lycee', @province_estuaire, 'Ntchorere', 650, NOW()),
('EST-051', 'Lycée Pascal NZE BIE', 'lycee', @province_estuaire, 'Libreville', 497, NOW()),
('EST-052', 'Lycée Raymond Boukat', 'lycee', @province_estuaire, 'Libreville', 5227, NOW()),
('EST-053', 'Lycée Mohamed ARISSANI', 'lycee', @province_estuaire, 'Libreville', 2828, NOW()),
('EST-054', 'CES MBA 1', 'college', @province_estuaire, 'Libreville', 2700, NOW()),
('EST-055', 'CES DU CAP', 'college', @province_estuaire, 'Libreville', 450, NOW())
ON DUPLICATE KEY UPDATE 
    effectif_eleves = VALUES(effectif_eleves),
    updated_at = NOW();

-- Vérification
SELECT 'Import terminé' as status, COUNT(*) as nb_etablissements 
FROM etablissements 
WHERE province_id = @province_estuaire;
