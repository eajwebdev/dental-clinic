<?php

namespace App\Data;

final readonly class NewBooking
{
    public function __construct(
        public string $date,
        public string $time,
        public string $patientName,
        public string $patientPhone,
        public ?string $patientEmail = null,
        public ?int $serviceId = null,
        public ?int $doctorId = null,
        public bool $isNewPatient = true,
        public ?string $notes = null,
        public ?string $adminNotes = null,
        public bool $consented = false,
    ) {}
}
