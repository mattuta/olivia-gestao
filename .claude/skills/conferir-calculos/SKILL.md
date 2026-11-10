---
name: conferir-calculos
description: Confere se as regras de custo/CMV implementadas batem com docs/02-dominio-e-calculos.md e os casos dourados. Use após mudanças em app/Domain/Custos, migrations de custo ou quando o usuário desconfiar de um valor.
---

# Conferir cálculos

1. Rode `php artisan test --filter=Custos` (e a suíte completa se algo falhar).
2. Delegue ao subagente `revisor-calculos` a revisão do diff atual (`git diff` + arquivos em `app/Domain/Custos/`).
3. Se o usuário citou um produto específico ($ARGUMENTS), use `php artisan tinker` para calcular a ficha passo a passo e mostre uma tabela: componente, qtd base, custo unitário, custo da linha; depois custo unitário, CMV %, preço sugerido.
4. Compare com o que a tela mostra. Aponte divergências e a causa provável; não altere valores esperados dos casos dourados.
