<?php

namespace App\Filament\Resources\PeriodosVenda\Pages;

use App\Filament\Pages\PainelCmv;
use App\Filament\Resources\PeriodosVenda\PeriodoVendaResource;
use App\Services\CmvGeralService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Text;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class EditPeriodoVenda extends EditRecord
{
    protected static string $resource = PeriodoVendaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importarCsv')
                ->label('Importar CSV')
                ->hidden(fn () => $this->record->automatico)
                ->icon('heroicon-o-arrow-up-tray')
                ->modalDescription('Uma linha por produto: "produto;quantidade" (cabeçalho opcional, vírgula ou ponto e vírgula). O nome precisa ser igual ao cadastrado.')
                ->schema([
                    FileUpload::make('arquivo')
                        ->label('Arquivo CSV')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                        ->storeFiles(false),
                    Text::make('ou cole o conteúdo:'),
                    Textarea::make('conteudo')
                        ->hiddenLabel()
                        ->rows(6)
                        ->placeholder("produto;quantidade\nCafé coado 100 ml;100"),
                    Toggle::make('apagar_atuais')
                        ->label('Apagar os lançamentos atuais antes de importar'),
                ])
                ->action(function (array $data) {
                    $arquivo = is_array($data['arquivo'] ?? null) ? reset($data['arquivo']) : ($data['arquivo'] ?? null);
                    $conteudo = $arquivo instanceof TemporaryUploadedFile ? $arquivo->get() : (string) ($data['conteudo'] ?? '');

                    $resultado = app(CmvGeralService::class)->importarCsv($this->record, $conteudo, (bool) ($data['apagar_atuais'] ?? false));

                    Notification::make()
                        ->title("{$resultado['importados']} produto(s) importado(s)")
                        ->body($resultado['erros'] === [] ? null : implode("\n", $resultado['erros']))
                        ->status($resultado['erros'] === [] ? 'success' : 'warning')
                        ->persistent($resultado['erros'] !== [])
                        ->send();

                    // Recarrega o repeater de vendas com o que foi importado
                    $this->fillForm();
                }),
            Action::make('painel')
                ->label('Ver no painel')
                ->color('gray')
                ->icon('heroicon-o-chart-bar')
                ->url(fn () => PainelCmv::getUrl(['periodo' => $this->record->id])),
            DeleteAction::make(),
        ];
    }
}
