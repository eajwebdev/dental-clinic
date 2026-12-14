<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use Carbon\CarbonImmutable;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected $hidden = ['cancel_token'];

    protected $casts = [
        'date' => DateOnly::class,
        'status' => BookingStatus::class,
        'source' => BookingSource::class,
        'is_new_patient' => 'boolean',
        'consent_at' => 'immutable_datetime',
        'reminded_at' => 'immutable_datetime',
    ];

    /** @return BelongsTo<Patient, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /** @return HasMany<ActivityLog, $this> */
    public function activity(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->latest('id');
    }

    /** @param Builder<self> $query */
    public function scopeOccupying(Builder $query): void
    {
        $query->whereIn('status', BookingStatus::occupying());
    }

    public function startsAt(): CarbonImmutable
    {
        return $this->date->setTimeFromTimeString($this->start_time);
    }

    public function endsAt(): CarbonImmutable
    {
        return $this->date->setTimeFromTimeString($this->end_time);
    }

    /** "Tue, Dec 15 · 10:00 AM" */
    public function whenLabel(): string
    {
        return $this->startsAt()->format('D, M j · g:i A');
    }
}
