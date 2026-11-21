<?php

namespace App\Services;

use App\Domain\Compras\CalculadoraCupom;
use App\Domain\Compras\ChaveAcesso;
use App\Domain\Compras\CupomFiscal;
use App\Domain\Compras\CupomInvalido;
use App\Domain\Compras\LeitorCupomNfce;
use App\Models\Compra;
use App\Models\CupomMapeamento;
use App\Models\Embalagem;
use App\Models\Fornecedor;
use App\Models\Insumo;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;

/**
 * Importa compra de cupom fiscal (NFC-e): confere a chave do QR code, lê a página do cupom colada,
 * monta as linhas sugeridas pelo de-para aprendido e registra a compra como uma compra digitada.
 */
class ImportacaoCupomService
{
    public const CONSULTA_DF = 'https://ww1.receita.fazenda.df.gov.br/DecVisualizador/Nfce/Captcha?Chave=';

    /** Chave do link do QR code, se o cupom ainda não foi importado. */
    public function verificarLink(string $link): ChaveAcesso
    {
        $chave = ChaveAcesso::doLink($link);
        $this->garantirNaoImportado($chave);

        return $chave;
    }

    /**
     * Página do cupom colada (texto do Ctrl+A/Ctrl+C) ou salva (HTML). O site da SEFAZ-DF exige captcha,
     * por isso o sistema não busca a página sozinho: quem abre e copia é a pessoa.
     */
    public function lerPagina(string $conteudo, ?ChaveAcesso $doLink = null): CupomFiscal
    {
        $cupom = LeitorCupomNfce::ler($conteudo, $doLink);
        $this->garantirNaoImportado($cupom->chave);

        return $cupom;
    }

    /**
     * Endereço para abrir o cupom no navegador. No DF, a consulta pela chave (com o captcha);
     * em outra UF, o próprio link do QR code (só http/https).
     */
    public static function enderecoConsulta(ChaveAcesso $chave, string $link): ?string
    {
        if ($chave->uf() === '53') {
            return self::CONSULTA_DF.$chave->valor;
        }

        return preg_match('#^https?://#i', trim($link)) ? trim($link) : null;
    }

    private function garantirNaoImportado(ChaveAcesso $chave): void
    {
        if ($compra = Compra::query()->firstWhere('chave_acesso', $chave->valor)) {
            throw CupomInvalido::jaImportado($compra->id, $compra->data->format('d/m/Y'));
        }
    }

    /**
     * Linhas do formulário de importação, uma por item do cupom, com o valor já rateado
     * e a embalagem/quantidade sugeridas pelo de-para (se houver).
     *
     * @return list<array<string, mixed>>
     */
    public function linhas(CupomFiscal $cupom): array
    {
        $cnpj = $cupom->chave->cnpj();
        $rateio = CalculadoraCupom::ratear(array_map(fn ($item) => $item->valorTotal, $cupom->itens), $cupom->valorAPagar);
        $mapeamentos = CupomMapeamento::query()->with('embalagem')->where('cnpj', $cnpj)->get()->keyBy('codigo');
        $linhas = [];

        foreach ($cupom->itens as $indice => $item) {
            $codigo = self::codigo($item->codigo, $item->descricao);
            $mapeamento = $mapeamentos->get($codigo);
            $embalagem = $mapeamento?->embalagem;
            $usavel = $embalagem !== null && $embalagem->ativo && ! $embalagem->pendente();

            $linhas[] = [
                'codigo' => $codigo,
                'descricao' => $item->descricao,
                'quantidade_cupom' => $item->quantidade,
                'unidade_cupom' => $item->unidade,
                'valor_cupom' => $item->valorTotal,
                'importar' => ! ($mapeamento?->ignorar ?? false),
                'insumo_id' => $usavel ? $embalagem->insumo_id : null,
                'embalagem_id' => $usavel ? $embalagem->id : null,
                'qtd_embalagens' => $usavel && $mapeamento->fator !== null
                    ? CalculadoraCupom::qtdEmbalagens($item->quantidade, $mapeamento->fator)
                    : $item->quantidade,
                'modo_preco' => 'total',
                'preco_total' => $rateio[$indice],
            ];
        }

        return $linhas;
    }

