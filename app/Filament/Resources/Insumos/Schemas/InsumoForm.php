<?php

namespace App\Filament\Resources\Insumos\Schemas;

use App\Domain\Custos\SugestaoEmbalagem;
use App\Domain\Custos\SugestorEmbalagem;
use App\Domain\Custos\Unidade;
use App\Models\Configuracao;
use App\Models\Insumo;
use App\Support\Formato;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class InsumoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('nome')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->live(onBlur: true)
                            ->columnSpanFull(),
                        Checkbox::make('criar_embalagem_sugerida')
                            ->label(fn (Get $get) => 'Criar a embalagem sugerida pelo nome: '.self::sugestao($get)?->descricao())
                            ->helperText('Confira antes de salvar; dá para editar depois na lista de embalagens.')
                            ->default(true)
                            ->dehydrated(false)
                            ->visible(fn (Get $get, string $operation) => $operation === 'create' && self::sugestao($get) !== null)
                            ->columnSpanFull(),
                        // A marca é da embalagem: aqui só vai para a embalagem sugerida pelo nome
                        TextInput::make('marca_embalagem')
                            ->label('Marca da embalagem')
                            ->maxLength(255)
                            ->dehydrated(false)
                            ->visible(fn (Get $get, string $operation) => $operation === 'create' && self::sugestao($get) !== null)
                            ->columnSpanFull(),
                        Select::make('categoria_insumo_id')
                            ->label('Categoria')
                            ->relationship('categoria', 'nome')
                            ->required()
                            ->preload()
                            ->searchable()
                            ->createOptionForm([
                                TextInput::make('nome')->required()->unique('categorias_insumo', 'nome'),
                            ]),
                        Select::make('unidade_base')
                            ->label('Unidade base')
                            ->options(collect(Unidade::bases())->mapWithKeys(fn (Unidade $u) => [$u->value => $u->value]))
                            ->required()
                            ->live()
                            ->helperText('Unidade usada em todos os cálculos de custo (g, ml ou un).')
                            ->disabled(fn (?Insumo $record) => $record !== null && ($record->embalagens()->exists() || $record->usadoEmFicha()))
                            ->hint(fn (?Insumo $record) => $record !== null && ($record->embalagens()->exists() || $record->usadoEmFicha()) ? 'Fixa: o insumo já tem embalagens ou é usado em fichas' : null),
                        Toggle::make('ativo')
                            ->default(true)
                            ->inline(false),
                        Text::make(fn (?Insumo $record) => $record === null ? null : self::descricaoCusto($record))
                            ->visible(fn (?Insumo $record) => $record !== null)
                            ->columnSpanFull(),
                        Textarea::make('observacoes')
                            ->label('Observações')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    /** Sugestão do nome, só se a unidade sugerida for compatível com a unidade base escolhida. */
    public static function sugestao(Get $get): ?SugestaoEmbalagem
    {
        $sugestao = SugestorEmbalagem::sugerir((string) $get('nome'));
        $base = Unidade::tryFrom((string) $get('unidade_base'));

        if ($sugestao === null || ($base !== null && $sugestao->unidade->base() !== $base)) {
            return null;
        }

        return $sugestao;
    }

    public static function descricaoCusto(Insumo $insumo): string
    {
        if ($insumo->custoIncompleto()) {
            return 'Custo atual: incompleto — registre uma compra (com embalagem de conteúdo informado) ou um custo projetado em Atualizar preços.';
        }

        if ($insumo->usaCustoProjetado()) {
            return 'Custo atual: projetado (ainda sem compra) — '.Formato::moeda($insumo->preco_projetado)
                .($insumo->embalagemProjetada ? ' por '.$insumo->embalagemProjetada->rotulo() : '')
                .' = '.Formato::moeda($insumo->custo_unitario_atual, 6).' / '.$insumo->unidade_base->value.'. A primeira compra substitui.';
        }

        return 'Custo atual ('.mb_strtolower(Configuracao::politicaCusto()->rotulo()).'): '.Formato::moeda($insumo->custo_unitario_atual, 6).' / '.$insumo->unidade_base->value;
    }
}
