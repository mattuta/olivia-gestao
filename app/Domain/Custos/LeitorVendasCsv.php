<?php

namespace App\Domain\Custos;

use Brick\Math\BigDecimal;

/**
 * Lê vendas de um período em CSV: "produto;quantidade" (ou separado por vírgula), com ou sem cabeçalho.
 * Aceita vírgula decimal ("12,5"). Linhas inválidas viram mensagens de erro; as demais seguem.
 */
final class LeitorVendasCsv
{
    public static function ler(string $conteudo): LeituraVendasCsv
    {
        $conteudo = preg_replace('/^\xEF\xBB\xBF/', '', $conteudo); // BOM do Excel
        $linhasTexto = preg_split('/\r\n|\r|\n/', trim($conteudo));
        $separador = self::separador($linhasTexto[0] ?? '');

        $linhas = [];
        $erros = [];

        foreach ($linhasTexto as $indice => $texto) {
            $numero = $indice + 1;

            if (trim($texto) === '') {
                continue;
            }

            [$produto, $quantidade] = array_pad(array_map('trim', str_getcsv($texto, $separador, '"', '')), 2, '');

            if ($indice === 0 && mb_strtolower($produto) === 'produto') {
                continue; // cabeçalho
            }

            $quantidadeNormalizada = str_replace(',', '.', $quantidade);

            if ($produto === '') {
                $erros[] = "Linha {$numero}: produto vazio.";
            } elseif (! is_numeric($quantidadeNormalizada) || BigDecimal::of($quantidadeNormalizada)->isNegative()) {
                $erros[] = "Linha {$numero}: quantidade inválida (\"{$quantidade}\").";
            } else {
                $linhas[] = new LinhaVendaCsv($numero, $produto, $quantidadeNormalizada);
            }
        }

        return new LeituraVendasCsv($linhas, $erros);
    }

    /** Ponto e vírgula (padrão do Excel em pt-BR) se aparecer na primeira linha; senão vírgula. */
    private static function separador(string $primeiraLinha): string
    {
        return str_contains($primeiraLinha, ';') ? ';' : ',';
    }
}
