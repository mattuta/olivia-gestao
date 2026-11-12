<?php

namespace App\Domain\Custos;

/**
 * Unidades aceitas nas fichas e embalagens. Toda conta é feita na unidade base (g, ml, un).
 */
enum Unidade: string
{
    case G = 'g';
    case Kg = 'kg';
    case Ml = 'ml';
    case L = 'l';
    case Un = 'un';

    public function base(): self
    {
        return match ($this) {
            self::G, self::Kg => self::G,
            self::Ml, self::L => self::Ml,
            self::Un => self::Un,
        };
    }

    public function fator(): int
    {
        return match ($this) {
            self::Kg, self::L => 1000,
            default => 1,
        };
    }

    public function ehBase(): bool
    {
        return $this->base() === $this;
    }

    /** @return list<self> */
    public static function bases(): array
    {
        return [self::G, self::Ml, self::Un];
    }

    /** @return list<self> */
    public static function compativeisCom(self $base): array
    {
        return array_values(array_filter(self::cases(), fn (self $unidade) => $unidade->base() === $base->base()));
    }
}
