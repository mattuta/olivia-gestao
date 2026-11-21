<?php

namespace App\Domain\Compras;

use Brick\Math\BigDecimal;
use DateTimeImmutable;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Lê a página de consulta da NFC-e (a que abre pelo QR code, depois do captcha da SEFAZ),
 * colada como texto (Ctrl+A, Ctrl+C) ou salva como HTML. Trabalha sobre o texto visível, em linhas:
 * cada item começa na linha com "(Cód: …)" e traz "Qtde.: … UN: … Vl. Unit.: …" e o valor total.
 * Serve ao layout da SEFAZ-DF e ao padrão dos outros portais. Valores em pt-BR viram decimais com ponto.
 */
final class LeitorCupomNfce
{
    private const CODIGO = '/\(\s*C[óo]d(?:igo)?\.?\s*:?\s*([^)]*?)\s*\)/iu';

    private const QUANTIDADES = '/Qtde\.?\s*:?\s*([\d.,]+)\s*UN\s*:?\s*(\S+?)\s*Vl\.?\s*Unit\.?\s*:?\s*([\d.,]+)\s*(?:Vl\.?\s*Total\s*:?\s*)?([\d.,]+)/iu';

    private const FIM_DOS_ITENS = '/^(Qtd\. total de itens|Valor total R\$|Valor a pagar)/iu';

    /** @param  ?ChaveAcesso  $esperada  chave do QR code lido antes: a página tem de ser do mesmo cupom */
    public static function ler(string $conteudo, ?ChaveAcesso $esperada = null): CupomFiscal
    {
        $linhas = self::linhas($conteudo);
        $texto = implode(' ', $linhas);
        $itens = self::itens($linhas);

        if ($itens === []) {
            if (preg_match('/(chave n[ãa]o encontrada|captcha|n[ãa]o foi poss[íi]vel)[^.]*\.?/iu', $texto, $erro)) {
                throw CupomInvalido::paginaDeErro(trim($erro[0]));
            }

            throw CupomInvalido::semItens();
        }

        return new CupomFiscal(
            chave: self::chave($texto, $esperada),
            emitente: self::emitente($linhas),
            emissao: self::emissao($texto),
            itens: $itens,
            valorAPagar: self::valorAPagar($texto, $itens),
        );
    }

    /**
     * @param  list<string>  $linhas
     * @return list<ItemCupom>
     */
    private static function itens(array $linhas): array
    {
        $inicios = [];

        foreach ($linhas as $indice => $linha) {
            if (preg_match(self::CODIGO, $linha)) {
                $inicios[] = $indice;
            }
        }

        $itens = [];

        foreach ($inicios as $posicao => $inicio) {
            $fim = $inicios[$posicao + 1] ?? count($linhas);
            $trecho = [];

            for ($i = $inicio; $i < $fim && ($i === $inicio || ! preg_match(self::FIM_DOS_ITENS, $linhas[$i])); $i++) {
                $trecho[] = $linhas[$i];
            }

            preg_match(self::CODIGO, $linhas[$inicio], $codigo);

            if (! preg_match(self::QUANTIDADES, implode(' ', $trecho), $valores)) {
                continue;
            }

            $descricao = trim(preg_replace(self::CODIGO, '', $linhas[$inicio]));

            // código numa linha só: a descrição é a linha de cima
            if ($descricao === '' && $inicio > 0) {
                $descricao = $linhas[$inicio - 1];
            }

            $itens[] = new ItemCupom(
                descricao: preg_replace('/\s+/u', ' ', $descricao),
                codigo: trim($codigo[1]),
                quantidade: (string) BigDecimal::of(self::numero($valores[1]))->strippedOfTrailingZeros(),
                unidade: mb_strtoupper($valores[2]),
                valorUnitario: (string) BigDecimal::of(self::numero($valores[3]))->toScale(2),
                valorTotal: (string) BigDecimal::of(self::numero($valores[4]))->toScale(2),
            );
        }

        return $itens;
    }

