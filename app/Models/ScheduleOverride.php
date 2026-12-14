<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\OverrideType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ScheduleOverride extends Model
{
    protected $guarded = [];

    protected $casts = [
        'date' => DateOnly::class,
        'type' => OverrideType::class,
        'max_bookings' => 'integer',
    ];

    /** @return BelongsToMany<Doctor, $this> */
    public function doctors(): BelongsToMany
    {
        return $this->belongsToMany(Doctor::class, 'schedule_override_doctor');
    }
}
