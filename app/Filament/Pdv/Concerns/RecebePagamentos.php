<?php

namespace App\Filament\Pdv\Concerns;

use App\Models\Configuracao;
use App\Models\MeioPagamento;
use Brick\Math\BigDecimal;

/**
 * Bloco de recebimento (balcão e mesa): tocar no meio preenche o que falta; dinheiro com recebido e troco.
 * Dividir pagamento abre todos os meios com o valor vazio, para digitar quanto vai em cada um.
 */
trait RecebePagamentos
{
    /** @var array<int, array{valor: string, recebido: string}> meio_pagamento_id => valores digitados */
    public array $pagamentos = [];

    /** Pagamento dividido: todos os meios abertos, valores digitados. */
    public bool $dividir = false;

    /** Liga/desliga o pagamento dividido (recomeça os valores). */
    public function alternarDividir(): void
    {
        $this->dividir = ! $this->dividir;
        $this->pagamentos = [];

        if ($this->dividir) {
            foreach (MeioPagamento::query()->where('ativo', true)->orderBy('nome')->pluck('id') as $meio) {
                $this->pagamentos[$meio] = ['valor' => '', 'recebido' => ''];
            }
        }
    }

    /** Quanto deve ser recebido agora (total da venda ou a parte da conta); null = nada a receber. */
    abstract protected function valorAReceber(): ?BigDecimal;

    /** Toca no meio: ele recebe o que falta pagar. */
    public function pagarCom(int $meio): void
    {
        $valor = $this->valorAReceber();

        if ($valor === null) {
            return;
        }

        $outros = BigDecimal::zero();

        foreach ($this->pagamentos as $id => $pagamento) {
            if ((int) $id !== $meio && is_numeric($pagamento['valor'] ?? null)) {
                $outros = $outros->plus($pagamento['valor']);
            }
        }

        $restante = $valor->minus($outros);
        $this->pagamentos[$meio] = [
            'valor' => $restante->isPositive() ? (string) $restante->toScale(2) : '',
            'recebido' => $this->pagamentos[$meio]['recebido'] ?? '',
        ];
    }

    public function tirarPagamento(int $meio): void
    {
        unset($this->pagamentos[$meio]);
    }

    protected function limparPagamentos(): void
    {
        $this->pagamentos = [];
        $this->dividir = false;
    }

    /** @return list<array{meio_pagamento_id: int, valor: string, valor_recebido: ?string}> */
    protected function pagamentosParaRegistro(): array
    {
        $lista = [];

        foreach ($this->pagamentos as $meio => $pagamento) {
            if (! is_numeric($pagamento['valor'] ?? null) || ! BigDecimal::of($pagamento['valor'])->isPositive()) {
                continue;
            }

            $lista[] = [
                'meio_pagamento_id' => (int) $meio,
                'valor' => (string) $pagamento['valor'],
                'valor_recebido' => is_numeric($pagamento['recebido'] ?? null) ? (string) $pagamento['recebido'] : null,
            ];
        }

        return $lista;
    }

    /** @return array<string, mixed> dados do bloco de pagamento para o template */
    protected function dadosDoRecebimento(?BigDecimal $aReceber): array
    {
        $meioDinheiro = (int) Configuracao::valor(Configuracao::PDV_MEIO_DINHEIRO_ID);
        $pago = BigDecimal::zero();
        $troco = BigDecimal::zero();

        foreach ($this->pagamentosParaRegistro() as $pagamento) {
            $pago = $pago->plus($pagamento['valor']);

            if ($pagamento['meio_pagamento_id'] === $meioDinheiro && $pagamento['valor_recebido'] !== null) {
                $troco = $troco->plus(BigDecimal::of($pagamento['valor_recebido'])->minus($pagamento['valor']));
            }
        }

        return [
            'meios' => MeioPagamento::query()->where('ativo', true)->orderBy('nome')->get(),
            'meioDinheiro' => $meioDinheiro,
            'falta' => ($aReceber ?? BigDecimal::zero())->minus($pago),
            'troco' => $troco,
        ];
    }
}
