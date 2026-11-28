<?php

namespace Database\Seeders;

use App\Models\CategoriaInsumo;
use App\Models\Compra;
use App\Models\Configuracao;
use App\Models\Embalagem;
use App\Models\Insumo;
use Illuminate\Database\Seeder;

/**
 * Insumos, embalagens e compras reais da planilha (docs/dados-iniciais/).
 */
class InsumosSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Configuracao::PADROES as $chave => $valor) {
            Configuracao::query()->firstOrCreate(['chave' => $chave], ['valor' => $valor]);
        }

        foreach (['Ingrediente', 'Embalagem', 'Descartável', 'Limpeza'] as $nome) {
            CategoriaInsumo::query()->firstOrCreate(['nome' => $nome]);
        }

        foreach ($this->csv('insumos.csv') as $linha) {
            Insumo::query()->updateOrCreate(['nome' => $linha['nome']], [
                'categoria_insumo_id' => CategoriaInsumo::query()->firstOrCreate(['nome' => $linha['categoria']])->id,
                'unidade_base' => $linha['unidade_base'],
            ]);
        }

        // Na ordem do arquivo: a embalagem filha (Sachê) vem antes da que a contém (Caixa)
        foreach ($this->csv('embalagens.csv') as $linha) {
            $insumo = Insumo::query()->where('nome', $linha['insumo'])->firstOrFail();

            $insumo->embalagens()->updateOrCreate(['nome' => $linha['embalagem']], [
                'quantidade_contida' => $linha['quantidade_contida'] ?: null,
                'unidade_contida' => $linha['embalagem_filha'] ? null : ($linha['unidade_contida'] ?: null),
                'embalagem_filha_id' => $linha['embalagem_filha']
                    ? $insumo->embalagens()->where('nome', $linha['embalagem_filha'])->value('id')
                    : null,
                'padrao_compra' => $linha['padrao_compra'] === 'sim',
            ]);
        }

        // A marca da planilha é de como se compra: vai para as embalagens do insumo
        foreach ($this->csv('insumos.csv') as $linha) {
            if ($linha['marca'] !== '') {
                Embalagem::query()
                    ->whereHas('insumo', fn ($query) => $query->where('nome', $linha['nome']))
                    ->update(['marca' => $linha['marca']]);
            }
        }

        if (Compra::query()->exists()) {
            return;
        }

        $compra = Compra::query()->create([
            'data' => now()->toDateString(),
            'observacoes' => 'Compras da planilha original',
        ]);

        foreach ($this->csv('compras.csv') as $linha) {
            $insumo = Insumo::query()->where('nome', $linha['insumo'])->firstOrFail();
            $embalagem = $insumo->embalagens()->where('nome', $linha['embalagem'])->firstOrFail();

            // Embalagem pendente (palito): não dá para calcular custo; fica "custo incompleto"
            if ($embalagem->conteudo_base === null) {
                continue;
            }

            $compra->itens()->create([
                'insumo_id' => $insumo->id,
                'embalagem_id' => $embalagem->id,
                'qtd_embalagens' => $linha['qtd_embalagens'],
                'preco_total' => $linha['preco_total'],
            ]);
        }
    }

    /** @return list<array<string, string>> */
    private function csv(string $arquivo): array
    {
        $linhas = array_map(str_getcsv(...), file(base_path("docs/dados-iniciais/{$arquivo}"), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
        $cabecalho = array_shift($linhas);

        return array_map(fn (array $linha) => array_combine($cabecalho, array_pad($linha, count($cabecalho), '')), $linhas);
    }
}
