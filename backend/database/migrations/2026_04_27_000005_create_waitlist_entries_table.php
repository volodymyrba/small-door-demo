<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('waitlist_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('slot_id')->constrained('appointment_slots')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['waiting', 'offered', 'expired', 'claimed', 'declined', 'left'])
                ->default('waiting');
            $table->unsignedInteger('position');
            $table->timestamp('offered_at')->nullable();
            $table->timestamp('offer_expires_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            // A patient cannot join the same slot's waitlist twice while still active.
            // We allow re-joining after a terminal state via a unique index on active rows
            // — enforced at the application layer for portability across DB engines.
            $table->index(['slot_id', 'status']);
            $table->index(['slot_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waitlist_entries');
    }
};
