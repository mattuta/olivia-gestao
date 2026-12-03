<?php

namespace App\Services;

use App\Domain\Vendas\MapaSalao;
use App\Domain\Vendas\SituacaoMesa;
use App\Domain\Vendas\VendaInvalida;
use App\Models\Mesa;
use App\Models\Venda;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Mapa do salão (fase 19d): mesas cadastradas com a situação de cada uma (livre, ocupada, reservada)
 * e as contas abertas em números fora do cadastro ("fora do mapa"). A situação é calculada a cada consulta.
 */
class SalaoService
{
    public function __construct(private MesaService $mesas) {}

    /**
     * @return array{
     *     areas: list<array{nome: ?string, mesas: list<array{mesa: Mesa, situacao: SituacaoMesa, conta: ?Venda, atraso: int}>}>,
     *     avulsas: list<Venda>,
     *     contagem: array<string, int>,
     * }
     */
    public function mapa(): array
    {
        $agora = now();
        $contas = $this->mesas->abertas()->keyBy(fn (Venda $conta) => mb_strtolower($conta->mesa));
        $contagem = array_fill_keys(array_map(fn (SituacaoMesa $s) => $s->value, SituacaoMesa::cases()), 0);
        $areas = [];

        foreach (Mesa::query()->where('ativo', true)->orderBy('ordem')->orderBy('id')->get() as $mesa) {
            $chave = mb_strtolower($mesa->numero);
            $conta = $contas->pull($chave);
            $situacao = MapaSalao::situacao($conta !== null, $mesa->reserva_em, $agora);
            $contagem[$situacao->value]++;

            // áreas na ordem da primeira mesa de cada uma
            $areas[$mesa->area ?? ''] ??= ['nome' => $mesa->area, 'mesas' => []];
            $areas[$mesa->area ?? '']['mesas'][] = [
                'mesa' => $mesa,
                'situacao' => $situacao,
                'conta' => $conta,
                'atraso' => $situacao === SituacaoMesa::Reservada ? MapaSalao::minutosAtraso($mesa->reserva_em, $agora) : 0,
            ];
        }

        return ['areas' => array_values($areas), 'avulsas' => $contas->values()->all(), 'contagem' => $contagem];
    }

    /**
     * "Criar mesas de X a Y": cria os números que faltam (os que já existem ficam como estão).
     *
     * @return list<string> números criados
     */
    public function criarEmLote(int $de, int $ate, ?string $area = null, ?int $lugares = null): array
    {
        $numeros = MapaSalao::numerosParaCriar($de, $ate, Mesa::query()->pluck('numero')->all());

        DB::transaction(function () use ($numeros, $area, $lugares) {
            foreach ($numeros as $numero) {
                Mesa::create(['numero' => $numero, 'area' => $area, 'lugares' => $lugares]);
            }
        });

        return $numeros;
    }

    /** Reserva só para hoje, na hora informada ("19:30"). A mesa não pode estar com conta aberta. */
    public function reservar(Mesa $mesa, string $nome, string $hora, ?string $observacao = null): Mesa
    {
        $nome = trim(preg_replace('/\s+/', ' ', $nome));

        if ($nome === '') {
            throw VendaInvalida::reservaSemNome();
        }

        if (Mesa::temContaAberta($mesa->numero)) {
            throw VendaInvalida::mesaOcupada($mesa->numero);
        }

        $mesa->update([
            'reserva_nome' => mb_substr($nome, 0, 60),
            'reserva_em' => CarbonImmutable::parse(today()->toDateString().' '.$hora),
            'reserva_obs' => filled($observacao) ? mb_substr(trim($observacao), 0, 255) : null,
        ]);

        return $mesa;
    }

    public function cancelarReserva(Mesa $mesa): Mesa
    {
        $mesa->update(['reserva_nome' => null, 'reserva_em' => null, 'reserva_obs' => null]);

        return $mesa;
    }
}
