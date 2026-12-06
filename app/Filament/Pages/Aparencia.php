<?php

namespace App\Filament\Pages;

use App\Filament\Support\SoDono;
use App\Models\Configuracao;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Visual do sistema inteiro (Gestão e PDV): neo brutalista (padrão), Bauhaus ou Clean. Só muda o CSS;
 * a impressão de 58 mm e o cardápio impresso ficam como estão.
 */
class Aparencia extends Page
{
    use SoDono;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static string|UnitEnum|null $navigationGroup = 'Sistema';

    protected static ?string $navigationLabel = 'Aparência';

    protected static ?string $title = 'Aparência';

    protected static ?string $slug = 'sistema/aparencia';

    protected static ?int $navigationSort = 7;

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([Configuracao::TEMA => Configuracao::tema()]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Tema')
                    ->description('Vale para todo mundo, na Gestão e no PDV. Muda só o visual: telas, regras e números continuam iguais. A impressão de 58 mm e o cardápio impresso não mudam.')
                    ->schema([
                        Radio::make(Configuracao::TEMA)
                            ->hiddenLabel()
                            ->options(Configuracao::TEMAS)
                            ->required(),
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
        $tema = $this->form->getState()[Configuracao::TEMA];

        Configuracao::definir(Configuracao::TEMA, $tema);

        Notification::make()->success()->title('Tema salvo: '.str(Configuracao::TEMAS[$tema])->before(' (')->toString())->send();

        // recarrega para trocar a folha de estilo
        $this->redirect(static::getUrl());
    }
}
