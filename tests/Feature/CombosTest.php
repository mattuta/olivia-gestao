<?php

use App\Filament\Resources\Combos\ComboResource;
use App\Filament\Resources\Combos\Pages\CreateCombo;
use App\Filament\Resources\Combos\Pages\EditCombo;
use App\Filament\Resources\Combos\Pages\ListCombos;
use App\Filament\Resources\Produtos\Pages\EditProduto;
use App\Models\Combo;
use App\Models\Produto;
use App\Models\User;
use App\Support\Perfil;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['perfil' => Perfil::Dono]));
    $this->seed([InsumosSeeder::class, FichasSeeder::class]);

    $this->cafe = Produto::firstWhere('nome', 'Café coado 100 ml');
    $this->pao = Produto::create(['nome' => 'Pão de queijo', 'preco_venda' => '4.00', 'cmv_alvo' => '0.30']);
    // custo da ficha (cache) sem montar a receita
    Produto::whereKey($this->pao->id)->update(['custo_unitario' => '0.800000']);
    $this->pao->refresh();
});

function comboCriado(object $teste, string $preco = '10.00'): Combo
{
    $combo = Combo::create(['nome' => 'Café com pão de queijo', 'preco_venda' => $preco, 'cmv_alvo' => '0.3000']);
    $combo->itens()->create(['produto_id' => $teste->pao->id, 'quantidade' => '2', 'ordem' => 1]);
    $combo->itens()->create(['produto_id' => $teste->cafe->id, 'quantidade' => '1', 'ordem' => 2]);

    return $combo;
}

it('cria o combo com os produtos e grava o CMV alvo como fração', function () {
    $undo = Repeater::fake();

    Livewire::test(CreateCombo::class)
        ->fillForm([
            'nome' => 'Café com pão de queijo',
            'preco_venda' => '10.00',
            'cmv_alvo' => '30',
            'itens' => [
                ['produto_id' => $this->pao->id, 'quantidade' => '2'],
                ['produto_id' => $this->cafe->id, 'quantidade' => '1'],
            ],
        ])
        ->assertSeeHtmlInOrder(['Custo do combo', 'R$ 2,3759', 'Preço avulso', 'R$ 11,25', 'CMV', '23,8%', 'Preço sugerido', 'R$ 7,92', 'Desconto', '11,1%', 'Desconto máximo', '29,6%', 'Margem de contribuição', 'R$ 7,62', 'Margem avulsa', 'R$ 8,87', 'o combo dá R$ 1,25 a menos'])
        ->assertSee('Custo incompleto: Café coado 100 ml')
        ->call('create')
        ->assertHasNoFormErrors();

    $undo();

    $combo = Combo::sole();

    expect($combo->cmv_alvo)->toBe('0.3000')
        ->and($combo->itens->map(fn ($item) => [$item->produto_id, $item->quantidade])->all())
        ->toBe([[$this->pao->id, '2.000'], [$this->cafe->id, '1.000']]);
});

it('exige ao menos um produto', function () {
    Livewire::test(CreateCombo::class)
        ->fillForm(['nome' => 'Vazio', 'cmv_alvo' => '30', 'itens' => []])
        ->call('create')
        ->assertHasFormErrors(['itens']);
});

it('combo sem preço grava zero e mostra o preço sugerido', function () {
    $combo = comboCriado($this, preco: '0');

    Livewire::test(EditCombo::class, ['record' => $combo->getRouteKey()])
        ->assertFormSet(['preco_venda' => null])
        ->assertSee('sem preço')
        ->assertSee('R$ 7,92');
});

it('lista os combos com produtos, desconto, CMV e preço sugerido', function () {
    comboCriado($this);

    Livewire::test(ListCombos::class)
        ->assertOk()
        ->assertSee('2× Pão de queijo + 1× Café coado 100 ml')
        ->assertSee('R$ 11,25')
        ->assertSee('11,1%')
        ->assertSee('23,8%')
        ->assertSee('R$ 7,92');
});

it('o custo do combo acompanha a ficha do produto', function () {
    $combo = comboCriado($this);

    Produto::whereKey($this->pao->id)->update(['custo_unitario' => '1.000000']);

    // 2 × 1,00 + café coado 0,775850 (caso 3.1)
    expect((string) $combo->fresh()->calcular()->custo)->toBe('2.775850');
});

it('produto em combo não pode ser excluído', function () {
    comboCriado($this);

    Livewire::test(EditProduto::class, ['record' => $this->pao->getRouteKey()])
        ->assertActionHidden(DeleteAction::class);

    expect(fn () => $this->pao->delete())->toThrow(LogicException::class, 'está em combo');
});

it('excluir o combo não mexe nos produtos', function () {
    comboCriado($this)->delete();

    expect(Produto::whereKey($this->pao->id)->exists())->toBeTrue()
        ->and($this->pao->emCombos())->toBeFalse();
});

it('o colaborador não acessa os combos', function () {
    $this->actingAs(User::factory()->create(['perfil' => Perfil::Colaborador]));

    $this->get(ComboResource::getUrl())->assertForbidden();
});
