<?php

namespace App\Filament\Fichas;

use App\Domain\Custos\Composicao;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;

/**
 * Layout das fichas: formulário à esquerda e card "Resumo" (composição + números) fixo à direita.
 */
class ResumoFicha
{
    /**
     * @param  array<int, mixed>  $principal  seções do formulário
     * @param  \Closure(mixed ...): array{composicao?: ?Composicao, indicadores?: list<array{rotulo: string, valor: string, cor?: ?string, nota?: ?string}>, avisos?: list<string>, mensagem?: ?string}  $dados
     */
    public static function layout(array $principal, \Closure $dados): Grid
    {
        return Grid::make(['default' => 1, 'xl' => 3])
            ->columnSpanFull()
            ->schema([
                Group::make($principal)
                    ->columnSpan(['default' => 1, 'xl' => 2]),
                Section::make('Resumo')
                    ->columnSpan(1)
                    ->extraAttributes(['style' => 'position: sticky; top: 5rem; align-self: start;'])
                    ->schema([
                        View::make('filament.fichas.resumo')
                            ->viewData(fn (View $component) => [
                                'composicao' => null,
                                'indicadores' => [],
                                'avisos' => [],
                                'mensagem' => null,
                                ...$component->evaluate($dados),
                            ]),
                    ]),
            ]);
    }
}
