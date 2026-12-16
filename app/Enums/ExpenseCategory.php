<?php

namespace App\Enums;

enum ExpenseCategory: string
{
    case Supplies = 'supplies';
    case Laboratory = 'laboratory';
    case Equipment = 'equipment';
    case Salaries = 'salaries';
    case Rent = 'rent';
    case Utilities = 'utilities';
    case Maintenance = 'maintenance';
    case Marketing = 'marketing';
    case TaxesPermits = 'taxes_permits';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Supplies => 'Dental supplies',
            self::Laboratory => 'Laboratory fees',
            self::Equipment => 'Equipment',
            self::Salaries => 'Salaries and wages',
            self::Rent => 'Rent',
            self::Utilities => 'Electricity, water and internet',
            self::Maintenance => 'Repairs and maintenance',
            self::Marketing => 'Marketing',
            self::TaxesPermits => 'Taxes and permits',
            self::Other => 'Other',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $category) => ['value' => $category->value, 'label' => $category->label()], self::cases());
    }
}
