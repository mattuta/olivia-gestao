# Domínio de compras (importação de cupom)

Classes puras, como em `Custos` (sem Eloquent, Filament nem facades; `BigDecimal` em toda conta).

Fase 15 (`docs/02-dominio-e-calculos.md`, seção 13):
- `ChaveAcesso`: chave de 44 dígitos lida do link do QR code, com DV módulo 11 (CNPJ, modelo, série e número saem dela).
- `LeitorCupomNfce`: página do cupom colada (Ctrl+A/Ctrl+C) ou salva, lida pelo texto visível (layout da SEFAZ-DF e padrão `tabResult`) → `CupomFiscal` com `ItemCupom`; erros em `CupomInvalido`.
- `SugestorInsumoCupom`: cadastro sugerido de insumo novo (unidade base e embalagem) pela descrição e unidade do item.
- `CalculadoraCupom`: rateio do valor a pagar pelos itens e fator do de-para (embalagens por unidade do cupom).

A ponte com o banco fica em `App\Services\ImportacaoCupomService`.
