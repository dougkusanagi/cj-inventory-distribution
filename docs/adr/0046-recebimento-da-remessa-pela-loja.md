# ADR 0046 — Recebimento da remessa pela loja

## Status

Aceito.

## Contexto

Finalizar um pedido dá baixa dos sacos no estoque da fábrica, mas o
sistema não sabia se a loja recebeu tudo. A etapa 3 do plano
[lojas, estoques e RFID](../plans/lojas-estoques-rfid.md) pede validar o
envio e o recebimento. Em 27/11/2026 e 30/11/2026 o gerente informou que
a loja escolhe apenas quantos sacos quer e não conta as peças por tamanho
ao receber. A contagem confiável por tamanho só deve existir com o RFID.

## Decisão

- A vendedora confirma o recebimento em Minha loja, uma vez por pedido
  finalizado da própria loja. A unidade conferida é o saco, não a peça.
- Todos os sacos começam marcados como recebidos. A vendedora desmarca os
  que não chegaram e, nesse caso, precisa informar o que aconteceu.
- O pedido guarda quando e quem confirmou (`received_at`, `received_by`) e
  a observação (`receipt_note`). Cada item guarda se faltou
  (`missing_at_receipt`). O histórico do pedido ganha o evento
  "Recebimento confirmado pela loja", com os sacos recebidos e os que
  faltaram.
- A loja não altera a confirmação depois de enviada. O painel do pedido
  mostra o resultado à fábrica.
- O recebimento não muda o estoque da fábrica nem cria saldo da loja. O
  saldo da loja por produto e, com o RFID, por SKU fica para outra decisão.

## Alternativas consideradas

- Contar as peças por tamanho no recebimento: descartada, porque a loja
  não faz essa contagem.
- Exigir a grade completa de cada saco na fábrica: adiada para o RFID.
- Confirmar só o pedido inteiro, sem indicar sacos: descartada, porque não
  mostra qual saco faltou.

## Consequências

- A fábrica passa a ver divergências de expedição por saco, base da
  conferência "enviado × recebido" do plano.
- Ainda não há fluxo para a fábrica resolver um saco faltante nem para
  corrigir uma confirmação errada. Se for preciso, será uma nova decisão.
- Pedidos finalizados antes desta mudança aparecem para a loja como a
  conferir.
