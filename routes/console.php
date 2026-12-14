<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('bookings:remind')->dailyAt('18:00')->timezone('Asia/Manila')->withoutOverlapping();
