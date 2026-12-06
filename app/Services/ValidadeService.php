<?php

namespace App\Services;

use App\Domain\Estoque\AvisoValidade;
use App\Domain\Estoque\CalculadoraEstoque;
use App\Domain\Estoque\CalculadoraValidade;
use App\Domain\Estoque\DadosLote;
use App\Domain\Estoque\LoteValidade;
use App\Domain\Estoque\MotivoMovimento;
use App\Domain\Estoque\SituacaoValidade;
use App\Domain\Estoque\TipoEvento;
use App\Models\CompraItem;
use App\Models\Configuracao;
use App\Models\LoteProducao;
use App\Models\MovimentoEstoque;
use App\Models\Preparacao;
use App\Models\Produto;
use App\Support\Formato;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Validade (fase 20): o que ainda resta de cada compra com validade, os lotes feitos na casa, os avisos e o descarte.
 */
class ValidadeService
{
    public function __construct(private EstoqueService $estoque) {}

    public static function diasAviso(): int
    {
        return max(0, (int) Configuracao::valor(Configuracao::VALIDADE_DIAS_AVISO));
    }

    /**
     * Compras com saldo, da validade mais próxima para a mais distante.
     *
     * @return list<array{lote: LoteValidade, item: CompraItem}>
     */
    public function lotes(?string $hoje = null): array
    {
        $hoje ??= today()->toDateString();

        // só os insumos que têm alguma compra com validade em aberto
        $insumoIds = CompraItem::query()
            ->whereNotNull('validade')
            ->whereNull('validade_encerrada_em')
            ->distinct()
            ->pluck('insumo_id')
            ->all();

        if ($insumoIds === []) {
            return [];
        }

        $eventos = $this->estoque->eventos($insumoIds);
        $itens = CompraItem::query()
            ->with(['compra', 'insumo', 'embalagem'])
            ->whereIn('insumo_id', $insumoIds)
            ->get();
        $resultado = [];

        foreach ($itens->groupBy('insumo_id') as $insumoId => $doInsumo) {
            $saldo = CalculadoraEstoque::processar($eventos[$insumoId] ?? [], $hoje)->saldo;
            $lotes = $doInsumo->map(fn (CompraItem $item) => new DadosLote(
                id: $item->id,
                data: $item->compra->data->toDateString(),
                quantidade: (string) $item->quantidade_total_base,
                validade: $item->validade?->toDateString(),
                encerrado: $item->validade_encerrada_em !== null,
                ordem: $item->id,
            ))->all();

            foreach (CalculadoraValidade::lotes($saldo, $lotes, $hoje, self::diasAviso()) as $lote) {
                $resultado[] = ['lote' => $lote, 'item' => $doInsumo->firstWhere('id', $lote->id)];
            }
        }

        usort($resultado, fn (array $a, array $b) => [$a['lote']->validade, $a['item']->insumo->nome] <=> [$b['lote']->validade, $b['item']->insumo->nome]);

        return $resultado;
    }

    /**
     * Lotes feitos na casa ainda na lista (sem "Acabou" nem "Descartado"), pela validade.
     *
     * @return list<array{lote: LoteProducao, dias: int, situacao: SituacaoValidade}>
     */
    public function feitos(?string $hoje = null): array
    {
        $hoje ??= today()->toDateString();

        return LoteProducao::query()
            ->with('usuario')
            ->whereNull('encerrado_em')
            ->orderBy('validade')
            ->orderBy('nome')
            ->get()
            ->map(function (LoteProducao $lote) use ($hoje) {
                $dias = CalculadoraValidade::dias($hoje, $lote->validade->toDateString());

                return ['lote' => $lote, 'dias' => $dias, 'situacao' => CalculadoraValidade::situacao($dias, self::diasAviso())];
            })
            ->all();
    }

    /**
     * Só o que pede atenção (vencido, vence hoje ou dentro dos dias de aviso): compras e feitos na casa juntos.
     *
     * @return list<AvisoValidade>
     */
    public function avisos(?string $hoje = null): array
    {
        $avisos = [];

        foreach ($this->lotes($hoje) as ['lote' => $lote, 'item' => $item]) {
            if ($lote->situacao->avisa()) {
                $avisos[] = new AvisoValidade($item->insumo->nome, $lote->validade, $lote->dias, $lote->situacao, Formato::quantidade($lote->restante).' '.$item->insumo->unidade_base->value);
            }
        }

        foreach ($this->feitos($hoje) as ['lote' => $lote, 'dias' => $dias, 'situacao' => $situacao]) {
            if ($situacao->avisa()) {
                $avisos[] = new AvisoValidade($lote->nome, $lote->validade->toDateString(), $dias, $situacao, self::detalheFeito($lote));
            }
        }

        usort($avisos, fn (AvisoValidade $a, AvisoValidade $b) => [$a->validade, $a->nome] <=> [$b->validade, $b->nome]);

        return $avisos;
    }

