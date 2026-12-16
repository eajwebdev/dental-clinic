<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $guarded = [];

    protected $hidden = ['face_descriptors'];

    protected $casts = [
        'face_descriptors' => 'array',
        'face_enrolled_at' => 'immutable_datetime',
        'is_active' => 'boolean',
    ];

    /** @return HasMany<AttendanceLog, $this> */
    public function attendance(): HasMany
    {
        return $this->hasMany(AttendanceLog::class);
    }

    /** @param Builder<self> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function hasFace(): bool
    {
        return ! empty($this->face_descriptors);
    }
}
