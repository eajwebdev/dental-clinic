<?php

namespace App\Enums;

/** The ways to pay that the clinic lists on its website. */
enum PaymentMethod: string
{
    case Cash = 'cash';
    case GCash = 'gcash';
    case Maya = 'maya';
    case Card = 'card';
    case QrPh = 'qr_ph';
    case BankTransfer = 'bank_transfer';
    case ApplePay = 'apple_pay';
    case GooglePay = 'google_pay';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::GCash => 'GCash',
            self::Maya => 'Maya',
            self::Card => 'Card',
            self::QrPh => 'QR Ph',
            self::BankTransfer => 'Bank transfer',
            self::ApplePay => 'Apple Pay',
            self::GooglePay => 'Google Pay',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $method) => ['value' => $method->value, 'label' => $method->label()], self::cases());
    }
}
