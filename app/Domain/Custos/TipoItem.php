<?php

namespace App\Domain\Custos;

/**
 * O que uma linha de ficha usa. O valor é também o alias do morph map (componentes.item_type).
 */
enum TipoItem: string
{
    case Insumo = 'insumo';
    case Preparacao = 'preparacao';
}
