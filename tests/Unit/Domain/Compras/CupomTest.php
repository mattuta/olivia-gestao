<?php

use App\Domain\Compras\CalculadoraCupom;
use App\Domain\Compras\ChaveAcesso;
use App\Domain\Compras\CupomInvalido;
use App\Domain\Compras\LeitorCupomNfce;
use App\Domain\Compras\SugestorInsumoCupom;

const CHAVE_TESTE = '53261112345678000195650010000012341123456782';

function cupomPadrao(): string
{
    return file_get_contents(dirname(__DIR__, 3).'/fixtures/cupons/nfce-padrao.html');
}

it('lê a chave do link do QR code e valida o dígito verificador', function () {
    $chave = ChaveAcesso::doLink('http://www.fazenda.df.gov.br/nfce/qrcode?p='.CHAVE_TESTE.'|2|1|1|ABCDEF0123');

    expect($chave->valor)->toBe(CHAVE_TESTE)
        ->and($chave->cnpj())->toBe('12345678000195')
        ->and($chave->modelo())->toBe('65')
        ->and($chave->serie())->toBe(1)
        ->and($chave->numero())->toBe(1234);
});

it('recusa link sem chave ou com dígito errado', function (string $link) {
    ChaveAcesso::doLink($link);
})->with([
    'sem chave' => 'https://www.fazenda.df.gov.br/nfce/qrcode',
    'dígito errado' => 'http://x/qrcode?p='.substr(CHAVE_TESTE, 0, 43).'9|2|1|1|AB',
])->throws(CupomInvalido::class);

it('lê itens, emitente, emissão e total da página da NFC-e', function () {
    $cupom = LeitorCupomNfce::ler(cupomPadrao());

    expect($cupom->chave->valor)->toBe(CHAVE_TESTE)
        ->and($cupom->emitente)->toBe('ATACADÃO DO CERRADO LTDA')
        ->and($cupom->emissao->format('Y-m-d'))->toBe('2026-11-12')
        ->and($cupom->valorAPagar)->toBe('580.00')
        ->and($cupom->itens)->toHaveCount(3);

    [$cafe, $acucar, $queijo] = $cupom->itens;

    expect($cafe->descricao)->toBe('CAFE ESTRADA REAL 500G')
        ->and($cafe->codigo)->toBe('7891234000011')
        ->and($cafe->quantidade)->toBe('3')
        ->and($cafe->unidade)->toBe('UN')
        ->and($cafe->valorUnitario)->toBe('21.99')
        ->and($cafe->valorTotal)->toBe('65.97')
        ->and($acucar->unidade)->toBe('CX')
        ->and($queijo->quantidade)->toBe('0.456')
        ->and($queijo->valorUnitario)->toBe('1050.00');
});

it('lê o cupom real da SEFAZ-DF salvo (HTML) e colado (Ctrl+A, Ctrl+C)', function (string $arquivo) {
    $cupom = LeitorCupomNfce::ler(file_get_contents(dirname(__DIR__, 3).'/fixtures/cupons/'.$arquivo));

    expect($cupom->chave->valor)->toBe('53261109003710000140650070010304391351835469')
        ->and($cupom->chave->uf())->toBe('53')
        ->and($cupom->emitente)->toBe('RR COMERCIO DE EMBALAGENS EIRELI')
        ->and($cupom->emissao->format('Y-m-d'))->toBe('2026-11-17')
        ->and($cupom->valorAPagar)->toBe('80.69')
        ->and(array_map(fn ($item) => [$item->descricao, $item->codigo, $item->quantidade, $item->unidade, $item->valorTotal], $cupom->itens))
        ->toBe([
            ['EMULSAO SABORIZANTE DE PANETONE 18ML MAGO', '333288', '1', 'UN', '8.99'],
            ['ESPETOS DE BAMBU 30 CM PC 50 UN MBLIFE', '225692', '1', 'PCT', '3.90'],
            ['HARALD COBERTURA CHIPSHOW CHOC AO LEITE TOP 1,01 KG COD104024', '173295', '1', 'PCT', '38.90'],
            ['FORMA P/PANETONE 250 GR PCT 100 UN', '332849', '1', 'PCT', '28.90'],
        ]);
})->with(['cupom-df.html', 'cupom-df-colado.txt']);

