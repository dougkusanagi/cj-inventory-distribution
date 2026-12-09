# Arquitetura

## Visão geral

O sistema é uma aplicação Laravel monolítica.

O objetivo inicial é manter produto, disponibilidade de estoque e pedido como conceitos separados para permitir evolução posterior sem antecipar um PCP completo.

### Atualização de catálogo, pedidos e estoque (15/09/2026)

O [plano de catálogo e pedidos](CATALOGO-E-PEDIDOS.md) descreve o catálogo,
reserva e operação de pedidos atualmente implementados, incluindo separação,
conferência, divergências e auditoria. A proposta de sacos inteiros foi
aceita no ADR 0012; a exclusão definitiva de Grade Nova está no ADR 0011.
As movimentações imutáveis do estoque físico e a trilha transversal de
auditoria foram adicionadas nos ADRs 0016 e 0017.

O catálogo técnico de insumos usa cadastro próprio, com código estável, tipo
e unidade. Administradores mantêm os registros e o perfil Modelagem consulta
os dados técnicos, conforme o [ADR 0026](adr/0026-perfil-modelagem-e-confidencialidade-de-custos.md).

Preços vigentes e históricos são reservados ao Administrador, assim como os
custos-base. O [ADR 0028](adr/0028-preco-de-insumo-com-vigencia.md) define a
seleção do preço e o vínculo com a revisão da ficha.

A ficha técnica versionada preserva as revisões por produto. A aprovação
congela preços e substitui a revisão aprovada anterior em transação. A
Modelagem consulta apenas dados técnicos. Veja o
[ADR 0027](adr/0027-ficha-tecnica-versionada.md).

A revisão aprovada fica vinculada ao lote criado e aos filhos da divisão.
A entrada manual opcionalmente identifica o lote de origem de cada saco
e abate a quantidade ensacada. O estorno recompõe o saldo. Veja o
[ADR 0039](adr/0039-rastreabilidade-do-lote-ao-saco.md).

## Modelo de domínio

```mermaid
erDiagram
    ProductColor ||--o{ ProductAppearance : compoe
    WashType ||--o{ ProductAppearance : compoe
    ProductModel }o--o{ Category : aceita
    ProductModel |o--o{ Product : identifica
    ProductColor |o--o{ Product : colore
    Product ||--o{ ProductVariant : emite
    ProductAppearance ||--o{ ProductVariant : compoe
    Product ||--o{ TechnicalSheet : possui
    TechnicalSheet o|--o{ ProductionBatch : orienta
    ProductionBatch o|--o{ StockOfferVolume : origina
    TechnicalSheet ||--o{ TechnicalSheetMaterial : usa
    TechnicalSheet ||--o{ TechnicalSheetCost : registra
    Material ||--o{ TechnicalSheetMaterial : referencia
    CostItem ||--o{ TechnicalSheetCost : referencia
    Material ||--o{ MaterialPrice : possui
    User ||--o{ MaterialPrice : registra
    Product ||--o{ StockOfferVolume : possui
    StockOfferVolume ||--o{ StockOfferVolumeItem : contem
    Order ||--o{ OrderItem : contem
    Store o|--o{ Order : recebe
    Store o|--o{ User : vincula
    OrderItem }o--|| StockOfferVolume : reserva
    Order ||--o{ OrderEvent : registra
    User ||--o{ OrderEvent : realiza
    StockMovement ||--o{ StockMovementItem : registra
    StockMovementItem }o--o| StockOfferVolume : referencia
    Workshop ||--o{ ProductionBatch : recebe
    Product ||--o{ ProductionBatch : possui
    ProductionBatch o|--o{ ProductionBatch : divide
    ProductionBatch ||--o{ ProductionBatchItem : possui
    ProductionBatch ||--o{ ProductionBatchEvent : registra
    User ||--o{ ProductionBatchEvent : realiza
    User ||--o{ ProductionStageAssignment : responde
    AuditLog }o--|| AdministrativeEntity : audita
```

O catálogo exige autenticação. Usuários com perfil Loja têm vínculo com
`Store`. Esse vínculo define o destino do pedido e limita seu histórico em
Minha loja. Veja o [ADR 0040](adr/0040-acesso-das-lojas.md).

