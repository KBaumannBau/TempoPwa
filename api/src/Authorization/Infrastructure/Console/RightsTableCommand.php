<?php

declare(strict_types=1);

namespace App\Authorization\Infrastructure\Console;

use App\Authorization\Domain\RightsMarkdown;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

/** Writes the rights table into docs/rights.md (between the markers) or prints it. */
#[AsCommand(name: 'tempo:rights:table', description: 'Rechte-Tabelle aus dem Code nach docs/rights.md schreiben')]
final class RightsTableCommand
{
    public function __invoke(OutputInterface $output, #[Option(description: 'Nur ausgeben, Datei nicht ändern')] bool $print = false): int
    {
        if ($print) {
            $output->writeln(RightsMarkdown::table());

            return Command::SUCCESS;
        }

        $file = \dirname(__DIR__, 5).'/docs/rights.md';
        $doc = (string) file_get_contents($file);
        $start = strpos($doc, RightsMarkdown::START);
        $end = strpos($doc, RightsMarkdown::END);
        if ($start === false || $end === false) {
            $output->writeln("<error>Marker fehlen in $file</error>");

            return Command::FAILURE;
        }
        $doc = substr($doc, 0, $start + \strlen(RightsMarkdown::START))."\n".RightsMarkdown::table()."\n".substr($doc, $end);
        file_put_contents($file, $doc);
        $output->writeln("Rechte-Tabelle geschrieben: $file");

        return Command::SUCCESS;
    }
}
