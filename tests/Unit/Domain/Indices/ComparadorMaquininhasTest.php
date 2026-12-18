<?php

use App\Domain\Indices\ComparadorMaquininhas;
use App\Domain\Indices\DadosMaquininha;
use App\Domain\Indices\ModalidadePagamento;

function maquininhasDoCaso(): array
{
    return [
        new DadosMaquininha(1, 'Atual', ['debito' => '0.0199', 'credito' => '0.0498', 'parcelado' => '0.0699', 'pix' => '0.0099'], atual: true),
        new DadosMaquininha(2, 'Com mensalidade', ['debito' => '0.0099', 'credito' => '0.0249', 'parcelado' => '0.0399', 'pix' => '0.005'], mensalidade: '69.90'),
        new DadosMaquininha(3, 'Sem mensalidade', ['debito' => '0.0137', 'credito' => '0.0315', 'parcelado' => '0.0499', 'pix' => '0'], precoMaquina: '238.80', mesesDiluir: 12),
    ];
}

it('compara o custo do mês de cada maquininha (caso 23.1)', function () {
    $resultado = ComparadorMaquininhas::comparar(maquininhasDoCaso(), ['debito' => '6000', 'credito' => '3000', 'pix' => '1000', 'fora' => '5000']);

    expect(array_map(fn ($r) => $r->maquininha->nome, $resultado))->toBe(['Sem mensalidade', 'Com mensalidade', 'Atual']);

    [$sem, $com, $atual] = $resultado;

    // 6000 × 1,37% + 3000 × 3,15% + 1000 × 0% = 176,70; máquina 238,80 ÷ 12 = 19,90
    expect((string) $sem->custoTaxas)->toBe('176.700000')
        ->and((string) $sem->custoFixo)->toBe('19.900000')
        ->and((string) $sem->custoMes)->toBe('196.600000')
        ->and((string) $sem->taxaEfetiva)->toBe('0.0196600000')
        ->and((string) $sem->diferencaAtual)->toBe('-82.100000')
        ->and($sem->virada)->toBeNull();

    // 59,40 + 74,70 + 5,00 = 139,10 + 69,90 = 209,00; compensa acima de 50 ÷ (1,767% − 1,391%) = 13.297,87
    expect((string) $com->custoMes)->toBe('209.000000')
        ->and((string) $com->diferencaAtual)->toBe('-69.700000')
        ->and((string) $com->virada)->toBe('13297.87')
        ->and($com->compensaAcima)->toBeTrue();

    // 119,40 + 149,40 + 9,90 = 278,70; sem custo fixo → mais barata só abaixo de 19,90 ÷ 1,02% = 1.950,98
    expect((string) $atual->custoMes)->toBe('278.700000')
        ->and((string) $atual->diferencaAtual)->toBe('0.000000')
        ->and((string) $atual->virada)->toBe('1950.98')
        ->and($atual->compensaAcima)->toBeFalse();
});

it('sem volume não há taxa efetiva nem virada; sem atual não há diferença', function () {
    $maquininhas = array_map(fn (DadosMaquininha $m) => new DadosMaquininha($m->id, $m->nome, $m->taxas, $m->mensalidade, $m->precoMaquina, $m->mesesDiluir), maquininhasDoCaso());
    $resultado = ComparadorMaquininhas::comparar($maquininhas, []);

    expect($resultado[0]->maquininha->nome)->toBe('Atual')
        ->and($resultado[0]->taxaEfetiva)->toBeNull()
        ->and($resultado[1]->virada)->toBeNull()
        ->and($resultado[1]->diferencaAtual)->toBeNull();
});

it('recusa volume negativo e preço da máquina sem meses', function () {
    expect(fn () => ComparadorMaquininhas::comparar(maquininhasDoCaso(), ['debito' => '-1']))->toThrow(InvalidArgumentException::class)
        ->and(fn () => ComparadorMaquininhas::custoFixo(new DadosMaquininha(9, 'X', [], precoMaquina: '100')))->toThrow(InvalidArgumentException::class);
});

it('adivinha a modalidade pelo nome do meio', function () {
    expect(ModalidadePagamento::pelaNome('Cartão de Débito'))->toBe(ModalidadePagamento::Debito)
        ->and(ModalidadePagamento::pelaNome('Crédito parcelado'))->toBe(ModalidadePagamento::Parcelado)
        ->and(ModalidadePagamento::pelaNome('Crédito'))->toBe(ModalidadePagamento::Credito)
        ->and(ModalidadePagamento::pelaNome('PIX'))->toBe(ModalidadePagamento::Pix)
        ->and(ModalidadePagamento::pelaNome('Dinheiro'))->toBe(ModalidadePagamento::Fora);
});
