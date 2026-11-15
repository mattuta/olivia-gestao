<?php

namespace App\Services;

use App\Domain\Cardapio\ItemPlanejado;
use App\Domain\Cardapio\PlanejadorCardapio;
use App\Domain\Cardapio\ProjecaoMix;
use App\Domain\Cardapio\ResultadoPlanejamento;
use App\Domain\Custos\CalculoInvalido;
use App\Domain\Indices\IndicesMes;
use App\Models\CardapioItem;
use App\Models\CardapioSecao;
use App\Models\Configuracao;
use App\Models\Produto;
use App\Models\RegistroAtividade;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Rascunho único do próximo cardápio: carrega, salva, calcula (PlanejadorCardapio) e aplica nos produtos.
 *
 * Estado do formulário: ['secoes' => [['nome' => …, 'itens' => [[
 *     'tipo' => 'produto'|'ideia', 'produto_id' => …, 'nome_ideia' => …, 'custo_estimado' => …, 'preco_planejado' => …, 'quantidade_dia' => …,
 * ]]]]]
 */
class PlanejamentoCardapioService
{
    public const PRODUTO = 'produto';

    public const IDEIA = 'ideia';

    public function __construct(private CustoFichaService $fichas, private IndicesService $indices) {}

    /** @return list<array{nome: string, itens: list<array<string, ?string>>}> */
    public function estado(): array
    {
        return CardapioSecao::query()->with('itens')->orderBy('ordem')->get()
            ->map(fn (CardapioSecao $secao) => [
                'nome' => $secao->nome,
                'itens' => $secao->itens->map(fn (CardapioItem $item) => [
                    'tipo' => $item->produto_id === null ? self::IDEIA : self::PRODUTO,
                    'produto_id' => $item->produto_id === null ? null : (string) $item->produto_id,
                    'nome_ideia' => $item->nome_ideia,
                    'custo_estimado' => $item->custo_estimado,
                    'preco_planejado' => $item->preco_planejado,
                    'quantidade_dia' => $item->quantidade_dia,
                ])->values()->all(),
            ])->values()->all();
    }

    /** Sem nenhum produto (com ficha) no rascunho: aplicar desativaria tudo. */
    public function vazio(): bool
    {
        return ! CardapioItem::query()->whereNotNull('produto_id')->exists();
    }

    /**
     * Calcula o rascunho (salvo ou ainda no formulário). Linhas sem produto ou sem nome de ideia são ignoradas.
     *
     * @throws CalculoInvalido produto repetido ou valor negativo
     */
    public function calcular(array $secoes): ResultadoPlanejamento
    {
        $produtos = Produto::query()->get()->keyBy('id');
        $alvoPadrao = Configuracao::valor(Configuracao::CMV_ALVO_PADRAO) ?? '0.30';
        $porSecao = [];
        $ideias = 0;

        foreach ($secoes as $secao) {
            $nome = trim((string) ($secao['nome'] ?? '')) ?: 'Sem nome';
            $porSecao[$nome] ??= [];

            foreach ($secao['itens'] ?? [] as $item) {
                $quantidade = self::numero($item['quantidade_dia'] ?? null, 3);

                if (self::ehIdeia($item)) {
                    if (blank($item['nome_ideia'] ?? null)) {
                        continue;
                    }

                    $porSecao[$nome][] = new ItemPlanejado(
                        produtoId: 'ideia:'.$ideias++,
                        nome: trim($item['nome_ideia']),
                        porcao: null,
                        custoUnitario: self::numero($item['custo_estimado'] ?? null, 6),
                        precoAtual: null,
                        precoPlanejado: self::numero($item['preco_planejado'] ?? null, 2),
                        cmvAlvo: $alvoPadrao,
                        quantidadeDia: $quantidade,
                        ideia: true,
                    );

                    continue;
                }

                if (! ($produto = $produtos[$item['produto_id'] ?? null] ?? null)) {
                    continue;
                }

                $porSecao[$nome][] = new ItemPlanejado(
                    produtoId: $produto->id,
                    nome: $produto->nome,
                    porcao: $produto->porcao_descricao,
                    custoUnitario: $produto->custo_unitario ?? '0',
                    precoAtual: $produto->preco_venda,
                    precoPlanejado: self::numero($item['preco_planejado'] ?? null, 2),
                    cmvAlvo: $produto->cmv_alvo,
                    ativoHoje: $produto->ativo,
                    custoIncompleto: $produto->custo_incompleto,
                    quantidadeDia: $quantidade,
                );
            }
        }

        $ativos = $produtos->where('ativo', true);
        $parametros = $this->mesDeReferencia()->parametros;

        return PlanejadorCardapio::calcular(
            $porSecao,
            $ativos->mapWithKeys(fn (Produto $produto) => [$produto->id => $produto->nome])->all(),
            $ativos->pluck('cmv_percentual')->all(),
            $this->fichas->taxasVenda(),
            (string) BigDecimal::of($parametros->taxaMedia)->plus($parametros->perdas)->plus($parametros->outrosVariaveis),
        );
    }