    /** "Já acabou": sai dos avisos sem mexer no estoque. */
    public function encerrar(CompraItem $item): void
    {
        $item->forceFill(['validade_encerrada_em' => now()])->save();
    }

    /**
     * Descarta o que resta do lote: saída avulsa (perda) da quantidade restante e sai dos avisos.
     *
     * @return string quantidade descartada (unidade base)
     */
    public function descartar(CompraItem $item, ?string $hoje = null): string
    {
        $hoje ??= today()->toDateString();
        $linha = collect($this->lotes($hoje))->first(fn (array $linha) => $linha['item']->id === $item->id)
            ?? throw new LogicException('Este item não tem saldo para descartar.');
        $quantidade = (string) $linha['lote']->restante;

        DB::transaction(function () use ($item, $hoje, $quantidade) {
            MovimentoEstoque::create([
                'insumo_id' => $item->insumo_id,
                'data' => $hoje,
                'tipo' => TipoEvento::Saida,
                'quantidade' => $quantidade,
                'motivo' => MotivoMovimento::Perda,
                'observacoes' => 'Vencimento: compra nº '.$item->compra_id.', validade '.$item->validade->format('d/m/Y'),
            ]);

            $this->encerrar($item);
        });

        return $quantidade;
    }

    /**
     * Fichas ativas para registrar produção: "produto:ID" / "preparacao:ID" => nome (com o prazo, se houver).
     *
     * @return array<string, array<string, string>>
     */
    public static function opcoesProducao(): array
    {
        $rotulo = fn (Produto|Preparacao $ficha) => $ficha->nome.($ficha->validade_dias !== null ? " ({$ficha->validade_dias} dias)" : '');

        return [
            'Produtos' => Produto::query()->where('ativo', true)->orderBy('nome')->get()->mapWithKeys(fn (Produto $ficha) => ['produto:'.$ficha->id => $rotulo($ficha)])->all(),
            'Preparações' => Preparacao::query()->where('ativo', true)->orderBy('nome')->get()->mapWithKeys(fn (Preparacao $ficha) => ['preparacao:'.$ficha->id => $rotulo($ficha)])->all(),
        ];
    }

    /** Ficha pela chave "produto:ID" / "preparacao:ID". */
    public static function ficha(?string $chave): Produto|Preparacao|null
    {
        [$tipo, $id] = array_pad(explode(':', (string) $chave, 2), 2, null);

        return match ($tipo) {
            'produto' => Produto::find($id),
            'preparacao' => Preparacao::find($id),
            default => null,
        };
    }

    /** Validade sugerida: feito em + prazo da ficha (null sem prazo). */
    public static function validadePadrao(Produto|Preparacao|null $ficha, ?string $feitoEm): ?string
    {
        if ($ficha?->validade_dias === null || blank($feitoEm)) {
            return null;
        }

        return CarbonImmutable::parse($feitoEm)->addDays($ficha->validade_dias)->toDateString();
    }

    /** Unidade da quantidade: un no produto, a do rendimento na preparação. */
    public static function unidade(Produto|Preparacao $ficha): string
    {
        return $ficha instanceof Preparacao ? $ficha->rendimento_unidade->value : 'un';
    }

    /** "12 un · feito em 05/12" */
    public static function detalheFeito(LoteProducao $lote): string
    {
        $quantidade = $lote->quantidade !== null ? Formato::quantidade($lote->quantidade).' '.$lote->unidade.' · ' : '';

        return $quantidade.'feito em '.$lote->feito_em->format('d/m');
    }

    public function registrar(string $chave, ?string $quantidade, string $feitoEm, string $validade, ?string $observacao = null): LoteProducao
    {
        $ficha = self::ficha($chave) ?? throw new LogicException('Escolha o que foi feito.');

        if ($validade < $feitoEm) {
            throw new LogicException('A validade não pode ser antes do dia em que foi feito.');
        }

        return LoteProducao::create([
            'item_type' => $ficha->getMorphClass(),
            'item_id' => $ficha->id,
            'nome' => $ficha->nome,
            'quantidade' => blank($quantidade) ? null : $quantidade,
            'unidade' => blank($quantidade) ? null : self::unidade($ficha),
            'feito_em' => $feitoEm,
            'validade' => $validade,
            'observacao' => blank($observacao) ? null : $observacao,
            'user_id' => auth()->id(),
        ]);
    }

    /** "Acabou" ou "Descartado": sai da lista e dos avisos (a perda do produto continua na sobra do fechamento). */
    public function encerrarLote(LoteProducao $lote, bool $descartado = false): void
    {
        $lote->forceFill(['encerrado_em' => now(), 'descartado' => $descartado])->save();
    }
}
