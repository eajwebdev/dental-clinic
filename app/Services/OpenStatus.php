<?php

namespace App\Services;

use Carbon\CarbonImmutable;

class OpenStatus
{
    public function __construct(private readonly AvailabilityService $availability) {}

    /** @return array{open: bool, label: string} */
    public function now(): array
    {
        $now = CarbonImmutable::now();
        $today = $now->startOfDay();
        $days = $this->availability->range($today, $today->addDays(21));
        $time = $now->format('H:i');
        $hours = $days[$today->toDateString()];

        if ($hours->isOpen() && $time >= $hours->opensAt && $time < $hours->closesAt) {
            return ['open' => true, 'label' => "Open today, {$this->clock($hours->opensAt)}–{$this->clock($hours->closesAt)}"];
        }

        foreach ($days as $day) {
            if (! $day->isOpen() || ($day->date->equalTo($today) && $time >= $day->opensAt)) {
                continue;
            }

            $when = match (true) {
                $day->date->equalTo($today) => 'today',
                $day->date->equalTo($today->addDay()) => 'tomorrow',
                default => $day->date->format('D, M j'),
            };

            return ['open' => false, 'label' => "Closed now. Opens {$when} at {$this->clock($day->opensAt)}"];
        }

        return ['open' => false, 'label' => 'Closed now'];
    }

    private function clock(?string $time): string
    {
        $at = CarbonImmutable::parse($time ?? '00:00');

        return $at->format($at->minute === 0 ? 'g A' : 'g:i A');
    }
}
