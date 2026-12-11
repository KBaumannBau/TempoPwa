<?php

declare(strict_types=1);

namespace App\MasterData\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\MasterData\Api\Resource\PublicHolidayView;
use App\MasterData\Domain\PublicHolidays;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/** @implements ProviderInterface<PublicHolidayView> */
final readonly class PublicHolidayProvider implements ProviderInterface
{
    public function __construct(private ClockInterface $clock)
    {
    }

    /** @return list<PublicHolidayView> */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $request = $context['request'] ?? null;
        $year = $request instanceof Request ? $request->query->get('year') : null;
        if ($year === null || $year === '') {
            $year = (int) $this->clock->now()->setTimezone(new \DateTimeZone('Europe/Berlin'))->format('Y');
        } elseif (ctype_digit($year) && (int) $year >= 1900 && (int) $year <= 2200) {
            $year = (int) $year;
        } else {
            throw new BadRequestHttpException('year must be a year between 1900 and 2200.');
        }

        $views = [];
        foreach (PublicHolidays::ofYear($year) as $date => $name) {
            $views[] = new PublicHolidayView($date, $name);
        }

        return $views;
    }
}
