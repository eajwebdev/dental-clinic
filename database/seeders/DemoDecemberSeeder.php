<?php

namespace Database\Seeders;

use App\Data\DayAvailability;
use App\Data\NewBooking;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\ClinicSettings;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;

/**
 * A believable first two weeks of December 2026 for demos. Every patient is made up.
 *
 * Run: php artisan db:seed --class=DemoDecemberSeeder
 *
 * It replays two weeks of clinic work in time order through the booking engine, so limits, reference
 * numbers and history are what real use would produce. Anything later than the real time is skipped.
 */
class DemoDecemberSeeder extends Seeder
{
    /** Bookings for each day of December. Days the clinic is closed are left out. */
    private const DAYS = [1 => 11, 2 => 9, 3 => 12, 4 => 7, 5 => 15, 7 => 6, 8 => 8, 9 => 10, 10 => 12, 11 => 13, 12 => 15, 13 => 8, 14 => 7];

    /** Service => [how common it is, what patients write]. An empty note means they wrote nothing. */
    private const SERVICES = [
        'Cleaning / Oral Prophylaxis' => [30, ['', '', '', 'Last cleaning was over a year ago.', 'My gums bleed when I brush.', 'Cleaning before the holidays.']],
        'Fillings' => [18, ['', 'There is a hole in my back tooth.', 'Old filling fell out.', 'Sensitive to cold drinks.']],
        'Extraction' => [15, ['', 'Sakit kaayo akong ngipon sa likod.', 'Wisdom tooth hurts.', 'Broken tooth, lower right.']],
        'Braces / Orthodontics' => [15, ['', '', 'Monthly adjustment.', 'One bracket came off.', 'Asking about braces for my daughter.']],
        'Consultation' => [9, ['', 'Toothache for three days.', 'Swollen gums.', 'I would like to ask about prices.']],
        'Root Canal' => [5, ['', 'Pain wakes me up at night.']],
        'Dentures' => [4, ['', 'My denture is loose.', 'For my mother, she is 68.']],
        'Crowns / Bridges' => [2, ['', 'Crown came off while eating.']],
        'Whitening' => [2, ['', 'For my wedding in January.']],
    ];

    private const STAFF_NOTES = [
        'High blood pressure. Check BP before starting.',
        'Allergic to penicillin.',
        'Prefers morning visits.',
        'Nervous about injections.',
        'Comes from Bais. Please text if we are running late.',

        'Will pay with GCash.',
    ];

    private const PATIENTS = [
        'Marites Bantugan', 'Rodel Cadayona', 'Jenelyn Tubil', 'Arnel Magbanua', 'Cristina Sarmiento', 'Jomar Pacunla',
        'Rosalie Dinglasan', 'Efren Caballero', 'Maricel Ybañez', 'Dennis Villarin', 'Lorna Quilaton', 'Kenneth Amorin',
        'Analyn Sumagaysay', 'Rogelio Tagle', 'Princess Mae Olis', 'Ronnie Alcoran', 'Gemma Palencia', 'Joshua Ragay',
        'Teresita Banogon', 'Mark Anthony Cueva', 'Shiela Mae Duran', 'Nestor Libron', 'Angelica Tinguha', 'Ramil Estolloso',
        'Evelyn Catubig', 'John Paul Siglos', 'Merlinda Abordo', 'Christian Jay Orcullo', 'Rowena Sabanal', 'Edgar Montemayor',
        'Kimberly Nuique', 'Danilo Flores', 'Jessa Mae Barot', 'Alfredo Generoso', 'Lovely Joy Mapa', 'Reynaldo Villegas',
        'Glenda Ferolino', 'Ralph Vincent Sy', 'Imelda Cañete', 'Jayson Baldado', 'Nica Rose Tan', 'Wilfredo Remollo',
        'Charlene Dagodog', 'Bernard Ituralde', 'Vilma Pastor', 'Aldrin Macias', 'Hazel Ann Credo', 'Leonardo Jamandre',
        'Roselyn Elumba', 'Francis Dave Lajot', 'Corazon Espina', 'Jerome Bulado', 'Mylene Gaudia', 'Virgilio Salma',
        'Althea Nicole Rubio', 'Gilbert Anfone', 'Josephine Teves', 'Carlo Miguel Larena', 'Liza Cabrera', 'Ernesto Dorado',
        'Irish Jane Pinili', 'Noel Sagario', 'Rhea Mae Uy', 'Antonio Balasabas', 'Cherry Ann Locsin', 'Michael Regalado',
        'Norma Villaflor', 'Justine Kyle Omega', 'Fe Remedios Arbas', 'Romeo Candido', 'Grace Torralba', 'Ian Christopher Yap',
        'Sarah Jane Dela Peña', 'Felipe Maturan', 'Daisy Entrina', 'Harold Gonzaga', 'Melanie Abrenica', 'Jose Marie Academia',
        'Erica Mae Saldua', 'Oscar Tubat', 'Kristine Joy Bendoy', 'Adrian Palomar', 'Luzviminda Sierra', 'Rey Mark Catan',
        'Bea Patricia Diaz', 'Samuel Ortega', 'Janice Kinamot', 'Paolo Renz Guevarra', 'Nenita Solon', 'Vince Carlo Amante',
        'Marilou Pasaylo', 'Eduardo Salatandre', 'Trisha Mae Bulangis', 'Gerald Escoreal', 'Susan Magallano', 'Nathaniel Cortes',
    ];

