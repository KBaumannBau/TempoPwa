<?php

declare(strict_types=1);

namespace App\Access\Infrastructure\Console;

use App\Access\Domain\Totp;
use Psr\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Current code of the fixed dev TOTP key of the test users (tempo:dev:seed-test-users). Development only. */
#[AsCommand(name: 'tempo:dev:totp-code', description: 'Current second-factor code of the local test users (dev only)')]
final readonly class TotpCodeCommand
{
    public function __construct(
        private ClockInterface $clock,
        #[Autowire('%kernel.environment%')] private string $environment,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        if ($this->environment === 'prod') {
            $io->error('Nur für die Entwicklung.');

            return Command::FAILURE;
        }
        $now = $this->clock->now();
        $left = Totp::PERIOD_SECONDS - $now->getTimestamp() % Totp::PERIOD_SECONDS;
        $io->writeln(Totp::codeAt(SeedTestUsersCommand::DEV_TOTP_SECRET, Totp::step($now)));
        $io->comment(\sprintf('noch %d Sekunden gültig (Schlüssel %s)', $left, SeedTestUsersCommand::DEV_TOTP_SECRET));

        return Command::SUCCESS;
    }
}
