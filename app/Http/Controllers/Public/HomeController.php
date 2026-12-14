<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\GalleryImage;
use App\Models\Service;
use App\Models\WeeklyHour;
use App\Services\ClinicSettings;
use App\Services\OpenStatus;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(ClinicSettings $settings, OpenStatus $openStatus): Response
    {
        $hours = WeeklyHour::orderBy('weekday')->get();

        return Inertia::render('Public/Home', [
            'clinic' => Arr::except($settings->all(), ['notification_email', 'default_daily_max', 'slot_capacity', 'low_slots_threshold']),
            'openStatus' => $openStatus->now(),
            'today' => today()->toDateString(),
            'services' => Service::active()->get(['id', 'name', 'description', 'duration_minutes', 'price_from']),
            'doctors' => Doctor::active()->get()->map(fn (Doctor $doctor) => [
                'id' => $doctor->id,
                'name' => $doctor->name,
                'title' => $doctor->title,
                'bio' => $doctor->bio,
                'credentials' => $doctor->credentials,
                'photo' => $doctor->photoUrl(),
            ]),
            'gallery' => GalleryImage::orderBy('sort')->orderBy('id')->get()->map(fn (GalleryImage $image) => [
                'id' => $image->id,
                'url' => $image->url(),
                'caption' => $image->caption,
            ]),
            'hours' => $hours->map(fn (WeeklyHour $hour) => $hour->only(['weekday', 'is_open', 'start', 'end'])),
        ])->withViewData(['seo' => [
            'title' => "{$settings->string('clinic_name')} | Dentist in Mabinay, Negros Oriental",
            'description' => 'Book a dental appointment online in Mabinay. See open days and times, then choose yours. Cleaning, fillings, braces and more with Dr. Aimee V. Alipan.',
            'schema' => $this->schema($settings, $hours),
        ]]);
    }

    public function sitemap(): HttpResponse
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>'.e(route('home')).'</loc></url></urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }

    /**
     * @param  Collection<int, WeeklyHour>  $hours
     * @return array<string, mixed>
     */
    private function schema(ClinicSettings $settings, Collection $hours): array
    {
        $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Dentist',
            'name' => $settings->string('clinic_name'),
            'url' => route('home'),
            'image' => asset('images/brand/og-image.png'),
            'logo' => asset('images/brand/logo.png'),
            'telephone' => '+63'.substr((string) preg_replace('/\D/', '', $settings->string('phone_globe')), 1),
            'email' => $settings->string('email'),
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => 'C7, Building C, Mabinay Central Business District, Poblacion',
                'addressLocality' => 'Mabinay',
                'addressRegion' => 'Negros Oriental',
                'postalCode' => '6207',
                'addressCountry' => 'PH',
            ],
            'openingHoursSpecification' => $hours->where('is_open', true)->map(fn (WeeklyHour $hour) => [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => $days[$hour->weekday],
                'opens' => $hour->start,
                'closes' => $hour->end,
            ])->values()->all(),
            'sameAs' => array_filter([$settings->string('facebook_url')]),
        ]);
    }
}
