<?php

namespace App\Support;

use App\Filament\Pages\Acompanhamento;
use App\Filament\Pages\Aparencia;
use App\Filament\Pages\AtualizarPrecos;
use App\Filament\Pages\Backups;
use App\Filament\Pages\CardapioLoja;
use App\Filament\Pages\CmvReal;
use App\Filament\Pages\CompararMaquininhas;
use App\Filament\Pages\ComparativoDias;
use App\Filament\Pages\ConfiguracaoFinanceira;
use App\Filament\Pages\ConfiguracaoPdv;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\EngenhariaCardapio;
use App\Filament\Pages\Escala;
use App\Filament\Pages\ImprimirCardapio;
use App\Filament\Pages\ListaCompras;
use App\Filament\Pages\ListaIngredientes;
use App\Filament\Pages\LivretoCafes;
use App\Filament\Pages\PagamentosEquipe;
use App\Filament\Pages\PainelCmv;
use App\Filament\Pages\PainelMes;
use App\Filament\Pages\PlanejarCardapio;
use App\Filament\Pages\ProducaoDoDia;
use App\Filament\Pages\ProjecaoAnual;
use App\Filament\Pages\Receitas;
use App\Filament\Pages\RelatorioPdv;
use App\Filament\Pages\SaldoEstoque;
use App\Filament\Pages\Simulador;
use App\Filament\Pages\SimuladorCenarios;
use App\Filament\Pages\Validades;
use App\Filament\Pdv\Pages\CaixaPdv;
use App\Filament\Pdv\Pages\ContaMesaPdv;
use App\Filament\Pdv\Pages\MesasPdv;
use App\Filament\Pdv\Pages\VenderPdv;
use App\Filament\Resources\CafesEspeciais\CafeEspecialResource;
use App\Filament\Resources\CalendarioExcecoes\CalendarioExcecaoResource;
use App\Filament\Resources\Colaboradores\ColaboradorResource;
use App\Filament\Resources\Combos\ComboResource;
use App\Filament\Resources\Compras\CompraResource;
use App\Filament\Resources\Compras\Pages\ImportarCupom;
use App\Filament\Resources\ContasFixas\ContaFixaResource;
use App\Filament\Resources\Equipamentos\EquipamentoResource;
use App\Filament\Resources\FechamentosDiarios\FechamentoDiarioResource;
use App\Filament\Resources\Insumos\InsumoResource;
use App\Filament\Resources\Inventarios\InventarioResource;
use App\Filament\Resources\Maquininhas\MaquininhaResource;
use App\Filament\Resources\MeiosPagamento\MeioPagamentoResource;
use App\Filament\Resources\Mesas\MesaResource;
use App\Filament\Resources\MetodosPreparo\MetodoPreparoResource;
use App\Filament\Resources\MovimentosEstoque\MovimentoEstoqueResource;
use App\Filament\Resources\PagamentosContas\PagamentoContaResource;
use App\Filament\Resources\PeriodosVenda\PeriodoVendaResource;
use App\Filament\Resources\Preparacoes\PreparacaoResource;
use App\Filament\Resources\Produtos\ProdutoResource;
use App\Filament\Resources\RegistrosAtividade\RegistroAtividadeResource;
use App\Filament\Resources\Usuarios\UsuarioResource;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Manual de uso: capítulos em Markdown em `docs/manual/`, mostrados na página Ajuda.
 * O colaborador vê só o manual da equipe; o dono vê todos.
 */
class Manual
{
    public const EQUIPE = 'equipe';

    /** Ordem do índice. */
    public const CAPITULOS = [
        'equipe' => 'Manual da equipe (dia a dia)',
        'comecar' => 'Começar e cuidar do sistema',
        'insumos-e-compras' => 'Insumos, embalagens e compras',
        'fichas' => 'Fichas técnicas: preparações e produtos',
        'cmv-geral' => 'CMV geral e simulador de insumo',
        'metas' => 'Metas e índices',
        'contas' => 'Contas fixas e contas a pagar',
        'dia-a-dia' => 'Dia a dia e acompanhamento',
        'pdv' => 'PDV: balcão, mesas e caixa',
        'estoque' => 'Estoque e CMV real',
        'cardapio' => 'Cardápio: engenharia e planejamento',
        'custos' => 'Histórico e alta de custo',
        'pessoas' => 'Pessoas, perfis e registro de ações',
        'perguntas' => 'Perguntas comuns',
        'glossario' => 'Glossário',
    ];

