<?php

namespace App\Filament\Support;

use App\Domain\Custos\Unidade;
use App\Models\CategoriaInsumo;
use App\Models\Insumo;
use App\Services\CadastroInsumoService;
use App\Support\Formato;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;

/**
 * "+" ao lado de um seletor para cadastrar sem sair da tela: insumo (compra, cupom e ficha técnica) e embalagem (compra e cupom).
 * Só o dono cadastra insumos e embalagens.
 */
class CadastroRapido
{
    /**
     * @param  bool  $embalagemObrigatoria  na compra, sim (é ela que se compra); na ficha, opcional (dá para montar a ficha antes de comprar)
     * @param  (Closure(Select): array<string, mixed>)|null  $preencher  sugestão para o formulário (ex.: a linha do cupom)
     * @param  (Closure(Insumo): string|int)|null  $chave  valor da opção criada no seletor (padrão: o id)
     */
    public static function insumo(Select $select, bool $embalagemObrigatoria = true, ?Closure $preencher = null, ?Closure $chave = null): Select
    {
        return $select
            ->createOptionForm(self::camposInsumo($embalagemObrigatoria))
            ->createOptionModalHeading('Cadastrar insumo novo')
            ->createOptionAction(fn (Action $action) => $action
                ->tooltip('Cadastrar insumo novo')
                ->visible(fn () => auth()->user()?->ehDono() ?? false)
                ->fillForm(fn (Select $component) => $preencher
                    ? $preencher($component)
                    : ['categoria_insumo_id' => CategoriaInsumo::query()->where('nome', 'Ingrediente')->value('id')]))
            ->createOptionUsing(function (array $data) use ($chave) {
                $insumo = app(CadastroInsumoService::class)->criarInsumo($data);

                return $chave ? $chave($insumo) : $insumo->getKey();
            });
    }

    /** "+" no seletor de embalagem de uma linha que tem o campo `insumo_id` ao lado. */
    public static function embalagem(Select $select): Select
    {
        return $select
            ->createOptionForm(fn (Get $get) => self::camposEmbalagem(Insumo::find($get('insumo_id'))))
            ->createOptionModalHeading('Cadastrar embalagem')
            ->createOptionAction(fn (Action $action, Get $get) => $action
                ->tooltip('Cadastrar embalagem (outra marca ou tamanho)')
                ->visible((auth()->user()?->ehDono() ?? false) && filled($get('insumo_id'))))
            ->createOptionUsing(fn (array $data, Get $get) => app(CadastroInsumoService::class)
                ->criarEmbalagem(Insumo::findOrFail($get('insumo_id')), $data)
                ->getKey());
    }

    /** @return array<int, mixed> */
    private static function camposInsumo(bool $embalagemObrigatoria): array
    {
        // Embalagem opcional: ou vem completa (nome, quantidade e unidade) ou fica para depois
        $exigeConteudo = fn (Get $get) => $embalagemObrigatoria || filled($get('embalagem_nome'));

        return [
            TextInput::make('nome')
                ->helperText('Genérico, sem marca nem tamanho: "Farinha de trigo". A marca vai na embalagem.')
                ->required()
                ->maxLength(255)
                ->unique('insumos', 'nome'),
            Grid::make(2)->schema([
                Select::make('categoria_insumo_id')
                    ->label('Categoria')
                    ->options(fn () => CategoriaInsumo::query()->orderBy('nome')->pluck('nome', 'id'))
                    ->required(),
                Select::make('unidade_base')
                    ->label('Unidade base')
                    ->options(collect(Unidade::bases())->mapWithKeys(fn (Unidade $unidade) => [$unidade->value => $unidade->value]))
                    ->helperText('Unidade de todos os cálculos de custo (g, ml ou un).')
                    ->required()
                    ->live(),
            ]),
            Grid::make(4)->schema([
                TextInput::make('embalagem_nome')
                    ->label('Embalagem')
                    ->helperText($embalagemObrigatoria ? 'Como vem: Pacote, Caixa…' : 'Opcional: como vem (Pacote, Caixa…).')
                    ->required($embalagemObrigatoria)
                    ->maxLength(255)
                    ->live(onBlur: true),
                TextInput::make('embalagem_marca')
                    ->label('Marca')
                    ->helperText('Fica na embalagem.')
                    ->maxLength(255)
                    ->live(onBlur: true),
                TextInput::make('quantidade_contida')
                    ->label('Contém')
                    ->numeric()
                    ->required($exigeConteudo)
                    ->rules(['nullable', 'gt:0'])
                    ->live(onBlur: true),
                Select::make('unidade_contida')
                    ->label('Unidade')
                    ->options(collect(Unidade::cases())->mapWithKeys(fn (Unidade $unidade) => [$unidade->value => $unidade->value]))
                    ->required($exigeConteudo)
                    ->live()
                    ->rules([
                        fn (Get $get) => function (string $attribute, mixed $value, Closure $fail) use ($get) {
                            if (filled($value) && Unidade::tryFrom((string) $value)?->base()->value !== $get('unidade_base')) {
                                $fail("A unidade da embalagem não combina com a unidade base ({$get('unidade_base')}).");
                            }
                        },
                    ]),
            ]),
            Text::make(fn (Get $get) => self::conferencia($get)),
        ];
    }

    /** @return array<int, mixed> */
    private static function camposEmbalagem(?Insumo $insumo): array
    {
        if ($insumo === null) {
            return [Text::make('Escolha o insumo da linha antes.')];
        }

        return [
            Text::make("Insumo: {$insumo->nome} ({$insumo->unidade_base->value})"),
            Grid::make(4)->schema([
                TextInput::make('nome')
                    ->label('Embalagem')
                    ->helperText('Como vem: Pacote, Caixa…')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->rules([
                        fn (Get $get) => function (string $attribute, mixed $value, Closure $fail) use ($get, $insumo) {
                            if (app(CadastroInsumoService::class)->embalagemExiste($insumo, (string) $value, $get('marca'))) {
                                $fail('Já existe esta embalagem com esta marca.');
                            }
                        },
                    ]),
                TextInput::make('marca')
                    ->maxLength(255)
                    ->live(onBlur: true),
                TextInput::make('quantidade_contida')
                    ->label('Contém')
                    ->numeric()
                    ->required()
                    ->rules(['gt:0'])
                    ->live(onBlur: true),
                Select::make('unidade_contida')
                    ->label('Unidade')
                    ->options(collect(Unidade::compativeisCom($insumo->unidade_base))->mapWithKeys(fn (Unidade $unidade) => [$unidade->value => $unidade->value]))
                    ->default($insumo->unidade_base->value)
                    ->required()
                    ->live(),
            ]),
            Text::make(fn (Get $get) => self::conferencia($get, 'nome', 'marca')),
        ];
    }

    private static function conferencia(Get $get, string $nome = 'embalagem_nome', string $marca = 'embalagem_marca'): ?string
    {
        if (blank($get($nome)) || blank($get('quantidade_contida')) || blank($get('unidade_contida'))) {
            return null;
        }

        return 'Conferência: 1 '.$get($nome).(filled($get($marca)) ? ' · '.$get($marca) : '')
            .' = '.Formato::quantidade((string) $get('quantidade_contida')).' '.$get('unidade_contida');
    }
}
