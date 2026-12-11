<?php

declare(strict_types=1);

namespace App\Authorization\Domain;

/** The start values of the rights as Markdown for docs/rights.md (written by tempo:rights:table, checked by a test). */
final class RightsMarkdown
{
    public const START = '<!-- RIGHTS TABLE START (generated: bin/console tempo:rights:table, checked by a test) -->';
    public const END = '<!-- RIGHTS TABLE END -->';

    public static function table(): string
    {
        $lines = [
            '| Recht | Schlüssel | '.implode(' | ', DefaultRights::ROLES).' |',
            '|---|---|'.str_repeat('---|', \count(DefaultRights::ROLES)),
        ];
        foreach (Permission::cases() as $permission) {
            $cells = array_map(
                static fn (string $role): string => DefaultRights::of($role, $permission)?->symbol() ?? '–',
                array_keys(DefaultRights::ROLES),
            );
            $lines[] = '| '.$permission->label().' | `'.$permission->value.'` | '.implode(' | ', $cells).' |';
        }

        return implode("\n", $lines);
    }
}
