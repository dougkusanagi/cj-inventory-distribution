# Plano: lojas, vários estoques, ficha técnica e RFID

Tipo: contínuo

Relatório de 17/11/2026, atualizado em 26/11/2026. Priorize colocar em uso
o que já foi implementado e preparar o piloto de SKU e recebimento da loja
online. As propostas de mudança de domínio ainda precisam de aprovação
e ADR antes da implementação.

## Contexto

- `inventario` (este projeto): estoque da fábrica em sacos, catálogo para as
  vendedoras, pedidos e painel de produção.
- `catalogo` (`/home/servidor/www/catalogo`): sistema da quarta loja, que
  atende os canais digitais, como WhatsApp, Tray e Bling. A loja online já
  solicita estoque à fábrica pelo mesmo fluxo das lojas físicas.
- `cj-spec-sheet`: ficha técnica antiga, usada só como referência. A ficha
  foi implementada como módulo próprio (ver [ADR 0027](../adr/0027-ficha-tecnica-versionada.md)).

## Ordem de prioridade

O painel de lotes está implantado. Fichas técnicas versionadas, vínculo
entre lote e saco, cadastro de lojas e acesso das vendedoras já têm
implementação. Confirme a disponibilidade e o uso real de cada entrega
para planejar a adoção.

| # | Etapa | Resultado para avançar |
|---|---|---|
| 1 | Colocar a base em uso | Confirmar as fichas e a rastreabilidade no ambiente de uso. Orientar os responsáveis dos setores e ativar o acesso das vendedoras nas três lojas físicas do piloto após a entrega dessa funcionalidade. |
| 2 | Preparar o SKU no inventário/PCP | Reutilizar categorias e lavagens, cadastrar as cores e aparências do piloto e definir os códigos de modelo e tamanho. Gerar o SKU no formulário de elaboração e conferir as referências antigas para um modelo, uma aparência e dois tamanhos. Esta etapa pode avançar em paralelo com a etapa 1. |
| 3 | Validar a remessa e o recebimento manual | Definir onde contar as peças por tamanho. Validar pedido, envio, recebimento e divergência por SKU para a quarta loja. Começar pelo saldo da loja piloto e ampliar para outras lojas conforme o fluxo for confirmado. |
| 4 | Integrar a loja online e adotar o novo SKU | Repetir o piloto com os dois sistemas em teste, conferir os identificadores dos anúncios e provar que um reenvio mantém o saldo correto. A troca dos SKUs próprios da loja online ocorre após 2026, quando a integração estiver pronta. |
| 5 | Ampliar o planejamento da produção | Perto da fase do RFID, avaliar uma ordem de produção simples com produto, quantidade planejada, prazo e lotes vinculados. Priorizar capacidade, consumo real, perdas e custo realizado conforme os problemas observados na fábrica. |
| 6 | Pilotar RFID nas movimentações internas | Com a integração e a adoção do SKU confirmadas, definir os movimentos a automatizar e validar as regras manualmente. Se houver etiqueta por peça, vincular um identificador único da unidade ao SKU. |

Vendas por loja e conferência completa ficam em uma frente própria. Elas
dependem do fluxo de recebimento e da fonte de dados de vendas de cada
loja. QR ou código de barras pode ajudar a validar expedição e recebimento
antes de comprar leitores RFID. A organização das telas grandes ocorre
quando uma etapa precisar alterá-las.

## Próximo passo

Confirme onde as fichas, o vínculo entre lote e saco e o acesso das
vendedoras já estão disponíveis. Combine com a fábrica e as lojas o início
do uso. Em paralelo, selecione o modelo, a categoria, a cor, a lavagem e
os dois tamanhos que serão usados no piloto de SKU. Confira seus códigos
com o padrão aprovado e cadastre-os. Os cadastros de cor, aparência,
modelo e os códigos de categoria e tamanho estão prontos. A geração dos
SKUs no formulário do produto está implementada conforme o
[ADR 0045](../adr/0045-variantes-e-emissao-de-sku.md). O
`SkuPilotDemoSeeder` monta um ensaio do piloto em desenvolvimento, com
SKUs numéricos e por letras e uma aparência pendente. O próximo passo é
repetir o piloto (item 4 abaixo) com os códigos reais. A validação com
dados de exemplo passou em 27/11/2026.

Para a etapa 3, a loja pede apenas a quantidade de sacos. Em 30/11/2026 o
gerente informou que a loja não conta as peças por tamanho ao receber.
Assim, a quantidade por tamanho do saldo da loja só pode vir do saco. O
saco já tem itens por tamanho (`stock_offer_volume_items`), mas a
quantidade de cada tamanho é opcional (`quantity` aceita nulo). Falta
confirmar com a fábrica se ela preenche a grade de todo saco enviado à
loja e, então, registrar em ADR a grade obrigatória nesses sacos.
Em 30/11/2026 o usuário avaliou que a contagem confiável por tamanho só
será possível com o RFID. Até lá, a etapa 3 controla o saldo da loja por
produto e por saco, sem separar por tamanho. A grade do saco, quando
informada, é só uma referência. O saldo por SKU entra junto com o RFID.