    /**
     * Registra a compra com as linhas marcadas para importar e grava o de-para de todas as linhas.
     *
     * @param  array{data: string, observacoes: ?string, emitente: string}  $cabecalho
     * @param  list<array<string, mixed>>  $linhas
     */
    public function registrar(ChaveAcesso $chave, array $cabecalho, array $linhas): Compra
    {
        $importar = array_values(array_filter($linhas, fn ($linha) => (bool) ($linha['importar'] ?? false)));

        if ($importar === []) {
            throw new CupomInvalido('Marque ao menos um item para importar.');
        }

        return DB::transaction(function () use ($chave, $cabecalho, $linhas, $importar) {
            $compra = Compra::create([
                'data' => $cabecalho['data'],
                'fornecedor_id' => $this->fornecedor($chave->cnpj(), $cabecalho['emitente'])->id,
                'chave_acesso' => $chave->valor,
                'observacoes' => $cabecalho['observacoes'] ?? null,
            ]);

            foreach ($importar as $linha) {
                $compra->itens()->create([
                    'insumo_id' => $linha['insumo_id'],
                    'embalagem_id' => $linha['embalagem_id'],
                    'qtd_embalagens' => $linha['qtd_embalagens'],
                    'preco_total' => $linha['preco_total'],
                ]);
            }

            foreach ($linhas as $linha) {
                $this->aprender($chave->cnpj(), $linha);
            }

            return $compra;
        });
    }

    /**
     * Cadastra um insumo que ainda não existe, já com a embalagem em que veio no cupom (padrão de compra).
     *
     * @param  array{nome: string, categoria_insumo_id: int|string, unidade_base: string, embalagem_nome: string, quantidade_contida: string, unidade_contida: string}  $dados
     */
    public function criarInsumo(array $dados): Insumo
    {
        return DB::transaction(function () use ($dados) {
            $insumo = Insumo::create([
                'nome' => $dados['nome'],
                'categoria_insumo_id' => $dados['categoria_insumo_id'],
                'unidade_base' => $dados['unidade_base'],
                'ativo' => true,
            ]);

            $insumo->embalagens()->create([
                'nome' => $dados['embalagem_nome'],
                'quantidade_contida' => $dados['quantidade_contida'],
                'unidade_contida' => $dados['unidade_contida'],
                'padrao_compra' => true,
                'ativo' => true,
            ]);

            return $insumo;
        });
    }

    /** Código do item no emitente; sem código, a descrição faz o papel. */
    public static function codigo(string $codigo, string $descricao): string
    {
        return $codigo !== '' ? $codigo : 'desc:'.mb_strtolower(trim($descricao));
    }

    /** Acha pelo CNPJ; senão pelo nome (e grava o CNPJ); senão cadastra (com o CNPJ no nome se o nome já existe). */
    private function fornecedor(string $cnpj, string $emitente): Fornecedor
    {
        if ($fornecedor = Fornecedor::query()->firstWhere('cnpj', $cnpj)) {
            return $fornecedor;
        }

        $nome = $emitente !== '' ? $emitente : 'CNPJ '.self::cnpjFormatado($cnpj);
        $existente = Fornecedor::query()->firstWhere('nome', $nome);

        if ($existente !== null && $existente->cnpj === null) {
            $existente->update(['cnpj' => $cnpj]);

            return $existente;
        }

        return Fornecedor::create([
            'nome' => $existente === null ? $nome : $nome.' ('.self::cnpjFormatado($cnpj).')',
            'cnpj' => $cnpj,
        ]);
    }

    /** @param  array<string, mixed>  $linha */
    private function aprender(string $cnpj, array $linha): void
    {
        $chave = ['cnpj' => $cnpj, 'codigo' => $linha['codigo']];
        $descricao = mb_substr((string) $linha['descricao'], 0, 255);

        if (! ($linha['importar'] ?? false)) {
            CupomMapeamento::updateOrCreate($chave, ['descricao' => $descricao, 'ignorar' => true]);

            return;
        }

        $quantidadeCupom = BigDecimal::of($linha['quantidade_cupom'] ?: '0');

        CupomMapeamento::updateOrCreate($chave, [
            'descricao' => $descricao,
            'embalagem_id' => Embalagem::query()->whereKey($linha['embalagem_id'])->value('id'),
            'fator' => $quantidadeCupom->isPositive()
                ? CalculadoraCupom::fator((string) $linha['qtd_embalagens'], (string) $quantidadeCupom)
                : null,
            'ignorar' => false,
        ]);
    }

    public static function cnpjFormatado(string $cnpj): string
    {
        return preg_replace('/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/', '$1.$2.$3/$4-$5', $cnpj);
    }
}
