<?php

namespace App\Filament\Resources\Colaboradores;

use App\Domain\Equipe\Cpf;
use App\Domain\Equipe\DadosRemuneracao;
use App\Domain\Equipe\FormaRemuneracao;
use App\Domain\Equipe\Remuneracoes;
use App\Filament\Resources\Colaboradores\Pages\ManageColaboradores;
use App\Filament\Support\CampoPercentual;
use App\Filament\Support\SoDono;
use App\Models\Colaborador;
use App\Models\User;
use App\Support\Formato;
use BackedEnum;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Ficha de quem trabalha na cafeteria (fase 21a): dados pessoais, acesso ao sistema e remuneração com vigência.
 */
class ColaboradorResource extends Resource
{
    use SoDono;

    protected static ?string $model = Colaborador::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'Equipe';

    protected static ?string $slug = 'equipe/colaboradores';

    protected static ?string $modelLabel = 'colaborador';

    protected static ?string $pluralModelLabel = 'colaboradores';

    protected static ?string $recordTitleAttribute = 'nome';

    protected static ?int $navigationSort = 1;

    public const FUNCOES = ['Barista', 'Atendimento', 'Caixa', 'Cozinha', 'Confeitaria', 'Limpeza'];

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Pessoa')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('nome')
                            ->label('Nome completo')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('apelido')
                            ->helperText('Como é chamado no dia a dia (aparece na escala).')
                            ->maxLength(60),
                        TextInput::make('funcao')
                            ->label('Função')
                            ->datalist(self::FUNCOES)
                            ->maxLength(60),
                        TextInput::make('telefone')
                            ->tel()
                            ->maxLength(30),
                        TextInput::make('cpf')
                            ->label('CPF')
                            ->mask('999.999.999-99')
                            ->formatStateUsing(fn (?string $state) => filled($state) ? Cpf::formatado($state) : null)
                            ->rules([fn (?Colaborador $record) => function (string $atributo, mixed $valor, Closure $falha) use ($record) {
                                if (blank($valor)) {
                                    return;
                                }

                                if (! Cpf::valido($valor)) {
                                    $falha('CPF inválido.');
                                } elseif (Colaborador::query()->where('cpf', Cpf::digitos($valor))->whereKeyNot($record?->getKey())->exists()) {
                                    $falha('Já existe um colaborador com este CPF.');
                                }
                            }]),
                        TextInput::make('chave_pix')
                            ->label('Chave Pix')
                            ->maxLength(255),
                        TextInput::make('contato_emergencia')
                            ->label('Contato de emergência')
                            ->placeholder('ex.: Maria (mãe) 61 99999-9999')
                            ->columnSpanFull()
                            ->maxLength(255),
                    ]),
                Section::make('Trabalho')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        DatePicker::make('admissao')
                            ->label('Admissão'),
                        DatePicker::make('desligamento')
                            ->afterOrEqual('admissao'),
                        Select::make('user_id')
                            ->label('Acesso ao sistema')
                            ->options(fn () => User::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->unique(ignoreRecord: true)
                            ->validationMessages(['unique' => 'Este usuário já está na ficha de outro colaborador.'])
                            ->helperText('O login é criado em Sistema → Usuários. Vazio = não entra no sistema.'),
                        Toggle::make('ativo')
                            ->default(true)
                            ->inline(false)
                            ->helperText('Desativado sai das listas da equipe; a ficha e o histórico continuam.'),
                    ]),
                Repeater::make('remuneracoes')
                    ->label('Remuneração')
                    ->relationship()
                    ->defaultItems(0)
                    ->reorderable(false)
                    ->addActionLabel('Adicionar remuneração')
                    ->helperText('Uma linha por período. Para reajustar, use "Novo valor" na lista: a linha atual termina na véspera.')
                    ->columns(5)
                    ->columnSpanFull()
                    ->rules([fn () => function (string $atributo, mixed $valor, Closure $falha) {
                        $linhas = collect($valor ?? [])
                            ->filter(fn (array $linha) => filled($linha['forma'] ?? null) && filled($linha['vigencia_inicio'] ?? null))
                            ->map(fn (array $linha) => new DadosRemuneracao(
                                forma: FormaRemuneracao::from($linha['forma']),
                                valor: '0',
                                encargos: '0',
                                vigenciaInicio: CarbonImmutable::parse($linha['vigencia_inicio']),
                                vigenciaFim: filled($linha['vigencia_fim'] ?? null) ? CarbonImmutable::parse($linha['vigencia_fim']) : null,
                            ))
                            ->values()
                            ->all();

                        if (Remuneracoes::sobreposicao($linhas) !== null) {
                            $falha('Os períodos da remuneração se cruzam: cada dia só pode ter um valor.');
                        }
                    }])
                    ->schema([
                        Select::make('forma')
                            ->options(collect(FormaRemuneracao::cases())->mapWithKeys(fn (FormaRemuneracao $forma) => [$forma->value => $forma->rotulo()]))
                            ->default(FormaRemuneracao::Diaria->value)
                            ->selectablePlaceholder(false)
                            ->required(),
                        TextInput::make('valor')
                            ->numeric()
                            ->prefix('R$')
                            ->required()
                            ->rules(['gte:0']),
                        CampoPercentual::make('encargos_percentual')
                            ->label('Encargos')
                            ->default('0')
                            ->required()
                            ->rules(['gte:0'])
                            ->helperText('Registrado (CLT): INSS, FGTS, férias e 13º estimados. Diarista: 0.'),
                        DatePicker::make('vigencia_inicio')
                            ->label('Vigente de')
                            ->default(now())
                            ->required(),
                        DatePicker::make('vigencia_fim')
                            ->label('Até')
                            ->afterOrEqual('vigencia_inicio')
                            ->helperText('Vazio = sem fim.'),
                    ]),
                Textarea::make('observacoes')
                    ->label('Observações')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['remuneracoes', 'usuario']))
            ->defaultSort('nome')
            ->columns([
                TextColumn::make('nome')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Colaborador $record) => $record->apelido),
                TextColumn::make('funcao')
                    ->label('Função')
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('remuneracao')
                    ->label('Remuneração hoje')
                    ->state(fn (Colaborador $record) => self::rotuloRemuneracao($record->remuneracaoEm(today())))
                    ->description(fn (Colaborador $record) => self::rotuloEncargos($record->remuneracaoEm(today())))
                    ->placeholder('sem valor'),
                TextColumn::make('telefone')
                    ->placeholder('—'),
                TextColumn::make('admissao')
                    ->label('Admissão')
                    ->date('d/m/Y')
                    ->sortable()
                    ->description(fn (Colaborador $record) => $record->desligamento ? 'saiu em '.$record->desligamento->format('d/m/Y') : null)
                    ->placeholder('—'),
                TextColumn::make('usuario.name')
                    ->label('Acesso')
                    ->badge()
                    ->color('gray')
                    ->placeholder('sem acesso'),
                IconColumn::make('ativo')
                    ->boolean(),
            ])
            ->filters([
                TernaryFilter::make('ativo')
                    ->default(true),
            ])
            ->recordActions([
                Action::make('novoValor')
                    ->label('Novo valor')
                    ->icon(Heroicon::OutlinedArrowTrendingUp)
                    ->color('gray')
                    ->modalHeading(fn (Colaborador $record) => 'Novo valor para '.$record->nomeCurto())
                    ->modalDescription('A remuneração atual termina na véspera da data informada.')
                    ->fillForm(function (Colaborador $record) {
                        $atual = $record->remuneracaoEm(today());

                        return [
                            'forma' => ($atual?->forma ?? FormaRemuneracao::Diaria)->value,
                            'valor' => $atual?->valor,
                            'encargos_percentual' => CampoPercentual::paraPercentual($atual?->encargos ?? '0'),
                            'vigencia_inicio' => today()->format('Y-m-d'),
                        ];
                    })
                    ->schema([
                        Select::make('forma')
                            ->options(collect(FormaRemuneracao::cases())->mapWithKeys(fn (FormaRemuneracao $forma) => [$forma->value => $forma->rotulo()]))
                            ->selectablePlaceholder(false)
                            ->required(),
                        TextInput::make('valor')->numeric()->prefix('R$')->required()->rules(['gte:0']),
                        CampoPercentual::make('encargos_percentual')->label('Encargos')->required()->rules(['gte:0']),
                        DatePicker::make('vigencia_inicio')->label('A partir de')->required(),
                    ])
                    ->action(function (Colaborador $record, array $data, Action $action) {
                        $inicio = CarbonImmutable::parse($data['vigencia_inicio']);
                        $anteriores = $record->remuneracoes->filter(fn ($linha) => $linha->vigencia_fim === null || $linha->vigencia_fim->gte($inicio));

                        if ($anteriores->contains(fn ($linha) => $linha->vigencia_inicio->gte($inicio))) {
                            Notification::make()
                                ->title('Já existe remuneração começando nesta data ou depois.')
                                ->body('Escolha uma data depois de '.$anteriores->max('vigencia_inicio')->format('d/m/Y').' ou edite a ficha.')
                                ->danger()
                                ->send();
                            $action->halt();
                        }

                        foreach ($anteriores as $linha) {
                            $linha->update(['vigencia_fim' => $inicio->subDay()]);
                        }

                        $record->remuneracoes()->create($data);

                        Notification::make()->title('Novo valor registrado')->success()->send();
                    }),
                EditAction::make(),
                // Quem já tem escala, lançamento ou pagamento é desativado, não excluído
                DeleteAction::make()
                    ->hidden(fn (Colaborador $record) => $record->temHistorico()),
            ]);
    }

    /** "R$ 120,00 / diária" */
    public static function rotuloRemuneracao(?DadosRemuneracao $remuneracao): ?string
    {
        return $remuneracao ? Formato::moeda($remuneracao->valor).' '.$remuneracao->forma->sufixo() : null;
    }

    public static function rotuloEncargos(?DadosRemuneracao $remuneracao): ?string
    {
        return $remuneracao && BigDecimal::of($remuneracao->encargos)->isPositive()
            ? '+ '.Formato::percentual($remuneracao->encargos).' de encargos'
            : null;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageColaboradores::route('/'),
        ];
    }
}
