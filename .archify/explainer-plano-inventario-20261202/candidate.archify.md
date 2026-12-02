# Plano de implementação do CJ Stock Distribution {#plano}

O fluxo de catálogo, pedidos e estoque por saco já existe. As próximas etapas são colocar as entregas recentes em uso na fábrica, validar o recebimento na loja piloto e repetir o ensaio de SKU com referências reais.

@answer scope="Situação do repositório dev em 02/12/2026, revisão c349066. Uso em produção conforme os planos do projeto."
@meta style=editorial
@source roadmap title="Roadmap do projeto" path=docs/ROADMAP.md lines=5:43
@source estoque title="Estabilização das movimentações" path=docs/ROADMAP.md lines=218:275
@source producao title="Plano de adoção na fábrica" path=docs/plans/painel-de-producao.md lines=98:111
@source lojas title="Próximos passos do piloto" path=docs/plans/lojas-estoques-rfid.md lines=42:73
@source integracao title="Integração online e RFID" path=docs/plans/lojas-estoques-rfid.md lines=176:210
@source rotas title="Rotas da aplicação" path=routes/web.php lines=37:102
@source operacoes title="Rotas de estoque, produtos, pedidos e lojas" path=routes/web.php lines=116:185
@source serializacao title="Serialização das operações físicas de estoque" path=app/Actions/Stock/StockMutation.php lines=8:25
@source saida title="Busca paginada de sacos para saída manual" path=app/Http/Controllers/StockExitController.php lines=20:43

## O que já foi implementado {#entregas}

| Frente | Entrega disponível no código |
| --- | --- |
| Produtos e catálogo | Cadastro com código interno, fotos e grades. Catálogo autenticado com filtros e sacola. Grade Nova fica fora do catálogo. [](source:roadmap) [](source:rotas) |
| Pedidos | Reserva por saco inteiro, separação, conferência, divergências, finalização ou cancelamento e mensagem para WhatsApp. [](source:roadmap) [](source:operacoes) |
| Estoque e auditoria | Entradas, saídas, estornos, histórico e balanços. A auditoria administrativa e a abertura inicial estão registradas no roadmap. [](source:operacoes) [](source:estoque) |
| Produção e fichas técnicas | Painel por lotes implantado conforme o plano. Código com oficinas, divisão, recebimento entre etapas, fichas versionadas, custos e vínculo entre lote e saco. [](source:roadmap) [](source:rotas) [](source:producao) |
| Lojas e SKU | Cadastro de lojas, contas por convite, consulta de pedidos e confirmação de recebimento por saco. Geração de SKU por tamanho no cadastro e ensaio aprovado com dados de exemplo em 27/11. [](source:rotas) [](source:lojas) |

## O que falta para o primeiro uso {#pilotos}

@steps id=ordem
| fabrica | Colocar a fábrica em operação | Confirmar a disponibilidade das fichas e do vínculo lote–saco. Criar acessos por setor, orientar os responsáveis e acompanhar a primeira semana. [](source:producao) |
| sku | Validar os códigos reais | Em paralelo, selecionar um modelo, uma aparência e dois tamanhos. Conferir os códigos e as referências antigas e repetir o ensaio de emissão. [](source:lojas) |
| loja | Validar o recebimento por saco | Ativar o acesso das vendedoras do piloto, testar a confirmação com uma loja, definir o tratamento de saco faltante e formalizar o saldo por produto em ADR. [](source:lojas) |

## O que precisa de aceite no estoque {#estoque-aceite}

O código já contém serialização das operações físicas e busca de sacos com paginação na saída manual. Use os critérios de estabilização do roadmap para conferir a cobertura atual antes de encerrar essa frente. [](source:serializacao) [](source:saida) [](source:estoque)

- [ ] Conferir as rotas de escrita do estoque, a idempotência concorrente e a disputa entre saída manual e pedido.
- [ ] Confirmar a restauração seletiva, os conflitos de unicidade e a ausência de alterações parciais.
- [ ] Validar a seleção de sacos durante a busca e os fluxos de entrada, saída, estorno e histórico em navegador.
- [ ] Registrar a execução completa de `composer ci:verify` e a validação de concorrência no mesmo tipo de banco usado em produção.

## O que fica para as próximas etapas {#evolucao}

| Etapa | Resultado esperado |
| --- | --- |
| Integração com a loja online | Testar os dois sistemas e mapear os SKUs antigos para os novos, preservando os identificadores dos anúncios. Conferir divergências e reenvio sem duplicação. A adoção ocorre após 2026, quando a integração estiver pronta. [](source:integracao) |
| Planejamento de produção | Avaliar ordens de produção, prazos e lotes vinculados a partir das necessidades observadas na fábrica. [](source:lojas) |
| RFID e saldo por SKU | Pilotar a identificação física e definir os movimentos rastreados. O saldo por tamanho entra com o RFID. Até lá, o piloto prevê controle por produto e saco. [](source:lojas) [](source:integracao) |
| Outras evoluções | Avaliar múltiplos estoques, vendas e conciliação por loja, além de integração com Bling. [](source:roadmap) [](source:lojas) |
