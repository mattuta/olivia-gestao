# Olívia — Gestão (fichas técnicas e CMV)

Ferramenta interna da **Olívia — Café e Ateliê** (cafeteria de café especial em Planaltina/DF, MEI, operação pequena).
Objetivo inicial: montar **fichas técnicas** e calcular **CMV individual** (por produto) e **CMV geral** (do cardápio / do período). Depois: **índices e metas** (contas fixas, ponto de equilíbrio, quanto vender por dia) e acompanhamento diário.
Usuário: o próprio dono (desenvolvedor PHP/Laravel experiente). Uso de 1–2 pessoas. Sem multiempresa.

Idioma: interface, nomes de domínio e mensagens em **português do Brasil**. Código (classes, métodos, colunas) também em português quando for termo de domínio (`Insumo`, `FichaTecnica`, `rendimento`), inglês para termos técnicos genéricos (`Service`, `Resource`, `created_at`).

## Leia antes de mexer em cálculos
- @docs/02-dominio-e-calculos.md — regras e fórmulas (fonte da verdade)
- @docs/03-modelo-de-dados.md — tabelas e relacionamentos
- `docs/04-roadmap.md` — fases e escopo de cada uma (leia ao iniciar uma fase)
- `docs/05-casos-de-teste.md` — casos dourados com valores esperados
- `docs/06-indices-e-projecoes.md` — ponto de equilíbrio, metas diárias, contas fixas, fechamento do dia (fases 5–7)
- `docs/07-uso-local.md` — rodar na cafeteria, backup, começar com dados reais
- `docs/08-servidor-ubuntu.md` — servidor no notebook com Ubuntu (Nginx + PHP-FPM; scripts em `servidor/ubuntu/`)
- `docs/09-servidor-vps.md` — servidor num VPS de 1 GB com domínio e HTTPS (scripts em `servidor/vps/`; atualizar com o `servidor/ubuntu/atualizar.sh`)
- `docs/manual/` — manual de uso (página Ajuda). Ao criar ou mudar uma tela, atualizar o capítulo e o "Como usar" em `App\Support\Manual::TELAS`
- `docs/dados-iniciais/` — dados reais da planilha atual (usar nos seeders)

## Stack
- PHP 8.4.1+, **Laravel** 13, **Filament** 5 (painel admin) + Livewire
- Formatação de exibição (R$, %, números pt_BR): `App\Support\Formato`
- Visual: tema neo brutalista com as cores da marca em `public/css/olivia/tema.css` (CSS puro sobre as classes `fi-*`, sem build/Node; carregado em `IdentidadeOlivia`). Tema opcional **Bauhaus** (Sistema → Aparência, chave `tema`) em `public/css/olivia/bauhaus.css`, carregado por cima: redefine as variáveis `--olv-*` e acrescenta formas; fonte Jost local em `public/fonts/jost/` (OFL). Tema opcional **Clean** (estilo iOS) em `public/css/olivia/clean.css`, do mesmo jeito; fonte do sistema na Apple, senão Inter local em `public/fonts/inter/` (OFL). Tela nova usa as variáveis `--olv-*` para funcionar em todos os temas; cores com significado (status, erro) ficam fixas. Logo e janela em `public/images/marca/` (vetores tirados de `docs/ID VISUAL OLIVIA CAFÉ PDF.pdf`). Sem modo escuro.
- Banco: **SQLite** no desenvolvimento e no início da produção (migrations compatíveis com MySQL)
- Testes: **Pest**
- Precisão numérica: **brick/math** (`BigDecimal`) em toda conta de custo. Nunca usar `float` para dinheiro ou custo.
- Formatação: Laravel Pint (padrão do Laravel)

## Comandos
- Testes: `php artisan test` (ou `./vendor/bin/pest --filter=Nome`)
- Formatar: `./vendor/bin/pint`
- Banco do zero com dados reais: `php artisan migrate:fresh --seed` (pedir confirmação antes)
- Servidor: `composer run dev` (uso real na cafeteria: `iniciar-olivia.bat`, ver `docs/07-uso-local.md`)
- Backup do banco: `php artisan olivia:backup`; tirar o cenário de exemplo: `php artisan olivia:limpar-exemplo`

## Regras de arquitetura
1. **Cálculo fica fora do Eloquent e do Filament.** Toda regra de custo vive em `app/Domain/Custos/` como classes puras (ex.: `CalculadoraFicha`, `ConversorUnidade`) que recebem dados e devolvem resultados (DTOs). Models e Resources só chamam essas classes.
2. **Unidades base:** `g`, `ml`, `un`. Tudo é convertido para a unidade base antes de calcular (`kg→g`, `l→ml`). Converter entre massa e volume é proibido sem densidade explícita.
3. **Armazenamento:** preços em `decimal(12,2)`; custos unitários em `decimal(14,6)`; quantidades em `decimal(12,3)`; percentuais como fração `decimal(6,4)` (0.2500 = 25%). Arredondar **só na exibição** (2 casas para R$, 1 casa para %).
4. **Custo calculado é derivado**, não digitado. Pode ser cacheado em coluna, mas sempre recalculável por um comando/serviço; ao mudar o custo de um insumo, recalcular as fichas que dependem dele (incluindo sub-receitas em cascata).
5. Sub-receitas podem conter outras sub-receitas. **Detectar ciclos** e bloquear.
6. **Compras sempre por embalagem cadastrada** (ver seção 2 de `docs/02-dominio-e-calculos.md`). O item de compra guarda cópia do conteúdo da embalagem; editar a embalagem não altera compras antigas.
7. Insumo sem custo (sem compra registrada) **não** quebra a conta: entra como R$ 0 e a ficha mostra um **aviso** "custo incompleto".

## Convenções de trabalho
- Antes de implementar uma fase: ler `docs/04-roadmap.md`, propor plano curto, esperar aprovação.
- Todo cálculo novo nasce com teste Pest; os casos de `docs/05-casos-de-teste.md` devem passar sempre.
- Migrations novas em vez de editar migrations já aplicadas (exceto na fase 0/1 antes do primeiro deploy).
- Commits pequenos, mensagem em português no imperativo ("Adiciona cadastro de insumos").
- Não instalar pacotes além dos listados sem perguntar.

## Glossário rápido
- **Insumo**: tudo que é comprado (ingrediente, embalagem, descartável).
- **Embalagem**: forma como o insumo é comprado (Pacote = 50 un, Caixa = 400 Sachês). Pode conter outra embalagem. Compra é sempre feita em embalagens, nunca em quantidade solta.
- **Compra**: registro de aquisição de um insumo em N embalagens → define o custo por unidade base.
- **Preparação (sub-receita / ficha de produção)**: receita feita em lote com rendimento (ex.: 2 L de café coado, massa de pão de queijo).
- **Produto (ficha de venda)**: item do cardápio vendido ao cliente (ex.: "Café coado 100 ml"), composto de preparações, insumos e custos adicionais.
- **CMV**: custo da mercadoria vendida ÷ preço de venda.
- **CMV alvo**: CMV desejado; gera o **preço sugerido**.
- **Margem de contribuição (MC %)**: 1 − (CMV % + taxas % + perdas %). O que sobra de cada R$ vendido para pagar as contas fixas.
- **Ponto de equilíbrio**: faturamento mensal que paga todas as contas fixas (incluindo pró-labore) com lucro zero.
- **Meta do dia**: (contas fixas + lucro desejado) ÷ MC %, distribuída pelos dias abertos (com peso por dia da semana).
