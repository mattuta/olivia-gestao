<?php

namespace App\Filament\Support;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Filament\Forms\Components\TextInput;

/**
 * Campo digitado em % (1,5) e gravado como fração (0.0150).
 */
final class CampoPercentual
{
    public static function make(string $nome): TextInput
    {
        return TextInput::make($nome)
            ->numeric()
            ->suffix('%')
            ->formatStateUsing(fn ($state) => self::paraPercentual($state))
            ->dehydrateStateUsing(fn ($state) => self::paraFracao($state));
    }

    /** "0.0150" → "1.5" */
    public static function paraPercentual(mixed $fracao): ?string
    {
        return blank($fracao) ? null : (string) BigDecimal::of((string) $fracao)->multipliedBy(100)->strippedOfTrailingZeros();
    }

    /** "1.5" → "0.0150" */
    public static function paraFracao(mixed $percentual): ?string
    {
        return blank($percentual) ? null : (string) BigDecimal::of((string) $percentual)->dividedBy(100, 4, RoundingMode::HalfUp);
    }
}
