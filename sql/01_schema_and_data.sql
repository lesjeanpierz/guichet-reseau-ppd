-- Guichet Réseau : schéma MySQL/MariaDB et données initiales.
-- Source : Donnees-demandes(1).xlsx, feuille Demandes.
-- Attention : cette installation recrée la table demandes.
CREATE DATABASE IF NOT EXISTS guichet_reseau CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE guichet_reseau;
DROP TABLE IF EXISTS demandes;
CREATE TABLE demandes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  demandeur VARCHAR(255) NOT NULL,
  date_demande DATE NOT NULL,
  sujet TEXT NOT NULL,
  actions MEDIUMTEXT NOT NULL,
  porteur VARCHAR(255) NOT NULL,
  etat ENUM('À lancer', 'En cours', 'En attente', 'Bloqué', 'Clos') NOT NULL DEFAULT 'En cours',
  PRIMARY KEY (id),
  INDEX idx_demandes_etat (etat),
  INDEX idx_demandes_date (date_demande)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO demandes (id, demandeur, date_demande, sujet, actions, porteur, etat) VALUES
