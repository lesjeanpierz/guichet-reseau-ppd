# Guichet Réseau — portage PHP/MySQL

Portage web de l'application VBA « Suivi des demandes » du classeur *Tableau de suivi des demandes au Guichet Réseau.xlsm*.

## Fonctions reprises

* création d'une demande ;
* modification d'une demande existante ;
* suppression après confirmation ;
* date de demande, demandeur, sujet, actions, porteur et état ;
* listes d'aide alimentées par les demandeurs et porteurs déjà enregistrés ;
* liste des demandes existantes et chargement d'une fiche par clic.

La version web ajoute des filtres pour afficher tous les sujets ou seulement ceux à lancer, en cours, en attente, bloqués ou clos.

## Installation XAMPP

1. Importez `sql/01_schema_and_data.sql` dans MariaDB/MySQL. Attention : le script recrée la table `demandes`.
2. Copiez `config/config.example.php` en `config/config.php` et renseignez le mot de passe MySQL si nécessaire.
3. Copiez le contenu du dossier dans `C:\xampp\htdocs\guichet-reseau`.
4. Ouvrez `http://localhost/guichet-reseau/public/`.

Pour activer l’export Outlook, importez ensuite `sql/02_parametrage_compte_rendu.sql`. Les scripts `03_destinataires_a.sql` et `04_destinataires_cc.sql` chargent les listes de diffusion fournies et peuvent être réexécutés sans créer de doublon. Dans **Paramétrage compte-rendu**, vous pouvez modifier l’objet, les textes et les listes À/Cc. Utilisez `[now()]` dans ces trois textes pour insérer la date du jour. Le bouton *Composer dans Outlook Classic* crée et affiche directement le brouillon, avant la signature par défaut Outlook. Le rapport est toujours construit à partir des demandes **En cours**, **En attente** et **Bloqué** présentes au moment du clic ; les demandes closes et à lancer n’y figurent pas. Définissez donc PGI comme signature des nouveaux messages dans Outlook. Cela requiert Outlook Classic et l’extension PHP `com_dotnet` activée dans `php.ini`.

## Structure

* `public/index.php` : contrôleur unique et écran Bootstrap ;
* `src/Database.php` : connexion PDO ;
* `src/Demande.php` : objet métier ;
* `src/DemandeRepository.php` : lectures et écritures SQL ;
* `src/Status.php` : référentiel des états ;
* `src/View.php` : fonctions de rendu sûres ;
* `sql/01_schema_and_data.sql` : schéma et données importées du classeur.

Le fichier `config/config.php` n'est pas livré : il reste local et est ignoré par Git.
"# guichet-reseau-ppd" 
