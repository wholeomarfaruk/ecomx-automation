<?php

namespace App\Marketing\Contracts;

/**
 * Optional for a destination adapter: lets it decline an event before a
 * delivery job is even queued for it (no job, no delivery row). Adapters
 * that don't implement it receive every event.
 */
interface FiltersMarketingEvents
{
    public function accepts(EventContract $event): bool;
}
