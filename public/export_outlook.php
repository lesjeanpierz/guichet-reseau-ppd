<?php
require_once __DIR__ . '/../src/Database.php'; require_once __DIR__ . '/../src/Status.php'; require_once __DIR__ . '/../src/Demande.php'; require_once __DIR__ . '/../src/DemandeRepository.php'; require_once __DIR__ . '/../src/SettingsRepository.php'; require_once __DIR__ . '/../src/View.php'; require_once __DIR__ . '/../src/CompteRenduExporter.php';
$config = require __DIR__ . '/../config/config.php'; $pdo = Database::connection($config);
$demandes = (new DemandeRepository($pdo))->findForReport(); $settings = new SettingsRepository($pdo); $today = date('d/m/Y'); $to = $settings->recipients('TO'); $cc = $settings->recipients('CC');
$subject = CompteRenduExporter::subject($settings->get('cr_objet', '[GUICHET D’ACCOMPAGNEMENT DES DEMANDES RESEAU] Compte-rendu du [now()]'), $today);
$html = CompteRenduExporter::html($demandes, $settings->get('cr_introduction', "Bonjour,\n\nVoici le compte-rendu des demandes d’accompagnement réseau en cours du [now()] :"), $settings->get('cr_conclusion', 'Cordialement,'), $today);
if (!class_exists('COM')) { http_response_code(500); exit('L’extension PHP COM n’est pas activée. Activez extension=com_dotnet dans php.ini, puis redémarrez Apache.'); }
try {
    $outlook = new COM('Outlook.Application');
    $mail = $outlook->CreateItem(0);
    $mail->To = CompteRenduExporter::addresses($to);
    $mail->CC = CompteRenduExporter::addresses($cc);
    $mail->Subject = CompteRenduExporter::toOutlookEncoding($subject);

    // L'affichage force Outlook Classic à insérer la signature par défaut du profil.
    $mail->Display();
    $signature = $mail->HTMLBody;
    $mail->HTMLBody = CompteRenduExporter::toOutlookEncoding($html) . $signature;
}
catch (Exception $exception) { http_response_code(500); exit('Impossible de créer le brouillon Outlook : ' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8')); }
?><!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Brouillon Outlook créé</title></head><body><script>window.close();</script><p>Le brouillon a été créé dans Outlook Classic. Cette fenêtre peut être fermée.</p></body></html>
