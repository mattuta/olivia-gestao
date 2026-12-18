<?php

namespace App\Services;

use App\Domain\Vendas\StatusVenda;
use App\Domain\Vendas\VendaInvalida;
use App\Models\Caixa;
use App\Models\CaixaMovimento;
use App\Models\Configuracao;
use App\Models\MeioPagamento;
use App\Support\Formato;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;

/**
 * Ponte do caixa do PDV com o banco: abrir, sangria/suprimento e fechar com o dinheiro contado.
 * Um caixa aberto por vez; as contas ficam em `App\Domain\Vendas\ConferenciaCaixa`.
 */
class CaixaService
{
    public function abrir(string $fundoTroco, ?string $observacoes = null): Caixa
    {
        if (BigDecimal::of($fundoTroco)->isNegative()) {
            throw VendaInvalida::valorCaixaNegativo();
        }

        if (! MeioPagamento::query()->whereKey(Configuracao::valor(Configuracao::PDV_MEIO_DINHEIRO_ID))->exists()) {
            throw VendaInvalida::semMeioDinheiro();
        }

        return DB::transaction(function () use ($fundoTroco, $observacoes) {
            if (Caixa::query()->whereNull('fechado_em')->lockForUpdate()->exists()) {
                throw VendaInvalida::caixaJaAberto();
            }

            return Caixa::create([
                'aberto_em' => now(),
                'user_abertura_id' => auth()->id(),
                'fundo_troco' => $fundoTroco,
                'observacoes' => $observacoes,
            ]);
        });
    }

    public function movimentar(Caixa $caixa, string $tipo, string $valor, ?string $motivo = null): CaixaMovimento
    {
        if (! $caixa->estaAberto()) {
            throw VendaInvalida::caixaFechado();
        }

        if (! array_key_exists($tipo, CaixaMovimento::TIPOS) || ! BigDecimal::of($valor)->isPositive()) {
            throw VendaInvalida::movimentoInvalido();
        }

        return $caixa->movimentos()->create([
            'tipo' => $tipo,
            'valor' => $valor,
            'motivo' => $motivo,
            'user_id' => auth()->id(),
        ]);
    }

    public function fechar(Caixa $caixa, string $dinheiroContado, ?string $observacoes = null): Caixa
    {
        if (! $caixa->estaAberto()) {
            throw VendaInvalida::caixaFechado();
        }

        if (BigDecimal::of($dinheiroContado)->isNegative()) {
            throw VendaInvalida::valorCaixaNegativo();
        }

        if ($caixa->vendas()->where('status', StatusVenda::Aberta)->exists()) {
            throw VendaInvalida::vendaEmAberto();
        }

        $caixa->update([
            'fechado_em' => now(),
            'user_fechamento_id' => auth()->id(),
            'dinheiro_contado' => $dinheiroContado,
            'observacoes' => $observacoes ?? $caixa->observacoes,
        ]);

        return $caixa;
    }

    /**
     * Corrige o dinheiro contado de um caixa já fechado (só o dono, com justificativa).
     * Muda só a conferência da gaveta; vendas e fechamento do dia ficam como estão.
     * A justificativa vai para as observações do caixa, e a mudança fica no registro de ações.
     */
    public function corrigirContagem(Caixa $caixa, string $dinheiroContado, string $justificativa): Caixa
    {
        if (! auth()->user()?->ehDono()) {
            throw VendaInvalida::correcaoSoDono();
        }

        if ($caixa->estaAberto()) {
            throw VendaInvalida::correcaoCaixaAberto();
        }

        if (blank($justificativa)) {
            throw VendaInvalida::correcaoSemJustificativa();
        }

        if (BigDecimal::of($dinheiroContado)->isNegative()) {
            throw VendaInvalida::valorCaixaNegativo();
        }

        $nota = sprintf(
            'Contagem corrigida de %s para %s em %s por %s: %s',
            Formato::moeda($caixa->dinheiro_contado),
            Formato::moeda($dinheiroContado),
            now()->format('d/m/Y H:i'),
            auth()->user()->name,
            trim($justificativa),
        );

        $caixa->update([
            'dinheiro_contado' => (string) BigDecimal::of($dinheiroContado)->toScale(2, RoundingMode::HalfUp),
            'observacoes' => filled($caixa->observacoes) ? $caixa->observacoes."\n".$nota : $nota,
        ]);

        return $caixa;
    }

    /** Fundo sugerido ao abrir: o mesmo do último caixa. */
    public function fundoSugerido(): string
    {
        return (string) (Caixa::query()->latest('aberto_em')->value('fundo_troco') ?? '0.00');
    }
}
