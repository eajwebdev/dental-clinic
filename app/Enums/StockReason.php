<?php

namespace App\Enums;

enum StockReason: string
{
    case Received = 'received';
    case Used = 'used';
    case Expired = 'expired';
    case Adjusted = 'adjusted';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Received',
            self::Used => 'Used',
            self::Expired => 'Expired or damaged',
            self::Adjusted => 'Count corrected',
        };
    }

    /** Received adds, used and expired take away, a correction can go either way. */
    public function sign(): int
    {
        return match ($this) {
            self::Received => 1,
            self::Used, self::Expired => -1,
            self::Adjusted => 0,
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $reason) => ['value' => $reason->value, 'label' => $reason->label()], self::cases());
    }
}
