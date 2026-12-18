<?php

namespace App\Filament\Pages;

use App\Domain\Indices\ModalidadePagamento;
use App\Filament\Resources\Maquininhas\MaquininhaResource;
use App\Filament\Support\SoDono;
use App\Models\Maquininha;
use App\Services\MaquininhasService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use InvalidArgumentException;
use UnitEnum;

/**
 * Quanto cada maquininha cadastrada custaria por mês com o volume de cada modalidade. Nada é gravado,
 * a não ser ao usar as taxas de uma delas nos meios de pagamento.
 */
class CompararMaquininhas extends Page
{
    use SoDono;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static string|UnitEnum|null $navigationGroup = 'Financeiro';

    protected static ?string $navigationLabel = 'Comparar maquininhas';

    protected static ?string $title = 'Comparar maquininhas';

    protected static ?string $slug = 'comparar-maquininhas';

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.pages.comparar-maquininhas';

    /** @var array<string, ?string> modalidade → R$ por mês */
    public array $volumes = [];

    public string $origem = '';

    public function mount(MaquininhasService $servico): void
    {
        $this->recarregar($servico);
    }

    public function recarregar(MaquininhasService $servico): void
    {
        ['volumes' => $volumes, 'origem' => $this->origem] = $servico->volumesSugeridos();
        $this->volumes = array_map(fn (string $v) => str_replace('.', ',', $v), $volumes);
    }

    public function aplicar(int $id, MaquininhasService $servico): void
    {
        $maquininha = Maquininha::query()->findOrFail($id);
        $alterados = $servico->aplicar($maquininha);

        Notification::make()
            ->success()
            ->title('Taxas de '.$maquininha->rotulo().' nos meios de pagamento')
            ->body($alterados === []
                ? 'Nenhum meio de pagamento ativo da maquininha (confira a modalidade de cada meio). Ela ficou marcada como a atual.'
                : 'Atualizados: '.implode(', ', $alterados).'. A taxa média das metas já usa as novas taxas.')
            ->send();
    }

    protected function getViewData(): array
    {
        $dados = [
            'modalidades' => ModalidadePagamento::daMaquininha(),
            'maquininhas' => Maquininha::query()->get()->keyBy('id'),
            'cadastroUrl' => MaquininhaResource::getUrl(),
            'resultado' => [],
            'erro' => null,
        ];

        $volumes = [];
        foreach ($this->volumes as $modalidade => $valor) {
            // "6.000,50" e "6.000" (pt_BR) ou "6000.50"
            $valor = trim((string) $valor);
            $valor = str_contains($valor, ',') || preg_match('/^\d{1,3}(\.\d{3})+$/', $valor) ? str_replace(['.', ','], ['', '.'], $valor) : $valor;
            if ($valor !== '' && ! is_numeric($valor)) {
                return [...$dados, 'erro' => 'Volume inválido em '.mb_strtolower(ModalidadePagamento::from($modalidade)->rotulo()).'.'];
            }
            $volumes[$modalidade] = $valor;
        }

        try {
            $resultado = app(MaquininhasService::class)->comparar($volumes);
        } catch (InvalidArgumentException $erro) {
            return [...$dados, 'erro' => $erro->getMessage()];
        }

        return [...$dados, 'resultado' => $resultado];
    }
}
