<?php

declare(strict_types=1);

namespace App\Access\Api\State;

use App\Access\Api\Resource\OfficeSessionView;
use App\Access\Api\Resource\SecondFactorSetupView;
use App\Access\Application\SecondFactorChallenge;
use App\Access\Infrastructure\Http\AuthCookies;
use App\Access\Infrastructure\Security\SecondFactorTicketCodec;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/** Answer "second factor next": ticket cookie, and for the setup the key with its QR code. */
final readonly class OfficeSecondFactorViews
{
    public function __construct(
        private AccountViewFactory $accounts,
        private AuthCookies $cookies,
        private SecondFactorTicketCodec $tickets,
    ) {
    }

    public function challenge(SecondFactorChallenge $challenge): OfficeSessionView
    {
        $this->cookies->issueOfficeSecondFactor($this->tickets->encode($challenge->personId), SecondFactorTicketCodec::TTL_SECONDS);
        $this->cookies->expireOfficeRegistration();
        $setup = null;
        if ($challenge->setupSecret !== null && $challenge->setupUri !== null) {
            $svg = (new Writer(new ImageRenderer(new RendererStyle(220, 1), new SvgImageBackEnd())))->writeString($challenge->setupUri);
            $setup = new SecondFactorSetupView(trim(chunk_split($challenge->setupSecret, 4, ' ')), $challenge->setupUri, $svg);
        }

        return OfficeSessionView::secondFactorRequired($this->accounts->forPerson($challenge->personId), $setup);
    }
}
