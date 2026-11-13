<?php

namespace App\Filament\Resources\RegistrosAtividade;

use App\Filament\Resources\RegistrosAtividade\Pages\ListRegistrosAtividade;
use App\Filament\Support\SoDono;
use App\Models\RegistroAtividade;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Registro de ações (só leitura): quem fez o quê e quando, com os campos alterados.
 */
class RegistroAtividadeResource extends Resource
{
    use SoDono;

    protected static ?string $model = RegistroAtividade::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Sistema';

    protected static ?string $slug = 'sistema/registro';

    protected static ?string $navigationLabel = 'Registro de ações';

    protected static ?string $modelLabel = 'registro';

    protected static ?string $pluralModelLabel = 'registro de ações';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Quando')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Quem')
                    ->placeholder('Sistema'),
                TextColumn::make('acao')
                    ->label('Ação')
                    ->badge()
                    ->state(fn (RegistroAtividade $record) => $record->rotuloAcao())
                    ->color(fn (RegistroAtividade $record) => match ($record->acao) {
                        'criou' => 'success',
                        'excluiu', 'falha_login' => 'danger',
                        'alterou' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('descricao')
                    ->label('O quê')
                    ->wrap()
                    ->searchable()
                    ->description(fn (RegistroAtividade $record) => self::textoAlteracoes($record)),
                TextColumn::make('ip')
                    ->label('IP')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('user_id')
                    ->label('Quem')
                    ->relationship('user', 'name'),
                SelectFilter::make('acao')
                    ->label('Ação')
                    ->options(RegistroAtividade::ACOES),
                SelectFilter::make('modelo')
                    ->label('Cadastro')
                    ->options(RegistroAtividade::MODELOS),
                Filter::make('periodo')
                    ->schema([
                        DatePicker::make('de')->label('De'),
                        DatePicker::make('ate')->label('Até'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['de'] ?? null, fn (Builder $q, $de) => $q->whereDate('created_at', '>=', $de))
                        ->when($data['ate'] ?? null, fn (Builder $q, $ate) => $q->whereDate('created_at', '<=', $ate)))
                    ->indicateUsing(fn (array $data) => array_filter([
                        ($data['de'] ?? null) ? 'De '.date('d/m/Y', strtotime($data['de'])) : null,
                        ($data['ate'] ?? null) ? 'Até '.date('d/m/Y', strtotime($data['ate'])) : null,
                    ])),
                // Preenchido pelo link "Histórico" de cada linha
                Filter::make('registro')
                    ->schema([
                        Hidden::make('modelo'),
                        Hidden::make('modelo_id'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query->when(
                        filled($data['modelo'] ?? null) && filled($data['modelo_id'] ?? null),
                        fn (Builder $q) => $q->where('modelo', $data['modelo'])->where('modelo_id', $data['modelo_id']),
                    ))
                    ->indicateUsing(fn (array $data) => filled($data['modelo'] ?? null) && filled($data['modelo_id'] ?? null)
                        ? 'Histórico de '.(RegistroAtividade::MODELOS[$data['modelo']] ?? $data['modelo']).' nº '.$data['modelo_id']
                        : null),
            ])
            ->recordActions([
                Action::make('historico')
                    ->label('Histórico')
                    ->icon(Heroicon::OutlinedClock)
                    ->visible(fn (RegistroAtividade $record) => $record->modelo !== null)
                    ->url(fn (RegistroAtividade $record) => self::getUrl('index', [
                        'filters' => ['registro' => ['modelo' => $record->modelo, 'modelo_id' => $record->modelo_id]],
                    ])),
            ]);
    }

    /** "preco_venda: 3.25 → 3.50 · ativo: sim → não" */
    public static function textoAlteracoes(RegistroAtividade $registro): ?string
    {
        if (! $registro->alteracoes) {
            return null;
        }

        return collect($registro->alteracoes)
            ->map(fn (array $valores, string $campo) => str_replace('_', ' ', $campo).': '.match ($registro->acao) {
                'criou' => (string) $valores[1],
                'excluiu' => (string) $valores[0],
                default => ($valores[0] ?? '—').' → '.($valores[1] ?? '—'),
            })
            ->join(' · ');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRegistrosAtividade::route('/'),
        ];
    }
}
