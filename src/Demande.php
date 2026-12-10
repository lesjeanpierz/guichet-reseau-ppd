<?php

/** Objet métier correspondant à une demande du Guichet Réseau. */
class Demande
{
    public $id;
    public $demandeur;
    public $dateDemande;
    public $sujet;
    public $actions;
    public $porteur;
    public $etat;

    public function __construct(array $values = array())
    {
        $this->id = isset($values['id']) ? (int) $values['id'] : null;
        $this->demandeur = isset($values['demandeur']) ? $values['demandeur'] : '';
        $this->dateDemande = isset($values['date_demande']) ? $values['date_demande'] : date('Y-m-d');
        $this->sujet = isset($values['sujet']) ? $values['sujet'] : '';
        $this->actions = isset($values['actions']) ? $values['actions'] : '';
        $this->porteur = isset($values['porteur']) ? $values['porteur'] : '';
        $this->etat = isset($values['etat']) ? $values['etat'] : 'En cours';
    }

    public static function fromPost(array $post)
    {
        return new self(array(
            'id' => isset($post['id']) && ctype_digit((string) $post['id']) ? $post['id'] : null,
            'demandeur' => trim(isset($post['demandeur']) ? $post['demandeur'] : ''),
            'date_demande' => isset($post['date_demande']) ? $post['date_demande'] : '',
            'sujet' => trim(isset($post['sujet']) ? $post['sujet'] : ''),
            'actions' => trim(isset($post['actions']) ? $post['actions'] : ''),
            'porteur' => trim(isset($post['porteur']) ? $post['porteur'] : ''),
            'etat' => Status::sanitize(isset($post['etat']) ? $post['etat'] : ''),
        ));
    }
}
