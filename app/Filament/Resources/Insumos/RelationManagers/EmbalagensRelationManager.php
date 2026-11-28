<?php

namespace App\Filament\Resources\Insumos\RelationManagers;

use App\Domain\Custos\DadosEmbalagem;
use App\Domain\Custos\Unidade;
use App\Models\Embalagem;
use App\Models\Insumo;
use App\Services\CustoInsumoService;
use Closure;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

/**
 * @property Insumo $ownerRecord
 */
class EmbalagensRelationManager extends RelationManager
{
    protected static string $relationship = 'embalagens';

    protected static ?string $title = 'Embalagens de compra';

    protected static ?string $modelLabel = 'embalagem';

    protected static ?string $pluralModelLabel = 'embalagens';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('nome')
                    ->required()
                    ->maxLength(255)
                    ->placeholder('Pacote, Caixa, Sachê, Fardo…')
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get) => $rule
                        ->where('insumo_id', $this->ownerRecord->id)
                        ->where('marca', filled($get('marca')) ? $get('marca') : null))
                    ->validationMessages(['unique' => 'Já existe esta embalagem com esta marca.'])
                    ->live(onBlur: true),
                TextInput::make('marca')
                    ->maxLength(255)
                    ->placeholder('Nestlé, União…')
                    ->helperText('A marca é da embalagem: o mesmo insumo pode ter embalagens de marcas diferentes.')
                    ->dehydrateStateUsing(fn (?string $state) => filled($state) ? trim($state) : null)
                    ->live(onBlur: true),
                ToggleButtons::make('tipo_conteudo')
                    ->label('Contém')
                    ->options(['unidade' => 'Unidade base', 'embalagem' => 'Outra embalagem'])
                    ->default('unidade')
                    ->inline()
                    ->live()
                    ->dehydrated(false)
                    ->afterStateHydrated(fn (ToggleButtons $component, ?Embalagem $record) => $component->state($record?->embalagem_filha_id ? 'embalagem' : 'unidade')),
                TextInput::make('quantidade_contida')
                    ->label('Quantidade')
                    ->numeric()
                    ->rules(['nullable', 'gt:0'])
                    ->live(onBlur: true)
                    ->helperText('Deixe vazio se ainda não sabe: a embalagem fica pendente e não pode ser usada em compras.'),
                Select::make('unidade_contida')
                    ->label('Unidade')
                    ->options(fn () => collect(Unidade::compativeisCom($this->ownerRecord->unidade_base))
                        ->mapWithKeys(fn (Unidade $u) => [$u->value => $u->value]))
                    ->default(fn () => $this->ownerRecord->unidade_base->value)
                    ->required(fn (Get $get) => $get('tipo_conteudo') === 'unidade')
                    ->visible(fn (Get $get) => $get('tipo_conteudo') === 'unidade')
                    ->live()
                    ->rules([fn (Get $get, ?Embalagem $record) => $this->regraEstrutura($get, $record)]),
                Select::make('embalagem_filha_id')
                    ->label('Embalagem contida')
                    ->options(fn (?Embalagem $record) => $this->ownerRecord->embalagens()
                        ->when($record, fn ($query) => $query->whereKeyNot($record->id))
                        ->get()
                        ->mapWithKeys(fn (Embalagem $embalagem) => [$embalagem->id => $embalagem->nome.($embalagem->marca ? " · {$embalagem->marca}" : '')]))
                    ->required(fn (Get $get) => $get('tipo_conteudo') === 'embalagem')
                    ->visible(fn (Get $get) => $get('tipo_conteudo') === 'embalagem')
                    ->live()
                    ->rules([fn (Get $get, ?Embalagem $record) => $this->regraEstrutura($get, $record)]),
                Text::make(fn (Get $get, ?Embalagem $record) => app(CustoInsumoService::class)
                    ->fraseConferencia($this->ownerRecord, $this->candidata($get, $record)))
                    ->columnSpanFull(),
                Toggle::make('padrao_compra')
                    ->label('Padrão nas compras')
                    ->helperText('Pré-selecionada ao lançar uma compra deste insumo.'),
                Toggle::make('ativo')
                    ->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nome')
            ->columns([
                TextColumn::make('nome'),
                TextColumn::make('marca')
                    ->placeholder('—'),
                TextColumn::make('conferencia')
                    ->label('Conteúdo')
                    ->state(fn (Embalagem $record) => $record->fraseConferencia())
                    ->badge(fn (Embalagem $record) => $record->pendente())
                    ->color(fn (Embalagem $record) => $record->pendente() ? 'warning' : null),
                IconColumn::make('padrao_compra')
                    ->label('Padrão')
                    ->boolean(),
                ToggleColumn::make('ativo'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->mutateDataUsing(fn (array $data) => $this->normalizar($data)),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateDataUsing(fn (array $data) => $this->normalizar($data)),
                // Em uso (compra ou dentro de outra embalagem): só desativar
                DeleteAction::make()
                    ->hidden(fn (Embalagem $record) => $record->emUso()),
            ]);
    }

    /** Grava só o campo do tipo escolhido (unidade ou embalagem filha). */
    private function normalizar(array $data): array
    {
        // O campo escondido não vem em $data; zera explicitamente para não sobrar o valor antigo na edição
        if (! empty($data['embalagem_filha_id'])) {
            $data['unidade_contida'] = null;
        } else {
            $data['embalagem_filha_id'] = null;
        }

        $data['quantidade_contida'] = ($data['quantidade_contida'] ?? '') === '' ? null : $data['quantidade_contida'];

        return $data;
    }

    private function candidata(Get $get, ?Embalagem $record): DadosEmbalagem
    {
        $porEmbalagem = $get('tipo_conteudo') === 'embalagem';

        return new DadosEmbalagem(
            id: $record?->id ?? 'nova',
            nome: (string) ($get('nome') ?: 'Embalagem'),
            quantidadeContida: filled($get('quantidade_contida')) ? (string) $get('quantidade_contida') : null,
            unidadeContida: $porEmbalagem ? null : Unidade::tryFrom((string) $get('unidade_contida')),
            filhaId: $porEmbalagem ? ($get('embalagem_filha_id') ?: null) : null,
        );
    }

    /** Ciclo, profundidade e unidade incompatível, validados pelo domínio. */
    private function regraEstrutura(Get $get, ?Embalagem $record): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($get, $record) {
            $candidata = $this->candidata($get, $record);

            if ($candidata->unidadeContida === null && $candidata->filhaId === null) {
                return; // "obrigatório" já cobre
            }

            if ($erro = app(CustoInsumoService::class)->validarEmbalagem($this->ownerRecord, $candidata)) {
                $fail($erro);
            }
        };
    }
}
