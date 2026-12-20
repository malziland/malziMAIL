<?php

declare(strict_types=1);

namespace Malzimail\Admin;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode as Generator;
use chillerlan\QRCode\QROptions;

/** Drawn into the page itself: a picture with its own URL would put the link into the access log. */
final class QrCode
{
    private const int MAX_BYTES = 512;

    /** @return string data URI for an img element */
    public static function dataUri(string $text): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => true,
            'eccLevel' => EccLevel::M,
            'quietzoneSize' => 2,
            'svgUseFillAttributes' => true,
            'drawLightModules' => true,
            'addLogoSpace' => false,
        ]);
        $uri = (new Generator($options))->render(mb_strcut($text, 0, self::MAX_BYTES, 'UTF-8'));

        return is_string($uri) ? $uri : '';
    }
}
