<?php

declare(strict_types=1);

namespace App\Access\Infrastructure\Http;

use App\Access\Domain\DeviceKey;
use App\Access\Domain\OfficeSessionKey;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;

/**
 * The HttpOnly cookies of the access context: tempo_device (phone), tempo_registration (letter on the phone),
 * tempo_office (office session, ADR 0005) and tempo_office_registration (letter at the office). Processors and the authenticator queue cookies here;
 * AuthCookieListener writes them to the response.
 *
 * Secure is left to Symfony (null = secure when the request came via HTTPS), so local http://localhost works.
 */
final readonly class AuthCookies
{
    public const DEVICE = 'tempo_device';
    public const REGISTRATION = 'tempo_registration';
    public const OFFICE = 'tempo_office';
    /** The phone cookies are only sent to the phone operations (channel /api/mobile/…) */
    public const MOBILE_PATH = '/api/mobile';
    private const REGISTRATION_PATH = '/api/mobile/auth';
    public const OFFICE_REGISTRATION = 'tempo_office_registration';
    /** Between password and second factor at the office (10 minutes) */
    public const OFFICE_SECOND_FACTOR = 'tempo_office_second_factor';
    private const OFFICE_REGISTRATION_PATH = '/api/office/auth';
    /** The office cookie is only sent to the office operations */
    public const OFFICE_PATH = '/api/office';
    /** Browsers cap cookie lifetime at 400 days; the cookie is renewed on use (sliding) */
    private const DEVICE_LIFETIME = '+400 days';
    private const QUEUE_ATTRIBUTE = '_access_cookies';

    public function __construct(private RequestStack $requests, private ClockInterface $clock)
    {
    }

    public function deviceToken(Request $request): ?string
    {
        $value = $request->cookies->get(self::DEVICE);

        return \is_string($value) && $value !== '' ? $value : null;
    }

    public function officeToken(Request $request): ?string
    {
        $value = $request->cookies->get(self::OFFICE);

        return \is_string($value) && $value !== '' ? $value : null;
    }

    public function registrationToken(): ?string
    {
        $value = $this->requests->getMainRequest()?->cookies->get(self::REGISTRATION);

        return \is_string($value) && $value !== '' ? $value : null;
    }

    public function officeRegistrationToken(): ?string
    {
        $value = $this->requests->getMainRequest()?->cookies->get(self::OFFICE_REGISTRATION);

        return \is_string($value) && $value !== '' ? $value : null;
    }

    public function officeSecondFactorToken(): ?string
    {
        $value = $this->requests->getMainRequest()?->cookies->get(self::OFFICE_SECOND_FACTOR);

        return \is_string($value) && $value !== '' ? $value : null;
    }

    public function issueOfficeSecondFactor(string $token, int $ttlSeconds): void
    {
        $this->queue(Cookie::create(self::OFFICE_SECOND_FACTOR, $token, $this->clock->now()->modify('+'.$ttlSeconds.' seconds'), self::OFFICE_REGISTRATION_PATH, null, null, true, false, Cookie::SAMESITE_STRICT));
    }

    public function expireOfficeSecondFactor(): void
    {
        $this->queue(Cookie::create(self::OFFICE_SECOND_FACTOR, null, 1, self::OFFICE_REGISTRATION_PATH, null, null, true, false, Cookie::SAMESITE_STRICT));
    }

    public function issueDevice(DeviceKey $key): void
    {
        $this->queue(Cookie::create(self::DEVICE, $key->token(), $this->clock->now()->modify(self::DEVICE_LIFETIME), self::MOBILE_PATH, null, null, true, false, Cookie::SAMESITE_STRICT));
    }

    public function expireDevice(): void
    {
        $this->queue(Cookie::create(self::DEVICE, null, 1, self::MOBILE_PATH, null, null, true, false, Cookie::SAMESITE_STRICT));
    }

    /** Session cookie (no expiry date): gone when the browser closes; idle timeout and maximum duration are checked by the server */
    public function issueOffice(OfficeSessionKey $key): void
    {
        $this->queue(Cookie::create(self::OFFICE, $key->token(), 0, self::OFFICE_PATH, null, null, true, false, Cookie::SAMESITE_STRICT));
    }

    public function expireOffice(): void
    {
        $this->queue(Cookie::create(self::OFFICE, null, 1, self::OFFICE_PATH, null, null, true, false, Cookie::SAMESITE_STRICT));
    }

    public function issueRegistration(string $token, int $ttlSeconds): void
    {
        $this->queue(Cookie::create(self::REGISTRATION, $token, $this->clock->now()->modify('+'.$ttlSeconds.' seconds'), self::REGISTRATION_PATH, null, null, true, false, Cookie::SAMESITE_STRICT));
    }

    public function expireRegistration(): void
    {
        $this->queue(Cookie::create(self::REGISTRATION, null, 1, self::REGISTRATION_PATH, null, null, true, false, Cookie::SAMESITE_STRICT));
    }

    public function issueOfficeRegistration(string $token, int $ttlSeconds): void
    {
        $this->queue(Cookie::create(self::OFFICE_REGISTRATION, $token, $this->clock->now()->modify('+'.$ttlSeconds.' seconds'), self::OFFICE_REGISTRATION_PATH, null, null, true, false, Cookie::SAMESITE_STRICT));
    }

    public function expireOfficeRegistration(): void
    {
        $this->queue(Cookie::create(self::OFFICE_REGISTRATION, null, 1, self::OFFICE_REGISTRATION_PATH, null, null, true, false, Cookie::SAMESITE_STRICT));
    }

    public function applyTo(Request $request, Response $response): void
    {
        /** @var array<string, Cookie> $queued */
        $queued = $request->attributes->get(self::QUEUE_ATTRIBUTE, []);
        if ($queued === []) {
            return;
        }
        foreach ($queued as $cookie) {
            $response->headers->setCookie($cookie);
        }
        $response->headers->set('Cache-Control', 'no-store');
    }

    private function queue(Cookie $cookie): void
    {
        $request = $this->requests->getMainRequest() ?? throw new \LogicException('No request to attach the cookie to.');
        /** @var array<string, Cookie> $queued */
        $queued = $request->attributes->get(self::QUEUE_ATTRIBUTE, []);
        $queued[$cookie->getName()] = $cookie;
        $request->attributes->set(self::QUEUE_ATTRIBUTE, $queued);
    }
}
