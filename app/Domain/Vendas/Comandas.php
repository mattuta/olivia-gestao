<?php

namespace App\Domain\Vendas;

use Brick\Math\BigDecimal;

/**
 * Separa os itens de um pedido nas comandas de preparo (cozinha, barista), pelo setor de cada produto.
 * Combo é aberto nos produtos (cada um vai para o seu setor, com a observação do combo).
 * Produto do setor Nenhum e item avulso (sem ficha) não saem em comanda.
 */
final class Comandas
{
    /**
     * @param  list<array{produto_id: ?int, combo: ?string, quantidade: string, composicao: array<int, string>, observacao: ?string}>  $itens
     *                                                                                                                                         produto_id null + composicao vazia = avulso; combo = nome do combo
     * @param  array<int, SetorPreparo>  $setores  produto_id => setor (produto fora do mapa vai para a cozinha)
     * @return array<string, list<array{quantidade: string, produto_id: int, combo: ?string, observacao: ?string}>> setor => linhas, na ordem de SetorPreparo
     */
    public static function separar(array $itens, array $setores): array
    {
        $comandas = [];

        foreach ($itens as $item) {
            $porProduto = $item['produto_id'] !== null ? [$item['produto_id'] => '1'] : $item['composicao'];

            foreach ($porProduto as $produto => $quantidade) {
                $setor = $setores[$produto] ?? SetorPreparo::Cozinha;

                if ($setor === SetorPreparo::Nenhum) {
                    continue;
                }

                $comandas[$setor->value][] = [
                    'quantidade' => (string) BigDecimal::of($item['quantidade'])->multipliedBy($quantidade)->toScale(3),
                    'produto_id' => (int) $produto,
                    'combo' => $item['produto_id'] === null ? $item['combo'] : null,
                    'observacao' => $item['observacao'],
                ];
            }
        }

        $ordem = array_map(fn (SetorPreparo $setor) => $setor->value, SetorPreparo::cases());

        return array_filter(array_replace(array_fill_keys($ordem, []), $comandas));
    }
}
