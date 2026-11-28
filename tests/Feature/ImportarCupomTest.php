<?php

use App\Filament\Resources\Compras\Pages\ImportarCupom;
use App\Filament\Resources\Compras\Pages\ListCompras;
use App\Models\Compra;
use App\Models\CupomMapeamento;
use App\Models\Embalagem;
use App\Models\Fornecedor;
use App\Models\Insumo;
use App\Models\User;
use App\Services\ImportacaoCupomService;
use App\Support\Perfil;
use Database\Seeders\InsumosSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

const LINK_CUPOM = 'http://www.fazenda.df.gov.br/nfce/qrcode?p=53261112345678000195650010000012341123456782|2|1|1|ABCDEF';
const CHAVE_CUPOM = '53261112345678000195650010000012341123456782';

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->seed(InsumosSeeder::class);
    Repeater::fake();
});

function embalagemDe(string $insumo, string $nome): Embalagem
{
    return Insumo::query()->firstWhere('nome', $insumo)->embalagens()->where('nome', $nome)->firstOrFail();
}

function paginaCupom(string $arquivo = 'nfce-padrao.html'): string
{
    return file_get_contents(dirname(__DIR__).'/fixtures/cupons/'.$arquivo);
}

function lerCupomDeTeste()
{
    return Livewire::test(ImportarCupom::class)
        ->set('leitura.link', LINK_CUPOM)
        ->call('continuar')
        ->assertSet('etapa', 'pagina')
        ->set('pagina.conteudo', paginaCupom())
        ->call('lerCupom')
        ->assertSet('etapa', 'revisao');
}

it('mostra o botão de importar na lista de compras', function () {
    Livewire::test(ListCompras::class)->assertSee('Importar cupom (QR code)');
});

it('com o QR code de um cupom do DF, abre a consulta da SEFAZ pela chave', function () {
    Livewire::test(ImportarCupom::class)
        ->set('leitura.link', LINK_CUPOM)
        ->call('continuar')
        ->assertSet('chaveLink', CHAVE_CUPOM)
        ->assertSet('enderecoSefaz', ImportacaoCupomService::CONSULTA_DF.CHAVE_CUPOM)
        ->assertSee('Abrir cupom no site da SEFAZ');
});

it('lê o cupom colado e registra a compra com desconto rateado, aprendendo o de-para', function () {
    $cafe = embalagemDe('Café Estrada Real', 'Pacote');
    $caixa = embalagemDe('Açúcar cristal branco sachê 5g', 'Caixa');

    lerCupomDeTeste()
        ->assertSee('ATACADÃO DO CERRADO LTDA')
        ->assertSee('CAFE ESTRADA REAL 500G')
        ->assertSet('data.data', '2026-11-12')
        ->assertSet('data.itens.0.preco_total', '65.48')
        ->set('data.itens.0.insumo_id', $cafe->insumo_id)
        ->set('data.itens.0.embalagem_id', $cafe->id)
        ->set('data.itens.1.insumo_id', $caixa->insumo_id)
        ->set('data.itens.1.embalagem_id', $caixa->id)
        ->set('data.itens.2.importar', false)
        ->call('registrar')
        ->assertHasNoErrors()
        ->assertRedirect();

    $compra = Compra::query()->firstWhere('chave_acesso', CHAVE_CUPOM);

    expect($compra->data->toDateString())->toBe('2026-11-12')
        ->and($compra->fornecedor->cnpj)->toBe('12345678000195')
        ->and($compra->fornecedor->nome)->toBe('ATACADÃO DO CERRADO LTDA')
        ->and($compra->itens)->toHaveCount(2);

    // 65,48 ÷ 1500 g; 39,30 ÷ 800 un
    expect($compra->itens->firstWhere('embalagem_id', $cafe->id)->custo_unitario_base)->toBe('0.043653')
        ->and($compra->itens->firstWhere('embalagem_id', $caixa->id)->custo_unitario_base)->toBe('0.049125');

    expect(CupomMapeamento::query()->firstWhere('codigo', '9001')->ignorar)->toBeTrue()
        ->and(CupomMapeamento::query()->firstWhere('codigo', '445')->fator)->toBe('1.000000');
});

it('lê o cupom real do DF colado sem passar pelo link', function () {
    Livewire::test(ImportarCupom::class)
        ->call('irParaPagina')
        ->assertDontSee('Abrir cupom no site da SEFAZ')
        ->set('pagina.conteudo', paginaCupom('cupom-df-colado.txt'))
        ->call('lerCupom')
        ->assertSet('chave', '53261109003710000140650070010304391351835469')
        ->assertSet('data.data', '2026-11-17')
        ->assertSee('RR COMERCIO DE EMBALAGENS EIRELI')
        ->assertSee('FORMA P/PANETONE 250 GR PCT 100 UN');
});

