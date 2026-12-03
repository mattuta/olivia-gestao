<?php

namespace App\Filament\Resources\Mesas\Pages;

use App\Domain\Vendas\MapaSalao;
use App\Filament\Resources\Mesas\MesaResource;
use App\Services\SalaoService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageMesas extends ManageRecords
{
    protected static string $resource = MesaResource::class;

    protected ?string $heading = 'Mesas do salão';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('criarVarias')
                ->label('Criar várias mesas')
                ->icon(Heroicon::OutlinedSquaresPlus)
                ->modalWidth('md')
                ->modalDescription('Cria as mesas numeradas da faixa. Números que já existem ficam como estão.')
                ->schema([
                    TextInput::make('de')
                        ->label('Da mesa')
                        ->integer()
                        ->minValue(1)
                        ->default(1)
                        ->required(),
                    TextInput::make('ate')
                        ->label('Até a mesa')
                        ->integer()
                        ->minValue(1)
                        ->maxValue(999)
                        ->required()
                        ->autofocus(),
                    TextInput::make('area')
                        ->label('Área')
                        ->placeholder('ex.: Salão (opcional)')
                        ->maxLength(40)
                        ->datalist(fn () => MesaResource::areas()),
                    TextInput::make('lugares')
                        ->integer()
                        ->minValue(1)
                        ->maxValue(99),
                ])
                ->modalSubmitActionLabel('Criar')
                ->action(function (array $data, Action $action, SalaoService $salao) {
                    $criadas = MesaResource::executar(fn () => $salao->criarEmLote(
                        (int) $data['de'], (int) $data['ate'], $data['area'] ?: null, filled($data['lugares']) ? (int) $data['lugares'] : null,
                    ), $action);

                    Notification::make()->success()
                        ->title($criadas === [] ? 'Todas as mesas da faixa já existiam' : count($criadas).' '.(count($criadas) === 1 ? 'mesa criada' : 'mesas criadas'))
                        ->body($criadas === [] ? null : 'Mesas '.implode(', ', $criadas).'.')
                        ->send();
                }),
            CreateAction::make()
                ->label('Nova mesa')
                ->using(fn (array $data, Action $action) => MesaResource::executar(fn () => MesaResource::getModel()::create($data), $action)),
        ];
    }

    public function getSubheading(): ?string
    {
        return 'O mapa do salão no PDV mostra estas mesas: verde livre, vermelho ocupada, amarelo reservada (só para hoje). Até '.MapaSalao::MAXIMO_EM_LOTE.' por vez em "Criar várias".';
    }
}
