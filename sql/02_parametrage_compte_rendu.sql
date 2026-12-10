-- À exécuter une seule fois après 01_schema_and_data.sql, ou sur une installation existante.
USE guichet_reseau;

CREATE TABLE IF NOT EXISTS parametres (
  cle VARCHAR(100) NOT NULL,
  valeur TEXT NOT NULL,
  PRIMARY KEY (cle)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS destinataires_cr (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom VARCHAR(255) NOT NULL DEFAULT '',
  email VARCHAR(255) NOT NULL,
  type_destinataire ENUM('TO', 'CC') NOT NULL DEFAULT 'TO',
  ordre INT NOT NULL DEFAULT 10,
  actif TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  INDEX idx_destinataires_type (type_destinataire, actif, ordre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO parametres (cle, valeur) VALUES
  ('cr_objet', '[GUICHET D’ACCOMPAGNEMENT DES DEMANDES RESEAU] Compte-rendu du [now()]'),
  ('cr_introduction', 'Bonjour,\n\nVoici le compte-rendu des demandes d’accompagnement réseau au [now()] :'),
  ('cr_conclusion', 'Cordialement,')
ON DUPLICATE KEY UPDATE valeur = valeur;
