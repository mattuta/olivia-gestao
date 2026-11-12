<?php

namespace App\Filament\Resources\Preparacoes\Schemas;

use App\Domain\Custos\DadosPreparacao;
use App\Domain\Custos\ResultadoFicha;
use App\Domain\Custos\Unidade;
use App\Filament\Fichas\ComponentesFicha;
use App\Services\CustoFichaService;
use App\Support\Formato;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Livewire\Component as Livewire;

class PreparacaoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(4)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('nome')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->columnSpan(2),
                        TextInput::make('rendimento_qtd')
                            ->label('Rendimento')
                            ->numeric()
                            ->required()
                            ->rules(['gt:0'])
                            ->live(onBlur: true),
                        Select::make('rendimento_unidade')
                            ->label('Unidade do rendimento')
                            ->options(collect(Unidade::cases())->mapWithKeys(fn (Unidade $u) => [$u->value => $u->value]))
                            ->required()
                            ->live(),
                        Textarea::make('descricao')
                            ->label('Descrição')
                            ->columnSpan(2),
                        Toggle::make('ativo')
                            ->default(true)
                            ->inline(false),
                    ]),
                Section::make('Componentes')
                    ->columnSpanFull()
                    ->schema([
                        ComponentesFicha::repeater(fn (Get $get, Livewire $livewire) => self::regraFicha($get, $livewire)),
                    ]),
                Section::make('Resultado')
                    ->columnSpanFull()
                    ->schema([
                        Text::make(fn (Get $get, Livewire $livewire) => self::resumo($get, $livewire))
                            ->weight('bold'),
                        Text::make(fn (Get $get, Livewire $livewire) => self::aviso($get, $livewire))
                            ->color('warning'),
                    ]),
                Section::make('Modo de preparo')
                    ->columnSpanFull()
                    ->collapsible()
                    ->schema([
                        Textarea::make('modo_preparo')
                            ->hiddenLabel()
                            ->rows(5),
                    ]),
            ]);
    }

    /** Estado do formulário inteiro como preparação do domínio. */
    private static function candidata(Get $get, Livewire $livewire): ?DadosPreparacao
    {
        $unidade = Unidade::tryFrom((string) $get('rendimento_unidade'));

        if ($unidade === null || ! is_numeric($get('rendimento_qtd'))) {
            return null;
        }

        return new DadosPreparacao(
            id: $livewire instanceof EditRecord ? $livewire->getRecord()->getKey() : 'nova',
            nome: (string) ($get('nome') ?: 'Nova preparação'),
            rendimentoQtd: (string) $get('rendimento_qtd'),
            rendimentoUnidade: $unidade,
            componentes: ComponentesFicha::doEstado($get),
        );
    }

    private static function simular(Get $get, Livewire $livewire): ResultadoFicha|string|null
    {
        $candidata = self::candidata($get, $livewire);

        return $candidata === null ? null : app(CustoFichaService::class)->simular($candidata);
    }

    private static function resumo(Get $get, Livewire $livewire): string
    {
        $resultado = self::simular($get, $livewire);

        if ($resultado === null) {
            return 'Informe o rendimento para calcular o custo.';
        }

        if (is_string($resultado)) {
            return "Não foi possível calcular: {$resultado}";
        }

        $unidade = $resultado->unidadeBase->value;

        return 'Custo do lote: '.Formato::moeda($resultado->custoLote)
            .' · Rende '.Formato::quantidade($resultado->rendimentoBase)." {$unidade}"
            .' · Custo por '.$unidade.': '.Formato::moeda($resultado->custoUnitarioBase(), 6);
    }

    private static function aviso(Get $get, Livewire $livewire): ?string
    {
        $resultado = self::simular($get, $livewire);

        if (! $resultado instanceof ResultadoFicha || ! $resultado->incompleto) {
            return null;
        }

        return 'Custo incompleto: '.implode(', ', $resultado->itensSemCusto).' sem compra registrada (entra como R$ 0).';
    }

    /** Ciclo de sub-receitas e unidade incompatível, validados pelo domínio. */
    private static function regraFicha(Get $get, Livewire $livewire): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($get, $livewire) {
            if (is_string($erro = self::simular($get, $livewire))) {
                $fail($erro);
            }
        };
    }
}
