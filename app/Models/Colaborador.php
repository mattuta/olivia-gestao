<?php

namespace App\Models;

use App\Domain\Equipe\Cpf;
use App\Domain\Equipe\DadosRemuneracao;
use App\Domain\Equipe\Remuneracoes;
use App\Models\Concerns\RegistraAtividade;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pessoa da equipe. Existe com ou sem login (`user_id`); a remuneração tem vigência (linha nova quando o valor muda).
 */
#[Table('colaboradores')]
#[Fillable(['nome', 'apelido', 'funcao', 'telefone', 'cpf', 'chave_pix', 'contato_emergencia', 'admissao', 'desligamento', 'user_id', 'observacoes', 'ativo'])]
class Colaborador extends Model
{
    use RegistraAtividade;

    protected $attributes = [
        'ativo' => true,
    ];

    protected function casts(): array
    {
        return [
            'admissao' => 'date',
            'desligamento' => 'date',
            'ativo' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // CPF guardado só com os dígitos; vazio vira null (a coluna é única)
        static::saving(function (Colaborador $colaborador) {
            $colaborador->cpf = filled($colaborador->cpf) ? Cpf::digitos($colaborador->cpf) : null;
        });
    }

    /** @return HasMany<ColaboradorRemuneracao, $this> */
    public function remuneracoes(): HasMany
    {
        return $this->hasMany(ColaboradorRemuneracao::class)->orderBy('vigencia_inicio');
    }

    /** @return HasMany<EscalaTurno, $this> */
    public function turnos(): HasMany
    {
        return $this->hasMany(EscalaTurno::class);
    }

    /** @return HasMany<ColaboradorLancamento, $this> */
    public function lancamentos(): HasMany
    {
        return $this->hasMany(ColaboradorLancamento::class);
    }

    /** @return HasMany<ColaboradorPagamento, $this> */
    public function pagamentos(): HasMany
    {
        return $this->hasMany(ColaboradorPagamento::class);
    }

    /** Com escala, lançamento ou pagamento não é excluído: desative. */
    public function temHistorico(): bool
    {
        return $this->turnos()->exists() || $this->lancamentos()->exists() || $this->pagamentos()->exists();
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function remuneracaoEm(DateTimeInterface $data): ?DadosRemuneracao
    {
        return Remuneracoes::vigente($this->remuneracoes->map->paraDados()->all(), $data);
    }

    /** Apelido, se houver; senão o primeiro nome. */
    public function nomeCurto(): string
    {
        return $this->apelido ?: strtok($this->nome, ' ');
    }
}
