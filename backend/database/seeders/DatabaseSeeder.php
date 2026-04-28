<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\CareProvider;
use App\Models\Patient;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $path = base_path('../seed.json');

        if (! is_file($path)) {
            throw new RuntimeException("seed.json not found at {$path}");
        }

        $payload = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($payload): void {
            // Clean slate so re-seeding is idempotent.
            DB::table('waitlist_entries')->delete();
            DB::table('appointments')->delete();
            DB::table('appointment_slots')->delete();
            DB::table('care_providers')->delete();
            DB::table('patients')->delete();

            $this->seedTable(Patient::class, $payload['patients']);
            $this->seedTable(CareProvider::class, $payload['care_providers']);
            $this->seedTable(AppointmentSlot::class, $payload['appointment_slots']);
            $this->seedTable(Appointment::class, $payload['appointments']);
        });
    }

    /**
     * Insert seed rows preserving their explicit IDs from seed.json so that
     * fixture references stay stable (e.g. "slot 7 is the popular one").
     *
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function seedTable(string $model, array $rows): void
    {
        $now = now();

        $records = array_map(static function (array $row) use ($now): array {
            // ISO-8601 with offset → MySQL DATETIME (UTC) so MariaDB accepts it.
            foreach (['starts_at', 'ends_at'] as $key) {
                if (isset($row[$key])) {
                    $row[$key] = CarbonImmutable::parse($row[$key])->utc()->toDateTimeString();
                }
            }
            $row['created_at'] = $now;
            $row['updated_at'] = $now;
            return $row;
        }, $rows);

        $model::query()->insert($records);
    }
}
