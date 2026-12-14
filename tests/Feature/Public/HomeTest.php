<?php

use App\Models\Service;
use App\Models\WeeklyHour;
use App\Services\OpenStatus;
use Database\Seeders\December2026Seeder;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => openClinic());

it('shows the clinic, active services and weekly hours', function () {
    Service::firstWhere('slug', 'whitening')->update(['is_active' => false]);

    $this->get('/')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('Public/Home')
        ->where('clinic.phone_globe', '0955 664 7968')
        ->missing('clinic.notification_email')
        ->has('services', 8)
        ->has('doctors', 2)
        ->has('hours', 7)
        ->where('today', '2026-12-14'));
});

it('renders link previews and structured data without JavaScript', function () {
    $html = $this->get('/')->getContent();

    expect($html)->toContain('og:image', 'images/brand/og-image.png', '"@type":"Dentist"', 'rel="canonical"');
    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
    expect(json_decode($m[1], true)['openingHoursSpecification'])->toHaveCount(6);
});

it('says whether the clinic is open right now', function (string $now, bool $open, string $label) {
    $this->travelTo($now);
    $this->seed(December2026Seeder::class);

    expect(app(OpenStatus::class)->now())->toBe(['open' => $open, 'label' => $label]);
})->with([
    'open' => ['2026-12-15 10:00', true, 'Open today, 8 AM–5 PM'],
    'before opening' => ['2026-12-15 06:00', false, 'Closed now. Opens today at 8 AM'],
    'after closing' => ['2026-12-15 18:00', false, 'Closed now. Opens tomorrow at 8 AM'],
    'afternoon-only day' => ['2026-12-14 09:00', false, 'Closed now. Opens today at 1 PM'],
    'holiday run' => ['2026-12-24 09:00', false, 'Closed now. Opens Mon, Dec 28 at 8 AM'],
]);

it('copes with a clinic that is closed for weeks', function () {
    WeeklyHour::query()->update(['is_open' => false]);

    expect(app(OpenStatus::class)->now())->toBe(['open' => false, 'label' => 'Closed now']);
});

it('serves a sitemap', function () {
    $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml')->assertSee(route('home'));
});

it('cannot be framed by another site', function (string $path) {
    $this->get($path)->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');
})->with(['/', '/login']);