A confirmação de recebimento por saco em Minha loja está implementada
conforme o [ADR 0046](../adr/0046-recebimento-da-remessa-pela-loja.md),
com o `StoreReceiptDemoSeeder` para ensaio. Próximos passos da etapa 3:
validar o fluxo com a loja piloto, definir como a fábrica trata um saco
faltante e decidir em ADR o saldo da loja por produto.

## Problemas identificados

| # | Problema | Onde | Gravidade |
|---|---|---|---|
| 1 | O painel de produção foi implantado. Confirme a disponibilidade das fichas e a adoção pelos responsáveis de cada setor. | [Plano da produção](painel-de-producao.md) | Alta |
| 2 | O catálogo aceitava pedidos sem sessão. O acesso das lojas já foi implementado na branch `feat/acesso-lojas`. | [ADR 0040](../adr/0040-acesso-das-lojas.md) | Alta |
| 3 | O login interno usava e-mail. A implementação do acesso das lojas incluiu WhatsApp e convite. | [ADR 0040](../adr/0040-acesso-das-lojas.md) | Alta |
| 4 | A loja do pedido era texto livre. O cadastro e o vínculo nos pedidos já foram implementados. | [ADR 0038](../adr/0038-identidade-da-loja-nos-pedidos.md) | Média |
| 5 | Nome e WhatsApp precisavam ser digitados em cada pedido. A conta vinculada à loja fornece esses dados. | [ADR 0040](../adr/0040-acesso-das-lojas.md) | Baixa |
| 6 | As prévias experimentais de cards foram removidas nesta linha de trabalho. | `a8b6f0b` | Baixa |
| 7 | Telas muito grandes: `products/index.tsx` (1.751 linhas), `catalog.tsx` (1.597), `product-photo-manager.tsx` (1.466), `product-form.tsx` (1.271), `stock-offer-volume-editor.tsx` (1.078). Dividir ao alterar cada uma. | `resources/js` | Baixa |
| 8 | O inventário usa `CJ-000123` com modelo opcional. O novo SKU por variante será o código comum na integração com a loja online. | Modelo de domínio | Estrutural |
| 9 | Quantidades por tamanho no saco são opcionais. O estoque de uma loja precisa delas. | `StockOfferVolumeItem` | Estrutural |

## Acesso das lojas

O acesso já foi implementado conforme o
[ADR 0040](../adr/0040-acesso-das-lojas.md). O administrador convida cada
vendedora pelo WhatsApp e vincula a conta à loja. A vendedora pode entrar
com senha ou chave de acesso. A conta fornece os dados do pedido, e
Minha loja mostra os pedidos do próprio destino.

O piloto considera cerca de três lojas físicas. A equipe definirá as
vendedoras autorizadas e confirmará o uso após a entrega.

## Vários estoques (proposta)

- **Locais de estoque**: Fábrica (modelo atual em sacos) e cada Loja, com saldo
  por produto e tamanho. Não levar sacos para as lojas.
- **Remessa**: finalizar um pedido gera uma remessa "Em trânsito" para a loja.
  A loja confirma o recebimento contando as peças; diferenças viram
  divergências. Mesmo padrão do "Recebi" da produção (ADR 0029) e da
  conferência de pedidos.
- O saldo por SKU da loja depende da contagem por tamanho no envio ou no
  recebimento. Os sacos da fábrica podem continuar com apenas o total.
  Registre em ADR como tratar a contagem e as divergências da remessa.

## Conferência com o estoque das lojas

- Sem dados de vendas: só dá para comparar o enviado com o recebido. Já pega
  erros de expedição.
- Com vendas (por exemplo Bling com um depósito por loja): saldo esperado =
  recebido − vendido ± transferências, comparado com a contagem. O
  `InventoryCount` existente pode passar a contar por local.

## Portal das lojas físicas

Recomendação: não. Um **portal da loja no mesmo app** (perfil Loja) evita
sincronizar dois bancos e reaproveita produtos, fotos, login e auditoria. Um
app separado só se as lojas precisarem trabalhar sem internet ou de um caixa
próprio; nesse caso, integrar com o caixa existente. A loja online mantém
seu sistema de canais digitais e será integrada ao inventário/PCP.

## Cadastros e geração do SKU no inventário/PCP

A equipe escolhe os dados da peça e o sistema monta um SKU por tamanho.
O [protótipo do formulário](../../prototypes/cadastro-sku.html) demonstra
o fluxo com dados de exemplo.

