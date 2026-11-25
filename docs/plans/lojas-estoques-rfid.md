# Plano: lojas, vários estoques, ficha técnica e RFID

Tipo: contínuo

Relatório de 17/11/2026, atualizado em 25/11/2026. Reúne as sugestões de
melhoria do sistema e a ordem proposta para as próximas evoluções. As decisões
marcadas como "proposta" ainda precisam de aprovação do usuário e de ADR antes
da implementação.

## Contexto

- `inventario` (este projeto): estoque da fábrica em sacos, catálogo para as
  vendedoras, pedidos e painel de produção.
- `catalogo` (`/home/servidor/www/catalogo`): sistema da quarta loja, que
  atende os canais digitais, como WhatsApp, Tray e Bling. A loja online já
  solicita estoque à fábrica pelo mesmo fluxo das lojas físicas.
- `cj-spec-sheet`: ficha técnica antiga, usada só como referência. A ficha
  foi implementada como módulo próprio (ver [ADR 0027](../adr/0027-ficha-tecnica-versionada.md)).

## Problemas identificados

| # | Problema | Onde | Gravidade |
|---|---|---|---|
| 1 | O painel de produção, a migração de etapas e os ADRs 0033–0036 estão em commits locais e passaram na validação completa. Faltam a integração e a implantação. | `feat/quadro-producao` | Alta |
| 2 | O catálogo aceitava pedidos sem sessão. Resolvido na etapa 2 com autenticação obrigatória. | `routes/web.php`, `CatalogOrderController` | Alta |
| 3 | O login interno usava e-mail. Resolvido para as lojas na etapa 2 com WhatsApp e convite. | `config/fortify.php`, `SendUserAccessLink` | Alta (bloqueia o acesso das lojas) |
| 4 | A loja do pedido é texto livre (`orders.store_name`). Nomes com grafias diferentes viram lojas diferentes e os relatórios por loja ficam errados. | `StoreOrderRequest`, `catalog.tsx` | Média |
| 5 | O nome e o WhatsApp da vendedora não ficam salvos: o formulário começa vazio em todo pedido. Resolvido pelo login das lojas. | `catalog.tsx` | Baixa |
| 6 | Rotas de experimento `produtos/cards-v2` a `cards-v5` e `card-preview-page.tsx` (1.238 linhas) seguem no código de produção. | `routes/web.php`, `ProductController` | Baixa |
| 7 | Telas muito grandes: `products/index.tsx` (1.751 linhas), `catalog.tsx` (1.597), `product-photo-manager.tsx` (1.466), `product-form.tsx` (1.271), `stock-offer-volume-editor.tsx` (1.078). Dividir ao alterar cada uma. | `resources/js` | Baixa |
| 8 | O inventário usa `CJ-000123` com modelo opcional. O novo SKU por variante será o código comum na integração com a loja online. | Modelo de domínio | Estrutural |
| 9 | Quantidades por tamanho no saco são opcionais. O estoque de uma loja precisa delas. | `StockOfferVolumeItem` | Estrutural |

## Acesso das lojas (aprovado para o piloto)

Pedido do usuário: cada loja com usuário (talvez o WhatsApp) e senha para
entrar e fazer pedidos; senha talvez expirável e sem autopreenchimento do
navegador.

Proposta:

- **Uma conta por vendedora, ligada a uma loja**, e não uma conta por loja.
  Assim o pedido registra quem pediu, e quando uma vendedora sai o admin
  desativa só a conta dela. Uma senha compartilhada pela loja se espalha e não
  pode ser revogada sem afetar todas.
- **Login pelo WhatsApp** (número normalizado, com DDD), como identificador
  único. O e-mail passa a ser opcional para o perfil Loja.
- **Sem senha para lembrar**: o admin gera um link de acesso de uso único,
  com validade curta (por exemplo 24 h), e envia pelo WhatsApp com um link
  `wa.me` (sem integração paga). Ao abrir, a vendedora cadastra uma **passkey**
  no celular (digital ou rosto). O Fortify do projeto já tem passkeys ativas.
  A senha fica como alternativa para quem não puder usar passkey.
- **O que expira é o acesso, não a senha**: o link de convite expira; a sessão
  expira após um período sem uso; desativar a conta encerra as sessões dela.
  Troca periódica obrigatória de senha não é recomendada pelo NIST
  (SP 800-63B): leva a senhas mais fracas.
- **Não bloquear o autopreenchimento**: os navegadores ignoram
  `autocomplete="off"` em senhas, e o gerenciador de senhas ajuda a usar senhas
  fortes. A proteção certa é passkey, limite de tentativas (já existe: 5 por
  minuto) e sessões revogáveis.
- **Catálogo atrás do login**: a loja vem da conta e a vendedora não digita
  nome, loja nem WhatsApp. O catálogo público sem login deixa de criar pedidos
  (decidir se continua visível só para consulta).
- **Permissões**: o perfil Loja vê só o catálogo, os pedidos da própria loja e,
  depois, as remessas e a contagem da loja. Não vê o painel interno.
