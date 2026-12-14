<?php

namespace App\Services\Sms;

/** Sends nothing. Used until the clinic picks an SMS provider. */
class NullSms implements SmsChannel
{
    public function send(string $phone, string $message): void {}
}