    /**
     * Texto visível em linhas não vazias. HTML vira texto com quebra a cada bloco (div, p, li, tr…).
     *
     * @return list<string>
     */
    public static function linhas(string $conteudo): array
    {
        if (! mb_check_encoding($conteudo, 'UTF-8')) {
            $conteudo = mb_convert_encoding($conteudo, 'UTF-8', 'ISO-8859-1');
        }

        if (preg_match('/<(html|body|div|p|li|table)\b/i', $conteudo)) {
            $documento = new DOMDocument;
            $anterior = libxml_use_internal_errors(true);
            $documento->loadHTML('<?xml encoding="UTF-8">'.$conteudo, LIBXML_NONET);
            libxml_clear_errors();
            libxml_use_internal_errors($anterior);

            $conteudo = self::textoDoNo($documento->documentElement);
        }

        $linhas = [];

        foreach (preg_split('/\R/u', str_replace("\u{A0}", ' ', $conteudo)) as $linha) {
            $linha = trim(preg_replace('/[ \t]+/u', ' ', $linha));

            if ($linha !== '') {
                $linhas[] = $linha;
            }
        }

        return $linhas;
    }

    private static function textoDoNo(?DOMNode $no): string
    {
        if ($no instanceof DOMText) {
            return preg_replace('/\s+/u', ' ', $no->textContent);
        }

        if (! $no instanceof DOMElement || in_array($no->nodeName, ['script', 'style', 'template', 'head', 'noscript'], true)) {
            return '';
        }

        $texto = '';

        foreach ($no->childNodes as $filho) {
            $texto .= self::textoDoNo($filho);
        }

        $bloco = in_array($no->nodeName, ['div', 'p', 'li', 'ul', 'ol', 'tr', 'td', 'th', 'table', 'br', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'section', 'article', 'nav', 'header', 'footer', 'hr'], true);

        return $bloco ? "\n".$texto."\n" : $texto;
    }

    /** "1.234,56" → "1234.56"; "0,456" → "0.456"; "1.0000" (quantidade do DF) → "1.0000". */
    public static function numero(string $texto): string
    {
        if (! preg_match('/-?\d[\d.,]*/', $texto, $encontrado)) {
            return '0';
        }

        $numero = rtrim($encontrado[0], '.,');

        if (str_contains($numero, ',')) {
            $numero = str_replace(['.', ','], ['', '.'], $numero);
        }

        return (string) BigDecimal::of($numero);
    }

    /** @param  list<string>  $linhas */
    private static function emitente(array $linhas): string
    {
        foreach ($linhas as $indice => $linha) {
            if (preg_match('/^CNPJ\b/iu', $linha)) {
                return $indice > 0 ? $linhas[$indice - 1] : '';
            }
        }

        return '';
    }

    private static function emissao(string $texto): ?DateTimeImmutable
    {
        if (! preg_match('/Emiss[ãa]o\s*:?\s*(\d{2}\/\d{2}\/\d{4})/iu', $texto, $data)) {
            return null;
        }

        return DateTimeImmutable::createFromFormat('!d/m/Y', $data[1]) ?: null;
    }

    /** @param  list<ItemCupom>  $itens */
    private static function valorAPagar(string $texto, array $itens): string
    {
        if (preg_match('/Valor a pagar\s*R?\$?\s*:?\s*([\d.,]+)/iu', $texto, $valor)) {
            return (string) BigDecimal::of(self::numero($valor[1]))->toScale(2);
        }

        $soma = BigDecimal::zero();

        foreach ($itens as $item) {
            $soma = $soma->plus($item->valorTotal);
        }

        if (preg_match('/Descontos?\s*R?\$?\s*:?\s*([\d.,]+)/iu', $texto, $desconto)) {
            $soma = $soma->minus(self::numero($desconto[1]));
        }

        return (string) $soma->toScale(2);
    }

    /** A chave impressa na página; sem ela, a do QR code. */
    private static function chave(string $texto, ?ChaveAcesso $esperada): ChaveAcesso
    {
        if (! preg_match('/(?<!\d)(?:\d{4} ?){10}\d{4}(?!\d)/', $texto, $encontrada)) {
            return $esperada ?? throw CupomInvalido::semChaveNaPagina();
        }

        $chave = ChaveAcesso::de($encontrada[0]);

        if ($esperada !== null && $chave->valor !== $esperada->valor) {
            throw CupomInvalido::outroCupom();
        }

        return $chave;
    }
}
