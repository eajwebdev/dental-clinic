<?php

namespace App\Providers;

use App\Models\Booking;
use App\Models\Doctor;
use App\Models\ScheduleOverride;
use App\Models\Setting;
use App\Models\User;
use App\Models\WeeklyHour;
use App\Services\AvailabilityCache;
use App\Services\ClinicSettings;
use App\Services\Sms\SmsChannel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(ClinicSettings::class);
        $this->app->bind(SmsChannel::class, config('clinic.sms.drivers')[config('clinic.sms.driver')]);
    }

    public function boot(): void
    {
        Date::use(CarbonImmutable::class);
        Gate::define('manage-clinic', fn (User $user) => $user->isAdmin());
        Model::shouldBeStrict(! $this->app->isProduction());

        foreach ([Booking::class, Doctor::class, ScheduleOverride::class, Setting::class, WeeklyHour::class] as $model) {
            $model::saved(fn () => AvailabilityCache::flush());
            $model::deleted(fn () => AvailabilityCache::flush());
        }
    }
}
