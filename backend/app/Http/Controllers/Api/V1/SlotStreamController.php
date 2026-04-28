<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppointmentSlot;
use App\Support\SlotChangeNotifier;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Server-Sent Events stream for a single slot.
 *
 * Polls the SlotChangeNotifier version counter and pushes a `{slotId, version}`
 * event whenever it changes. Clients re-fetch their data on receipt — keeping
 * the stream itself thin and stateless. The browser's EventSource auto-reconnects
 * with a `Last-Event-ID` header on drop.
 */
class SlotStreamController extends Controller
{
    private const POLL_INTERVAL_SECONDS = 1;
    private const MAX_DURATION_SECONDS  = 60; // cap so the connection rolls over cleanly

    public function __construct(private readonly SlotChangeNotifier $notifier)
    {
    }

    public function __invoke(AppointmentSlot $slot): StreamedResponse
    {
        $slotId = $slot->id;
        $notifier = $this->notifier;

        return response()->stream(function () use ($slotId, $notifier): void {
            // Disable PHP-level buffering so events flush immediately.
            @ini_set('zlib.output_compression', '0');
            @ini_set('output_buffering', '0');
            @ini_set('implicit_flush', '1');
            while (ob_get_level() > 0) {
                ob_end_flush();
            }
            // Some HTTP servers (incl. PHP's built-in) hold small responses
            // in a socket buffer until they hit a threshold — pad the first
            // event with a 2KB SSE comment line to push past it.
            echo ':' . str_repeat(' ', 2048) . "\n\n";
            @ob_flush();
            flush();

            $lastVersion = $notifier->version($slotId);

            // Send an initial sync event so the client picks up current state.
            $this->emit('sync', ['slot_id' => $slotId, 'version' => $lastVersion]);

            $start = time();
            while ((time() - $start) < self::MAX_DURATION_SECONDS) {
                if (connection_aborted()) {
                    break;
                }

                $version = $notifier->version($slotId);
                if ($version !== $lastVersion) {
                    $this->emit('slot.updated', ['slot_id' => $slotId, 'version' => $version]);
                    $lastVersion = $version;
                }

                // Heartbeat so proxies don't kill an idle connection (+ keeps
                // the dev server's chunk pipeline warm).
                $this->emit('ping', ['t' => time()]);

                sleep(self::POLL_INTERVAL_SECONDS);
            }
        }, 200, [
            'Content-Type'      => 'text/event-stream',
            'Cache-Control'     => 'no-cache, no-store, must-revalidate',
            'X-Accel-Buffering' => 'no', // disable nginx buffering if present
            'Connection'        => 'keep-alive',
        ]);
    }

    private function emit(string $event, array $payload): void
    {
        // Pad each frame so the dev server's socket buffer flushes; harmless
        // on real servers (SSE comments are ignored by the client).
        echo ':' . str_repeat(' ', 4096) . "\n";
        echo "event: {$event}\n";
        echo 'data: ' . json_encode($payload) . "\n\n";
        @ob_flush();
        flush();
    }
}
