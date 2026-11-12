<?php

use App\Domain\Custos\SugestorEmbalagem;
use App\Domain\Custos\Unidade;

it('sugere embalagem lendo o nome do insumo', function (string $nome, string $embalagem, string $quantidade, Unidade $unidade) {
    $sugestao = SugestorEmbalagem::sugerir($nome);

    expect($sugestao)->not->toBeNull()
        ->and($sugestao->nome)->toBe($embalagem)
        ->and($sugestao->quantidade)->toBe($quantidade)
        ->and($sugestao->unidade)->toBe($unidade)
        ->and($sugestao->descricao())->toBe("{$embalagem} = {$quantidade} {$unidade->value}");
})->with([
    '1.13 açúcar' => ['Açúcar cristal branco sachê 5g 3 Corações CX 400 UN', 'Caixa', '400', Unidade::Un],
    'guardanapo' => ['Guardanapo 24x22 Scott PT 50 FL', 'Pacote', '50', Unidade::Un],
    'pacote kg' => ['Polvilho doce pacote 1kg', 'Pacote', '1', Unidade::Kg],
    'fardo' => ['Copo FD 1000 UN', 'Fardo', '1000', Unidade::Un],
    'pct com C/' => ['Palito PCT C/ 500 UN', 'Pacote', '500', Unidade::Un],
    'decimal com vírgula' => ['Leite CX 1,5 L', 'Caixa', '1.5', Unidade::L],
    'minúsculas' => ['café cx 12 un', 'Caixa', '12', Unidade::Un],
]);

it('não sugere quando o nome não descreve a embalagem', function (string $nome) {
    expect(SugestorEmbalagem::sugerir($nome))->toBeNull();
})->with([
    'Café Estrada Real',
    'Açúcar sachê 5g',
    'Copo de papel',
    'Cxa de som 12 un',
]);