## Painel de produção

`ProductionBatch` representa uma quantidade de um produto em uma etapa fixa.
A criação começa no Planejamento; cada avanço ou correção registra um evento imutável
com autor e horário. A versão impede que operações simultâneas sobrescrevam
mudanças. O administrador vê todos os lotes; usuários de Produção veem e
movem apenas os lotes em seus setores atribuídos. Cada envio aguarda confirmação no setor de destino antes de outro avanço;
o recebimento registra autor e horário (ADR 0029). Costura e Lavanderia (lavagem e tintura) podem ser atribuídas a oficinas ativas, com nomes preservados nos
eventos (ADR 0030). O administrador pode desfazer
o último avanço com motivo e excluir um lote apenas antes do primeiro avanço.
Enviar um lote para o estoque (etapa "Estoque", valor `completed`) não altera sacos ou movimentações de estoque (ADR 0025).

Um lote recebido pode ser dividido ao enviar para oficinas diferentes da próxima
etapa. A operação bloqueia o lote e as oficinas, exige que a soma dos filhos
corresponda ao total original e registra a divisão na mesma transação. O lote
original sai dos totais ativos e permanece no histórico; os filhos aguardam
recebimento e mantêm vínculo com ele. A divisão não altera estoque (ADR 0031).

A grade opcional de `ProductionBatchItem` guarda tamanhos textuais e quantidades
inteiras, cuja soma corresponde ao lote. Um usuário autorizado pode alterar ou
limpar a grade de um lote recebido que ainda não foi para o estoque; o evento guarda os valores
anteriores e posteriores. A divisão exige distribuir cada tamanho conhecido
entre os filhos, sem alterar sacos de estoque (ADR 0032).

O painel usa somente o fluxo em canvas (`production/flow`, com `@xyflow/react`),
tanto na rota principal quanto no endereço compatível `/painel/producao/fluxo`.
As ações e gavetas ficam em `useProductionActions`. O fluxo limita os lotes de
"No estoque" aos últimos 7 dias, sem alterar os totais (ADRs 0033 e 0035).

## Product

Representa a identidade da peça.

Campos sugeridos:

```text
id
code
model nullable
name
notes nullable
is_active
created_at
updated_at
```

### `code`

Identificador interno obrigatório e gerado automaticamente.

Exemplo:

```text
CJ-000123
```

Não deve depender do `model`.

### `model`

Código/modelo comercial ou industrial da fábrica.

É opcional.

Exemplo:

```text
2451
```

Um produto sem modelo continua plenamente utilizável.
O produto inicia ativo, mas pode ser desativado independentemente do estoque.
Produtos inativos não aparecem no catálogo compartilhado.

Um produto também pode ser salvo sem sacos em estoque.

## Tipos de lavagem

Os tipos de lavagem possuem cadastro próprio (`WashType`, ADR 0020), com nome único,
ativação e exclusão lógica. O produto guarda um vínculo opcional
`wash_type_id`. O formulário oferece seleção com busca por texto e cadastro
rápido pela última opção da lista, após pesquisar o nome; produtos e catálogo
podem ser filtrados por lavagem.
Tipos inativos permanecem nos vínculos existentes, mas não podem receber
novas atribuições. Tipos vinculados a produtos, inclusive excluídos
logicamente, devem ser desativados em vez de excluídos.

O cadastro de lavagens é independente do produto e poderá ser referenciado
pela futura ficha técnica, preservando os IDs. A ficha técnica e a ordem de
produção continuam fora do escopo atual.

## Tamanhos por saco

O tamanho pertence a um `StockOfferVolumeItem`, e não ao produto.
Ele é uma string e é único dentro do saco, mas pode aparecer em sacos
diferentes.

Exemplos de tamanho:

```text
34
36
P
M
G
GG
3G
```

A interface oferece presets para acelerar o cadastro:

- Numérica feminina
- Letras
- Personalizada

Esses presets são apenas conveniência de interface. O domínio aceita qualquer
tamanho válido e não inclui presets masculino ou de tamanho único sem requisito
explícito.

## Tipo de grade

