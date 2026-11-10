# Comece aqui

Kit para desenvolver a ferramenta de fichas técnicas e CMV da Olívia com o Claude Code.

## O que tem no kit
```
CLAUDE.md                      → memória do projeto (contexto, stack, regras). O Claude Code lê sempre.
docs/01-visao-geral.md         → o que o sistema faz e o que fica de fora
docs/02-dominio-e-calculos.md  → fórmulas de custo, CMV individual e geral (fonte da verdade)
docs/03-modelo-de-dados.md     → tabelas propostas
docs/04-roadmap.md             → fases 0 a 8
docs/05-casos-de-teste.md      → valores esperados (café coado da sua planilha incluído)
docs/06-indices-e-projecoes.md → contas fixas, ponto de equilíbrio, meta diária, fechamento do dia
docs/dados-iniciais/           → insumos, compras e fichas extraídos da planilha + observações
.claude/settings.json          → permissões (libera testes/artisan, pede confirmação para commit, bloqueia leitura do .env)
.claude/skills/implementar-fase    → /implementar-fase N
.claude/skills/conferir-calculos   → /conferir-calculos [produto]
.claude/agents/revisor-calculos.md → subagente que revisa regras de custo
```

## Passo a passo

1. **Crie o projeto Laravel** (fora do kit):
   ```bash
   laravel new olivia-gestao      # escolha: sem starter kit, Pest, SQLite
   cd olivia-gestao
   git init && git add . && git commit -m "Projeto Laravel inicial"
   ```
2. **Copie o conteúdo do kit** para a raiz do projeto (incluindo a pasta oculta `.claude/`).
3. **Abra o Claude Code** na pasta do projeto: `claude`
4. **Primeiro prompt** (fase 0):
   ```
   /implementar-fase 0
   ```
   Ele vai propor o plano (instalar Filament, Pest, brick/math, configurar pt_BR). Revise e aprove.
5. Siga fase por fase: `/implementar-fase 1`, `/implementar-fase 2`…
   Ao final de cada uma: rode o sistema, teste na mão, faça o commit.

## Dicas de uso
- **Modo plano** (Shift+Tab até aparecer "plan mode") para discutir antes de codar — bom para fases novas e mudanças de modelo.
- Uma conversa por fase. Ao trocar de fase, use `/clear` para começar com contexto limpo (o CLAUDE.md é recarregado).
- Quando um número parecer errado: `/conferir-calculos Café coado 100 ml`.
- Se decidir algo novo (ex.: "taxa da maquininha é 3,19%"), peça: "atualize o CLAUDE.md/docs com essa decisão". Assim a próxima sessão já sabe.
- Antes de pedir uma feature grande, escreva o que quer em 3–5 linhas com um exemplo concreto de entrada e saída — é o que mais melhora o resultado.

## Pendência nos dados
Só falta a **quantidade de palitos por pacote** (R$ 17,40). Açúcar, guardanapo e copo já estão como embalagens (Caixa/Pacote) — ver `docs/dados-iniciais/README.md`.
