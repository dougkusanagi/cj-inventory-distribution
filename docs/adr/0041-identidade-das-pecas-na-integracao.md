# ADR 0041 — Identidade das peças na integração com a loja online

- Status: Substituído por [0042](0042-skus-independentes-da-loja-online.md)
- Data: 2026-11-25

## Contexto

O inventário identifica o produto pelo código interno `CJ-…` e aceita um
modelo opcional. O projeto `catalogo` atende a operação da loja online nos
canais digitais, como WhatsApp, Tray e Bling. A loja online é a quarta loja e
já solicita estoque da fábrica pelo mesmo fluxo das lojas físicas.

O documento `docs/produtos-modelos-e-referencias.md` do projeto `catalogo`
registra o padrão novo de SKU e encontrou códigos nesse formato em uma
consulta de 11/11/2026. O uso de ponta a ponta e a correspondência com o
estoque atual ainda precisam ser conferidos antes da migração.

## Decisão

- Até o fim de 2026, a operação segue com os códigos atuais. A adoção do novo
  formato na fábrica e na loja online acontecerá na entrega da integração.
  A passagem de ano por si só não inicia a migração.
- No fluxo integrado, o inventário/PCP gera o SKU durante a elaboração da
  peça, assim que os dados da variante estiverem definidos. Cada SKU combina
  o código pai do modelo e da categoria, a aparência (cor e lavagem) e o
  tamanho. A loja online recebe e usa o mesmo SKU ao receber a peça. A
  equipe da loja deixa de criar o código manualmente.
- A loja online continua solicitando estoque como uma loja física. A
  integração vincula os produtos recebidos ao destino da loja online e
  mantém os pedidos de reposição da fábrica distintos das vendas aos
  clientes nos canais digitais.
- Na transição, mantenha os códigos internos e as referências antigas para
  consulta e preserve os pedidos, sacos e movimentações já registrados.
  Confirme a correspondência pela referência, pela peça ou foto e pelo
  tamanho antes de vincular um cadastro antigo. Equivalências incertas ficam
  pendentes. Quando um saco tiver apenas o total de peças, o saldo por
  tamanho continua desconhecido até a conferência.
- O RFID entra em uma etapa posterior para acompanhar automaticamente as
  movimentações internas da loja.

## Alternativas consideradas

Mudar os códigos por reposição antes da integração exigiria que a equipe
conciliasse os dois sistemas durante a operação. Manter a geração de SKU na
loja online conservaria o cadastro manual após o recebimento. Gerar o
identificador na elaboração permite que a peça já chegue com o código que a
loja vai usar.

## Consequências

Antes da entrega integrada, a equipe precisa conferir os cadastros e testar
o ciclo de elaboração, pedido de estoque e recebimento com um produto
piloto, usando o mesmo SKU nos dois sistemas. A migração dos cadastros
legados pode avançar conforme os vínculos forem confirmados.

O contrato de troca entre os sistemas, a responsabilidade pela publicação
em cada canal e o tratamento dos cadastros sem correspondência continuam
como decisões da implementação. O desenho de leitores, etiquetas e eventos
RFID fica para a etapa de movimentações internas.
