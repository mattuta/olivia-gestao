<?php

namespace App\Filament\Resources\MeiosPagamento\Pages;

use App\Domain\Indices\CalculadoraIndices;
use App\Domain\Indices\DadosMeioPagamento;
use App\Filament\Resources\MeiosPagamento\MeioPagamentoResource;
use App\Models\MeioPagamento;
use App\Support\Formato;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

class ManageMeiosPagamento extends ManageRecords
{
    protected static string $resource = MeioPagamentoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('participacaoReal')
                ->label('Usar participação real')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->modalHeading('Participação pelos fechamentos')
                ->modalDescription(fn () => $this->descricaoParticipacaoReal())
                ->modalSubmitActionLabel('Usar a participação real')
                ->action(function () {
                    $participacoes = MeioPagamentoResource::reais()['participacoes'];

                    if ($participacoes === []) {
                        Notification::make()->danger()
                            ->title('Nenhum recebimento nos fechamentos dos últimos '.MeioPagamentoResource::DIAS_REAL.' dias')
                            ->body('Lance os fechamentos do dia com os valores por meio de pagamento.')
                            ->send();

                        return;
                    }

                    DB::transaction(function () use ($participacoes) {
                        foreach (MeioPagamento::query()->whereKey(array_keys($participacoes))->get() as $meio) {
                            $meio->update(['participacao_estimada' => (string) $participacoes[$meio->id]]);
                        }
                    });

                    Notification::make()->success()->title('Participações atualizadas pelos fechamentos')->send();
                }),
            CreateAction::make(),
        ];
    }

    /** "Pix 50,0% → 60,0% · … Taxa média: 1,15% → 0,90%." */
    private function descricaoParticipacaoReal(): string
    {
        $reais = MeioPagamentoResource::reais();
        $dias = MeioPagamentoResource::DIAS_REAL;

        if ($reais['participacoes'] === []) {
            return "Nenhum recebimento nos fechamentos dos últimos {$dias} dias: nada a mudar.";
        }

        $meios = MeioPagamento::query()->whereKey(array_keys($reais['participacoes']))->orderBy('nome')->get();
        $linhas = $meios->map(fn (MeioPagamento $meio) => $meio->nome.' '.Formato::percentual($meio->participacao_estimada)
            .' → '.Formato::percentual($reais['participacoes'][$meio->id]))->join(' · ');
        $antes = CalculadoraIndices::taxaMedia($meios->map->paraDados());
        $depois = CalculadoraIndices::taxaMedia($meios->map(fn (MeioPagamento $meio) => new DadosMeioPagamento(
            $meio->nome, (string) $meio->taxa_percentual, (string) $reais['participacoes'][$meio->id],
        )));

        return "Recebido nos fechamentos dos últimos {$dias} dias ({$reais['fechamentos']} fechamentos): {$linhas}. "
            .'Taxa média: '.Formato::percentual($antes, 2).' → '.Formato::percentual($depois, 2).'.'
            .($reais['inativos'] ? ' Fora da conta (meios inativos): '.implode(', ', $reais['inativos']).'.' : '');
    }
}
