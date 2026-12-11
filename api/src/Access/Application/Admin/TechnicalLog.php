<?php

declare(strict_types=1);

namespace App\Access\Application\Admin;

/** Technical entries of the audit log (audit.entry, kind technical; RLS: the admin sees only these). */
interface TechnicalLog
{
    /** @return list<TechnicalLogEntry> newest first */
    public function recent(int $limit): array;
}
