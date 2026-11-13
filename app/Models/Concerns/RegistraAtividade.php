<?php

namespace App\Models\Concerns;

use App\Models\RegistroAtividade;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Grava no registro de ações quem criou, alterou ou excluiu o model, com os campos alterados.
 * Só com usuário logado (seeders e recálculos não entram). Caches recalculados (gravados com saveQuietly
 * ou listados em CAMPOS_IGNORADOS) não aparecem: só a ação de quem os causou.
 */
trait RegistraAtividade
{
    /** Campos que não vão para o registro: técnicos, senhas e caches de custo. */
    public const CAMPOS_IGNORADOS = [
        'id', 'created_at', 'updated_at', 'password', 'remember_token', 'email_verified_at',
        'custo_unitario', 'cmv_percentual', 'status_cmv', 'custo_incompleto', 'custo_unitario_atual',
        'custo_lote', 'custo_unitario_base', 'conteudo_base', 'conteudo_base_snapshot', 'quantidade_total_base',
        'quantidade_base', 'fechado_em',
    ];

    public static function bootRegistraAtividade(): void
    {
        static::created(fn (Model $model) => $model->registrarAtividade('criou', array_map(fn ($valor) => [null, $valor], $model->camposParaRegistro($model->getAttributes()))));

        static::updated(function (Model $model) {
            $alteracoes = [];

            foreach ($model->camposParaRegistro($model->getChanges()) as $campo => $novo) {
                $antes = self::textoParaRegistro($model->getOriginal($campo));

                if ($antes !== $novo) {
                    $alteracoes[$campo] = [$antes, $novo];
                }
            }

            if ($model->wasChanged('password')) {
                $alteracoes['senha'] = ['***', 'alterada'];
            }

            if ($alteracoes !== []) {
                $model->registrarAtividade('alterou', $alteracoes);
            }
        });

        static::deleted(fn (Model $model) => $model->registrarAtividade('excluiu', array_map(fn ($valor) => [$valor, null], $model->camposParaRegistro($model->getAttributes()))));
    }

    /** Como o registro aparece no texto: "Produto “Café coado 100 ml”". Models filhos sobrescrevem. */
    public function descricaoNoRegistro(): string
    {
        $rotulo = RegistroAtividade::MODELOS[class_basename($this)] ?? class_basename($this);
        $nome = $this->getAttribute('nome') ?? $this->getAttribute('name') ?? $this->getAttribute('chave');

        if ($nome === null && ($data = $this->getAttribute('data')) instanceof DateTimeInterface) {
            $nome = $data->format('d/m/Y');
        }

        return $rotulo.' '.($nome !== null ? "“{$nome}”" : 'nº '.$this->getKey());
    }

    private function registrarAtividade(string $acao, array $alteracoes): void
    {
        if (! auth()->check()) {
            return;
        }

        $verbo = ['criou' => 'criado(a)', 'alterou' => 'alterado(a)', 'excluiu' => 'excluído(a)'][$acao];

        RegistroAtividade::registrar($acao, $this->descricaoNoRegistro()." {$verbo}", $this, $alteracoes);
    }

    /** @return array<string, ?string> */
    private function camposParaRegistro(array $atributos): array
    {
        $campos = [];

        foreach ($atributos as $campo => $valor) {
            if (! in_array($campo, self::CAMPOS_IGNORADOS, true)) {
                $campos[$campo] = self::textoParaRegistro($this->getAttribute($campo) ?? $valor);
            }
        }

        return array_filter($campos, fn ($valor) => $valor !== null && $valor !== '');
    }

    private static function textoParaRegistro(mixed $valor): ?string
    {
        return match (true) {
            $valor === null => null,
            $valor instanceof BackedEnum => (string) $valor->value,
            $valor instanceof DateTimeInterface => $valor->format('Y-m-d'),
            is_bool($valor) => $valor ? 'sim' : 'não',
            is_array($valor) => json_encode($valor, JSON_UNESCAPED_UNICODE),
            default => (string) $valor,
        };
    }
}
