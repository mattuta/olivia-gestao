<?php

namespace App\Filament\Pages;

use App\Domain\Custos\CalculadoraCustoInsumo;
use App\Filament\Resources\Compras\Pages\AvisaAltaDeCusto;
use App\Filament\Support\SoDono;
use App\Models\CategoriaInsumo;
use App\Models\Compra;
use App\Models\Embalagem;
use App\Models\Fornecedor;
use App\Models\Insumo;
use App\Services\CustoInsumoService;
use App\Support\Formato;
use BackedEnum;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Lista de todos os insumos para lançar o preço logo depois de comprar: as linhas preenchidas viram uma compra
 * (o custo e as fichas seguem pela compra, como sempre). Insumo ainda não comprado recebe um custo projetado.
 */
class AtualizarPrecos extends Page
{
    use AvisaAltaDeCusto;
    use SoDono;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static ?string $title = 'Atualizar preços';

    protected static ?string $slug = 'atualizar-precos';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.atualizar-precos';

    public string $data = '';

    public ?string $fornecedorId = null;

    public string $busca = '';

    public ?string $categoriaId = null;

    public bool $soSemCompra = false;

    /**
     * insumo_id → embalagem_id, preco (por embalagem), qtd (embalagens; vazio = 1) e comprei (insumo sem compra:
     * marcado = compra de verdade; desmarcado = custo projetado).
     *
     * @var array<int|string, array{embalagem_id: ?string, preco: ?string, qtd: ?string, comprei: bool}>
     */
    public array $linhas = [];

    /** @var ?Collection<int, Insumo> */
    private ?Collection $insumosCarregados = null;

    public function mount(): void
    {
        $this->data = today()->toDateString();
        $this->carregarLinhas();
    }

    public function registrar(CustoInsumoService $servico): void
    {
        $this->resetErrorBag();
        $insumos = $this->insumos()->keyBy('id');
        $compra = $projetar = $limpar = [];

        foreach ($this->linhas as $id => $linha) {
            $insumo = $insumos[$id] ?? null;
            if ($insumo === null) {
                continue;
            }

            $preco = trim(str_replace(',', '.', (string) ($linha['preco'] ?? '')));
            $projetado = ! $insumo->compra_itens_exists && ! ($linha['comprei'] ?? false);

            if ($preco === '') {
                if ($projetado && $insumo->custo_projetado !== null) {
                    $limpar[] = $insumo;
                }

                continue;
            }

            $embalagem = $insumo->embalagens->firstWhere('id', (int) ($linha['embalagem_id'] ?? 0));
            $qtd = trim(str_replace(',', '.', (string) ($linha['qtd'] ?? '')));
            $qtd = $qtd === '' ? '1' : $qtd;

            if (! is_numeric($preco) || BigDecimal::of($preco)->isNegative()) {
                $this->addError("linhas.{$id}.preco", 'Preço inválido.');
            } elseif ($embalagem === null || $embalagem->pendente()) {
                $this->addError("linhas.{$id}.preco", 'Escolha uma embalagem com conteúdo.');
            } elseif (! $projetado && (! is_numeric($qtd) || ! BigDecimal::of($qtd)->isPositive())) {
                $this->addError("linhas.{$id}.preco", 'Quantidade inválida.');
            } elseif ($projetado) {
                // Só grava se mudou: a tela já vem com o projetado atual preenchido
                $igual = $insumo->preco_projetado !== null
                    && BigDecimal::of($insumo->preco_projetado)->isEqualTo($preco)
                    && (int) $insumo->embalagem_projetada_id === $embalagem->id;
                if (! $igual) {
                    $projetar[] = [$insumo, $embalagem, $preco];
                }
            } else {
                $compra[] = [$insumo, $embalagem, $preco, $qtd];
            }
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            Notification::make()->danger()->title('Confira as linhas marcadas em vermelho.')->send();

            return;
        }

        if ($compra === [] && $projetar === [] && $limpar === []) {
            Notification::make()->warning()->title('Nada para registrar: preencha o preço de algum insumo.')->send();

            return;
        }

        $registrada = DB::transaction(function () use ($compra, $projetar, $limpar, $servico) {
            $registrada = null;

            if ($compra !== []) {
                $registrada = Compra::query()->create([
                    'data' => $this->data ?: today()->toDateString(),
                    'fornecedor_id' => $this->fornecedorId ?: null,
                    'observacoes' => 'Lançada em Atualizar preços',
                ]);

                foreach ($compra as [$insumo, $embalagem, $preco, $qtd]) {
                    $registrada->itens()->create([
                        'insumo_id' => $insumo->id,
                        'embalagem_id' => $embalagem->id,
                        'qtd_embalagens' => $qtd,
                        'preco_total' => (string) CalculadoraCustoInsumo::precoTotal($qtd, $preco, true),
                    ]);
                }
            }

            foreach ($projetar as [$insumo, $embalagem, $preco]) {
                $servico->definirCustoProjetado($insumo, $embalagem, $preco);
            }

            foreach ($limpar as $insumo) {
                $servico->definirCustoProjetado($insumo, null, null);
            }

            return $registrada;
        });

        Notification::make()
            ->success()
            ->title('Preços atualizados')
            ->body(implode(' ', array_filter([
                $registrada ? 'Compra nº '.$registrada->id.' com '.count($compra).' '.Str::plural('item', count($compra)).'.' : null,
                $projetar !== [] ? count($projetar).' '.(count($projetar) === 1 ? 'custo projetado' : 'custos projetados').'.' : null,
                $limpar !== [] ? count($limpar).' '.(count($limpar) === 1 ? 'projeção retirada' : 'projeções retiradas').'.' : null,
                'As fichas foram recalculadas.',
            ])))
            ->send();

        if ($registrada) {
            $this->avisarAltas($registrada);
        }

        $this->insumosCarregados = null;
        $this->carregarLinhas();
    }

