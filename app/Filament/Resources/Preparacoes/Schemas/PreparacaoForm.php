<?php

namespace App\Filament\Resources\Preparacoes\Schemas;

use App\Domain\Custos\CalculadoraComposicao;
use App\Domain\Custos\DadosPreparacao;
use App\Domain\Custos\ResultadoFicha;
use App\Domain\Custos\Unidade;
use App\Filament\Fichas\ComponentesFicha;
use App\Filament\Fichas\ResumoFicha;
use App\Services\CustoFichaService;
use App\Support\Formato;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Livewire\Component as Livewire;

class PreparacaoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([ResumoFicha::layout([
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
                        TextInput::make('validade_dias')
                            ->label('Validade (dias)')
                            ->helperText('Opcional. Quantos dias dura depois de feito; preenche a validade ao registrar a produção (Estoque → Validades).')
                            ->integer()
                            ->minValue(0)
                            ->maxValue(365)
                            ->suffix('dias'),
                    ]),
                Section::make('Componentes')
                    ->columnSpanFull()
                    ->schema([
                        ComponentesFicha::repeater(fn (Get $get, Livewire $livewire) => self::regraFicha($get, $livewire)),
                    ]),
                Section::make('Modo de preparo')
                    ->columnSpanFull()
                    ->collapsible()
                    ->schema([
                        Textarea::make('modo_preparo')
                            ->hiddenLabel()
                            ->rows(5),
                    ]),
            ], fn (Get $get, Livewire $livewire) => self::resumo($get, $livewire))]);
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

    /** Composição do lote e números da preparação para o card "Resumo". */
    private static function resumo(Get $get, Livewire $livewire): array
    {
        $resultado = self::simular($get, $livewire);

        if (! $resultado instanceof ResultadoFicha) {
            return ['mensagem' => is_string($resultado)
                ? "Não foi possível calcular: {$resultado}"
                : 'Informe o rendimento para calcular o custo.'];
        }

        $unidade = $resultado->unidadeBase->value;
        $composicao = CalculadoraComposicao::daPreparacao($resultado);

        return [
            'composicao' => $composicao,
            'indicadores' => array_values(array_filter([
                ['rotulo' => 'Custo do lote', 'valor' => Formato::moeda($resultado->custoLote)],
                ['rotulo' => 'Rendimento', 'valor' => Formato::quantidade($resultado->rendimentoBase)." {$unidade}"],
                ['rotulo' => "Custo por {$unidade}", 'valor' => Formato::moeda($resultado->custoUnitarioBase(), 6)],
                $composicao->unidadeComum === $resultado->unidadeBase
                    ? ['rotulo' => 'Soma dos componentes', 'valor' => Formato::quantidade($composicao->quantidadeTotal)." {$unidade}"]
                    : null,
            ])),
            'avisos' => array_values(array_filter([
                $resultado->incompleto
                    ? 'Custo incompleto: '.implode(', ', $resultado->itensSemCusto).' sem compra registrada (entra como R$ 0).'
                    : null,
                $resultado->itensProjetados !== []
                    ? 'Custo projetado: '.implode(', ', $resultado->itensProjetados).' ainda sem compra (entra pelo preço estimado).'
                    : null,
            ])),
        ];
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
