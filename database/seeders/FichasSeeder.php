<?php

namespace Database\Seeders;

use App\Models\Insumo;
use App\Models\Preparacao;
use Illuminate\Database\Seeder;

/**
 * Preparações de docs/dados-iniciais/fichas.json. Produtos entram na fase 3.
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

            $preparacao->componentes()->delete();

            foreach ($dados['componentes'] as $ordem => $componente) {
                $item = match ($componente['tipo']) {
                    'insumo' => Insumo::query()->where('nome', $componente['nome'])->firstOrFail(),
                    'preparacao' => Preparacao::query()->where('nome', $componente['nome'])->firstOrFail(),
                };

                $preparacao->componentes()->create([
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
}