it('aceita o link do QR code, o da consulta do DF ou só a chave', function (string $link) {
    expect(ChaveAcesso::doLink($link)->valor)->toBe('53261109003710000140650070010304391351835469');
})->with([
    'https://ww1.receita.fazenda.df.gov.br/DecVisualizador/Nfce/Captcha?Chave=53261109003710000140650070010304391351835469',
    '53261109003710000140650070010304391351835469',
    '5326 1109 0037 1000 0140 6500 7001 0304 3913 5183 5469',
]);

it('recusa página colada de outro cupom', function () {
    LeitorCupomNfce::ler(cupomPadrao(), ChaveAcesso::de('53261109003710000140650070010304391351835469'));
})->throws(CupomInvalido::class, 'outro cupom');

it('acusa quando o colado é a página do captcha ou de erro', function (string $pagina) {
    LeitorCupomNfce::ler($pagina);
})->with([
    '<html><body><h1>Chave não encontrada!</h1><p>201 - Dígito verificador inválido.</p></body></html>',
    "Consulta de NFC-e por QRCode\nCaptcha\nContinuar consulta de NFC-e",
])->throws(CupomInvalido::class, 'não é a página do cupom');

it('rateia o desconto da nota pelos itens e acerta os centavos no maior', function () {
    $rateio = CalculadoraCupom::ratear(['65.97', '39.60', '478.80'], '580.00');

    // 65,97 × 580 ÷ 584,37 = 65,4767… → 65,48; 39,60 → 39,30; 478,80 → 475,2196… → 475,22; soma 580,00
    expect($rateio)->toBe(['65.48', '39.30', '475.22']);
});

it('rateio sem desconto mantém os valores', function () {
    expect(CalculadoraCupom::ratear(['10.00', '5.50'], '15.50'))->toBe(['10.00', '5.50'])
        ->and(CalculadoraCupom::ratear(['0', '0'], '0'))->toBe(['0.00', '0.00']);
});

it('rateio joga a sobra de centavos no item de maior valor', function () {
    // 3 itens de 1,00 com 1,00 de desconto: 0,67 cada = 2,01 → maior (o primeiro) fica 0,66
    expect(CalculadoraCupom::ratear(['1.00', '1.00', '1.00'], '2.00'))->toBe(['0.66', '0.67', '0.67']);
});

it('converte quantidade do cupom em embalagens pelo fator aprendido', function () {
    // cupom diz "1 FD" e a embalagem cadastrada é Pacote: 1 fardo = 10 pacotes
    expect(CalculadoraCupom::fator('10', '1'))->toBe('10.000000')
        ->and(CalculadoraCupom::qtdEmbalagens('2', '10.000000'))->toBe('20.000')
        // cupom em KG e embalagem "1 kg"
        ->and(CalculadoraCupom::qtdEmbalagens('0.456', '1'))->toBe('0.456')
        // fator que não fecha: 1 un do cupom = 1/3 de embalagem
        ->and(CalculadoraCupom::fator('1', '3'))->toBe('0.333333');
});

it('sugere o cadastro do insumo novo pela descrição e unidade do cupom', function (string $descricao, string $unidade, array $esperado) {
    $sugestao = SugestorInsumoCupom::sugerir($descricao, $unidade);

    expect([$sugestao->unidadeBase->value, $sugestao->embalagem, $sugestao->quantidade, $sugestao->unidade->value])->toBe($esperado);
})->with([
    'embalagem no nome' => ['FORMA P/PANETONE 250 GR PCT 100 UN', 'PCT', ['un', 'Pacote', '100', 'un']],
    'PC no nome' => ['ESPETOS DE BAMBU 30 CM PC 50 UN MBLIFE', 'PCT', ['un', 'Pacote', '50', 'un']],
    'medida no nome' => ['HARALD COBERTURA CHIPSHOW CHOC AO LEITE TOP 1,01 KG COD104024', 'PCT', ['g', 'Pacote', '1.01', 'kg']],
    'medida colada' => ['EMULSAO SABORIZANTE DE PANETONE 18ML MAGO', 'UN', ['ml', 'Unidade', '18', 'ml']],
    'a granel' => ['QUEIJO MUSSARELA KG', 'KG', ['g', 'Quilo', '1', 'kg']],
    'sem medida' => ['TAMPA COPO 200', 'CX', ['un', 'Caixa', '1', 'un']],
]);