| Dado | O que preparar |
|---|---|
| Categoria | Campo opcional de dois dígitos disponível no cadastro existente. Preencher os códigos das categorias do piloto. |
| Modelo | Cadastro implementado no menu Produtos, com código fixo de três letras e categorias válidas. O campo Modelo do produto continua com as referências antigas. Veja o [ADR 0044](../adr/0044-codigo-do-modelo-no-sku.md). |
| Cor | Cadastro implementado no menu Produtos. Usar as cores ativas na futura seleção do formulário. |
| Tipo de lavagem | Reutilizar o cadastro de lavagens existente. |
| Aparência | Cadastro implementado no menu Produtos. Conferir a combinação do piloto com a referência aprovada. Veja o [ADR 0043](../adr/0043-identidade-da-aparencia.md). |
| Tamanho | Mapeamento do padrão disponível no servidor para tamanhos numéricos e por letras. Conferir os tamanhos do piloto. Tamanhos sem código continuam disponíveis nas grades legadas. |

1. **Preparar as opções do piloto.** A equipe responsável confere os códigos
   de modelo e categoria, a combinação de cor e lavagem e os dois tamanhos.
   Ampliar os cadastros conforme novas variantes precisarem de SKU.
2. **Gerar os SKUs no formulário.** Implementado. Selecionar categoria, modelo, cor e
   lavagem, marcar vários tamanhos de uma vez e exibir um SKU somente
   para leitura por variante. O padrão concatena modelo e categoria
   (SKU pai), aparência e tamanho. O servidor confirma a combinação,
   gera o código ao salvar e garante sua unicidade no banco. Se a variante
   já existir, indicar o cadastro existente.
3. **Tratar dados incompletos e preservar códigos emitidos.** Implementado
   conforme o ADR 0045. Se faltar
   algum código, indicar o cadastro pendente e impedir a emissão do SKU.
   Correções de nomes preservam os SKUs já emitidos. Definir em ADR as
   regras de alteração de uma variante já identificada, a associação
   entre produto e variante e as permissões para manter os códigos.
4. **Validar o piloto.** Feito em 27/11/2026 no ambiente de
   desenvolvimento, com dados de exemplo, por um roteiro Playwright no app
   real (18 de 18 verificações):
   - `DEMO-CJ-0001` (calça legada com 2 sacos): modelo PAL, Azul Stone,
     tamanhos 34 e 36 → `PAL01AZS34` e `PAL01AZS36`; depois, o 38 foi
     acrescentado (`PAL01AZS38`). Cor, lavagem e tamanhos emitidos ficaram
     bloqueados.
   - `DEMO-CJ-0002` (bermuda legada): modelo MOM, Preto Clara, tamanhos P e
     G → `MOM02PRC02` e `MOM02PRC04`.
   - `DEMO-CJ-0003`: o SKU `MOM03PRC01` foi recusado, com indicação do
     `DEMO-SKU-0002`; com cor e lavagem sem aparência, a prévia mostrou o
     cadastro pendente e o servidor recusou a gravação sem perder o
     formulário.
   - Os sacos, as quantidades por tamanho e as movimentações de estoque não
     mudaram. Um produto legado sem SKU salvou normalmente e o catálogo
     continuou listando os produtos.
   Falta repetir com os códigos reais quando a equipe aprovar.

## Integração com a loja online e adoção do SKU

A loja online mantém seus SKUs independentes até o fim de 2026. O
inventário/PCP pode preparar antes da integração a geração do novo SKU
na elaboração da peça, por modelo/categoria, aparência (cor e lavagem)
e tamanho. Com a integração em operação, a loja passa a receber as
peças com esses SKUs e segue usando o fluxo de pedido de estoque da
fábrica.

O inventário/PCP emite o SKU e a loja online reutiliza esse código.
Preserve os identificadores dos anúncios existentes e confira como a
atualização funciona nos canais envolvidos antes da adoção em operação.
Para cada correspondência, registre o SKU antigo, o canal ou cadastro de
origem, o novo SKU e o estado da conferência. Se uma referência antiga
abranger vários tamanhos, confira o vínculo de cada variante. Veja o
[ADR 0042](../adr/0042-skus-independentes-da-loja-online.md).

Antes da troca em operação, rode um piloto em ambiente de teste com um
modelo, uma aparência e dois tamanhos. Gere os SKUs na elaboração, faça um
pedido de reposição para a loja online e confira o envio e o recebimento
por tamanho. O piloto deve mostrar que a loja recebe o SKU correto sem
digitação manual, que uma diferença de quantidade fica visível e que
reenviar o mesmo registro de recebimento não duplica o saldo.

## RFID (etapa posterior)

