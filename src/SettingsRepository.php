<?php

/** Gère le texte de compte-rendu et les listes de diffusion. */
class SettingsRepository
{
    private $pdo;
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }
    public function get($key, $default = '') { $s = $this->pdo->prepare('SELECT valeur FROM parametres WHERE cle = :cle'); $s->execute(array(':cle' => $key)); $value = $s->fetchColumn(); return $value === false ? $default : $value; }
    public function set($key, $value) { $s = $this->pdo->prepare('INSERT INTO parametres (cle, valeur) VALUES (:cle, :valeur) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)'); $s->execute(array(':cle' => $key, ':valeur' => $value)); }
    public function recipients($type) { $s = $this->pdo->prepare('SELECT * FROM destinataires_cr WHERE type_destinataire = :type AND actif = 1 ORDER BY ordre, nom'); $s->execute(array(':type' => $type)); return $s->fetchAll(); }
    public function allRecipients() { return $this->pdo->query('SELECT * FROM destinataires_cr ORDER BY type_destinataire, ordre, nom')->fetchAll(); }
    public function saveRecipient(array $data) { $s = $this->pdo->prepare('INSERT INTO destinataires_cr (nom, email, type_destinataire, ordre, actif) VALUES (:nom, :email, :type, :ordre, :actif)'); $s->execute(array(':nom' => $data['nom'], ':email' => $data['email'], ':type' => $data['type'], ':ordre' => (int) $data['ordre'], ':actif' => !empty($data['actif']) ? 1 : 0)); }
    public function deleteRecipient($id) { $s = $this->pdo->prepare('DELETE FROM destinataires_cr WHERE id = :id'); $s->execute(array(':id' => $id)); }
}
