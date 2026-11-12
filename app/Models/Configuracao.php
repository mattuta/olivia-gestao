<?php

namespace App\Models;

use App\Domain\Custos\PoliticaCusto;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Configurações globais (chave/valor). Percentuais gravados como fração ("0.30" = 30%).
 */
#[Table('configuracoes')]
#[Fillable(['chave', 'valor'])]
class Configuracao extends Model
{
    public const POLITICA_CUSTO = 'politica_custo';

    public const TAXAS_VENDA_PERCENTUAL = 'taxas_venda_percentual';

    public const CMV_ALVO_PADRAO = 'cmv_alvo_padrao';

    public const PADROES = [
        self::POLITICA_CUSTO => 'ultima_compra',
        self::TAXAS_VENDA_PERCENTUAL => '0',
        self::CMV_ALVO_PADRAO => '0.30',
    ];

    public static function valor(string $chave): ?string
    {
        return static::query()->where('chave', $chave)->value('valor') ?? self::PADROES[$chave] ?? null;
    }

    public static function definir(string $chave, ?string $valor): void
    {
        static::query()->updateOrCreate(['chave' => $chave], ['valor' => $valor]);
    }

    public static function politicaCusto(): PoliticaCusto
    {
        return PoliticaCusto::from(self::valor(self::POLITICA_CUSTO));
    }
}
