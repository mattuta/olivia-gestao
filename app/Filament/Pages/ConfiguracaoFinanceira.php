<?php

namespace App\Filament\Pages;

use App\Domain\Indices\Calendario;
use App\Filament\Resources\MeiosPagamento\MeioPagamentoResource;
use App\Filament\Support\CampoPercentual;
use App\Models\Configuracao;
use App\Models\PeriodoVenda;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Calendário, custos variáveis e metas que alimentam os índices (chaves de `configuracoes`).
 * Contas fixas, equipamentos, meios de pagamento e feriados têm telas próprias no mesmo grupo.
 */
class ConfiguracaoFinanceira extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?string $navigationLabel = 'Configuração financeira';

    protected static ?string $title = 'Configuração financeira';

    protected static ?string $slug = 'configuracao-financeira';

    protected static ?int $navigationSort = 0;

    /** @var array<string, mixed> */
    public ?array $data = [];

    private const PERCENTUAIS = [
        Configuracao::CMV_PADRAO,
        Configuracao::PERDAS_PERCENTUAL,
        Configuracao::OUTROS_VARIAVEIS_PERCENTUAL,
        Configuracao::TAXAS_VENDA_PERCENTUAL,
        Configuracao::CMV_ALVO_PADRAO,
    ];

    private const SIMPLES = [
        Configuracao::DATA_ABERTURA,
        Configuracao::CMV_PERIODO_VENDA_ID,
        Configuracao::LUCRO_DESEJADO_MENSAL,
        Configuracao::TICKET_MEDIO_ESTIMADO,
        Configuracao::INVESTIMENTO_INICIAL,
    ];

    public function mount(): void
    {
        $dados = [];

        foreach ([...self::PERCENTUAIS, ...self::SIMPLES] as $chave) {
            $dados[$chave] = Configuracao::valor($chave);
        }

        $pesos = Configuracao::json(Configuracao::PESOS_DIA);

        $this->form->fill([
            ...$dados,
            Configuracao::DIAS_FUNCIONAMENTO => array_map('strval', Configuracao::json(Configuracao::DIAS_FUNCIONAMENTO)),
            'pesos' => collect(Calendario::NOMES_DIAS)->mapWithKeys(fn ($nome, $dia) => ["d{$dia}" => (string) ($pesos[$dia] ?? '1')])->all(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Calendário')
                    ->columns(2)
                    ->schema([
                        DatePicker::make(Configuracao::DATA_ABERTURA)
                            ->label('Data de abertura')
                            ->helperText('O mês da abertura é o "mês 1" da projeção.'),
                        CheckboxList::make(Configuracao::DIAS_FUNCIONAMENTO)
                            ->label('Dias de funcionamento')
                            ->options(collect(Calendario::NOMES_DIAS)->mapWithKeys(fn ($nome, $dia) => [(string) $dia => $nome])->all())
                            ->columns(4)
                            ->required(),
                        Grid::make(7)
                            ->columnSpanFull()
                            ->schema(collect(Calendario::NOMES_DIAS)->map(fn ($nome, $dia) => TextInput::make("pesos.d{$dia}")
                                ->label("Peso {$nome}")
                                ->numeric()
                                ->minValue(0)
                                ->required())->values()->all()),
                        Text::make('Peso = quanto o dia vende em relação a um dia normal (1). Ex.: sábado 2 = vende o dobro. A meta diária é distribuída por esses pesos.')
                            ->columnSpanFull(),
                    ]),
                Section::make('Custos variáveis (% do faturamento)')
                    ->columns(2)
                    ->schema([
                        Select::make(Configuracao::CMV_PERIODO_VENDA_ID)
                            ->label('CMV: usar o CMV geral do período')
                            ->options(fn () => PeriodoVenda::query()->orderByDesc('data_inicio')->pluck('nome', 'id'))
                            ->placeholder('Nenhum — usar o CMV informado')
                            ->helperText('Com um período escolhido, os índices usam o CMV geral teórico dele (fase 4).'),
                        CampoPercentual::make(Configuracao::CMV_PADRAO)
                            ->label('CMV informado')
                            ->required()
                            ->minValue(0)
                            ->maxValue(100),
                        CampoPercentual::make(Configuracao::PERDAS_PERCENTUAL)
                            ->label('Perdas / desperdício')
                            ->required()
                            ->minValue(0)
                            ->maxValue(100),
                        CampoPercentual::make(Configuracao::OUTROS_VARIAVEIS_PERCENTUAL)
                            ->label('Outros variáveis')
                            ->helperText('Embalagem para viagem, comissão de app de delivery…')
                            ->required()
                            ->minValue(0)
                            ->maxValue(100),
                        Text::make(fn () => 'Taxa média de recebimento vem dos meios de pagamento — '.MeioPagamentoResource::resumo().'.')
                            ->columnSpanFull(),
                    ]),
                Section::make('Metas')
                    ->columns(3)
                    ->schema([
                        TextInput::make(Configuracao::LUCRO_DESEJADO_MENSAL)
                            ->label('Lucro desejado por mês')
                            ->helperText('Depois do pró-labore.')
                            ->numeric()
                            ->prefix('R$')
                            ->required(),
                        TextInput::make(Configuracao::TICKET_MEDIO_ESTIMADO)
                            ->label('Ticket médio estimado')
                            ->numeric()
                            ->prefix('R$')
                            ->minValue(0),
                        TextInput::make(Configuracao::INVESTIMENTO_INICIAL)
                            ->label('Investimento inicial')
                            ->helperText('Para o payback.')
                            ->numeric()
                            ->prefix('R$')
                            ->minValue(0),
                    ]),
                Section::make('Fichas técnicas')
                    ->columns(2)
                    ->collapsed()
                    ->schema([
                        CampoPercentual::make(Configuracao::TAXAS_VENDA_PERCENTUAL)
                            ->label('Taxas de venda nas fichas')
                            ->helperText('Usada na margem de contribuição de cada produto. Não entra no CMV.')
                            ->required()
                            ->minValue(0)
                            ->maxValue(100),
                        CampoPercentual::make(Configuracao::CMV_ALVO_PADRAO)
                            ->label('CMV alvo padrão de produto novo')
                            ->required()
                            ->minValue(5)
                            ->maxValue(95),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('salvar')
                ->footer([
                    Actions::make([
                        Action::make('salvar')
                            ->label('Salvar')
                            ->submit('salvar'),
                    ]),
                ]),
        ]);
    }

    public function salvar(): void
    {
        $estado = $this->form->getState();

        foreach ([...self::PERCENTUAIS, ...self::SIMPLES] as $chave) {
            $valor = $estado[$chave] ?? null;
            Configuracao::definir($chave, blank($valor) ? null : (string) $valor);
        }

        Configuracao::definir(Configuracao::DIAS_FUNCIONAMENTO, json_encode(array_map('intval', array_values($estado[Configuracao::DIAS_FUNCIONAMENTO]))));
        Configuracao::definir(Configuracao::PESOS_DIA, json_encode(
            collect($estado['pesos'])->mapWithKeys(fn ($peso, $chave) => [substr($chave, 1) => (string) $peso])->all(),
            JSON_FORCE_OBJECT,
        ));

        Notification::make()->success()->title('Configuração salva')->send();
    }
}
