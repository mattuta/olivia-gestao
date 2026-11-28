<?php

use App\Filament\Resources\RegistrosAtividade\Pages\ListRegistrosAtividade;
use App\Filament\Resources\RegistrosAtividade\RegistroAtividadeResource;
use App\Models\Compra;
use App\Models\Insumo;
use App\Models\Produto;
use App\Models\RegistroAtividade;
use App\Models\User;
use App\Services\PlanejamentoCardapioService;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;
use Filament\Auth\Pages\Login;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([InsumosSeeder::class, FichasSeeder::class]);
});

it('não registra o que é feito sem usuário (seeders, recálculos)', function () {
    expect(RegistroAtividade::count())->toBe(0);
});

it('registra a alteração com os campos mudados, sem os caches de custo', function () {
    $usuario = User::factory()->create(['name' => 'Matheus']);
    $this->actingAs($usuario);
    $produto = Produto::firstWhere('nome', 'Café coado 100 ml');

    $produto->update(['preco_venda' => '3.50']);

    $registro = RegistroAtividade::query()->where('acao', 'alterou')->sole();

    expect($registro->descricao)->toBe('Produto “Café coado 100 ml” alterado(a)')
        ->and($registro->alteracoes)->toBe(['preco_venda' => ['3.25', '3.50']])
        ->and($registro->user_id)->toBe($usuario->id)
        ->and($registro->modelo)->toBe('Produto')
        ->and($registro->modelo_id)->toBe($produto->id);
});

it('registra criação e exclusão, com a descrição do item filho', function () {
    $this->actingAs(User::factory()->create());
    $cafe = Insumo::firstWhere('nome', 'Café Estrada Real');

    $compra = Compra::query()->create(['data' => '2026-11-20']);
    $item = $compra->itens()->create(['insumo_id' => $cafe->id, 'embalagem_id' => $cafe->embalagens()->first()->id, 'qtd_embalagens' => '1', 'preco_total' => '30.00']);
    $item->delete();

    $acoes = RegistroAtividade::query()->orderBy('id')->get();

    expect($acoes->pluck('acao')->all())->toBe(['criou', 'criou', 'excluiu'])
        ->and($acoes[1]->descricao)->toBe("Item da compra nº {$compra->id}: Café Estrada Real criado(a)")
        ->and($acoes[1]->alteracoes['preco_total'])->toBe([null, '30.00'])
        ->and($acoes[1]->alteracoes)->not->toHaveKey('custo_unitario_base')
        ->and($acoes[2]->alteracoes['qtd_embalagens'])->toBe(['1.000', null]);
});

it('registra troca de senha sem guardar a senha', function () {
    $usuario = User::factory()->create();
    $this->actingAs($usuario);

    $usuario->update(['password' => 'outra-senha-123']);

    expect(RegistroAtividade::sole()->alteracoes)->toBe(['senha' => ['***', 'alterada']]);
});

it('registra login, logout e tentativa que falhou', function () {
    $usuario = User::factory()->create(['email' => 'dono@olivia.test', 'password' => 'senha-forte-1', 'name' => 'Dono']);

    Livewire::test(Login::class)
        ->fillForm(['email' => 'dono@olivia.test', 'password' => 'errada'])
        ->call('authenticate');

    Livewire::test(Login::class)
        ->fillForm(['email' => 'dono@olivia.test', 'password' => 'senha-forte-1'])
        ->call('authenticate');

    Auth::logout();

    expect(RegistroAtividade::query()->orderBy('id')->pluck('acao')->all())->toBe(['falha_login', 'entrou', 'saiu'])
        ->and(RegistroAtividade::firstWhere('acao', 'falha_login')->descricao)->toBe('Tentativa de login falhou para “dono@olivia.test”')
        ->and(RegistroAtividade::firstWhere('acao', 'entrou')->user_id)->toBe($usuario->id);
});

it('registra as ações especiais do cardápio', function () {
    $this->actingAs(User::factory()->create());
    $cafe = Produto::firstWhere('nome', 'Café coado 100 ml');

    $servico = app(PlanejamentoCardapioService::class);
    $servico->salvar([['nome' => 'Cafés', 'itens' => [['produto_id' => $cafe->id, 'preco_planejado' => '3.50']]]]);
    $servico->aplicar();

    expect(RegistroAtividade::query()->where('acao', 'acao')->pluck('descricao')->all())->toBe([
        'Salvou o rascunho do cardápio: 1 seção(ões), 1 produto(s)',
        'Aplicou o cardápio planejado: 1 preço(s) alterado(s), 0 produto(s) ativado(s), 0 desativado(s)',
    ])
        ->and(RegistroAtividade::query()->where('modelo', 'Produto')->where('acao', 'alterou')->sole()->alteracoes)
        ->toBe(['preco_venda' => ['3.25', '3.50']]);
});

it('não deixa alterar nem excluir o registro', function () {
    $registro = RegistroAtividade::registrar('acao', 'teste');

    expect(fn () => $registro->update(['descricao' => 'outro']))->toThrow(LogicException::class)
        ->and(fn () => $registro->delete())->toThrow(LogicException::class);
});

it('lista, mostra as alterações e filtra o histórico de um registro', function () {
    $this->actingAs(User::factory()->create(['name' => 'Matheus']));
    $produto = Produto::firstWhere('nome', 'Café coado 100 ml');
    $produto->update(['preco_venda' => '3.50']);
    Insumo::firstWhere('nome', 'Café Estrada Real')->update(['observacoes' => 'Outra']);
    expect(RegistroAtividade::where('modelo', 'Insumo')->exists())->toBeTrue();

    Livewire::test(ListRegistrosAtividade::class)
        ->assertOk()
        ->assertSee('Matheus')
        ->assertSee('preco venda: 3.25 → 3.50')
        ->assertCanSeeTableRecords(RegistroAtividade::all())
        ->filterTable('registro', ['modelo' => 'Produto', 'modelo_id' => $produto->id])
        ->assertCanSeeTableRecords(RegistroAtividade::where('modelo', 'Produto')->get())
        ->assertCanNotSeeTableRecords(RegistroAtividade::where('modelo', 'Insumo')->get());

    expect(RegistroAtividadeResource::canEdit(RegistroAtividade::first()))->toBeFalse();
});