    /**
     * "Como usar" de cada tela (página ou resource): [capítulo do dono, capítulo#seção do colaborador ou null].
     * Formato "capitulo#secao".
     */
    public const TELAS = [
        Dashboard::class => ['dia-a-dia#inicio', 'equipe#inicio'],
        FechamentoDiarioResource::class => ['dia-a-dia#fechamento-do-dia', 'equipe#fechamento-do-dia'],
        ProducaoDoDia::class => ['dia-a-dia#producao-do-dia', 'equipe#producao-do-dia'],
        Receitas::class => ['fichas#receitas', 'equipe#receitas'],
        Acompanhamento::class => ['dia-a-dia#acompanhamento-do-mes', null],
        CompraResource::class => ['insumos-e-compras#compras', 'equipe#compras'],
        AtualizarPrecos::class => ['insumos-e-compras#atualizar-precos', null],
        ImportarCupom::class => ['insumos-e-compras#importar-cupom-fiscal', 'equipe#compras'],
        ListaIngredientes::class => ['insumos-e-compras#lista-de-ingredientes', 'equipe#lista-de-ingredientes'],
        ListaCompras::class => ['insumos-e-compras#lista-de-compras', 'equipe#lista-de-compras'],
        InventarioResource::class => ['estoque#inventario', 'equipe#inventario'],
        MovimentoEstoqueResource::class => ['estoque#entradas-e-saidas-avulsas', 'equipe#perdas-e-consumo-interno'],
        InsumoResource::class => ['insumos-e-compras#insumos', null],
        PreparacaoResource::class => ['fichas#preparacoes', null],
        ProdutoResource::class => ['fichas#produtos', null],
        ComboResource::class => ['fichas#combos', null],
        PeriodoVendaResource::class => ['cmv-geral#periodos-de-venda', null],
        PainelCmv::class => ['cmv-geral#painel-de-cmv', null],
        Simulador::class => ['cmv-geral#simulador-de-variacao-de-insumo', null],
        EngenhariaCardapio::class => ['cardapio#engenharia-de-cardapio', null],
        PlanejarCardapio::class => ['cardapio#planejar-o-proximo-cardapio', null],
        ImprimirCardapio::class => ['cardapio#imprimir', null],
        CardapioLoja::class => ['cardapio#cardapio-da-loja', null],
        MetodoPreparoResource::class => ['cardapio#metodos-de-cafe', null],
        CafeEspecialResource::class => ['cardapio#cafes-do-mes', null],
        LivretoCafes::class => ['cardapio#livreto-de-cafes', null],
        ConfiguracaoFinanceira::class => ['metas#configuracao-financeira', null],
        MeioPagamentoResource::class => ['metas#meios-de-pagamento', null],
        MaquininhaResource::class => ['metas#comparar-maquininhas', null],
        CompararMaquininhas::class => ['metas#comparar-maquininhas', null],
        EquipamentoResource::class => ['metas#equipamentos', null],
        CalendarioExcecaoResource::class => ['metas#feriados-e-excecoes', null],
        PainelMes::class => ['metas#painel-do-mes', null],
        ProjecaoAnual::class => ['metas#projecao-12-meses', null],
        SimuladorCenarios::class => ['metas#simulador-de-cenarios', null],
        ComparativoDias::class => ['metas#comparativo-por-dia-da-semana', null],
        ContaFixaResource::class => ['contas#cadastrar-uma-conta', null],
        PagamentoContaResource::class => ['contas#pagamentos', null],
        SaldoEstoque::class => ['estoque#saldo-do-estoque', null],
        CmvReal::class => ['estoque#cmv-real-e-teorico', null],
        Validades::class => ['estoque#validades', 'equipe#validades'],
        Backups::class => ['comecar#backup', null],
        Aparencia::class => ['comecar#aparencia', null],
        ConfiguracaoPdv::class => ['pdv#ligar-o-pdv', null],
        RelatorioPdv::class => ['pdv#relatorio-do-pdv', null],
        MesaResource::class => ['pdv#mapa-do-salao', null],
        VenderPdv::class => ['pdv#vender', 'equipe#vender-no-pdv'],
        CaixaPdv::class => ['pdv#caixa', 'equipe#caixa'],
        MesasPdv::class => ['pdv#mesas', 'equipe#mesas'],
        ContaMesaPdv::class => ['pdv#dividir-a-conta', 'equipe#mesas'],
        ColaboradorResource::class => ['pessoas#colaboradores', null],
        Escala::class => ['pessoas#escala', 'equipe#escala'],
        PagamentosEquipe::class => ['pessoas#pagamento-da-equipe', null],
        UsuarioResource::class => ['pessoas#usuarios', null],
        RegistroAtividadeResource::class => ['pessoas#registro-de-acoes', null],
    ];

    /** @return array<string, string> slug => título, só os que o usuário pode ler */
    public static function capitulos(?User $usuario): array
    {
        return $usuario?->ehDono()
            ? self::CAPITULOS
            : [self::EQUIPE => self::CAPITULOS[self::EQUIPE]];
    }

    public static function podeLer(?User $usuario, string $capitulo): bool
    {
        return array_key_exists($capitulo, self::capitulos($usuario));
    }

    public static function arquivo(string $capitulo): string
    {
        return base_path("docs/manual/{$capitulo}.md");
    }

    /** HTML do capítulo, com id nos títulos (## e ###) para os links "Como usar". */
    public static function html(string $capitulo): string
    {
        $html = Str::markdown(file_get_contents(self::arquivo($capitulo)), [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        return preg_replace_callback(
            '#<h([23])>(.*?)</h\1>#s',
            fn (array $m) => '<h'.$m[1].' id="'.self::ancora($m[2]).'">'.$m[2].'</h'.$m[1].'>',
            $html,
        );
    }

    /** @return array<string, string> âncora => título das seções (##) */
    public static function secoes(string $capitulo): array
    {
        preg_match_all('/^## (.+)$/m', file_get_contents(self::arquivo($capitulo)), $m);

        return collect($m[1])->mapWithKeys(fn (string $titulo) => [self::ancora(Str::markdown($titulo)) => trim($titulo)])->all();
    }

    /** @return list<string> todas as âncoras (## e ###) */
    public static function ancoras(string $capitulo): array
    {
        preg_match_all('/ id="([^"]+)"/', self::html($capitulo), $m);

        return $m[1];
    }

    public static function ancora(string $titulo): string
    {
        return Str::slug(html_entity_decode(strip_tags($titulo)));
    }

    /** "capitulo#secao" do "Como usar" de uma tela para o usuário, ou null. */
    public static function destino(string $tela, ?User $usuario): ?string
    {
        [$dono, $equipe] = self::TELAS[$tela] ?? [null, null];

        return $usuario?->ehDono() ? $dono : $equipe;
    }
}