    private Randomizer $random;

    private ?User $staff;

    /** @var list<array{at: CarbonImmutable, byStaff: bool, run: Closure(): void}> */
    private array $events = [];

    public function run(AvailabilityService $availability, BookingService $bookings, ClinicSettings $settings): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Made-up patients never belong on the live site.');
        }

        // Anything without the "(demo)" mark may be someone's work, so it is never touched.
        if (Booking::withTrashed()->whereBetween('date', ['2026-12-01', '2026-12-14'])->where('patient_name', 'not like', '%(demo)')->exists()) {
            $this->command->warn('December 1 to 14 already has bookings, so nothing was added.');

            return;
        }

        // The same seed gives the same patients every time.
        $this->random = new Randomizer(new Mt19937(20261201));
        $this->staff = User::orderBy('id')->first();
        $this->events = [];

        $realNow = CarbonImmutable::now();
        $frozen = CarbonImmutable::getTestNow();
        $mailer = Mail::getFacadeRoot();
        // New bookings email the clinic's real address.
        Mail::fake();

        try {
            DB::transaction(function () use ($availability, $bookings, $settings, $realNow) {
                $this->removeOldDemo();
                $this->plan($availability, $bookings, $settings->bookingMode()->allowsOnline());
                usort($this->events, fn (array $a, array $b) => $a['at'] <=> $b['at']);

                foreach ($this->events as $event) {
                    if ($event['at'] > $realNow) {
                        break;
                    }
                    CarbonImmutable::setTestNow($event['at']);
                    $event['byStaff'] && $this->staff ? Auth::setUser($this->staff) : Auth::guard()->forgetUser();
                    $event['run']();
                }
            });
        } finally {
            CarbonImmutable::setTestNow($frozen);
            Auth::guard()->forgetUser();
            Mail::swap($mailer);
        }

        $this->command->info(Booking::whereBetween('date', ['2026-12-01', '2026-12-14'])->count().' bookings added for December 1 to 14.');
        $this->call(DemoPaymentSeeder::class);
    }

    /** Removes what DemoBookingSeeder made, with its reference counters. */
    private function removeOldDemo(): void
    {
        $old = Booking::withTrashed()->where('patient_name', 'like', '%(demo)');
        $dates = $old->clone()->toBase()->distinct()->pluck('date');
        $old->get()->each->forceDelete();
        Patient::where('name', 'like', '%(demo)')->doesntHave('bookings')->delete();
        DB::table('daily_capacities')->whereIn('date', $dates)
            ->whereNotIn('date', Booking::withTrashed()->toBase()->select('date'))->delete();
    }

    private function plan(AvailabilityService $availability, BookingService $bookings, bool $online): void
    {
        $services = Service::pluck('id', 'name');
        $aimee = Doctor::where('short_name', 'Doc Aimee')->value('id');
        $people = $this->people();
        $spare = [];
        $n = 0;

        foreach (self::DAYS as $number => $count) {
            $day = $availability->day(sprintf('2026-12-%02d', $number));
            $seats = $this->seats($day);
            $count = min($count, $day->capacity, count($seats));

            foreach (array_slice($seats, 0, $count) as $i => $time) {
                // After everyone has been in once, earlier patients come back for a second visit.
                $person = $people[$n % count($people)];
                $again = $n >= count($people);
                $n++;

                $service = $again ? $this->pick(['Root Canal', 'Braces / Orthodontics', 'Fillings', 'Crowns / Bridges']) : $this->service();
                $start = $day->date->setTimeFromTimeString($time);
                $source = $this->source($online);
                $created = $this->createdAt($start, $source);
                $isFull = $count >= $day->capacity;
                $moveFrom = $source !== BookingSource::WalkIn && $n % 23 === 0 ? array_pop($spare) : null;
                $first = $moveFrom ?? $start;

                if ($moveFrom) {
                    $created = $this->createdAt($moveFrom, $source);
                }

                $new = new NewBooking(
                    date: $first->toDateString(),
                    time: $first->format('H:i'),
                    patientName: $person['name'],
                    patientPhone: $person['phone'],
                    patientEmail: $source === BookingSource::Online || $this->chance(25) ? $person['email'] : null,
                    serviceId: $services[$service] ?? null,
                    // Braces are Doc Aimee's work. Others mostly take whoever is free.
                    doctorId: match (true) {
                        $service === 'Braces / Orthodontics' => $aimee,
                        $moveFrom === null && $this->chance(35) => $this->pick($day->doctors->pluck('id')->all() ?: [null]),
                        default => null,
                    },
                    isNewPatient: ! $again && ! $person['returning'],
                    notes: $source === BookingSource::WalkIn ? null : ($this->pick(self::SERVICES[$service][1]) ?: null),
                    adminNotes: $this->chance(12) ? $this->pick(self::STAFF_NOTES) : null,
                    consented: $source === BookingSource::Online,
                );
                $this->live($bookings, $new, $source, $created, $start, $moveFrom !== null, $isFull, $i);
            }

            // Free seats on this day, which later bookings may have been moved from.
            foreach (array_slice($seats, $count, $count < $day->capacity ? 1 : 0) as $time) {
                $spare[] = $day->date->setTimeFromTimeString($time);
            }
        }
    }

    /** Adds one booking's whole story: booked, confirmed, maybe moved or cancelled, then the visit. */
    private function live(BookingService $bookings, NewBooking $new, BookingSource $source, CarbonImmutable $created, CarbonImmutable $start, bool $moved, bool $isFull, int $i): void
    {
        $booking = null;

        $this->at($created, $source !== BookingSource::Online, function () use (&$booking, $bookings, $new, $source) {
            $booking = $source === BookingSource::Online ? $bookings->bookOnline($new) : $bookings->bookByStaff($new, $source);
        });

        $isToday = $start->day === 14;

        if ($source === BookingSource::Online) {
            // Online requests for the last day stay pending, so the demo has something to confirm.
            $confirmed = $isToday ? $start->setTime(17, 30) : $this->officeTime($created->addMinutes($this->random->getInt(15, 120)));
            $this->at($confirmed, true, function () use (&$booking, $bookings) {
                if ($booking->status === BookingStatus::Pending) {
                    $bookings->changeStatus($booking, BookingStatus::Confirmed);
                }
            });
        }

        if ($moved) {
            $this->at($this->officeTime($created->addDay()), true, function () use (&$booking, $bookings, $start) {
                $bookings->reschedule($booking, $start->toDateString(), $start->format('H:i'), $booking->doctor_id);
            });
        }

        // Full days keep everyone, so they still show as full.
        if (! $isFull && ! $isToday && ! $moved && $source !== BookingSource::WalkIn && $i % 9 === 4) {
            $byPatient = $source === BookingSource::Online;
            $reason = $this->pick(['Family emergency', 'Schedule conflict at work', 'Not feeling well', 'Will rebook in January']);
            $this->at($this->officeTime($created->addHours($this->random->getInt(3, 9))), ! $byPatient, function () use (&$booking, $bookings, $reason) {
                $bookings->cancel($booking, $reason);
            });

            return;
        }

        $missed = ! $isToday && $source !== BookingSource::WalkIn && $this->chance(6);
        $this->at(
            ($isToday ? $start->setTime(17, 40) : $start->addHour())->addMinutes($this->random->getInt(0, 12)),
            true,
            function () use (&$booking, $bookings, $missed) {
                $bookings->changeStatus($booking, $missed ? BookingStatus::NoShow : BookingStatus::Completed);
            },
        );
    }

    private function at(CarbonImmutable $time, bool $byStaff, Closure $run): void
    {
        $this->events[] = ['at' => $time, 'byStaff' => $byStaff, 'run' => $run];
    }

    /** @return list<string> One entry for each patient a slot can take, earlier ones a bit fuller. */
    private function seats(DayAvailability $day): array
    {
        $starts = array_map(fn ($slot) => $slot->start, $day->slots);
        $perSlot = max(1, app(ClinicSettings::class)->int('slot_capacity'));
        $first = $this->random->shuffleArray($starts);
        $rest = $this->random->shuffleArray(array_merge(...array_fill(0, $perSlot - 1, $starts)));

        return [...$first, ...$rest];
    }

    private function source(bool $online): BookingSource
    {
        $roll = $this->random->getInt(1, 100);

        return match (true) {
            $roll <= 40 => $online ? BookingSource::Online : BookingSource::Messenger,
            $roll <= 70 => BookingSource::Messenger,
            $roll <= 85 => BookingSource::Phone,
            default => BookingSource::WalkIn,
        };
    }

    private function createdAt(CarbonImmutable $start, BookingSource $source): CarbonImmutable
    {
        if ($source === BookingSource::WalkIn) {
            return $start->subMinutes($this->random->getInt(2, 25));
        }

        $day = $start->subDays($this->random->getInt(2, 9));

        return $source === BookingSource::Online
            ? $day->setTime($this->random->getInt(7, 21), $this->random->getInt(0, 59))
            : $this->officeTime($day->setTime($this->random->getInt(8, 16), $this->random->getInt(0, 59)));
    }

    /** Staff work during the day: anything in the evening waits until the next morning. */
    private function officeTime(CarbonImmutable $time): CarbonImmutable
    {
        if ($time->hour >= 17) {
            $time = $time->addDay()->setTime(8, $this->random->getInt(5, 50));
        }

        return $time->hour < 8 ? $time->setTime(8, $this->random->getInt(5, 50)) : $time;
    }

    private function service(): string
    {
        $roll = $this->random->getInt(1, array_sum(array_column(self::SERVICES, 0)));

        foreach (self::SERVICES as $name => [$weight]) {
            if (($roll -= $weight) <= 0) {
                return $name;
            }
        }

        return 'Consultation';
    }

    /** @return list<array{name: string, phone: string, email: ?string, returning: bool}> */
    private function people(): array
    {
        return array_map(fn (string $name) => [
            'name' => $name,
            // No network uses 0900, and example.com never receives mail, so no real person is contacted.
            'phone' => '0900'.$this->random->getInt(2000000, 9899999),
            'email' => $this->chance(70) ? $this->email($name) : null,
            'returning' => $this->chance(45),
        ], $this->random->shuffleArray(self::PATIENTS));
    }

    private function email(string $name): string
    {
        return str($name)->ascii()->lower()->replace(' ', '.')->append('@example.com')->toString();
    }

    private function chance(int $percent): bool
    {
        return $this->random->getInt(1, 100) <= $percent;
    }

    /**
     * @template T
     *
     * @param  non-empty-list<T>  $items
     * @return T
     */
    private function pick(array $items): mixed
    {
        return $items[$this->random->getInt(0, count($items) - 1)];
    }
}
