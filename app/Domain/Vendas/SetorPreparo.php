<?php

namespace App\Domain\Vendas;

/** Onde o produto é preparado: cada setor recebe a sua comanda ao lançar o pedido. */
enum SetorPreparo: string
{
    case Cozinha = 'cozinha';

    case Barista = 'barista';

    /** Sai pronto (ex.: água fechada): não vai para comanda nenhuma. */
    case Nenhum = 'nenhum';

    public function rotulo(): string
    {
        return match ($this) {
            self::Cozinha => 'Cozinha',
            self::Barista => 'Barista',
            self::Nenhum => 'Nenhum (sai pronto)',
        };
    }

    /** @return array<string, string> */
    public static function opcoes(): array
    {
        return array_column(array_map(fn (self $setor) => ['v' => $setor->value, 'r' => $setor->rotulo()], self::cases()), 'r', 'v');
    }
}