Depois da integração e da adoção do SKU, usar RFID para acompanhar
automaticamente as movimentações internas na loja. A escolha entre
etiquetar lote, saco ou peça depende dos movimentos que a loja precisa
registrar. Etiquetas de QR ou código de barras em lotes e sacos continuam
como proposta separada para expedição e recebimento.

Se o RFID for aplicado por peça, mantenha um identificador de etiqueta
por unidade física e vincule a unidade ao SKU da variante. Defina quais
movimentos geram registros na etapa de desenho do RFID.

## Dúvidas abertas

1. Que sistema as lojas usam para vender hoje (Bling com depósito por loja,
   outro caixa ou nenhum)?
2. As lojas são próprias, franquias ou revendedoras?
3. Quais referências antigas correspondem a cada aparência (cor e lavagem)
   e tamanho no novo padrão? Quais cadastros exigem conferência física?
4. Como a loja online recebe os SKUs do PCP e qual sistema publica o
   cadastro em cada canal digital?
5. Respondida em 27/11/2026: não. Segundo o gerente, a loja só escolhe
   quantos sacos quer receber. A contagem por tamanho para o saldo por SKU
   precisa vir dos sacos ou do recebimento na loja (ver Próximo passo).
   Em 30/11/2026: a loja não conta ao receber; a grade vem do saco.
6. Resolvido no piloto. O catálogo exige login para consulta e pedido.
7. O piloto considera cerca de três lojas. A equipe definirá as vendedoras no cadastro.

## Tentativas que falharam

- Em 23/11/2026, a primeira execução de `composer ci:verify` parou por
  formatação em `.lerd.yaml` e `flow-edge.tsx`. Os dois arquivos foram
  formatados e as verificações estáticas e o build passaram.
- A execução seguinte falhou na conexão dos testes com o PostgreSQL:
  `regente-postgres` não é resolvido pelo PHP no host, e o PostgreSQL na porta
  local padrão rejeitou a credencial da aplicação. Em um PostgreSQL
  descartável, com PHP 8.5, os 440 testes funcionais e unitários passaram.
- A execução completa foi interrompida durante os testes de navegador
  (código 143). O teste do painel em 1366 px também atingiu o tempo limite
  no recebimento de um lote. O cenário passou a esperar pelo lote na etapa
  de Corte antes de confirmar o recebimento.
- Os testes de navegador agora usam o build local mesmo com o Vite em
  execução. Os seis testes de fotos passaram com essa configuração.
- Na rodada seguinte, o seletor de produtos ainda falhou em desktop e um
  rebuild simultâneo invalidou parte da execução. O seletor e o formulário
  agora compartilham a mesma gaveta. Os cinco testes focados de seleção e
  grade passaram em 390, 768 e 1366 px, conforme o cenário.
- A primeira rodada completa passou em 150 de 151 testes de navegador.
  O teste de cadastro de produto consultava o banco antes da confirmação
  do envio. Agora aguarda a confirmação na interface e passou isoladamente.

## Histórico das entregas

A validação local do painel em `feat/quadro-producao` foi concluída com
`composer ci:verify` em PHP 8.5 e PostgreSQL descartável. Passaram 440 testes
funcionais e unitários, 151 testes de navegador, a análise estática e o build.
O painel foi integrado e implantado. O início do uso na fábrica depende
da implantação das fichas técnicas.

O cadastro de lojas foi implementado na branch `feat/cadastro-lojas`. A associação dos
pedidos e a apuração por destino seguem o [ADR 0038](../adr/0038-identidade-da-loja-nos-pedidos.md).
O `composer ci:verify` passou com 478 testes de aplicação e 172 de navegador.
A migration de lojas foi aplicada, revertida e reaplicada em SQLite.

A remoção das prévias experimentais foi implementada em `feat/remover-previas-cards`. As rotas de
prévia foram removidas e os testes de busca e estoque passaram a usar
a listagem oficial de produtos.
O `composer ci:verify` passou com 478 testes de aplicação e 172 de navegador.

O acesso das lojas segue o [ADR 0040](../adr/0040-acesso-das-lojas.md). No piloto,
o administrador cadastra as vendedoras e envia os convites pelo WhatsApp.
A decisão sobre a adoção do SKU foi registrada no
[ADR 0042](../adr/0042-skus-independentes-da-loja-online.md).

A validação local do acesso das lojas passou nos 481 testes de aplicação e nas
checagens de formatação, análise estática, TypeScript e build. A suíte de
navegador passou em 175 de 176 cenários. O cenário de saída ainda esperava
ver o catálogo após sair. A expectativa foi atualizada para a tela de login
e os seis cenários de navegador de autenticação e acesso das lojas passaram
na reexecução. A migração foi aplicada no PostgreSQL de testes e foi
aplicada, revertida e reaplicada em SQLite descartável.
