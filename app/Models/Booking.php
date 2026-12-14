<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Services\ClinicSettings;
use Carbon\CarbonImmutable;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\URL;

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

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('id');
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

    public function manageUrl(): string
    {
        return URL::signedRoute('booking.manage', ['booking' => $this->cancel_token]);
    }

    public function cancelUrl(): string
    {
        return URL::signedRoute('booking.cancel', ['booking' => $this->cancel_token]);
    }

    public function icsUrl(): string
    {
        return URL::signedRoute('booking.calendar', ['booking' => $this->cancel_token]);
    }

    public function googleCalendarUrl(): string
    {
        $utc = fn (CarbonImmutable $time) => $time->utc()->format('Ymd\THis\Z');
        $settings = app(ClinicSettings::class);

        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => 'Dental appointment, '.$settings->string('clinic_name'),
            'dates' => $utc($this->startsAt()).'/'.$utc($this->endsAt()),
            'details' => "Reference {$this->reference}. Please arrive 10 minutes early.",
            'location' => $settings->string('address'),
        ]);
    }

    /** "Tue, Dec 15 · 10:00 AM" */
    public function whenLabel(): string
    {
        return $this->startsAt()->format('D, M j · g:i A');
    }
}
