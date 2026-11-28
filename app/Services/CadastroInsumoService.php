<?php

namespace App\Services;

use App\Models\Embalagem;
use App\Models\Insumo;
use Illuminate\Support\Facades\DB;

/**
 * Cadastro rápido pelo "+" da compra, do cupom e da ficha técnica: insumo (com a embalagem em que vem) e embalagem avulsa.
 */
class CadastroInsumoService
{
    /**
     * Insumo novo; com embalagem informada, ela vira a padrão de compra.
     *
     * @param  array{nome: string, categoria_insumo_id: int|string, unidade_base: string, embalagem_nome?: ?string, embalagem_marca?: ?string, quantidade_contida?: ?string, unidade_contida?: ?string}  $dados
     */
    public function criarInsumo(array $dados): Insumo
    {
        return DB::transaction(function () use ($dados) {
            $insumo = Insumo::create([
                'nome' => trim($dados['nome']),
                'categoria_insumo_id' => $dados['categoria_insumo_id'],
                'unidade_base' => $dados['unidade_base'],
                'ativo' => true,
            ]);

            if (filled($dados['embalagem_nome'] ?? null)) {
                $this->criarEmbalagem($insumo, [
                    'nome' => $dados['embalagem_nome'],
                    'marca' => $dados['embalagem_marca'] ?? null,
                    'quantidade_contida' => $dados['quantidade_contida'],
                    'unidade_contida' => $dados['unidade_contida'],
                    'padrao_compra' => true,
                ]);
            }

            return $insumo;
        });
    }

    /**
     * Embalagem nova com conteúdo em unidade (a que contém outra embalagem é cadastrada na tela do insumo).
     *
     * @param  array{nome: string, marca?: ?string, quantidade_contida: string, unidade_contida: string, padrao_compra?: bool}  $dados
     */
    public function criarEmbalagem(Insumo $insumo, array $dados): Embalagem
    {
        return $insumo->embalagens()->create([
            'nome' => trim($dados['nome']),
            'marca' => filled($dados['marca'] ?? null) ? trim($dados['marca']) : null,
            'quantidade_contida' => $dados['quantidade_contida'],
            'unidade_contida' => $dados['unidade_contida'],
            'padrao_compra' => $dados['padrao_compra'] ?? false,
            'ativo' => true,
        ]);
    }

    /** Já existe esta embalagem (nome + marca) no insumo? */
    public function embalagemExiste(Insumo $insumo, string $nome, ?string $marca): bool
    {
        return $insumo->embalagens()
            ->where('nome', trim($nome))
            ->when(filled($marca), fn ($query) => $query->where('marca', trim($marca)), fn ($query) => $query->whereNull('marca'))
            ->exists();
    }
}
