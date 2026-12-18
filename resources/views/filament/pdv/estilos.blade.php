{{-- Estilos do PDV (balcão e mesa) --}}
<style>
    .olv-pdv { display: grid; grid-template-columns: minmax(0, 1fr) minmax(300px, 400px); gap: 16px; align-items: start; }
    @media (max-width: 900px) { .olv-pdv { grid-template-columns: minmax(0, 1fr); } }
    .olv-pdv-filtros { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
    .olv-pdv-chip { border: var(--olv-borda); border-radius: 999px; padding: 6px 14px; background: var(--olv-branco); font-weight: 600; font-size: 14px; }
    .olv-pdv-chip[aria-pressed="true"] { background: var(--olv-amarelo); box-shadow: var(--olv-sombra-p); }
    .olv-pdv-busca { flex: 1 1 180px; border: var(--olv-borda); border-radius: var(--olv-raio); padding: 6px 10px; background: var(--olv-branco); }
    .olv-pdv-grade { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 10px; }
    .olv-pdv-produto { border: var(--olv-borda); border-radius: var(--olv-raio); background: var(--olv-branco); box-shadow: var(--olv-sombra-p); padding: 12px 10px; min-height: 84px; text-align: left; display: flex; flex-direction: column; justify-content: space-between; gap: 6px; }
    .olv-pdv-produto:active { transform: translate(2px, 2px); box-shadow: none; }
    .olv-pdv-produto strong { font-size: 15px; line-height: 1.2; }
    .olv-pdv-produto span { font-variant-numeric: tabular-nums; color: var(--olv-marinho); font-weight: 700; }
    .olv-pdv-produto.combo { background: var(--olv-creme); }
    .olv-pdv-carrinho { border: var(--olv-borda); border-radius: var(--olv-raio); background: var(--olv-branco); box-shadow: var(--olv-sombra); padding: 12px; position: sticky; top: 72px; }
    .olv-pdv-linha { border-bottom: 1px dashed rgba(21, 42, 82, .3); padding: 8px 0; }
    .olv-pdv-linha-topo { display: flex; align-items: center; gap: 8px; }
    .olv-pdv-linha-nome { flex: 1; font-weight: 600; cursor: pointer; }
    .olv-pdv-linha-nome small { display: block; font-weight: 400; opacity: .75; }
    .olv-pdv-qtd { display: flex; align-items: center; gap: 4px; }
    .olv-pdv-qtd button { width: 32px; height: 32px; border: var(--olv-borda); border-radius: var(--olv-raio); font-weight: 700; background: var(--olv-papel); }
    .olv-pdv-qtd span { min-width: 28px; text-align: center; font-variant-numeric: tabular-nums; }
    .olv-pdv-valor { min-width: 76px; text-align: right; font-variant-numeric: tabular-nums; font-weight: 700; }
    .olv-pdv-detalhe { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; margin-top: 8px; }
    .olv-pdv-detalhe input { width: 100%; border: 1px solid var(--olv-tinta); border-radius: 4px; padding: 4px 6px; }
    .olv-pdv-detalhe label { font-size: 12px; }
    .olv-pdv-mini { border: 1px solid var(--olv-tinta); border-radius: 4px; padding: 4px 8px; font-size: 13px; background: var(--olv-papel); }
    .olv-pdv-totais { margin-top: 10px; font-variant-numeric: tabular-nums; }
    .olv-pdv-totais div { display: flex; justify-content: space-between; padding: 2px 0; }
    .olv-pdv-total { font-size: 24px; font-weight: 800; border-top: var(--olv-borda); margin-top: 6px; padding-top: 6px !important; }
    .olv-pdv-meios { display: flex; flex-wrap: wrap; gap: 6px; margin: 10px 0 6px; }
    .olv-pdv-meio { border: var(--olv-borda); border-radius: var(--olv-raio); padding: 8px 12px; font-weight: 700; background: var(--olv-papel); }
    .olv-pdv-meio[aria-pressed="true"] { background: var(--olv-azul); color: var(--olv-branco); }
    .olv-pdv-pagamento { display: grid; grid-template-columns: 1fr 1fr auto; gap: 6px; align-items: end; margin-top: 6px; }
    .olv-pdv-pagamento input { width: 100%; border: 1px solid var(--olv-tinta); border-radius: 4px; padding: 6px; font-variant-numeric: tabular-nums; }
    .olv-pdv-pagamento label { font-size: 12px; display: block; }
    .olv-pdv-avulso { grid-template-columns: 2fr 1fr auto; margin: 0 0 10px; }
    .olv-pdv-dividir { margin: 4px 0 0; }
    .olv-pdv-receber { width: 100%; margin-top: 12px; border: var(--olv-borda); border-radius: var(--olv-raio); background: var(--olv-amarelo); box-shadow: var(--olv-sombra); font-size: 18px; font-weight: 800; padding: 12px; }
    .olv-pdv-receber:disabled { opacity: .45; box-shadow: none; cursor: not-allowed; }
    .olv-pdv-aviso { margin-top: 8px; color: #b91c1c; font-size: 13px; font-weight: 600; }
    .olv-pdv-atalho { display: none; }
    @media (max-width: 900px) {
        .olv-pdv-atalho { display: flex; position: fixed; left: 12px; right: 12px; bottom: 12px; z-index: 20; justify-content: space-between; align-items: center; border: var(--olv-borda); border-radius: var(--olv-raio); background: var(--olv-amarelo); box-shadow: var(--olv-sombra); padding: 10px 14px; font-weight: 800; color: var(--olv-tinta); }
        .olv-pdv { padding-bottom: 72px; }
    }
    .olv-pdv-troco { margin-top: 8px; background: var(--olv-amarelo); border: var(--olv-borda); border-radius: var(--olv-raio); padding: 6px 10px; font-size: 18px; font-weight: 800; display: flex; justify-content: space-between; }
    .olv-pdv-validade { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 10px; padding: 8px 12px; border-radius: var(--olv-raio); background: #fdf0b8; color: #6b4e00; font-size: 14px; }
    .olv-pdv-validade a { margin-left: auto; font-weight: 700; text-decoration: underline; color: inherit; }
</style>
