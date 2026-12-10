<?php
/** Produit les éléments HTML et les destinataires du compte-rendu Outlook. */
class CompteRenduExporter
{
    public static function subject($template, $date) { return self::replaceTokens($template, $date); }
    public static function html(array $demandes, $intro, $closing, $date)
    {
        $html = '<html><head><meta http-equiv="Content-Type" content="text/html; charset=windows-1252"></head><body style="font-family:Arial,sans-serif;font-size:11pt;color:#111">' . nl2br(htmlspecialchars(self::replaceTokens($intro, $date), ENT_QUOTES, 'UTF-8'));
        $html .= '<p></p><table cellspacing="0" cellpadding="6" style="border-collapse:collapse;width:100%;font-size:10pt"><tr style="background:#dbe5f1;font-weight:bold;text-align:center"><th style="border:1px solid #222">État</th><th style="border:1px solid #222">Demandeur</th><th style="border:1px solid #222">Date demande</th><th style="border:1px solid #222">Sujet</th><th style="border:1px solid #222">Actions</th><th style="border:1px solid #222">Porteur</th></tr>';
        foreach ($demandes as $d) { $html .= '<tr><td style="border:1px solid #222">' . self::text($d->etat) . '</td><td style="border:1px solid #222">' . self::text($d->demandeur) . '</td><td style="border:1px solid #222">' . self::text(View::dateFr($d->dateDemande)) . '</td><td style="border:1px solid #222">' . self::text($d->sujet) . '</td><td style="border:1px solid #222">' . self::text($d->actions) . '</td><td style="border:1px solid #222">' . self::text($d->porteur) . '</td></tr>'; }
        return $html . '</table><p>' . nl2br(htmlspecialchars(self::replaceTokens($closing, $date), ENT_QUOTES, 'UTF-8')) . '</p></body></html>';
    }
    public static function addresses(array $rows) { return implode('; ', array_map(function ($row) { return $row['email']; }, $rows)); }
    /** COM/Outlook Classic interprète les chaînes PHP comme Windows-1252. */
    public static function toOutlookEncoding($text) { return iconv('UTF-8', 'Windows-1252//TRANSLIT', $text); }
    private static function text($value) { return nl2br(htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8')); }
    private static function replaceTokens($text, $date) { return str_ireplace('[now()]', $date, $text); }
}
