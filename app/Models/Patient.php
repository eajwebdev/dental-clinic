<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Patient extends Model
{
    protected $guarded = [];

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** Families often share one phone, so a patient is a phone number plus a name. */
    public static function record(string $name, string $phone, ?string $email): self
    {
        $patient = self::firstOrCreate(
            ['phone' => $phone, 'name_key' => Str::lower(Str::squish($name))],
            ['name' => Str::squish($name), 'email' => $email],
        );

        if ($email && $patient->email !== $email) {
            $patient->update(['email' => $email]);
        }

        return $patient;
    }
}
