# ADR 0045 — Variantes do produto e emissão do SKU

## Status

Aceito.

## Contexto

Os ADRs 0042, 0043 e 0044 definem as partes do SKU: modelo, categoria,
aparência (cor e lavagem) e tamanho. O produto do inventário é
identificado pelo código interno `CJ-…`, tem uma categoria e um tipo de
lavagem, e os tamanhos ficam só nos sacos, com quantidades opcionais.
Faltava definir onde o SKU fica gravado, como ele se liga ao produto e o
que pode mudar depois da emissão.

## Decisão

- O produto passa a guardar o modelo do SKU e a cor. A aparência vem do
  par de cor e tipo de lavagem do produto.
- Cada SKU emitido é uma variante do produto (`product_variants`), uma por
  tamanho. O SKU concatena o código do modelo, o da categoria, o da
  aparência e o do tamanho, por exemplo `SKI01AZS34`. O banco garante que
  o SKU é único e que o produto tem uma variante por tamanho.
- O servidor gera os SKUs ao salvar o cadastro do produto. A emissão exige
  modelo ativo e liberado para a categoria, categoria ativa com código,
  cor, lavagem e aparência ativas e tamanho com código. Se faltar algum
  dado, nada é salvo e o campo pendente é indicado. Se o SKU já pertence a
  outro produto, a mensagem indica esse produto.
- Depois da primeira emissão, modelo, categoria, cor e lavagem do produto
  ficam fixos. Novos tamanhos podem ser acrescentados. Variantes emitidas
  não são removidas nem alteradas pelo formulário. A exclusão do produto é
  lógica e mantém o SKU reservado.
- Quem pode editar produtos pode emitir SKUs. Os sacos e o estoque não
  mudam: a variante identifica a peça, não guarda saldo.
- Produtos sem modelo, cor ou tamanhos continuam válidos, sem SKU.

## Alternativas consideradas

Gravar o SKU nos tamanhos dos sacos ligaria a identidade da peça a um
registro de estoque que pode ser consumido ou recontado. Calcular o SKU
na hora, sem gravar, permitiria que uma correção de cadastro mudasse um
código já usado fora do sistema. Permitir mudar a identidade de um produto
com SKUs exigiria reemitir ou manter códigos inconsistentes.

## Consequências

Um produto cadastrado com modelo, categoria, cor ou lavagem errados depois
da emissão precisa ser substituído por outro produto. A remessa por SKU e
a integração com a loja online podem usar `product_variants` como
referência. A correção de variantes emitidas por engano e as permissões
específicas para isso ficam para quando houver necessidade real.
