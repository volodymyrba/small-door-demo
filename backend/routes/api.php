<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AppointmentController;
use App\Http\Controllers\Api\V1\SlotController;
use App\Http\Controllers\Api\V1\SlotStreamController;
use App\Http\Controllers\Api\V1\WaitlistEntryController;
use Illuminate\Support\Facades\Route;

// All routes prefixed with /api/v1 (set in bootstrap/app.php).

Route::get('/slots', [SlotController::class, 'index']);
Route::get('/slots/{slot}', [SlotController::class, 'show']);
Route::get('/slots/{slot}/sse', SlotStreamController::class);

Route::get('/waitlist-entries', [WaitlistEntryController::class, 'index']);
Route::post('/waitlist-entries', [WaitlistEntryController::class, 'store']);
Route::delete('/waitlist-entries/{entry}', [WaitlistEntryController::class, 'destroy']);
Route::post('/waitlist-entries/{entry}/claim', [WaitlistEntryController::class, 'claim']);
Route::post('/waitlist-entries/{entry}/decline', [WaitlistEntryController::class, 'decline']);

Route::get('/appointments', [AppointmentController::class, 'index']);
Route::delete('/appointments/{appointment}', [AppointmentController::class, 'destroy']);
