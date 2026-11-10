# Dados iniciais

Extraídos da planilha `FICHAS_TECNICAS.xlsx` (abas ESTOQUE e FICHA_CAFÉ_COADO_100ml), já ajustados ao modelo de **embalagens**.
Ordem dos seeders: `insumos.csv` → `embalagens.csv` (filhas antes das mães) → `compras.csv` → `fichas.json`.

## Correções feitas em relação à planilha
| Item | Planilha | Agora |
|---|---|---|
| Açúcar sachê | 800 "unidades" digitadas, descrição "CX 400 UN" | Caixa = 400 Sachês; compra de **2 Caixas** = 800 un (custo igual: R$ 0,0495/un) |
| Guardanapo | 250 "unidades" digitadas, descrição "PT 50 FL" | Pacote = 50 un; compra de **5 Pacotes** = 250 un (custo igual: R$ 0,052/un) |
| Copo | "milhero" 1000 | Caixa (milheiro) = 1000 un |
| Palito | R$ 17,40 sem quantidade → `#DIV/0!` | Embalagem **pendente**; compra é pulada no seeder; ficha mostra "custo incompleto" até informar o conteúdo |

**Para fechar o palito:** preencha `quantidade_contida` da linha do palito em `embalagens.csv` e remova a observação "SEEDER: pular" em `compras.csv` (ou cadastre direto na tela). Ex.: se forem 500 palitos, o custo fica R$ 0,0348/un.

## Outras observações
- A planilha não tem fórmulas: os valores estão digitados, por isso nada se atualiza sozinho.
- "Água + energia" (R$ 0,05) é estimativa fixa; mantida como custo adicional que entra no CMV, como hoje.
