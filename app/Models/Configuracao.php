<?php

namespace App\Models;

use App\Domain\Custos\PoliticaCusto;
use App\Models\Concerns\RegistraAtividade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

/**
 * Configurações globais (chave/valor). Percentuais gravados como fração ("0.30" = 30%).
 */
#[Table('configuracoes')]
#[Fillable(['chave', 'valor'])]
class Configuracao extends Model
{
    use RegistraAtividade;

    public const POLITICA_CUSTO = 'politica_custo';

    public const TAXAS_VENDA_PERCENTUAL = 'taxas_venda_percentual';

    public const CMV_ALVO_PADRAO = 'cmv_alvo_padrao';

    // Índices e metas (fase 5)
    public const DATA_ABERTURA = 'data_abertura';

    /** JSON: dias da semana abertos (0 = domingo … 6 = sábado). */
    public const DIAS_FUNCIONAMENTO = 'dias_funcionamento';

    /** JSON: peso de cada dia da semana na meta diária. */
    public const PESOS_DIA = 'pesos_dia';

    public const LUCRO_DESEJADO_MENSAL = 'lucro_desejado_mensal';

    public const PERDAS_PERCENTUAL = 'perdas_percentual';

    public const OUTROS_VARIAVEIS_PERCENTUAL = 'outros_variaveis_percentual';

    /** CMV usado nos índices enquanto não há período de venda escolhido. */
    public const CMV_PADRAO = 'cmv_padrao';

    /** Período de venda cujo CMV geral alimenta os índices (vazio = usa o CMV padrão). */
    public const CMV_PERIODO_VENDA_ID = 'cmv_periodo_venda_id';

    public const TICKET_MEDIO_ESTIMADO = 'ticket_medio_estimado';

    public const INVESTIMENTO_INICIAL = 'investimento_inicial';

    /** Margem de segurança da sugestão de produção (fração). */
    public const MARGEM_SEGURANCA_PRODUCAO = 'margem_seguranca_producao';

    /** Alerta quando a compra de um insumo sai mais cara que a anterior acima deste limite (fração; 0 desliga). */
    public const ALERTA_ALTA_INSUMO = 'alerta_alta_insumo';

    // PDV (fase 19): desligado, o sistema fica como antes
    public const PDV_ATIVO = 'pdv_ativo';

    /** Meio de pagamento que é o dinheiro da gaveta (troco e conferência do caixa). */
    public const PDV_MEIO_DINHEIRO_ID = 'pdv_meio_dinheiro_id';

    /** Desconto máximo que o colaborador dá numa venda (fração do bruto; cortesia incluída). */
    public const PDV_DESCONTO_MAX_COLABORADOR = 'pdv_desconto_max_colaborador';

    /** Custo previsto da equipe (fase 21d) nos custos fixos das metas: "1" liga. */
    public const EQUIPE_NAS_METAS = 'equipe_nas_metas';

    /** Quantos dias antes da validade o item aparece nos avisos (fase 20). */
    public const VALIDADE_DIAS_AVISO = 'validade_dias_aviso';

    /** Visual do sistema (Gestão e PDV): uma das chaves de TEMAS. */
    public const TEMA = 'tema';

    public const TEMA_NEO_BRUTALISTA = 'neo_brutalista';

    public const TEMA_BAUHAUS = 'bauhaus';

    public const TEMA_CLEAN = 'clean';

    public const TEMAS = [
        self::TEMA_NEO_BRUTALISTA => 'Neo brutalista (cores da marca, sombras duras)',
        self::TEMA_BAUHAUS => 'Bauhaus (formas geométricas, cores primárias, sem sombras)',
        self::TEMA_CLEAN => 'Clean (estilo iOS: cantos arredondados, sombras suaves, vidro fosco)',
    ];

    public const PADROES = [
        self::POLITICA_CUSTO => 'ultima_compra',
        self::TAXAS_VENDA_PERCENTUAL => '0',
        self::CMV_ALVO_PADRAO => '0.30',
        self::DATA_ABERTURA => null,
        self::DIAS_FUNCIONAMENTO => '[2,3,4,5,6,0]',
        self::PESOS_DIA => '{"0":"1","1":"1","2":"1","3":"1","4":"1","5":"1","6":"1"}',
        self::LUCRO_DESEJADO_MENSAL => '0',
        self::PERDAS_PERCENTUAL => '0.03',
        self::OUTROS_VARIAVEIS_PERCENTUAL => '0',
        self::CMV_PADRAO => '0.30',
        self::CMV_PERIODO_VENDA_ID => null,
        self::TICKET_MEDIO_ESTIMADO => null,
        self::INVESTIMENTO_INICIAL => '0',
        self::MARGEM_SEGURANCA_PRODUCAO => '0.10',
        self::ALERTA_ALTA_INSUMO => '0.10',
        self::PDV_ATIVO => '0',
        self::PDV_MEIO_DINHEIRO_ID => null,
        self::PDV_DESCONTO_MAX_COLABORADOR => '0.10',
        self::TEMA => self::TEMA_NEO_BRUTALISTA,
        self::VALIDADE_DIAS_AVISO => '3',
        self::EQUIPE_NAS_METAS => '0',
    ];

    public static function valor(string $chave): ?string
    {
        return static::query()->where('chave', $chave)->value('valor') ?? self::PADROES[$chave] ?? null;
    }

    public static function definir(string $chave, ?string $valor): void
    {
        static::query()->updateOrCreate(['chave' => $chave], ['valor' => $valor]);
    }

    public static function json(string $chave): array
    {
        return json_decode(self::valor($chave) ?? '[]', true) ?: [];
    }

    public static function equipeNasMetas(): bool
    {
        return self::valor(self::EQUIPE_NAS_METAS) === '1';
    }

    public static function pdvAtivo(): bool
    {
        return self::valor(self::PDV_ATIVO) === '1';
    }

    /** Tema em uso; valor desconhecido (ou sem a tabela ainda) volta ao padrão. */
    public static function tema(): string
    {
        try {
            $tema = self::valor(self::TEMA);
        } catch (QueryException) {
            return self::TEMA_NEO_BRUTALISTA;
        }

        return array_key_exists((string) $tema, self::TEMAS) ? $tema : self::TEMA_NEO_BRUTALISTA;
    }

    public static function politicaCusto(): PoliticaCusto
    {
        return PoliticaCusto::from(self::valor(self::POLITICA_CUSTO));
    }
}
