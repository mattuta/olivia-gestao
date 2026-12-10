<?php

use App\Filament\Resources\Preparacoes\Pages\EditPreparacao;
use App\Filament\Resources\Preparacoes\Pages\ListPreparacoes;
use App\Models\Preparacao;
use App\Models\User;
use Database\Seeders\FichasSeeder;
use Database\Seeders\InsumosSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->seed([InsumosSeeder::class, FichasSeeder::class]);
    $this->lote = Preparacao::query()->where('nome', 'Café coado (lote)')->firstOrFail();
});

it('duplica a receita com componentes, rendimento e o mesmo custo', function () {
    $this->lote->update(['modo_preparo' => 'Passar no filtro', 'validade_dias' => 1]);

    $copia = $this->lote->duplicar('Café coado (lote forte)');

    expect($copia->id)->not->toBe($this->lote->id)
        ->and($copia->ativo)->toBeTrue()
        ->and($copia->rendimento_qtd)->toBe($this->lote->rendimento_qtd)
        ->and($copia->rendimento_unidade)->toBe($this->lote->rendimento_unidade)
        ->and($copia->modo_preparo)->toBe('Passar no filtro')
        ->and($copia->validade_dias)->toBe(1)
        ->and($copia->custo_lote)->toBe('6.597000')
        ->and($copia->custo_unitario_base)->toBe($this->lote->refresh()->custo_unitario_base)
        ->and($copia->componentes)->toHaveCount($this->lote->componentes()->count())
        ->and($copia->componentes->pluck('item_id', 'ordem')->all())->toBe($this->lote->componentes->pluck('item_id', 'ordem')->all())
        ->and($copia->emUso())->toBeFalse();
});

it('mudar a cópia não mexe na original nem nos produtos que usam a original', function () {
    $custoOriginal = $this->lote->custo_lote;
    $usos = $this->lote->usos()->count();
    $copia = $this->lote->duplicar('Café coado (lote forte)');

    $copia->componentes()->first()->update(['quantidade' => '200']);

    expect($this->lote->refresh()->custo_lote)->toBe($custoOriginal)
        ->and($this->lote->usos()->count())->toBe($usos)
        ->and($copia->refresh()->custo_lote)->not->toBe($custoOriginal);
});

it('o botão Duplicar pede o nome, cria a cópia e abre a edição', function () {
    Livewire::test(ListPreparacoes::class)
        ->mountTableAction('duplicar', $this->lote)
        ->assertTableActionDataSet(['nome' => 'Café coado (lote) (cópia)'])
        ->setTableActionData(['nome' => 'Café coado (lote forte)'])
        ->callMountedTableAction()
        ->assertHasNoTableActionErrors()
        ->assertNotified('Receita duplicada: Café coado (lote forte)')
        ->assertRedirect(EditPreparacao::getUrl(['record' => Preparacao::query()->firstWhere('nome', 'Café coado (lote forte)')]));
});

it('não duplica com nome já usado', function () {
    Livewire::test(ListPreparacoes::class)
        ->callTableAction('duplicar', $this->lote, data: ['nome' => 'Café coado (lote)'])
        ->assertHasTableActionErrors(['nome' => 'unique']);

    expect(Preparacao::query()->where('nome', 'Café coado (lote)')->count())->toBe(1);
});
