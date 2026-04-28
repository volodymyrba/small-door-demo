<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CareProvider extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'role'];

    public function slots(): HasMany
    {
        return $this->hasMany(AppointmentSlot::class);
    }
}