it('no próximo cupom do fornecedor sugere a embalagem e a quantidade pelo fator', function () {
    $pacote = embalagemDe('Café Estrada Real', 'Pacote');
    CupomMapeamento::create(['cnpj' => '12345678000195', 'codigo' => '7891234000011', 'descricao' => 'CAFE', 'embalagem_id' => $pacote->id, 'fator' => '2']);
    CupomMapeamento::create(['cnpj' => '12345678000195', 'codigo' => '9001', 'descricao' => 'QUEIJO', 'ignorar' => true]);

    lerCupomDeTeste()
        ->assertSet('data.itens.0.insumo_id', $pacote->insumo_id)
        ->assertSet('data.itens.0.embalagem_id', $pacote->id)
        ->assertSet('data.itens.0.qtd_embalagens', '6.000')
        ->assertSet('data.itens.1.importar', true)
        ->assertSet('data.itens.1.insumo_id', null)
        ->assertSet('data.itens.2.importar', false);
});

it('exige insumo nos itens marcados para importar', function () {
    lerCupomDeTeste()
        ->call('registrar')
        ->assertHasErrors(['data.itens.0.insumo_id']);

    expect(Compra::query()->whereNotNull('chave_acesso')->exists())->toBeFalse();
});

it('não importa o mesmo cupom duas vezes', function () {
    Compra::create(['data' => '2026-11-12', 'chave_acesso' => CHAVE_CUPOM]);

    Livewire::test(ImportarCupom::class)
        ->set('leitura.link', LINK_CUPOM)
        ->call('continuar')
        ->assertNotified('Não deu para usar este QR code')
        ->assertSet('etapa', 'link');

    Livewire::test(ImportarCupom::class)
        ->call('irParaPagina')
        ->set('pagina.conteudo', paginaCupom())
        ->call('lerCupom')
        ->assertNotified('Não deu para ler o cupom')
        ->assertSet('etapa', 'pagina');
});

it('avisa quando a página colada é de outro cupom', function () {
    Livewire::test(ImportarCupom::class)
        ->set('leitura.link', LINK_CUPOM)
        ->call('continuar')
        ->set('pagina.conteudo', paginaCupom('cupom-df-colado.txt'))
        ->call('lerCupom')
        ->assertNotified('Não deu para ler o cupom')
        ->assertSet('etapa', 'pagina');
});

it('cadastra insumo novo a partir do item do cupom, com a embalagem sugerida', function () {
    $pagina = lerCupomDeTeste();

    $pagina->mountAction(TestAction::make('createOption')->schemaComponent('itens.2.insumo_id', schema: 'form'))
        ->assertSchemaStateSet([
            'nome' => 'QUEIJO MUSSARELA KG',
            'unidade_base' => 'g',
            'embalagem_nome' => 'Quilo',
            'quantidade_contida' => '1',
            'unidade_contida' => 'kg',
        ], 'mountedActionSchema0')
        ->fillForm(['embalagem_marca' => 'Tirolez'])
        ->callMountedAction()
        ->assertHasNoErrors();

    $queijo = Insumo::query()->firstWhere('nome', 'QUEIJO MUSSARELA KG');
    $quilo = $queijo->embalagens()->sole();

    expect($queijo->categoria->nome)->toBe('Ingrediente')
        ->and($quilo->conteudo_base)->toBe('1000.000')
        ->and($quilo->padrao_compra)->toBeTrue()
        ->and($quilo->marca)->toBe('Tirolez');

    $pagina->assertSet('data.itens.2.insumo_id', $queijo->id)
        ->assertSet('data.itens.2.embalagem_id', $quilo->id)
        ->set('data.itens.0.importar', false)
        ->set('data.itens.1.importar', false)
        ->call('registrar')
        ->assertHasNoErrors();

    // 0,456 kg por 475,22 (com o desconto rateado) = R$ 1,042149/g
    expect($queijo->refresh()->custo_unitario_atual)->toBe('1.042149');
});

it('recusa embalagem que não combina com a unidade base do insumo novo', function () {
    lerCupomDeTeste()
        ->callAction(TestAction::make('createOption')->schemaComponent('itens.2.insumo_id', schema: 'form'), data: [
            'unidade_base' => 'un',
            'unidade_contida' => 'kg',
        ])
        ->assertHasActionErrors(['unidade_contida']);

    expect(Insumo::query()->where('nome', 'QUEIJO MUSSARELA KG')->exists())->toBeFalse();
});

it('colaborador não vê o cadastro de insumo novo', function () {
    $this->actingAs(User::factory()->create(['perfil' => Perfil::Colaborador]));

    lerCupomDeTeste()
        ->assertActionHidden(TestAction::make('createOption')->schemaComponent('itens.2.insumo_id', schema: 'form'));
});

it('usa o fornecedor já cadastrado com o mesmo nome e grava o CNPJ', function () {
    $fornecedor = Fornecedor::create(['nome' => 'ATACADÃO DO CERRADO LTDA']);
    $pacote = embalagemDe('Café Estrada Real', 'Pacote');

    lerCupomDeTeste()
        ->set('data.itens.0.insumo_id', $pacote->insumo_id)
        ->set('data.itens.0.embalagem_id', $pacote->id)
        ->set('data.itens.1.importar', false)
        ->set('data.itens.2.importar', false)
        ->call('registrar')
        ->assertHasNoErrors();

    expect($fornecedor->refresh()->cnpj)->toBe('12345678000195')
        ->and(Fornecedor::count())->toBe(1);
});