    /** O mix estimado do rascunho levado à meta do dia e ao mês de referência (null sem mix). */
    public function projecao(ResultadoPlanejamento $resultado): ?ProjecaoMix
    {
        $mes = $this->mesDeReferencia();

        return PlanejadorCardapio::projetar(
            $resultado->mix,
            $mes->resultado->metaDia === null ? null : (string) $mes->resultado->metaDia,
            $mes->parametros->diasAbertos,
            (string) $mes->resultado->custosFixos,
        );
    }

    /** Mês das metas usadas no planejamento: o da abertura, se ainda não abriu; senão o atual. */
    public function mesDeReferencia(): IndicesMes
    {
        $abertura = $this->indices->dataAbertura();
        $data = $abertura !== null && $abertura->isAfter(CarbonImmutable::today()) ? $abertura : CarbonImmutable::today();

        return $this->indices->doMes($data->year, $data->month);
    }

    /** Grava o rascunho inteiro (substitui o anterior). Valida antes: produto repetido não é salvo. */
    public function salvar(array $secoes): void
    {
        $resultado = $this->calcular($secoes);
        $ideias = count($resultado->ideias());
        RegistroAtividade::registrar('acao', 'Salvou o rascunho do cardápio: '.count($resultado->secoes).' seção(ões), '.count($resultado->produtos()).' produto(s)'
            .($ideias > 0 ? ", {$ideias} ideia(s)" : ''));

        DB::transaction(function () use ($secoes) {
            CardapioSecao::query()->delete();

            foreach (array_values($secoes) as $ordem => $dados) {
                $secao = CardapioSecao::query()->create(['nome' => trim((string) ($dados['nome'] ?? '')) ?: 'Sem nome', 'ordem' => $ordem]);

                $itens = array_filter($dados['itens'] ?? [], fn ($item) => self::ehIdeia($item) ? filled($item['nome_ideia'] ?? null) : filled($item['produto_id'] ?? null));

                foreach (array_values($itens) as $posicao => $item) {
                    $ideia = self::ehIdeia($item);

                    $secao->itens()->create([
                        'produto_id' => $ideia ? null : $item['produto_id'],
                        'nome_ideia' => $ideia ? trim($item['nome_ideia']) : null,
                        'custo_estimado' => $ideia ? self::numero($item['custo_estimado'] ?? null, 6) : null,
                        'preco_planejado' => self::numero($item['preco_planejado'] ?? null, 2),
                        'quantidade_dia' => self::numero($item['quantidade_dia'] ?? null, 3),
                        'ordem' => $posicao,
                    ]);
                }
            }
        });
    }

