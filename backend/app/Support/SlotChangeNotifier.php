<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Tracks a per-slot integer version counter. Bumped when something about the
 * slot changes (booking, cancellation, waitlist update). The SSE stream polls
 * the version in a tight-ish loop and pushes an event whenever it changes.
 *
 * File cache is enough for the demo — single-server and process-safe via
 * Laravel's locking. Production would likely use Redis pub/sub for fan-out.
 */
class SlotChangeNotifier
{
    public function __construct(private readonly Cache $cache)
    {
    }

    public function bump(int $slotId): int
    {
        $key = $this->key($slotId);
        // increment() returns the new value; initialise to 1 if missing.
        if ($this->cache->get($key) === null) {
            $this->cache->forever($key, 0);
        }
        return (int) $this->cache->increment($key);
    }

    public function version(int $slotId): int
    {
        return (int) $this->cache->get($this->key($slotId), 0);
    }

    private function key(int $slotId): string
    {
        return "slot:v:{$slotId}";
    }
}
