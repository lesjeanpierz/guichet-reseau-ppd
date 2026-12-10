<?php

/** Centralise toutes les requêtes SQL des demandes. */
class DemandeRepository
{
    private $pdo;
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function findAll($etat)
    {
        $sql = 'SELECT * FROM demandes';
        $parameters = array();
        if ($etat !== Status::ALL) { $sql .= ' WHERE etat = :etat'; $parameters[':etat'] = $etat; }
        $sql .= ' ORDER BY date_demande DESC, id DESC';
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        return array_map(function ($row) { return new Demande($row); }, $statement->fetchAll());
    }

    /** Demandes à présenter dans le compte-rendu : uniquement les dossiers actifs. */
    public function findForReport()
    {
        $statement = $this->pdo->prepare(
            "SELECT * FROM demandes WHERE etat IN ('En cours', 'En attente', 'Bloqué') " .
            "ORDER BY FIELD(etat, 'En cours', 'En attente', 'Bloqué'), date_demande DESC, id DESC"
        );
        $statement->execute();
        return array_map(function ($row) { return new Demande($row); }, $statement->fetchAll());
    }

    public function find($id)
    {
        $statement = $this->pdo->prepare('SELECT * FROM demandes WHERE id = :id');
        $statement->execute(array(':id' => $id));
        $row = $statement->fetch();
        return $row ? new Demande($row) : null;
    }

    public function save(Demande $demande)
    {
        $data = array(':demandeur' => $demande->demandeur, ':date_demande' => $demande->dateDemande, ':sujet' => $demande->sujet, ':actions' => $demande->actions, ':porteur' => $demande->porteur, ':etat' => $demande->etat);
        if ($demande->id) {
            $data[':id'] = $demande->id;
            $statement = $this->pdo->prepare('UPDATE demandes SET demandeur=:demandeur, date_demande=:date_demande, sujet=:sujet, actions=:actions, porteur=:porteur, etat=:etat WHERE id=:id');
            $statement->execute($data);
        } else {
            $statement = $this->pdo->prepare('INSERT INTO demandes (demandeur, date_demande, sujet, actions, porteur, etat) VALUES (:demandeur, :date_demande, :sujet, :actions, :porteur, :etat)');
            $statement->execute($data);
            $demande->id = (int) $this->pdo->lastInsertId();
        }
        return $demande;
    }

    public function delete($id)
    {
        $statement = $this->pdo->prepare('DELETE FROM demandes WHERE id = :id');
        return $statement->execute(array(':id' => $id));
    }

    public function countByStatus()
    {
        $counts = array_fill_keys(Status::choices(), 0);
        foreach ($this->pdo->query('SELECT etat, COUNT(*) total FROM demandes GROUP BY etat') as $row) { $counts[$row['etat']] = (int) $row['total']; }
        return $counts;
    }

    public function distinctValues($field)
    {
        if (!in_array($field, array('demandeur', 'porteur'), true)) { throw new InvalidArgumentException('Champ non autorisé.'); }
        $statement = $this->pdo->query("SELECT DISTINCT $field FROM demandes WHERE $field <> '' ORDER BY $field");
        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }
}
