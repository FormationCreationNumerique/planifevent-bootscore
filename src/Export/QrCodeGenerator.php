<?php
/**
 * QR code des PDF (chillerlan/php-qrcode, remplace phpqrcode)
 *
 * [V2] nouveau fichier : phpqrcode ne marchait plus en PHP 8
 * QrCodeGenerator::png($texte, $fichier) écrit l'image png, ensuite $pdf->Image($fichier, ...)
 */

declare(strict_types=1);

namespace PlanifEvent\Export;

use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

defined('ABSPATH') || exit;

final class QrCodeGenerator
{
    /**
     * Écrit le QR code de $content dans le fichier PNG $file (le dossier est créé si besoin)
     * Ne refait pas le fichier s'il existe déjà (le nom contient un hachage du contenu)
     */
    public static function png(string $content, string $file): void
    {
        if (is_file($file)) {
            return;
        }
        pe_require_composer_library(QRCode::class);

        wp_mkdir_p(dirname($file));

        $options = new QROptions([
            'outputType'   => QROutputInterface::GDIMAGE_PNG,
            'outputBase64' => false, // on veut les octets du PNG, pas une chaîne "data:image/png;base64,..."
            'scale'        => 4,     // taille d'un module en pixels (équivalent à l'ancien rendu)
            'quietzoneSize' => 2,    // marge blanche autour du code
        ]);

        (new QRCode($options))->render($content, $file);
    }
}
