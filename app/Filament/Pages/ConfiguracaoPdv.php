<?php

namespace App\Filament\Pages;

use App\Filament\Support\CampoPercentual;
use App\Filament\Support\SoDono;
use App\Models\Configuracao;
use App\Models\MeioPagamento;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Liga e configura o PDV. Desligado, o PDV some do menu e o resto do sistema fica como antes.
 */
class ConfiguracaoPdv extends Page
{
    use SoDono;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|UnitEnum|null $navigationGroup = 'Sistema';

    protected static ?string $navigationLabel = 'Configuração do PDV';

    protected static ?string $title = 'Configuração do PDV';

    protected static ?string $slug = 'sistema/pdv';

    protected static ?int $navigationSort = 5;

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            Configuracao::PDV_ATIVO => Configuracao::pdvAtivo(),
            Configuracao::PDV_MEIO_DINHEIRO_ID => Configuracao::valor(Configuracao::PDV_MEIO_DINHEIRO_ID),
            Configuracao::PDV_DESCONTO_MAX_COLABORADOR => Configuracao::valor(Configuracao::PDV_DESCONTO_MAX_COLABORADOR),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('PDV (venda no balcão)')
                    ->description('Controle interno, não fiscal. Ao fechar o caixa, o PDV lança o fechamento do dia.')
                    ->columns(2)
                    ->schema([
                        Toggle::make(Configuracao::PDV_ATIVO)
                            ->label('Usar o PDV')
                            ->helperText('Desligado, o caixa e a tela de venda somem do menu. Vendas já feitas continuam guardadas.')
                            ->live()
                            ->columnSpanFull(),
                        Select::make(Configuracao::PDV_MEIO_DINHEIRO_ID)
                            ->label('Meio de pagamento que é o dinheiro')
                            ->options(fn () => MeioPagamento::query()->where('ativo', true)->orderBy('nome')->pluck('nome', 'id'))
                            ->helperText('Só ele aceita troco e entra na conferência da gaveta.')
                            ->required(fn (Get $get) => (bool) $get(Configuracao::PDV_ATIVO)),
                        CampoPercentual::make(Configuracao::PDV_DESCONTO_MAX_COLABORADOR)
                            ->label('Desconto máximo do colaborador')
                            ->helperText('Sobre o valor da venda, cortesia incluída. Acima disso, só o dono.')
                            ->required()
                            ->minValue(0)
                            ->maxValue(100),
                        Text::make('Cancelar venda já paga é sempre só do dono.')
                            ->columnSpanFull(),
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

        Configuracao::definir(Configuracao::PDV_ATIVO, $estado[Configuracao::PDV_ATIVO] ? '1' : '0');
        Configuracao::definir(Configuracao::PDV_MEIO_DINHEIRO_ID, blank($estado[Configuracao::PDV_MEIO_DINHEIRO_ID]) ? null : (string) $estado[Configuracao::PDV_MEIO_DINHEIRO_ID]);
        Configuracao::definir(Configuracao::PDV_DESCONTO_MAX_COLABORADOR, (string) $estado[Configuracao::PDV_DESCONTO_MAX_COLABORADOR]);

        Notification::make()->success()->title('Configuração do PDV salva')->send();

        // o menu muda ao ligar/desligar
        $this->redirect(static::getUrl());
    }
}
