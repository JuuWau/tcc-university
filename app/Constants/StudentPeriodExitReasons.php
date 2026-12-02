<?php

namespace App\Constants;

final class StudentPeriodExitReasons
{
    public const PROGRESSION = 'progression';

    public const REGISTRATION_CORRECTION = 'registration_correction';

    public const REALLOCATION = 'reallocation';

    public const LABELS = [
        self::PROGRESSION => 'Progressão de período',
        self::REGISTRATION_CORRECTION => 'Correção de cadastro',
        self::REALLOCATION => 'Remanejamento',
    ];

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(
            fn (string $value, string $label) => ['value' => $value, 'label' => $label],
            array_keys(self::LABELS),
            array_values(self::LABELS),
        );
    }
}
