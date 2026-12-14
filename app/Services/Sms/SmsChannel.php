<?php

namespace App\Services\Sms;

/** Add a provider such as Semaphore by implementing this and listing it in config/clinic.php. */
interface SmsChannel
{
    public function send(string $phone, string $message): void;
}
