<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired whenever a slot's waitlist or booking state changes. The SSE controller
 * stamps a marker file per slot; clients subscribed to that slot's stream pick
 * up the change on their next tick.
 */
class SlotUpdated
{
    use Dispatchable;

    public function __construct(public readonly int $slotId)
    {
    }
}
