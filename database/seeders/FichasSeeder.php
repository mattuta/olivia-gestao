<?php

namespace Database\Seeders;

use App\Models\Insumo;
use App\Models\Preparacao;
use App\Models\Produto;
use Illuminate\Database\Seeder;

/**
 * Preparações e produtos de docs/dados-iniciais/fichas.json.
 */
class FichasSeeder extends Seeder
{
    public function run(): void
    {
        $fichas = json_decode(file_get_contents(base_path('docs/dados-iniciais/fichas.json')), true, flags: JSON_THROW_ON_ERROR);

        // Na ordem do arquivo: sub-receitas antes das receitas que as usam
        foreach ($fichas['preparacoes'] as $dados) {
            $preparacao = Preparacao::query()->updateOrCreate(['nome' => $dados['nome']], [
                'rendimento_qtd' => (string) $dados['rendimento_qtd'],
                'rendimento_unidade' => $dados['rendimento_unidade'],
            ]);

            $this->componentes($preparacao, $dados['componentes']);
        }

        foreach ($fichas['produtos'] as $dados) {
            $produto = Produto::query()->updateOrCreate(['nome' => $dados['nome']], [
                'categoria' => $dados['categoria'] ?? null,
                'porcao_descricao' => $dados['porcao_descricao'] ?? null,
                'rendimento' => (string) ($dados['rendimento'] ?? 1),
                'preco_venda' => (string) $dados['preco_venda'],
                'cmv_alvo' => (string) $dados['cmv_alvo'],
            ]);

            $this->componentes($produto, $dados['componentes']);

            $produto->custosAdicionais()->delete();
            foreach ($dados['custos_adicionais'] ?? [] as $adicional) {
                $produto->custosAdicionais()->create([
                    'descricao' => $adicional['descricao'],
                    'valor' => (string) $adicional['valor'],
                    'entra_no_cmv' => $adicional['entra_no_cmv'] ?? true,
                ]);
            }
        }
    }

    /** @param  list<array<string, mixed>>  $componentes */
    private function componentes(Preparacao|Produto $dono, array $componentes): void
    {
        $dono->componentes()->delete();

        foreach ($componentes as $ordem => $componente) {
            $item = match ($componente['tipo']) {
                'insumo' => Insumo::query()->where('nome', $componente['nome'])->firstOrFail(),
                'preparacao' => Preparacao::query()->where('nome', $componente['nome'])->firstOrFail(),
            };

            $dono->componentes()->create([
                'item_type' => $item->getMorphClass(),
                'item_id' => $item->id,
                'quantidade' => (string) $componente['quantidade'],
                'unidade' => $componente['unidade'],
                'fator_correcao' => (string) ($componente['fator_correcao'] ?? 1),
                'ordem' => $ordem,
            ]);
        }
    }
}
