<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\SlotUpdated;
use App\Support\SlotChangeNotifier;

class BumpSlotVersion
{
    public function __construct(private readonly SlotChangeNotifier $notifier)
    {
    }

    public function handle(SlotUpdated $event): void
    {
        $this->notifier->bump($event->slotId);
    }
}