O tipo de grade pertence ao produto (`products.stock_offer_type`, ADR 0024),
que tem um único tipo, mesmo sem estoque. O padrão é Grade Nova.

Tipos:

```text
replenishment
new_grade
broken_grade
```

Rótulos:

```text
Reposição
Grade Nova
Grade Furada
```

O cadastro não infere o tipo a partir das quantidades. A entrada de estoque usa
o tipo do produto: Reposição e Grade Nova pedem só o total de sacos e de peças;
Grade Furada pede motivo e permite tamanhos por saco.

A edição do produto pode mudar o tipo. Com sacos em estoque, a mudança gera
uma movimentação de origem `reclassification`, sem alterar quantidades, com o
tipo anterior e o novo nos estados de cada saco. Pedidos e movimentações
preservam o tipo em seus snapshots. Como Grade Nova não entra em pedidos, a
mudança para Grade Nova é bloqueada enquanto houver sacos reservados.

A disponibilidade usa a soma de `StockOfferVolume.total_quantity`: o produto
só aparece quando está ativo, existe ao menos um saco disponível e o total
agregado é maior que zero.

Além dessas condições, o catálogo para lojistas **nunca mostra Grade Nova**.
O scope `Product::availableForCatalog` aplica essa exclusão antes de enviar os
dados ao frontend. Grade Nova continua válida para gestão interna, sem opção
de publicá-la no catálogo.

## StockOfferVolume

Representa um saco físico do produto.

Campos sugeridos:

```text
id
product_id
sort_order
total_quantity
created_at
updated_at
```

A posição define o nome exibido
(`Saco 1`, `Saco 2`) e pode mudar sem trocar a identidade persistida.

## StockOfferVolumeItem

Representa um tamanho dentro de um saco.

Campos sugeridos:

```text
id
stock_offer_volume_id
size
sort_order
is_active
quantity nullable
created_at
updated_at
```

`size` é string e é único dentro do saco, mas pode aparecer em sacos
diferentes. `is_active` registra se o tamanho está presente. Quando falso,
`quantity` deve ser nula; quando verdadeiro, a quantidade continua
opcional.

Cada saco usa um dos dois modos:

- sem quantidade numérica em tamanho ativo, `total_quantity` é manual;
- com ao menos uma quantidade numérica em tamanho ativo,
  `total_quantity` é calculado pela soma das quantidades numéricas ativas.

O segundo modo também é acionado quando a quantidade é zero. Valores nulos
representam contagem desconhecida e não impedem registrar a presença do
tamanho. O total do produto é a soma dos totais dos seus sacos.

## Migração do modelo de estoque

O modelo vigente nasce diretamente com `StockOfferVolume` e
`StockOfferVolumeItem`. Não há tabelas, colunas ou contratos de compatibilidade
para a estrutura anterior; o total agregado é sempre calculado a partir dos
sacos persistidos.

## Movimentações de estoque

`StockOfferVolume` continua sendo a fonte canônica do estado físico atual.
`StockMovement` e `StockMovementItem` registram entradas, saídas e estornos de
sacos inteiros, com snapshots do produto, tipo de grade, saco, tamanhos e estados
anterior/posterior. As duas entidades são imutáveis e não usam `SoftDeletes`.

Entradas e saídas manuais exigem usuário da equipe, motivo e chave de
idempotência. Entradas de Grade Nova e Reposição pedem apenas o total de sacos
e de peças: o formulário distribui as peças entre os sacos e o servidor grava
o motivo padrão `Entrada de <tipo>`. Entradas de Grade Furada continuam
exigindo motivo e permitem informar a grade de cada saco. A finalização de pedido cria uma única saída na mesma transação
que consome os sacos e conclui o pedido; cancelamento apenas libera a reserva.
O catálogo e o dashboard consultam os sacos disponíveis e reservados, nunca
somam o histórico para derivar saldo.

Depois que um saco possui movimentação, o CRUD de produto o exibe em modo de
leitura e não pode alterar total, grade ou quantidades. Ajustes passam pelas
actions de estoque e são representados por estornos vinculados.

