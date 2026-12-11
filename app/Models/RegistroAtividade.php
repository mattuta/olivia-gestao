<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Uma ação no sistema: quem, quando, o quê e em qual registro. Só inserção: não se edita nem exclui.
 * $alteracoes = [campo => [antes, depois]] (já como texto).
 */
#[Table('registros_atividade')]
#[Fillable(['user_id', 'acao', 'modelo', 'modelo_id', 'descricao', 'alteracoes', 'ip'])]
class RegistroAtividade extends Model
{
    public const UPDATED_AT = null;

    public const ACOES = [
        'criou' => 'Criou',
        'alterou' => 'Alterou',
        'excluiu' => 'Excluiu',
        'entrou' => 'Entrou',
        'saiu' => 'Saiu',
        'falha_login' => 'Login falhou',
        'acao' => 'Ação',
    ];

    /** Nome de cada model na tela ("Produto “Café coado 100 ml” …"). */
    public const MODELOS = [
        'Caixa' => 'Caixa (PDV)',
        'CaixaMovimento' => 'Sangria/suprimento',
        'CalendarioExcecao' => 'Feriado/exceção',
        'CategoriaInsumo' => 'Categoria de insumo',
        'Componente' => 'Componente de ficha',
        'Colaborador' => 'Colaborador',
        'ColaboradorLancamento' => 'Lançamento da equipe',
        'ColaboradorPagamento' => 'Pagamento da equipe',
        'ColaboradorRemuneracao' => 'Remuneração',
        'Compra' => 'Compra',
        'CompraItem' => 'Item de compra',
        'Configuracao' => 'Configuração',
        'ContaFixa' => 'Conta fixa',
        'CustoAdicional' => 'Custo adicional',
        'Embalagem' => 'Embalagem',
        'Equipamento' => 'Equipamento',
        'EscalaTurno' => 'Turno da escala',
        'FechamentoDiario' => 'Fechamento do dia',
        'FechamentoPagamento' => 'Pagamento do fechamento',
        'FechamentoVenda' => 'Venda do fechamento',
        'Fornecedor' => 'Fornecedor',
        'Insumo' => 'Insumo',
        'Inventario' => 'Inventário',
        'MeioPagamento' => 'Meio de pagamento',
        'Mesa' => 'Mesa (PDV)',
        'MovimentoEstoque' => 'Entrada/saída avulsa',
        'PagamentoConta' => 'Pagamento de conta',
        'PeriodoVenda' => 'Período de venda',
        'Preparacao' => 'Preparação',
        'ProducaoSobra' => 'Produção/sobra',
        'Produto' => 'Produto',
        'User' => 'Usuário',
        'Venda' => 'Venda (PDV)',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('O registro de ações não pode ser alterado.'));
        static::deleting(fn () => throw new LogicException('O registro de ações não pode ser excluído.'));
    }

    protected function casts(): array
    {
        return [
            'alteracoes' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Grava uma ação. Sem usuário logado (comando, agendador) fica como "Sistema".
     *
     * @param  array<string, array{0: ?string, 1: ?string}>|null  $alteracoes
     */
    public static function registrar(string $acao, string $descricao, ?Model $sujeito = null, ?array $alteracoes = null, ?int $userId = null): self
    {
        return static::query()->create([
            'user_id' => $userId ?? auth()->id(),
            'acao' => $acao,
            'modelo' => $sujeito ? class_basename($sujeito) : null,
            'modelo_id' => $sujeito?->getKey(),
            'descricao' => mb_substr($descricao, 0, 500),
            'alteracoes' => $alteracoes ?: null,
            'ip' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }

    public function rotuloAcao(): string
    {
        return self::ACOES[$this->acao] ?? $this->acao;
    }
}
