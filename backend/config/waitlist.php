<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Offer Window
    |--------------------------------------------------------------------------
    |
    | How long a patient has to claim or decline an offered slot before it
    | expires and rolls over to the next person in the queue.
    |
    */
    'offer_window_minutes' => (int) env('OFFER_WINDOW_MINUTES', 5),
];
