<?php

declare(strict_types=1);

namespace App\Access\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;

/** Setting up the authenticator app at the first office sign-in: scan the QR code or type the key. */
final readonly class SecondFactorSetupView
{
    public function __construct(
        #[ApiProperty(required: true, description: 'Key in Base32 for typing it into the app (groups of 4 for reading)', example: 'JBSW Y3DP EHPK 3PXP')]
        public string $secret,
        #[ApiProperty(required: true, description: 'otpauth:// link (content of the QR code)')]
        public string $otpauthUri,
        #[ApiProperty(required: true, description: 'QR code as SVG markup')]
        public string $qrCodeSvg,
    ) {
    }
}