A correção de contagem permite selecionar vários sacos do mesmo produto e
aplicar contagens ou remover cadastros incorretos em uma única transação.
Remover um cadastro gera ajuste de saldo com motivo, autor e snapshots,
encerra e exclui logicamente o saco. A origem `adjustment` distingue essa
correção de uma saída operacional. Sacos reservados, consumidos ou alterados
desde a abertura do formulário impedem toda a correção. Entradas e saídas manuais não
possuem limite de 50 sacos por lançamento.

## Auditoria administrativa

`AuditLog` registra criação, alteração, exclusão lógica, restauração e exclusão
definitiva de produtos, categorias, tipos de lavagem, sacos, tamanhos, configurações e
usuários. O registro é imutável, não usa `SoftDeletes` e remove atributos de
autenticação dos snapshots. Ele não substitui `OrderEvent` nem participa do
cálculo de estoque.

## Order

Representa um pedido feito pela tela compartilhada.

Campos sugeridos:

```text
id
requester_name
status
notes nullable
submitted_at
completed_at nullable
canceled_at nullable
idempotency_key nullable (unique)
idempotency_payload_hash nullable
created_at
updated_at
```

Status:

```text
pending
completed
canceled
```

O cadastro operacional de lojas é privado. `orders.store_id` é opcional para
preservar pedidos antigos e nomes ainda sem correspondência. As actions de
pedido associam uma loja ativa pelo nome normalizado e mantêm
`orders.store_name` como registro do texto informado. A consulta de destino
agrega quantidades dos itens de pedidos finalizados, inclusive de lojas
inativas. Veja o ADR 0038.

## OrderItem

Campos sugeridos:

```text
id
order_id
stock_offer_volume_id
product_id
total_quantity
product_name_snapshot
product_model_snapshot nullable
size_grid
separated_at/by nullable
checked_at/by nullable
divergence note and resolution nullable
created_at
updated_at
```

Os snapshots preservam o texto original do pedido mesmo que o cadastro do produto seja alterado depois.

## Fluxo de pedido

O registro público exige uma chave de idempotência. A criação, reserva e
snapshot acontecem em uma transação; repetir a mesma chave com o mesmo payload
retorna o pedido original e usar a chave com outro payload é rejeitado.
Separação, conferência e divergência são progresso do status `Pendente`.
O envio público aceita até 10 tentativas por minuto e 30 por hora por IP,
além de 10 por hora por sessão. As reservas não expiram automaticamente;
a equipe finaliza ou cancela os pedidos pendentes.
Finalizar exige todos os sacos conferidos, sem divergência aberta e ainda
reservados. Cada mudança relevante grava um `OrderEvent` com autor, motivo e
metadados mínimos.

```text
Vendedora acessa tela compartilhada
        ↓
Visualiza produtos disponíveis
        ↓
Seleciona produto/tamanho/quantidade
        ↓
Adiciona à sacola
        ↓
Revisa pedido
        ↓
Informa identificação necessária
        ↓
Envia pedido
        ↓
Pedido fica Pendente
        ↓
Sistema gera link `wa.me` com o pedido
        ↓
Responsável abre o link (sem comprovar o envio)
        ↓
Admin finaliza ou cancela
```

No painel, `Finalizar pedido` só fica disponível depois que a pessoa da equipe
abre o link `wa.me`. Essa confirmação é apenas do clique no navegador; não é
persistida como prova de envio ou entrega da mensagem.

## Mensagem de WhatsApp

Exemplo:

```text
*Pedido de estoque*

Calça Wide Leg — Mod. 2451
- 34: 2 peças
- 38: 3 peças

Jaqueta Jeans Oversized
- M: 1 peça
- G: 2 peças

Total: 8 peças
```

A mensagem deve ser gerada dinamicamente a partir do pedido.

## Imagens

O cadastro deve aceitar:

- upload de arquivo;
- captura pela câmera do dispositivo.

As imagens pertencem à coleção `product-images` da Spatie Media Library, com
limite de cinco imagens por produto. As listagens devem preferir a conversão
`thumb`, em WebP, para reduzir o carregamento; o formulário pode usar a imagem
original quando necessário.

