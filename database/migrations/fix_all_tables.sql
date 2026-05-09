-- ============================================================
-- MIGRATION COMPLÈTE - Correction de toutes les tables manquantes
-- ============================================================

-- 1. Table des formulaires dynamiques (si manquante)
CREATE TABLE IF NOT EXISTS formulaires (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) UNIQUE NOT NULL COMMENT 'Code unique (ex: tabac, hygiene)',
    nom VARCHAR(255) NOT NULL,
    description TEXT,
    type ENUM('enquete', 'audit', 'evaluation') DEFAULT 'enquete',
    categorie VARCHAR(100),
    version INT DEFAULT 1,
    est_actif TINYINT DEFAULT 1,
    est_public TINYINT DEFAULT 0,
    configuration JSON COMMENT 'Configuration avancée du formulaire',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Table des sections de formulaire
CREATE TABLE IF NOT EXISTS formulaire_sections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    formulaire_id INT NOT NULL,
    ordre INT DEFAULT 0,
    code VARCHAR(50) NOT NULL,
    titre VARCHAR(255) NOT NULL,
    description TEXT,
    couleur VARCHAR(20) DEFAULT 'primary',
    icone VARCHAR(50),
    est_repliable TINYINT DEFAULT 1,
    est_actif TINYINT DEFAULT 1,
    FOREIGN KEY (formulaire_id) REFERENCES formulaires(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Table des champs/questions
CREATE TABLE IF NOT EXISTS formulaire_champs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section_id INT NOT NULL,
    ordre INT DEFAULT 0,
    code VARCHAR(50) NOT NULL COMMENT 'Code unique du champ (ex: q1, age)',
    libelle TEXT NOT NULL COMMENT 'Texte de la question',
    type VARCHAR(30) NOT NULL COMMENT 'binaire, texte, nombre, choix, checkbox, date, etc.',
    options JSON COMMENT 'Options pour choix/checkbox: [{value, label}]',
    est_obligatoire TINYINT DEFAULT 0,
    est_actif TINYINT DEFAULT 1,
    valeurs_par_defaut JSON,
    validation_rules JSON COMMENT 'Règles de validation: {min, max, pattern}',
    aide_texte VARCHAR(255) COMMENT 'Texte d\'aide sous le champ',
    placeholder VARCHAR(255),
    condition_affichage JSON COMMENT 'Condition pour afficher: {champ, operateur, valeur}',
    mapping_bdd VARCHAR(100) COMMENT 'Nom de colonne en base pour stockage',
    FOREIGN KEY (section_id) REFERENCES formulaire_sections(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Table des réponses (structure flexible JSON)
CREATE TABLE IF NOT EXISTS formulaire_reponses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    formulaire_id INT NOT NULL,
    numero_questionnaire VARCHAR(20) UNIQUE,
    campagne_id INT,
    etablissement_id INT,
    ville_id INT,
    agent_id INT NOT NULL,
    reponses JSON NOT NULL COMMENT 'Toutes les réponses en format JSON',
    metadata JSON COMMENT 'Métadonnées: sexe, age, niveau, etc.',
    statut ENUM('brouillon', 'complet', 'valide') DEFAULT 'complet',
    date_saisie TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_modification TIMESTAMP NULL,
    FOREIGN KEY (formulaire_id) REFERENCES formulaires(id) ON DELETE CASCADE,
    FOREIGN KEY (campagne_id) REFERENCES campagnes(id) ON DELETE SET NULL,
    FOREIGN KEY (etablissement_id) REFERENCES campagne_etablissements(id) ON DELETE SET NULL,
    FOREIGN KEY (ville_id) REFERENCES villes(id) ON DELETE SET NULL,
    FOREIGN KEY (agent_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Table des modèles de champs (prédéfinis)
CREATE TABLE IF NOT EXISTS champ_modeles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categorie VARCHAR(50) NOT NULL COMMENT 'identite, tabac, hygiene, etc.',
    code VARCHAR(50) NOT NULL,
    libelle TEXT NOT NULL,
    type VARCHAR(30) NOT NULL,
    options JSON,
    est_obligatoire TINYINT DEFAULT 0,
    est_actif TINYINT DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Insertion du formulaire Tabac par défaut (simplifié)
-- ============================================================

INSERT IGNORE INTO formulaires (code, nom, description, type, categorie, est_actif, est_public, version) VALUES
('tabac', 'Questionnaire Tabac GYTS', 'Questionnaire standard GYTS pour la collecte de données sur le tabagisme chez les jeunes', 'enquete', 'tabac', 1, 1, 1);

-- Créer une section par défaut si le formulaire tabac existe
SET @tabac_id = (SELECT id FROM formulaires WHERE code = 'tabac' LIMIT 1);

INSERT IGNORE INTO formulaire_sections (formulaire_id, ordre, code, titre, description, couleur, est_actif) 
SELECT @tabac_id, 1, 'section_1', 'Section 1', 'Questions principales', 'primary', 1
WHERE @tabac_id IS NOT NULL;

-- ============================================================
-- CORRECTION: Ajouter colonnes manquantes à reponses_eleves
-- ============================================================

ALTER TABLE reponses_eleves 
ADD COLUMN IF NOT EXISTS fumeur_actif TINYINT(1) DEFAULT 0 AFTER tabac_experimente,
ADD COLUMN IF NOT EXISTS fumeur_occasionnel TINYINT(1) DEFAULT 0 AFTER fumeur_actif,
ADD COLUMN IF NOT EXISTS fumeur_regulier TINYINT(1) DEFAULT 0 AFTER fumeur_occasionnel;

-- ============================================================
-- Table questionnaires_tabac (pour compatibilité ancien système)
-- ============================================================
CREATE TABLE IF NOT EXISTS questionnaires_tabac (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero VARCHAR(20) UNIQUE,
    campagne_id INT,
    etablissement_id INT,
    saisi_par INT,
    date_saisie TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('brouillon', 'complet', 'valide') DEFAULT 'complet',
    FOREIGN KEY (campagne_id) REFERENCES campagnes(id),
    FOREIGN KEY (etablissement_id) REFERENCES etablissements(id),
    FOREIGN KEY (saisi_par) REFERENCES utilisateurs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Message de fin
-- ============================================================
SELECT 'Migration terminée avec succès!' AS message;
