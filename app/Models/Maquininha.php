<?php

namespace App\Models;

use App\Domain\Indices\DadosMaquininha;
use App\Domain\Indices\ModalidadePagamento;
use App\Models\Concerns\RegistraAtividade;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Maquininha (empresa + plano) com as taxas por modalidade (frações) e os custos fixos, para comparar.
 * Só uma fica marcada como a atual.
 */
#[Table('maquininhas')]
#[Fillable(['nome', 'plano', 'taxa_debito', 'taxa_credito', 'taxa_parcelado', 'taxa_pix', 'mensalidade', 'preco_maquina', 'meses_diluir', 'prazo_recebimento', 'consultado_em', 'atual', 'ativo', 'observacoes'])]
class Maquininha extends Model
{
    use RegistraAtividade;

    protected static function booted(): void
    {
        static::saved(function (Maquininha $maquininha) {
            if ($maquininha->atual) {
                static::query()->whereKeyNot($maquininha->id)->where('atual', true)->update(['atual' => false]);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'taxa_debito' => 'decimal:4',
            'taxa_credito' => 'decimal:4',
            'taxa_parcelado' => 'decimal:4',
            'taxa_pix' => 'decimal:4',
            'mensalidade' => 'decimal:2',
            'preco_maquina' => 'decimal:2',
            'meses_diluir' => 'integer',
            'consultado_em' => 'date',
            'atual' => 'boolean',
            'ativo' => 'boolean',
        ];
    }

    /** "InfinitePay — Na hora" */
    public function rotulo(): string
    {
        return $this->nome.($this->plano ? ' — '.$this->plano : '');
    }

    public function taxa(ModalidadePagamento $modalidade): ?string
    {
        return $modalidade === ModalidadePagamento::Fora ? null : (string) $this->{'taxa_'.$modalidade->value};
    }

    public function paraDados(): DadosMaquininha
    {
        return new DadosMaquininha(
            id: $this->id,
            nome: $this->rotulo(),
            taxas: collect(ModalidadePagamento::daMaquininha())->mapWithKeys(fn (ModalidadePagamento $m) => [$m->value => $this->taxa($m)])->all(),
            mensalidade: (string) $this->mensalidade,
            precoMaquina: (string) $this->preco_maquina,
            mesesDiluir: $this->meses_diluir,
            atual: $this->atual,
        );
    }
}
