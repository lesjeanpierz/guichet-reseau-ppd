<?php

/** États autorisés dans le Guichet Réseau. */
class Status
{
    const ALL = 'tous';

    public static function choices()
    {
        return array('À lancer', 'En cours', 'En attente', 'Bloqué', 'Clos');
    }

    public static function sanitize($value)
    {
        return in_array($value, self::choices(), true) ? $value : self::ALL;
    }

    public static function badgeClass($status)
    {
        $classes = array('À lancer' => 'secondary', 'En cours' => 'primary', 'En attente' => 'warning', 'Bloqué' => 'danger', 'Clos' => 'success');
        return isset($classes[$status]) ? $classes[$status] : 'secondary';
    }
}
