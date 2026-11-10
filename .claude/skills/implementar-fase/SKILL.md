---
name: implementar-fase
description: Inicia a implementação de uma fase do roadmap (docs/04-roadmap.md). Use quando o usuário pedir para começar ou continuar uma fase, ex. "/implementar-fase 2".
---

# Implementar fase do roadmap

Fase pedida: $ARGUMENTS

1. Leia `docs/04-roadmap.md` (só a fase pedida e as anteriores, para contexto), `docs/02-dominio-e-calculos.md`, `docs/03-modelo-de-dados.md` e os casos da fase em `docs/05-casos-de-teste.md`.
2. Rode `git status` e `php artisan test` para saber o ponto de partida. Se houver teste falhando, avise antes de seguir.
3. Apresente um **plano curto** (arquivos a criar/alterar, migrations, classes de domínio, telas, testes) e **pare para aprovação**.
4. Após aprovação, implemente nesta ordem:
   a. Testes Pest dos casos dourados da fase (devem falhar primeiro).
   b. Classes puras em `app/Domain/Custos/` até os testes passarem.
   c. Migrations, models, relacionamentos.
   d. Telas Filament.
   e. Seeders com `docs/dados-iniciais/`.
5. Rode `php artisan test` e `./vendor/bin/pint`. Corrija até ficar verde.
6. Atualize `docs/04-roadmap.md` marcando o que foi feito (e qualquer decisão que mudou o modelo em `docs/03-modelo-de-dados.md`).
7. Mostre um resumo e uma sugestão de mensagem de commit. Não faça commit sem confirmação.
