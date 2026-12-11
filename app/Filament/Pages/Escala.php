<?php

namespace App\Filament\Pages;

use App\Domain\Equipe\Presenca;
use App\Models\Colaborador;
use App\Models\EscalaTurno;
use App\Services\EquipeService;
use App\Support\Formato;
use BackedEnum;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use Livewire\Attributes\Url;
use LogicException;
use UnitEnum;

/**
 * Escala da semana (fase 21c): turnos por pessoa e dia, com o ponto (trabalhou / faltou / horas reais).
 * O dono monta e confere; o colaborador só consulta (sem custos).
 */
class Escala extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Equipe';

    protected static ?string $title = 'Escala da semana';

    protected static ?string $navigationLabel = 'Escala';

    protected static ?string $slug = 'equipe/escala';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.escala';

    /** Qualquer dia da semana mostrada ("Y-m-d"); a tela usa a segunda-feira dela. */
    #[Url]
    public ?string $semana = null;

    public function mount(): void
    {
        $this->semana ??= today()->toDateString();
    }

    public function inicio(): CarbonImmutable
    {
        $dia = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $this->semana) ? CarbonImmutable::parse($this->semana) : CarbonImmutable::today();

        return EquipeService::inicioSemana($dia);
    }

    public function mudarSemana(int $semanas): void
    {
        $this->semana = $this->inicio()->addWeeks($semanas)->toDateString();
    }

    public static function podeEditar(): bool
    {
        return auth()->user()?->ehDono() ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('copiarSemana')
                ->label('Copiar semana anterior')
                ->icon(Heroicon::OutlinedDocumentDuplicate)
                ->color('gray')
                ->visible(self::podeEditar())
                ->requiresConfirmation()
                ->modalDescription(fn () => 'Copia os turnos de '.$this->inicio()->subWeek()->format('d/m').' a '.$this->inicio()->subDay()->format('d/m').' para esta semana, sem o ponto. O que já existe igual não é repetido.')
                ->action(function () {
                    $criados = app(EquipeService::class)->copiarSemana($this->inicio()->subWeek(), $this->inicio());
                    Notification::make()->success()->title($criados > 0 ? "{$criados} turno(s) copiado(s)" : 'Nada para copiar')->send();
                }),
            Action::make('conferirDia')
                ->label('Conferir dia')
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color('gray')
                ->visible(self::podeEditar())
                ->modalDescription('Marca como "trabalhou", com as horas da escala, todos os turnos ainda a conferir do dia. Depois, corrija só as faltas e as horas diferentes.')
                ->fillForm(['dia' => today()->toDateString()])
                ->schema([DatePicker::make('dia')->required()])
                ->action(function (array $data) {
                    try {
                        $conferidos = app(EquipeService::class)->conferirDia(CarbonImmutable::parse($data['dia']));
                    } catch (LogicException $erro) {
                        Notification::make()->danger()->title($erro->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title($conferidos > 0 ? "{$conferidos} turno(s) conferido(s)" : 'Nenhum turno a conferir nesse dia')->send();
                }),
            $this->novoTurnoAction()->label('Novo turno')->icon(Heroicon::OutlinedPlus),
        ];
    }

    public function novoTurnoAction(): Action
    {
        return Action::make('novoTurno')
            ->label('+')
            ->visible(self::podeEditar())
            ->modalHeading('Novo turno')
            ->fillForm(fn (array $arguments) => [
                'colaborador_id' => $arguments['colaborador'] ?? null,
                'dias' => isset($arguments['data']) ? [$arguments['data']] : [],
                'inicio' => '08:00',
                'fim' => '14:00',
                'intervalo_minutos' => 0,
            ])
            ->schema([
                Select::make('colaborador_id')
                    ->label('Colaborador')
                    ->options(fn () => Colaborador::query()->where('ativo', true)->orderBy('nome')->get()->mapWithKeys(fn (Colaborador $c) => [$c->id => $c->nomeCurto()])->all())
                    ->required(),
                CheckboxList::make('dias')
                    ->label('Dias')
                    ->options(fn () => collect(range(0, 6))->mapWithKeys(fn (int $i) => [
                        $this->inicio()->addDays($i)->toDateString() => self::rotuloDia($this->inicio()->addDays($i)),
                    ])->all())
                    ->columns(4)
                    ->required()
                    ->helperText('Marque vários para repetir o mesmo horário.'),
                ...self::camposHorario(),
            ])
            ->action(function (array $data) {
                try {
                    foreach ($data['dias'] as $dia) {
                        EscalaTurno::query()->create([...Arr::except($data, ['dias']), 'data' => $dia]);
                    }
                } catch (LogicException $erro) {
                    Notification::make()->danger()->title($erro->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title(count($data['dias']).' turno(s) na escala')->send();
            });
    }

    public function editarTurnoAction(): Action
    {
        return Action::make('editarTurno')
            ->visible(self::podeEditar())
            ->modalHeading(fn (array $arguments) => ($turno = EscalaTurno::with('colaborador')->find($arguments['turno'] ?? null))
                ? $turno->colaborador->nomeCurto().' — '.self::rotuloDia(CarbonImmutable::parse($turno->data))
                : 'Turno')
            ->fillForm(fn (array $arguments) => EscalaTurno::findOrFail($arguments['turno'])->only(['inicio', 'fim', 'intervalo_minutos', 'presenca', 'horas_reais', 'observacao']))
            ->schema([
                ...self::camposHorario(),
                Grid::make(2)->schema([
                    Select::make('presenca')
                        ->label('Ponto')
                        ->options(collect(Presenca::cases())->mapWithKeys(fn (Presenca $p) => [$p->value => $p->rotulo()]))
                        ->placeholder('A conferir'),
                    TextInput::make('horas_reais')
                        ->label('Horas reais')
                        ->numeric()
                        ->rules(['nullable', 'gte:0', 'lte:24'])
                        ->suffix('h')
                        ->helperText('Vazio = as horas da escala.'),
                ]),
            ])
            ->extraModalFooterActions(fn (Action $action) => [
                $action->makeModalSubmitAction('excluir', arguments: ['excluir' => true])
                    ->label('Excluir turno')
                    ->color('danger'),
            ])
            ->action(function (array $data, array $arguments) {
                $turno = EscalaTurno::findOrFail($arguments['turno']);

                try {
                    if ($arguments['excluir'] ?? false) {
                        $turno->delete();
                        Notification::make()->success()->title('Turno excluído')->send();

                        return;
                    }

                    $turno->update($data);
                } catch (LogicException $erro) {
                    Notification::make()->danger()->title($erro->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title('Turno salvo')->send();
            });
    }

    /** @return list<Component> */
    private static function camposHorario(): array
    {
        return [
            Grid::make(3)->schema([
                TextInput::make('inicio')->label('Início')->type('time')->required()->live(onBlur: true),
                TextInput::make('fim')->label('Fim')->type('time')->required()->live(onBlur: true),
                TextInput::make('intervalo_minutos')
                    ->label('Intervalo')
                    ->integer()
                    ->minValue(0)
                    ->default(0)
                    ->suffix('min')
                    ->live(onBlur: true)
                    ->helperText(fn (Get $get) => ($horas = EquipeService::horasDoHorario($get('inicio'), $get('fim'), $get('intervalo_minutos')))
                        ? '= '.Formato::quantidade($horas).' h'
                        : 'Intervalo maior que o turno.')
                    ->rules([fn (Get $get) => function (string $atributo, mixed $valor, Closure $falha) use ($get) {
                        if (filled($get('inicio')) && filled($get('fim')) && EquipeService::horasDoHorario($get('inicio'), $get('fim'), $valor) === null) {
                            $falha('O intervalo precisa ser menor que o turno.');
                        }
                    }]),
            ]),
            TextInput::make('observacao')->label('Observação')->placeholder('ex.: abre a loja, troca com a Ana')->maxLength(255),
        ];
    }

    /** "seg 14/12" */
    public static function rotuloDia(CarbonImmutable $dia): string
    {
        return ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'][$dia->dayOfWeek].' '.$dia->format('d/m');
    }

    protected function getViewData(): array
    {
        $inicio = $this->inicio();
        $servico = app(EquipeService::class);
        $colaboradores = $servico->colaboradoresDaSemana($inicio);
        $dono = self::podeEditar();

        return [
            'inicio' => $inicio,
            'dias' => collect(range(0, 6))->map(fn (int $i) => $inicio->addDays($i)),
            'linhas' => $colaboradores->map(fn (Colaborador $c) => [
                'colaborador' => $c,
                'porDia' => $c->turnos->groupBy(fn (EscalaTurno $t) => $t->data->toDateString()),
                'horas' => $c->turnos->filter(fn (EscalaTurno $t) => $t->presenca !== Presenca::Faltou)->reduce(fn ($soma, EscalaTurno $t) => $soma->plus($t->horasTrabalhadas()), BigDecimal::zero()),
                'custo' => $dono ? $servico->custoTurnos($c, $c->turnos) : null,
            ]),
            'dono' => $dono,
        ];
    }
}
