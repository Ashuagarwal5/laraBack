<?php

namespace App\Services;

/**
 * A QR code picture with its value printed underneath, so a customer who has a
 * problem with a code can read the value out to support.
 *
 * The stored picture is left as it is - this draws a copy, so codes made earlier
 * get the value too, and the code itself is exactly the one already stored.
 */
class QrLabel
{
    /**
     * @param  string $path  the stored QR PNG
     * @param  string $value what the code contains
     * @return string        the labelled picture, as PNG data
     */
    public static function png($path, $value)
    {
        $qr = imagecreatefrompng($path);
        if ($qr === false) {
            throw new \RuntimeException('The QR code picture could not be read: '.basename($path));
        }

        $width  = imagesx($qr);
        $height = imagesy($qr);
        $font   = base_path('vendor/endroid/qr-code/assets/noto_sans.otf');

        // Large enough to read, then smaller until a long value fits the width.
        $size = $width * 0.055;
        do {
            $box       = imagettfbbox($size, 0, $font, $value);
            $textWidth = $box[2] - $box[0];
            $size     -= 0.5;
        } while ($textWidth > $width * 0.92 && $size > 6);
        $size += 0.5;

        $ascent  = -$box[7];
        $descent = $box[1];
        $padding = (int) max(8, round($width * 0.03));

        // The text goes below the picture with a gap, so the code and the white
        // border a scanner needs around it are not crowded.
        // A palette picture (the first colour is the background) is several times
        // quicker to save than a full-colour one, which counts for a whole batch.
        $canvas = imagecreate($width, (int) ceil($height + $padding + $ascent + $descent + $padding));
        imagecolorallocate($canvas, 255, 255, 255);
        $black  = imagecolorallocate($canvas, 0, 0, 0);
        imagecopy($canvas, $qr, 0, 0, 0, 0, $width, $height);

        $x = (int) round(($width - $textWidth) / 2 - $box[0]);
        imagettftext($canvas, $size, 0, $x, (int) ceil($height + $padding + $ascent), $black, $font, $value);

        ob_start();
        imagepng($canvas);
        $png = ob_get_clean();

        imagedestroy($qr);
        imagedestroy($canvas);

        return $png;
    }
}