    /** Ao trocar o "comprei", o preço projetado preenchido não vira preço de compra sem querer. */
    public function updatedLinhas(mixed $valor, string $chave): void
    {
        [$id, $campo] = array_pad(explode('.', $chave, 2), 2, null);

        if ($campo === 'comprei') {
            $this->linhas[$id]['preco'] = $valor ? null : $this->insumos()->firstWhere('id', (int) $id)?->preco_projetado;
        }
    }

    public function limparFiltros(): void
    {
        $this->reset('busca', 'categoriaId', 'soSemCompra');
    }

    private function carregarLinhas(): void
    {
        $this->linhas = $this->insumos()
            ->mapWithKeys(function (Insumo $insumo) {
                $projetado = ! $insumo->compra_itens_exists && $insumo->custo_projetado !== null;
                $embalagem = ($projetado ? $insumo->embalagens->firstWhere('id', $insumo->embalagem_projetada_id) : null)
                    ?? ListaIngredientes::embalagemDeCompra($insumo);

                return [$insumo->id => [
                    'embalagem_id' => $embalagem?->id === null ? null : (string) $embalagem->id,
                    'preco' => $projetado ? (string) $insumo->preco_projetado : null,
                    'qtd' => null,
                    'comprei' => false,
                ]];
            })
            ->all();
    }

    /** @return Collection<int, Insumo> */
    private function insumos(): Collection
    {
        return $this->insumosCarregados ??= Insumo::query()
            ->where('ativo', true)
            ->with(['categoria', 'embalagens' => fn ($query) => $query->where('ativo', true)])
            ->withExists('compraItens')
            ->orderBy('nome')
            ->get();
    }

    /**
     * Último preço de cada insumo: o da embalagem no item mais recente (mesma ordem do custo: data, id da compra, id do item).
     *
     * @return array<int, string>
     */
    private function ultimosPrecos(): array
    {
        $ultimos = [];

        DB::table('compra_itens')
            ->join('compras', 'compras.id', '=', 'compra_itens.compra_id')
            ->join('embalagens', 'embalagens.id', '=', 'compra_itens.embalagem_id')
            ->orderByDesc('compras.data')
            ->orderByDesc('compras.id')
            ->orderByDesc('compra_itens.id')
            ->get(['compra_itens.insumo_id', 'compras.data', 'compra_itens.preco_total', 'compra_itens.qtd_embalagens', 'embalagens.nome'])
            ->each(function (object $linha) use (&$ultimos) {
                if (isset($ultimos[$linha->insumo_id])) {
                    return;
                }

                $porEmbalagem = BigDecimal::of($linha->preco_total)->dividedBy($linha->qtd_embalagens, 2, RoundingMode::HalfUp);
                $ultimos[$linha->insumo_id] = Formato::moeda($porEmbalagem).' / '.$linha->nome.' em '.substr((string) $linha->data, 8, 2).'/'.substr((string) $linha->data, 5, 2);
            });

        return $ultimos;
    }

    protected function getViewData(): array
    {
        $busca = Str::lower(Str::ascii(trim($this->busca)));

        $visiveis = $this->insumos()
            ->when($busca !== '', fn (Collection $insumos) => $insumos->filter(fn (Insumo $insumo) => str_contains(Str::lower(Str::ascii($insumo->nome)), $busca)))
            ->when($this->categoriaId, fn (Collection $insumos) => $insumos->where('categoria_insumo_id', (int) $this->categoriaId))
            ->when($this->soSemCompra, fn (Collection $insumos) => $insumos->where('compra_itens_exists', false));

        return [
            'grupos' => $visiveis->groupBy(fn (Insumo $insumo) => $insumo->categoria?->nome ?? 'Sem categoria')->sortKeys(),
            'ultimos' => $this->ultimosPrecos(),
            'categorias' => CategoriaInsumo::query()->orderBy('nome')->pluck('nome', 'id'),
            'fornecedores' => Fornecedor::query()->orderBy('nome')->pluck('nome', 'id'),
        ];
    }
}