O servidor rejeita uploads com largura ou altura superior a 4096 px antes
de decodificar a imagem. A normalização do arquivo principal acontece antes
da transação de estoque. Alterações exclusivas de fotos bloqueiam somente o
produto em uma transação própria, sem adquirir o lock global de estoque.

As listagens e o formulário carregam somente sacos não consumidos; totais
históricos são agregados pelo banco. Os sacos consumidos permanecem
consultáveis no histórico paginado de movimentações do produto.

Tratamentos necessários:

- corte;
- rotação;
- espelhamento.

O editor é obrigatório para cada foto adicionada ou ajustada. O recorte 4:5 é
canônico para o arquivo final, a miniatura e a exibição no catálogo. Depois do
recorte, o navegador exporta a imagem final em WebP para reduzir o espaço
ocupado; quando o navegador não oferece essa conversão, usa JPEG como fallback.
Imagens muito grandes também são reduzidas antes da abertura do editor.

Preferir realizar manipulações interativas no cliente e enviar ao servidor a imagem final.

No servidor:

- validar formato e tamanho;
- gerar e manter os arquivos pela Spatie Media Library;
- armazenar a mídia no disco público configurado;
- evitar confiar no nome original do arquivo;
- registrar `sha256`, `size`, `width` e `height` do original em
  `custom_properties`;
- gerar a miniatura só quando o original cobre 480 × 600 px e ela fica menor
  que o original; senão, a interface usa o original;
- mover fotos removidas ou substituídas para o disco privado `media-archive`,
  que guarda cada dia por 30 dias (ADR 0047).

## Tela compartilhada

Para o MVP, a tela deve priorizar simplicidade e uso mobile.

Requisitos:

- listar somente produtos disponíveis;
- não listar produtos sem saco físico ou com soma de sacos igual a zero;
- mostrar a foto de capa, nome, modelo quando houver, tipo e estoque disponível;
- permitir selecionar sacos físicos distintos, sem multiplicar um mesmo saco;
- manter uma sacola;
- revisar antes de enviar.

A forma de autenticação/compartilhamento deve permanecer simples. Não criar um sistema complexo de usuários e permissões antes de existir necessidade.

## Perfis de acesso

O painel tem quatro perfis (ADRs 0023 e 0025): Administrador e Estoque operam produtos,
estoque, pedidos e configurações do catálogo; Marketing acessa apenas a tela
“Fotos dos produtos”, onde adiciona, remove, recorta, gira e ordena fotos e
escolhe a capa. Produção acompanha e envia lotes apenas nos setores atribuídos,
sem acesso ao estoque, pedidos ou catálogo. As restrições ficam nas rotas e
policies, não apenas no menu.
Somente Administrador acessa a tela “Usuários”, com criação, edição de
nome/e-mail/perfil, desativação/reativação e envio de link para definir a senha.
As contas novas recebem senha aleatória que não é exibida. O link usa o broker
nativo de recuperação do Laravel, expira em 60 minutos e confirma o e-mail
quando utilizado. Falha no envio preserva a conta e permite reenvio.

`User.is_active` bloqueia autenticação e sessões de contas desativadas, sem
apagar o histórico. Mudanças de acesso invalidam tokens de lembrança,
links de senha e sessões armazenadas no banco. O próprio administrador não
pode remover seu acesso pela gestão e a aplicação impede remover o último
administrador ativo, inclusive na exclusão do próprio perfil.

O cadastro público permanece fechado. O comando `php artisan user:create`,
que pergunta o perfil, continua disponível.

## Evolução futura

Esta estrutura deve permitir adicionar posteriormente:

```text
Produto
 ├── Ficha técnica versionada
 ├── Produção / OP
 ├── Estoque
 ├── Distribuição
 └── Integrações externas
```

Integrações com Bling e funcionalidades de PCP devem ser tratadas como módulos futuros, não como dependências do MVP.

## Histórico de novidades

As notas de atualização são resumos no documento geral
`resources/changelog/index.json`, lido pela página pública `/novidades`.
Cada entrada aponta para um Markdown próprio com os detalhes, renderizado com
HTML embutido e links inseguros desativados. O índice e os detalhes são preparados
antes do push, inclusive sem PR, e acompanham o código implantado. O histórico
antigo por PR foi preservado. Veja o ADR 0034.
