# ADR 0042 — SKUs independentes da loja online até a integração

- Status: Aceito
- Data: 2026-11-25

## Contexto

A loja online é a quarta loja e já solicita estoque à fábrica pelo mesmo
fluxo das lojas físicas. Ela usa SKUs próprios, independentes do
inventário/PCP, para a operação nos canais digitais, como WhatsApp,
Tray e Bling. O inventário identifica seus produtos pelo código interno
`CJ-…` e aceita um modelo opcional.

O [ADR 0041](0041-identidade-das-pecas-na-integracao.md) aplicou o prazo
de manutenção dos códigos aos dois sistemas. O prazo se refere aos SKUs
que a loja online usa hoje.

## Decisão

- A loja online mantém seus SKUs independentes até o fim de 2026 e passa
  a usar o novo SKU quando a integração entrar em operação. O
  inventário/PCP pode preparar o novo padrão antes da integração.
- O inventário/PCP gera o novo SKU na elaboração da peça, quando os dados
  da variante estiverem definidos. O código combina modelo e categoria,
  aparência (cor e lavagem) e tamanho. Com a integração, a loja online
  recebe a peça com esse mesmo SKU e deixa de cadastrá-lo manualmente.
- A loja online continua pedindo estoque à fábrica como as lojas físicas.
  Os pedidos de estoque e as vendas aos clientes dos canais digitais
  são operações distintas.
- Na transição, preserve os códigos internos, as referências antigas e
  o histórico de pedidos, sacos e movimentações. Confirme a
  correspondência entre os códigos antigos e novos pela referência,
  pela peça ou foto e pelo tamanho. As equivalências incertas ficam
  pendentes. O saldo por tamanho continua desconhecido nos sacos com
  apenas o total de peças até a conferência.
- O RFID entra em etapa posterior para acompanhar automaticamente as
  movimentações internas na loja.

## Alternativas consideradas

Adiar também a preparação no PCP vincularia o trabalho interno ao
calendário da loja online. Manter a geração de SKU na loja após a
integração conservaria o cadastro manual no recebimento.

## Consequências

A preparação no PCP pode avançar enquanto a loja online opera com seus
códigos próprios. Antes da troca na loja, um piloto deve conferir a
elaboração, o pedido de estoque e o recebimento com o mesmo SKU nos dois
sistemas. O contrato de integração, a publicação nos canais digitais e o
tratamento dos cadastros sem correspondência ficam para a implementação.