    /** Começa o rascunho pelo cardápio de hoje: produtos ativos agrupados pela categoria, sem preço planejado. */
    public function copiarAtual(): void
    {
        $secoes = Produto::query()->where('ativo', true)->orderBy('categoria')->orderBy('nome')->get()
            ->groupBy(fn (Produto $produto) => $produto->categoria ?: 'Outros')
            ->map(fn ($produtos, $categoria) => [
                'nome' => $categoria,
                'itens' => $produtos->map(fn (Produto $produto) => ['tipo' => self::PRODUTO, 'produto_id' => (string) $produto->id, 'preco_planejado' => null])->values()->all(),
            ])->values()->all();

        $this->salvar($secoes);
    }

    /**
     * Transforma uma ideia num produto inativo (nome, preço planejado, categoria = seção, CMV alvo padrão) para montar a ficha.
     * Devolve o item do formulário já apontando para o produto.
     *
     * @return array<string, ?string>
     */
    public function criarFicha(array $item, string $secao): array
    {
        $nome = trim((string) ($item['nome_ideia'] ?? ''));

        if ($nome === '') {
            throw new LogicException('Dê um nome para a ideia antes de criar a ficha.');
        }

        if (Produto::query()->where('nome', $nome)->exists()) {
            throw new LogicException("Já existe um produto chamado \"{$nome}\": escolha-o no rascunho ou mude o nome da ideia.");
        }

        $produto = Produto::query()->create([
            'nome' => $nome,
            'categoria' => trim($secao) ?: null,
            'rendimento' => '1',
            'preco_venda' => self::numero($item['preco_planejado'] ?? null, 2) ?? '0',
            'cmv_alvo' => Configuracao::valor(Configuracao::CMV_ALVO_PADRAO) ?? '0.30',
            'ativo' => false,
        ]);

        return [
            'tipo' => self::PRODUTO,
            'produto_id' => (string) $produto->id,
            'nome_ideia' => null,
            'custo_estimado' => null,
            'preco_planejado' => null,
            'quantidade_dia' => $item['quantidade_dia'] ?? null,
        ];
    }

    /**
     * Aplica o rascunho salvo: produtos do rascunho ficam ativos com o preço planejado (a categoria não muda: seção é só do cardápio);
     * os ativos fora do rascunho são desativados. Os preços planejados viram os atuais (o rascunho continua).
     * Ideias não mudam nada: continuam no rascunho até virarem ficha.
     *
     * @return array{precos: int, ativados: int, desativados: int, ideias: int}
     */
    public function aplicar(): array
    {
        if ($this->vazio()) {
            throw new LogicException('O rascunho não tem nenhum produto com ficha: aplicar desativaria todos os produtos.');
        }

        $resultado = $this->calcular($this->estado());
        $contagem = [
            'precos' => count($resultado->precosAlterados()),
            'ativados' => count($resultado->entram()),
            'desativados' => count($resultado->saem),
            'ideias' => count($resultado->ideias()),
        ];

        DB::transaction(function () use ($resultado) {
            foreach (CardapioItem::query()->whereNotNull('produto_id')->with('produto')->get() as $item) {
                $item->produto->fill([
                    'ativo' => true,
                    'preco_venda' => $item->preco_planejado ?? $item->produto->preco_venda,
                ])->save();

                $item->update(['preco_planejado' => null]);
            }

            Produto::query()->whereKey(array_keys($resultado->saem))->get()
                ->each(fn (Produto $produto) => $produto->update(['ativo' => false]));
        });

        RegistroAtividade::registrar('acao', "Aplicou o cardápio planejado: {$contagem['precos']} preço(s) alterado(s), {$contagem['ativados']} produto(s) ativado(s), {$contagem['desativados']} desativado(s)"
            .($contagem['ideias'] > 0 ? "; {$contagem['ideias']} ideia(s) ficaram no rascunho" : ''));

        return $contagem;
    }

    private static function ehIdeia(array $item): bool
    {
        return ($item['tipo'] ?? self::PRODUTO) === self::IDEIA;
    }

    private static function numero(mixed $valor, int $casas): ?string
    {
        if (blank($valor)) {
            return null;
        }

        return (string) BigDecimal::of(str_replace(',', '.', (string) $valor))->toScale($casas, RoundingMode::HalfUp);
    }
}
