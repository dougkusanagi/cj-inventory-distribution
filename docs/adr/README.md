# ADRs

ADR significa Architecture Decision Record.

Use esta pasta para registrar decisões importantes que expliquem por que o sistema foi estruturado de determinada forma.

Formato sugerido:

```text
# ADR 000X — Título

## Status

Accepted

## Contexto

Qual problema precisava ser resolvido?

## Decisão

O que foi decidido?

## Consequências

Quais vantagens, limitações e impactos surgem dessa decisão?
```

ADRs iniciais:

- [0001 — Produto e variações de tamanho](0001-product-and-size-variants.md)
- [0002 — Modelo opcional e código interno automático](0002-optional-model-and-generated-code.md)
- [0003 — Classificação pertence à oferta de estoque](0003-stock-type-belongs-to-offer.md)
- [0004 — Disponibilidade de tamanhos na oferta de estoque](0004-stock-offer-size-availability.md)
- [0005 — Imagens de produto em coleção de mídia](0005-product-images-media-library.md)
- [0006 — Volumes nas ofertas acondicionadas em sacos](0006-stock-offer-volumes.md)
- [0007 — Ativação de produto independente da oferta de estoque](0007-product-activation-independent-of-stock-offer.md)
- [0008 — Modo de definição do estoque total](0008-stock-quantity-mode.md)
- [0009 — Grade e estoque por saco](0009-stock-by-volume.md)
- [0010 — Corte direto para o estoque por saco](0010-stock-by-volume-direct-cutover.md)
- [0011 — Grade Nova nunca aparece no catálogo para lojistas](0011-no-new-grade-in-public-catalog.md)
- [0012 — Pedidos de sacos inteiros com reserva e conferência](0012-whole-sack-orders-proposal.md)
- [0013 — Pedidos do catálogo enviados via WhatsApp](0013-catalog-orders-via-whatsapp.md)
- [0014 — Remover a ativação independente da oferta](0014-remove-stock-offer-activation.md)
- [0015 — Soft deletes para entidades da aplicação](0015-soft-deletes-for-application-entities.md)
- [0016 — Movimentações imutáveis para o estoque físico](0016-stock-movements.md)
- [0017 — Trilha de auditoria administrativa](0017-application-audit-log.md)
- [0019 — Phosphor duotone como biblioteca de ícones](0019-phosphor-duotone-icons.md)

- [0020 — Tipos de lavagem independentes do produto](0020-independent-wash-types.md)
- [0021 — Histórico de novidades por PR com Codex CLI](0021-codex-cli-changelog.md)
- [0022 — Rastreio de erros com Bugsink](0022-bugsink-error-tracking.md)
- [0023 — Perfis de acesso Administrador, Estoque e Marketing](0023-perfis-de-acesso.md)
- [0024 — Tipo de grade no produto e fim da oferta de estoque](0024-tipo-de-grade-no-produto.md)

- [0025 — Painel de produção por lotes](0025-painel-de-producao-por-lotes.md)
- [0026 — Perfil Modelagem e confidencialidade de custos](0026-perfil-modelagem-e-confidencialidade-de-custos.md)
- [0027 — Ficha técnica versionada](0027-ficha-tecnica-versionada.md)
- [0028 — Preço de insumo com vigência](0028-preco-de-insumo-com-vigencia.md)

- [0029 — Confirmação de recebimento de lotes](0029-recebimento-de-lotes.md)

- [0030 — Oficinas nas etapas de produção](0030-oficinas-de-producao.md)

- [0031 — Divisão de lotes entre oficinas](0031-divisao-de-lotes.md)

- [0032 — Grade opcional em lotes de produção](0032-grade-de-producao.md)

- [0033 — Fluxo de produção em canvas](0033-fluxo-de-producao-em-canvas.md)

- [0034 — Novidades por entrega](0034-novidades-por-entrega.md)

- [0035 — Produção somente em canvas](0035-producao-somente-canvas.md)

- [0036 — Etapas de produção unificadas](0036-etapas-de-producao-unificadas.md)

- [0038 — Identidade da loja nos pedidos](0038-identidade-da-loja-nos-pedidos.md)

- [0039 — Rastreabilidade do lote ao saco](0039-rastreabilidade-do-lote-ao-saco.md)

- [0040 — Acesso das lojas](0040-acesso-das-lojas.md)

- [0041 — Identidade das peças na integração com a loja online](0041-identidade-das-pecas-na-integracao.md)

- [0042 — SKUs independentes da loja online até a integração](0042-skus-independentes-da-loja-online.md)

- [0043 — Identidade da aparência no SKU](0043-identidade-da-aparencia.md)

- [0044 — Código fixo do modelo no SKU](0044-codigo-do-modelo-no-sku.md)

- [0045 — Variantes do produto e emissão do SKU](0045-variantes-e-emissao-de-sku.md)
- [0046 — Recebimento da remessa pela loja](0046-recebimento-da-remessa-pela-loja.md)
- [0047 — Arquivo morto e hash das fotos de produto](0047-arquivo-morto-e-hash-das-fotos.md)
