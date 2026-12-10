<?php

/** Petites fonctions de rendu communes, sans dépendance de framework. */
class View
{
    public static function e($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
    public static function dateFr($value) { return $value ? date('d/m/Y', strtotime($value)) : ''; }
    public static function firstLine($value) { return trim(strtok(str_replace(array("\r\n", "\r"), "\n", (string) $value), "\n")); }
}
