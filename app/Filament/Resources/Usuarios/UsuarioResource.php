<?php

namespace App\Filament\Resources\Usuarios;

use App\Filament\Resources\Usuarios\Pages\ManageUsuarios;
use App\Filament\Support\SoDono;
use App\Models\RegistroAtividade;
use App\Models\User;
use App\Support\Perfil;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Quem acessa o sistema: dono (tudo) ou colaborador (dia a dia). A própria senha muda em "Perfil".
 */
class UsuarioResource extends Resource
{
    use SoDono;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Sistema';

    protected static ?string $slug = 'sistema/usuarios';

    protected static ?string $modelLabel = 'usuário';

    protected static ?string $pluralModelLabel = 'usuários';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nome')
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label('E-mail (login)')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true),
                TextInput::make('password')
                    ->label('Senha')
                    ->password()
                    ->revealable()
                    ->minLength(8)
                    ->required(fn (?User $record) => $record === null)
                    ->dehydrated(fn (?string $state) => filled($state))
                    ->helperText(fn (?User $record) => $record ? 'Em branco = mantém a senha atual.' : null),
                Select::make('perfil')
                    ->options(collect(Perfil::cases())->mapWithKeys(fn (Perfil $perfil) => [$perfil->value => $perfil->rotulo()]))
                    ->default(Perfil::Colaborador->value)
                    ->selectablePlaceholder(false)
                    ->required()
                    ->live()
                    ->helperText(fn (?string $state) => Perfil::tryFrom((string) $state)?->descricao())
                    ->rules([fn (?User $record) => function (string $atributo, mixed $valor, Closure $falha) use ($record) {
                        if ($record?->ehDono() && $valor !== Perfil::Dono->value && ! User::outroDonoAtivo($record)) {
                            $falha('Precisa haver pelo menos um dono ativo.');
                        }
                    }]),
                Toggle::make('ativo')
                    ->default(true)
                    ->helperText('Desativado não entra no sistema; o histórico dele continua no registro de ações.')
                    ->rules([fn (?User $record) => function (string $atributo, mixed $valor, Closure $falha) use ($record) {
                        if ($valor || ! $record) {
                            return;
                        }

                        if ($record->is(auth()->user())) {
                            $falha('Você não pode desativar a si mesmo.');
                        } elseif ($record->ehDono() && ! User::outroDonoAtivo($record)) {
                            $falha('Precisa haver pelo menos um dono ativo.');
                        }
                    }]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nome')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('E-mail'),
                TextColumn::make('perfil')
                    ->badge()
                    ->state(fn (User $record) => $record->perfil->rotulo())
                    ->color(fn (User $record) => $record->ehDono() ? 'primary' : 'gray'),
                IconColumn::make('ativo')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label('Desde')
                    ->date('d/m/Y'),
            ])
            ->recordActions([
                EditAction::make(),
                // Quem já fez algo no sistema é desativado, não excluído (o registro de ações guarda quem fez)
                DeleteAction::make()
                    ->hidden(fn (User $record) => $record->is(auth()->user())
                        || RegistroAtividade::query()->where('user_id', $record->id)->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsuarios::route('/'),
        ];
    }
}