- Fase opcional: código de uso único pelo WhatsApp (API oficial da Meta). Tem
  custo por mensagem e é uma integração externa nova; avaliar só se o link
  manual der trabalho demais.

O piloto considera cerca de três lojas e exige login para consultar o
catálogo. A equipe cadastrará as vendedoras autorizadas.

## Vários estoques (proposta)

- **Locais de estoque**: Fábrica (modelo atual em sacos) e cada Loja, com saldo
  por produto e tamanho. Não levar sacos para as lojas.
- **Remessa**: finalizar um pedido gera uma remessa "Em trânsito" para a loja.
  A loja confirma o recebimento contando as peças; diferenças viram
  divergências. Mesmo padrão do "Recebi" da produção (ADR 0029) e da
  conferência de pedidos.
- A contagem por tamanho precisa acontecer no envio ou no recebimento. Isso
  muda a regra atual de quantidades opcionais e exige ADR.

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

## Ordem proposta

| # | Etapa | Depende de |
|---|---|---|
| 0 | Integrar `feat/quadro-producao`, implantar e colocar o painel em uso (problema 1) | — |
| 1 | Cadastro de lojas, `store_id` no pedido (o nome digitado vira cópia histórica) e relatório "para onde vão as peças" (problema 4) | 0 |
| 2 | Acesso das lojas (implementado, ADR 0040) | 1 |
| 3 | Limpeza das prévias experimentais de cards (implementada) | 0 |
| 4 | Identidade das peças na integração (decidida no ADR 0042) | — |
| 5 | Ficha técnica (implementada) | 0 |
| 6 | Preparar a geração de SKU por variante na elaboração da peça | 4 |
| 7 | Locais de estoque, remessas, recebimento e contagem pela loja (problema 9) | 2, 6 |
| 8 | Vendas por loja (Bling ou caixa) e conferência completa | 7 |
| 9 | Etiquetas QR/código de barras em lotes e sacos | 0 |
| 10 | Integrar a loja online ao inventário/PCP e trocar os SKUs da loja online depois de 2026 | 4, 6 |
| 11 | RFID para acompanhar as movimentações internas na loja | 10 |

O problema 7 (telas grandes) não tem etapa própria: cada tela é dividida
quando outra etapa precisar alterá-la.

## Dúvidas abertas

1. Que sistema as lojas usam para vender hoje (Bling com depósito por loja,
   outro caixa ou nenhum)?
2. As lojas são próprias, franquias ou revendedoras?
3. Quais referências antigas correspondem a cada aparência (cor e lavagem)
   e tamanho no novo padrão? Quais cadastros exigem conferência física?
4. Como a loja online recebe os SKUs do PCP e qual sistema publica o
   cadastro em cada canal digital?
5. A grade por tamanho pode ser obrigatória no envio para a loja?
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

## Próximo passo

A validação local da etapa 0 em `feat/quadro-producao` foi concluída com
`composer ci:verify` em PHP 8.5 e PostgreSQL descartável. Passaram 440 testes
funcionais e unitários, 151 testes de navegador, a análise estática e o build.
O painel foi integrado e implantado. O início do uso na fábrica depende
da implantação das fichas técnicas.

A etapa 1 foi implementada na branch `feat/cadastro-lojas`. A associação dos
pedidos e a apuração por destino seguem o [ADR 0038](../adr/0038-identidade-da-loja-nos-pedidos.md).
O `composer ci:verify` passou com 478 testes de aplicação e 172 de navegador.
A migration de lojas foi aplicada, revertida e reaplicada em SQLite.

A etapa 3 foi implementada em `feat/remover-previas-cards`. As rotas de
prévia foram removidas e os testes de busca e estoque passaram a usar
a listagem oficial de produtos.
O `composer ci:verify` passou com 478 testes de aplicação e 172 de navegador.

A etapa 2 segue o [ADR 0040](../adr/0040-acesso-das-lojas.md). No piloto,
o administrador cadastra as vendedoras e envia os convites pelo WhatsApp.
A etapa 4 foi registrada no
[ADR 0042](../adr/0042-skus-independentes-da-loja-online.md). Antes de
implementar a integração, confira uma referência piloto e defina como o
novo SKU acompanha a peça da elaboração ao recebimento na loja online.
A troca de códigos na loja online fica para a entrega da integração,
depois de 2026. A preparação no inventário/PCP pode avançar antes disso.

A validação local da etapa 2 passou nos 481 testes de aplicação e nas
checagens de formatação, análise estática, TypeScript e build. A suíte de
navegador passou em 175 de 176 cenários. O cenário de saída ainda esperava
ver o catálogo após sair. A expectativa foi atualizada para a tela de login
e os seis cenários de navegador de autenticação e acesso das lojas passaram
na reexecução. A migração foi aplicada no PostgreSQL de testes e foi
aplicada, revertida e reaplicada em SQLite descartável.
