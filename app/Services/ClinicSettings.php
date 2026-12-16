<?php

namespace App\Services;

use App\Enums\BookingMode;
use App\Models\Setting;
use InvalidArgumentException;

/** Everything the admin can change without a deploy. Read once per request. */
class ClinicSettings
{
    public const DEFAULTS = [
        'booking_mode' => 'online',
        'messenger_page' => '',
        'default_daily_max' => 15,
        'slot_minutes' => 60,
        'slot_capacity' => 2,
        'booking_window_days' => 30,
        'lead_time_minutes' => 120,
        'low_slots_threshold' => 3,
        'require_confirmation' => true,
        'cancellation_cutoff_hours' => 24,
        'clinic_name' => 'Alipan Dental Clinic',
        'tagline' => 'Book your appointments now!',
        'phone_globe' => '0955 664 7968',
        'phone_smart' => '0969 612 9979',
        'email' => 'docaimeealipan@gmail.com',
        'address' => 'C7, Building C, Mabinay Central Business District, Poblacion, Mabinay, Negros Oriental, Philippines 6207',
        'facebook_url' => '',
        'map_embed_url' => '',
        'banner_text' => '',
        'notification_email' => 'docaimeealipan@gmail.com',
        'attendance_require_location' => false,
        'attendance_latitude' => '',
        'attendance_longitude' => '',
        'attendance_radius_meters' => 150,
        'attendance_face_threshold' => 0.5,
        'attendance_start_time' => '08:00',
        'attendance_grace_minutes' => 15,
    ];

    /** @var array<string, mixed>|null */
    private ?array $values = null;

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $this->values ??= [
            ...self::DEFAULTS,
            ...array_intersect_key(Setting::pluck('value', 'key')->all(), self::DEFAULTS),
        ];
    }

    public function int(string $key): int
    {
        return (int) $this->all()[$key];
    }

    public function bool(string $key): bool
    {
        return (bool) $this->all()[$key];
    }

    public function string(string $key): string
    {
        return (string) $this->all()[$key];
    }

    public function float(string $key): ?float
    {
        $value = $this->all()[$key];

        return is_numeric($value) ? (float) $value : null;
    }

    public function bookingMode(): BookingMode
    {
        return BookingMode::from($this->string('booking_mode'));
    }

    /** @param array<string, mixed> $values */
    public function update(array $values): void
    {
        if ($unknown = array_diff_key($values, self::DEFAULTS)) {
            throw new InvalidArgumentException('Unknown settings: '.implode(', ', array_keys($unknown)));
        }

        foreach ($values as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        $this->values = null;
    }
}
