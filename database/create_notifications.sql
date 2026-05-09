-- =====================================================
-- Création de la table notifications
-- =====================================================

CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL COMMENT 'Destinataire de la notification',
    type ENUM('nouvelle_enquete', 'validation', 'alerte', 'info') NOT NULL DEFAULT 'info',
    titre VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    lien VARCHAR(500) DEFAULT NULL COMMENT 'URL vers la ressource liée',
    lue TINYINT(1) DEFAULT 0 COMMENT '0 = non lue, 1 = lue',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL DEFAULT NULL,
    
    INDEX idx_utilisateur (utilisateur_id),
    INDEX idx_lue (lue),
    INDEX idx_created (created_at),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Notifications utilisateurs';

-- Message de confirmation
SELECT 'Table notifications créée avec succès' AS message;
