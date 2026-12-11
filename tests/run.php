<?php
/**
 * Tests d'intégration exécutés avant le déploiement.
 * Cette suite recrée exclusivement la base locale guichet_reseau_ci.
 */
$root = dirname(__DIR__);

require_once $root . '/src/Status.php';
require_once $root . '/src/Demande.php';
require_once $root . '/src/DemandeRepository.php';
require_once $root . '/src/SettingsRepository.php';
require_once $root . '/src/View.php';
require_once $root . '/src/CompteRenduExporter.php';

function check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$databaseName = 'guichet_reseau_ci';
$admin = null;

try {
    $options = array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    );

    $admin = new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4', 'root', '', $options);
    $admin->exec('DROP DATABASE IF EXISTS `' . $databaseName . '`');
    $admin->exec('CREATE DATABASE `' . $databaseName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=' . $databaseName . ';charset=utf8mb4', 'root', '', $options);

    $pdo->exec("CREATE TABLE demandes (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        demandeur VARCHAR(255) NOT NULL,
        date_demande DATE NOT NULL,
        sujet TEXT NOT NULL,
        actions MEDIUMTEXT NOT NULL,
        porteur VARCHAR(255) NOT NULL,
        etat ENUM('À lancer', 'En cours', 'En attente', 'Bloqué', 'Clos') NOT NULL DEFAULT 'En cours',
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE parametres (
        cle VARCHAR(100) NOT NULL,
        valeur TEXT NOT NULL,
        PRIMARY KEY (cle)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE destinataires_cr (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        nom VARCHAR(255) NOT NULL DEFAULT '',
        email VARCHAR(255) NOT NULL,
        type_destinataire ENUM('TO', 'CC') NOT NULL DEFAULT 'TO',
        ordre INT NOT NULL DEFAULT 10,
        actif TINYINT(1) NOT NULL DEFAULT 1,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    check(Status::sanitize('En cours') === 'En cours', 'Validation de l’état En cours incorrecte.');
    check(Status::sanitize('inconnu') === Status::ALL, 'Un état inconnu doit être rejeté.');

    $demandes = new DemandeRepository($pdo);
    $aLancer = new Demande(array('demandeur' => 'Test À lancer', 'date_demande' => '2026-12-10', 'sujet' => 'Sujet à lancer', 'actions' => 'Action à lancer', 'porteur' => 'Porteur test', 'etat' => 'À lancer'));
    $demandes->save($aLancer);
    check($aLancer->id > 0, 'Création d’une demande impossible.');
    $aLancer->sujet = 'Sujet mis à jour';
    $demandes->save($aLancer);
    check($demandes->find($aLancer->id)->sujet === 'Sujet mis à jour', 'Modification d’une demande impossible.');

    foreach (array('En cours', 'En attente', 'Bloqué', 'Clos') as $etat) {
        $demandes->save(new Demande(array('demandeur' => 'Test ' . $etat, 'date_demande' => '2026-12-10', 'sujet' => 'Sujet ' . $etat, 'actions' => 'Action ' . $etat, 'porteur' => 'Porteur test', 'etat' => $etat)));
    }

    check(count($demandes->findAll('Clos')) === 1, 'Filtrage des demandes closes incorrect.');
    $rapport = $demandes->findForReport();
    check(count($rapport) === 3, 'Le rapport doit contenir trois demandes actives.');
    foreach ($rapport as $demande) {
        check(in_array($demande->etat, array('En cours', 'En attente', 'Bloqué'), true), 'Le rapport contient un état non autorisé.');
    }

    $parametres = new SettingsRepository($pdo);
    $parametres->set('cr_objet', 'Compte-rendu du [now()]');
    check($parametres->get('cr_objet') === 'Compte-rendu du [now()]', 'Enregistrement du paramétrage impossible.');
    $parametres->saveRecipient(array('nom' => 'Destinataire À', 'email' => 'a@example.test', 'type' => 'TO', 'ordre' => 10, 'actif' => true));
    $parametres->saveRecipient(array('nom' => 'Destinataire Cc', 'email' => 'cc@example.test', 'type' => 'CC', 'ordre' => 10, 'actif' => true));
    check(CompteRenduExporter::addresses($parametres->recipients('TO')) === 'a@example.test', 'Destinataire À incorrect.');
    check(CompteRenduExporter::addresses($parametres->recipients('CC')) === 'cc@example.test', 'Destinataire Cc incorrect.');

    $objet = CompteRenduExporter::subject($parametres->get('cr_objet'), '10/12/2026');
    check($objet === 'Compte-rendu du 10/12/2026', 'Remplacement de [now()] dans l’objet incorrect.');
    $html = CompteRenduExporter::html($rapport, 'Bonjour, [now()]', 'Cordialement,', '10/12/2026');
    check(strpos($html, 'Bonjour, 10/12/2026') !== false, 'Remplacement de [now()] dans le corps incorrect.');
    check(strpos($html, 'Sujet Clos') === false, 'Une demande close ne doit pas figurer dans le compte-rendu.');

    check($demandes->delete($aLancer->id) === true, 'Suppression d’une demande impossible.');
    check($demandes->find($aLancer->id) === null, 'La demande supprimée est encore présente.');
    echo "OK - 14 contrôles fonctionnels réussis.\n";
} catch (Exception $exception) {
    fwrite(STDERR, "ECHEC - " . $exception->getMessage() . "\n");
    exit(1);
} finally {
    if ($admin instanceof PDO) {
        $admin->exec('DROP DATABASE IF EXISTS `' . $databaseName . '`');
    }
}
