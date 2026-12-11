<?php

declare(strict_types=1);

namespace App\Tests\Authorization;

use App\Authorization\Domain\RightsMarkdown;
use PHPUnit\Framework\TestCase;

/** docs/rights.md shows exactly the table in the code (refresh: bin/console tempo:rights:table). */
final class RightsDocumentationTest extends TestCase
{
    public function testDocumentationMatchesTheCode(): void
    {
        $doc = (string) file_get_contents(\dirname(__DIR__, 3).'/docs/rights.md');
        $start = strpos($doc, RightsMarkdown::START);
        $end = strpos($doc, RightsMarkdown::END);
        self::assertNotFalse($start, 'start marker in docs/rights.md');
        self::assertNotFalse($end, 'end marker in docs/rights.md');

        $documented = trim(substr($doc, $start + \strlen(RightsMarkdown::START), $end - $start - \strlen(RightsMarkdown::START)));

        self::assertSame(RightsMarkdown::table(), $documented, 'docs/rights.md is outdated: bin/console tempo:rights:table');
    }
}
