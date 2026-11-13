<?php

namespace App\Filament\Pages;

use App\Models\Configuracao;
use App\Services\CardapioService;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Quanto produzir hoje de cada item feito antes de abrir.
 */
class ProducaoDoDia extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCake;

    protected static string|UnitEnum|null $navigationGroup = 'Dia a dia';

    protected static ?string $navigationLabel = 'Produção do dia';

    protected static ?string $title = 'Sugestão de produção';

    protected static ?string $slug = 'producao';

    protected static ?int $navigationSort = 0;

    protected string $view = 'filament.pages.producao-do-dia';

    #[Url]
    public ?string $dia = null;

    public function mount(): void
    {
        $this->dia ??= today()->toDateString();
    }

    protected function getViewData(): array
    {
        $dia = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $this->dia) ? CarbonImmutable::parse($this->dia) : CarbonImmutable::today();

        return [
            'diaSelecionado' => $dia,
            'sugestoes' => app(CardapioService::class)->sugestaoProducao($dia),
            'margem' => Configuracao::valor(Configuracao::MARGEM_SEGURANCA_PRODUCAO),
        ];
    }
}
