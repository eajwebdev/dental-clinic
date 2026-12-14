<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WeeklyHour extends Model
{
    protected $guarded = [];

    protected $casts = ['weekday' => 'integer', 'is_open' => 'boolean'];
}
