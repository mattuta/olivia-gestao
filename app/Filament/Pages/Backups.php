<?php

namespace App\Filament\Pages;

use App\Filament\Support\SoDono;
use App\Services\BackupService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;
use UnitEnum;

/**
 * Backups do banco: o automático (todo dia, com o agendador ligado) e o manual, para baixar e guardar fora do computador.
 */
class Backups extends Page
{
    use SoDono;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Sistema';

    protected static ?string $title = 'Backups';

    protected static ?string $slug = 'sistema/backups';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.backups';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('fazer')
                ->label('Fazer backup agora')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->action(function (BackupService $backups) {
                    try {
                        $caminho = $backups->fazer();
                    } catch (Throwable $erro) {
                        Notification::make()->danger()->title('Backup não foi feito')->body($erro->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title('Backup feito')->body(basename($caminho))->send();
                }),
        ];
    }

    public function baixar(string $nome): BinaryFileResponse
    {
        return response()->download(app(BackupService::class)->caminho($nome));
    }

    protected function getViewData(): array
    {
        $backups = app(BackupService::class);

        return [
            'backups' => $backups->listar(),
            'diretorio' => $backups->diretorio(),
            'manter' => BackupService::MANTER,
        ];
    }
}
