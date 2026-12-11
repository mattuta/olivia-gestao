<?php

namespace App\Filament\Pages;

use App\Filament\Resources\CafesEspeciais\CafeEspecialResource;
use App\Filament\Resources\MetodosPreparo\MetodoPreparoResource;
use App\Filament\Support\SoDono;
use App\Models\CafeEspecial;
use App\Models\MetodoPreparo;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/**
 * Livreto de cafés para o cliente, em folhas A5: capa, as experiências do mês (cafés e métodos, com preço
 * quando há ficha de venda) e uma página por método ativo.
 */
class LivretoCafes extends Page
{
    use SoDono;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Livreto de cafés';

    protected static ?string $slug = 'cardapio/livreto';

    protected string $view = 'filament.pages.livreto-cafes';

    #[Url]
    public ?string $mes = null;

    public function mount(): void
    {
        if ($this->mes === null || ! preg_match(CafeEspecialResource::FORMATO_MES, $this->mes)) {
            $this->mes = self::mesPadrao();
        }
    }

    /** O mês atual se tem café; senão o último mês com café; sem nenhum, o atual. */
    public static function mesPadrao(): string
    {
        $atual = now()->format('Y-m');
        $meses = CafeEspecialResource::meses();

        return in_array($atual, $meses, true) || $meses === [] ? $atual : $meses[0];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('imprimir')
                ->label('Imprimir')
                ->icon(Heroicon::OutlinedPrinter)
                ->alpineClickHandler('window.print()'),
            Action::make('cafes')
                ->label('Cafés do mês')
                ->color('gray')
                ->url(CafeEspecialResource::getUrl()),
            Action::make('metodos')
                ->label('Métodos')
                ->color('gray')
                ->url(MetodoPreparoResource::getUrl()),
        ];
    }

    protected function getViewData(): array
    {
        $meses = collect(CafeEspecialResource::meses())->push($this->mes)->unique()->sortDesc()->values();

        return [
            'meses' => $meses->mapWithKeys(fn (string $mes) => [$mes => CafeEspecialResource::rotuloMes($mes)]),
            'rotuloMes' => CafeEspecialResource::rotuloMes($this->mes),
            'cafes' => CafeEspecial::query()
                ->where('mes', $this->mes)
                ->with(['experiencias' => fn ($query) => $query->whereHas('metodo', fn ($metodo) => $metodo->where('ativo', true)), 'experiencias.metodo', 'experiencias.produto'])
                ->orderBy('ordem')
                ->orderBy('id')
                ->get(),
            'metodos' => MetodoPreparo::query()->where('ativo', true)->orderBy('ordem')->orderBy('nome')->get(),
        ];
    }
}
