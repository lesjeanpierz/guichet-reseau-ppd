<?php

/** Fabrique la connexion PDO partagée par l'application. */
class Database
{
    private static $connection = null;

    public static function connection(array $config)
    {
        if (self::$connection === null) {
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $config['db_host'], $config['db_port'], $config['db_name'], $config['db_charset']);
            self::$connection = new PDO($dsn, $config['db_user'], $config['db_password'], array(
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ));
        }
        return self::$connection;
    }
}
